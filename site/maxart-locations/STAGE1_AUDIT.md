# Stage 1 — Read-only audit (max-art-ae.com)

**Date:** 2026-12-10  
**Site:** https://max-art-ae.com/  
**Theme:** KAYAN Theme `kayan-theme` 1.4.35  
**WordPress / PHP:** 7.2 / 8.3.37  
**Connection user:** `mahmoud` (administrator)  
**No live writes were performed.**

---

## 1) What the connection can and cannot do

### Can do (verified)
| Capability | Evidence |
|---|---|
| REST auth (Application Passwords) | `GET /wp-json/wp/v2/users/me` OK |
| WPVibe site status | WP 7.2, WPVibe 1.25.1, theme KAYAN |
| WPVibe CLI read | `plugin list`, `post list`, `term list`, `option get`, `db query`, `rewrite list`, … |
| WPVibe CLI write (available, **not used**) | `post create/update`, `post meta *`, `plugin install/activate`, `option *`, cache purge, … (some ops need approval/`--force`) |
| Theme / wp-content file list | `GET /wpvibe/v1/file/list` |
| Theme / wp-content file read/search | `POST /wpvibe/v1/file/read`, `/file/search` |
| Theme / wp-content file write (available, **not used**) | `POST /wpvibe/v1/file/write`, `/file/edit`, `/file/delete` |
| MCP endpoint advertised | `/wp-json/mcp/mcp-adapter-default-server` |

### Cannot / should not do under project rules
- Edit KAYAN theme or WordPress core.
- Inject WPCode snippets as a workaround for the plugin.
- Create/modify pages, posts, permalinks, users, or settings before your backup + approval.
- Assume undocumented functions exist without verifying.

### Theme ZIP
Full theme source is readable via WPVibe file APIs on production. A theme ZIP is **optional** for Stage 1–2. Request one only if you want offline diffing or if file APIs become restricted.

### Safe delivery path for later stages
Build plugin `maxart-locations` in this repo and ship a **ZIP** for manual upload. Live install via WPVibe only if you explicitly approve after backup.

---

## 2) KAYAN services, cities, templates, routing

### Custom post types (from `components/packs/kayan-cpt/setup.php`)
| CPT | Archive / rewrite | Count (live) | Notes |
|---|---|---|---|
| `services` | `/services/{slug}/` | 10 published | Intended as city-agnostic service pillars |
| `reviews` | `/reviews/` | — | |
| `faqs` | `/faqs/` | — | |
| `pricing` | `/pricing/` | — | |
| `portfolio` | `/portfolio/` | — | |
| `before_after` | `/before-after/` | — | |

**Published services (reuse candidates):**  
leak-detection, roof-insulation, blacksmith, umbrellas-shutters, electrical, plumbing, painting, ac-maintenance, gas-leak-detection, building-maintenance.

**Existing service meta (Arabic-oriented):**  
`service__short_desc`, `service__features`, `service__steps`, `service__faqs`, `service__cities`, `related__services`, pricing/badge/OG fields, Rank Math fields.  
There are **0** English Polylang translations for `services` right now.

### Taxonomies
| Taxonomy | Rewrite | Live terms | Fit for multi-country? |
|---|---|---|---|
| `cities` | `/city/{slug}/` | 8 UAE emirates (flat, parent=0) | **No** — UAE-only, no country parent, rewrite under `/city/` not `/country/city/` |
| `service_categories` | `/service-category/` | 1 (`leak-detection`) | Optional tagging only |
| leftover `city` | `/city/` rules also present | Duplicate emirates | Legacy; avoid |

Missing vs seed list: Khor Fakkan, Dibba (ask which), and all non-UAE cities/countries.

### Templates (ThemeStatic)
- Front controller: `ThemeStatic::Locate()` on `template_redirect` → Blade packs `@index`, `@page`, `@single`, `@archive`, `@404`, then `die()`.
- Pages use `@page` → `@models/standard-page.php` (or SelectedModel).
- Services use `@single/services.php` (fallback `@single/post.php`).
- Homepage can be intercepted earlier by `kayan-stabilization/homepage.php`.

### Custom routing / i18n conflict (important)
`kayan-i18n` registers its **own** `/en/` rewrites and forces `/en` to the Arabic homepage while translating strings in-buffer. This coexists poorly with Polylang:

| URL | Live result |
|---|---|
| `/en/` | 200, `lang="ar" dir="rtl"`, **`noindex,nofollow`**, Arabic homepage |
| `/en/services/leak-detection/` | Resolves to `/en/` (not the service) |
| `/services/leak-detection/` | 200 Arabic service page; contact UI present |
| `/city/dubai/`, `/uae/`, `/dubai/` | 404 (paths free for future pages, except reserved system bases) |

### URL conflict summary for proposed `/country/city/service/`
- **Free as page roots (good):** `uae`, `saudi-arabia`, `qatar`, `bahrain`, `oman`, `kuwait`, `egypt`, `jordan`, `lebanon`, `iraq`, `syria`, and city slugs like `dubai` at **root** (taxonomy uses `/city/dubai/`, different path).
- **Reserved / do not use as country slug:** `services` (CPT archive), `city` (taxonomy base), `en` / `ar` (language), existing pages `blog`, `ads`, `about-us`, `contact-us`, `service`, `privacy-policy`.
- Generated pages as **hierarchical WordPress Pages** avoid changing CPT rewrites.

