=== MAX ART Locations ===
Contributors: maxart
Requires at least: 6.0
Requires PHP: 8.0
Stable tag: 0.2.0

Manual country/city/service page manager for max-art-ae.com.

== Stage 2 ==
* Admin menu: Services, Countries, Cities, Generator, Generated Pages, Settings
* Hierarchical taxonomy `maxart_location` (does not modify KAYAN `cities`)
* One-time seed of countries/cities (records only, no pages; Dibba omitted)
* Generator Preview is read-only; Generate button locked
* English generation gate: services without English name are blocked in preview
* kayan-i18n /en/ bridge ships DISABLED

== Important ==
Never auto-creates pages. Only the site owner clicks Generate in a later approved build.
