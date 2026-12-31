# Wemake Accessibility - Changelog

Releases and other changes, newest on top. Every entry: What, Why, Verify, Rollback, Task.
Versions before 1.62.1 have no entries here; see the git history.

## 2026-12-31 - 1.64.2: "Stop animations" works on phones

What:
- Videos of the theme stop on a phone too. A video that started within a second after a touch counted as started by the visitor and was never stopped. On a phone every scroll begins with a touch, and themes start their videos when they come into view. Now only a real click counts (`startedByVisitor()` in `assets/js/widget.js`), not a touch or a key that scrolls and not a click made by a script; a video that has played by itself before needs the click on it or on a button over it.
- Turning the tool on stops everything that moves at that moment, also a muted or looped video that the visitor started earlier. What the visitor starts after that plays.
- Endless Lottie animations stop (the global `lottie` or `bodymovin`). One that plays once is left alone: it ends by itself, and a page can wait for its end.
- The "Powered by WeMake" line of our themes (`.wm-poweredby`) stands still, all letters visible, without the jumping dot (`assets/css/modes.css`).
Why: Found on a phone: the banner video of a site kept playing with "Stop animations" on. With a mouse it stopped, because a wheel is not a touch.
Verify: On a phone open a page with a banner video, scroll down and back up, turn "Stop animations" on: the video stands, also after more scrolling. Tested with real touch events in Chrome with a phone profile: a page with videos, a slider, running lines and Lottie, before and after the fix; the same touches in WebKit with imitated playback (this build can't play video). Before the release also checked by hand on a real phone, on a live site. Not tested: iPhone and Android separately.
Rollback: Publish a release with the previous code and a higher version.
Task: https://task.nexfield.day/t/t_1fac9c27c6c949bfbad0

## 2026-12-30 - 1.64.1: new file addresses with every version

What: The styles and scripts of the plugin (button and panel, settings page) are loaded with their own parameter, `?wmacs=<plugin version>`, instead of `?ver=` (`wmacs_asset_url()` in `inc/widget.php`). No other code changes.
Why: A theme can write its own version into `?ver=` for every file; our themes do. The address then stays the same after an update of the plugin, and a browser that keeps files for months shows the new HTML with the old style. After the update to 1.64 the settings page looked broken until the browser cache was cleared. The panel was safe in 1.64 because its files had new names, but not in the versions after it.
Verify: View source of a page: `.../wemake-acs/assets/css/widget.css?wmacs=1.64.1`. Tested on a scratch WordPress with a filter that does the same as our themes and with files that browsers keep for 120 days: 1.63.2 -> 1.64 gives the broken settings page, 1.63.2 -> 1.64.1 and 1.64 -> 1.64.1 the right one, without clearing anything.
Rollback: Publish a release with the previous code and a higher version.
Task: https://task.nexfield.day/t/t_1fac9c27c6c949bfbad0

## 2026-12-30 - 1.64: own widget, new design

What:
- New button and panel (`inc/widget.php`, `assets/css/widget.css`). Everything works from the keyboard: real buttons with names and pressed states, Esc closes, focus returns to the button, the closed panel is out of the Tab order. The "Powered by" link to www.wemake.co.il stays and has a text name now (it was an SVG without one).
- The button is a tab at the screen edge (48x56 px) with curved edges and a soft shadow, without an outline. On a background of exactly the button's color only the shadow and the icon show it: change the button color there.
- New script without jQuery (`assets/js/widget.js`). Text size 100-200% is measured from the original size (nested em sizes were enlarged twice), without the theme's transitions: a size read in the middle of one made the text grow with every click; text that the page adds later (a mini cart, "load more") gets the size and the colors too; the choice is kept in localStorage between visits and applied in `<head>`, so pages don't flash.
- Text size has a slider between "minus" and "plus", like the brightness of a phone: any place on the bar works, steps of 5% (the buttons too, they were 20%), arrow keys, Home and End. No handle is drawn, the cursor ("grab") says that the bar can be dragged. It is there when both text size tools are on; with one of them only its button stays. The big cursors are big over the panel too.
- Text size on long pages: the measured size stays in `data-wmacs-size`, so the next steps only write new sizes and don't measure the page again. From 1000 elements the panel answers first and the text follows; quick clicks are done together. 9100 elements, before and after: the panel answers in 400-900 and about 30 ms (the first click up to 150), the text is ready in 350-850 and 200-450 ms (the first click 400-650).
- Display modes rewritten: classes are on `<html>` (they were on `<body>`), grayscale and reverse contrast are one filter on `<html>`, icon fonts survive "Readable font", and very heavy headings get Arial Bold in it (Arial Black has no Hebrew). The contrast modes keep menu buttons, icons and picture banners visible.
- New tools: "Text spacing" (the values of WCAG 1.4.12; no letter spacing in Arabic, where it breaks words) and "Stop animations" (CSS animations, autoplay videos, Owl Carousel, Slick, Swiper, FlexSlider; what it can't stop is in the README). They are on after an update.
- New setting: the page of the accessibility statement. The panel links to it, in the language of the page with WPML or Polylang. No page chosen - no link.
- The panel and the settings page are also in Russian and Arabic. On a site with Polylang the panel follows the language of the page. A Contact Form 7 form in another language on the page doesn't change the language of the panel. The Arabic texts were not checked by a native speaker yet.
- The script no longer takes all links of Owl Carousel and bxSlider out of the Tab order, only the copies of slides.
- Removed: bundled jQuery 3.4.1, the Spectrum color picker, the Ploni and icon fonts, Sass sources (the CSS is edited directly), unused functions with a developer's IP address. Icons and cursors are drawn for the plugin.
- Settings page: live preview with the real button and panel, for a computer and a phone, before anything is saved; three ready-made sets of colors besides the default one; a "Powered by" link to www.wemake.co.il at the top and in the footer of the sample page; switches with the icons of the tools; visibility and position of a device in one card; the save button is in a bar at the top that stays on the screen, with a note when there are unsaved changes.
- Settings page: three colors can be chosen - the button, its icon and the tools. The colors of the popup and its text come only with a ready-made set; a site that chose its own before keeps them until it picks a set. The sample page of the preview says that it is a demo.
- Settings page: WordPress look, the browser's color field, a warning about colors with too little contrast. Opening the page no longer writes settings (it used to turn the widget off on mobile).
- Colors: a site whose five stored colors are the old defaults gets the new defaults; chosen colors stay. As before, "Tools" colors only the icons and the statement link; what is switched on has the color of the button.
- The first request after an update clears the page cache (WP Rocket, LiteSpeed, W3 Total Cache, WP Super Cache, Wemake Cache). WP Rocket: the script is not delayed and "Remove unused CSS" leaves the plugin's styles alone.
- The style and the script have new file names, and the widget resists the rules of the old style. With an old copy left in a browser, in Rocket's used CSS or linked by a theme, the new panel was off the screen or broken.
- A visitor who doesn't use the panel pays almost nothing: the styles of the display modes are a separate file (`assets/css/modes.css`) that loads when the panel opens or when there is a saved choice, and the observer of late content starts with the first tool. A browser compares the rules of the modes with every element also while no mode is on, which doubled the time of a full style recalculation (1600 elements: 35 ms instead of 15; now about 5 ms, whatever the size of the page). On the server: one database query instead of three.
- Every class, id, attribute, function, option and handle has the prefix of the plugin. `active`, `show-for-pc`, `show-for-mob`, `-pos-*` and `data-action` on the widget are now `wm-plg-acs-open`, `wm-plg-acs-show-*`, `wm-plg-acs-pos-*` and `data-wmacs-action`: a script of a theme that looks for `.active` or `[data-action]` doesn't touch the panel.
- Sites updated from an older version still get jQuery on the front end, because a theme may rely on it (option `wmacs_keep_jquery`); new installs don't.
- The plugin works from a folder with any name. `release.yml`: no `lib` folder in the zip.
Why: Decision 2026-12-29 "The plugin is fully our own product".
Verify: Open a page, Tab to the button, Enter, walk through the panel, Esc. Try each mode and "Reset". Tested on a scratch WordPress 7.0 (PHP 8.3, Hebrew, English, Russian and Arabic) in Chrome: update over 1.63.2 with old settings, new install, renamed folder, every button position, 320 px, 200% zoom, text spacing, axe WCAG A/AA; PHP lint on 7.4 and 8.3; the new files tried on the live pages of a few sites in a local browser. Updated from 1.62 on local copies of three sites (two of them WooCommerce shops) and clicked through with real clicks, 1280 and 375 px, together with the live home pages of five sites, and on a QA site behind LiteSpeed Cache. Also in WebKit 27, Firefox (mouse), emulated iPhone 15 and Pixel 7 (touch), the settings page in four languages, with Polylang in four languages (panel and statement link), and updated from an older zip with the WordPress upgrader. Not tested: screen readers, a real iPhone, WP Rocket (cache and "Remove unused CSS"), WPML, PHP 5.6, the update through the update server.
Rollback: Publish a release with the previous code and a higher version. Options added: `wmacs_version`, `wmacs_keep_jquery`, `wmacs_text_spacing`, `wmacs_stop_motion`, `wmacs_statement_page`; older versions ignore them.
Task: https://task.nexfield.day/t/t_1fac9c27c6c949bfbad0

## 2026-12-23 - 1.63.2: version in the address of the front-end script

What: `inc/frontend.php`: `assets/js/wemake-acs.js` is loaded with `?ver=<plugin version>`, like the CSS (was loaded without a version). Version 1.63.2. No other code changes.
Why: The script had the same address in every release, so a CDN or a browser that keeps scripts for a long time went on serving the old file after an update. The new HTML and CSS then met the old script: the accessibility button was visible, but a click did not open the panel. Seen after an update from 1.49 to 1.63.1 behind Cloudflare, on pages that WP Rocket does not optimize (cart, 404, logged-in users).
Verify: View source of a page without script minification: the address is `.../wemake-acs/assets/js/wemake-acs.js?ver=1.63.2`, and the button opens the panel. On a site with WP Rocket clear its whole cache first (see README "Updating a site by hand").
Rollback: Publish a release with the previous code and a higher version.
Task: -

## 2026-11-25 - 1.63.1: update notice visible on the Plugins screen

What: `assets/css/admin.css` and `assets/css/admin.sass`: removed the old updater's rules for `#wemake-acs-update` (`.notice > p {display: none}` and friends). Version 1.63.1.
Why: The admin CSS loads on every wp-admin page, and WordPress gives the standard update row of this plugin the same id `wemake-acs-update`. With the old updater gone the rules hid WordPress' own text "There is a new version of Wemake ACS available ... update now", so the Plugins screen showed an empty yellow bar (seen on goosto.co.il with Tools 2.64 → 2.64.1). Dashboard > Updates and auto-updates were not affected.
Verify: On a site with 1.63.1 installed, the next update shows "There is a new version ... update now" under the plugin on the Plugins screen. Copies on 1.63 and older still show the empty bar for this one update (their own CSS is loaded): update them from Dashboard > Updates.
Rollback: Publish a release with the previous code and a higher version.
Task: https://task.nexfield.day/t/1f244bcb-0313-55f0-8ec7-53ab75b7acfb

## 2026-11-25 - 1.63: updates through the Wemake update server

What:
- Shared update client (`inc/class-wemake-update-client.php`, started for every request in `wemake_acs.php`) and the `Update URI` header. Removed the GitHub updater (`inc/admin_update_plugin_github.php`), the old updater (`inc/admin_update.php`, `inc/action.php`, the update code in `assets/js/admin.js` and the `wmacs_language` script in `inc/admin.php`). Version 1.63.
- `inc/frontend.php`: removed the old updater's maintenance mode (it showed "Briefly unavailable" on the whole site while the option `wmacs_maintenance_on` was set).
- `inc/action.php` turned PHP error display on for every AJAX request of the site (`WMACS_AJAX_DEBUG`); the file and the constant are gone.
- `inc/admin.php`: the settings form checks a WordPress nonce and saves only allowed values (checkbox, listed radio options, color values).
- Release workflow `.github/workflows/release.yml` (tag-based, draft first, asset `wemake-acs.zip`) instead of `plugin-release.yml`. README rewritten, docs added. Personal email removed from the file header.
Why: Decision 2026-11-25 "Updates through the Wemake update server, old copies included".
Verify: After the tag `v1.63` the GitHub release has `wemake-acs.zip` with the top folder `wemake-acs/`, and the download link returns 1.63. Tested locally (WordPress 7.0, PHP 8.3, the update server code with `wemake-acs` in both lists): the real 1.56 old updater (same code as 1.51) got 1.63 from `update.php`, removed its old files, the plugin stayed active and the widget shows on the front end; 1.62.1 with its GitHub updater installed 1.63 from the release zip; 1.63 then updated to newer versions through the update server with "Update now" and with WordPress auto-update; the settings form without a nonce stops with "The link you followed has expired", with a nonce it saves and replaces a bad color with the default. PHP lint on 7.4 and 8.3.
Rollback: Publish a new release with the previous code and a higher version (e.g. 1.63.1); on the update server remove `wemake-acs` from `WM_UPDATE_FROM_GITHUB` and `WM_CLIENT_UPDATES` to stop offering releases.
Task: https://task.nexfield.day/t/1f244bcb-0313-55f0-8ec7-53ab75b7acfb

## 1.62.1 - release asset name

What: The release asset is always named `wemake-acs.zip` (was `wemake-acs-<tag>.zip`), so the permanent `releases/latest/download/wemake-acs.zip` link works. No plugin code changes.
Why: The download link in the form email on wemake.co.il/acs-plugin/.
Verify: https://github.com/wemake-digital-agency/wemake-acs/releases/latest/download/wemake-acs.zip downloads the zip.
Rollback: Not needed.
Task: -
