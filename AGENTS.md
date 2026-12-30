# AGENTS.md

Mandatory instructions and engineering standards for AI coding agents working on **NuvemVault**.

---

## 1. Mandatory Reading Order

Before starting any task, read the following files in order:

1. [`README.md`](README.md) — Project overview, stack, setup, routes, and test commands.
2. [`AGENTS.md`](AGENTS.md) — These agent guidelines (this file).
3. [`UNIVERSAL-CODE-STYLE-RULES.md`](UNIVERSAL-CODE-STYLE-RULES.md) — Non-negotiable code style and control-flow rules.
4. [`tasks/README.md`](tasks/README.md) — Task/plan lifecycle, folder workflow, and naming conventions.

*(If present in the repository, also read `CLAUDE.md`, `ARCHITECTURE.md`, and `BUSINESS_ANALYSIS.md`.)*

---

## 2. Universal Code Style Rules (Mandatory on Every Execution)

Every file created or modified **must** strictly follow [`UNIVERSAL-CODE-STYLE-RULES.md`](UNIVERSAL-CODE-STYLE-RULES.md). Never sacrifice clarity for brevity.

Key non-negotiable rules:

- **Control flow order:** 1. Validate input → 2. Guard (early return) → 3. Prepare data → 4. Execute logic → 5. Return result.
- **Early returns (guard clauses)** and **else-less pattern** — avoid `else` whenever possible.
- **No nested `if` / `else` structures** — flatten conditions with guard clauses.
- **Mandatory braces `{}`** on every control structure.
- **No one-line control statements** (`if`, `else`, `for`, `foreach`, `while`, `try`/`catch`).
- **Vertical readability:** separate logical blocks (validation, declarations, control flow, execution, return) with blank lines.
- **Block-scoped variables only** in JS/TS (`const` / `let`; never `var`).
- **No magic numbers** — extract meaningful named constants or config values.
- **Intent-revealing names** — avoid generic names such as `data`, `value`, `result`, or `temp`; booleans must read like questions (`isPinned`, `hasAccess`).
- **Fail fast, fail loud** — never ignore or swallow errors; never use `@` in PHP.
- **PHP-specific standards:**
  - Strictly follow **PSR-12** (4-space indentation, UTF-8 without BOM).
  - Add `declare(strict_types=1);` in new/refactored PHP files.
  - Type all parameters, properties, and return values; avoid `mixed`.
  - Prefer `protected` over `private` for class properties unless strict non-override encapsulation is required.
  - Use `static::` instead of `self::` for internal static references.
  - Use `static` return type hints when returning an instance of the class/subclass.
  - Prefer Dependency Injection; avoid instantiating services directly inside methods.

---

## 3. Single Responsibility Principle (SRP) — Especially Frontend

Apply the **Single Responsibility Principle** across backend and frontend code. Pay special attention to the Vue 3 / TypeScript frontend:

- **Always create reusable components** for shared UI elements, inputs, badges, modals, tables, and icons.
- **Extract single-use components when rules differ:** even if a UI section or business rule is used in **only one place**, extract it into its own focused component whenever it handles a distinct responsibility (e.g. a dedicated calculator panel, filter bar, permission matrix, upload zone, context menu, or preview renderer).
- **Keep page components (`resources/js/pages/**`) thin:** pages should orchestrate state, props, and composition — not contain hundreds of lines of mixed layout, formatting, and domain logic.
- **Extract pure logic into composables/utilities:** put reusable reactive logic in `resources/js/composables/` and pure formatting/calculation helpers in `resources/js/utils/`.
- **One concern per component/function:** if a component or method requires scrolling to understand multiple unrelated behaviors, split it.

---

## 4. Automated Tests for Every Business Rule

Every business rule, policy, permission check, calculation, command, or bug fix **must** have automated tests:

- Write **Unit** or **Feature** tests (PHPUnit) covering both the happy path and edge/failure cases.
- Verify authorization/security rules explicitly (unauthorized access, suspended users, revoked/expired tokens, quarantined items, quota enforcement).
- Do not consider a task complete until **all** tests pass via `php artisan test`.
- Never delete, skip, or weaken existing assertions just to make a test pass.

---

## 5. Plans & Tasks Workflow (`tasks/README.md`)

All plans and tasks **must** be created, tracked, and transitioned according to [`tasks/README.md`](tasks/README.md):

- **Folder states:**
  ```
  tasks/
  ├── drafts/   # Preliminary, unvalidated ideas
  ├── plans/    # Validated plans awaiting execution
  ├── doing/    # Active work in progress
  ├── paused/   # Temporarily blocked or deprioritized work
  └── done/     # Completed and verified work
  ```
- **Lifecycle:** `drafts/` → `plans/` → `doing/` → `done/` (or `doing/` → `paused/` → `doing/`).
- **Naming convention:** `NNN-sequence-title-MMM.md` (e.g. `001-01-setup-database-001.md`, kebab-case, max 5 words in `title`).
- **Required updates:**
  - When starting a task, move its file to `doing/` and record the start timestamp, status, and owner.
  - While executing, keep progress notes, blockers, and technical decisions updated.
  - If paused, move to `paused/` and document the reason and next steps.
  - Before moving to `done/`, verify the completion checklist (style rules, passing tests, passing build, updated docs, no leftover `TODO`/`FIXME`), then record the final summary.

---

## 6. Project Conventions

- **Route organization:** keep routes split across `routes/public.php`, `routes/drive.php`, and `routes/superadmin.php`, orchestrated in `routes/web.php` with explicit prefixes and middleware.
- **Icons:** always use **Iconify** (`<iconify-icon icon="..."></iconify-icon>`) instead of scattered SVG files or other icon fonts.
- **i18n:** keep all user-facing strings synchronized across `resources/js/i18n/pt-BR.json` and `resources/js/i18n/en-US.json`; preserve `pt*` → `pt-BR` normalization in `LocaleResolverService`.
- **Security:** use Laravel Policies/Gates on every protected resource; never bypass permission checks; avoid shell interpolation (pass array arguments to Symfony `Process`).
- **Package security:** keep `npm audit` at `0 vulnerabilities`. Use `read-excel-file` (not the vulnerable `xlsx` package) for spreadsheet previews.

---

## 7. Verification Commands

Run the relevant checks before completing any task:

```bash
# Run automated test suite
php artisan test

# Build frontend assets (Vite)
npm run build

# Audit frontend dependencies
npm audit

# Inspect application routes
php artisan route:list --except-vendor

# Format PHP code (Laravel Pint)
./vendor/bin/pint

# Format frontend files (Prettier)
npx -y prettier --config ./.prettierrc --ignore-path .prettierignore --write .
```
