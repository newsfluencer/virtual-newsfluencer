<?php

namespace App\Jobs;

use App\Models\WorkerRun;
use App\Services\News;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

class FetchArticles implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 360;

    public int $uniqueFor = 86400;

    public function __construct(public int $runId) {}

    public function uniqueId(): string
    {
        return (string) $this->runId;
    }

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(News $news): void
    {
        $run = WorkerRun::findOrFail($this->runId);

        if (! in_array($run->status, WorkerRun::ACTIVE_STATUSES, true)) {
            return;
        }

        try {
            if ($run->fetched_at === null) {
                $run->update(['status' => 'fetching', 'started_at' => $run->started_at ?? now(), 'error' => null]);
                $articles = $news->getArticles($run->requested_count);

                DB::transaction(function () use ($run, $articles): void {
                    foreach ($articles as $article) {
                        $valid = ! Validator::make($article, [
                            'title' => ['required', 'string', 'max:255', 'not_in:[Removed]'],
                            'url' => ['required', 'url:http,https'],
                            'publishedAt' => ['required', 'date'],
                            'source.name' => ['nullable', 'string', 'max:255'],
                            'description' => ['nullable', 'string'],
                            'content' => ['nullable', 'string'],
                            'urlToImage' => ['nullable', 'url:http,https'],
                        ])->fails();
                        $valid = $valid && trim(($article['description'] ?? '').($article['content'] ?? '')) !== '';

                        $run->items()->firstOrCreate([
                            'source_url_hash' => hash('sha256', $article['url'] ?? json_encode($article)),
                        ], [
                            'title' => is_string($article['title'] ?? null) ? $article['title'] : 'Unavailable article',
                            'payload' => $article,
                            'status' => $valid ? 'queued' : 'skipped',
                            'message' => $valid ? null : 'Missing or invalid source data.',
                            'finished_at' => $valid ? null : now(),
                        ]);
                    }

                    $run->update(['fetched_count' => count($articles), 'fetched_at' => now(), 'status' => 'translating', 'error' => null]);
                });
            }

            foreach ($run->items()->whereIn('status', ['queued', 'retrying'])->get() as $item) {
                ProcessArticle::dispatch($item->payload, $item->id);
            }

            $run->refreshProgress();
        } catch (Throwable $exception) {
            $run->update(['status' => 'retrying_fetch', 'error' => 'Fetching or queueing articles failed. The worker will retry automatically.']);
            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        WorkerRun::whereKey($this->runId)->update([
            'status' => 'failed',
            'finished_at' => now(),
            'error' => 'The import failed after all retries. Check the worker logs and API configuration.',
        ]);
    }
}
