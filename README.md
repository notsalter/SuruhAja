# SuruhAja

SuruhAja is a small on-demand services app built with PHP and MySQL. Customers
order services (antar jemput, belanja), drivers accept and fulfil orders, and
admins keep an eye on everything. Payments go through Midtrans Snap, order
status updates arrive via AJAX polling, and the front end installs as a PWA.

- **Stack:** PHP 8.2 + Apache, MySQL 8, Bootstrap 5 and Tailwind (CDN), Leaflet, Midtrans Snap
- **Roles:** customer, driver, admin
- **Order lifecycle:** `Proses → Diterima → Dalam Perjalanan → Selesai` (or `Batal`)

## Quick start

```bash
cp .env.example .env          # fill in DB credentials + Midtrans server key
composer install
docker compose up --build     # http://localhost:8080
```

Create the database and run the migrations before the first request. Full steps
in [docs/SETUP.md](docs/SETUP.md).

## Documentation

| Document | What's inside |
|---|---|
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Pages, roles, order lifecycle, payments, polling, PWA |
| [docs/SETUP.md](docs/SETUP.md) | Local and Docker setup, environment variables, migrations |
| [docs/DATABASE.md](docs/DATABASE.md) | Tables, columns, migration inventory |
| [docs/SECURITY.md](docs/SECURITY.md) | Controls, secret handling, incident notes, known gaps |
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | Production checklist, domains, HTTPS |

## Project layout

```text
.
├── *.php                  # pages and endpoints (see docs/ARCHITECTURE.md)
├── config.php             # .env loader + mysqli connection
├── csrf.php               # CSRF token helpers
├── notifications.php      # mail() wrapper
├── utils.php              # shared validation helpers
├── migrations/            # SQL migrations, run in filename order
├── tests/                 # PHPUnit tests
├── img/                   # service illustrations
├── manifest.webmanifest   # PWA manifest
├── sw.js                  # service worker
├── offline.html           # offline fallback
├── Dockerfile
└── docker-compose.yml
```

## Status

Educational/portfolio project. It is feature-complete for the flows it covers
but has not been load-tested or audited end to end. See
[docs/SECURITY.md](docs/SECURITY.md) for the October 2026 supply-chain incident
and the hardening applied since.
