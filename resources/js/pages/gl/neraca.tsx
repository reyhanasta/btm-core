import { Head, Link } from '@inertiajs/react';
import { PageTitle, btnSecondary } from '@/components/btm';
import { rupiah } from '@/lib/btm';

type AccountRow = {
    kode_perk: string;
    nama_perk: string;
    level_perk: number;
    type_perk: string;
    saldo_akhir: number;
};

type Section = { rows: AccountRow[]; total: number };

function AccountTable({ rows }: { rows: AccountRow[] }) {
    return (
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
                        <th scope="col" className="px-3 py-2 text-right">
                            Saldo
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr
                            key={row.kode_perk}
                            className={
                                'border-t ' +
                                (row.level_perk === 0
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
                                    paddingLeft: `${12 + row.level_perk * 18}px`,
                                }}
                            >
                                {row.nama_perk}
                            </td>
                            <td className="px-3 py-1.5 text-right tabular-nums">
                                {rupiah(row.saldo_akhir)}
                            </td>
                        </tr>
                    ))}
                    {rows.length === 0 && (
                        <tr>
                            <td
                                colSpan={3}
                                className="px-3 py-6 text-center text-muted-foreground"
                            >
                                Belum ada akun.
                            </td>
                        </tr>
                    )}
                </tbody>
            </table>
        </div>
    );
}

export default function Neraca({
    aset,
    kewajiban,
    modal,
    laba_berjalan,
    total_aset,
    total_pasiva,
    selisih,
    seimbang,
}: {
    aset: Section;
    kewajiban: Section;
    modal: Section;
    laba_berjalan: number;
    total_aset: number;
    total_pasiva: number;
    selisih: number;
    seimbang: boolean;
}) {
    return (
        <>
            <Head title="Neraca" />
            <div className="space-y-6 p-4">
                <PageTitle
                    title="Neraca"
                    action={
                        <div className="flex flex-wrap gap-2">
                            <Link href="/gl/laba-rugi" className={btnSecondary}>
                                Laba Rugi
                            </Link>
                            <Link
                                href="/gl/neraca-percobaan"
                                className={btnSecondary}
                            >
                                Neraca Percobaan
                            </Link>
                        </div>
                    }
                />

                <div className="grid gap-3 rounded-xl border bg-card p-4 text-sm sm:grid-cols-3">
                    <div>
                        <div className="text-muted-foreground">Total Aset</div>
                        <div className="font-mono text-lg font-semibold tabular-nums">
                            {rupiah(total_aset)}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">
                            Total Kewajiban + Modal + Laba Berjalan
                        </div>
                        <div className="font-mono text-lg font-semibold tabular-nums">
                            {rupiah(total_pasiva)}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">Status</div>
                        <div
                            className={
                                'font-semibold ' +
                                (seimbang
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : 'text-destructive')
                            }
                        >
                            {seimbang
                                ? 'Seimbang'
                                : `Tidak seimbang (selisih ${rupiah(selisih)})`}
                        </div>
                    </div>
                </div>

                <section>
                    <h2 className="mb-2 font-semibold">
                        Aset — {rupiah(aset.total)}
                    </h2>
                    <AccountTable rows={aset.rows} />
                </section>

                <section>
                    <h2 className="mb-2 font-semibold">
                        Kewajiban — {rupiah(kewajiban.total)}
                    </h2>
                    <AccountTable rows={kewajiban.rows} />
                </section>

                <section>
                    <h2 className="mb-2 font-semibold">
                        Modal — {rupiah(modal.total)}
                    </h2>
                    <AccountTable rows={modal.rows} />
                    <div className="mt-2 flex items-center justify-between rounded-xl border bg-muted/30 px-3 py-2 text-sm">
                        <span>Laba / (Rugi) Tahun Berjalan</span>
                        <span className="font-mono font-semibold tabular-nums">
                            {rupiah(laba_berjalan)}
                        </span>
                    </div>
                </section>

                <p className="text-xs text-muted-foreground">
                    Posisi saldo saat ini dari tabel perkiraan. Administratif
                    dikecualikan dari neraca keuangan.
                </p>
            </div>
        </>
    );
}

Neraca.layout = {
    breadcrumbs: [
        { title: 'GL', href: '/gl/neraca-percobaan' },
        { title: 'Neraca', href: '/gl/neraca' },
    ],
};
