import React, { ReactNode } from 'react';
import { TablerIconsProps } from '@tabler/icons-react';

export interface NavItem {
    link?: string;
    label: string;
    icon?: React.ComponentType<TablerIconsProps>;
    comingSoon?: boolean;
    isActive?: (isActive: boolean) => boolean;
    badge?: string | number | null | undefined;
    onClick?: () => void;
    showWhen?: () => boolean | undefined;
    loading?: boolean;
    testId?: string;
    children?: NavItem[];
}

export interface BreadcrumbItem {
    link?: string;
    content: ReactNode;
}

export interface StatusToggleConfig {
    status: 'DRAFT' | 'LIVE' | 'PENDING_MANUAL_REVIEW';
    onToggle: () => void;
    statusMessages?: {
        draft?: string;
        live?: string;
    };
}
