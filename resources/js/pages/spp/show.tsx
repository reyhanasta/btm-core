import { Head, Link, usePage } from "@inertiajs/react";
import { useState } from "react";
import {
    AlertCircle,
    ArrowLeft,
    Banknote,
    Briefcase,
    Calendar,
    Check,
    Copy,
    CreditCard,
    FileDown,
    Files,
    FileText,
    Hash,
    Landmark,
    MapPin,
    Package,
    Printer,
    Receipt,
    Scissors,
    Scale,
    Shield,
    User,
    Users,
    Wallet,
} from "lucide-react";
import { Flash, FormError, btnPrimary, btnSecondary } from "@/components/btm";
import { rupiah, tanggal } from "@/lib/btm";
import { cn } from "@/lib/utils";

type Spp = {
    id: number;
    nama_pihak_1: string;
    nama_pihak_2: string;
    nama_pihak_3: string;
    nama_pihak_4: string;
    alamat_pihak_1: string;
    ktp_pihak_1: string;
    jaminan: string | null;
    usaha: string;
    product: string | null;
    no_akad: string;
    payment_type: string;
    tanggal_pencairan: string | null;
    plafon: string | number;
    biaya_profisi: string | number;
    biaya_adm: string | number;
    biaya_materai: string | number;
    fee_materai: string | number;
    pendapatan_murabaah: string | number;
    pembiayaan_murabaah: string | number;
};

// Row label + value dengan ikon, konsisten untuk semua kartu info.
function InfoRow({
    label,
    value,
    icon: Icon,
    isMono = false,
}: {
    label: string;
    value: React.ReactNode;
    icon: React.ComponentType<{ className?: string }>;
    isMono?: boolean;
}) {
    return (
        <div className="flex flex-col gap-1">
            <span className="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                <Icon className="h-3.5 w-3.5 opacity-70" />
                {label}
            </span>
            <span
                className={cn(
                    "text-sm font-semibold",
                    isMono && "font-mono tracking-tight",
                )}
            >
                {value}
            </span>
        </div>
    );
}

// Baris angka rupiah; isHighlight untuk nilai final, isBold untuk subtotal.
function CurrencyRow({
    label,
    value,
    isBold = false,
    isHighlight = false,
}: {
    label: string;
    value: string;
    isBold?: boolean;
    isHighlight?: boolean;
}) {
    return (
        <div
            className={cn(
                "flex items-center justify-between py-2.5",
                isHighlight &&
                "mt-2 rounded-lg border border-primary/30 bg-primary/10 px-3.5",
            )}
        >
            <span
                className={cn(
                    "text-sm",
                    isHighlight
                        ? "font-semibold text-primary"
                        : isBold
                            ? "font-semibold"
                            : "text-muted-foreground",
                )}
            >
                {label}
            </span>
            <span
                className={cn(
                    "text-right text-sm tabular-nums",
                    isHighlight
                        ? "text-base font-bold text-primary"
                        : isBold
                            ? "font-bold"
                            : "font-medium",
                )}
            >
                {value}
            </span>
        </div>
    );
}

// Kartu section dengan header ikon + judul.
function SectionCard({
    title,
    icon: Icon,
    children,
}: {
    title: string;
    icon: React.ComponentType<{ className?: string }>;
    children: React.ReactNode;
}) {
    return (
        <div className="overflow-hidden rounded-xl border bg-card shadow-sm">
            <div className="flex items-center gap-2.5 border-b bg-muted/40 px-5 py-3.5">
                <Icon className="h-4 w-4 text-primary" />
                <h2 className="text-sm font-semibold tracking-wide">{title}</h2>
            </div>
            <div className="p-5">{children}</div>
        </div>
    );
}

// Kartu ringkasan di strip KPI atas.
function KpiCard({
    label,
    value,
    icon: Icon,
    isFeatured = false,
    isMono = false,
}: {
    label: string;
    value: string;
    icon: React.ComponentType<{ className?: string }>;
    isFeatured?: boolean;
    isMono?: boolean;
}) {
    return (
        <div
            className={cn(
                "flex flex-col justify-between gap-2 rounded-xl border p-4",
                isFeatured
                    ? "border-primary/30 bg-primary/10"
                    : "bg-card shadow-sm",
            )}
        >
            <div className="flex items-center justify-between">
                <span
                    className={cn(
                        "text-xs font-medium",
                        isFeatured && "font-semibold text-primary",
                    )}
                >
                    {label}
                </span>
                <Icon className={cn("h-4 w-4", isFeatured && "text-primary")} />
            </div>
            <div
                className={cn(
                    "text-xl font-bold tracking-tight tabular-nums",
                    isFeatured ? "text-primary" : isMono && "font-mono",
                )}
            >
                {value}
            </div>
        </div>
    );
}

