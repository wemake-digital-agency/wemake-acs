<?php

if (!defined('WMACS_ABSPATH')) exit;

if (get_option('wmacs_l')) return false;


// Styles and script

add_action('wp_enqueue_scripts', function () {

    // New names since 1.64: an old copy in a browser or a cache can't get to the new HTML, and a theme that replaces
    // the old style with its own <link> doesn't break the widget

    wp_enqueue_style('wmacs-widget', WMACS_URI . '/assets/css/widget.css', array(), WMACS_PLUGIN_VERSION, 'all');
    wp_enqueue_script('wmacs-widget', WMACS_URI . '/assets/js/widget.js', array(), WMACS_PLUGIN_VERSION, true);

    // The plugin itself doesn't use jQuery: see wmacs_after_update()

    if (get_option('wmacs_keep_jquery')) {

        if (!wp_script_is('jquery', 'registered')) {
            wp_register_script('jquery', includes_url('js/jquery/jquery.min.js'), array(), null, false);
        }

        wp_enqueue_script('jquery');

    }

}, 20);


/**
 * Colors from the settings page as CSS variables; nothing while the colors are the default ones.
 */
function wmacs_custom_colors_css() {

    $css     = '';
    $options = wmacs_get_options();

    $vars = array(
        'button_color' => array('--wmacs-button'),
        'icon_color'   => array('--wmacs-icon'),
        'popup_color'  => array('--wmacs-bg'),
        'text_color'   => array('--wmacs-text', '--wmacs-logo'),
        'link_color'   => array('--wmacs-accent'),
    );

    foreach ($vars as $key => $names) {

        $color = wmacs_get_option($key);

        if (strcasecmp($color, $options[$key]['default']) === 0) continue;

        foreach ($names as $name) $css .= $name . ':' . $color . ';';

        // Tiles: the color of the popup, a little closer to the color of the text
        if ($key == 'popup_color') $css .= '--wmacs-tile:color-mix(in srgb,var(--wmacs-bg) 94%,var(--wmacs-text));';

    }

    return $css ? '#wemake-plg-acs-frontend{' . $css . '}' : '';

}

// Not wp_add_inline_style(): a theme may take the style out of the queue and print its own <link>

add_action('wp_head', function () {

    $colors = wmacs_custom_colors_css();

    if ($colors) echo '<style id="wmacs-colors">' . $colors . '</style>' . "\n";

}, 99);


/**
 * Styles of the display modes: only for visitors who use them, so they are not in the queue of styles.
 */
function wmacs_modes_url() {

    return WMACS_URI . '/assets/css/modes.css?ver=' . WMACS_PLUGIN_VERSION;

}

// The visitor's choice is applied before the page is drawn, so the next page doesn't flash in its usual colors.
// Not document.write(): a plugin that delays scripts would let it erase the page

add_action('wp_head', function () {

    ?>
    <script id="wmacs-early">try{(function(d,s,l){if(!(s.on||[]).length&&!(s.zoom>100))return;l=d.createElement("link");l.id="wmacs-modes";l.rel="stylesheet";l.href=<?php echo wp_json_encode(wmacs_modes_url()); ?>;l.setAttribute("blocking","render");d.head.appendChild(l);(s.on||[]).forEach(function(a){if(/^[a-z-]+$/.test(a))d.documentElement.classList.add("wm-plg-acs-"+a)})})(document,JSON.parse(localStorage.getItem("wmacs")||"{}"))}catch(e){}</script>
    <?php

}, 1);


// WP Rocket: run the script at once (a delayed one doesn't react to the first click). "Remove unused CSS" leaves the
// whole file and the colors on the page: the display modes are not there until a visitor turns them on, and Rocket
// keeps the used styles of every page in its database, also after an update of this plugin

add_filter('rocket_delay_js_exclusions', function ($excluded) {

    $excluded   = (array) $excluded;
    $excluded[] = wp_make_link_relative(WMACS_URI) . '/assets/js/widget.js';
    $excluded[] = 'wmacs-early';

    return $excluded;

});

add_filter('rocket_rucss_external_exclusions', function ($excluded) {

    $excluded   = (array) $excluded;
    $excluded[] = wp_make_link_relative(WMACS_URI) . '/assets/css/widget.css';

    return $excluded;

});

add_filter('rocket_rucss_inline_atts_exclusions', function ($excluded) {

    $excluded   = (array) $excluded;
    $excluded[] = 'wmacs-colors';

    return $excluded;

});


