<?php

namespace App\Models;

use App\Casts\LegacyTextCast;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nasabah extends LegacyModel
{
    protected $table = 'nasabah';

    protected $primaryKey = 'nasabah_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'nama_nasabah' => LegacyTextCast::class,
            'alamat' => LegacyTextCast::class,
            'alamat_ktp' => LegacyTextCast::class,
            'alamat_surat' => LegacyTextCast::class,
            'tempatlahir' => LegacyTextCast::class,
            'keterangan' => LegacyTextCast::class,
            'desa' => LegacyTextCast::class,
            'kecamatan' => LegacyTextCast::class,
            'kota_kab' => LegacyTextCast::class,
            'propinsi' => LegacyTextCast::class,
            'nama_kantor' => LegacyTextCast::class,
            'tempat_bekerja' => LegacyTextCast::class,
            'tujuan_pembukaan_rekening_tab' => LegacyTextCast::class,
            'tujuan_penggunaan_dana' => LegacyTextCast::class,
        ];
    }

    public function tabung(): HasMany
    {
        return $this->hasMany(Tabung::class, 'nasabah_id', 'nasabah_id');
    }

    public function kredit(): HasMany
    {
        return $this->hasMany(Kredit::class, 'nasabah_id', 'nasabah_id');
    }
}
