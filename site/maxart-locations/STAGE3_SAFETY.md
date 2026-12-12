# Stage 3 — Generator safety (0.2.1)

Implemented in the plugin UI. **No page writes.** Generate confirmation still does not create pages until you approve a Stage 3 generate build.

## Requirements

1. **`autocomplete="off"`** on `#maxart-generator-form` (HTML attribute + JS reinforce).
2. **Confirmation before Generate** lists:
   - Language
   - Status (Draft/Published) — **re-read from the form at confirm time**
   - Page types
   - Number of pages (`totals.create` from the last matching Preview)
3. **Generate disabled** until Preview succeeds for the **exact** current selection fingerprint (countries, cities, services, types, lang). Changing selection invalidates Generate. Status is excluded from the fingerprint so Draft↔Published can change without forcing a new Preview; status is always re-read at confirm.
4. **Published** shows and requires checkbox: `I understand these pages will go live`.

## Files
- `includes/class-admin.php` — form markup
- `assets/admin.js` — fingerprint, enable/disable, confirm dialog
- `assets/admin.css` — publish acknowledgement styling
