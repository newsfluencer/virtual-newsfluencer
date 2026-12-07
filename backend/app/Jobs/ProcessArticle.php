<?php

namespace App\Jobs;

use App\Models\Article;
use App\Models\WorkerRunArticle;
use App\Services\SimplifyArticle;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessArticle implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 360;

    public int $uniqueFor = 86400;

    /** @param array<string, mixed> $article */
    public function __construct(public array $article, public ?int $runArticleId = null) {}

    public function uniqueId(): string
    {
        return hash('sha256', $this->article['url']).($this->runArticleId === null ? '' : ':'.$this->runArticleId);
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(SimplifyArticle $simplifier): void
    {
        $item = $this->runArticleId === null ? null : WorkerRunArticle::findOrFail($this->runArticleId);

        if ($item !== null && in_array($item->status, ['completed', 'skipped', 'failed'], true)) {
            return;
        }

        $item?->update(['status' => 'saving', 'started_at' => $item->started_at ?? now(), 'attempts' => $this->attempts(), 'message' => null]);

        try {
            $article = Article::firstOrCreate([
                'source_url_hash' => hash('sha256', $this->article['url']),
            ], [
                'title' => $this->article['title'],
                'body' => trim(implode("\n\n", array_filter([
                    $this->article['description'] ?? null,
                    $this->article['content'] ?? null,
                ]))),
                'url' => $this->article['url'],
                'source_title' => $this->article['source']['name'] ?? 'Unknown',
                'image' => $this->article['urlToImage'] ?? '',
                'published_at' => Carbon::parse($this->article['publishedAt'])->utc(),
                'original_payload' => $this->article,
            ]);

            if ($article->simplified_at !== null && ! ($item?->run->retranslate ?? false)) {
                $item?->update(['status' => 'skipped', 'article_id' => $article->id, 'finished_at' => now(), 'message' => 'Already converted; existing A2 version kept.', 'a2_title' => $article->a2_title, 'a2_body' => $article->a2_body, 'a2_provider' => $article->translation_provider, 'a2_model' => $article->translation_model, 'a2_duration_ms' => $article->translation_duration_ms]);
                $item?->run->refreshProgress();

                return;
            }

            $provider = $item?->run->provider ?? config('services.llm.provider', 'ollama');
            $model = $item?->run->model;
            $model ??= $simplifier->defaultModel($provider);
            $item?->update(['status' => 'translating', 'article_id' => $article->id, 'translation_started_at' => now()]);
            $started = hrtime(true);
            try {
                $simplified = $simplifier->simplify($article->title, $article->body, $provider, $model, $item?->run->system_prompt);
            } finally {
                $duration = max(0, (int) round((hrtime(true) - $started) / 1_000_000));
                $item?->update([
                    'translation_duration_ms' => ($item->translation_duration_ms ?? 0) + $duration,
                    'last_translation_duration_ms' => $duration,
                ]);
            }
            $item?->update(['status' => 'saving_a2']);
            $article->update([
                'a2_title' => $simplified['title'],
                'a2_body' => $simplified['body'],
                'simplified_at' => now(),
                'translation_provider' => $provider, 'translation_model' => $model, 'translation_duration_ms' => $duration,
            ]);
            $item?->update(['status' => 'completed', 'finished_at' => now(), 'message' => null, 'a2_title' => $simplified['title'], 'a2_body' => $simplified['body'], 'a2_provider' => $provider, 'a2_model' => $model, 'a2_duration_ms' => $duration]);
            $item?->run->refreshProgress();
        } catch (Throwable $exception) {
            $item?->update(['status' => 'retrying', 'message' => 'Conversion failed. Retrying automatically.']);
            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        if ($this->runArticleId === null) {
            return;
        }

        $item = WorkerRunArticle::find($this->runArticleId);
        $item?->update(['status' => 'failed', 'finished_at' => now(), 'message' => 'Conversion failed after all retries. Check the worker logs.']);
        $item?->run->refreshProgress();
    }
}
