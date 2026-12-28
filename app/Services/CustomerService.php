<?php

namespace App\Services;

use App\Exceptions\BtmException;
use App\Exceptions\NasabahTerpakaiException;
use App\Legacy\IbsSettings;
use App\Legacy\LegacyLock;
use App\Models\BtmSetting;
use App\Models\Nasabah;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    /** Field yang boleh diisi dari form (whitelist). */
    private const FIELDS = [
        'nama_nasabah', 'alamat', 'telpon', 'jenis_kelamin', 'tempatlahir', 'tgllahir',
        'jenis_id', 'no_id', 'keterangan', 'kode_agama', 'desa', 'kecamatan', 'kota_kab',
        'propinsi', 'sandi_pekerjaan', 'alamat_ktp', 'alamat_surat', 'email', 'hp',
        'tempat_bekerja', 'nama_kantor', 'kodepos', 'npwp', 'nama_ibu_kandung', 'nama_alias',
    ];

    public function __construct(private readonly IbsSettings $settings) {}

    /** @return LengthAwarePaginator<int, Nasabah> */
    public function paginate(string $search = ''): LengthAwarePaginator
    {
        return Nasabah::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('nama_nasabah', 'like', "%{$search}%")
                        ->orWhere('nasabah_id', 'like', "%{$search}%")
                        ->orWhere('no_id', 'like', "%{$search}%");
                });
            })
            ->orderBy('nasabah_id')
            ->select([
                'nasabah_id', 'nama_nasabah', 'alamat', 'telpon', 'jenis_kelamin',
                'jenis_id', 'no_id', 'hp', 'sandi_pekerjaan', 'kota_kab', 'propinsi',
                'tgl_register', 'verifikasi',
            ])
            ->paginate(10)
            ->withQueryString();
    }

    public function find(string $customerId): Nasabah
    {
        return Nasabah::query()->findOrFail($customerId);
    }

    public function detail(string $customerId): Nasabah
    {
        return Nasabah::query()->with(['tabung', 'kredit'])->findOrFail($customerId);
    }

    /**
     * @return array<string, mixed>
     */
    public function references(): array
    {
        $connection = DB::connection('legacy');

        return [
            'agama' => $connection->table('css_kode_agama')->orderBy('deskripsi')->pluck('deskripsi'),
            'identitas' => $connection->table('css_kode_jenis_identitas')->orderBy('jenis_id')->get(['jenis_id', 'nama_identitas']),
            'pekerjaan' => $connection->table('css_kode_pekerjaan')->orderBy('kode_pekerjaan')->get(['kode_pekerjaan', 'deskripsi_pekerjaan']),
            'propinsi' => $connection->table('css_kode_propvinsi')->orderBy('kode_provinsi')->get(['kode_provinsi', 'nama_provinsi']),
        ];
    }

    /** @param array<string, mixed> $in */
    public function create(array $in, int $userId, ?string $tgl = null): Nasabah
    {
        $this->validateBasics($in);

        return LegacyLock::run(['nasabah'], function () use ($in, $userId, $tgl) {
            $max = (int) DB::connection('legacy')
                ->table('nasabah')
                ->selectRaw('COALESCE(MAX(CAST(nasabah_id AS UNSIGNED)), 0) AS m')
                ->value('m');

            $nasabah = new Nasabah;
            $nasabah->nasabah_id = sprintf('%06d', $max + 1);
            $this->fill($nasabah, $in);
            $nasabah->jenis_kelamin = $nasabah->jenis_kelamin ?: 'L';
            $nasabah->tgl_register = $tgl ?? date('Y-m-d');
            $nasabah->kode_kantor = BtmSetting::get('kode_kantor', '06');
            $nasabah->userid = $userId;
            $nasabah->verifikasi = $this->settings->cssVerifikasiData();
            $nasabah->save();

            return $nasabah->fresh();
        });
    }

    /** @param array<string, mixed> $in */
    public function update(string $nasabahId, array $in): Nasabah
    {
        $this->validateBasics($in);

        // tabung/kredit/deposito ikut dikunci: trigger nasabah_after_upd_tr menyentuhnya
        return LegacyLock::run(['nasabah', 'tabung', 'kredit', 'deposito'], function () use ($nasabahId, $in) {
            $nasabah = Nasabah::query()->where('nasabah_id', $nasabahId)->first();
            if (! $nasabah) {
                throw new BtmException("Nasabah {$nasabahId} tidak ditemukan.");
            }

            $this->fill($nasabah, $in);
            $nasabah->save();

            return $nasabah->fresh();
        });
    }

    public function delete(string $nasabahId): void
    {
        LegacyLock::run(['nasabah', 'tabung', 'kredit', 'deposito'], function () use ($nasabahId) {
            $conn = DB::connection('legacy');

            if ($conn->table('tabung')->where('nasabah_id', $nasabahId)->exists()) {
                throw new NasabahTerpakaiException('Nasabah ID ini digunakan di table TABUNG. Tidak boleh dihapus!');
            }

            if ($conn->table('kredit')->where('nasabah_id', $nasabahId)->exists()) {
                throw new NasabahTerpakaiException('Nasabah ID ini digunakan di table KREDIT. Tidak boleh dihapus!');
            }

            $conn->table('nasabah')->where('nasabah_id', $nasabahId)->delete();
        });
    }

    /** @param array<string, mixed> $in */
    private function validateBasics(array $in): void
    {
        $nama = trim((string) ($in['nama_nasabah'] ?? ''));
        if ($nama === '') {
            throw new BtmException('Nama nasabah wajib diisi.');
        }

        if (isset($in['jenis_kelamin']) && $in['jenis_kelamin'] !== '' && ! in_array($in['jenis_kelamin'], ['L', 'P'], true)) {
            throw new BtmException('Jenis kelamin harus L atau P.');
        }
    }

    /** @param array<string, mixed> $in */
    private function fill(Nasabah $nasabah, array $in): void
    {
        foreach (self::FIELDS as $field) {
            if (! array_key_exists($field, $in)) {
                continue;
            }

            $value = $in[$field];

            if ($field === 'tgllahir') {
                $value = ($value === null || $value === '') ? null : $value;

                // Jangan menulis tanggal invalid ke kolom date
                if ($value !== null && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                    throw new BtmException('Format tanggal lahir harus YYYY-MM-DD.');
                }
            }

            $nasabah->{$field} = ($value === '' ? null : $value);
        }
    }
}
