<?php

use App\Models\Article;
use App\Services\ArticleSimplifier;
use Cloudstudio\Ollama\Facades\Ollama;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use JsonException;
use Mockery;
use RuntimeException;

uses(LazilyRefreshDatabase::class);

function fakeOllamaAsk(array $response): void
{
    $pending = Mockery::mock();
    $pending->shouldReceive('prompt')->once()->andReturnSelf();
    $pending->shouldReceive('format')->once()->andReturnSelf();
    $pending->shouldReceive('options')->once()->andReturnSelf();
    $pending->shouldReceive('think')->once()->with(false)->andReturnSelf();
    $pending->shouldReceive('ask')->once()->andReturn($response);

    Ollama::shouldReceive('agent')->once()->andReturn($pending);
}

it('reads the rewrite instructions from storage', function () {
    $instructions = (new ArticleSimplifier)->instructions();

    expect($instructions)
        ->toContain('A2-niveau')
        ->toContain('Nederlands');
});

it('requires a title and body in the model response schema', function () {
    $schema = (new ArticleSimplifier)->schema();

    expect($schema['type'])->toBe('object')
        ->and($schema['required'])->toBe(['title', 'body'])
        ->and($schema['additionalProperties'])->toBeFalse()
        ->and($schema['properties']['title']['maxLength'])->toBe(255);
});

it('stores the simplified title and body on the article', function () {
    $article = Article::factory()->create([
        'title' => 'Gemeente opent nieuwe stalling',
        'body' => 'Er is plaats voor 2000 fietsen.',
    ]);

    fakeOllamaAsk([
        'response' => json_encode([
            'title' => 'Nieuwe fietsenstalling is open',
            'body' => 'Er is plek voor 2000 fietsen.',
        ]),
    ]);

    (new ArticleSimplifier)->run($article);

    $article->refresh();

    expect($article->title)->toBe('Nieuwe fietsenstalling is open')
        ->and($article->body)->toBe('Er is plek voor 2000 fietsen.');
});

it('strips control characters before reading the model json', function () {
    $article = Article::factory()->create();

    fakeOllamaAsk([
        'response' => "{\"title\":\"Korte titel\",\"body\":\"Eerste zin.\x00 Tweede zin.\"}",
    ]);

    (new ArticleSimplifier)->run($article);

    $article->refresh();

    expect($article->title)->toBe('Korte titel')
        ->and($article->body)->toBe('Eerste zin.  Tweede zin.');
});

it('throws when the model returns an error', function () {
    $article = Article::factory()->create([
        'title' => 'Oude titel',
        'body' => 'Oude tekst',
    ]);

    fakeOllamaAsk([
        'error' => 'model unavailable',
    ]);

    expect(fn () => (new ArticleSimplifier)->run($article))
        ->toThrow(RuntimeException::class, 'model unavailable');

    $article->refresh();

    expect($article->title)->toBe('Oude titel')
        ->and($article->body)->toBe('Oude tekst');
});

it('throws when the model response is not valid json', function () {
    $article = Article::factory()->create();

    fakeOllamaAsk([
        'response' => 'dit is geen json',
    ]);

    expect(fn () => (new ArticleSimplifier)->run($article))
        ->toThrow(JsonException::class);
});
