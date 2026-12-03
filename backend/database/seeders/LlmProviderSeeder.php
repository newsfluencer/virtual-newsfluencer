<?php

namespace Database\Seeders;

use App\Models\LlmProvider;
use Illuminate\Database\Seeder;

class LlmProviderSeeder extends Seeder
{
    public function run(): void
    {
        LlmProvider::firstOrCreate(['slug' => 'ollama'], ['model' => config('services.ollama.model')]);
    }
}
