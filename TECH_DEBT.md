# Tech Debt / Backlog

## Pembiayaan 100 hari — autodebet angsuran dari tabungan (ditunda dari Slice D MVP)

- Status: **ditunda** sampai fitur MVP inti selesai (keputusan produk 2026-12-27).
- Yang belum diimplementasikan:
    - Pemotongan angsuran otomatis dari rekening tabungan nasabah (`kredit.norek_tabungan` / `norek_tawab`, `potongan_tabungan`, `potongan_pokok`, `potongan_bunga`, `potongan_angs_ke`).
    - Alur angsuran overbooking dari simpanan beserta jurnal/akun titipan angsuran.
    - Penjadwalan/proses kolektif angsuran otomatis dan integrasi parameter `KRE_VERIFIKASI_TRANSAKSI_ANGSURAN`.
- Catatan: pembayaran angsuran tunai manual dan jadwal angsuran harian 100 hari sudah tersedia.
