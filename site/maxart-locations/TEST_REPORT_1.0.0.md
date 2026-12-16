# Test report — maxart-locations 1.0.0

## Ran

| Test | Result |
|---|---|
| `php -l` all plugin PHP files | Pass |
| Local WordPress + SQLite install | Pass |
| Activate plugin → seed 11 countries / 81 cities | Pass |
| Re-activate → no duplicate seed | Pass |
| Diagnostics dry-run writes=0, page delta=0 | Pass |
| Shortcodes `post-call`, `maxart_city_services` registered | Pass |
| Preview plan create=6 for UAE/Dubai/service AR+EN, page delta=0 | Pass |
| Generate 6 draft pages | Pass |
| Second plan create=0 skip=6 | Pass |
| Generated content includes `[post_call]` | Pass |
| Rank Math robots meta stored as index/follow | Pass |
| Undo trash → active generated count 0 | Pass |
| Settings bridge default OFF | Pass |

## Could not run

| Test | Why |
|---|---|
| PHPCS WordPress coding standards | `phpcs` not installed |
| Full browser admin UI click path | No headed browser test harness in this environment |
| Live site Generate | Forbidden by project rules |
| Polylang twin linking on local | Polylang not installed in local SQLite site |
| Rank Math front-end output on local | Rank Math not installed locally |
| Docker / wp-env | Docker not available; used local WP+SQLite instead |
| WordPress Playground CLI | Node engine requirements not met |
