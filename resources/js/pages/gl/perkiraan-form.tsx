import { Head, Link, useForm } from '@inertiajs/react';
import {
    Field,
    FormError,
    PageTitle,
    btnPrimary,
    btnSecondary,
    inputClass,
} from '@/components/btm';

type ParentOption = {
    kode_perk: string;
    nama_perk: string;
    level_perk: number;
};

type PerkiraanRow = {
    kode_perk: string;
    nama_perk: string;
    kode_induk: string | null;
    level_perk: number;
    type_perk: string | null;
    g_or_d: string | null;
    d_or_k: string | null;
    is_bank: string | null;
};

type FormData = {
    kode_perk: string;
    kode_induk: string;
    nama_perk: string;
    type_perk: string;
    g_or_d: string;
    d_or_k: string;
    is_bank: boolean;
};

const TYPES = [
    'HARTA',
    'KEWAJIBAN',
    'MODAL',
    'PENDAPATAN',
    'BIAYA',
    'PAJAK',
    'LABA RUGI',
    'ADMINISTRATIF',
];

const DEBIT_TYPES = ['HARTA', 'BIAYA', 'PAJAK', 'ADMINISTRATIF'];

export default function PerkiraanForm({
    perkiraan,
    parents,
}: {
    perkiraan: PerkiraanRow | null;
    parents: ParentOption[];
}) {
    const isEdit = perkiraan !== null;

    const form = useForm<FormData>({
        kode_perk: perkiraan?.kode_perk ?? '',
        kode_induk: perkiraan?.kode_induk ?? '0',
        nama_perk: perkiraan?.nama_perk ?? '',
        type_perk: perkiraan?.type_perk ?? 'HARTA',
        g_or_d: perkiraan?.g_or_d ?? 'D',
        d_or_k: perkiraan?.d_or_k ?? 'D',
        is_bank: perkiraan?.is_bank === 'T',
    });

    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (isEdit) {
            form.put(
                `/gl/perkiraan/${encodeURIComponent(perkiraan.kode_perk)}`,
            );
        } else {
            form.post('/gl/perkiraan');
        }
    };

    return (
        <>
            <Head title={`${isEdit ? 'Ubah' : 'Tambah'} Akun Perkiraan`} />
            <div className="p-4">
                <PageTitle
                    title={`${isEdit ? 'Ubah' : 'Tambah'} Akun Perkiraan`}
                    action={
                        <Link href="/gl/perkiraan" className={btnSecondary}>
                            Kembali
                        </Link>
                    }
                />

                <FormError error={errors.btm} />

                <form
                    onSubmit={submit}
                    className="max-w-3xl space-y-4 rounded-xl border bg-card p-4"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Kode Akun" error={errors.kode_perk}>
                            <input
                                value={form.data.kode_perk}
                                onChange={(event) =>
                                    form.setData(
                                        'kode_perk',
                                        event.target.value,
                                    )
                                }
                                disabled={isEdit}
                                maxLength={20}
                                required={!isEdit}
                                className={inputClass + ' font-mono'}
                            />
                        </Field>

                        <Field label="Akun Induk" error={errors.kode_induk}>
                            <select
                                value={form.data.kode_induk}
                                onChange={(event) =>
                                    form.setData(
                                        'kode_induk',
                                        event.target.value,
                                    )
                                }
                                disabled={isEdit}
                                className={inputClass + ' font-mono'}
                            >
                                <option value="0">
                                    — Akun puncak (root) —
                                </option>
                                {parents.map((parent) => (
                                    <option
                                        key={parent.kode_perk}
                                        value={parent.kode_perk}
                                    >
                                        {'\u00A0'.repeat(parent.level_perk * 2)}
                                        {parent.kode_perk} — {parent.nama_perk}
                                    </option>
                                ))}
                            </select>
                        </Field>

                        <Field label="Nama Akun" error={errors.nama_perk}>
                            <input
                                value={form.data.nama_perk}
                                onChange={(event) =>
                                    form.setData(
                                        'nama_perk',
                                        event.target.value,
                                    )
                                }
                                maxLength={50}
                                required
                                className={inputClass}
                            />
                        </Field>

                        <Field label="Tipe Akun" error={errors.type_perk}>
                            <select
                                value={form.data.type_perk}
                                onChange={(event) => {
                                    const type = event.target.value;
                                    form.setData({
                                        ...form.data,
                                        type_perk: type,
                                        d_or_k: DEBIT_TYPES.includes(type)
                                            ? 'D'
                                            : 'K',
                                    });
                                }}
                                className={inputClass}
                            >
                                {TYPES.map((type) => (
                                    <option key={type} value={type}>
                                        {type}
                                    </option>
                                ))}
                            </select>
                        </Field>

                        <Field label="Grup / Detail" error={errors.g_or_d}>
                            <select
                                value={form.data.g_or_d}
                                onChange={(event) =>
                                    form.setData('g_or_d', event.target.value)
                                }
                                className={inputClass}
                            >
                                <option value="G">Grup (punya sub-akun)</option>
                                <option value="D">
                                    Detail (dapat diposting)
                                </option>
                            </select>
                        </Field>

                        <Field label="Saldo Normal" error={errors.d_or_k}>
                            <select
                                value={form.data.d_or_k}
                                onChange={(event) =>
                                    form.setData('d_or_k', event.target.value)
                                }
                                className={inputClass}
                            >
                                <option value="D">Debet</option>
                                <option value="K">Kredit</option>
                            </select>
                        </Field>
                    </div>

                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={form.data.is_bank}
                            onChange={(event) =>
                                form.setData('is_bank', event.target.checked)
                            }
                        />
                        Akun bank
                    </label>

                    {!isEdit && (
                        <p className="text-xs text-muted-foreground">
                            Format kode mengikuti level IBS: root 1 digit, level
                            1 = 3 digit, level 2 = 5 digit, level 3 = 7 digit,
                            dan harus diawali kode induk.
                        </p>
                    )}

                    <div className="flex flex-wrap gap-2">
                        <button
                            type="submit"
                            disabled={form.processing}
                            className={btnPrimary}
                        >
                            {form.processing ? 'Menyimpan…' : 'Simpan'}
                        </button>
                        <Link href="/gl/perkiraan" className={btnSecondary}>
                            Batal
                        </Link>
                    </div>
                </form>
            </div>
        </>
    );
}

PerkiraanForm.layout = {
    breadcrumbs: [
        { title: 'GL', href: '/gl/neraca-percobaan' },
        { title: 'Perkiraan (COA)', href: '/gl/perkiraan' },
    ],
};
