<div align="center">

<img src="./bps.avif" alt="BPS-Statistics Banjar Regency Logo" height="88" />

<h1>PRISMA | BPS-Statistics Banjar Regency</h1>

<p><strong>Adaptive Internship History, Information, and Management System</strong></p>

<p>
  An internal web management and analytics platform built for <strong>BPS-Statistics Banjar Regency</strong>
  to manage the complete intern lifecycle (Independent University/Vocational Track and Kemnaker MagangHub Track),
  protected application letter archives, institution normalization, final project workflows, and two way blind evaluations.
</p>

<p>
  <img src="https://img.shields.io/badge/PHP-8.2%2B-4F5B93?style=flat-square&labelColor=0F172A" alt="PHP 8.2+" />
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
  <a href="#installation-and-first-time-setup">Setup Guide</a> |
  <a href="#default-demo-accounts">Demo Accounts</a> |
  <a href="#running-tests">Testing</a> |
  <a href="#troubleshooting">Troubleshooting</a> |
  <a href="#project-documentation">Documentation</a>
</p>

</div>

---

## About the Project

**PRISMA** replaces fragmented spreadsheets and physical internship logs at **BPS-Statistics Banjar Regency** with a unified, role based web platform:

1. **Dual Admission Tracks:** Enforces distinct business rules for **Independent Campus/SMK Interns** (final project required) and **MagangHub Kemnaker Interns** (no final project required).
2. **Protected Document Archives:** Application letters, acceptance letters, and intern CVs are stored in Laravel private storage (`storage/app/private`) and served exclusively through authorized controllers.
3. **Two Way Blind Review:** Interns and mentors rate each other on a 1 to 10 scale. Mutual feedback stays locked for both parties until both sides submit, while the Head of BPS (`SUPER_ADMIN`) retains full oversight visibility.
4. **Official BPS Visual System:** Both the public landing pages and internal multi role dashboards follow the official BPS color palette (Blue `#005596`, Green `#6CBE45`, Orange `#F7941E`).

---

## Key Features

| Module / Role | Core Capabilities |
| :--- | :--- |
| **Public Pages** | Marketing landing page (`/`), system overview (`/tentang`), feature catalog (`/fitur`), internship guide (`/panduan`), and quick docs (`/docs`). |
| **Super Admin (Head of BPS)** | Organization wide summary metrics, user account and active status management, mentor directory and division quota management, master institution and major normalization, letter archive oversight, and full Blind Review visibility. |
| **Mentor (BPS Supervisor)** | Self onboarding profile setup, intern verification and assignment, final project review and approval, and Mentor to Intern evaluations. |
| **Intern (Participant)** | Self onboarding biodata and CV upload, final project submission portfolio (Independent Track), program status and calendar tracking, and Intern to Mentor evaluations. |
| **Security and Privacy** | Session based authentication, login rate limiting, active user and workflow gate middleware, and controller level authorization for private PDFs and photos. |

---

## Tech Stack and Architecture

This repository uses a **monorepo** layout separating the core Laravel web application (`web/`) from the planned Python AI/NLP microservice (`ai-service/`).

