import { Head, Link, router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import {
    PageTitle,
    Pagination,
    btnPrimary,
    inputClass,
} from '@/components/btm';
import { rupiah, tanggal, useAuthUser, type Paginated } from '@/lib/btm';

type Item = {
    no_rekening: string;
    kode_produk: string;
    saldo_akhir: string | number;
    status: number;
    tgl_register: string | null;
    nasabah?: { nasabah_id: string; nama_nasabah: string } | null;
};

export default function TabunganIndex({
    items,
    filters,
}: {
    items: Paginated<Item>;
    filters: { q: string; status: string | null };
}) {
    const user = useAuthUser();
    const canTransact =
        user?.permissions?.includes('tabungan.transact') ?? false;

    const [q, setQ] = useState(filters.q);
    const [status, setStatus] = useState(filters.status ?? '');
    const lastQuery = useRef(`${filters.q}|${filters.status ?? ''}`);
    const timer = useRef<number | null>(null);

    const search = useCallback((nextQ: string, nextStatus: string) => {
        router.get(
            '/tabungan',
            {
                ...(nextQ ? { q: nextQ } : {}),
                ...(nextStatus ? { status: nextStatus } : {}),
            },
            { preserveState: true, preserveScroll: true },
        );
    }, []);

    useEffect(() => {
        const key = `${q}|${status}`;
        if (key === lastQuery.current) {
            return;
        }
        timer.current = window.setTimeout(() => {
            lastQuery.current = key;
            search(q, status);
        }, 300);
        return () => {
            window.clearTimeout(timer.current ?? undefined);
        };
    }, [q, status, search]);

    const flushSearch = () => {
        window.clearTimeout(timer.current ?? undefined);
        lastQuery.current = `${q}|${status}`;
        search(q, status);
    };

    return (
        <>
            <Head title="Tabungan" />
            <div className="p-4">
                <PageTitle
                    title="Rekening Tabungan"
                    action={
                        canTransact ? (
                            <Link
                                href="/tabungan/create"
                                className={btnPrimary}
                            >
                                Buka Rekening
                            </Link>
                        ) : null
                    }
                />

                <div className="mb-4 flex flex-wrap gap-2">
                    <input
                        aria-label="Cari tabungan"
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                flushSearch();
                            }
                        }}
                        placeholder="Cari no. rekening / nama nasabah…"
                        className={inputClass + ' max-w-sm'}
                    />
                    <select
                        aria-label="Status"
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className={inputClass + ' max-w-[160px]'}
                    >
                        <option value="">Semua status</option>
                        <option value="1">Aktif</option>
                        <option value="2">Tutup</option>
                    </select>
                    {(q !== '' || status !== '') && (
                        <Link
                            href="/tabungan"
                            preserveScroll
                            onClick={(e) => {
                                e.preventDefault();
                                setQ('');
                                setStatus('');
                                lastQuery.current = '|';
                                search('', '');
                            }}
                            className="self-center text-sm text-muted-foreground underline"
                        >
                            Reset
                        </Link>
                    )}
                </div>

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
                                    Status
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Dibuka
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
                                            href={`/tabungan/${r.no_rekening}`}
                                            className="text-primary underline"
                                        >
                                            {r.no_rekening}
                                        </Link>
                                    </td>
                                    <td className="px-3 py-2">
                                        {r.nasabah?.nama_nasabah ?? '-'}
                                    </td>
                                    <td className="px-3 py-2">
                                        {r.kode_produk}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {rupiah(r.saldo_akhir)}
                                    </td>
                                    <td className="px-3 py-2">
                                        {Number(r.status) === 1
                                            ? 'Aktif'
                                            : 'Tutup'}
                                    </td>
                                    <td className="px-3 py-2">
                                        {tanggal(r.tgl_register)}
                                    </td>
                                </tr>
                            ))}
                            {items.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={6}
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

TabunganIndex.layout = {
    breadcrumbs: [{ title: 'Tabungan', href: '/tabungan' }],
};
