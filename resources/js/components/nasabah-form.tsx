import { Link, useForm } from '@inertiajs/react';
import { ChevronDown, CircleAlert } from 'lucide-react';
import {
    useId,
    useState,
    type ChangeEvent,
    type FormEvent,
    type ReactNode,
} from 'react';
import { FormError, btnPrimary, inputClass } from '@/components/btm';
import { cn } from '@/lib/utils';

export type NasabahData = {
    nama_nasabah: string;
    jenis_kelamin: string;
    tempatlahir: string;
    tgllahir: string;
    jenis_id: string;
    no_id: string;
    kode_agama: string;
    alamat: string;
    desa: string;
    kecamatan: string;
    kota_kab: string;
    propinsi: string;
    kodepos: string;
    telpon: string;
    hp: string;
    email: string;
    sandi_pekerjaan: string;
    tempat_bekerja: string;
    nama_kantor: string;
    keterangan: string;
};

const EMPTY: NasabahData = {
    nama_nasabah: '',
    jenis_kelamin: 'L',
    tempatlahir: '',
    tgllahir: '',
    jenis_id: '',
    no_id: '',
    kode_agama: '',
    alamat: '',
    desa: '',
    kecamatan: '',
    kota_kab: '',
    propinsi: '',
    kodepos: '',
    telpon: '',
    hp: '',
    email: '',
    sandi_pekerjaan: '',
    tempat_bekerja: '',
    nama_kantor: '',
    keterangan: '',
};

export type NasabahRefs = {
    agama: string[];
    identitas: { jenis_id: string; nama_identitas: string }[];
    pekerjaan: { kode_pekerjaan: string; deskripsi_pekerjaan: string }[];
    propinsi: { kode_provinsi: string; nama_provinsi: string }[];
};

const controlClass = cn(
    inputClass,
    'h-auto rounded-lg bg-background px-3 py-2 placeholder:text-muted-foreground/60 aria-invalid:border-destructive',
);

function FormField({
    htmlFor,
    label,
    required,
    error,
    className,
    children,
}: {
    htmlFor: string;
    label: string;
    required?: boolean;
    error?: string | null;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={className}>
            <label
                htmlFor={htmlFor}
                className="mb-1.5 block text-xs font-medium text-foreground"
            >
                {label}
                {required ? <span className="text-primary"> *</span> : null}
            </label>
            {children}
            {error ? (
                <FieldErrorLine id={`${htmlFor}-error`} message={error} />
            ) : null}
        </div>
    );
}

function FieldErrorLine({ id, message }: { id: string; message: string }) {
    return (
        <p
            id={id}
            role="alert"
            className="mt-1.5 flex items-start gap-1 text-xs text-red-600 dark:text-red-400"
        >
            <CircleAlert className="mt-0.5 size-3.5 shrink-0" />
            <span>{message}</span>
        </p>
    );
}

function FormSection({
    headingId,
    number,
    title,
    children,
}: {
    headingId: string;
    number: string;
    title: string;
    children: ReactNode;
}) {
    return (
        <section aria-labelledby={headingId}>
            <div className="mb-3.5 flex items-center gap-2">
                <span className="text-[11px] font-semibold tracking-wider text-primary uppercase">
                    {number}
                </span>
                <h3
                    id={headingId}
                    className="text-xs font-semibold tracking-wider text-foreground/90 uppercase"
                >
                    {title}
                </h3>
                <div className="ml-1 h-px flex-1 bg-border/80" />
            </div>
            {children}
        </section>
    );
}

