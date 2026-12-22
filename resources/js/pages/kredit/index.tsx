import { Head, Link } from '@inertiajs/react';
import {
    Flash,
    PageTitle,
    Pagination,
    btnPrimary,
    inputClass,
} from '@/components/btm';
import { rupiah, tanggal, useAuthUser, type Paginated } from '@/lib/btm';

type Item = {
    no_rekening: string;
    kode_integrasi: string;
    jml_pinjaman: string | number;
    pokok_saldo_akhir: string | number;
    status: number;
    tgl_realisasi: string | null;
    nasabah?: { nasabah_id: string; nama_nasabah: string } | null;
};

export default function KreditIndex({
    items,
    filters,
}: {
    items: Paginated<Item>;
    filters: { q: string; status: string | null };
}) {
    const user = useAuthUser();
    const canTransact = user?.permissions?.includes('kredit.transact') ?? false;

    return (
        <>
            <Head title="Pembiayaan" />
            <div className="p-4">
                <Flash />
                <PageTitle
                    title="Rekening Pembiayaan"
                    action={
                        canTransact ? (
                            <Link href="/kredit/create" className={btnPrimary}>
                                Realisasi Kredit
                            </Link>
                        ) : null
                    }
                />

                <form
                    method="get"
                    action="/kredit"
                    className="mb-4 flex flex-wrap gap-2"
                >
                    <input
                        name="q"
                        aria-label="Cari pembiayaan"
                        defaultValue={filters.q}
                        placeholder="Cari no. rekening / nama nasabah…"
                        className={inputClass + ' max-w-sm'}
                    />
                    <select
                        name="status"
                        aria-label="Status"
                        defaultValue={filters.status ?? ''}
                        className={inputClass + ' max-w-[160px]'}
                    >
                        <option value="">Semua status</option>
                        <option value="1">Aktif</option>
                        <option value="2">Lunas</option>
                    </select>
                    <button type="submit" className={btnPrimary}>
                        Cari
                    </button>
                    {filters.q && (
                        <Link
                            href="/kredit"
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
                                    No. Rekening
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Nasabah
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Integrasi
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
                                    Sisa Pokok
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Status
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Realisasi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {items.data.map((r) => (
                                <tr
                                    key={r.no_rekening}
                                    className="border-t hover:bg-muted/30"
                                >
                                    <td className="px-3 py-2 font-mono">
                                        <Link
                                            href={`/kredit/${r.no_rekening}`}
                                            className="text-primary underline"
                                        >
                                            {r.no_rekening}
                                        </Link>
                                    </td>
                                    <td className="px-3 py-2">
                                        {r.nasabah?.nama_nasabah ?? '-'}
                                    </td>
                                    <td className="px-3 py-2">
                                        {r.kode_integrasi}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {rupiah(r.jml_pinjaman)}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {rupiah(r.pokok_saldo_akhir)}
                                    </td>
                                    <td className="px-3 py-2">
                                        {Number(r.status) === 1
                                            ? 'Aktif'
                                            : 'Lunas'}
                                    </td>
                                    <td className="px-3 py-2">
                                        {tanggal(r.tgl_realisasi)}
                                    </td>
                                </tr>
                            ))}
                            {items.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="px-3 py-6 text-center text-muted-foreground"
                                    >
                                        Tidak ada rekening ditemukan.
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

KreditIndex.layout = {
    breadcrumbs: [{ title: 'Pembiayaan', href: '/kredit' }],
};
