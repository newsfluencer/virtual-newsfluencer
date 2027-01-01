<?php

namespace App\Services;

use App\Models\Article;
use Cloudstudio\Ollama\Facades\Ollama;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

class ArticleQuestionGenerator
{
    /**
     * @throws FileNotFoundException
     */
    public function instructions(): string
    {
        return File::get(storage_path('instructions/questions.md'));
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'questions' => [
                    'type' => 'array',
                    'minItems' => 0,
                    'maxItems' => 3,
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'question' => [
                                'type' => 'string',
                            ],
                            'answer' => [
                                'type' => 'string',
                            ],
                        ],
                        'required' => ['question', 'answer'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['questions'],
            'additionalProperties' => false,
        ];
    }

    /**
     * @throws FileNotFoundException
     * @throws JsonException
     */
    public function run(Article $article): void
    {
        $response = Ollama::agent($this->instructions())
            ->prompt(
                "Maak maximaal 3 standaardvragen bij dit herschreven artikel.\n\n"
                ."Voeg alleen een vraag toe als een begrip in de tekst staat, maar daar niet wordt uitgelegd.\n"
                ."Voorbeeld: de tekst noemt Prinsjesdag zonder uitleg. Dan is de vraag: Wat is Prinsjesdag?\n"
                ."Maak geen vragen waarvan het antwoord al in de tekst staat.\n"
                ."Als er niets uit te leggen is, geef dan een lege lijst terug.\n\n"
                ."Herschreven titel:\n"
                .$article->title."\n\n"
                ."Herschreven tekst:\n"
                .$article->body
            )
            ->format($this->schema())
            ->options([
                'temperature' => 0.2,
                'num_predict' => 1500,
                'num_ctx' => 32768,
            ])
            ->think(false)
            ->ask();

        if (! empty($response['error'])) {
            throw new RuntimeException($response['error']);
        }

        $result = json_decode(
            preg_replace('/[\x00-\x1F]+/', ' ', $response['response'] ?? ''),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $questions = collect($result['questions'] ?? [])
            ->map(fn (array $item) => [
                'question' => trim((string) ($item['question'] ?? '')),
                'answer' => trim((string) ($item['answer'] ?? '')),
            ])
            ->filter(fn (array $item) => $item['question'] !== '' && $item['answer'] !== '')
            ->take(3)
            ->values();

        $article->standardQuestions()->delete();

        foreach ($questions as $question) {
            $article->standardQuestions()->create($question);
        }
    }
}
