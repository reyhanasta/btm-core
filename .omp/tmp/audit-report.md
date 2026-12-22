# Impeccable Audit — BTM Core (web)

## Audit Health Score

| #         | Dimension                | Score     | Key Finding                                                                                                                                                                                                                      |
| --------- | ------------------------ | --------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1         | Accessibility            | 1/4       | Every app form field is programmatically unlabeled (`btm.tsx` Field has no htmlFor/id; tabungan/show, kredit/show, two-factor recovery+OTP inputs unlabeled); errors never announced; primary-token text fails AA in both themes |
| 2         | Performance              | 4/4       | Clean: stable keys everywhere, hover-triggered prefetch only, no images/lazy issues, no layout thrash                                                                                                                            |
| 3         | Theming                  | 3/4       | Full token system with light/dark parity; drift limited to ~6 spots: starter `text-green-600` statuses, `nav-footer` neutral grays, `decoration-neutral-300` duplicates                                                          |
| 4         | Responsive Design        | 3/4       | Tables wrapped in overflow-x-auto, sidebar handled by Sheet; kuitansi header/meta cramp at narrow widths, a few sub-24px touch targets                                                                                           |
| 5         | Implementation Integrity | 3/4       | Coherent "Ledger Desk" system, strong DESIGN.md adherence; drift: dead starter `app-header` (Repository/Documentation links), "Platform" nav label, `rounded-lg` on user menu, double-primary CTAs, hard-coded hrefs             |
| **Total** |                          | **14/20** | **Good — address weak dimensions**                                                                                                                                                                                               |

## Implementation Integrity Verdict

**Pass.** The implementation expresses a coherent product-specific system: emerald-ink ledger tokens, border-first cards at whisper shadows, right-aligned `tabular-nums` money with JetBrains Mono ledger IDs, overflow-wrapped data tables with empty states, and a documented kuitansi print exception. Detector found zero hard-coded colors in app pages. The drift is navigation/copy-level (starter-kit leftovers) plus the shared `btm.tsx` form layer predating the shadcn primitives.

## Executive Summary

- Audit Health Score: **14/20** (Good — address weak dimensions)
- Issues found: **1 P0 · 4 P1 · 15 P2 · ~20 P3**
- Top critical issues:
    1. **P0** Form labels not associated with inputs across the whole app (btm.tsx Field + transaction forms)
    2. **P1** Primary button/active-state contrast 3.12:1 light, 1.91:1 dark (app.css)
    3. **P1** Emerald `text-primary` links 3.19:1 on light surfaces (9+ pages)
    4. **P1** Success/error notices and field errors never announced to AT (no role/aria-live, no aria-invalid)
    5. **P1** Icon-only controls without accessible names (mobile nav trigger, search button, avatar trigger) — in currently-unreferenced app-header
- Recommended next steps: fix the shared form layer first (one edit fixes ~20 call sites), then token contrast, then per-page mechanical fixes (scope="col", mono IDs, rel noopener, empty states).

## Detailed Findings by Severity

### P0 — Blocking

- **[P0] Form field labels not programmatically associated**
    - Location: resources/js/components/btm.tsx:57-64 (`Field` renders `<label>` without htmlFor); consumed in nasabah-form.tsx:106-202, tabungan/create.tsx:150-190, kredit/show.tsx:185-224, kredit/create.tsx:149-222, spp/create.tsx:99-112, settings/calculation.tsx:40-50
    - Also: tabungan/show.tsx:177-186,214-223,247-268 (setor/tarik/transfer inputs placeholder-only), two-factor-challenge.tsx:67-73,81-103 (recovery + OTP inputs unlabeled)
    - Category: Accessibility · WCAG 1.3.1, 4.1.2
    - Impact: Screen-reader users cannot fill any transaction form — the core daily workflow of a microbanking counter. Clicking a label does nothing.
    - Recommendation: Wire id/htmlFor + aria-invalid + aria-describedby in `Field` (one fix covers all consumers); label the raw inputs in tabungan/show and two-factor-challenge.
    - Suggested command: /impeccable harden

### P1 — Major

- **[P1] Primary token contrast fails AA in both themes**
    - Location: resources/css/app.css:17-18 (light), :79-80 (dark)
    - Category: Accessibility/Theming · WCAG 1.4.3
    - Impact: Every `bg-primary` CTA, checked checkbox, and active pagination state: emerald-on-emerald 3.12:1 light, near-white on emerald-glow 1.91:1 dark.
    - Recommendation: Darken light `--primary` and set dark `--primary-foreground` to dark ink; keep hue family (Neutral Harmony Rule).
- **[P1] `text-primary` links fail AA in light mode**
    - Location: resources/css/app.css:17; used at nasabah/index.tsx:91, nasabah/show.tsx:99,205, tabungan/index.tsx:97, tabungan/show.tsx:100, kredit/index.tsx:97, kredit/show.tsx:300, spp/index.tsx:83,90, settings/calculation.tsx:63
    - Category: Accessibility · WCAG 1.4.3 — 3.19:1 on card, 3.13:1 on paper at 14px
- **[P1] Notices and errors never announced**
    - Location: resources/js/components/btm.tsx:13,18,31,42; resources/js/components/input-error.tsx; all auth/settings forms (inputs lack aria-invalid/aria-describedby)
    - Category: Accessibility · WCAG 4.1.3, 3.3.1
