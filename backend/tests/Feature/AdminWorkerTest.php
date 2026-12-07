<?php

use App\Jobs\FetchArticles;
use App\Jobs\ProcessArticle;
use App\Models\Article;
use App\Models\WorkerRun;
use App\Models\WorkerRunArticle;
use App\Services\News;
use App\Services\SimplifyArticle;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config([
        'services.admin.access_key' => 'admin-test-key',
        'services.api.access_key' => 'reader-key',
        'services.news.api_key' => 'news-key',
        'services.news.base_url' => 'https://newsapi.org/v2',
        'services.news.page_size' => 10,
        'services.ollama.base_url' => 'http://llm:11434',
    ]);
    Http::preventStrayRequests();
});

it('returns 401 for missing credentials and for the reader API key', function (array $headers) {
    $this->getJson('/api/admin/worker', $headers)->assertUnauthorized();
    $this->postJson('/api/admin/worker/runs', ['article_count' => 5], $headers)->assertUnauthorized();
    $this->assertDatabaseCount('worker_runs', 0);
})->with([
    'missing key' => [[]],
    'reader key' => [['X-Api-Key' => 'reader-key']],
    'reader used as admin key' => [['X-Admin-Key' => 'reader-key']],
]);

it('returns 202 and queues a run with the selected article count', function () {
    Queue::fake([FetchArticles::class]);

    $response = $this->postJson('/api/admin/worker/runs', ['article_count' => 7], ['X-Admin-Key' => 'admin-test-key']);

    $response->assertAccepted()->assertJsonPath('status', 'queued');
    $this->assertDatabaseHas('worker_runs', ['id' => $response->json('id'), 'requested_count' => 7, 'source' => 'manual']);
    Queue::assertPushed(FetchArticles::class, fn ($job) => $job->runId === $response->json('id'));
    Http::assertNothingSent();
});

it('returns 422 for article counts outside the allowed integer range', function (mixed $count) {
    Queue::fake();

    $this->postJson('/api/admin/worker/runs', ['article_count' => $count], ['X-Admin-Key' => 'admin-test-key'])
        ->assertUnprocessable()->assertJsonValidationErrors('article_count');

    Queue::assertNothingPushed();
    $this->assertDatabaseCount('worker_runs', 0);
})->with([0, 101, -1, 1.5, 'ten', null]);

it('returns 409 when a previous run is still active', function () {
    WorkerRun::factory()->create();
    Queue::fake();

    $this->postJson('/api/admin/worker/runs', ['article_count' => 5], ['X-Admin-Key' => 'admin-test-key'])
        ->assertConflict()->assertJsonPath('message', 'A run is already active. Wait for it to finish before starting another.');

    Queue::assertNothingPushed();
    $this->assertDatabaseCount('worker_runs', 1);
});

it('fetches no more articles than requested and exposes live stages and saved A2 text', function () {
    Queue::fake([ProcessArticle::class]);
    $run = WorkerRun::factory()->create(['requested_count' => 1]);
    $source = [
        'title' => 'Nieuw park', 'url' => 'https://example.com/park',
        'description' => 'De gemeente opent maandag een park.', 'content' => null,
        'source' => ['name' => 'Example'], 'publishedAt' => '2026-12-01T10:00:00Z', 'urlToImage' => null,
    ];
    Http::fake([
        'https://newsapi.org/v2/everything*' => Http::response(['status' => 'ok', 'totalResults' => 100, 'articles' => [$source]]),
        'http://llm:11434/api/generate' => function () {
            $this->getJson('/api/admin/worker', ['X-Admin-Key' => 'admin-test-key'])
                ->assertOk()->assertJsonPath('run.items.0.status', 'translating');
            $this->assertDatabaseHas('articles', ['title' => 'Nieuw park', 'a2_body' => null]);

            return Http::response(['done' => true, 'response' => '{"title":"Een nieuw park","body":"Maandag opent een park."}']);
        },
    ]);

    (new FetchArticles($run->id))->handle(app(News::class));

    $this->assertDatabaseHas('worker_runs', ['id' => $run->id, 'status' => 'translating', 'fetched_count' => 1]);
    Queue::assertPushed(ProcessArticle::class, 1);
    $item = $run->items()->firstOrFail();
    (new ProcessArticle($item->payload, $item->id))->handle(app(SimplifyArticle::class));

    $this->getJson('/api/admin/worker', ['X-Admin-Key' => 'admin-test-key'])->assertOk()
        ->assertJsonPath('run.status', 'completed')
        ->assertJsonPath('run.progress', 100)
        ->assertJsonPath('run.completed_count', 1)
        ->assertJsonPath('run.items.0.a2_body', 'Maandag opent een park.');
    $this->assertDatabaseHas('articles', ['a2_body' => 'Maandag opent een park.']);
});

