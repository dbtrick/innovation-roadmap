import type { InnovationStatus } from '@/components/roadmap/roadmap-data';

const statusClasses: Record<InnovationStatus, string> = {
    Planned: 'border-slate-300 bg-slate-50 text-slate-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200',
    'In Progress': 'border-blue-300 bg-blue-50 text-blue-800 dark:border-blue-700 dark:bg-blue-950 dark:text-blue-200',
    'On Hold': 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200',
    Completed: 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-700 dark:bg-emerald-950 dark:text-emerald-200',
};

type StatusPillProps = {
    status: InnovationStatus;
    compact?: boolean;
};

export function StatusPill({ status, compact = false }: StatusPillProps) {
    return (
        <span
            className={`inline-flex w-fit items-center rounded-full border font-medium ${statusClasses[status]} ${compact ? 'px-2 py-0.5 text-[10px]' : 'px-2.5 py-1 text-xs'}`}
        >
            {status}
        </span>
    );
}
