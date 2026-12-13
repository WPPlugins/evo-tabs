# EVO Tabs Navigation Control QA Register

## QA29 result

QA29 passed. The retired EVO Product Navigator plugin had already been deleted from the test site, so most coexistence cases were precautionary and do not constitute active legacy-plugin production evidence. The approved result confirms that EVO Tabs 0.6.6.3 retained its configuration and did not recreate that deleted plugin.

## QA30 scope

QA30 gates internationalization and RTL behavior before the broader compatibility matrix. It covers PHP and JavaScript translation loading, translated property-schema presentation without changing stored keys, RTL admin layout and drawers, RTL storefront alignment and overflow, indicator placement, keyboard operation, persistence, Plugin Check, console output, and PHP logs.

## QA30 recorded result

The build, existing configuration, complete RTL suite, and regression suite passed. Plugin Check failed on two unescaped translated exception messages in `src/Config/PropertyRegistry.php`. The non-English translation cases were not recorded and therefore remain incomplete. QA31 is limited to the escaping correction, completion of the translation cases, and focused regression confirmation.

## Purpose

This register tests every navigation control independently after the control implementation is frozen. Record the first result and evidence before changing code. Do not repair a failed case until every case in the current run has a recorded result.

## Test build

- Package: `EVO-Tabs-0.6.4.2-P07-QA7.zip`
- Branch: `evo-tabs-shared-renderer`
- WordPress, WooCommerce, PHP, theme, browser, device, product, and active-extension versions: record before execution
- Required products: one standard WooCommerce product; one product with YITH configuration; one product with at least 12 navigation sections

## Result rules

- `PASS`: observed result matches the expected result in both the dashboard preview and storefront unless the case names one surface.
- `FAIL`: result differs, produces an error, loses saved state, or causes a regression.
- `BLOCKED`: the environment cannot execute the case. Record the blocker; do not treat it as a pass.
- Attach a screenshot or short screen recording for visual cases. Record console and PHP-log status for every failed case.
- Complete the Initial result, Evidence, and Notes columns before any corrective commit is made.

## Execution history

### QA3 — failed baseline

- Setup and PRV-01 through PRV-08 passed.
- PRV-09 failed when the expanded navigation disappeared and was replaced by an inoperative `Product sections` control.
- PRV-10 and the remaining control cases were blocked by the PRV-09 regression.
- No browser-console error or warning was reported.

### QA4 — rejected corrective build

- The admin preview still displayed `Product sections` instead of the Desktop navigation row.
- Storefront `Scroll up` behavior did not follow direction correctly; the navigation appeared only after an up/down sequence.
- The Properties panel did not remain available while the page scrolled.
- Changing CTA mode still moved the outer admin page.
- CTA URL and CTA target remained visible outside Link mode.
- QA4 must not be used for continued control testing.

### QA5 corrective scope

- Resolve preview overflow from the explicitly selected Desktop, Tablet, or Mobile device rather than the narrowed editor-column width.
- Keep dashboard sticky behavior inside the preview scroller while retaining storefront window behavior.
- Lock the Properties panel within the desktop editor viewport.
- Preserve both outer admin scroll position and preview scroll position during preview replacement.
- Show CTA URL and CTA target only when CTA mode is Link.

### QA5 — passed baseline

- The tester reported that all five QA5 corrective items passed.
- QA5 commit `163742c9c8d27529c172e937a40b6c55505d98d0` is the frozen baseline for the appearance-control work.
- The five QA5 behaviors remain regression checks in QA6.

### QA6 appearance-control scope

- New navigation bars use a transparent bar and border by default so the theme surface shows through.
- Existing saved bar background, border color, and border width values remain unchanged after the upgrade.
- Bar styling, sticky-bar background, and individual-tab styling are separate controls.
- Tab controls cover default, hover, and active backgrounds; border color and width; radius; and horizontal padding.
- Free includes a validated Custom CSS class hook. A full Custom CSS editor is intentionally reserved for Pro.
- Execute the separate non-table QA6 worksheet completely and record every result before any corrective change.

### QA6 — failed validation gate

- The preview-model endpoint returned HTTP 422 repeatedly.
- Publishing the same draft through admin AJAX also returned HTTP 422.
- The appearance controls could not be tested because the shared configuration validator rejected the draft.
- QA6 must not be used for continued testing.

### QA7 corrective scope

- Keep transparent surfaces on the established `color` property type with an explicit `allowTransparent` flag.
- Keep the Custom CSS class on the established `string` property type with a CSS-class format validator.
- Report the first rejected property path in both preview and save errors.
- Repeat the QA6 appearance worksheet only after preview and save pass the validation gate.

### QA7 — blocked before appearance-control QA

- Storefront navigation did not remain sticky after passing its mount point.
- The horizontal scrollbar used the browser-default appearance and lacked adequate separation from navigation content.
- The editor preview expanded with its content instead of providing a bounded scrolling canvas, so it could not demonstrate the storefront sticky state accurately.
- QA7 must not be used for continued testing.

