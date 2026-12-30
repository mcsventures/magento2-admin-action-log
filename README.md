# Magento 2 Admin Action Log

Free Magento 2 module from M-Connect Media. It records who changed what in your admin, with the old value and the new value, for products, categories, customers, orders, CMS pages and blocks, price rules, configuration and admin users.

- Product page: [mconnectmedia.com/magento-2-admin-action-log.html](https://www.mconnectmedia.com/magento-2-admin-action-log.html)
- Background and setup notes: [Magento admin action log](https://www.mconnectmedia.com/blog/magento-admin-action-log/)

## The problem

A price changes, a shipping setting flips, an order goes back to Processing, and nobody on the team remembers doing it. Magento Open Source keeps the current value only. It has no record of the previous value, the admin user who saved it or the time. Adobe Commerce has an Action Log report, but Open Source does not include it.

Without that record, a staff mistake and a break-in with a stolen admin password look the same.

## What this module does

- Listens to the save and delete events of these core models, in the admin area only: product, category, customer, order, order comment, order address, CMS page, CMS block, cart price rule, catalog price rule, admin user, admin role, and configuration values saved in Stores > Configuration.
- For each save by a signed-in admin it writes one row to `mconnect_admin_action_log`: time, admin username and ID, IP address, action (create, update, delete, comment, mass action, reset to default), entity type and ID, a label (SKU, email, order number, title or config path), scope, the admin route, and the changed fields with old and new values.
- Compares the values the record was loaded with against the values it was saved with. Only simple values are compared (text, numbers, dates, yes/no, multiselect lists). Values longer than 1,000 characters are cut.
- Orders: records state, status, customer email, first and last name and customer group changes, each new order comment (text, status, notified flag) and order address edits.
- Configuration: records the path, scope, previous value and new value, and "Use Default" resets. Values of encrypted fields, password fields and any path containing password, secret, token, hash, signature, `api_key`, `private_key`, `access_key` or `encryption_key` are stored as `[hidden]`. A plain text setting with another name, for example `license_key`, is stored as it is.
- Admin users: password changes show as `[hidden]`. Login counters and similar fields are ignored.
- Mass actions (mass delete, mass assign customer group, mass enable or disable of CMS pages, mass hold of orders and so on) write one summary row per entity type with the record count and the first 50 IDs. Product mass status change also writes one summary row with the attribute and new value.
- Admin page **System > Tools > Admin Action Log**: newest first, 50 rows per page, filters for admin user, entity, ID or config path, action and date range. Each row opens a detail page with a Field / Old value / New value table.
- **Action Log** button on the product edit page, the customer edit page and the order view page. It opens the log filtered to that record.
- A daily cron job deletes rows older than 90 days.

<!-- mcm-screenshots:start -->
## Video guide

[![Admin Action Log for Magento 2 video guide](docs/guide-poster.jpg)](docs/guide.mp4)

Click the image to watch the video guide (MP4).

## Screenshots

![Admin Action Log for Magento 2: The Admin Action Log grid](docs/action-log-grid.png)
*The Admin Action Log grid* Every save and delete by a signed-in admin gets a row with the time, user, IP, record and changed fields. Filter by user, record type, ID, action or date.

![Admin Action Log for Magento 2: A product price change, field by field](docs/log-entry-product-price.png)
*A product price change, field by field* Opening a row shows who changed the record, from which IP and through which admin page, with the old and new value of each field.

![Admin Action Log for Magento 2: A configuration change](docs/log-entry-config-change.png)
*A configuration change* Changes in Stores, Configuration are logged too, so you can see who changed the store phone number and what it was before.

![Admin Action Log for Magento 2: Passwords are never stored](docs/log-entry-hidden-secret.png)
*Passwords are never stored* Password and encrypted settings are logged as hidden. You still see who changed the DHL password and when, but not the value.

![Admin Action Log for Magento 2: Choose what to record](docs/settings.png)
*Choose what to record* Turn logging on or off, pick which record types to track, choose one summary row or one row per record for mass actions, and set how long rows are kept.

![Admin Action Log for Magento 2, step by step](docs/flow.gif)

<!-- mcm-screenshots:end -->

Every observer catches its own errors and writes them to `var/log/admin_action_log.log`. A logging problem never stops a save. The log row is written inside the same database transaction as the save, so a save that fails and rolls back leaves no row.

## What it does not do

- It records nothing from the storefront, REST, SOAP, GraphQL, cron jobs, `bin/magento` commands (including `config:set`), imports or setup scripts. Only requests from a signed-in admin user.
- It does not see changes that core writes with direct SQL: product "Update attributes" (runs in a message queue consumer), stock and source quantities, category moves and product positions, role permissions (the role save itself is logged), customer addresses, product images, custom options and tier prices.
- At store view scope, ticking "Use Default Value" on a product or category field is not listed as a change. Switching Enabled from No back to Yes is not recorded either, because logging is off while that save runs.
- It does not restore old values or undo changes. For full CMS content history with restore, use our free CMS Revision History module.
- It does not send alerts.
- It sends nothing to any outside server.

## Settings

Stores > Configuration > M-Connect Media > Admin Action Log. All settings are global (default scope).

| Setting | Config path | Default |
|---|---|---|
| Enabled | `mconnect_admin_action_log/general/enabled` | `1` |
| Log Every Record In Mass Actions | `mconnect_admin_action_log/general/log_bulk_rows` | `0` (one summary row) |
| Show Action Log Button | `mconnect_admin_action_log/general/history_buttons` | `1` |
| Products | `mconnect_admin_action_log/entities/product` | `1` |
| Categories | `mconnect_admin_action_log/entities/category` | `1` |
| Customers | `mconnect_admin_action_log/entities/customer` | `1` |
| Orders | `mconnect_admin_action_log/entities/order` | `1` |
| CMS Pages and Blocks | `mconnect_admin_action_log/entities/cms` | `1` |
| Cart and Catalog Price Rules | `mconnect_admin_action_log/entities/rules` | `1` |
| Configuration | `mconnect_admin_action_log/entities/config` | `1` |
| Admin Users and Roles | `mconnect_admin_action_log/entities/admin_users` | `1` |
| Keep Log For (Days) | `mconnect_admin_action_log/log/retention_days` | `90` |

With Enabled set to No, nothing is recorded and the buttons are hidden. The cleanup cron still removes old rows. The log page and the settings each have their own role resource (`Mconnect_AdminActionLog::log`, `Mconnect_AdminActionLog::config`), so you choose which admin users can read the log.

## Requirements

| | |
|---|---|
| Magento | Open Source or Adobe Commerce 2.4.4 or later |
| Tested on | 2.4.8 and 2.4.9. The changes in 1.0.2: 2.4.8 only |
| PHP | 7.4 or later (any version your Magento release supports) |
| Modules | `Magento_Backend`, `Magento_Config`, `Magento_Store`, `Magento_Eav`, `Magento_Catalog`, `Magento_Customer`, `Magento_Sales`, `Magento_Ui`, `Magento_User` |

Magento cron must run for the cleanup.

## Install with Composer

```bash
composer config repositories.magento2-admin-action-log vcs https://github.com/mcsventures/magento2-admin-action-log
composer require mconnect/module-admin-action-log:^1.0
bin/magento module:enable Mconnect_AdminActionLog
bin/magento setup:upgrade
bin/magento setup:di:compile        # production mode only
bin/magento cache:flush
```

## Install manually

Copy the repository contents to `app/code/Mconnect/AdminActionLog`, then run the same `bin/magento` commands as above.

## Check that it works

1. Confirm the module and its table:

```bash
bin/magento module:status Mconnect_AdminActionLog
mysql -e "SHOW CREATE TABLE mconnect_admin_action_log\G" your_database
```

2. In the admin, open a product, change its price and save. Open **System > Tools > Admin Action Log**. The top row shows your username, Update, Product, the product ID and SKU, and `price` under Changed fields. Click View to see the old and new price.

3. Change any setting in Stores > Configuration, for example the store phone number, and save. A Configuration row shows the path `general/store_information/phone` with the old and new value.

4. Query the table directly:

```bash
mysql -e "SELECT created_at, username, action, entity_type, entity_id, entity_label, change_count FROM mconnect_admin_action_log ORDER BY log_id DESC LIMIT 10" your_database
```

Times in the table are UTC. The admin page shows them in your store time zone.

## Uninstall

```bash
bin/magento module:disable Mconnect_AdminActionLog
composer remove mconnect/module-admin-action-log
bin/magento setup:upgrade
bin/magento cache:flush
```

If the `mconnect_admin_action_log` table is still there and you do not need the history, export it first and then run `DROP TABLE mconnect_admin_action_log;`.

## Need help with your store?

This module is free under the MIT license and comes without warranty. Report problems in [GitHub issues](https://github.com/mcsventures/magento2-admin-action-log/issues).

M-Connect Media builds and maintains Magento 2 stores and extensions. If the log shows changes nobody on your team made, start with a [Magento security audit](https://www.mconnectmedia.com/magento-security-audit). For month to month care see our [Magento support services](https://www.mconnectmedia.com/magento-support-services), or [contact us](https://www.mconnectmedia.com/contact).

Need more entities in the log, or a Slack message for some changes? Our [Magento module development](https://www.mconnectmedia.com/magento-module-development) team can add that.

## More free extensions from M-Connect Media

- Payflow Guard: [GitHub](https://github.com/mcsventures/magento2-payflow-guard), [product page](https://www.mconnectmedia.com/magento-2-payflow-guard.html)
- Admin Login Alert: [GitHub](https://github.com/mcsventures/magento2-admin-login-alert), [product page](https://www.mconnectmedia.com/magento-2-admin-login-alert.html)
- Admin Account Alert: [GitHub](https://github.com/mcsventures/magento2-admin-account-alert), [product page](https://www.mconnectmedia.com/magento-2-admin-account-alert.html)
- API Token Audit: [GitHub](https://github.com/mcsventures/magento2-api-token-audit), [product page](https://www.mconnectmedia.com/magento-2-api-token-audit.html)
- CMS Script Watch: [GitHub](https://github.com/mcsventures/magento2-cms-script-watch), [product page](https://www.mconnectmedia.com/magento-2-cms-script-watch.html)
- CMS Revision History: [GitHub](https://github.com/mcsventures/magento2-cms-revision-history), [product page](https://www.mconnectmedia.com/magento-2-cms-revision-history.html)

- Admin Session Manager: [GitHub](https://github.com/mcsventures/magento2-admin-session-manager) | [Product page](https://www.mconnectmedia.com/magento-2-admin-session-manager.html)

- Category Mass Assign: [GitHub](https://github.com/mcsventures/magento2-category-mass-assign) | [Product page](https://www.mconnectmedia.com/magento-2-category-mass-assign.html)

- Order Fraud Hold: [GitHub](https://github.com/mcsventures/magento2-order-fraud-hold) | [Product page](https://www.mconnectmedia.com/magento-2-order-fraud-hold.html)

- Guest Coupon Limit: [GitHub](https://github.com/mcsventures/magento2-guest-coupon-limit) | [Product page](https://www.mconnectmedia.com/magento-2-guest-coupon-limit.html)

- Order Comment Author: [GitHub](https://github.com/mcsventures/magento2-order-comment-author) | [Product page](https://www.mconnectmedia.com/magento-2-order-comment-author.html)

- Group Minimum Order: [GitHub](https://github.com/mcsventures/magento2-group-minimum-order) | [Product page](https://www.mconnectmedia.com/magento-2-group-minimum-order.html)

- Salable Qty Fixer: [GitHub](https://github.com/mcsventures/magento2-salable-qty-fixer) | [Product page](https://www.mconnectmedia.com/magento-2-salable-qty-fixer.html)

- Promo Mass Actions: [GitHub](https://github.com/mcsventures/magento2-promo-mass-actions) | [Product page](https://www.mconnectmedia.com/magento-2-promo-mass-actions.html)

All our Magento 2 extensions: [https://www.mconnectmedia.com/magento-2-extensions.html](https://www.mconnectmedia.com/magento-2-extensions.html)

## License

MIT. See [LICENSE](LICENSE).
