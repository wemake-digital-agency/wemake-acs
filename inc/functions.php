<?php

if (!defined('WMACS_ABSPATH')) exit;

/**
 * Loads the translation for the language of the current screen: the admin's language in wp-admin,
 * the site language on the front end.
 */
function wmacs_load_textdomain() {

    if (is_textdomain_loaded(WMACS_PLUGIN_SLUG)) return;

    $locale = is_admin() && function_exists('get_user_locale') ? get_user_locale() : get_locale();

    load_textdomain(WMACS_PLUGIN_SLUG, WMACS_ABSPATH . '/languages/' . $locale . '.mo');

}

/**
 * All settings with their default values. A setting is stored in the option "wmacs_<key>".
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
        'white_cursor'       => array('group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('Big white cursor', 'wemake-acs')),
        'black_cursor'       => array('group' => 'tools', 'type' => 'checkbox', 'default' => 1, 'title' => __('Big black cursor', 'wemake-acs')),

        'button_color'       => array('group' => 'style', 'type' => 'color', 'default' => '#116FFF', 'title' => __('Button', 'wemake-acs')),
        'icon_color'         => array('group' => 'style', 'type' => 'color', 'default' => '#FFFFFF', 'title' => __('Icon', 'wemake-acs')),
        'popup_color'        => array('group' => 'style', 'type' => 'color', 'default' => '#FFFFFF', 'title' => __('Popup', 'wemake-acs')),
        'text_color'         => array('group' => 'style', 'type' => 'color', 'default' => '#1B2333', 'title' => __('Text', 'wemake-acs')),
        'link_color'         => array('group' => 'style', 'type' => 'color', 'default' => '#0A5CDB', 'title' => __('Tools', 'wemake-acs')),

        'show_for_pc'        => array('group' => 'visibility', 'type' => 'checkbox', 'default' => 1, 'title' => __('Show for PC', 'wemake-acs')),
        'show_for_mob'       => array('group' => 'visibility', 'type' => 'checkbox', 'default' => 1, 'title' => __('Show for mobile devices', 'wemake-acs')),

        'position_pc'        => array('group' => 'position_pc', 'type' => 'radio', 'default' => 'top', 'options' => $positions),
        'position_mob'       => array('group' => 'position_mob', 'type' => 'radio', 'default' => 'top', 'options' => $positions),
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

    $options = wmacs_get_options();
    $option  = $options[$key];

    if (!get_option('wmacs_set_default_options')) return $option['default'];

    $value = get_option('wmacs_' . $key);

    if ($option['type'] == 'checkbox') return !empty($value);

    if ($option['type'] == 'color' && wmacs_has_old_default_colors()) return $option['default'];

    return wmacs_sanitize_option_value($option, $value);

}

/**
 * Only allowed values: a checkbox, one of the listed radio options, a color (#hex, rgb(), rgba() or a color name).
 */
function wmacs_sanitize_option_value($option, $value) {

    if ($option['type'] == 'checkbox') return !empty($value) ? 1 : 0;

    $value = is_string($value) ? trim($value) : '';

    if ($option['type'] == 'radio') return isset($option['options'][$value]) ? $value : $option['default'];

    return preg_match('/^[#a-zA-Z0-9(),.% ]{1,40}$/', $value) ? $value : $option['default'];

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

    if (function_exists('rocket_clean_domain')) rocket_clean_domain();   // WP Rocket: pages
    if (function_exists('rocket_clean_minify')) rocket_clean_minify();   // WP Rocket: minified files
    if (function_exists('w3tc_flush_all')) w3tc_flush_all();             // W3 Total Cache
    if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache(); // WP Super Cache

    do_action('litespeed_purge_all');                                    // LiteSpeed Cache

}

/**
 * A new install (not an update) starts with the current version on record.
 */
function wmacs_on_activation() {

    if (!get_option('wmacs_set_default_options')) add_option('wmacs_version', WMACS_PLUGIN_VERSION);

}
