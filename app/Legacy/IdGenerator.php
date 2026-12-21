<?php

namespace App\Legacy;

use Illuminate\Support\Facades\DB;

/**
 * Generator ID global legacy: satu sequence (tabel 1 baris my_id_generator)
 * dipakai bersama oleh tabtrans.tabtrans_id, kretrans.kretrans_id,
 * transaksi_master.trans_id, transaksi_detail.trans_id.
 *
 * WAJIB dipanggil di dalam LegacyLock (tabel my_id_generator selalu ikut dikunci).
 * UPDATE ... LAST_INSERT_ID() atomik; bentuk 1 baris tabel dipertahankan
 * sehingga sistem lama yang membaca NEXT_ID tetap kompatibel.
 */
class IdGenerator
{
    public static function next(): int
    {
        $conn = DB::connection('legacy');

        $conn->statement('UPDATE my_id_generator SET NEXT_ID = LAST_INSERT_ID(NEXT_ID + 1)');

        return (int) $conn->selectOne('SELECT LAST_INSERT_ID() AS i')->i;
    }
}
