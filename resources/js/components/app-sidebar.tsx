import { Link } from '@inertiajs/react';
import {
    BookOpen,
    FileSignature,
    Landmark,
    LayoutGrid,
    ListTree,
    PiggyBank,
    Scale,
    Settings,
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
    { title: 'Pengaturan', href: '/settings/calculation', icon: Settings },
];

const footerNavItems: NavItem[] = [];

export function AppSidebar() {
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
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
