import { Head, Link, useForm } from '@inertiajs/react';
import {
    Field,
    FormError,
    PageTitle,
    btnPrimary,
    btnSecondary,
    inputClass,
} from '@/components/btm';

type FieldDef = {
    name: string;
    label: string;
    type: 'text' | 'number' | 'coa';
};

type TypeDef = {
    key: string;
    label: string;
    pk: string;
    pkLabel: string;
    pkMax: number;
    desc: string;
    summary: string[];
    fields: FieldDef[];
};

type CoaOption = { kode_perk: string; nama_perk: string };

type Values = Record<string, string | number | null | undefined>;

export default function MasterProductForm({
    definition,
    values,
    coa,
}: {
    definition: TypeDef;
    values: Values | null;
    coa: CoaOption[];
}) {
    const isEdit = values !== null;

    const initial: Record<string, string> = {
        [definition.pk]: values ? String(values[definition.pk] ?? '') : '',
        [definition.desc]: values ? String(values[definition.desc] ?? '') : '',
    };
    for (const field of definition.fields) {
        initial[field.name] = values ? String(values[field.name] ?? '') : '';
    }

    const form = useForm<Record<string, string>>(initial);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        if (isEdit) {
            form.put(
                `/master/produk/${definition.key}/${encodeURIComponent(String(values[definition.pk] ?? ''))}`,
            );
        } else {
            form.post(`/master/produk/${definition.key}`);
        }
    };

    return (
        <>
            <Head title={`${isEdit ? 'Ubah' : 'Tambah'} ${definition.label}`} />
            <div className="p-4">
                <PageTitle
                    title={`${isEdit ? 'Ubah' : 'Tambah'} ${definition.label}`}
                    action={
                        <Link href="/master/produk" className={btnSecondary}>
                            Kembali
                        </Link>
                    }
                />

                <FormError error={form.errors.btm} />

                <form
                    onSubmit={submit}
                    className="max-w-3xl space-y-4 rounded-xl border bg-card p-4"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label={definition.pkLabel}
                            error={form.errors[definition.pk]}
                        >
                            <input
                                value={form.data[definition.pk]}
                                onChange={(event) =>
                                    form.setData(
                                        definition.pk,
                                        event.target.value,
                                    )
                                }
                                disabled={isEdit}
                                maxLength={definition.pkMax}
                                required={!isEdit}
                                className={inputClass + ' font-mono'}
                            />
                        </Field>

                        <Field
                            label="Deskripsi"
                            error={form.errors[definition.desc]}
                        >
                            <input
                                value={form.data[definition.desc]}
                                onChange={(event) =>
                                    form.setData(
                                        definition.desc,
                                        event.target.value,
                                    )
                                }
                                maxLength={40}
                                required
                                className={inputClass}
                            />
                        </Field>

                        {definition.fields.map((field) => (
                            <Field
                                key={field.name}
                                label={field.label}
                                error={form.errors[field.name]}
                            >
                                {field.type === 'coa' ? (
                                    <select
                                        value={form.data[field.name]}
                                        onChange={(event) =>
                                            form.setData(
                                                field.name,
                                                event.target.value,
                                            )
                                        }
                                        className={inputClass + ' font-mono'}
                                    >
                                        <option value="">— Kosong —</option>
                                        {coa.map((option) => (
                                            <option
                                                key={option.kode_perk}
                                                value={option.kode_perk}
                                            >
                                                {option.kode_perk} —{' '}
                                                {option.nama_perk}
                                            </option>
                                        ))}
                                    </select>
                                ) : (
                                    <input
                                        type={field.type}
                                        step="any"
                                        min={
                                            field.type === 'number'
                                                ? 0
                                                : undefined
                                        }
                                        value={form.data[field.name]}
                                        onChange={(event) =>
                                            form.setData(
                                                field.name,
                                                event.target.value,
                                            )
                                        }
                                        className={
                                            inputClass +
                                            (field.type === 'number'
                                                ? ' font-mono tabular-nums'
                                                : '')
                                        }
                                    />
                                )}
                            </Field>
                        ))}
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <button
                            type="submit"
                            disabled={form.processing}
                            className={btnPrimary}
                        >
                            {form.processing ? 'Menyimpan…' : 'Simpan'}
                        </button>
                        <Link href="/master/produk" className={btnSecondary}>
                            Batal
                        </Link>
                    </div>
                </form>
            </div>
        </>
    );
}

MasterProductForm.layout = {
    breadcrumbs: [{ title: 'Definisi Produk', href: '/master/produk' }],
};
