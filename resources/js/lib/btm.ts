import { usePage } from '@inertiajs/react';

/** Format angka rupiah (Rp 1.234,56). */
export function rupiah(value: number | string | null | undefined): string {
    return (
        'Rp ' +
        Number(value ?? 0).toLocaleString('id-ID', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })
    );
}

/** Format angka biasa (1.234,56). */
export function angka(value: number | string | null | undefined): string {
    return Number(value ?? 0).toLocaleString('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

/** Tanggal Y-m-d → "19 Des 2026" (aman untuk null / zero-date). */
export function tanggal(value: string | null | undefined): string {
    if (!value || value.startsWith('0000')) {
        return '-';
    }
    const d = new Date(value + 'T00:00:00');
    if (Number.isNaN(d.getTime())) {
        return value;
    }
    return d.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

export function useFlash(): { success?: string | null; error?: string | null } {
    const props = usePage().props as {
        flash?: { success?: string | null; error?: string | null };
    };
    return props.flash ?? {};
}

export function useAuthUser(): {
    id: number;
    name: string;
    email: string;
    roles: string[];
    permissions: string[];
} | null {
    const props = usePage().props as {
        auth?: {
            user?: {
                id: number;
                name: string;
                email: string;
                roles: string[];
                permissions: string[];
            };
        };
    };
    return props.auth?.user ?? null;
}

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: { url: string | null; label: string; active: boolean }[];
};