---

## 3) Contact shortcode

| Shortcode | Registered? | Source |
|---|---|---|
| `[post_call]` | **Yes** | `components/packs/shortcodes/codes/post_call.php` → `add_shortcode( 'post_call', … )` |
| `[post-call]` | **No** | Not found |

**Decision for later stages:** use `[post_call]` in templates.  
**Proposal:** also register `[post-call]` as an alias inside `maxart-locations` (not in the theme) for convenience.

Live check: `/services/leak-detection/` HTML contains the post-call contact button markup.

---

## 4) SEO and multilingual plugins

### Active (relevant)
- **Rank Math SEO** 1.0.284 — titles, robots, canonical, sitemaps (confirmed earlier work).
- **Polylang** 3.9.3 — languages `ar` (default, `hide_default=true`) and `en`; `force_lang=1`, `rewrite=true` (directory `/en/`).
- Polylang translates CPTs: services, reviews, faqs, pricing, portfolio, before_after.
- **LiteSpeed Cache**, **MPG**, Domain Mapping System (installed; no useful mapping options found), WPCode Lite, Vibe AI / WPVibe.

### Implication
Rank Math is the correct SEO integration target.  
Polylang is the correct bilingual layer **if** `kayan-i18n` EN hijacking is neutralized by the plugin (without editing the theme).

---

## 5) Options for English under `/en/` + recommendation

| Option | Pros | Cons |
|---|---|---|
| **A. Polylang + WP Pages** (recommended) | Already installed; native hreflang/language; fits Stage 5; AR at root, EN under `/en/` | Must override/disable `kayan-i18n` EN rewrites from the plugin |
| B. Keep kayan-i18n string swap only | No Polylang dependency for UI chrome | Not real EN content; `/en/` currently noindex; breaks deep EN URLs |
| C. Subdomain `en.max-art-ae.com` | Isolates routing | Extra DNS/SSL; not requested |
| D. Query `?lang=en` | Easy | Bad SEO; conflicts with project URL rules |

**Recommendation: Option A.**  
`maxart-locations` will:
1. Create hierarchical Pages (country → city → service) per language.
2. Assign language with Polylang.
3. On `init`, remove/override `kayan-i18n` rules that capture `^en/?$` and single-segment `^en/([^/]+)/?$` so Polylang + page paths work.
4. Keep Arabic at root (**never** `/ar/`).

---

## 6) Implementation plan + data model

### Plan (stages — Stage 1 done)
1. **Stage 1:** Audit (this document) → wait for approval.
2. **Stage 2:** Plugin admin UI + seed countries/cities (**no pages**). Reuse KAYAN `services` CPT as the service catalog; extend with AR/EN content blocks via post meta (do not duplicate a second services CPT).
3. **Stage 3:** Manual generator (preview → confirm → AJAX batches). Pages only.
4. **Stage 4:** Templates + `[post_call]` + dynamic lists.
5. **Stage 5:** Generated Pages screen + Rank Math + hreflang.
6. **Stage 6:** Controlled TEST drafts, verify, hand over.

### Data model (proposed)
```
Plugin: maxart-locations (separate plugin, no theme edits)

Reuse:
  CPT services (KAYAN) + meta:
    name/title (AR via post, EN via Polylang translation OR meta fields if you prefer meta-only EN)
    slug (post_name)
    image (thumbnail)
    status (post_status)
    content blocks AR/EN: explanation, problems, process, benefits, faqs
      (map onto / extend service__short_desc, service__features, service__steps, service__faqs)

New (plugin tables — preferred over overloading cities taxonomy):
  wp_*maxart_countries
    id, code(ISO), slug, name_ar, name_en, intro_ar, intro_en, status, created_at, updated_at
  wp_*maxart_cities
    id, country_id, slug, name_ar, name_en, intro_ar, intro_en, status, created_at, updated_at
  wp_*maxart_generated_pages
    id, page_id, type(country|city|service), country_id, city_id, service_id,
    lang(ar|en), identity_hash, status_cache, created_at
  wp_*maxart_settings
    templates AR/EN, defaults, flags

Generated output:
  Normal hierarchical WP Pages + post meta:
    _maxart_generated=1
    _maxart_type, _maxart_country_id, _maxart_city_id, _maxart_service_id, _maxart_lang
  URLs:
    AR: /{country}/ , /{country}/{city}/ , /{country}/{city}/{service}/
    EN: /en/{country}/ , /en/{country}/{city}/ , /en/{country}/{city}/{service}/
```

### Why not reuse `cities` taxonomy as the city system?
- No country parent model for SA/QA/…  
- Public rewrite is `/city/...`, not `/{country}/{city}/`.  
- Used for tagging posts/CPTs; overloading it risks breaking existing archives.  
Linking generated city pages **to** a `cities` term later remains optional.

### Undo strategy (for later write stages)
- Deactivate/delete plugin `maxart-locations`.  
- Drop only `*_maxart_*` tables.  
- Trash only pages with `_maxart_generated=1`.  
- Never touch existing non-generated content.

---

## Open questions for you
1. UAE **Dibba**: which one(s)?  
2. Approve this plan/data model for Stage 2?  
3. Backup confirmed?  
4. Install via ZIP (recommended) or live after approval?
