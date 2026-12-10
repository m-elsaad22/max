# MAX ART Locations — Progress

## Current stage
**Stage 1 — Read-only audit: DONE** (2026-12-10). Waiting for your approval before Stage 2.

## Decisions locked
- Product goal: manual generator plugin `maxart-locations` (no auto page creation).
- Do not edit WordPress core or the KAYAN theme.
- No live writes until you approve the plan and confirm a full backup.
- Prefer delivering a plugin ZIP for install unless you explicitly approve a live write.

## Decisions pending (need your answer)
1. Which **Dibba** to seed for UAE: Dibba Al-Fujairah, Dibba Al-Hisn, and/or Dibba Al-Bayah?
2. Approve Stage 1 plan/data model below?
3. Confirm full backup of files + database before any Stage 2+ live install?
4. Preferred install path for Stage 2+: **ZIP upload** (recommended) or live WPVibe `plugin install` / `file/write` after approval?

## Files this stage
- `PROGRESS.md` (this file)
- `site/maxart-locations/STAGE1_AUDIT.md`

## What was tested (read-only)
- WP Application Password auth as `mahmoud` (administrator) via REST + WPVibe.
- Listed post types, taxonomies, plugins, rewrite rules, Polylang settings.
- Read theme files: `syntax.php` (ThemeStatic), `kayan-cpt`, `kayan-i18n`, `post_call` shortcode, `@page` / `@single/services`.
- Probed live URLs: `/en/`, `/services/`, `/services/leak-detection/`, `/city/dubai/`, `/uae/`, `/dubai/`, etc.
- Confirmed shortcode registration: `[post_call]` only (no `[post-call]`).

## Next step (Stage 2 — only after approval)
Build admin screens for Services / Countries / Cities / Generator / Generated Pages / Settings inside plugin `maxart-locations` (ZIP first). No pages generated yet.

## Do not start yet
Stages 3–6.
