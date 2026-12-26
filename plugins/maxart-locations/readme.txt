=== MAX ART Locations ===
Contributors: maxart
Requires at least: 6.0
Requires PHP: 8.0
Stable tag: 1.1.6

Manual country/city/service page generator for max-art-ae.com.

== 1.1.6 ==
* Generation continues in the background after the generator page is closed

== 1.1.5 ==
* Generation continues automatically in timed batches and resumes from a saved cursor
* A Generate all pages button selects every location and service

== 1.1.4 ==
* Generate no longer builds the full page plan in one request, so a large selection does not crash the dashboard
* Large selections are sent as compact ID lists

== 1.1.3 ==
* Dashboard no longer rebuilds the location catalog on every admin request
* Country switching moved from the bottom bar to a header icon

== 1.1.2 ==
* Service page titles no longer add the word شركة
* Catalog service URLs use English translations of the service name
* Each country gets a homepage with the same sections as the main homepage and country-specific cities

== 1.1.1 ==
* Generated pages and seeded services get one of the three approved featured images when they have none

== 1.1.0 ==
* Added the Gulf services catalog, hourly cleaners, maids, and recruitment services
* Person services stay without the word شركة
* Imported Saudi and Gulf regions, governorates, cities, neighborhoods, and areas
* Generator can create location and service pages at every place level

== 1.0.9 ==
* Generate stays enabled and works without running Preview first
* Generate uses the current city and service selection and still creates drafts by default

== 1.0.8 ==
* Generate uses the saved Preview token, so it does not depend on every checkbox being posted again
* Generate tries the fast connection first, then falls back to a small admin form
* The generator page shows whether the last Generate request reached the server

== 1.0.7 ==
* Generate stays clickable and asks for confirmation on the page, then submits a normal admin form
* A stored Preview stays visible, and Generate no longer depends on admin-ajax or a disabled button

== 1.0.6 ==
* Selecting a city now includes its country automatically, so Preview is no longer an empty list
* Empty Preview explains what is missing instead of showing only zeros

== 1.0.5 ==
* Preview and Generate also work as a normal admin form when admin-ajax is blocked
* Generator shows current generated-page count and how many services lack an English name
* Arabic generation does not require English names; English pages stay blocked without them
* Form generation continues in small batches and prints a visible report

== 1.0.4 ==
* AJAX hardening: clean JSON even if other plugins print notices, PHP fatals returned as readable errors, compact payload (identities only)
* Polylang: plugin queries ignore the admin language filter (no missed/duplicated twins)
* Real error details (HTTP code + server message) in Preview/Generate/Undo; Diagnostics "AJAX check"
* Admin layout measured on the plugin container (tablet, desktop-mode phones, open admin sidebar); tables always scroll instead of clipping

== 1.0.3 ==
* Admin screens are mobile-friendly (tables become cards, large tap targets, full-width fields)
* Services split into Company (title gets the word "شركة") and Person/Craftsman (no prefix); auto-detect + per-service override
* Separate content template for craftsman services; settings for prefix/suffix and keyword list

== 1.0.2 ==
* Full Arabic admin UI with section explanations for every screen
* Arabic labels for settings, generator, diagnostics, undo, and service meta box

== 1.0.1 ==
* Mobile-first front CSS for all generated pages (readable type, tap targets, no horizontal scroll)
* Content wrapper `.maxart-page` + RTL/LTR awareness on phone and desktop

== 1.0.0 ==
* Generator with AJAX batches, progress, retry, skip existing, final report
* Templates + dynamic city/country lists + [post_call] / [post-call]
* Generated Pages management, Rank Math SEO hooks, hreflang when both published
* Settings toggle for /en/ bridge (default OFF)
* Diagnostics screen and Undo (generated pages only)
* Safety: Draft default, Published ack, confirm dialog, Preview gate, autocomplete off
