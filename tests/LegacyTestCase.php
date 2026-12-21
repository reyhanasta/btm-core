<?php

namespace Tests;

use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\TestSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabaseState;

/**
 * Basis test untuk domain legacy (MyISAM):
 *  - DatabaseTruncation (bukan transaksi/rollback — MyISAM tidak mendukungnya)
 *  - truncate HANYA koneksi mysql (btm_core_test) & legacy (rengat_test);
 *    koneksi sys (ussi_sys) TIDAK pernah disentuh.
 *  - setiap test mendapat fixture minimal dari TestSeeder.
 */
abstract class LegacyTestCase extends TestCase
{
    use DatabaseTruncation {
        truncateDatabaseTables as private truncateDatabaseTablesTrait;
    }

    /** @var list<string> */
    protected $connectionsToTruncate = ['mysql', 'legacy'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            TestSeeder::class,
        ]);
    }

    /**
     * Pada test pertama satu proses, DatabaseTruncation hanya menjalankan
     * migrate:fresh (koneksi default) lalu return — koneksi legacy tidak
     * dibersihkan. Truncate manual agar sisa data run sebelumnya hilang.
     */
    protected function truncateDatabaseTables(): void
    {
        $firstRun = ! RefreshDatabaseState::$migrated;

        $this->truncateDatabaseTablesTrait();

        if ($firstRun) {
            $this->truncateTablesForAllConnections();
        }
    }
}