### QA8 corrective scope

- Restore explicit fixed storefront positioning below the detected admin bar, theme header, and configured offset.
- Keep a CSS sticky fallback on navigation whose saved configuration enables sticky behavior.
- Give Scroll overflow a compact rounded track and thumb with twelve pixels between the navigation row and scrollbar.
- Constrain the editor product canvas to an internal scroll viewport and use the same shared sticky controller there.
- Run the QA8 sticky-and-overflow gate before resuming the QA7 appearance-control worksheet.

### QA8 — update required after gate execution

- Validation and save passed.
- Always-mode sticky behavior and header offset passed.
- Scrollbar appearance, spacing within the navigation, and complete horizontal access passed.
- The bounded editor canvas and all editor sticky/overflow parity checks passed.
- Storefront normal flow left insufficient space between the navigation scrollbar and the first product-section heading in Scroll-up, After Hero, and sticky-disabled states.
- QA8 must not be used for continued appearance-control testing.

### QA9 corrective scope

- Apply the calculated admin-bar, theme-header, and configured offset only while the navigation is actually stuck.
- Keep released Scroll-up, released After Hero, and sticky-disabled navigation at top offset zero in normal document flow.
- Preserve the existing navigation height in the fixed-position placeholder so activating sticky navigation cannot move the product content.
- Recheck the affected storefront states before resuming the QA7 appearance-control worksheet.

### QA9 — update required after gate execution

- Dashboard validation and save passed.
- Sticky-disabled, Scroll-up-at-rest, and After-Hero-at-rest storefront placement passed.
- Scrollbar and editor-preview regression checks passed.
- Storefront Always mode displayed correctly, but the shared navigation bounced during scrolling inside the admin preview in Always, Scroll-up, and After Hero modes.
- The Behavior groups still appeared as Advanced, Responsive, and Sticky instead of the requested Sticky, Responsive, and Advanced order.
- QA9 must not be used for continued appearance-control testing.

### QA10 corrective scope

- Replace transform-based editor sticky simulation with native sticky positioning inside the bounded preview scroller.
- Remove the short navigation wrapper as a sticky containing block while preserving normal-flow spacing below the navigation.
- Keep storefront sticky positioning unchanged.
- Enforce Behavior group order as Sticky, Responsive, and Advanced independently of schema property order.
- Run the QA10 admin-stability gate before resuming the QA7 appearance-control worksheet.

### QA10 — passed gate

- Installation, package identity, dashboard load, and save passed.
- Always, Scroll-up, and After Hero transitions remained stable inside the bounded admin preview.
- Behavior groups appeared and persisted as Sticky, Responsive, and Advanced.
- Storefront sticky behavior and preview overflow/spacing regression checks passed.

### QA11 visual-polish scope

- Reveal the bounded preview scrollbar only when the pointer is within 40 pixels of an available scrollbar, while preserving keyboard visibility.
- Replace the WordPress menu and editor logo artwork with the official one-color EVO Product Navigator SVG.
- Apply `#0392fb` to the official icon and editor wordmark, with `EVO` at font weight 900.
- Recalculate admin accent, soft-state, line, canvas, muted, text-link, and action colors from the EVO-blue palette while retaining accessible contrast for small controls.

### QA11 — failed visual gate

- The retired white eye icon remained visible in both the WordPress menu and editor because the replacement reused its cached asset URL.
- The editor logo reserved space for the missing replacement icon and therefore displayed only the EVO Tabs wordmark.
- The visible scrollbar was the product-navigation horizontal scrollbar; QA11 incorrectly applied proximity behavior to the outer editor canvas scrollbar.
- QA11 must not be used for continued appearance-control testing.

### QA12 corrective scope

- Publish the official icon under a new filename and append the plugin version to both menu and editor-logo URLs.
- Set an explicit 20-pixel SVG intrinsic size for the WordPress menu and a 30-pixel rendered size for the editor logo.
- Apply the proximity behavior to the shared product-navigation horizontal scrollbar on storefront and editor surfaces.
- Restore the bounded editor canvas scrollbar to its QA10 behavior.

### QA12 — update required after gate execution

- The product-navigation scrollbar gate passed.
- The official Product Navigator artwork replaced the retired eye icon successfully.
- The WordPress navigation version must use a white variant rather than the blue editor variant.
- The editor-logo icon requires the approved 40-pixel sizing.
- Plugin Check reported two missing translator comments and two WooCommerce product-global naming warnings.

### QA13 corrective scope

- Use a separate white official icon asset in the WordPress navigation while retaining the EVO-blue asset in the editor.
- Render the editor icon at 40 pixels and align its grid column to the same width.
- Add the two required translator comments.
- Document and narrowly suppress only the two required WooCommerce `$GLOBALS['product']` assignments.
- Preserve the product-navigation scrollbar behavior that passed QA12.

### QA13 — passed gate

