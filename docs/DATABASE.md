# Database

MySQL 8, `utf8mb4`. The repository carries incremental migrations, not a full
schema dump: the original `users` and `orders` tables predate the migration
folder, so a fresh install needs the base tables created first.

## Tables

### `users`

| Column | Type | Notes |
|---|---|---|
| `id` | INT PK AI | |
| `name` | VARCHAR | display name, stored in session as `username` |
| `email` | VARCHAR | login identifier |
| `phone` | VARCHAR | |
| `password` | VARCHAR | `password_hash()` output |
| `role` | ENUM(customer, driver, admin) | added by `add_user_role.sql` |
| `vehicle` | VARCHAR | drivers only |
| `license_plate` | VARCHAR | drivers only |

> Some queries read `u.username`. If your schema has no `username` column,
> either add one (mirroring `name`) or change those queries to `u.name`.

### `orders`

| Column | Type | Notes |
|---|---|---|
| `id` | INT PK AI | |
| `user_id` | INT FK → users.id | customer |
| `driver_id` | INT NULL FK → users.id | `ON DELETE SET NULL` |
| `service_id` | INT FK → services.id | `ON DELETE RESTRICT` |
| `service_name` | VARCHAR | legacy column still read by admin/driver lists |
| `order_date`, `order_time` | DATE / TIME | |
| `instructions` | TEXT | |
| `latitude`, `longitude` | DECIMAL | map pin |
| `address` | TEXT | |
| `price` | DECIMAL(10,2) | |
| `status` | ENUM(Proses, Diterima, Dalam Perjalanan, Selesai, Batal) | |
| `payment_status` | ENUM(pending, paid, failed) | |

### `services`

`id`, `name`, `description`, `price`, `image`, `created_at`. Managed by admins
through `admin_services.php`.

### `reviews`

`id`, `order_id` (unique), `driver_id`, `rating` (1–5, `CHECK`), `comment`,
`created_at`; both foreign keys cascade on delete.

### `password_resets`

`id`, `email`, `token` (64 hex chars), `expires_at`, `used` (TINYINT), with
indexes on `email` and `token`. Tokens are single-use and expire after one hour.

## Migration inventory

Run in this order:

| File | Effect |
|---|---|
| `create_services.sql` | `services` table |
| `add_user_role.sql` | `users.role` |
| `add_driver_profile.sql` | `users.vehicle`, `users.license_plate` |
| `add_driver_to_orders.sql` | `orders.driver_id` + FK |
| `add_service_id_to_orders.sql` | `orders.service_id` + FK |
| `add_order_status_enum.sql` | `orders.status` enum |
| `add_payment_status.sql` | `orders.payment_status` |
| `add_price_to_orders.sql` | `orders.price` |
| `create_reviews.sql` | `reviews` table (unique order, FKs) |
| `create_password_resets.sql` | `password_resets` table |

Former duplicates (`add_reviews.sql`, `add_password_resets.sql`) were folded
into the `create_*` files: the reviews table now has both the unique key and the
foreign keys, and the reset table has the `used` flag the code expects.

## Reconstructed base schema

Starting point if you have no existing database — verify column types against
the queries before relying on it:

```sql
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(30),
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    service_name VARCHAR(100),
    order_date DATE NOT NULL,
    order_time TIME NOT NULL,
    instructions TEXT,
    latitude DECIMAL(10,7),
    longitude DECIMAL(10,7),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Then run the migrations above.
