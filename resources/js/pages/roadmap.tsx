import { InnovationDetailsPanel } from '@/components/roadmap/innovation-details-panel';
import { RoadmapControls, type RoadmapView } from '@/components/roadmap/roadmap-controls';
import type { RoadmapFilters, RoadmapInnovation, RoadmapQuarter, TeamName } from '@/components/roadmap/roadmap-data';
import { RoadmapList } from '@/components/roadmap/roadmap-list';
import { RoadmapTimeline } from '@/components/roadmap/roadmap-timeline';
import InnovationRoadmapLayout from '@/layouts/innovation-roadmap-layout';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

type RoadmapPageProps = {
    innovations: RoadmapInnovation[];
    quarters: RoadmapQuarter[];
    teams: TeamName[];
    filters: RoadmapFilters;
    activeInnovationCount: number;
};

export default function RoadmapPage({ innovations, quarters, teams, filters, activeInnovationCount }: RoadmapPageProps) {
    const [view, setView] = useState<RoadmapView>('timeline');
    const [selectedInnovationId, setSelectedInnovationId] = useState<number | null>(null);
    const selectedInnovation = innovations.find((innovation) => innovation.id === selectedInnovationId) ?? innovations[0] ?? null;
    const emptyState = activeInnovationCount === 0 ? 'no-active' : 'no-match';

    const updateFilters = (selectedTeams: TeamName[], selectedStatuses: RoadmapFilters['statuses']) => {
        router.get(
            route('roadmap'),
            {
                teams: selectedTeams.length > 0 ? selectedTeams : undefined,
                statuses: selectedStatuses.length > 0 ? selectedStatuses : undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const selectInnovation = (innovation: RoadmapInnovation) => {
        setSelectedInnovationId(innovation.id);
    };

    return (
        <InnovationRoadmapLayout activePage="roadmap">
            <Head title="Innovation Roadmap" />
            <main className="mx-auto w-full max-w-[1600px] space-y-4 px-4 py-5 sm:px-6 lg:px-8">
                <div className="flex flex-wrap items-center justify-between gap-2 rounded-md border border-slate-200 bg-white px-3 py-2 text-[11px] text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                    <span className="font-medium">Active innovations from the database</span>
                    <span>Calendar quarters · Dates shown as anticipated release dates</span>
                </div>

                <RoadmapControls
                    view={view}
                    onViewChange={setView}
                    teams={teams}
                    selectedTeams={filters.teams}
                    onSelectedTeamsChange={(selectedTeams) => updateFilters(selectedTeams, filters.statuses)}
                    selectedStatuses={filters.statuses}
                    onSelectedStatusesChange={(selectedStatuses) => updateFilters(filters.teams, selectedStatuses)}
                    innovationCount={innovations.length}
                />

                <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_290px] xl:grid-cols-[minmax(0,1fr)_310px]">
                    <section aria-label={view === 'timeline' ? 'Innovation timeline' : 'Innovation list'}>
                        {view === 'timeline' ? (
                            <RoadmapTimeline
                                innovations={innovations}
                                teams={teams}
                                quarters={quarters}
                                selectedTeams={filters.teams}
                                selectedInnovationId={selectedInnovation?.id ?? null}
                                emptyState={emptyState}
                                onSelectInnovation={selectInnovation}
                            />
                        ) : (
                            <RoadmapList
                                innovations={innovations}
                                selectedInnovationId={selectedInnovation?.id ?? null}
                                emptyState={emptyState}
                                onSelectInnovation={selectInnovation}
                            />
                        )}
                    </section>

                    <InnovationDetailsPanel innovation={selectedInnovation} />
                </div>

                <p className="text-[10px] leading-4 text-slate-600 dark:text-slate-400">
                    Calendar quarters include every quarter covered by a planned date range. A single date places an innovation in that date&apos;s
                    quarter; innovations without either date appear under Unscheduled.
                </p>
            </main>
        </InnovationRoadmapLayout>
    );
}