export default function SppShow({ spp }: { spp: Spp }) {
    const errors = usePage().props.errors as Record<string, string>;
    const num = (value: string | number) => Number(value || 0);
    // Potongan termasuk fee meterai agar total debet dan kredit selalu balance.
    const potonganBiaya =
        num(spp.biaya_profisi) +
        num(spp.biaya_adm) +
        num(spp.biaya_materai) +
        num(spp.fee_materai);
    const jumlahDibayarkan = num(spp.plafon) - potonganBiaya;
    const totalDebet = num(spp.pembiayaan_murabaah);
    const totalKredit =
        num(spp.biaya_adm) +
        num(spp.biaya_profisi) +
        num(spp.biaya_materai) +
        num(spp.fee_materai) +
        num(spp.pendapatan_murabaah) +
        jumlahDibayarkan;
    const selisih = Math.round((totalDebet - totalKredit) * 100) / 100;
    const tanggalPencairan = tanggal(spp.tanggal_pencairan?.slice(0, 10));

    const [copiedKtp, setCopiedKtp] = useState(false);
    const [toastMessage, setToastMessage] = useState<string | null>(null);

    const triggerToast = (message: string) => {
        setToastMessage(message);
        window.setTimeout(() => setToastMessage(null), 3000);
    };

    const handleCopyKtp = () => {
        navigator.clipboard
            .writeText(String(spp.ktp_pihak_1))
            .then(() => {
                setCopiedKtp(true);
                triggerToast("No KTP berhasil disalin ke clipboard.");
                window.setTimeout(() => setCopiedKtp(false), 2000);
            })
            .catch(() => triggerToast("Gagal menyalin No KTP."));
    };

    return (
        <>
            <Head title={`SPP ${spp.no_akad}`} />
            <div className="p-4">
                <Flash />
                <FormError error={errors.btm} />

                {/* 1. Header: judul + badge + aksi */}
                <header className="mb-6 flex flex-col justify-between gap-4 border-b pb-6 md:flex-row md:items-center">
                    <div className="flex flex-col gap-2">
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-bold tracking-tight">
                                SPP {spp.no_akad}
                            </h1>
                            <span className="inline-flex items-center rounded-full border border-primary/30 bg-primary/15 px-2.5 py-0.5 text-xs font-semibold text-primary">
                                {spp.payment_type}
                            </span>
                        </div>
                        <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
                            <span className="flex items-center gap-1.5">
                                <Hash className="h-3.5 w-3.5" />
                                Aqad #{spp.id}
                            </span>
                            <span className="hidden sm:inline">•</span>
                            <span className="flex items-center gap-1.5">
                                <Calendar className="h-3.5 w-3.5" />
                                Pencairan:{" "}
                                <span className="font-medium text-foreground">
                                    {tanggalPencairan}
                                </span>
                            </span>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <Link href="/spp" className={cn(btnSecondary, "gap-2")}>
                            <ArrowLeft className="h-4 w-4" />
                            <span>Kembali</span>
                        </Link>
                        <Link
                            href={`/spp/${spp.id}/akad/pdf`}
                            target="_blank"
                            rel="noopener noreferrer"
                            className={cn(btnSecondary, "gap-2")}
                        >
                            <Printer className="h-4 w-4" />
                            <span>Cetak Akad</span>
                        </Link>
                        <Link
                            href={`/spp/${spp.id}/pdf`}
                            target="_blank"
                            rel="noopener noreferrer"
                            className={cn(btnSecondary, "gap-2")}
                        >
                            <FileDown className="h-4 w-4" />
                            <span>Cetak SPP</span>
                        </Link>
                        <Link
                            href={`/spp/${spp.id}/berkas/pdf`}
                            target="_blank"
                            rel="noopener noreferrer"
                            className={cn(btnPrimary, "gap-2")}
                        >
                            <Files className="h-4 w-4" />
                            <span>Cetak Akad & SPP</span>
                        </Link>
                    </div>
                </header>

                {/* 2. Strip ringkasan KPI */}
                <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <KpiCard
                        label="Plafon"
                        value={rupiah(spp.plafon)}
                        icon={Wallet}
                    />
                    <KpiCard
                        label="Jumlah Potongan"
                        value={rupiah(potonganBiaya)}
                        icon={Scissors}
                    />
                    <KpiCard
                        label="Jumlah Dibayarkan"
                        value={rupiah(jumlahDibayarkan)}
                        icon={Banknote}
                        isFeatured
                    />
                    <KpiCard
                        label="Tanggal Pencairan"
                        value={tanggalPencairan}
                        icon={Calendar}
                    />
                </section>

                {/* 3. Konten dua kolom */}
                <div className="grid grid-cols-1 items-start gap-4 lg:grid-cols-12">
                    {/* Kolom kiri */}
                    <div className="flex flex-col gap-4 lg:col-span-7">
                        <SectionCard title="Data Debitur" icon={User}>
                            <div className="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
                                <InfoRow
                                    label="Nama Pihak 1 (Debitur)"
                                    value={spp.nama_pihak_1}
                                    icon={User}
                                />
                                <div className="flex flex-col gap-1">
                                    <span className="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                                        <CreditCard className="h-3.5 w-3.5 opacity-70" />
                                        No KTP
                                    </span>
                                    <div className="flex items-center gap-2">
                                        <span className="font-mono text-sm font-semibold tracking-tight tabular-nums">
                                            {spp.ktp_pihak_1}
                                        </span>
                                        <button
                                            type="button"
                                            onClick={handleCopyKtp}
                                            title="Salin No KTP"
                                            className="rounded-md p-1 text-muted-foreground transition-colors hover:bg-primary/10 hover:text-primary"
                                        >
                                            {copiedKtp ? (
                                                <Check className="h-3.5 w-3.5 text-primary" />
                                            ) : (
                                                <Copy className="h-3.5 w-3.5" />
                                            )}
                                        </button>
                                    </div>
                                </div>
                                <div className="border-t pt-3 sm:col-span-2">
                                    <InfoRow
                                        label="Alamat Debitur"
                                        value={spp.alamat_pihak_1}
                                        icon={MapPin}
                                    />
                                </div>
                            </div>
                        </SectionCard>

                        <SectionCard
                            title="Informasi Akad & Pembiayaan"
                            icon={FileText}
                        >
                            <div className="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2 md:grid-cols-3">
                                <InfoRow
                                    label="Nomor Aqad"
                                    value={spp.no_akad}
                                    icon={Hash}
                                    isMono
                                />
                                <InfoRow
                                    label="Jenis Pembiayaan"
                                    value={spp.payment_type}
                                    icon={FileText}
                                />
                                <InfoRow
                                    label="Tanggal Pencairan"
                                    value={tanggalPencairan}
                                    icon={Calendar}
                                />
                                <InfoRow
                                    label="Jaminan"
                                    value={spp.jaminan || "—"}
                                    icon={Shield}
                                />
                                <InfoRow
                                    label="Jenis Usaha"
                                    value={spp.usaha || "—"}
                                    icon={Briefcase}
                                />
                                <InfoRow
                                    label="Produk (Barang Dagangan)"
                                    value={spp.product || "—"}
                                    icon={Package}
                                />
                            </div>
                        </SectionCard>

                        <SectionCard title="Pihak Terkait" icon={Users}>
                            <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                                {[
                                    {
                                        role: "Nama Pihak 2",
                                        name: spp.nama_pihak_2,
                                    },
                                    {
                                        role: "Nama Pihak 3",
                                        name: spp.nama_pihak_3,
                                    },
                                    {
                                        role: "Nama Pihak 4",
                                        name: spp.nama_pihak_4,
                                    },
                                ].map((party) => (
                                    <div
                                        key={party.role}
                                        className="flex flex-col gap-1 rounded-lg border bg-muted/50 p-3.5"
                                    >
                                        <span className="text-[11px] font-medium text-muted-foreground">
                                            {party.role}
                                        </span>
                                        <span className="truncate text-sm font-semibold">
                                            {party.name || "—"}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        </SectionCard>
                    </div>

                    {/* Kolom kanan */}
                    <div className="flex flex-col gap-4 lg:col-span-5">
                        <SectionCard
                            title="Rincian Biaya & Potongan"
                            icon={Receipt}
                        >
                            <div className="flex flex-col divide-y divide-border/60">
                                <CurrencyRow
                                    label="Biaya Provisi"
                                    value={rupiah(spp.biaya_profisi)}
                                />
                                <CurrencyRow
                                    label="Biaya Administrasi"
                                    value={rupiah(spp.biaya_adm)}
                                />
                                <CurrencyRow
                                    label="Biaya Meterai"
                                    value={rupiah(spp.biaya_materai)}
                                />
                                <CurrencyRow
                                    label="Fee Meterai"
                                    value={rupiah(spp.fee_materai)}
                                />
                            </div>
                            <div className="mt-2 border-t pt-2">
                                <CurrencyRow
                                    label="Jumlah Potongan"
                                    value={rupiah(potonganBiaya)}
                                    isBold
                                />
                            </div>
                        </SectionCard>

                        <SectionCard
                            title="Struktur Pembiayaan Murabahah"
                            icon={Landmark}
                        >
                            <div className="flex flex-col divide-y divide-border/60">
                                <CurrencyRow
                                    label="Plafon"
                                    value={rupiah(spp.plafon)}
                                />
                                <CurrencyRow
                                    label="Pendapatan Murabahah"
                                    value={rupiah(spp.pendapatan_murabaah)}
                                />
                            </div>
                            <div className="mt-2 border-t pt-2">
                                <CurrencyRow
                                    label="Pembiayaan Murabahah"
                                    value={rupiah(spp.pembiayaan_murabaah)}
                                    isBold
                                />
                            </div>
                            <CurrencyRow
                                label="Jumlah Dibayarkan"
                                value={rupiah(jumlahDibayarkan)}
                                isHighlight
                            />
                        </SectionCard>

                        <SectionCard title="Total Debet & Kredit" icon={Scale}>
                            <div className="grid grid-cols-2 gap-4">
                                <div className="flex flex-col gap-1 rounded-lg border bg-muted/50 p-3.5">
                                    <span className="text-xs text-muted-foreground">
                                        Total Debet
                                    </span>
                                    <span className="text-sm font-bold tabular-nums sm:text-base">
                                        {rupiah(totalDebet)}
                                    </span>
                                </div>
                                <div className="flex flex-col gap-1 rounded-lg border bg-muted/50 p-3.5">
                                    <span className="text-xs text-muted-foreground">
                                        Total Kredit
                                    </span>
                                    <span className="text-sm font-bold tabular-nums sm:text-base">
                                        {rupiah(totalKredit)}
                                    </span>
                                </div>
                            </div>

                            {selisih !== 0 && (
                                <div className="mt-4 flex items-center justify-between gap-2 rounded-lg border border-amber-500/25 bg-amber-500/10 px-3.5 py-2.5 text-amber-600 dark:text-amber-400">
                                    <div className="flex items-center gap-2 text-xs font-medium">
                                        <AlertCircle className="h-4 w-4 shrink-0" />
                                        <span>Perhatian Akuntansi</span>
                                    </div>
                                    <span className="text-xs font-bold tabular-nums">
                                        Selisih: {rupiah(Math.abs(selisih))}
                                    </span>
                                </div>
                            )}
                        </SectionCard>
                    </div>
                </div>
            </div>

            {toastMessage && (
                <div className="animate-in fade-in fixed right-5 bottom-5 z-50 flex items-center gap-2.5 rounded-xl border border-primary/40 bg-card px-4 py-3 text-sm shadow-lg">
                    <Check className="h-4 w-4 shrink-0 text-primary" />
                    <span>{toastMessage}</span>
                </div>
            )}
        </>
    );
}

SppShow.layout = ({ spp }: { spp: Spp }) => ({
    breadcrumbs: [
        { title: "Surat Perintah Pembayaran", href: "/spp" },
        { title: "Detail", href: `/spp/${spp.id}` },
    ],
});
