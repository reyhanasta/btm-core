import { Head, Link, router, usePage } from '@inertiajs/react';
import { Plus, Search, Users, X } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { Pagination, btnPrimary, inputClass } from '@/components/btm';
import NasabahForm, { type NasabahRefs } from '@/components/nasabah-form';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { useAuthUser, type Paginated } from '@/lib/btm';
import { cn } from '@/lib/utils';

type Item = {
    nasabah_id: string;
    nama_nasabah: string;
    alamat: string | null;
    telpon: string | null;
    jenis_kelamin: string | null;
    jenis_id: string | null;
    no_id: string | null;
    hp: string | null;
    sandi_pekerjaan: string | null;
    kota_kab: string | null;
    propinsi: string | null;
    tgl_register: string | null;
    verifikasi: string | null;
};

export default function NasabahIndex({
    items,
    q,
    refs,
    openCreateSheet = false,
}: {
    items: Paginated<Item>;
    q: string;
    refs: NasabahRefs;
    openCreateSheet?: boolean;
}) {
    const user = useAuthUser();
    const canManageNasabah =
        user?.permissions?.includes('nasabah.manage') ?? false;
    const pageErrors = usePage().props.errors as
        | Record<string, string>
        | undefined;
    const hasPageErrors = pageErrors
        ? Object.keys(pageErrors).length > 0
        : false;

    const [sheetOpen, setSheetOpen] = useState(
        openCreateSheet || hasPageErrors,
    );
    const [search, setSearch] = useState(q);
    const lastQuery = useRef(q);
    const timer = useRef<number | null>(null);

    const runSearch = useCallback((value: string) => {
        router.get('/nasabah', value ? { q: value } : {}, {
            preserveState: true,
            preserveScroll: true,
        });
    }, []);

    useEffect(() => {
        if (search === lastQuery.current) {
            return;
        }

        timer.current = window.setTimeout(() => {
            lastQuery.current = search;
            runSearch(search);
        }, 300);

        return () => {
            window.clearTimeout(timer.current ?? undefined);
        };
    }, [search, runSearch]);

    const handleSheetOpenChange = (open: boolean) => {
        if (open) {
            setSheetOpen(true);
            return;
        }

        setSheetOpen(false);

        if (
            openCreateSheet &&
            typeof window !== 'undefined' &&
            window.location.pathname === '/nasabah/create'
        ) {
            router.get('/nasabah', {}, { preserveScroll: true });
        }
    };

    const identityByCode = new Map(
        refs.identitas.map((item) => [item.jenis_id, item.nama_identitas]),
    );
    const jobByCode = new Map(
        refs.pekerjaan.map((item) => [
            item.kode_pekerjaan,
            item.deskripsi_pekerjaan,
        ]),
    );

    return (
        <>
            <Head title="Nasabah" />
            <div className="mx-auto w-full max-w-7xl p-4 sm:p-6">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex min-w-0 items-center gap-3">
                        <div className="flex size-9 shrink-0 items-center justify-center rounded-lg border border-primary/30 bg-primary/15 text-primary">
                            <Users className="size-4" />
                        </div>
                        <div className="min-w-0">
                            <h1 className="truncate text-sm font-semibold tracking-tight sm:text-base">
                                Daftar Nasabah
                            </h1>
                            <p className="hidden text-xs text-muted-foreground sm:block">
                                Manajemen data & informasi nasabah aktif
                            </p>
                        </div>
                    </div>

                    {canManageNasabah ? (
                        <button
                            type="button"
                            onClick={() => setSheetOpen(true)}
                            className={cn(
                                btnPrimary,
                                'gap-2 px-4 py-2 text-xs font-semibold whitespace-nowrap shadow-sm active:scale-[0.98] sm:text-sm',
                            )}
                        >
                            <Plus className="size-4" />
                            Tambah Nasabah
                        </button>
                    ) : null}
                </div>

                <div className="mt-5 mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div className="relative w-full max-w-xs">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground/70" />
                        <input
                            type="text"
                            aria-label="Cari nasabah"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Cari nama atau nomor identitas..."
                            className={cn(inputClass, 'bg-card pr-3 pl-9')}
                        />
                    </div>

                    <div className="flex items-center gap-2 text-xs text-muted-foreground">
                        <span className="inline-block size-2 rounded-full bg-primary" />
                        <span className="tabular-nums">
                            {items.total} nasabah terdaftar
                        </span>
                    </div>
                </div>

                <div className="overflow-hidden rounded-xl border border-border bg-card shadow-xs">
                    <div className="custom-scrollbar overflow-x-auto">
                        <table className="w-full border-collapse text-left">
                            <thead>
                                <tr className="border-b border-border bg-muted/50 text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                    <th scope="col" className="px-5 py-3">
                                        Nama Nasabah
                                    </th>
                                    <th scope="col" className="px-5 py-3">
                                        Identitas
                                    </th>
                                    <th scope="col" className="px-5 py-3">
                                        Kota / Propinsi
                                    </th>
                                    <th scope="col" className="px-5 py-3">
                                        No. HP
                                    </th>
                                    <th scope="col" className="px-5 py-3">
                                        Pekerjaan
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-5 py-3 text-right"
                                    >
                                        Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border/70 text-sm">
                                {items.data.map((item) => {
                                    const identityLabel = item.jenis_id
                                        ? (identityByCode.get(item.jenis_id) ??
                                          item.jenis_id)
                                        : null;
                                    const identityText = [
                                        identityLabel,
                                        item.no_id,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ');
                                    const location = [
                                        item.kota_kab,
                                        item.propinsi,
                                    ]
                                        .filter(Boolean)
                                        .join(', ');
                                    const pekerjaan = item.sandi_pekerjaan
                                        ? (jobByCode.get(
                                              item.sandi_pekerjaan,
                                          ) ?? item.sandi_pekerjaan)
                                        : null;
                                    const pendingVerification =
                                        String(item.verifikasi ?? '') === '0';

                                    return (
                                        <tr
                                            key={item.nasabah_id}
                                            className="transition-colors hover:bg-muted/30"
                                        >
                                            <td className="px-5 py-3.5">
                                                <Link
                                                    href={`/nasabah/${item.nasabah_id}`}
                                                    className="font-medium text-foreground underline-offset-4 hover:text-primary hover:underline"
                                                >
                                                    {item.nama_nasabah}
                                                </Link>
                                                <div className="font-mono text-[11px] text-muted-foreground tabular-nums">
                                                    {item.nasabah_id}
                                                </div>
                                            </td>
                                            <td className="px-5 py-3.5 font-mono text-xs text-muted-foreground">
                                                {identityText || '-'}
                                            </td>
                                            <td className="px-5 py-3.5 text-muted-foreground">
                                                {location || '-'}
                                            </td>
                                            <td className="px-5 py-3.5 text-muted-foreground tabular-nums">
                                                {item.hp || item.telpon || '-'}
                                            </td>
                                            <td className="px-5 py-3.5 text-muted-foreground">
                                                {pekerjaan || '-'}
                                            </td>
                                            <td className="px-5 py-3.5 text-right">
                                                <span
                                                    className={cn(
                                                        'inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-medium',
                                                        pendingVerification
                                                            ? 'border-amber-500/30 bg-amber-500/15 text-amber-700 dark:text-amber-400'
                                                            : 'border-primary/20 bg-primary/10 text-primary',
                                                    )}
                                                >
                                                    {pendingVerification
                                                        ? 'Menunggu'
                                                        : 'Aktif'}
                                                </span>
                                            </td>
                                        </tr>
                                    );
                                })}
                                {items.data.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-5 py-8 text-center text-xs text-muted-foreground"
                                        >
                                            Tidak ada nasabah ditemukan.
                                        </td>
                                    </tr>
                                ) : null}
                            </tbody>
                        </table>
                    </div>
                </div>

                <Pagination paginator={items} />
            </div>

            <Sheet open={sheetOpen} onOpenChange={handleSheetOpenChange}>
                <SheetContent
                    side="right"
                    showCloseButton={false}
                    className="flex w-full flex-col gap-0 border-l border-border bg-card p-0 shadow-2xl data-[state=closed]:duration-300 data-[state=open]:duration-300 sm:max-w-[560px]"
                >
                    <div className="flex shrink-0 items-start justify-between gap-4 border-b border-border bg-card px-5 py-4 sm:px-6">
                        <div>
                            <SheetTitle className="text-base font-semibold tracking-tight sm:text-lg">
                                Tambah Nasabah
                            </SheetTitle>
                            <SheetDescription className="mt-0.5 text-xs text-muted-foreground sm:text-[13px]">
                                Isi informasi dasar, alamat, dan kontak nasabah.
                            </SheetDescription>
                        </div>
                        <SheetClose asChild>
                            <button
                                type="button"
                                aria-label="Tutup panel"
                                className="rounded-lg p-1.5 text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/50 focus-visible:outline-none"
                            >
                                <X className="size-5" />
                            </button>
                        </SheetClose>
                    </div>

                    <NasabahForm
                        refs={refs}
                        action="/nasabah"
                        method="post"
                        submitLabel="Simpan Nasabah"
                        variant="sheet"
                        extraData={{ redirect_to: 'index' }}
                        onCancel={() => handleSheetOpenChange(false)}
                        onSuccess={() => setSheetOpen(false)}
                    />
                </SheetContent>
            </Sheet>
        </>
    );
}

NasabahIndex.layout = {
    breadcrumbs: [{ title: 'Nasabah', href: '/nasabah' }],
};
