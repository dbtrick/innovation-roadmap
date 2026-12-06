<?php

use App\Enums\InnovationStatus;
use App\Enums\InnovationType;
use App\Models\Innovation;
use App\Models\InnovationActivity;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\TeamSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('roadmap returns an empty active dataset with calendar teams and quarters', function () {
    $this->seed(TeamSeeder::class);
    $this->actingAs(User::factory()->create());

    $this->get('/roadmap')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('roadmap')
            ->where('innovations', [])
            ->where('quarters', [])
            ->where('activeInnovationCount', 0)
            ->where('teams', ['Corporate', 'DATA', 'ITA', 'ITS', 'Other', 'Research']));
});

test('roadmap returns explicit innovation fields and related team responsible person and creator names', function () {
    $team = Team::factory()->create(['name' => 'DATA']);
    $creator = User::factory()->create(['name' => 'Creator Person']);
    $responsiblePerson = User::factory()->create(['name' => 'Responsible Person']);
    $responsiblePerson->teams()->attach($team);
    $this->actingAs($creator);

    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Research data platform',
        'description' => 'A current innovation description.',
        'responsible_user_id' => $responsiblePerson->id,
        'type' => InnovationType::Application->value,
        'status' => InnovationStatus::InProgress->value,
        'start_date' => '2027-01-12',
        'anticipated_release_date' => '2027-03-15',
    ]);

    $this->get('/roadmap')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeInnovationCount', 1)
            ->where('innovations.0.title', 'Research data platform')
            ->where('innovations.0.description', 'A current innovation description.')
            ->where('innovations.0.owningTeam', 'DATA')
            ->where('innovations.0.type', 'Application')
            ->where('innovations.0.status', 'In Progress')
            ->where('innovations.0.startDate', '2027-01-12')
            ->where('innovations.0.anticipatedReleaseDate', '2027-03-15')
            ->where('innovations.0.responsiblePerson', 'Responsible Person')
            ->where('innovations.0.creator', 'Creator Person')
            ->where('innovations.0.history', []));
});

test('roadmap filters active innovations by approved status and team values', function () {
    $ita = Team::factory()->create(['name' => 'ITA']);
    $data = Team::factory()->create(['name' => 'DATA']);
    $creator = User::factory()->create();
    $this->actingAs($creator);

    Innovation::factory()->for($ita, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'ITA planned',
        'status' => InnovationStatus::Planned->value,
    ]);
    Innovation::factory()->for($data, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'DATA in progress',
        'status' => InnovationStatus::InProgress->value,
    ]);
    Innovation::factory()->for($data, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'DATA completed',
        'status' => InnovationStatus::Completed->value,
    ]);

    $this->get('/roadmap?teams%5B%5D=DATA&statuses%5B%5D=In%20Progress')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.teams', ['DATA'])
            ->where('filters.statuses', ['In Progress'])
            ->where('innovations', fn ($innovations): bool => $innovations->pluck('title')->all() === ['DATA in progress'])
            ->where('activeInnovationCount', 3));
});

test('roadmap rejects team and status filter values outside the approved lists', function (string $query, string $field) {
    $this->actingAs(User::factory()->create());

    $this->get('/roadmap?'.$query)->assertSessionHasErrors($field);
})->with([
    'team' => ['teams%5B%5D=Unapproved', 'teams.0'],
    'status' => ['statuses%5B%5D=Released', 'statuses.0'],
]);

test('roadmap excludes archived innovations from the active data and counts', function () {
    $team = Team::factory()->create(['name' => 'Corporate']);
    $creator = User::factory()->create();
    $this->actingAs($creator);

    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Active innovation',
        'start_date' => null,
        'anticipated_release_date' => null,
    ]);
    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->archived()->create([
        'title' => 'Archived innovation',
        'start_date' => null,
        'anticipated_release_date' => '2027-02-01',
    ]);

    $this->get('/roadmap')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeInnovationCount', 1)
            ->where('innovations', fn ($innovations): bool => $innovations->pluck('title')->all() === ['Active innovation']));
});

test('roadmap places records without dates in the unscheduled data with no quarter columns', function () {
    $team = Team::factory()->create(['name' => 'Other']);
    $creator = User::factory()->create();
    $this->actingAs($creator);

    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Unscheduled innovation',
        'start_date' => null,
        'anticipated_release_date' => null,
    ]);

    $this->get('/roadmap')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('quarters', [])
            ->where('innovations.0.startDate', null)
            ->where('innovations.0.anticipatedReleaseDate', null)
            ->where('innovations.0.quarterKeys', []));
});

