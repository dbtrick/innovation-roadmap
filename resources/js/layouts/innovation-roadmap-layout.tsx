import { Link } from '@inertiajs/react';

type InnovationRoadmapLayoutProps = {
    activePage: 'roadmap' | 'overview';
    children: React.ReactNode;
};

export default function InnovationRoadmapLayout({ activePage, children }: InnovationRoadmapLayoutProps) {
    return (
        <div className="min-h-screen bg-[#fffaf2] text-slate-800 dark:bg-[#151927] dark:text-slate-100">
            <header className="border-t-[3px] border-[#252c63] bg-white dark:border-indigo-300 dark:bg-slate-950">
                <div className="mx-auto flex max-w-[1600px] flex-col justify-between gap-4 px-5 py-4 sm:flex-row sm:items-center sm:px-8">
                    <div>
                        <h1 className="text-xl font-semibold tracking-tight text-[#20275c] sm:text-2xl dark:text-indigo-100">
                            Innovation Roadmap
                        </h1>
                        <p className="mt-1 text-xs text-slate-600 sm:text-sm dark:text-slate-300">
                            New tools and ways of working coming to ORIMA, across every team.
                        </p>
                    </div>
                    <div className="text-left sm:text-right">
                        <p className="text-[10px] font-semibold tracking-wide text-slate-500 uppercase dark:text-slate-400">Last synced</p>
                        <p className="mt-1 text-xs text-[#20275c] dark:text-indigo-100">1 Dec 2026, 2:00 am</p>
                    </div>
                </div>

                <nav aria-label="Main navigation" className="border-t border-slate-200 dark:border-slate-800">
                    <div className="mx-auto flex max-w-[1600px] gap-1 px-5 sm:px-8">
                        {activePage === 'roadmap' ? (
                            <span
                                aria-current="page"
                                className="border-b-2 border-[#252c63] px-4 py-3 text-xs font-semibold text-[#20275c] dark:border-indigo-300 dark:text-indigo-100"
                            >
                                Roadmap
                            </span>
                        ) : (
                            <Link
                                href={route('roadmap')}
                                className="border-b-2 border-transparent px-4 py-3 text-xs font-medium text-slate-600 transition hover:border-slate-300 hover:text-[#20275c] dark:text-slate-300 dark:hover:text-white"
                            >
                                Roadmap
                            </Link>
                        )}
                        {activePage === 'overview' ? (
                            <span
                                aria-current="page"
                                className="border-b-2 border-[#252c63] px-4 py-3 text-xs font-semibold text-[#20275c] dark:border-indigo-300 dark:text-indigo-100"
                            >
                                Overview
                            </span>
                        ) : (
                            <Link
                                href={route('overview')}
                                className="border-b-2 border-transparent px-4 py-3 text-xs font-medium text-slate-600 transition hover:border-slate-300 hover:text-[#20275c] dark:text-slate-300 dark:hover:text-white"
                            >
                                Overview
                            </Link>
                        )}
                    </div>
                </nav>
            </header>
            {children}
        </div>
    );
}
