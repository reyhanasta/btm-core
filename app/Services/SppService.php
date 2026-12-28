<?php

namespace App\Services;

use App\Models\BtmSetting;
use App\Models\Spp;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Operasi SPP: daftar riwayat dan penyimpanan data SPP.
 */
class SppService
{
    /** @return LengthAwarePaginator<int, Spp> */
    public function paginate(string $search = ''): LengthAwarePaginator
    {
        return Spp::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('no_akad', 'like', "%{$search}%")
                        ->orWhere('nama_pihak_1', 'like', "%{$search}%")
                        ->orWhere('payment_type', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, int $userId): Spp
    {
        return DB::transaction(function () use ($data, $userId) {
            $spp = Spp::create([
                ...$data,
                'user_id' => $userId,
            ]);

            // Setting menyimpan nomor untuk akad berikutnya (ikuti nomor terakhir terpakai).
            BtmSetting::put('spp_no_akad', (string) ((int) $spp->no_akad + 1));

            return $spp;
        });
    }
}
