---
name: BTM Core
description: Emerald-inked ledger workspace for a sharia cooperative — border-first surfaces, tabular figures, full light/dark parity.
colors:
    emerald-ink: 'oklch(0.6373 0.1362 162.517)'
    emerald-action: 'oklch(0.52 0.13 162.517)'
    emerald-on: 'oklch(0.9915 0.0116 174.2431)'
    emerald-deep: 'oklch(0.4406 0.074 167.5116)'
    emerald-accent: 'oklch(0.4575 0.0843 166.157)'
    forest-ink: 'oklch(0.2464 0.0358 168.9829)'
    paper: 'oklch(0.9934 0.0017 174.535)'
    card: 'oklch(1 0 0)'
    mist: 'oklch(0.9593 0.0088 174.3186)'
    fog: 'oklch(0.9572 0.0053 174.4257)'
    haze: 'oklch(0.9498 0.0187 174.0039)'
    line: 'oklch(0.9161 0.0142 174.1306)'
    sage: 'oklch(0.52 0.05 172)'
    alert: 'oklch(0.55 0.2 25.4)'
    night: 'oklch(0.1396 0.0125 174.6891)'
    night-panel: 'oklch(0.17 0.017 171.5548)'
    night-ink: 'oklch(0.9861 0.0023 174.5175)'
    emerald-glow: 'oklch(0.7678 0.1655 162.189)'
    night-line: 'oklch(0.2852 0.0226 172.0143)'
    night-mist: 'oklch(0.2539 0.023 171.5789)'
    night-sage: 'oklch(0.7443 0.032 173.2696)'
    night-alert: 'oklch(0.4344 0.1466 25.7809)'
typography:
    title:
        fontFamily: 'Inter, sans-serif'
        fontSize: '1.25rem'
        fontWeight: 600
        lineHeight: '1.75rem'
        letterSpacing: '-0.01em'
    body:
        fontFamily: 'Inter, sans-serif'
        fontSize: '0.875rem'
        fontWeight: 400
        lineHeight: '1.25rem'
        letterSpacing: '-0.01em'
    label:
        fontFamily: 'Inter, sans-serif'
        fontSize: '0.875rem'
        fontWeight: 500
        lineHeight: '1.25rem'
        letterSpacing: '-0.01em'
    eyebrow:
        fontFamily: 'Inter, sans-serif'
        fontSize: '0.75rem'
        fontWeight: 500
        lineHeight: '1rem'
        letterSpacing: '0.015em'
    mono:
        fontFamily: 'JetBrains Mono, monospace'
        fontSize: '0.875rem'
        fontWeight: 400
        lineHeight: '1.25rem'
        letterSpacing: '-0.01em'
rounded:
    sm: '0.35rem'
    md: '0.475rem'
    lg: '0.6rem'
    xl: '0.85rem'
spacing:
    base: '0.25rem'
    xs: '0.5rem'
    sm: '0.75rem'
    md: '1rem'
    lg: '1.5rem'
    xl: '2rem'
    xxl: '3rem'
components:
    button-primary:
        backgroundColor: '{colors.emerald-ink}'
        textColor: '{colors.emerald-on}'
        rounded: '{rounded.md}'
        padding: '0 1rem'
        height: '2.25rem'
    button-primary-hover:
        backgroundColor: 'oklch(0.6373 0.1362 162.517 / 0.9)'
        textColor: '{colors.emerald-on}'
        rounded: '{rounded.md}'
        padding: '0 1rem'
        height: '2.25rem'
    button-outline:
        backgroundColor: '{colors.paper}'
        textColor: '{colors.forest-ink}'
        rounded: '{rounded.md}'
        padding: '0 1rem'
        height: '2.25rem'
    button-ghost:
        backgroundColor: 'transparent'
        textColor: '{colors.forest-ink}'
        rounded: '{rounded.md}'
        padding: '0 1rem'
        height: '2.25rem'
    input:
        backgroundColor: 'transparent'
        textColor: '{colors.forest-ink}'
        rounded: '{rounded.md}'
        padding: '0.25rem 0.75rem'
        height: '2.25rem'
    badge:
        backgroundColor: '{colors.emerald-ink}'
        textColor: '{colors.emerald-on}'
        rounded: '{rounded.md}'
        padding: '0.125rem 0.5rem'
    stat-card:
        backgroundColor: '{colors.card}'
        textColor: '{colors.forest-ink}'
        rounded: '{rounded.xl}'
        padding: '1rem'
    table-panel:
        backgroundColor: '{colors.card}'
        textColor: '{colors.forest-ink}'
        rounded: '{rounded.xl}'
    kuitansi-sheet:
        backgroundColor: 'oklch(1 0 0)'
        textColor: 'oklch(0 0 0)'
        padding: '1.5rem'
