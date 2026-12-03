<?php

use App\Jobs\ProcessArticle;
use App\Models\Article;
use App\Services\SimplifyArticle;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config([
        'services.news.api_key' => 'test-key',
        'services.news.base_url' => 'https://newsapi.org/v2',
        'services.ollama.base_url' => 'http://llm:11434',
    ]);
    Http::preventStrayRequests();
});

function newsApiArticle(array $overrides = []): array
{
    return array_replace([
        'title' => 'De gemeente opent een nieuw park',
        'description' => 'Het park gaat maandag open.',
        'content' => 'Er zijn bomen en banken. [+1000 chars]',
        'url' => 'https://example.com/nieuws/park',
        'source' => ['id' => null, 'name' => 'Voorbeeld Nieuws'],
        'urlToImage' => null,
        'publishedAt' => '2026-12-01T10:00:00Z',
    ], $overrides);
}

it('imports original snippets and Dutch A2 versions only once per URL', function () {
    $this->travelTo('2026-12-03 12:00:00');
    $source = newsApiArticle();
    Http::fake([
        'https://newsapi.org/v2/everything*' => Http::response([
            'status' => 'ok', 'totalResults' => 1, 'articles' => [$source],
        ]),
        'http://llm:11434/api/generate' => Http::response([
            'done' => true,
            'response' => json_encode(['title' => 'Een nieuw park', 'body' => 'Maandag gaat een nieuw park open. Er staan bomen.']),
        ]),
    ]);

    $this->artisan('process:articles')->assertSuccessful();
    $this->artisan('process:articles')->assertSuccessful();

    $this->assertDatabaseCount('articles', 1);
    $this->assertDatabaseHas('articles', [
        'title' => $source['title'],
        'body' => "Het park gaat maandag open.\n\nEr zijn bomen en banken. [+1000 chars]",
        'url' => $source['url'],
        'image' => '',
        'a2_title' => 'Een nieuw park',
        'a2_body' => 'Maandag gaat een nieuw park open. Er staan bomen.',
    ]);
    expect(Article::first()->original_payload)->toBe($source);
    Http::assertSent(fn (Request $request) => $request->hasHeader('X-Api-Key', 'test-key')
        && $request->method() === 'GET'
        && $request['language'] === 'nl'
        && $request['q'] === 'Nederland'
        && $request['from'] === '2026-11-30T12:00:00+00:00'
        && $request['to'] === '2026-12-02T12:00:00+00:00');
    Http::assertSentCount(3);
});

it('keeps the original when conversion fails and converts it on retry', function () {
    $source = newsApiArticle();
    Http::fake(['http://llm:11434/api/generate' => Http::sequence()
        ->push([], 503)
        ->push(['done' => true, 'response' => '{"title":"Een park","body":"Er is een nieuw park."}'])]);
    $job = new ProcessArticle($source);

    expect(fn () => $job->handle(app(SimplifyArticle::class)))->toThrow(RequestException::class);

    $this->assertDatabaseHas('articles', ['url' => $source['url'], 'a2_body' => null, 'simplified_at' => null]);

    $job->handle(app(SimplifyArticle::class));

    $this->assertDatabaseCount('articles', 1);
    $this->assertDatabaseHas('articles', ['url' => $source['url'], 'a2_body' => 'Er is een nieuw park.']);
});

it('rejects invalid or incomplete model output without saving an A2 version', function (array $output) {
    Http::fake(['http://llm:11434/api/generate' => Http::response($output)]);

    expect(fn () => (new ProcessArticle(newsApiArticle()))->handle(app(SimplifyArticle::class)))
        ->toThrow(Exception::class);

    $this->assertDatabaseHas('articles', ['a2_body' => null, 'simplified_at' => null]);
})->with([
    'invalid json' => [['done' => true, 'response' => 'geen json']],
    'missing body' => [['done' => true, 'response' => '{"title":"Een park"}']],
    'unfinished' => [['done' => false, 'response' => '{}']],
    'truncated' => [['done' => true, 'done_reason' => 'length', 'response' => '{"title":"Park","body":"Een park"}']],
]);

it('skips removed articles and articles without usable text', function () {
    Queue::fake([ProcessArticle::class]);
    Http::fake(['https://newsapi.org/v2/everything*' => Http::response([
        'status' => 'ok', 'totalResults' => 3,
        'articles' => [newsApiArticle(['title' => '[Removed]']), newsApiArticle(['url' => 'invalid']), newsApiArticle(['description' => null, 'content' => null])],
    ])]);

    $this->artisan('process:articles')->assertSuccessful();

    Queue::assertNothingPushed();
    $this->assertDatabaseCount('articles', 0);
});

it('does not queue articles after a NewsAPI error', function () {
    Queue::fake([ProcessArticle::class]);
    Http::fake(['https://newsapi.org/v2/everything*' => Http::response(['status' => 'error', 'message' => 'Invalid API key'], 429)]);

    expect(fn () => $this->artisan('process:articles')->run())->toThrow(RequestException::class);

    Queue::assertNothingPushed();
});

it('fetches configured pages without exceeding the page limit', function () {
    Queue::fake([ProcessArticle::class]);
    config(['services.news.page_size' => 1, 'services.news.max_pages' => 2]);
    Http::fake(['https://newsapi.org/v2/everything*' => Http::sequence()
        ->push(['status' => 'ok', 'totalResults' => 3, 'articles' => [newsApiArticle()]])
        ->push(['status' => 'ok', 'totalResults' => 3, 'articles' => [newsApiArticle(['url' => 'https://example.com/second'])]])]);

    $this->artisan('process:articles')->assertSuccessful();

    Queue::assertPushed(ProcessArticle::class, 2);
    Http::assertSentCount(2);
});

it('skips articles without a publication date', function () {
    Queue::fake([ProcessArticle::class]);
    Http::fake(['https://newsapi.org/v2/everything*' => Http::response([
        'status' => 'ok', 'totalResults' => 1, 'articles' => [newsApiArticle(['publishedAt' => null])],
    ])]);

    $this->artisan('process:articles')->assertSuccessful();

    Queue::assertNothingPushed();
    $this->assertDatabaseCount('articles', 0);
});

it('rejects provider errors and malformed successful responses without queueing articles', function (array $response) {
    Queue::fake([ProcessArticle::class]);
    Http::fake(['https://newsapi.org/v2/everything*' => Http::response($response)]);

    expect(fn () => $this->artisan('process:articles')->run())->toThrow(RuntimeException::class);

    Queue::assertNothingPushed();
})->with([
    'provider error' => [['status' => 'error', 'message' => 'Invalid API key']],
    'missing results' => [['status' => 'ok']],
]);