- The tester reported that every QA13 case passed on October 15, 2026.
- The separate white WordPress navigation icon and 40-pixel EVO-blue editor icon passed visual review.
- Plugin Check no longer reported the four QA12 findings, and no replacement finding was reported.
- Dashboard load, save, sticky transition, and product-navigation scrollbar regression checks passed.
- Commit `4c881ea6496d61add889ef400c26824222883b52` is the approved baseline for resuming the appearance-control worksheet.
- No corrective build is required. Continue with the appearance-control worksheet using package `EVO-Tabs-0.6.4.8-P07-QA13.zip`.

### QA13 appearance worksheet — failed and specification revised

- Initial preview, valid save, saved-setting preservation, multiple CSS classes, invalid-class rejection, and the Free/Pro boundary passed.
- Preview error recovery failed because a successful retry did not clear the prior error overlay.
- Color fields generated repeated HTTP 422 requests while the user typed an incomplete value.
- The tester removed navigation-bar background, border, sticky background, and shadow controls from the Free specification.
- Individual tab-control QA was deferred pending a clearer relationship between active indicators and button-tab styling.

### QA14 corrective scope

- Clear the preview error state immediately after a valid retry while preserving the unsaved draft and scroll positions.
- Validate incomplete control values locally, prevent invalid preview/save requests, normalize empty optional values, and accept shorthand hex colors.
- Hide navigation-bar appearance controls, neutralize their resolved Free values, and retain stable storefront CSS classes and hooks.
- Add a Default tab appearance for text plus active indicators and a mutually exclusive Button tabs appearance for tab backgrounds, borders, radius, and padding.
- Order Style groups as Tabs, Layout, and Action button.
- Add a Reset tab styling to default action.
- Rename Custom CSS class to Custom CSS classes and explain that multiple class names are separated by spaces.

### QA14 — update required after gate execution

- Build identity, save, local validation, preview recovery, tab modes, persistence, reset, sticky behavior, overflow behavior, and product switching passed.
- A transparent navigation surface worked as specified but looked visually unfinished while scrolling over page content.
- The tester revised the specification to restore one Navigation background control after Bottom offset so the navigation can match the theme body color.
- Six Custom CSS classes were rejected, but the editor displayed the generic plural validation message rather than a specific five-class limit.

### QA15 corrective scope

- Add Navigation background after Bottom offset with transparent retained as the factory default.
- Apply Navigation background to both normal-flow and sticky navigation states in the editor preview and storefront.
- Keep bar border and shadow controls removed.
- Display 'Limit is up to five class names.' when more than five Custom CSS classes are entered.
- Display 'Enter a valid css class.' for invalid class-name syntax.

### QA15 — passed gate

- The tester reported that every QA15 case passed on October 15, 2026.
- Installation identity, dashboard load, valid save, Navigation background placement, normal-flow rendering, sticky rendering, persistence, transparent mode, and tab-style reset passed.
- Five valid Custom CSS classes saved successfully; the six-class limit, invalid-syntax message, and correction recovery all passed.
- The complete QA14 regression confirmation passed.
- Commit c9f27a6cba6194955e08327c529f475bae94a647 is the approved baseline for continuing the remaining functional-control roadmap.
- No corrective build is required.

### QA16 navigation-content gate — failed

- Baseline loading, destination integrity, label changes, label restoration, visibility, active tracking, and reordered destination integrity passed.
- Moving an item changed its preview position but did not re-enable Publish in the partially refreshed admin interface.
- The comparison product reported every configured section as available, so missing-section isolation failed.
- Testing stopped at AVL-01; AVL-02 and later cases remain blocked until a corrective build passes.

### QA17 corrective scope

- Synchronize Publish availability and the unsaved-status indicator after collection reordering and responsive override removal.
- Establish a selected-product single-product query context during REST preview discovery so WooCommerce and extension tab filters evaluate the correct product.
- Restore the original WordPress query, post, and WooCommerce product globals immediately after discovery.
- Re-run ORD-01, ORD-02, ORD-04, AVL-01, and AVL-02 before resuming the remaining QA16 cases.

### QA17 — passed gate

- The tester reported that every QA17 case passed.
- Reordering immediately enabled Publish, exposed the unsaved state, persisted, and retained destination integrity.
- Missing product sections were isolated correctly in the editor preview and storefront without changing the configured product.
- Labels, visibility, appearance, sticky behavior, overflow, Plugin Check, browser-console, and PHP-log regressions passed.

### QA16 — passed gate

- The remaining extension-supplied section case passed for rename, hide, restore, reorder, and destination retention.
- Product switching preserved the existing unsaved-change confirmation and did not carry drafts between products.
- The QA15 appearance regression passed, completing the Navigation Content Controls Gate.

### QA18 action-button scope

