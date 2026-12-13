=== EVO Tabs ===
Contributors: strategic1dentity
Tags: woocommerce, product navigation, sticky navigation
Requires at least: 6.5
Tested up to: 7.2
Stable tag: 0.6.7.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accessible sticky product-section navigation for WooCommerce product pages.

== Description ==

EVO Tabs adds a lightweight sticky navigation bar to long WooCommerce product pages. The Free edition includes the complete Minimal navigation experience, automatic WooCommerce tab discovery, responsive behavior, appearance controls, a product preview, and an optional Configure Product action.

Premium experiences are supplied only by the separately installed EVO Tabs Pro add-on. Premium implementation and licensing code are not included in this Free package.

EVO Tabs does not send telemetry or customer data to EVO or another external service.

== Installation ==

1. Install and activate WooCommerce 8.0 or newer.
2. Upload and activate EVO Tabs.
3. Open the standalone EVO Tabs item in WordPress admin navigation.
4. Choose a product, adjust the navigation, and publish the settings.

== Frequently Asked Questions ==

= Does EVO Tabs replace WooCommerce templates? =

No. It uses WooCommerce hooks and filtered product tabs.

= Does the Free plugin contact an external license server? =

No. The Free plugin contains no license client and makes no EVO service requests.

= What data is deleted on uninstall? =

Configuration is preserved by default. If the explicit remove-data-on-uninstall preference is enabled, EVO Tabs deletes its options and temporary preview sessions.

= Can I add custom CSS in the Free edition? =

Free includes a validated Custom CSS class field so a theme or child theme can target the navigation safely. The full Custom CSS editor is reserved for the separately installed EVO Tabs Pro add-on.

== Screenshots ==

1. Customize tab colors and the active indicator with an interactive product preview.
2. Rename, reorder, or hide product tabs.
3. Choose when navigation sticks and what happens when tabs do not fit.

== Changelog ==

= 0.6.7.0 =
* Reserve the navigation bar’s layout space when it becomes sticky and keep active-tab reveal horizontal.

= 0.6.6.8 =
* Keep the section heading clear when the selected WooCommerce tab is clicked again.

= 0.6.6.7 =
* Keep product section headings clear of sticky navigation after the page settles.

= 0.6.6.6 =
* Simplify editor entry, clarify global publishing, and add expandable preview.

= 0.6.6.5 =
* Escaped translated property-registry exception messages to satisfy WordPress output-security checks.

= 0.6.6.4 =
* Added WordPress JavaScript translation loading and completed translatable admin, validation, preview, and storefront messages.
* Preserved stable property keys while adding translated control, group, option, help, status, and accessibility labels.
* Added RTL-safe admin drawers, logical spacing and borders, physical Left/Right alignment, indicators, and active-item reveal.

= 0.6.6.3 =
* Prevented the retired EVO Product Navigator 0.2.0 runtime from rendering or loading duplicate storefront assets while EVO Tabs is active.
* Added an administrator notice directing sites to deactivate and remove the retired plugin after verifying EVO Tabs.
* Preserved EVO Tabs configuration without altering or deleting the legacy plugin installation.

= 0.6.6.2 =
* Removed missing YITH and Smart Tabs items from the EVO editor when their provider is inactive, deleted, or no longer supplies the tab.
* Preserved dormant extension-tab settings so reactivation can recover labels, visibility, and order.
* Kept reorder controls aligned with visible items when dormant provider records are retained internally.

= 0.6.6.1 =
* Completed the keyboard-focus destination control with clear Section heading, Section panel, and Keep focus on navigation options.
* Clarified that pointer activation retains focus on the navigation item.
* Hardened invalid saved focus values to the accessible Section heading default.

= 0.6.6.0 =
* Restored editor selection from the Menu button without changing its open-and-close behavior.
* Added a 16 px minimum safe gutter to Scroll and Menu overflow modes.
* Bounded open Menu height and enabled contained wheel, touch, and keyboard-focus scrolling.
* Clarified that the Menu text color control also styles the disclosure chevron.

