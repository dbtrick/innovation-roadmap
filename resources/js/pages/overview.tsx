import { InnovationRegister } from '@/components/overview/innovation-register';
import type {
    OverviewFilters,
    OverviewKpis,
    OverviewPagination,
    OverviewRelease,
    OverviewStatusCount,
    OverviewTeam,
} from '@/components/overview/overview-data';
import { OverviewKpiCards } from '@/components/overview/overview-kpi-cards';
import { OverviewStatusChart } from '@/components/overview/overview-status-chart';
import { UpcomingReleases } from '@/components/overview/upcoming-releases';
import InnovationRoadmapLayout from '@/layouts/innovation-roadmap-layout';
import { Head } from '@inertiajs/react';

type OverviewPageProps = {
    kpis: OverviewKpis;
    statusChart: OverviewStatusCount[];
    upcomingReleases: OverviewRelease[];
    unscheduledCount: number;
    teams: OverviewTeam[];
    filters: OverviewFilters;
    innovations: OverviewPagination;
};

export default function OverviewPage({ kpis, statusChart, upcomingReleases, unscheduledCount, teams, filters, innovations }: OverviewPageProps) {
    return (
        <InnovationRoadmapLayout activePage="overview">
            <Head title="Overview" />
            <main className="mx-auto w-full max-w-[1600px] space-y-5 px-4 py-5 sm:px-6 lg:px-8">
                <div className="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 className="text-lg font-semibold tracking-tight text-[#20275c] dark:text-indigo-100">Overview</h2>
                        <p className="mt-1 text-xs text-slate-600 dark:text-slate-300">A summary of innovation work across all teams.</p>
                    </div>
                    <p className="rounded-full border border-[#eadfce] bg-white px-3 py-1 text-[10px] font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        Live database data
                    </p>
                </div>

                <OverviewKpiCards kpis={kpis} />

                <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.35fr)]">
                    <OverviewStatusChart statusCounts={statusChart} total={kpis.total} />
                    <UpcomingReleases releases={upcomingReleases} unscheduledCount={unscheduledCount} />
                </div>

                <InnovationRegister innovations={innovations} teams={teams} filters={filters} />
            </main>
        </InnovationRoadmapLayout>
    );
}
