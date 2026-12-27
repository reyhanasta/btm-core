import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Banknote,
    CheckCircle2,
    CircleAlert,
    Printer,
    Search,
    X,
} from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';
import {
    FormError,
    Pagination,
    btnPrimary,
    btnSecondary,
    inputClass,
} from '@/components/btm';
import ConfirmDialog from '@/components/confirm-dialog';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { rupiah, tanggal, useAuthUser, type Paginated } from '@/lib/btm';
import { cn } from '@/lib/utils';

type Kredit = {
    no_rekening: string;
    nasabah_id: string;
    kode_integrasi: string;
    type_kredit: string;
    jml_pinjaman: string | number;
    jml_mark_up: string | number | null;
    pokok_saldo_akhir: string | number;
    suku_bunga_per_tahun: string | number;
    jml_angsuran: number;
    periode_angsuran: number;
    satuan_waktu_angsuran: string | null;
    verifikasi: string | null;
    perc_denda: string | number | null;
    tgl_realisasi: string | null;
    tgl_jatuh_tempo: string | null;
    tgl_lunas: string | null;
    status: number;
    nasabah?: { nasabah_id: string; nama_nasabah: string } | null;
};

type Jadwal = {
    kretrans_id: number;
    tgl_trans: string | null;
    angsuran_ke: number | null;
    pokok: string | number;
    bunga: string | number;
    keterangan: string | null;
};

type Trans = {
    kretrans_id: number;
    tgl_trans: string | null;
    jam: string | null;
    kode_trans: string;
    angsuran_ke: number | null;
    pokok: string | number;
    bunga: string | number;
    denda: string | number;
    kuitansi: string | null;
    keterangan: string | null;
};

const KODE_KRE: Record<string, string> = {
    '100': 'Pencairan Tunai',
    '201': 'Tagihan Angsuran',
    '300': 'Angsuran Tunai',
};

const FILTERS = ['Semua', 'Angsuran Tunai', 'Pencairan Tunai'] as const;
type Filter = (typeof FILTERS)[number];

const controlClass = cn(
    inputClass,
    'h-auto rounded-lg bg-background px-3 py-2 placeholder:text-muted-foreground/60 aria-invalid:border-destructive',
);

function FieldErrorLine({ message }: { message: string }) {
    return (
        <p
            role="alert"
            className="mt-1.5 flex items-start gap-1 text-xs text-red-600 dark:text-red-400"
        >
            <CircleAlert className="mt-0.5 size-3.5 shrink-0" />
            <span>{message}</span>
        </p>
    );
}

