import { Head, Link } from '@inertiajs/react';
import { PageTitle, btnPrimary, btnSecondary } from '@/components/btm';
import { rupiah, tanggal, useAuthUser } from '@/lib/btm';

type TabungRow = {
    no_rekening: string;
    kode_produk: string;
    saldo_akhir: string | number;
    status: number;
    tgl_register: string | null;
};
type KreditRow = {
    no_rekening: string;
    jml_pinjaman: string | number;
    pokok_saldo_akhir: string | number;
    status: number;
    tgl_realisasi: string | null;
};
type Nasabah = Record<string, string | number | null> & {
    nasabah_id: string;
    nama_nasabah: string;
    tabung?: TabungRow[];
    kredit?: KreditRow[];
};

export default function NasabahShow({ nasabah }: { nasabah: Nasabah }) {
    const user = useAuthUser();
    const canManageNasabah =
        user?.permissions?.includes('nasabah.manage') ?? false;
    const canTransactTabungan =
        user?.permissions?.includes('tabungan.transact') ?? false;
    const canTransactKredit =
        user?.permissions?.includes('kredit.transact') ?? false;

    return (
        <>
            <Head title={`Nasabah ${nasabah.nama_nasabah}`} />
            <div className="p-4">
                <PageTitle
                    title={`${nasabah.nasabah_id} — ${nasabah.nama_nasabah}`}
                    action={
                        <div className="flex flex-wrap gap-2">
                            <Link href="/nasabah" className={btnSecondary}>
                                Kembali
                            </Link>
                            {canManageNasabah && (
                                <Link
                                    href={`/nasabah/${nasabah.nasabah_id}/edit`}
                                    className={btnSecondary}
                                >
                                    Edit
                                </Link>
                            )}
                            {canTransactTabungan && (
                                <Link
                                    href={`/tabungan/create?nasabah_id=${nasabah.nasabah_id}`}
                                    className={btnPrimary}
                                >
                                    Buka Tabungan
                                </Link>
                            )}
                            {canTransactKredit && (
                                <Link
                                    href={`/kredit/create?nasabah_id=${nasabah.nasabah_id}`}
                                    className={btnSecondary}
                                >
                                    Realisasi Kredit
                                </Link>
                            )}
                        </div>
                    }
                />

                <div className="mb-4 grid gap-3 rounded-xl border bg-card p-4 text-sm sm:grid-cols-3">
                    <div>
                        <span className="text-muted-foreground">Nama:</span>{' '}
                        {nasabah.nama_nasabah}
                    </div>
                    <div>
                        <span className="text-muted-foreground">
                            Jenis kelamin:
                        </span>{' '}
                        {nasabah.jenis_kelamin ?? '-'}
                    </div>
                    <div>
                        <span className="text-muted-foreground">
                            Tempat/Tgl lahir:
                        </span>{' '}
                        {nasabah.tempatlahir ?? '-'} /{' '}
                        {tanggal(nasabah.tgllahir as string | null)}
                    </div>
                    <div>
                        <span className="text-muted-foreground">
                            Identitas:
                        </span>{' '}
                        {nasabah.jenis_id ?? '-'} {nasabah.no_id ?? ''}
                    </div>
                    <div>
                        <span className="text-muted-foreground">
                            Telepon/HP:
                        </span>{' '}
                        {nasabah.telpon ?? '-'} / {nasabah.hp ?? '-'}
                    </div>
                    <div>
                        <span className="text-muted-foreground">Agama:</span>{' '}
                        {nasabah.kode_agama ?? '-'}
                    </div>
                    <div className="sm:col-span-2">
                        <span className="text-muted-foreground">Alamat:</span>{' '}
                        {nasabah.alamat ?? '-'}, {nasabah.desa ?? ''}{' '}
                        {nasabah.kecamatan ?? ''} {nasabah.kota_kab ?? ''}{' '}
                        {nasabah.propinsi ?? ''}
                    </div>
                    <div>
                        <span className="text-muted-foreground">
                            Terdaftar:
                        </span>{' '}
                        {tanggal(nasabah.tgl_register as string | null)}
                    </div>
                    <div>
                        <span className="text-muted-foreground">Email:</span>{' '}
                        {nasabah.email ?? '-'}
                    </div>
                    <div>
                        <span className="text-muted-foreground">
                            Pekerjaan:
                        </span>{' '}
                        {nasabah.sandi_pekerjaan ?? '-'}
                    </div>
                    <div>
                        <span className="text-muted-foreground">
                            Tempat bekerja:
                        </span>{' '}
                        {nasabah.tempat_bekerja ?? '-'}
                    </div>
                </div>

                <h2 className="mb-2 font-semibold">
                    Rekening Tabungan ({nasabah.tabung?.length ?? 0})
                </h2>
                <div className="mb-4 overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th scope="col" className="px-3 py-2">
                                    No. Rekening
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Produk
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Saldo
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Status
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Dibuka
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {(nasabah.tabung ?? []).map((r) => (
                                <tr key={r.no_rekening} className="border-t">
                                    <td className="px-3 py-2 font-mono">
                                        <Link
                                            href={`/tabungan/${r.no_rekening}`}
                                            className="text-primary underline"
                                        >
                                            {r.no_rekening}
                                        </Link>
                                    </td>
                                    <td className="px-3 py-2">
                                        {r.kode_produk}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {rupiah(r.saldo_akhir)}
                                    </td>
                                    <td className="px-3 py-2">
                                        {Number(r.status) === 1
                                            ? 'Aktif'
                                            : 'Tutup'}
                                    </td>
                                    <td className="px-3 py-2">
                                        {tanggal(r.tgl_register)}
                                    </td>
                                </tr>
                            ))}
                            {(nasabah.tabung ?? []).length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-3 py-6 text-center text-muted-foreground"
                                    >
                                        Belum ada rekening tabungan.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <h2 className="mb-2 font-semibold">
                    Rekening Pembiayaan ({nasabah.kredit?.length ?? 0})
                </h2>
                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th scope="col" className="px-3 py-2">
                                    No. Rekening
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Plafon
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Sisa Pokok
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Status
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Realisasi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {(nasabah.kredit ?? []).map((r) => (
                                <tr key={r.no_rekening} className="border-t">
                                    <td className="px-3 py-2 font-mono">
                                        <Link
                                            href={`/kredit/${r.no_rekening}`}
                                            className="text-primary underline"
                                        >
                                            {r.no_rekening}
                                        </Link>
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {rupiah(r.jml_pinjaman)}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {rupiah(r.pokok_saldo_akhir)}
                                    </td>
                                    <td className="px-3 py-2">
                                        {Number(r.status) === 1
                                            ? 'Aktif'
                                            : 'Lunas'}
                                    </td>
                                    <td className="px-3 py-2">
                                        {tanggal(r.tgl_realisasi)}
                                    </td>
                                </tr>
                            ))}
                            {(nasabah.kredit ?? []).length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-3 py-6 text-center text-muted-foreground"
                                    >
                                        Belum ada rekening pembiayaan.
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

NasabahShow.layout = {
    breadcrumbs: [{ title: 'Nasabah', href: '/nasabah' }],
};
