<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['source', 'requested_count', 'status', 'fetched_count', 'started_at', 'fetched_at', 'finished_at', 'error', 'provider', 'model', 'retranslate', 'prompt', 'system_prompt'])]
class WorkerRun extends Model
{
    use HasFactory;

    public const ACTIVE_STATUSES = ['queued', 'fetching', 'retrying_fetch', 'translating'];

    protected function casts(): array
    {
        return [
            'retranslate' => 'boolean',
            'requested_count' => 'integer',
            'fetched_count' => 'integer',
            'started_at' => 'datetime',
            'fetched_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(WorkerRunArticle::class);
    }

    public function refreshProgress(): void
    {
        $this->refresh();

        if ($this->fetched_at === null) {
            return;
        }

        $pending = $this->items()->whereNotIn('status', ['completed', 'skipped', 'failed'])->exists();
        $failed = $this->items()->where('status', 'failed')->exists();

        $this->update([
            'status' => $pending ? 'translating' : ($failed ? 'completed_with_errors' : 'completed'),
            'finished_at' => $pending ? null : ($this->finished_at ?? now()),
        ]);
    }
}
