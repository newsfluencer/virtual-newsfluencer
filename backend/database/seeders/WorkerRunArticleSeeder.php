<?php

namespace Database\Seeders;

use App\Models\WorkerRun;
use App\Models\WorkerRunArticle;
use Illuminate\Database\Seeder;

class WorkerRunArticleSeeder extends Seeder
{
    public function run(): void
    {
        $run = WorkerRun::factory()->completed()->create(['fetched_count' => 2]);
        WorkerRunArticle::factory()->count(2)->create([
            'worker_run_id' => $run->id,
            'status' => 'skipped',
            'message' => 'Demo record.',
            'finished_at' => now(),
        ]);
    }
}
