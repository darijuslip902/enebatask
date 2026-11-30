# Eneba Intern Assignment 2027: compliance checklist

Status meanings:
- ✅ **verified**: checked by an automated test or a direct check, as noted.
- 🟡 **partly verified**: works, but one part could not be checked from the development sandbox.
- ⬜ **owner action**: must be done by the applicant.

## Functional requirements (from the assignment PDF)

| Requirement | Where | Evidence | Status |
|---|---|---|---|
| **Store:** browse every product | `/store`, `ProductService::list` | E2E step 10; pagination test (32 products, 4 pages) | ✅ |
| Filter by platform | `?platform=` (multi-value) | Backend test 4; E2E step 10 | ✅ |
| Filter by region | `?region=` | Backend test 4; E2E step 10 | ✅ |
| Filter by price | `?min_price=&max_price=` | Backend test 4 | ✅ |
| Change the order | `?sort=popularity|price_asc|price_desc|newest|name|relevance` | Backend test 5 | ✅ |
| Search by name in the store | `?q=` + name field in the filter sidebar | Backend "search + filters + sort work together" | ✅ |
| **Homepage** assembled from several blocks (banner, best sellers, deals) | `HomePage.tsx`: banners, deals, best sellers, featured | E2E step 1 | ✅ |
| Each block has its own backend service/DB source; nothing hardcoded in the frontend | `BannerService`, `BestsellerService`, `DealsService`, `FeaturedProductsService`; 4 endpoints | Backend test 15 (a DB change appears in the API output; best sellers follow real sales) | ✅ |
| **Search** from anywhere in the app | `SearchBar` in the header on every page, `/search` page | E2E step 2 | ✅ |
| Copes with typos and partial names | `pg_trgm` `word_similarity` + `ILIKE`, ranked | Backend tests 6, 7 and "exact before fuzzy"; production `q=witcer` returned The Witcher 3 | ✅ |
| **Product page** with details | `/product/:slug` | Backend test 8; E2E step 3 | ✅ |
| Offers from several sellers to compare and choose | Offer list (radio rows) + buy box | Backend test 9; E2E step 4 (picks the 2nd offer, which the cart remembers) | ✅ |
| **Checkout:** cart | `CartContext` (localStorage) | E2E step 5 (survives refresh, keeps the seller) | ✅ |
| Pay (simulated, no real money) | "Complete Demo Purchase", no card fields | E2E step 7 | ✅ |
| Receive the digital key | Order confirmation + order history, copy button | E2E steps 7 and 8; backend tests 11 and 12 | ✅ |
| **Authentication:** create account and sign in | `/register`, `/login`, logout | Backend tests 1–3 and logout; E2E steps 6 and 9 | ✅ |
| Checkout and order history only for signed-in users (server-side) | `AuthService::requireUser` | Backend tests 10 and 14; production `/api/orders` without a session → 4xx | ✅ |
| **Eneba styling:** colours, typography, spacing, components | `styles/global.css` (`#4618AC` header, yellow CTAs) | Screenshots in `docs/screenshots/`; owner approved the design | ✅ |

## Technical requirements

| Requirement | Evidence | Status |
|---|---|---|
| React frontend, TypeScript | `frontend/src/*.tsx`, `strict` tsconfig | ✅ |
| TypeScript compiles | 0 errors with React type shims. The real `npm run typecheck` could not run in the sandbox (npm blocked) | 🟡 run `cd frontend && npm install && npm run typecheck` once |
| Backend in PHP, REST | PHP 8.3, `backend/src/App.php` route table | ✅ |
| Database | PostgreSQL 16 locally, Neon in production; schema in `docs/DATABASE.md` | ✅ |
| Architecture, data model and scope justified | `docs/ARCHITECTURE.md`, README "Design decisions" | ✅ |

## Quality and safety (beyond the brief)

| Item | Evidence | Status |
|---|---|---|
| Prices recalculated on the server; tampered totals rejected | Backend "checkout ignores frontend prices" | ✅ |
| A key is sold exactly once; concurrent buyers | Backend 11 + 12; manual race: 8 buyers / 1 key → 1×201, 7×409 | ✅ |
| Duplicate checkout requests | Idempotency test; manual: 5 parallel requests → 1 order | ✅ |
| Failed checkout rolls back completely | Backend test 13 | ✅ |
| Other users' orders cannot be read | Backend test 14 (404 for the intruder) | ✅ |
| Redeploy keeps users, orders and sold keys | Backend "re-running setup-db …" test | ✅ |
| Passwords hashed, HttpOnly session cookie, CSRF protection | Code + backend CSRF test | ✅ |
| `COOKIE_SECURE=true` in production | Set by `render.yaml`; the agent could not see the Render dashboard | 🟡 check in Render → Environment |
| Security headers | `curl -I` locally | ✅ locally |
| No secrets in git history | History scan (placeholders only) | ✅ |
| Full purchase flow in production | E2E passed **locally**. Not run against production from the sandbox | 🟡 click through once on the live site |

## Deliverables ("no evaluation without the following")

| Deliverable | Status |
|---|---|
| GitHub link: https://github.com/darijuslip902/enebatask | ✅ pushed to `main` |
| Public URL on a free tier: https://enebatask-xtob.onrender.com | ✅ live (health, search, banners and SPA route checked) |
| Full agent chat history (prompts and responses), as an md file or a link | ⬜ **owner action**: follow `docs/AI_CONVERSATION_LOG.md` (public session link and/or `claude --teleport` + `/export`) |
| Able to explain the code | ⬜ **owner action**: study `docs/INTERVIEW_GUIDE_LT.md` |

## Before you send the email

1. Open https://enebatask-xtob.onrender.com and complete one purchase: search → product → choose offer → cart → register → Complete Demo Purchase → key → My orders.
2. In Render → Environment, confirm `COOKIE_SECURE` = `true`.
3. Run `cd frontend && npm install && npm run typecheck` (expect no errors).
4. Add the conversation history (see `docs/AI_CONVERSATION_LOG.md`), commit and push.
5. Reply to the registration email with the GitHub link, the live URL and the conversation link/file.
