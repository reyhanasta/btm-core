import { Head, Link, router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { FormError, PageTitle, Pagination, inputClass } from '@/components/btm';
import { KODE_TAB, rupiah, tanggal, type Paginated } from '@/lib/btm';

type Item = {
    tabtrans_id: number;
    no_rekening: string;
    nama_nasabah: string;
    tgl_trans: string;
    jam: string | null;
    kode_trans: string;
    keterangan: string | null;
    kuitansi: string | null;
    no_rekening_vs: string | null;
    debit: number;
    kredit: number;
};

const monthStart = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-01`;
};

const todayStr = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

export default function TabunganTransactions({
    items,
    total_debit,
    total_kredit,
    total_net,
    filters,
}: {
    items: Paginated<Item>;
    total_debit: number;
    total_kredit: number;
    total_net: number;
    filters: { q: string; dari: string; sampai: string };
}) {
    const errors = usePage().props.errors as Record<string, string>;
    const [q, setQ] = useState(filters.q);
    const [dari, setDari] = useState(filters.dari);
    const [sampai, setSampai] = useState(filters.sampai);
    const lastQuery = useRef(`${filters.q}|${filters.dari}|${filters.sampai}`);
    const timer = useRef<number | null>(null);

    const defaultDari = monthStart();
    const defaultSampai = todayStr();

    const search = useCallback(
        (nextQ: string, nextDari: string, nextSampai: string) => {
            router.get(
                '/tabungan/transactions',
                {
                    ...(nextQ ? { q: nextQ } : {}),
                    dari: nextDari,
                    sampai: nextSampai,
                },
                { preserveState: true, preserveScroll: true },
            );
        },
        [],
    );

    useEffect(() => {
        const key = `${q}|${dari}|${sampai}`;
        if (key === lastQuery.current) {
            return;
        }
        timer.current = window.setTimeout(() => {
            lastQuery.current = key;
            search(q, dari, sampai);
        }, 300);
        return () => {
            window.clearTimeout(timer.current ?? undefined);
        };
    }, [q, dari, sampai, search]);

    const flushSearch = () => {
        window.clearTimeout(timer.current ?? undefined);
        lastQuery.current = `${q}|${dari}|${sampai}`;
        search(q, dari, sampai);
    };

    return (
        <>
            <Head title="Transaksi Tabungan" />
            <div className="p-4">
                <PageTitle title="Transaksi Tabungan" />

                <FormError error={errors.btm} />

                <div className="mb-4 flex flex-wrap gap-2">
                    <input
                        aria-label="Cari transaksi"
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                flushSearch();
                            }
                        }}
                        placeholder="Cari no. rekening / nasabah / kuitansi…"
                        className={inputClass + ' max-w-sm'}
                    />
                    <input
                        type="date"
                        aria-label="Dari"
                        value={dari}
                        onChange={(e) => setDari(e.target.value)}
                        className={inputClass + ' max-w-[170px]'}
                    />
                    <input
                        type="date"
                        aria-label="Sampai"
                        value={sampai}
                        onChange={(e) => setSampai(e.target.value)}
                        className={inputClass + ' max-w-[170px]'}
                    />
                    {(q !== '' ||
                        dari !== defaultDari ||
                        sampai !== defaultSampai) && (
                        <Link
                            href="/tabungan/transactions"
                            preserveScroll
                            onClick={(e) => {
                                e.preventDefault();
                                const nextDari = monthStart();
                                const nextSampai = todayStr();
                                setQ('');
                                setDari(nextDari);
                                setSampai(nextSampai);
                                lastQuery.current = `|${nextDari}|${nextSampai}`;
                                search('', nextDari, nextSampai);
                            }}
                            className="self-center text-sm text-muted-foreground underline"
                        >
                            Reset
                        </Link>
                    )}
                </div>

                <div className="mb-4 flex flex-wrap gap-x-6 rounded-xl border px-3 py-2 text-sm">
                    <div>
                        <span className="text-muted-foreground">
                            Total Debet:
                        </span>{' '}
                        <span className="tabular-nums">
                            {rupiah(total_debit)}
                        </span>
                    </div>
                    <div>
                        <span className="text-muted-foreground">
                            Total Kredit:
                        </span>{' '}
                        <span className="tabular-nums">
                            {rupiah(total_kredit)}
                        </span>
                    </div>
                    <div>
                        <span className="text-muted-foreground">Net:</span>{' '}
                        <span className="tabular-nums">
                            {rupiah(total_net)}
                        </span>
                    </div>
                </div>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    No
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Tanggal
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Jam
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    No. Rekening
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Nasabah
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Kode
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Keterangan
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Kuitansi
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Debet
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Kredit
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {items.data.map((m, i) => (
                                <tr
                                    key={m.tabtrans_id}
                                    className="border-t hover:bg-muted/30"
                                >
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {items.total -
                                            (items.from ?? 1) +
                                            1 -
                                            i}
                                    </td>
                                    <td className="px-3 py-2 whitespace-nowrap">
                                        {tanggal(m.tgl_trans)}
                                    </td>
                                    <td className="px-3 py-2 font-mono">
                                        {m.jam ?? '-'}
                                    </td>
                                    <td className="px-3 py-2 whitespace-nowrap">
                                        <Link
                                            href={`/tabungan/${m.no_rekening}`}
                                            className="font-mono text-primary underline"
                                        >
                                            {m.no_rekening}
                                        </Link>
                                    </td>
                                    <td className="px-3 py-2">
                                        {m.nama_nasabah}
                                    </td>
                                    <td className="px-3 py-2">
                                        {KODE_TAB[m.kode_trans] ??
                                            `Kode ${m.kode_trans}`}
                                    </td>
                                    <td className="max-w-[340px] px-3 py-2">
                                        {m.keterangan ?? '-'}
                                        {m.no_rekening_vs ? (
                                            <span className="text-muted-foreground">
                                                {' '}
                                                → {m.no_rekening_vs}
                                            </span>
                                        ) : null}
                                    </td>
                                    <td className="px-3 py-2">
                                        <Link
                                            href={`/kuitansi/tab/${m.tabtrans_id}`}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="font-mono text-primary underline"
                                        >
                                            {m.kuitansi || 'cetak'}
                                        </Link>
                                    </td>
                                    <td className="px-3 py-2 text-right text-red-600 tabular-nums">
                                        {Number(m.debit) > 0
                                            ? rupiah(m.debit)
                                            : ''}
                                    </td>
                                    <td className="px-3 py-2 text-right text-green-700 tabular-nums dark:text-green-400">
                                        {Number(m.kredit) > 0
                                            ? rupiah(m.kredit)
                                            : ''}
                                    </td>
                                </tr>
                            ))}
                            {items.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={10}
                                        className="px-3 py-6 text-center text-muted-foreground"
                                    >
                                        Tidak ada transaksi pada periode{' '}
                                        {tanggal(dari)} s.d. {tanggal(sampai)}.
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

TabunganTransactions.layout = {
    breadcrumbs: [
        { title: 'Tabungan', href: '/tabungan' },
        { title: 'Transaksi Tabungan', href: '/tabungan/transactions' },
    ],
};
