<?php

namespace App\Http\Resources;

use App\Models\WorkerRun;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkerRunResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $total = (int) $this->items_count;
        $completed = (int) $this->completed_count;
        $skipped = (int) $this->skipped_count;
        $failed = (int) $this->failed_count;
        $terminal = ! in_array($this->status, WorkerRun::ACTIVE_STATUSES, true);

        return [
            'id' => $this->id,
            'source' => $this->source,
            'provider' => $this->provider,
            'model' => $this->model,
            'retranslate' => $this->retranslate,
            'prompt' => $this->whenLoaded('items', fn () => $this->prompt),
            'system_prompt' => $this->whenLoaded('items', fn () => $this->system_prompt),
            'llm_duration_ms' => $this->llm_duration_ms === null && $this->model === null ? null : (int) ($this->llm_duration_ms ?? 0),
            'elapsed_duration_ms' => $this->started_at === null ? null : max(0, (int) $this->started_at->diffInMilliseconds($this->finished_at ?? now())),
            'status' => $this->status,
            'requested_count' => $this->requested_count,
            'fetched_count' => $this->fetched_count,
            'total' => $total,
            'completed_count' => $completed,
            'skipped_count' => $skipped,
            'failed_count' => $failed,
            'pending_count' => max(0, $total - $completed - $skipped - $failed),
            'progress' => $terminal ? 100 : ($this->fetched_at === null ? 0 : (int) round(20 + 80 * ($completed + $skipped + $failed) / max(1, $total))),
            'created_at' => $this->created_at,
            'started_at' => $this->started_at,
            'fetched_at' => $this->fetched_at,
            'finished_at' => $this->finished_at,
            'error' => $this->error,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'title' => $item->title,
                'status' => $item->status,
                'attempts' => $item->attempts,
                'translation_duration_ms' => $item->translation_duration_ms,
                'last_translation_duration_ms' => $item->last_translation_duration_ms,
                'translation_started_at' => $item->translation_started_at,
                'a2_provider' => $item->a2_provider,
                'a2_model' => $item->a2_model,
                'a2_duration_ms' => $item->a2_duration_ms,
                'message' => $item->message,
                'started_at' => $item->started_at,
                'finished_at' => $item->finished_at,
                'article_id' => $item->article_id,
                'original_body' => $item->article?->body,
                'a2_title' => $item->a2_title ?? ($this->model === null ? $item->article?->a2_title : null),
                'a2_body' => $item->a2_body ?? ($this->model === null ? $item->article?->a2_body : null),
                'url' => $item->article?->url,
                'source_title' => $item->article?->source_title,
            ])),
        ];
    }
}
