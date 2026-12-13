# EVO Tabs Platform Compliance

## Distribution boundary

- Free distribution: WordPress.org candidate after identity and release gates pass.
- Free functionality: Minimal navigation experience, automatic WooCommerce tab discovery, global appearance and responsive layout controls, live product preview, accessible storefront runtime, and Configure Product action.
- Pro distribution: separately installed add-on distributed by EVO.
- The Free ZIP must not contain premium experience implementations, license validation, a premium updater, or locally locked premium functionality.
- The Free plugin may display restrained information that a separate Pro add-on exists.

## Plugin identity

The package root is `evo-tabs`, the main plugin file is `evo-tabs.php`, the admin page slug is `evo-tabs`, and the text domain is `evo-tabs`. The legacy EVO Product Navigator bootstrap is not distributed in this package.

The v0.2 storefront behavior retained by EVO Tabs runs under the `Evo\Tabs\LegacyRuntime` namespace so an inactive or temporarily coexisting legacy installation cannot collide with EVO Tabs classes.

## Data map

| Data | Location | Purpose | Retention |
| --- | --- | --- | --- |
| Global navigation settings | WordPress options | Store merchant configuration | Preserved unless explicit uninstall deletion is enabled |
| Installation UUID | WordPress option | Local installation identity | Preserved unless explicit uninstall deletion is enabled |
| Preview draft and token hash | WordPress transient | Authenticated same-origin product preview | 30 minutes or explicit cleanup |
| Preview session index | Non-autoloaded WordPress option | Deterministic transient cleanup | Removed when sessions are deleted |

No telemetry, analytics, personal customer data, or external data transfer is present in the Free build.

## Remaining release gates

- Complete QA29 coexistence validation against the privately distributed EVO Product Navigator 0.2.0 plugin. Version 0.2.0 has no configurable settings to migrate; the compatibility requirement is duplicate-runtime prevention and safe retirement.
- Complete PHP and JavaScript internationalization.
- WordPress Plugin Check, PHPCS, readme validation, accessibility, RTL, compatibility, migration, and uninstall evidence.
- Minimum/current WordPress, PHP, WooCommerce, browser, theme, builder, cache, and object-cache matrix.
- Final source/build instructions and reproducible release workflow.
