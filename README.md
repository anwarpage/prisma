<div align="center">

<img src="./web/public/assets/logos/bps.avif" alt="BPS-Statistics Banjar Regency Logo" height="88" />

<h1>PRISMA | BPS-Statistics Banjar Regency</h1>

<p><strong>Adaptive Internship History, Information, and Management System</strong></p>

<p>
  An internal web management and analytics platform built for <strong>BPS-Statistics Banjar Regency</strong>
  to manage the complete intern lifecycle (Independent University/Vocational Track and Kemnaker MagangHub Track),
  protected application letter archives, institution normalization, final project workflows, and two-way blind evaluations.
</p>

<p>
  <img src="https://img.shields.io/badge/PHP-8.4.1%2B-4F5B93?style=flat-square&labelColor=0F172A" alt="PHP 8.4.1+" />
  <img src="https://img.shields.io/badge/Laravel-12.x-E11D48?style=flat-square&labelColor=0F172A" alt="Laravel 12.x" />
  <img src="https://img.shields.io/badge/PostgreSQL-16-2563EB?style=flat-square&labelColor=0F172A" alt="PostgreSQL 16" />
  <img src="https://img.shields.io/badge/Tailwind%20CSS-4.0-0891B2?style=flat-square&labelColor=0F172A" alt="Tailwind CSS 4.0" />
  <img src="https://img.shields.io/badge/Vite-7.x-6366F1?style=flat-square&labelColor=0F172A" alt="Vite 7.x" />
  <img src="https://img.shields.io/badge/Alpine.js-3.x-0D9488?style=flat-square&labelColor=0F172A" alt="Alpine.js 3.x" />
</p>

<p>
  <img src="https://img.shields.io/badge/Organization-BPS--Statistics%20Banjar%20Regency-005596?style=flat-square&labelColor=0F172A" alt="BPS-Statistics Banjar Regency" />
  <img src="https://img.shields.io/badge/Status-Active%20Development-6CBE45?style=flat-square&labelColor=0F172A" alt="Active Development" />
  <img src="https://img.shields.io/badge/AI%20Service-FastAPI%20Roadmap-475569?style=flat-square&labelColor=0F172A" alt="FastAPI Roadmap" />
  <a href="./LICENSE">
    <img src="https://img.shields.io/badge/License-MIT-F7941E?style=flat-square&labelColor=0F172A" alt="MIT License" />
  </a>
</p>

<p>
  <a href="#key-features">Key Features</a> |
  <a href="#prerequisites">Prerequisites</a> |
  <a href="#quick-start-fastest-setup">Quick Start</a> |
  <a href="#default-demo-accounts">Demo Accounts</a> |
  <a href="#running-tests">Testing</a> |
  <a href="#troubleshooting">Troubleshooting</a> |
  <a href="#project-documentation">Documentation</a>
</p>

</div>

---

## About the Project

**PRISMA** replaces fragmented spreadsheets and physical internship logs at **BPS-Statistics Banjar Regency** with a unified, role-based web platform:

1. **Dual Admission Tracks:** Enforces distinct business rules for **Independent Campus/SMK Interns** (final project required) and **MagangHub Kemnaker Interns** (no final project required).
2. **Protected Document Archives:** Application letters, acceptance letters, and intern CVs are stored in Laravel private storage (`storage/app/private`) and served exclusively through authorized controllers.
3. **Two-Way Blind Review:** Interns and mentors rate each other on a 1 to 10 scale. Mutual feedback stays locked for both parties until both sides submit, while the Head of BPS (`SUPER_ADMIN`) retains full oversight visibility.
4. **Official BPS Visual System:** Both the public landing pages and internal multi-role dashboards follow the official BPS color palette (Blue `#005596`, Green `#6CBE45`, Orange `#F7941E`).

---

## Key Features

| Module / Role | Core Capabilities |
| :--- | :--- |
| **Public Pages** | Marketing landing page (`/`), system overview (`/tentang`), feature catalog (`/fitur`), internship guide (`/panduan`), and quick docs (`/docs`). |
| **Super Admin (Head of BPS)** | Organization-wide summary metrics, user account and active status management, mentor directory and division quota management, master institution and major normalization, letter archive oversight, and full Blind Review visibility. |
| **Mentor (BPS Supervisor)** | Self-onboarding profile setup, intern verification and assignment, final project review and approval, and Mentor-to-Intern evaluations. |
| **Intern (Participant)** | Self-onboarding biodata and CV upload, final project submission portfolio (Independent Track), program status and calendar tracking, and Intern-to-Mentor evaluations. |
| **Security and Privacy** | Session-based authentication, login rate limiting, active user and workflow gate middleware, and controller-level authorization for private PDFs and photos. |

