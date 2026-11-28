# SuruhAja

**Errand services, on demand.** A PHP/MySQL marketplace where customers order
everyday errands — delivery, shopping, pickups — drivers accept and fulfil them,
and admins keep the whole thing moving. Payments run through Midtrans Snap, the
front end installs as a PWA, and every state-changing form is CSRF-protected.

[![PHP 8.2](https://img.shields.io/badge/php-8.2-777BB4.svg)](docs/SETUP.md)
[![MySQL 8](https://img.shields.io/badge/mysql-8.0-4479A1.svg)](docs/DATABASE.md)
[![Docker](https://img.shields.io/badge/docker-compose-2496ED.svg)](docker-compose.yml)
[![PWA](https://img.shields.io/badge/PWA-installable-5A0FC8.svg)](manifest.webmanifest)
[![MIT license](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

**[Documentation](docs/ARCHITECTURE.md)** · [Setup](docs/SETUP.md) · [Testing](docs/TESTING.md) · [Security](docs/SECURITY.md)

![The SuruhAja landing page](docs/assets/home-desktop.png)

## What it does

- **Order** — pick a service, drop a pin on the Leaflet map, set the address and
  pay through Midtrans Snap. Orders are stored as `pending` until the payment
  webhook confirms them.
- **Drive** — drivers only see paid, unassigned orders. Accepting moves an order
  to `Diterima`, then `Dalam Perjalanan`, then `Selesai`; backwards jumps and
  unpaid acceptance are refused.
- **Track** — the customer dashboard polls order status every 10 seconds and
  renders colour-coded badges, with history and cancellation of `Proses` orders.
- **Rate** — one review per completed order, rating 1–5, averaged per driver on
  their profile and in customer history.
- **Admin** — totals and revenue, every order with customer/driver, status
  overrides, and service CRUD.
- **Install** — a manifest, service worker and offline page make the app
  installable; static assets are cached, polling and payment endpoints never are.

| Customer dashboard | Admin orders |
| --- | --- |
| ![Customer dashboard](docs/assets/dashboard-desktop.png) | ![Admin order list](docs/assets/admin-orders-desktop.png) |

## How it works

```text
Browser (Bootstrap 5 / Tailwind, Leaflet, Snap.js)
  ├─ PHP pages (Apache)  →  MySQL 8 via mysqli prepared statements
  ├─ order.php           →  Midtrans Snap token
  ├─ order_status.php    →  JSON polled every 10 s
  └─ PWA shell           →  manifest + service worker + offline page

Midtrans ──webhook──► order_payment_callback.php
                      verifies signature_key, updates payment_status
```

There is no framework and no build step: every page requires `src/bootstrap.php`
(timezone, session, database, CSRF and mail helpers). Sessions carry `user_id`,
`username`, `email` and `role`; every page checks the role it needs and object
ownership where it matters.

## Project layout

```text
public/                 # the only web-exposed folder (Apache DocumentRoot)
├── index.php
├── auth/               # login, register, logout, password reset
├── customer/           # dashboard, order, detail, history, review, profile
├── driver/             # dashboard, accept, status updates, profile
├── admin/              # dashboard, orders, status overrides, services
├── api/                # status polling, payment webhook
├── assets/             # css, service illustrations, PWA icons
├── manifest.webmanifest
├── sw.js
└── offline.html
src/                    # shared PHP, never served directly
├── bootstrap.php
├── config.php
├── csrf.php
├── notifications.php
└── utils.php
migrations/             # SQL, run in the order documented in docs/DATABASE.md
tests/                  # PHPUnit
docs/                   # project documentation
```

## Run it locally

```bash
cp .env.example .env          # DB credentials + Midtrans keys
composer install
docker compose up --build     # http://localhost:8080
```

Create the database, then run the migrations in the order listed in
[docs/DATABASE.md](docs/DATABASE.md). The base `users`/`orders` tables predate the
migration folder; a reconstructed starter schema is included there.

## Verified

The stack was run in Docker (`php:8.2-apache` + `mysql:8.0`) and exercised end to
end: **28/28 checks passed** — login for all three roles, order creation and
rollback, signed webhook, full driver lifecycle, review, cancellation, admin
pages, profile updates, PWA assets, and no horizontal overflow at 390 px.
Details and reproduction steps: [docs/TESTING.md](docs/TESTING.md).

Honest caveats: Snap token creation needs a real Midtrans key (a dummy key
returns a clean JSON error and rolls the order back), and `mail()` needs an MTA
before notification emails actually arrive.

## Mobile and PWA

Every page declares a viewport, tables scroll inside their container instead of
stretching the page, and auth cards cap at `max-w-md`. On a 390 px viewport no
page overflows horizontally for any role. The service worker registers over
HTTPS (or `localhost`), the manifest parses without errors, and the offline shell
is cached as `suruhaja-v1`.

## Documentation

| Document | Contents |
| --- | --- |
| [Architecture](docs/ARCHITECTURE.md) | Pages by role, lifecycle, payments, polling, PWA |
| [Setup](docs/SETUP.md) | Local and Docker setup, environment variables, migrations |
| [Database](docs/DATABASE.md) | Tables, columns, migration inventory, base schema |
| [Testing](docs/TESTING.md) | What was verified, limits, reproduction |
| [Security](docs/SECURITY.md) | Controls, incident record, scanning, known gaps |
| [Deployment](docs/DEPLOYMENT.md) | Production checklist, domains, HTTPS |

## Limits

- The base schema is not versioned in the repository — migrations only alter
  existing tables.
- Bootstrap and Tailwind coexist across pages; there is no single design system.
- No rate limiting on login or password reset, and no email verification.
- No automated browser or integration suite; the verified run was scripted by
  hand against a seeded database.
- `orders.service_name` duplicates `services.name` for older list queries.

## Security status

In October 2026 the repository was compromised upstream: commits pushed under the
owner's identity added a JavaScript credential stealer disguised as a font, an
editor task that ran it on folder open, and workflows that scraped the repo and
its history for API keys. All of it was removed in November 2026, branch
protection now blocks force pushes and deletions, hardcoded credentials were
replaced with environment reads, and the same payload was removed from the other
affected repositories. Read [docs/SECURITY.md](docs/SECURITY.md) before deploying
an older checkout or reusing credentials from that period.

## License

Code is [MIT licensed](LICENSE). Service illustrations belong to their respective
rights holders.
