<?php

use App\Facades\ArticleQuestionGenerator;
use App\Facades\ArticleSimplifier;
use App\Jobs\ProcessArticle;
use App\Models\Article;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;
use RuntimeException;

uses(LazilyRefreshDatabase::class);

function articlePayload(string $imagePath, array $overrides = []): array
{
    return array_replace_recursive([
        'title' => 'Nieuwe stalling bij het station',
        'body' => "Eerste alinea.\nTweede alinea.",
        'url' => 'https://nos.nl/artikel/1',
        'source' => ['title' => 'NOS'],
        'image' => $imagePath,
        'dateTimePub' => '2026-11-30 09:00:00',
    ], $overrides);
}

function localImage(string $extension = 'png'): string
{
    $path = sys_get_temp_dir().'/newsfluencer-'.Str::uuid().'.'.$extension;
    file_put_contents($path, 'fake-image');

    return $path;
}

it('stores the downloaded image and returns a unique filename', function () {
    Storage::fake('article_images');
    Str::createUuidsUsing(fn () => Uuid::fromString('11111111-1111-4111-8111-111111111111'));

    $path = localImage('png');
    $name = (new ProcessArticle(articlePayload($path)))->processImage($path);

    expect($name)->toBe('11111111-1111-4111-8111-111111111111.png');
    Storage::disk('article_images')->assertExists($name);

    Str::createUuidsUsing();
    unlink($path);
});

it('falls back to jpg when the image url has no extension', function () {
    Storage::fake('article_images');
    Str::createUuidsUsing(fn () => Uuid::fromString('22222222-2222-4222-8222-222222222222'));

    $path = sys_get_temp_dir().'/newsfluencer-'.Str::uuid();
    file_put_contents($path, 'fake-image');

    $name = (new ProcessArticle(articlePayload($path)))->processImage($path);

    expect($name)->toBe('22222222-2222-4222-8222-222222222222.jpg');
    Storage::disk('article_images')->assertExists($name);

    Str::createUuidsUsing();
    unlink($path);
});

it('saves the article and asks the simplifier to rewrite it', function () {
    Storage::fake('article_images');
    $path = localImage('jpg');

    ArticleSimplifier::shouldReceive('run')
        ->once()
        ->withArgs(fn (Article $article) => $article->title === 'Nieuwe stalling bij het station');

    ArticleQuestionGenerator::shouldReceive('run')
        ->once()
        ->withArgs(fn (Article $article) => $article->title === 'Nieuwe stalling bij het station');

    (new ProcessArticle(articlePayload($path)))->handle();

    $article = Article::query()->first();

    expect($article)->not->toBeNull()
        ->and($article->title)->toBe('Nieuwe stalling bij het station')
        ->and($article->body)->toBe("Eerste alinea.<br />\nTweede alinea.")
        ->and($article->original_title)->toBe('Nieuwe stalling bij het station')
        ->and($article->original_body)->toBe("Eerste alinea.\nTweede alinea.")
        ->and($article->url)->toBe('https://nos.nl/artikel/1')
        ->and($article->source_title)->toBe('NOS')
        ->and($article->published_at)->toBe('2026-11-30 09:00:00');

    Storage::disk('article_images')->assertExists($article->image);
    unlink($path);
});

it('updates an existing article with the same title', function () {
    Storage::fake('article_images');
    $path = localImage('jpg');

    $existing = Article::factory()->create([
        'title' => 'Nieuwe stalling bij het station',
        'body' => 'Oude tekst',
    ]);

    ArticleSimplifier::shouldReceive('run')->once();
    ArticleQuestionGenerator::shouldReceive('run')->once();

    (new ProcessArticle(articlePayload($path)))->handle();

    expect(Article::query()->count())->toBe(1);

    $existing->refresh();

    expect($existing->original_body)->toBe("Eerste alinea.\nTweede alinea.");
    unlink($path);
});

it('does not keep the article when rewriting fails', function () {
    Storage::fake('article_images');
    $path = localImage('jpg');

    ArticleSimplifier::shouldReceive('run')
        ->once()
        ->andThrow(new RuntimeException('rewrite failed'));

    ArticleQuestionGenerator::shouldReceive('run')->never();

    expect(fn () => (new ProcessArticle(articlePayload($path)))->handle())
        ->toThrow(RuntimeException::class, 'rewrite failed');

    expect(Article::query()->count())->toBe(0);
    unlink($path);
});

it('does not keep the article when question generation fails', function () {
    Storage::fake('article_images');
    $path = localImage('jpg');

    ArticleSimplifier::shouldReceive('run')->once();
    ArticleQuestionGenerator::shouldReceive('run')
        ->once()
        ->andThrow(new RuntimeException('questions failed'));

    expect(fn () => (new ProcessArticle(articlePayload($path)))->handle())
        ->toThrow(RuntimeException::class, 'questions failed');

    expect(Article::query()->count())->toBe(0);
    unlink($path);
});
