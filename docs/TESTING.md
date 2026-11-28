# Testing

The application was exercised end to end in a real Docker stack: `php:8.2-apache`
for the app and `mysql:8.0` for the database, with the schema created from the
base tables plus every migration. Results below are from that run, not from
reading the code.

## What was verified

28 checks passed:

| Area | Checks |
|---|---|
| Public site | Homepage renders; manifest, service worker, icons and offline page are served with correct content types |
| Authentication | Customer, driver and admin log in with CSRF tokens; each role lands on its own dashboard; password change followed by a fresh login |
| Order creation | Order form loads; POST returns JSON; a failed payment initialisation rolls the order back (no orphan rows); `service_name` is stored |
| Payments | Webhook accepts the Midtrans `signature_key` (SHA-512 of `order_id + status_code + gross_amount + server_key`) and marks the order paid; a wrong signature is rejected with HTTP 400 |
| Driver flow | Paid order accepted; `Proses → Diterima → Dalam Perjalanan → Selesai`; backwards transitions rejected; unpaid orders refused |
| Customer flow | Order history, order detail, cancellation of a `Proses` order to `Batal`, review submission, duplicate review rejected |
| Admin | Dashboard, order management and service management render with data |
| Mobile | No horizontal overflow at 390 px on every page for all three roles |
| PWA | Manifest parses with no errors, service worker registers, `suruhaja-v1` cache is created |

## Known limits of this run

- **Midtrans Snap was not exercised with a live key.** A dummy key produces the
  expected 401 from Midtrans, which now returns a clean JSON error and rolls the
  order back. Create a Snap token with a real sandbox key before calling payment
  "done".
- **Email is not delivered.** `mail()` needs a configured MTA; the code paths run
  but messages go nowhere in this environment.
- **No automated browser suite.** The mobile and PWA checks were run by hand
  through Chrome DevTools; the HTTP checks were scripted against a seeded
  database.

## Reproducing

```bash
# 1. Build and run
docker build -t suruhaja:test .
docker network create suruhaja-net
docker run -d --name suruhaja-db --network suruhaja-net \
  -e MYSQL_ROOT_PASSWORD=example -e MYSQL_DATABASE=suruhaja mysql:8.0
docker run -d --name suruhaja-app --network suruhaja-net -p 8081:80 \
  -e DB_HOST=suruhaja-db -e DB_USER=root -e DB_PASSWORD=example -e DB_NAME=suruhaja \
  -e MIDTRANS_SERVER_KEY=dummy-key-for-test suruhaja:test

# 2. Schema: base tables from docs/DATABASE.md, then, in order:
#    create_services, add_user_role, add_driver_profile, add_driver_to_orders,
#    add_service_id_to_orders, add_order_status_enum, add_payment_status,
#    add_price_to_orders, create_reviews, create_password_resets

# 3. Seed a customer, driver, admin and two services, then open
#    http://localhost:8081
```

Webhook signature for a test callback:

```bash
printf '%s' "${order_id}200${gross_amount}${MIDTRANS_SERVER_KEY}" | sha512sum
```

Send it as `signature_key` together with `order_id`, `status_code`,
`gross_amount` and `transaction_status` in the JSON body.
