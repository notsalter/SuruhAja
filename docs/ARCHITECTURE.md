# Architecture

## Request model

Plain PHP pages, no framework. Every page includes `config.php`, which loads
`.env` (if present) and opens a `mysqli` connection. `csrf.php` provides
`generate_csrf_token()` / `validate_csrf_token()` backed by the PHP session.

Sessions carry three values after login: `user_id`, `username` (the user's
`name`), and `role`.

## Pages by role

| Area | Files |
|---|---|
| Public | `index.php`, `login.php`, `register.php`, `reset_password.php`, `reset_password_confirm.php`, `logout.php` |
| Customer | `dashboard.php`, `order.php`, `order_detail.php`, `customer_orders.php`, `customer_order_detail.php`, `review_order.php`, `cancel_order.php`, `profile.php` |
| Driver | `driver_dashboard.php`, `accept_order.php`, `driver_update_status.php`, `driver_profile.php`, `order_status.php` |
| Admin | `admin_dashboard.php`, `admin_orders.php`, `admin_update_status.php`, `admin_services.php` |
| Integrations | `order_payment_callback.php` (Midtrans webhook) |

Role checks are per-page (`$_SESSION['role']`), and object-level checks confirm
ownership (for example a customer may only cancel their own order).

## Order lifecycle

```text
Proses ──► Diterima ──► Dalam Perjalanan ──► Selesai
   │           │                │
   └─ Batal ◄──┴──── Batal ◄────┘
```

- Customer may cancel while the order is `Proses`.
- Driver may cancel from `Diterima` or `Dalam Perjalanan`.
- Admin may set any status via `admin_update_status.php`.
- Transitions are enforced in `driver_update_status.php`; there is no backwards
  movement. Drivers may only move an order to `Diterima` when
  `payment_status = 'paid'`.

## Payments

1. `order.php` inserts the order with `payment_status = 'pending'`, then asks
   Midtrans for a Snap token (`Snap::getSnapToken`).
2. The browser opens the Snap popup with that token.
3. Midtrans calls `order_payment_callback.php`, which verifies the
   `signature_key` (SHA-512 of `order_id + status_code + gross_amount + server_key`)
   and maps the transaction status: capture/settlement → `paid`,
   deny/expire/cancel → `failed`, anything else → `pending`.
4. Only paid orders can be accepted by a driver.

The server key comes from `MIDTRANS_SERVER_KEY` (environment), never from code.

## Real-time updates

There are no WebSockets. `order_status.php` returns JSON for one order, and the
customer and driver dashboards poll it every 10 seconds with `fetch()`. The
service worker deliberately never caches this endpoint (nor the payment
callback).

## Reviews and ratings

One review per completed order, enforced by `UNIQUE(order_id)` and checked again
in PHP. Rating is validated to 1–5. Driver averages are computed with
`AVG(rating)` in `driver_profile.php` and `customer_orders.php`.

## Notifications

`notifications.php` wraps `mail()` in a single function. Status changes email the
customer; customer cancellations email `ADMIN_EMAIL`. Delivery depends on the
host's mail configuration — see the known gaps in `SECURITY.md`.

## PWA

- `manifest.webmanifest` — standalone display, purple theme, 192/512 icons
- `sw.js` — precaches static assets; network-first for navigations with an
  offline fallback; cache-first for CSS/JS/images
- `offline.html` — fallback page
- Every page includes the manifest link and registers the worker

Service workers only run over HTTPS (or `localhost`).

## Known quirks

- Some pages use Bootstrap 5, others Tailwind, both from CDNs.
- `users.name` is the display name, but a few queries read `users.username`
  (see `DATABASE.md`). The schema must satisfy both or those queries need
  aligning.
- `orders.service_name` is read by several admin/driver queries while new
  orders store `service_id`; the base schema predates the foreign key.
