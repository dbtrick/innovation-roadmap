export const TEAM_NAMES = ['ITA', 'DATA', 'ITS', 'Corporate', 'Research', 'Other'] as const;

export type TeamName = (typeof TEAM_NAMES)[number];

export const INNOVATION_STATUSES = ['Planned', 'In Progress', 'On Hold', 'Completed'] as const;

export type InnovationStatus = (typeof INNOVATION_STATUSES)[number];

export const INNOVATION_TYPES = [
    'Application',
    'Internal Tool',
    'Feature Enhancement',
    'Business Process',
    'Standard/Certification',
    'Other Development',
] as const;

export type InnovationType = (typeof INNOVATION_TYPES)[number];

export type RoadmapQuarter = {
    key: string;
    label: string;
    months: string;
    startDate: string;
    endDate: string;
};

export type InnovationHistoryItem = {
    id: number;
    eventType: string;
    occurredAt: string | null;
    actor: string | null;
    summary: string | null;
};

export type RoadmapInnovation = {
    id: number;
    title: string;
    description: string;
    owningTeam: TeamName;
    type: InnovationType;
    status: InnovationStatus;
    startDate: string | null;
    anticipatedReleaseDate: string | null;
    responsiblePerson: string | null;
    creator: string | null;
    lastUpdated: string | null;
    quarterKeys: string[];
    history: InnovationHistoryItem[];
};

export type RoadmapFilters = {
    teams: TeamName[];
    statuses: InnovationStatus[];
};

export function formatReleaseMonth(date: string | null): string {
    if (!date) {
        return 'No release date';
    }

    return new Intl.DateTimeFormat('en', { month: 'short', year: 'numeric' }).format(new Date(`${date}T12:00:00`));
}

export function formatReleaseDate(date: string | null): string {
    if (!date) {
        return 'Not scheduled';
    }

    return new Intl.DateTimeFormat('en', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(`${date}T12:00:00`));
}