- Complete Configure, Cart, Link, and None modes without changing the approved navigation-content or appearance behavior.
- Order the content controls as CTA mode, CTA label, CTA URL, and CTA target; show URL and target only in Link mode.
- Require a non-empty label for every rendered action and a safe HTTP or HTTPS destination in Link mode.
- Contain every Action-button click inside the editor preview while retaining storefront scrolling and custom-link behavior.
- Verify Configure priority for YITH product configuration, WooCommerce cart fallback, keyboard focus, link target safety, None-mode spacing, color isolation, persistence, and QA16/QA17 regressions.

### QA18 — update required after gate execution

- Every Action-button structure, mode, validation, preview-safety, persistence, appearance, regression, Plugin Check, console, and PHP-log case passed.
- While preparing the non-YITH Configure fallback product, the tester deleted YITH WooCommerce Tab Manager and Smart Tabs.
- Tabs formerly supplied by those deleted extensions remained as unavailable Navigation Items in the admin interface.
- The retained unavailable cards also exposed active reorder controls despite being unavailable.

### QA19 corrective scope

- Record the actual plugin provider from each discovered tab callback instead of classifying every filtered tab as WooCommerce.
- Retain unavailable extension items while their supplying extension remains installed, including when it is inactive.
- Remove missing custom-tab items once the supplying tab extension is no longer installed.
- Preserve unavailable core WooCommerce sections for product-to-product availability testing.
- Disable label, visibility, restore, and reorder controls on every retained unavailable item.

### QA19 — passed gate

- The tester reported that every QA19 case passed.
- Existing extension tabs remained available while their provider was active.
- Deactivated-extension tabs remained visible as unavailable, every editing and reordering control was locked, and reactivation restored them correctly.
- Deleting the supplying extension removed its stale navigation items without requiring a cache clear; the items remained absent after save and reload.
- Product-specific unavailable WooCommerce sections continued to work as approved.
- The complete QA18 Action-button regression passed, closing the QA18 update requirement.
- Navigation content, appearance, sticky behavior, overflow, Plugin Check, browser-console, and PHP-log regressions passed.
- Commit c45ec51ff5ccdc754e801e03f9f2a8d108dcb442 is the approved baseline for continuing the product roadmap.

### QA20 layout and responsive-inheritance scope

- Verify left, center, and right alignment for the complete navigation row, including its Action button.
- Verify navigation height, item spacing, and horizontal padding at their minimum, default, and maximum values.
- Preserve valid zero values instead of replacing them with factory defaults in the storefront or editor preview.
- Verify Desktop values cascade to Tablet and Tablet values cascade to Mobile unless a device override exists.
- Update the responsive field status and expose Reset to inherited immediately after an override is created.
- Remove a reset override from the saved configuration rather than copying its inherited value into the device layer.
- Confirm editor/storefront parity, persistence, and QA15 through QA19 regressions.

### QA20 — failed responsive-override gate

- Installation, identity, valid save, control order, limits, alignment, height, item spacing, and horizontal padding passed.
- Tablet and Mobile fields displayed the inherited values correctly.
- Attempts to create Tablet or Mobile overrides reverted to the inherited values and retained the inherited-status label.
- Testing stopped at RSP-05. RSP-06 through REG-02 remain unapproved until the corrective gate passes.

### QA21 corrective scope

- Determine responsive routing from the registered property device scope instead of depending only on a rendered DOM attribute.
- Allow the active control change event to finish before replacing the Properties panel with its new override status.
- Verify Tablet and Mobile overrides immediately display their saved draft value, device override status, and Reset to inherited control.
- Re-run responsive inheritance, reset, persistence, storefront breakpoint, and QA20 regression cases before continuing the roadmap.

### QA21 — failed responsive-override gate

- Tablet and Mobile override creation continued to fail in version 0.6.5.5.
- The registered-scope routing and deferred panel refresh did not address the underlying state-shape defect.
- WordPress encoded empty `responsive.tablet` and `responsive.mobile` PHP arrays as JSON arrays.
- The JavaScript store attached keyed override properties to those arrays, but JSON cloning discarded every non-index property and restored the inherited value.

### QA22 corrective scope

- Convert an empty WordPress JSON array to a keyed object when a property path requires named Tablet or Mobile fields.
- Preserve true indexed arrays for navigation-item collection paths.
- Verify the exact PHP-to-JavaScript bootstrap shape with `tablet: []` and `mobile: []` before packaging.
- Re-run Tablet/Mobile creation, inheritance, reset, persistence, storefront parity, and prior-regression cases.

### QA22 — passed gate

- The tester reported that every QA22 case passed on November 9, 2026.
- The first Tablet override, remaining Tablet overrides, and Desktop/Tablet isolation passed.
- The first Mobile override, including valid zero values, passed.
- Reset inheritance, publish/reload persistence, storefront breakpoint parity, and saved-reset persistence passed.
- Navigation-item indexed collections remained intact after the store correction.
- QA15 through QA20 regressions passed, and no new Plugin Check, browser-console, or PHP-log findings were reported.
- Commit `99e6dd6809f81ba2c74292b1595a95b7d2d3b314` is the approved baseline.
- QA20 is complete. Continue with the Indicator controls.

### QA23 indicator-control scope