---

# Design System: BTM Core

## Overview

**Creative North Star: "The Ledger Desk"**

BTM Core should read as a calm, precise instrument resting on a bookkeeper's desk: emerald ink on cool, slightly green-tinted paper, figures aligned to the decimal, hairlines ruling every surface. It is an Operate surface for cooperative staff doing high-volume savings, financing, and accounting work, so clarity and scanability outrank decoration; the interface is dense where operators read tables and quiet everywhere else.

The incumbent execution is already coherent: Inter sets the UI at a compact scale with a global `-0.01em` tracking, JetBrains Mono marks every account number and receipt number, and a single emerald accent runs through an otherwise near-neutral, green-tinted palette that inverts cleanly into a deep green-black dark theme. Cards and tables are bounded by 1px lines and tonal paper steps, with elevation held to whisper-level shadows under 6% opacity. The printed kuitansi deliberately exits the system into pure white and black with heavy rules.

**Key Characteristics:**

- Cooperative Emerald: emerald ink used for action, focus, and identity over a cool, green-tinted paper neutral ramp
- Flat ledger structure: 1px hairline borders and tonal surface steps do the layering; shadows stay at 3–6% green-tinted whisper level
- Titles at 1.25rem semibold, dense 0.875rem UI text, and tabular numerals for every money value
- JetBrains Mono for ledger identifiers (`no_rekening`, `kode_perk`, `kode_trans`, `no_kuitansi`)
- Full light/dark parity through shared CSS variables; light/dark/system toggle
- Monochrome, print-ready kuitansi as the signature document surface
- Radius caps at 0.85rem for panels and 0.475rem for controls; no pill or fully square app shapes

## Colors

Cooperative Emerald: one institutional emerald accent over cool, green-hued neutrals that behave like paper, mist, and ruled lines in light mode and deep green-black in dark mode.

### Primary

- **Emerald Ink** (`oklch(0.6373 0.1362 162.517)`): brand/identity emerald — the sidebar logo tile and decorative identity surfaces; 90% alpha (`bg-primary/90`) hover variants.
- **Emerald Action** (`oklch(0.52 0.13 162.517)`): the `--primary` action ink in light mode — primary button fills, text links and underlined account links, focus rings, progress bar, active pagination page. Darkened from Emerald Ink to pass WCAG AA (4.95:1) against Emerald On; same hue family.
- **Emerald On** (`oklch(0.9915 0.0116 174.2431)`): foreground on emerald fills (primary button text, selected pagination text).
- **Emerald Glow** (`oklch(0.7678 0.1655 162.189)`): the dark-mode counterpart for primary, ring, and sidebar primary; dark `--primary-foreground` is Forest Ink (`oklch(0.2464 0.0358 168.9829)`, 8.2:1 on the glow), not Emerald On.

### Secondary

- **Emerald Deep** (`oklch(0.4406 0.074 167.5116)`): secondary-surface foreground (secondary badges and controls).
- **Emerald Accent Ink** (`oklch(0.4575 0.0843 166.157)`): accent foreground on hovered/active hazy surfaces, including sidebar accent text.

### Tertiary

- **Alert** (`oklch(0.55 0.2 25.4)` light — darkened from 3.8:1 to 5.4:1 against its foreground for WCAG AA — `oklch(0.4344 0.1466 25.7809)` dark — `night-alert`): destructive buttons and badges, invalid field borders. Inline flash and field-error colors instead use Tailwind palette utilities directly: success flash `green-50` / `green-300` / `green-800` (dark: `green-950` / `green-800` / `green-200`); error flash `red-50` / `red-300` / `red-800` (dark: `red-950` / `red-800` / `red-200`); field errors `red-600` (dark: `red-400`); credit/mutation rows `green-700` (dark: `green-400`), debit rows `red-600`.

### Neutral

