<?php

use App\Enums\InnovationPriority;
use App\Enums\InnovationStatus;
use App\Enums\InnovationType;
use App\Models\Innovation;
use App\Models\InnovationActivity;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\TeamSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

test('innovation enum values match the approved product values', function () {
    expect(array_map(fn (InnovationStatus $status): string => $status->value, InnovationStatus::cases()))
        ->toBe(['Planned', 'In Progress', 'On Hold', 'Completed'])
        ->and(array_map(fn (InnovationType $type): string => $type->value, InnovationType::cases()))
        ->toBe([
            'Application',
            'Internal Tool',
            'Feature Enhancement',
            'Business Process',
            'Standard/Certification',
            'Other Development',
        ])
        ->and(array_map(fn (InnovationPriority $priority): string => $priority->value, InnovationPriority::cases()))
        ->toBe(['Low', 'Medium', 'High']);
});

test('user factory keeps users non-admin unless the administrator state is selected', function () {
    $employee = User::factory()->create();
    $administrator = User::factory()->administrator()->create();

    expect($employee->is_admin)->toBeFalse()
        ->and($administrator->is_admin)->toBeTrue()
        ->and($employee->managedTeams)->toBeEmpty()
        ->and($administrator->managedTeams)->toBeEmpty();
});

test('innovation factory creates valid relationships, values, and responsible team membership', function () {
    $innovation = Innovation::factory()->withResponsiblePerson()->create();

    expect($innovation->owningTeam)->toBeInstanceOf(Team::class)
        ->and($innovation->creator)->toBeInstanceOf(User::class)
        ->and($innovation->responsiblePerson)->toBeInstanceOf(User::class)
        ->and($innovation->status)->toBeInstanceOf(InnovationStatus::class)
        ->and($innovation->type)->toBeInstanceOf(InnovationType::class)
        ->and($innovation->priority === null || $innovation->priority instanceof InnovationPriority)->toBeTrue();

    $this->assertDatabaseHas('team_memberships', [
        'user_id' => $innovation->responsible_user_id,
        'team_id' => $innovation->owning_team_id,
    ]);

    expect(
        $innovation->start_date === null
        || $innovation->anticipated_release_date === null
        || $innovation->start_date->lessThanOrEqualTo($innovation->anticipated_release_date)
    )->toBeTrue()
        ->and($innovation->archived_at)->toBeNull()
        ->and($innovation->archived_by_user_id)->toBeNull();
});

test('archived innovation and activity factories preserve metadata and approved event details', function () {
    $archivedInnovation = Innovation::factory()->archived()->create();
    Carbon::setTestNow('2026-12-05 12:30:00 UTC');

    try {
        $descriptionActivity = InnovationActivity::factory()
            ->state(['event_type' => 'description_updated'])
            ->create();
        $statusActivity = InnovationActivity::factory()
            ->state(['event_type' => 'status_changed'])
            ->create();
    } finally {
        Carbon::setTestNow();
    }

    expect($archivedInnovation->archived_at)->not->toBeNull()
        ->and($archivedInnovation->archivedBy)->toBeInstanceOf(User::class)
        ->and($descriptionActivity->innovation)->toBeInstanceOf(Innovation::class)
        ->and($descriptionActivity->actor)->toBeInstanceOf(User::class)
        ->and($descriptionActivity->details)->toBeNull()
        ->and($statusActivity->details)->toBe([
            'old' => InnovationStatus::Planned->value,
            'new' => InnovationStatus::InProgress->value,
        ]);

    $activityTimestamp = $descriptionActivity->getRawOriginal('occurred_at');

    expect($activityTimestamp)->toBe('2026-12-05 12:30:00');
});

test('team seeder can run repeatedly without duplicate teams or permission assignments', function () {
    $this->seed(TeamSeeder::class);
    $this->seed(TeamSeeder::class);

    expect(Team::query()->orderBy('name')->pluck('name')->all())
        ->toBe(['Corporate', 'DATA', 'ITA', 'ITS', 'Other', 'Research'])
        ->and(Team::query()->count())->toBe(6)
        ->and(DB::table('team_manager_assignments')->count())->toBe(0)
        ->and(DB::table('team_memberships')->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
});
