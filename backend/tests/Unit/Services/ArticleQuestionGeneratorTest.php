<?php

use App\Models\Article;
use App\Models\StandardQuestion;
use App\Services\ArticleQuestionGenerator;
use Cloudstudio\Ollama\Facades\Ollama;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use JsonException;
use Mockery;
use RuntimeException;

uses(LazilyRefreshDatabase::class);

function fakeQuestionOllamaAsk(array $response, ?Closure $promptCheck = null): void
{
    $pending = Mockery::mock();
    $prompt = $pending->shouldReceive('prompt')->once();

    if ($promptCheck) {
        $prompt->withArgs($promptCheck);
    }

    $prompt->andReturnSelf();
    $pending->shouldReceive('format')->once()->andReturnSelf();
    $pending->shouldReceive('options')->once()->andReturnSelf();
    $pending->shouldReceive('think')->once()->with(false)->andReturnSelf();
    $pending->shouldReceive('ask')->once()->andReturn($response);

    Ollama::shouldReceive('agent')->once()->andReturn($pending);
}

it('reads the question instructions from storage', function () {
    $instructions = (new ArticleQuestionGenerator)->instructions();

    expect($instructions)
        ->toContain('Wat is Prinsjesdag?')
        ->toContain('herschreven tekst')
        ->toContain('Maximaal 3 vragen')
        ->toContain('lege lijst');
});

it('allows zero to three questions in the model response schema', function () {
    $schema = (new ArticleQuestionGenerator)->schema();

    expect($schema['type'])->toBe('object')
        ->and($schema['required'])->toBe(['questions'])
        ->and($schema['properties']['questions']['maxItems'])->toBe(3)
        ->and($schema['properties']['questions']['minItems'])->toBe(0)
        ->and($schema['additionalProperties'])->toBeFalse();
});

it('stores explanation questions for terms the rewritten article does not explain', function () {
    $article = Article::factory()->create([
        'title' => 'De koning leest de troonrede voor',
        'body' => '<p>Op Prinsjesdag leest de koning de troonrede voor.</p>',
        'original_title' => 'Troonrede op Prinsjesdag',
        'original_body' => 'Zijne Majesteit las de troonrede voor aan de Staten-Generaal.',
    ]);

    fakeQuestionOllamaAsk([
        'response' => json_encode([
            'questions' => [
                [
                    'question' => 'Wat is Prinsjesdag?',
                    'answer' => 'Prinsjesdag is de dag waarop de koning vertelt wat de regering volgend jaar wil doen.',
                ],
                [
                    'question' => 'Wat is de troonrede?',
                    'answer' => 'De troonrede is de toespraak van de koning over de plannen van de regering.',
                ],
            ],
        ]),
    ], function (string $prompt) {
        return str_contains($prompt, 'De koning leest de troonrede voor')
            && str_contains($prompt, 'Op Prinsjesdag leest de koning de troonrede voor.')
            && str_contains($prompt, 'Wat is Prinsjesdag?')
            && ! str_contains($prompt, 'Troonrede op Prinsjesdag')
            && ! str_contains($prompt, 'Zijne Majesteit las de troonrede voor aan de Staten-Generaal.');
    });

    (new ArticleQuestionGenerator)->run($article);

    expect($article->standardQuestions()->count())->toBe(2)
        ->and($article->standardQuestions()->pluck('question')->all())->toBe([
            'Wat is Prinsjesdag?',
            'Wat is de troonrede?',
        ]);
});

it('stores no questions when the rewritten article needs no extra explanation', function () {
    $article = Article::factory()->create([
        'title' => 'Nieuwe fietsenstalling is open',
        'body' => '<p>Er is plek voor 2000 fietsen bij het station.</p>',
    ]);

    fakeQuestionOllamaAsk([
        'response' => json_encode([
            'questions' => [],
        ]),
    ]);

    (new ArticleQuestionGenerator)->run($article);

    expect($article->standardQuestions()->count())->toBe(0);
});

it('keeps at most three questions when the model returns more', function () {
    $article = Article::factory()->create();

    fakeQuestionOllamaAsk([
        'response' => json_encode([
            'questions' => [
                ['question' => 'Vraag 1?', 'answer' => 'Antwoord 1.'],
                ['question' => 'Vraag 2?', 'answer' => 'Antwoord 2.'],
                ['question' => 'Vraag 3?', 'answer' => 'Antwoord 3.'],
                ['question' => 'Vraag 4?', 'answer' => 'Antwoord 4.'],
            ],
        ]),
    ]);

    (new ArticleQuestionGenerator)->run($article);

    expect($article->standardQuestions()->count())->toBe(3)
        ->and($article->standardQuestions()->pluck('question')->all())->not->toContain('Vraag 4?');
});

it('replaces earlier questions for the same article', function () {
    $article = Article::factory()->create();

    $old = new StandardQuestion;
    $old->forceFill([
        'article_id' => $article->id,
        'question' => 'Oude vraag?',
        'answer' => 'Oud antwoord.',
    ])->save();

    fakeQuestionOllamaAsk([
        'response' => json_encode([
            'questions' => [
                ['question' => 'Wat is Prinsjesdag?', 'answer' => 'De dag van de troonrede.'],
            ],
        ]),
    ]);

    (new ArticleQuestionGenerator)->run($article);

    expect($article->standardQuestions()->count())->toBe(1)
        ->and($article->standardQuestions()->first()->question)->toBe('Wat is Prinsjesdag?');
});

it('throws when the model returns an error', function () {
    $article = Article::factory()->create();

    fakeQuestionOllamaAsk([
        'error' => 'model unavailable',
    ]);

    expect(fn () => (new ArticleQuestionGenerator)->run($article))
        ->toThrow(RuntimeException::class, 'model unavailable');

    expect($article->standardQuestions()->count())->toBe(0);
});

it('throws when the model response is not valid json', function () {
    $article = Article::factory()->create();

    fakeQuestionOllamaAsk([
        'response' => 'dit is geen json',
    ]);

    expect(fn () => (new ArticleQuestionGenerator)->run($article))
        ->toThrow(JsonException::class);
});
