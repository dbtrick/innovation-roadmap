<?php

use App\Enums\InnovationStatus;
use App\Enums\InnovationType;
use App\Models\Innovation;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\TeamSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('overview returns empty database-backed values when no innovations exist', function () {
    $this->seed(TeamSeeder::class);
    $this->actingAs(User::factory()->create());

    $this->get('/overview')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('overview')
            ->where('kpis.total', 0)
            ->where('kpis.byStatus.Planned', 0)
            ->where('kpis.byStatus.In Progress', 0)
            ->where('kpis.byStatus.On Hold', 0)
            ->where('kpis.byStatus.Completed', 0)
            ->where('statusChart', [
                ['status' => 'Planned', 'count' => 0],
                ['status' => 'In Progress', 'count' => 0],
                ['status' => 'On Hold', 'count' => 0],
                ['status' => 'Completed', 'count' => 0],
            ])
            ->where('upcomingReleases', [])
            ->where('innovations.data', [])
            ->where('innovations.meta.total', 0)
            ->where('teams', fn ($teams): bool => $teams->pluck('name')->all() === [
                'Corporate',
                'DATA',
                'ITA',
                'ITS',
                'Other',
                'Research',
            ]));
});

test('overview returns active innovation KPI and status counts across every matching record', function () {
    $team = Team::factory()->create(['name' => 'ITA']);
    $creator = User::factory()->create();
    $this->actingAs($creator);

    foreach (InnovationStatus::cases() as $status) {
        Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
            'title' => $status->value,
            'status' => $status->value,
        ]);
    }

    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->archived()->create([
        'status' => InnovationStatus::Completed->value,
    ]);

    $this->get('/overview')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kpis.total', 4)
            ->where('kpis.byStatus.Planned', 1)
            ->where('kpis.byStatus.In Progress', 1)
            ->where('kpis.byStatus.On Hold', 1)
            ->where('kpis.byStatus.Completed', 1)
            ->where('statusChart', [
                ['status' => 'Planned', 'count' => 1],
                ['status' => 'In Progress', 'count' => 1],
                ['status' => 'On Hold', 'count' => 1],
                ['status' => 'Completed', 'count' => 1],
            ])
            ->where('innovations.meta.total', 4));
});

test('overview upcoming releases include only the nearest active dates from today onward', function () {
    $this->travelTo('2027-01-10 12:00:00');
    $team = Team::factory()->create(['name' => 'DATA']);
    $creator = User::factory()->create();
    $this->actingAs($creator);

    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Future release',
        'status' => InnovationStatus::Planned->value,
        'start_date' => null,
        'anticipated_release_date' => '2027-02-01',
    ]);
    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Release today',
        'status' => InnovationStatus::InProgress->value,
        'start_date' => null,
        'anticipated_release_date' => '2027-01-10',
    ]);
    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Past release',
        'start_date' => null,
        'anticipated_release_date' => '2027-01-09',
    ]);
    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Unscheduled',
        'start_date' => null,
        'anticipated_release_date' => null,
    ]);
    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'March release',
        'start_date' => null,
        'anticipated_release_date' => '2027-03-01',
    ]);
    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'April release',
        'start_date' => null,
        'anticipated_release_date' => '2027-04-01',
    ]);
    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'May release',
        'start_date' => null,
        'anticipated_release_date' => '2027-05-01',
    ]);
    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'June release',
        'start_date' => null,
        'anticipated_release_date' => '2027-06-01',
    ]);

    $this->get('/overview')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('upcomingReleases', fn ($releases): bool => $releases->pluck('title')->all() === [
                'Release today',
                'Future release',
                'March release',
                'April release',
                'May release',
            ])
            ->where('upcomingReleases.0.team', 'DATA')
            ->where('upcomingReleases.0.status', 'In Progress')
            ->where('upcomingReleases.0.releaseDate', '2027-01-10')
            ->has('upcomingReleases', 5)
            ->where('unscheduledCount', 1));
});

test('overview searches innovation titles on the server', function () {
    $team = Team::factory()->create(['name' => 'ITA']);
    $creator = User::factory()->create();
    $this->actingAs($creator);

    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create(['title' => 'Access review automation']);
    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create(['title' => 'Laptop refresh']);

    $this->get('/overview?search=access')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.search', 'access')
            ->where('innovations.meta.total', 1)
            ->where('innovations.data.0.title', 'Access review automation'));
});

test('overview applies team status and type filters from allowlisted values', function () {
    $ita = Team::factory()->create(['name' => 'ITA']);
    $data = Team::factory()->create(['name' => 'DATA']);
    $creator = User::factory()->create();
    $this->actingAs($creator);

    Innovation::factory()->for($ita, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'ITA internal tool',
        'status' => InnovationStatus::InProgress->value,
        'type' => InnovationType::Application->value,
    ]);
    Innovation::factory()->for($data, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'DATA application',
        'status' => InnovationStatus::InProgress->value,
        'type' => InnovationType::Application->value,
    ]);
    Innovation::factory()->for($data, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'DATA feature',
        'status' => InnovationStatus::Planned->value,
        'type' => InnovationType::FeatureEnhancement->value,
    ]);

    $this->get('/overview?team=DATA&status=In%20Progress&type=Application')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.team', 'DATA')
            ->where('filters.status', 'In Progress')
            ->where('filters.type', 'Application')
            ->where('innovations.meta.total', 1)
            ->where('innovations.data.0.title', 'DATA application'));
});

test('overview rejects filter values outside the approved lists', function (string $query, string $field) {
    $this->actingAs(User::factory()->create());

    $this->get('/overview?'.$query)->assertSessionHasErrors($field);
})->with([
    'status' => ['status=Released', 'status'],
    'type' => ['type=Unapproved', 'type'],
    'sort' => ['sort=description', 'sort'],
]);

