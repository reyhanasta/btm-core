import { Head, Link, useForm } from '@inertiajs/react';
import { useId, type ComponentType, type ReactNode } from 'react';
import {
    AlertTriangle,
    ArrowLeft,
    Calculator,
    FileText,
    RotateCcw,
    Save,
    User,
    Users,
    Wallet,
} from 'lucide-react';
import { FieldError, Flash, FormError } from '@/components/btm';
import { rupiah } from '@/lib/btm';
import { cn } from '@/lib/utils';

type FeeDefaults = {
    biayaAdm: number;
    biayaProvisiPercent: number;
    biayaMaterai: number;
    feeMaterai: number;
};

type IconType = ComponentType<{ className?: string }>;

// Tanggal hari ini dalam zona waktu lokal (YYYY-MM-DD) untuk nilai awal input date.
const todayIso = () => {
    const now = new Date();
    const mm = String(now.getMonth() + 1).padStart(2, '0');
    const dd = String(now.getDate()).padStart(2, '0');
    return `${now.getFullYear()}-${mm}-${dd}`;
};

// Produk jenis pembiayaan yang tersedia; tambahkan nilai baru di sini bila ada produk lain.
const paymentTypes = ['Murabahah'];

const PLAFON_STEP = 1_000_000;
const PLAFON_MAX = 100_000_000;
const plafonOptions = Array.from(
    { length: PLAFON_MAX / PLAFON_STEP },
    (_, i) => (i + 1) * PLAFON_STEP,
);

// Gaya dasar input tema SPP; variasi (mono, error) ditambahkan via cn() di tiap komponen.
const inputBase =
    'w-full rounded-lg border border-input bg-background px-3.5 py-2.5 text-sm outline-none transition-colors placeholder:text-muted-foreground/60 focus-visible:border-ring focus-visible:ring-1 focus-visible:ring-ring';

// Kartu section dengan ikon dalam kotak, judul, dan subjudul.
function FormSectionCard({
    title,
    subtitle,
    icon: Icon,
    children,
}: {
    title: string;
    subtitle?: string;
    icon: IconType;
    children: ReactNode;
}) {
    return (
        <div className="overflow-hidden rounded-xl border bg-card shadow-sm">
            <div className="flex items-center gap-3 border-b bg-muted/40 px-5 py-3.5">
                <span className="rounded-lg border border-primary/20 bg-primary/10 p-2">
                    <Icon className="h-4 w-4 text-primary" />
                </span>
                <div>
                    <h2 className="text-sm font-semibold tracking-wide">
                        {title}
                    </h2>
                    {subtitle && (
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            {subtitle}
                        </p>
                    )}
                </div>
            </div>
            <div className="p-5">{children}</div>
        </div>
    );
}

// Input teks/tanggal dengan label bertanda wajib; error menandai input merah.
function InputField({
    label,
    required = false,
    type = 'text',
    value,
    onChange,
    placeholder = '',
    helperText = null,
    isMono = false,
    maxLength,
    error,
}: {
    label: string;
    required?: boolean;
    type?: string;
    value: string;
    onChange: (event: React.ChangeEvent<HTMLInputElement>) => void;
    placeholder?: string;
    helperText?: string | null;
    isMono?: boolean;
    maxLength?: number;
    error?: string;
}) {
    const id = useId();
    const errorId = `${id}-error`;
    return (
        <div className="flex flex-col gap-1.5">
            <label
                htmlFor={id}
                className="flex items-center gap-1 text-xs font-medium"
            >
                {label}
                {required && <span className="text-primary">*</span>}
            </label>
            <input
                id={id}
                type={type}
                value={value}
                onChange={onChange}
                placeholder={placeholder}
                maxLength={maxLength}
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? errorId : undefined}
                className={cn(
                    inputBase,
                    isMono && 'font-mono tracking-tight tabular-nums',
                    error && 'border-destructive',
                )}
            />
            {helperText && (
                <span className="text-[11px] text-muted-foreground">
                    {helperText}
                </span>
            )}
            <FieldError error={error} id={errorId} />
        </div>
    );
}

