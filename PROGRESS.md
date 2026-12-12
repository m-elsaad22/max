# MAX ART Locations — Progress

## Current stage
**Stage 3 safety UI (0.2.1): DONE** — Generator autocomplete/off, preview-gate, confirm dialog, publish ack. **No page generation wired yet. No live install by agent.** Waiting for your approval before Stage 3 create.

ZIP: `dist/maxart-locations-0.2.1.zip`


## Decisions locked
- Product goal: manual generator plugin `maxart-locations` (no auto page creation).
- Do not edit WordPress core or the KAYAN theme.
- Install via ZIP you upload.
- No custom tables: hierarchical taxonomy `maxart_location` (justified in code + Stage 2 report). Do not modify KAYAN `cities`.
- kayan-i18n `/en/` bridge ships **disabled**; hooks documented for your review before any enable.
- Block English generation when a service has no English name.
- Dibba: not seeded.
- **Agent never generates pages on live** (not even drafts). Only you click Generate in a later build.
- Stage 6 replaced with: PHP lint/standards/security review; read-only Preview with page-count delta 0; Generate only on staging you provide; manual checklist; report ran vs not-ran tests.

## Decisions pending
1. Confirm you have taken a full backup (files + DB).
2. After upload: confirm seed counts and that Preview is read-only on your admin.
3. Approve/reject enabling `MAXART_LOCATIONS_ENABLE_EN_REWRITE_FIX` later (not now).

## Files
- `plugins/maxart-locations/` — plugin source
- `dist/maxart-locations-0.2.0.zip` — upload this
- `plugins/maxart-locations/docs/KAYAN_I18N_BRIDGE.md` — review before enabling bridge
- `site/maxart-locations/STAGE1_AUDIT.md`
- `site/maxart-locations/STAGE2_REPORT.md`
- `site/maxart-locations/en-baseline-before-stage2.json`
- `site/maxart-locations/php-lint-stage2.txt`
- `site/maxart-locations/SECURITY_REVIEW_STAGE2.md`

## What was tested
- PHP `php -l` on all plugin files: pass.
- PHPCS WordPress standard: not available in environment.
- Security review checklist: documented.
- `/en/` baseline captured (read-only).
- Live install / seed / Preview AJAX on production: **not run** (ZIP delivery + waiting backup).
- Page generation: **not run** (forbidden).

## Next step
After you backup + install the ZIP and confirm, Stage 3 can add the Generate path **for you to click** (still never auto, and agent still must not create live pages).

## Do not start yet
Stages 3–5 implementation on live; enabling kayan-i18n bridge; any Generate on production by the agent.
