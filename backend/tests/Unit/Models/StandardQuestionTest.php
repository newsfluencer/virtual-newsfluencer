<?php

use App\Models\Article;
use App\Models\StandardQuestion;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('belongs to the article it explains', function () {
    $article = Article::factory()->create([
        'title' => 'Stalling is open',
    ]);

    $question = new StandardQuestion;
    $question->forceFill([
        'article_id' => $article->id,
        'question' => 'Wat is er open?',
        'answer' => 'De fietsenstalling.',
    ])->save();

    expect($question->article)->not->toBeNull()
        ->and($question->article->is($article))->toBeTrue()
        ->and($question->article->title)->toBe('Stalling is open');
});