// Input nominal rupiah dengan awalan "Rp", badge status, dan pratinjau format di bawah.
function CurrencyInputField({
    label,
    required = false,
    value,
    onChange,
    badgeText = null,
    error,
}: {
    label: string;
    required?: boolean;
    value: string;
    onChange: (value: string) => void;
    badgeText?: string | null;
    error?: string;
}) {
    const id = useId();
    const errorId = `${id}-error`;
    // Pratinjau nominal di bawah input (Rp 180.000, tanpa desimal).
    const preview =
        'Rp ' +
        Number(value || 0).toLocaleString('id-ID', {
            maximumFractionDigits: 0,
        });
    return (
        <div className="flex flex-col gap-1.5">
            <div className="flex items-center justify-between gap-2">
                <label
                    htmlFor={id}
                    className="flex items-center gap-1 text-xs font-medium"
                >
                    {label}
                    {required && <span className="text-primary">*</span>}
                </label>
                {badgeText && (
                    <span className="rounded border border-primary/20 bg-primary/10 px-1.5 py-0.5 text-[10px] font-medium text-primary">
                        {badgeText}
                    </span>
                )}
            </div>
            <div className="relative flex items-center">
                <span className="pointer-events-none absolute left-3.5 select-none text-xs font-semibold text-muted-foreground">
                    Rp
                </span>
                <input
                    id={id}
                    type="number"
                    min="0"
                    step="any"
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={error ? errorId : undefined}
                    className={cn(
                        inputBase,
                        'pl-9 font-medium tabular-nums',
                        error && 'border-destructive',
                    )}
                />
            </div>
            <span className="text-[11px] text-muted-foreground tabular-nums">
                {preview}
            </span>
            <FieldError error={error} id={errorId} />
        </div>
    );
}

// Baris label + nominal untuk sidebar ringkasan.
function SummaryRow({
    label,
    value,
    isStrong = false,
}: {
    label: string;
    value: string;
    isStrong?: boolean;
}) {
    return (
        <div className="flex items-center justify-between">
            <span className="text-muted-foreground">{label}</span>
            <span
                className={cn(
                    'tabular-nums',
                    isStrong ? 'font-semibold' : 'font-medium',
                )}
            >
                {value}
            </span>
        </div>
    );
}

