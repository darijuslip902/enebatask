# AI development log

This is a summary of how the project was built with an AI agent (Claude, running as an
autonomous coding agent in a cloud sandbox). **It is not the full transcript.** The full
transcript is described in [AI_CONVERSATION_LOG.md](AI_CONVERSATION_LOG.md).

## How AI was used

- The applicant gave the agent the official assignment PDF and a detailed specification prompt: stack preferences, required features, test list, documentation list and an "implement autonomously" instruction.
- The agent inspected the environment, made the architecture decisions below, wrote all the code and documentation, ran the tests and a browser end-to-end test, fixed the problems it found, and committed and pushed to GitHub.
- The applicant's job: review the code, deploy it (see DEPLOYMENT.md), and be able to explain it (see INTERVIEW_GUIDE_LT.md).

## Environment constraints found at the start, and the decisions they caused

| Finding | Decision |
|---|---|
| npm registry and Packagist were **blocked** (sandbox network policy) | Could not install Vite, Slim, Tailwind, React Router or lucide-react. Used what was already installed: React 19, TypeScript, esbuild, react-icons (includes the Lucide icon set as `react-icons/lu`). Wrote a small router (`router.tsx`) and a small PHP router (`Router.php`). Wrote plain CSS. |
| No `@types/react` available | Ran `tsc` with temporary React type shims kept outside the repo. Only shim-related errors remained (icon module exports, implicit `any` on JSX event handlers). `npm run typecheck` must be run after a normal `npm install`. |
| PostgreSQL 16 with `pg_trgm` installed locally | Used real PostgreSQL for development and tests, so fuzzy search was really tested. |
| Docker CLI present, no daemon | Dockerfile written but **not built** in the sandbox. |
| No access to Render, Neon or Vercel | Deployment prepared (Dockerfile, render.yaml, vercel.json, DEPLOYMENT.md) but **not performed**. |
| Steam CDN blocked in the sandbox | Artwork URLs could not be checked. Added a 3-step image fallback (hero → header image → generated gradient cover). |
| GitHub push was first denied (repo not attached to the session) | The repo was attached to the session with push access, after which pushes to `main` worked. |

## Main design decisions

1. **One deployable app** (React build served by the PHP/Apache container). There is one URL, first-party cookies and no CORS. The optional Vercel setup uses a rewrite proxy, so the cookie stays first-party.
2. **Homepage = four service classes + four endpoints**, not four deployments. This keeps independence without adding infrastructure.
3. **Product = edition** (game + platform + region), with offers from several sellers. Card price = cheapest in-stock offer, computed in SQL.
4. **Stock = `digital_keys` rows.** Checkout = one transaction with `FOR UPDATE SKIP LOCKED`, server-side prices, an idempotency key and a `price_changed` check.
5. **Auth = DB-backed sessions in an HttpOnly cookie**, with the token hashed in the database. CSRF is handled with SameSite=Lax plus a JSON-only rule for POSTs.
6. **Search = `ILIKE` OR `word_similarity() ≥ 0.35`**, ranked exact > prefix > contains > fuzzy.

## Progress timeline (30 Nov 2026)

1. Read the assignment PDF and checked the tools: PHP 8.3, PostgreSQL 16, Node 22, esbuild, React 19, Playwright + Chromium.
2. Backend: schema, seed, services, controllers, router. Smoke-tested with curl.
3. Backend test suite (`backend/tests/run.php`): **22/22 passed** on the first full run.
4. Pushed commit `Backend: PostgreSQL schema, seed data and PHP REST API` to `main`.
5. Frontend: all pages, contexts and CSS. The esbuild production build succeeded (JS about 265 KB minified, CSS about 26 KB).
6. Playwright E2E (`e2e/purchase-flow.mjs`): **11/11 steps passed**. These cover homepage → typo search → product → choose second offer → cart refresh → login redirect → register → checkout → key → order history → logout protection → URL filters after refresh → 404 → mobile.
7. Reviewed the screenshots and fixed what they showed:
   - the header search kept old text after leaving `/search` (fixed);
   - all deals showed the same −58% (seed prices now vary per product);
   - an image fallback chain was added.
   After the fixes, the 22 backend tests and the 11 E2E steps passed again.
8. Committed the frontend. Removed `node_modules` symlinks that had been staged by mistake before pushing.
9. Concurrency check against an 8-worker PHP server:
   - 8 parallel buyers for an offer with 1 key → **1 × 201, 7 × 409, 1 key sold, 1 order item**;
   - 5 parallel identical requests (same idempotency key) → **1 order, 1 item**, responses 201 + 4 × 200.
10. Added deployment files and documentation, including the Lithuanian interview guide.

## Test results (exact, from the sandbox)

```
Backend (php backend/tests/run.php): 22/22 tests passed
E2E (node e2e/purchase-flow.mjs):     11/11 steps passed, no browser console errors
Frontend build (node build.mjs):      success
Type check:                            passed with temporary React shims (see above)
PHP lint (php -l on every file):       no syntax errors
```

---

## Session part 2: final submission review (30 Nov 2026)

The owner deployed the app (Render + Neon) and asked for a final review. They also asked that the design not be changed.

**Production checks by the agent** (via HTTP fetch; the sandbox shell cannot reach Render):
- `/api/health` → `{"ok":true}`
- `/api/products?q=witcer` → 2 Witcher results
- `/api/home/banners` → 3 banners
- `/product/elden-ring-steam-global` → app HTML (SPA fallback works)
- `/api/orders` without a session → 4xx

**Bugs and hardening found in the review, and fixed:**

| Finding | Fix |
|---|---|
| **Real bug:** with TypeScript 6, `npm run typecheck` fails with `TS2882: Cannot find module … for side-effect import of './styles/global.css'`. The earlier shimmed check hid it, because the shim declared `*.css`. | Added `frontend/src/env.d.ts` (`declare module '*.css'`). The check without the CSS shim now reports 0 errors. |
| Two registrations with the same email at the same instant would hit the unique index and return a generic 500. | `AuthService::register` catches SQLSTATE 23505 and returns 409. |
| Login for an unknown email skipped `password_verify`, so response time could reveal whether an email exists. | A dummy bcrypt hash is verified for unknown emails (same message, similar timing). |
| No security headers. | `index.php` sends `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY` and `Referrer-Policy`. Checked locally with `curl -I`. |
| Redeploy safety was never tested. | New backend test: re-runs `setup-db.php` exactly as `docker/start.sh` does and asserts that users, orders, order items, sold keys and the key count are unchanged and that no migration re-runs. |

**Secrets scan:** searched the whole git history for `.env` files, keys, tokens, and Neon/Render URLs with credentials. Only placeholders (`user:password@ep-xxx…`, `YOUR-RENDER-SERVICE`) and the local demo DB password `gamevault` were found.

**Final verification results (sandbox, exact):**

```
Backend tests (php backend/tests/run.php):   23/23 passed
E2E (node e2e/purchase-flow.mjs, local):     11/11 steps passed, no console errors
Frontend production build:                   success
TypeScript (tsc 6.0.3 with React type shims): 0 errors apart from shim artefacts*
PHP lint (all files):                        no syntax errors
Security headers (curl -I localhost):        present
```

\* Shim artefacts are the missing react-icons exports and implicit `any` on JSX event handlers. They appear only because the real `@types/react` could not be installed (npm blocked). Run `npm run typecheck` after `npm install` for the definitive result.

**Blocked by the environment (not verified by the agent):** a real `npm install` / `npm run typecheck`, `docker build`, and a browser E2E run against production.
