import { useForm } from '@inertiajs/react';
import type { ChangeEvent, FormEvent } from 'react';
import { Field, FormError, btnPrimary, inputClass } from '@/components/btm';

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

export default function NasabahForm({
    refs,
    initial,
    action,
    method,
    submitLabel,
}: {
    refs: NasabahRefs;
    initial?: Partial<Record<keyof NasabahData, string | null>>;
    action: string;
    method: 'post' | 'put';
    submitLabel: string;
}) {
    const normalized = { ...EMPTY };
    if (initial) {
        (Object.keys(EMPTY) as (keyof NasabahData)[]).forEach((k) => {
            const v = initial[k];
            normalized[k] = v ?? '';
        });
    }

    const form = useForm<NasabahData>(normalized);
    const { data, setData, errors, processing } = form;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (method === 'post') {
            form.post(action, { preserveScroll: true });
        } else {
            form.put(action, { preserveScroll: true });
        }
    };

    const bind = (key: keyof NasabahData) => ({
        value: data[key] ?? '',
        onChange: (
            e: ChangeEvent<
                HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement
            >,
        ) => setData(key, e.target.value),
        className: inputClass,
    });

    return (
        <form onSubmit={submit} className="max-w-3xl space-y-4">
            <FormError error={(errors as Record<string, string>).btm} />

            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Nama nasabah *" error={errors.nama_nasabah}>
                    <input
                        {...bind('nama_nasabah')}
                        autoComplete="name"
                        required
                        maxLength={100}
                    />
                </Field>
                <Field label="Jenis kelamin" error={errors.jenis_kelamin}>
                    <select {...bind('jenis_kelamin')}>
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </Field>
                <Field label="Tempat lahir" error={errors.tempatlahir}>
                    <input {...bind('tempatlahir')} maxLength={50} />
                </Field>
                <Field label="Tanggal lahir" error={errors.tgllahir}>
                    <input type="date" {...bind('tgllahir')} />
                </Field>
                <Field label="Jenis identitas" error={errors.jenis_id}>
                    <select {...bind('jenis_id')}>
                        <option value="">- pilih -</option>
                        {refs.identitas.map((r) => (
                            <option key={r.jenis_id} value={r.jenis_id}>
                                {r.nama_identitas}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label="Nomor identitas" error={errors.no_id}>
                    <input
                        {...bind('no_id')}
                        inputMode="numeric"
                        maxLength={30}
                    />
                </Field>
                <Field label="Agama" error={errors.kode_agama}>
                    <select {...bind('kode_agama')}>
                        <option value="">- pilih -</option>
                        {refs.agama.map((a) => (
                            <option key={a} value={a}>
                                {a}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label="Pekerjaan" error={errors.sandi_pekerjaan}>
                    <select {...bind('sandi_pekerjaan')}>
                        <option value="">- pilih -</option>
                        {refs.pekerjaan.map((p) => (
                            <option
                                key={p.kode_pekerjaan}
                                value={p.kode_pekerjaan}
                            >
                                {p.deskripsi_pekerjaan}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label="Alamat" error={errors.alamat}>
                    <input
                        {...bind('alamat')}
                        autoComplete="street-address"
                        maxLength={100}
                    />
                </Field>
                <Field label="Desa/Kelurahan" error={errors.desa}>
                    <input {...bind('desa')} maxLength={50} />
                </Field>
                <Field label="Kecamatan" error={errors.kecamatan}>
                    <input {...bind('kecamatan')} maxLength={50} />
                </Field>
                <Field label="Kota/Kabupaten" error={errors.kota_kab}>
                    <input {...bind('kota_kab')} maxLength={50} />
                </Field>
                <Field label="Propinsi" error={errors.propinsi}>
                    <select {...bind('propinsi')}>
                        <option value="">- pilih -</option>
                        {refs.propinsi.map((p) => (
                            <option
                                key={p.kode_provinsi}
                                value={p.nama_provinsi}
                            >
                                {p.nama_provinsi}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label="Kode pos" error={errors.kodepos}>
                    <input
                        {...bind('kodepos')}
                        autoComplete="postal-code"
                        inputMode="numeric"
                        maxLength={10}
                    />
                </Field>
                <Field label="Telepon" error={errors.telpon}>
                    <input
                        {...bind('telpon')}
                        autoComplete="tel"
                        inputMode="tel"
                        maxLength={50}
                    />
                </Field>
                <Field label="HP" error={errors.hp}>
                    <input
                        {...bind('hp')}
                        autoComplete="tel"
                        inputMode="tel"
                        maxLength={50}
                    />
                </Field>
                <Field label="Email" error={errors.email}>
                    <input
                        type="email"
                        {...bind('email')}
                        autoComplete="email"
                        maxLength={50}
                    />
                </Field>
                <Field label="Tempat bekerja" error={errors.tempat_bekerja}>
                    <input {...bind('tempat_bekerja')} maxLength={100} />
                </Field>
                <Field label="Nama kantor" error={errors.nama_kantor}>
                    <input {...bind('nama_kantor')} maxLength={100} />
                </Field>
                <Field label="Keterangan" error={errors.keterangan}>
                    <input {...bind('keterangan')} maxLength={100} />
                </Field>
            </div>

            <button type="submit" className={btnPrimary} disabled={processing}>
                {processing ? 'Menyimpan…' : submitLabel}
            </button>
        </form>
    );
}
