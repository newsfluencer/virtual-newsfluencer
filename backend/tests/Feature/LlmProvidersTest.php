<?php

use App\Jobs\FetchArticles;
use App\Jobs\ProcessArticle;
use App\Models\Article;
use App\Models\LlmProvider;
use App\Models\WorkerRun;
use App\Models\WorkerRunArticle;
use App\Services\LlmProviders;
use App\Services\SimplifyArticle;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config([
        'services.admin.access_key' => 'admin-key',
        'services.llm.provider' => 'ollama',
        'services.ollama.base_url' => 'http://llm:11434',
        'services.ollama.model' => 'gemma3:4b',
        'services.gemini.api_key' => '',
        'services.fontys.api_key' => '',
        'services.fontys.base_url' => '',
    ]);
    Http::preventStrayRequests();
});

it('protects provider settings and model lists with admin authentication', function () {
    $this->getJson('/api/admin/worker/providers')->assertUnauthorized();
    $this->postJson('/api/admin/worker/providers/gemini', ['api_key' => 'nope'])->assertUnauthorized();
    $this->getJson('/api/admin/worker/providers/gemini/models')->assertUnauthorized();
    $this->assertDatabaseCount('llm_providers', 0);
});

it('encrypts saved keys and never returns their value', function () {
    $this->postJson('/api/admin/worker/providers/gemini', ['api_key' => 'private-gemini-key', 'model' => 'test-gemini'], ['X-Admin-Key' => 'admin-key'])
        ->assertOk()->assertJsonPath('providers.1.has_api_key', true)->assertDontSee('private-gemini-key');

    expect(DB::table('llm_providers')->where('slug', 'gemini')->value('api_key'))->not->toContain('private-gemini-key');
    expect(LlmProvider::where('slug', 'gemini')->first()->api_key)->toBe('private-gemini-key');
    expect(LlmProvider::first()->toArray())->not->toHaveKey('api_key');
    $this->getJson('/api/admin/worker/providers', ['X-Admin-Key' => 'admin-key'])->assertOk()->assertDontSee('private-gemini-key');
});

it('keeps a saved key when the password field is left empty and can explicitly clear it', function () {
    LlmProvider::factory()->create();

    $this->postJson('/api/admin/worker/providers/fontys', ['api_key' => '', 'model' => 'new-model'], ['X-Admin-Key' => 'admin-key'])->assertOk();

    expect(LlmProvider::first()->api_key)->toBe('test-secret');
    $this->postJson('/api/admin/worker/providers/fontys', ['clear_key' => true], ['X-Admin-Key' => 'admin-key'])->assertOk()->assertJsonPath('providers.2.has_api_key', false);
});

it('requires a clean HTTPS Fontys base URL', function (string $url) {
    $this->postJson('/api/admin/worker/providers/fontys', ['base_url' => $url], ['X-Admin-Key' => 'admin-key'])
        ->assertUnprocessable()->assertJsonValidationErrors('base_url');
    $this->assertDatabaseCount('llm_providers', 0);
})->with(['http://example.com/v1', 'https://user:pass@example.com/v1', 'https://example.com/v1?key=secret', 'https://example.com/v1#fragment']);

it('does not allow changing the Gemini endpoint to redirect its key', function () {
    $this->postJson('/api/admin/worker/providers/gemini', ['base_url' => 'https://other.example.com', 'api_key' => 'gemini-secret'], ['X-Admin-Key' => 'admin-key'])->assertOk();

    expect(app(LlmProviders::class)->connection('gemini')['base_url'])->toBe('https://generativelanguage.googleapis.com/v1beta');
});

it('rejects a run for a provider without credentials', function () {
    Queue::fake();

    $this->postJson('/api/admin/worker/runs', ['article_count' => 1, 'provider' => 'gemini', 'model' => 'test-gemini'], ['X-Admin-Key' => 'admin-key'])
        ->assertUnprocessable()->assertJsonValidationErrors('provider');

    Queue::assertNothingPushed();
    $this->assertDatabaseCount('worker_runs', 0);
});