---

## Tech Stack and Architecture

This repository uses a **monorepo** layout separating the core Laravel web application (`web/`) from the planned Python AI/NLP microservice (`ai-service/`).

| Layer | Technology | Status |
| :--- | :--- | :--- |
| **Web Backend** | PHP `>= 8.4.1`, Laravel `12.x`, Eloquent ORM, Session Auth, Middleware | Active (`web/`) |
| **Frontend and UI** | Blade Templates, Tailwind CSS `4.0`, Alpine.js `3.x`, Vite `7.x` | Active (`web/`) |
| **Database** | PostgreSQL `16` (Docker Compose or standalone install) | Active |
| **Testing and Formatting** | PHPUnit `11.5`, Laravel Pint | Active (`web/`) |
| **AI and NLP Microservice** | Python `3.11+`, FastAPI, Scikit-Learn, RapidFuzz, PyMuPDF | Roadmap (`ai-service/`) |

Detailed package inventories and architectural decisions are documented in [`docs/technical_design.md`](./docs/technical_design.md) and [`docs/adr.md`](./docs/adr.md).

---

## Directory Structure

```text
prisma/
├── web/                        # Main web application (Laravel 12 + Vite + Tailwind v4)
│   ├── app/                    # Controllers, Models, Middleware, Providers
│   ├── database/
│   │   ├── migrations/         # PostgreSQL schema migrations
│   │   └── seeders/            # DatabaseSeeder (demo users, master data, sample PDFs)
│   ├── public/                 # Public assets, BPS logos, compiled Vite assets
│   ├── resources/              # Blade views, CSS, JavaScript
│   ├── routes/                 # Application routes (web.php)
│   ├── storage/                # Logs, cache, private PDF archives (storage/app/private)
│   ├── tests/                  # Unit and Feature tests (PHPUnit)
│   ├── .env.example            # Environment variable template
│   ├── composer.json           # PHP dependencies and Composer scripts
│   └── package.json            # Frontend dependencies and Vite scripts
├── docker/                     # PostgreSQL init SQL for Docker Compose
├── ai-service/                 # Python FastAPI AI/NLP service (roadmap)
├── docs/                       # Docs-as-Code specifications (PRD, SRS, ADR, ERD, TDD)
├── docker-compose.yml          # One-command PostgreSQL 16 (prisma_bps + prisma_bps_test)
├── setup.ps1                   # Automated Windows first-time setup script
├── LICENSE                     # MIT License
└── README.md                   # Main repository documentation
```

> [!IMPORTANT]
> The Laravel application lives inside the **`web/`** subdirectory, not the repository root. Always run `php artisan`, `composer`, and `npm` commands inside `web/`.

---

## Prerequisites

Install these tools once on a new machine before running setup:

