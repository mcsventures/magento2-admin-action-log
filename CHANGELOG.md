# Changelog

## 1.0.2 - 2027-01-02
- Fixed: a change from "1234" to "01234" in a postcode, phone number, SKU or setting was treated as no change, because both are the same number. An order address edit of that kind left no row at all. The same goes for a leading plus sign and for codes of 16 digits or more.
- Fixed: a very long filter text in a script such as Cyrillic or Japanese (more than 255 bytes) was cut in the middle of a letter, and the log page came up without its filters and list.

## 1.0.1 - 2026-12-18
- Fix: deleting an admin user now writes a Delete row. Magento removes admin users with a direct query that skips the model delete event, so 1.0.0 recorded nothing for it. A plugin on the admin user resource model now records the delete.
- Adds `magento/module-user` to the dependencies.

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
