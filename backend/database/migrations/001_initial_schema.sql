-- GameVault initial schema.
-- Money is always stored as integer cents (e.g. 2149 = €21.49) to avoid rounding errors.

CREATE EXTENSION IF NOT EXISTS pg_trgm;

CREATE TABLE users (
    id            SERIAL PRIMARY KEY,
    name          VARCHAR(80)  NOT NULL,
    email         VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMPTZ  NOT NULL DEFAULT now()
);
-- Emails are unique regardless of letter case.
CREATE UNIQUE INDEX users_email_unique ON users (LOWER(email));

-- Login sessions. The browser keeps a random token in an HttpOnly cookie;
-- we only store a SHA-256 hash of it, so a database leak does not leak sessions.
CREATE TABLE sessions (
    id          SERIAL PRIMARY KEY,
    user_id     INTEGER     NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash  CHAR(64)    NOT NULL UNIQUE,
    expires_at  TIMESTAMPTZ NOT NULL,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX sessions_user_idx ON sessions (user_id);

-- One product = one sellable edition of a game (platform + region),
-- the same way Eneba lists "Cyberpunk 2077 Steam Key GLOBAL".
CREATE TABLE products (
    id                  SERIAL PRIMARY KEY,
    slug                VARCHAR(120) NOT NULL UNIQUE,
    name                VARCHAR(160) NOT NULL,
    description         TEXT         NOT NULL,
    cover_url           TEXT,
    hero_url            TEXT,
    platform            VARCHAR(40)  NOT NULL,
    region              VARCHAR(40)  NOT NULL,
    genre               VARCHAR(40)  NOT NULL,
    developer           VARCHAR(80)  NOT NULL,
    release_year        SMALLINT     NOT NULL,
    reference_price_cents INTEGER    NOT NULL CHECK (reference_price_cents > 0), -- "official" price, used for discount %
    popularity          INTEGER      NOT NULL DEFAULT 0,
    created_at          TIMESTAMPTZ  NOT NULL DEFAULT now()
);
CREATE INDEX products_platform_idx ON products (platform);
CREATE INDEX products_region_idx   ON products (region);
-- Trigram index makes fuzzy search (similarity / ILIKE) fast.
CREATE INDEX products_name_trgm_idx ON products USING GIN (name gin_trgm_ops);

CREATE TABLE sellers (
    id         SERIAL PRIMARY KEY,
    name       VARCHAR(80)  NOT NULL UNIQUE,
    rating     NUMERIC(3,1) NOT NULL CHECK (rating BETWEEN 0 AND 5),
    country    VARCHAR(40)  NOT NULL,
    created_at TIMESTAMPTZ  NOT NULL DEFAULT now()
);

-- An offer = one seller selling one product at one price.
CREATE TABLE offers (
    id          SERIAL PRIMARY KEY,
    product_id  INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    seller_id   INTEGER NOT NULL REFERENCES sellers(id)  ON DELETE CASCADE,
    price_cents INTEGER NOT NULL CHECK (price_cents > 0),
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    UNIQUE (product_id, seller_id)
);
CREATE INDEX offers_product_idx ON offers (product_id);

CREATE TABLE orders (
    id              SERIAL PRIMARY KEY,
    user_id         INTEGER     NOT NULL REFERENCES users(id),
    total_cents     INTEGER     NOT NULL CHECK (total_cents >= 0),
    status          VARCHAR(20) NOT NULL DEFAULT 'paid' CHECK (status IN ('paid')),
    idempotency_key VARCHAR(64) NOT NULL,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT now(),
    -- The same checkout request sent twice (double click, retry) creates only one order.
    UNIQUE (user_id, idempotency_key)
);
CREATE INDEX orders_user_idx ON orders (user_id);

-- Stock: every available key is one unit of stock for its offer.
CREATE TABLE digital_keys (
    id         SERIAL PRIMARY KEY,
    offer_id   INTEGER     NOT NULL REFERENCES offers(id) ON DELETE CASCADE,
    key_code   VARCHAR(64) NOT NULL UNIQUE,
    status     VARCHAR(20) NOT NULL DEFAULT 'available' CHECK (status IN ('available', 'sold')),
    sold_at    TIMESTAMPTZ
);
CREATE INDEX digital_keys_available_idx ON digital_keys (offer_id) WHERE status = 'available';

-- One order item = one delivered key. Name/seller/price are copied at purchase
-- time so the order history never changes if the catalog changes later.
CREATE TABLE order_items (
    id             SERIAL PRIMARY KEY,
    order_id       INTEGER      NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    offer_id       INTEGER      NOT NULL REFERENCES offers(id),
    digital_key_id INTEGER      NOT NULL UNIQUE REFERENCES digital_keys(id), -- a key can be sold only once
    product_name   VARCHAR(160) NOT NULL,
    product_slug   VARCHAR(120) NOT NULL,
    platform       VARCHAR(40)  NOT NULL,
    region         VARCHAR(40)  NOT NULL,
    seller_name    VARCHAR(80)  NOT NULL,
    price_cents    INTEGER      NOT NULL CHECK (price_cents > 0)
);
CREATE INDEX order_items_order_idx ON order_items (order_id);

-- Homepage content blocks. Each block has its own source of data.
CREATE TABLE homepage_banners (
    id         SERIAL PRIMARY KEY,
    title      VARCHAR(120) NOT NULL,
    subtitle   VARCHAR(255) NOT NULL,
    cta_label  VARCHAR(40)  NOT NULL,
    product_id INTEGER      REFERENCES products(id) ON DELETE SET NULL,
    image_url  TEXT,
    sort_order INTEGER      NOT NULL DEFAULT 0,
    is_active  BOOLEAN      NOT NULL DEFAULT TRUE,
    UNIQUE (title)
);

CREATE TABLE homepage_featured (
    product_id INTEGER PRIMARY KEY REFERENCES products(id) ON DELETE CASCADE,
    tagline    VARCHAR(120) NOT NULL,
    sort_order INTEGER NOT NULL DEFAULT 0
);