it('shows retries and terminal failures without leaking exception messages', function () {
    $run = WorkerRun::factory()->create(['status' => 'translating', 'fetched_at' => now(), 'fetched_count' => 1]);
    $item = WorkerRunArticle::factory()->create(['worker_run_id' => $run->id]);
    Http::fake(['http://llm:11434/api/generate' => Http::response(['error' => 'secret should not appear'], 503)]);
    $job = new ProcessArticle($item->payload, $item->id);

    expect(fn () => $job->handle(app(SimplifyArticle::class)))->toThrow(RequestException::class);

    $this->assertDatabaseHas('worker_run_articles', ['id' => $item->id, 'status' => 'retrying']);
    $job->failed(new RuntimeException('secret should not appear'));

    $this->getJson('/api/admin/worker', ['X-Admin-Key' => 'admin-test-key'])->assertOk()
        ->assertJsonPath('run.status', 'completed_with_errors')->assertJsonPath('run.failed_count', 1)
        ->assertDontSee('secret should not appear');
});

it('skips existing A2 versions and does not ask Ollama to translate them again', function () {
    $article = Article::factory()->create(['source_url_hash' => hash('sha256', 'https://example.com/already'), 'simplified_at' => now(), 'a2_body' => 'Bestaand bericht.']);
    $run = WorkerRun::factory()->create(['status' => 'translating', 'fetched_at' => now(), 'fetched_count' => 1]);
    $item = WorkerRunArticle::factory()->create(['worker_run_id' => $run->id, 'payload' => ['url' => 'https://example.com/already', 'title' => 'Existing article', 'description' => 'Existing text.', 'publishedAt' => '2026-12-01T10:00:00Z']]);

    (new ProcessArticle($item->payload, $item->id))->handle(app(SimplifyArticle::class));

    Http::assertNothingSent();
    $this->assertDatabaseHas('worker_run_articles', ['id' => $item->id, 'status' => 'skipped', 'article_id' => $article->id]);
    $this->assertDatabaseHas('worker_runs', ['id' => $run->id, 'status' => 'completed']);
});

it('marks exhausted fetch failures as failed without exposing provider secrets', function () {
    $run = WorkerRun::factory()->create();
    Http::fake(['https://newsapi.org/v2/everything*' => Http::response([], 401)]);
    $job = new FetchArticles($run->id);

    expect(fn () => $job->handle(app(News::class)))->toThrow(RequestException::class);
    $this->assertDatabaseHas('worker_runs', ['id' => $run->id, 'status' => 'retrying_fetch']);
    $job->failed(new RuntimeException('my-secret'));

    $this->getJson('/api/admin/worker', ['X-Admin-Key' => 'admin-test-key'])->assertOk()
        ->assertJsonPath('run.status', 'failed')->assertDontSee('my-secret');
});

it('completes an empty search without leaving the run stuck', function () {
    $run = WorkerRun::factory()->create();
    Http::fake(['https://newsapi.org/v2/everything*' => Http::response(['status' => 'ok', 'totalResults' => 0, 'articles' => []])]);

    (new FetchArticles($run->id))->handle(app(News::class));

    $this->getJson('/api/admin/worker', ['X-Admin-Key' => 'admin-test-key'])->assertOk()
        ->assertJsonPath('run.status', 'completed')->assertJsonPath('run.total', 0)->assertJsonPath('run.progress', 100);
});

it('shows an offline worker when its heartbeat is stale', function () {
    $this->freezeTime();
    Cache::put('article-worker-heartbeat', now()->subSeconds(30)->toIso8601String());

    $this->getJson('/api/admin/worker', ['X-Admin-Key' => 'admin-test-key'])->assertOk()
        ->assertJsonPath('worker.state', 'offline')->assertJsonPath('run', null);
});

it('shows an idle or busy worker from its queue activity', function () {
    $this->freezeTime();
    Cache::put('article-worker-heartbeat', now()->toIso8601String());

    $this->getJson('/api/admin/worker', ['X-Admin-Key' => 'admin-test-key'])->assertOk()->assertJsonPath('worker.state', 'idle');
    Cache::put('article-worker-busy-until', now()->addSeconds(360)->toIso8601String());

    $this->getJson('/api/admin/worker', ['X-Admin-Key' => 'admin-test-key'])->assertOk()->assertJsonPath('worker.state', 'busy');
});

it('serves the admin panel from Laravel without exposing configuration secrets', function () {
    $this->get('/admin')->assertOk()->assertSee('Worker overview')->assertSee('admin-assets/worker.js')
        ->assertDontSee('admin-test-key')->assertDontSee('news-key');
});

it('reads worker signals across the serialized database cache', function () {
    config(['cache.default' => 'database']);
    event(new Looping('database', 'default'));

    $this->getJson('/api/admin/worker', ['X-Admin-Key' => 'admin-test-key'])->assertOk()
        ->assertJsonPath('worker.state', 'idle');
});

it('serves the stateless panel without requiring a session database table', function () {
    config(['session.driver' => 'database']);

    $this->get('/admin')->assertOk()->assertSee('Admin access key');
});