- Verify Underline, Pill, Bar, and None in the editor preview and storefront.
- Show only the controls that affect the selected indicator: color for Underline, Pill, and Bar; thickness for Underline and Bar; bottom offset for Underline only.
- Refresh the contextual control set immediately without moving the outer admin page or losing the draft.
- Restrict indicator decoration and spacing to product-section tabs so the Action button is unchanged.
- Use a tinted Pill surface so matching indicator and active-text colors do not make the active label disappear.
- Preserve hidden indicator values across mode changes, publishing, reload, and Button-tabs isolation.
- Re-run layout, responsive inheritance, tab appearance, sticky, overflow, Plugin Check, console, and PHP-log regressions.

### QA23 — passed gate

- The tester reported that every QA23 case passed on November 9, 2026.
- Underline, Pill, Bar, None, and Button-tabs control isolation passed.
- Underline thickness and offset limits, Pill readability, Bar Action-button isolation, and None rendering passed in the editor preview and storefront.
- Local numeric validation, shorthand color normalization, recovery, mode-value persistence, and Reset tab styling passed.
- Desktop, Tablet, and Mobile layout inheritance; navigation content; tab appearance; Action-button modes; sticky behavior; overflow; Plugin Check; browser-console; and PHP-log regressions passed.
- No corrective build is required. Version `0.6.5.7` and commit `97c0b77cc06faa239199cd197cfa8b05ce3e9e31` are the approved Indicator-controls baseline.
- Continue with the remaining Behavior controls, beginning with responsive overflow modes.

### QA24 responsive-overflow scope

- Order the Responsive controls as Desktop, Tablet, and Mobile and label the available modes Wrap, Scroll, and Menu.
- Verify each saved device mode is selected from the actual editor-preview device rather than the width of the Properties panel.
- Verify Wrap exposes every navigation item without horizontal clipping.
- Preserve the approved proximity scrollbar and complete horizontal access in Scroll mode.
- Render a translated Product sections toggle for Menu mode with accurate `aria-controls` and `aria-expanded` state.
- Bound long vertical menus, close them after section or Action-button activation, dismiss them on outside click or Escape, and return focus only after dismissing an open menu.
- Remove runtime event handlers during preview reinitialization so repeated device and mode changes do not duplicate activation.
- Re-run navigation destinations, Action-button modes, sticky transitions, layout inheritance, indicator behavior, Plugin Check, console, and PHP-log regressions.

### QA24 — update required

- Responsive device routing, storefront breakpoints, Wrap, Scroll, Menu interaction, persistence, sticky behavior, Plugin Check, browser-console, and PHP-log cases passed.
- The tester requested Menu button appearance controls before approving the responsive-overflow segment.
- Limit the follow-up controls to a shared Menu button background and shared Menu button text/disclosure color.

### QA25 menu-button appearance scope

- Show a Style › Menu group only when Desktop, Tablet, or Mobile overflow is set to Menu.
- Limit the group to Menu button background and Menu button text/icon color.
- Keep both controls shared across devices and preserve the existing navigation, tab, menu-panel, and Action-button styles.
- Apply the selected colors to the closed and open Menu button in both the editor preview and storefront.
- Use the configured text color for the label, disclosure icon, and keyboard-focus outline.
- Preserve transparent-background support, color validation, publish/reload persistence, and every approved QA24 Menu interaction.

### QA25 — failed usability gate

- Menu color validation, persistence, QA24 interactions, other overflow modes, sticky behavior, layout, indicators, Plugin Check, browser-console, and PHP-log regressions passed.
- Desktop Menu mode could not be selected for editing, which blocked access to Style › Menu.
- Scroll content and the Menu button could render against the preview edge when responsive Horizontal padding was zero.
- A long Menu list could not be scrolled within the editor preview, leaving later items and the Action button unreachable.
- The `text/icon` wording did not identify the disclosure chevron clearly enough.

### QA26 menu usability corrective scope

- Selecting the Menu button in the editor must select Sticky Navigation and reveal Style › Menu while the same click still opens or closes the menu.
- Scroll and Menu overflow modes must retain a minimum 16 px safe gutter even when responsive Horizontal padding is set to zero.
- The open Menu list must be bounded to 360 px or 60 percent of the dynamic viewport, whichever is smaller, and remain scrollable by wheel, touch, and keyboard focus.
- The Action button must remain reachable inside a long Menu list.
- Label the shared color control `Menu button text and chevron color` so the affected disclosure mark is explicit.
- Re-run QA24 Menu interaction, QA25 appearance, sticky, layout, indicator, Action-button, Plugin Check, console, and PHP-log regressions.

### QA26 — passed gate

