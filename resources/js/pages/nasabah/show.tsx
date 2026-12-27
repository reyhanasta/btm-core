import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    Briefcase,
    Calendar,
    Check,
    Copy,
    CreditCard,
    ExternalLink,
    Landmark,
    Layers,
    Mail,
    MapPin,
    Pencil,
    Phone,
    Plus,
    User,
    Wallet,
} from 'lucide-react';
import { useMemo, useState, type ReactNode } from 'react';
import { toast } from 'sonner';
import { rupiah, tanggal, useAuthUser } from '@/lib/btm';
import { cn } from '@/lib/utils';

type TabungRow = {
    no_rekening: string;
    kode_produk: string;
    saldo_akhir: string | number;
    status: number;
    tgl_register: string | null;
};

type KreditRow = {
    no_rekening: string;
    jml_pinjaman: string | number;
    pokok_saldo_akhir: string | number;
    status: number;
    tgl_realisasi: string | null;
};

type Nasabah = Record<string, string | number | null> & {
    nasabah_id: string;
    nama_nasabah: string;
    tabung?: TabungRow[];
    kredit?: KreditRow[];
};

type TabId = 'ringkasan' | 'tabungan' | 'pembiayaan';

type StatusTone = 'active' | 'pending' | 'closed';

const focusRing =
    'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:ring-offset-2 focus-visible:ring-offset-background';

const actionButtonClass = cn(
    'inline-flex h-9 items-center justify-center gap-1.5 rounded-lg px-3.5 text-xs font-medium transition-colors sm:text-sm',
    focusRing,
);

function hasText(
    value: string | number | null | undefined,
): value is string | number {
    if (typeof value === 'string') {
        return value.trim() !== '';
    }

    return typeof value === 'number' && Number.isFinite(value);
}

function toNumber(value: string | number | null | undefined): number {
    const num = Number(value);

    return Number.isFinite(num) ? num : 0;
}

function genderLabel(value: string | number | null | undefined): string {
    if (value === 'L') {
        return 'Laki-laki';
    }

    if (value === 'P') {
        return 'Perempuan';
    }

    return hasText(value) ? String(value) : '';
}

function StatusPill({
    tone,
    children,
}: {
    tone: StatusTone;
    children: ReactNode;
}) {
    const toneClass: Record<StatusTone, string> = {
        active: 'bg-primary/10 text-primary ring-primary/25',
        pending:
            'bg-amber-500/10 text-amber-700 ring-amber-500/25 dark:text-amber-400',
        closed: 'bg-muted text-muted-foreground ring-border',
    };

    const dotClass: Record<StatusTone, string> = {
        active: 'bg-primary',
        pending: 'bg-amber-500',
        closed: 'bg-muted-foreground',
    };

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium ring-1 ring-inset',
                toneClass[tone],
            )}
        >
            <span className={cn('size-1.5 rounded-full', dotClass[tone])} />
            {children}
        </span>
    );
}

function ProfileField({
    label,
    value,
    icon,
    canEdit,
    editHref,
}: {
    label: string;
    value: string | number | null | undefined;
    icon?: ReactNode;
    canEdit: boolean;
    editHref: string;
}) {
    const text = hasText(value) ? String(value).trim() : '';

    return (
        <div className="flex flex-col gap-1">
            <span className="flex items-center gap-1.5 text-[11px] font-medium text-muted-foreground">
                {icon}
                {label}
            </span>
            {text === '' ? (
                <div className="flex items-center gap-2">
                    <span className="text-sm text-muted-foreground">—</span>
                    {canEdit ? (
                        <Link
                            href={editHref}
                            className="inline-flex items-center rounded bg-amber-500/10 px-1.5 py-0.5 text-[10px] font-medium text-amber-700 ring-1 ring-amber-500/20 transition-colors ring-inset hover:bg-amber-500/20 dark:text-amber-400"
                        >
                            Lengkapi Data
                        </Link>
                    ) : null}
                </div>
            ) : (
                <span className="text-sm font-medium text-foreground">
                    {text}
                </span>
            )}
        </div>
    );
}

