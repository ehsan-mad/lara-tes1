<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Arr;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
    $status = Arr::random(['pending', 'in_progress', 'completed']);
    $completedAt = $status === 'completed' ? $this->faker->dateTimeBetween('-1 week', '+1 week') : null;
    $dueDate = $this->faker->optional()->dateTimeBetween('now', '+2 months');

        return [
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->boolean(70) ? $this->faker->paragraph() : null,
            'status' => $status,
            'priority' => $this->faker->numberBetween(1, 5),
            'due_date' => $dueDate ? $dueDate->format('Y-m-d') : null,
            'user_id' => $this->faker->boolean(40) ? User::factory() : null,
            'completed_at' => $completedAt,
        ];
    }
}
