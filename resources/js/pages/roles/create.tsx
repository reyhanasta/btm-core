import { Head, Link } from '@inertiajs/react';
import { Flash, PageTitle } from '@/components/btm';
import RoleForm, { type PermissionItem } from '@/components/role-form';

export default function RoleCreate({
    permissions,
}: {
    permissions: PermissionItem[];
}) {
    return (
        <>
            <Head title="Tambah Role" />
            <div className="p-4">
                <Flash />
                <PageTitle
                    title="Tambah Role"
                    action={
                        <Link
                            href="/roles"
                            className="text-sm text-primary underline"
                        >
                            Kembali ke daftar
                        </Link>
                    }
                />
                <RoleForm
                    permissions={permissions}
                    action="/roles"
                    method="post"
                    submitLabel="Simpan Role"
                />
            </div>
        </>
    );
}

RoleCreate.layout = {
    breadcrumbs: [
        { title: 'Role & Izin', href: '/roles' },
        { title: 'Tambah', href: '/roles/create' },
    ],
};