export default function NasabahForm({
    refs,
    initial,
    action,
    method,
    submitLabel,
    variant = 'page',
    extraData,
    cancelHref,
    onCancel,
    onSuccess,
}: {
    refs: NasabahRefs;
    initial?: Partial<Record<keyof NasabahData, string | null>>;
    action: string;
    method: 'post' | 'put';
    submitLabel: string;
    variant?: 'page' | 'sheet';
    extraData?: Record<string, string>;
    cancelHref?: string;
    onCancel?: () => void;
    onSuccess?: () => void;
}) {
    const idPrefix = useId().replaceAll(':', '');
    const fieldId = (key: keyof NasabahData) => `${idPrefix}-${key}`;

    const normalized = { ...EMPTY };
    if (initial) {
        (Object.keys(EMPTY) as (keyof NasabahData)[]).forEach((key) => {
            const value = initial[key];
            normalized[key] =
                value === null || value === undefined ? '' : String(value);
        });
        if (normalized.tgllahir.startsWith('0000')) {
            normalized.tgllahir = '';
        }
    }

    const form = useForm<NasabahData>(normalized);
    const { data, setData, errors, processing } = form;
    const [nameError, setNameError] = useState<string | null>(null);

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (data.nama_nasabah.trim() === '') {
            setNameError('Nama nasabah wajib diisi.');
            document.getElementById(fieldId('nama_nasabah'))?.focus();
            return;
        }

        setNameError(null);

        if (extraData) {
            form.transform((current) => ({ ...current, ...extraData }));
        }

        const options = {
            preserveScroll: true,
            onSuccess: () => onSuccess?.(),
        };

        if (method === 'post') {
            form.post(action, options);
        } else {
            form.put(action, options);
        }
    };

    const bindText = (key: keyof NasabahData) => ({
        id: fieldId(key),
        value: data[key],
        onChange: (
            event: ChangeEvent<
                HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement
            >,
        ) => {
            setData(key, event.target.value);
            if (key === 'nama_nasabah') {
                setNameError(null);
            }
        },
        'aria-invalid': Boolean(
            errors[key] || (key === 'nama_nasabah' && nameError),
        ),
        'aria-describedby': `${fieldId(key)}-error`,
        className: controlClass,
    });

    const bindSelect = (key: keyof NasabahData) => ({
        ...bindText(key),
        className: cn(controlClass, 'appearance-none pr-9'),
    });

    const selectWrapper = (select: ReactNode) => (
        <div className="relative">
            {select}
            <ChevronDown className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground" />
        </div>
    );

    const footer = (
        <div
            className={cn(
                'flex shrink-0 items-center justify-between gap-4 border-t border-border px-5 py-3.5 sm:px-6',
                variant === 'sheet' && 'bg-card/95 backdrop-blur-sm',
            )}
        >
            <p className="text-[11px] text-muted-foreground sm:text-xs">
                <span className="text-primary">*</span> Wajib diisi
            </p>
            <div className="flex items-center gap-2.5">
                {onCancel ? (
                    <button
                        type="button"
                        onClick={onCancel}
                        className="rounded-lg border border-transparent px-4 py-2 text-xs font-medium text-muted-foreground transition-colors hover:border-border hover:bg-accent hover:text-foreground focus-visible:border-ring focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none sm:text-sm"
                    >
                        Batal
                    </button>
                ) : cancelHref ? (
                    <Link
                        href={cancelHref}
                        className="rounded-lg border border-transparent px-4 py-2 text-xs font-medium text-muted-foreground transition-colors hover:border-border hover:bg-accent hover:text-foreground focus-visible:border-ring focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none sm:text-sm"
                    >
                        Batal
                    </Link>
                ) : null}
                <button
                    type="submit"
                    disabled={processing}
                    className={cn(
                        btnPrimary,
                        'px-4 py-2 text-xs font-semibold shadow-sm transition-all focus-visible:ring-2 focus-visible:ring-ring/50 active:scale-[0.98] sm:px-5 sm:text-sm',
                    )}
                >
                    {processing ? 'Menyimpan…' : submitLabel}
                </button>
            </div>
        </div>
    );

    const body = (
        <div className="space-y-7">
            <FormError error={(errors as Record<string, string>).btm} />

            <FormSection
                headingId={`${idPrefix}-section-1`}
                number="01"
                title="Identitas Pribadi"
            >
                <div className="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                    <FormField
                        htmlFor={fieldId('nama_nasabah')}
                        label="Nama nasabah"
                        required
                        error={nameError ?? errors.nama_nasabah}
                        className="sm:col-span-2"
                    >
                        <input
                            {...bindText('nama_nasabah')}
                            autoComplete="name"
                            maxLength={100}
                            placeholder="Masukkan nama lengkap sesuai identitas"
                        />
                    </FormField>

                    <fieldset>
                        <legend className="mb-1.5 block text-xs font-medium text-foreground">
                            Jenis kelamin
                        </legend>
                        <div className="grid h-[38px] grid-cols-2 rounded-lg border border-input bg-background p-0.5">
                            {[
                                { value: 'L', label: 'Laki-laki' },
                                { value: 'P', label: 'Perempuan' },
                            ].map((option) => (
                                <label
                                    key={option.value}
                                    className="relative flex cursor-pointer items-center justify-center"
                                >
                                    <input
                                        type="radio"
                                        name={`${idPrefix}-jenis_kelamin`}
                                        value={option.value}
                                        checked={
                                            data.jenis_kelamin === option.value
                                        }
                                        onChange={() =>
                                            setData(
                                                'jenis_kelamin',
                                                option.value,
                                            )
                                        }
                                        className="peer sr-only"
                                    />
                                    <span className="flex h-full w-full items-center justify-center rounded-md border border-transparent text-xs font-medium text-muted-foreground transition-all peer-checked:border-border peer-checked:bg-muted peer-checked:text-foreground peer-focus-visible:ring-1 peer-focus-visible:ring-ring">
                                        {option.label}
                                    </span>
                                </label>
                            ))}
                        </div>
                        {errors.jenis_kelamin ? (
                            <FieldErrorLine
                                id={`${fieldId('jenis_kelamin')}-error`}
                                message={errors.jenis_kelamin}
                            />
                        ) : null}
                    </fieldset>

                    <FormField
                        htmlFor={fieldId('kode_agama')}
                        label="Agama"
                        error={errors.kode_agama}
                    >
                        {selectWrapper(
                            <select {...bindSelect('kode_agama')}>
                                <option value="">- pilih -</option>
                                {refs.agama.map((agama) => (
                                    <option key={agama} value={agama}>
                                        {agama}
                                    </option>
                                ))}
                            </select>,
                        )}
                    </FormField>

                    <FormField
                        htmlFor={fieldId('tempatlahir')}
                        label="Tempat lahir"
                        error={errors.tempatlahir}
                    >
                        <input
                            {...bindText('tempatlahir')}
                            maxLength={50}
                            placeholder="Contoh: Pekanbaru"
                        />
                    </FormField>

                    <FormField
                        htmlFor={fieldId('tgllahir')}
                        label="Tanggal lahir"
                        error={errors.tgllahir}
                    >
                        <input
                            type="date"
                            {...bindText('tgllahir')}
                            className={cn(
                                controlClass,
                                'dark:[color-scheme:dark]',
                            )}
                        />
                    </FormField>

                    <FormField
                        htmlFor={fieldId('jenis_id')}
                        label="Jenis identitas"
                        error={errors.jenis_id}
                    >
                        {selectWrapper(
                            <select {...bindSelect('jenis_id')}>
                                <option value="">- pilih -</option>
                                {refs.identitas.map((identitas) => (
                                    <option
                                        key={identitas.jenis_id}
                                        value={identitas.jenis_id}
                                    >
                                        {identitas.nama_identitas}
                                    </option>
                                ))}
                            </select>,
                        )}
                    </FormField>

                    <FormField
                        htmlFor={fieldId('no_id')}
                        label="Nomor identitas"
                        error={errors.no_id}
                    >
                        <input
                            {...bindText('no_id')}
                            inputMode="numeric"
                            maxLength={30}
                            placeholder="1471012304880001"
                            className={cn(controlClass, 'font-mono')}
                        />
                    </FormField>
                </div>
            </FormSection>

            <FormSection
                headingId={`${idPrefix}-section-2`}
                number="02"
                title="Alamat Domisili"
            >
                <div className="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                    <FormField
                        htmlFor={fieldId('alamat')}
                        label="Alamat"
                        error={errors.alamat}
                        className="sm:col-span-2"
                    >
                        <textarea
                            {...bindText('alamat')}
                            rows={2}
                            maxLength={100}
                            placeholder="Nama jalan, nomor rumah, RT/RW"
                            className={cn(controlClass, 'resize-none')}
                        />
                    </FormField>

                    <FormField
                        htmlFor={fieldId('desa')}
                        label="Desa/Kelurahan"
                        error={errors.desa}
                    >
                        <input
                            {...bindText('desa')}
                            maxLength={50}
                            placeholder="Contoh: Simpang Baru"
                        />
                    </FormField>

                    <FormField
                        htmlFor={fieldId('kecamatan')}
                        label="Kecamatan"
                        error={errors.kecamatan}
                    >
                        <input
                            {...bindText('kecamatan')}
                            maxLength={50}
                            placeholder="Contoh: Bina Widya"
                        />
                    </FormField>

                    <FormField
                        htmlFor={fieldId('kota_kab')}
                        label="Kota/Kabupaten"
                        error={errors.kota_kab}
                    >
                        <input
                            {...bindText('kota_kab')}
                            maxLength={50}
                            placeholder="Contoh: Pekanbaru"
                        />
                    </FormField>

                    <FormField
                        htmlFor={fieldId('propinsi')}
                        label="Propinsi"
                        error={errors.propinsi}
                    >
                        {selectWrapper(
                            <select {...bindSelect('propinsi')}>
                                <option value="">- pilih -</option>
                                {refs.propinsi.map((propinsi) => (
                                    <option
                                        key={propinsi.kode_provinsi}
                                        value={propinsi.nama_provinsi}
                                    >
                                        {propinsi.nama_provinsi}
                                    </option>
                                ))}
                            </select>,
                        )}
                    </FormField>

                    <FormField
                        htmlFor={fieldId('kodepos')}
                        label="Kode pos"
                        error={errors.kodepos}
                    >
                        <input
                            {...bindText('kodepos')}
                            autoComplete="postal-code"
                            inputMode="numeric"
                            maxLength={10}
                            placeholder="28293"
                            className={cn(controlClass, 'font-mono')}
                        />
                    </FormField>
                </div>
            </FormSection>

            <FormSection
                headingId={`${idPrefix}-section-3`}
                number="03"
                title="Kontak"
            >
                <div className="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                    <FormField
                        htmlFor={fieldId('hp')}
                        label="HP"
                        error={errors.hp}
                    >
                        <input
                            type="tel"
                            {...bindText('hp')}
                            autoComplete="tel"
                            inputMode="tel"
                            maxLength={50}
                            placeholder="0812-xxxx-xxxx"
                        />
                    </FormField>

                    <FormField
                        htmlFor={fieldId('telpon')}
                        label="Telepon"
                        error={errors.telpon}
                    >
                        <input
                            type="tel"
                            {...bindText('telpon')}
                            autoComplete="tel"
                            inputMode="tel"
                            maxLength={50}
                            placeholder="(0761) xxx-xxx"
                        />
                    </FormField>

                    <FormField
                        htmlFor={fieldId('email')}
                        label="Email"
                        error={errors.email}
                        className="sm:col-span-2"
                    >
                        <input
                            type="email"
                            {...bindText('email')}
                            autoComplete="email"
                            maxLength={50}
                            placeholder="nama@email.com"
                        />
                    </FormField>
                </div>
            </FormSection>

            <FormSection
                headingId={`${idPrefix}-section-4`}
                number="04"
                title="Pekerjaan & Keterangan"
            >
                <div className="grid grid-cols-1 gap-x-4 gap-y-4 pb-2 sm:grid-cols-2">
                    <FormField
                        htmlFor={fieldId('sandi_pekerjaan')}
                        label="Pekerjaan"
                        error={errors.sandi_pekerjaan}
                    >
                        {selectWrapper(
                            <select {...bindSelect('sandi_pekerjaan')}>
                                <option value="">- pilih -</option>
                                {refs.pekerjaan.map((pekerjaan) => (
                                    <option
                                        key={pekerjaan.kode_pekerjaan}
                                        value={pekerjaan.kode_pekerjaan}
                                    >
                                        {pekerjaan.deskripsi_pekerjaan}
                                    </option>
                                ))}
                            </select>,
                        )}
                    </FormField>

                    <FormField
                        htmlFor={fieldId('tempat_bekerja')}
                        label="Tempat bekerja"
                        error={errors.tempat_bekerja}
                    >
                        <input
                            {...bindText('tempat_bekerja')}
                            maxLength={100}
                            placeholder="Kota atau lokasi kerja"
                        />
                    </FormField>

                    <FormField
                        htmlFor={fieldId('nama_kantor')}
                        label="Nama kantor"
                        error={errors.nama_kantor}
                        className="sm:col-span-2"
                    >
                        <input
                            {...bindText('nama_kantor')}
                            maxLength={100}
                            placeholder="Nama perusahaan atau instansi"
                        />
                    </FormField>

                    <FormField
                        htmlFor={fieldId('keterangan')}
                        label="Keterangan"
                        error={errors.keterangan}
                        className="sm:col-span-2"
                    >
                        <textarea
                            {...bindText('keterangan')}
                            rows={2}
                            maxLength={100}
                            placeholder="Catatan tambahan mengenai nasabah (opsional)"
                            className={cn(controlClass, 'resize-none')}
                        />
                    </FormField>
                </div>
            </FormSection>
        </div>
    );

    if (variant === 'sheet') {
        return (
            <form
                onSubmit={submit}
                className="flex min-h-0 flex-1 flex-col"
                noValidate
            >
                <div className="custom-scrollbar flex-1 overflow-y-auto px-5 py-5 sm:px-6">
                    {body}
                </div>
                {footer}
            </form>
        );
    }

    return (
        <form onSubmit={submit} className="max-w-3xl" noValidate>
            <div className="overflow-hidden rounded-xl border border-border bg-card shadow-xs">
                <div className="px-5 py-6 sm:p-6">{body}</div>
                {footer}
            </div>
        </form>
    );
}