it('records the selected model and provider without placing keys in a queued job', function () {
    LlmProvider::factory()->create();
    Queue::fake([FetchArticles::class]);

    $response = $this->postJson('/api/admin/worker/runs', ['article_count' => 2, 'provider' => 'fontys', 'model' => 'another-model', 'retranslate' => true], ['X-Admin-Key' => 'admin-key'])->assertAccepted();

    $this->assertDatabaseHas('worker_runs', ['id' => $response->json('id'), 'provider' => 'fontys', 'model' => 'another-model', 'retranslate' => true]);
    Queue::assertPushed(FetchArticles::class, fn ($job) => ! str_contains(serialize($job), 'test-secret'));
});

it('prevents credential changes while that provider is processing a run', function () {
    WorkerRun::factory()->create(['provider' => 'fontys']);

    $this->postJson('/api/admin/worker/providers/fontys', ['api_key' => 'new-secret'], ['X-Admin-Key' => 'admin-key'])->assertConflict();

    $this->assertDatabaseCount('llm_providers', 0);
});

it('lists installed Ollama models', function () {
    Http::fake(['http://llm:11434/api/tags' => Http::response(['models' => [['name' => 'gemma3:4b'], ['name' => 'other:latest']]])]);

    $this->getJson('/api/admin/worker/providers/ollama/models', ['X-Admin-Key' => 'admin-key'])->assertOk()
        ->assertJsonPath('models', ['gemma3:4b', 'other:latest']);
});

it('filters Gemini model lists to text generation models', function () {
    LlmProvider::create(['slug' => 'gemini', 'api_key' => 'gemini-secret']);
    Http::fake(['https://generativelanguage.googleapis.com/v1beta/models*' => Http::response(['models' => [
        ['name' => 'models/test-flash', 'supportedGenerationMethods' => ['generateContent']],
        ['name' => 'models/embedding', 'supportedGenerationMethods' => ['embedContent']],
    ]])]);

    $this->getJson('/api/admin/worker/providers/gemini/models', ['X-Admin-Key' => 'admin-key'])->assertOk()->assertJsonPath('models', ['test-flash']);
});

it('uses Gemini structured output and authenticates through a header', function () {
    LlmProvider::create(['slug' => 'gemini', 'api_key' => 'gemini-secret']);
    Http::fake(['https://generativelanguage.googleapis.com/v1beta/models/test-flash:generateContent' => Http::response([
        'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => '{"title":"Een park","body":"Het park gaat open."}']]]]],
    ])]);

    $result = app(SimplifyArticle::class)->simplify('Park', 'Het park gaat open.', 'gemini', 'test-flash');

    expect($result['body'])->toBe('Het park gaat open.');
    Http::assertSent(fn (Request $request) => $request->hasHeader('x-goog-api-key', 'gemini-secret')
        && $request['generationConfig']['responseMimeType'] === 'application/json'
        && ! str_contains($request->url(), 'gemini-secret'));
});

it('uses Fontys chat completions with the selected model', function () {
    LlmProvider::factory()->create();
    Http::fake(['https://llm.example.com/v1/chat/completions' => Http::response([
        'choices' => [['finish_reason' => 'stop', 'message' => ['content' => '{"title":"Een park","body":"Het park is open."}']]],
    ])]);

    $result = app(SimplifyArticle::class)->simplify('Park', 'Het park is open.', 'fontys', 'custom-model');

    expect($result['body'])->toBe('Het park is open.');
    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-secret') && $request['model'] === 'custom-model' && $request['messages'][0]['role'] === 'system');
});

it('rejects truncated or blocked cloud responses', function (string $provider, array $response) {
    LlmProvider::factory()->create();
    LlmProvider::create(['slug' => 'gemini', 'api_key' => 'gemini-secret']);
    Http::fake([
        'https://llm.example.com/v1/chat/completions' => Http::response($response),
        'https://generativelanguage.googleapis.com/v1beta/models/test:generateContent' => Http::response($response),
    ]);

    expect(fn () => app(SimplifyArticle::class)->simplify('Park', 'Een park.', $provider, 'test'))->toThrow(RuntimeException::class);
})->with([
    'Fontys truncated' => ['fontys', ['choices' => [['finish_reason' => 'length', 'message' => ['content' => '{}']]]]],
    'Gemini blocked' => ['gemini', ['promptFeedback' => ['blockReason' => 'SAFETY']]],
]);