/**
 * Icons of the widget, drawn for it on a 24x24 grid.
 */
function wmacs_icon($name) {

    $icons = array(
        'person'            => '<circle cx="12" cy="4.6" r="2.1" fill="currentColor" stroke="none"/><path d="M4.5 9.2c2.4.8 4.9 1.2 7.5 1.2s5.1-.4 7.5-1.2M9.8 10.3v4.2L7.6 20.5M14.2 10.3v4.2l2.2 6M9.8 14.5h4.4"/>',
        'close'             => '<path d="M6 6l12 12M18 6L6 18"/>',
        'minus'             => '<path d="M6 12h12"/>',
        'plus'              => '<path d="M6 12h12M12 6v12"/>',
        'contrast'          => '<circle cx="12" cy="12" r="8.5"/><path d="M12 3.5a8.5 8.5 0 0 1 0 17z" fill="currentColor"/>',
        'contrast-negative' => '<rect x="3.5" y="3.5" width="17" height="17" rx="4"/><path d="M20.5 3.5l-17 17h13a4 4 0 0 0 4-4z" fill="currentColor"/>',
        'contrast-light'    => '<circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6L7 7M17 17l1.4 1.4M18.4 5.6L17 7M7 17l-1.4 1.4"/>',
        'grayscale'         => '<path d="M12 3.5s6 6.2 6 10.7a6 6 0 0 1-12 0C6 9.7 12 3.5 12 3.5z"/><path d="M12 9v11M12 12.5h5.4M12 16.3h5.3"/>',
        'fonts'             => '<path d="M3.5 18.5L8.5 5.5l5 13M5.3 14h6.4"/><circle cx="17.7" cy="15.5" r="3"/><path d="M20.7 12.3v6.2"/>',
        'links'             => '<path d="M10 14a4 4 0 0 0 5.7 0l3.1-3.1a4 4 0 0 0-5.7-5.7L12 6.3M14 10a4 4 0 0 0-5.7 0l-3.1 3.1a4 4 0 0 0 5.7 5.7L12 17.7"/>',
        'spacing'           => '<path d="M10.5 6h10M10.5 12h10M10.5 18h10M5 4.5v15M2.8 6.7L5 4.5l2.2 2.2M2.8 17.3L5 19.5l2.2-2.2"/>',
        'motion'            => '<circle cx="12" cy="12" r="8.5"/><path d="M9.8 9v6M14.2 9v6"/>',
        'cursor-w'          => '<path d="M6 3.5l12.5 9.7-5.6.7 3 5.7-2.7 1.4-3-5.8L6 19z"/>',
        'cursor-b'          => '<path d="M6 3.5l12.5 9.7-5.6.7 3 5.7-2.7 1.4-3-5.8L6 19z" fill="currentColor"/>',
        'clear'             => '<path d="M4.5 12a7.5 7.5 0 1 0 2.4-5.5L4.5 8.8M4.5 4.3v4.5H9"/>',
        'statement'         => '<path d="M7 3.5h7l4.5 4.5v11a1.5 1.5 0 0 1-1.5 1.5H7A1.5 1.5 0 0 1 5.5 19V5A1.5 1.5 0 0 1 7 3.5zM14 3.5V8h4.5M9 12.5h6M9 16h6"/>',
        'check'             => '<path d="M6 12.5l4 4 8-9"/>',
    );

    return '<svg class="wm-plg-acs-icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">' . $icons[$name] . '</svg>';

}


/**
 * The button and the panel.
 */
