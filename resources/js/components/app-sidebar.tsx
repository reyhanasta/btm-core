import { Link } from '@inertiajs/react';
import {
    BookOpen,
    Contact,
    FileSignature,
    Landmark,
    LayoutGrid,
    ListTree,
    PiggyBank,
    Scale,
    Settings,
    ShieldCheck,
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
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    { title: 'Dashboard', href: '/dashboard', icon: LayoutGrid },
    { title: 'Nasabah', href: '/nasabah', icon: Users },
    { title: 'Tabungan', href: '/tabungan', icon: PiggyBank },
    { title: 'Pembiayaan', href: '/kredit', icon: Landmark },
    { title: 'SPP', href: '/spp', icon: FileSignature },
    { title: 'Neraca Percobaan', href: '/gl/neraca-percobaan', icon: Scale },
    { title: 'Buku Besar', href: '/gl/buku-besar', icon: BookOpen },
    { title: 'Jurnal Umum', href: '/gl/jurnal', icon: ListTree },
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
];

const footerNavItems: NavItem[] = [];

export function AppSidebar() {
    const user = useAuthUser();
    const mainNav = mainNavItems.filter(
        (item) =>
            !item.permission ||
            (user?.permissions?.includes(item.permission) ?? false),
    );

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
                <NavMain items={mainNav} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
