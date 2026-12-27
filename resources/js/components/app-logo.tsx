import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    const { name } = usePage().props;

    return (
        <>
            <div className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground shadow-sm">
                <AppLogoIcon className="size-5 fill-current" />
            </div>
            <div className="min-w-0 leading-tight group-data-[collapsible=icon]:hidden">
                <span className="block truncate text-sm leading-tight font-semibold text-sidebar-foreground">
                    {name}
                </span>
                <span className="block truncate text-[11px] leading-tight text-sidebar-muted-foreground">
                    Microbanking
                </span>
            </div>
        </>
    );
}
