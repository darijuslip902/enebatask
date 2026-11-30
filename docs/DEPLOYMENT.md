# Deployment

## Current production deployment

| | |
|---|---|
| **URL** | https://enebatask-xtob.onrender.com |
| **App** | Render web service (Docker, free plan), built from `main` with the repository `Dockerfile` |
| **Database** | Neon PostgreSQL (free plan), connected through the `DATABASE_URL` environment variable |
| **Deployed** | 30 Nov 2026, by the repository owner |

**Reported by the owner (Render dashboard):** the build and deploy succeeded, the database was seeded, and `/api/health` returned HTTP 200.

**Checked independently by the AI agent** (30 Nov 2026, via HTTP fetch, because the sandbox shell cannot reach Render):

| Check | Result |
|---|---|
| `GET /api/health` | `{"ok":true}` |
| `GET /api/products?q=witcer` (typo search on the production database) | 2 results: The Witcher 3 GOTY, Steam Europe and GOG Global |
| `GET /api/home/banners` | 3 banners with linked products and prices |
| `GET /product/elden-ring-steam-global` (refresh on a nested SPA route) | the app's HTML page, titled "GameVault - Game keys marketplace (demo)" |
| `GET /api/orders` without a session | rejected with a 4xx client error (the protected endpoint is not public) |

**Not checked by the agent in production:** the full purchase flow in a browser. The Playwright test (`e2e/purchase-flow.mjs`) passed against a local server. Run it against production yourself with
`BASE_URL=https://enebatask-xtob.onrender.com node e2e/purchase-flow.mjs`, or click through the flow manually (see "Verify the deployment" below).

### Redeploys are safe for existing data

`docker/start.sh` runs `php bin/setup-db.php` **without** `--fresh` on every start:

- **Migrations:** files already listed in `schema_migrations` are skipped.
- **Seed:** only `INSERT … ON CONFLICT DO UPDATE / DO NOTHING`. It never deletes rows, and it never changes `users`, `sessions`, `orders`, `order_items` or a key's `status`.

The backend test *"re-running setup-db … keeps users, orders and sold keys"* proves this against a real database. Never set `--fresh` in production. It drops the whole schema.

## How it was set up: Render (app) + Neon (database) — free tiers

Use these steps to recreate the deployment from scratch.

The frontend and API ship as **one Docker image** (`Dockerfile`). Benefits:

- one URL to submit;
- the session cookie is first-party, so no CORS or third-party-cookie problems (Safari and Chrome block cross-site cookies);
- client-side routes such as `/product/elden-ring-steam-global` work on refresh, because Apache sends unknown paths to `index.php`, which returns `index.html`.

### 1. Create the database on Neon

1. Sign in at https://neon.tech (free plan) → **New Project** → choose a region close to Frankfurt (e.g. AWS eu-central-1) and PostgreSQL 16 or newer.
2. Open **Connection Details** and copy the connection string. It looks like
   `postgresql://user:password@ep-xxx.eu-central-1.aws.neon.tech/neondb?sslmode=require`
   Use the **direct** (non-pooled) string. Keep `?sslmode=require`.
3. Nothing else is needed. `pg_trgm` is available on Neon, and the app creates the tables and demo data itself on first start.

### 2. Create the web service on Render

1. Sign in at https://render.com with GitHub → **New +** → **Blueprint** → choose `darijuslip902/enebatask`. Render reads `render.yaml`.
   (Alternative: **New + → Web Service** → this repo → Runtime **Docker**, plan **Free**, health check path `/api/health`.)
2. When asked for environment variables, set:

   | Key | Value |
   |---|---|
   | `DATABASE_URL` | the Neon connection string from step 1 |
   | `COOKIE_SECURE` | `true` (already in `render.yaml`) |
   | `COOKIE_SAMESITE` | `Lax` (already in `render.yaml`) |

3. Deploy. The build takes a few minutes: Node builds the React app, then the PHP + Apache image is built. In the logs you should see `Seed complete: 32 products, 5 sellers, 127 offers …`.
4. Open `https://<your-service>.onrender.com/api/health`. It should return `{"ok":true}`. Then open the site.

### 3. Verify the deployment

- Homepage shows the banner and three product blocks.
- Search `witcer` → The Witcher 3.
- Product page → pick an offer → Add to cart → Checkout → Register → **Complete Demo Purchase** → key shown → `/orders` shows the key.
- Refresh on `/orders` and `/product/...` works.

Notes about the free tier: a Render free service sleeps after about 15 minutes without traffic, so the first request then takes up to about a minute. Neon free databases also suspend when idle. The start script retries the database 5 times.

## Optional: frontend on Vercel, API on Render

If you also want a Vercel URL:

1. Deploy the backend to Render as above.
2. In `frontend/vercel.json`, replace `YOUR-RENDER-SERVICE` with your Render service name and commit.
3. On https://vercel.com → **Add New Project** → import the repo → **Root Directory: `frontend`**. Build command and output directory come from `vercel.json` (`npm run build`, `dist`).
4. Vercel **proxies** `/api/*` to Render (a rewrite), so the browser still talks to a single domain and the cookie stays first-party. No CORS settings are needed.

(A true cross-domain setup, with the browser calling Render directly, would need `API_BASE_URL` at build time, `CORS_ORIGINS=https://your.vercel.app`, `COOKIE_SAMESITE=None` and `COOKIE_SECURE=true`. It is not recommended, because browsers increasingly block third-party cookies.)

## Run the production image locally

```bash
docker compose up --build     # app on http://localhost:8080, Postgres in a container
```

## Security checklist for production

- `DATABASE_URL` is set only in the Render dashboard. `.env` files are git-ignored.
- `COOKIE_SECURE=true` (HTTPS only).
- PHP runs with `php.ini-production` (errors are logged, not displayed).
- Every response sends `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY` and `Referrer-Policy: strict-origin-when-cross-origin`.
- In the Render dashboard, check that `COOKIE_SECURE=true` is set. Blueprint deploys set it automatically; a manually created web service needs it added by hand.
- The API never returns SQL errors or stack traces. They go to the Render logs.
