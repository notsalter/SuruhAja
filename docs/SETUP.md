# Setup

## Prerequisites

- PHP 8.2 with `mysqli` (and `gd` if you use the Docker image)
- MySQL 8.0
- Composer
- Optional: Docker + Docker Compose

## 1. Clone and install dependencies

```bash
git clone https://github.com/notsalter/SuruhAja.git
cd SuruhAja
composer install
```

## 2. Configure the environment

```bash
cp .env.example .env
```

Fill in:

| Variable | Purpose |
|---|---|
| `DB_HOST` | MySQL host (`db` inside Docker Compose) |
| `DB_USER` / `DB_PASSWORD` | MySQL credentials |
| `DB_NAME` | Database name (default `suruhaja`) |
| `MIDTRANS_SERVER_KEY` | Midtrans server key (sandbox or production) |
| `MIDTRANS_CLIENT_KEY` | Midtrans client key for the Snap popup |
| `MIDTRANS_IS_PRODUCTION` | `true` to use the production Snap endpoint |
| `ADMIN_EMAIL` | Recipient for admin notifications |

`src/config.php` falls back to defaults (`localhost`, `root`, empty password,
`suruhaja`) when a variable is missing, but `.env` is the supported path.
`.env` is git-ignored; only `.env.example` is committed.

## 3. Create the database

```sql
CREATE DATABASE suruhaja CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE suruhaja;
```

The repository does **not** contain the original base schema for `users` and
`orders`; the migrations only alter existing tables. If you are starting from
scratch, create the base tables first — `docs/DATABASE.md` includes a
reconstructed schema you can use as a starting point — then run the migrations.

Run the migrations in filename order:

```bash
for f in migrations/*.sql; do mysql -u root -p suruhaja < "$f"; done
```

Order matters: `services` must exist before the `orders.service_id` foreign key,
and `users`/`orders` before the review and password-reset tables.

## 4. Run it

**With PHP's built-in server (document root is `public/`):**

```bash
php -S localhost:8000 -t public
```

**With Docker Compose (app on port 8080, MySQL on 3306):**

```bash
docker compose up --build
```

**With Apache:** point the document root at the repository; no rewrite rules are
required.

## 5. Midtrans webhook

In the Midtrans dashboard set the payment notification URL to:

```text
https://<your-host>/order_payment_callback.php
```

The callback verifies the signature with `MIDTRANS_SERVER_KEY`, so the same key
must be configured in the environment.

## 6. PWA

Service workers require HTTPS (or `localhost`). Once the app is behind a TLS
domain, the manifest and service worker activate automatically; look for the
install prompt in Chrome/Edge or "Add to Home Screen" on mobile.

## Troubleshooting

| Symptom | Likely cause |
|---|---|
| `Koneksi gagal` | Wrong DB credentials in `.env`, or MySQL not running |
| `Class "Midtrans\..." not found` | `composer install` was not run / `vendor/` missing |
| Snap token request fails | `MIDTRANS_SERVER_KEY` empty or invalid |
| PWA not installable | Serving over plain HTTP, or manifest/sw blocked by the host |
| Password reset email never arrives | `mail()` is not configured on the host |