- **Paper** (`oklch(0.9934 0.0017 174.535)`): light app background and the inline HTML background; also the base for outline buttons.
- **Card** (`oklch(1 0 0)`): card, popover, and table surfaces in light mode.
- **Mist** (`oklch(0.9593 0.0088 174.3186)`): secondary surfaces.
- **Fog** (`oklch(0.9572 0.0053 174.4257)`): muted surfaces; table headers use 50% (`bg-muted/50`) and row hover 30% (`hover:bg-muted/30`).
- **Haze** (`oklch(0.9498 0.0187 174.0039)`): accent hover surface for outline buttons, ghost buttons, nav, and appearance tabs; selected settings nav uses `bg-muted`.
- **Line** (`oklch(0.9161 0.0142 174.1306)`): shared 1px border and input outline across cards, tables, inputs, panels, pagination links.
- **Sage** (`oklch(0.52 0.05 172)`): muted-foreground for descriptions, field hints, stat eyebrows, placeholder text, and metadata.
- **Forest Ink** (`oklch(0.2464 0.0358 168.9829)`): primary body foreground in light mode.
- **Night** (`oklch(0.1396 0.0125 174.6891)`): dark-mode background (also the inline HTML dark background).
- **Night Panel** (`oklch(0.17 0.017 171.5548)`): dark-mode card and table surface.
- **Night Line** (`oklch(0.2852 0.0226 172.0143)`): dark-mode border/input.
- **Night Mist** (`oklch(0.2539 0.023 171.5789)`): dark-mode secondary surface (`--secondary`); dark muted surface is `oklch(0.2295 0.0197 171.7547)`.
- **Night Sage** (`oklch(0.7443 0.032 173.2696)`): dark-mode muted-foreground.
- **Night Ink** (`oklch(0.9861 0.0023 174.5175)`): dark-mode foreground.
- **Sidebar Neutrals**: light rail `--sidebar` `oklch(0.9861 0.0023 174.5175)`, rail border `oklch(0.9302 0.0118 174.2144)`, rail text `oklch(0.3142 0.0494 168.25)`, rail accent `oklch(0.947 0.014 174.1493)`; dark rail `oklch(0.1226 0.0122 174.7823)` and border `oklch(0.2503 0.0187 172.1743)`.

`chart-1` through `chart-5` emerald ramps are defined in `resources/css/app.css` but are not used by any current page.

**The Emerald Ink Rule.** Emerald is reserved for action, focus, and identity — primary buttons, links, focus rings, active pagination, and the sidebar logo tile; it never fills large decorative surfaces.

**The Neutral Harmony Rule.** All neutral tokens carry a slight green hue (~162–175°) rather than pure gray; keep new neutral steps in that hue family instead of introducing neutral gray or warm paper tints.

## Typography

**Display / Body / Label-Mono Fonts:** Inter (400, 500, 600, 700) via Bunny fonts for all UI text; JetBrains Mono (400, 500) via Bunny fonts for account identifiers, transaction codes, and receipt numbers. No display face exists in the incumbent system; Georgia is declared as `--font-serif` but unused. Body letter-spacing is globally `-0.01em` (`--tracking-normal`), which gives even small dense text a compact ledger rhythm.

### Hierarchy

- **Page Title** (Inter 600, 1.25rem / 1.75rem, tracking -0.01em): `PageTitle` h1, dashboard h1, auth title (auth title uses 500). Settings `Heading` default adds `tracking-tight` (≈ -0.035em).
- **Section / Panel Heading** (Inter 500, 0.875rem–1rem): form panel titles ("Setoran Tunai", "Pembayaran Angsuran Tunai"), card headers, settings `Heading` small (1rem / 500).
- **Body** (Inter 400, 0.875rem / 1.25rem): tables, forms, descriptions, links, buttons (buttons at 500). Card default text and auth inputs use 1rem before `md:text-sm`.
- **Label** (Inter 500, 0.875rem): field labels (`mb-1 block text-sm font-medium`).
- **Eyebrow** (Inter 500, 0.75rem, uppercase, tracking +0.015em): dashboard stat labels (`text-xs tracking-wide text-muted-foreground uppercase`), sidebar group label.
- **Mono Identifier** (JetBrains Mono 400, 0.875rem, some GL table cells `text-xs`): `font-mono` on nasabah/rekening/GL codes and kuitansi number.
- **Figures**: Inter `tabular-nums` everywhere money or counts appear; stat values `text-xl font-semibold tabular-nums`; saldo/sisa pokok values `text-lg font-semibold tabular-nums`; table totals and GL parent rows `font-medium`/`font-semibold`.

