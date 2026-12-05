import { InnovationCard } from '@/components/roadmap/innovation-card';
import { type RoadmapInnovation } from '@/components/roadmap/roadmap-data';

type RoadmapListProps = {
    innovations: RoadmapInnovation[];
    selectedInnovationId: number | null;
    emptyState: 'no-active' | 'no-match';
    onSelectInnovation: (innovation: RoadmapInnovation) => void;
};

export function RoadmapList({ innovations, selectedInnovationId, emptyState, onSelectInnovation }: RoadmapListProps) {
    if (innovations.length === 0) {
        const hasNoActiveInnovations = emptyState === 'no-active';

        return (
            <div className="flex min-h-64 flex-col items-center justify-center rounded-xl border border-dashed border-[#d9cdbc] bg-white/70 px-6 text-center dark:border-slate-700 dark:bg-slate-900/70">
                <h2 className="text-sm font-semibold text-[#20275c] dark:text-indigo-100">
                    {hasNoActiveInnovations ? 'No active innovations yet' : 'No innovations match these filters'}
                </h2>
                <p className="mt-1 max-w-sm text-xs leading-5 text-slate-600 dark:text-slate-300">
                    {hasNoActiveInnovations
                        ? 'Active innovations will appear here when they are added to the roadmap.'
                        : 'Try another team or status to see more of the roadmap.'}
                </p>
            </div>
        );
    }

    return (
        <div className="space-y-2">
            {innovations.map((innovation) => (
                <InnovationCard
                    key={innovation.id}
                    innovation={innovation}
                    selected={innovation.id === selectedInnovationId}
                    onSelect={onSelectInnovation}
                    layout="list"
                />
            ))}
        </div>
    );
}
