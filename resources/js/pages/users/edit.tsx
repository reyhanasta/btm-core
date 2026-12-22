import { Head, Link } from '@inertiajs/react';
import { Flash, PageTitle } from '@/components/btm';
import UserForm, { type ManagedUser } from '@/components/user-form';
import { useAuthUser } from '@/lib/btm';

type Props = {
    managedUser: ManagedUser;
    roles: string[];
};

export default function UserEdit({ managedUser, roles }: Props) {
    const authUser = useAuthUser();
    const isSelf = authUser?.id === managedUser.id;

    return (
        <>
            <Head title={`Edit Pengguna ${managedUser.name}`} />
            <div className="p-4">
                <Flash />
                <PageTitle
                    title={`Edit Pengguna — ${managedUser.name}`}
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
                    initial={managedUser}
                    action={`/users/${managedUser.id}`}
                    method="put"
                    submitLabel="Simpan Perubahan"
                    isSelf={isSelf}
                />
            </div>
        </>
    );
}

UserEdit.layout = ({ managedUser }: Props) => ({
    breadcrumbs: [
        { title: 'Pengguna', href: '/users' },
        {
            title: 'Edit',
            href: `/users/${managedUser.id}/edit`,
        },
    ],
});