**The Figure Alignment Rule.** Every amount, count, and numeric column is right-aligned and carries `tabular-nums`; ledger identifiers (`no_rekening`, `kode_perk`, `kode_trans`, `no_kuitansi`) use JetBrains Mono.

## Layout

The app shell is shadcn `Sidebar` with `variant="inset"` and `collapsible="icon"`: a fixed left rail on a slightly darker paper tone, an inset rounded main panel, and a sticky top header (`h-16`, shrinking to `h-12` when the rail collapses) with a sidebar trigger and breadcrumbs, separated by `border-b border-sidebar-border/50` at `px-6 md:px-4`. Page content renders directly inside the inset with `p-4`; there is no max-width page container, so tables and panels use the full available width.

Within pages:

- Stat and link-card grids: `grid gap-4 sm:grid-cols-2 xl:grid-cols-4`.
- Detail summary panels: `grid gap-3 rounded-xl border bg-card p-4 text-sm sm:grid-cols-4` (GL/other dense tables may use `sm:grid-cols-2`).
- Tabungan transaction panels: `grid gap-4 lg:grid-cols-3` for Setoran / Penarikan / Transfer forms.
- Forms: `max-w-xl`–`max-w-3xl` (`NasabahForm` max-w-3xl; tabungan create form max-w-xl; kredit angsuran form max-w-2xl); fields in `grid gap-4 sm:grid-cols-2` or `sm:grid-cols-3`.
- Search/filter toolbar: `mb-4 flex flex-wrap gap-2`; query input `max-w-sm`, status select `max-w-[160px]`.
- Settings: secondary left nav (`lg:w-48`) beside content `max-w-xl`; auth: centered column `max-w-sm` (card layout variant supports max-w-md) on `bg-background` with `p-6 md:p-10`.
- Kuitansi: standalone layout (no app chrome), centered `max-w-2xl p-6`.

Spacing follows the 0.25rem base (`--spacing`), with recurring steps at 0.5rem (toolbar gaps), 0.75rem (detail grids), 1rem (page blocks/card padding), 1.5rem (auth form vertical rhythm), 2rem (auth column), 3rem (settings section spacing). Breakpoints are Tailwind defaults: `sm` 40rem, `md` 48rem, `lg` 64rem, `xl` 80rem, `2xl` 96rem; only `sm`, `md`, `lg`, `xl` are currently used.

## Elevation & Depth

Depth is flat and border-led: 1px `--border` / `--input` hairlines and tonal steps (paper → card → fog/mist) separate surfaces. Shadows are optional whisper-depth in light mode and deepen slightly in dark mode; they are all green-tinted in light mode (`hsl(160 50% 10%)` at 3–6% opacity) and black-based in dark mode.

**Shadow Vocabulary**

- `--shadow-xs`: `0px 4px 12px 0px hsl(160 50% 10% / 0.03)` (dark: `0px 6px 20px 0px hsl(0 0% 0% / 0.23)`) — stat cards, buttons, inputs, appearance active tab, dashboard link cards.
- `--shadow-sm`: `0px 4px 12px 0px hsl(160 50% 10% / 0.06), 0px 1px 2px -1px hsl(160 50% 10% / 0.06)` (dark: `0px 6px 20px 0px hsl(0 0% 0% / 0.45), 0px 1px 2px -1px hsl(0 0% 0% / 0.45)`) — shadcn `Card` surfaces and the inset sidebar panel.
- `--shadow-md` / `--shadow-lg`: same ambient line plus `0px 2px 4px -1px` / `0px 4px 6px -1px` at 0.06 — floating dropdown menus (`shadow-md`) and dialogs (`shadow-lg`).
- `--shadow-xl` / `--shadow-2xl`: defined in the theme ramp; reserve for floating layers that need it, not content cards.

**The Whisper Shadow Rule.** Content cards stay at `shadow-xs` or `shadow-sm` (3–6% light); anything heavier signals a floating overlay, never a content panel.

## Shapes

The base radius is `--radius: 0.6rem` with derived stops: `sm` 0.35rem, `md` 0.475rem (7.6px), `lg` 0.6rem (9.6px), `xl` 0.85rem (13.6px). Controls (primary/outline buttons, inputs, selects, badges, flash notices, sidebar brand tile, pagination links) use the 0.475rem step (`rounded-md`). Panels, stat cards, summary blocks, table wrappers, and dashboard link cards use the 0.85rem step (`rounded-xl`). Toggle-group containers and dialog shells use `rounded-lg`; sidebar menu items, tooltips, and dropdown items use smaller derived radii. Badges are soft rectangles, not pills; avatars alone use full-round. The print kuitansi is square-cornered by intent.

