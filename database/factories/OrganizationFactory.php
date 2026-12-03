<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\OrganizationType;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999),
            'type' => fake()->randomElement(OrganizationType::cases()),
            'city' => 'Casablanca',
            'status' => AccountStatus::Approved,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => ['status' => AccountStatus::Pending]);
    }
}
