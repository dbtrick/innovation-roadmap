<?php

namespace App\Http\Controllers;

use App\Enums\InnovationStatus;
use App\Models\Innovation;
use App\Models\InnovationActivity;
use App\Models\Team;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RoadmapController extends Controller
{
    /** @var list<string> */
    private const APPROVED_TEAMS = ['ITA', 'DATA', 'ITS', 'Corporate', 'Research', 'Other'];

    public function __invoke(Request $request): Response
    {
        $teams = Team::query()
            ->whereIn('name', self::APPROVED_TEAMS)
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $statuses = array_map(
            fn (InnovationStatus $status): string => $status->value,
            InnovationStatus::cases(),
        );

        $filters = $request->validate([
            'teams' => ['sometimes', 'array', 'max:6'],
            'teams.*' => ['required', 'string', 'distinct', Rule::in($teams)],
            'statuses' => ['sometimes', 'array', 'max:4'],
            'statuses.*' => ['required', 'string', 'distinct', Rule::in($statuses)],
        ]);

        $selectedTeams = array_values($filters['teams'] ?? []);
        $selectedStatuses = array_values($filters['statuses'] ?? []);

        $activeInnovations = Innovation::query()->active();
        $activeInnovationCount = (clone $activeInnovations)->count();

        $query = (clone $activeInnovations)
            ->with([
                'owningTeam:id,name',
                'responsiblePerson:id,name',
                'creator:id,name',
                'activities' => fn (HasMany $activityQuery) => $activityQuery
                    ->select(['id', 'innovation_id', 'actor_user_id', 'event_type', 'occurred_at', 'details'])
                    ->with('actor:id,name')
                    ->orderByDesc('occurred_at')
                    ->orderByDesc('id'),
            ]);

        if ($selectedTeams !== []) {
            $query->whereHas('owningTeam', fn (Builder $teamQuery) => $teamQuery->whereIn('name', $selectedTeams));
        }

        if ($selectedStatuses !== []) {
            $query->whereIn('status', $selectedStatuses);
        }

        $innovations = $query->orderBy('title')->orderBy('id')->get();
        $quarters = $this->calendarQuarters($innovations);

        $roadmapInnovations = $innovations
            ->map(fn (Innovation $innovation): array => [
                'id' => $innovation->id,
                'title' => $innovation->title,
                'description' => $innovation->description,
                'owningTeam' => $innovation->owningTeam->name,
                'type' => $innovation->type->value,
                'status' => $innovation->status->value,
                'startDate' => $innovation->start_date?->toDateString(),
                'anticipatedReleaseDate' => $innovation->anticipated_release_date?->toDateString(),
                'responsiblePerson' => $innovation->responsiblePerson?->name,
                'creator' => $innovation->creator?->name,
                'lastUpdated' => $innovation->updated_at?->toDateString(),
                'quarterKeys' => $this->quarterKeysFor($innovation, $quarters),
                'history' => $innovation->activities
                    ->map(fn (InnovationActivity $activity): array => [
                        'id' => $activity->id,
                        'eventType' => $activity->event_type,
                        'occurredAt' => $activity->occurred_at?->utc()->toISOString(),
                        'actor' => $activity->actor?->name,
                        'summary' => $this->activitySummary($activity),
                    ])
                    ->values(),
            ])
            ->values();

        return Inertia::render('roadmap', [
            'innovations' => $roadmapInnovations,
            'quarters' => $quarters,
            'teams' => $teams,
            'filters' => [
                'teams' => $selectedTeams,
                'statuses' => $selectedStatuses,
            ],
            'activeInnovationCount' => $activeInnovationCount,
        ]);
    }

    /**
     * @param  Collection<int, Innovation>  $innovations
     * @return list<array{key: string, label: string, months: string, startDate: string, endDate: string}>
     */
    private function calendarQuarters(Collection $innovations): array
    {
        $dates = $innovations
            ->flatMap(fn (Innovation $innovation): array => array_filter([
                $innovation->start_date?->toDateString(),
                $innovation->anticipated_release_date?->toDateString(),
            ]))
            ->sort()
            ->values();

        if ($dates->isEmpty()) {
            return [];
        }

        $firstQuarter = CarbonImmutable::parse($dates->first())->startOfQuarter();
        $lastQuarter = CarbonImmutable::parse($dates->last())->startOfQuarter();
        $quarters = [];

        for ($quarterStart = $firstQuarter; $quarterStart->lessThanOrEqualTo($lastQuarter); $quarterStart = $quarterStart->addMonths(3)) {
            $quarterEnd = $quarterStart->endOfQuarter();
            $quarters[] = [
                'key' => $quarterStart->year.'-Q'.$quarterStart->quarter,
                'label' => 'Q'.$quarterStart->quarter.' '.$quarterStart->year,
                'months' => $quarterStart->format('M').' – '.$quarterEnd->format('M'),
                'startDate' => $quarterStart->toDateString(),
                'endDate' => $quarterEnd->toDateString(),
            ];
        }

        return $quarters;
    }

    /**
     * @param  list<array{key: string, label: string, months: string, startDate: string, endDate: string}>  $quarters
     * @return list<string>
     */
    private function quarterKeysFor(Innovation $innovation, array $quarters): array
    {
        $startDate = $innovation->start_date?->toDateString();
        $releaseDate = $innovation->anticipated_release_date?->toDateString();

        if ($startDate !== null && $releaseDate !== null) {
            return collect($quarters)
                ->filter(fn (array $quarter): bool => $startDate <= $quarter['endDate'] && $releaseDate >= $quarter['startDate'])
                ->pluck('key')
                ->values()
                ->all();
        }

        $singleDate = $releaseDate ?? $startDate;

        if ($singleDate === null) {
            return [];
        }

        return collect($quarters)
            ->filter(fn (array $quarter): bool => $singleDate >= $quarter['startDate'] && $singleDate <= $quarter['endDate'])
            ->pluck('key')
            ->values()
            ->all();
    }

    private function activitySummary(InnovationActivity $activity): ?string
    {
        $details = $activity->details ?? [];

        return match ($activity->event_type) {
            'status_changed' => isset($details['old'], $details['new'])
                && is_string($details['old'])
                && is_string($details['new'])
                ? $details['old'].' → '.$details['new']
                : null,
            'anticipated_release_date_changed' => array_key_exists('old', $details) && array_key_exists('new', $details)
                ? $this->formatDateDetail($details['old']).' → '.$this->formatDateDetail($details['new'])
                : null,
            default => null,
        };
    }

    private function formatDateDetail(mixed $date): string
    {
        if ($date === null) {
            return 'Not scheduled';
        }

        if (! is_string($date)) {
            return 'Date unavailable';
        }

        try {
            return CarbonImmutable::parse($date)->format('j M Y');
        } catch (InvalidFormatException) {
            return 'Date unavailable';
        }
    }
}