it('does not include upstream response bodies in cloud errors', function () {
    LlmProvider::factory()->create();
    Http::fake(['https://llm.example.com/v1/chat/completions' => Http::response(['error' => 'test-secret'], 401)]);

    expect(fn () => app(SimplifyArticle::class)->simplify('Park', 'Een park.', 'fontys', 'test-model'))
        ->toThrow(RuntimeException::class, 'Fontys request failed (HTTP 401).');
});

it('records LLM time, preserves old previews and can retranslate with a different model', function () {
    $article = Article::factory()->create(['source_url_hash' => hash('sha256', 'https://example.com/park'), 'a2_body' => 'Oude tekst.', 'simplified_at' => now()]);
    $oldRun = WorkerRun::factory()->completed()->create();
    WorkerRunArticle::factory()->create(['worker_run_id' => $oldRun->id, 'article_id' => $article->id, 'status' => 'completed', 'a2_body' => 'Oude tekst.']);
    $run = WorkerRun::factory()->create(['status' => 'translating', 'fetched_at' => now(), 'provider' => 'ollama', 'model' => 'different:latest', 'retranslate' => true]);
    $payload = ['title' => 'Park', 'url' => 'https://example.com/park', 'description' => 'Een park.', 'publishedAt' => '2026-12-01T10:00:00Z'];
    $item = WorkerRunArticle::factory()->create(['worker_run_id' => $run->id, 'payload' => $payload, 'translation_duration_ms' => 2000]);
    Http::fake(['http://llm:11434/api/generate' => Http::response(['done' => true, 'response' => '{"title":"Nieuw park","body":"Nieuwe tekst."}'])]);

    (new ProcessArticle($payload, $item->id))->handle(app(SimplifyArticle::class));

    $this->assertDatabaseHas('articles', ['id' => $article->id, 'a2_body' => 'Nieuwe tekst.', 'translation_model' => 'different:latest']);
    expect($item->fresh()->translation_duration_ms)->toBeGreaterThanOrEqual(2000);
    expect($item->fresh()->last_translation_duration_ms)->toBeInt();
    $this->getJson('/api/admin/worker?run_id='.$oldRun->id, ['X-Admin-Key' => 'admin-key'])->assertOk()->assertJsonPath('run.items.0.a2_body', 'Oude tekst.');
    $this->getJson('/api/admin/worker?run_id='.$run->id, ['X-Admin-Key' => 'admin-key'])->assertOk()->assertJsonPath('run.model', 'different:latest')->assertJsonPath('run.items.0.a2_body', 'Nieuwe tekst.');
});

it('allows starting a run after repeated dashboard polls', function () {
    Queue::fake([FetchArticles::class]);
    for ($i = 0; $i < 10; $i++) {
        $this->getJson('/api/admin/worker', ['X-Admin-Key' => 'admin-key'])->assertOk();
    }

    $this->postJson('/api/admin/worker/runs', ['article_count' => 1], ['X-Admin-Key' => 'admin-key'])->assertAccepted();

    Queue::assertPushed(FetchArticles::class, 1);
});

it('includes failed requests in cumulative LLM time without counting backoff delays', function () {
    $run = WorkerRun::factory()->create(['fetched_at' => now(), 'status' => 'translating', 'provider' => 'ollama', 'model' => 'gemma3:4b']);
    $item = WorkerRunArticle::factory()->create(['worker_run_id' => $run->id, 'translation_duration_ms' => 2000]);
    Http::fake(['http://llm:11434/api/generate' => Http::response([], 503)]);

    expect(fn () => (new ProcessArticle($item->payload, $item->id))->handle(app(SimplifyArticle::class)))
        ->toThrow(RequestException::class);

    $item->refresh();
    expect($item->last_translation_duration_ms)->toBeInt();
    expect($item->translation_duration_ms)->toBe(2000 + $item->last_translation_duration_ms);
    expect($item->status)->toBe('retrying');
});
