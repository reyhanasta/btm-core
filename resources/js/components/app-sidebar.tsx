import { Link } from '@inertiajs/react';
import {
    BookOpen,
    Database,
    FileChartColumn,
    Landmark,
    Layers,
    LayoutGrid,
    Lock,
    PanelLeft,
    PiggyBank,
    Settings,
    ShieldCheck,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    useSidebar,
} from '@/components/ui/sidebar';
import { useAuthUser } from '@/lib/btm';
import type { SidebarNavGroup, SidebarNavItem } from '@/types';

const mainNavGroups: SidebarNavGroup[] = [
    {
        title: 'Ringkasan',
        items: [
            {
                title: 'Dashboard',
                href: '/dashboard',
                icon: LayoutGrid,
            },
        ],
    },
    {
        title: 'Operasional',
        items: [
            {
                title: 'Nasabah',
                icon: Users,
                items: [
                    { title: 'Data Nasabah', href: '/nasabah' },
                    {
                        title: 'Verifikasi Data',
                        href: '/verifikasi',
                        permission: 'verification.manage',
                    },
                ],
            },
            {
                title: 'Tabungan',
                icon: PiggyBank,
                items: [
                    { title: 'Rekening Tabungan', href: '/tabungan' },
                    {
                        title: 'Transaksi Tabungan',
                        href: '/tabungan/transactions',
                    },
                ],
            },
            {
                title: 'Pembiayaan',
                icon: Landmark,
                items: [
                    { title: 'Daftar Pembiayaan', href: '/kredit' },
                    { title: 'Akad', href: '/spp' },
                ],
            },
        ],
    },
    {
        title: 'Akuntansi',
        items: [
            {
                title: 'Jurnal Umum',
                href: '/gl/jurnal',
                icon: BookOpen,
            },
            {
                title: 'Laporan Keuangan',
                icon: FileChartColumn,
                items: [
                    {
                        title: 'Neraca Percobaan',
                        href: '/gl/neraca-percobaan',
                    },
                    { title: 'Buku Besar', href: '/gl/buku-besar' },
                    { title: 'Neraca', href: '/gl/neraca' },
                    { title: 'Laba Rugi', href: '/gl/laba-rugi' },
                ],
            },
            {
                title: 'Perkiraan (COA)',
                href: '/gl/perkiraan',
                icon: Layers,
                permission: 'accounting.manage',
            },
            {
                title: 'Tutup Buku',
                href: '/gl/tutup-buku',
                icon: Lock,
                permission: 'accounting.manage',
            },
        ],
    },
    {
        title: 'Administrasi',
        items: [
            {
                title: 'Master Data',
                icon: Database,
                items: [
                    {
                        title: 'Definisi Produk',
                        href: '/master/produk',
                        permission: 'settings.manage',
                    },
                    {
                        title: 'Pihak SPP',
                        href: '/settings/pihak',
                        permission: 'settings.manage',
                    },
                ],
            },
            {
                title: 'Akses & Keamanan',
                icon: ShieldCheck,
                items: [
                    {
                        title: 'Pengguna',
                        href: '/users',
                        permission: 'users.manage',
                    },
                    {
                        title: 'Role & Izin',
                        href: '/roles',
                        permission: 'roles.manage',
                    },
                    {
                        title: 'Log Aktivitas',
                        href: '/activity-logs',
                        permission: 'activity_logs.view',
                    },
                ],
            },
            {
                title: 'Pengaturan',
                href: '/settings/calculation',
                icon: Settings,
                permission: 'settings.manage',
            },
        ],
    },
];

function filterVisibleItems(
    items: SidebarNavItem[],
    permissions: Set<string>,
): SidebarNavItem[] {
    return items.flatMap((item) => {
        if (item.permission && !permissions.has(item.permission)) {
            return [];
        }

        if (item.items) {
            const visibleItems = item.items.filter(
                (subItem) =>
                    !subItem.permission || permissions.has(subItem.permission),
            );

            return visibleItems.length > 0
                ? [{ ...item, items: visibleItems }]
                : [];
        }

        return item.href ? [item] : [];
    });
}

export function AppSidebar() {
    const user = useAuthUser();
    const { state, isMobile, setOpenMobile, toggleSidebar } = useSidebar();
    const isCollapsed = state === 'collapsed' && !isMobile;
    const permissions = new Set(user?.permissions ?? []);
    const mainNav = mainNavGroups
        .map((group) => ({
            ...group,
            items: filterVisibleItems(group.items, permissions),
        }))
        .filter((group) => group.items.length > 0);

    return (
        <Sidebar collapsible="icon" variant="sidebar" className="z-30">
            <SidebarHeader className="flex h-16 shrink-0 flex-row items-center justify-between gap-0 border-b border-sidebar-border/80 px-4 py-0 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:px-0">
                <Link
                    href="/dashboard"
                    prefetch
                    aria-label="Dashboard"
                    onClick={() => {
                        if (isMobile) {
                            setOpenMobile(false);
                        }
                    }}
                    className="flex min-w-0 items-center gap-3 group-data-[collapsible=icon]:gap-0"
                >
                    <AppLogo />
                </Link>
                {!isCollapsed && (
                    <button
                        type="button"
                        onClick={toggleSidebar}
                        title="Toggle sidebar"
                        aria-label="Toggle sidebar"
                        className="hidden size-7 shrink-0 items-center justify-center rounded-md text-sidebar-muted-foreground transition-colors hover:bg-sidebar-accent hover:text-sidebar-foreground focus-visible:ring-2 focus-visible:ring-sidebar-ring/60 focus-visible:outline-none md:inline-flex"
                    >
                        <PanelLeft className="size-4" />
                    </button>
                )}
            </SidebarHeader>

            <SidebarContent className="sidebar-scroll px-2.5 py-3">
                <NavMain groups={mainNav} />
            </SidebarContent>

            <SidebarFooter className="shrink-0 gap-0 border-t border-sidebar-border/80 p-3 group-data-[collapsible=icon]:p-2">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