- **[P1] Icon-only controls without accessible names**
    - Location: resources/js/components/app-header.tsx:79-85 (mobile nav SheetTrigger), :180-186 (search button, also dead/no handler), :213-228 (avatar trigger), :190-203 (TooltipTrigger without asChild → nested interactive elements)
    - Category: Accessibility · WCAG 4.1.2 — mitigated: app-header-layout.tsx is currently unreferenced (dead path)

### P2 — Minor (selected)

- `--muted-foreground` 4.05:1 light on paper (app.css:22) — all secondary text
- `Pagination` no `<nav aria-label>`, no `aria-current="page"` (btm.tsx:73-108); used on 6 list pages
- `btnPrimary`/`btnSecondary`/pagination links lack focus-visible rings (btm.tsx:67-71,89-101)
- `appearance-tabs` no aria-pressed/radiogroup semantics, inactive label 3.65:1 (appearance-tabs.tsx:29-41)
- login.tsx positive tabIndex 1-5 breaks keyboard order; passkey button lands last (login.tsx:42-85)
- Auth status banners `text-green-600` alone at 3.16:1, no role="status", no dark variant (login.tsx:98, forgot-password.tsx:18, verify-email.tsx:15, profile.tsx:105)
- Sidebar active detection exact-URL only — parents unhighlighted on detail/create routes; "Pengaturan" never active on profile/security/appearance (app-sidebar.tsx:37, nav-main.tsx:23)
- Nav group label "Platform" — starter copy in Indonesian banking app (nav-main.tsx:17)
- spp/show.tsx row() renders money plain left-aligned — violates Figure Alignment Rule for 10+ figures (43-48)
- No empty state after zero-result nasabah search (tabungan/create.tsx:84-127, kredit/create.tsx:83-126)
- Unnamed search/status selects and inputs (nasabah/index.tsx:56-61, tabungan/index.tsx:61-69, kredit/index.tsx:58-66)
- tabungan/show single btmError merges 3 independent forms, renders far from failure (72-75,91)
- delete-user warning panel red-on-red 4.36:1 + raw red surface (29-30)

### P3 — Polish (selected)

- `<th>` missing scope="col" across all tables
- target="_blank" without rel="noopener noreferrer" (tabungan/show:346, kredit/show:294-297, spp/index:87-90, spp/show:63-66)
- Kuitansi receipt IDs / no_rekening / nomor aqad not font-mono in several spots (Figure Alignment Rule)
- Breadcrumb anomalies: nasabah/edit omits Edit crumb; spp/show "Detail" href points to /spp
- Typo "Biaya Profisi" → "Biaya Provisi" (spp/create.tsx:51)
- Transfer success doesn't reset ke_rekening/nominal (tabungan/show.tsx:235-278)
- nasabah-form missing autocomplete/inputMode for tel/email/name fields
- calculation.tsx double page padding (p-4 inside SettingsLayout px-4 py-6); inert max-w-3xl inside max-w-xl
- kuitansi/show header flex no gap/wrap; meta grid fixed grid-cols-2 (32,50)
- "Alamat" truncated at 220px with no way to read full address (nasabah/index.tsx:101)
- Dashboard link cards lack focus-visible affordance beyond UA default
- two-factor-challenge useMemo noise; footerNavItems=[] renders empty group; nav-user dropdown rounded-lg drift

## Patterns & Systemic Issues

1. **Unannounced async results**: every notice (Flash, FormError, FieldError, InputError, status banners) is visual-only — no role/aria-live anywhere. Fix at the shared-component level.
2. **Starter-kit leftovers**: "Platform" nav label, laravel.com/github links + starter search in app-header, positive tabIndex login pattern — the BTM identity layer never replaced the scaffold's accessibility layer.
3. **Hard-coded hrefs instead of Wayfinder helpers** in app-sidebar, calculation.tsx, several pages — route drift risk.
4. **Shared form layer predates the design system**: btm.tsx duplicates ui/button.tsx and ui/input.tsx behavior minus focus rings and aria wiring.

## Positive Findings

1. Table system matches DESIGN.md across all list/detail pages: overflow wrapper, bg-muted/50 headers, right-aligned tabular money, mono underlined IDs, colspan empty states, processing guards on every submit button.
2. Security settings form is exemplary: labels wired, correct autocomplete/passwordrules, refocuses the offending field on error.
3. Kuitansi print sheet is print-correct: monochrome, layout=null, print:hidden controls, right-aligned bold totals.

## Recommended Actions

1. **[P0] /impeccable harden**: Field label/id/aria wiring in btm.tsx (fixes ~20 fields at once); label setor/tarik/transfer + OTP/recovery inputs; role="alert" on FieldError/FormError/Flash/InputError; aria-invalid on inputs.
2. **[P1] /impeccable polish (tokens)**: darken light `--primary`, switch dark `--primary-foreground` to dark ink, nudge `--muted-foreground` to ≥4.5 on paper/card.
3. **[P1] /impeccable harden**: role="status" on auth success banners; fix login tabIndex; name icon-only header controls or remove dead app-header path.
4. **[P2] /impeccable clarify**: nav group labels, aria-current in Pagination + NavMain, parent-route active detection, status select labels, empty states for zero-result searches.
5. **[P2] /impeccable adapt**: kuitansi header wrap/gap, spp/show money alignment, touch targets on mobile sheet links.
6. **[P3] /impeccable polish**: scope="col", mono IDs, rel noopener, breadcrumbs, typo, autocomplete/inputMode, calculation padding.
7. **[final] /impeccable polish**: verify rendered surfaces light + dark at shipped sizes.
