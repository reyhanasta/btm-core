<?php

namespace Tests\Feature;

use App\Exceptions\BtmException;
use App\Exceptions\NasabahTerpakaiException;
use App\Models\Nasabah;
use App\Services\CustomerService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\LegacyTestCase;

class CustomerServiceTest extends LegacyTestCase
{
    private function service(): CustomerService
    {
        return app(CustomerService::class);
    }

    public function test_create_memberi_id_berurutan_6_digit_dan_metadata(): void
    {
        $nasabah = $this->service()->create([
            'nama_nasabah' => 'BUDI SANTOSO',
            'alamat' => 'Jl. Melati 12',
            'telpon' => '08123456789',
            'jenis_kelamin' => 'L',
            'jenis_id' => '2',
            'no_id' => '1403010101900001',
            'kode_agama' => 'Islam',
            'tgl_lahir' => null,
        ], 1, '2026-12-19');

        // field 'tgl_lahir' bukan field valid (diabaikan); field benar 'tgllahir'
        $this->assertSame('000002', $nasabah->nasabah_id);
        $this->assertSame('BUDI SANTOSO', $nasabah->nama_nasabah);
        $this->assertSame('06', $nasabah->kode_kantor);
        $this->assertSame(1, (int) $nasabah->userid);
        $this->assertSame('2026-12-19', $nasabah->tgl_register);
        $this->assertSame('2', $nasabah->jenis_id);
        $this->assertNull($nasabah->tgllahir);

        // id berikutnya berurutan
        $next = $this->service()->create(['nama_nasabah' => 'SITI AMINAH', 'jenis_kelamin' => 'P'], 1);
        $this->assertSame('000003', $next->nasabah_id);
    }

    public function test_create_tanpa_nama_atau_jenis_kelamin_salah_ditolak(): void
    {
        foreach ([['nama_nasabah' => ''], ['nama_nasabah' => 'X', 'jenis_kelamin' => 'X']] as $in) {
            try {
                $this->service()->create($in, 1);
                $this->fail('Seharusnya ditolak');
            } catch (BtmException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(1, DB::connection('legacy')->table('nasabah')->count());
    }

    public function test_paginate_mencari_nomor_identitas_dan_memuat_kolom_tampilan(): void
    {
        $nasabah = $this->service()->create([
            'nama_nasabah' => 'BUDI SANTOSO',
            'jenis_kelamin' => 'L',
            'jenis_id' => '1',
            'no_id' => '1471012304880002',
            'hp' => '081234567890',
            'kota_kab' => 'Pekanbaru',
            'propinsi' => 'Riau',
        ], 1);

        $row = $this->service()->paginate('1471012304880002')->first();

        $this->assertNotNull($row);
        $this->assertSame($nasabah->nasabah_id, $row->nasabah_id);
        $this->assertSame('1471012304880002', $row->no_id);
        $this->assertSame('081234567890', $row->hp);
        $this->assertSame('Pekanbaru', $row->kota_kab);
    }

    public function test_update_mengubah_data_dan_tidak_menyentuh_tgl_register(): void
    {
        $updated = $this->service()->update('000001', [
            'nama_nasabah' => 'NAMA BARU',
            'alamat' => 'Jl. Baru No. 9',
            'tgllahir' => '1990-05-17',
        ]);

        $this->assertSame('NAMA BARU', $updated->nama_nasabah);
        $this->assertSame('Jl. Baru No. 9', $updated->alamat);
        $this->assertSame('1990-05-17', $updated->tgllahir);
        $this->assertSame('2026-01-01', $updated->tgl_register);
        $this->assertSame('000001', $updated->nasabah_id);
    }

    public function test_teks_utf8_tersimpan_latin1_dan_terbaca_kembali_benar(): void
    {
        $nasabah = $this->service()->create([
            'nama_nasabah' => 'JOSÉ MÜLLER',
            'alamat' => 'Straße 5',
            'jenis_kelamin' => 'L',
        ], 1);

        // byte di DB = Windows-1252 (bukan UTF-8)
        $raw = DB::connection('legacy')->table('nasabah')->where('nasabah_id', $nasabah->nasabah_id)->value('nama_nasabah');
        $this->assertSame("JOS\xC9 M\xDCLLER", $raw);

        // dibaca lewat model → UTF-8 kembali
        $this->assertSame('JOSÉ MÜLLER', Nasabah::find($nasabah->nasabah_id)->nama_nasabah);
        $this->assertSame('Straße 5', Nasabah::find($nasabah->nasabah_id)->alamat);
    }

    public function test_delete_nasabah_berekening_ditolak_service_dan_trigger(): void
    {
        // lewat service (pre-check)
        try {
            $this->service()->delete('000001');
            $this->fail('Seharusnya melempar NasabahTerpakaiException');
        } catch (NasabahTerpakaiException $e) {
            $this->assertStringContainsString('TABUNG', $e->getMessage());
        }
        $this->assertNotNull(Nasabah::find('000001'));

        // jalur trigger asli (MyErrorSP → SIGNAL SQLSTATE 45000) saat bypass service
        try {
            DB::connection('legacy')->table('nasabah')->where('nasabah_id', '000001')->delete();
            $this->fail('Seharusnya trigger MyErrorSP menolak delete');
        } catch (QueryException $e) {
            $this->assertStringContainsString('TABUNG', $e->getMessage());
        }
        $this->assertNotNull(Nasabah::find('000001'));
    }

    public function test_delete_nasabah_tanpa_rekening_berhasil(): void
    {
        $nasabah = $this->service()->create(['nama_nasabah' => 'SEMENTARA', 'jenis_kelamin' => 'P'], 1);
        $id = $nasabah->nasabah_id;

        $this->service()->delete($id);

        $this->assertNull(Nasabah::find($id));
    }
}
