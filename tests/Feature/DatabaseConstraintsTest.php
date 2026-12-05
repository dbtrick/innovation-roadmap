<?php

use App\Enums\InnovationPriority;
use App\Enums\InnovationStatus;
use App\Enums\InnovationType;
use App\Models\Innovation;
use App\Models\InnovationActivity;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

function constraintInnovationAttributes(array $overrides = []): array
{
    $team = Team::factory()->create();
    $creator = User::factory()->create();

    return array_merge([
        'title' => 'Constraint test innovation',
        'description' => 'Test description.',
        'owning_team_id' => $team->id,
        'created_by_user_id' => $creator->id,
        'type' => InnovationType::Application->value,
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides);
}

test('SQLite test connections enforce foreign keys', function () {
    expect(DB::connection()->getDriverName())->toBe('sqlite')
        ->and((int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys)->toBe(1);
});

test('team memberships require existing users and teams and reject duplicates', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $membership = ['user_id' => $user->id, 'team_id' => $team->id];

    DB::table('team_memberships')->insert($membership);

    $this->assertDatabaseHas('team_memberships', $membership);
    expect(fn () => DB::table('team_memberships')->insert($membership))
        ->toThrow(QueryException::class)
        ->and(fn () => DB::table('team_memberships')->insert([
            'user_id' => 987654321,
            'team_id' => $team->id,
        ]))->toThrow(QueryException::class)
        ->and(fn () => DB::table('team_memberships')->insert([
            'user_id' => $user->id,
            'team_id' => 987654321,
        ]))->toThrow(QueryException::class);
});

test('manager assignments require membership and membership alone is not management authority', function () {
    $manager = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    DB::table('team_memberships')->insert([
        'user_id' => $member->id,
        'team_id' => $team->id,
    ]);

    expect(fn () => DB::table('team_manager_assignments')->insert([
        'user_id' => $manager->id,
        'team_id' => $team->id,
    ]))->toThrow(QueryException::class)
        ->and($member->managedTeams)->toBeEmpty();

    DB::table('team_memberships')->insert([
        'user_id' => $manager->id,
        'team_id' => $team->id,
    ]);
    $assignment = ['user_id' => $manager->id, 'team_id' => $team->id];
    DB::table('team_manager_assignments')->insert($assignment);

    $this->assertDatabaseHas('team_manager_assignments', $assignment);
    expect($manager->managedTeams()->whereKey($team->id)->exists())->toBeTrue()
        ->and(fn () => DB::table('team_manager_assignments')->insert($assignment))
        ->toThrow(QueryException::class);
});

test('innovations require an existing owner team and creator and default to Planned', function () {
    $attributes = constraintInnovationAttributes();
    $innovationId = DB::table('innovations')->insertGetId($attributes);

    expect(DB::table('innovations')->where('id', $innovationId)->value('status'))->toBe('Planned');

    expect(fn () => DB::table('innovations')->insert(constraintInnovationAttributes([
        'owning_team_id' => null,
    ])))->toThrow(QueryException::class)
        ->and(fn () => DB::table('innovations')->insert(constraintInnovationAttributes([
            'owning_team_id' => 987654321,
        ])))->toThrow(QueryException::class)
        ->and(fn () => DB::table('innovations')->insert(constraintInnovationAttributes([
            'created_by_user_id' => 987654321,
        ])))->toThrow(QueryException::class);
});

test('responsible people must be members of the innovation owning team', function () {
    $ownerTeam = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $creator = User::factory()->create();
    $responsiblePerson = User::factory()->create();

    DB::table('team_memberships')->insert([
        'user_id' => $responsiblePerson->id,
        'team_id' => $otherTeam->id,
    ]);

    expect(fn () => DB::table('innovations')->insert(constraintInnovationAttributes([
        'owning_team_id' => $ownerTeam->id,
        'created_by_user_id' => $creator->id,
        'responsible_user_id' => $responsiblePerson->id,
    ])))->toThrow(QueryException::class);

    DB::table('team_memberships')->insert([
        'user_id' => $responsiblePerson->id,
        'team_id' => $ownerTeam->id,
    ]);

    $innovationId = DB::table('innovations')->insertGetId(constraintInnovationAttributes([
        'owning_team_id' => $ownerTeam->id,
        'created_by_user_id' => $creator->id,
        'responsible_user_id' => $responsiblePerson->id,
    ]));

    $this->assertDatabaseHas('innovations', [
        'id' => $innovationId,
        'responsible_user_id' => $responsiblePerson->id,
        'owning_team_id' => $ownerTeam->id,
    ]);
});

test('innovation enum casts accept approved values and reject unapproved values', function () {
    foreach (InnovationStatus::cases() as $status) {
        $innovation = new Innovation;
        $innovation->fill(['status' => $status->value]);

        expect($innovation->status)->toBe($status);
    }

    foreach (InnovationType::cases() as $type) {
        $innovation = new Innovation;
        $innovation->fill(['type' => $type->value]);

        expect($innovation->type)->toBe($type);
    }

    foreach (InnovationPriority::cases() as $priority) {
        $innovation = new Innovation;
        $innovation->fill(['priority' => $priority->value]);

        expect($innovation->priority)->toBe($priority);
    }

    foreach (['status', 'type', 'priority'] as $field) {
        $innovation = new Innovation;

        expect(fn () => $innovation->fill([$field => 'Unapproved value']))
            ->toThrow(ValueError::class);
    }

    $nullablePriority = Innovation::factory()->create(['priority' => null]);

    expect($nullablePriority->priority)->toBeNull();
});

test('innovation date order and archive metadata constraints are enforced', function () {
    $validUnarchived = Innovation::factory()->create();
    $validArchived = Innovation::factory()->archived()->create();

    expect($validUnarchived->archived_at)->toBeNull()
        ->and($validUnarchived->archived_by_user_id)->toBeNull()
        ->and($validArchived->archived_at)->not->toBeNull()
        ->and($validArchived->archived_by_user_id)->not->toBeNull();

    expect(fn () => DB::table('innovations')->insert(constraintInnovationAttributes([
        'start_date' => '2026-04-02',
        'anticipated_release_date' => '2026-04-01',
    ])))->toThrow(QueryException::class)
        ->and(fn () => DB::table('innovations')->insert(constraintInnovationAttributes([
            'archived_at' => '2026-04-01 00:00:00',
        ])))->toThrow(QueryException::class)
        ->and(fn () => DB::table('innovations')->insert(constraintInnovationAttributes([
            'archived_by_user_id' => User::factory()->create()->id,
        ])))->toThrow(QueryException::class);
});

test('activity rows require existing innovation and actor and retain approved details in UTC', function () {
    $actor = User::factory()->create();
    $innovation = Innovation::factory()->create();

    Carbon::setTestNow('2026-12-05 12:30:00 UTC');

    try {
        $statusActivity = InnovationActivity::factory()
            ->for($innovation, 'innovation')
            ->for($actor, 'actor')
            ->state(['event_type' => 'status_changed'])
            ->create();
        $descriptionActivity = InnovationActivity::factory()
            ->for($innovation, 'innovation')
            ->for($actor, 'actor')
            ->state(['event_type' => 'description_updated'])
            ->create();
        $releaseDateActivity = InnovationActivity::factory()
            ->for($innovation, 'innovation')
            ->for($actor, 'actor')
            ->state(['event_type' => 'anticipated_release_date_changed'])
            ->create();
    } finally {
        Carbon::setTestNow();
    }

    expect($statusActivity->details)->toBe([
        'old' => InnovationStatus::Planned->value,
        'new' => InnovationStatus::InProgress->value,
    ])
        ->and($descriptionActivity->details)->toBeNull()
        ->and($releaseDateActivity->details)->toBe([
            'old' => '2026-01-01',
            'new' => '2026-02-01',
        ])
        ->and($descriptionActivity->getRawOriginal('occurred_at'))->toBe('2026-12-05 12:30:00');

    expect(fn () => DB::table('innovation_activities')->insert([
        'innovation_id' => 987654321,
        'actor_user_id' => $actor->id,
        'event_type' => 'innovation_created',
    ]))->toThrow(QueryException::class)
        ->and(fn () => DB::table('innovation_activities')->insert([
            'innovation_id' => $innovation->id,
            'actor_user_id' => 987654321,
            'event_type' => 'innovation_created',
        ]))->toThrow(QueryException::class);
});

test('restrictive relationships preserve teams users innovations and activity history', function () {
    $team = Team::factory()->create();
    $creator = User::factory()->create();
    $actor = User::factory()->create();
    $innovation = Innovation::factory()
        ->for($team, 'owningTeam')
        ->for($creator, 'creator')
        ->create();
    $activity = InnovationActivity::factory()
        ->for($innovation, 'innovation')
        ->for($actor, 'actor')
        ->create();
    $archivedInnovation = Innovation::factory()
        ->for($team, 'owningTeam')
        ->for($creator, 'creator')
        ->archived()
        ->create();
    $archiver = $archivedInnovation->archivedBy;

    expect(fn () => $team->delete())->toThrow(QueryException::class)
        ->and(fn () => $creator->delete())->toThrow(QueryException::class)
        ->and(fn () => $actor->delete())->toThrow(QueryException::class)
        ->and(fn () => $archiver->delete())->toThrow(QueryException::class)
        ->and(fn () => $innovation->delete())->toThrow(QueryException::class);

    $this->assertModelExists($team);
    $this->assertModelExists($creator);
    $this->assertModelExists($actor);
    $this->assertModelExists($innovation);
    $this->assertModelExists($activity);
    $this->assertModelExists($archivedInnovation);
    $this->assertModelExists($archiver);
});
