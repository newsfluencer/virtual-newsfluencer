<?php

namespace Database\Seeders;

use App\Models\WorkerRun;
use Illuminate\Database\Seeder;

class WorkerRunSeeder extends Seeder
{
    public function run(): void
    {
        WorkerRun::factory()->completed()->create();
    }
}
