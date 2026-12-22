import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Field, FormError, btnPrimary, inputClass } from '@/components/btm';

export type RoleItem = {
    id: number;
    name: string;
    permissions: string[];
    is_protected: boolean;
    users_count?: number;
};

export type PermissionItem = {
    name: string;
    label: string;
};

type Values = {
    name: string;
    permissions: string[];
};

export default function RoleForm({
    permissions,
    initial,
    action,
    method,
    submitLabel,
}: {
    permissions: PermissionItem[];
    initial?: RoleItem;
    action: string;
    method: 'post' | 'put';
    submitLabel: string;
}) {
    const locked = initial?.is_protected ?? false;

    const form = useForm<Values>({
        name: initial?.name ?? '',
        permissions: locked
            ? permissions.map((permission) => permission.name)
            : (initial?.permissions ?? []),
    });
    const { data, setData, errors, processing } = form;
    const errorMap = errors as Record<string, string>;
    const permissionError = errorMap.permissions ?? errorMap['permissions.0'];

    const togglePermission = (permission: string) => {
        setData(
            'permissions',
            data.permissions.includes(permission)
                ? data.permissions.filter((item) => item !== permission)
                : [...data.permissions, permission],
        );
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (method === 'post') {
            form.post(action, { preserveScroll: true });
        } else {
            form.put(action, { preserveScroll: true });
        }
    };

    return (
        <form onSubmit={submit} className="max-w-2xl space-y-4">
            <FormError error={errorMap.btm} />

            {locked && (
                <div className="rounded-md border border-input bg-muted/40 px-3 py-2 text-sm text-muted-foreground">
                    Peran admin dilindungi: sebagai super-user, admin selalu
                    memiliki seluruh izin dan tidak dapat diubah atau dihapus.
                </div>
            )}

            <Field label="Nama role *" error={errors.name}>
                <input
                    value={data.name}
                    onChange={(event) => setData('name', event.target.value)}
                    className={inputClass}
                    disabled={locked}
                    maxLength={100}
                    pattern="[a-zA-Z0-9][a-zA-Z0-9._-]*"
                    placeholder="contoh: pengurus"
                    required
                />
            </Field>

            <fieldset>
                <legend className="mb-1 block text-sm font-medium">
                    Izin akses
                </legend>
                <div className="space-y-2 rounded-xl border bg-card p-3">
                    {permissions.map((permission) => (
                        <label
                            key={permission.name}
                            className="flex items-start gap-2 text-sm"
                        >
                            <input
                                type="checkbox"
                                checked={data.permissions.includes(
                                    permission.name,
                                )}
                                disabled={locked}
                                onChange={() =>
                                    togglePermission(permission.name)
                                }
                                className="mt-0.5 size-4 rounded border-input accent-primary disabled:opacity-50"
                            />
                            <span>
                                <span className="font-medium">
                                    {permission.label}
                                </span>
                                <code className="ml-2 font-mono text-xs text-muted-foreground">
                                    {permission.name}
                                </code>
                            </span>
                        </label>
                    ))}
                </div>
                {permissionError && (
                    <p
                        role="alert"
                        className="mt-1 text-xs text-red-600 dark:text-red-400"
                    >
                        {permissionError}
                    </p>
                )}
                <p className="mt-1 text-xs text-muted-foreground">
                    Izin mengikuti fitur yang tersedia di aplikasi. Role tanpa
                    izin tulis hanya dapat membaca data.
                </p>
            </fieldset>

            {!locked && (
                <button
                    type="submit"
                    className={btnPrimary}
                    disabled={processing}
                >
                    {processing ? 'Menyimpan…' : submitLabel}
                </button>
            )}
        </form>
    );
}
