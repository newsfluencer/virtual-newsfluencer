<?php

namespace Database\Factories;

use App\Models\WorkerRun;
use App\Models\WorkerRunArticle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkerRunArticle> */
class WorkerRunArticleFactory extends Factory
{
    public function definition(): array
    {
        $url = fake()->unique()->url();
        $title = fake()->sentence();

        return [
            'worker_run_id' => WorkerRun::factory(),
            'source_url_hash' => hash('sha256', $url),
            'title' => $title,
            'status' => 'queued',
            'payload' => [
                'title' => $title,
                'description' => fake()->paragraph(),
                'content' => null,
                'url' => $url,
                'publishedAt' => now()->toIso8601String(),
                'source' => ['name' => 'Test news'],
                'urlToImage' => null,
            ],
        ];
    }
}
