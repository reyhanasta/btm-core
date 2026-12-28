import { Head, router } from '@inertiajs/react';
import {
    ArrowDownLeft,
    ArrowUpRight,
    Banknote,
    ChevronLeft,
    ChevronRight,
    HandCoins,
} from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { rupiah, tanggal } from '@/lib/btm';

type Rincian = { count: number; total: number };

type Stats = {
    saldo_kas: number;
    total_tabungan: number;
    outstanding_kredit: number;
    jumlah_nasabah: number;
    rekening_tabungan_aktif: number;
    kredit_aktif: number;
    arus_neto_tabungan: number;
    pendapatan_hari_ini: number;
    rincian: {
        setoran: Rincian;
        penarikan: Rincian;
        pembiayaan_realisasi: Rincian;
        pembiayaan_angsuran: Rincian;
    };
};

function StatCard({
    label,
    value,
    sub,
    valueClass,
}: {
    label: string;
    value: string;
    sub?: string;
    valueClass?: string;
}) {
    return (
        <div className="rounded-xl border bg-card p-4 shadow-xs">
            <div className="text-xs tracking-wide text-muted-foreground uppercase">
                {label}
            </div>
            <div
                className={cn(
                    'mt-1 text-xl font-semibold tabular-nums',
                    valueClass,
                )}
            >
                {value}
            </div>
            {sub && (
                <div className="mt-1 text-xs text-muted-foreground">{sub}</div>
            )}
        </div>
    );
}

function TransCard({
    label,
    rincian,
    icon,
    tone,
}: {
    label: string;
    rincian: Rincian;
    icon: ReactNode;
    tone: string;
}) {
    return (
        <div className="rounded-xl border bg-card p-4 shadow-xs transition-colors hover:bg-accent/50">
            <div className="flex items-center justify-between gap-2">
                <div className="text-xs tracking-wide text-muted-foreground uppercase">
                    {label}
                </div>
                <div
                    className={`flex size-8 items-center justify-center rounded-lg ${tone}`}
                >
                    {icon}
                </div>
            </div>
            <div className="mt-1 text-xl font-semibold tabular-nums">
                {rupiah(rincian.total)}
            </div>
            <div className="mt-1 text-xs text-muted-foreground tabular-nums">
                {rincian.count.toLocaleString('id-ID')} transaksi
            </div>
        </div>
    );
}

