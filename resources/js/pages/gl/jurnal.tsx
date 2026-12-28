import { Head, Link } from '@inertiajs/react';
import {
    PageTitle,
    Pagination,
    btnPrimary,
    inputClass,
} from '@/components/btm';
import { rupiah, tanggal, useAuthUser, type Paginated } from '@/lib/btm';

type Detail = {
    trans_id: number;
    kode_perk: string;
    debet: number;
    kredit: number;
};
type Master = {
    trans_id: number;
    tgl_trans: string;
    kode_jurnal: string;
    no_bukti: string;
    uraian: string;
    modul: string;
    trans_id_source: number;
    userid: number;
    details: Detail[];
};

export default function Jurnal({
    masters,
    dari,
    sampai,
}: {
    masters: Paginated<Master>;
    dari: string;
    sampai: string;
}) {
    const user = useAuthUser();
    const canManageAccounting =
        user?.permissions?.includes('accounting.manage') ?? false;

    return (
        <>
            <Head title="Jurnal Umum" />
            <div className="p-4">
                <PageTitle
                    title="Jurnal Umum"
                    action={
                        canManageAccounting ? (
                            <Link
                                href="/gl/jurnal/create"
                                className={btnPrimary}
                            >
                                Jurnal Manual
                            </Link>
                        ) : null
                    }
                />

                <form
                    method="get"
                    action="/gl/jurnal"
                    className="mb-4 flex flex-wrap items-end gap-2"
                >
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

                <div className="space-y-3">
                    {masters.data.map((m) => (
                        <div
                            key={m.trans_id}
                            className="overflow-hidden rounded-xl border"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2 bg-muted/50 px-3 py-2 text-sm">
                                <div>
                                    <span className="font-mono">
                                        {m.trans_id}
                                    </span>{' '}
                                    · {tanggal(m.tgl_trans)} ·{' '}
                                    <span className="font-medium">
                                        {m.uraian}
                                    </span>
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {m.modul}/
                                    <span className="font-mono">
                                        {m.kode_jurnal}
                                    </span>{' '}
                                    · sumber {m.modul}:
                                    <span className="font-mono">
                                        {m.trans_id_source}
                                    </span>{' '}
                                    · user {m.userid}
                                </div>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead className="text-left text-xs text-muted-foreground">
                                        <tr>
                                            <th
                                                scope="col"
                                                className="px-3 py-1.5"
                                            >
                                                Kode Perkiraan
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-1.5 text-right"
                                            >
                                                Debet
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-1.5 text-right"
                                            >
                                                Kredit
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {m.details.map((d) => (
                                            <tr
                                                key={d.trans_id}
                                                className="border-t"
                                            >
                                                <td className="px-3 py-1.5 font-mono">
                                                    {d.kode_perk}
                                                </td>
                                                <td className="px-3 py-1.5 text-right tabular-nums">
                                                    {d.debet
                                                        ? rupiah(d.debet)
                                                        : '-'}
                                                </td>
                                                <td className="px-3 py-1.5 text-right tabular-nums">
                                                    {d.kredit
                                                        ? rupiah(d.kredit)
                                                        : '-'}
                                                </td>
                                            </tr>
                                        ))}
                                        {m.details.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={3}
                                                    className="px-3 py-6 text-center text-muted-foreground"
                                                >
                                                    Tidak ada detail jurnal.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    ))}
                    {masters.data.length === 0 && (
                        <div className="rounded-xl border px-3 py-6 text-center text-sm text-muted-foreground">
                            Tidak ada jurnal pada periode {tanggal(dari)} s.d.{' '}
                            {tanggal(sampai)}.
                        </div>
                    )}
                </div>

                <Pagination paginator={masters} />
            </div>
        </>
    );
}

Jurnal.layout = {
    breadcrumbs: [
        { title: 'GL', href: '/gl/neraca-percobaan' },
        { title: 'Jurnal', href: '/gl/jurnal' },
    ],
};
