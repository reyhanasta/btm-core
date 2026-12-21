import { Head, Link, useForm } from '@inertiajs/react';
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
};

export default function CalculationSettings({ values }: { values: Values }) {
    const form = useForm({
        biaya_adm: values.spp_biaya_adm,
        biaya_provisi_percent: values.spp_biaya_provisi_percent,
        biaya_materai: values.spp_biaya_materai,
        fee_materai: values.spp_fee_materai,
    });
    const { data, setData, errors, processing } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch('/settings/calculation', { preserveScroll: true });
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
            <div className="p-4">
                <Flash />
                <PageTitle
                    title="Pengaturan Perhitungan"
                    action={
                        <Link
                            href="/dashboard"
                            className="text-sm text-primary underline"
                        >
                            Kembali ke dashboard
                        </Link>
                    }
                />

                <p className="mb-4 max-w-3xl text-sm text-muted-foreground">
                    Nilai di bawah dipakai ulang sebagai nilai awal (master
                    biaya) pada form SPP. Perubahan tidak berlaku surut pada SPP
                    yang sudah tersimpan.
                </p>

                <form onSubmit={submit} className="max-w-3xl space-y-4">
                    <FormError error={(errors as Record<string, string>).btm} />

                    <div className="grid gap-4 sm:grid-cols-2">
                        {field('biaya_adm', 'Biaya Administrasi (Rp)')}
                        {field('biaya_provisi_percent', 'Biaya Provisi (%)')}
                        {field('biaya_materai', 'Biaya Meterai (Rp)')}
                        {field('fee_materai', 'Fee Meterai (Rp)')}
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
        { title: 'Pengaturan', href: '/settings/calculation' },
        { title: 'Perhitungan', href: '/settings/calculation' },
    ],
};
