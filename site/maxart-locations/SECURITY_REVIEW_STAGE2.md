# Stage 2 security review (manual)

Reviewed against the Stage 2 plugin code in `plugins/maxart-locations`.

| Rule | Status | Notes |
|---|---|---|
| Capability checks | OK | Admin screens and handlers require `manage_options`; meta box save uses `edit_post` |
| Nonces | OK | `admin_post_*` handlers use `check_admin_referer`; AJAX preview uses `check_ajax_referer`; service meta uses `wp_nonce_field` |
| Sanitization | OK | `sanitize_text_field`, `sanitize_key`, `absint`, `wp_kses_post` on inputs |
| Escaping | OK | `esc_html`, `esc_attr`, `esc_url`, `esc_textarea` on output |
| Prepared queries | N/A | No direct `$wpdb` queries in Stage 2; term/post APIs only |
| No auto page creation | OK | Seed creates terms only; Generate button locked; AJAX endpoint is preview-only and asserts `writes=0` |
| No theme/core edits | OK | Separate plugin |
| kayan-i18n bridge | OK | Disabled by constant; hooks not registered |
| EN generation gate | OK | Preview blocks EN service rows without `maxart_name_en` |

Residual risks for later stages: enabling the rewrite bridge without re-checking `/en/`; unlocking Generate on production without staging first.
