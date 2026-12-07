<?php

namespace Database\Factories;

use App\Models\WorkerRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkerRun> */
class WorkerRunFactory extends Factory
{
    public function definition(): array
    {
        return ['source' => 'manual', 'requested_count' => 10, 'status' => 'queued'];
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => 'completed', 'fetched_at' => now(), 'finished_at' => now()]);
    }
}
