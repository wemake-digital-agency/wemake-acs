<?php

if (!defined('WMACS_ABSPATH')) exit;

/**
 * Loads the translation for the language of the current screen: the admin's language in wp-admin,
 * the site language on the front end. The widget calls it again, because a multilingual plugin
 * can choose the language of the page later than "init". The preview in wp-admin asks for the site language.
 */
function wmacs_load_textdomain($locale = '') {

    static $loaded = null;

    if (!$locale) $locale = is_admin() && function_exists('get_user_locale') ? get_user_locale() : get_locale();

    $file = wmacs_get_translation($locale);

    // Contact Form 7 switches the language while it shows a form in another one, and WordPress then unloads
    // the translations of all plugins. So check that ours is still there
    if ($loaded === $locale && (!$file || is_textdomain_loaded(WMACS_PLUGIN_SLUG))) return;

    $loaded = $locale;

    unload_textdomain(WMACS_PLUGIN_SLUG);

    if ($file) load_textdomain(WMACS_PLUGIN_SLUG, $file);

}

/**
 * The translation file for a locale: its own one, or another one of the same language ("ru" gets ru_RU).
 */
function wmacs_get_translation($locale) {

    $dir = WMACS_ABSPATH . '/languages/';

    if (preg_match('/^[a-zA-Z_-]+$/', $locale) && is_file($dir . $locale . '.mo')) return $dir . $locale . '.mo';

    $languages = array('he' => 'he_IL', 'iw' => 'he_IL', 'ru' => 'ru_RU', 'ar' => 'ar');
    $parts     = preg_split('/[_-]/', strtolower($locale));

    return isset($languages[$parts[0]]) ? $dir . $languages[$parts[0]] . '.mo' : '';

}

/**
 * All settings with their default values. A setting is stored in the option "wmacs_<key>".
 * "since": the version that added it, for settings newer than 1.63 (see wmacs_get_option()).
 */
