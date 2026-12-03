<?php

namespace Database\Factories;

use App\Models\LlmProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LlmProvider> */
class LlmProviderFactory extends Factory
{
    public function definition(): array
    {
        return ['slug' => 'fontys', 'base_url' => 'https://llm.example.com/v1', 'model' => 'test-model', 'api_key' => 'test-secret'];
    }
}
