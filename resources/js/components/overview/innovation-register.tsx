import type { OverviewFilters, OverviewPagination, OverviewTeam } from '@/components/overview/overview-data';
import {
    formatReleaseDate,
    INNOVATION_STATUSES,
    INNOVATION_TYPES,
    type InnovationStatus,
    type InnovationType,
} from '@/components/roadmap/roadmap-data';
import { StatusPill } from '@/components/roadmap/status-pill';
import { Link, router } from '@inertiajs/react';
import { useEffect, useState, type FormEvent } from 'react';

type InnovationRegisterProps = {
    innovations: OverviewPagination;
    teams: OverviewTeam[];
    filters: OverviewFilters;
};

type SortField = OverviewFilters['sort'];

const inputClasses =
    'h-9 w-full rounded-md border border-[#ded5c8] bg-white px-3 text-xs text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#525b8c] focus:ring-2 focus:ring-[#525b8c]/15 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200 dark:placeholder:text-slate-500';

export function InnovationRegister({ innovations, teams, filters }: InnovationRegisterProps) {
    const [search, setSearch] = useState(filters.search);
    const [team, setTeam] = useState(filters.team);
    const [status, setStatus] = useState<InnovationStatus | ''>(filters.status);
    const [type, setType] = useState<InnovationType | ''>(filters.type);
    const [sortField, setSortField] = useState<SortField>(filters.sort);

    useEffect(() => {
        setSearch(filters.search);
        setTeam(filters.team);
        setStatus(filters.status);
        setType(filters.type);
        setSortField(filters.sort);
    }, [filters]);

    const submitFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            route('overview'),
            {
                search: search.trim() || undefined,
                team: team || undefined,
                status: status || undefined,
                type: type || undefined,
                sort: sortField,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const { data, meta, links } = innovations;

    return (
        <section className="overflow-hidden rounded-lg border border-[#eadfce] bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div className="flex flex-wrap items-end justify-between gap-3 border-b border-[#eee6dc] px-4 py-4 sm:px-5 dark:border-slate-800">
                <div>
                    <h3 className="text-sm font-semibold text-[#20275c] dark:text-indigo-100">Innovation register</h3>
                    <p className="mt-1 text-[11px] text-slate-600 dark:text-slate-300">Search, filter, and sort active innovations.</p>
                </div>
                <span className="rounded-full bg-[#f4f0e9] px-2.5 py-1 text-[10px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    {meta.total} {meta.total === 1 ? 'result' : 'results'}
                </span>
            </div>

            <form
                onSubmit={submitFilters}
                className="grid gap-2 border-b border-[#eee6dc] bg-[#fdfbf8] p-4 sm:grid-cols-2 xl:grid-cols-[minmax(220px,1.5fr)_repeat(3,minmax(130px,1fr))_minmax(160px,1fr)_auto] dark:border-slate-800 dark:bg-slate-950/50"
            >
                <label className="space-y-1">
                    <span className="text-[10px] font-semibold text-slate-600 dark:text-slate-300">Search title</span>
                    <input
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Find an innovation..."
                        className={inputClasses}
                    />
                </label>
                <label className="space-y-1">
                    <span className="text-[10px] font-semibold text-slate-600 dark:text-slate-300">Team</span>
                    <select value={team} onChange={(event) => setTeam(event.target.value)} className={inputClasses}>
                        <option value="">All teams</option>
                        {teams.map((teamOption) => (
                            <option key={teamOption.id} value={teamOption.name}>
                                {teamOption.name}
                            </option>
                        ))}
                    </select>
                </label>
                <label className="space-y-1">
                    <span className="text-[10px] font-semibold text-slate-600 dark:text-slate-300">Status</span>
                    <select value={status} onChange={(event) => setStatus(event.target.value as InnovationStatus | '')} className={inputClasses}>
                        <option value="">All statuses</option>
                        {INNOVATION_STATUSES.map((innovationStatus) => (
                            <option key={innovationStatus} value={innovationStatus}>
                                {innovationStatus}
                            </option>
                        ))}
                    </select>
                </label>
                <label className="space-y-1">
                    <span className="text-[10px] font-semibold text-slate-600 dark:text-slate-300">Type</span>
                    <select value={type} onChange={(event) => setType(event.target.value as InnovationType | '')} className={inputClasses}>
                        <option value="">All types</option>
                        {INNOVATION_TYPES.map((innovationType) => (
                            <option key={innovationType} value={innovationType}>
                                {innovationType}
                            </option>
                        ))}
                    </select>
                </label>
                <label className="space-y-1">
                    <span className="text-[10px] font-semibold text-slate-600 dark:text-slate-300">Sort by</span>
                    <select value={sortField} onChange={(event) => setSortField(event.target.value as SortField)} className={inputClasses}>
                        <option value="title">Title (A–Z)</option>
                        <option value="team">Team (A–Z)</option>
                        <option value="status">Status (A–Z)</option>
                        <option value="release">Anticipated release (earliest)</option>
                    </select>
                </label>
                <button
                    type="submit"
                    className="h-9 self-end rounded-md bg-[#252c63] px-3 text-xs font-semibold text-white transition hover:bg-[#343d7c] focus:ring-2 focus:ring-[#525b8c]/50 focus:outline-none"
                >
                    Apply
                </button>
            </form>

            <div className="overflow-x-auto">
                <table className="w-full min-w-[1050px] border-collapse text-left">
                    <thead className="bg-white dark:bg-slate-900">
                        <tr className="border-b border-[#eee6dc] dark:border-slate-800">
                            <th className="px-4 py-3 text-[10px] font-semibold tracking-wide text-slate-500 uppercase sm:px-5">Title</th>
                            <th className="px-3 py-3 text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Team</th>
                            <th className="px-3 py-3 text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Type</th>
                            <th className="px-3 py-3 text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Status</th>
                            <th className="px-3 py-3 text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Anticipated release</th>
                            <th className="px-3 py-3 text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Responsible person</th>
                            <th className="px-3 py-3 text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Last updated</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-[#f0e9df] dark:divide-slate-800">
                        {data.length > 0 ? (
                            data.map((innovation) => (
                                <tr key={innovation.id} className="transition hover:bg-[#fdfbf8] dark:hover:bg-slate-800/40">
                                    <td className="max-w-[260px] px-4 py-3 sm:px-5">
                                        <span className="block truncate text-xs font-semibold text-slate-800 dark:text-slate-100">
                                            {innovation.title}
                                        </span>
                                    </td>
                                    <td className="px-3 py-3 text-xs font-medium text-slate-700 dark:text-slate-200">{innovation.owningTeam}</td>
                                    <td className="max-w-[180px] px-3 py-3 text-xs text-slate-600 dark:text-slate-300">{innovation.type}</td>
                                    <td className="px-3 py-3">
                                        <StatusPill status={innovation.status} compact />
                                    </td>
                                    <td className="px-3 py-3 text-xs text-slate-600 dark:text-slate-300">
                                        {formatReleaseDate(innovation.anticipatedReleaseDate)}
                                    </td>
                                    <td className="px-3 py-3 text-xs text-slate-600 dark:text-slate-300">
                                        {innovation.responsiblePerson ?? 'Unassigned'}
                                    </td>
                                    <td className="px-3 py-3 text-xs text-slate-500 dark:text-slate-400">
                                        {formatReleaseDate(innovation.lastUpdated)}
                                    </td>
                                </tr>
                            ))
                        ) : (
                            <tr>
                                <td colSpan={7} className="px-5 py-12 text-center">
                                    <p className="text-xs font-semibold text-[#20275c] dark:text-indigo-100">No innovations match these filters</p>
                                    <p className="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                        Try a different title, team, status, or type.
                                    </p>
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3 border-t border-[#eee6dc] px-4 py-3 sm:px-5 dark:border-slate-800">
                <p className="text-[10px] text-slate-500 dark:text-slate-400">
                    Showing {meta.from ?? 0}–{meta.to ?? 0} of {meta.total} active innovations
                </p>
                <div className="flex items-center gap-2">
                    {links.previous ? (
                        <Link
                            href={links.previous}
                            preserveState
                            preserveScroll
                            className="rounded-md border border-[#ded5c8] bg-white px-3 py-1.5 text-[10px] font-medium text-slate-700 transition hover:bg-[#f7f3ed] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            Previous
                        </Link>
                    ) : (
                        <span className="cursor-not-allowed rounded-md border border-[#ded5c8] bg-white px-3 py-1.5 text-[10px] font-medium text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                            Previous
                        </span>
                    )}
                    <span className="min-w-16 text-center text-[10px] font-medium text-slate-600 tabular-nums dark:text-slate-300">
                        Page {meta.currentPage} of {meta.lastPage}
                    </span>
                    {links.next ? (
                        <Link
                            href={links.next}
                            preserveState
                            preserveScroll
                            className="rounded-md border border-[#ded5c8] bg-white px-3 py-1.5 text-[10px] font-medium text-slate-700 transition hover:bg-[#f7f3ed] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            Next
                        </Link>
                    ) : (
                        <span className="cursor-not-allowed rounded-md border border-[#ded5c8] bg-white px-3 py-1.5 text-[10px] font-medium text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                            Next
                        </span>
                    )}
                </div>
            </div>
        </section>
    );
}
