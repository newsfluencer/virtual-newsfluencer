<?php

namespace Database\Factories;

use App\Models\Article;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(),
            'body' => $this->faker->paragraphs(5, true),
            'original_title' => $this->faker->sentence(),
            'original_body' => $this->faker->paragraphs(5, true),
            'url' => $this->faker->url(),
            'source_title' => $this->faker->sentence(),
            'image' => $this->faker->imageUrl(),
            'published_at' => $this->faker->date(),
        ];
    }
}
