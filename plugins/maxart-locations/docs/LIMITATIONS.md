# Known limitations — MAX ART Locations 1.0.0

1. **English URLs** depend on Polylang directory mode and/or the optional `/en/` bridge (Settings, default OFF). With the bridge OFF, deep `/en/...` paths may still be affected by theme `kayan-i18n` rules.
2. **KAYAN `cities` taxonomy is not used** for generation. Location data lives in `maxart_location`. No automatic sync between the two.
3. **Dibba** is not seeded (by request).
4. **English service pages** require `maxart_name_en` on the service. Without it, EN rows are blocked.
5. **Theme design** uses normal WordPress Pages (`@page` / standard model). No custom Elementor/KAYAN widget layouts are injected.
6. **Rank Math** filters assume Rank Math is active. Without it, meta is still stored but front output may fall back to theme/core.
7. **hreflang** is output only when both AR and EN generated twins are **published**.
8. **Undo** trashes generated pages only; it does not delete terms, service meta, or settings.
9. **Agent never runs Generate on production.** Local/staging testing is the supported verification path before you click Generate yourself.
10. Re-activation does not re-seed when `maxart_locations_seeded_v1` is set; slug upsert still avoids duplicates if seed is forced in code.
11. Country homepages reuse the live main homepage HTML. If the server cannot request the homepage, the country page keeps its normal page content.
12. The country switcher is injected into the site header. It appears when the header contains the usual navigation area.
