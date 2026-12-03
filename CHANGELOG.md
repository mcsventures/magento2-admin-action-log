# Changelog

## 1.0.0 - 2026-12-21
- First release.
- Records admin saves and deletes with old and new values for products, categories, customers, orders (state, status, customer details, comments, addresses), CMS pages and blocks, cart and catalog price rules, configuration values and admin users and roles.
- Only requests from a signed-in admin are recorded. Storefront, REST, SOAP, GraphQL, cron and CLI are never touched.
- Encrypted and password-type values are stored as `[hidden]`.
- Mass actions write one summary row with the record count and the first 50 IDs (optional: one row per record). Product mass status changes are summarised too.
- Admin page System > Tools > Admin Action Log with filters for user, entity, ID, action and dates, plus a detail page with the field changes.
- "Action Log" button on product, customer and order pages.
- Each entity group has its own switch. Daily cron removes rows older than 90 days (configurable).
- Errors go to `var/log/admin_action_log.log` and never stop a save.
