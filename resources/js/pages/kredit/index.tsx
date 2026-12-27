import { Head, Link, router, usePage } from '@inertiajs/react';
import { Landmark, Plus, Search } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { Pagination, btnPrimary, inputClass } from '@/components/btm';
import KreditRealisasiDialog, {
    type IntegrasiOption,
    type NasabahOption,
} from '@/components/kredit-realisasi-dialog';
import { tanggal, useAuthUser, type Paginated } from '@/lib/btm';
import { cn } from '@/lib/utils';

type Item = {
    no_rekening: string;
    kode_integrasi: string;
    type_kredit: string;
    jml_pinjaman: string | number;
    pokok_saldo_akhir: string | number;
    suku_bunga_per_tahun: string | number;
    jml_angsuran: number;
    tgl_realisasi: string | null;
    status: number;
    nasabah?: { nasabah_id: string; nama_nasabah: string } | null;
};

type Stats = {
    total_pencairan_bulan_ini: number;
    active_count: number;
    avg_margin_per_tahun: number;
};

function formatRupiah(value: number | string | null | undefined): string {
    return 'Rp ' + Math.round(Number(value ?? 0)).toLocaleString('id-ID');
}

function formatPercent(value: number | string | null | undefined): string {
    return Number(value ?? 0).toLocaleString('id-ID', {
        maximumFractionDigits: 2,
    });
}

