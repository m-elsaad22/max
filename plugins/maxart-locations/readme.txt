=== MAX ART Locations ===
Contributors: maxart
Requires at least: 6.0
Requires PHP: 8.0
Stable tag: 0.2.1

Manual country/city/service page manager for max-art-ae.com.

== Stage 2 ==
* Admin menu: Services, Countries, Cities, Generator, Generated Pages, Settings
* Hierarchical taxonomy `maxart_location` (does not modify KAYAN `cities`)
* One-time seed of countries/cities (records only, no pages; Dibba omitted)
* Generator Preview is read-only
* English generation gate: services without English name are blocked in preview
* kayan-i18n /en/ bridge ships DISABLED

== Stage 3 safety (0.2.1) ==
* Generator form autocomplete="off"
* Generate disabled until Preview matches the exact current selection
* Confirmation dialog re-reads status and lists language, status, page types, page count
* Published requires checkbox: "I understand these pages will go live"
* Page creation still not wired until you approve a Stage 3 generate build

== Important ==
Never auto-creates pages. Only the site owner clicks Generate.