= 0.6.5.9 =
* Added shared Menu button background and text/icon color controls when Menu overflow is configured.
* Applied Menu button colors consistently in the editor preview and storefront without changing Menu behavior.

= 0.6.5.8 =
* Completed the responsive Menu mode with translated markup, bounded vertical overflow, keyboard dismissal, and Action-button closure.
* Prevented hidden Menu-toggle focus and duplicate preview click handlers during mode changes and preview reinitialization.
* Ordered Desktop, Tablet, and Mobile overflow controls and added human-readable option labels.

= 0.6.5.7 =
* Limited indicator controls to the styles they affect and refreshed the control set immediately when the indicator style changes.
* Kept Underline, Pill, and Bar decoration off the Action button.
* Changed Pill to a tinted indicator surface so the active label remains readable when indicator and active-text colors match.

= 0.6.5.6 =
* Converted WordPress JSON empty-array device layers into keyed objects when the first Tablet or Mobile override is created.
* Preserved responsive override values through state cloning, property-panel refresh, preview requests, and publishing.

= 0.6.5.5 =
* Routed Tablet and Mobile layout edits from the registered device scope instead of relying only on rendered control metadata.
* Deferred responsive property-panel replacement until the active control change event completes.

= 0.6.5.4 =
* Preserved zero item-spacing and horizontal-padding values in the storefront and preview renderer.
* Refreshed responsive field status immediately when Tablet or Mobile overrides are created.
* Exposed Reset to inherited as soon as a responsive override exists.

= 0.6.5.3 =
* Recorded the actual extension provider for discovered product tabs.
* Removed stale custom-tab entries after their supplying tab extension is deleted while retaining entries for installed but inactive extensions.
* Disabled every editing and reordering control for unavailable navigation items.

= 0.6.5.2 =
* Completed Action-button modes with ordered, human-readable controls and Link-only destination fields.
* Blocked empty or unsafe Link destinations and empty visible Action-button labels before preview or publish.
* Contained Configure, Cart, and Link activation inside the editor preview while preserving storefront behavior.

= 0.6.5.1 =
* Re-enabled Publish immediately after navigation items are reordered or responsive overrides are removed.
* Established the selected product's single-product query context during REST preview section discovery.
* Preserved and restored the original WordPress query, post, and WooCommerce product globals after preview discovery.

= 0.6.5.0 =
* Added a Navigation background control after Bottom offset while retaining a transparent default.
* Applied the selected navigation background consistently in normal and sticky states.
* Added a specific five-class limit message and corrected invalid Custom CSS class wording.

= 0.6.4.9 =
* Recovered the interactive preview immediately after an invalid setting is corrected.
* Validated incomplete color and number input locally instead of sending repeated invalid preview requests.
* Accepted three- and four-digit shorthand hex colors and normalized them before saving.
* Removed navigation-bar appearance controls from Free while retaining stable CSS hooks for theme customization.
* Added mutually exclusive Default and Button tabs appearance modes with a focused reset action.
* Reorganized Style controls as Tabs, Layout, and Action button and clarified multiple Custom CSS classes.

= 0.6.4.8 =
* Added a white official Product Navigator icon specifically for the WordPress navigation menu.
* Increased the editor-logo icon to its approved 40-pixel presentation.
* Resolved Plugin Check translator-comment errors and documented the required WooCommerce product-global context.

= 0.6.4.7 =
* Corrected the scrollbar reveal behavior to target the product navigation instead of the editor canvas.
* Moved the official EVO Product Navigator icon to a versioned asset URL to prevent the retired icon from remaining cached.
* Normalized the official icon to a 20-pixel WordPress menu size and a 30-pixel editor-logo size.

= 0.6.4.6 =
* Updated the WordPress menu and editor branding to the official EVO Product Navigator icon.
* Reworked the admin palette around EVO blue with accessible action and text variants.
* Hid the editor canvas scrollbar until pointer proximity or keyboard focus reveals it.

