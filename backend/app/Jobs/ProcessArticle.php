<?php

namespace App\Jobs;

use App\Models\Article;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
     * Execute the job.
     */
    public function handle(): void
    {
        Article::updateOrCreate([
            'title' => $this->article['title'],
        ], [
            'body' => nl2br($this->article['body']),
            'url' => $this->article['url'],
            'source_title' => $this->article['source']['title'],
            'image' => $this->processImage($this->article['image']),
            'published_at' => $this->article['dateTimePub'],
        ]);
    }

    public function processImage(string $uri): string
    {
        $imageContents = file_get_contents($uri);

        $extension = pathinfo(parse_url($uri, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';

        $imageName = Str::uuid()->toString() . '.' . $extension;

        Storage::disk('article_images')->put($imageName, $imageContents);

        return $imageName;
    }
}
