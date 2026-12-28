import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    PageTitle,
    Pagination,
    btnPrimary,
    inputClass,
} from '@/components/btm';
import { rupiah, tanggal, type Paginated } from '@/lib/btm';

type NasabahItem = {
    nasabah_id: string;
    nama_nasabah: string;
    alamat: string | null;
    telpon: string | null;
    tgl_register: string | null;
};

type TabunganItem = {
    no_rekening: string;
    nasabah_id: string | null;
    kode_produk: string | null;
    saldo_akhir: string | number | null;
    tgl_register: string | null;
    nasabah?: { nasabah_id: string; nama_nasabah: string } | null;
};

type KreditItem = {
    no_rekening: string;
    nasabah_id: string | null;
    jml_pinjaman: string | number | null;
    jml_angsuran: number | null;
    tgl_realisasi: string | null;
    nasabah?: { nasabah_id: string; nama_nasabah: string } | null;
};

type Jenis = 'nasabah' | 'tabungan' | 'kredit';

const actionClass = `${btnPrimary} h-8 px-3 text-xs`;

export default function VerificationIndex({
    nasabah,
    tabungan,
    kredit,
    filters,
}: {
    nasabah: Paginated<NasabahItem>;
    tabungan: Paginated<TabunganItem>;
    kredit: Paginated<KreditItem>;
    filters: { q: string };
}) {
    const [processing, setProcessing] = useState<string | null>(null);

    const verify = (jenis: Jenis, id: string) => {
        const key = `${jenis}:${id}`;
        setProcessing(key);
        router.post(
            `/verifikasi/${jenis}/${encodeURIComponent(id)}`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setProcessing(null),
            },
        );
    };

    const isProcessing = (jenis: Jenis, id: string) =>
        processing === `${jenis}:${id}`;

    return (
        <>
            <Head title="Verifikasi Data" />
            <div className="space-y-8 p-4">
                <PageTitle title="Verifikasi Data" />

                <p className="text-sm text-muted-foreground">
                    Data nasabah, rekening tabungan, dan pembiayaan berstatus
                    belum terverifikasi (0) harus disetujui sebelum dapat
                    digunakan untuk transaksi.
                </p>

                <form
                    method="get"
                    action="/verifikasi"
                    className="flex flex-wrap gap-2"
                >
                    <input
                        name="q"
                        defaultValue={filters.q}
                        aria-label="Cari data menunggu verifikasi"
                        placeholder="Cari nama, ID nasabah, atau nomor rekening…"
                        className={inputClass + ' max-w-md'}
                    />
                    <button type="submit" className={btnPrimary}>
                        Cari
                    </button>
                    {filters.q && (
                        <Link
                            href="/verifikasi"
                            preserveScroll
                            className="self-center text-sm text-muted-foreground underline"
                        >
                            Reset
                        </Link>
                    )}
                </form>

                <section aria-labelledby="verifikasi-nasabah">
                    <h2 id="verifikasi-nasabah" className="mb-2 font-semibold">
                        Nasabah Menunggu Verifikasi ({nasabah.total})
                    </h2>
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    <th scope="col" className="px-3 py-2">
                                        ID
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Nama
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Alamat
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Telepon
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Terdaftar
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {nasabah.data.map((item) => (
                                    <tr
                                        key={item.nasabah_id}
                                        className="border-t hover:bg-muted/30"
                                    >
                                        <td className="px-3 py-2 font-mono">
                                            <Link
                                                href={`/nasabah/${item.nasabah_id}`}
                                                className="text-primary underline"
                                            >
                                                {item.nasabah_id}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-2">
                                            {item.nama_nasabah}
                                        </td>
                                        <td
                                            className="max-w-[240px] truncate px-3 py-2"
                                            title={item.alamat ?? undefined}
                                        >
                                            {item.alamat ?? '-'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {item.telpon ?? '-'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {tanggal(item.tgl_register)}
                                        </td>
                                        <td className="px-3 py-2">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    verify(
                                                        'nasabah',
                                                        item.nasabah_id,
                                                    )
                                                }
                                                disabled={processing !== null}
                                                className={actionClass}
                                            >
                                                {isProcessing(
                                                    'nasabah',
                                                    item.nasabah_id,
                                                )
                                                    ? 'Memproses…'
                                                    : 'Verifikasi'}
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {nasabah.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-3 py-6 text-center text-muted-foreground"
                                        >
                                            Tidak ada nasabah menunggu
                                            verifikasi.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination paginator={nasabah} />
                </section>

                <section aria-labelledby="verifikasi-tabungan">
                    <h2 id="verifikasi-tabungan" className="mb-2 font-semibold">
                        Rekening Tabungan Menunggu Verifikasi ({tabungan.total})
                    </h2>
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    <th scope="col" className="px-3 py-2">
                                        No. Rekening
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Nasabah
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Produk
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-3 py-2 text-right"
                                    >
                                        Saldo
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Dibuka
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {tabungan.data.map((item) => (
                                    <tr
                                        key={item.no_rekening}
                                        className="border-t hover:bg-muted/30"
                                    >
                                        <td className="px-3 py-2 font-mono">
                                            <Link
                                                href={`/tabungan/${item.no_rekening}`}
                                                className="text-primary underline"
                                            >
                                                {item.no_rekening}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-2">
                                            {item.nasabah ? (
                                                <>
                                                    <span className="font-mono text-xs text-muted-foreground">
                                                        {
                                                            item.nasabah
                                                                .nasabah_id
                                                        }
                                                    </span>{' '}
                                                    {item.nasabah.nama_nasabah}
                                                </>
                                            ) : (
                                                (item.nasabah_id ?? '-')
                                            )}
                                        </td>
                                        <td className="px-3 py-2">
                                            {item.kode_produk ?? '-'}
                                        </td>
                                        <td className="px-3 py-2 text-right tabular-nums">
                                            {rupiah(item.saldo_akhir)}
                                        </td>
                                        <td className="px-3 py-2">
                                            {tanggal(item.tgl_register)}
                                        </td>
                                        <td className="px-3 py-2">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    verify(
                                                        'tabungan',
                                                        item.no_rekening,
                                                    )
                                                }
                                                disabled={processing !== null}
                                                className={actionClass}
                                            >
                                                {isProcessing(
                                                    'tabungan',
                                                    item.no_rekening,
                                                )
                                                    ? 'Memproses…'
                                                    : 'Verifikasi'}
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {tabungan.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-3 py-6 text-center text-muted-foreground"
                                        >
                                            Tidak ada rekening tabungan menunggu
                                            verifikasi.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination paginator={tabungan} />
                </section>

                <section aria-labelledby="verifikasi-kredit">
                    <h2 id="verifikasi-kredit" className="mb-2 font-semibold">
                        Pembiayaan Menunggu Verifikasi ({kredit.total})
                    </h2>
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    <th scope="col" className="px-3 py-2">
                                        No. Rekening
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Nasabah
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-3 py-2 text-right"
                                    >
                                        Plafon
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-3 py-2 text-right"
                                    >
                                        Angsuran
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Status Realisasi
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {kredit.data.map((item) => (
                                    <tr
                                        key={item.no_rekening}
                                        className="border-t hover:bg-muted/30"
                                    >
                                        <td className="px-3 py-2 font-mono">
                                            <Link
                                                href={`/kredit/${item.no_rekening}`}
                                                className="text-primary underline"
                                            >
                                                {item.no_rekening}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-2">
                                            {item.nasabah ? (
                                                <>
                                                    <span className="font-mono text-xs text-muted-foreground">
                                                        {
                                                            item.nasabah
                                                                .nasabah_id
                                                        }
                                                    </span>{' '}
                                                    {item.nasabah.nama_nasabah}
                                                </>
                                            ) : (
                                                (item.nasabah_id ?? '-')
                                            )}
                                        </td>
                                        <td className="px-3 py-2 text-right tabular-nums">
                                            {rupiah(item.jml_pinjaman)}
                                        </td>
                                        <td className="px-3 py-2 text-right tabular-nums">
                                            {item.jml_angsuran ?? '-'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {item.tgl_realisasi ? (
                                                tanggal(item.tgl_realisasi)
                                            ) : (
                                                <span className="rounded border border-amber-500/30 bg-amber-500/15 px-1.5 py-0.5 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                                                    Draft
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-3 py-2">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    verify(
                                                        'kredit',
                                                        item.no_rekening,
                                                    )
                                                }
                                                disabled={processing !== null}
                                                className={actionClass}
                                            >
                                                {isProcessing(
                                                    'kredit',
                                                    item.no_rekening,
                                                )
                                                    ? 'Memproses…'
                                                    : 'Verifikasi'}
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {kredit.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-3 py-6 text-center text-muted-foreground"
                                        >
                                            Tidak ada pembiayaan menunggu
                                            verifikasi.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination paginator={kredit} />
                </section>
            </div>
        </>
    );
}

VerificationIndex.layout = {
    breadcrumbs: [{ title: 'Verifikasi Data', href: '/verifikasi' }],
};
