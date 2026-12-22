import { Head, Link, useForm } from '@inertiajs/react';
import {
    Flash,
    FormError,
    Field,
    PageTitle,
    btnPrimary,
    inputClass,
} from '@/components/btm';

type NasabahLite = {
    nasabah_id: string;
    nama_nasabah: string;
    alamat: string | null;
    jenis_kelamin: string | null;
};
type Integrasi = {
    kode_integrasi: string;
    deskripsi_integrasi: string;
    type_kredit_default: string;
};

export default function KreditCreate({
    nasabahQ,
    selected,
    results,
    integrasi,
}: {
    nasabahQ: string;
    selected: NasabahLite | null;
    results: NasabahLite[];
    integrasi: Integrasi[];
}) {
    const form = useForm({
        nasabah_id: selected?.nasabah_id ?? '',
        kode_integrasi: integrasi[0]?.kode_integrasi ?? '001',
        jml_pinjaman: '',
        jml_angsuran: '10',
        suku_bunga: '',
    });
    const { data, setData, errors, processing } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/kredit', { preserveScroll: true });
    };

    return (
        <>
            <Head title="Realisasi Kredit" />
            <div className="p-4">
                <Flash />
                <PageTitle
                    title="Realisasi Kredit / Pembiayaan"
                    action={
                        <Link
                            href="/kredit"
                            className="text-sm text-primary underline"
                        >
                            Kembali ke daftar
                        </Link>
                    }
                />

                {!selected && (
                    <div className="max-w-2xl">
                        <form
                            method="get"
                            action="/kredit/create"
                            className="mb-4 flex flex-wrap gap-2"
                        >
                            <input
                                name="nasabah_q"
                                aria-label="Cari nasabah"
                                defaultValue={nasabahQ}
                                placeholder="Cari nama / ID nasabah…"
                                className={inputClass + ' max-w-sm'}
                            />
                            <button type="submit" className={btnPrimary}>
                                Cari Nasabah
                            </button>
                        </form>

                        {(results.length > 0 || nasabahQ) && (
                            <div className="overflow-x-auto rounded-xl border">
                                <table className="w-full text-sm">
                                    <thead className="bg-muted/50 text-left">
                                        <tr>
                                            <th
                                                scope="col"
                                                className="px-3 py-2"
                                            >
                                                ID
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2"
                                            >
                                                Nama
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2"
                                            >
                                                Alamat
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2"
                                                aria-label="Aksi"
                                            ></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {results.map((n) => (
                                            <tr
                                                key={n.nasabah_id}
                                                className="border-t"
                                            >
                                                <td className="px-3 py-2 font-mono">
                                                    {n.nasabah_id}
                                                </td>
                                                <td className="px-3 py-2">
                                                    {n.nama_nasabah}
                                                </td>
                                                <td className="px-3 py-2">
                                                    {n.alamat ?? '-'}
                                                </td>
                                                <td className="px-3 py-2 text-right">
                                                    <Link
                                                        href={`/kredit/create?nasabah_id=${n.nasabah_id}`}
                                                        className="text-primary underline"
                                                    >
                                                        Pilih
                                                    </Link>
                                                </td>
                                            </tr>
                                        ))}
                                        {results.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={4}
                                                    className="px-3 py-6 text-center text-muted-foreground"
                                                >
                                                    Nasabah tidak ditemukan.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>
                )}

                {selected && (
                    <form onSubmit={submit} className="max-w-xl space-y-4">
                        <FormError
                            error={(errors as Record<string, string>).btm}
                        />

                        <div className="rounded-xl border bg-card p-4 text-sm">
                            <div className="font-medium">
                                <span className="font-mono">
                                    {selected.nasabah_id}
                                </span>{' '}
                                — {selected.nama_nasabah}
                            </div>
                            <div className="text-muted-foreground">
                                {selected.alamat ?? '-'}
                            </div>
                            <Link
                                href="/kredit/create"
                                className="mt-1 inline-block text-xs text-primary underline"
                            >
                                ganti nasabah
                            </Link>
                        </div>

                        <Field
                            label="Akad / integrasi"
                            error={errors.kode_integrasi}
                        >
                            <select
                                value={data.kode_integrasi}
                                onChange={(e) =>
                                    setData('kode_integrasi', e.target.value)
                                }
                                className={inputClass}
                            >
                                {integrasi.map((i) => (
                                    <option
                                        key={i.kode_integrasi}
                                        value={i.kode_integrasi}
                                    >
                                        {i.kode_integrasi} —{' '}
                                        {i.deskripsi_integrasi} (type{' '}
                                        {i.type_kredit_default})
                                    </option>
                                ))}
                            </select>
                        </Field>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Jumlah pinjaman (plafon) *"
                                error={errors.jml_pinjaman}
                            >
                                <input
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    value={data.jml_pinjaman}
                                    onChange={(e) =>
                                        setData('jml_pinjaman', e.target.value)
                                    }
                                    className={inputClass}
                                    required
                                />
                            </Field>
                            <Field
                                label="Jumlah angsuran (bulan) *"
                                error={errors.jml_angsuran}
                            >
                                <input
                                    type="number"
                                    min="1"
                                    step="1"
                                    value={data.jml_angsuran}
                                    onChange={(e) =>
                                        setData('jml_angsuran', e.target.value)
                                    }
                                    className={inputClass}
                                    required
                                />
                            </Field>
                            <Field
                                label="Margin / suku bunga per tahun (%)"
                                error={errors.suku_bunga}
                            >
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={data.suku_bunga}
                                    onChange={(e) =>
                                        setData('suku_bunga', e.target.value)
                                    }
                                    className={inputClass}
                                />
                            </Field>
                        </div>

                        <button
                            type="submit"
                            className={btnPrimary}
                            disabled={processing}
                        >
                            {processing
                                ? 'Menyimpan…'
                                : 'Realisasi (Pencairan Tunai)'}
                        </button>
                    </form>
                )}
            </div>
        </>
    );
}

KreditCreate.layout = {
    breadcrumbs: [
        { title: 'Pembiayaan', href: '/kredit' },
        { title: 'Realisasi', href: '/kredit/create' },
    ],
};
