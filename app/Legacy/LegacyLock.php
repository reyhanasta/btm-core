<?php

namespace App\Legacy;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Atomicity untuk tabel MyISAM (tanpa transaksi DB / rollback):
 * seluruh operasi tulis multi-tabel dibungkus LOCK TABLES ... WRITE lalu UNLOCK TABLES.
 *
 * - Daftar tabel = SEMUA tabel yang dibaca/ditulis di dalam callback (termasuk
 *   tabel yang di-update trigger: perkiraan, nasabah, tab_produk, dst.).
 * - "perkiraan" dan "my_id_generator" selalu ditambahkan otomatis.
 * - Jangan nest; validasi input murni boleh sebelum lock, validasi yang butuh
 *   data DB dilakukan di dalam callback.
 * - Jika MySQL error 1100 ("Table ... was not locked with LOCK TABLES"),
 *   tambahkan tabel yang disebut ke daftar; jangan melepas lock.
 */
class LegacyLock
{
    /**
     * @param  list<string>  $tables
     * @param  Closure(): mixed  $callback
     */
    public static function run(array $tables, Closure $callback): mixed
    {
        $tables = array_values(array_unique(array_merge($tables, ['perkiraan', 'my_id_generator'])));

        $sql = 'LOCK TABLES '.implode(', ', array_map(
            fn (string $table) => "`{$table}` WRITE",
            $tables,
        ));

        $conn = DB::connection('legacy');

        try {
            $conn->unprepared($sql);

            return $callback();
        } finally {
            try {
                $conn->unprepared('UNLOCK TABLES');
            } catch (\Throwable) {
                // sambungan kemungkinan sudah putus; tidak ada yang bisa di-unlock
            }
        }
    }
}
