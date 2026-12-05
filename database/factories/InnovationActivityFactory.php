<?php

namespace Database\Factories;

use App\Enums\InnovationStatus;
use App\Models\Innovation;
use App\Models\InnovationActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InnovationActivity>
 */
class InnovationActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'innovation_id' => Innovation::factory(),
            'actor_user_id' => User::factory(),
            'event_type' => fake()->randomElement([
                'innovation_created',
                'status_changed',
                'description_updated',
                'anticipated_release_date_changed',
                'innovation_archived',
                'innovation_restored',
            ]),
            'occurred_at' => now('UTC'),
            'details' => function (array $attributes): ?array {
                return match ($attributes['event_type']) {
                    'status_changed' => [
                        'old' => InnovationStatus::Planned->value,
                        'new' => InnovationStatus::InProgress->value,
                    ],
                    'anticipated_release_date_changed' => [
                        'old' => '2026-01-01',
                        'new' => '2026-02-01',
                    ],
                    default => null,
                };
            },
        ];
    }
}