export default function KreditIndex({
    items,
    filters,
    stats,
    integrasi = [],
    initialCustomers = [],
    initialSearch = '',
    selected = null,
    openRealisasi = false,
}: {
    items: Paginated<Item>;
    filters: { q: string; status: string | null };
    stats: Stats;
    integrasi?: IntegrasiOption[];
    initialCustomers?: NasabahOption[];
    initialSearch?: string;
    selected?: NasabahOption | null;
    openRealisasi?: boolean;
}) {
    const user = useAuthUser();
    const canTransact = user?.permissions?.includes('kredit.transact') ?? false;
    const pageErrors = usePage().props.errors as
        | Record<string, string>
        | undefined;
    const hasPageErrors = pageErrors
        ? Object.keys(pageErrors).length > 0
        : false;

    const [modalOpen, setModalOpen] = useState(openRealisasi || hasPageErrors);
    const [q, setQ] = useState(filters.q);
    const lastQuery = useRef(filters.q);
    const timer = useRef<number | null>(null);

    const search = useCallback(
        (value: string) => {
            router.get(
                '/kredit',
                {
                    ...(value ? { q: value } : {}),
                    ...(filters.status ? { status: filters.status } : {}),
                },
                { preserveState: true, preserveScroll: true },
            );
        },
        [filters.status],
    );

    useEffect(() => {
        if (q === lastQuery.current) {
            return;
        }

        timer.current = window.setTimeout(() => {
            lastQuery.current = q;
            search(q);
        }, 300);

        return () => {
            window.clearTimeout(timer.current ?? undefined);
        };
    }, [q, search]);

    const handleModalOpenChange = (open: boolean) => {
        if (open) {
            setModalOpen(true);
            return;
        }

        setModalOpen(false);

        if (
            openRealisasi &&
            typeof window !== 'undefined' &&
            window.location.pathname === '/kredit/create'
        ) {
            router.get('/kredit', {}, { preserveScroll: true });
        }
    };

    const integrasiByCode = new Map(
        integrasi.map((item) => [item.kode_integrasi, item]),
    );
    const monthLabel = new Date().toLocaleDateString('id-ID', {
        month: 'short',
        year: 'numeric',
    });

    return (
        <>
            <Head title="Pembiayaan" />
            <div className="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex min-w-0 items-center gap-3">
                        <div className="flex size-9 shrink-0 items-center justify-center rounded-lg border border-primary/30 bg-primary/15 text-primary">
                            <Landmark className="size-4" />
                        </div>
                        <div className="min-w-0">
                            <h1 className="truncate text-sm font-semibold tracking-tight sm:text-base">
                                Daftar Realisasi Kredit / Pembiayaan
                            </h1>
                            <p className="hidden text-xs text-muted-foreground sm:block">
                                Monitoring pencairan tunai dan akad pembiayaan
                                aktif
                            </p>
                        </div>
                    </div>

                    {canTransact ? (
                        <button
                            type="button"
                            onClick={() => setModalOpen(true)}
                            className={cn(
                                btnPrimary,
                                'gap-2 px-4 py-2 text-xs font-semibold whitespace-nowrap shadow-sm active:scale-[0.98] sm:text-sm',
                            )}
                        >
                            <Plus className="size-4" />
                            Realisasi Baru
                        </button>
                    ) : null}
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div className="rounded-xl border border-border bg-card p-5 shadow-xs">
                        <div className="mb-2 flex items-center justify-between gap-2">
                            <span className="text-xs font-medium text-muted-foreground">
                                Total Pencairan Bulan Ini
                            </span>
                            <span className="rounded-full border border-primary/25 bg-primary/15 px-2 py-0.5 text-[10px] font-semibold text-primary">
                                {monthLabel}
                            </span>
                        </div>
                        <p className="text-2xl font-bold tracking-tight text-foreground tabular-nums">
                            {formatRupiah(stats.total_pencairan_bulan_ini)}
                        </p>
                    </div>

                    <div className="rounded-xl border border-border bg-card p-5 shadow-xs">
                        <div className="mb-2 flex items-center justify-between gap-2">
                            <span className="text-xs font-medium text-muted-foreground">
                                Jumlah Akad Aktif
                            </span>
                            <span className="size-2 rounded-full bg-primary" />
                        </div>
                        <p className="text-2xl font-bold tracking-tight text-foreground tabular-nums">
                            {stats.active_count}{' '}
                            <span className="text-sm font-normal text-muted-foreground">
                                akad
                            </span>
                        </p>
                    </div>

                    <div className="hidden rounded-xl border border-border bg-card p-5 shadow-xs lg:block">
                        <div className="mb-2 flex items-center justify-between gap-2">
                            <span className="text-xs font-medium text-muted-foreground">
                                Rata-rata Margin Tahunan
                            </span>
                        </div>
                        <p className="text-2xl font-bold tracking-tight text-primary tabular-nums">
                            {formatPercent(stats.avg_margin_per_tahun)}%
                        </p>
                    </div>
                </div>

                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div className="relative w-full sm:max-w-sm">
                        <Search className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground/70" />
                        <input
                            type="text"
                            aria-label="Cari pembiayaan"
                            value={q}
                            onChange={(event) => setQ(event.target.value)}
                            placeholder="Cari no. kontrak, nasabah, atau akad..."
                            className={cn(inputClass, 'bg-card pr-4 pl-10')}
                        />
                    </div>
                    <p className="text-xs text-muted-foreground tabular-nums">
                        Menampilkan {items.total} transaksi realisasi
                    </p>
                </div>

                <div className="overflow-hidden rounded-xl border border-border bg-card shadow-xs">
                    <div className="custom-scrollbar overflow-x-auto">
                        <table className="w-full border-collapse text-left">
                            <thead>
                                <tr className="border-b border-border bg-muted/50 text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                    <th scope="col" className="px-5 py-3">
                                        No. Kontrak
                                    </th>
                                    <th scope="col" className="px-5 py-3">
                                        Nasabah
                                    </th>
                                    <th scope="col" className="px-5 py-3">
                                        Akad
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-5 py-3 text-right"
                                    >
                                        Plafon
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-5 py-3 text-center"
                                    >
                                        Tenor
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-5 py-3 text-right"
                                    >
                                        Margin
                                    </th>
                                    <th scope="col" className="px-5 py-3">
                                        Tanggal
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-5 py-3 text-right"
                                    >
                                        Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border/80 text-sm">
                                {items.data.map((item) => {
                                    const integration = integrasiByCode.get(
                                        item.kode_integrasi,
                                    );
                                    const akadLabel = integration
                                        ? `${item.kode_integrasi} — ${integration.deskripsi_integrasi}`
                                        : `${item.kode_integrasi} — type ${item.type_kredit}`;
                                    const isActive = Number(item.status) === 1;

                                    return (
                                        <tr
                                            key={item.no_rekening}
                                            className="transition-colors hover:bg-muted/30"
                                        >
                                            <td className="px-5 py-3.5 font-mono text-xs font-medium whitespace-nowrap text-primary sm:text-sm">
                                                <Link
                                                    href={`/kredit/${item.no_rekening}`}
                                                    className="underline-offset-4 hover:underline"
                                                >
                                                    {item.no_rekening}
                                                </Link>
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <div className="font-medium text-foreground">
                                                    {item.nasabah
                                                        ?.nama_nasabah ?? '-'}
                                                </div>
                                                <div className="text-xs text-muted-foreground tabular-nums">
                                                    {item.nasabah?.nasabah_id ??
                                                        '-'}
                                                </div>
                                            </td>
                                            <td className="px-5 py-3.5 text-xs whitespace-nowrap text-foreground/80">
                                                {akadLabel}
                                            </td>
                                            <td className="px-5 py-3.5 text-right font-medium whitespace-nowrap text-foreground tabular-nums">
                                                {formatRupiah(
                                                    item.jml_pinjaman,
                                                )}
                                            </td>
                                            <td className="px-5 py-3.5 text-center text-xs whitespace-nowrap text-foreground/80 tabular-nums">
                                                {item.jml_angsuran} bln
                                            </td>
                                            <td className="px-5 py-3.5 text-right text-xs whitespace-nowrap text-foreground/80 tabular-nums">
                                                {formatPercent(
                                                    item.suku_bunga_per_tahun,
                                                )}
                                                % / thn
                                            </td>
                                            <td className="px-5 py-3.5 text-xs whitespace-nowrap text-muted-foreground">
                                                {tanggal(item.tgl_realisasi)}
                                            </td>
                                            <td className="px-5 py-3.5 text-right whitespace-nowrap">
                                                <span
                                                    className={cn(
                                                        'inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-medium',
                                                        isActive
                                                            ? 'border-primary/25 bg-primary/15 text-primary'
                                                            : 'border-border bg-muted text-muted-foreground',
                                                    )}
                                                >
                                                    {isActive
                                                        ? 'Aktif'
                                                        : 'Lunas'}
                                                </span>
                                            </td>
                                        </tr>
                                    );
                                })}
                                {items.data.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={8}
                                            className="px-5 py-8 text-center text-xs text-muted-foreground"
                                        >
                                            Tidak ada data realisasi yang cocok
                                            dengan pencarian.
                                        </td>
                                    </tr>
                                ) : null}
                            </tbody>
                        </table>
                    </div>
                </div>

                <Pagination paginator={items} />
            </div>

            {modalOpen ? (
                <KreditRealisasiDialog
                    open={modalOpen}
                    onOpenChange={handleModalOpenChange}
                    initialCustomers={initialCustomers}
                    integrasi={integrasi}
                    selected={selected}
                    initialSearch={initialSearch}
                />
            ) : null}
        </>
    );
}

KreditIndex.layout = {
    breadcrumbs: [{ title: 'Pembiayaan', href: '/kredit' }],
};
