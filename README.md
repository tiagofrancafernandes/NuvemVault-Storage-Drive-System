# NuvemVault

A self-hosted alternative cloud drive built with **Laravel 12**, **Inertia v2**, **Vue 3 (TypeScript)**, and **Tailwind CSS v4**. Features client-side Office & media previews, GitHub-style Teams, granular sharing permissions, symbolic links, progressive lifetime storage pricing, ClamAV virus scanning, a 30-day trash retention policy, multi-language support (`pt-BR` / `en-US`), Light/Dark themes, and a dedicated Superadmin moderation panel.

---

## Features

- **Unified Drive Workspace (`/drive`)**
  - Browse folders and files together with up to **3 pinned folders** at the top.
  - Custom folder **Iconify icons** and **color** palettes.
  - **Symbolic links** pointing to any accessible file or folder (no duplicate quota consumption; detects missing/trashed targets).
  - Dynamic **context menu** tailored to item type (`file`, `folder`, `symlink`, empty area) and user permission (`viewer`, `commenter`, `editor`, `owner`).
  - **Move modal** with interactive folder tree selector and cycle prevention.
  - **Soft delete & 30-day trash** with automatic purge via Artisan command (`drive:purge-trash`).
- **Client-Side JS Previews (Zero Server Conversion)**
  - **DOCX** (`docx-preview`)
  - **XLSX & CSV** (`read-excel-file` + native CSV parser)
  - **PDF** (`pdfjs-dist` with pagination & zoom)
  - **PPTX** (`jszip` + XML slide renderer)
  - **Images & Videos** (native HTML5 with HTTP `206 Partial Content` range streaming)
- **Sharing & GitHub-Style Teams**
  - Share files/folders via **public link** (`/s/{token}`), **email invite**, or **Teams**.
  - Permission hierarchy: `viewer` < `commenter` < `editor` < `owner` (cascades down folder trees).
  - Uploads into shared folders always debit the **folder owner's** storage quota.
- **Plans & Lifetime Storage Add-ons**
  - 4 plans: **Free** (5 GB), **Starter** (100 GB), **Pro** (500 GB), **Business** (2 TB).
  - Stackable **lifetime storage** with presets (`500 MB` – `50 GB`) or custom MB input and progressive volume discounts:
    - `5–14 GB`: **10% OFF**
    - `15–29 GB`: **20% OFF**
    - `30–49 GB`: **25% OFF**
    - `50 GB+`: **35% OFF**
  - Modular `PaymentGatewayInterface` with a ready-to-use `SimulatedPaymentGateway`.
- **Superadmin Panel (`/admin`)**
  - Manage users (suspend/reactivate), manual/courtesy storage grants, plan changes, renewal dates, and lifetime grants.
  - Moderate copyright claims (DMCA) and abuse reports (pornography, violence, crime, malware).
  - Run **ClamAV** (`clamscan`) virus scans per file or recursively per folder, with automatic quarantine on detection.
- **Security, Caching & i18n**
  - Laravel Policies & Gates (`DriveItemPolicy`, `TeamPolicy`, `access-admin`, `upload-to-folder`).
  - HTTP caching headers: `public, max-age=31536000, immutable` for built static assets; `ETag` + `304 Not Modified` + `private, max-age=3600` for file streams.
  - Automatic locale negotiation (`Accept-Language`: any `pt*` variant resolves to `pt-BR`; defaults to `en-US` for English), overridable via session or user preference.
  - Light/Dark mode toggle synced with session and user profile.

---

## Requirements

- **PHP** >= 8.2 (tested with PHP 8.4)
- **Composer** >= 2.2
- **Node.js** >= 18 & **npm**
- **SQLite** (default for development/tests), PostgreSQL, or MySQL
- **ClamAV** (`/bin/clamscan`) — *optional, required only for live antivirus scanning*

---

## Web Installer (Standalone — CodeCanyon Ready)

For buyers deploying via a web browser without using the CLI, a standalone pure-PHP installer is available at:

```text
http://your-domain.com/install
```

It runs independently of Laravel/vendor bootstrap and includes:
- Server requirements check (PHP >= 8.2, extensions, `php.ini` upload/memory limits, writable directories, required `vendor/autoload.php`, optional `public/build/manifest.json`)
- Optional whitelisted maintenance buttons (`composer install`, `npm install`, `npm run build`) when `proc_open` and binaries are available
- Database configuration (`sqlite`, `mysql`/`mariadb`, `pgsql`) with live PDO connection testing
- Storage disk setup (`local` or `s3`/R2/MinIO compatible)
- Initial Superadmin account creation and optional demo seeding (`local` only)
- Automatic security lock via `storage/installed.lock` (delete this file manually if you ever need to re-run setup)

---

## Quick Start (Installation & Local Run)

### 1. Clone & install dependencies

```bash
git clone <repository-url> nuvemvault
cd nuvemvault

composer install
npm install
```

### 2. Environment setup

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Database & seed data

For SQLite (default):

```bash
touch database/database.sqlite
php artisan migrate --seed
```

To reset and re-seed at any time:

```bash
php artisan migrate:fresh --seed
```

