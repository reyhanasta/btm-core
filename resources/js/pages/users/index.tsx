import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import { Badge } from '@/components/ui/badge';
import {
    PageTitle,
    Pagination,
    btnPrimary,
    inputClass,
} from '@/components/btm';
import { useAuthUser, type Paginated } from '@/lib/btm';

type Item = {
    id: number;
    name: string;
    email: string;
    legacy_user_id: number | null;
    is_active: boolean;
    email_verified_at: string | null;
    roles: string[];
    created_at: string | null;
};

export default function UsersIndex({
    items,
    filters,
    roles,
}: {
    items: Paginated<Item>;
    filters: { q: string; role: string };
    roles: string[];
}) {
    const authUser = useAuthUser();
    const [userToDelete, setUserToDelete] = useState<Item | null>(null);

    const toggleActive = (item: Item) => {
        router.patch(`/users/${item.id}/status`, {}, { preserveScroll: true });
    };

    const destroy = (item: Item) => {
        setUserToDelete(item);
    };

    const confirmDelete = () => {
        if (!userToDelete) {
            return;
        }

        router.delete(`/users/${userToDelete.id}`, { preserveScroll: true });
        setUserToDelete(null);
    };

    return (
        <>
            <Head title="Pengguna" />
            <div className="p-4">
                <PageTitle
                    title="Pengguna"
                    action={
                        <Link href="/users/create" className={btnPrimary}>
                            Tambah Pengguna
                        </Link>
                    }
                />

                <form
                    method="get"
                    action="/users"
                    className="mb-4 flex flex-wrap gap-2"
                >
                    <input
                        name="q"
                        defaultValue={filters.q}
                        aria-label="Cari pengguna"
                        placeholder="Cari nama / email…"
                        className={inputClass + ' max-w-sm'}
                    />
                    <select
                        name="role"
                        defaultValue={filters.role}
                        aria-label="Filter role"
                        className={inputClass + ' max-w-[160px]'}
                    >
                        <option value="">Semua role</option>
                        {roles.map((role) => (
                            <option key={role} value={role}>
                                {role}
                            </option>
                        ))}
                    </select>
                    <button type="submit" className={btnPrimary}>
                        Cari
                    </button>
                    {(filters.q || filters.role) && (
                        <Link
                            href="/users"
                            preserveScroll
                            className="self-center text-sm text-muted-foreground underline"
                        >
                            Reset
                        </Link>
                    )}
                </form>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th scope="col" className="px-3 py-2">
                                    Nama
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Email
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Role
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    Legacy ID
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Status
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {items.data.map((item) => {
                                const isSelf = authUser?.id === item.id;

                                return (
                                    <tr
                                        key={item.id}
                                        className="border-t hover:bg-muted/30"
                                    >
                                        <td className="px-3 py-2 font-medium">
                                            {item.name}
                                            {isSelf && (
                                                <span className="ml-2 text-xs text-muted-foreground">
                                                    (Anda)
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-3 py-2">
                                            {item.email}
                                        </td>
                                        <td className="px-3 py-2">
                                            <div className="flex flex-wrap gap-1">
                                                {item.roles.map((role) => (
                                                    <Badge
                                                        key={role}
                                                        variant="outline"
                                                    >
                                                        {role}
                                                    </Badge>
                                                ))}
                                                {item.roles.length === 0 && (
                                                    <span className="text-muted-foreground">
                                                        -
                                                    </span>
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-3 py-2 text-right font-mono tabular-nums">
                                            {item.legacy_user_id ?? '-'}
                                        </td>
                                        <td className="px-3 py-2">
                                            <Badge
                                                variant={
                                                    item.is_active
                                                        ? 'secondary'
                                                        : 'destructive'
                                                }
                                            >
                                                {item.is_active
                                                    ? 'Aktif'
                                                    : 'Nonaktif'}
                                            </Badge>
                                        </td>
                                        <td className="px-3 py-2">
                                            <div className="flex flex-wrap items-center gap-3">
                                                <Link
                                                    href={`/users/${item.id}/edit`}
                                                    className="text-primary underline"
                                                >
                                                    Edit
                                                </Link>
                                                {!isSelf && (
                                                    <>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                toggleActive(
                                                                    item,
                                                                )
                                                            }
                                                            className="text-primary underline"
                                                        >
                                                            {item.is_active
                                                                ? 'Nonaktifkan'
                                                                : 'Aktifkan'}
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                destroy(item)
                                                            }
                                                            className="text-destructive underline"
                                                        >
                                                            Hapus
                                                        </button>
                                                    </>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                            {items.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-3 py-6 text-center text-muted-foreground"
                                    >
                                        Tidak ada pengguna ditemukan.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={items} />
            </div>
            <ConfirmDialog
                open={userToDelete !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setUserToDelete(null);
                    }
                }}
                title="Konfirmasi"
                description={
                    userToDelete
                        ? `Hapus pengguna ${userToDelete.name} (${userToDelete.email})? Tindakan ini tidak dapat dibatalkan.`
                        : undefined
                }
                confirmLabel="Hapus"
                confirmVariant="destructive"
                onConfirm={confirmDelete}
            />
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Pengguna', href: '/users' }],
};
