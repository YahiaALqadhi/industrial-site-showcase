# NINGBO PASAFEITE — Industrial Website & Management Platform

A full-stack corporate website and content-management platform for an industrial business, built with Laravel. The public website presents industrial product categories, products, services, and company information, while a role-protected administration panel manages content, users, and customer inquiries.

**Live production website:** https://pblmtd.com
**Repository purpose:** Independent source-code showcase for professional portfolio review. It is **not** the production repository and is not connected to the production deployment or database.

## Screenshots

Selected screenshots of the public industrial website and administration dashboard.

| Home Page | About Us |
|:---:|:---:|
| [![Home Page](docs/screenshots/home.webp)](docs/screenshots/home.webp) | [![About Us](docs/screenshots/about.webp)](docs/screenshots/about.webp) |

| Products | Services |
|:---:|:---:|
| [![Products](docs/screenshots/products.webp)](docs/screenshots/products.webp) | [![Services](docs/screenshots/services.webp)](docs/screenshots/services.webp) |

| Contact | Admin Dashboard |
|:---:|:---:|
| [![Contact](docs/screenshots/contact.webp)](docs/screenshots/contact.webp) | [![Admin Dashboard](docs/screenshots/dashboard.webp)](docs/screenshots/dashboard.webp) |

## My Role

Designed and developed the web application end-to-end, including the public website, Laravel backend, administration features, database schema, authentication and access control, production deployment, and ongoing maintenance.

## Key Features

- Public-facing pages for the company, industrial categories, products, and services.
- Hierarchical product categories and product details, including optional images, features, and brochures.
- Admin dashboard for managing categories, products, services, website settings, and users.
- Customer inquiry workflow with administrative review, status updates, and replies.
- Role-based authorization (`super_admin`, `admin`, `support`), with sensitive administrative operations restricted by permissions.
- Authentication, email-verification flows, and rate limiting for sensitive requests.
- Image/file upload validation and managed public storage.
- Administrative system-health and email-diagnostic features.
- Automated feature and security tests.

## Technology Stack

| Layer | Technologies |
| --- | --- |
| Backend | PHP 8.2+, Laravel 12, Eloquent ORM |
| Database | MySQL / MariaDB; SQLite in memory for automated tests |
| Frontend | Blade, Vite 6, Tailwind CSS 3, Alpine.js |
| Additional frontend dependencies | AOS, GSAP, React, Three.js, Lenis |
| Authentication / API tooling | Laravel Breeze, Laravel Sanctum |
| Testing | PHPUnit 11 |
| Production infrastructure | Linux, Nginx, PHP-FPM, Alibaba Cloud |

Some frontend packages are project dependencies and may be used only in selected interfaces.

## Requirements

- PHP 8.2 or a compatible newer version, with the extensions required by Composer and Laravel.
- Composer.
- Node.js and npm versions compatible with the committed `package-lock.json`.
- MySQL or MariaDB (and a database user with privileges to create application tables).

Development and testing of this showcase were verified with Laravel **12.72.0**, MariaDB **10.4.24**, Node.js **24.13.1**, and npm **11.8.0**. These are verified environment versions, not necessarily the minimum requirements.

## Local Installation

### 1. Clone and install dependencies

Clone this repository using the URL provided by GitHub, then open its directory in a terminal:

```powershell
composer install
npm ci
```

### 2. Configure the local environment

On Windows PowerShell:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

On macOS or Linux, use `cp .env.example .env` instead.

Keep `.env` on your machine. **Do not commit it.** The committed `.env.example` is a configuration template only.

### 3. Create the database

Create an empty database on your **local** MySQL/MariaDB server:

```sql
CREATE DATABASE industrial_showcase
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Update your local `.env` with credentials for **your own** database server:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=industrial_showcase
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=log
```

`DB_USERNAME=root` and the blank password above are only an example of some local XAMPP setups. Use your actual local database credentials. Never use production credentials in this showcase.

`MAIL_MAILER=log` writes email output to local logs instead of sending real messages. Configure a separate test mail service only if you specifically need to test email delivery.

### 4. Create tables and seed initial records

```powershell
php artisan migrate --seed
php artisan storage:link
```

Migrations create the schema. The included `DatabaseSeeder` adds initial category, product, service, and site-setting records. It does **not** copy any production database records or customer inquiries.

The seeded records intentionally leave optional descriptions, images, brochures, and contact settings empty. **This is expected.** Populate these fields through the admin dashboard.

Uploaded category images, product images, brochures, and service images use the Laravel `public` storage disk. `php artisan storage:link` makes those local uploads accessible through `/storage/...`. On Windows, symbolic-link creation may require appropriate permissions or Developer Mode.

### 5. Create a local administrator

```powershell
php artisan showcase:create-admin
```

The command prompts for an administrator name, email, and password. It is restricted to the `local` environment and does not embed default credentials in the repository. Do not reuse personal or production passwords.

**Public site:** http://127.0.0.1:8000
**Login:** http://127.0.0.1:8000/login
**Admin dashboard:** http://127.0.0.1:8000/admin

### 6. Run the application

Build the frontend assets:

```powershell
npm run build
php artisan serve
```

Or, for frontend development, run `npm run dev` in a second terminal while `php artisan serve` runs in the first.

## Content and Media Management

The showcase ships with the **application code and initial schema/seed data**, not a copy of the client's live content. After logging in as a local administrator, use the dashboard to manage:

- Categories and category images.
- Products, descriptions, features, product galleries, and optional brochures.
- Services and associated images/content.
- Site settings and contact information.
- Local test users and inquiries.

Missing product images or empty descriptions immediately after seeding are normal: these are intended to be provided by whoever runs the local installation.

## Automated Tests

The PHPUnit configuration forces an in-memory SQLite test database, separate from the local MySQL database and production data.

```powershell
php artisan test
```

**Last verified locally (November 2026):** 101 tests passed, 666 assertions. The suite covers authentication, authorization, administrative safeguards, inquiry handling, media integrity, and other security-related behavior. Passing tests do not replace an independent security review.

## Security and Repository Scope

- This is a **separate public showcase copy**, not the private source repository used for production development and deployment.
- No customer database dump, production `.env`, SMTP credentials, cloud access keys, or private Git history should be committed.
- The local `.env`, installed dependencies, generated frontend assets, and uploaded runtime media are excluded by `.gitignore`.
- The codebase is provided for technical review; the live website and production services are not connected to this repository.
- Keep `APP_DEBUG=false` in any externally accessible deployment. The installation instructions above are for **local development only**.

## Project Author

**Yahia Alqadhi** — Software Developer
GitHub: https://github.com/YahiaALqadhi

## Usage and Licensing

The application source is displayed with the client's permission for professional portfolio purposes. Public visibility **does not by itself** grant a license to reuse, redistribute, or deploy the application. Any explicit license must be agreed with the rights holder and documented separately. Licenses of third-party dependencies remain governed by their respective terms.
