<?php

if (!defined('WMACS_ABSPATH')) exit;

require_once(WMACS_ABSPATH . '/inc/widget.php');


// Settings page

function wmacs_add_settings_page() {

    $hook = add_options_page(
        __('Accessibility Settings', 'wemake-acs'),
        __('Accessibility Settings', 'wemake-acs'),
        'manage_options',
        'wmacs',
        'wmacs_plugin_settings_page'
    );

    add_action('admin_enqueue_scripts', function ($screen) use ($hook) {

        if ($screen !== $hook) return;

        wp_enqueue_style('wmacs-admin-style', WMACS_URI . '/assets/css/admin.css', array(), WMACS_PLUGIN_VERSION, 'all');
        wp_enqueue_script('wmacs-admin-js', WMACS_URI . '/assets/js/admin.js', array(), WMACS_PLUGIN_VERSION, true);

    });

}

if (empty(get_option('wmacs_l'))) {

    add_action('admin_menu', 'wmacs_add_settings_page');

    // "Settings" link on the Plugins screen

    add_filter('plugin_action_links_' . plugin_basename(WMACS_ABSPATH . '/wemake_acs.php'), function ($links) {

        $link = '<a href="' . esc_url(admin_url('options-general.php?page=wmacs')) . '">' . esc_html__('Accessibility Settings', 'wemake-acs') . '</a>';

        return array_merge(array('wmacs-settings' => $link), $links);

    });

}


