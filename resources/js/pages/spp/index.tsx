import { Head, Link } from '@inertiajs/react';
import {
    Flash,
    PageTitle,
    Pagination,
    btnPrimary,
    inputClass,
} from '@/components/btm';
import { rupiah, tanggal, useAuthUser, type Paginated } from '@/lib/btm';

type Item = {
    id: number;
    no_akad: string;
    payment_type: string;
    nama_pihak_1: string;
    tanggal_pencairan: string | null;
    plafon: string | number;
};

export default function SppIndex({
    spps,
    filters,
}: {
    spps: Paginated<Item>;
    filters?: { q?: string };
}) {
    const user = useAuthUser();
    const canManage = user?.permissions?.includes('spp.manage') ?? false;

    return (
        <>
            <Head title="Surat Perintah Pembayaran" />
            <div className="p-4">
                <Flash />
                <PageTitle
                    title="Surat Perintah Pembayaran"
                    action={
                        canManage ? (
                            <Link href="/spp/create" className={btnPrimary}>
                                Buat SPP
                            </Link>
                        ) : null
                    }
                />

                <form
                    method="get"
                    action="/spp"
                    className="mb-4 flex flex-wrap gap-2"
                >
                    <input
                        name="q"
                        aria-label="Cari SPP"
                        defaultValue={filters?.q ?? ''}
                        placeholder="Cari no. aqad / nama pihak / jenis…"
                        className={inputClass + ' max-w-sm'}
                    />
                    <button type="submit" className={btnPrimary}>
                        Cari
                    </button>
                    {filters?.q && (
                        <Link
                            href="/spp"
                            preserveScroll
                            className="self-center text-sm text-muted-foreground underline"
                        >
                            Reset
                        </Link>
                    )}
                </form>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th scope="col" className="px-3 py-2">
                                    No. Aqad
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Debitur
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Jenis
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Tgl Cair
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Plafon
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {spps.data.map((s) => (
                                <tr
                                    key={s.id}
                                    className="border-t hover:bg-muted/30"
                                >
                                    <td className="px-3 py-2 font-mono">
                                        <Link
                                            href={`/spp/${s.id}`}
                                            className="text-primary underline"
                                        >
                                            {s.no_akad}
                                        </Link>
                                    </td>
                                    <td className="px-3 py-2">
                                        {s.nama_pihak_1}
                                    </td>
                                    <td className="px-3 py-2">
                                        {s.payment_type}
                                    </td>
                                    <td className="px-3 py-2 whitespace-nowrap">
                                        {tanggal(
                                            s.tanggal_pencairan?.slice(0, 10),
                                        )}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {rupiah(s.plafon)}
                                    </td>
                                    <td className="px-3 py-2">
                                        <div className="flex flex-wrap gap-3">
                                            <Link
                                                href={`/spp/${s.id}`}
                                                className="text-primary underline"
                                            >
                                                Detail
                                            </Link>
                                            <Link
                                                href={`/spp/${s.id}/berkas/pdf`}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="text-primary underline"
                                            >
                                                Cetak Berkas
                                            </Link>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {spps.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-3 py-6 text-center text-muted-foreground"
                                    >
                                        Belum ada data SPP.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={spps} />
            </div>
        </>
    );
}

SppIndex.layout = {
    breadcrumbs: [{ title: 'Surat Perintah Pembayaran', href: '/spp' }],
};
