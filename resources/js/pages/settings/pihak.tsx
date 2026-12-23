import { Head, Link, useForm } from '@inertiajs/react';
import { dashboard } from '@/routes';
import pihak from '@/routes/pihak';
import {
    Flash,
    FormError,
    Field,
    PageTitle,
    btnPrimary,
    inputClass,
} from '@/components/btm';

type Values = {
    spp_pihak_pemberi_biaya: string;
    spp_pihak_dibayarkan_oleh: string;
    spp_pihak_dibuat_oleh: string;
};

export default function PihakSettings({ values }: { values: Values }) {
    const form = useForm({
        pemberi_biaya: values.spp_pihak_pemberi_biaya,
        dibayarkan_oleh: values.spp_pihak_dibayarkan_oleh,
        dibuat_oleh: values.spp_pihak_dibuat_oleh,
    });
    const { data, setData, errors, processing } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch(pihak.update.url(), { preserveScroll: true });
    };

    const field = (
        key: 'pemberi_biaya' | 'dibayarkan_oleh' | 'dibuat_oleh',
        label: string,
        placeholder?: string,
    ) => (
        <Field label={label} error={errors[key]}>
            <input
                type="text"
                value={data[key]}
                onChange={(e) => setData(key, e.target.value)}
                className={inputClass}
                placeholder={placeholder}
            />
        </Field>
    );

    return (
        <>
            <Head title="Pengaturan Pihak SPP" />
            <div>
                <Flash />
                <PageTitle
                    title="Pengaturan Pihak SPP"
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
                    Nilai di bawah otomatis mengisi kolom pihak pada form SPP.
                    Kosongkan bila tidak ingin ada nilai awal. Penomoran mengikuti
                    dokumen akad: Pihak 1 = Pemberi Biaya, Pihak 2 = Debitur
                    (selalu diinput manual pada form SPP), Pihak 3 = Dibayarkan
                    Oleh, Pihak 4 = Dibuat Oleh.
                </p>

                <form onSubmit={submit} className="space-y-4">
                    <FormError error={(errors as Record<string, string>).btm} />

                    <div className="grid gap-4 sm:grid-cols-2">
                        {field(
                            'pemberi_biaya',
                            'Pihak 1 — Pemberi Biaya',
                            'cth: kepala kantor BTM WM Rengat',
                        )}
                        {field(
                            'dibayarkan_oleh',
                            'Pihak 3 — Dibayarkan Oleh',
                            'cth: nama kasir',
                        )}
                        {field(
                            'dibuat_oleh',
                            'Pihak 4 — Dibuat Oleh',
                            'kosongkan untuk memakai nama pengguna login',
                        )}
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

PihakSettings.layout = {
    breadcrumbs: [
        { title: 'Pengaturan Pihak SPP', href: pihak.edit.url() },
    ],
};
