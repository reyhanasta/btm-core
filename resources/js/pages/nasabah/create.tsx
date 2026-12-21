import { Head, Link } from '@inertiajs/react';
import { Flash, PageTitle } from '@/components/btm';
import NasabahForm, { type NasabahRefs } from '@/components/nasabah-form';

export default function NasabahCreate({ refs }: { refs: NasabahRefs }) {
    return (
        <>
            <Head title="Tambah Nasabah" />
            <div className="p-4">
                <Flash />
                <PageTitle
                    title="Tambah Nasabah"
                    action={
                        <Link
                            href="/nasabah"
                            className="text-sm text-primary underline"
                        >
                            Kembali ke daftar
                        </Link>
                    }
                />
                <NasabahForm
                    refs={refs}
                    action="/nasabah"
                    method="post"
                    submitLabel="Simpan Nasabah"
                />
            </div>
        </>
    );
}

NasabahCreate.layout = {
    breadcrumbs: [
        { title: 'Nasabah', href: '/nasabah' },
        { title: 'Tambah', href: '/nasabah/create' },
    ],
};
