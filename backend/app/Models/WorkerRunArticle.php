<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['worker_run_id', 'article_id', 'source_url_hash', 'title', 'payload', 'status', 'attempts', 'message', 'started_at', 'finished_at', 'translation_started_at', 'translation_duration_ms', 'last_translation_duration_ms', 'a2_title', 'a2_body', 'a2_provider', 'a2_model', 'a2_duration_ms'])]
class WorkerRunArticle extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['translation_started_at' => 'datetime', 'translation_duration_ms' => 'integer', 'last_translation_duration_ms' => 'integer', 'a2_duration_ms' => 'integer', 'payload' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(WorkerRun::class, 'worker_run_id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
