<?php

use App\Models\Innovation;
use App\Models\InnovationActivity;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DevelopmentDataSeeder;
use Database\Seeders\TeamSeeder;
use Illuminate\Support\Facades\DB;

test('development seeder creates realistic records without changing existing users or granting roles', function () {
    $existingUser = User::factory()->create([
        'name' => 'Existing Employee',
        'email' => 'existing.employee@example.test',
    ]);
    $existingPassword = $existingUser->getRawOriginal('password');
    $this->seed(TeamSeeder::class);

    $this->seed(DevelopmentDataSeeder::class);

    $sampleInnovations = Innovation::query()->where('title', 'like', 'DEV SAMPLE - %')->get();
    $sampleInnovationIds = $sampleInnovations->modelKeys();
    $developmentUsers = User::query()
        ->whereIn('email', [
            'roadmap.dev.ita-data@example.test',
            'roadmap.dev.its-corporate@example.test',
            'roadmap.dev.research-other@example.test',
        ])
        ->get();
    $teamCounts = DB::table('innovations')
        ->join('teams', 'teams.id', '=', 'innovations.owning_team_id')
        ->where('innovations.title', 'like', 'DEV SAMPLE - %')
        ->select('teams.name', DB::raw('COUNT(*) as aggregate'))
        ->groupBy('teams.name')
        ->orderBy('teams.name')
        ->get()
        ->mapWithKeys(fn (object $row): array => [$row->name => (int) $row->aggregate])
        ->all();
    $statuses = DB::table('innovations')
        ->whereIn('id', $sampleInnovationIds)
        ->distinct()
        ->orderBy('status')
        ->pluck('status')
        ->all();
    $types = DB::table('innovations')
        ->whereIn('id', $sampleInnovationIds)
        ->distinct()
        ->orderBy('type')
        ->pluck('type')
        ->all();
    $dateYears = $sampleInnovations
        ->flatMap(fn (Innovation $innovation): array => array_filter([
            $innovation->start_date?->format('Y'),
            $innovation->anticipated_release_date?->format('Y'),
        ]))
        ->unique()
        ->sort()
        ->values()
        ->all();
    $activities = InnovationActivity::query()
        ->whereIn('innovation_id', $sampleInnovationIds)
        ->with(['innovation', 'actor'])
        ->get();

    expect($sampleInnovations)->toHaveCount(18)
        ->and($teamCounts)->toBe([
            'Corporate' => 3,
            'DATA' => 3,
            'ITA' => 3,
            'ITS' => 3,
            'Other' => 3,
            'Research' => 3,
        ])
        ->and($statuses)->toBe(['Completed', 'In Progress', 'On Hold', 'Planned'])
        ->and($types)->toBe([
            'Application',
            'Business Process',
            'Feature Enhancement',
            'Internal Tool',
            'Other Development',
            'Standard/Certification',
        ])
        ->and(DB::table('innovations')->whereIn('id', $sampleInnovationIds)->whereIn('priority', ['Low', 'Medium', 'High'])->distinct()->count('priority'))->toBe(3)
        ->and(DB::table('innovations')->whereIn('id', $sampleInnovationIds)->whereNull('priority')->exists())->toBeTrue()
        ->and(DB::table('innovations')->whereIn('id', $sampleInnovationIds)->whereNotNull('start_date')->whereNotNull('anticipated_release_date')->exists())->toBeTrue()
        ->and(DB::table('innovations')->whereIn('id', $sampleInnovationIds)->whereNotNull('start_date')->whereNull('anticipated_release_date')->exists())->toBeTrue()
        ->and(DB::table('innovations')->whereIn('id', $sampleInnovationIds)->whereNull('start_date')->whereNotNull('anticipated_release_date')->exists())->toBeTrue()
        ->and(DB::table('innovations')->whereIn('id', $sampleInnovationIds)->whereNull('start_date')->whereNull('anticipated_release_date')->exists())->toBeTrue()
        ->and($dateYears)->toBe(['2025', '2026', '2027'])
        ->and($developmentUsers)->toHaveCount(3)
        ->and($developmentUsers->where('is_admin', true))->toBeEmpty()
        ->and(DB::table('team_memberships')->count())->toBe(6)
        ->and(DB::table('team_manager_assignments')->count())->toBe(0)
        ->and($activities)->toHaveCount(54);

    foreach ($sampleInnovations as $innovation) {
        if ($innovation->responsible_user_id !== null) {
            expect(DB::table('team_memberships')
                ->where('user_id', $innovation->responsible_user_id)
                ->where('team_id', $innovation->owning_team_id)
                ->exists())->toBeTrue();
        }
    }

    foreach ($activities as $activity) {
        expect($activity->innovation)->toBeInstanceOf(Innovation::class)
            ->and($activity->actor)->toBeInstanceOf(User::class);
    }

    $existingUser->refresh();

    expect($existingUser->name)->toBe('Existing Employee')
        ->and($existingUser->email)->toBe('existing.employee@example.test')
        ->and($existingUser->getRawOriginal('password'))->toBe($existingPassword)
        ->and($existingUser->is_admin)->toBeFalse()
        ->and($existingUser->teams)->toBeEmpty();
});

test('development seeder can rerun without adding duplicate records', function () {
    $this->seed(TeamSeeder::class);
    $seeder = app(DevelopmentDataSeeder::class);

    $seeder->run();
    $firstRunCounts = [
        User::query()->count(),
        DB::table('team_memberships')->count(),
        Innovation::query()->count(),
        InnovationActivity::query()->count(),
    ];

    $seeder->run();
    $secondRunCounts = [
        User::query()->count(),
        DB::table('team_memberships')->count(),
        Innovation::query()->count(),
        InnovationActivity::query()->count(),
    ];

    expect($firstRunCounts)->toBe([3, 6, 18, 54])
        ->and($secondRunCounts)->toBe($firstRunCounts)
        ->and(DB::table('team_manager_assignments')->count())->toBe(0);
});

test('development seeder refuses to run outside local and testing environments', function () {
    $this->seed(TeamSeeder::class);
    $this->app['env'] = 'production';

    expect(fn () => app(DevelopmentDataSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'only run in local or testing environments');

    expect(User::query()->count())->toBe(0)
        ->and(Innovation::query()->count())->toBe(0)
        ->and(InnovationActivity::query()->count())->toBe(0)
        ->and(DB::table('team_memberships')->count())->toBe(0)
        ->and(DB::table('team_manager_assignments')->count())->toBe(0)
        ->and(Team::query()->count())->toBe(6);
});

test('development seeder refuses reserved user collisions without modifying the existing user', function () {
    $this->seed(TeamSeeder::class);
    $existingUser = User::factory()->create([
        'name' => 'Existing Employee',
        'email' => 'roadmap.dev.ita-data@example.test',
    ]);
    $existingPassword = $existingUser->getRawOriginal('password');

    expect(fn () => app(DevelopmentDataSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'reserved development account');

    $existingUser->refresh();

    expect(User::query()->count())->toBe(1)
        ->and($existingUser->name)->toBe('Existing Employee')
        ->and($existingUser->getRawOriginal('password'))->toBe($existingPassword)
        ->and($existingUser->is_admin)->toBeFalse()
        ->and($existingUser->teams)->toBeEmpty()
        ->and(Innovation::query()->count())->toBe(0)
        ->and(InnovationActivity::query()->count())->toBe(0)
        ->and(DB::table('team_memberships')->count())->toBe(0)
        ->and(DB::table('team_manager_assignments')->count())->toBe(0);
});
