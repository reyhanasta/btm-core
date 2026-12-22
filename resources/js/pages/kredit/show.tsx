import { Head, Link, useForm } from '@inertiajs/react';
import {
    Flash,
    Field,
    FormError,
    PageTitle,
    Pagination,
    btnPrimary,
    btnSecondary,
    inputClass,
} from '@/components/btm';
import { rupiah, tanggal, useAuthUser, type Paginated } from '@/lib/btm';

type Kredit = {
    no_rekening: string;
    nasabah_id: string;
    kode_integrasi: string;
    type_kredit: string;
    jml_pinjaman: string | number;
    pokok_saldo_akhir: string | number;
    suku_bunga_per_tahun: string | number;
    jml_angsuran: number;
    periode_angsuran: number;
    tgl_realisasi: string | null;
    tgl_jatuh_tempo: string | null;
    tgl_lunas: string | null;
    status: number;
    nasabah?: { nasabah_id: string; nama_nasabah: string } | null;
};

type Trans = {
    kretrans_id: number;
    tgl_trans: string | null;
    jam: string | null;
    kode_trans: string;
    angsuran_ke: number | null;
    pokok: string | number;
    bunga: string | number;
    denda: string | number;
    kuitansi: string | null;
    keterangan: string | null;
};

const KODE_KRE: Record<string, string> = {
    '100': 'Pencairan Tunai',
    '300': 'Angsuran Tunai',
};

