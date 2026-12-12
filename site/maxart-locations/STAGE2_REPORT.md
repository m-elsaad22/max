# Stage 2 report — maxart-locations

**Date:** 2026-12-12  
**Delivery:** ZIP only (you upload). **No live install. No pages created.**

## Approval conditions honored

1. **No custom tables.** Countries/cities use hierarchical taxonomy `maxart_location` (country parent=0, city parent=country term_id). Written justification is in `includes/class-taxonomy.php` and below. KAYAN `cities` is never registered/modified.
2. **kayan-i18n `/en/` bridge:** code + hooks documented in `plugins/maxart-locations/docs/KAYAN_I18N_BRIDGE.md` and `includes/class-kayan-i18n-bridge.php`. Constant `MAXART_LOCATIONS_ENABLE_EN_REWRITE_FIX = false`. **Not executed.** Baseline proof: `en-baseline-before-stage2.json`.
3. **EN gate:** services without `maxart_name_en` are marked blocked in Services UI and excluded from English preview rows.
4. **Dibba:** not seeded.
5. **Install:** ZIP at `dist/maxart-locations-0.2.0.zip`.
6. **Backup:** still waiting for your confirmation after you take it — do not activate on production until then.

## Why taxonomy instead of custom tables

WordPress term hierarchy already stores country→city via `parent`, supports term meta for AR/EN/ISO/status, avoids a parallel schema, and with `public=false` + `rewrite=false` it owns **no front URLs**. Generated Pages (later, by you) will own `/country/city/service/`. This meets “prefer hierarchical taxonomy or CPT” without touching `cities`.

## What Stage 2 includes

| Screen | Behaviour |
|---|---|
| Services | Lists KAYAN `services` CPT; meta box for EN name + content blocks |
| Countries / Cities | CRUD on `maxart_location`; delete blocked if generated dependents exist |
| Generator | Preview AJAX only; Create locked |
| Generated Pages | Empty list expected |
| Settings | Templates placeholders; shows bridge disabled |

Activation runs seed **once** (`maxart_locations_seeded_v1`), slug upsert, **zero pages**.

## Stage 6 replacement (locked for later)

Per your instruction, final verification will be:

1. PHP lint + coding-standards/security review (static).
2. Generator Preview read-only on live with page-count before/after unchanged.
3. Any real Generate only on staging/local you provide — never live by the agent.
4. Manual checklist for you.
5. Report ran vs not-ran tests.

## Tests run in Stage 2 (this session)

| Test | Result |
|---|---|
| PHP `php -l` on all plugin PHP files | **Pass** (`php-lint-stage2.txt`, LINT_FAIL=0) |
| Read-only `/en/` baseline capture | Pass — JSON saved |
| Security checklist | Documented in `SECURITY_REVIEW_STAGE2.md` |
| Live page generation | **Not run** (forbidden) |
| Live plugin install / seed on production | **Not run** (ZIP only; waiting backup confirm) |
| Preview AJAX against live DB | **Not run** (plugin not installed on live) |
| PHPCS WordPress standards | **Not run** — `phpcs` not installed in environment |

## Manual checklist (after you backup + upload ZIP)

1. Take full backup (files + DB). Confirm to the agent.
2. Upload `dist/maxart-locations-0.2.0.zip` → Activate.
3. Open **MAX ART Pages → Countries**: expect seeded countries (no Dibba). Confirm no new Pages in Pages list.
4. Open **Cities**: expect cities under each country.
5. Open **Services**: open one service, set English name, save.
6. Open **Generator**: select UAE + Dubai + one service + Both languages → **Preview**.
7. Confirm preview lists AR URLs to create, and EN service row either ready or blocked.
8. Confirm Generate button stays locked / alerts.
9. Re-check `/en/` vs baseline (still Arabic homepage + noindex).
10. To delete pages **you** generate in a later stage: use **Generated Pages** or trash only pages with `_maxart_generated=1`.
