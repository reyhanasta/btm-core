import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useFlash, type Paginated } from '@/lib/btm';

export function Flash() {
    const flash = useFlash();
    if (!flash.success && !flash.error) {
        return null;
    }
    return (
        <div className="mb-4 space-y-2">
            {flash.success && (
                <div className="rounded-md border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-200">
                    {flash.success}
                </div>
            )}
            {flash.error && (
                <div className="rounded-md border border-red-300 bg-red-50 px-4 py-2 text-sm text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200">
                    {flash.error}
                </div>
            )}
        </div>
    );
}

export function FormError({ error }: { error?: string | null }) {
    if (!error) {
        return null;
    }
    return (
        <div className="mb-3 rounded-md border border-red-300 bg-red-50 px-3 py-2 text-sm text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200">
            {error}
        </div>
    );
}

export function FieldError({ error }: { error?: string }) {
    if (!error) {
        return null;
    }
    return (
        <p className="mt-1 text-xs text-red-600 dark:text-red-400">{error}</p>
    );
}

export function Field({
    label,
    children,
    error,
}: {
    label: string;
    children: ReactNode;
    error?: string;
}) {
    return (
        <div>
            <label className="mb-1 block text-sm font-medium">{label}</label>
            {children}
            <FieldError error={error} />
        </div>
    );
}

export const inputClass =
    'flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-1 focus-visible:ring-ring';

export const btnPrimary =
    'inline-flex h-9 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50';

export const btnSecondary =
    'inline-flex h-9 items-center justify-center rounded-md border border-input bg-background px-4 text-sm font-medium hover:bg-accent disabled:opacity-50';

export function Pagination<T>({ paginator }: { paginator: Paginated<T> }) {
    if (!paginator || paginator.last_page <= 1) {
        return null;
    }
    return (
        <div className="mt-4 flex flex-wrap items-center justify-between gap-2 text-sm">
            <div className="text-muted-foreground">
                {paginator.from ?? 0}–{paginator.to ?? 0} dari {paginator.total}
            </div>
            <div className="flex flex-wrap items-center gap-1">
                {paginator.links.map((link, i) =>
                    link.url ? (
                        <Link
                            key={i}
                            href={link.url}
                            preserveScroll
                            className={
                                'rounded border px-2 py-1 ' +
                                (link.active
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'border-input hover:bg-accent')
                            }
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ) : (
                        <span
                            key={i}
                            className="rounded border border-input px-2 py-1 opacity-40"
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ),
                )}
            </div>
        </div>
    );
}

export function PageTitle({
    title,
    action,
}: {
    title: string;
    action?: ReactNode;
}) {
    return (
        <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h1 className="text-xl font-semibold">{title}</h1>
            {action}
        </div>
    );
}
