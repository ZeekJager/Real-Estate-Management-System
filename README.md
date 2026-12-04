<div align="center">

# EthioHomes · Real Estate Management System

**A full-stack property marketplace for Ethiopia: browse, buy, rent and list homes, chat with owners, watch video tours and pay online with Chapa.**

[![CI](https://github.com/ZeekJager/Real-Estate-Management-System/actions/workflows/ci.yml/badge.svg)](https://github.com/ZeekJager/Real-Estate-Management-System/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES2020-F7DF1E?logo=javascript&logoColor=black)
![Docker](https://img.shields.io/badge/Docker-compose-2496ED?logo=docker&logoColor=white)

![EthioHomes landing page](docs/screenshots/hero.jpg)

</div>

## Overview

EthioHomes is a real estate web application built with plain PHP, MySQL and vanilla JavaScript, with no framework. Visitors explore listings with search and filters; members list homes for sale or rent, upload video walkthroughs, review and rate properties, message owners and pay through [Chapa](https://chapa.co), Ethiopia's payment gateway. Sign-up includes email and SMS verification, a national-ID QR scan and a live face check.

The interface follows Swedish design: light linen and oat surfaces, warm charcoal type, a muted sage accent with oak and clay details, generous whitespace and calm, sentence-case headings (Manrope and Inter). Motion stays subtle: line-by-line hero reveals, scroll-triggered fades, hover lifts, a slow marquee and animated counters, and it all respects `prefers-reduced-motion`. Every text colour meets WCAG AA contrast.

## Features

| | |
|---|---|
| **Property discovery** | Listing grid with text search, price range, bedroom and sort filters, category tabs (all, for sale, for rent, top rated, latest) and voice search via the Web Speech API. |
| **Property pages** | Photo gallery with keyboard navigation, specs, star ratings, reviews, owner card, similar homes by price. |
| **Member dashboard** | KPIs, activity chart (Chart.js), latest reviews, listing management (edit/delete), notifications with unread badge, profile editing. |
| **Listing & media uploads** | Cover photos and video tours, validated by real MIME type and size and stored under random names. |
| **Video tours** | Vertical reel feed with likes, comments, search and creator pages. |
| **Messaging** | One-to-one chat between buyers and owners with conversation list and online status. |
| **Payments** | Chapa hosted checkout; every payment is verified server-side before it is recorded, exactly once. |
| **Verified sign-up** | 8-step flow: email + SMS codes, location, national ID, ID QR scan (html5-qrcode), face detection (face-api.js). |

## Screenshots

| Browse & filter | Property page |
|---|---|
| ![Listings with filters](docs/screenshots/listings.jpg) | ![Property detail page](docs/screenshots/property.jpg) |

| Member dashboard | Video tours |
|---|---|
| ![Member dashboard](docs/screenshots/dashboard.jpg) | ![Video tour feed](docs/screenshots/tours.jpg) |

| Sign-up flow | Mobile |
|---|---|
| ![Sign-up step](docs/screenshots/signup.jpg) | ![Mobile landing page](docs/screenshots/mobile.jpg) |

## Tech stack

- **Backend:** PHP 8.3 (mysqli prepared statements, sessions), PHPMailer via Composer (SMTP), Txtlocal (SMS), Chapa (payments)
- **Database:** MySQL 8.4 / MariaDB (schema and demo data in [`database/`](database))
- **Frontend:** server-rendered PHP templates, a single design-system stylesheet ([`css/theme.css`](css/theme.css)), vanilla JS ([`js/ui.js`](js/ui.js)), Chart.js, face-api.js, html5-qrcode, Font Awesome
- **Tooling:** Docker Compose, Composer, PHPUnit, Vitest, GitHub Actions CI (lint, unit/integration tests, end-to-end smoke test), GitGuardian secret scanning

## Architecture

```
html/                 Pages (one PHP file per route)
  partials/           Shared page templates (landing, listings, video grid)
  explore_page/       Public listing pages
  sign_up_page/       8-step registration flow (+ face-api models)
  user_page/          Member dashboard area
  view_page/          Property, profile, chat and payment pages
php/                  Form handlers (POST targets) grouped by feature
  lib/                config, auth, view helpers, uploads, mailer, payments
css/theme.css         Design system: tokens, components, layouts, animations
js/ui.js              Header, menus, scroll reveals, gallery, voice search
database/             Schema + demo data, and migrations for older installs
scripts/smoke-test.sh End-to-end checks used in CI
```

Pages render through shared helpers in [`php/lib/view.php`](php/lib/view.php): `page_head()`, `site_header()`, `listing_card()`, `member_start()` and so on, and escape all output with `e()`. Handlers authenticate with `require_login()` from [`php/lib/auth.php`](php/lib/auth.php).

## Getting started

### With Docker (recommended)

```bash
git clone https://github.com/ZeekJager/Real-Estate-Management-System.git
cd Real-Estate-Management-System
docker compose up --build
```

Open <http://localhost:8000>. The first start seeds MySQL with demo listings and users. Demo mode is on in Compose, so payments are simulated and verification codes are shown on screen. You don't need Chapa, SMTP or SMS accounts to try everything.

**Demo accounts**

| User name | Password |
|---|---|
| `Eyasu` | `eyasu12345` |
| `Hanah Girma` | `hanah12345` |

### With XAMPP

1. Copy the project into `htdocs/` and import `database/ethiohomes_data_base.sql` into a database named `ethiohomes_data_base`. For a database created from an older dump, run the files in `database/migrations/` in order.
2. Run `composer install` to fetch PHPMailer.
3. Copy `.env.example` to `.env` and fill in the database settings (defaults match XAMPP).
4. Visit `http://localhost/<folder>/`.

PHP 8.2+ is required (`mysqli_execute_query`).

### Configuration

All settings are environment variables (optionally in `.env`); see [`.env.example`](.env.example).

| Variable | Purpose |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | MySQL connection |
| `DB_SSL`, `DB_SSL_CA`, `DB_SSL_CA_PEM`, `DB_SSL_VERIFY` | TLS to hosted databases |
| `MAIL_*`, `CONTACT_INBOX` | SMTP for verification emails and the contact form |
| `TXTLOCAL_*` | SMS verification codes |
| `CHAPA_PUBLIC_KEY`, `CHAPA_SECRET_KEY` | Checkout and server-side payment verification |
| `APP_URL` | Public base URL for payment callbacks |
| `APP_DEMO_MODE` | Simulated payments and on-screen codes for local demos; never enable in production |

## Deploy

The app deploys for free on **Render** (Docker web service from [`render.yaml`](render.yaml)) with **TiDB Cloud Serverless** or **Aiven** as the MySQL database over TLS. Step-by-step guide, environment variables and free-tier caveats are in [docs/DEPLOY.md](docs/DEPLOY.md).

## Security

Hardening that has been done on this codebase:

- Every query uses prepared statements, and every value rendered into HTML is escaped.
- Passwords are stored with `password_hash()`; legacy plaintext rows are upgraded on login; session ids are regenerated at login.
- Member pages and handlers require login, and listings can only be edited or deleted by their owner.
- Uploads are checked by content type and size, stored under random names, and the uploads folder cannot execute scripts.
- Payments: the amount always comes from the database, each payment is verified with Chapa and recorded once (unique reference, single DB transaction).
- Sign-up: random verification codes with an attempt limit, and the steps can't be skipped.
- Credentials live in environment variables; dumps, dotfiles and tooling are blocked from being served.

## Testing

```bash
# PHP unit + integration tests (needs the database from docker compose)
composer install
DB_HOST=127.0.0.1 vendor/bin/phpunit      # or run inside the app container

# Front-end tests for js/ui.js (Vitest + jsdom)
npm ci && npm test

# End-to-end smoke test against the running stack
docker compose up -d --build --wait
./scripts/smoke-test.sh http://localhost:8000
```

- **PHPUnit** covers the helpers: escaping, prices, upload validation by real MIME type, CSRF tokens and payment references. Integration tests against MySQL cover password verification and the plaintext-to-hash upgrade, recording a purchase exactly once in one transaction, and the schema rules the handlers rely on.
- **Vitest** covers the shared UI script: the mobile menu, scroll reveals, password toggle, gallery, voice search and file names.
- **The smoke test** requests every page as a visitor and as a member. It checks that SQL injection, CSRF-less requests, forged payments, skipped sign-up steps and editing someone else's listing are all rejected, and fails on any PHP fatal error.

CI runs all of these on every pull request (path-filtered), plus a PHP syntax check and GitGuardian secret scanning.

## Author

Built by **Zekarias Tesfaye Abera** ([@ZeekJager](https://github.com/ZeekJager)).
