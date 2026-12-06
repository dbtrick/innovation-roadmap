import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

type InnovationRoadmapLayoutProps = {
    activePage: 'roadmap' | 'overview';
    children: React.ReactNode;
};

export default function InnovationRoadmapLayout({ activePage, children }: InnovationRoadmapLayoutProps) {
    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: activePage === 'roadmap' ? 'Roadmap' : 'Overview',
            href: activePage === 'roadmap' ? '/roadmap' : '/overview',
        },
    ];

    return <AppLayout breadcrumbs={breadcrumbs}>{children}</AppLayout>;
}
