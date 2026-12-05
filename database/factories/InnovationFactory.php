<?php

namespace Database\Factories;

use App\Enums\InnovationPriority;
use App\Enums\InnovationStatus;
use App\Enums\InnovationType;
use App\Models\Innovation;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<Innovation>
 */
class InnovationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'owning_team_id' => Team::factory(),
            'created_by_user_id' => User::factory(),
            'responsible_user_id' => fake()->boolean(30) ? User::factory() : null,
            'type' => fake()->randomElement(InnovationType::cases())->value,
            'status' => fake()->randomElement(InnovationStatus::cases())->value,
            'priority' => fake()->optional()->randomElement(InnovationPriority::cases())?->value,
            'start_date' => fake()->optional(0.7)->dateTimeBetween('-1 year', '+1 year')?->format('Y-m-d'),
            'anticipated_release_date' => function (array $attributes): ?string {
                $startDate = $attributes['start_date'] ?? null;
                $releaseDate = $startDate === null
                    ? fake()->optional(0.7)->dateTimeBetween('-1 year', '+2 years')
                    : fake()->optional(0.7)->dateTimeBetween($startDate, '+2 years');

                return $releaseDate?->format('Y-m-d');
            },
            'archived_at' => null,
            'archived_by_user_id' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Innovation $innovation): void {
            if ($innovation->responsible_user_id === null) {
                return;
            }

            DB::table('team_memberships')->insertOrIgnore([
                'user_id' => $innovation->responsible_user_id,
                'team_id' => $innovation->owning_team_id,
            ]);
        });
    }

    public function withResponsiblePerson(): static
    {
        return $this->state(fn (array $attributes) => [
            'responsible_user_id' => User::factory(),
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'archived_at' => now('UTC'),
            'archived_by_user_id' => User::factory(),
        ]);
    }
}