**The Soft Rectangle Rule.** App radii cap at 0.85rem for panels and 0.475rem for controls; avoid pill and pill-button shapes outside avatars.

## Components

### Buttons

Character: compact, confident rectangular controls with a single emerald fill for the primary action. `btnPrimary` = `h-9 px-4 rounded-md bg-primary text-primary-foreground text-sm font-medium shadow-xs hover:bg-primary/90 disabled:opacity-50`; `btnSecondary` = same height/radius with `border border-input bg-background hover:bg-accent`. shadcn `Button` adds `default`, `destructive` (`bg-destructive text-white`), `outline`, `secondary` (`bg-secondary text-secondary-foreground`), `ghost`, and `link` variants with sizes `default` h-9 px-4, `sm` h-8 px-3, `lg` h-10 px-6, `icon` size-9. Shadcn buttons carry 3px focus-visible ring (`ring-ring/50`) with border-ring and `aria-invalid` destructive handling; disabled state is 50% opacity. Text links are `text-primary underline` (or `TextLink` `underline-offset-4`); standalone "Kembali" links use `text-sm text-primary underline` or `btnSecondary`.

### Inputs & Fields

Character: hairline-bordered, transparent wells with a 1px emerald focus cue, always paired with a compact label and a small red error line. BTM `inputClass` = `flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-1 focus-visible:ring-ring`; native `<select>` elements reuse the same class. shadcn `Input` matches height/radius with `text-base md:text-sm` and a 3px `ring-ring/50` focus ring plus `aria-invalid:border-destructive`. `Field` renders `mb-1 block text-sm font-medium` label, control, then `mt-1 text-xs text-red-600 dark:text-red-400` `FieldError`. Required fields mark the label with `*`. Toolbars combine search input (`max-w-sm`) with `btnPrimary`.

### Cards & Panels

Character: paper-white sheets bounded by a hairline with generous 1rem padding. The workhorse panel is `rounded-xl border bg-card p-4` (summary grids, transaction forms, nasabah picker); `StatCard` adds `shadow-xs` with eyebrow `text-xs tracking-wide text-muted-foreground uppercase`, value `mt-1 text-xl font-semibold tabular-nums`, optional sub `mt-1 text-xs text-muted-foreground`. shadcn `Card` is `rounded-xl border bg-card gap-6 py-6 shadow-sm` with `CardHeader`/`CardContent` `px-6` (auth card overrides to `px-10` with centered title). Dashboard link cards are `rounded-xl border bg-card p-4 text-sm shadow-xs hover:bg-accent`.

### Data Tables

Character: dense, ruled ledger grids inside an `overflow-x-auto rounded-xl border` panel. Table is `w-full text-sm`; thead is `bg-muted/50 text-left`; cells `px-3 py-2` (GL rows `py-1.5`); body rows `border-t hover:bg-muted/30`. Numeric columns are right-aligned with `tabular-nums`; money totals or primary figures use `font-medium`/`font-semibold`. Account and transaction IDs are `font-mono` links `text-primary underline` (e.g. `no_rekening`, `kode_perk`). Empty state is a full-colspan row `px-3 py-6 text-center text-muted-foreground`. GL hierarchy uses `bg-muted/40 font-semibold` for level 0, `font-medium` for level 1, and indent `paddingLeft: 12 + level * 18 px`. Pagination sits below (`mt-4 flex flex-wrap items-center justify-between gap-2 text-sm`) with range text in `text-muted-foreground` and link chips `rounded border px-2 py-1`; active `border-primary bg-primary text-primary-foreground`, idle `border-input hover:bg-accent`, disabled `opacity-40`.

### Page Header & Navigation

Character: a compact title row plus a quiet icon rail. `PageTitle` is `mb-4 flex flex-wrap items-center justify-between gap-2` with `text-xl font-semibold` h1 and right-aligned action (primary button or secondary link). Breadcrumbs sit in the sticky header using shadcn `Breadcrumb` with `SidebarTrigger`. The sidebar rail carries the brand tile (`size-8 rounded-md bg-sidebar-primary text-sidebar-primary-foreground` with the geometric logo glyph) and seven lucide-icon nav items (`LayoutGrid`, `Users`, `PiggyBank`, `Landmark`, `Scale`, `BookOpen`, `ListTree`) in `SidebarMenuButton` `rounded-md p-2 text-sm` with active state `bg-sidebar-accent text-sidebar-accent-foreground font-medium` and hover `bg-sidebar-accent`. Settings nav reuses ghost buttons (`w-full justify-start`, active `bg-muted`) beside a `Separator` on small screens.