test('roadmap places start-date-only innovations in their start calendar quarter', function () {
    $team = Team::factory()->create(['name' => 'Research']);
    $creator = User::factory()->create();
    $this->actingAs($creator);

    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Start date only',
        'start_date' => '2028-08-14',
        'anticipated_release_date' => null,
    ]);

    $this->get('/roadmap')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('quarters', [[
                'key' => '2028-Q3',
                'label' => 'Q3 2028',
                'months' => 'Jul – Sep',
                'startDate' => '2028-07-01',
                'endDate' => '2028-09-30',
            ]])
            ->where('innovations.0.quarterKeys', ['2028-Q3']));
});

test('roadmap includes every quarter across a multi-year date range and places release-only records once', function () {
    $team = Team::factory()->create(['name' => 'ITS']);
    $creator = User::factory()->create();
    $this->actingAs($creator);

    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Multi-year innovation',
        'start_date' => '2026-11-01',
        'anticipated_release_date' => '2028-02-01',
    ]);
    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Release date only',
        'start_date' => null,
        'anticipated_release_date' => '2028-02-10',
    ]);

    $this->get('/roadmap')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('quarters', fn ($quarters): bool => $quarters->pluck('key')->all() === [
                '2026-Q4',
                '2027-Q1',
                '2027-Q2',
                '2027-Q3',
                '2027-Q4',
                '2028-Q1',
            ])
            ->where('innovations.0.quarterKeys', [
                '2026-Q4',
                '2027-Q1',
                '2027-Q2',
                '2027-Q3',
                '2027-Q4',
                '2028-Q1',
            ])
            ->where('innovations.1.quarterKeys', ['2028-Q1']));
});

test('roadmap renders recorded activity types timestamps actors and safe status and date details', function () {
    $team = Team::factory()->create(['name' => 'Corporate']);
    $creator = User::factory()->create(['name' => 'Owner Person']);
    $actor = User::factory()->create(['name' => 'Change Actor']);
    $this->actingAs($creator);
    $this->travelTo('2028-02-15 08:30:00 UTC');

    $innovation = Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Activity enabled innovation',
        'start_date' => null,
        'anticipated_release_date' => null,
    ]);

    InnovationActivity::factory()->for($innovation, 'innovation')->for($actor, 'actor')->state([
        'event_type' => 'status_changed',
        'occurred_at' => now('UTC'),
        'details' => ['old' => 'Planned', 'new' => 'In Progress'],
    ])->create();
    InnovationActivity::factory()->for($innovation, 'innovation')->for($actor, 'actor')->state([
        'event_type' => 'anticipated_release_date_changed',
        'occurred_at' => now('UTC')->subMinute(),
        'details' => ['old' => '2028-02-01', 'new' => '2028-03-01'],
    ])->create();
    InnovationActivity::factory()->for($innovation, 'innovation')->for($actor, 'actor')->state([
        'event_type' => 'description_updated',
        'occurred_at' => now('UTC')->subMinutes(2),
        'details' => null,
    ])->create();

    $this->get('/roadmap')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('innovations.0.history.0.eventType', 'status_changed')
            ->where('innovations.0.history.0.summary', 'Planned → In Progress')
            ->where('innovations.0.history.0.actor', 'Change Actor')
            ->where('innovations.0.history.0.occurredAt', '2028-02-15T08:30:00.000000Z')
            ->where('innovations.0.history.1.eventType', 'anticipated_release_date_changed')
            ->where('innovations.0.history.1.summary', '1 Feb 2028 → 1 Mar 2028')
            ->where('innovations.0.history.2.eventType', 'description_updated')
            ->where('innovations.0.history.2.summary', null)
            ->where('innovations.0.history.2.actor', 'Change Actor')
            ->missing('innovations.0.history.2.details'));
});

test('roadmap eager-loads innovation relationships and activity history without query growth per innovation', function () {
    $team = Team::factory()->create(['name' => 'Corporate']);
    $creator = User::factory()->create();
    $actor = User::factory()->create();
    $this->actingAs($creator);

    foreach (['One', 'Two', 'Three', 'Four'] as $number) {
        $innovation = Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
            'title' => "Innovation {$number}",
            'responsible_user_id' => null,
            'status' => $number === 'One' ? InnovationStatus::InProgress->value : InnovationStatus::Planned->value,
            'start_date' => null,
            'anticipated_release_date' => null,
        ]);

        InnovationActivity::factory()->for($innovation, 'innovation')->for($actor, 'actor')->create([
            'event_type' => 'description_updated',
            'details' => null,
        ]);
    }

    $selectQueryCount = 0;
    DB::listen(function (QueryExecuted $query) use (&$selectQueryCount): void {
        if (str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
            $selectQueryCount++;
        }
    });

    $this->get('/roadmap?statuses%5B%5D=In%20Progress')->assertOk();
    $oneInnovationQueryCount = $selectQueryCount;

    $selectQueryCount = 0;
    $this->get('/roadmap')->assertOk();
    $multipleInnovationsQueryCount = $selectQueryCount;

    expect($multipleInnovationsQueryCount)->toBe($oneInnovationQueryCount);
});
