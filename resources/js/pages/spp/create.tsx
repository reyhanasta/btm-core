import { Head, Link, useForm } from "@inertiajs/react";
import {
    Flash,
    FormError,
    Field,
    PageTitle,
    btnPrimary,
    inputClass,
} from "@/components/btm";
import { rupiah } from "@/lib/btm";

type FeeDefaults = {
    biayaAdm: number;
    biayaProvisiPercent: number;
    biayaMaterai: number;
    feeMaterai: number;
};

// Tanggal hari ini dalam zona waktu lokal (YYYY-MM-DD) untuk nilai awal input date.
const todayIso = () => {
    const now = new Date();
    const mm = String(now.getMonth() + 1).padStart(2, "0");
    const dd = String(now.getDate()).padStart(2, "0");
    return `${now.getFullYear()}-${mm}-${dd}`;
};

// Produk jenis pembiayaan yang tersedia; tambahkan nilai baru di sini bila ada produk lain.
const paymentTypes = ["Murabahah"];

const PLAFON_STEP = 1_000_000;
const PLAFON_MAX = 100_000_000;
const plafonOptions = Array.from(
    { length: PLAFON_MAX / PLAFON_STEP },
    (_, i) => (i + 1) * PLAFON_STEP,
);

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
    const pref = (value: number) => (value > 0 ? String(value) : "");

    const form = useForm({
        // Kolom DB mengikuti skema lama: nama_pihak_1 = debitur (manual),
        // nama_pihak_2 = pemberi biaya. Debitur tidak diberi nilai awal.
        nama_pihak_1: "",
        nama_pihak_2: pihakDefaults.pemberiBiaya,
        nama_pihak_3: pihakDefaults.dibayarkanOleh,
        nama_pihak_4: pihakDefaults.dibuatOleh || defaultPembuat,
        alamat_pihak_1: "",
        ktp_pihak_1: "",
        jaminan: "",
        usaha: "",
        no_akad: defaultNoAkad,
        payment_type: paymentTypes[0],
        tanggal_pencairan: todayIso(),
        plafon: "",
        biaya_profisi: "",
        biaya_adm: pref(feeDefaults.biayaAdm),
        biaya_materai: pref(feeDefaults.biayaMaterai),
        fee_materai: pref(feeDefaults.feeMaterai),
        pendapatan_murabaah: "",
        pembiayaan_murabaah: "",
    });
    const { data, setData, errors, processing } = form;

    const num = (value: string) => Number(value || 0);
    // Persentase provisi ditampilkan di label; input berisi nominal rupiah.
    const labelProvisi =
        feeDefaults.biayaProvisiPercent > 0
            ? `Biaya Provisi (${feeDefaults.biayaProvisiPercent}%) *`
            : "Biaya Provisi *";
    const potonganBiaya =
        num(data.biaya_profisi) + num(data.biaya_adm) + num(data.biaya_materai);
    const biayaTotal = num(data.plafon) - potonganBiaya;
    const totalDebet = num(data.pembiayaan_murabaah);
    const totalKredit =
        num(data.biaya_adm) +
        num(data.biaya_profisi) +
        num(data.biaya_materai) +
        num(data.fee_materai) +
        num(data.pendapatan_murabaah) +
        biayaTotal;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post("/spp", { preserveScroll: true });
    };

    const setPlafon = (value: string) => {
        const plafon = num(value);
        // Provisi = plafon × persentase, dibulatkan ke 2 desimal.
        const provisi =
            Math.round(plafon * feeDefaults.biayaProvisiPercent) / 100;
        // Pembiayaan Murabahah = 110% plafon, Pendapatan Murabahah = 10% plafon.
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

    const moneyField = (
        key:
            | "biaya_profisi"
            | "biaya_adm"
            | "biaya_materai"
            | "fee_materai"
            | "pendapatan_murabaah"
            | "pembiayaan_murabaah",
        label: string,
    ) => (
        <Field label={label} error={errors[key]}>
            <input
                type="number"
                inputMode="decimal"
                min="0"
                step="any"
                value={data[key]}
                onChange={(e) => setData(key, e.target.value)}
                className={inputClass}
                required
            />
        </Field>
    );

    return (
        <>
            <Head title="Buat SPP" />
            <div className="p-4">
                <Flash />
                <PageTitle
                    title="Buat Surat Perintah Pembayaran"
                    action={
                        <Link
                            href="/spp"
                            className="text-sm text-primary underline"
                        >
                            Kembali ke daftar
                        </Link>
                    }
                />

                <form onSubmit={submit} className="max-w-3xl space-y-4">
                    <FormError error={(errors as Record<string, string>).btm} />

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Nama Pihak 1 (Pemberi Biaya) *"
                            error={errors.nama_pihak_2}
                        >
                            <input
                                type="text"
                                value={data.nama_pihak_2}
                                onChange={(e) =>
                                    setData("nama_pihak_2", e.target.value)
                                }
                                className={inputClass}
                                required
                            />
                        </Field>
                        <Field
                            label="Nama Pihak 2 (Debitur) *"
                            error={errors.nama_pihak_1}
                        >
                            <input
                                type="text"
                                value={data.nama_pihak_1}
                                onChange={(e) =>
                                    setData("nama_pihak_1", e.target.value)
                                }
                                className={inputClass}
                                required
                            />
                        </Field>
                        <Field
                            label="Alamat Debitur (Pihak 2) *"
                            error={errors.alamat_pihak_1}
                        >
                            <input
                                type="text"
                                value={data.alamat_pihak_1}
                                onChange={(e) =>
                                    setData("alamat_pihak_1", e.target.value)
                                }
                                className={inputClass}
                                required
                            />
                        </Field>
                        <Field
                            label="No KTP Debitur (Pihak 2) *"
                            error={errors.ktp_pihak_1}
                        >
                            <input
                                type="text"
                                inputMode="numeric"
                                pattern="[0-9]*"
                                value={data.ktp_pihak_1}
                                onChange={(e) =>
                                    setData("ktp_pihak_1", e.target.value)
                                }
                                className={inputClass}
                                required
                            />
                        </Field>
                        <Field label="Jaminan" error={errors.jaminan}>
                            <input
                                type="text"
                                value={data.jaminan}
                                onChange={(e) =>
                                    setData("jaminan", e.target.value)
                                }
                                className={inputClass}
                                placeholder="opsional — teks tambahan setelah jaminan bawaan"
                            />
                        </Field>
                        <Field label="Jenis Usaha" error={errors.usaha}>
                            <input
                                type="text"
                                value={data.usaha}
                                onChange={(e) =>
                                    setData("usaha", e.target.value)
                                }
                                className={inputClass}
                                placeholder="cth: jualan RUJAK BUAH"
                            />
                        </Field>
                        <Field
                            label="Nama Pihak 3 (Dibayarkan Oleh) *"
                            error={errors.nama_pihak_3}
                        >
                            <input
                                type="text"
                                value={data.nama_pihak_3}
                                onChange={(e) =>
                                    setData("nama_pihak_3", e.target.value)
                                }
                                className={inputClass}
                                required
                            />
                        </Field>
                        <Field
                            label="Nama Pihak 4 (Dibuat Oleh) *"
                            error={errors.nama_pihak_4}
                        >
                            <input
                                type="text"
                                value={data.nama_pihak_4}
                                onChange={(e) =>
                                    setData("nama_pihak_4", e.target.value)
                                }
                                className={inputClass}
                                required
                            />
                        </Field>
                        <Field label="Nomor Aqad *" error={errors.no_akad}>
                            <input
                                type="text"
                                inputMode="numeric"
                                pattern="[0-9]*"
                                value={data.no_akad}
                                onChange={(e) =>
                                    setData("no_akad", e.target.value)
                                }
                                className={inputClass}
                                required
                            />
                        </Field>
                        <Field
                            label="Jenis Pembiayaan *"
                            error={errors.payment_type}
                        >
                            <select
                                value={data.payment_type}
                                onChange={(e) =>
                                    setData("payment_type", e.target.value)
                                }
                                className={inputClass}
                                required
                            >
                                {paymentTypes.map((type) => (
                                    <option key={type} value={type}>
                                        {type}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field
                            label="Tanggal Pencairan *"
                            error={errors.tanggal_pencairan}
                        >
                            <input
                                type="date"
                                value={data.tanggal_pencairan}
                                onChange={(e) =>
                                    setData("tanggal_pencairan", e.target.value)
                                }
                                className={inputClass}
                                required
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Plafon *" error={errors.plafon}>
                            <select
                                value={data.plafon}
                                onChange={(e) => setPlafon(e.target.value)}
                                className={inputClass}
                                required
                            >
                                <option value="">— Pilih Plafon —</option>
                                {plafonOptions.map((value) => (
                                    <option key={value} value={value}>
                                        Rp {value.toLocaleString("id-ID")}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        {moneyField("biaya_profisi", labelProvisi)}
                        {moneyField("biaya_adm", "Biaya Administrasi *")}
                        {moneyField("biaya_materai", "Biaya Meterai *")}
                        {moneyField("fee_materai", "Fee Meterai *")}
                        {moneyField(
                            "pendapatan_murabaah",
                            "Pendapatan Murabahah *",
                        )}
                        {moneyField(
                            "pembiayaan_murabaah",
                            "Pembiayaan Murabahah *",
                        )}
                    </div>

                    <div className="rounded-xl border bg-card p-4 text-sm">
                        <div className="mb-2 font-medium">Ringkasan</div>
                        <div className="grid gap-2 sm:grid-cols-2">
                            <div className="flex justify-between gap-2">
                                <span className="text-muted-foreground">
                                    Jumlah Potongan
                                </span>
                                <span className="font-medium tabular-nums">
                                    {rupiah(potonganBiaya)}
                                </span>
                            </div>
                            <div className="flex justify-between gap-2">
                                <span className="text-muted-foreground">
                                    Jumlah Dibayarkan
                                </span>
                                <span className="font-medium tabular-nums">
                                    {rupiah(biayaTotal)}
                                </span>
                            </div>
                            <div className="flex justify-between gap-2">
                                <span className="text-muted-foreground">
                                    Total Debet
                                </span>
                                <span className="font-medium tabular-nums">
                                    {rupiah(totalDebet)}
                                </span>
                            </div>
                            <div className="flex justify-between gap-2">
                                <span className="text-muted-foreground">
                                    Total Kredit
                                </span>
                                <span className="font-medium tabular-nums">
                                    {rupiah(totalKredit)}
                                </span>
                            </div>
                        </div>
                    </div>

                    <button
                        type="submit"
                        className={btnPrimary}
                        disabled={processing}
                    >
                        {processing ? "Menyimpan…" : "Simpan SPP"}
                    </button>
                </form>
            </div>
        </>
    );
}

SppCreate.layout = {
    breadcrumbs: [
        { title: "Surat Perintah Pembayaran", href: "/spp" },
        { title: "Buat", href: "/spp/create" },
    ],
};