- The tester reported that every QA26 case passed on November 24, 2026.
- One-click Menu selection and opening, close-state selection retention, Scroll and Menu safe gutters, and editor/storefront long-list scrolling passed.
- Wheel, touch, scrollbar, keyboard-focus reveal, reverse traversal, Escape focus return, and Action-button reachability passed.
- The exact two-control Menu group, explicit chevron wording, color isolation, persistence, and editor/storefront parity passed.
- QA24 and QA25 Menu behavior; Wrap; sticky; responsive inheritance; tabs; indicators; navigation items; Action-button modes; Plugin Check; browser-console; and PHP-log regressions passed.
- Version `0.6.6.0` and commit `74ef3aada4332a76d2a3f866a9ae9efc5da3820d` are the approved responsive-overflow and Menu baseline.
- Continue with Accessibility focus controls.

### QA27 accessibility-focus scope

- Present the control as `Keyboard focus destination` under Behavior › Advanced.
- Label its three choices `Section heading`, `Section panel`, and `Keep focus on navigation` instead of exposing stored configuration values.
- Explain that the setting applies only to keyboard activation and pointer activation retains focus on the navigation item.
- Move keyboard focus to the first destination heading in Section heading mode, adding a temporary `tabindex="-1"` only when required.
- Move keyboard focus to the destination section container in Section panel mode without discarding a tabindex already supplied by the theme or extension.
- Keep focus on the activated navigation link in Keep focus on navigation mode; after Menu mode hides the activated link, return focus to the visible Menu button.
- Preserve pointer focus on the activated link in every mode and default unknown saved values to Section heading.
- Verify editor/storefront parity, persistence, temporary-tabindex cleanup, navigation destinations, Menu behavior, sticky behavior, Plugin Check, browser console, and PHP log.

### QA27 — passed gate with separate lifecycle finding

- The tester reported that every QA27 case passed on November 28, 2026.
- Install, upgrade retention, valid save, control labels, option order, guidance, and shared device scope passed.
- Section heading, missing-heading fallback, Section panel, Keep focus on navigation, and pointer-isolation behavior passed in the editor and storefront.
- Temporary tabindex cleanup, existing tabindex preservation, persistence, product-switch protection, Wrap, Scroll, Menu, and visible-focus handling passed.
- Navigation controls, Action-button modes, responsive inheritance, tabs, indicators, sticky modes, overflow, Menu interaction, Plugin Check, browser-console, and PHP-log regressions passed.
- Version `0.6.6.1` and commit `60a5bfb609f9eaa174e3acb381bdf087b7c2a62c` are the approved accessibility-focus baseline.
- During FCS-01, the tester reported that individually deleted YITH tabs remained as unavailable Navigation Items while the YITH plugin was still installed.
- This does not fail the accessibility gate, but it exposes an extension lifecycle gap not covered by QA19, which tested deleting the supplying plugin rather than deleting an individual tab record.
- Pause the remaining roadmap for a narrow QA28 deleted-extension-tab lifecycle correction.

### QA28 deleted-extension-tab lifecycle scope

- Hide YITH and Smart Tabs items from Navigation Items whenever their provider does not currently supply the tab to the selected product.
- Apply the hidden state when the provider is inactive, deleted, the individual tab is deleted, or a valid tab is not assigned to the selected product.
- Keep dormant settings internally while the provider remains installed so reactivation can recover saved label, visibility, order, and destination.
- Permanently discard stale settings when the supplying plugin is deleted.
- Keep visible-item reorder controls aligned even when dormant provider records remain between visible items internally.
- Keep core WooCommerce product-specific sections protected.
- Verify editor, preview, storefront, product switching, extension reactivation, Plugin Check, browser console, and PHP log.

### QA28 — passed gate

- The tester reported that every QA28 case passed on November 28, 2026.
- YITH and Smart Tabs items disappeared when their provider was inactive or deleted, when an individual tab was deleted, and when a valid tab was not assigned to the selected product.
- Reactivation restored valid provider tabs with their saved EVO label, visibility, order, and destination without duplicates.
- Dormant provider records did not introduce invisible reorder positions.
- Core WooCommerce unavailable-section behavior, QA27 accessibility behavior, navigation controls, appearance, Plugin Check, browser-console, and PHP-log regressions passed.
- Version `0.6.6.2` and commit `844be7fe0cd0e1128b8ee44612327dac2d86f713` are the approved extension lifecycle baseline.
- Continue with the release-readiness roadmap, beginning with legacy EVO Product Navigator coexistence.

### QA29 legacy coexistence scope

- Detect the retired EVO Product Navigator 0.2.0 plugin without changing its files, activation record, or data.
- Suppress its `plugins_loaded` bootstrap before it registers its renderer and asset callbacks.
- Defensively remove its historical renderer and asset callbacks if another integration initialized it early.
- Keep EVO Tabs as the only storefront navigator and the owner of its current asset handles.
- Display a warning to administrators while the retired plugin remains active, without automatically deactivating it.
- Confirm that version 0.2.0 has no configurable options requiring migration; EVO Tabs settings remain authoritative and unchanged.
- Confirm that deactivating or deleting the retired plugin removes the warning and does not change EVO Tabs configuration.
- Verify that deactivating EVO Tabs allows a still-active legacy plugin to operate normally on the next request.
- Re-run extension discovery, navigation, sticky, overflow, accessibility, Plugin Check, browser-console, and PHP-log regressions.

