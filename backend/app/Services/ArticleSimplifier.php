<?php

namespace App\Services;

use App\Models\Article;
use Cloudstudio\Ollama\Facades\Ollama;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

class ArticleSimplifier
{
    /**
     * @return string
     * @throws FileNotFoundException
     */
    public function instructions(): string
    {
        return File::get(storage_path('instructions/article.md'));
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'title' => [
                    'type' => 'string',
                    'maxLength' => 255,
                ],
                'body' => [
                    'type' => 'string',
                ],
            ],
            'required' => ['title', 'body'],
            'additionalProperties' => false,
        ];
    }

    /**
     * @param Article $article
     * @return void
     * @throws FileNotFoundException
     * @throws JsonException
     */
    public function run(Article $article): void
    {
        $response = Ollama::agent($this->instructions())
            ->prompt(
                "Herschrijf de volgende tekst naar Nederlands op A2-niveau.\n\n"
                . "Originele titel:\n"
                . $article->title . "\n\n"
                . "Originele tekst:\n"
                . $article->body
            )
            ->format($this->schema())
            ->options([
                'temperature' => 0.2,
                'num_predict' => 6000,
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

        $article->update([
            'title' => $result['title'],
            'body' => $result['body'],
        ]);
    }

}
