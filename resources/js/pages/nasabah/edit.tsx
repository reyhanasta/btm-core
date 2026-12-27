import { Head, Link } from '@inertiajs/react';
import { PageTitle } from '@/components/btm';
import NasabahForm, { type NasabahRefs } from '@/components/nasabah-form';

type Nasabah = Record<string, string | number | null> & {
    nasabah_id: string;
    nama_nasabah: string;
};

export default function NasabahEdit({
    nasabah,
    refs,
}: {
    nasabah: Nasabah;
    refs: NasabahRefs;
}) {
    return (
        <>
            <Head title={`Edit Nasabah ${nasabah.nasabah_id}`} />
            <div className="mx-auto w-full max-w-7xl p-4 sm:p-6">
                <PageTitle
                    title={`Edit Nasabah ${nasabah.nasabah_id}`}
                    action={
                        <Link
                            href={`/nasabah/${nasabah.nasabah_id}`}
                            className="text-sm text-primary underline"
                        >
                            Kembali ke detail
                        </Link>
                    }
                />
                <NasabahForm
                    refs={refs}
                    initial={nasabah}
                    action={`/nasabah/${nasabah.nasabah_id}`}
                    method="put"
                    submitLabel="Simpan Perubahan"
                    cancelHref={`/nasabah/${nasabah.nasabah_id}`}
                />
            </div>
        </>
    );
}

NasabahEdit.layout = ({
    nasabah,
}: {
    nasabah: Nasabah;
    refs: NasabahRefs;
}) => ({
    breadcrumbs: [
        { title: 'Nasabah', href: '/nasabah' },
        { title: 'Edit', href: `/nasabah/${nasabah.nasabah_id}/edit` },
    ],
});
