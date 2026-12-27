import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
    permission?: string;
};

export type NavSubItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    permission?: string;
    badge?: string;
};

export type SidebarNavItem = {
    title: string;
    icon?: LucideIcon | null;
    href?: NonNullable<InertiaLinkProps['href']>;
    permission?: string;
    items?: NavSubItem[];
};

export type SidebarNavGroup = {
    title: string;
    items: SidebarNavItem[];
};
