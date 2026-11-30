# Architecture

## Overview

```
┌──────────────────────────── one Docker container (Render) ───────────────────────────┐
│                                                                                       │
│  Apache                                                                               │
│   ├─ /assets/*.js, *.css, favicon  → served directly from backend/public              │
│   ├─ /api/*                        → backend/public/index.php → App → Router          │
│   └─ any other path (/store, …)    → index.php returns index.html (SPA fallback)      │
│                                                                                       │
└───────────────────────────────────────────────┬───────────────────────────────────────┘
                                                │ PDO (prepared statements, TLS)
                                                ▼
                                    PostgreSQL (Neon) + pg_trgm
```

### Request flow (example: `GET /api/products?q=witcer&platform=Steam`)

1. `backend/public/index.php` builds a `Request` from PHP globals.
2. `App::handle()` (`backend/src/App.php`) rejects non-JSON POSTs (CSRF), then asks the `Router` for a match.
3. The `Router` (`backend/src/Router.php`) turns `/api/products/{slug}`-style patterns into regexes and calls the controller method.
4. `ProductController::index()` passes the query string to `ProductService::list()`.
5. The service builds one SQL query with bound parameters and returns arrays.
6. The controller wraps the result in `Response::json()`. `index.php` sends it.
7. If an `HttpException` is thrown anywhere, it becomes `{ "error": "..." }` with its status code. Any other exception is logged and returned as a generic 500, so SQL and stack traces never reach the browser.

## Backend layers

| Layer | Files | Responsibility |
|---|---|---|
| Entry | `public/index.php`, `public/.htaccess`, `public/router.php` | Static vs API vs SPA fallback, CORS (split deploy only) |
| App | `src/App.php` | Builds services, registers routes, converts errors to JSON |
| HTTP helpers | `src/Http.php`, `src/Router.php` | `Request`, `Response`, `HttpException`, `Config` |
| Controllers | `src/Controllers/*` | Read input, call a service, return JSON. No SQL |
| Services | `src/Services/*` | All business rules and SQL |
| Database | `src/Database.php` | PDO from `DATABASE_URL` (exceptions on, real prepared statements) |

Dependencies are created in `App::__construct()` and passed through constructors. This is plain dependency injection without a container.

### Homepage blocks: independent services

| Block | Endpoint | Service | Data source |
|---|---|---|---|
| Banner carousel | `GET /api/home/banners` | `BannerService` | `homepage_banners` table (+ linked product price) |
| Deals | `GET /api/home/deals` | `DealsService` | Products whose cheapest in-stock offer is ≥ 40 % below the reference price |
| Best sellers | `GET /api/home/bestsellers` | `BestsellerService` | Keys sold (`order_items`), then the `popularity` score |
| Featured | `GET /api/home/featured` | `FeaturedProductsService` | `homepage_featured` table (curated list + tagline) |

`HomePage.tsx` renders each block as its own component with its own `useApi()` call. Each block has its own loading skeleton, error message and retry button. If one block fails, the others still appear.

**Why not separate microservices?** The brief says each block gets content from "its own backend service". Separate classes and endpoints meet that requirement and keep the boundaries clear. Separate deployments would add networking, configuration and cost without helping this project. Any of these services could be moved into its own deployment later, because the frontend already talks to each block through its own URL.

### Search

`ProductService::list()` builds the `WHERE` clause:

```sql
(p.name ILIKE '%witcer%' OR word_similarity('witcer', p.name) >= 0.35)
```

- `ILIKE` gives case-insensitive exact and partial matches.
- `word_similarity` (from the `pg_trgm` extension) compares the trigrams (3-letter pieces) of the search term with the best-matching part of the name. This catches typos.
- Results are ordered by a relevance score: exact name (3) > name starts with the term (2) > contains it (1) > fuzzy only (0), plus the similarity value.
- A GIN trigram index (`products_name_trgm_idx`) supports both operators.

### Checkout (the most important workflow)

`CheckoutService::checkout()` runs inside one transaction:

1. **Idempotency.** If an order with this user and `idempotency_key` already exists, return it. A double click never creates two orders. The unique constraint on `(user_id, idempotency_key)` also covers the race where two identical requests arrive at the same moment.
2. For each cart line, read the offer's **current price from the database**.
3. Lock N available keys: `SELECT … FOR UPDATE SKIP LOCKED LIMIT N`. If fewer than N rows come back, return 409 `out_of_stock`.
4. Compare the server total with `expected_total_cents` (what the buyer saw). If they differ, return 409 `price_changed` with the real total.
5. Insert the order and one `order_items` row per key, and mark each key `sold`.
6. `COMMIT`. Any exception leads to `ROLLBACK`, so nothing is saved halfway.

This was verified with 8 parallel buyers racing for one remaining key: exactly one got 201, seven got 409, and one key was sold.

### Authentication

- `POST /api/auth/register|login` creates a session. The token is `bin2hex(random_bytes(32))`.
- The browser gets the token in an **HttpOnly** cookie (`gv_session`, `SameSite=Lax`, `Secure` in production). JavaScript cannot read it.
- The database stores only `sha256(token)`. Sessions expire after 7 days. Logout deletes the row.
- `AuthService::requireUser()` is called at the top of every protected endpoint. Without a valid session it returns 401.
- **CSRF:** the cookie is `SameSite=Lax`, and every POST must be `Content-Type: application/json`. Another site cannot send JSON cross-origin without a CORS preflight, and the API does not allow one.

## Frontend

| Part | Files |
|---|---|
| Entry & providers | `src/main.tsx` (Toast → Auth → Cart → App) |
| Routes | `src/App.tsx` (route table), `src/router.tsx` (pushState router, `Link`, `useSearchParams`) |
| API layer | `src/services/api.ts` (one function per endpoint, `ApiError`) |
| State | `context/AuthContext.tsx` (who is signed in, via `/api/auth/me`), `context/CartContext.tsx` (cart lines + localStorage) |
| Pages | `pages/HomePage`, `CatalogPage` (store + search), `ProductPage`, `CartPage`, `CheckoutPage`, `OrderPages` (confirmation + history), `AuthPages`, `NotFoundPage` |
| Reusable UI | `components/Header`, `SearchBar`, `ProductCard`, `GameImage`, `RequireAuth`, `Pagination`, `StateViews`, `CopyButton`, `PlatformIcon` |
| Styling | `styles/global.css` (CSS variables for the Eneba palette, responsive breakpoints at 1080, 860 and 520 px) |

Routes: `/`, `/store`, `/search`, `/product/:slug`, `/cart`, `/login`, `/register`, `/checkout`*, `/order/:id`*, `/orders`* (* requires sign-in).

`RequireAuth` redirects visitors to `/login?redirect=…`. This only improves the user experience. The real protection is the server's 401 and 404 responses.

## Build

`frontend/build.mjs` uses esbuild to bundle `src/main.tsx` into hashed JS and CSS files and writes `index.html`. In Docker, the output goes to `backend/public`, where Apache serves it.
