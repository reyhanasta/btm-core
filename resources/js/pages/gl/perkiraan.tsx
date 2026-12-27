import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { PageTitle, btnPrimary, inputClass } from '@/components/btm';
import { rupiah } from '@/lib/btm';

type Row = {
    kode_perk: string;
    nama_perk: string;
    kode_induk: string | null;
    level_perk: number;
    type_perk: string | null;
    g_or_d: string | null;
    d_or_k: string | null;
    is_bank: string | null;
    saldo_awal: string | number | null;
    saldo_akhir: string | number | null;
};

export default function PerkiraanIndex({
    rows,
    filters,
}: {
    rows: Row[];
    filters: { q: string };
}) {
    const [deleting, setDeleting] = useState<string | null>(null);

    const destroy = (row: Row) => {
        if (
            !window.confirm(
                `Hapus akun perkiraan ${row.kode_perk} — ${row.nama_perk}?`,
            )
        ) {
            return;
        }

        setDeleting(row.kode_perk);
        router.delete(`/gl/perkiraan/${encodeURIComponent(row.kode_perk)}`, {
            preserveScroll: true,
            onFinish: () => setDeleting(null),
        });
    };

    return (
        <>
            <Head title="Perkiraan (COA)" />
            <div className="p-4">
                <PageTitle
                    title="Perkiraan (COA)"
                    action={
                        <Link
                            href="/gl/perkiraan/create"
                            className={btnPrimary}
                        >
                            Tambah Akun
                        </Link>
                    }
                />

                <form
                    method="get"
                    action="/gl/perkiraan"
                    className="mb-4 flex flex-wrap gap-2"
                >
                    <input
                        name="q"
                        defaultValue={filters.q}
                        aria-label="Cari akun perkiraan"
                        placeholder="Cari kode / nama akun…"
                        className={inputClass + ' max-w-sm'}
                    />
                    <button type="submit" className={btnPrimary}>
                        Cari
                    </button>
                    {filters.q && (
                        <Link
                            href="/gl/perkiraan"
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
                                    Kode
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Nama Akun
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Tipe
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Grup/Detail
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Normal
                                </th>
                                <th className="px-3 py-2 text-right">
                                    Saldo Akhir
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((row) => (
                                <tr
                                    key={row.kode_perk}
                                    className={
                                        'border-t hover:bg-muted/30 ' +
                                        (Number(row.level_perk) === 0
                                            ? 'bg-muted/40 font-semibold'
                                            : '')
                                    }
                                >
                                    <td className="px-3 py-1.5 font-mono whitespace-nowrap">
                                        <Link
                                            href={`/gl/buku-besar?kode_perk=${row.kode_perk}`}
                                            className="text-primary underline"
                                        >
                                            {row.kode_perk}
                                        </Link>
                                    </td>
                                    <td
                                        className="px-3 py-1.5"
                                        style={{
                                            paddingLeft: `${12 + Number(row.level_perk) * 18}px`,
                                        }}
                                    >
                                        {row.nama_perk}
                                        {row.is_bank === 'T' && (
                                            <span className="ml-2 rounded border px-1 text-[10px] text-muted-foreground">
                                                BANK
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-3 py-1.5 text-xs text-muted-foreground">
                                        {row.type_perk ?? '-'}
                                    </td>
                                    <td className="px-3 py-1.5 text-xs">
                                        {row.g_or_d === 'G'
                                            ? 'Grup'
                                            : row.g_or_d === 'D'
                                              ? 'Detail'
                                              : '-'}
                                    </td>
                                    <td className="px-3 py-1.5 text-xs">
                                        {row.d_or_k === 'D'
                                            ? 'Debet'
                                            : row.d_or_k === 'K'
                                              ? 'Kredit'
                                              : ['HARTA', 'BIAYA'].includes(
                                                      row.type_perk ?? '',
                                                  )
                                                ? 'Debet'
                                                : 'Kredit'}
                                    </td>
                                    <td className="px-3 py-1.5 text-right tabular-nums">
                                        {rupiah(row.saldo_akhir)}
                                    </td>
                                    <td className="px-3 py-1.5">
                                        <div className="flex flex-wrap items-center gap-3">
                                            <Link
                                                href={`/gl/perkiraan/${encodeURIComponent(row.kode_perk)}/edit`}
                                                className="text-primary underline"
                                            >
                                                Edit
                                            </Link>
                                            <button
                                                type="button"
                                                onClick={() => destroy(row)}
                                                disabled={deleting !== null}
                                                className="text-destructive underline disabled:opacity-50"
                                            >
                                                {deleting === row.kode_perk
                                                    ? 'Menghapus…'
                                                    : 'Hapus'}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {rows.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="px-3 py-6 text-center text-muted-foreground"
                                    >
                                        Tidak ada akun perkiraan ditemukan.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

PerkiraanIndex.layout = {
    breadcrumbs: [
        { title: 'GL', href: '/gl/neraca-percobaan' },
        { title: 'Perkiraan (COA)', href: '/gl/perkiraan' },
    ],
};
