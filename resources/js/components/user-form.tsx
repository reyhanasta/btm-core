import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Field, FormError, btnPrimary, inputClass } from '@/components/btm';

export type ManagedUser = {
    id: number;
    name: string;
    email: string;
    legacy_user_id: number | null;
    is_active: boolean;
    roles: string[];
};

type Values = {
    name: string;
    email: string;
    legacy_user_id: string;
    password: string;
    password_confirmation: string;
    roles: string[];
    is_active: boolean;
};

export default function UserForm({
    roles,
    initial,
    action,
    method,
    submitLabel,
    isSelf = false,
}: {
    roles: string[];
    initial?: ManagedUser;
    action: string;
    method: 'post' | 'put';
    submitLabel: string;
    isSelf?: boolean;
}) {
    const form = useForm<Values>({
        name: initial?.name ?? '',
        email: initial?.email ?? '',
        legacy_user_id:
            initial?.legacy_user_id != null
                ? String(initial.legacy_user_id)
                : '',
        password: '',
        password_confirmation: '',
        roles: initial?.roles ?? [],
        is_active: initial?.is_active ?? true,
    });
    const { data, setData, errors, processing } = form;
    const errorMap = errors as Record<string, string>;
    const roleError = errorMap.roles ?? errorMap['roles.0'];

    const toggleRole = (role: string) => {
        setData(
            'roles',
            data.roles.includes(role)
                ? data.roles.filter((item) => item !== role)
                : [...data.roles, role],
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

            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Nama *" error={errors.name}>
                    <input
                        value={data.name}
                        onChange={(event) =>
                            setData('name', event.target.value)
                        }
                        className={inputClass}
                        autoComplete="name"
                        maxLength={255}
                        required
                    />
                </Field>
                <Field label="Email *" error={errors.email}>
                    <input
                        type="email"
                        value={data.email}
                        onChange={(event) =>
                            setData('email', event.target.value)
                        }
                        className={inputClass}
                        autoComplete="email"
                        maxLength={255}
                        required
                    />
                </Field>
                <Field label="Legacy User ID" error={errors.legacy_user_id}>
                    <input
                        type="number"
                        value={data.legacy_user_id}
                        onChange={(event) =>
                            setData('legacy_user_id', event.target.value)
                        }
                        className={inputClass}
                        inputMode="numeric"
                    />
                </Field>
                <Field
                    label={initial ? 'Kata sandi baru' : 'Kata sandi *'}
                    error={errors.password}
                >
                    <input
                        type="password"
                        value={data.password}
                        onChange={(event) =>
                            setData('password', event.target.value)
                        }
                        className={inputClass}
                        autoComplete="new-password"
                        required={!initial}
                    />
                </Field>
                <Field
                    label="Konfirmasi kata sandi"
                    error={errors.password_confirmation}
                >
                    <input
                        type="password"
                        value={data.password_confirmation}
                        onChange={(event) =>
                            setData('password_confirmation', event.target.value)
                        }
                        className={inputClass}
                        autoComplete="new-password"
                        required={!initial}
                    />
                </Field>
            </div>

            {initial && (
                <p className="text-xs text-muted-foreground">
                    Kosongkan kata sandi jika tidak ingin mengubahnya.
                </p>
            )}

            <fieldset>
                <legend className="mb-1 block text-sm font-medium">
                    Role *
                </legend>
                <div className="grid gap-2 rounded-xl border bg-card p-3 sm:grid-cols-3">
                    {roles.map((role) => (
                        <label
                            key={role}
                            className="flex items-center gap-2 text-sm"
                        >
                            <input
                                type="checkbox"
                                checked={data.roles.includes(role)}
                                onChange={() => toggleRole(role)}
                                className="size-4 rounded border-input accent-primary"
                            />
                            <span>{role}</span>
                        </label>
                    ))}
                </div>
                {roleError && (
                    <p
                        role="alert"
                        className="mt-1 text-xs text-red-600 dark:text-red-400"
                    >
                        {roleError}
                    </p>
                )}
            </fieldset>

            <label className="flex items-start gap-2 text-sm">
                <input
                    type="checkbox"
                    checked={data.is_active}
                    disabled={isSelf && initial != null}
                    onChange={(event) =>
                        setData('is_active', event.target.checked)
                    }
                    className="mt-0.5 size-4 rounded border-input accent-primary disabled:opacity-50"
                />
                <span>
                    <span className="font-medium">Akun aktif</span>
                    <span className="block text-xs text-muted-foreground">
                        {isSelf && initial
                            ? 'Anda tidak dapat menonaktifkan akun sendiri.'
                            : 'Pengguna nonaktif tidak dapat masuk ke sistem.'}
                    </span>
                </span>
            </label>

            <button type="submit" className={btnPrimary} disabled={processing}>
                {processing ? 'Menyimpan…' : submitLabel}
            </button>
        </form>
    );
}
