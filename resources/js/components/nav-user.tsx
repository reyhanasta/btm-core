import { Link, router, usePage } from '@inertiajs/react';
import { ChevronsUpDown, LogOut } from 'lucide-react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useSidebar } from '@/components/ui/sidebar';
import { UserMenuContent } from '@/components/user-menu-content';
import { useInitials } from '@/hooks/use-initials';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import { logout } from '@/routes';
import type { User } from '@/types';

const ROLE_LABELS: Record<string, string> = {
    admin: 'Administrator',
    teller: 'Teller',
    akuntansi: 'Akuntansi',
};

function roleLabel(user: User): string {
    const role = user.roles?.[0];

    if (!role) {
        return user.email;
    }

    return ROLE_LABELS[role] ?? role;
}

export function NavUser() {
    const { auth } = usePage().props;
    const { state, isMobile } = useSidebar();
    const getInitials = useInitials();
    const cleanup = useMobileNavigation();

    if (!auth.user) {
        return null;
    }

    const user = auth.user;
    const handleLogout = () => {
        cleanup();
        router.flushAll();
    };

    return (
        <div className="flex items-center gap-2 group-data-[collapsible=icon]:justify-center">
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <button
                        type="button"
                        data-test="sidebar-menu-button"
                        aria-label={`Menu pengguna ${user.name}`}
                        className="flex min-w-0 flex-1 items-center gap-3 rounded-lg p-1.5 text-left transition-colors outline-none group-data-[collapsible=icon]:flex-none group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0 hover:bg-sidebar-accent/70 focus-visible:ring-2 focus-visible:ring-sidebar-ring/60"
                    >
                        <Avatar className="size-8 shrink-0 overflow-hidden rounded-full border border-sidebar-primary/30 bg-sidebar-primary/15">
                            <AvatarImage src={user.avatar} alt={user.name} />
                            <AvatarFallback className="rounded-full bg-transparent text-xs font-semibold text-primary">
                                {getInitials(user.name)}
                            </AvatarFallback>
                        </Avatar>
                        <div className="min-w-0 flex-1 leading-tight group-data-[collapsible=icon]:hidden">
                            <p className="truncate text-xs font-semibold text-sidebar-foreground">
                                {user.name}
                            </p>
                            <p className="truncate text-[11px] text-sidebar-muted-foreground">
                                {roleLabel(user)}
                            </p>
                        </div>
                        <ChevronsUpDown className="size-3.5 shrink-0 text-sidebar-muted-foreground group-data-[collapsible=icon]:hidden" />
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    className="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-md"
                    align="end"
                    side={
                        isMobile
                            ? 'bottom'
                            : state === 'collapsed'
                              ? 'left'
                              : 'top'
                    }
                >
                    <UserMenuContent user={user} />
                </DropdownMenuContent>
            </DropdownMenu>
            <Link
                href={logout()}
                as="button"
                onClick={handleLogout}
                title="Keluar"
                aria-label="Keluar"
                data-test="sidebar-logout-button"
                className="inline-flex size-8 shrink-0 items-center justify-center rounded-md text-sidebar-muted-foreground transition-colors group-data-[collapsible=icon]:hidden hover:bg-destructive/10 hover:text-destructive focus-visible:ring-2 focus-visible:ring-sidebar-ring/60 focus-visible:outline-none"
            >
                <LogOut className="size-4" />
            </Link>
        </div>
    );
}
