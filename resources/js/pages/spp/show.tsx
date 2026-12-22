import { Head, Link, usePage } from '@inertiajs/react';
import {
    Flash,
    FormError,
    PageTitle,
    btnPrimary,
    btnSecondary,
} from '@/components/btm';
import { rupiah, tanggal } from '@/lib/btm';

type Spp = {
    id: number;
    nama_pihak_1: string;
    nama_pihak_2: string;
    nama_pihak_3: string;
    nama_pihak_4: string;
    alamat_pihak_1: string;
    ktp_pihak_1: string;
    jaminan: string | null;
    no_akad: string;
    payment_type: string;
    tanggal_pencairan: string | null;
    plafon: string | number;
    biaya_profisi: string | number;
    biaya_adm: string | number;
    biaya_materai: string | number;
    fee_materai: string | number;
    pendapatan_murabaah: string | number;
    pembiayaan_murabaah: string | number;
};

export default function SppShow({ spp }: { spp: Spp }) {
    const errors = usePage().props.errors as Record<string, string>;
    const num = (value: string | number) => Number(value || 0);
    const potonganBiaya =
        num(spp.biaya_profisi) + num(spp.biaya_adm) + num(spp.biaya_materai);
    const biayaTotal = num(spp.plafon) - potonganBiaya;
    const totalKredit =
        num(spp.biaya_adm) +
        num(spp.biaya_profisi) +
        num(spp.biaya_materai) +
        num(spp.fee_materai) +
        num(spp.pendapatan_murabaah) +
        biayaTotal;

    const row = (label: string, value: React.ReactNode, money = false) => (
        <div>
            <div className="text-muted-foreground">{label}</div>
            <div
                className={
                    money
                        ? 'text-right font-medium tabular-nums'
                        : 'font-medium'
                }
            >
                {value}
            </div>
        </div>
    );

    return (
        <>
            <Head title={`SPP ${spp.no_akad}`} />
            <div className="p-4">
                <Flash />
                <FormError error={errors.btm} />
                <PageTitle
                    title={`SPP ${spp.no_akad}`}
                    action={
                        <div className="flex flex-wrap items-center gap-2">
                            <Link href="/spp" className={btnSecondary}>
                                Kembali
                            </Link>
                            <Link
                                href={`/spp/${spp.id}/akad/pdf`}
                                target="_blank"
                                rel="noopener noreferrer"
                                className={btnSecondary}
                            >
                                Cetak Akad
                            </Link>
                            <Link
                                href={`/spp/${spp.id}/pdf`}
                                target="_blank"
                                rel="noopener noreferrer"
                                className={btnPrimary}
                            >
                                Cetak PDF
                            </Link>
                        </div>
                    }
                />

                <div className="grid gap-4">
                    <div className="grid gap-3 rounded-xl border bg-card p-4 text-sm sm:grid-cols-4">
                        {row('Nama Pihak 1 (Debitur)', spp.nama_pihak_1)}
                        {row('Nama Pihak 2', spp.nama_pihak_2)}
                        {row('Nama Pihak 3', spp.nama_pihak_3)}
                        {row('Nama Pihak 4', spp.nama_pihak_4)}
                        {row('Alamat Debitur', spp.alamat_pihak_1)}
                        {row(
                            'No KTP',
                            <span className="font-mono">
                                {spp.ktp_pihak_1}
                            </span>,
                        )}
                        {row('Jaminan', spp.jaminan || '—')}
                        {row(
                            'Nomor Aqad',
                            <span className="font-mono">{spp.no_akad}</span>,
                        )}
                        {row('Jenis Pembiayaan', spp.payment_type)}
                        {row(
                            'Tanggal Pencairan',
                            tanggal(spp.tanggal_pencairan?.slice(0, 10)),
                        )}
                        {row('Plafon', rupiah(spp.plafon), true)}
                        {row('Biaya Provisi', rupiah(spp.biaya_profisi), true)}
                        {row('Biaya Administrasi', rupiah(spp.biaya_adm), true)}
                        {row('Biaya Meterai', rupiah(spp.biaya_materai), true)}
                        {row('Fee Meterai', rupiah(spp.fee_materai), true)}
                        {row(
                            'Pendapatan Murabahah',
                            rupiah(spp.pendapatan_murabaah),
                            true,
                        )}
                        {row(
                            'Pembiayaan Murabahah',
                            rupiah(spp.pembiayaan_murabaah),
                            true,
                        )}
                        {row('Jumlah Potongan', rupiah(potonganBiaya), true)}
                        {row('Jumlah Dibayarkan', rupiah(biayaTotal), true)}
                        {row(
                            'Total Debet',
                            rupiah(spp.pembiayaan_murabaah),
                            true,
                        )}
                        {row('Total Kredit', rupiah(totalKredit), true)}
                    </div>
                </div>
            </div>
        </>
    );
}

SppShow.layout = ({ spp }: { spp: Spp }) => ({
    breadcrumbs: [
        { title: 'Surat Perintah Pembayaran', href: '/spp' },
        { title: 'Detail', href: `/spp/${spp.id}` },
    ],
});
