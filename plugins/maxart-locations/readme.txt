=== MAX ART Locations ===
Contributors: maxart
Requires at least: 6.0
Requires PHP: 8.0
Stable tag: 1.0.3

Manual country/city/service page generator for max-art-ae.com.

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
