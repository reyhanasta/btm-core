# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Teller** — frontline counter staff; executes daily transactions (setoran, tarikan, transfer OB, realisasi and angsuran pembiayaan) and prints kuitansi for members.
- **Admin** — operational staff; manages nasabah master data, opens tabungan rekening and kredit/pembiayaan, provisions users.
- **Akuntansi** — accounting staff; executes transactions, reviews GL reports (neraca percobaan, buku besar, jurnal umum), and runs period reconciliation.
- **Pengurus / manajer / auditor** — secondary audience relying on the system for read-only oversight and reports. All authenticated roles currently have read access; a dedicated read-only pengurus role is not defined in code (current roles: `admin`, `teller`, `akuntansi`) — open decision.

## Product Purpose

BTM Core is the core microbanking system for a single sharia cooperative (koperasi syariah / BTM). It brings daily cooperative operations — savings (tabungan), financing (kredit/pembiayaan), double-entry accounting with a general ledger, and printed kuitansi — into a modern web UI while operating directly on the existing legacy production database. Success means staff can run daily counter and back-office work accurately on legacy data with balanced journals, correct balances, and no schema disruption.

## Positioning

A modern Inertia/React transaction and reporting layer over the existing legacy MyISAM database, not a migration or rewrite: legacy tables stay the source of truth, database triggers and stored procedures still enforce balance posting and validation, all transaction IDs come from the shared legacy sequence, and writes honor MyISAM atomicity via table locks. The legacy schema is unchanged apart from three approved additive indexes.

## Operating Context

- Indonesian-language cooperative operations. Vocabulary: nasabah, tabungan, kredit/pembiayaan, setoran, tarikan, angsuran, kuitansi, neraca percobaan, buku besar, jurnal umum.
- Three MySQL connections: `mysql` (`btm_core` app tables), `legacy` (existing MyISAM database `ussi-db` in dev / `rengat` in production), `sys` (read-only configuration `ussi_sys` / `rengat_sys`).
- Legacy conventions followed by the app: one global ID sequence `my_id_generator` for all transaction IDs; multi-table writes wrapped in `LOCK TABLES … WRITE`; latin1/cp1252 text conversion; balance posting and validation driven by triggers/stored procedures; legacy zero/invalid dates displayed as `-`; timezone `Asia/Jakarta`.
- Kuitansi printing is a first-class workflow (`/kuitansi/{tab|kre}/{id}`): clean print layout with `window.print()`.
- Period integrity is verified with `php artisan btm:reconcile --dari=… --sampai=…` (unbalanced journals, master without details, orphan details, lagging sequence).
- Institution identity for kuitansi is read from `btm_settings` (`nama_lembaga`, `alamat_lembaga`, `kota_lembaga`; default city Rengat).

## Capabilities and Constraints

**Capabilities (current):**

- Dashboard: kas tunai, total tabungan, outstanding kredit, jumlah nasabah, active tabungan/kredit counts, today's transaction counts (TAB/KRE).
- Nasabah: search, list, detail; create/edit/edit routes gated by `permission:nasabah.manage` (admin).
- Tabungan: list, open rekening, detail, setor tunai, tarik tunai, transfer OB; write routes gated by `permission:tabungan.transact` (admin, teller, akuntansi).
- Pembiayaan/kredit: list, realisasi, detail, angsuran/pelunasan; write routes gated by `permission:kredit.transact` (admin, teller, akuntansi).
- GL (authenticated read): neraca percobaan, buku besar, jurnal umum.
- Kuitansi cetak for tab and kre transactions (authenticated).
- Accounts provisioned by admin/seed; self-registration disabled; admin manages users (create/edit, role assignment, activate/deactivate, delete) at `/users` and roles/permissions at `/roles`. Login via Laravel Fortify sessions (passkeys/2FA present from starter kit). Roles and permissions via `spatie/laravel-permission`; inactive accounts cannot log in.

**Constraints:**

- Legacy MyISAM schema must stay unchanged except the three additive indexes: `transaksi_detail(master_id)`, `transaksi_detail(kode_perk)`, `transaksi_master(tgl_trans)`. Building them locks the ~7.2M-row table and must be scheduled outside operating hours; the migration is guarded/idempotent.
- Do not use `DB::transaction` on legacy tables; use `App\Legacy\LegacyLock`.
- Production already has the real `MyErrorSP` and `AccPerkiraanPostSaldoDK`; dev-only procedure files must never run against production.
- Confirmed scope: internal tool for one cooperative; multi-cooperative/multi-branch is not a goal.
- Open decision: a seeded dedicated read-only pengurus role is not yet defined (admins can create a role without write permissions at `/roles`).
- Open decision: accessibility target and device/browser baseline not established.
- Open decision: expansion of the "BTM" name is not recorded in the repo.
- Terminology in code: "kredit" and "pembiayaan" are used interchangeably for financing.

## Brand Commitments

- Existing institution identity and name are preserved; institution details come from `btm_settings`, not hard-coded brand marks.
- Indonesian operational language and vocabulary are retained.
- The printed kuitansi (lembaga header, transaction details, nominal, `terbilang`) is a binding official artifact.
- No logo, color palette, or typography commitment is recorded (visual identity not documented).

## Evidence on Hand

- `README.md`: architecture, feature/route/role table, legacy conventions, setup, reconcile command.
- `database/seeders/BtmSeeder.php`: dev accounts for admin/teller/akuntansi with `legacy_user_id`.
- `database/dev-only/legacy-procs.sql`: dev-only procedure substitutes (never for production).
- Test suite covering services, pages, reconciliation, and role/permission migration; `.env.testing` uses `btm_core_test` + `rengat_test`.
- No real member data, testimonials, case studies, press, or brand assets exist in the repo beyond the above; do not fabricate them.

## Product Principles

1. The legacy database is the source of truth; never fork balances, IDs, or accounting logic away from it.
2. Every money movement posts a balanced double-entry journal and yields an auditable kuitansi.
3. Role boundaries hold: tellers and accounting transact; admin owns member master data and user provisioning.
4. Protect live operations: additive legacy changes only, guarded and scheduled; no schema breaks.
5. Counter workflow speed and print-ready kuitansi are part of correctness.
