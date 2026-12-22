import { Head } from '@inertiajs/react';
import { rupiah, tanggal } from '@/lib/btm';

type Kuitansi = {
    no_kuitansi: string;
    tgl_trans: string;
    jam: string | null;
    no_rekening: string;
    nama: string;
    jenis: string;
    uraian: string;
    rincian: { label: string; nilai: number }[];
    nominal: number;
    terbilang: string;
};

export default function KuitansiShow({
    kuitansi,
    teller,
    lembaga,
}: {
    modul: string;
    kuitansi: Kuitansi;
    teller: string;
    lembaga: { nama: string; alamat: string; kota: string };
}) {
    return (
        <>
            <Head title={`Kuitansi ${kuitansi.no_kuitansi}`} />
            <div className="min-h-screen bg-white text-black">
                <div className="mx-auto max-w-2xl p-6 text-sm text-black">
                    <div className="mb-4 flex flex-wrap items-start justify-between gap-2 border-b-2 border-black pb-3">
                        <div>
                            <div className="text-lg font-bold uppercase">
                                {lembaga.nama}
                            </div>
                            <div>{lembaga.alamat}</div>
                            {lembaga.kota ? <div>{lembaga.kota}</div> : null}
                        </div>
                        <div className="text-right">
                            <div className="text-base font-semibold">
                                KUITANSI
                            </div>
                            <div className="font-mono">
                                {kuitansi.no_kuitansi}
                            </div>
                        </div>
                    </div>

                    <div className="mb-3 grid grid-cols-1 gap-2 sm:grid-cols-2 print:grid-cols-2">
                        <div>
                            <div className="text-xs text-neutral-500">
                                Telah terima dari / Nama
                            </div>
                            <div className="font-medium">
                                {kuitansi.nama} (
                                <span className="font-mono">
                                    {kuitansi.no_rekening}
                                </span>
                                )
                            </div>
                        </div>
                        <div className="text-right">
                            <div className="text-xs text-neutral-500">
                                Tanggal
                            </div>
                            <div className="font-medium">
                                {tanggal(kuitansi.tgl_trans)}{' '}
                                {kuitansi.jam ? kuitansi.jam.slice(0, 5) : ''}
                            </div>
                        </div>
                    </div>

                    <div className="mb-3">
                        <div className="text-xs text-neutral-500">
                            Jenis transaksi
                        </div>
                        <div className="font-medium">{kuitansi.jenis}</div>
                        <div className="text-xs text-neutral-500">
                            {kuitansi.uraian}
                        </div>
                    </div>

                    <table className="mb-3 w-full border-collapse">
                        <thead>
                            <tr className="border-b border-black text-left">
                                <th scope="col" className="py-1">
                                    Rincian
                                </th>
                                <th scope="col" className="py-1 text-right">
                                    Jumlah
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {kuitansi.rincian.map((r, i) => (
                                <tr
                                    key={i}
                                    className="border-b border-neutral-300"
                                >
                                    <td className="py-1">{r.label}</td>
                                    <td className="py-1 text-right tabular-nums">
                                        {rupiah(r.nilai)}
                                    </td>
                                </tr>
                            ))}
                            <tr className="font-semibold">
                                <td className="py-1">Total</td>
                                <td className="py-1 text-right tabular-nums">
                                    {rupiah(kuitansi.nominal)}
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <div className="mb-6 italic">
                        Terbilang: {kuitansi.terbilang}
                    </div>

                    <div className="flex justify-between">
                        <div className="text-xs text-neutral-500">
                            Dicetak oleh: {teller}
                            <br />
                            Petugas: {teller}
                        </div>
                        <div className="text-center">
                            <div className="mb-10">Petugas / Teller</div>
                            <div className="border-t border-black px-6">
                                {teller}
                            </div>
                        </div>
                    </div>

                    <div className="mt-6 print:hidden">
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="rounded-md bg-black px-4 py-2 text-sm text-white"
                        >
                            Cetak
                        </button>
                    </div>
                </div>
            </div>
        </>
    );
}