test('overview sorts by team and anticipated release with unscheduled records last', function () {
    $ita = Team::factory()->create(['name' => 'ITA']);
    $data = Team::factory()->create(['name' => 'DATA']);
    $creator = User::factory()->create();
    $this->actingAs($creator);

    Innovation::factory()->for($ita, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Aardvark',
        'status' => InnovationStatus::OnHold->value,
        'start_date' => null,
        'anticipated_release_date' => '2027-03-01',
    ]);
    Innovation::factory()->for($data, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Zebra',
        'status' => InnovationStatus::Completed->value,
        'start_date' => null,
        'anticipated_release_date' => null,
    ]);
    Innovation::factory()->for($data, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Mango',
        'status' => InnovationStatus::Planned->value,
        'start_date' => null,
        'anticipated_release_date' => '2027-02-01',
    ]);

    $this->get('/overview')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('innovations.data.0.title', 'Aardvark')
            ->where('innovations.data.1.title', 'Mango')
            ->where('innovations.data.2.title', 'Zebra'));

    $this->get('/overview?sort=team')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('innovations.data.0.title', 'Mango')
            ->where('innovations.data.1.title', 'Zebra')
            ->where('innovations.data.2.title', 'Aardvark'));

    $this->get('/overview?sort=release')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('innovations.data.0.title', 'Mango')
            ->where('innovations.data.1.title', 'Aardvark')
            ->where('innovations.data.2.title', 'Zebra'));

    $this->get('/overview?sort=status')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('innovations.data.0.title', 'Zebra')
            ->where('innovations.data.1.title', 'Aardvark')
            ->where('innovations.data.2.title', 'Mango'));
});

test('overview eager-loads register relationships without query growth per innovation', function () {
    $team = Team::factory()->create(['name' => 'ITA']);
    $creator = User::factory()->create();
    $responsiblePerson = User::factory()->create(['name' => 'Responsible Person']);
    $responsiblePerson->teams()->attach($team);
    $this->actingAs($creator);

    foreach (['One', 'Two', 'Three', 'Four'] as $number) {
        Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
            'title' => "Innovation {$number}",
            'responsible_user_id' => $responsiblePerson->id,
            'start_date' => null,
            'anticipated_release_date' => '2027-02-01',
        ]);
    }

    $selectQueryCount = 0;
    DB::listen(function (QueryExecuted $query) use (&$selectQueryCount): void {
        if (str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
            $selectQueryCount++;
        }
    });

    $this->get('/overview?search=Innovation%20One')->assertOk();
    $oneInnovationQueryCount = $selectQueryCount;

    $selectQueryCount = 0;
    $this->get('/overview?search=Innovation')->assertOk();
    $multipleInnovationsQueryCount = $selectQueryCount;

    expect($multipleInnovationsQueryCount)->toBe($oneInnovationQueryCount);
});

test('overview paginates on the server and preserves valid query parameters', function () {
    $team = Team::factory()->create(['name' => 'ITA']);
    $creator = User::factory()->create();
    $this->actingAs($creator);

    foreach (range(1, 7) as $number) {
        Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
            'title' => sprintf('Innovation %02d', $number),
            'status' => InnovationStatus::Planned->value,
            'type' => InnovationType::Application->value,
            'start_date' => null,
            'anticipated_release_date' => '2027-01-01',
        ]);
    }

    $this->get('/overview?search=Innovation&team=ITA&status=Planned&type=Application&sort=release&page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.search', 'Innovation')
            ->where('filters.team', 'ITA')
            ->where('filters.status', 'Planned')
            ->where('filters.type', 'Application')
            ->where('filters.sort', 'release')
            ->where('innovations.meta.currentPage', 2)
            ->where('innovations.meta.total', 7)
            ->where('innovations.data.0.title', 'Innovation 06')
            ->where('innovations.data.1.title', 'Innovation 07')
            ->where('innovations.links.previous', fn (string $url): bool => str_contains($url, 'search=Innovation')
                && str_contains($url, 'team=ITA')
                && str_contains($url, 'status=Planned')
                && str_contains($url, 'type=Application')
                && str_contains($url, 'sort=release')));
});

test('overview excludes archived innovations from counts upcoming releases and register', function () {
    $this->travelTo('2027-01-10 12:00:00');
    $team = Team::factory()->create(['name' => 'Research']);
    $creator = User::factory()->create();
    $this->actingAs($creator);

    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Active innovation',
        'start_date' => null,
        'anticipated_release_date' => '2027-02-01',
    ]);
    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->archived()->create([
        'title' => 'Archived innovation',
        'start_date' => null,
        'anticipated_release_date' => '2027-01-15',
    ]);

    $this->get('/overview')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kpis.total', 1)
            ->where('innovations.meta.total', 1)
            ->where('innovations.data.0.title', 'Active innovation')
            ->where('upcomingReleases.0.title', 'Active innovation'));
});

test('overview includes owning team and responsible person names through relationships', function () {
    $team = Team::factory()->create(['name' => 'Corporate']);
    $creator = User::factory()->create();
    $responsible = User::factory()->create(['name' => 'Jordan Reyes']);
    $responsible->teams()->attach($team);
    $this->actingAs($creator);

    Innovation::factory()->for($team, 'owningTeam')->for($creator, 'creator')->create([
        'title' => 'Policy search',
        'responsible_user_id' => $responsible->id,
        'start_date' => null,
        'anticipated_release_date' => null,
    ]);

    $this->get('/overview')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('innovations.data.0.owningTeam', 'Corporate')
            ->where('innovations.data.0.responsiblePerson', 'Jordan Reyes')
            ->where('innovations.data.0.anticipatedReleaseDate', null));
});