function wmacs_frontend() {

    wmacs_load_textdomain();

    // Without a translation the panel is in English, also on a page in another language

    $translated = wmacs_get_translation(get_locale()) !== '';
    $lang       = $translated ? str_replace('_', '-', get_locale()) : 'en';
    $dir        = preg_match('/^(he|iw|ar)\b/i', $lang) ? 'rtl' : 'ltr';

    $classes = array(
        'wm-plg-acs-pos-pc-' . wmacs_get_option('position_pc'),
        'wm-plg-acs-pos-mob-' . wmacs_get_option('position_mob'),
    );

    if (wmacs_get_option('show_for_pc')) $classes[] = 'wm-plg-acs-show-pc';
    if (wmacs_get_option('show_for_mob')) $classes[] = 'wm-plg-acs-show-mob';

    $increase = wmacs_get_option('increase_text');
    $decrease = wmacs_get_option('decrease_text');

    // Setting => action of the script

    $tools = array(
        'high_contrast'      => 'contrast',
        'reverse_contrast'   => 'contrast-negative',
        'light_background'   => 'contrast-light',
        'grayscale'          => 'grayscale',
        'enable_readability' => 'fonts',
        'highlight_links'    => 'links',
        'text_spacing'       => 'spacing',
        'stop_motion'        => 'motion',
        'white_cursor'       => 'cursor-w',
        'black_cursor'       => 'cursor-b',
    );

    $tools     = array_filter($tools, 'wmacs_get_option', ARRAY_FILTER_USE_KEY);
    $options   = wmacs_get_options();
    $statement = wmacs_get_statement_url();

    ?>
    <div id="wemake-plg-acs-frontend" class="<?php echo esc_attr(implode(' ', $classes)); ?>" lang="<?php echo esc_attr($lang); ?>" dir="<?php echo esc_attr($dir); ?>" data-wmacs-modes="<?php echo esc_url(wmacs_modes_url()); ?>">

        <button type="button" class="wm-plg-acs-button" aria-label="<?php esc_attr_e('Accessibility tools', 'wemake-acs'); ?>" aria-haspopup="dialog" aria-expanded="false" aria-controls="wm-plg-acs-panel">
            <?php echo wmacs_icon('person'); ?>
        </button>

        <div id="wm-plg-acs-panel" class="wm-plg-acs-overlay" role="dialog" aria-labelledby="wm-plg-acs-title" tabindex="-1">

            <div class="wm-plg-acs-title-block">
                <div class="wm-plg-acs-title" id="wm-plg-acs-title"><?php esc_html_e('Accessibility tools', 'wemake-acs'); ?></div>
                <button type="button" class="wm-plg-acs-close" aria-label="<?php esc_attr_e('Close', 'wemake-acs'); ?>">
                    <?php echo wmacs_icon('close'); ?>
                </button>
            </div>

            <?php if ($increase || $decrease) { ?>
                <div class="wm-plg-acs-zoom" role="group" aria-labelledby="wm-plg-acs-zoom-label">
                    <span class="wm-plg-acs-zoom-label" id="wm-plg-acs-zoom-label"><?php esc_html_e('Text size', 'wemake-acs'); ?></span>
                    <?php if ($decrease) { ?>
                        <button type="button" class="wm-plg-acs-step" data-wmacs-action="zoomOut" aria-label="<?php echo esc_attr($options['decrease_text']['title']); ?>"><?php echo wmacs_icon('minus'); ?></button>
                    <?php } ?>
                    <span class="wm-plg-acs-zoom-value" role="status">100%</span>
                    <?php if ($increase) { ?>
                        <button type="button" class="wm-plg-acs-step" data-wmacs-action="zoomIn" aria-label="<?php echo esc_attr($options['increase_text']['title']); ?>"><?php echo wmacs_icon('plus'); ?></button>
                    <?php } ?>
                </div>
            <?php } ?>

            <?php if ($tools) { ?>
                <ul class="wm-plg-acs-items">
                    <?php foreach ($tools as $key => $action) { ?>
                        <li class="wm-plg-acs-item">
                            <button type="button" class="wm-plg-acs-link-item" data-wmacs-action="<?php echo esc_attr($action); ?>" aria-pressed="false">
                                <?php echo wmacs_icon($action); ?>
                                <span class="wm-plg-acs-label"><?php echo esc_html($options[$key]['title']); ?></span>
                                <span class="wm-plg-acs-check"><?php echo wmacs_icon('check'); ?></span>
                            </button>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>

            <button type="button" class="wm-plg-acs-reset" data-wmacs-action="clear">
                <?php echo wmacs_icon('clear'); ?>
                <span class="wm-plg-acs-label"><?php esc_html_e('Reset', 'wemake-acs'); ?></span>
            </button>

            <?php if ($statement) { ?>
                <a href="<?php echo esc_url($statement); ?>" class="wm-plg-acs-statement">
                    <?php echo wmacs_icon('statement'); ?>
                    <span class="wm-plg-acs-label"><?php esc_html_e('Accessibility statement', 'wemake-acs'); ?></span>
                </a>
            <?php } ?>

            <div class="wm-plg-acs-wemake-powered-wrapper" dir="ltr">
                <a href="https://www.wemake.co.il/" target="_blank" rel="noopener" class="wm-plg-acs-powered">
                    <span lang="en">Powered by</span>
                    <?php echo wmacs_logo(); ?>
                    <span class="wm-plg-acs-sr">WeMake digital</span>
                    <span class="wm-plg-acs-sr"><?php esc_html_e('(opens in a new tab)', 'wemake-acs'); ?></span>
                </a>
            </div>

        </div>

    </div>
    <?php

}

add_action('wp_footer', 'wmacs_frontend', -999);


/**
 * WeMake logo: the blue parts keep the brand color, the rest follows the text color.
 */
function wmacs_logo() {

    return '<svg class="wm-plg-acs-logo" xmlns="http://www.w3.org/2000/svg" width="94" height="14" viewBox="0 0 76 11" aria-hidden="true" focusable="false">
        <circle cx="74.3826" cy="6.61205" r="1.59594" class="wm-plg-acs-logo-brand"/>
        <path d="M36.8838 5.47368C36.8838 3.86265 38.1406 2.5144 39.7859 2.5144C41.2599 2.5144 42.6767 3.58843 42.7338 5.35942C42.7338 5.55366 42.7224 5.72505 42.6995 5.87358H38.0835C38.1749 6.71909 38.8604 7.32466 39.7859 7.32466C40.4144 7.32466 40.86 7.07329 41.157 6.75337L42.4938 6.76479C42.0025 7.74741 40.9742 8.41011 39.8202 8.41011C38.1749 8.41011 36.8838 7.09614 36.8838 5.47368ZM38.0835 4.95952H41.5341C41.3284 4.18257 40.6429 3.59985 39.8202 3.59985C38.929 3.59985 38.2892 4.18257 38.0835 4.95952Z" class="wm-plg-acs-logo-text"/>
        <path d="M32.1206 8.31882V0.547607H33.2403V4.77682L35.4684 2.60593H36.8966L34.7028 4.78825L37.2736 8.31882H36.0282L33.9373 5.49665L33.2403 6.17077V8.31882H32.1206Z" class="wm-plg-acs-logo-text"/>
        <path d="M28.3839 8.41011C26.7614 8.41011 25.436 7.09614 25.436 5.46226C25.436 3.82837 26.7614 2.5144 28.3839 2.5144C30.0063 2.5144 31.3203 3.82837 31.3203 5.46226V8.3187H30.2006V7.41606C29.9264 7.97593 29.1951 8.41011 28.3839 8.41011ZM28.3953 7.32466C29.4351 7.32466 30.212 6.502 30.212 5.46226C30.212 4.42251 29.4465 3.59985 28.3953 3.59985C27.3441 3.59985 26.5558 4.42251 26.5558 5.46226C26.5558 6.502 27.3556 7.32466 28.3953 7.32466Z" class="wm-plg-acs-logo-text"/>
        <path d="M22.3272 2.5144C23.7555 2.5144 24.8066 3.39419 24.8066 5.31372V8.3187H23.6869V5.31372C23.6869 4.14829 23.1956 3.59985 22.3272 3.59985C21.4703 3.59985 20.9676 4.14829 20.9676 5.31372V8.3187H19.8479V5.31372C19.8479 4.14829 19.3565 3.59985 18.4882 3.59985C17.6312 3.59985 17.1285 4.14829 17.1285 5.31372V8.3187H16.0088V5.31372C16.0088 3.39419 17.06 2.5144 18.4882 2.5144C19.3108 2.5144 20.0307 2.85718 20.4077 3.577C20.7848 2.85718 21.5046 2.5144 22.3272 2.5144Z" class="wm-plg-acs-logo-text"/>
        <path d="M9.53564 5.47368C9.53564 3.86265 10.7925 2.5144 12.4378 2.5144C13.9117 2.5144 15.3285 3.58843 15.3856 5.35942C15.3856 5.55366 15.3742 5.72505 15.3514 5.87358H10.7354C10.8268 6.71909 11.5123 7.32466 12.4378 7.32466C13.0662 7.32466 13.5118 7.07329 13.8089 6.75337L15.1457 6.76479C14.6544 7.74741 13.6261 8.41011 12.4721 8.41011C10.8268 8.41011 9.53564 7.09614 9.53564 5.47368ZM10.7354 4.95952H14.1859C13.9803 4.18257 13.2947 3.59985 12.4721 3.59985C11.5809 3.59985 10.941 4.18257 10.7354 4.95952Z" class="wm-plg-acs-logo-brand"/>
        <path d="M8.33057 2.60596H9.47314L7.58789 8.31885H6.46816L5.18848 4.3084L3.90879 8.31885H2.78906L0.903809 2.60596H2.04639L3.34893 6.84492L4.62861 2.60596H5.74834L7.02803 6.84492L8.33057 2.60596Z" class="wm-plg-acs-logo-brand"/>
        <path d="M71.0447 8.29489H70.3364V0.547607H71.0447V8.29489Z" class="wm-plg-acs-logo-text"/>
        <path d="M66.7163 8.38346C65.1447 8.38346 63.8608 7.11069 63.8608 5.52803C63.8608 3.94537 65.1447 2.67261 66.7163 2.67261C68.2879 2.67261 69.5606 3.94537 69.5606 5.52803V8.29492H68.8523V7.11069C68.4871 7.84115 67.657 8.38346 66.7163 8.38346ZM66.7273 7.70834C67.9226 7.70834 68.8634 6.74546 68.8634 5.52803C68.8634 4.3106 67.9448 3.34773 66.7273 3.34773C65.5099 3.34773 64.5692 4.3106 64.5692 5.52803C64.5692 6.74546 65.532 7.70834 66.7273 7.70834Z" class="wm-plg-acs-logo-text"/>
        <path d="M63.6892 3.43624H62.2947V5.66082C62.2947 6.88931 62.826 7.5091 63.6892 7.64191V8.32809C62.4497 8.20635 61.5864 7.37629 61.5864 5.68295V3.43624H60.7563V2.76112H61.5864V1.01245H62.2947V2.76112H63.6892V3.43624Z" class="wm-plg-acs-logo-text"/>
        <path d="M60.0251 1.79833C59.7705 1.79833 59.5713 1.61018 59.5713 1.34456C59.5713 1.09 59.7705 0.901855 60.0251 0.901855C60.2796 0.901855 60.4788 1.09 60.4788 1.34456C60.4788 1.61018 60.2796 1.79833 60.0251 1.79833ZM59.6709 8.29497V2.7612H60.3792V8.29497H59.6709Z" class="wm-plg-acs-logo-text"/>
        <path d="M56.0488 10.5084C54.8867 10.5084 53.8795 9.81117 53.4368 8.79296H54.2669C54.6432 9.42381 55.2851 9.83331 56.0599 9.83331C57.2219 9.83331 58.1848 8.9479 58.1848 7.78581V7.25457C57.7311 7.94076 56.9453 8.38346 56.0488 8.38346C54.4772 8.38346 53.1934 7.11069 53.1934 5.52803C53.1934 3.94537 54.4772 2.67261 56.0488 2.67261C57.6314 2.67261 58.9042 3.94537 58.9042 5.52803V7.653C58.9042 9.23566 57.6314 10.5084 56.0488 10.5084ZM56.0599 7.70834C57.2551 7.70834 58.1959 6.74546 58.1959 5.52803C58.1959 4.3106 57.2773 3.34773 56.0599 3.34773C54.8424 3.34773 53.9017 4.3106 53.9017 5.52803C53.9017 6.74546 54.8646 7.70834 56.0599 7.70834Z" class="wm-plg-acs-logo-text"/>
        <path d="M52.1354 1.79833C51.8809 1.79833 51.6816 1.61018 51.6816 1.34456C51.6816 1.09 51.8809 0.901855 52.1354 0.901855C52.39 0.901855 52.5892 1.09 52.5892 1.34456C52.5892 1.61018 52.39 1.79833 52.1354 1.79833ZM51.7812 8.29497V2.7612H52.4896V8.29497H51.7812Z" class="wm-plg-acs-logo-text"/>
        <path d="M50.7979 5.528C50.7979 7.11066 49.5252 8.38343 47.9536 8.38343C46.382 8.38343 45.0981 7.11066 45.0981 5.528C45.0981 3.94534 46.382 2.67258 47.9536 2.67258C48.8722 2.67258 49.6469 3.15955 50.0896 3.8568V0.547607H50.7979V5.528ZM47.9536 3.3477C46.7583 3.3477 45.8065 4.31057 45.8065 5.528C45.8065 6.74543 46.7361 7.70831 47.9536 7.70831C49.1821 7.70831 50.1007 6.74543 50.1007 5.528C50.1007 4.31057 49.1599 3.3477 47.9536 3.3477Z" class="wm-plg-acs-logo-text"/>
    </svg>';

}
