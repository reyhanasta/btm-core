import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useId, useMemo, useRef, useState } from 'react';
import { useSidebar } from '@/components/ui/sidebar';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import type { NavSubItem, SidebarNavGroup, SidebarNavItem } from '@/types';

function matchesRoute(href: string, currentUrl: string): boolean {
    return currentUrl === href || currentUrl.startsWith(`${href}/`);
}

function SidebarTooltip({
    label,
    hidden,
    children,
}: {
    label: string;
    hidden: boolean;
    children: ReactNode;
}) {
    return (
        <Tooltip>
            <TooltipTrigger asChild>{children}</TooltipTrigger>
            <TooltipContent
                side="right"
                align="center"
                sideOffset={12}
                hidden={hidden}
                className="border border-sidebar-border bg-sidebar-accent px-2.5 py-1.5 text-xs font-medium text-sidebar-foreground shadow-xl shadow-black/40 [&>span]:hidden"
            >
                {label}
            </TooltipContent>
        </Tooltip>
    );
}

function NavLink({
    title,
    href,
    icon: Icon,
    isActive,
    isCollapsed,
    onNavigate,
}: {
    title: string;
    href: NonNullable<SidebarNavItem['href']>;
    icon?: SidebarNavItem['icon'];
    isActive: boolean;
    isCollapsed: boolean;
    onNavigate: () => void;
}) {
    const link = (
        <Link
            href={href}
            prefetch
            onClick={onNavigate}
            aria-current={isActive ? 'page' : undefined}
            aria-label={title}
            className={cn(
                'flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-[13px] font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-sidebar-ring/60',
                'group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:px-0',
                isActive
                    ? 'bg-primary/10 text-primary'
                    : 'text-sidebar-foreground/80 hover:bg-sidebar-accent hover:text-sidebar-foreground',
            )}
        >
            {Icon && (
                <Icon
                    className={cn(
                        'size-4 shrink-0',
                        isActive
                            ? 'text-primary'
                            : 'text-sidebar-muted-foreground',
                    )}
                />
            )}
            <span className="truncate group-data-[collapsible=icon]:hidden">
                {title}
            </span>
        </Link>
    );

    return (
        <li className="relative">
            <SidebarTooltip label={title} hidden={!isCollapsed}>
                {link}
            </SidebarTooltip>
        </li>
    );
}

function NavSubLink({
    item,
    isActive,
    onNavigate,
}: {
    item: NavSubItem;
    isActive: boolean;
    onNavigate: () => void;
}) {
    return (
        <li>
            <Link
                href={item.href}
                prefetch
                onClick={onNavigate}
                aria-current={isActive ? 'page' : undefined}
                className={cn(
                    'flex w-full items-center justify-between gap-2 rounded-md px-2.5 py-1.5 text-xs font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-sidebar-ring/60',
                    isActive
                        ? 'bg-primary/10 text-primary'
                        : 'text-sidebar-foreground/70 hover:bg-sidebar-accent/80 hover:text-sidebar-foreground',
                )}
            >
                <span className="truncate">{item.title}</span>
                {item.badge && (
                    <span className="rounded-full border border-primary/25 bg-primary/15 px-1.5 py-0.5 text-[10px] leading-none font-semibold text-primary">
                        {item.badge}
                    </span>
                )}
            </Link>
        </li>
    );
}

function NavBranch({
    title,
    icon: Icon,
    items,
    isCollapsed,
    isOpen,
    activeHref,
    onToggle,
    onNavigate,
}: {
    title: string;
    icon?: SidebarNavItem['icon'];
    items: NavSubItem[];
    isCollapsed: boolean;
    isOpen: boolean;
    activeHref?: string;
    onToggle: () => void;
    onNavigate: () => void;
}) {
    const submenuId = useId();
    const hasActiveChild = items.some(
        (item) => toUrl(item.href) === activeHref,
    );

    return (
        <li className="relative">
            <SidebarTooltip label={title} hidden={!isCollapsed}>
                <button
                    type="button"
                    aria-expanded={isOpen}
                    aria-controls={submenuId}
                    aria-label={title}
                    onClick={onToggle}
                    className={cn(
                        'flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-[13px] font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-sidebar-ring/60',
                        'group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:px-0',
                        hasActiveChild && isCollapsed
                            ? 'bg-primary/10 text-primary'
                            : 'text-sidebar-foreground/80 hover:bg-sidebar-accent hover:text-sidebar-foreground',
                    )}
                >
                    {Icon && (
                        <Icon
                            className={cn(
                                'size-4 shrink-0',
                                hasActiveChild
                                    ? 'text-primary'
                                    : 'text-sidebar-muted-foreground',
                            )}
                        />
                    )}
                    <span className="truncate group-data-[collapsible=icon]:hidden">
                        {title}
                    </span>
                    <ChevronRight
                        className={cn(
                            'ml-auto size-3.5 shrink-0 text-sidebar-muted-foreground transition-transform duration-200 group-data-[collapsible=icon]:hidden',
                            isOpen && 'rotate-90',
                        )}
                    />
                </button>
            </SidebarTooltip>

            <div
                id={submenuId}
                inert={!isOpen}
                className={cn(
                    'grid transition-[grid-template-rows] duration-200 ease-[cubic-bezier(0.16,1,0.3,1)] group-data-[collapsible=icon]:hidden motion-reduce:transition-none',
                    isOpen ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]',
                )}
            >
                <div className="overflow-hidden">
                    <ul className="mt-1 mb-1 ml-4 space-y-0.5 border-l border-sidebar-border pl-2.5">
                        {items.map((item) => (
                            <NavSubLink
                                key={item.title}
                                item={item}
                                isActive={toUrl(item.href) === activeHref}
                                onNavigate={onNavigate}
                            />
                        ))}
                    </ul>
                </div>
            </div>
        </li>
    );
}