| Layer | Technology | Status |
| :--- | :--- | :--- |
| **Web Backend** | PHP `>= 8.2`, Laravel `12.x`, Eloquent ORM, Session Auth, Middleware | Active (`web/`) |
| **Frontend and UI** | Blade Templates, Tailwind CSS `4.0`, Alpine.js `3.x`, Lucide Icons, Vite `7.x` | Active (`web/`) |
| **Database** | PostgreSQL `16` with DBeaver or pgAdmin as GUI Manager | Active |
| **Testing and Formatting** | PHPUnit `11.5`, Laravel Pint | Active (`web/`) |
| **AI and NLP Microservice** | Python `3.11+`, FastAPI, Scikit Learn, RapidFuzz, PyMuPDF | Roadmap (`ai-service/`) |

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
├── ai-service/                 # Python FastAPI AI/NLP service (roadmap)
├── docs/                       # Docs as Code specifications (PRD, SRS, ADR, ERD, TDD)
├── bps.avif                    # Official BPS logo asset
├── LICENSE                     # MIT License
└── README.md                   # Main repository documentation
```

> [!IMPORTANT]
> The Laravel application lives inside the **`web/`** subdirectory, not the repository root. Always navigate into `web/` before running `php artisan`, `composer`, or `npm` commands.

---

## Prerequisites

Install the following tools before setting up the project on a new machine:

| Software | Minimum Version | Notes and Download Link |
| :--- | :--- | :--- |
| **Git** | Latest | [git-scm.com](https://git-scm.com/) |
| **PHP** | `>= 8.2` | Standalone PHP via `winget install --id PHP.PHP.8.5` (Windows), Homebrew (macOS), or OS package manager (Linux) |
| **Composer** | `>= 2.x` | [getcomposer.org](https://getcomposer.org/) |
| **Node.js and npm** | Node `>= 20 LTS` | [nodejs.org](https://nodejs.org/) |
| **PostgreSQL** | `>= 15` (16 recommended) | [postgresql.org](https://www.postgresql.org/download/windows/) |
| **DBeaver** (Optional) | Latest | [dbeaver.io](https://dbeaver.io/) for visual PostgreSQL database management |

---

## Installation and First Time Setup

Follow these steps in order when setting up the project for the first time. No all-in-one server bundle (Apache/MySQL) is required because Laravel includes its own dev server (`php artisan serve`) and PRISMA uses standalone PostgreSQL.

### Step 1: Install and Start PostgreSQL

1. Download the PostgreSQL Windows installer (EnterpriseDB) from [postgresql.org/download/windows](https://www.postgresql.org/download/windows/) (or install via Homebrew/apt on macOS/Linux).
2. Run the installer:
   - Keep **PostgreSQL Server**, **pgAdmin 4**, and **Command Line Tools** checked.
   - Set a password for the `postgres` superuser (for example, `postgres` for local development) and **save it** for Step 5.
   - Keep the port at **`5432`**.
   - Keep the locale at *Default locale*.
3. Once installed, PostgreSQL starts automatically as a background service.
4. *(Optional for using `psql` in terminal)* Add `C:\Program Files\PostgreSQL\16\bin` (or your installed version path) to **System Environment Variables > Path**, then reopen your terminal.

---

### Step 2: Install PHP, Configure `php.ini`, and Install Composer

Missing PHP extensions (especially `pdo_pgsql` and `pgsql`) are the most common cause of setup failure on Windows.

1. **Install PHP (Windows via `winget`):**
   ```powershell
   winget install --id PHP.PHP.8.5
   ```
   *(Or download the official Windows Thread Safe ZIP from [windows.php.net](https://windows.php.net/download/), extract it, and add the folder to your `PATH`.)*
2. **Create and edit `php.ini`:**
   - Open your PHP installation folder (for `winget`, check `%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.8.5*`), copy `php.ini-development` to `php.ini`, and open `php.ini`.
   - Uncomment `extension_dir`:
     ```ini
     extension_dir = "ext"
     ```
   - Uncomment all required extensions by removing the leading `;` on each line (make sure none appear twice):
     ```ini
     extension=curl
     extension=fileinfo
     extension=gd
     extension=mbstring
     extension=openssl
     extension=pdo_pgsql
     extension=pgsql
     extension=zip
     ```
   - Save `php.ini`, then close and reopen your terminal.
3. **Install Composer:**
   - Download and run the installer from [getcomposer.org](https://getcomposer.org/), or place `composer.phar` + a `composer.bat` wrapper in a folder on your `PATH`.
4. **Verify your PHP and Composer setup:**
   ```powershell
   # Confirm which php.ini file the CLI is loading
   php --ini

   # Confirm PHP version is >= 8.2
   php -v

   # Confirm all required extensions are active
   php -m | Select-String -Pattern "curl|fileinfo|gd|mbstring|openssl|pdo_pgsql|pgsql|zip"

   # Confirm Composer is available
   composer --version
   ```
   All eight extensions (`curl`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_pgsql`, `pgsql`, `zip`) must appear in the output with no warnings at the top.

---

### Step 3: Create the PostgreSQL Databases

Create two databases in your local PostgreSQL instance:
1. **`prisma_bps`** (primary application database)
2. **`prisma_bps_test`** (dedicated test database used by PHPUnit)

#### Option 1: Using DBeaver (Recommended)

1. Open **DBeaver** and click **New Database Connection**.
2. Select **PostgreSQL** and click **Next**.
3. Enter your connection settings:
   - **Host:** `localhost`
   - **Port:** `5432`
   - **Database:** `postgres`
   - **Username:** `postgres`
   - **Password:** *(your PostgreSQL password from Step 1)*
