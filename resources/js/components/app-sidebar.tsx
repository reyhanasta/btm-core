import { Link } from '@inertiajs/react';
import {
    ArrowLeftRight,
    BadgeCheck,
    BookOpen,
    Contact,
    FileSignature,
    FileText,
    History,
    Landmark,
    LayoutGrid,
    Library,
    ListTree,
    Lock,
    Package,
    PiggyBank,
    Scale,
    Settings,
    ShieldCheck,
    TrendingUp,
    UserCog,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useAuthUser } from '@/lib/btm';
import type { NavGroup, NavItem } from '@/types';

const mainNavGroups: NavGroup[] = [
    {
        title: 'Ringkasan',
        items: [{ title: 'Dashboard', href: '/dashboard', icon: LayoutGrid }],
    },
    {
        title: 'Operasional',
        items: [
            { title: 'Nasabah', href: '/nasabah', icon: Users },
            { title: 'Tabungan', href: '/tabungan', icon: PiggyBank },
            {
                title: 'Transaksi Tabungan',
                href: '/tabungan/transactions',
                icon: ArrowLeftRight,
            },
            { title: 'Pembiayaan', href: '/kredit', icon: Landmark },
            { title: 'Akad', href: '/spp', icon: FileSignature },
            {
                title: 'Verifikasi Data',
                href: '/verifikasi',
                icon: BadgeCheck,
                permission: 'verification.manage',
            },
        ],
    },
    {
        title: 'Akuntansi',
        items: [
            {
                title: 'Neraca Percobaan',
                href: '/gl/neraca-percobaan',
                icon: Scale,
            },
            { title: 'Buku Besar', href: '/gl/buku-besar', icon: BookOpen },
            { title: 'Jurnal Umum', href: '/gl/jurnal', icon: ListTree },
            { title: 'Neraca', href: '/gl/neraca', icon: FileText },
            { title: 'Laba Rugi', href: '/gl/laba-rugi', icon: TrendingUp },
            {
                title: 'Perkiraan (COA)',
                href: '/gl/perkiraan',
                icon: Library,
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
                title: 'Pengguna',
                href: '/users',
                icon: UserCog,
                permission: 'users.manage',
            },
            {
                title: 'Role & Izin',
                href: '/roles',
                icon: ShieldCheck,
                permission: 'roles.manage',
            },
            {
                title: 'Pengaturan',
                href: '/settings/calculation',
                icon: Settings,
                permission: 'settings.manage',
            },
            {
                title: 'Pihak SPP',
                href: '/settings/pihak',
                icon: Contact,
                permission: 'settings.manage',
            },
            {
                title: 'Definisi Produk',
                href: '/master/produk',
                icon: Package,
                permission: 'settings.manage',
            },
            {
                title: 'Log Aktivitas',
                href: '/activity-logs',
                icon: History,
                permission: 'activity_logs.view',
            },
        ],
    },
];

const footerNavItems: NavItem[] = [];

export function AppSidebar() {
    const user = useAuthUser();
    const mainNav = mainNavGroups
        .map((group) => ({
            ...group,
            items: group.items.filter(
                (item) =>
                    !item.permission ||
                    (user?.permissions?.includes(item.permission) ?? false),
            ),
        }))
        .filter((group) => group.items.length > 0);

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain groups={mainNav} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
