import { Head, Link, useForm } from '@inertiajs/react';
import {
    FormError,
    Field,
    PageTitle,
    btnPrimary,
    inputClass,
} from '@/components/btm';
import { rupiah } from '@/lib/btm';

type NasabahLite = {
    nasabah_id: string;
    nama_nasabah: string;
    alamat: string | null;
    jenis_kelamin: string | null;
};
type Produk = {
    kode_produk: string;
    deskripsi_produk: string;
    suku_bunga_default: string | number;
    setoran_minimum_default: string | number;
    saldo_minimum_default: string | number;
};
type Integrasi = {
    kode_integrasi: string;
    deskripsi_integrasi: string;
};

export default function TabunganCreate({
    nasabahQ,
    selected,
    results,
    produk,
    integrasi,
}: {
    nasabahQ: string;
    selected: NasabahLite | null;
    results: NasabahLite[];
    produk: Produk[];
    integrasi: Integrasi[];
}) {
    const form = useForm({
        nasabah_id: selected?.nasabah_id ?? '',
        kode_produk: produk[0]?.kode_produk ?? '100',
        kode_integrasi: integrasi[0]?.kode_integrasi ?? '',
        setoran_awal: '',
        adm: '',
        kuitansi: '',
        request_id:
            typeof crypto !== 'undefined' && 'randomUUID' in crypto
                ? crypto.randomUUID()
                : `req-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`,
    });
    const { data, setData, errors, processing } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/tabungan', { preserveScroll: true });
    };

    return (
        <>
            <Head title="Buka Rekening Tabungan" />
            <div className="p-4">
                <PageTitle
                    title="Buka Rekening Tabungan"
                    action={
                        <Link
                            href="/tabungan"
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
                            action="/tabungan/create"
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

                        {(nasabahQ || results.length > 0) && (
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
                                                aria-label="Aksi"
                                                className="px-3 py-2"
                                            />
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
                                                        href={`/tabungan/create?nasabah_id=${n.nasabah_id}`}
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
                                href="/tabungan/create"
                                className="mt-1 inline-block text-xs text-primary underline"
                            >
                                ganti nasabah
                            </Link>
                        </div>

                        <Field
                            label="Produk tabungan"
                            error={errors.kode_produk}
                        >
                            <select
                                value={data.kode_produk}
                                onChange={(e) =>
                                    setData('kode_produk', e.target.value)
                                }
                                className={inputClass}
                            >
                                {produk.map((p) => (
                                    <option
                                        key={p.kode_produk}
                                        value={p.kode_produk}
                                    >
                                        {p.kode_produk} — {p.deskripsi_produk}{' '}
                                        (bagi hasil{' '}
                                        {Number(p.suku_bunga_default).toFixed(
                                            2,
                                        )}
                                        % · min{' '}
                                        {rupiah(p.saldo_minimum_default)})
                                    </option>
                                ))}
                            </select>
                        </Field>

                        {integrasi.length > 0 && (
                            <Field
                                label="Kode integrasi tabungan"
                                error={errors.kode_integrasi}
                            >
                                <select
                                    value={data.kode_integrasi}
                                    onChange={(e) =>
                                        setData(
                                            'kode_integrasi',
                                            e.target.value,
                                        )
                                    }
                                    className={inputClass}
                                    required
                                >
                                    {integrasi.map((item) => (
                                        <option
                                            key={item.kode_integrasi}
                                            value={item.kode_integrasi}
                                        >
                                            {item.kode_integrasi} —{' '}
                                            {item.deskripsi_integrasi}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        )}

                        <Field
                            label="Setoran awal (opsional)"
                            error={errors.setoran_awal}
                        >
                            <input
                                type="number"
                                min="0"
                                step="0.01"
                                value={data.setoran_awal}
                                onChange={(e) =>
                                    setData('setoran_awal', e.target.value)
                                }
                                className={inputClass}
                            />
                        </Field>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <Field
                                label="Biaya administrasi (opsional)"
                                error={errors.adm}
                            >
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={data.adm}
                                    onChange={(e) =>
                                        setData('adm', e.target.value)
                                    }
                                    placeholder="0"
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="No. kuitansi (opsional)"
                                error={errors.kuitansi}
                            >
                                <input
                                    type="text"
                                    maxLength={20}
                                    value={data.kuitansi}
                                    onChange={(e) =>
                                        setData('kuitansi', e.target.value)
                                    }
                                    placeholder="Kosongkan jika tidak ada"
                                    className={inputClass}
                                />
                            </Field>
                        </div>

                        <button
                            type="submit"
                            className={btnPrimary}
                            disabled={processing}
                        >
                            {processing ? 'Menyimpan…' : 'Buka Rekening'}
                        </button>
                    </form>
                )}
            </div>
        </>
    );
}

TabunganCreate.layout = {
    breadcrumbs: [
        { title: 'Tabungan', href: '/tabungan' },
        { title: 'Buka Rekening', href: '/tabungan/create' },
    ],
};
