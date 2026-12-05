import { InnovationCard } from '@/components/roadmap/innovation-card';
import type { RoadmapInnovation, RoadmapQuarter, TeamName } from '@/components/roadmap/roadmap-data';

type RoadmapTimelineProps = {
    innovations: RoadmapInnovation[];
    teams: TeamName[];
    quarters: RoadmapQuarter[];
    selectedTeams: TeamName[];
    selectedInnovationId: number | null;
    emptyState: 'no-active' | 'no-match';
    onSelectInnovation: (innovation: RoadmapInnovation) => void;
};

export function RoadmapTimeline({
    innovations,
    teams,
    quarters,
    selectedTeams,
    selectedInnovationId,
    emptyState,
    onSelectInnovation,
}: RoadmapTimelineProps) {
    const visibleTeams = selectedTeams.length === 0 ? teams : teams.filter((team) => selectedTeams.includes(team));
    const unscheduledInnovations = innovations.filter((innovation) => innovation.startDate === null && innovation.anticipatedReleaseDate === null);
    const gridStyle = {
        gridTemplateColumns: `120px repeat(${quarters.length}, minmax(162px, 1fr))`,
    };
    const timelineWidth = Math.max(930, 120 + quarters.length * 162);

    if (innovations.length === 0) {
        return <EmptyRoadmap state={emptyState} />;
    }

    return (
        <div className="space-y-4">
            <div className="overflow-x-auto rounded-xl border border-[#e2d9cc] bg-white shadow-sm dark:border-slate-800 dark:bg-slate-950">
                <div style={{ minWidth: `${timelineWidth}px` }}>
                    <div className="grid bg-[#252c63] text-white dark:bg-slate-800" style={gridStyle}>
                        <div className="flex items-center px-3 py-3 text-[11px] font-semibold">Team</div>
                        {quarters.map((quarter) => (
                            <div key={quarter.key} className="border-l border-white/15 px-3 py-2.5">
                                <p className="text-xs font-semibold">{quarter.label}</p>
                                <p className="mt-0.5 text-[10px] text-white/75">{quarter.months}</p>
                            </div>
                        ))}
                    </div>

                    {visibleTeams.map((team) => (
                        <div key={team} className="grid border-t border-[#ece5da] dark:border-slate-800" style={gridStyle}>
                            <div className="bg-[#fbf8f3] px-3 py-4 text-[11px] font-semibold text-[#20275c] dark:bg-slate-900 dark:text-indigo-100">
                                {team}
                            </div>
                            {quarters.map((quarter) => {
                                const quarterInnovations = innovations.filter(
                                    (innovation) => innovation.owningTeam === team && innovation.quarterKeys.includes(quarter.key),
                                );

                                return (
                                    <div
                                        key={`${team}-${quarter.key}`}
                                        className="min-h-32 space-y-2 border-l border-[#ece5da] p-2 dark:border-slate-800"
                                    >
                                        {quarterInnovations.map((innovation) => (
                                            <InnovationCard
                                                key={`${innovation.id}-${quarter.key}`}
                                                innovation={innovation}
                                                selected={innovation.id === selectedInnovationId}
                                                onSelect={onSelectInnovation}
                                            />
                                        ))}
                                    </div>
                                );
                            })}
                        </div>
                    ))}
                </div>
            </div>

            {unscheduledInnovations.length > 0 && (
                <section className="rounded-xl border border-dashed border-[#d9cdbc] bg-white/70 p-4 dark:border-slate-700 dark:bg-slate-900/70">
                    <div className="mb-3 flex items-baseline justify-between gap-3">
                        <div>
                            <h2 className="text-sm font-semibold text-[#20275c] dark:text-indigo-100">Unscheduled</h2>
                            <p className="mt-1 text-[11px] text-slate-600 dark:text-slate-300">
                                Innovations without a start date or anticipated release date.
                            </p>
                        </div>
                        <span className="text-[10px] text-slate-500 dark:text-slate-400">
                            {unscheduledInnovations.length} {unscheduledInnovations.length === 1 ? 'item' : 'items'}
                        </span>
                    </div>
                    <div className="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                        {unscheduledInnovations.map((innovation) => (
                            <InnovationCard
                                key={innovation.id}
                                innovation={innovation}
                                selected={innovation.id === selectedInnovationId}
                                onSelect={onSelectInnovation}
                                layout="list"
                            />
                        ))}
                    </div>
                </section>
            )}
        </div>
    );
}

type EmptyRoadmapProps = {
    state: 'no-active' | 'no-match';
};

function EmptyRoadmap({ state }: EmptyRoadmapProps) {
    const hasNoActiveInnovations = state === 'no-active';

    return (
        <div className="flex min-h-64 flex-col items-center justify-center rounded-xl border border-dashed border-[#d9cdbc] bg-white/70 px-6 text-center dark:border-slate-700 dark:bg-slate-900/70">
            <h2 className="text-sm font-semibold text-[#20275c] dark:text-indigo-100">
                {hasNoActiveInnovations ? 'No active innovations yet' : 'No innovations match these filters'}
            </h2>
            <p className="mt-1 max-w-sm text-xs leading-5 text-slate-600 dark:text-slate-300">
                {hasNoActiveInnovations
                    ? 'Active innovations will appear here when they are added to the roadmap.'
                    : 'Try selecting another team or status to see more of the roadmap.'}
            </p>
        </div>
    );
}