function SavingsCard({
    rows,
    nasabahId,
    canTransact,
}: {
    rows: TabungRow[];
    nasabahId: string;
    canTransact: boolean;
}) {
    return (
        <section className="overflow-hidden rounded-2xl border border-border bg-card shadow-xs">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border p-5">
                <div className="flex items-center gap-2.5">
                    <h2 className="text-base font-semibold text-foreground">
                        Rekening Tabungan
                    </h2>
                    <span className="inline-flex items-center rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium text-muted-foreground tabular-nums">
                        {rows.length}
                    </span>
                </div>
                {canTransact ? (
                    <Link
                        href={`/tabungan/create?nasabah_id=${nasabahId}`}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-lg border border-primary/30 bg-primary/10 px-3 py-1.5 text-xs font-medium text-primary transition-colors hover:bg-primary/20',
                            focusRing,
                        )}
                    >
                        <Plus className="size-3.5" />
                        Buka Tabungan
                    </Link>
                ) : null}
            </div>

            <div className="custom-scrollbar overflow-x-auto">
                <table className="w-full border-collapse text-left">
                    <thead>
                        <tr className="border-b border-border bg-muted/40 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                            <th
                                scope="col"
                                className="px-4 py-3 whitespace-nowrap"
                            >
                                No. Rekening
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 whitespace-nowrap"
                            >
                                Produk
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 text-right whitespace-nowrap"
                            >
                                Saldo
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 whitespace-nowrap"
                            >
                                Status
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 whitespace-nowrap"
                            >
                                Dibuka
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 text-right whitespace-nowrap"
                            >
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-border/60 text-sm">
                        {rows.map((row) => {
                            const isActive = Number(row.status) === 1;

                            return (
                                <tr
                                    key={row.no_rekening}
                                    className="transition-colors hover:bg-muted/30"
                                >
                                    <td className="px-4 py-3.5 font-mono text-xs font-medium whitespace-nowrap">
                                        <Link
                                            href={`/tabungan/${row.no_rekening}`}
                                            className="text-primary underline-offset-4 hover:underline"
                                        >
                                            {row.no_rekening}
                                        </Link>
                                    </td>
                                    <td className="px-4 py-3.5 text-xs whitespace-nowrap text-foreground/90">
                                        {hasText(row.kode_produk)
                                            ? row.kode_produk
                                            : '-'}
                                    </td>
                                    <td className="px-4 py-3.5 text-right font-mono text-xs font-semibold whitespace-nowrap text-foreground tabular-nums">
                                        {rupiah(row.saldo_akhir)}
                                    </td>
                                    <td className="px-4 py-3.5 whitespace-nowrap">
                                        <StatusPill
                                            tone={
                                                isActive ? 'active' : 'closed'
                                            }
                                        >
                                            {isActive ? 'Aktif' : 'Tutup'}
                                        </StatusPill>
                                    </td>
                                    <td className="px-4 py-3.5 text-xs whitespace-nowrap text-muted-foreground tabular-nums">
                                        {tanggal(row.tgl_register)}
                                    </td>
                                    <td className="px-4 py-3.5 text-right whitespace-nowrap">
                                        <Link
                                            href={`/tabungan/${row.no_rekening}`}
                                            className={cn(
                                                'inline-flex items-center gap-1 rounded-md border border-border bg-card px-2.5 py-1 text-xs font-medium text-foreground/90 transition-colors hover:border-primary/40 hover:text-primary',
                                                focusRing,
                                            )}
                                        >
                                            Lihat Detail
                                            <ExternalLink className="size-3" />
                                        </Link>
                                    </td>
                                </tr>
                            );
                        })}
                        {rows.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={6}
                                    className="px-4 py-8 text-center text-xs text-muted-foreground"
                                >
                                    Belum ada rekening tabungan.
                                </td>
                            </tr>
                        ) : null}
                    </tbody>
                </table>
            </div>
        </section>
    );
}

