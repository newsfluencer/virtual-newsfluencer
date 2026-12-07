<?php

namespace App\Http\Controllers;

use App\Http\Resources\WorkerRunResource;
use App\Models\Article;
use App\Models\WorkerRun;
use App\Services\WorkerRuns;
use Cron\CronExpression;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use LogicException;

class AdminWorkerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['run_id' => ['nullable', 'integer', 'exists:worker_runs,id']]);
        $runs = WorkerRun::withCount([
            'items',
            'items as completed_count' => fn ($query) => $query->where('status', 'completed'),
            'items as skipped_count' => fn ($query) => $query->where('status', 'skipped'),
            'items as failed_count' => fn ($query) => $query->where('status', 'failed'),
        ])->withSum('items as llm_duration_ms', 'translation_duration_ms')->latest('id')->limit(20)->get();
        $run = $request->filled('run_id') ? $runs->firstWhere('id', $request->integer('run_id')) : $runs->first();

        if ($run === null && $request->filled('run_id')) {
            $run = WorkerRun::withCount([
                'items',
                'items as completed_count' => fn ($query) => $query->where('status', 'completed'),
                'items as skipped_count' => fn ($query) => $query->where('status', 'skipped'),
                'items as failed_count' => fn ($query) => $query->where('status', 'failed'),
            ])->withSum('items as llm_duration_ms', 'translation_duration_ms')->findOrFail($request->integer('run_id'));
        }

        $heartbeat = Cache::get('article-worker-heartbeat');
        $heartbeat = is_string($heartbeat) ? $heartbeat : null;
        $busyUntil = Cache::get('article-worker-busy-until');
        $busyUntil = is_string($busyUntil) ? $busyUntil : null;
        $busy = $busyUntil !== null && now()->lessThan($busyUntil);
        $online = $busy || ($heartbeat !== null && now()->diffInSeconds($heartbeat, true) < 15);
        $timezone = config('services.news.timezone');
        $nextRun = (new CronExpression(config('services.news.schedule')))->getNextRunDate('now', 0, false, $timezone);

        return response()->json([
            'worker' => ['state' => $online ? ($busy ? 'busy' : 'idle') : 'offline', 'last_seen_at' => $heartbeat],
            'schedule' => ['next_run_at' => $nextRun->format(DATE_ATOM), 'timezone' => $timezone],
            'library' => ['total' => Article::count(), 'a2' => Article::whereNotNull('simplified_at')->count()],
            'active_run_id' => $runs->first(fn ($item) => in_array($item->status, WorkerRun::ACTIVE_STATUSES, true))?->id,
            'run' => $run === null ? null : (new WorkerRunResource($run->load('items.article')))->resolve($request),
            'runs' => WorkerRunResource::collection($runs)->resolve($request),
        ]);
    }

    public function store(Request $request, WorkerRuns $runs): JsonResponse
    {
        $data = $request->validate([
            'article_count' => ['required', 'integer', 'min:1', 'max:100'],
            'provider' => ['sometimes', 'string', 'in:ollama,gemini,fontys'],
            'model' => ['sometimes', 'nullable', 'string', 'max:200'],
            'retranslate' => ['sometimes', 'boolean'],
            'prompt' => ['sometimes', 'required', 'string', 'max:10000'],
        ]);

        try {
            $run = $runs->start((int) $data['article_count'], provider: $data['provider'] ?? null, model: $data['model'] ?? null, retranslate: $data['retranslate'] ?? false, prompt: $data['prompt'] ?? null);
        } catch (LogicException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }

        return response()->json(['id' => $run->id, 'status' => $run->status], 202);
    }
}
