import { Head, Link, useForm } from '@inertiajs/react';
import { dashboard } from '@/routes';
import calculation from '@/routes/calculation';
import {
    Flash,
    FormError,
    Field,
    PageTitle,
    btnPrimary,
    inputClass,
} from '@/components/btm';

type Values = {
    spp_biaya_adm: string;
    spp_biaya_provisi_percent: string;
    spp_biaya_materai: string;
    spp_fee_materai: string;
    spp_no_akad: string;
};

export default function CalculationSettings({ values }: { values: Values }) {
    const form = useForm({
        biaya_adm: values.spp_biaya_adm,
        biaya_provisi_percent: values.spp_biaya_provisi_percent,
        biaya_materai: values.spp_biaya_materai,
        fee_materai: values.spp_fee_materai,
        no_akad: values.spp_no_akad,
    });
    const { data, setData, errors, processing } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch(calculation.update.url(), { preserveScroll: true });
    };

    const field = (
        key:
            | 'biaya_adm'
            | 'biaya_provisi_percent'
            | 'biaya_materai'
            | 'fee_materai',
        label: string,
    ) => (
        <Field label={label} error={errors[key]}>
            <input
                type="number"
                min="0"
                step="any"
                value={data[key]}
                onChange={(e) => setData(key, e.target.value)}
                className={inputClass}
                required
            />
        </Field>
    );

    return (
        <>
            <Head title="Pengaturan Perhitungan" />
            <div>
                <Flash />
                <PageTitle
                    title="Pengaturan Perhitungan"
                    action={
                        <Link
                            href={dashboard()}
                            className="text-sm text-primary underline"
                        >
                            Kembali ke dashboard
                        </Link>
                    }
                />

                <p className="mb-4 text-sm text-muted-foreground">
                    Nilai di bawah dipakai ulang sebagai nilai awal (master
                    biaya) pada form SPP. Perubahan tidak berlaku surut pada SPP
                    yang sudah tersimpan. Nomor Akad dipakai otomatis sebagai
                    "Nomor Aqad" pada form SPP dan bertambah 1 setiap SPP
                    tersimpan.
                </p>

                <form onSubmit={submit} className="space-y-4">
                    <FormError error={(errors as Record<string, string>).btm} />

                    <div className="grid gap-4 sm:grid-cols-2">
                        {field('biaya_adm', 'Biaya Administrasi (Rp)')}
                        {field('biaya_provisi_percent', 'Biaya Provisi (%)')}
                        {field('biaya_materai', 'Biaya Meterai (Rp)')}
                        {field('fee_materai', 'Fee Meterai (Rp)')}
                        <Field
                            label="No Akad (Berikutnya) *"
                            error={errors.no_akad}
                        >
                            <input
                                type="number"
                                min="0"
                                step="1"
                                value={data.no_akad}
                                onChange={(e) =>
                                    setData('no_akad', e.target.value)
                                }
                                className={inputClass}
                                required
                            />
                        </Field>
                    </div>

                    <button
                        type="submit"
                        className={btnPrimary}
                        disabled={processing}
                    >
                        {processing ? 'Menyimpan…' : 'Simpan Pengaturan'}
                    </button>
                </form>
            </div>
        </>
    );
}

CalculationSettings.layout = {
    breadcrumbs: [
        { title: 'Pengaturan Perhitungan', href: calculation.edit.url() },
    ],
};
