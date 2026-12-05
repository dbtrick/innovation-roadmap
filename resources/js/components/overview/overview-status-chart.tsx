import type { OverviewStatusCount } from '@/components/overview/overview-data';
import type { InnovationStatus } from '@/components/roadmap/roadmap-data';

type OverviewStatusChartProps = {
    statusCounts: OverviewStatusCount[];
    total: number;
};

const statusBarClasses: Record<InnovationStatus, string> = {
    Planned: 'bg-slate-400',
    'In Progress': 'bg-blue-600',
    'On Hold': 'bg-amber-500',
    Completed: 'bg-emerald-600',
};

export function OverviewStatusChart({ statusCounts, total }: OverviewStatusChartProps) {
    const highestCount = Math.max(...statusCounts.map(({ count }) => count), 1);

    return (
        <section className="rounded-lg border border-[#eadfce] bg-white p-4 shadow-sm sm:p-5 dark:border-slate-800 dark:bg-slate-900">
            <div className="flex items-start justify-between gap-4">
                <div>
                    <h3 className="text-sm font-semibold text-[#20275c] dark:text-indigo-100">Innovations by status</h3>
                    <p className="mt-1 text-[11px] text-slate-600 dark:text-slate-300">Current distribution across active innovations.</p>
                </div>
                <span className="text-[10px] text-slate-500 dark:text-slate-400">{total} total</span>
            </div>

            <div className="mt-5 space-y-4" role="list" aria-label="Innovation counts grouped by status">
                {statusCounts.map(({ status, count }) => (
                    <div key={status} className="grid grid-cols-[92px_minmax(0,1fr)_28px] items-center gap-3" role="listitem">
                        <span className="text-[11px] font-medium text-slate-700 dark:text-slate-200">{status}</span>
                        <div
                            className="h-2.5 overflow-hidden rounded-full bg-[#f1ece4] dark:bg-slate-800"
                            role="progressbar"
                            aria-label={`${status} innovations`}
                            aria-valuemin={0}
                            aria-valuemax={Math.max(total, 1)}
                            aria-valuenow={count}
                        >
                            <div
                                className={`h-full rounded-full transition-[width] ${statusBarClasses[status]}`}
                                style={{ width: `${(count / highestCount) * 100}%` }}
                            />
                        </div>
                        <span className="text-right text-xs font-semibold text-[#20275c] tabular-nums dark:text-indigo-100">{count}</span>
                    </div>
                ))}
            </div>
        </section>
    );
}
