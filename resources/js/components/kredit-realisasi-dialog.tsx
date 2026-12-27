import { useForm } from '@inertiajs/react';
import { ChevronDown, CircleAlert, Search, X } from 'lucide-react';
import { useEffect, useRef, useState, type FormEvent } from 'react';
import { FormError, btnPrimary, inputClass } from '@/components/btm';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

export type NasabahOption = {
    nasabah_id: string;
    nama_nasabah: string;
    alamat: string | null;
};

export type IntegrasiOption = {
    kode_integrasi: string;
    deskripsi_integrasi: string;
    type_kredit_default: string;
};

const controlClass = cn(
    inputClass,
    'h-auto rounded-lg bg-background px-3 py-2 placeholder:text-muted-foreground/60 aria-invalid:border-destructive',
);

function formatRupiah(value: number): string {
    return 'Rp ' + Math.round(value || 0).toLocaleString('id-ID');
}

function FieldErrorLine({ message }: { message: string }) {
    return (
        <p
            role="alert"
            className="mt-1 flex items-start gap-1 text-[11px] text-red-600 dark:text-red-400"
        >
            <CircleAlert className="mt-0.5 size-3.5 shrink-0" />
            <span>{message}</span>
        </p>
    );
}

export default function KreditRealisasiDialog({
    open,
    onOpenChange,
    initialCustomers,
    integrasi,
    selected,
    initialSearch,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    initialCustomers: NasabahOption[];
    integrasi: IntegrasiOption[];
    selected: NasabahOption | null;
    initialSearch: string;
}) {
    const [selectedCustomer, setSelectedCustomer] =
        useState<NasabahOption | null>(selected);
    const [query, setQuery] = useState(initialSearch ?? '');
    const [customers, setCustomers] =
        useState<NasabahOption[]>(initialCustomers);
    const [loading, setLoading] = useState(false);
    const [customerError, setCustomerError] = useState<string | null>(null);
    const [clientErrors, setClientErrors] = useState<{
        plafon?: string;
        tenor?: string;
    }>({});
    const searchInputRef = useRef<HTMLInputElement>(null);

    const form = useForm({
        nasabah_id: selected?.nasabah_id ?? '',
        kode_integrasi: integrasi[0]?.kode_integrasi ?? '001',
        jml_pinjaman: '',
        jml_angsuran: '100',
        jml_mark_up: '',
    });
    const errors = form.errors as Record<string, string>;

    useEffect(() => {
        if (!open || selectedCustomer) {
            return;
        }

        const trimmed = query.trim();

        if (trimmed === '') {
            setCustomers(initialCustomers);
            setLoading(false);
            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setLoading(true);

            fetch(`/kredit/nasabah?q=${encodeURIComponent(trimmed)}`, {
                signal: controller.signal,
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
                .then((response) =>
                    response.ok ? response.json() : Promise.reject(new Error()),
                )
                .then((payload: { data?: NasabahOption[] }) => {
                    if (!controller.signal.aborted) {
                        setCustomers(payload.data ?? []);
                    }
                })
                .catch(() => {
                    if (!controller.signal.aborted) {
                        setCustomers([]);
                    }
                })
                .finally(() => {
                    if (!controller.signal.aborted) {
                        setLoading(false);
                    }
                });
        }, 250);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [open, query, selectedCustomer, initialCustomers]);

    const plafonDigits = form.data.jml_pinjaman.replace(/\D/g, '');
    const plafonValue = Number(plafonDigits) || 0;
    const tenorValue = Math.max(1, parseInt(form.data.jml_angsuran, 10) || 1);
    const markupDigits = form.data.jml_mark_up.replace(/\D/g, '');
    const totalMargin = Number(markupDigits) || 0;
    const totalKewajiban = plafonValue + totalMargin;
    const daily = totalKewajiban / tenorValue;
    const pokokDaily = plafonValue / tenorValue;
    const marginDaily = totalMargin / tenorValue;

    const initials = selectedCustomer
        ? selectedCustomer.nama_nasabah
              .split(/\s+/)
              .slice(0, 2)
              .map((word) => word[0])
              .join('')
              .toUpperCase()
        : '';

    const selectCustomer = (customer: NasabahOption) => {
        setSelectedCustomer(customer);
        setCustomerError(null);
        setQuery('');
        form.setData('nasabah_id', customer.nasabah_id);
        form.clearErrors('nasabah_id');
    };

    const clearSelectedCustomer = () => {
        setSelectedCustomer(null);
        setQuery('');
        setCustomers(initialCustomers);
        form.setData('nasabah_id', '');
        requestAnimationFrame(() => searchInputRef.current?.focus());
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        const nextErrors: { plafon?: string; tenor?: string } = {};
        let valid = true;

        if (!selectedCustomer) {
            setCustomerError('Silakan pilih nasabah terlebih dahulu.');
            valid = false;
        } else {
            setCustomerError(null);
        }

        if (plafonValue <= 0) {
            nextErrors.plafon = 'Plafon harus lebih dari 0.';
            valid = false;
        }

        if ((parseInt(form.data.jml_angsuran, 10) || 0) <= 0) {
            nextErrors.tenor = 'Jumlah angsuran minimal 1 hari.';
            valid = false;
        }

        setClientErrors(nextErrors);

        if (!valid) {
            return;
        }

        form.post('/kredit', {
            preserveScroll: true,
        });
    };

    const plafonError = clientErrors.plafon ?? errors.jml_pinjaman;
    const tenorError = clientErrors.tenor ?? errors.jml_angsuran;
    const nasabahError = customerError ?? errors.nasabah_id;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                showCloseButton={false}
                className="flex max-h-[92vh] w-full flex-col gap-0 overflow-hidden rounded-2xl border border-border bg-card p-0 shadow-2xl sm:max-w-2xl"
            >
                <div className="flex shrink-0 items-start justify-between gap-4 border-b border-border px-5 py-4 sm:px-6">
                    <div>
                        <DialogTitle className="text-base font-semibold tracking-tight sm:text-lg">
                            Ajukan Pembiayaan (100 Hari)
                        </DialogTitle>
                        <DialogDescription className="mt-0.5 text-xs text-muted-foreground">
                            Pilih nasabah dan lengkapi rincian pembiayaan. Draft
                            harus diverifikasi sebelum direalisasikan.
                        </DialogDescription>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup modal"
                        onClick={() => onOpenChange(false)}
                        className="rounded-lg p-1.5 text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/50 focus-visible:outline-none"
                    >
                        <X className="size-5" />
                    </button>
                </div>

                <form
                    onSubmit={submit}
                    className="flex min-h-0 flex-1 flex-col"
                    noValidate
                >
                    <div className="custom-scrollbar flex-1 space-y-5 overflow-y-auto p-5 sm:p-6">
                        <FormError error={errors.btm} />

                        <div>
                            <div className="mb-2 flex items-center justify-between gap-2">
                                <span className="text-xs font-semibold tracking-wider text-primary uppercase">
                                    1. Data Nasabah
                                </span>
                                {selectedCustomer ? (
                                    <button
                                        type="button"
                                        onClick={clearSelectedCustomer}
                                        className="text-xs font-medium text-primary underline-offset-4 transition-colors hover:underline"
                                    >
                                        Ganti Nasabah
                                    </button>
                                ) : null}
                            </div>

                            {selectedCustomer ? (
                                <div className="flex items-center justify-between gap-3 rounded-xl border border-primary/30 bg-primary/[0.08] p-3.5">
                                    <div className="flex min-w-0 items-center gap-3">
                                        <div className="flex size-9 shrink-0 items-center justify-center rounded-full border border-primary/30 bg-primary/20 text-xs font-semibold text-primary">
                                            {initials}
                                        </div>
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="rounded border border-border bg-background px-2 py-0.5 text-[11px] font-semibold text-primary tabular-nums">
                                                    {
                                                        selectedCustomer.nasabah_id
                                                    }
                                                </span>
                                                <span className="truncate text-sm font-semibold text-foreground">
                                                    {
                                                        selectedCustomer.nama_nasabah
                                                    }
                                                </span>
                                            </div>
                                            <p className="mt-0.5 truncate text-xs text-muted-foreground">
                                                {selectedCustomer.alamat ?? '-'}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            ) : (
                                <>
                                    <div className="relative">
                                        <Search className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground/70" />
                                        <input
                                            ref={searchInputRef}
                                            type="text"
                                            autoComplete="off"
                                            value={query}
                                            onChange={(event) =>
                                                setQuery(event.target.value)
                                            }
                                            aria-label="Cari nasabah"
                                            placeholder="Cari ID, nama, atau alamat nasabah..."
                                            className={cn(
                                                controlClass,
                                                'bg-background pr-4 pl-10',
                                            )}
                                        />
                                    </div>
                                    <div className="custom-scrollbar mt-2 max-h-44 divide-y divide-border/80 overflow-y-auto rounded-xl border border-border bg-muted/40">
                                        {loading ? (
                                            <div className="px-4 py-3 text-center text-xs text-muted-foreground">
                                                Mencari nasabah…
                                            </div>
                                        ) : customers.length === 0 ? (
                                            <div className="px-4 py-3 text-center text-xs text-muted-foreground">
                                                Nasabah tidak ditemukan.
                                            </div>
                                        ) : (
                                            customers.map((customer) => (
                                                <button
                                                    key={customer.nasabah_id}
                                                    type="button"
                                                    onClick={() =>
                                                        selectCustomer(customer)
                                                    }
                                                    className="group flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left transition-colors hover:bg-card"
                                                >
                                                    <div className="min-w-0">
                                                        <div className="flex items-center gap-2">
                                                            <span className="text-xs font-semibold text-primary tabular-nums">
                                                                {
                                                                    customer.nasabah_id
                                                                }
                                                            </span>
                                                            <span className="truncate text-sm font-medium text-foreground">
                                                                {
                                                                    customer.nama_nasabah
                                                                }
                                                            </span>
                                                        </div>
                                                        <p className="mt-0.5 truncate text-xs text-muted-foreground">
                                                            {customer.alamat ??
                                                                '-'}
                                                        </p>
                                                    </div>
                                                    <span className="shrink-0 text-xs font-medium text-primary group-hover:underline">
                                                        Pilih
                                                    </span>
                                                </button>
                                            ))
                                        )}
                                    </div>
                                    {nasabahError ? (
                                        <FieldErrorLine
                                            message={nasabahError}
                                        />
                                    ) : null}
                                </>
                            )}
                        </div>

                        <div className="h-px bg-border" />

                        <div className="space-y-4">
                            <span className="block text-xs font-semibold tracking-wider text-primary uppercase">
                                2. Rincian Pembiayaan
                            </span>

                            <div>
                                <label
                                    htmlFor="realisasi-akad"
                                    className="mb-1.5 block text-xs font-medium text-foreground"
                                >
                                    Akad / integrasi
                                </label>
                                <div className="relative">
                                    <select
                                        id="realisasi-akad"
                                        value={form.data.kode_integrasi}
                                        onChange={(event) => {
                                            form.setData(
                                                'kode_integrasi',
                                                event.target.value,
                                            );
                                            form.clearErrors('kode_integrasi');
                                        }}
                                        aria-invalid={Boolean(
                                            errors.kode_integrasi,
                                        )}
                                        className={cn(
                                            controlClass,
                                            'appearance-none pr-9',
                                        )}
                                    >
                                        {integrasi.map((item) => (
                                            <option
                                                key={item.kode_integrasi}
                                                value={item.kode_integrasi}
                                            >
                                                {item.kode_integrasi} —{' '}
                                                {item.deskripsi_integrasi} (type{' '}
                                                {item.type_kredit_default})
                                            </option>
                                        ))}
                                    </select>
                                    <ChevronDown className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                </div>
                                {errors.kode_integrasi ? (
                                    <FieldErrorLine
                                        message={errors.kode_integrasi}
                                    />
                                ) : null}
                            </div>

                            <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                                <div>
                                    <label
                                        htmlFor="realisasi-plafon"
                                        className="mb-1.5 block text-xs font-medium text-foreground"
                                    >
                                        Jumlah pinjaman (plafon){' '}
                                        <span className="text-primary">*</span>
                                    </label>
                                    <div className="relative">
                                        <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-xs text-muted-foreground">
                                            Rp
                                        </span>
                                        <input
                                            id="realisasi-plafon"
                                            type="text"
                                            inputMode="numeric"
                                            value={
                                                plafonValue > 0
                                                    ? plafonValue.toLocaleString(
                                                          'id-ID',
                                                      )
                                                    : ''
                                            }
                                            onChange={(event) => {
                                                const digits =
                                                    event.target.value
                                                        .replace(/\D/g, '')
                                                        .replace(
                                                            /^0+(?=\d)/,
                                                            '',
                                                        )
                                                        .slice(0, 15);
                                                form.setData(
                                                    'jml_pinjaman',
                                                    digits,
                                                );
                                                form.clearErrors(
                                                    'jml_pinjaman',
                                                );
                                                setClientErrors((previous) => ({
                                                    ...previous,
                                                    plafon: undefined,
                                                }));
                                            }}
                                            aria-invalid={Boolean(plafonError)}
                                            placeholder="0"
                                            className={cn(
                                                controlClass,
                                                'pl-9 tabular-nums',
                                            )}
                                        />
                                    </div>
                                    {plafonError ? (
                                        <FieldErrorLine message={plafonError} />
                                    ) : null}
                                </div>

                                <div>
                                    <label
                                        htmlFor="realisasi-tenor"
                                        className="mb-1.5 block text-xs font-medium text-foreground"
                                    >
                                        Jumlah angsuran (hari){' '}
                                        <span className="text-primary">*</span>
                                    </label>
                                    <input
                                        id="realisasi-tenor"
                                        type="number"
                                        min={1}
                                        max={1000}
                                        value={form.data.jml_angsuran}
                                        onChange={(event) => {
                                            form.setData(
                                                'jml_angsuran',
                                                event.target.value,
                                            );
                                            form.clearErrors('jml_angsuran');
                                            setClientErrors((previous) => ({
                                                ...previous,
                                                tenor: undefined,
                                            }));
                                        }}
                                        aria-invalid={Boolean(tenorError)}
                                        className={cn(
                                            controlClass,
                                            'tabular-nums',
                                        )}
                                    />
                                    {tenorError ? (
                                        <FieldErrorLine message={tenorError} />
                                    ) : null}
                                </div>

                                <div>
                                    <label
                                        htmlFor="realisasi-markup"
                                        className="mb-1.5 block text-xs font-medium text-foreground"
                                    >
                                        Margin / Mark-up (Rp)
                                    </label>
                                    <div className="relative">
                                        <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-xs text-muted-foreground">
                                            Rp
                                        </span>
                                        <input
                                            id="realisasi-markup"
                                            type="text"
                                            inputMode="numeric"
                                            value={
                                                totalMargin > 0
                                                    ? totalMargin.toLocaleString(
                                                          'id-ID',
                                                      )
                                                    : ''
                                            }
                                            onChange={(event) => {
                                                const digits =
                                                    event.target.value
                                                        .replace(/\D/g, '')
                                                        .replace(
                                                            /^0+(?=\d)/,
                                                            '',
                                                        )
                                                        .slice(0, 15);
                                                form.setData(
                                                    'jml_mark_up',
                                                    digits,
                                                );
                                                form.clearErrors('jml_mark_up');
                                            }}
                                            aria-invalid={Boolean(
                                                errors.jml_mark_up,
                                            )}
                                            placeholder="0"
                                            className={cn(
                                                controlClass,
                                                'pl-9 tabular-nums',
                                            )}
                                        />
                                    </div>
                                    {errors.jml_mark_up ? (
                                        <FieldErrorLine
                                            message={errors.jml_mark_up}
                                        />
                                    ) : null}
                                </div>
                            </div>

                            <div className="pt-1">
                                <div className="mb-2 flex items-center justify-between gap-2">
                                    <span className="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                                        Simulasi Angsuran
                                    </span>
                                    <span className="rounded border border-primary/25 bg-primary/10 px-2 py-0.5 text-[10px] font-medium text-primary">
                                        Flat Mark-up · Harian
                                    </span>
                                </div>
                                <div className="grid grid-cols-2 gap-2 rounded-xl border border-border bg-muted/40 p-3.5 sm:grid-cols-4">
                                    <SimulationItem
                                        label="Pokok"
                                        value={formatRupiah(plafonValue)}
                                    />
                                    <SimulationItem
                                        label="Total Margin"
                                        value={formatRupiah(totalMargin)}
                                    />
                                    <SimulationItem
                                        label="Total Kewajiban"
                                        value={formatRupiah(totalKewajiban)}
                                    />
                                    <div className="sm:border-l sm:border-border sm:pl-3">
                                        <div className="text-[10px] tracking-wider text-primary uppercase">
                                            Angsuran / Hari
                                        </div>
                                        <div className="mt-0.5 text-xs font-bold text-primary tabular-nums sm:text-sm">
                                            {formatRupiah(daily)}
                                        </div>
                                        <div className="mt-0.5 text-[10px] text-muted-foreground tabular-nums">
                                            Pokok {formatRupiah(pokokDaily)} ·
                                            Margin {formatRupiah(marginDaily)}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="flex shrink-0 items-center justify-end gap-2.5 border-t border-border bg-card px-5 py-3.5 sm:px-6">
                        <button
                            type="button"
                            onClick={() => onOpenChange(false)}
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
                                : 'Simpan Draft Pembiayaan'}
                        </button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function SimulationItem({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <div className="text-[10px] tracking-wider text-muted-foreground uppercase">
                {label}
            </div>
            <div className="mt-0.5 text-xs font-semibold text-foreground tabular-nums sm:text-sm">
                {value}
            </div>
        </div>
    );
}
