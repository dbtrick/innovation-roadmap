import { INNOVATION_STATUSES, type InnovationStatus, type TeamName } from '@/components/roadmap/roadmap-data';
import { LayoutGrid, List } from 'lucide-react';

export type RoadmapView = 'timeline' | 'list';

type RoadmapControlsProps = {
    view: RoadmapView;
    onViewChange: (view: RoadmapView) => void;
    teams: TeamName[];
    selectedTeams: TeamName[];
    onSelectedTeamsChange: (teams: TeamName[]) => void;
    selectedStatuses: InnovationStatus[];
    onSelectedStatusesChange: (statuses: InnovationStatus[]) => void;
    innovationCount: number;
};

type FilterChipProps = {
    active: boolean;
    children: React.ReactNode;
    onClick: () => void;
};

function FilterChip({ active, children, onClick }: FilterChipProps) {
    return (
        <button
            type="button"
            aria-pressed={active}
            onClick={onClick}
            className={`rounded-full border px-3 py-1.5 text-[11px] font-medium whitespace-nowrap transition ${
                active
                    ? 'border-[#252c63] bg-[#252c63] text-white shadow-sm dark:border-indigo-300 dark:bg-indigo-300 dark:text-slate-950'
                    : 'border-[#d8d9e3] bg-white text-[#29315f] hover:border-[#747da6] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-slate-500'
            }`}
        >
            {children}
        </button>
    );
}

export function RoadmapControls({
    view,
    onViewChange,
    teams,
    selectedTeams,
    onSelectedTeamsChange,
    selectedStatuses,
    onSelectedStatusesChange,
    innovationCount,
}: RoadmapControlsProps) {
    const updateTeams = (team: TeamName) => {
        onSelectedTeamsChange(selectedTeams.includes(team) ? selectedTeams.filter((item) => item !== team) : [...selectedTeams, team]);
    };

    const updateStatuses = (status: InnovationStatus) => {
        onSelectedStatusesChange(
            selectedStatuses.includes(status) ? selectedStatuses.filter((item) => item !== status) : [...selectedStatuses, status],
        );
    };

    return (
        <section
            aria-label="Roadmap filters"
            className="rounded-xl border border-[#e6ded2] bg-white/75 p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900/70"
        >
            <div className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                <div className="flex flex-col gap-4">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="mr-1 text-[11px] font-semibold text-slate-600 dark:text-slate-300">View</span>
                        <div className="inline-flex rounded-lg border border-[#d8d9e3] bg-white p-0.5 dark:border-slate-700 dark:bg-slate-950">
                            <button
                                type="button"
                                aria-pressed={view === 'timeline'}
                                onClick={() => onViewChange('timeline')}
                                className={`inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold transition ${view === 'timeline' ? 'bg-[#252c63] text-white dark:bg-indigo-300 dark:text-slate-950' : 'text-slate-600 hover:text-[#252c63] dark:text-slate-300'}`}
                            >
                                <LayoutGrid className="size-3.5" aria-hidden="true" />
                                Timeline
                            </button>
                            <button
                                type="button"
                                aria-pressed={view === 'list'}
                                onClick={() => onViewChange('list')}
                                className={`inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold transition ${view === 'list' ? 'bg-[#252c63] text-white dark:bg-indigo-300 dark:text-slate-950' : 'text-slate-600 hover:text-[#252c63] dark:text-slate-300'}`}
                            >
                                <List className="size-3.5" aria-hidden="true" />
                                List
                            </button>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <span className="mr-1 text-[11px] font-semibold text-slate-600 dark:text-slate-300">Team</span>
                        <FilterChip active={selectedTeams.length === 0} onClick={() => onSelectedTeamsChange([])}>
                            All
                        </FilterChip>
                        {teams.map((team) => (
                            <FilterChip key={team} active={selectedTeams.includes(team)} onClick={() => updateTeams(team)}>
                                {team}
                            </FilterChip>
                        ))}
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <span className="mr-1 text-[11px] font-semibold text-slate-600 dark:text-slate-300">Status</span>
                        <FilterChip active={selectedStatuses.length === 0} onClick={() => onSelectedStatusesChange([])}>
                            All
                        </FilterChip>
                        {INNOVATION_STATUSES.map((status) => (
                            <FilterChip key={status} active={selectedStatuses.includes(status)} onClick={() => updateStatuses(status)}>
                                {status}
                            </FilterChip>
                        ))}
                    </div>
                </div>

                <p aria-live="polite" className="shrink-0 text-right text-[11px] font-medium text-[#252c63] dark:text-indigo-200">
                    {innovationCount} {innovationCount === 1 ? 'innovation' : 'innovations'}
                </p>
            </div>
        </section>
    );
}
