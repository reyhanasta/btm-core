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

type Akun = { kode_perk: string; nama_perk: string };
type Line = { kode_perk: string; debet: string; kredit: string };
type FormData = {
    tanggal: string;
    no_bukti: string;
    uraian: string;
    lines: Line[];
};

export default function JurnalCreate({
    akun,
    tanggal,
    lock_date,
}: {
    akun: Akun[];
    tanggal: string;
    lock_date: string | null;
}) {
    const form = useForm<FormData>({
        tanggal,
        no_bukti: '',
        uraian: '',
        lines: [
            { kode_perk: '', debet: '', kredit: '' },
            { kode_perk: '', debet: '', kredit: '' },
        ],
    });

    const errors = form.errors as Record<string, string | undefined>;

    const totalDebet = form.data.lines.reduce(
        (total, line) => total + (Number(line.debet) || 0),
        0,
    );
    const totalKredit = form.data.lines.reduce(
        (total, line) => total + (Number(line.kredit) || 0),
        0,
    );
    const seimbang =
        totalDebet > 0 && Math.abs(totalDebet - totalKredit) < 0.005;

    const updateLine = (index: number, patch: Partial<Line>) => {
        form.setData(
            'lines',
            form.data.lines.map((line, i) =>
                i === index ? { ...line, ...patch } : line,
            ),
        );
    };

    const addLine = () => {
        form.setData('lines', [
            ...form.data.lines,
            { kode_perk: '', debet: '', kredit: '' },
        ]);
    };

    const removeLine = (index: number) => {
        if (form.data.lines.length <= 2) {
            return;
        }
        form.setData(
            'lines',
            form.data.lines.filter((_, i) => i !== index),
        );
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/gl/jurnal');
    };

    return (
        <>
            <Head title="Jurnal Manual" />
            <div className="p-4">
                <PageTitle
                    title="Jurnal Manual"
                    action={
                        <Link href="/gl/jurnal" className={btnSecondary}>
                            Kembali
                        </Link>
                    }
                />

                <FormError
                    error={errors.btm ?? Object.values(errors).find(Boolean)}
                />

                {lock_date && (
                    <p className="mb-3 text-xs text-muted-foreground">
                        Periode terkunci/tutup buku sampai{' '}
                        <span className="font-mono">{lock_date}</span>. Tanggal
                        jurnal harus setelah tanggal tersebut.
                    </p>
                )}

                <form onSubmit={submit} className="space-y-4">
                    <div className="grid gap-4 rounded-xl border bg-card p-4 sm:grid-cols-3">
                        <Field label="Tanggal" error={errors.tanggal}>
                            <input
                                type="date"
                                value={form.data.tanggal}
                                onChange={(event) =>
                                    form.setData('tanggal', event.target.value)
                                }
                                required
                                className={inputClass}
                            />
                        </Field>
                        <Field label="No. Bukti" error={errors.no_bukti}>
                            <input
                                value={form.data.no_bukti}
                                onChange={(event) =>
                                    form.setData('no_bukti', event.target.value)
                                }
                                maxLength={20}
                                placeholder="Opsional"
                                className={inputClass}
                            />
                        </Field>
                        <Field label="Uraian" error={errors.uraian}>
                            <input
                                value={form.data.uraian}
                                onChange={(event) =>
                                    form.setData('uraian', event.target.value)
                                }
                                maxLength={110}
                                required
                                className={inputClass}
                            />
                        </Field>
                    </div>

                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    <th scope="col" className="px-3 py-2">
                                        Akun Perkiraan
                                    </th>
                                    <th
                                        scope="col"
                                        className="w-40 px-3 py-2 text-right"
                                    >
                                        Debet
                                    </th>
                                    <th
                                        scope="col"
                                        className="w-40 px-3 py-2 text-right"
                                    >
                                        Kredit
                                    </th>
                                    <th scope="col" className="w-20 px-3 py-2">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {form.data.lines.map((line, index) => (
                                    <tr key={index} className="border-t">
                                        <td className="px-3 py-2">
                                            <select
                                                value={line.kode_perk}
                                                onChange={(event) =>
                                                    updateLine(index, {
                                                        kode_perk:
                                                            event.target.value,
                                                    })
                                                }
                                                aria-label={`Akun baris ${index + 1}`}
                                                className={inputClass}
                                            >
                                                <option value="">
                                                    — pilih akun —
                                                </option>
                                                {akun.map((account) => (
                                                    <option
                                                        key={account.kode_perk}
                                                        value={
                                                            account.kode_perk
                                                        }
                                                    >
                                                        {account.kode_perk} —{' '}
                                                        {account.nama_perk}
                                                    </option>
                                                ))}
                                            </select>
                                        </td>
                                        <td className="px-3 py-2">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                value={line.debet}
                                                onChange={(event) =>
                                                    updateLine(index, {
                                                        debet: event.target
                                                            .value,
                                                        kredit: '',
                                                    })
                                                }
                                                aria-label={`Debet baris ${index + 1}`}
                                                className={
                                                    inputClass +
                                                    ' text-right font-mono tabular-nums'
                                                }
                                            />
                                        </td>
                                        <td className="px-3 py-2">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                value={line.kredit}
                                                onChange={(event) =>
                                                    updateLine(index, {
                                                        kredit: event.target
                                                            .value,
                                                        debet: '',
                                                    })
                                                }
                                                aria-label={`Kredit baris ${index + 1}`}
                                                className={
                                                    inputClass +
                                                    ' text-right font-mono tabular-nums'
                                                }
                                            />
                                        </td>
                                        <td className="px-3 py-2">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    removeLine(index)
                                                }
                                                disabled={
                                                    form.data.lines.length <= 2
                                                }
                                                className="text-destructive underline disabled:opacity-40"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot className="border-t bg-muted/30 font-medium">
                                <tr>
                                    <td className="px-3 py-2">
                                        <button
                                            type="button"
                                            onClick={addLine}
                                            className="text-primary underline"
                                        >
                                            + Tambah baris
                                        </button>
                                    </td>
                                    <td className="px-3 py-2 text-right font-mono tabular-nums">
                                        {rupiah(totalDebet)}
                                    </td>
                                    <td className="px-3 py-2 text-right font-mono tabular-nums">
                                        {rupiah(totalKredit)}
                                    </td>
                                    <td className="px-3 py-2 text-xs">
                                        <span
                                            className={
                                                seimbang
                                                    ? 'text-emerald-600 dark:text-emerald-400'
                                                    : 'text-destructive'
                                            }
                                        >
                                            {seimbang
                                                ? 'Seimbang'
                                                : 'Tidak seimbang'}
                                        </span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <button
                            type="submit"
                            disabled={form.processing}
                            className={btnPrimary}
                        >
                            {form.processing ? 'Memposting…' : 'Posting Jurnal'}
                        </button>
                        <Link href="/gl/jurnal" className={btnSecondary}>
                            Batal
                        </Link>
                    </div>
                </form>
            </div>
        </>
    );
}

JurnalCreate.layout = {
    breadcrumbs: [
        { title: 'GL', href: '/gl/neraca-percobaan' },
        { title: 'Jurnal Umum', href: '/gl/jurnal' },
        { title: 'Jurnal Manual', href: '/gl/jurnal/create' },
    ],
};
