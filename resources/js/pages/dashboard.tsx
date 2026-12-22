import { Head, Link } from '@inertiajs/react';
import { Flash } from '@/components/btm';
import { rupiah, tanggal } from '@/lib/btm';

type Stats = {
    saldo_kas: number;
    total_tabungan: number;
    outstanding_kredit: number;
    jumlah_nasabah: number;
    rekening_tabungan_aktif: number;
    kredit_aktif: number;
    transaksi_hari_ini: { total: number; TAB: number; KRE: number };
};

function StatCard({
    label,
    value,
    sub,
}: {
    label: string;
    value: string;
    sub?: string;
}) {
    return (
        <div className="rounded-xl border bg-card p-4 shadow-xs">
            <div className="text-xs tracking-wide text-muted-foreground uppercase">
                {label}
            </div>
            <div className="mt-1 text-xl font-semibold tabular-nums">
                {value}
            </div>
            {sub && (
                <div className="mt-1 text-xs text-muted-foreground">{sub}</div>
            )}
        </div>
    );
}

export default function Dashboard({
    stats,
    hariIni,
}: {
    stats: Stats;
    hariIni: string;
}) {
    return (
        <>
            <Head title="Dashboard" />
            <div className="p-4">
                <Flash />
                <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h1 className="text-xl font-semibold">Dashboard</h1>
                    <span className="text-sm text-muted-foreground">
                        Per {tanggal(hariIni)}
                    </span>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard
                        label="Saldo Kas (1010101+1010102)"
                        value={rupiah(stats.saldo_kas)}
                    />
                    <StatCard
                        label="Total Tabungan Aktif"
                        value={rupiah(stats.total_tabungan)}
                        sub={`${stats.rekening_tabungan_aktif} rekening`}
                    />
                    <StatCard
                        label="Outstanding Pembiayaan"
                        value={rupiah(stats.outstanding_kredit)}
                        sub={`${stats.kredit_aktif} rekening aktif`}
                    />
                    <StatCard
                        label="Transaksi Hari Ini"
                        value={String(stats.transaksi_hari_ini.total)}
                        sub={`TAB ${stats.transaksi_hari_ini.TAB} · KRE ${stats.transaksi_hari_ini.KRE}`}
                    />
                </div>

                <div className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <Link
                        href="/nasabah"
                        className="rounded-xl border bg-card p-4 text-sm shadow-xs hover:bg-accent focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <div className="font-medium">Nasabah</div>
                        <div className="mt-1 text-2xl font-semibold tabular-nums">
                            {stats.jumlah_nasabah.toLocaleString('id-ID')}
                        </div>
                        <div className="mt-1 text-xs text-muted-foreground">
                            Data master CIF
                        </div>
                    </Link>
                    <Link
                        href="/tabungan"
                        className="rounded-xl border bg-card p-4 text-sm shadow-xs hover:bg-accent focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <div className="font-medium">Tabungan</div>
                        <div className="mt-2 text-xs text-muted-foreground">
                            Rekening, setoran, penarikan, transfer
                        </div>
                    </Link>
                    <Link
                        href="/kredit"
                        className="rounded-xl border bg-card p-4 text-sm shadow-xs hover:bg-accent focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <div className="font-medium">Pembiayaan</div>
                        <div className="mt-2 text-xs text-muted-foreground">
                            Realisasi, angsuran, pelunasan
                        </div>
                    </Link>
                    <Link
                        href="/gl/neraca-percobaan"
                        className="rounded-xl border bg-card p-4 text-sm shadow-xs hover:bg-accent focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <div className="font-medium">Akuntansi (GL)</div>
                        <div className="mt-2 text-xs text-muted-foreground">
                            Neraca percobaan, buku besar, jurnal
                        </div>
                    </Link>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: '/dashboard' }],
};