= 0.6.4.5 =
* Replaced transform-based editor sticky simulation with native sticky positioning to prevent preview bounce.
* Ordered Behavior controls as Sticky, Responsive, and Advanced.

= 0.6.4.4 =
* Limited the calculated header and sticky offset to the actual sticky state.
* Prevented Scroll-up, After Hero, and disabled navigation from shifting over the first product section.

= 0.6.4.3 =
* Restored explicit fixed-position storefront sticky navigation with the configured header offset.
* Constrained the editor product canvas so its shared navigation accurately demonstrates sticky behavior.
* Replaced native horizontal scrollbars with a compact, rounded treatment and added breathing room below navigation content.

= 0.6.4.2 =
* Reworked transparent colors and the Custom CSS class to use the established property types during upgrades.
* Added the rejected property path to preview and save validation messages.

= 0.6.4.1 =
* Made new navigation bars transparent by default so the theme surface can show through.
* Separated navigation-bar styling from tab background, hover, active, border, radius, and padding controls.
* Added a solid sticky-bar background control for readability while the navigation is fixed.
* Added a validated Custom CSS class field while reserving the full Custom CSS editor for EVO Tabs Pro.
* Preserved existing saved bar colors and widths during configuration normalization.

= 0.6.4.0 =
* Added Free management controls for discovered WooCommerce tab labels, visibility, and keyboard-accessible order.
* Reconciled saved tab settings against each selected product using stable provider IDs.
* Applied managed tabs consistently to the live preview and storefront without hiding native product content.
* Reported saved tabs that are unavailable on the selected product in Diagnostics.

= 0.6.3.3 =
* Preserved the live preview iframe when opening tab controls or changing preview devices.
* Allowed an authenticated preview document to repeat the same valid session-token exchange after a browser-driven iframe reload.

= 0.6.3.2 =
* Prevented duplicate preview-bridge initialization from reusing a consumed single-use exchange token.
* Kept the product preview visible while scrolling through the admin settings.
* Clarified the separate inactive and active tab text-color controls.

= 0.6.3.1 =
* Resolved Plugin Check errors for exception-message escaping and current WordPress compatibility metadata.
* Removed the nonexistent language path, unnecessary third-party notice, and production debug logging.
* Documented intentional JSON and read-only preview request handling for WordPress coding-standard checks.
* Prefixed uninstall globals and documented the required WooCommerce-owned tab-discovery hook.

= 0.6.3.0 =
* Authorized iframe bootstrap with its single-use preview token without depending on cache-sensitive WordPress cookie nonces.
* Added functional underline, pill, bar, and none active indicators to storefront and preview rendering.
* Stabilized click and scroll ownership of the active item and horizontal active-item visibility.

= 0.6.2.5 =
* Expanded automatic header-offset detection to positioned header wrappers and common sticky-header containers.
* Preserved the configured Sticky Offset as an additive value above automatic theme-header clearance.

= 0.6.2.4 =
* Added the missing sticky-state positioning fallback for theme containment.
* Honored the Sticky navigation enabled setting and unified the runtime offset variable.

= 0.6.2.3 =
* Added REST nonce authentication to the one-time preview token exchange.

= 0.6.2.2 =
* Corrected the dashboard brand icon filename.
* Removed the consumed one-time preview token from subsequent iframe reloads.

= 0.6.2.1 =
* Corrected a PHP parse error in the configuration write-failure response.

= 0.6.2 =
* Corrected the package identity to evo-tabs/evo-tabs.php.
* Restored the standalone top-level EVO Tabs admin navigation.
* Added a visible administrator diagnostic if application boot fails.

= 0.6.1 =

* Added the platform-compliance foundation.
* Restricted the Free package to the Minimal experience.
* Added canonical validation for saved and preview configurations.
* Added preview request limits and deterministic session cleanup.
* Added activation requirement enforcement and GPL metadata.