function BarBreakdown({ rincian }: { rincian: Stats['rincian'] }) {
    const rows: { label: string; data: Rincian; tone: string }[] = [
        {
            label: 'Setoran Tabungan',
            data: rincian.setoran,
            tone: 'bg-emerald-500',
        },
        {
            label: 'Penarikan Tabungan',
            data: rincian.penarikan,
            tone: 'bg-rose-500',
        },
        {
            label: 'Pencairan Pembiayaan',
            data: rincian.pembiayaan_realisasi,
            tone: 'bg-sky-500',
        },
        {
            label: 'Angsuran Pembiayaan',
            data: rincian.pembiayaan_angsuran,
            tone: 'bg-amber-500',
        },
    ];
    const max = Math.max(...rows.map((r) => r.data.total), 1);

    return (
        <div className="rounded-xl border bg-card p-4 shadow-xs">
            <div className="text-xs tracking-wide text-muted-foreground uppercase">
                Perbandingan Nilai Transaksi
            </div>
            <div className="mt-3 space-y-3">
                {rows.map((row) => (
                    <div key={row.label}>
                        <div className="flex items-baseline justify-between gap-2 text-sm">
                            <span className="text-muted-foreground">
                                {row.label}
                            </span>
                            <span className="tabular-nums">
                                {rupiah(row.data.total)}
                                <span className="ml-2 text-xs text-muted-foreground">
                                    ({row.data.count.toLocaleString('id-ID')}x)
                                </span>
                            </span>
                        </div>
                        <div className="mt-1 h-2 overflow-hidden rounded-full bg-muted">
                            <div
                                className={`h-full rounded-full ${row.tone} transition-all duration-300`}
                                style={{
                                    width: `${(row.data.total / max) * 100}%`,
                                }}
                            />
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}

function shiftDate(iso: string, days: number): string {
    const d = new Date(iso + 'T00:00:00');
    d.setDate(d.getDate() + days);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(
        d.getDate(),
    ).padStart(2, '0')}`;
}

export default function Dashboard({
    stats,
    hariIni,
    today,
}: {
    stats: Stats;
    hariIni: string;
    today: string;
}) {
    const [busy, setBusy] = useState(false);

    const goTo = (value: string | null) => {
        setBusy(true);
        router.get('/dashboard', value ? { tanggal: value } : {}, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => setBusy(false),
        });
    };

    const isToday = hariIni === today;

    return (
        <>
            <Head title="Dashboard" />
            <div className="p-4">
                <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h1 className="text-xl font-semibold">Dashboard</h1>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Hari sebelumnya"
                            disabled={busy}
                            onClick={() => goTo(shiftDate(hariIni, -1))}
                        >
                            <ChevronLeft />
                        </Button>
                        <Input
                            type="date"
                            value={hariIni}
                            disabled={busy}
                            className="w-40"
                            onChange={(e) =>
                                e.target.value && goTo(e.target.value)
                            }
                        />
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Hari berikutnya"
                            disabled={busy}
                            onClick={() => goTo(shiftDate(hariIni, 1))}
                        >
                            <ChevronRight />
                        </Button>
                        {!isToday && (
                            <Button
                                variant="secondary"
                                size="sm"
                                disabled={busy}
                                onClick={() => goTo(null)}
                            >
                                Hari Ini
                            </Button>
                        )}
                        <span className="text-sm text-muted-foreground">
                            Per {tanggal(hariIni)}
                        </span>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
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
                        label="Duit Beredar (Pembiayaan)"
                        value={rupiah(stats.outstanding_kredit)}
                        sub={`${stats.kredit_aktif} rekening aktif`}
                    />
                    <StatCard
                        label="Arus Neto Tabungan"
                        value={`${stats.arus_neto_tabungan < 0 ? '-' : '+'} ${rupiah(Math.abs(stats.arus_neto_tabungan))}`}
                        valueClass={
                            stats.arus_neto_tabungan < 0
                                ? 'text-rose-600 dark:text-rose-400'
                                : 'text-emerald-600 dark:text-emerald-400'
                        }
                        sub="Setoran − Penarikan hari ini"
                    />
                    <StatCard
                        label="Pendapatan Hari Ini"
                        value={rupiah(stats.pendapatan_hari_ini)}
                        sub="Bunga, denda & biaya adm"
                    />
                </div>

                <div className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <TransCard
                        label="Setoran Tabungan"
                        rincian={stats.rincian.setoran}
                        tone="bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
                        icon={<ArrowDownLeft className="size-4" />}
                    />
                    <TransCard
                        label="Penarikan Tabungan"
                        rincian={stats.rincian.penarikan}
                        tone="bg-rose-500/10 text-rose-600 dark:text-rose-400"
                        icon={<ArrowUpRight className="size-4" />}
                    />
                    <TransCard
                        label="Pencairan Pembiayaan"
                        rincian={stats.rincian.pembiayaan_realisasi}
                        tone="bg-sky-500/10 text-sky-600 dark:text-sky-400"
                        icon={<Banknote className="size-4" />}
                    />
                    <TransCard
                        label="Angsuran Pembiayaan"
                        rincian={stats.rincian.pembiayaan_angsuran}
                        tone="bg-amber-500/10 text-amber-600 dark:text-amber-400"
                        icon={<HandCoins className="size-4" />}
                    />
                </div>

                <div className="mt-4">
                    <BarBreakdown rincian={stats.rincian} />
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: '/dashboard' }],
};
