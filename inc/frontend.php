<?php

if (!defined('WMACS_ABSPATH')) exit;

if (get_option('wmacs_l')) return false;

require_once(WMACS_ABSPATH . '/inc/widget.php');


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

    foreach (wmacs_color_vars() as $key => $names) {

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


add_action('wp_footer', 'wmacs_frontend', -999, 0);