function LoansCard({
    rows,
    nasabahId,
    canTransact,
    totalPlafon,
    totalSisaPokok,
}: {
    rows: KreditRow[];
    nasabahId: string;
    canTransact: boolean;
    totalPlafon: number;
    totalSisaPokok: number;
}) {
    return (
        <section className="overflow-hidden rounded-2xl border border-border bg-card shadow-xs">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border p-5">
                <div className="flex items-center gap-2.5">
                    <h2 className="text-base font-semibold text-foreground">
                        Rekening Pembiayaan
                    </h2>
                    <span className="inline-flex items-center rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium text-muted-foreground tabular-nums">
                        {rows.length}
                    </span>
                </div>
                {canTransact ? (
                    <Link
                        href={`/kredit/create?nasabah_id=${nasabahId}`}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-lg border border-indigo-500/30 bg-indigo-500/10 px-3 py-1.5 text-xs font-medium text-indigo-700 transition-colors hover:bg-indigo-500/20 dark:text-indigo-300',
                            focusRing,
                        )}
                    >
                        <Plus className="size-3.5" />
                        Realisasi Kredit
                    </Link>
                ) : null}
            </div>

            <div className="custom-scrollbar overflow-x-auto">
                <table className="w-full border-collapse text-left">
                    <thead>
                        <tr className="border-b border-border bg-muted/40 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                            <th
                                scope="col"
                                className="px-4 py-3 whitespace-nowrap"
                            >
                                No. Rekening
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 text-right whitespace-nowrap"
                            >
                                Plafon
                            </th>
                            <th
                                scope="col"
                                className="min-w-[150px] px-4 py-3 text-right whitespace-nowrap"
                            >
                                Sisa Pokok
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 whitespace-nowrap"
                            >
                                Status
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 whitespace-nowrap"
                            >
                                Realisasi
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 text-right whitespace-nowrap"
                            >
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-border/60 text-sm">
                        {rows.map((row) => {
                            const plafon = toNumber(row.jml_pinjaman);
                            const sisaPokok = toNumber(row.pokok_saldo_akhir);
                            const paid = Math.max(0, plafon - sisaPokok);
                            const percent =
                                plafon > 0
                                    ? Math.min(100, (paid / plafon) * 100)
                                    : 0;
                            const isActive = Number(row.status) === 1;

                            return (
                                <tr
                                    key={row.no_rekening}
                                    className="transition-colors hover:bg-muted/30"
                                >
                                    <td className="px-4 py-3.5 font-mono text-xs font-medium whitespace-nowrap">
                                        <Link
                                            href={`/kredit/${row.no_rekening}`}
                                            className="text-primary underline-offset-4 hover:underline"
                                        >
                                            {row.no_rekening}
                                        </Link>
                                    </td>
                                    <td className="px-4 py-3.5 text-right font-mono text-xs whitespace-nowrap text-foreground/90 tabular-nums">
                                        {rupiah(row.jml_pinjaman)}
                                    </td>
                                    <td className="px-4 py-3.5 text-right whitespace-nowrap">
                                        <div className="flex flex-col items-end gap-1">
                                            <span className="font-mono text-xs font-semibold text-foreground tabular-nums">
                                                {rupiah(row.pokok_saldo_akhir)}
                                            </span>
                                            <div className="flex w-full max-w-[140px] items-center gap-2">
                                                <div className="h-1 flex-1 overflow-hidden rounded-full bg-muted">
                                                    <div
                                                        className="h-full rounded-full bg-emerald-500"
                                                        style={{
                                                            width: `${percent}%`,
                                                        }}
                                                    />
                                                </div>
                                                <span className="text-[10px] text-muted-foreground tabular-nums">
                                                    {percent.toFixed(1)}%
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td className="px-4 py-3.5 whitespace-nowrap">
                                        <StatusPill
                                            tone={
                                                isActive ? 'active' : 'closed'
                                            }
                                        >
                                            {isActive ? 'Aktif' : 'Lunas'}
                                        </StatusPill>
                                    </td>
                                    <td className="px-4 py-3.5 text-xs whitespace-nowrap text-muted-foreground tabular-nums">
                                        {tanggal(row.tgl_realisasi)}
                                    </td>
                                    <td className="px-4 py-3.5 text-right whitespace-nowrap">
                                        <Link
                                            href={`/kredit/${row.no_rekening}`}
                                            className={cn(
                                                'inline-flex items-center gap-1 rounded-md border border-border bg-card px-2.5 py-1 text-xs font-medium text-foreground/90 transition-colors hover:border-primary/40 hover:text-primary',
                                                focusRing,
                                            )}
                                        >
                                            Lihat Detail
                                            <ExternalLink className="size-3" />
                                        </Link>
                                    </td>
                                </tr>
                            );
                        })}
                        {rows.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={6}
                                    className="px-4 py-8 text-center text-xs text-muted-foreground"
                                >
                                    Belum ada rekening pembiayaan.
                                </td>
                            </tr>
                        ) : null}
                    </tbody>
                    {rows.length > 0 ? (
                        <tfoot>
                            <tr className="border-t-2 border-border bg-muted/50 text-xs font-semibold">
                                <td className="px-4 py-3.5 tracking-wider text-muted-foreground uppercase">
                                    Total
                                </td>
                                <td className="px-4 py-3.5 text-right font-mono whitespace-nowrap text-foreground tabular-nums">
                                    {rupiah(totalPlafon)}
                                </td>
                                <td className="px-4 py-3.5 text-right font-mono whitespace-nowrap text-primary tabular-nums">
                                    {rupiah(totalSisaPokok)}
                                </td>
                                <td colSpan={3} />
                            </tr>
                        </tfoot>
                    ) : null}
                </table>
            </div>
        </section>
    );
}

