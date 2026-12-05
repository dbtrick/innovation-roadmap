<?php

use App\Models\Innovation;
use App\Models\InnovationActivity;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function createRoadmapUser(string $name, string $email): User
{
    return User::query()->create([
        'name' => $name,
        'email' => $email,
        'password' => 'password',
    ]);
}

test('user and team relationships distinguish membership from management', function () {
    $user = createRoadmapUser('Manager', 'manager@example.test');
    $member = createRoadmapUser('Member', 'member@example.test');
    $team = Team::query()->create(['name' => 'ITA']);

    DB::table('team_memberships')->insert([
        ['user_id' => $user->id, 'team_id' => $team->id],
        ['user_id' => $member->id, 'team_id' => $team->id],
    ]);
    DB::table('team_manager_assignments')->insert([
        'user_id' => $user->id,
        'team_id' => $team->id,
    ]);

    expect($user->teams->modelKeys())->toBe([$team->id])
        ->and($user->managedTeams->modelKeys())->toBe([$team->id])
        ->and($member->managedTeams)->toBeEmpty()
        ->and(collect($team->members->modelKeys())->sort()->values()->all())->toBe(collect([$user->id, $member->id])->sort()->values()->all())
        ->and($team->managers->modelKeys())->toBe([$user->id]);
});

test('innovation and activity relationships resolve their configured foreign keys', function () {
    $creator = createRoadmapUser('Creator', 'creator@example.test');
    $responsiblePerson = createRoadmapUser('Responsible', 'responsible@example.test');
    $team = Team::query()->create(['name' => 'DATA']);

    DB::table('team_memberships')->insert([
        ['user_id' => $creator->id, 'team_id' => $team->id],
        ['user_id' => $responsiblePerson->id, 'team_id' => $team->id],
    ]);

    $innovation = new Innovation([
        'title' => 'Research data platform',
        'description' => 'A roadmap innovation.',
        'type' => 'Application',
        'status' => 'Planned',
        'priority' => 'Medium',
        'start_date' => '2026-01-01',
        'anticipated_release_date' => '2026-03-31',
    ]);
    $innovation->owningTeam()->associate($team);
    $innovation->creator()->associate($creator);
    $innovation->responsiblePerson()->associate($responsiblePerson);
    $innovation->save();

    $activity = new InnovationActivity;
    $activity->innovation()->associate($innovation);
    $activity->actor()->associate($creator);
    $activity->event_type = 'created';
    $activity->occurred_at = '2026-01-01 00:00:00';
    $activity->details = ['status' => 'Planned'];
    $activity->save();

    expect($team->innovations->modelKeys())->toBe([$innovation->id])
        ->and($innovation->owningTeam->is($team))->toBeTrue()
        ->and($innovation->creator->is($creator))->toBeTrue()
        ->and($innovation->responsiblePerson->is($responsiblePerson))->toBeTrue()
        ->and($creator->createdInnovations->modelKeys())->toBe([$innovation->id])
        ->and($responsiblePerson->responsibleInnovations->modelKeys())->toBe([$innovation->id])
        ->and($innovation->activities->modelKeys())->toBe([$activity->id])
        ->and($creator->innovationActivities->modelKeys())->toBe([$activity->id])
        ->and($activity->actor->is($creator))->toBeTrue()
        ->and($activity->innovation->is($innovation))->toBeTrue()
        ->and($activity->details)->toBe(['status' => 'Planned'])
        ->and($innovation->start_date->toDateString())->toBe('2026-01-01');
});

test('innovation archive metadata can be queried without hiding records globally', function () {
    $creator = createRoadmapUser('Creator', 'archive-creator@example.test');
    $archiver = createRoadmapUser('Archiver', 'archiver@example.test');
    $team = Team::query()->create(['name' => 'ITS']);

    $active = $team->innovations()->make([
        'title' => 'Active innovation',
        'description' => 'Still active.',
        'type' => 'Internal Tool',
        'status' => 'In Progress',
    ]);
    $active->creator()->associate($creator);
    $active->save();

    $archived = $team->innovations()->make([
        'title' => 'Archived innovation',
        'description' => 'Archived for now.',
        'type' => 'Internal Tool',
        'status' => 'On Hold',
    ]);
    $archived->creator()->associate($creator);
    $archived->archivedBy()->associate($archiver);
    $archived->archived_at = '2026-02-01 00:00:00';
    $archived->save();

    expect(Innovation::query()->count())->toBe(2)
        ->and(Innovation::active()->get()->modelKeys())->toBe([$active->id])
        ->and(Innovation::archived()->get()->modelKeys())->toBe([$archived->id])
        ->and($archived->archivedBy->is($archiver))->toBeTrue();
});

test('server controlled user, innovation, and activity fields are not mass assignable', function () {
    $user = User::query()->create([
        'name' => 'Employee',
        'email' => 'employee@example.test',
        'password' => 'password',
        'is_admin' => true,
    ]);
    $user->refresh();

    expect($user->is_admin)->toBeFalse()
        ->and((new Innovation)->isFillable('owning_team_id'))->toBeFalse()
        ->and((new Innovation)->isFillable('created_by_user_id'))->toBeFalse()
        ->and((new Innovation)->isFillable('responsible_user_id'))->toBeFalse()
        ->and((new Innovation)->isFillable('archived_at'))->toBeFalse()
        ->and((new Innovation)->isFillable('archived_by_user_id'))->toBeFalse()
        ->and((new InnovationActivity)->isFillable('actor_user_id'))->toBeFalse()
        ->and((new InnovationActivity)->isFillable('innovation_id'))->toBeFalse()
        ->and((new InnovationActivity)->isFillable('details'))->toBeFalse();
});
