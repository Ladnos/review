<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'key' => fake()->unique()->uuid(),
            'type' => 'theory',
            'question' => fake()->sentence().'?',
            'answer' => fake()->paragraph(),
            'level' => 'middle',
            'position' => 0,
            'box' => 0,
        ];
    }

    public function due(): static
    {
        return $this->state(['due_at' => now()->subDay(), 'box' => 1]);
    }

    public function learned(): static
    {
        return $this->state(['learned_at' => now()]);
    }
}