export default function KreditShow({
    kredit,
    trans,
    integrasi,
    angsuran_terakhir,
}: {
    kredit: Kredit;
    trans: Paginated<Trans>;
    integrasi: { kode_integrasi: string; deskripsi_integrasi: string } | null;
    angsuran_terakhir: number;
}) {
    const user = useAuthUser();
    const canTransact = user?.permissions?.includes('kredit.transact') ?? false;
    const aktif = Number(kredit.status) === 1;

    const form = useForm({ pokok: '', bunga: '', denda: '' });
    const { data, setData, errors, processing } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(`/kredit/${kredit.no_rekening}/angsuran`, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('pokok', 'bunga', 'denda');
                form.clearErrors();
            },
        });
    };

    return (
        <>
            <Head title={`Kredit ${kredit.no_rekening}`} />
            <div className="p-4">
                <Flash />
                <PageTitle
                    title={`Pembiayaan ${kredit.no_rekening}`}
                    action={
                        <Link href="/kredit" className={btnSecondary}>
                            Kembali
                        </Link>
                    }
                />

                <div className="mb-4 grid gap-3 rounded-xl border bg-card p-4 text-sm sm:grid-cols-4">
                    <div>
                        <div className="text-muted-foreground">Nasabah</div>
                        <div className="font-medium">
                            {kredit.nasabah ? (
                                <Link
                                    href={`/nasabah/${kredit.nasabah.nasabah_id}`}
                                    className="text-primary underline"
                                >
                                    {kredit.nasabah.nasabah_id} —{' '}
                                    {kredit.nasabah.nama_nasabah}
                                </Link>
                            ) : (
                                kredit.nasabah_id
                            )}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">
                            Akad / integrasi
                        </div>
                        <div className="font-medium">
                            {kredit.kode_integrasi} —{' '}
                            {integrasi?.deskripsi_integrasi ?? '-'} (type{' '}
                            {kredit.type_kredit})
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">Status</div>
                        <div className="font-medium">
                            {aktif ? 'Aktif' : 'Lunas'}
                            {kredit.tgl_lunas
                                ? ` (${tanggal(kredit.tgl_lunas)})`
                                : ''}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">Plafon</div>
                        <div className="font-semibold tabular-nums">
                            {rupiah(kredit.jml_pinjaman)}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">Sisa pokok</div>
                        <div className="text-lg font-semibold tabular-nums">
                            {rupiah(kredit.pokok_saldo_akhir)}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">
                            Margin / tahun
                        </div>
                        <div className="font-medium">
                            {Number(kredit.suku_bunga_per_tahun ?? 0).toFixed(
                                2,
                            )}
                            %
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">Tenor</div>
                        <div className="font-medium">
                            {kredit.jml_angsuran} × {kredit.periode_angsuran}{' '}
                            bulan
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">
                            Realisasi / Jatuh tempo
                        </div>
                        <div className="font-medium">
                            {tanggal(kredit.tgl_realisasi)} /{' '}
                            {tanggal(kredit.tgl_jatuh_tempo)}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">
                            Angsuran terakhir
                        </div>
                        <div className="font-medium">
                            Ke-{angsuran_terakhir}
                        </div>
                    </div>
                </div>

                {canTransact && aktif && (
                    <form
                        onSubmit={submit}
                        className="mb-4 max-w-2xl rounded-xl border bg-card p-4"
                    >
                        <div className="mb-3 font-medium">
                            Pembayaran Angsuran Tunai
                        </div>
                        <FormError
                            error={(errors as Record<string, string>).btm}
                        />
                        <div className="grid gap-3 sm:grid-cols-3">
                            <Field label="Pokok *" error={errors.pokok}>
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={data.pokok}
                                    onChange={(e) =>
                                        setData('pokok', e.target.value)
                                    }
                                    className={inputClass}
                                    required
                                />
                            </Field>
                            <Field label="Margin / bunga" error={errors.bunga}>
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={data.bunga}
                                    onChange={(e) =>
                                        setData('bunga', e.target.value)
                                    }
                                    className={inputClass}
                                />
                            </Field>
                            <Field label="Denda" error={errors.denda}>
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={data.denda}
                                    onChange={(e) =>
                                        setData('denda', e.target.value)
                                    }
                                    className={inputClass}
                                />
                            </Field>
                        </div>
                        <p className="mt-2 text-xs text-muted-foreground">
                            Total bayar:{' '}
                            <span className="font-medium tabular-nums">
                                {rupiah(
                                    [data.pokok, data.bunga, data.denda]
                                        .map((v) =>
                                            Math.round(Number(v || 0) * 100),
                                        )
                                        .reduce((a, b) => a + b, 0) / 100,
                                )}
                            </span>
                            . Isi pokok = sisa pokok (
                            {rupiah(kredit.pokok_saldo_akhir)}) untuk pelunasan.
                        </p>
                        <button
                            type="submit"
                            className={btnPrimary + ' mt-3'}
                            disabled={processing}
                        >
                            {processing ? 'Menyimpan…' : 'Bayar Angsuran'}
                        </button>
                    </form>
                )}

                <h2 className="mb-2 font-semibold">Riwayat Transaksi</h2>
                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th scope="col" className="px-3 py-2">
                                    Tanggal
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Kode
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Jenis
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Ke
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Pokok
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Margin
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Denda
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Keterangan
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Kuitansi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {trans.data.map((t) => (
                                <tr
                                    key={t.kretrans_id}
                                    className="border-t hover:bg-muted/30"
                                >
                                    <td className="px-3 py-2 whitespace-nowrap">
                                        {tanggal(t.tgl_trans)}{' '}
                                        {t.jam?.slice(0, 5) ?? ''}
                                    </td>
                                    <td className="px-3 py-2 font-mono">
                                        {t.kode_trans}
                                    </td>
                                    <td className="px-3 py-2">
                                        {KODE_KRE[t.kode_trans] ??
                                            `Kode ${t.kode_trans}`}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {t.angsuran_ke ?? '-'}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {rupiah(t.pokok)}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {rupiah(t.bunga)}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {rupiah(t.denda)}
                                    </td>
                                    <td className="max-w-[260px] px-3 py-2">
                                        {t.keterangan ?? '-'}
                                    </td>
                                    <td className="px-3 py-2">
                                        <Link
                                            href={`/kuitansi/kre/${t.kretrans_id}`}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="font-mono text-primary underline"
                                        >
                                            {t.kuitansi || 'cetak'}
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                            {trans.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={9}
                                        className="px-3 py-6 text-center text-muted-foreground"
                                    >
                                        Belum ada transaksi.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <Pagination paginator={trans} />
            </div>
        </>
    );
}

KreditShow.layout = {
    breadcrumbs: [{ title: 'Pembiayaan', href: '/kredit' }],
};
