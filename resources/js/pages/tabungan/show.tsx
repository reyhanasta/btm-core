import { useEffect, useMemo, useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowDownLeft,
    ArrowLeft,
    ArrowLeftRight,
    ArrowUpRight,
    Check,
    Copy,
    ExternalLink,
    Printer,
    Send,
    TrendingUp,
    type LucideIcon,
} from 'lucide-react';
import { Field, FormError, Pagination, inputClass } from '@/components/btm';
import ConfirmDialog from '@/components/confirm-dialog';
import {
    Combobox,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxList,
} from '@/components/ui/combobox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import {
    KODE_TAB,
    rupiah,
    tanggal,
    useAuthUser,
    type Paginated,
} from '@/lib/btm';

type Tabung = {
    no_rekening: string;
    nasabah_id: string;
    kode_produk: string;
    suku_bunga: string | number;
    saldo_akhir: string | number;
    minimum?: string | number | null;
    status: number;
    tgl_register: string | null;
    last_tgl_trans: string | null;
    nasabah?: { nasabah_id: string; nama_nasabah: string } | null;
};

type AccountOption = {
    no_rekening: string;
    nasabah_id: string;
    nama_nasabah: string;
};

type PendingConfirmation = {
    description: string;
    confirmLabel: string;
    onConfirm: () => void;
};

type Mutasi = {
    tabtrans_id: number;
    tgl_trans: string | null;
    jam: string | null;
    kode_trans: string;
    my_kode_trans: number;
    pokok: string | number;
    adm: string | number;
    kuitansi: string | null;
    keterangan: string | null;
    tob: string | null;
    no_rekening_vs: string | null;
    debit: string | number;
    kredit: string | number;
    saldo: string | number;
};

const focusRing =
    'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background';

const actionButton =
    'inline-flex h-9 items-center justify-center gap-2 rounded-lg px-3.5 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50';

const actionPrimary = cn(
    actionButton,
    'bg-emerald-500 text-emerald-950 shadow-sm shadow-emerald-500/20 hover:bg-emerald-400',
    focusRing,
);

const actionRose = cn(
    actionButton,
    'border border-rose-500/40 bg-rose-500/10 text-rose-600 hover:bg-rose-500/20 dark:text-rose-300',
    focusRing,
);

const actionCyan = cn(
    actionButton,
    'border border-cyan-500/40 bg-cyan-500/10 text-cyan-600 hover:bg-cyan-500/20 dark:text-cyan-300',
    focusRing,
);

const quickAmountClass = cn(
    'rounded-md border border-border bg-muted/40 px-2.5 py-1 text-[11px] font-medium text-muted-foreground tabular-nums transition-colors hover:border-ring hover:text-foreground disabled:cursor-not-allowed disabled:opacity-40',
    'focus-visible:ring-2 focus-visible:ring-ring/50 focus-visible:outline-none',
);

const fieldInputClass = cn(
    inputClass,
    'h-10 rounded-lg font-mono tabular-nums',
);

function formatCompactRupiah(value: number): string {
    return 'Rp ' + value.toLocaleString('id-ID');
}

