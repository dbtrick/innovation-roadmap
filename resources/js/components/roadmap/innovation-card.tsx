import { formatReleaseMonth, type RoadmapInnovation } from '@/components/roadmap/roadmap-data';
import { StatusPill } from '@/components/roadmap/status-pill';

type InnovationCardProps = {
    innovation: RoadmapInnovation;
    selected: boolean;
    onSelect: (innovation: RoadmapInnovation) => void;
    layout?: 'timeline' | 'list';
};

export function InnovationCard({ innovation, selected, onSelect, layout = 'timeline' }: InnovationCardProps) {
    return (
        <button
            type="button"
            aria-pressed={selected}
            onClick={() => onSelect(innovation)}
            className={`w-full rounded-lg border bg-white text-left transition hover:-translate-y-0.5 hover:border-[#68739f] hover:shadow-sm focus-visible:ring-2 focus-visible:ring-[#252c63] focus-visible:outline-none dark:bg-slate-950 dark:focus-visible:ring-indigo-300 ${
                selected
                    ? 'border-[#252c63] ring-1 ring-[#252c63] dark:border-indigo-300 dark:ring-indigo-300'
                    : 'border-[#e4dbcf] dark:border-slate-700'
            } ${layout === 'timeline' ? 'p-2' : 'flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:justify-between sm:px-4'}`}
        >
            <span className={`block min-w-0 ${layout === 'timeline' ? 'space-y-1.5' : 'flex flex-col gap-1 sm:flex-1'}`}>
                <span className="block line-clamp-2 text-[11px] leading-4 font-semibold text-[#20275c] dark:text-slate-100">
                    {innovation.title}
                </span>
                <StatusPill status={innovation.status} compact />
            </span>
            <span className={`block text-[10px] text-slate-600 dark:text-slate-300 ${layout === 'list' ? 'sm:w-32 sm:text-right' : ''}`}>
                {formatReleaseMonth(innovation.anticipatedReleaseDate)}
            </span>
            {layout === 'list' && (
                <span className="text-[11px] font-medium text-slate-600 sm:w-24 sm:text-right dark:text-slate-300">
                    {innovation.owningTeam}
                </span>
            )}
        </button>
    );
}
