import { Head, Link } from '@inertiajs/react';
import { Flash, PageTitle } from '@/components/btm';
import RoleForm, {
    type PermissionItem,
    type RoleItem,
} from '@/components/role-form';

type Props = {
    role: RoleItem;
    permissions: PermissionItem[];
};

export default function RoleEdit({ role, permissions }: Props) {
    return (
        <>
            <Head title={`Edit Role ${role.name}`} />
            <div className="p-4">
                <Flash />
                <PageTitle
                    title={
                        role.is_protected
                            ? `Role — ${role.name}`
                            : `Edit Role — ${role.name}`
                    }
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
                    initial={role}
                    action={`/roles/${role.id}`}
                    method="put"
                    submitLabel="Simpan Perubahan"
                />
            </div>
        </>
    );
}

RoleEdit.layout = ({ role }: Props) => ({
    breadcrumbs: [
        { title: 'Role & Izin', href: '/roles' },
        {
            title: role.is_protected ? 'Lihat' : 'Edit',
            href: `/roles/${role.id}/edit`,
        },
    ],
});
