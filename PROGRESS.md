# MAX ART Locations — Progress

## Current stage
**Plugin 1.0.5** — Preview/Generate form fallback when admin-ajax fails, plus a visible generator status. ZIP: `dist/maxart-locations-1.0.5.zip`. Agent did **not** Generate on the live site.

## Decisions locked
- No theme/core edits; separate plugin `maxart-locations`.
- No custom tables: hierarchical taxonomy `maxart_location` (KAYAN `cities` untouched).
- Manual Generate only (you click). Agent never generates on live.
- `/en/` bridge controlled by Settings toggle (default OFF), not a PHP constant.
- Dibba not seeded.
- Stage 6 verification = lint + local WP flow + manuals (no live Generate).

## Deliverable
- `dist/maxart-locations-1.0.0.zip`
- Arabic guide: `plugins/maxart-locations/docs/USER_GUIDE_AR.md`
- Limitations: `plugins/maxart-locations/docs/LIMITATIONS.md`
- Local test report: `site/maxart-locations/TEST_REPORT_1.0.0.md`

## Stage log
1. Stage 1 audit — done earlier.
2. Stage 2 admin + seed — done earlier.
3. Stage 3 Generate (AJAX batches, preview gate, confirm, skip, report) — done in 1.0.0.
4. Stage 4 templates, content blocks, dynamic lists, `[post_call]` — done.
5. Stage 5 Generated Pages UI, Rank Math meta/filters, hreflang — done.
6. Stage 6 local tests + docs — done (see test report).

## Next (you)
1. Backup live site.
2. Upload `dist/maxart-locations-1.0.0.zip` once.
3. Check Diagnostics, then Preview, then Generate yourself.