4. Click **Test Connection** (download the PostgreSQL JDBC driver if prompted), then click **Finish**.
5. In the Database Navigator panel, expand your PostgreSQL connection, right click **Databases > Create > Database**, enter **`prisma_bps`**, and click **OK**.
6. Repeat the same step to create **`prisma_bps_test`**.

#### Option 2: Using pgAdmin 4 or Terminal (`psql`)

```sql
psql -U postgres
CREATE DATABASE prisma_bps;
CREATE DATABASE prisma_bps_test;
\q
```

---

### Step 4: Clone the Repository and Install Dependencies

Open a terminal in your workspace directory (for example, `D:\` or `~/projects`) and run:

```bash
git clone https://github.com/mkaspulanwar/prisma.git
cd prisma/web
composer install
npm install
```

Wait until both PHP (`vendor/`) and Node (`node_modules/`) dependencies finish installing cleanly.

---

### Step 5: Configure Environment Variables (`.env`)

Inside `prisma/web`, copy `.env.example` to `.env`:

```powershell
# Windows (PowerShell / CMD)
copy .env.example .env
```

```bash
# macOS / Linux / Git Bash
cp .env.example .env
```

Generate the Laravel application key:

```bash
php artisan key:generate
```

Open `web/.env` and update the application and PostgreSQL database values to match your local setup:

```dotenv
APP_NAME="PRISMA BPS-Statistics Banjar Regency"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=prisma_bps
DB_USERNAME=postgres
DB_PASSWORD=your_postgres_password
```

> [!NOTE]
> If your `DB_PASSWORD` contains special characters (such as `@`, `#`, `$`, or spaces), wrap it in double quotes, for example: `DB_PASSWORD="my@password123"`.

---

### Step 6: Run Database Migrations and Seeders

From inside `prisma/web`, run:

```bash
php artisan migrate --seed
```

This creates all tables in `prisma_bps`, populates master institutions and majors, generates sample protected PDF archives under `web/storage/app/private/pdfs/`, and creates demo accounts for every role.

> [!TIP]
> If a future `git pull` modifies the database schema and you want to reset your local database cleanly, run:
> ```bash
> php artisan migrate:fresh --seed
> ```

---

### Step 7: Run the Application

#### Option A: Development Mode with 2 Terminals (Most Reliable on Windows)

Open **2 separate terminals** inside `prisma/web`:

**Terminal 1 (Laravel Backend Server):**
```bash
php artisan serve
```

**Terminal 2 (Vite Frontend Dev Server / Hot Reload):**
```bash
npm run dev
```

Then open [http://127.0.0.1:8000](http://127.0.0.1:8000) in your browser.

#### Option B: Static Production Build (Single Terminal)

If you do not need live CSS/JS hot reloading:

```bash
npm run build
php artisan serve
```

#### Option C: Single Combined Command (`composer run dev`)

Laravel 12 includes a concurrent dev script for server, queue, pail logs, and Vite:

```bash
composer run dev
```

*(Note: On some Windows PHP setups without the `pcntl` extension, `laravel/pail` may exit with an error. If that happens, use **Option A**.)*

---

## Default Demo Accounts

After running `php artisan migrate --seed`, sign in at **`/login`** using any of the seeded accounts below. **The default password for all demo accounts is `password`**.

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

The PHPUnit configuration in [`web/phpunit.xml`](./web/phpunit.xml) uses a dedicated PostgreSQL database named **`prisma_bps_test`** so running tests never wipes your development data in `prisma_bps`.

1. Ensure the `prisma_bps_test` database exists (Step 3).
2. From inside `web/`, run:
   ```bash
   php artisan test
   ```
3. To format PHP code according to Laravel style guidelines (Laravel Pint):
   ```bash
   ./vendor/bin/pint
   ```

---

## Troubleshooting

<details>
<summary><strong>1. Error: <code>could not find driver (Connection: pgsql)</code></strong></summary>

The PostgreSQL PHP driver is not enabled in the active `php.ini`, or the terminal is using a different PHP binary.
1. Run `php --ini` to inspect the exact `php.ini` file loaded by CLI.
2. Confirm these lines are uncommented inside that file:
   ```ini
   extension_dir = "ext"
   extension=pdo_pgsql
   extension=pgsql
   ```
3. Verify that `php_pdo_pgsql.dll` and `php_pgsql.dll` exist in your PHP `ext/` folder.
4. Close and reopen all terminals so the updated `php.ini` is loaded.
</details>

<details>
<summary><strong>2. Warning: <code>PHP Warning: Module 'pdo_pgsql' already loaded</code></strong></summary>

One or more `extension=` lines (such as `pdo_pgsql`, `pgsql`, or `zip`) appear more than once in `php.ini`.
1. Open `php.ini` and search for the duplicate extension name with `Ctrl + F`.
2. Remove any duplicate lines so each extension is declared only once.
3. Save `php.ini` and reopen your terminal.
</details>

<details>
<summary><strong>3. Error: <code>SQLSTATE[08006] ... Connection refused</code> or <code>database "prisma_bps" does not exist</code></strong></summary>

1. Confirm the PostgreSQL service is running (open Windows `services.msc` and verify `postgresql-x64-*` is Running).
2. Confirm `prisma_bps` exists in PostgreSQL.
3. Double check `DB_HOST`, `DB_PORT`, `DB_USERNAME`, and `DB_PASSWORD` in `web/.env`.
4. Run `php artisan config:clear` after editing `.env`.
</details>

<details>
<summary><strong>4. Error: <code>Vite manifest not found at: .../public/build/manifest.json</code></strong></summary>

Frontend assets have not been compiled and Vite is not running.
- Run `npm install` and `npm run build` inside `web/`, or keep `npm run dev` running in a second terminal.
</details>

<details>
<summary><strong>5. Error: <code>No application encryption key has been specified</code></strong></summary>

`APP_KEY` in `web/.env` is empty.
- Run `php artisan key:generate` inside `web/`.
</details>

<details>
<summary><strong>6. Error: <code>composer install</code> fails due to missing <code>curl</code>, <code>zip</code>, or <code>fileinfo</code></strong></summary>

Ensure all required extensions are uncommented in `php.ini`:
`extension_dir = "ext"`, `extension=curl`, `extension=fileinfo`, `extension=gd`, `extension=mbstring`, `extension=openssl`, `extension=pdo_pgsql`, `extension=pgsql`, `extension=zip`.
</details>

<details>
<summary><strong>7. Error: <code>Port 8000 already in use</code> or <code>.env</code> changes are ignored</strong></summary>

- Run Laravel on another port:
  ```bash
  php artisan serve --port=8001
  ```
- Clear cached configuration and routes:
  ```bash
  php artisan optimize:clear
  ```
</details>

---

## Project Documentation

All software engineering and architecture specifications are maintained as *Docs as Code* inside [`docs/`](./docs):

| No | Document | Description |
| :-: | :--- | :--- |
| 1 | [**Product Requirements Document (`prd.md`)**](./docs/prd.md) | Problem context, product goals, 3 role case studies, scope, and feature justifications. |
| 2 | [**Software Requirements Specification (`srs.md`)**](./docs/srs.md) | Functional requirements (FR), non functional requirements (NFR), data structures, API contracts, RBAC security, and UAT verification matrix. |
| 3 | [**Architecture Decision Records (`adr.md`)**](./docs/adr.md) | Key architectural decisions (pivot to PRISMA, hybrid Laravel + FastAPI architecture, PostgreSQL + DBeaver, standalone local dev). |
| 4 | [**Brand Guidelines & Design System (`brand_guidelines.md`)**](./docs/brand_guidelines.md) | Official BPS visual identity guide (Blue `#005596`, Green `#6CBE45`, Orange `#F7941E`), typography, logos, and asset structure. |
| 5 | [**System Analysis & Design (`analysis_design.md`)**](./docs/analysis_design.md) | RBAC access matrix, user flows, two way Blind Review sequence diagrams, and Entity Relationship Diagram (ERD). |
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
   php artisan migrate
   ```
4. Follow conventional commit prefixes:
   - `feat(web): add new feature`
   - `fix(web): resolve bug`
   - `style(web): update UI or CSS`
   - `docs: update documentation`
5. Ensure `php artisan test` passes before opening a Pull Request into `main`.

---

## License

This project is licensed under the [**MIT License**](./LICENSE). Copyright (c) 2026 **M. Kaspul Anwar** for **BPS-Statistics Banjar Regency**.