| Software | Minimum Version | Fastest Install (Windows PowerShell) | Notes |
| :--- | :--- | :--- | :--- |
| **Git** | Latest | `winget install --id Git.Git` | [git-scm.com](https://git-scm.com/) |
| **PHP** | **`>= 8.4.1`** *(8.5 recommended)* | `winget install --id PHP.PHP.8.5` | Required by locked Symfony 8.2 packages in `composer.lock` |
| **Composer** | `>= 2.x` | [getcomposer.org/download](https://getcomposer.org/download/) | Install **after** PHP and reopening your terminal |
| **Node.js & npm** | **`>= 20.19`** or **`>= 22.12`** *(22/24 LTS)* | `winget install --id OpenJS.NodeJS.LTS` | Required by Vite 7 (`^20.19.0 \|\| >=22.12.0`) |
| **Database** | **Docker Desktop** *OR* **PostgreSQL `>= 15`** (16 rec.) | `winget install --id Docker.DockerDesktop` *or* `winget install --id PostgreSQL.PostgreSQL.16` | Docker is fastest (zero DB wizard). DBeaver is optional. |

> [!WARNING]
> **Close and reopen your terminal** immediately after running `winget install` so `git`, `php`, `node`, and `npm` are available in `PATH`. If you previously installed XAMPP or Laragon, run `where.exe php` and make sure PHP `8.4.1+` is listed **first**.

---

## Quick Start (Fastest Setup)

No XAMPP/Laragon/Apache is required. On Windows, use the automated **`setup.ps1`** script—it checks tool versions, configures `php.ini` automatically (no manual Notepad edits, no duplicate extensions), creates both databases (`prisma_bps` and `prisma_bps_test`), sets up `web/.env`, installs all dependencies, builds Vite assets, and runs migrations + seeders.

### Step 1: Clone the Repository

```powershell
git clone https://github.com/mkaspulanwar/prisma.git
cd prisma
```

### Step 2: Run the Automated Setup Script (Choose One Database Path)

#### Path A: With Docker Desktop *(Fastest — ~2 minutes total, no PostgreSQL installer)*

Make sure Docker Desktop is running, then run:

```powershell
powershell -ExecutionPolicy Bypass -File .\setup.ps1 -UseDocker
```

This starts PostgreSQL 16 via `docker-compose.yml` (password: `postgres`), auto-creates `prisma_bps` and `prisma_bps_test`, configures `php.ini` and `web/.env`, installs dependencies, builds frontend assets, and seeds demo data.

#### Path B: With Native PostgreSQL on Windows *(No Docker)*

Make sure PostgreSQL is installed and its Windows service is running, then run:

```powershell
powershell -ExecutionPolicy Bypass -File .\setup.ps1
```

The script automatically locates `psql.exe` (even if PostgreSQL is not in `PATH`), asks for your `postgres` password once, creates both databases, and completes the entire setup.

*(Non-interactive example: `powershell -ExecutionPolicy Bypass -File .\setup.ps1 -DbPassword "your_password"`)*

### Step 3: Start the Application

```powershell
cd web
composer run dev
```

This runs **Laravel (`php artisan serve`) + Vite hot reload (`npm run dev`) in a single terminal** on Windows, macOS, and Linux.

Open **[http://127.0.0.1:8000](http://127.0.0.1:8000)** in your browser.

> [!TIP]
> Because `setup.ps1` already runs `npm run build`, you can also start just the backend with `php artisan serve` if you are not editing CSS/JS.
> If you prefer two separate terminals, run `php artisan serve` in Terminal 1 and `npm run dev` in Terminal 2.

---

<details>
<summary><strong>Manual Setup (macOS / Linux / Windows without <code>setup.ps1</code>)</strong></summary>

#### 1. Verify Toolchain Versions

```bash
php -v        # must be >= 8.4.1
composer -V   # must be >= 2.x
node -v       # must be >= 20.19.0 or >= 22.12.0
```

On Windows, verify all 8 required PHP extensions are enabled in `php.ini` (`extension_dir = "ext"` plus `curl`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_pgsql`, `pgsql`, `zip`):

```powershell
php --ini
php -m | Select-String -Pattern "^(curl|fileinfo|gd|mbstring|openssl|pdo_pgsql|pgsql|zip)$"
```

#### 2. Start PostgreSQL & Create Databases

**Using Docker (easiest on any OS):**
```bash
docker compose up -d
```

**Or using native `psql` (run each command separately):**
```bash
psql -U postgres -h 127.0.0.1 -c "CREATE DATABASE prisma_bps;"
psql -U postgres -h 127.0.0.1 -c "CREATE DATABASE prisma_bps_test;"
```

#### 3. Install Dependencies, Configure `.env`, Build, and Migrate

```bash
cd web
composer install
npm install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php artisan key:generate
```

Open `web/.env` and set `DB_PASSWORD` to your PostgreSQL password (use `postgres` if using Docker; wrap in double quotes if it contains `@`, `#`, `$`, or spaces):

```dotenv
DB_PASSWORD=postgres
```

Then build assets and run migrations + seeders:

```bash
npm run build
php artisan migrate --seed
```

#### 4. Run the Server

```bash
composer run dev
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000).

</details>

---

## Default Demo Accounts

After setup finishes, sign in at **`/login`** using any of the seeded accounts below. **The default password for all demo accounts is `password`**.

| Role | Name | Email | Notes |
| :--- | :--- | :--- | :--- |
| **Super Admin** | Dr. Ir. H. Ahmad Zaki, M.Si. | `kepala.banjar@bps.go.id` | Full system and Blind Review access |
| **Mentor (IPDS)** | Andi Pratama, S.ST., M.Kom. | `andi.ipds@bps.go.id` | IPDS division supervisor |
| **Mentor (Sosial)** | Hj. Rina Wulandari, S.Si., M.E. | `rina.sosial@bps.go.id` | Social Statistics supervisor |
| **Mentor (Produksi)** | Budi Santoso, S.ST. | `budi.produksi@bps.go.id` | Production Statistics supervisor |
| **Intern (Active, Independent)** | M. Kaspul Anwar | `kaspul.anwar@mhs.ulm.ac.id` | Independent Campus Track (with final project) |
| **Intern (Active, Independent)** | Achmad Fauzil Adhiem | `fauzil.adhiem@mhs.ulm.ac.id` | Demonstrates locked Blind Review state |
| **Intern (Active, MagangHub)** | Nadia Putri Azzahra | `nadia.putri@mhs.ulm.ac.id` | MagangHub Kemnaker Track (no final project) |
| **Intern (Completed)** | Muhammad Rizky Pratama | `rizky.pratama@poliban.ac.id` | `COMPLETED` status |

> [!WARNING]
> Demo credentials are strictly for local development. Never use the default `password` in production environments.

---

## Running Tests

The PHPUnit configuration in [`web/phpunit.xml`](./web/phpunit.xml) uses the dedicated **`prisma_bps_test`** database so running tests never wipes your development data in `prisma_bps`.

From inside `web/`:

```bash
# Run full test suite
php artisan test

# Format PHP code with Laravel Pint
./vendor/bin/pint
```

---

## Troubleshooting

<details>
<summary><strong>1. Warning: <code>Unable to load dynamic library 'pdo_pgsql' / 'pgsql' (tried: C:\php\ext\php_pdo_pgsql.dll)</code> &amp; <code>could not find driver</code></strong></summary>

This is the **most common Windows setup error**. On Windows, `C:\php\ext` is PHP's hardcoded fallback when `extension_dir` is not enabled properly, or when `libpq.dll` cannot be loaded.

**Fastest automatic fix (from the repository root):**
```powershell
git pull origin main
powershell -ExecutionPolicy Bypass -File .\setup.ps1 -SkipDbCreate
```

**Manual diagnosis &amp; fix:**
Run this in PowerShell to inspect your active PHP directory and `extension_dir`:
```powershell
php --ini
php -r "echo 'PHP Dir: ' . dirname(PHP_BINARY) . PHP_EOL . 'ext_dir: ' . ini_get('extension_dir') . PHP_EOL;"
```
- **Case A — `ext_dir` shows `C:\php\ext` even though `PHP Dir` is NOT `C:\php` (e.g., WinGet folder):**
  Open the `php.ini` file shown in `Loaded Configuration File`, uncomment `extension_dir = "ext"` (make sure `extension_dir = "./"` is **not** uncommented), save, and **close &amp; reopen PowerShell**.
- **Case B — `PHP Dir` really is `C:\php`:**
  1. Confirm both `C:\php\libpq.dll` and `C:\php\ext\php_pdo_pgsql.dll` exist.
  2. Add `C:\php` to **Environment Variables &gt; Path**, then reopen PowerShell.
  3. Install **Visual C++ Redistributable 2015–2022 (x64)** (required by `libpq.dll` and PHP DLLs):
     ```powershell
     winget install --id Microsoft.VCRedist.2015+.x64
     ```
- Verify with `php -m | Select-String pgsql` — both `pdo_pgsql` and `pgsql` must appear with **no warnings**.
</details>

<details>
<summary><strong>2. <code>composer install</code> fails: <code>symfony/* requires php &gt;=8.4.1</code> (or XAMPP/Laragon PHP conflict)</strong></summary>

Your active PHP version is older than `8.4.1` (for example PHP 8.2/8.3 from XAMPP, Laragon, or an older install).
1. Install PHP 8.5:
   ```powershell
   winget install --id PHP.PHP.8.5
   ```
2. Close and reopen your terminal.
3. Run `where.exe php` and `php -v`. If an older `php.exe` (such as `C:\xampp\php\php.exe`) appears first, remove it from System `PATH` or move `%LOCALAPPDATA%\Microsoft\WinGet\Links` above it.
</details>

<details>
<summary><strong>3. PowerShell blocks <code>.\setup.ps1</code> (<code>running scripts is disabled on this system</code>)</strong></summary>

Run it with `-ExecutionPolicy Bypass`:
```powershell
powershell -ExecutionPolicy Bypass -File .\setup.ps1
```
*(Add `-UseDocker` if using Docker Desktop.)*
</details>

<details>
<summary><strong>4. Warning: <code>PHP Warning: Module 'pdo_pgsql' already loaded</code></strong></summary>

An `extension=` line appears more than once in `php.ini`.
- Run `powershell -ExecutionPolicy Bypass -File .\setup.ps1 -SkipDbCreate` to automatically deduplicate `php.ini`, or open `php.ini` and remove duplicate `extension=` lines manually.
</details>

<details>
<summary><strong>5. Error: <code>Cannot find path '...\web\.env.example'</code> or <code>Could not open input file: artisan</code></strong></summary>

- Make sure you are inside the `web/` subdirectory before running `php artisan`, `composer`, or `npm`:
  ```powershell
  cd web
  ```
- If `.env.example` is missing, restore it from Git:
  ```powershell
  git checkout -- web/.env.example
  ```
</details>

<details>
<summary><strong>6. Error: <code>SQLSTATE[08006] Connection refused</code>, <code>fe_sendauth: no password supplied</code>, or <code>database "prisma_bps" does not exist</code></strong></summary>

- **Docker:** Run `docker compose up -d` from the repository root and check `docker ps`.
- **Native Windows:** Open `services.msc` and ensure `postgresql-x64-*` is **Running**.
- Verify `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE=prisma_bps`, `DB_USERNAME=postgres`, and `DB_PASSWORD` in `web/.env`.
- If `DB_PASSWORD` contains special characters (`@`, `#`, `$`, spaces), wrap it in double quotes: `DB_PASSWORD="my@password123"`.
- Run `php artisan config:clear` after editing `web/.env`.
</details>

<details>
<summary><strong>7. Vite fails with Node.js version error, <code>Vite manifest not found</code>, or <code>esbuild</code> install-scripts warning</strong></summary>

- **Node version error:** Vite 7 requires Node `^20.19.0` or `>= 22.12.0`. Check `node -v` and upgrade via `winget install --id OpenJS.NodeJS.LTS`.
- **Vite manifest not found:** Run `npm run build` inside `web/`, or start the app with `composer run dev`.
- **`npm warn install-scripts ... esbuild`:** If your global npm config blocks postinstall scripts, allow `esbuild` or run `npm rebuild esbuild` inside `web/`.
</details>

<details>
<summary><strong>8. Error: <code>No application encryption key has been specified</code></strong></summary>

`APP_KEY` in `web/.env` is empty. Run inside `web/`:
```bash
php artisan key:generate
```
</details>

<details>
<summary><strong>9. Error: <code>Port 8000 already in use</code> or <code>.env</code> changes are ignored</strong></summary>

```bash
php artisan serve --port=8001
php artisan optimize:clear
```
</details>

---

## Project Documentation

All software engineering and architecture specifications are maintained as *Docs as Code* inside [`docs/`](./docs):

| No | Document | Description |
| :-: | :--- | :--- |
| 1 | [**Product Requirements Document (`prd.md`)**](./docs/prd.md) | Problem context, product goals, 3-role case studies, scope, and feature justifications. |
| 2 | [**Software Requirements Specification (`srs.md`)**](./docs/srs.md) | Functional requirements (FR), non-functional requirements (NFR), data structures, API contracts, RBAC security, and UAT verification matrix. |
| 3 | [**Architecture Decision Records (`adr.md`)**](./docs/adr.md) | Key architectural decisions (pivot to PRISMA, hybrid Laravel + FastAPI architecture, PostgreSQL, standalone local dev). |
| 4 | [**Brand Guidelines & Design System (`brand_guidelines.md`)**](./docs/brand_guidelines.md) | Official BPS visual identity guide (Blue `#005596`, Green `#6CBE45`, Orange `#F7941E`), typography, logos, and asset structure. |
| 5 | [**System Analysis & Design (`analysis_design.md`)**](./docs/analysis_design.md) | RBAC access matrix, user flows, two-way Blind Review sequence diagrams, and Entity Relationship Diagram (ERD). |
| 6 | [**Technical Design Document (`technical_design.md`)**](./docs/technical_design.md) | System architecture, monorepo structure (`web/` and `ai-service/`), Data Science/NLP design, JSON API contracts, and Laravel Policy patterns. |
| 7 | [**Implementation Plan (`implementation_plan.md`)**](./docs/implementation_plan.md) | Agile sprint roadmap from Phase 0 through internal deployment. |

---

## Team Collaboration Workflow

1. Pull the latest changes before starting new work:
   ```bash
   git checkout main
   git pull origin main
   ```
2. Create a dedicated feature branch:
   ```bash
   git checkout -b feat/your-feature-name
   ```
3. After pulling updates from teammates, synchronize dependencies and migrations inside `web/`:
   ```bash
   cd web
   composer install
   npm install
   npm run build
   php artisan migrate
   ```
   *(To cleanly reset your local database with fresh demo data: `php artisan migrate:fresh --seed`.)*
4. Follow conventional commit prefixes:
   - `feat(web): add new feature`
   - `fix(web): resolve bug`
   - `style(web): update UI or CSS`
   - `docs: update documentation`
5. Ensure `php artisan test` passes before opening a Pull Request into `main`.

---

## License

This project is licensed under the [**MIT License**](./LICENSE). Copyright (c) 2026 **M. Kaspul Anwar** for **BPS-Statistics Banjar Regency**.
