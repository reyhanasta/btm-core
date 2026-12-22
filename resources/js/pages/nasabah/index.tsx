import { Head, Link } from '@inertiajs/react';
import {
    Flash,
    PageTitle,
    Pagination,
    btnPrimary,
    inputClass,
} from '@/components/btm';
import { tanggal, useAuthUser, type Paginated } from '@/lib/btm';

type Item = {
    nasabah_id: string;
    nama_nasabah: string;
    alamat: string | null;
    telpon: string | null;
    jenis_kelamin: string | null;
    kota_kab: string | null;
    propinsi: string | null;
    tgl_register: string | null;
    tabung_count: number;
    kredit_count: number;
};

export default function NasabahIndex({
    items,
    q,
}: {
    items: Paginated<Item>;
    q: string;
}) {
    const user = useAuthUser();
    const canManageNasabah =
        user?.permissions?.includes('nasabah.manage') ?? false;

    return (
        <>
            <Head title="Nasabah" />
            <div className="p-4">
                <Flash />
                <PageTitle
                    title="Nasabah"
                    action={
                        canManageNasabah ? (
                            <Link href="/nasabah/create" className={btnPrimary}>
                                Tambah Nasabah
                            </Link>
                        ) : null
                    }
                />

                <form
                    method="get"
                    action="/nasabah"
                    className="mb-4 flex flex-wrap gap-2"
                >
                    <input
                        name="q"
                        defaultValue={q}
                        aria-label="Cari nasabah"
                        placeholder="Cari nama / ID nasabah…"
                        className={inputClass + ' max-w-sm'}
                    />
                    <button type="submit" className={btnPrimary}>
                        Cari
                    </button>
                    {q && (
                        <Link
                            href="/nasabah"
                            preserveScroll
                            className="self-center text-sm text-muted-foreground underline"
                        >
                            Reset
                        </Link>
                    )}
                </form>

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
                                    Telpon
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Kota
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    JK
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Tabungan
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Kredit
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Terdaftar
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {items.data.map((n) => (
                                <tr
                                    key={n.nasabah_id}
                                    className="border-t hover:bg-muted/30"
                                >
                                    <td className="px-3 py-2 font-mono">
                                        <Link
                                            href={`/nasabah/${n.nasabah_id}`}
                                            className="text-primary underline"
                                        >
                                            {n.nasabah_id}
                                        </Link>
                                    </td>
                                    <td className="px-3 py-2">
                                        {n.nama_nasabah}
                                    </td>
                                    <td
                                        className="max-w-[220px] truncate px-3 py-2"
                                        title={n.alamat ?? undefined}
                                    >
                                        {n.alamat ?? '-'}
                                    </td>
                                    <td className="px-3 py-2">
                                        {n.telpon ?? '-'}
                                    </td>
                                    <td className="px-3 py-2">
                                        {n.kota_kab ?? '-'}
                                    </td>
                                    <td className="px-3 py-2">
                                        {n.jenis_kelamin ?? '-'}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {n.tabung_count}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {n.kredit_count}
                                    </td>
                                    <td className="px-3 py-2">
                                        {tanggal(n.tgl_register)}
                                    </td>
                                </tr>
                            ))}
                            {items.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={9}
                                        className="px-3 py-6 text-center text-muted-foreground"
                                    >
                                        Tidak ada nasabah ditemukan.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={items} />
            </div>
        </>
    );
}

NasabahIndex.layout = {
    breadcrumbs: [{ title: 'Nasabah', href: '/nasabah' }],
};
