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

type Tabung = {
    no_rekening: string;
    nasabah_id: string;
    kode_produk: string;
    suku_bunga: string | number;
    saldo_akhir: string | number;
    status: number;
    tgl_register: string | null;
    last_tgl_trans: string | null;
    nasabah?: { nasabah_id: string; nama_nasabah: string } | null;
};

type Mutasi = {
    tabtrans_id: number;
    tgl_trans: string | null;
    jam: string | null;
    kode_trans: string;
    my_kode_trans: number;
    pokok: string | number;
    adm: string | number;
    kuitansi: string | null;
    keterangan: string | null;
    tob: string | null;
    no_rekening_vs: string | null;
};

const KODE_TAB: Record<string, string> = {
    '100': 'Setoran Tunai',
    '200': 'Penarikan Tunai',
    '104': 'Setoran OB (transfer masuk)',
    '204': 'Penarikan OB (transfer keluar)',
};

export default function TabunganShow({
    tabung,
    mutasi,
    produk,
}: {
    tabung: Tabung;
    mutasi: Paginated<Mutasi>;
    produk: {
        kode_produk: string;
        deskripsi_produk: string;
        saldo_minimum_default: string | number;
    } | null;
}) {
    const user = useAuthUser();
    const canTransact =
        user?.permissions?.includes('tabungan.transact') ?? false;
    const aktif = Number(tabung.status) === 1;

    const setor = useForm({ nominal: '' });
    const tarik = useForm({ nominal: '' });
    const transfer = useForm({
        dari_rekening: tabung.no_rekening,
        ke_rekening: '',
        nominal: '',
    });

    const setorError = (setor.errors as Record<string, string>).btm;
    const tarikError = (tarik.errors as Record<string, string>).btm;
    const transferError = (transfer.errors as Record<string, string>).btm;

    return (
        <>
            <Head title={`Tabungan ${tabung.no_rekening}`} />
            <div className="p-4">
                <Flash />
                <PageTitle
                    title={`Rekening ${tabung.no_rekening}`}
                    action={
                        <Link href="/tabungan" className={btnSecondary}>
                            Kembali
                        </Link>
                    }
                />

                <div className="mb-4 grid gap-3 rounded-xl border bg-card p-4 text-sm sm:grid-cols-4">
                    <div>
                        <div className="text-muted-foreground">Nasabah</div>
                        <div className="font-medium">
                            {tabung.nasabah ? (
                                <Link
                                    href={`/nasabah/${tabung.nasabah.nasabah_id}`}
                                    className="text-primary underline"
                                >
                                    {tabung.nasabah.nasabah_id} —{' '}
                                    {tabung.nasabah.nama_nasabah}
                                </Link>
                            ) : (
                                tabung.nasabah_id
                            )}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">Produk</div>
                        <div className="font-medium">
                            {tabung.kode_produk} —{' '}
                            {produk?.deskripsi_produk ?? '-'}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">Status</div>
                        <div className="font-medium">
                            {aktif ? 'Aktif' : 'Tutup'}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">Saldo akhir</div>
                        <div className="text-lg font-semibold tabular-nums">
                            {rupiah(tabung.saldo_akhir)}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">Bagi hasil</div>
                        <div className="font-medium">
                            {Number(tabung.suku_bunga ?? 0).toFixed(2)}%
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">Dibuka</div>
                        <div className="font-medium">
                            {tanggal(tabung.tgl_register)}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">
                            Transaksi terakhir
                        </div>
                        <div className="font-medium">
                            {tanggal(tabung.last_tgl_trans)}
                        </div>
                    </div>
                    <div>
                        <div className="text-muted-foreground">
                            Saldo minimum
                        </div>
                        <div className="font-medium">
                            {rupiah(produk?.saldo_minimum_default ?? 0)}
                        </div>
                    </div>
                </div>

                {canTransact && aktif && (
                    <div className="mb-4 grid gap-4 lg:grid-cols-3">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                setor.post(
                                    `/tabungan/${tabung.no_rekening}/setoran`,
                                    {
                                        preserveScroll: true,
                                        onSuccess: () => setor.reset('nominal'),
                                    },
                                );
                            }}
                            className="rounded-xl border bg-card p-4"
                        >
                            <div className="mb-2 font-medium">
                                Setoran Tunai
                            </div>
                            <FormError error={setorError} />
                            <Field
                                label="Nominal setoran"
                                error={setor.errors.nominal}
                            >
                                <input
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    value={setor.data.nominal}
                                    onChange={(e) =>
                                        setor.setData('nominal', e.target.value)
                                    }
                                    placeholder="Nominal"
                                    className={inputClass}
                                    required
                                />
                            </Field>
                            <button
                                type="submit"
                                className={btnPrimary + ' mt-2 w-full'}
                                disabled={setor.processing}
                            >
                                Setor
                            </button>
                        </form>

                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                tarik.post(
                                    `/tabungan/${tabung.no_rekening}/tarikan`,
                                    {
                                        preserveScroll: true,
                                        onSuccess: () => tarik.reset('nominal'),
                                    },
                                );
                            }}
                            className="rounded-xl border bg-card p-4"
                        >
                            <div className="mb-2 font-medium">
                                Penarikan Tunai
                            </div>
                            <FormError error={tarikError} />
                            <Field
                                label="Nominal penarikan"
                                error={tarik.errors.nominal}
                            >
                                <input
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    value={tarik.data.nominal}
                                    onChange={(e) =>
                                        tarik.setData('nominal', e.target.value)
                                    }
                                    placeholder="Nominal"
                                    className={inputClass}
                                    required
                                />
                            </Field>
                            <button
                                type="submit"
                                className={btnSecondary + ' mt-2 w-full'}
                                disabled={tarik.processing}
                            >
                                Tarik
                            </button>
                        </form>

                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                transfer.post('/tabungan/transfer', {
                                    preserveScroll: true,
                                    onSuccess: () =>
                                        transfer.reset(
                                            'ke_rekening',
                                            'nominal',
                                        ),
                                });
                            }}
                            className="rounded-xl border bg-card p-4"
                        >
                            <div className="mb-2 font-medium">
                                Transfer OB ke Rekening Lain
                            </div>
                            <FormError error={transferError} />
                            <div className="space-y-2">
                                <Field
                                    label="No. rekening tujuan"
                                    error={
                                        (
                                            transfer.errors as Record<
                                                string,
                                                string
                                            >
                                        ).ke_rekening
                                    }
                                >
                                    <input
                                        value={transfer.data.ke_rekening}
                                        onChange={(e) =>
                                            transfer.setData(
                                                'ke_rekening',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="No. rekening tujuan (06-100-…)"
                                        className={inputClass}
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Nominal transfer"
                                    error={transfer.errors.nominal}
                                >
                                    <input
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        value={transfer.data.nominal}
                                        onChange={(e) =>
                                            transfer.setData(
                                                'nominal',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Nominal"
                                        className={inputClass}
                                        required
                                    />
                                </Field>
                            </div>
                            <button
                                type="submit"
                                className={btnSecondary + ' mt-2 w-full'}
                                disabled={transfer.processing}
                            >
                                Transfer
                            </button>
                        </form>
                    </div>
                )}

                <h2 className="mb-2 font-semibold">Mutasi Rekening</h2>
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
                                <th scope="col" className="px-3 py-2">
                                    Keterangan
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    TOB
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
                                    Adm
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Kuitansi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {mutasi.data.map((m) => (
                                <tr
                                    key={m.tabtrans_id}
                                    className="border-t hover:bg-muted/30"
                                >
                                    <td className="px-3 py-2 whitespace-nowrap">
                                        {tanggal(m.tgl_trans)}{' '}
                                        {m.jam?.slice(0, 5) ?? ''}
                                    </td>
                                    <td className="px-3 py-2 font-mono">
                                        {m.kode_trans}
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
                                    <td className="px-3 py-2">{m.tob}</td>
                                    <td
                                        className={
                                            'px-3 py-2 text-right tabular-nums ' +
                                            (Number(m.my_kode_trans) === 200
                                                ? 'text-red-600'
                                                : 'text-green-700 dark:text-green-400')
                                        }
                                    >
                                        {Number(m.my_kode_trans) === 200
                                            ? '−'
                                            : '+'}
                                        {rupiah(m.pokok)}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {rupiah(m.adm)}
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
                                </tr>
                            ))}
                            {mutasi.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={8}
                                        className="px-3 py-6 text-center text-muted-foreground"
                                    >
                                        Belum ada mutasi.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <Pagination paginator={mutasi} />
            </div>
        </>
    );
}

TabunganShow.layout = {
    breadcrumbs: [{ title: 'Tabungan', href: '/tabungan' }],
};
