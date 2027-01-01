<?php

namespace App\Jobs;

use App\Facades\ArticleQuestionGenerator;
use App\Facades\ArticleSimplifier;
use App\Models\Article;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProcessArticle implements ShouldQueue
{
    use Queueable;

    private array $article;

    /**
     * Create a new job instance.
     */
    public function __construct(array $article)
    {
        $this->article = $article;
    }

    /**
     * @throws Throwable
     */
    public function handle(): void
    {
        // Start a transaction so if one process fails, it doesn't insert anything into the database.
        DB::transaction(function () {
            $article = Article::updateOrCreate(
                ['title' => $this->article['title']],
                [
                    'body' => nl2br($this->article['body']),
                    'original_title' => $this->article['title'],
                    'original_body' => $this->article['body'],
                    'url' => $this->article['url'],
                    'source_title' => $this->article['source']['title'],
                    'image' => $this->processImage($this->article['image']),
                    'published_at' => $this->article['dateTimePub'],
                ]
            );

            ArticleSimplifier::run($article);

            $article->refresh();

            ArticleQuestionGenerator::run($article);
        });
    }

    public function processImage(string $uri): string
    {
        $imageContents = file_get_contents($uri);

        $extension = pathinfo(parse_url($uri, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';

        $imageName = Str::uuid()->toString().'.'.$extension;

        Storage::disk('article_images')->put($imageName, $imageContents);

        return $imageName;
    }
}
