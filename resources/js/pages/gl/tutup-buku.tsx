import { Head, Link, useForm } from '@inertiajs/react';
import {
    Field,
    FormError,
    PageTitle,
    btnPrimary,
    btnSecondary,
    inputClass,
} from '@/components/btm';
import { rupiah } from '@/lib/btm';

type PreviewRow = {
    kode_perk: string;
    nama_perk: string;
    type_perk: string;
    saldo_akhir: number;
};

type Preview = {
    rows: PreviewRow[];
    total_pendapatan: number;
    total_biaya: number;
    laba_bersih: number;
};

export default function TutupBuku({
    lock_date,
    effective_cutoff,
    closing_account,
    today,
    preview,
}: {
    lock_date: string | null;
    effective_cutoff: string | null;
    closing_account: string;
    today: string;
    preview: Preview;
}) {
    const form = useForm({ tanggal: today });
    const errors = form.errors as Record<string, string | undefined>;

    const submitClose = (event: React.FormEvent) => {
        event.preventDefault();

        if (
            !window.confirm(
                `Tutup buku per ${form.data.tanggal}? Jurnal CLS akan memposting penutupan saldo pendapatan/biaya dan periode dikunci.`,
            )
        ) {
            return;
        }

        form.post('/gl/tutup-buku');
    };

    const submitLock = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/gl/tutup-buku/kunci');
    };

    return (
        <>
            <Head title="Tutup Buku" />
            <div className="space-y-6 p-4">
                <PageTitle
                    title="Tutup Buku / Kunci Periode"
                    action={
                        <Link href="/gl/jurnal" className={btnSecondary}>
                            Jurnal Umum
                        </Link>
                    }
                />

                <FormError error={errors.btm ?? errors.tanggal} />

                <div className="grid gap-3 rounded-xl border bg-card p-4 text-sm sm:grid-cols-3">
                    <div>
                        <div className="text-muted-foreground">
                            Kunci periode aplikasi
                        </div>
                        <div className="font-mono font-semibold">
                            {lock_date ?? 'Belum dikunci'}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">
                            Tutup buku efektif (IBS + aplikasi)
                        </div>
                        <div className="font-mono font-semibold">
                            {effective_cutoff ?? '-'}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">
                            Akun laba ditahan
                        </div>
                        <div className="font-mono font-semibold">
                            {closing_account}
                        </div>
                    </div>
                </div>

                <form
                    onSubmit={submitClose}
                    className="space-y-4 rounded-xl border bg-card p-4"
                >
                    <div className="max-w-xs">
                        <Field
                            label="Tanggal Tutup Buku / Kunci"
                            error={errors.tanggal}
                        >
                            <input
                                type="date"
                                value={form.data.tanggal}
                                max={today}
                                onChange={(event) =>
                                    form.setData('tanggal', event.target.value)
                                }
                                required
                                className={inputClass}
                            />
                        </Field>
                    </div>

                    <p className="text-xs text-muted-foreground">
                        Tutup buku memposting jurnal CLS: akun PENDAPATAN dan
                        BIAYA dinihilkan ke akun laba ditahan{' '}
                        <span className="font-mono">{closing_account}</span>,
                        lalu tanggal tersebut menjadi kunci periode. Tanggal
                        tidak boleh mundur dari kunci yang sudah ada.
                    </p>

                    <div className="flex flex-wrap gap-2">
                        <button
                            type="submit"
                            disabled={
                                form.processing || preview.rows.length === 0
                            }
                            className={btnPrimary}
                        >
                            {form.processing
                                ? 'Memproses…'
                                : 'Tutup Buku & Posting CLS'}
                        </button>
                        <button
                            type="button"
                            onClick={submitLock}
                            disabled={form.processing}
                            className={btnSecondary}
                        >
                            Kunci Periode Saja
                        </button>
                    </div>
                </form>

                <section>
                    <h2 className="mb-2 font-semibold">
                        Pratinjau Saldo Laba Rugi yang Ditutup
                    </h2>
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    <th scope="col" className="px-3 py-2">
                                        Kode
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Nama Akun
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Tipe
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-3 py-2 text-right"
                                    >
                                        Saldo
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {preview.rows.map((row) => (
                                    <tr
                                        key={row.kode_perk}
                                        className="border-t"
                                    >
                                        <td className="px-3 py-1.5 font-mono">
                                            {row.kode_perk}
                                        </td>
                                        <td className="px-3 py-1.5">
                                            {row.nama_perk}
                                        </td>
                                        <td className="px-3 py-1.5 text-xs text-muted-foreground">
                                            {row.type_perk}
                                        </td>
                                        <td className="px-3 py-1.5 text-right tabular-nums">
                                            {rupiah(row.saldo_akhir)}
                                        </td>
                                    </tr>
                                ))}
                                {preview.rows.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={4}
                                            className="px-3 py-6 text-center text-muted-foreground"
                                        >
                                            Tidak ada saldo pendapatan/biaya
                                            yang perlu ditutup.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                            <tfoot className="border-t bg-muted/30 font-medium">
                                <tr>
                                    <td colSpan={3} className="px-3 py-1.5">
                                        Total Pendapatan
                                    </td>
                                    <td className="px-3 py-1.5 text-right tabular-nums">
                                        {rupiah(preview.total_pendapatan)}
                                    </td>
                                </tr>
                                <tr>
                                    <td colSpan={3} className="px-3 py-1.5">
                                        Total Biaya
                                    </td>
                                    <td className="px-3 py-1.5 text-right tabular-nums">
                                        {rupiah(preview.total_biaya)}
                                    </td>
                                </tr>
                                <tr>
                                    <td colSpan={3} className="px-3 py-1.5">
                                        Laba / (Rugi) Bersih
                                    </td>
                                    <td className="px-3 py-1.5 text-right tabular-nums">
                                        {rupiah(preview.laba_bersih)}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </div>
        </>
    );
}

TutupBuku.layout = {
    breadcrumbs: [
        { title: 'GL', href: '/gl/neraca-percobaan' },
        { title: 'Tutup Buku', href: '/gl/tutup-buku' },
    ],
};
