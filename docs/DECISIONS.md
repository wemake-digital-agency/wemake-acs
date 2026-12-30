# Wemake Accessibility - Decisions

Newest on top. Never delete an entry; mark replaced ones `Status: superseded by <date> <title>`.

## 2026-12-30 - Only three colors in the settings

Decided by: Lev (call of 2026-12-30), approved by Vitalii
Context: The settings page let an admin choose five colors one by one.
Decision: The button, its icon and the tools have a color field. The popup and its text don't: they change only together, with a ready-made set.
Why: With any color of the popup and the text the panel can become ugly and unreadable, and it is the one place on the site that has to be accessible.
Affects: `hidden` on `popup_color` and `text_color` in `wmacs_get_options()`. Both are still saved, as hidden fields, so sites that chose their own colors before keep them and the sets can change them. The sample page of the preview says "Demo text", so nobody thinks that the site itself changes.
Status: active
Task: https://task.nexfield.day/t/t_1fac9c27c6c949bfbad0

## 2026-12-30 - The plugin must not change or slow down a site

Decided by: Vitalii
Context: The plugin is on many sites that we don't manage, with any theme.
Decision: While a visitor has not turned a tool on, the plugin changes nothing on the page outside its own block and costs next to nothing. All names have the prefix of the plugin.
Why: A site that breaks or gets slower after an update is worse than any new tool.
Affects: No rule for the page itself in `widget.css` (it goes to `modes.css`, which loads on demand), no `:is()` for elements there, no global variables, no generic class or attribute names, no libraries. Two exceptions, both on purpose: the focus frame after the visitor pressed Tab, and `tabindex="-1"` on the links in copies of carousel slides.
Status: active
Task: https://task.nexfield.day/t/t_1fac9c27c6c949bfbad0

## 2026-12-29 - The button: a tab with curved edges

Decided by: Vitalii
Context: Several shapes and icons were drawn for the new button.
Decision: A tab that grows out of the screen edge with curved edges, a soft shadow and no light outline. The icon stays the thin standing person.
Why: Vitalii's choice from the variants; the light outline looked odd on real pages.
Affects: `assets/css/widget.css` (the button and its `::before` / `::after`), `person` in `wmacs_icon()`. The focus ring for the keyboard is not the outline that was removed: it stays.
Status: active
Task: https://task.nexfield.day/t/t_1fac9c27c6c949bfbad0

## 2026-12-29 - The plugin is fully our own product

Decided by: Lev and Vitalii (call of 2026-12-29); the new design - Vitalii
Context: The repository held third-party parts (jQuery, the Spectrum color picker, the Ploni font, icon fonts), and the widget itself did not work from the keyboard.
Decision: Widget, script, icons, cursors and settings page are written by us, without third-party libraries or fonts. The "Powered by" link to www.wemake.co.il stays, without `nofollow`: backlinks are the reason the plugin exists. The license stays GPL2.
Why: One product we own and can change, that passes the accessibility checks it is sold for.
Affects: Don't add libraries or fonts to the plugin. Themes can still move the widget (`#wemake-plg-acs-frontend`), but not restyle its inside. Proactive updates only on our own clients' sites and only where nothing breaks; the list is not kept in this public repository.
Status: active
Task: https://task.nexfield.day/t/t_1fac9c27c6c949bfbad0

## 2026-11-25 - Updates through the Wemake update server, old copies included

Decided by: Vitalii
Context: The plugin is free and installed on many sites we don't manage. Copies updated in three different ways: 1.61-1.62.1 straight from the latest GitHub release (their own GitHub updater), 1.45-1.56 through the old repository.wemake.co.il updater (an admin's click on the Plugins screen; none had moved past 1.56), 1.22 and older not at all.
Decision: From 1.63 the plugin ships the shared Wemake update client (`inc/class-wemake-update-client.php`) with the `Update URI` header, like the other Wemake plugins; the GitHub updater and the old updater are removed. Releases are built by `.github/workflows/release.yml` from a `v*` tag, published only after `wemake-acs.zip` is attached. The update server offers the latest release to old copies too: 1.61-1.62.1 get it through their GitHub updater, 1.45-1.56 through `update.php` (`WM_UPDATE_FROM_GITHUB`). Vitalii: every site must be able to update by itself, without manual work on our side. WordPress auto-updates are not forced on: a bad release would reach every site at once.
Why: One safe update path for all copies, so sites we don't manage keep getting new versions; installs recorded on the update server.
Affects: The repository stays public and the release asset stays `wemake-acs.zip` (download link and copies 1.61-1.62.1). Every release needs a tag that matches the `Version` header and `WMACS_PLUGIN_VERSION`. Removing `wemake-acs` from `WM_UPDATE_FROM_GITHUB` or `WM_CLIENT_UPDATES` stops updates for old copies or for 1.63+. The `wmacs_l` option checks are left as they are; the old updater set that option, so it now keeps its last value.
Status: active
Task: https://task.nexfield.day/t/1f244bcb-0313-55f0-8ec7-53ab75b7acfb
