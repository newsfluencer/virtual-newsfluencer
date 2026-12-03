<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'body', 'url', 'source_title', 'image', 'published_at', 'source_url_hash', 'original_payload', 'a2_title', 'a2_body', 'simplified_at', 'translation_provider', 'translation_model', 'translation_duration_ms'])]
class Article extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'translation_duration_ms' => 'integer',
            'original_payload' => 'array',
            'published_at' => 'datetime',
            'simplified_at' => 'datetime',
        ];
    }

    public function standardQuestions()
    {
        return $this->hasMany(StandardQuestion::class);
    }
}
