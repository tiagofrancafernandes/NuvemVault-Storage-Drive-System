# Changelog

All notable changes to **NuvemVault** are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and groups entries by date (`YYYY-MM-DD`).

<!--
=============================================================================
CHANGELOG ENTRY TEMPLATE
=============================================================================
Copy and paste this block at the top of the changelog (below this comment)
for each new release or date entry.

## [YYYY-MM-DD] - Short summary title

Brief one-line overview of what changed (optional).

### Added
- Concise description of new feature or file (`commit-hash`)
  - Sub-item when a single change covers multiple details

### Changed
- Concise description of updated behavior, UI, or refactor (`commit-hash`)

### Fixed
- Concise description of bug fix (`commit-hash`)

### Removed
- Concise description of deleted feature, file, or dependency (`commit-hash`)
=============================================================================
-->

## [2026-12-30] - Initial release, design modernization, batch move, and i18n

First complete release of NuvemVault with client-side Office/media previews, GitHub-style Teams, modular seeders, modernized design system, batch move, enhanced preview modal, custom error pages, and full internationalization.

### Added
- **Initial NuvemVault cloud drive** built with Laravel 12, Inertia v2, Vue 3 (TypeScript), and Tailwind CSS v4 (`e0e0947`)
  - Modular route architecture (`routes/public.php`, `routes/drive.php`, `routes/superadmin.php`) with Policies, Gates, and HTTP caching middleware
  - Models, migrations, and seeders for users, plans, subscriptions, lifetime storage, drive items, teams, shares, comments, abuse reports, and ClamAV virus scans
  - Client-side previews for DOCX (`docx-preview`), XLSX/CSV (`read-excel-file`), PDF (`pdfjs-dist`), PPTX (`jszip`), images, and HTTP 206 range-streamed videos
  - Unified Drive workspace with up to 3 pinned folders, custom Iconify icons/colors, symbolic links, dynamic context menu, folder tree move modal, and 30-day trash purge command (`drive:purge-trash`)
  - GitHub-style Teams, billing with progressive lifetime storage discounts, Light/Dark themes, `pt-BR`/`en-US` locale negotiation, and Superadmin panel
  - English `README.md` and `AGENTS.md` engineering standards
- **Modular seeders, demo restrictions, and automated test suite** (`ef5da3e`)
  - Split seeders into `PlanSeeder`, `InitialUsersSeeder` (`admin@mail.com`), and environment-gated `DemoDataSeeder` (`demo@mail.com` with hard reset and real preview files)
  - Added `is_demo` column on `users` with backend and frontend restrictions on plan changes, lifetime storage purchases, permanent trash deletion, and uploads (≤ 5 MB, allowed extensions)
  - Added `DemoBanner` component and comprehensive Unit/Feature PHPUnit suite (`82` tests passing in parallel via ParaTest)
- **Custom Inertia error pages** with CTA back to Drive (`c154073`)
  - Added localized `Error.vue` handling `403`, `404`, `419`, `429`, `500`, and `503` while preserving JSON error responses
- **Grid view, drag-and-drop, batch move, and enhanced previews** (`94a7e9d`)
  - Google Drive-style `DriveItemsGrid.vue` with folders grouped at top, square file cards, inline image/video previews, and persisted `ViewModeToggle.vue`
  - Drag-and-drop move support across list rows, grid cards, pinned folders, and breadcrumbs
  - Batch move endpoint (`POST /drive/items/move-batch`), `SelectionToolbar.vue` (`Select` / `Select 100` with `Y de 100` counter), and multi-item `MoveTreeModal.vue`
  - Windowed-by-default `FilePreviewModal.vue` with URL sync (`?preview=&fullscreen=1`), two-level `Esc` key handling, and `F` fullscreen shortcut (ignoring editable fields and modifier keys)
  - Interactive image zoom (`1%`–`300%`) in `MediaPreview.vue` with cursor-focused scaling, pan, double-click toggle, and quick presets dropdown
  - Added `.vscode/settings.json` for Tailwind CSS v4 IntelliSense and updated local `DESIGN.md`
  - Added `CommentsDrawer.vue` with markdown rendering, edit, and hide support

### Changed
- **Modernized design system** (`94a7e9d`)
  - Reduced border-radius scale across tables, modals, cards, and buttons for a crisp anti-Bootstrap aesthetic
  - Replaced heavy focus/active borders with subtle `ring-1` focus states
  - Added collapsible desktop sidebar persisted in `localStorage` and cookies (`nv_sidebar_collapsed`) across Drive and Admin layouts
- **Internationalization (i18n)** across Drive, previews, comments, common, and layout components (`1e64c95`)
- **Development dependencies** updated in `composer.json` and `composer.lock` (`25899a6`, `5a33b8e`)
