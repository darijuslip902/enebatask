# GameVault — Eneba-inspired game key marketplace

> **Unofficial demo for the Eneba Internship Assignment 2027.** Not affiliated with Eneba.
> All sellers, prices and activation keys are fictional. No real payments are made.

GameVault is a digital game key marketplace modelled on [eneba.com](https://www.eneba.com):
browse a catalog, compare offers from several sellers, buy with a simulated payment and
receive a demo activation key.

| | |
|---|---|
| **Live demo** | **https://enebatask-xtob.onrender.com** (Render free tier: the first request after ~15 min idle can take up to a minute while the service wakes up) |
| **Repository** | https://github.com/darijuslip902/enebatask |
| **Stack** | React 19 + TypeScript · PHP 8.3 (no framework) · PostgreSQL 16 (`pg_trgm`) |

![Homepage](docs/screenshots/01-homepage.png)

> The screenshots were taken in a sandbox that could not reach Steam's image CDN, so the
> artwork tiles are empty or show generated covers. In a normal browser the artwork loads.

## Features

| Assignment part | What is implemented |
|---|---|
| **Store** | Catalog of 32 products with filters for platform, region, genre, price range and "in stock", 5 sort orders, pagination. Filters combine with AND and are stored in the URL (`/store?platform=Steam&region=Europe&sort=price_asc`), so pages survive refresh and can be shared. Card prices are the **cheapest in-stock offer**, calculated in SQL. |
| **Homepage** | Four blocks — banner carousel, deals, best sellers and featured games. Each block has **its own backend service and endpoint** (`/api/home/banners`, `/deals`, `/bestsellers`, `/featured`) and loads and fails independently. React contains no product or promo content. |
| **Search** | Header search on every page with live suggestions and a `/search` results page. Search is case-insensitive, matches partial names and tolerates typos (`witcer` → The Witcher 3, `cyberpnk` → Cyberpunk 2077), using PostgreSQL `pg_trgm`. Exact and partial matches rank above fuzzy ones. |
| **Product page** | Artwork, platform, region, genre, developer, release year, description, other editions, and a list of **seller offers** (name, rating, country, stock, price). The buyer chooses an offer, and the buy box follows that choice. |
| **Checkout** | Cart (React Context + localStorage) that keeps the chosen seller offer. Protected checkout with a **simulated payment** ("Complete Demo Purchase", no card fields). The backend re-checks prices and stock, locks unused keys, creates the order in **one transaction** and delivers a demo key. Duplicate requests are made safe with an idempotency key. |
| **Authentication** | Registration, login and logout. Passwords are stored with `password_hash`. Sessions use an **HttpOnly cookie** whose token is stored only as a SHA-256 hash. Checkout and order history are protected **on the server** (401/404), not only in the UI. |
| **Eneba styling** | Purple header (`#4618AC`, Eneba's theme colour), deep purple surfaces, yellow primary buttons, discount badges, platform icons, seller offer cards, skeleton loaders, empty and error states, toasts, and a responsive mobile layout. |

More screenshots are in [`docs/screenshots/`](docs/screenshots).

## Architecture in one picture

```
Browser (React SPA)
   │  fetch('/api/...')  + HttpOnly session cookie
   ▼
Apache ── static files (index.html, JS, CSS)
   │
   └─ /api/* → backend/public/index.php → Router → Controller → Service → PDO → PostgreSQL
```

The frontend and the API run on **one domain** (one Docker container), so there is no CORS
and the session cookie is first-party. Details: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) ·
database: [docs/DATABASE.md](docs/DATABASE.md).

```
backend/
  public/index.php          entry point (API + SPA fallback), .htaccess, router.php (dev server)
  src/App.php               all API routes + JSON error handling
  src/Controllers/          thin HTTP layer
  src/Services/             business logic (search, checkout, homepage blocks, auth, orders)
  database/migrations/      SQL schema
  database/seeds/           demo catalog
  bin/setup-db.php          migrations + repeatable seed
  tests/run.php             23 API + database integration tests
frontend/
  src/pages/                one file per screen
  src/components/           header, search bar, product card, ...
  src/context/              AuthContext, CartContext, ToastContext
  src/services/api.ts       every backend call
  src/router.tsx            small client-side router
  build.mjs                 esbuild production build
e2e/purchase-flow.mjs       Playwright end-to-end test of the full purchase
Dockerfile, render.yaml     deployment
```

## Running locally

Requirements: PHP 8.3+ with `pdo_pgsql`, PostgreSQL 14+ (with the `pg_trgm` extension, which ships with PostgreSQL), Node.js 20+.

```bash
# 1. Database
createuser -s gamevault --pwprompt        # password: gamevault (or use your own)
createdb -O gamevault gamevault
export DATABASE_URL=postgresql://gamevault:gamevault@127.0.0.1:5432/gamevault
php backend/bin/setup-db.php              # migrations + demo data (safe to re-run)
#   php backend/bin/setup-db.php --fresh  # wipe and start over

# 2. Frontend (builds into backend/public and rebuilds on change)
cd frontend && npm install && npm run dev

# 3. API + site (second terminal)
cd backend && php -S localhost:8000 -t public public/router.php
```

Open http://localhost:8000. To use Docker instead, run `docker compose up --build` and open http://localhost:8080.

Environment variables (see [`.env.example`](.env.example)): `DATABASE_URL`, `COOKIE_SECURE`, `COOKIE_SAMESITE`, `CORS_ORIGINS` (the last one only for a split deploy).

## Tests

```bash
# Backend: 23 integration tests against a separate test database
createdb -O gamevault gamevault_test
TEST_DATABASE_URL=postgresql://gamevault:gamevault@127.0.0.1:5432/gamevault_test php backend/tests/run.php

# Frontend type check and production build
cd frontend && npm run typecheck && npm run build

# End-to-end browser test (app must be running on :8000)
npm install --no-save playwright && npx playwright install chromium
BASE_URL=http://localhost:8000 node e2e/purchase-flow.mjs
```

The backend tests cover the 15 critical scenarios from the brief: register, login, invalid
login, filtering, sorting, partial search, typo search, product details, multiple offers,
unauthenticated checkout, order creation, key allocated exactly once, unavailable stock,
order ownership, and independent homepage services. They also cover rollback of a failed
multi-item checkout, tampered totals, CSRF, pagination, and **redeploy safety** (re-running the
startup database command keeps all users, orders and sold keys). Results are recorded in
[docs/AI_DEVELOPMENT_LOG.md](docs/AI_DEVELOPMENT_LOG.md).

## Deployment

The app is deployed on **Render** (one Docker web service: frontend and API together) with **Neon** PostgreSQL:
https://enebatask-xtob.onrender.com. On every container start, new migrations are applied and the demo
catalog is upserted. Users, orders and sold keys are never deleted.
Step-by-step instructions, including an optional Vercel + Render split, are in [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

## Design decisions and shortcuts

- **One PHP app with modular services instead of microservices.** Each homepage block has its own service class and endpoint, which shows the "independent source" idea without running four separate servers.
- **No PHP framework or Composer packages.** The router is about 35 lines (`backend/src/Router.php`). Everything the app does is visible in `backend/src`, which makes it easy to explain.
- **esbuild instead of Vite, and a small custom router instead of React Router.** The development environment had no npm registry access, so the app uses only packages that were already available. The router is about 70 lines (`frontend/src/router.tsx`).
- **Plain CSS with variables instead of Tailwind**, for the same reason. It lives in one file: `frontend/src/styles/global.css`.
- **Money is stored as integer cents.** Each product is one edition (game + platform + region), as on Eneba.
- **Stock = rows in `digital_keys`.** Buying a key is an UPDATE from `available` to `sold` inside a transaction, using `SELECT … FOR UPDATE SKIP LOCKED`.
- **Payment is simulated.** No card data is ever collected.

## Known limitations

- Artwork is hot-linked from Steam's public CDN by app id. If an image fails to load, the app falls back from the hero image to the header image and then to a generated cover.
- The development sandbox could not install npm packages, so `npm run typecheck` never ran there with the real `@types/react`. A type check with temporary React shims reports 0 errors. Run `cd frontend && npm install && npm run typecheck` once to confirm.
- The Docker image was never built inside the sandbox (no Docker daemon). It is built by Render, where the deployment succeeds.
- The Playwright E2E test ran against a local server, not against production. The sandbox could not reach the Render host from a browser.
- No rate limiting on login (out of scope; listed in the interview guide as a next step).
- Not included (outside the scope of the brief): wishlist, reviews, seller dashboards, email delivery, password reset, real payment provider.

## AI-assisted development

This project was built with Claude, as an AI coding agent, which Eneba encourages. The agent wrote the code, ran the tests and the browser checks, and wrote the documentation. The applicant reviews the result and must be able to explain it; docs/INTERVIEW_GUIDE_LT.md exists for that purpose.
- Development log and decisions: [docs/AI_DEVELOPMENT_LOG.md](docs/AI_DEVELOPMENT_LOG.md)
- Full conversation transcript: [docs/AI_CONVERSATION_LOG.md](docs/AI_CONVERSATION_LOG.md)
- Interview preparation guide (Lithuanian): [docs/INTERVIEW_GUIDE_LT.md](docs/INTERVIEW_GUIDE_LT.md)