function newRequestId(): string {
    if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) {
        return crypto.randomUUID();
    }

    return `req-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
}

function getJenisTransaksi(kode: string): {
    icon: LucideIcon;
    className: string;
} {
    if (kode === '100') {
        return {
            icon: ArrowDownLeft,
            className:
                'bg-emerald-500/10 text-emerald-700 ring-emerald-500/20 dark:text-emerald-400',
        };
    }

    if (kode === '200') {
        return {
            icon: ArrowUpRight,
            className:
                'bg-rose-500/10 text-rose-700 ring-rose-500/20 dark:text-rose-400',
        };
    }

    if (kode === '104' || kode === '204') {
        return {
            icon: Send,
            className:
                'bg-cyan-500/10 text-cyan-700 ring-cyan-500/20 dark:text-cyan-400',
        };
    }

    return {
        icon: ArrowLeftRight,
        className: 'bg-muted text-muted-foreground ring-border',
    };
}

export default function TabunganShow({
    tabung,
    mutasi,
    produk,
    total_debit,
    total_kredit,
    filters,
}: {
    tabung: Tabung;
    mutasi: Paginated<Mutasi>;
    produk: {
        kode_produk: string;
        deskripsi_produk: string;
        saldo_minimum_default: string | number;
    } | null;
    total_debit: string | number;
    total_kredit: string | number;
    filters?: { dari: string | null; sampai: string | null };
}) {
    const user = useAuthUser();
    const canTransact =
        user?.permissions?.includes('tabungan.transact') ?? false;
    const aktif = Number(tabung.status) === 1;

    const setor = useForm({
        nominal: '',
        adm: '',
        kuitansi: '',
        request_id: newRequestId(),
    });
    const tarik = useForm({
        nominal: '',
        adm: '',
        kuitansi: '',
        request_id: newRequestId(),
    });
    const transfer = useForm({
        dari_rekening: tabung.no_rekening,
        ke_rekening: '',
        nominal: '',
        adm: '',
        kuitansi_keluar: '',
        kuitansi_masuk: '',
        request_id: newRequestId(),
    });

    const setorError = (setor.errors as Record<string, string>).btm;
    const tarikError = (tarik.errors as Record<string, string>).btm;
    const transferError = (transfer.errors as Record<string, string>).btm;

    const [transaksiOpen, setTransaksiOpen] = useState<
        'setor' | 'tarik' | 'transfer' | null
    >(null);
    const [copied, setCopied] = useState(false);
    const [pendingConfirmation, setPendingConfirmation] =
        useState<PendingConfirmation | null>(null);

    const requestConfirmation = (
        description: string,
        confirmLabel: string,
        onConfirm: () => void,
    ) => {
        setPendingConfirmation({ description, confirmLabel, onConfirm });
    };

    const [destinationSelected, setDestinationSelected] =
        useState<AccountOption | null>(null);
    const [destinationInput, setDestinationInput] = useState('');
    const [destinationSearch, setDestinationSearch] = useState('');
    const [destinationOptions, setDestinationOptions] = useState<
        AccountOption[]
    >([]);
    const [destinationOpen, setDestinationOpen] = useState(false);
    const [destinationLoading, setDestinationLoading] = useState(false);
    const [destinationError, setDestinationError] = useState<string | null>(
        null,
    );

    const destinationItems = useMemo(() => {
        if (
            !destinationSelected ||
            destinationOptions.some(
                (item) => item.no_rekening === destinationSelected.no_rekening,
            )
        ) {
            return destinationOptions;
        }

        return [destinationSelected, ...destinationOptions];
    }, [destinationOptions, destinationSelected]);

    const destinationEmptyMessage =
        destinationError ??
        (destinationLoading
            ? 'Mencari rekening...'
            : 'Rekening tujuan tidak ditemukan.');

    const currentYear = new Date().getFullYear();
    const [koranAwal, setKoranAwal] = useState(`${currentYear}-01-01`);
    const [koranAkhir, setKoranAkhir] = useState(`${currentYear}-12-31`);
    const koranValid = !(koranAwal && koranAkhir && koranAwal > koranAkhir);

    const saldoAkhir = Number(tabung.saldo_akhir ?? 0);
    const saldoMinimum = Number(
        tabung.minimum ?? produk?.saldo_minimum_default ?? 0,
    );
    const saldoTersedia = Math.max(0, saldoAkhir - saldoMinimum);
    const minBalanceRatio =
        saldoMinimum > 0
            ? Math.min(100, (saldoAkhir / (saldoMinimum * 4)) * 100)
            : 100;
    const belowMinimum = saldoAkhir < saldoMinimum;
    const bagiHasil = `${Number(tabung.suku_bunga ?? 0).toFixed(2)}%`;

    const tarikNominal = Number(tarik.data.nominal);
    const tarikAdm = Number(tarik.data.adm) || 0;
    const tarikBelowMin =
        tarikNominal > 0 &&
        saldoAkhir - (tarikNominal + tarikAdm) < saldoMinimum - 0.001;
    const transferNominal = Number(transfer.data.nominal);
    const transferAdm = Number(transfer.data.adm) || 0;
    const transferBelowMin =
        transferNominal > 0 &&
        saldoAkhir - (transferNominal + transferAdm) < saldoMinimum - 0.001;

    useEffect(() => {
        const query = destinationSearch.trim();

        if (query.length < 3) {
            setDestinationOptions([]);
            setDestinationLoading(false);
            setDestinationError(null);
            return;
        }

        const controller = new AbortController();
        setDestinationOptions([]);
        setDestinationLoading(true);
        setDestinationError(null);

        const timer = window.setTimeout(() => {
            void fetch(
                `/tabungan/${encodeURIComponent(tabung.no_rekening)}/accounts?q=${encodeURIComponent(query)}`,
                {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                },
            )
                .then(async (response) => {
                    if (!response.ok) {
                        throw new Error('Gagal memuat rekening tujuan.');
                    }

                    return response.json() as Promise<{
                        items?: AccountOption[];
                    }>;
                })
                .then((data) => {
                    setDestinationOptions(data.items ?? []);
                    setDestinationLoading(false);
                })
                .catch((error: unknown) => {
                    if (
                        error instanceof DOMException &&
                        error.name === 'AbortError'
                    ) {
                        return;
                    }

                    setDestinationOptions([]);
                    setDestinationError('Gagal memuat rekening tujuan.');
                    setDestinationLoading(false);
                });
        }, 250);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [tabung.no_rekening, destinationSearch]);

    const salinNomorRekening = () => {
        if (!navigator.clipboard) {
            return;
        }

        void navigator.clipboard.writeText(tabung.no_rekening).then(() => {
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2000);
        });
    };

    const bukaKoran = () => {
        const params = new URLSearchParams();
        if (koranAwal) {
            params.set('tgl_awal', koranAwal);
        }
        if (koranAkhir) {
            params.set('tgl_akhir', koranAkhir);
        }
        window.open(
            `/tabungan/${tabung.no_rekening}/koran?${params}`,
            '_blank',
            'noopener',
        );
    };

    return (
        <>
            <Head title={`Tabungan ${tabung.no_rekening}`} />
            <div className="space-y-5 p-4">
                <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex min-w-0 flex-wrap items-center gap-2.5">
                        <Link
                            href="/tabungan"
                            aria-label="Kembali"
                            title="Kembali"
                            className={cn(
                                'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border bg-background text-muted-foreground shadow-xs transition-colors hover:bg-accent hover:text-foreground',
                                focusRing,
                            )}
                        >
                            <ArrowLeft className="h-4 w-4" />
                        </Link>
                        <h1 className="text-xl font-semibold tracking-tight tabular-nums sm:text-2xl">
                            Rekening {tabung.no_rekening}
                        </h1>
                        <button
                            type="button"
                            onClick={salinNomorRekening}
                            title="Salin nomor rekening"
                            aria-label="Salin nomor rekening"
                            className={cn(
                                'inline-flex h-7 w-7 items-center justify-center rounded-md border bg-background text-muted-foreground transition-colors hover:bg-accent hover:text-foreground',
                                focusRing,
                            )}
                        >
                            {copied ? (
                                <Check className="h-3.5 w-3.5 text-emerald-600 dark:text-emerald-400" />
                            ) : (
                                <Copy className="h-3.5 w-3.5" />
                            )}
                        </button>
                        <span
                            className={cn(
                                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset',
                                aktif
                                    ? 'bg-emerald-500/10 text-emerald-700 shadow-[0_0_12px_rgba(16,185,129,0.2)] ring-emerald-500/30 dark:text-emerald-400'
                                    : 'bg-rose-500/10 text-rose-700 ring-rose-500/30 dark:text-rose-400',
                            )}
                        >
                            <span
                                className={cn(
                                    'h-1.5 w-1.5 rounded-full',
                                    aktif
                                        ? 'animate-pulse bg-emerald-500 dark:bg-emerald-400'
                                        : 'bg-rose-500 dark:bg-rose-400',
                                )}
                            />
                            {aktif ? 'Aktif' : 'Tutup'}
                        </span>
                    </div>

                    {canTransact && aktif && (
                        <div className="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                onClick={() => setTransaksiOpen('setor')}
                                className={actionPrimary}
                            >
                                <ArrowDownLeft className="h-4 w-4" />
                                Setoran Tunai
                            </button>
                            <button
                                type="button"
                                onClick={() => setTransaksiOpen('tarik')}
                                className={actionRose}
                            >
                                <ArrowUpRight className="h-4 w-4" />
                                Penarikan Tunai
                            </button>
                            <button
                                type="button"
                                onClick={() => setTransaksiOpen('transfer')}
                                className={actionCyan}
                            >
                                <Send className="h-4 w-4" />
                                Transfer OB
                            </button>
                        </div>
                    )}
                </div>

                <section className="grid grid-cols-1 gap-4 lg:grid-cols-12">
                    <div className="relative flex flex-col justify-between overflow-hidden rounded-2xl border bg-card p-6 shadow-xs lg:col-span-5">
                        <div className="pointer-events-none absolute -top-24 -right-24 h-56 w-56 rounded-full bg-primary/10 blur-3xl" />
                        <div>
                            <div className="mb-2 flex items-center justify-between gap-2">
                                <span className="text-xs font-medium tracking-wider text-muted-foreground uppercase">
                                    Saldo Akhir
                                </span>
                                <span className="inline-flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                    <TrendingUp className="h-3.5 w-3.5" />
                                    Bagi hasil {bagiHasil}
                                </span>
                            </div>
                            <div className="text-3xl font-bold tracking-tight tabular-nums sm:text-4xl">
                                {rupiah(saldoAkhir)}
                            </div>
                        </div>

                        <div className="mt-6 space-y-3 border-t pt-4">
                            <div className="flex items-center justify-between text-sm">
                                <span className="text-muted-foreground">
                                    Saldo tersedia
                                </span>
                                <span className="font-semibold text-emerald-600 tabular-nums dark:text-emerald-400">
                                    {rupiah(saldoTersedia)}
                                </span>
                            </div>

                            <div className="space-y-1.5">
                                <div className="flex items-center justify-between gap-2 text-[11px] text-muted-foreground">
                                    <span>
                                        Batas saldo minimum (
                                        {rupiah(saldoMinimum)})
                                    </span>
                                    <span
                                        className={cn(
                                            'tabular-nums',
                                            belowMinimum &&
                                                'text-rose-600 dark:text-rose-400',
                                        )}
                                    >
                                        {belowMinimum
                                            ? 'Di bawah minimum'
                                            : 'Aman'}
                                    </span>
                                </div>
                                <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                    <div
                                        className={cn(
                                            'h-full rounded-full transition-all duration-500',
                                            belowMinimum
                                                ? 'bg-rose-500'
                                                : 'bg-gradient-to-r from-emerald-500 to-teal-400',
                                        )}
                                        style={{
                                            width: `${Math.max(8, minBalanceRatio)}%`,
                                        }}
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-x-6 gap-y-5 rounded-2xl border bg-card p-6 shadow-xs sm:grid-cols-2 lg:col-span-7 lg:grid-cols-3">
                        <div className="flex min-w-0 flex-col justify-center">
                            <span className="mb-1 text-xs text-muted-foreground">
                                Nasabah
                            </span>
                            {tabung.nasabah ? (
                                <Link
                                    href={`/nasabah/${tabung.nasabah.nasabah_id}`}
                                    className="group inline-flex items-center gap-1.5 text-left text-sm font-medium text-emerald-600 transition-colors hover:text-emerald-500 dark:text-emerald-400 dark:hover:text-emerald-300"
                                >
                                    <span className="truncate">
                                        {tabung.nasabah.nasabah_id} —{' '}
                                        {tabung.nasabah.nama_nasabah}
                                    </span>
                                    <ExternalLink className="h-3.5 w-3.5 shrink-0 opacity-60 group-hover:opacity-100" />
                                </Link>
                            ) : (
                                <span className="truncate text-sm font-medium">
                                    {tabung.nasabah_id}
                                </span>
                            )}
                        </div>

                        <div className="flex min-w-0 flex-col justify-center sm:border-l sm:border-border sm:pl-6">
                            <span className="mb-1 text-xs text-muted-foreground">
                                Produk
                            </span>
                            <div className="flex items-center gap-2">
                                <span className="inline-flex max-w-full items-center rounded-md bg-secondary px-2 py-0.5 text-xs font-medium text-secondary-foreground ring-1 ring-border">
                                    <span className="truncate">
                                        {tabung.kode_produk} —{' '}
                                        {produk?.deskripsi_produk ?? '-'}
                                    </span>
                                </span>
                            </div>
                        </div>

                        <div className="flex flex-col justify-center lg:border-l lg:border-border lg:pl-6">
                            <span className="mb-1 text-xs text-muted-foreground">
                                Bagi Hasil
                            </span>
                            <span className="text-sm font-semibold tabular-nums">
                                {bagiHasil}
                            </span>
                        </div>

                        <div className="flex flex-col justify-center border-t border-border pt-4">
                            <span className="mb-1 text-xs text-muted-foreground">
                                Dibuka
                            </span>
                            <span className="text-sm font-medium tabular-nums">
                                {tanggal(tabung.tgl_register)}
                            </span>
                        </div>

                        <div className="flex flex-col justify-center border-t border-border pt-4 sm:border-l sm:border-border sm:pl-6">
                            <span className="mb-1 text-xs text-muted-foreground">
                                Transaksi Terakhir
                            </span>
                            <span className="text-sm font-medium tabular-nums">
                                {tanggal(tabung.last_tgl_trans)}
                            </span>
                        </div>

                        <div className="flex flex-col justify-center border-t border-border pt-4 lg:border-l lg:border-border lg:pl-6">
                            <span className="mb-1 text-xs text-muted-foreground">
                                Saldo Minimum
                            </span>
                            <span className="text-sm font-semibold tabular-nums">
                                {rupiah(saldoMinimum)}
                            </span>
                        </div>
                    </div>
                </section>

                {canTransact && aktif && (
                    <>
                        <Dialog
                            open={transaksiOpen === 'setor'}
                            onOpenChange={(open) =>
                                setTransaksiOpen(open ? 'setor' : null)
                            }
                        >
                            <DialogContent className="max-h-[90vh] overflow-y-auto rounded-2xl sm:max-w-md">
                                <DialogHeader className="pr-8">
                                    <div className="flex items-center gap-2.5">
                                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600 ring-1 ring-emerald-500/20 dark:text-emerald-400">
                                            <ArrowDownLeft className="h-4 w-4" />
                                        </div>
                                        <div>
                                            <DialogTitle className="text-base font-semibold">
                                                Setoran Tunai
                                            </DialogTitle>
                                            <DialogDescription>
                                                Rekening {tabung.no_rekening} ·
                                                Tambah saldo
                                            </DialogDescription>
                                        </div>
                                    </div>
                                </DialogHeader>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        const nominal =
                                            Number(setor.data.nominal) || 0;
                                        const adm = Number(setor.data.adm) || 0;

                                        requestConfirmation(
                                            `Konfirmasi setoran ${rupiah(nominal)}${adm > 0 ? ` + administrasi ${rupiah(adm)}` : ''} ke rekening ${tabung.no_rekening}?`,
                                            'Setor tunai',
                                            () => {
                                                setor.post(
                                                    `/tabungan/${tabung.no_rekening}/setoran`,
                                                    {
                                                        preserveScroll: true,
                                                        onSuccess: () => {
                                                            setor.reset(
                                                                'nominal',
                                                                'adm',
                                                                'kuitansi',
                                                            );
                                                            setor.setData(
                                                                'request_id',
                                                                newRequestId(),
                                                            );
                                                            setTransaksiOpen(
                                                                null,
                                                            );
                                                        },
                                                    },
                                                );
                                            },
                                        );
                                    }}
                                    className="space-y-4"
                                >
                                    <FormError error={setorError} />
                                    <Field
                                        label="Nominal setoran"
                                        error={setor.errors.nominal}
                                    >
                                        <input
                                            type="number"
                                            min="0.01"
                                            step="0.01"
                                            value={setor.data.nominal}
                                            onChange={(e) =>
                                                setor.setData(
                                                    'nominal',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="0"
                                            className={fieldInputClass}
                                            required
                                        />
                                    </Field>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <Field
                                            label="Biaya administrasi (opsional)"
                                            error={setor.errors.adm}
                                        >
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={setor.data.adm}
                                                onChange={(e) =>
                                                    setor.setData(
                                                        'adm',
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="0"
                                                className={fieldInputClass}
                                            />
                                        </Field>
                                        <Field
                                            label="No. kuitansi (opsional)"
                                            error={setor.errors.kuitansi}
                                        >
                                            <input
                                                type="text"
                                                maxLength={20}
                                                value={setor.data.kuitansi}
                                                onChange={(e) =>
                                                    setor.setData(
                                                        'kuitansi',
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="Kosongkan jika tidak ada"
                                                className={inputClass}
                                            />
                                        </Field>
                                    </div>
                                    <div className="flex flex-wrap gap-1.5">
                                        {[10000, 50000, 100000].map((value) => (
                                            <button
                                                key={value}
                                                type="button"
                                                onClick={() =>
                                                    setor.setData(
                                                        'nominal',
                                                        String(
                                                            (Number(
                                                                setor.data
                                                                    .nominal,
                                                            ) || 0) + value,
                                                        ),
                                                    )
                                                }
                                                className={quickAmountClass}
                                            >
                                                +{formatCompactRupiah(value)}
                                            </button>
                                        ))}
                                    </div>
                                    <button
                                        type="submit"
                                        className={cn(
                                            actionPrimary,
                                            'h-10 w-full',
                                        )}
                                        disabled={
                                            setor.processing ||
                                            !(Number(setor.data.nominal) > 0)
                                        }
                                    >
                                        Setor Tunai
                                    </button>
                                </form>
                            </DialogContent>
                        </Dialog>

                        <Dialog
                            open={transaksiOpen === 'tarik'}
                            onOpenChange={(open) =>
                                setTransaksiOpen(open ? 'tarik' : null)
                            }
                        >
                            <DialogContent className="max-h-[90vh] overflow-y-auto rounded-2xl sm:max-w-md">
                                <DialogHeader className="pr-8">
                                    <div className="flex items-center gap-2.5">
                                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-rose-500/10 text-rose-600 ring-1 ring-rose-500/20 dark:text-rose-400">
                                            <ArrowUpRight className="h-4 w-4" />
                                        </div>
                                        <div>
                                            <DialogTitle className="text-base font-semibold">
                                                Penarikan Tunai
                                            </DialogTitle>
                                            <DialogDescription>
                                                Rekening {tabung.no_rekening} ·
                                                Tarik saldo tersedia
                                            </DialogDescription>
                                        </div>
                                    </div>
                                </DialogHeader>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        const nominal =
                                            Number(tarik.data.nominal) || 0;
                                        const adm = Number(tarik.data.adm) || 0;

                                        requestConfirmation(
                                            `Konfirmasi penarikan ${rupiah(nominal)}${adm > 0 ? ` (admin ${rupiah(adm)})` : ''} dari rekening ${tabung.no_rekening}? Total saldo berkurang ${rupiah(nominal + adm)}.`,
                                            'Tarik tunai',
                                            () => {
                                                tarik.post(
                                                    `/tabungan/${tabung.no_rekening}/tarikan`,
                                                    {
                                                        preserveScroll: true,
                                                        onSuccess: () => {
                                                            tarik.reset(
                                                                'nominal',
                                                                'adm',
                                                                'kuitansi',
                                                            );
                                                            tarik.setData(
                                                                'request_id',
                                                                newRequestId(),
                                                            );
                                                            setTransaksiOpen(
                                                                null,
                                                            );
                                                        },
                                                    },
                                                );
                                            },
                                        );
                                    }}
                                    className="space-y-4"
                                >
                                    <FormError error={tarikError} />
                                    <Field
                                        label="Nominal penarikan"
                                        error={tarik.errors.nominal}
                                    >
                                        <input
                                            type="number"
                                            min="0.01"
                                            step="0.01"
                                            value={tarik.data.nominal}
                                            onChange={(e) =>
                                                tarik.setData(
                                                    'nominal',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="0"
                                            className={fieldInputClass}
                                            required
                                        />
                                    </Field>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <Field
                                            label="Biaya administrasi (opsional)"
                                            error={tarik.errors.adm}
                                        >
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={tarik.data.adm}
                                                onChange={(e) =>
                                                    tarik.setData(
                                                        'adm',
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="0"
                                                className={fieldInputClass}
                                            />
                                        </Field>
                                        <Field
                                            label="No. kuitansi (opsional)"
                                            error={tarik.errors.kuitansi}
                                        >
                                            <input
                                                type="text"
                                                maxLength={20}
                                                value={tarik.data.kuitansi}
                                                onChange={(e) =>
                                                    tarik.setData(
                                                        'kuitansi',
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="Kosongkan jika tidak ada"
                                                className={inputClass}
                                            />
                                        </Field>
                                    </div>
                                    <div className="flex flex-wrap gap-1.5">
                                        {[10000, 50000].map((value) => (
                                            <button
                                                key={value}
                                                type="button"
                                                onClick={() =>
                                                    tarik.setData(
                                                        'nominal',
                                                        String(value),
                                                    )
                                                }
                                                className={quickAmountClass}
                                            >
                                                {formatCompactRupiah(value)}
                                            </button>
                                        ))}
                                        <button
                                            type="button"
                                            onClick={() =>
                                                tarik.setData(
                                                    'nominal',
                                                    String(saldoTersedia),
                                                )
                                            }
                                            disabled={saldoTersedia <= 0}
                                            className={quickAmountClass}
                                        >
                                            Maks (
                                            {formatCompactRupiah(saldoTersedia)}
                                            )
                                        </button>
                                    </div>
                                    {tarikBelowMin && (
                                        <div
                                            role="alert"
                                            className="flex items-start gap-1.5 text-xs text-rose-600 dark:text-rose-400"
                                        >
                                            <AlertCircle className="mt-0.5 h-3.5 w-3.5 shrink-0" />
                                            <span>
                                                {saldoMinimum > 0
                                                    ? `Penarikan melebihi batas saldo minimum (${rupiah(saldoMinimum)}).`
                                                    : 'Saldo tidak mencukupi.'}
                                            </span>
                                        </div>
                                    )}
                                    <button
                                        type="submit"
                                        className={cn(
                                            actionRose,
                                            'h-10 w-full',
                                        )}
                                        disabled={
                                            tarik.processing ||
                                            !(Number(tarik.data.nominal) > 0) ||
                                            tarikBelowMin
                                        }
                                    >
                                        Tarik Tunai
                                    </button>
                                </form>
                            </DialogContent>
                        </Dialog>

                        <Dialog
                            open={transaksiOpen === 'transfer'}
                            onOpenChange={(open) =>
                                setTransaksiOpen(open ? 'transfer' : null)
                            }
                        >
                            <DialogContent className="max-h-[90vh] overflow-y-auto rounded-2xl sm:max-w-md">
                                <DialogHeader className="pr-8">
                                    <div className="flex items-center gap-2.5">
                                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-cyan-500/10 text-cyan-600 ring-1 ring-cyan-500/20 dark:text-cyan-400">
                                            <Send className="h-4 w-4" />
                                        </div>
                                        <div>
                                            <DialogTitle className="text-base font-semibold">
                                                Transfer OB ke Rekening Lain
                                            </DialogTitle>
                                            <DialogDescription>
                                                Rekening {tabung.no_rekening} ·
                                                Pemindahbukuan antar rekening
                                            </DialogDescription>
                                        </div>
                                    </div>
                                </DialogHeader>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        const nominal =
                                            Number(transfer.data.nominal) || 0;
                                        const adm =
                                            Number(transfer.data.adm) || 0;

                                        requestConfirmation(
                                            `Konfirmasi transfer ${rupiah(nominal)} dari ${tabung.no_rekening} ke ${transfer.data.ke_rekening}${adm > 0 ? ` (admin ${rupiah(adm)})` : ''}?`,
                                            'Transfer',
                                            () => {
                                                transfer.post(
                                                    '/tabungan/transfer',
                                                    {
                                                        preserveScroll: true,
                                                        onSuccess: () => {
                                                            transfer.reset(
                                                                'ke_rekening',
                                                                'nominal',
                                                                'adm',
                                                                'kuitansi_keluar',
                                                                'kuitansi_masuk',
                                                            );
                                                            transfer.setData(
                                                                'request_id',
                                                                newRequestId(),
                                                            );
                                                            setDestinationSelected(
                                                                null,
                                                            );
                                                            setDestinationInput(
                                                                '',
                                                            );
                                                            setDestinationSearch(
                                                                '',
                                                            );
                                                            setDestinationOptions(
                                                                [],
                                                            );
                                                            setDestinationError(
                                                                null,
                                                            );
                                                            setDestinationLoading(
                                                                false,
                                                            );
                                                            setDestinationOpen(
                                                                false,
                                                            );
                                                            setTransaksiOpen(
                                                                null,
                                                            );
                                                        },
                                                    },
                                                );
                                            },
                                        );
                                    }}
                                    className="space-y-4"
                                >
                                    <FormError error={transferError} />
                                    <div className="flex flex-col gap-1.5">
                                        <label
                                            htmlFor="transfer-ke-rekening"
                                            className="text-sm font-medium"
                                        >
                                            Rekening tujuan
                                        </label>
                                        <Combobox
                                            items={destinationItems}
                                            value={destinationSelected}
                                            onValueChange={(value) => {
                                                const selected =
                                                    value &&
                                                    !Array.isArray(value)
                                                        ? value
                                                        : null;

                                                setDestinationSelected(
                                                    selected,
                                                );
                                                transfer.setData(
                                                    'ke_rekening',
                                                    selected?.no_rekening ?? '',
                                                );

                                                if (selected) {
                                                    setDestinationOpen(false);
                                                }
                                            }}
                                            inputValue={destinationInput}
                                            onInputValueChange={(
                                                nextValue,
                                                { reason },
                                            ) => {
                                                setDestinationInput(nextValue);

                                                if (reason === 'item-press') {
                                                    setDestinationSearch('');
                                                    return;
                                                }

                                                if (destinationSelected) {
                                                    setDestinationSelected(
                                                        null,
                                                    );
                                                    transfer.setData(
                                                        'ke_rekening',
                                                        '',
                                                    );
                                                }

                                                setDestinationSearch(nextValue);
                                                setDestinationOpen(
                                                    nextValue.trim().length >=
                                                        3,
                                                );
                                            }}
                                            open={
                                                destinationOpen &&
                                                destinationInput.trim()
                                                    .length >= 3
                                            }
                                            onOpenChange={setDestinationOpen}
                                            filter={null}
                                            itemToStringLabel={(item) =>
                                                `${item.no_rekening} — ${item.nama_nasabah}`
                                            }
                                            isItemEqualToValue={(item, value) =>
                                                item.no_rekening ===
                                                value.no_rekening
                                            }
                                        >
                                            <ComboboxInput
                                                id="transfer-ke-rekening"
                                                placeholder="Ketik no. rekening atau nama (min. 3 karakter)"
                                                className="h-10 w-full rounded-lg"
                                                showClear
                                                aria-invalid={
                                                    transfer.errors.ke_rekening
                                                        ? true
                                                        : undefined
                                                }
                                                aria-describedby="transfer-ke-rekening-help"
                                                aria-busy={
                                                    destinationLoading ||
                                                    undefined
                                                }
                                            />
                                            <ComboboxContent>
                                                <ComboboxEmpty>
                                                    {destinationEmptyMessage}
                                                </ComboboxEmpty>
                                                <ComboboxList>
                                                    {(item) => (
                                                        <ComboboxItem
                                                            key={
                                                                item.no_rekening
                                                            }
                                                            value={item}
                                                        >
                                                            <div className="flex min-w-0 flex-col gap-0.5">
                                                                <span className="font-medium">
                                                                    {
                                                                        item.nama_nasabah
                                                                    }
                                                                </span>
                                                                <span className="font-mono text-xs text-muted-foreground">
                                                                    {
                                                                        item.no_rekening
                                                                    }{' '}
                                                                    ·{' '}
                                                                    {
                                                                        item.nasabah_id
                                                                    }
                                                                </span>
                                                            </div>
                                                        </ComboboxItem>
                                                    )}
                                                </ComboboxList>
                                            </ComboboxContent>
                                        </Combobox>
                                        {transfer.errors.ke_rekening ? (
                                            <p
                                                id="transfer-ke-rekening-help"
                                                role="alert"
                                                className="text-xs text-red-600 dark:text-red-400"
                                            >
                                                {transfer.errors.ke_rekening}
                                            </p>
                                        ) : destinationError ? (
                                            <p
                                                id="transfer-ke-rekening-help"
                                                role="alert"
                                                className="text-xs text-red-600 dark:text-red-400"
                                            >
                                                {destinationError}
                                            </p>
                                        ) : (
                                            <p
                                                id="transfer-ke-rekening-help"
                                                className="text-xs text-muted-foreground"
                                            >
                                                Ketik minimal 3 karakter untuk
                                                mencari berdasarkan no. rekening
                                                atau nama nasabah.
                                            </p>
                                        )}
                                    </div>
                                    <Field
                                        label="Nominal transfer"
                                        error={transfer.errors.nominal}
                                    >
                                        <input
                                            type="number"
                                            min="0.01"
                                            step="0.01"
                                            value={transfer.data.nominal}
                                            onChange={(e) =>
                                                transfer.setData(
                                                    'nominal',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="0"
                                            className={fieldInputClass}
                                            required
                                        />
                                    </Field>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <Field
                                            label="Biaya administrasi (opsional)"
                                            error={transfer.errors.adm}
                                        >
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={transfer.data.adm}
                                                onChange={(e) =>
                                                    transfer.setData(
                                                        'adm',
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="0"
                                                className={fieldInputClass}
                                            />
                                        </Field>
                                        <Field
                                            label="No. kuitansi keluar (opsional)"
                                            error={
                                                transfer.errors.kuitansi_keluar
                                            }
                                        >
                                            <input
                                                type="text"
                                                maxLength={20}
                                                value={
                                                    transfer.data
                                                        .kuitansi_keluar
                                                }
                                                onChange={(e) =>
                                                    transfer.setData(
                                                        'kuitansi_keluar',
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="Kosongkan jika tidak ada"
                                                className={inputClass}
                                            />
                                        </Field>
                                        <Field
                                            label="No. kuitansi masuk (opsional)"
                                            error={
                                                transfer.errors.kuitansi_masuk
                                            }
                                        >
                                            <input
                                                type="text"
                                                maxLength={20}
                                                value={
                                                    transfer.data.kuitansi_masuk
                                                }
                                                onChange={(e) =>
                                                    transfer.setData(
                                                        'kuitansi_masuk',
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="Kosongkan jika tidak ada"
                                                className={inputClass}
                                            />
                                        </Field>
                                    </div>
                                    {transferBelowMin && (
                                        <div
                                            role="alert"
                                            className="flex items-start gap-1.5 text-xs text-rose-600 dark:text-rose-400"
                                        >
                                            <AlertCircle className="mt-0.5 h-3.5 w-3.5 shrink-0" />
                                            <span>
                                                {saldoMinimum > 0
                                                    ? `Saldo tidak mencukupi (min. ${rupiah(saldoMinimum)}).`
                                                    : 'Saldo tidak mencukupi.'}
                                            </span>
                                        </div>
                                    )}
                                    <button
                                        type="submit"
                                        className={cn(
                                            actionCyan,
                                            'h-10 w-full',
                                        )}
                                        disabled={
                                            transfer.processing ||
                                            !(
                                                Number(transfer.data.nominal) >
                                                0
                                            ) ||
                                            !transfer.data.ke_rekening.trim() ||
                                            transferBelowMin
                                        }
                                    >
                                        Transfer OB
                                    </button>
                                </form>
                            </DialogContent>
                        </Dialog>
                    </>
                )}

                <section
                    aria-label="Mutasi rekening"
                    className="overflow-hidden rounded-2xl border bg-card shadow-xs"
                >
                    <div className="flex flex-col gap-4 border-b p-5 xl:flex-row xl:items-center xl:justify-between">
                        <div className="flex items-center gap-2.5">
                            <h2 className="text-base font-semibold">
                                Mutasi Rekening
                            </h2>
                            <span className="inline-flex items-center rounded-full bg-secondary px-2.5 py-0.5 text-xs font-medium text-secondary-foreground tabular-nums">
                                {mutasi.total.toLocaleString('id-ID')}
                            </span>
                        </div>

                        <div className="flex flex-wrap items-center gap-2.5">
                            <form
                                method="get"
                                action={`/tabungan/${tabung.no_rekening}`}
                                className="flex items-center gap-2 rounded-lg border bg-background px-2.5 py-1 shadow-xs"
                            >
                                <input
                                    type="date"
                                    name="dari"
                                    aria-label="Filter mutasi dari"
                                    defaultValue={filters?.dari ?? ''}
                                    className="min-w-0 bg-transparent text-xs text-foreground outline-none dark:[color-scheme:dark]"
                                />
                                <span className="text-xs text-muted-foreground">
                                    —
                                </span>
                                <input
                                    type="date"
                                    name="sampai"
                                    aria-label="Filter mutasi sampai"
                                    defaultValue={filters?.sampai ?? ''}
                                    className="min-w-0 bg-transparent text-xs text-foreground outline-none dark:[color-scheme:dark]"
                                />
                                <button
                                    type="submit"
                                    className="rounded-md border px-2 py-0.5 text-xs font-medium text-foreground transition-colors hover:bg-accent"
                                >
                                    Filter
                                </button>
                            </form>
                            <div className="flex items-center gap-2 rounded-lg border bg-background px-2.5 py-1 shadow-xs">
                                <input
                                    type="date"
                                    aria-label="Dari"
                                    value={koranAwal}
                                    onChange={(e) =>
                                        setKoranAwal(e.target.value)
                                    }
                                    className="min-w-0 bg-transparent text-xs text-foreground outline-none dark:[color-scheme:dark]"
                                />
                                <span className="text-xs text-muted-foreground">
                                    —
                                </span>
                                <input
                                    type="date"
                                    aria-label="Sampai"
                                    value={koranAkhir}
                                    onChange={(e) =>
                                        setKoranAkhir(e.target.value)
                                    }
                                    className="min-w-0 bg-transparent text-xs text-foreground outline-none dark:[color-scheme:dark]"
                                />
                            </div>
                            <button
                                type="button"
                                onClick={bukaKoran}
                                disabled={!koranValid}
                                title={
                                    koranValid
                                        ? 'Cetak mutasi rekening (PDF)'
                                        : 'Tanggal awal melebihi tanggal akhir'
                                }
                                className={cn(
                                    'inline-flex items-center gap-1.5 rounded-lg border bg-background px-3 py-1.5 text-xs font-medium text-foreground shadow-xs transition-colors hover:bg-accent disabled:cursor-not-allowed disabled:opacity-50',
                                    focusRing,
                                )}
                            >
                                <Printer className="h-3.5 w-3.5 text-muted-foreground" />
                                Cetak Koran
                            </button>
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full border-collapse text-left">
                            <thead>
                                <tr className="border-b bg-muted/40 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                                    <th scope="col" className="w-12 px-4 py-3">
                                        No
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 whitespace-nowrap"
                                    >
                                        Tanggal
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 whitespace-nowrap"
                                    >
                                        Jam
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 whitespace-nowrap"
                                    >
                                        Jenis Transaksi
                                    </th>
                                    <th
                                        scope="col"
                                        className="min-w-[260px] px-4 py-3"
                                    >
                                        Keterangan
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 whitespace-nowrap"
                                    >
                                        Kuitansi
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right whitespace-nowrap"
                                    >
                                        Debit
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right whitespace-nowrap"
                                    >
                                        Kredit
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right whitespace-nowrap"
                                    >
                                        Saldo
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border/60 text-sm">
                                {mutasi.data.map((m, i) => {
                                    const jenis = getJenisTransaksi(
                                        m.kode_trans,
                                    );
                                    const JenisIcon = jenis.icon;

                                    return (
                                        <tr
                                            key={m.tabtrans_id}
                                            className="transition-colors hover:bg-muted/30"
                                        >
                                            <td className="px-4 py-3.5 text-xs text-muted-foreground tabular-nums">
                                                {mutasi.total -
                                                    (mutasi.from ?? 1) +
                                                    1 -
                                                    i}
                                            </td>
                                            <td className="px-4 py-3.5 text-xs whitespace-nowrap text-foreground/80 tabular-nums">
                                                {tanggal(m.tgl_trans)}
                                            </td>
                                            <td className="px-4 py-3.5 font-mono text-xs whitespace-nowrap text-muted-foreground tabular-nums">
                                                {m.jam?.slice(0, 8) ?? '-'}
                                            </td>
                                            <td className="px-4 py-3.5">
                                                <span
                                                    className={cn(
                                                        'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset',
                                                        jenis.className,
                                                    )}
                                                >
                                                    <JenisIcon className="h-3 w-3" />
                                                    {KODE_TAB[m.kode_trans] ??
                                                        `Kode ${m.kode_trans}`}
                                                </span>
                                            </td>
                                            <td className="max-w-[340px] px-4 py-3.5 text-xs leading-relaxed text-foreground/80">
                                                {m.keterangan ?? '-'}
                                                {m.no_rekening_vs ? (
                                                    <span className="text-muted-foreground">
                                                        {' '}
                                                        → {m.no_rekening_vs}
                                                    </span>
                                                ) : null}
                                            </td>
                                            <td className="px-4 py-3.5">
                                                <Link
                                                    href={`/kuitansi/tab/${m.tabtrans_id}`}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex items-center rounded-md bg-emerald-500/10 px-2 py-0.5 font-mono text-xs font-medium text-emerald-700 ring-1 ring-emerald-500/20 transition-colors ring-inset hover:bg-emerald-500/20 dark:text-emerald-400"
                                                >
                                                    {m.kuitansi || 'cetak'}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3.5 text-right font-mono text-xs whitespace-nowrap tabular-nums">
                                                {Number(m.debit) > 0 ? (
                                                    <span className="font-medium text-rose-600 dark:text-rose-400">
                                                        {rupiah(m.debit)}
                                                    </span>
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3.5 text-right font-mono text-xs whitespace-nowrap tabular-nums">
                                                {Number(m.kredit) > 0 ? (
                                                    <span className="font-medium text-emerald-600 dark:text-emerald-400">
                                                        {rupiah(m.kredit)}
                                                    </span>
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3.5 text-right font-mono text-xs font-semibold whitespace-nowrap tabular-nums">
                                                {rupiah(m.saldo)}
                                            </td>
                                        </tr>
                                    );
                                })}
                                {mutasi.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={9}
                                            className="px-4 py-12 text-center text-sm text-muted-foreground"
                                        >
                                            Belum ada mutasi.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                            <tfoot>
                                <tr className="border-t-2 bg-muted/60 text-xs font-semibold">
                                    <td
                                        colSpan={6}
                                        className="px-4 py-3.5 text-right tracking-wider text-muted-foreground uppercase"
                                    >
                                        TOTAL
                                    </td>
                                    <td className="px-4 py-3.5 text-right font-mono whitespace-nowrap text-rose-600 tabular-nums dark:text-rose-400">
                                        {rupiah(total_debit)}
                                    </td>
                                    <td className="px-4 py-3.5 text-right font-mono whitespace-nowrap text-emerald-600 tabular-nums dark:text-emerald-400">
                                        {rupiah(total_kredit)}
                                    </td>
                                    <td className="px-4 py-3.5 text-right font-mono whitespace-nowrap tabular-nums">
                                        {rupiah(tabung.saldo_akhir)}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                <Pagination paginator={mutasi} />
            </div>
            <ConfirmDialog
                open={pendingConfirmation !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setPendingConfirmation(null);
                    }
                }}
                title="Konfirmasi"
                description={pendingConfirmation?.description}
                confirmLabel={pendingConfirmation?.confirmLabel}
                onConfirm={() => {
                    const pending = pendingConfirmation;
                    setPendingConfirmation(null);
                    pending?.onConfirm();
                }}
            />
        </>
    );
}

TabunganShow.layout = {
    breadcrumbs: [{ title: 'Tabungan', href: '/tabungan' }],
};
