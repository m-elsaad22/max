# kayan-i18n `/en/` bridge

Controlled from **MAX ART Pages → Settings** checkbox:

> Enable kayan-i18n /en/ bridge for generated EN pages

**Default: OFF.**

When enabled, the plugin:
1. Filters `rewrite_rules_array` to remove broad kayan-i18n single-segment `/en/{slug}/` catch-alls.
2. On `parse_request`, for generated EN pages only, unsets `kayan_lang` hijacking.

Non-generated routes such as the current `/en/` homepage should remain theme-controlled while the bridge is OFF.
After enabling, flush permalinks once.