function wmacs_get_options() {

    $positions = array(
        'top' => __('Top', 'wemake-acs'),
        'mid' => __('Middle', 'wemake-acs'),
        'bot' => __('Bottom', 'wemake-acs'),
    );

    return array(
        'increase_text'      => array('group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('Increase text', 'wemake-acs')),
        'decrease_text'      => array('group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('Decrease text', 'wemake-acs')),
        'high_contrast'      => array('group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('High contrast', 'wemake-acs')),
        'reverse_contrast'   => array('group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('Reverse contrast', 'wemake-acs')),
        'light_background'   => array('group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('Light background', 'wemake-acs')),
        'grayscale'          => array('group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('Grayscale', 'wemake-acs')),
        'enable_readability' => array('group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('Readable font', 'wemake-acs')),
        'highlight_links'    => array('group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('Highlight links', 'wemake-acs')),
        'text_spacing'       => array('since' => '1.64', 'group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('Text spacing', 'wemake-acs')),
        'stop_motion'        => array('since' => '1.64', 'group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('Stop animations', 'wemake-acs')),
        'white_cursor'       => array('group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('Big white cursor', 'wemake-acs')),
        'black_cursor'       => array('group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('Big black cursor', 'wemake-acs')),

        'statement_page'     => array('since' => '1.64', 'group' => 'statement', 'type' => 'page', 'default' => 0, 'title' => __('Page', 'wemake-acs')),

        'button_color'       => array('group' => 'style', 'type' => 'color', 'default' => '#116FFF', 'title' => __('Button', 'wemake-acs')),
        'icon_color'         => array('group' => 'style', 'type' => 'color', 'default' => '#FFFFFF', 'title' => __('Icon', 'wemake-acs')),
        // Set only together, by the ready-made colors: chosen one by one they can make the panel unreadable
        'popup_color'        => array('hidden' => 1, 'group' => 'style', 'type' => 'color', 'default' => '#FFFFFF', 'title' => __('Popup', 'wemake-acs')),
        'text_color'         => array('hidden' => 1, 'group' => 'style', 'type' => 'color', 'default' => '#1B2333', 'title' => __('Text', 'wemake-acs')),
        'link_color'         => array('group' => 'style', 'type' => 'color', 'default' => '#0A5CDB', 'title' => __('Tools', 'wemake-acs')),

        'show_for_pc'        => array('group' => 'pc', 'type' => 'checkbox', 'default' => 1, 'title' => __('Show the button', 'wemake-acs')),
        'show_for_mob'       => array('group' => 'mob', 'type' => 'checkbox', 'default' => 1, 'title' => __('Show the button', 'wemake-acs')),

        'position_pc'        => array('group' => 'pc', 'type' => 'radio', 'default' => 'top', 'options' => $positions),
        'position_mob'       => array('group' => 'mob', 'type' => 'radio', 'default' => 'top', 'options' => $positions),
    );

}

/**
 * Versions before 1.64 stored their default colors as soon as somebody opened the settings page.
 * Five untouched old defaults mean that nobody chose the colors, so the site gets the current ones.
 */
function wmacs_has_old_default_colors() {

    $old = array(
        'button_color' => '#fdd736',
        'icon_color'   => '#000000',
        'popup_color'  => '#ffffff',
        'text_color'   => '#5d5d5d',
        'link_color'   => '#0089cb',
    );

    foreach ($old as $key => $color) {
        if (strtolower(trim((string) get_option('wmacs_' . $key))) !== $color) return false;
    }

    return true;

}

/**
 * Current value of a setting: the stored one, or the default until the settings are saved for the first time.
 */
function wmacs_get_option($key) {

    // Built once: only types and defaults are used here, not the translated titles
    static $options = null;

    if ($options === null) $options = wmacs_get_options();

    $option = $options[$key];

    if (!get_option('wmacs_set_default_options')) return $option['default'];

    $value = get_option('wmacs_' . $key, null);

    // Added in an update, after the settings were saved. An older setting that is missing means "off":
    // some old versions didn't store "Show for mobile devices" when it was switched off
    if ($value === null && isset($option['since'])) return $option['default'];

    if ($option['type'] == 'checkbox') return !empty($value);

    if ($option['type'] == 'color' && wmacs_has_old_default_colors()) return $option['default'];

    return wmacs_sanitize_option_value($option, $value);

}

/**
 * Only allowed values: a checkbox, one of the listed radio options, the ID of a page, a color (#hex, rgb(), rgba()
 * or a color name).
 */
function wmacs_sanitize_option_value($option, $value) {

    if ($option['type'] == 'checkbox') return !empty($value) ? 1 : 0;

    if ($option['type'] == 'page') return is_scalar($value) && get_post_type((int) $value) === 'page' ? (int) $value : 0;

    $value = is_string($value) ? trim($value) : '';

    if ($option['type'] == 'radio') return isset($option['options'][$value]) ? $value : $option['default'];

    return preg_match('/^[#a-zA-Z0-9(),.% ]{1,40}$/', $value) ? $value : $option['default'];

}

/**
 * Address of the accessibility statement in the language of the current page (WPML, Polylang),
 * or an empty string when no page is chosen or it isn't public.
 */
function wmacs_get_statement_url() {

    $page = wmacs_get_option('statement_page');

    if (!$page) return '';

    $page = (int) apply_filters('wpml_object_id', $page, 'page', true);

    return get_post_status($page) === 'publish' ? (string) get_permalink($page) : '';

}

/**
 * Page caches keep the HTML of the previous version, which doesn't match the new styles and script.
 * The first request after an update clears them, so nobody has to do it by hand.
 */
function wmacs_after_update() {

    $installed = get_option('wmacs_version');

    if ($installed === WMACS_PLUGIN_VERSION) return;

    update_option('wmacs_version', WMACS_PLUGIN_VERSION);

    // Versions before 1.64 always loaded jQuery on the front end. A theme may rely on it without
    // asking for it, so sites that are updated keep it. New installs don't get it from this plugin.
    if ($installed === false) update_option('wmacs_keep_jquery', 1);

    // Settings added after the site saved its own: stored now, a missing option is a database query on every page
    if (get_option('wmacs_set_default_options')) {
        foreach (wmacs_get_options() as $key => $option) {
            if (isset($option['since'])) add_option('wmacs_' . $key, $option['default']);
        }
    }

    if (function_exists('rocket_clean_domain')) rocket_clean_domain();   // WP Rocket: pages
    if (function_exists('rocket_clean_minify')) rocket_clean_minify();   // WP Rocket: minified files
    if (function_exists('w3tc_flush_all')) w3tc_flush_all();             // W3 Total Cache
    if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache(); // WP Super Cache

    do_action('litespeed_purge_all');                                    // LiteSpeed Cache

    // Wemake Cache clears itself only for a logged-in admin
    if (defined('WMCC_CACHE_DIR') && basename(WMCC_CACHE_DIR) === 'wm-cache') wmacs_delete_cache(WMCC_CACHE_DIR);

}

/**
 * Deletes everything inside a cache folder; the folder itself stays.
 */
function wmacs_delete_cache($dir) {

    if (is_link($dir) || !is_dir($dir)) return;

    foreach (array_diff((array) @scandir($dir), array('.', '..')) as $name) {

        $path = $dir . '/' . $name;

        if (is_dir($path) && !is_link($path)) {
            wmacs_delete_cache($path);
            @rmdir($path);
        } else {
            @unlink($path);
        }

    }

}

/**
 * A new install (not an update) starts with the current version on record.
 */
function wmacs_on_activation() {

    if (!get_option('wmacs_set_default_options')) add_option('wmacs_version', WMACS_PLUGIN_VERSION);

}
