# Database

PostgreSQL 14+ with the `pg_trgm` extension. Schema: `backend/database/migrations/001_initial_schema.sql`.

## Setup command

```bash
export DATABASE_URL=postgresql://gamevault:gamevault@127.0.0.1:5432/gamevault
php backend/bin/setup-db.php            # apply new migrations + seed (safe to repeat)
php backend/bin/setup-db.php --fresh    # drop everything, then migrate + seed
```

- **Migrations** run in filename order. Applied file names are recorded in `schema_migrations`, so each one runs only once.
- **Seed** (`backend/database/seeds/catalog.php`) uses `ON CONFLICT … DO UPDATE / DO NOTHING`. Running it again does not create duplicates and does not "un-sell" sold keys.
- The Docker container runs this command on every start.

Demo data: 32 products (games × platform × region), 5 fictional sellers, 127 offers (3–5 per product with different prices), and about 900 demo keys. Some offers are deliberately sold out or have only 1 key left, to demonstrate stock handling.

## Tables

```
users ─┬─< sessions
       └─< orders ─< order_items >─ digital_keys >─ offers >─┬─ products ─< homepage_featured
                                         (1:1, unique)       └─ sellers    └─< homepage_banners
```

| Table | Purpose | Key constraints |
|---|---|---|
| `users` | Accounts | Unique index on `LOWER(email)`, `password_hash` (bcrypt via `password_hash`) |
| `sessions` | Login sessions | `token_hash` UNIQUE (SHA-256 of the cookie token), FK → users (cascade), `expires_at` |
| `products` | One sellable edition: game + platform + region | `slug` UNIQUE, `reference_price_cents > 0`, indexes on platform and region, **GIN trigram index on `name`** |
| `sellers` | Fictional marketplace sellers | `name` UNIQUE, rating 0–5 |
| `offers` | A seller's price for a product | FK product + seller, **UNIQUE (product_id, seller_id)**, `price_cents > 0` |
| `digital_keys` | Stock. One row = one key | `key_code` UNIQUE, `status IN ('available','sold')`, partial index on available keys |
| `orders` | A completed (demo) purchase | FK user, `total_cents ≥ 0`, **UNIQUE (user_id, idempotency_key)** |
| `order_items` | One delivered key | FK order, offer, **`digital_key_id` UNIQUE** (a key can belong to only one order item), snapshot of name, seller and price |
| `homepage_banners` | Banner block content | Optional FK product, `sort_order`, `is_active` |
| `homepage_featured` | Featured block content | PK = product_id, tagline, `sort_order` |

## Rules enforced by the database

- **Money** is stored as integer cents (`INTEGER`), so there are no floating-point rounding errors.
- **A key is never sold twice:** `order_items.digital_key_id` is UNIQUE. The checkout also locks keys with `FOR UPDATE SKIP LOCKED` and only updates rows still marked `available`.
- **No duplicate orders:** UNIQUE `(user_id, idempotency_key)` on `orders`.
- **Order ownership:** `orders.user_id`. Every order query in `OrderService` filters by the signed-in user.
- **History never changes:** `order_items` copies the product name, platform, region, seller and price at purchase time.
- **Price shown on cards** = `MIN(offers.price_cents)` over offers that still have an available key (a `LATERAL` subquery in `ProductSummary::FROM`).