export default function KreditShow({
    kredit,
    trans,
    jadwal,
    integrasi,
    angsuran_terakhir,
}: {
    kredit: Kredit;
    trans: Paginated<Trans>;
    jadwal: Jadwal[];
    integrasi: { kode_integrasi: string; deskripsi_integrasi: string } | null;
    angsuran_terakhir: number;
}) {
    const user = useAuthUser();
    const canTransact = user?.permissions?.includes('kredit.transact') ?? false;
    const pageErrors = usePage().props.errors as
        | Record<string, string>
        | undefined;
    const hasPageErrors = pageErrors
        ? Object.keys(pageErrors).length > 0
        : false;

    const status = Number(kredit.status);
    const aktif = status === 1;
    const draft = status === 0;
    const menungguVerifikasi = draft && (kredit.verifikasi ?? '') === '0';
    const isDaily = kredit.satuan_waktu_angsuran === 'H';
    const plafon = Number(kredit.jml_pinjaman ?? 0);
    const sisaPokok = Number(kredit.pokok_saldo_akhir ?? 0);
    const pokokTerbayar = Math.max(0, plafon - sisaPokok);
    const progressPercent =
        plafon > 0
            ? Math.min(100, Math.max(0, (pokokTerbayar / plafon) * 100))
            : 0;
    const marginRate = Number(kredit.suku_bunga_per_tahun ?? 0);
    const markupTotal = Number(kredit.jml_mark_up ?? 0);

    const [search, setSearch] = useState('');
    const [activeFilter, setActiveFilter] = useState<Filter>('Semua');
    const [paymentOpen, setPaymentOpen] = useState(hasPageErrors && aktif);
    const [pokokError, setPokokError] = useState<string | null>(null);
    const [confirmRealisasiOpen, setConfirmRealisasiOpen] = useState(false);

    const form = useForm({ pokok: '', bunga: '0' });
    const errors = form.errors as Record<string, string>;

    const filteredTrans = useMemo(() => {
        const query = search.trim().toLowerCase();

        return trans.data.filter((item) => {
            const jenis =
                KODE_KRE[item.kode_trans] ?? `Kode ${item.kode_trans}`;
            const matchFilter =
                activeFilter === 'Semua' || jenis === activeFilter;
            const matchSearch =
                query === '' ||
                [jenis, item.keterangan ?? '', item.kuitansi ?? ''].some(
                    (value) => value.toLowerCase().includes(query),
                );

            return matchFilter && matchSearch;
        });
    }, [trans.data, search, activeFilter]);

    const sumPokok = Math.max(0, Number(form.data.pokok) || 0);
    const sumBunga = Math.max(0, Number(form.data.bunga) || 0);
    const sumTotal = sumPokok + sumBunga;
    const nextKe = angsuran_terakhir + 1;
    const nextJadwal = jadwal.find(
        (item) => Number(item.angsuran_ke) === nextKe,
    );

    const openPayment = () => {
        if (!aktif) {
            return;
        }

        form.clearErrors();
        form.setData({
            pokok: nextJadwal
                ? String(Math.round(Number(nextJadwal.pokok)))
                : '',
            bunga: nextJadwal
                ? String(Math.round(Number(nextJadwal.bunga)))
                : '0',
        });
        setPokokError(null);
        setPaymentOpen(true);
    };

    const openRealisasi = () => {
        if (!draft || menungguVerifikasi) {
            return;
        }

        setConfirmRealisasiOpen(true);
    };

    const submitRealisasi = () => {
        setConfirmRealisasiOpen(false);
        router.post(
            `/kredit/${kredit.no_rekening}/realisasi`,
            {},
            { preserveScroll: true },
        );
    };

    const closePayment = () => {
        setPaymentOpen(false);
        setPokokError(null);
    };

    const submitPayment = (event: FormEvent) => {
        event.preventDefault();

        const pokok = Number(form.data.pokok);

        if (!Number.isFinite(pokok) || pokok <= 0) {
            setPokokError('Nominal pokok harus lebih besar dari Rp 0.');
            return;
        }

        if (pokok > sisaPokok + 0.005) {
            setPokokError(
                `Nominal pokok tidak boleh melebihi sisa pokok (${rupiah(sisaPokok)}).`,
            );
            return;
        }

        setPokokError(null);

        form.post(`/kredit/${kredit.no_rekening}/angsuran`, {
            preserveScroll: true,
            onSuccess: () => {
                setPaymentOpen(false);
                form.reset();
                form.clearErrors();
                setPokokError(null);
            },
        });
    };

    const pokokFieldError = pokokError ?? errors.pokok;

    return (
        <>
            <Head title={`Pembiayaan ${kredit.no_rekening}`} />
            <div className="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2.5">
                            <h1 className="text-xl font-bold tracking-tight sm:text-2xl">
                                Pembiayaan{' '}
                                <span className="font-mono">
                                    {kredit.no_rekening}
                                </span>
                            </h1>
                            <span
                                className={cn(
                                    'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold',
                                    aktif
                                        ? 'border-primary/30 bg-primary/15 text-primary'
                                        : draft
                                          ? 'border-amber-500/30 bg-amber-500/15 text-amber-700 dark:text-amber-400'
                                          : 'border-border bg-muted text-muted-foreground',
                                )}
                            >
                                <span
                                    className={cn(
                                        'size-1.5 rounded-full',
                                        aktif
                                            ? 'bg-primary'
                                            : draft
                                              ? 'bg-amber-500'
                                              : 'bg-muted-foreground',
                                    )}
                                />
                                {draft
                                    ? menungguVerifikasi
                                        ? 'Draft · Menunggu Verifikasi'
                                        : 'Draft · Siap Realisasi'
                                    : aktif
                                      ? 'Aktif'
                                      : 'Lunas'}
                            </span>
                        </div>
                        <p className="mt-1 truncate text-xs text-muted-foreground sm:text-sm">
                            {kredit.nasabah_id} —{' '}
                            {kredit.nasabah?.nama_nasabah ?? '-'} •{' '}
                            {kredit.kode_integrasi} —{' '}
                            {integrasi?.deskripsi_integrasi ?? '-'} (type{' '}
                            {kredit.type_kredit})
                        </p>
                    </div>

                    <div className="flex shrink-0 items-center gap-2.5">
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className={cn(
                                btnSecondary,
                                'gap-1.5 px-3.5 py-2 text-xs font-medium sm:text-sm',
                            )}
                        >
                            <Printer className="size-4 text-muted-foreground" />
                            Cetak Jadwal
                        </button>
                        {canTransact && draft ? (
                            <button
                                type="button"
                                onClick={openRealisasi}
                                disabled={menungguVerifikasi}
                                title={
                                    menungguVerifikasi
                                        ? 'Menunggu verifikasi admin'
                                        : undefined
                                }
                                className={cn(
                                    btnPrimary,
                                    'gap-2 px-4 py-2 text-xs font-semibold shadow-sm transition-all active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm',
                                )}
                            >
                                <CheckCircle2 className="size-4" />
                                Realisasi
                            </button>
                        ) : null}
                        {canTransact ? (
                            <button
                                type="button"
                                onClick={openPayment}
                                disabled={!aktif}
                                className={cn(
                                    btnPrimary,
                                    'gap-2 px-4 py-2 text-xs font-semibold shadow-sm transition-all active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm',
                                )}
                            >
                                <Banknote className="size-4" />
                                Bayar Angsuran
                            </button>
                        ) : null}
                    </div>
                </div>

                <FormError error={pageErrors?.btm} />

                {menungguVerifikasi ? (
                    <p className="rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-2.5 text-xs text-amber-800 dark:text-amber-300">
                        Draft pembiayaan menunggu verifikasi admin sebelum dapat
                        direalisasikan.
                    </p>
                ) : null}

                <section className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div className="flex flex-col justify-between rounded-xl border border-border bg-card p-5 shadow-xs">
                        <span className="text-xs font-medium text-muted-foreground">
                            Sisa Pokok
                        </span>
                        <div className="mt-2">
                            <p className="text-xl font-bold tracking-tight text-foreground tabular-nums sm:text-2xl">
                                {rupiah(sisaPokok)}
                            </p>
                            <p className="mt-1 text-[11px] text-muted-foreground tabular-nums">
                                Dari plafon {rupiah(plafon)}
                            </p>
                        </div>
                    </div>

                    <div className="flex flex-col justify-between rounded-xl border border-border bg-card p-5 shadow-xs">
                        <div className="flex items-center justify-between gap-2">
                            <span className="text-xs font-medium text-muted-foreground">
                                Pokok Terbayar
                            </span>
                            <span className="font-mono text-[11px] font-medium text-primary tabular-nums">
                                {progressPercent.toLocaleString('id-ID', {
                                    minimumFractionDigits: 1,
                                    maximumFractionDigits: 1,
                                })}
                                %
                            </span>
                        </div>
                        <div className="mt-2">
                            <p className="text-xl font-bold tracking-tight text-foreground tabular-nums sm:text-2xl">
                                {rupiah(pokokTerbayar)}
                            </p>
                            <div className="mt-2.5 h-1.5 w-full overflow-hidden rounded-full border border-border/60 bg-muted">
                                <div
                                    className="h-full rounded-full bg-primary transition-all duration-500"
                                    style={{ width: `${progressPercent}%` }}
                                />
                            </div>
                        </div>
                    </div>

                    <div className="flex flex-col justify-between rounded-xl border border-border bg-card p-5 shadow-xs">
                        <span className="text-xs font-medium text-muted-foreground">
                            Angsuran Terakhir
                        </span>
                        <div className="mt-2">
                            <p className="text-xl font-bold tracking-tight text-foreground sm:text-2xl">
                                Ke-{angsuran_terakhir}
                                <span className="ml-1 text-sm font-normal text-muted-foreground">
                                    / {kredit.jml_angsuran}{' '}
                                    {isDaily ? 'hari' : 'bulan'}
                                </span>
                            </p>
                            <p className="mt-1 text-[11px] text-muted-foreground">
                                {isDaily
                                    ? `Mark-up ${rupiah(markupTotal)}`
                                    : `Margin ${marginRate.toFixed(2)}% / tahun`}
                            </p>
                        </div>
                    </div>

                    <div className="flex flex-col justify-between rounded-xl border border-border bg-card p-5 shadow-xs">
                        <span className="text-xs font-medium text-muted-foreground">
                            Realisasi / Jatuh Tempo
                        </span>
                        <div className="mt-2 space-y-1">
                            <p className="text-sm font-semibold text-foreground">
                                {tanggal(kredit.tgl_realisasi)}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                s/d{' '}
                                <span className="font-medium text-foreground/80">
                                    {tanggal(kredit.tgl_jatuh_tempo)}
                                </span>
                            </p>
                        </div>
                    </div>
                </section>

                <section className="rounded-xl border border-border bg-card p-5 shadow-xs">
                    <div className="grid grid-cols-2 gap-x-6 gap-y-4 text-sm sm:grid-cols-4">
                        <div>
                            <span className="mb-1 block text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                Nasabah
                            </span>
                            {kredit.nasabah ? (
                                <Link
                                    href={`/nasabah/${kredit.nasabah.nasabah_id}`}
                                    className="font-medium text-primary underline-offset-4 transition-colors hover:underline"
                                >
                                    {kredit.nasabah.nasabah_id} —{' '}
                                    {kredit.nasabah.nama_nasabah}
                                </Link>
                            ) : (
                                <span className="font-medium text-foreground">
                                    {kredit.nasabah_id}
                                </span>
                            )}
                        </div>
                        <div>
                            <span className="mb-1 block text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                Akad / Integrasi
                            </span>
                            <span className="font-medium text-foreground">
                                {kredit.kode_integrasi} —{' '}
                                {integrasi?.deskripsi_integrasi ?? '-'} (type{' '}
                                {kredit.type_kredit})
                            </span>
                        </div>
                        <div>
                            <span className="mb-1 block text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                Status
                            </span>
                            <span
                                className={cn(
                                    'font-semibold',
                                    aktif
                                        ? 'text-primary'
                                        : draft
                                          ? 'text-amber-700 dark:text-amber-400'
                                          : 'text-muted-foreground',
                                )}
                            >
                                {draft
                                    ? menungguVerifikasi
                                        ? 'Draft · Menunggu Verifikasi'
                                        : 'Draft · Siap Realisasi'
                                    : aktif
                                      ? 'Aktif'
                                      : 'Lunas'}
                            </span>
                        </div>
                        <div>
                            <span className="mb-1 block text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                Plafon
                            </span>
                            <span className="font-medium text-foreground tabular-nums">
                                {rupiah(plafon)}
                            </span>
                        </div>
                        <div>
                            <span className="mb-1 block text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                {isDaily ? 'Mark-up' : 'Margin / tahun'}
                            </span>
                            <span className="font-medium text-foreground tabular-nums">
                                {isDaily
                                    ? rupiah(markupTotal)
                                    : `${marginRate.toFixed(2)}%`}
                            </span>
                        </div>
                        <div>
                            <span className="mb-1 block text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                Tenor
                            </span>
                            <span className="font-medium text-foreground tabular-nums">
                                {isDaily
                                    ? `${kredit.jml_angsuran} hari (angsuran harian)`
                                    : `${kredit.jml_angsuran} × ${kredit.periode_angsuran} bulan`}
                            </span>
                        </div>
                        <div>
                            <span className="mb-1 block text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                Denda Keterlambatan
                            </span>
                            <span className="font-medium text-foreground">
                                Tidak ada (0%)
                            </span>
                        </div>
                        <div>
                            <span className="mb-1 block text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                Realisasi
                            </span>
                            <span className="font-medium text-foreground">
                                {tanggal(kredit.tgl_realisasi)}
                            </span>
                        </div>
                        <div>
                            <span className="mb-1 block text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                Jatuh Tempo
                            </span>
                            <span className="font-medium text-foreground">
                                {tanggal(kredit.tgl_jatuh_tempo)}
                            </span>
                        </div>
                    </div>
                </section>

                {jadwal.length > 0 ? (
                    <section className="overflow-hidden rounded-xl border border-border bg-card shadow-xs">
                        <div className="flex flex-col gap-1 border-b border-border px-5 py-4">
                            <h2 className="text-base font-semibold tracking-tight text-foreground">
                                Jadwal Angsuran Harian ({jadwal.length} hari)
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                Metode pembayaran 100 hari. Total pokok dan
                                margin flat dijadwalkan harian sesuai pola IBS.
                            </p>
                        </div>
                        <div className="custom-scrollbar max-h-96 overflow-auto">
                            <table className="w-full border-collapse text-left text-xs sm:text-sm">
                                <thead className="sticky top-0 bg-muted/90 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase backdrop-blur">
                                    <tr>
                                        <th scope="col" className="px-5 py-3">
                                            Hari Ke
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            Tanggal
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 text-right"
                                        >
                                            Pokok
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 text-right"
                                        >
                                            Margin
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-5 py-3 text-right"
                                        >
                                            Total
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border/80">
                                    {jadwal.map((item) => (
                                        <tr
                                            key={item.kretrans_id}
                                            className="hover:bg-muted/30"
                                        >
                                            <td className="px-5 py-2 font-mono text-foreground/80 tabular-nums">
                                                {item.angsuran_ke ?? '-'}
                                            </td>
                                            <td className="px-4 py-2 whitespace-nowrap text-foreground/80">
                                                {tanggal(item.tgl_trans)}
                                            </td>
                                            <td className="px-4 py-2 text-right font-mono tabular-nums">
                                                {rupiah(item.pokok)}
                                            </td>
                                            <td className="px-4 py-2 text-right font-mono text-muted-foreground tabular-nums">
                                                {rupiah(item.bunga)}
                                            </td>
                                            <td className="px-5 py-2 text-right font-mono font-medium tabular-nums">
                                                {rupiah(
                                                    Number(item.pokok) +
                                                        Number(item.bunga),
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                ) : null}

                <section className="overflow-hidden rounded-xl border border-border bg-card shadow-xs">
                    <div className="flex flex-col gap-4 border-b border-border px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                        <div className="flex items-center gap-2.5">
                            <h2 className="text-base font-semibold tracking-tight text-foreground">
                                Riwayat Transaksi
                            </h2>
                            <span className="inline-flex items-center rounded-full border border-border bg-muted px-2 py-0.5 text-[11px] font-medium text-foreground/80 tabular-nums">
                                {filteredTrans.length} transaksi
                            </span>
                        </div>

                        <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                            <div className="relative w-full sm:w-64">
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground/70" />
                                <input
                                    type="text"
                                    aria-label="Cari transaksi"
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    placeholder="Cari keterangan / kuitansi..."
                                    className={cn(
                                        inputClass,
                                        'py-1.5 pr-3 pl-9 text-xs sm:text-sm',
                                    )}
                                />
                            </div>

                            <div className="flex items-center gap-1 rounded-lg border border-border bg-muted/40 p-0.5 text-xs">
                                {FILTERS.map((filter) => (
                                    <button
                                        key={filter}
                                        type="button"
                                        onClick={() => setActiveFilter(filter)}
                                        className={cn(
                                            'rounded-md border px-2.5 py-1 font-medium transition-colors',
                                            activeFilter === filter
                                                ? 'border-border bg-card text-foreground shadow-sm'
                                                : 'border-transparent text-muted-foreground hover:text-foreground',
                                        )}
                                    >
                                        {filter}
                                    </button>
                                ))}
                            </div>
                        </div>
                    </div>

                    <div className="custom-scrollbar overflow-x-auto">
                        <table className="w-full border-collapse text-left">
                            <thead>
                                <tr className="border-b border-border bg-muted/50 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                                    <th
                                        scope="col"
                                        className="px-5 py-3 whitespace-nowrap"
                                    >
                                        Tanggal
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 whitespace-nowrap"
                                    >
                                        Kode
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 whitespace-nowrap"
                                    >
                                        Jenis
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-center whitespace-nowrap"
                                    >
                                        Ke
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right whitespace-nowrap"
                                    >
                                        Pokok
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right whitespace-nowrap"
                                    >
                                        Margin
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right whitespace-nowrap"
                                    >
                                        Denda
                                    </th>
                                    <th
                                        scope="col"
                                        className="min-w-[240px] px-4 py-3"
                                    >
                                        Keterangan
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-5 py-3 text-right whitespace-nowrap"
                                    >
                                        Kuitansi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border/80 text-xs sm:text-sm">
                                {filteredTrans.map((item) => {
                                    const isInstallment =
                                        item.kode_trans === '300';
                                    const jenis =
                                        KODE_KRE[item.kode_trans] ??
                                        `Kode ${item.kode_trans}`;

                                    return (
                                        <tr
                                            key={item.kretrans_id}
                                            className="transition-colors hover:bg-muted/30"
                                        >
                                            <td className="px-5 py-3.5 whitespace-nowrap text-foreground/80">
                                                {tanggal(item.tgl_trans)}{' '}
                                                {item.jam?.slice(0, 5) ?? ''}
                                            </td>
                                            <td className="px-4 py-3.5 whitespace-nowrap">
                                                <span
                                                    className={cn(
                                                        'inline-flex items-center rounded-md border px-2 py-0.5 font-mono text-[11px] font-medium',
                                                        isInstallment
                                                            ? 'border-primary/30 bg-primary/15 text-primary'
                                                            : 'border-sky-500/30 bg-sky-500/15 text-sky-600 dark:text-sky-400',
                                                    )}
                                                >
                                                    {item.kode_trans}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3.5 font-medium whitespace-nowrap text-foreground">
                                                {jenis}
                                            </td>
                                            <td className="px-4 py-3.5 text-center font-mono whitespace-nowrap text-foreground/80">
                                                {item.angsuran_ke ?? '-'}
                                            </td>
                                            <td className="px-4 py-3.5 text-right font-mono whitespace-nowrap text-foreground tabular-nums">
                                                {rupiah(item.pokok)}
                                            </td>
                                            <td className="px-4 py-3.5 text-right font-mono whitespace-nowrap text-muted-foreground tabular-nums">
                                                {rupiah(item.bunga)}
                                            </td>
                                            <td className="px-4 py-3.5 text-right font-mono whitespace-nowrap text-muted-foreground tabular-nums">
                                                {rupiah(item.denda)}
                                            </td>
                                            <td className="px-4 py-3.5 text-foreground/80">
                                                {item.keterangan ?? '-'}
                                            </td>
                                            <td className="px-5 py-3.5 text-right whitespace-nowrap">
                                                <Link
                                                    href={`/kuitansi/kre/${item.kretrans_id}`}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="font-mono text-xs font-medium text-primary underline-offset-4 hover:underline"
                                                >
                                                    {item.kuitansi || 'cetak'}
                                                </Link>
                                            </td>
                                        </tr>
                                    );
                                })}
                                {filteredTrans.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={9}
                                            className="px-5 py-8 text-center text-xs text-muted-foreground"
                                        >
                                            Tidak ada transaksi yang sesuai
                                            filter.
                                        </td>
                                    </tr>
                                ) : null}
                            </tbody>
                        </table>
                    </div>
                </section>

                <Pagination paginator={trans} />
            </div>

            <Dialog
                open={paymentOpen}
                onOpenChange={(open) => {
                    if (open) {
                        setPaymentOpen(true);
                    } else {
                        closePayment();
                    }
                }}
            >
                <DialogContent
                    showCloseButton={false}
                    className="flex max-h-[92vh] w-full flex-col gap-0 overflow-hidden rounded-2xl border border-border bg-card p-0 shadow-2xl sm:max-w-lg"
                >
                    <div className="flex shrink-0 items-start justify-between gap-4 border-b border-border px-5 py-4 sm:px-6">
                        <div>
                            <DialogTitle className="text-base font-semibold tracking-tight sm:text-lg">
                                Pembayaran Angsuran Tunai
                            </DialogTitle>
                            <DialogDescription className="mt-0.5 font-mono text-xs text-muted-foreground">
                                {kredit.no_rekening} • {kredit.nasabah_id} —{' '}
                                {kredit.nasabah?.nama_nasabah ?? '-'}
                            </DialogDescription>
                        </div>
                        <button
                            type="button"
                            aria-label="Tutup modal"
                            onClick={closePayment}
                            className="rounded-lg p-1.5 text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/50 focus-visible:outline-none"
                        >
                            <X className="size-5" />
                        </button>
                    </div>

                    <form
                        onSubmit={submitPayment}
                        className="custom-scrollbar flex-1 space-y-5 overflow-y-auto p-5 sm:p-6"
                        noValidate
                    >
                        <FormError error={errors.btm} />

                        <div className="grid grid-cols-2 gap-3 rounded-xl border border-border bg-muted/40 p-3.5">
                            <div>
                                <span className="block text-[10px] tracking-wider text-muted-foreground uppercase">
                                    Sisa Pokok
                                </span>
                                <span className="mt-0.5 block text-sm font-semibold text-foreground tabular-nums">
                                    {rupiah(sisaPokok)}
                                </span>
                            </div>
                            <div className="border-l border-border pl-3">
                                <span className="block text-[10px] tracking-wider text-muted-foreground uppercase">
                                    Angsuran Berikutnya
                                </span>
                                <span className="mt-0.5 block text-sm font-semibold text-primary">
                                    Ke-{nextKe}
                                </span>
                            </div>
                        </div>

                        <div>
                            <div className="mb-1.5 flex items-center justify-between gap-2">
                                <label
                                    htmlFor="payment-pokok"
                                    className="text-xs font-medium text-foreground"
                                >
                                    Pokok{' '}
                                    <span className="text-primary">*</span>
                                </label>
                                <button
                                    type="button"
                                    onClick={() => {
                                        form.setData(
                                            'pokok',
                                            String(sisaPokok),
                                        );
                                        setPokokError(null);
                                    }}
                                    className="text-[11px] font-medium text-primary underline-offset-4 transition-colors hover:underline"
                                >
                                    Isi Pelunasan Penuh
                                </button>
                            </div>
                            <div className="relative">
                                <span className="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 font-mono text-xs text-muted-foreground">
                                    Rp
                                </span>
                                <input
                                    id="payment-pokok"
                                    type="number"
                                    min={0}
                                    step={0.01}
                                    inputMode="decimal"
                                    value={form.data.pokok}
                                    onChange={(event) => {
                                        form.setData(
                                            'pokok',
                                            event.target.value,
                                        );
                                        setPokokError(null);
                                        form.clearErrors('pokok');
                                    }}
                                    aria-invalid={Boolean(pokokFieldError)}
                                    placeholder="0"
                                    className={cn(
                                        controlClass,
                                        'py-2.5 pr-3.5 pl-10 font-mono tabular-nums',
                                    )}
                                />
                            </div>
                            {pokokFieldError ? (
                                <FieldErrorLine message={pokokFieldError} />
                            ) : null}
                        </div>

                        <div className="grid grid-cols-1 gap-3.5">
                            <div>
                                <label
                                    htmlFor="payment-bunga"
                                    className="mb-1.5 block text-xs font-medium text-foreground"
                                >
                                    Margin / bunga
                                </label>
                                <div className="relative">
                                    <span className="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 font-mono text-xs text-muted-foreground">
                                        Rp
                                    </span>
                                    <input
                                        id="payment-bunga"
                                        type="number"
                                        min={0}
                                        step={0.01}
                                        inputMode="decimal"
                                        value={form.data.bunga}
                                        onChange={(event) => {
                                            form.setData(
                                                'bunga',
                                                event.target.value,
                                            );
                                            form.clearErrors('bunga');
                                        }}
                                        aria-invalid={Boolean(errors.bunga)}
                                        placeholder="0"
                                        className={cn(
                                            controlClass,
                                            'py-2.5 pr-3.5 pl-10 font-mono tabular-nums',
                                        )}
                                    />
                                </div>
                                {errors.bunga ? (
                                    <FieldErrorLine message={errors.bunga} />
                                ) : null}
                            </div>
                        </div>

                        <div className="space-y-2 rounded-xl border border-border bg-muted/40 p-4 text-xs sm:text-sm">
                            <div className="flex items-center justify-between text-muted-foreground">
                                <span>Pokok</span>
                                <span className="font-mono text-foreground/80 tabular-nums">
                                    {rupiah(sumPokok)}
                                </span>
                            </div>
                            <div className="flex items-center justify-between text-muted-foreground">
                                <span>Margin / bunga</span>
                                <span className="font-mono text-foreground/80 tabular-nums">
                                    {rupiah(sumBunga)}
                                </span>
                            </div>
                            <div className="my-1 h-px bg-border" />
                            <div className="flex items-center justify-between pt-0.5">
                                <span className="font-semibold text-foreground">
                                    Total Bayar
                                </span>
                                <span className="font-mono text-base font-bold text-primary tabular-nums">
                                    {rupiah(sumTotal)}
                                </span>
                            </div>
                            <p className="pt-1 text-[11px] text-muted-foreground">
                                Tanpa denda keterlambatan.
                            </p>
                        </div>

                        <div className="flex items-center justify-end gap-2.5 pt-1">
                            <button
                                type="button"
                                onClick={closePayment}
                                className="rounded-lg border border-transparent px-4 py-2 text-xs font-medium text-muted-foreground transition-colors hover:border-border hover:bg-accent hover:text-foreground focus-visible:border-ring focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none sm:text-sm"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={form.processing}
                                className={cn(
                                    btnPrimary,
                                    'px-5 py-2 text-xs font-semibold shadow-sm transition-all active:scale-[0.98] sm:text-sm',
                                )}
                            >
                                {form.processing
                                    ? 'Menyimpan…'
                                    : 'Konfirmasi Pembayaran'}
                            </button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={confirmRealisasiOpen}
                onOpenChange={setConfirmRealisasiOpen}
                title="Realisasi Pembiayaan"
                description={
                    <>
                        Realisasi pencairan tunai{' '}
                        <span className="font-mono">{kredit.no_rekening}</span>{' '}
                        sebesar {rupiah(plafon)}? Jurnal pencairan dan jadwal
                        angsuran harian akan dibuat.
                    </>
                }
                confirmLabel="Realisasi"
                onConfirm={submitRealisasi}
            />
        </>
    );
}

KreditShow.layout = ({ kredit }: { kredit: Kredit }) => ({
    breadcrumbs: [
        { title: 'Pembiayaan', href: '/kredit' },
        { title: kredit.no_rekening, href: `/kredit/${kredit.no_rekening}` },
    ],
});
