<?php

namespace Database\Factories;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => fake()->randomElement(['maintenance', 'utilities', 'cleaning', 'repairs', 'rates', 'other']),
            'description' => fake()->sentence(3),
            'amount' => fake()->randomFloat(2, 100, 20000),
            'expense_date' => fake()->date(),
            'payment_method' => fake()->randomElement(['cash', 'mpesa', 'bank']),
        ];
    }
}
