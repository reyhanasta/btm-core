import { Head } from '@inertiajs/react';
import { PageTitle, btnPrimary, inputClass } from '@/components/btm';
import { rupiah, tanggal } from '@/lib/btm';

type Akun = { kode_perk: string; nama_perk: string };
type Perkiraan = {
    kode_perk: string;
    nama_perk: string;
    type_perk: string | null;
    saldo_akhir: number;
};
type Row = {
    trans_id: number;
    master_id: number;
    tgl_trans: string;
    kode_jurnal: string;
    modul: string;
    trans_id_source: number;
    uraian: string;
    debet: number;
    kredit: number;
    saldo: number;
};

export default function BukuBesar({
    akun,
    kode_perk,
    perkiraan,
    dari,
    sampai,
    rows,
}: {
    akun: Akun[];
    kode_perk: string;
    perkiraan: Perkiraan | null;
    dari: string;
    sampai: string;
    rows: Row[];
}) {
    return (
        <>
            <Head title="Buku Besar" />
            <div className="p-4">
                <PageTitle title="Buku Besar" />

                <form
                    method="get"
                    action="/gl/buku-besar"
                    className="mb-4 flex flex-wrap items-end gap-2"
                >
                    <div>
                        <label className="mb-1 block text-xs text-muted-foreground">
                            Akun perkiraan
                        </label>
                        <select
                            name="kode_perk"
                            defaultValue={kode_perk}
                            className={inputClass + ' max-w-[300px]'}
                        >
                            <option value="">- pilih akun -</option>
                            {akun.map((a) => (
                                <option key={a.kode_perk} value={a.kode_perk}>
                                    {a.kode_perk} — {a.nama_perk}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <label className="mb-1 block text-xs text-muted-foreground">
                            Dari
                        </label>
                        <input
                            type="date"
                            name="dari"
                            defaultValue={dari}
                            className={inputClass}
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs text-muted-foreground">
                            Sampai
                        </label>
                        <input
                            type="date"
                            name="sampai"
                            defaultValue={sampai}
                            className={inputClass}
                        />
                    </div>
                    <button type="submit" className={btnPrimary}>
                        Tampilkan
                    </button>
                </form>

                {perkiraan && (
                    <div className="mb-3 flex flex-wrap gap-6 text-sm">
                        <div>
                            <span className="text-muted-foreground">Akun:</span>{' '}
                            <span className="font-mono">
                                {perkiraan.kode_perk}
                            </span>{' '}
                            — {perkiraan.nama_perk} ({perkiraan.type_perk})
                        </div>
                        <div>
                            <span className="text-muted-foreground">
                                Saldo akhir akun (semua periode):
                            </span>{' '}
                            <span className="font-semibold tabular-nums">
                                {rupiah(perkiraan.saldo_akhir)}
                            </span>
                        </div>
                    </div>
                )}

                {kode_perk !== '' && (
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    <th scope="col" className="px-3 py-2">
                                        Tanggal
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Modul / Jurnal
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        No. Jurnal
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Uraian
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
                                        Saldo Berjalan (D−K)
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((r) => (
                                    <tr
                                        key={r.trans_id}
                                        className="border-t hover:bg-muted/30"
                                    >
                                        <td className="px-3 py-2 whitespace-nowrap">
                                            {tanggal(r.tgl_trans)}
                                        </td>
                                        <td className="px-3 py-2 font-mono text-xs">
                                            {r.modul}/{r.kode_jurnal}
                                        </td>
                                        <td className="px-3 py-2 font-mono text-xs">
                                            {r.master_id}·{r.trans_id_source}
                                        </td>
                                        <td className="max-w-[380px] px-3 py-2">
                                            {r.uraian}
                                        </td>
                                        <td className="px-3 py-2 text-right tabular-nums">
                                            {r.debet ? rupiah(r.debet) : '-'}
                                        </td>
                                        <td className="px-3 py-2 text-right tabular-nums">
                                            {r.kredit ? rupiah(r.kredit) : '-'}
                                        </td>
                                        <td className="px-3 py-2 text-right font-medium tabular-nums">
                                            {rupiah(r.saldo)}
                                        </td>
                                    </tr>
                                ))}
                                {rows.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="px-3 py-6 text-center text-muted-foreground"
                                        >
                                            Tidak ada mutasi akun ini pada
                                            periode {tanggal(dari)} s.d.{' '}
                                            {tanggal(sampai)}.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}

BukuBesar.layout = {
    breadcrumbs: [
        { title: 'GL', href: '/gl/neraca-percobaan' },
        { title: 'Buku Besar', href: '/gl/buku-besar' },
    ],
};
