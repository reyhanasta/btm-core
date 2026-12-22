# Impeccable Audit v2 (re-run) — BTM Core (web)

## Audit Health Score

| # | Dimension | v1 | v2 | Key Finding |
|---|-----------|----|----|-------------|
| 1 | Accessibility | 1 | 3 | All form labels wired (DOM-verified 20/20); errors announced role=alert/status; AA contrast passes on primary, muted-foreground, destructive, text links. Remaining: P3 heading-order cosmetics |
| 2 | Performance | 4 | 4 | Per-page dynamic chunks, hover prefetch only, local fonts, FOUC guard, build current |
| 3 | Theming | 3 | 4 | Recomputed: primary 4.95:1 light / 8.2:1 dark; sage >=4.7:1; destructive 5.4:1; dark muted 8.9:1; exceptions documented |
| 4 | Responsive Design | 3 | 4 | Tables wrapped everywhere incl. jurnal overflow-x-auto; kuitansi wraps; sidebar Sheet on mobile |
| 5 | Implementation Integrity | 3 | 4 | Dead starter header deleted with clean cutover; wayfinder routes; settings nav complete; DESIGN.md matches tokens |
| **Total** | | **14/20** | **18/20** | **Excellent — minor polish only** |

## Fixed and verified since v1
- Field label wiring: btm.tsx useId+cloneElement; DOM-verified 20/20 controls labeled, 0 broken labels; errors render role=alert with aria-describedby
- tabungan/show: per-form Field labels + per-form errors; transfer resets ke_rekening/nominal
- Empty states: tabungan/create, kredit/create, neraca-percobaan, jurnal no-detail row
- scope="col" on every table header app-wide; action columns labeled
- Token contrast: light primary oklch(0.52 0.13 162.517) 4.95:1; sage oklch(0.52 0.05 172) >=4.7:1; destructive oklch(0.55 0.2 25.4) 5.4:1; dark primary-foreground forest ink 8.2:1 — confirmed in built CSS
- Auth: tabIndex removed; status banners flash-recipe + role=status; two-factor inputs labeled (Kode pemulihan / Kode autentikasi); InputError role=alert
- Nav: "Operasional" label; parent-route active detection; aria-current; settings nav gained Perhitungan
- Copy unified to Indonesian across 27 auth/settings files
- Dead code: app-header.tsx + app-header-layout.tsx deleted; AppShell/AppContent simplified; AppVariant removed — smoke-tested intact (sidebar, inset, 11 nav items, aria-current)
- spp/index: search toolbar (controller q-filter on no_akad/nama_pihak_1/payment_type, withQueryString) + Reset link; Reset links on tabungan/kredit indexes; aria-labels on all search inputs; smoke-tested (empty state, filter pass-through, reset clears)
- kredit/show: angsuran form resets after success; total bayar summed in integer cents
- spp/create: provisi rounded to 2 decimals
- app.blade.php: committed dev live.js script with embedded token removed
- jurnal.tsx: table wrapped in overflow-x-auto (verified in source and built chunk)
- DESIGN.md updated for all token changes (emerald-action, sage, alert, dark foreground)

## Remaining (P3, optional)
- sr-only h1 after layout h2 in settings pages (heading order anomaly)
- th aria-label="Aksi" works in modern AT; sr-only span marginally safer
- Inline text links below 24px exempt under WCAG 2.5.8 inline-exception

## Verification evidence
- npm run types:check: 0 errors; npm run check: clean; npm run build: success
- php artisan test: 89 passed / 2 skipped (baseline parity), run after vendor repair
- pint --dirty: passed; composer install clean rebuild
- Rendered smoke at shipped sizes: login (light/dark/mobile), dashboard, shell structure, spp search/empty/reset — verified via headless Chromium DOM checks and screenshots
