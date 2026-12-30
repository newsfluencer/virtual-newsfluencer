<?php

use App\Models\Article;
use App\Models\StandardQuestion;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('stores the article fields the api and rewriter use', function () {
    $article = Article::factory()->create([
        'title' => 'Korte titel',
        'body' => 'Korte tekst',
        'original_title' => 'Originele titel',
        'original_body' => 'Originele tekst',
        'url' => 'https://nos.nl/artikel/1',
        'source_title' => 'NOS',
        'image' => 'foto.jpg',
        'published_at' => '2026-11-30 09:00:00',
    ]);

    $article->refresh();

    expect($article->title)->toBe('Korte titel')
        ->and($article->body)->toBe('Korte tekst')
        ->and($article->original_title)->toBe('Originele titel')
        ->and($article->original_body)->toBe('Originele tekst')
        ->and($article->url)->toBe('https://nos.nl/artikel/1')
        ->and($article->source_title)->toBe('NOS')
        ->and($article->image)->toBe('foto.jpg');
});

it('returns the standard questions that belong to the article', function () {
    $article = Article::factory()->create();
    $other = Article::factory()->create();

    $question = new StandardQuestion;
    $question->forceFill([
        'article_id' => $article->id,
        'question' => 'Wat is er gebeurd?',
        'answer' => 'Er is een stalling open.',
    ])->save();

    $otherQuestion = new StandardQuestion;
    $otherQuestion->forceFill([
        'article_id' => $other->id,
        'question' => 'Andere vraag?',
        'answer' => 'Ander antwoord.',
    ])->save();

    expect($article->standardQuestions)->toHaveCount(1)
        ->and($article->standardQuestions->first()->question)->toBe('Wat is er gebeurd?');
});
