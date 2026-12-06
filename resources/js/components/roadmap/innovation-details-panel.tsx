import { formatReleaseDate, type InnovationHistoryItem, type RoadmapInnovation } from '@/components/roadmap/roadmap-data';
import { StatusPill } from '@/components/roadmap/status-pill';

type InnovationDetailsPanelProps = {
    innovation: RoadmapInnovation | null;
};

const activityLabels: Record<string, string> = {
    innovation_created: 'Innovation created',
    status_changed: 'Status changed',
    description_updated: 'Description updated',
    anticipated_release_date_changed: 'Anticipated release changed',
    innovation_archived: 'Innovation archived',
    innovation_restored: 'Innovation restored',
};

export function InnovationDetailsPanel({ innovation }: InnovationDetailsPanelProps) {
    if (!innovation) {
        return (
            <aside className="rounded-xl border border-[#e2d9cc] bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-950">
                <p className="text-sm font-semibold text-[#20275c] dark:text-indigo-100">Innovation details</p>
                <p className="mt-2 text-xs leading-5 text-slate-600 dark:text-slate-300">
                    Select an active roadmap item to see its details and recorded change history.
                </p>
            </aside>
        );
    }

    return (
        <aside className="rounded-xl border border-[#e2d9cc] bg-white p-4 shadow-sm sm:p-5 dark:border-slate-800 dark:bg-slate-950">
            <StatusPill status={innovation.status} />
            <h2 className="mt-3 text-base leading-6 font-semibold text-[#20275c] dark:text-indigo-100">{innovation.title}</h2>
            <p className="mt-2 text-xs leading-5 text-slate-600 dark:text-slate-300">{innovation.description}</p>

            <dl className="mt-5 grid grid-cols-[minmax(90px,0.8fr)_minmax(0,1.2fr)] gap-x-3 gap-y-3 text-[11px] leading-4">
                <MetadataRow label="Start date" value={formatReleaseDate(innovation.startDate)} />
                <MetadataRow label="Anticipated release" value={formatReleaseDate(innovation.anticipatedReleaseDate)} />
                <MetadataRow label="Team" value={innovation.owningTeam} />
                <MetadataRow label="Type" value={innovation.type} />
                <MetadataRow label="Responsible person" value={innovation.responsiblePerson ?? 'Unassigned'} />
                <MetadataRow label="Created by" value={innovation.creator ?? 'Not available'} />
                <MetadataRow label="Last updated" value={formatReleaseDate(innovation.lastUpdated)} />
            </dl>

            <div className="mt-5 border-t border-slate-200 pt-4 dark:border-slate-800">
                <h3 className="text-[10px] font-semibold tracking-[0.12em] text-[#252c63] uppercase dark:text-indigo-200">Change history</h3>
                {innovation.history.length > 0 ? (
                    <ol className="mt-3 space-y-3">
                        {innovation.history.map((item) => (
                            <ActivityItem key={item.id} activity={item} />
                        ))}
                    </ol>
                ) : (
                    <p className="mt-3 text-[10px] leading-4 text-slate-500 dark:text-slate-400">
                        No activity has been recorded for this innovation.
                    </p>
                )}
            </div>
        </aside>
    );
}

type ActivityItemProps = {
    activity: InnovationHistoryItem;
};

function ActivityItem({ activity }: ActivityItemProps) {
    const eventLabel = activityLabels[activity.eventType] ?? activity.eventType.replaceAll('_', ' ');

    return (
        <li className="grid grid-cols-[minmax(0,1fr)] gap-1 text-[10px] leading-4">
            <p className="font-semibold text-slate-700 capitalize dark:text-slate-200">{eventLabel}</p>
            {activity.summary && <p className="text-slate-600 dark:text-slate-300">{activity.summary}</p>}
            <p className="flex flex-wrap gap-x-2 text-slate-500 dark:text-slate-400">
                <time dateTime={activity.occurredAt ?? undefined}>{formatActivityTimestamp(activity.occurredAt)}</time>
                {activity.actor && <span>by {activity.actor}</span>}
            </p>
        </li>
    );
}

type MetadataRowProps = {
    label: string;
    value: string;
};

function MetadataRow({ label, value }: MetadataRowProps) {
    return (
        <>
            <dt className="text-slate-500 dark:text-slate-400">{label}</dt>
            <dd className="min-w-0 font-medium break-words text-[#20275c] dark:text-slate-100">{value}</dd>
        </>
    );
}

function formatActivityTimestamp(timestamp: string | null): string {
    if (timestamp === null) {
        return 'Timestamp unavailable';
    }

    const date = new Date(timestamp);

    if (Number.isNaN(date.getTime())) {
        return 'Timestamp unavailable';
    }

    const formattedTimestamp = new Intl.DateTimeFormat('en', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        timeZone: 'UTC',
    }).format(date);

    return `${formattedTimestamp} UTC`;
}