### Feedback & Notices

Character: abrupt, color-coded ribbons above the content. `Flash` success: `rounded-md border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-800` with dark `border-green-800 bg-green-950 text-green-200`; error uses the red equivalents (`red-300`/`red-50`/`red-800`, dark `red-800`/`red-950`/`red-200`). `FormError` uses `mb-3 ... px-3 py-2`; `FieldError` is `mt-1 text-xs text-red-600 dark:text-red-400`. A Sonner `Toaster` is mounted globally. Transaction tables tint credit/positive mutation amounts `text-green-700 dark:text-green-400` and debit/negative amounts `text-red-600`, with explicit `+`/`−` prefixes.

### Signature — Kuitansi Print

Character: an official paper receipt that steps outside the theme. The route renders with no app layout; the sheet is `min-h-screen bg-white text-black`, inner `mx-auto max-w-2xl p-6 text-sm text-black`. Header: `mb-4 flex items-start justify-between border-b-2 border-black pb-3` with lembaga name `text-lg font-bold uppercase` and address lines, opposite `KUITANSI` `text-base font-semibold` plus `font-mono` receipt number. Meta labels are `text-xs text-neutral-500`; values `font-medium`. Rincian table `mb-3 w-full border-collapse`, header row `border-b border-black`, item rows `border-b border-neutral-300`, values `text-right tabular-nums`, total row `font-semibold`. `Terbilang` line is `mb-6 italic`; signature block ends with `border-t border-black` over the teller name; the `Cetak` button is `rounded-md bg-black px-4 py-2 text-sm text-white` inside a `mt-6 print:hidden` wrapper driving `window.print()`.

## Do's and Don'ts

### Do:

- **Do** use the emerald primary token (`--primary`: `oklch(0.52 0.13 162.517)` light / `oklch(0.7678 0.1655 162.189)` dark; dark `--primary-foreground` is Forest Ink, not Emerald On) for actions, links, focus rings, and active pagination.
- **Do** build panels as `rounded-xl border bg-card p-4` and controls as `rounded-md` at `h-9`.
- **Do** right-align numeric cells and values with `tabular-nums`; use `font-mono` for ledger identifiers and receipt numbers.
- **Do** use `text-muted-foreground` for secondary labels and metadata; uppercase `text-xs tracking-wide` only for stat eyebrows.
- **Do** ship every theme-aware surface through CSS variables (`bg-card`, `text-foreground`, `border`, `bg-muted/50`) and verify light and dark modes.
- **Do** keep the kuitansi theme-independent (`bg-white text-black`) with `print:hidden` on screen-only controls.
- **Do** constrain forms to `max-w-xl`–`max-w-3xl` and search inputs to `max-w-sm`; use `gap-4` grids stepping at `sm`/`lg`/`xl`.
- **Do** reuse `@/components/btm` helpers and `@/components/ui` primitives before introducing new patterns.
- **Do** keep neutral tokens in the existing green hue (~162–175°) and use the 0.475rem control radius and 0.85rem panel radius.

### Don't:

- **Don't** add heavy shadows, colored glows, or layered card stacks; content elevation stays at `shadow-xs` (3%) or `shadow-sm` (6%) and structure comes from 1px borders and tonal steps.
- **Don't** flood surfaces with emerald fills or gradients; emerald stays on actions, focus, links, active states, and the sidebar brand tile.
- **Don't** introduce new fonts or serif display typography; Georgia is declared but unused.
- **Don't** use pill radii or pill-shaped buttons/badges in app UI.
- **Don't** hard-code hex/oklch colors in app pages; the monochrome kuitansi sheet and its print button are the only intentional exception.
- **Don't** use raw Tailwind red/green utilities beyond the established flash notices, field errors, and positive/negative mutation amounts; destructive controls use the `destructive` token.
- **Don't** leave numeric columns left-aligned or without `tabular-nums`.
- **Don't** let breadcrumb-less standalone pages inherit the app shell or sidebar; kuitansi renders with `layout = null`.
- **Don't** widen the existing 0.25rem spacing rhythm or invent new breakpoints beyond Tailwind's `sm`/`md`/`lg`/`xl`/`2xl` defaults.
