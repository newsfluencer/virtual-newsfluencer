<?php

namespace App\Services;

use App\Jobs\FetchArticles;
use App\Models\WorkerRun;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use LogicException;

class WorkerRuns
{
    public function __construct(private LlmProviders $providers) {}

    public function start(int $count, string $source = 'manual', bool $fetchNow = false, ?string $provider = null, ?string $model = null, bool $retranslate = false, ?string $prompt = null): WorkerRun
    {
        $run = Cache::lock('worker-run-start', 10)->block(3, function () use ($count, $source, $provider, $model, $retranslate, $prompt): WorkerRun {
            if (WorkerRun::whereIn('status', WorkerRun::ACTIVE_STATUSES)->exists()) {
                throw new LogicException('A run is already active. Wait for it to finish before starting another.');
            }

            $selection = $this->providers->selection($provider ?? config('services.llm.provider', 'ollama'), $model);

            $instructions = trim($prompt ?? $this->providers->connection($selection['provider'])['prompt']);
            Validator::make(['prompt' => $instructions], ['prompt' => ['required', 'string', 'max:10000']])->validate();

            return WorkerRun::create(['requested_count' => $count, 'source' => $source, 'provider' => $selection['provider'], 'model' => $selection['model'], 'retranslate' => $retranslate, 'prompt' => $instructions, 'system_prompt' => SimplifyArticle::systemPrompt($instructions)]);
        });

        try {
            if ($fetchNow) {
                FetchArticles::dispatchSync($run->id);
            } else {
                FetchArticles::dispatch($run->id);
            }
        } catch (\Throwable $exception) {
            $run->update(['status' => 'failed', 'finished_at' => now(), 'error' => 'The run could not be queued. Check the worker connection.']);
            throw $exception;
        }

        return $run->refresh();
    }
}