function wmacs_save_options() {

    check_admin_referer('wmacs_update_options', 'wmacs_nonce');

    foreach (wmacs_get_options() as $key => $option) {
        $value = isset($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
        update_option('wmacs_' . $key, wmacs_sanitize_option_value($option, $value));
    }

    update_option('wmacs_set_default_options', 1);

}


/**
 * "Powered by WeMake" for the top of the settings page and for the footer of the preview.
 */
function wmacs_brand_link() {

    return '<a class="wmacs-brand" dir="ltr" href="https://www.wemake.co.il/" target="_blank" rel="noopener" aria-label="'
        . esc_attr('Powered by WeMake digital ' . __('(opens in a new tab)', 'wemake-acs')) . '"><span lang="en">Powered by</span>' . wmacs_logo() . '</a>';

}


/**
 * Ready-made colors. In all of them the text has the contrast that the settings page asks for (4.5:1).
 */
function wmacs_color_templates() {

    $default = array();

    foreach (wmacs_get_options() as $key => $option) {
        if ($option['type'] == 'color') $default[$key] = $option['default'];
    }

    return array(
        array('title' => __('Default', 'wemake-acs'), 'colors' => $default),
        array('title' => __('Dark', 'wemake-acs'), 'colors' => array(
            'button_color' => '#116FFF', 'icon_color' => '#FFFFFF', 'popup_color' => '#171B24', 'text_color' => '#F4F6FA', 'link_color' => '#7FB0FF',
        )),
        array('title' => __('Green', 'wemake-acs'), 'colors' => array(
            'button_color' => '#0B7A4B', 'icon_color' => '#FFFFFF', 'popup_color' => '#FFFFFF', 'text_color' => '#14291F', 'link_color' => '#0B7A4B',
        )),
        array('title' => __('Black and white', 'wemake-acs'), 'colors' => array(
            'button_color' => '#111111', 'icon_color' => '#FFFFFF', 'popup_color' => '#FFFFFF', 'text_color' => '#111111', 'link_color' => '#111111',
        )),
    );

}


function wmacs_plugin_settings_page() {

    $saved = !empty($_POST['wmacs_update_options']);

    if ($saved) wmacs_save_options();

    $groups = array(
        'tools'     => __('Tools', 'wemake-acs'),
        'style'     => __('Colors', 'wemake-acs'),
        'pc'        => __('Computer', 'wemake-acs'),
        'mob'       => __('Phone', 'wemake-acs'),
        'statement' => __('Accessibility statement', 'wemake-acs'),
    );

    $options = wmacs_get_options();
    $preview = wmacs_preview_html();

    ?>
    <div class="wrap wmacs-wrap">

        <div class="wmacs-head">
            <h1><?php esc_html_e('Accessibility Settings', 'wemake-acs'); ?></h1>
            <?php echo wmacs_brand_link(); ?>
            <div class="wmacs-save">
                <span class="wmacs-unsaved" role="status" data-text="<?php esc_attr_e('There are unsaved changes', 'wemake-acs'); ?>"></span>
                <button type="submit" form="wmacs-form" class="wmacs-save-button"><?php echo wmacs_icon('check'); ?><?php esc_html_e('Save settings', 'wemake-acs'); ?></button>
            </div>
        </div>

        <?php // WordPress puts the notices after this line, not into the row with the title ?>
        <hr class="wp-header-end">

        <?php if ($saved) { ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Settings successfully changed', 'wemake-acs'); ?></p></div>
        <?php } ?>

        <div class="wmacs-layout">

            <form method="post" action="" class="wmacs-form" id="wmacs-form">

                <input type="hidden" name="wmacs_update_options" value="1">
                <?php wp_nonce_field('wmacs_update_options', 'wmacs_nonce'); ?>

                <?php foreach ($groups as $group => $title) { ?>

                    <fieldset class="wmacs-card wmacs-card-<?php echo esc_attr($group); ?>">

                        <legend><?php echo esc_html($title); ?></legend>

                        <div class="wmacs-fields">
                            <?php
                            foreach ($options as $key => $option) {
                                if ($option['group'] === $group) wmacs_settings_field($key, $option);
                            }
                            ?>
                        </div>

                        <?php if ($group == 'statement') { ?>
                            <p class="description"><?php esc_html_e('The panel shows a link to this page. Without a page there is no link.', 'wemake-acs'); ?></p>
                        <?php } ?>

                        <?php if ($group == 'style') { ?>
                            <p class="wmacs-contrast" role="status"
                               data-text="<?php esc_attr_e('Hard to read: the contrast of "%1$s" and "%2$s" is %3$s, at least %4$s is needed.', 'wemake-acs'); ?>"></p>
                            <span class="wmacs-label" id="wmacs-templates"><?php esc_html_e('Ready-made colors', 'wemake-acs'); ?></span>
                            <div class="wmacs-templates" role="group" aria-labelledby="wmacs-templates">
                                <?php foreach (wmacs_color_templates() as $template) { $colors = $template['colors']; ?>
                                    <button type="button" class="wmacs-template" aria-pressed="false" data-colors="<?php echo esc_attr(wp_json_encode($colors)); ?>">
                                        <span class="wmacs-sample" style="background:<?php echo esc_attr($colors['popup_color']); ?>;color:<?php echo esc_attr($colors['text_color']); ?>" aria-hidden="true">
                                            <i style="background:<?php echo esc_attr($colors['button_color']); ?>"></i><i style="background:<?php echo esc_attr($colors['link_color']); ?>"></i><b>Aa</b>
                                        </span>
                                        <?php echo esc_html($template['title']); ?>
                                    </button>
                                <?php } ?>
                            </div>
                        <?php } ?>

                    </fieldset>

                <?php } ?>

            </form>

            <section class="wmacs-preview" aria-labelledby="wmacs-preview-title" hidden>

                <div class="wmacs-preview-head">
                    <h2 id="wmacs-preview-title"><?php esc_html_e('Preview', 'wemake-acs'); ?></h2>
                    <div class="wmacs-devices" role="group" aria-labelledby="wmacs-preview-title">
                        <button type="button" data-device="pc" aria-pressed="true"><?php esc_html_e('Computer', 'wemake-acs'); ?></button>
                        <button type="button" data-device="mob" aria-pressed="false"><?php esc_html_e('Phone', 'wemake-acs'); ?></button>
                    </div>
                </div>

                <div class="wmacs-stage">
                    <?php // Not allow-same-origin: what an admin tries here must not get into the saved choice for the site itself ?>
                    <iframe title="<?php esc_attr_e('Preview', 'wemake-acs'); ?>" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox" data-html="<?php echo htmlspecialchars($preview, ENT_QUOTES, 'UTF-8'); ?>"></iframe>
                </div>

                <p class="wmacs-hidden-note" role="status" data-text="<?php esc_attr_e('The button is hidden on this device.', 'wemake-acs'); ?>"></p>
                <p class="description"><?php esc_html_e('Everything here can be clicked. Visitors see the changes only after you save them.', 'wemake-acs'); ?></p>

            </section>

        </div>
    </div>
    <?php

}


/**
 * The document of the preview: a small sample page with the real widget. Styles and scripts are inside it, so it needs
 * no requests. assets/js/admin.js tells assets/js/preview.js what is chosen in the form.
 */
function wmacs_preview_html() {

    ob_start();
    wmacs_frontend(true);
    $widget = ob_get_clean();

    // Here the texts are still in the language of the site, like the widget
    $lang  = str_replace('_', '-', get_locale());
    $title = esc_html__('Demo text', 'wemake-acs');
    $text  = esc_html__('Your website will be here. What you try here does not change it.', 'wemake-acs');
    $link  = esc_html__('Sample link', 'wemake-acs');
    $cta   = esc_html__('Button', 'wemake-acs');
    $brand = wmacs_brand_link();

    wmacs_load_textdomain();

    $files = array();

    foreach (array('css/widget.css', 'css/modes.css', 'css/preview.css', 'js/widget.js', 'js/preview.js') as $file) {
        $files[$file] = (string) file_get_contents(WMACS_ABSPATH . '/assets/' . $file);
    }

    // The frame has no address, so the paths of the cursors have to be full
    $files['css/modes.css'] = str_replace('../img/', WMACS_URI . '/assets/img/', $files['css/modes.css']);

    // Not is_rtl(): in wp-admin that is the direction of the admin's language
    $dir = preg_match('/^(he|iw|ar|fa|ur)\b/i', $lang) ? 'rtl' : 'ltr';

    return '<!DOCTYPE html><html lang="' . esc_attr($lang) . '" dir="' . $dir . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>' . $title . '</title>'
        . '<style>' . $files['css/widget.css'] . '</style><style id="wmacs-modes">' . $files['css/modes.css'] . '</style><style>' . $files['css/preview.css'] . '</style></head><body>'
        . '<header><b class="name"><i></i>' . $title . '</b><nav><a href="#">' . $link . '</a><a href="#">' . $link . '</a><a href="#">' . $link . '</a></nav><a class="cta" href="#">' . $cta . '</a></header>'
        . '<main><h1>' . $title . '</h1><p>' . $text . ' <a href="#">' . $link . '</a></p><div class="picture"><i></i></div>'
        . '<div class="columns"><section><h2>' . $title . '</h2><p>' . $text . '</p></section><section><h2>' . $title . '</h2><p>' . $text . '</p></section><section><h2>' . $title . '</h2><p>' . $text . '</p></section></div></main>'
        . '<footer><span>&copy; ' . gmdate('Y') . ' ' . $title . '</span>' . $brand . '</footer>'
        . $widget . '<script>' . $files['js/widget.js'] . '</script><script>' . $files['js/preview.js'] . '</script></body></html>';

}


function wmacs_settings_field($key, $option) {

    $id    = 'wmacs-' . str_replace('_', '-', $key);
    $value = wmacs_get_option($key);

    if ($option['type'] == 'radio') { ?>

        <div class="wmacs-position" role="radiogroup" aria-labelledby="<?php echo esc_attr($id); ?>">

            <span class="wmacs-label" id="<?php echo esc_attr($id); ?>"><?php esc_html_e('Position', 'wemake-acs'); ?></span>

            <div class="wmacs-choices">
                <?php foreach ($option['options'] as $choice => $title) { ?>
                    <label class="wmacs-choice" for="<?php echo esc_attr($id . '-' . $choice); ?>">
                        <input type="radio" name="<?php echo esc_attr($key); ?>" id="<?php echo esc_attr($id . '-' . $choice); ?>" value="<?php echo esc_attr($choice); ?>"<?php checked($value, $choice); ?>>
                        <span><?php echo esc_html($title); ?></span>
                    </label>
                <?php } ?>
            </div>

        </div>

    <?php } elseif ($option['type'] == 'page') { ?>

        <label class="wmacs-field wmacs-field-page" for="<?php echo esc_attr($id); ?>">
            <?php
            echo esc_html($option['title']);

            // Prints nothing on a site without pages
            wp_dropdown_pages(array(
                'name'              => esc_attr($key),
                'id'                => esc_attr($id),
                'selected'          => (int) $value,
                'show_option_none'  => esc_html__('No page', 'wemake-acs'),
                'option_none_value' => '0',
            ));
            ?>
        </label>

    <?php } elseif ($option['type'] == 'checkbox') {

        $icons = wmacs_get_tools() + array('increase_text' => 'plus', 'decrease_text' => 'minus'); ?>

        <label class="wmacs-field wmacs-field-switch" for="<?php echo esc_attr($id); ?>">
            <?php if (isset($icons[$key])) echo wmacs_icon($icons[$key]); ?>
            <span class="wmacs-name"><?php echo esc_html($option['title']); ?></span>
            <input type="checkbox" class="wmacs-switch" name="<?php echo esc_attr($key); ?>" id="<?php echo esc_attr($id); ?>" value="1"<?php checked(!empty($value)); ?>>
        </label>

    <?php } else {

        // The browser's color field takes only #rrggbb; a color saved in another form stays editable as text

        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $value, $m)) $value = '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];

        $type = preg_match('/^#[0-9a-f]{6}$/i', $value) ? 'color' : 'text';
        $vars = wmacs_color_vars();

        if (!empty($option['hidden'])) { ?>

        <input type="hidden" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($value); ?>" data-name="<?php echo esc_attr($option['title']); ?>" data-default="<?php echo esc_attr($option['default']); ?>" data-vars="<?php echo esc_attr(implode(' ', $vars[$key])); ?>">

        <?php return; } ?>

        <label class="wmacs-field wmacs-field-color" for="<?php echo esc_attr($id); ?>">
            <input type="<?php echo esc_attr($type); ?>" name="<?php echo esc_attr($key); ?>" id="<?php echo esc_attr($id); ?>" value="<?php echo esc_attr($value); ?>" data-default="<?php echo esc_attr($option['default']); ?>" data-vars="<?php echo esc_attr(implode(' ', $vars[$key])); ?>">
            <span class="wmacs-name"><?php echo esc_html($option['title']); ?></span>
        </label>

    <?php }

}