export function NavMain({ groups }: { groups: SidebarNavGroup[] }) {
    const { currentUrl } = useCurrentUrl();
    const { state, isMobile, setOpen, setOpenMobile } = useSidebar();
    const isCollapsed = state === 'collapsed' && !isMobile;

    const links = useMemo(() => {
        const result: { href: string; branch?: string }[] = [];

        for (const group of groups) {
            for (const item of group.items) {
                if (item.items) {
                    for (const subItem of item.items) {
                        result.push({
                            href: toUrl(subItem.href),
                            branch: item.title,
                        });
                    }
                } else if (item.href) {
                    result.push({ href: toUrl(item.href) });
                }
            }
        }

        return result;
    }, [groups]);

    const activeHref = useMemo(() => {
        return links
            .filter((link) => matchesRoute(link.href, currentUrl))
            .reduce<string | undefined>(
                (best, link) =>
                    !best || link.href.length > best.length ? link.href : best,
                undefined,
            );
    }, [links, currentUrl]);

    const activeBranchTitle = useMemo(
        () => links.find((link) => link.href === activeHref)?.branch ?? null,
        [links, activeHref],
    );

    const [openGroups, setOpenGroups] = useState<Set<string>>(() => new Set());

    useEffect(() => {
        if (!activeBranchTitle) {
            return;
        }

        setOpenGroups((previous) => {
            if (previous.has(activeBranchTitle)) {
                return previous;
            }

            const next = new Set(previous);
            next.add(activeBranchTitle);

            return next;
        });
    }, [activeBranchTitle]);

    const previousUrl = useRef(currentUrl);

    useEffect(() => {
        if (previousUrl.current === currentUrl) {
            return;
        }

        previousUrl.current = currentUrl;

        if (isMobile) {
            setOpenMobile(false);
        }
    }, [currentUrl, isMobile, setOpenMobile]);

    const closeMobileSidebar = () => {
        if (isMobile) {
            setOpenMobile(false);
        }
    };

    const toggleBranch = (title: string) => {
        if (isCollapsed) {
            setOpen(true);
            setOpenGroups((previous) => new Set(previous).add(title));

            return;
        }

        setOpenGroups((previous) => {
            const next = new Set(previous);

            if (next.has(title)) {
                next.delete(title);
            } else {
                next.add(title);
            }

            return next;
        });
    };

    return (
        <nav aria-label="Navigasi utama" className="flex flex-col gap-4">
            {groups.map((group) => (
                <div key={group.title} className="space-y-1">
                    <div className="px-2.5 pb-1 text-[11px] leading-4 font-semibold tracking-wider text-sidebar-muted-foreground uppercase group-data-[collapsible=icon]:hidden">
                        {group.title}
                    </div>
                    <ul className="flex flex-col gap-0.5">
                        {group.items.map((item) => {
                            if (item.items) {
                                return (
                                    <NavBranch
                                        key={item.title}
                                        title={item.title}
                                        icon={item.icon}
                                        items={item.items}
                                        isCollapsed={isCollapsed}
                                        isOpen={
                                            !isCollapsed &&
                                            openGroups.has(item.title)
                                        }
                                        activeHref={activeHref}
                                        onToggle={() =>
                                            toggleBranch(item.title)
                                        }
                                        onNavigate={closeMobileSidebar}
                                    />
                                );
                            }

                            if (!item.href) {
                                return null;
                            }

                            return (
                                <NavLink
                                    key={item.title}
                                    title={item.title}
                                    href={item.href}
                                    icon={item.icon}
                                    isActive={toUrl(item.href) === activeHref}
                                    isCollapsed={isCollapsed}
                                    onNavigate={closeMobileSidebar}
                                />
                            );
                        })}
                    </ul>
                </div>
            ))}
        </nav>
    );
}
