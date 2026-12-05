import type { OverviewKpis } from '@/components/overview/overview-data';
import type { InnovationStatus } from '@/components/roadmap/roadmap-data';
import { CheckCircle2, CircleDashed, CirclePause, CirclePlay, Layers3 } from 'lucide-react';

type OverviewKpiCardsProps = {
    kpis: OverviewKpis;
};

const kpiStyles: { label: string; status?: InnovationStatus; icon: typeof Layers3; tone: string }[] = [
    { label: 'Total Innovations', icon: Layers3, tone: 'bg-indigo-50 text-[#252c63] dark:bg-indigo-950 dark:text-indigo-200' },
    { label: 'Planned', status: 'Planned', icon: CircleDashed, tone: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200' },
    { label: 'In Progress', status: 'In Progress', icon: CirclePlay, tone: 'bg-blue-50 text-blue-800 dark:bg-blue-950 dark:text-blue-200' },
    { label: 'On Hold', status: 'On Hold', icon: CirclePause, tone: 'bg-amber-50 text-amber-900 dark:bg-amber-950 dark:text-amber-200' },
    { label: 'Completed', status: 'Completed', icon: CheckCircle2, tone: 'bg-emerald-50 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200' },
];

export function OverviewKpiCards({ kpis }: OverviewKpiCardsProps) {
    return (
        <section aria-label="Innovation totals" className="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
            {kpiStyles.map(({ label, status, icon: Icon, tone }) => {
                const count = status ? kpis.byStatus[status] : kpis.total;

                return (
                    <article
                        key={label}
                        className="rounded-lg border border-[#eadfce] bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div className="flex items-center justify-between gap-2">
                            <p className="text-[11px] font-medium text-slate-600 dark:text-slate-300">{label}</p>
                            <span className={`flex size-8 items-center justify-center rounded-md ${tone}`}>
                                <Icon aria-hidden="true" className="size-4" />
                            </span>
                        </div>
                        <p className="mt-3 text-2xl font-semibold tracking-tight text-[#20275c] dark:text-indigo-100">{count}</p>
                        <p className="mt-1 text-[10px] text-slate-500 dark:text-slate-400">active records</p>
                    </article>
                );
            })}
        </section>
    );
}
