import { Head, Link } from '@inertiajs/react';
import { PageTitle, btnSecondary } from '@/components/btm';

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

type Row = Record<string, string | number | null | undefined>;

export default function MasterProducts({
    types,
    listings,
}: {
    types: TypeDef[];
    listings: Record<string, Row[]>;
}) {
    return (
        <>
            <Head title="Definisi Produk" />
            <div className="space-y-8 p-4">
                <PageTitle title="Definisi Produk & Integrasi COA" />

                <p className="text-sm text-muted-foreground">
                    Produk dan pemetaan akun perkiraan (COA) untuk tabungan dan
                    pembiayaan. Perubahan di sini langsung memengaruhi jurnal
                    rekening baru.
                </p>

                {types.map((type) => (
                    <section
                        key={type.key}
                        aria-labelledby={`master-${type.key}`}
                    >
                        <div className="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <h2
                                id={`master-${type.key}`}
                                className="font-semibold"
                            >
                                {type.label} ({listings[type.key]?.length ?? 0})
                            </h2>
                            <Link
                                href={`/master/produk/${type.key}/create`}
                                className={btnSecondary}
                            >
                                Tambah
                            </Link>
                        </div>
                        <div className="overflow-x-auto rounded-xl border">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left">
                                    <tr>
                                        <th scope="col" className="px-3 py-2">
                                            {type.pkLabel}
                                        </th>
                                        <th scope="col" className="px-3 py-2">
                                            Deskripsi
                                        </th>
                                        {type.summary.map((fieldName) => (
                                            <th
                                                key={fieldName}
                                                scope="col"
                                                className="px-3 py-2"
                                            >
                                                {type.fields.find(
                                                    (field) =>
                                                        field.name ===
                                                        fieldName,
                                                )?.label ?? fieldName}
                                            </th>
                                        ))}
                                        <th scope="col" className="px-3 py-2">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {(listings[type.key] ?? []).map((row) => {
                                        const key = String(row[type.pk] ?? '');
                                        return (
                                            <tr
                                                key={key}
                                                className="border-t hover:bg-muted/30"
                                            >
                                                <td className="px-3 py-2 font-mono">
                                                    {key}
                                                </td>
                                                <td className="px-3 py-2">
                                                    {String(
                                                        row[type.desc] ?? '-',
                                                    )}
                                                </td>
                                                {type.summary.map(
                                                    (fieldName) => (
                                                        <td
                                                            key={fieldName}
                                                            className="px-3 py-2 font-mono text-xs"
                                                        >
                                                            {String(
                                                                row[
                                                                    fieldName
                                                                ] ?? '-',
                                                            )}
                                                        </td>
                                                    ),
                                                )}
                                                <td className="px-3 py-2">
                                                    <Link
                                                        href={`/master/produk/${type.key}/${encodeURIComponent(key)}/edit`}
                                                        className="text-primary underline"
                                                    >
                                                        Edit
                                                    </Link>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                    {(listings[type.key] ?? []).length ===
                                        0 && (
                                        <tr>
                                            <td
                                                colSpan={
                                                    3 + type.summary.length
                                                }
                                                className="px-3 py-6 text-center text-muted-foreground"
                                            >
                                                Belum ada data.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </section>
                ))}
            </div>
        </>
    );
}

MasterProducts.layout = {
    breadcrumbs: [{ title: 'Definisi Produk', href: '/master/produk' }],
};
