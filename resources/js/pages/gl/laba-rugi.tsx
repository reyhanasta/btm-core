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

export default function LabaRugi({
    pendapatan,
    biaya,
    laba_bersih,
}: {
    pendapatan: Section;
    biaya: Section;
    laba_bersih: number;
}) {
    return (
        <>
            <Head title="Laba Rugi" />
            <div className="space-y-6 p-4">
                <PageTitle
                    title="Laporan Laba Rugi"
                    action={
                        <div className="flex flex-wrap gap-2">
                            <Link href="/gl/neraca" className={btnSecondary}>
                                Neraca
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

                <section>
                    <h2 className="mb-2 font-semibold">
                        Pendapatan — {rupiah(pendapatan.total)}
                    </h2>
                    <AccountTable rows={pendapatan.rows} />
                </section>

                <section>
                    <h2 className="mb-2 font-semibold">
                        Biaya — {rupiah(biaya.total)}
                    </h2>
                    <AccountTable rows={biaya.rows} />
                </section>

                <div className="flex items-center justify-between rounded-xl border bg-card px-4 py-3 text-base font-semibold">
                    <span>Laba / (Rugi) Bersih</span>
                    <span
                        className={
                            'font-mono tabular-nums ' +
                            (laba_bersih < 0 ? 'text-destructive' : '')
                        }
                    >
                        {rupiah(laba_bersih)}
                    </span>
                </div>

                <p className="text-xs text-muted-foreground">
                    Posisi saldo saat ini dari tabel perkiraan. Setelah tutup
                    buku, saldo pendapatan/biaya dinihilkan ke akun laba
                    ditahan.
                </p>
            </div>
        </>
    );
}

LabaRugi.layout = {
    breadcrumbs: [
        { title: 'GL', href: '/gl/neraca-percobaan' },
        { title: 'Laba Rugi', href: '/gl/laba-rugi' },
    ],
};
