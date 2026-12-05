<?php

namespace App\Http\Controllers;

use App\Enums\InnovationStatus;
use App\Enums\InnovationType;
use App\Models\Innovation;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    private const PAGE_SIZE = 5;

    public function __invoke(Request $request): Response
    {
        $teamNames = Team::query()->orderBy('name')->pluck('name')->all();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'team' => ['nullable', 'string', Rule::in($teamNames)],
            'status' => ['nullable', 'string', Rule::in(array_map(fn (InnovationStatus $status): string => $status->value, InnovationStatus::cases()))],
            'type' => ['nullable', 'string', Rule::in(array_map(fn (InnovationType $type): string => $type->value, InnovationType::cases()))],
            'sort' => ['nullable', 'string', Rule::in(['title', 'team', 'status', 'release'])],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $activeInnovations = Innovation::query()->active();
        $totalActiveInnovations = (clone $activeInnovations)->count();
        $groupedStatusCounts = (clone $activeInnovations)
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statusCounts = collect(InnovationStatus::cases())
            ->map(fn (InnovationStatus $status): array => [
                'status' => $status->value,
                'count' => (int) ($groupedStatusCounts[$status->value] ?? 0),
            ])
            ->values();

        $upcomingReleases = (clone $activeInnovations)
            ->whereNotNull('anticipated_release_date')
            ->whereDate('anticipated_release_date', '>=', today()->toDateString())
            ->with('owningTeam:id,name')
            ->orderBy('anticipated_release_date')
            ->orderBy('title')
            ->limit(5)
            ->get(['id', 'title', 'owning_team_id', 'status', 'anticipated_release_date'])
            ->map(fn (Innovation $innovation): array => [
                'id' => $innovation->id,
                'title' => $innovation->title,
                'team' => $innovation->owningTeam->name,
                'status' => $innovation->status->value,
                'releaseDate' => $innovation->anticipated_release_date->toDateString(),
            ])
            ->values();

        $query = (clone $activeInnovations)
            ->select([
                'id',
                'title',
                'owning_team_id',
                'responsible_user_id',
                'type',
                'status',
                'anticipated_release_date',
                'updated_at',
            ])
            ->with([
                'owningTeam:id,name',
                'responsiblePerson:id,name',
            ]);

        if (! empty($filters['search'])) {
            $query->where('title', 'like', '%'.trim($filters['search']).'%');
        }

        if (! empty($filters['team'])) {
            $query->whereHas('owningTeam', fn ($teamQuery) => $teamQuery->where('name', $filters['team']));
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        $sort = $filters['sort'] ?? 'title';

        match ($sort) {
            'team' => $query
                ->orderBy(Team::query()->select('name')->whereColumn('teams.id', 'innovations.owning_team_id'))
                ->orderBy('title'),
            'status' => $query->orderBy('status')->orderBy('title'),
            'release' => $query
                ->orderByRaw('CASE WHEN anticipated_release_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('anticipated_release_date')
                ->orderBy('title'),
            default => $query->orderBy('title'),
        };

        $paginator = $query
            ->orderBy('id')
            ->paginate(self::PAGE_SIZE)
            ->appends(collect($filters)->except('page')->all());

        $unscheduledCount = (clone $activeInnovations)
            ->whereNull('anticipated_release_date')
            ->count();

        return Inertia::render('overview', [
            'kpis' => [
                'total' => $totalActiveInnovations,
                'byStatus' => $statusCounts->mapWithKeys(fn (array $statusCount): array => [
                    $statusCount['status'] => $statusCount['count'],
                ]),
            ],
            'statusChart' => $statusCounts,
            'upcomingReleases' => $upcomingReleases,
            'unscheduledCount' => $unscheduledCount,
            'teams' => Team::query()->orderBy('name')->get(['id', 'name'])->map(fn (Team $team): array => [
                'id' => $team->id,
                'name' => $team->name,
            ]),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'team' => $filters['team'] ?? '',
                'status' => $filters['status'] ?? '',
                'type' => $filters['type'] ?? '',
                'sort' => $sort,
            ],
            'innovations' => [
                'data' => $paginator->getCollection()->map(fn (Innovation $innovation): array => [
                    'id' => $innovation->id,
                    'title' => $innovation->title,
                    'owningTeam' => $innovation->owningTeam->name,
                    'type' => $innovation->type->value,
                    'status' => $innovation->status->value,
                    'anticipatedReleaseDate' => $innovation->anticipated_release_date?->toDateString(),
                    'responsiblePerson' => $innovation->responsiblePerson?->name,
                    'lastUpdated' => $innovation->updated_at->toDateString(),
                ])->values(),
                'meta' => [
                    'currentPage' => $paginator->currentPage(),
                    'lastPage' => $paginator->lastPage(),
                    'perPage' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                ],
                'links' => [
                    'previous' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                ],
            ],
        ]);
    }
}
