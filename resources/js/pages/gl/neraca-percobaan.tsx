import { Head, Link } from '@inertiajs/react';
import { PageTitle, inputClass, btnPrimary } from '@/components/btm';
import { rupiah } from '@/lib/btm';

type Row = {
    kode_perk: string;
    nama_perk: string;
    kode_induk: string | null;
    level_perk: number;
    type_perk: string | null;
    saldo_awal: string | number;
    saldo_debet: string | number;
    saldo_kredit: string | number;
    saldo_akhir: string | number;
};

export default function NeracaPercobaan({ rows }: { rows: Row[] }) {
    return (
        <>
            <Head title="Neraca Percobaan" />
            <div className="p-4">
                <PageTitle
                    title="Neraca Percobaan"
                    action={
                        <form
                            method="get"
                            action="/gl/buku-besar"
                            className="flex flex-wrap gap-2"
                        >
                            <select
                                name="kode_perk"
                                className={inputClass + ' max-w-[280px]'}
                            >
                                {rows.map((r) => (
                                    <option
                                        key={r.kode_perk}
                                        value={r.kode_perk}
                                    >
                                        {r.kode_perk} — {r.nama_perk}
                                    </option>
                                ))}
                            </select>
                            <button type="submit" className={btnPrimary}>
                                Buku Besar
                            </button>
                        </form>
                    }
                />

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
                                    Normal
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Saldo Awal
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
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Saldo Akhir
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((r) => (
                                <tr
                                    key={r.kode_perk}
                                    className={
                                        'border-t hover:bg-muted/30 ' +
                                        (Number(r.level_perk) === 0
                                            ? 'bg-muted/40 font-semibold'
                                            : Number(r.level_perk) === 1
                                              ? 'font-medium'
                                              : '')
                                    }
                                >
                                    <td className="px-3 py-1.5 font-mono whitespace-nowrap">
                                        <Link
                                            href={`/gl/buku-besar?kode_perk=${r.kode_perk}`}
                                            className="text-primary underline"
                                        >
                                            {r.kode_perk}
                                        </Link>
                                    </td>
                                    <td
                                        className="px-3 py-1.5"
                                        style={{
                                            paddingLeft: `${12 + Number(r.level_perk) * 18}px`,
                                        }}
                                    >
                                        {r.nama_perk}
                                    </td>
                                    <td className="px-3 py-1.5 text-xs text-muted-foreground">
                                        {r.type_perk ?? '-'}
                                    </td>
                                    <td className="px-3 py-1.5 text-xs">
                                        {['HARTA', 'BIAYA'].includes(
                                            r.type_perk ?? '',
                                        )
                                            ? 'D'
                                            : 'K'}
                                    </td>
                                    <td className="px-3 py-1.5 text-right tabular-nums">
                                        {rupiah(r.saldo_awal)}
                                    </td>
                                    <td className="px-3 py-1.5 text-right tabular-nums">
                                        {rupiah(r.saldo_debet)}
                                    </td>
                                    <td className="px-3 py-1.5 text-right tabular-nums">
                                        {rupiah(r.saldo_kredit)}
                                    </td>
                                    <td className="px-3 py-1.5 text-right font-medium tabular-nums">
                                        {rupiah(r.saldo_akhir)}
                                    </td>
                                </tr>
                            ))}
                            {rows.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={8}
                                        className="px-3 py-6 text-center text-muted-foreground"
                                    >
                                        Tidak ada akun ditemukan.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <p className="mt-2 text-xs text-muted-foreground">
                    Saldo akhir = saldo kumulatif yang dipelihara trigger legacy
                    (proc AccPerkiraanPostSaldoDK). Akun induk = roll-up
                    turunan.
                </p>
            </div>
        </>
    );
}

NeracaPercobaan.layout = {
    breadcrumbs: [
        { title: 'GL', href: '/gl/neraca-percobaan' },
        { title: 'Neraca Percobaan', href: '/gl/neraca-percobaan' },
    ],
};
