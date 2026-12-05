import type { OverviewRelease } from '@/components/overview/overview-data';
import { formatReleaseDate } from '@/components/roadmap/roadmap-data';
import { StatusPill } from '@/components/roadmap/status-pill';
import { Link } from '@inertiajs/react';
import { ArrowUpRight, CalendarDays } from 'lucide-react';

type UpcomingReleasesProps = {
    releases: OverviewRelease[];
    unscheduledCount: number;
};

export function UpcomingReleases({ releases, unscheduledCount }: UpcomingReleasesProps) {
    return (
        <section className="rounded-lg border border-[#eadfce] bg-white p-4 shadow-sm sm:p-5 dark:border-slate-800 dark:bg-slate-900">
            <div className="flex items-start justify-between gap-4">
                <div>
                    <h3 className="text-sm font-semibold text-[#20275c] dark:text-indigo-100">Upcoming releases</h3>
                    <p className="mt-1 text-[11px] text-slate-600 dark:text-slate-300">Nearest anticipated release dates first.</p>
                </div>
                <CalendarDays aria-hidden="true" className="mt-0.5 size-4 text-[#525b8c] dark:text-indigo-300" />
            </div>

            {releases.length > 0 ? (
                <ul className="mt-4 divide-y divide-[#f0e9df] dark:divide-slate-800">
                    {releases.map((release) => (
                        <li key={release.id} className="flex flex-wrap items-center justify-between gap-2 py-3 first:pt-0 last:pb-0">
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-xs font-semibold text-slate-800 dark:text-slate-100">{release.title}</p>
                                <p className="mt-1 text-[10px] text-slate-500 dark:text-slate-400">{release.team}</p>
                            </div>
                            <div className="flex items-center gap-3">
                                <StatusPill status={release.status} compact />
                                <span className="min-w-[78px] text-right text-[10px] font-medium text-[#20275c] dark:text-indigo-100">
                                    {formatReleaseDate(release.releaseDate)}
                                </span>
                            </div>
                        </li>
                    ))}
                </ul>
            ) : (
                <div className="mt-4 rounded-md border border-dashed border-[#d9cdbc] px-4 py-6 text-center dark:border-slate-700">
                    <p className="text-xs font-medium text-slate-700 dark:text-slate-200">No upcoming releases</p>
                    <p className="mt-1 text-[10px] text-slate-500 dark:text-slate-400">No active innovations have upcoming release dates.</p>
                </div>
            )}

            <div className="mt-4 flex items-center justify-between gap-2 border-t border-[#f0e9df] pt-3 dark:border-slate-800">
                <p className="text-[10px] text-slate-500 dark:text-slate-400">
                    {unscheduledCount > 0
                        ? `${unscheduledCount} ${unscheduledCount === 1 ? 'innovation has' : 'innovations have'} no anticipated release date.`
                        : 'All active innovations have an anticipated release date.'}
                </p>
                <Link
                    href={route('roadmap')}
                    className="inline-flex shrink-0 items-center gap-1 text-[10px] font-semibold text-[#252c63] hover:underline dark:text-indigo-200"
                >
                    Roadmap <ArrowUpRight aria-hidden="true" className="size-3" />
                </Link>
            </div>
        </section>
    );
}