### 4. Build frontend assets

For production / single build:

```bash
npm run build
```

For development with hot reload (Vite):

```bash
npm run dev
```

### 5. Run the application

In one terminal:

```bash
php artisan serve
```

In a second terminal (optional — needed if dispatching queued ClamAV scans asynchronously):

```bash
php artisan queue:work
```

Open `http://127.0.0.1:8000` in your browser.

---

## Configuration

Application-specific options live in `config/nuvemvault.php` and can be customized via `.env`:

```env
# Storage disk (local | s3)
FILESYSTEM_DISK=local
NUVEMVAULT_DISK=local

# Maximum upload size per file (in MB)
NUVEMVAULT_MAX_UPLOAD_MB=512

# ClamAV virus scanner
CLAMAV_ENABLED=true
CLAMAV_BINARY=/bin/clamscan
CLAMAV_SCAN_ON_UPLOAD=false
CLAMAV_TIMEOUT=60
```

### Using PostgreSQL or MySQL instead of SQLite

Update your `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=nuvemvault
DB_USERNAME=postgres
DB_PASSWORD=secret
```

Then run `php artisan migrate --seed`.

### Using S3 / Cloudflare R2 / MinIO

Set `FILESYSTEM_DISK=s3` and `NUVEMVAULT_DISK=s3` along with standard AWS credentials in `.env`:

```env
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=nuvemvault
AWS_ENDPOINT=
AWS_USE_PATH_STYLE_ENDPOINT=false
```

---

## Seeded Accounts

Running `php artisan migrate --seed` executes:
- **`PlanSeeder`** — creates the 4 plans (`free`, `starter`, `pro`, `business`).
- **`InitialUsersSeeder`** — creates only the initial **Superadmin** account.
- **`DemoDataSeeder`** — runs **only** when `APP_ENV` is `local` or `testing`. Every run **hard-deletes** all previous files/items/teams owned by the demo user (including physical files on disk) and recreates a clean demo workspace with real sample files (`csv`, `txt`, `pdf`, `png`).

| Role | Email | Password | Notes |
| --- | --- | --- | --- |
| **Superadmin** | `admin@mail.com` | `power@123` | Full access to `/admin` and `/drive` |
| **Demo User** | `demo@mail.com` | `password` | Seeded only in `local`/`testing`; `is_demo = true` (restricted uploads ≤ 5 MB, no plan changes, no lifetime purchases, no permanent trash deletion) |

---

## Route Architecture

Routes are split into three focused files orchestrated by `routes/web.php`:

| File | Prefix | Middleware | Purpose |
| --- | --- | --- | --- |
| `routes/public.php` | `/` | `web` | Homepage, plans, calculator, auth, public links (`/s/{token}`), abuse reports (`/report`), locale/theme switchers |
| `routes/drive.php` | `/drive` | `web`, `auth`, `not.suspended` | Drive browser, folders, uploads, symlinks, previews, comments, trash, sharing, Teams, billing |
| `routes/superadmin.php` | `/admin` | `web`, `auth`, `not.suspended`, `can:access-admin` | Metrics, users, courtesy/lifetime grants, plans, abuse moderation, ClamAV scan console |

Inspect all registered routes at any time:

```bash
php artisan route:list --except-vendor
```

---

## Scheduled Tasks & CLI Commands

### Purge expired trash (older than 30 days)

```bash
php artisan drive:purge-trash

# Override retention window (example: 7 days)
php artisan drive:purge-trash --days=7
```

The command is scheduled daily in `routes/console.php`. Run the Laravel scheduler via cron in production:

```cron
* * * * * cd /path/to/nuvemvault && php artisan schedule:run >> /dev/null 2>&1
```

---

## Running Automated Tests

Execute the full PHPUnit test suite:

```bash
php artisan test
```

Run a specific test class or method:

```bash
php artisan test tests/Feature/NuvemVaultCoreTest.php
php artisan test --filter=test_streaming_endpoint_supports_etag_and_range_requests
```

What is covered by the test suite:
- Locale normalization (`pt`, `pt-br`, `pt-brr`, `pt_BR`, `pt--BR` → `pt-BR`; `en-GB` → `en-US`)
- Progressive lifetime storage discount tiers (`0%`, `10%`, `20%`, `25%`, `35%`)
- Superadmin route authorization (`403` for regular users, `200` for superadmin)
- Automatic logout of suspended accounts
- Maximum 3 pinned folders limit
- Circular folder move prevention
- Shared Team editor uploads debiting the **folder owner's** quota
- Symbolic links (no duplicate quota, missing target detection)
- `drive:purge-trash` removing only items older than 30 days
- Authenticated file streaming with `HTTP 206 Partial Content`, `Accept-Ranges`, `Content-Range`, and `ETag`
- Public share links and revocation (`404` after revoke)

---

## Security & Audit Checks

Check frontend dependencies for known vulnerabilities:

```bash
npm audit
```

*(Spreadsheet previews use `read-excel-file` + a native CSV parser rather than the unmaintained `xlsx` npm package, resulting in 0 reported vulnerabilities.)*

---

## License

MIT
