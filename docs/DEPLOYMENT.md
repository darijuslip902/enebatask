# Deployment

> **Status:** not deployed yet. The development sandbox had no access to Render, Neon or Vercel, so these steps must be done by the repository owner. They take about 15 minutes. After that, put the public URL in the README.

## Recommended: Render (app) + Neon (database) — free tiers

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
- The API never returns SQL errors or stack traces. They go to the Render logs.