## Content controls

| ID | Control | Isolated action | Expected result | Initial result | Evidence | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| CT-01 | Tab label | Rename one discovered section and save | Only its EVO navigation label changes; the WooCommerce section remains connected | NOT RUN |  |  |
| CT-02 | Show in navigation | Hide one middle section and save | Item disappears; its content remains; active tracking skips it | NOT RUN |  |  |
| CT-03 | Restore label | Rename, then restore one label | Original discovered label returns | NOT RUN |  |  |
| CT-04 | Move up | Move one middle item up | Item moves exactly one position and retains its destination | NOT RUN |  |  |
| CT-05 | Move down | Move one middle item down | Item moves exactly one position and retains its destination | NOT RUN |  |  |
| CT-06 | Unavailable item | Open a product missing a previously managed section | Item is marked unavailable and cannot be edited or rendered | NOT RUN |  |  |

## Layout controls

Run each device-capable control once on Desktop, once as a Tablet override, and once as a Mobile override. Verify reset inheritance separately.

| ID | Control | Isolated action | Expected result | Initial result | Evidence | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| LY-01 | Alignment | Test left, center, and right | Entire navigation row, including CTA, uses the selected alignment | NOT RUN |  |  |
| LY-02 | Height | Test 40, 56, and 120 px | Navigation minimum height matches each valid value without clipping | NOT RUN |  |  |
| LY-03 | Item spacing | Test 0, 32, and 96 px | Gap between adjacent items matches the selected value | NOT RUN |  |  |
| LY-04 | Horizontal padding | Test 0, 24, and 96 px | Left and right internal spacing matches the selected value | NOT RUN |  |  |
| LY-05 | Tablet inheritance | Set Desktop value with no Tablet override | Tablet reports and renders the Desktop value | NOT RUN |  |  |
| LY-06 | Mobile inheritance | Set Tablet value with no Mobile override | Mobile reports and renders the Tablet value | NOT RUN |  |  |
| LY-07 | Reset to inherited | Create and then reset a device override | Override is removed rather than copied; inherited value returns | NOT RUN |  |  |

## Appearance controls

| ID | Control | Isolated action | Expected result | Initial result | Evidence | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| AP-01 | Default tab appearance | Select Default | Tabs use transparent surfaces and the selected active indicator; stored button values remain inactive | NOT RUN |  |  |
| AP-02 | Inactive text color | Set a distinct valid hex color | Only inactive item text changes | NOT RUN |  |  |
| AP-03 | Active text color | Set a distinct valid hex color | Only the active item text changes | NOT RUN |  |  |
| AP-04 | Button tabs appearance | Select Button tabs | Button controls replace indicator controls and the active indicator is disabled | NOT RUN |  |  |
| AP-05 | Navigation background | Set transparent and then a theme-matched color | Entire navigation surface uses the selected value in normal and sticky states | NOT RUN |  |  |
| AP-06 | Tab background | Set a distinct valid color | Every section tab changes without changing the navigation surface or CTA | NOT RUN |  |  |
| AP-07 | Tab hover background | Set a distinct valid color and hover/focus tabs | Only the interacted tab displays the hover surface | NOT RUN |  |  |
| AP-08 | Active tab background | Set a distinct valid color and activate sections | Only the current section tab displays the active surface | NOT RUN |  |  |
| AP-09 | Tab border | Set color and test 0, 1, and 8 px | Section tabs display the configured border; the bar and CTA remain unchanged | NOT RUN |  |  |
| AP-10 | Tab border radius | Test 0, 8, and 48 px | Section-tab corners match each value without clipping focus | NOT RUN |  |  |
| AP-11 | Tab horizontal padding | Test 0, 12, and 48 px | Section-tab horizontal spacing changes without altering navigation padding | NOT RUN |  |  |
| AP-12 | Reset tab styling | Customize both modes, then reset | Default appearance and factory tab values return without changing Layout or CTA settings | NOT RUN |  |  |
| AP-13 | Custom CSS classes | Save up to five valid space-separated names, then enter six and one invalid name | Valid names save; six names show the five-class limit; invalid syntax shows the singular class message | NOT RUN |  |  |

## Indicator controls

| ID | Control | Isolated action | Expected result | Initial result | Evidence | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| IN-01 | Underline | Select underline and activate multiple items | Active item displays one underline | NOT RUN |  |  |
| IN-02 | Pill | Select pill and activate multiple items | Active item displays one filled rounded indicator | NOT RUN |  |  |
| IN-03 | Bar | Select bar and activate multiple items | Active item displays one vertical bar | NOT RUN |  |  |
| IN-04 | None | Select none | No indicator renders; active text state remains identifiable | NOT RUN |  |  |
| IN-05 | Indicator color | Set a distinct valid hex color | Active indicator uses the selected color in underline, pill, and bar modes | NOT RUN |  |  |
| IN-06 | Indicator thickness | Test 1 and 8 px | Underline and bar thickness match the selected value | NOT RUN |  |  |
| IN-07 | Bottom offset | Test -12, 0, and 24 px | Underline moves vertically as configured without clipping unexpectedly | NOT RUN |  |  |