export default function SppCreate({
    defaultPembuat,
    feeDefaults,
    defaultNoAkad,
    pihakDefaults,
}: {
    defaultPembuat: string;
    feeDefaults: FeeDefaults;
    defaultNoAkad: string;
    pihakDefaults: {
        pemberiBiaya: string;
        dibayarkanOleh: string;
        dibuatOleh: string;
    };
}) {
    // Nilai awal biaya dari Pengaturan Perhitungan; hanya diisi bila > 0.
    const pref = (value: number) => (value > 0 ? String(value) : '');

    const form = useForm({
        // Kolom DB mengikuti skema lama: nama_pihak_1 = debitur (manual),
        // nama_pihak_2 = pemberi biaya. Debitur tidak diberi nilai awal.
        nama_pihak_1: '',
        nama_pihak_2: pihakDefaults.pemberiBiaya,
        nama_pihak_3: pihakDefaults.dibayarkanOleh,
        nama_pihak_4: pihakDefaults.dibuatOleh || defaultPembuat,
        alamat_pihak_1: '',
        ktp_pihak_1: '',
        jaminan: '',
        usaha: '',
        product: '',
        no_akad: defaultNoAkad,
        payment_type: paymentTypes[0],
        tanggal_pencairan: todayIso(),
        plafon: '',
        biaya_profisi: '',
        biaya_adm: pref(feeDefaults.biayaAdm),
        biaya_materai: pref(feeDefaults.biayaMaterai),
        fee_materai: pref(feeDefaults.feeMaterai),
        pendapatan_murabaah: '',
        pembiayaan_murabaah: '',
    });
    const { data, setData, errors, processing } = form;

    const num = (value: string) => Number(value || 0);
    // Persentase provisi dinamis untuk label dan subjudul kartu plafon.
    const provisiPercent = feeDefaults.biayaProvisiPercent;
    const labelProvisi =
        provisiPercent > 0 ? `Biaya Provisi (${provisiPercent}%)` : 'Biaya Provisi';
    const subtitlePlafon =
        provisiPercent > 0
            ? `Pilih plafon untuk menghitung otomatis biaya provisi (${provisiPercent}%) dan pendapatan murabahah (10%).`
            : 'Pilih plafon untuk menghitung otomatis pendapatan murabahah (10%).';

    // Potongan termasuk fee meterai agar total debet dan kredit selalu balance.
    const potonganBiaya =
        num(data.biaya_profisi) +
        num(data.biaya_adm) +
        num(data.biaya_materai) +
        num(data.fee_materai);
    const jumlahDibayarkan = num(data.plafon) - potonganBiaya;
    const totalDebet = num(data.pembiayaan_murabaah);
    const totalKredit =
        num(data.biaya_adm) +
        num(data.biaya_profisi) +
        num(data.biaya_materai) +
        num(data.fee_materai) +
        num(data.pendapatan_murabaah) +
        jumlahDibayarkan;
    const selisih = Math.round((totalDebet - totalKredit) * 100) / 100;

    const plafonId = useId();
    const plafonErrorId = `${plafonId}-error`;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/spp', { preserveScroll: true });
    };

    const setPlafon = (value: string) => {
        const plafon = num(value);
        // Provisi = plafon × persentase, dibulatkan ke 2 desimal.
        const provisi =
            Math.round(plafon * feeDefaults.biayaProvisiPercent) / 100;
        // Pendapatan Murabahah = 10% plafon, Pembiayaan = plafon + pendapatan.
        const pendapatanMurabahah = Math.round(plafon * 10) / 100;
        const pembiayaanMurabahah = plafon + pendapatanMurabahah;
        setData((prev) => ({
            ...prev,
            plafon: value,
            biaya_profisi:
                feeDefaults.biayaProvisiPercent > 0
                    ? String(provisi)
                    : prev.biaya_profisi,
            pendapatan_murabaah: String(pendapatanMurabahah),
            pembiayaan_murabaah: String(pembiayaanMurabahah),
        }));
    };

    // Batal mengembalikan form ke nilai awal dan menghapus error validasi.
    const handleReset = () => {
        form.clearErrors();
        form.reset();
    };

    return (
        <>
            <Head title="Buat SPP" />
            <div className="mx-auto max-w-7xl p-4">
                <Flash />
                <FormError error={(errors as Record<string, string>).btm} />

                {/* 1. Header: tautan kembali + judul + badge + deskripsi */}
                <header className="mb-6 flex flex-col gap-3 border-b pb-6">
                    <Link
                        href="/spp"
                        className="inline-flex w-fit items-center gap-1.5 text-xs font-medium text-muted-foreground transition-colors hover:text-primary"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        <span>Kembali ke daftar</span>
                    </Link>
                    <div>
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                                Buat Surat Perintah Pembayaran
                            </h1>
                            <span className="inline-flex items-center rounded-full border border-primary/30 bg-primary/15 px-2.5 py-0.5 text-xs font-semibold text-primary">
                                {data.payment_type}
                            </span>
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Isi data para pihak, informasi aqad, dan rincian
                            biaya pencairan.
                        </p>
                    </div>
                </header>

                {/* 2. Layout dua kolom: kartu form (8) + ringkasan sticky (4) */}
                <form
                    onSubmit={submit}
                    className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12"
                >
                    {/* Kolom kiri: kartu-kartu form */}
                    <div className="flex flex-col gap-6 lg:col-span-8">
                        <FormSectionCard
                            title="Data Pihak 2 (Debitur)"
                            subtitle="Identitas lengkap debitur, alamat domisili, jenis usaha, dan jaminan."
                            icon={User}
                        >
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <InputField
                                    label="Nama Pihak 2 (Debitur)"
                                    required
                                    value={data.nama_pihak_1}
                                    onChange={(e) =>
                                        setData('nama_pihak_1', e.target.value)
                                    }
                                    placeholder="Nama lengkap debitur"
                                    error={errors.nama_pihak_1}
                                />
                                <InputField
                                    label="No KTP Debitur (Pihak 2)"
                                    required
                                    value={data.ktp_pihak_1}
                                    onChange={(e) =>
                                        setData('ktp_pihak_1', e.target.value)
                                    }
                                    placeholder="16 digit NIK"
                                    isMono
                                    maxLength={16}
                                    error={errors.ktp_pihak_1}
                                />
                                <div className="sm:col-span-2">
                                    <InputField
                                        label="Alamat Debitur (Pihak 2)"
                                        required
                                        value={data.alamat_pihak_1}
                                        onChange={(e) =>
                                            setData(
                                                'alamat_pihak_1',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Alamat lengkap sesuai KTP"
                                        error={errors.alamat_pihak_1}
                                    />
                                </div>
                                <div className="grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-2">
                                    <InputField
                                        label="Jenis Usaha"
                                        value={data.usaha}
                                        onChange={(e) =>
                                            setData('usaha', e.target.value)
                                        }
                                        placeholder="cth: jualan RUJAK BUAH"
                                        error={errors.usaha}
                                    />
                                    <InputField
                                        label="Produk (Barang Dagangan)"
                                        value={data.product}
                                        onChange={(e) =>
                                            setData('product', e.target.value)
                                        }
                                        placeholder="cth: BUAH DLL — muncul di Rincian Pembelian Barang akad"
                                        error={errors.product}
                                    />
                                </div>
                                <InputField
                                    label="Jaminan"
                                    value={data.jaminan}
                                    onChange={(e) =>
                                        setData('jaminan', e.target.value)
                                    }
                                    placeholder="opsional — teks tambahan setelah jaminan bawaan"
                                    error={errors.jaminan}
                                />
                            </div>
                        </FormSectionCard>

                        <FormSectionCard
                            title="Pihak Terkait (Pihak 1, 3 & 4)"
                            subtitle="Pemberi biaya, pejabat pembayar, dan pembuat dokumen SPP."
                            icon={Users}
                        >
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <InputField
                                    label="Nama Pihak 1 (Pemberi Biaya)"
                                    required
                                    value={data.nama_pihak_2}
                                    onChange={(e) =>
                                        setData('nama_pihak_2', e.target.value)
                                    }
                                    placeholder="Nama pemberi biaya"
                                    error={errors.nama_pihak_2}
                                />
                                <InputField
                                    label="Nama Pihak 3 (Dibayarkan Oleh)"
                                    required
                                    value={data.nama_pihak_3}
                                    onChange={(e) =>
                                        setData('nama_pihak_3', e.target.value)
                                    }
                                    placeholder="Nama pembayar / kasir"
                                    error={errors.nama_pihak_3}
                                />
                                <InputField
                                    label="Nama Pihak 4 (Dibuat Oleh)"
                                    required
                                    value={data.nama_pihak_4}
                                    onChange={(e) =>
                                        setData('nama_pihak_4', e.target.value)
                                    }
                                    placeholder="Nama pembuat dokumen"
                                    error={errors.nama_pihak_4}
                                />
                            </div>
                        </FormSectionCard>

                        <FormSectionCard
                            title="Informasi Aqad"
                            subtitle="Nomor perjanjian, jenis pembiayaan, dan jadwal pencairan."
                            icon={FileText}
                        >
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <InputField
                                    label="Nomor Aqad"
                                    required
                                    value={data.no_akad}
                                    onChange={(e) =>
                                        setData('no_akad', e.target.value)
                                    }
                                    placeholder="cth: 1918"
                                    isMono
                                    error={errors.no_akad}
                                />
                                <InputField
                                    label="Jenis Pembiayaan"
                                    required
                                    value={data.payment_type}
                                    onChange={(e) =>
                                        setData(
                                            'payment_type',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="cth: Murabahah"
                                    error={errors.payment_type}
                                />
                                <InputField
                                    label="Tanggal Pencairan"
                                    required
                                    type="date"
                                    value={data.tanggal_pencairan}
                                    onChange={(e) =>
                                        setData(
                                            'tanggal_pencairan',
                                            e.target.value,
                                        )
                                    }
                                    error={errors.tanggal_pencairan}
                                />
                            </div>
                        </FormSectionCard>

                        <FormSectionCard
                            title="Rincian Plafon & Biaya"
                            subtitle={subtitlePlafon}
                            icon={Calculator}
                        >
                            <div className="flex flex-col gap-5">
                                {/* Pilih plafon; biaya provisi dan margin mengikuti otomatis */}
                                <div className="flex flex-col gap-1.5">
                                    <label
                                        htmlFor={plafonId}
                                        className="flex items-center gap-1 text-xs font-medium"
                                    >
                                        Plafon{' '}
                                        <span className="text-primary">*</span>
                                    </label>
                                    <select
                                        id={plafonId}
                                        value={data.plafon}
                                        onChange={(e) =>
                                            setPlafon(e.target.value)
                                        }
                                        aria-invalid={
                                            errors.plafon ? true : undefined
                                        }
                                        aria-describedby={
                                            errors.plafon
                                                ? plafonErrorId
                                                : undefined
                                        }
                                        className={cn(
                                            inputBase,
                                            'cursor-pointer font-semibold tabular-nums',
                                            errors.plafon && 'border-destructive',
                                        )}
                                    >
                                        <option value="">— Pilih Plafon —</option>
                                        {plafonOptions.map((value) => (
                                            <option key={value} value={value}>
                                                Rp{' '}
                                                {value.toLocaleString('id-ID')}
                                            </option>
                                        ))}
                                    </select>
                                    <FieldError
                                        error={errors.plafon}
                                        id={plafonErrorId}
                                    />
                                </div>

                                {/* Biaya & margin; provisi dan murabahah terisi otomatis */}
                                <div className="grid grid-cols-1 gap-4 border-t border-border/60 pt-3 sm:grid-cols-2">
                                    <CurrencyInputField
                                        label={labelProvisi}
                                        required
                                        badgeText={
                                            provisiPercent > 0
                                                ? 'Otomatis'
                                                : null
                                        }
                                        value={data.biaya_profisi}
                                        onChange={(value) =>
                                            setData('biaya_profisi', value)
                                        }
                                        error={errors.biaya_profisi}
                                    />
                                    <CurrencyInputField
                                        label="Biaya Administrasi"
                                        required
                                        value={data.biaya_adm}
                                        onChange={(value) =>
                                            setData('biaya_adm', value)
                                        }
                                        error={errors.biaya_adm}
                                    />
                                    <CurrencyInputField
                                        label="Biaya Meterai"
                                        required
                                        value={data.biaya_materai}
                                        onChange={(value) =>
                                            setData('biaya_materai', value)
                                        }
                                        error={errors.biaya_materai}
                                    />
                                    <CurrencyInputField
                                        label="Fee Meterai"
                                        required
                                        value={data.fee_materai}
                                        onChange={(value) =>
                                            setData('fee_materai', value)
                                        }
                                        error={errors.fee_materai}
                                    />
                                    <CurrencyInputField
                                        label="Pendapatan Murabahah"
                                        required
                                        badgeText="Otomatis"
                                        value={data.pendapatan_murabaah}
                                        onChange={(value) =>
                                            setData(
                                                'pendapatan_murabaah',
                                                value,
                                            )
                                        }
                                        error={errors.pendapatan_murabaah}
                                    />
                                    <CurrencyInputField
                                        label="Pembiayaan Murabahah"
                                        required
                                        badgeText="Otomatis"
                                        value={data.pembiayaan_murabaah}
                                        onChange={(value) =>
                                            setData(
                                                'pembiayaan_murabaah',
                                                value,
                                            )
                                        }
                                        error={errors.pembiayaan_murabaah}
                                    />
                                </div>
                            </div>
                        </FormSectionCard>
                    </div>

                    {/* Kolom kanan: ringkasan pembayaran sticky */}
                    <aside className="flex flex-col gap-4 lg:col-span-4 lg:sticky lg:top-6">
                        <div className="overflow-hidden rounded-xl border bg-card shadow-sm">
                            <div className="flex items-center gap-2.5 border-b bg-muted/40 px-5 py-3.5">
                                <Wallet className="h-4 w-4 text-primary" />
                                <h2 className="text-sm font-semibold tracking-wide">
                                    Ringkasan Pembayaran
                                </h2>
                            </div>

                            <div className="flex flex-col gap-5 p-5">
                                {/* Nilai akhir yang dibayarkan */}
                                <div className="flex flex-col gap-1.5 rounded-xl border border-primary/30 bg-linear-to-br from-primary/15 to-primary/5 p-4">
                                    <span className="text-xs font-semibold text-primary">
                                        Jumlah Dibayarkan
                                    </span>
                                    <span className="text-2xl font-bold tabular-nums tracking-tight text-primary">
                                        {data.plafon
                                            ? rupiah(jumlahDibayarkan)
                                            : '—'}
                                    </span>
                                    <span className="text-[11px] text-primary/70">
                                        Plafon dikurangi Jumlah Potongan
                                    </span>
                                </div>

                                {/* Rincian angka */}
                                <div className="flex flex-col gap-2.5 text-sm">
                                    <SummaryRow
                                        label="Plafon"
                                        value={
                                            data.plafon
                                                ? rupiah(num(data.plafon))
                                                : '—'
                                        }
                                    />
                                    <SummaryRow
                                        label="Jumlah Potongan"
                                        value={
                                            data.plafon
                                                ? rupiah(potonganBiaya)
                                                : '—'
                                        }
                                    />
                                    <div className="my-1.5 border-t" />
                                    <SummaryRow
                                        label="Total Debet"
                                        value={rupiah(totalDebet)}
                                        isStrong
                                    />
                                    <SummaryRow
                                        label="Total Kredit"
                                        value={rupiah(totalKredit)}
                                        isStrong
                                    />
                                </div>

                                {/* Peringatan bila debet ≠ kredit */}
                                {selisih !== 0 && (
                                    <div className="flex items-center justify-between gap-2 rounded-lg border border-amber-500/25 bg-amber-500/10 px-3.5 py-2.5 text-amber-600 dark:text-amber-400">
                                        <div className="flex items-center gap-2 text-xs font-medium">
                                            <AlertTriangle className="h-4 w-4 shrink-0" />
                                            <span>Perhatian Akuntansi</span>
                                        </div>
                                        <span className="text-xs font-bold tabular-nums">
                                            Selisih: {rupiah(Math.abs(selisih))}
                                        </span>
                                    </div>
                                )}

                                {/* Aksi simpan / batal */}
                                <div className="flex flex-col gap-2.5 border-t pt-2 sm:flex-row lg:flex-col">
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90 focus-visible:border-ring focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
                                    >
                                        <Save className="h-4 w-4" />
                                        <span>
                                            {processing
                                                ? 'Menyimpan…'
                                                : 'Simpan SPP'}
                                        </span>
                                    </button>
                                    <button
                                        type="button"
                                        onClick={handleReset}
                                        className="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-input bg-background px-4 py-2.5 text-sm font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:border-ring focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                                    >
                                        <RotateCcw className="h-4 w-4" />
                                        <span>Batal</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </aside>
                </form>
            </div>
        </>
    );
}

SppCreate.layout = {
    breadcrumbs: [
        { title: 'Surat Perintah Pembayaran', href: '/spp' },
        { title: 'Buat', href: '/spp/create' },
    ],
};
