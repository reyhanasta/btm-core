import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import { Badge } from '@/components/ui/badge';
import { PageTitle, btnPrimary } from '@/components/btm';
import type { PermissionItem, RoleItem } from '@/components/role-form';

export default function RolesIndex({
    items,
    permissions,
}: {
    items: RoleItem[];
    permissions: PermissionItem[];
}) {
    const permissionLabels = new Map(
        permissions.map((permission) => [permission.name, permission.label]),
    );
    const [roleToDelete, setRoleToDelete] = useState<RoleItem | null>(null);

    const destroy = (item: RoleItem) => {
        setRoleToDelete(item);
    };

    const confirmDelete = () => {
        if (!roleToDelete) {
            return;
        }

        router.delete(`/roles/${roleToDelete.id}`, { preserveScroll: true });
        setRoleToDelete(null);
    };

    return (
        <>
            <Head title="Role & Izin" />
            <div className="p-4">
                <PageTitle
                    title="Role & Izin"
                    action={
                        <Link href="/roles/create" className={btnPrimary}>
                            Tambah Role
                        </Link>
                    }
                />

                <p className="mb-4 text-sm text-muted-foreground">
                    Role mengelompokkan izin akses yang dipakai aplikasi. Peran
                    admin dilindungi sebagai super-user dan selalu memiliki
                    seluruh izin.
                </p>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th scope="col" className="px-3 py-2">
                                    Role
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Izin
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Pengguna
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {items.map((item) => (
                                <tr
                                    key={item.id}
                                    className="border-t hover:bg-muted/30"
                                >
                                    <td className="px-3 py-2 font-medium">
                                        {item.name}
                                        {item.is_protected && (
                                            <span className="ml-2 text-xs text-muted-foreground">
                                                (dilindungi)
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-3 py-2">
                                        <div className="flex flex-wrap gap-1">
                                            {item.permissions.map(
                                                (permission) => (
                                                    <Badge
                                                        key={permission}
                                                        variant="outline"
                                                    >
                                                        {permissionLabels.get(
                                                            permission,
                                                        ) ?? permission}
                                                    </Badge>
                                                ),
                                            )}
                                            {item.permissions.length === 0 && (
                                                <span className="text-muted-foreground">
                                                    Tanpa izin (baca saja)
                                                </span>
                                            )}
                                        </div>
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {item.users_count ?? 0}
                                    </td>
                                    <td className="px-3 py-2">
                                        <div className="flex flex-wrap items-center gap-3">
                                            <Link
                                                href={`/roles/${item.id}/edit`}
                                                className="text-primary underline"
                                            >
                                                {item.is_protected
                                                    ? 'Lihat'
                                                    : 'Edit'}
                                            </Link>
                                            {!item.is_protected && (
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        destroy(item)
                                                    }
                                                    disabled={
                                                        (item.users_count ??
                                                            0) > 0
                                                    }
                                                    title={
                                                        (item.users_count ??
                                                            0) > 0
                                                            ? 'Role masih dipakai pengguna'
                                                            : undefined
                                                    }
                                                    className="text-destructive underline disabled:cursor-not-allowed disabled:opacity-50"
                                                >
                                                    Hapus
                                                </button>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {items.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="px-3 py-6 text-center text-muted-foreground"
                                    >
                                        Belum ada role.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
            <ConfirmDialog
                open={roleToDelete !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setRoleToDelete(null);
                    }
                }}
                title="Konfirmasi"
                description={
                    roleToDelete
                        ? `Hapus role ${roleToDelete.name}?`
                        : undefined
                }
                confirmLabel="Hapus"
                confirmVariant="destructive"
                onConfirm={confirmDelete}
            />
        </>
    );
}

RolesIndex.layout = {
    breadcrumbs: [{ title: 'Role & Izin', href: '/roles' }],
};
