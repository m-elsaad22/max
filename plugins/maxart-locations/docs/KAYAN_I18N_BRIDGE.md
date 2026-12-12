# kayan-i18n `/en/` bridge — review before enabling

**Status:** code is present in `includes/class-kayan-i18n-bridge.php` but **DISABLED**.

Constant in `maxart-locations.php`:

```php
define( 'MAXART_LOCATIONS_ENABLE_EN_REWRITE_FIX', false );
```

No live rewrite changes run while this is `false`. Installing the ZIP does not change `/en/` behaviour.

## What the bridge will do (only when you approve enabling it later)

### Hook 1 — `rewrite_rules_array` priority 20
Method: `MaxArt_Locations_Kayan_I18n_Bridge::filter_rewrite_rules`

Removes only these kayan-i18n patterns that break deep EN page paths:

- `^en/([^/]+)/?$`
- `^en/([^/]+)/page/([0-9]+)/?$`

Does **not** remove Polylang rules. Does **not** rewrite Arabic routes.

### Hook 2 — `parse_request` priority 0
Method: `MaxArt_Locations_Kayan_I18n_Bridge::maybe_protect_generated_en_request`

Runs only when:

1. Request path matches `/en/...` (deeper than `/en/`), and
2. The resolved page has `_maxart_generated=1` and `_maxart_lang=en`

Then it unsets `kayan_lang` so kayan-i18n cannot force homepage localisation for that generated page.

Non-generated URLs — including today’s `/en/` homepage — are left alone.

## Proof that current `/en/` is unaffected by Stage 2

Baseline captured **before** any plugin install:

`site/maxart-locations/en-baseline-before-stage2.json`

Observed:

- HTTP 200
- `<html lang="ar" dir="rtl">`
- robots: `noindex, nofollow`
- Arabic title

Because `MAXART_LOCATIONS_ENABLE_EN_REWRITE_FIX` is `false`, activating Stage 2 does not register these hooks, so `/en/` stays as-is until you explicitly approve enabling the bridge in a later stage.

## How to enable later (your decision)

1. Confirm full backup.
2. Approve this document.
3. Set the constant to `true` (or a small follow-up ZIP).
4. Flush permalinks once from WP Admin.
5. Re-check `/en/` against the baseline JSON; it must still match for the homepage.
