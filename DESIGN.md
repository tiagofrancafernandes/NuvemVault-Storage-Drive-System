# NuvemVault — Design System (v2 — Modern Technical / Anti-Bootstrap)

Nordic Cobalt (`#0037B0` / `#1D4ED8`) & Mint-Emerald (`#006C4A`) cloud drive design system refined for sharp, compact, low-noise technical interfaces.

---

## Core Visual Principles

- **Anti-Bootstrap craft:** avoid heavy borders (`border-2`), oversized rounded cards (`rounded-2xl`), inflated button paddings, and harsh drop shadows.
- **Tonal layering first:** separate rails (`surface-container-low`), canvas (`surface`), and elevated containers (`surface-container-lowest`) using subtle tonal shifts and hairline borders (`border-outline-variant/40`).
- **Dual-theme parity:** every surface, text, border, and hover state maps to CSS variables supporting both Light and Dark modes without flash on reload.
- **Typography:**
  - Display / headings: **Outfit**
  - UI / body: **Geist**
  - Sizes, quotas, dates, hashes, codes: **Geist Mono** (`tabular-nums`)

---

## Refined Border-Radius Scale

| Token | Value | Usage |
| --- | --- | --- |
| `rounded-xs` | `3px` | Micro indicators, tight inner bars |
| `rounded-sm` | `4px` | Badges, tags, segmented active toggle pills |
| `rounded` | `5px` | Buttons, inputs, selects, sidebar nav items |
| `rounded-md` | `6px` | Cards, panels, tables, modals, dropdowns |
| `rounded-full` | `9999px` | Avatars and status dots only |

---

## Focus & Active Policy

- **Never** add thick borders on `:focus` / `:active` (prevents layout shift).
- Use `focus:outline-none focus:ring-1 focus:ring-primary/25` for subtle accessible focus rings.
- For segmented controls (language, theme, view mode), indicate the active state via tonal elevation (`bg-surface-container-lowest text-primary shadow-xs`) rather than heavy outlines.

---

## Layout & Persisted UI Preferences

Managed by `resources/js/composables/useUiPreferences.ts` and persisted in **both `localStorage` and cookies** (`max-age=31536000; path=/; SameSite=Lax`):

| Preference | Key | Values | Behavior |
| --- | --- | --- | --- |
| Collapsible Sidebar | `nv_sidebar_collapsed` | `'1'` / `'0'` | Switches desktop rail between `w-60` (expanded) and `w-14` (icon-only with tooltips) in both `/drive` and `/admin`. |
| Drive View Mode | `nv_drive_view` | `'table'` / `'grid'` | Toggles between Table/List view and compact Grid cards (`DriveItemsGrid.vue`). |
| Theme | `nv_theme` | `'light'` / `'dark'` | Read in `resources/views/app.blade.php` before Vue mounts for zero-flicker hydration; also synced to `users.theme` when authenticated. |

---

## Icons

Always use **Iconify** (`<iconify-icon icon="..."></iconify-icon>`) instead of scattered SVGs or icon fonts.

---

## Vue Dynamic Classes Rule

Use static base classes plus object syntax `{ 'class-name': condition }` inside `:class` arrays (avoid ternaries inside arrays).
