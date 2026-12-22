import { Head, Link } from '@inertiajs/react';
import { Flash, PageTitle } from '@/components/btm';
import UserForm from '@/components/user-form';

export default function UserCreate({ roles }: { roles: string[] }) {
    return (
        <>
            <Head title="Tambah Pengguna" />
            <div className="p-4">
                <Flash />
                <PageTitle
                    title="Tambah Pengguna"
                    action={
                        <Link
                            href="/users"
                            className="text-sm text-primary underline"
                        >
                            Kembali ke daftar
                        </Link>
                    }
                />
                <UserForm
                    roles={roles}
                    action="/users"
                    method="post"
                    submitLabel="Simpan Pengguna"
                />
            </div>
        </>
    );
}

UserCreate.layout = {
    breadcrumbs: [
        { title: 'Pengguna', href: '/users' },
        { title: 'Tambah', href: '/users/create' },
    ],
};