export default function NasabahShow({ nasabah }: { nasabah: Nasabah }) {
    const user = useAuthUser();
    const canManageNasabah =
        user?.permissions?.includes('nasabah.manage') ?? false;
    const canTransactTabungan =
        user?.permissions?.includes('tabungan.transact') ?? false;
    const canTransactKredit =
        user?.permissions?.includes('kredit.transact') ?? false;

    const [activeTab, setActiveTab] = useState<TabId>('ringkasan');
    const [copiedCif, setCopiedCif] = useState(false);

    const tabung = nasabah.tabung ?? [];
    const kredit = nasabah.kredit ?? [];
    const editHref = `/nasabah/${nasabah.nasabah_id}/edit`;

    const metrics = useMemo(() => {
        const savings = nasabah.tabung ?? [];
        const loans = nasabah.kredit ?? [];

        const totalSimpanan = savings.reduce(
            (acc, row) => acc + toNumber(row.saldo_akhir),
            0,
        );
        const activeSavingsCount = savings.filter(
            (row) => Number(row.status) === 1,
        ).length;
        const totalPlafon = loans.reduce(
            (acc, row) => acc + toNumber(row.jml_pinjaman),
            0,
        );
        const totalSisaPokok = loans.reduce(
            (acc, row) => acc + toNumber(row.pokok_saldo_akhir),
            0,
        );
        const totalTerbayar = Math.max(0, totalPlafon - totalSisaPokok);
        const repaymentPercent =
            totalPlafon > 0 ? (totalTerbayar / totalPlafon) * 100 : 0;
        const activeKreditCount = loans.filter(
            (row) => Number(row.status) === 1,
        ).length;

        return {
            totalSimpanan,
            activeSavingsCount,
            totalPlafon,
            totalSisaPokok,
            totalTerbayar,
            repaymentPercent,
            activeKreditCount,
        };
    }, [nasabah.tabung, nasabah.kredit]);

    const tglLahir = tanggal(nasabah.tgllahir as string | null);
    const hasTglLahir = tglLahir !== '-';
    const pendingVerification = String(nasabah.verifikasi ?? '') === '0';

    const kycFields = [
        nasabah.tempatlahir,
        hasTglLahir ? nasabah.tgllahir : null,
        nasabah.kode_agama,
        nasabah.no_id,
        hasText(nasabah.telpon) || hasText(nasabah.hp)
            ? (nasabah.telpon ?? nasabah.hp)
            : null,
        nasabah.email,
        nasabah.sandi_pekerjaan,
        nasabah.tempat_bekerja,
    ];
    const missingKycCount = kycFields.filter((value) => !hasText(value)).length;

    const initials = useMemo(() => {
        const parts = nasabah.nama_nasabah.trim().split(/\s+/).filter(Boolean);

        if (parts.length >= 2) {
            return (parts[0][0] + parts[1][0]).toUpperCase();
        }

        return (nasabah.nama_nasabah.trim().slice(0, 2) || 'NS').toUpperCase();
    }, [nasabah.nama_nasabah]);

    const tempatTanggalLahir = [
        hasText(nasabah.tempatlahir) ? String(nasabah.tempatlahir) : '',
        hasTglLahir ? tglLahir : '',
    ]
        .filter(Boolean)
        .join(' / ');

    const identitas = [nasabah.jenis_id, nasabah.no_id]
        .filter(hasText)
        .map(String)
        .join(' ');

    const alamat = [
        nasabah.alamat,
        nasabah.desa,
        nasabah.kecamatan,
        nasabah.kota_kab,
        nasabah.propinsi,
        nasabah.kodepos,
    ]
        .filter(hasText)
        .map(String)
        .join(', ');

    const teleponHp = [
        hasText(nasabah.telpon) ? String(nasabah.telpon) : '-',
        hasText(nasabah.hp) ? String(nasabah.hp) : '-',
    ].join(' / ');
    const hasTeleponHp = hasText(nasabah.telpon) || hasText(nasabah.hp);

    const tabs: { id: TabId; label: string }[] = [
        { id: 'ringkasan', label: 'Ringkasan' },
        { id: 'tabungan', label: `Tabungan (${tabung.length})` },
        { id: 'pembiayaan', label: `Pembiayaan (${kredit.length})` },
    ];

    const handleCopyCif = () => {
        const clipboard = navigator.clipboard;

        if (!clipboard) {
            toast.error('Clipboard tidak tersedia.');

            return;
        }

        clipboard
            .writeText(nasabah.nasabah_id)
            .then(() => {
                setCopiedCif(true);
                toast.success(
                    `CIF ${nasabah.nasabah_id} disalin ke clipboard.`,
                );
                window.setTimeout(() => setCopiedCif(false), 2000);
            })
            .catch(() => {
                toast.error('Gagal menyalin CIF.');
            });
    };

    return (
        <>
            <Head title={`Nasabah ${nasabah.nama_nasabah}`} />
            <div className="mx-auto w-full max-w-[1440px] space-y-6 px-4 py-6 sm:px-6 lg:px-8">
                <header className="flex flex-col gap-4 border-b border-border pb-5 lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex items-start gap-4 sm:items-center">
                        <div className="flex size-12 shrink-0 items-center justify-center rounded-full bg-primary/10 text-base font-bold text-primary shadow-lg ring-2 shadow-primary/10 ring-primary/30">
                            {initials}
                        </div>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2.5">
                                <h1 className="text-xl font-semibold tracking-tight text-foreground sm:text-2xl">
                                    {nasabah.nama_nasabah}
                                </h1>
                                <div className="inline-flex items-center gap-1 rounded-md border border-border bg-card px-2 py-0.5 font-mono text-xs text-foreground/80">
                                    <span>{nasabah.nasabah_id}</span>
                                    <button
                                        type="button"
                                        onClick={handleCopyCif}
                                        title="Salin CIF"
                                        aria-label="Salin CIF"
                                        className="text-muted-foreground transition-colors hover:text-primary"
                                    >
                                        {copiedCif ? (
                                            <Check className="size-3 text-primary" />
                                        ) : (
                                            <Copy className="size-3" />
                                        )}
                                    </button>
                                </div>
                                <StatusPill
                                    tone={
                                        pendingVerification
                                            ? 'pending'
                                            : 'active'
                                    }
                                >
                                    {pendingVerification
                                        ? 'Menunggu Verifikasi'
                                        : 'Aktif'}
                                </StatusPill>
                                <span className="hidden items-center gap-1 text-xs text-muted-foreground sm:inline-flex">
                                    <Calendar className="size-3.5" />
                                    Terdaftar{' '}
                                    {tanggal(
                                        nasabah.tgl_register as string | null,
                                    )}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <Link
                            href="/nasabah"
                            className={cn(
                                actionButtonClass,
                                'border border-border bg-card text-foreground hover:bg-muted',
                            )}
                        >
                            <ArrowLeft className="size-4 text-muted-foreground" />
                            Kembali
                        </Link>
                        {canManageNasabah ? (
                            <Link
                                href={editHref}
                                className={cn(
                                    actionButtonClass,
                                    'border border-border bg-card text-foreground hover:bg-muted',
                                )}
                            >
                                <Pencil className="size-3.5 text-muted-foreground" />
                                Edit
                            </Link>
                        ) : null}
                        {canTransactTabungan ? (
                            <Link
                                href={`/tabungan/create?nasabah_id=${nasabah.nasabah_id}`}
                                className={cn(
                                    actionButtonClass,
                                    'bg-primary font-semibold text-primary-foreground shadow-sm shadow-primary/20 hover:bg-primary/90',
                                )}
                            >
                                <Plus className="size-4" />
                                Buka Tabungan
                            </Link>
                        ) : null}
                        {canTransactKredit ? (
                            <Link
                                href={`/kredit/create?nasabah_id=${nasabah.nasabah_id}`}
                                className={cn(
                                    actionButtonClass,
                                    'border border-indigo-500/40 bg-indigo-500/10 font-semibold text-indigo-700 hover:bg-indigo-500/20 dark:text-indigo-300',
                                )}
                            >
                                <Landmark className="size-4" />
                                Realisasi Kredit
                            </Link>
                        ) : null}
                    </div>
                </header>

                <section
                    aria-label="Ringkasan keuangan"
                    className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <div className="relative overflow-hidden rounded-2xl border border-border bg-card p-5 shadow-xs">
                        <div className="mb-3 flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">
                                Total Simpanan
                            </span>
                            <div className="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary ring-1 ring-primary/20">
                                <Wallet className="size-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-bold tracking-tight text-foreground tabular-nums">
                            {rupiah(metrics.totalSimpanan)}
                        </div>
                        <p className="mt-1.5 text-xs text-muted-foreground">
                            {metrics.activeSavingsCount} rekening aktif
                        </p>
                    </div>

                    <div className="relative overflow-hidden rounded-2xl border border-border bg-card p-5 shadow-xs">
                        <div className="mb-3 flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">
                                Total Plafon Pembiayaan
                            </span>
                            <div className="flex size-8 items-center justify-center rounded-lg bg-indigo-500/10 text-indigo-600 ring-1 ring-indigo-500/20 dark:text-indigo-400">
                                <Landmark className="size-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-bold tracking-tight text-foreground tabular-nums">
                            {rupiah(metrics.totalPlafon)}
                        </div>
                        <p className="mt-1.5 text-xs text-muted-foreground">
                            {metrics.activeKreditCount} fasilitas aktif
                        </p>
                    </div>

                    <div className="relative overflow-hidden rounded-2xl border border-border bg-card p-5 shadow-xs">
                        <div className="mb-3 flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">
                                Total Sisa Pokok
                            </span>
                            <div className="flex size-8 items-center justify-center rounded-lg bg-amber-500/10 text-amber-600 ring-1 ring-amber-500/20 dark:text-amber-400">
                                <CreditCard className="size-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-bold tracking-tight text-foreground tabular-nums">
                            {rupiah(metrics.totalSisaPokok)}
                        </div>
                        <div className="mt-2 space-y-1">
                            <div className="flex items-center justify-between text-[11px] text-muted-foreground">
                                <span>
                                    Terbayar {rupiah(metrics.totalTerbayar)}
                                </span>
                                <span className="font-medium text-primary tabular-nums">
                                    {metrics.repaymentPercent.toFixed(1)}%
                                </span>
                            </div>
                            <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                <div
                                    className="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-400 transition-all duration-500"
                                    style={{
                                        width: `${Math.max(2, Math.min(100, metrics.repaymentPercent))}%`,
                                    }}
                                />
                            </div>
                        </div>
                    </div>

                    <div className="relative overflow-hidden rounded-2xl border border-border bg-card p-5 shadow-xs">
                        <div className="mb-3 flex items-center justify-between">
                            <span className="text-xs font-medium text-muted-foreground">
                                Total Rekening Aktif
                            </span>
                            <div className="flex size-8 items-center justify-center rounded-lg bg-muted text-muted-foreground ring-1 ring-border">
                                <Layers className="size-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-bold tracking-tight text-foreground tabular-nums">
                            {metrics.activeSavingsCount +
                                metrics.activeKreditCount}{' '}
                            Rekening
                        </div>
                        <p className="mt-1.5 text-xs text-muted-foreground">
                            {metrics.activeSavingsCount} Tabungan ·{' '}
                            {metrics.activeKreditCount} Pembiayaan
                        </p>
                    </div>
                </section>

                <div className="flex items-center gap-1 overflow-x-auto border-b border-border">
                    {tabs.map((tab) => {
                        const selected = activeTab === tab.id;

                        return (
                            <button
                                key={tab.id}
                                type="button"
                                aria-pressed={selected}
                                onClick={() => setActiveTab(tab.id)}
                                className={cn(
                                    'border-b-2 px-4 py-2.5 text-sm font-medium whitespace-nowrap transition-colors',
                                    focusRing,
                                    selected
                                        ? 'border-primary text-primary'
                                        : 'border-transparent text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {tab.label}
                            </button>
                        );
                    })}
                </div>

                <div className="grid grid-cols-1 items-start gap-6 2xl:grid-cols-12">
                    {activeTab === 'ringkasan' ? (
                        <section className="overflow-hidden rounded-2xl border border-border bg-card shadow-xs 2xl:col-span-4">
                            <div className="flex items-center justify-between border-b border-border p-5">
                                <div>
                                    <h2 className="text-sm font-semibold text-foreground">
                                        Profil & Biodata Nasabah
                                    </h2>
                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        {missingKycCount > 0
                                            ? `${missingKycCount} kolom KYC belum dilengkapi`
                                            : 'Seluruh data KYC telah lengkap'}
                                    </p>
                                </div>
                                {canManageNasabah ? (
                                    <Link
                                        href={editHref}
                                        className={cn(
                                            'rounded-lg border border-border bg-card px-2.5 py-1.5 text-xs font-medium text-foreground/80 transition-colors hover:bg-muted hover:text-foreground',
                                            focusRing,
                                        )}
                                    >
                                        Ubah
                                    </Link>
                                ) : null}
                            </div>

                            <div className="space-y-6 p-5">
                                <div className="space-y-3">
                                    <h3 className="flex items-center gap-1.5 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                                        <User className="size-3.5 text-primary" />
                                        Identitas Pribadi
                                    </h3>
                                    <div className="grid grid-cols-1 gap-3.5 border-l border-border pl-5 sm:grid-cols-2 2xl:grid-cols-1">
                                        <ProfileField
                                            label="Nama Lengkap"
                                            value={nasabah.nama_nasabah}
                                            canEdit={canManageNasabah}
                                            editHref={editHref}
                                        />
                                        <ProfileField
                                            label="Jenis Kelamin"
                                            value={genderLabel(
                                                nasabah.jenis_kelamin,
                                            )}
                                            canEdit={canManageNasabah}
                                            editHref={editHref}
                                        />
                                        <ProfileField
                                            label="Tempat / Tgl Lahir"
                                            value={tempatTanggalLahir}
                                            canEdit={canManageNasabah}
                                            editHref={editHref}
                                        />
                                        <ProfileField
                                            label="Agama"
                                            value={nasabah.kode_agama}
                                            canEdit={canManageNasabah}
                                            editHref={editHref}
                                        />
                                        <ProfileField
                                            label="No. Identitas / KTP"
                                            value={identitas}
                                            canEdit={canManageNasabah}
                                            editHref={editHref}
                                        />
                                    </div>
                                </div>

                                <div className="space-y-3 border-t border-border/60 pt-4">
                                    <h3 className="flex items-center gap-1.5 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                                        <Phone className="size-3.5 text-primary" />
                                        Kontak & Alamat
                                    </h3>
                                    <div className="grid grid-cols-1 gap-3.5 border-l border-border pl-5 sm:grid-cols-2 2xl:grid-cols-1">
                                        <ProfileField
                                            label="Alamat"
                                            value={alamat}
                                            icon={<MapPin className="size-3" />}
                                            canEdit={canManageNasabah}
                                            editHref={editHref}
                                        />
                                        <ProfileField
                                            label="Telepon / HP"
                                            value={
                                                hasTeleponHp ? teleponHp : ''
                                            }
                                            canEdit={canManageNasabah}
                                            editHref={editHref}
                                        />
                                        <ProfileField
                                            label="Email"
                                            value={nasabah.email}
                                            icon={<Mail className="size-3" />}
                                            canEdit={canManageNasabah}
                                            editHref={editHref}
                                        />
                                    </div>
                                </div>

                                <div className="space-y-3 border-t border-border/60 pt-4">
                                    <h3 className="flex items-center gap-1.5 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                                        <Briefcase className="size-3.5 text-primary" />
                                        Pekerjaan
                                    </h3>
                                    <div className="grid grid-cols-1 gap-3.5 border-l border-border pl-5 sm:grid-cols-2 2xl:grid-cols-1">
                                        <ProfileField
                                            label="Pekerjaan"
                                            value={nasabah.sandi_pekerjaan}
                                            canEdit={canManageNasabah}
                                            editHref={editHref}
                                        />
                                        <ProfileField
                                            label="Tempat Bekerja"
                                            value={nasabah.tempat_bekerja}
                                            canEdit={canManageNasabah}
                                            editHref={editHref}
                                        />
                                    </div>
                                </div>
                            </div>
                        </section>
                    ) : null}

                    <div
                        className={cn(
                            'space-y-6',
                            activeTab === 'ringkasan'
                                ? '2xl:col-span-8'
                                : '2xl:col-span-12',
                        )}
                    >
                        {activeTab !== 'pembiayaan' ? (
                            <SavingsCard
                                rows={tabung}
                                nasabahId={nasabah.nasabah_id}
                                canTransact={canTransactTabungan}
                            />
                        ) : null}
                        {activeTab !== 'tabungan' ? (
                            <LoansCard
                                rows={kredit}
                                nasabahId={nasabah.nasabah_id}
                                canTransact={canTransactKredit}
                                totalPlafon={metrics.totalPlafon}
                                totalSisaPokok={metrics.totalSisaPokok}
                            />
                        ) : null}
                    </div>
                </div>
            </div>
        </>
    );
}

NasabahShow.layout = ({ nasabah }: { nasabah: Nasabah }) => ({
    breadcrumbs: [
        { title: 'Nasabah', href: '/nasabah' },
        { title: nasabah.nasabah_id, href: `/nasabah/${nasabah.nasabah_id}` },
    ],
});
