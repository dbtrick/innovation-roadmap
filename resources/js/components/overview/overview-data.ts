import type { InnovationStatus, InnovationType } from '@/components/roadmap/roadmap-data';

export type OverviewInnovation = {
    id: number;
    title: string;
    owningTeam: string;
    type: InnovationType;
    status: InnovationStatus;
    anticipatedReleaseDate: string | null;
    responsiblePerson: string | null;
    lastUpdated: string;
};

export type OverviewTeam = {
    id: number;
    name: string;
};

export type OverviewFilters = {
    search: string;
    team: string;
    status: InnovationStatus | '';
    type: InnovationType | '';
    sort: 'title' | 'team' | 'status' | 'release';
};

export type OverviewStatusCount = {
    status: InnovationStatus;
    count: number;
};

export type OverviewKpis = {
    total: number;
    byStatus: Record<InnovationStatus, number>;
};

export type OverviewPagination = {
    data: OverviewInnovation[];
    meta: {
        currentPage: number;
        lastPage: number;
        perPage: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    links: {
        previous: string | null;
        next: string | null;
    };
};

export type OverviewRelease = {
    id: number;
    title: string;
    team: string;
    status: InnovationStatus;
    releaseDate: string;
};