## Action button controls

| ID | Control | Isolated action | Expected result | Initial result | Evidence | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| CTA-01 | Configure mode with YITH | Activate CTA on a configured product | Scrolls to the YITH configuration destination; keyboard activation moves focus | NOT RUN |  |  |
| CTA-02 | Configure fallback | Activate CTA without YITH | Scrolls to the WooCommerce cart form/button | NOT RUN |  |  |
| CTA-03 | Cart mode | Activate CTA | Scrolls to the WooCommerce cart form; keyboard activation focuses Add to Cart | NOT RUN |  |  |
| CTA-04 | Link same tab | Enter a valid URL and select `_self` | CTA opens the exact URL in the same tab | NOT RUN |  |  |
| CTA-05 | Link new tab | Enter a valid URL and select `_blank` | CTA opens the exact URL in a new tab with safe rel attributes | NOT RUN |  |  |
| CTA-06 | Invalid or empty link | Select Link with no valid URL | Invalid value cannot save; empty link CTA does not render | NOT RUN |  |  |
| CTA-07 | None mode | Select None | CTA is absent and navigation spacing remains valid | NOT RUN |  |  |
| CTA-08 | Label | Change the CTA label and save | New label appears without changing behavior | NOT RUN |  |  |
| CTA-09 | Background color | Set a distinct valid hex color | CTA background changes and persists | NOT RUN |  |  |
| CTA-10 | Text color | Set a distinct valid hex color | CTA text color changes and persists | NOT RUN |  |  |

## Sticky controls

| ID | Control | Isolated action | Expected result | Initial result | Evidence | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| ST-01 | Sticky disabled | Turn sticky off and scroll beyond navigation | Navigation remains in document flow | NOT RUN |  |  |
| ST-02 | Sticky enabled | Turn sticky on and scroll beyond navigation | Navigation fixes below the detected header without a layout jump | NOT RUN |  |  |
| ST-03 | Sticky offset | Test negative, zero, and positive values | Final top offset reflects configured adjustment and never moves above viewport zero | NOT RUN |  |  |
| ST-04 | Always mode | Scroll down and up past the mount point | Navigation remains sticky while past its mount point | NOT RUN |  |  |
| ST-05 | Scroll-up mode | Scroll down past the mount point, then reverse direction | Navigation stays released while scrolling down and sticks while scrolling up | NOT RUN |  |  |
| ST-06 | After-hero mode | Test Free placement and an above-hero adapter fixture | Navigation cannot stick until the complete product hero has passed | NOT RUN |  |  |
| ST-07 | Header detection | Test with no fixed header and with a fixed/sticky header | Navigation clears the live header and configured offset | NOT RUN |  |  |

## Overflow controls

Run each mode independently at desktop, tablet, and mobile widths. Use the 12-section product.

| ID | Control | Isolated action | Expected result | Initial result | Evidence | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| OF-01 | Wrap | Select Wrap for the active device | Items wrap to additional rows; no horizontal scroll or clipping | NOT RUN |  |  |
| OF-02 | Scroll | Select Scroll for the active device | Items remain on one row and all labels are horizontally reachable | NOT RUN |  |  |
| OF-03 | Menu closed | Select Menu | A labeled Product sections button replaces the expanded row | NOT RUN |  |  |
| OF-04 | Menu open | Open the menu | All labels and CTA are visible in an accessible vertical list | NOT RUN |  |  |
| OF-05 | Menu keyboard | Operate with Tab, Enter/Space, and Escape | Toggle reports expanded state; Escape closes and returns focus | NOT RUN |  |  |
| OF-06 | Menu dismissal | Click outside, select a section, and resize out of Menu mode | Menu closes in each case without leaving hidden focus targets | NOT RUN |  |  |
| OF-07 | Device selection | Set different modes for desktop, tablet, and mobile | Correct mode activates at each configured breakpoint | NOT RUN |  |  |

## Accessibility focus controls

Execute navigation with the keyboard. Pointer activation must retain focus on the navigation link for all three cases.

| ID | Control | Isolated action | Expected result | Initial result | Evidence | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| AX-01 | Heading | Keyboard-activate a section | Focus moves to the first heading in the destination | NOT RUN |  |  |
| AX-02 | Panel | Keyboard-activate a section | Focus moves to the destination section container | NOT RUN |  |  |
| AX-03 | None | Keyboard-activate a section | Page scrolls but focus remains on the navigation link | NOT RUN |  |  |

## Completion record

- QA started:
- QA completed:
- Tester:
- Total PASS:
- Total FAIL:
- Total BLOCKED:
- Corrective branch created only after baseline completion:
- Corrective issue or commit mapping:

