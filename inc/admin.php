<?php

if (!defined('WMACS_ABSPATH')) exit;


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


function wmacs_plugin_settings_page() {

    $saved = !empty($_POST['wmacs_update_options']);

    if ($saved) wmacs_save_options();

    $groups = array(
        'tools'        => __('Tools', 'wemake-acs'),
        'statement'    => __('Accessibility statement', 'wemake-acs'),
        'style'        => __('Style', 'wemake-acs'),
        'visibility'   => __('Visibility', 'wemake-acs'),
        'position_pc'  => __('Position (PC)', 'wemake-acs'),
        'position_mob' => __('Position (Mobile)', 'wemake-acs'),
    );

    $options = wmacs_get_options();

    ?>
    <div class="wrap wmacs-wrap">

        <h1><?php esc_html_e('Accessibility Settings', 'wemake-acs'); ?></h1>

        <?php if ($saved) { ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Settings successfully changed', 'wemake-acs'); ?></p></div>
        <?php } ?>

        <form method="post" action="" class="wmacs-form">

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
                        <button type="button" class="button wmacs-default-colors"><?php esc_html_e('Default colors', 'wemake-acs'); ?></button>
                    <?php } ?>

                </fieldset>

            <?php } ?>

            <button type="submit" class="button button-primary button-hero"><?php esc_html_e('Save settings', 'wemake-acs'); ?></button>

        </form>
    </div>
    <?php

}


function wmacs_settings_field($key, $option) {

    $id    = 'wmacs-' . str_replace('_', '-', $key);
    $value = wmacs_get_option($key);

    if ($option['type'] == 'radio') {

        foreach ($option['options'] as $choice => $title) { ?>
            <label class="wmacs-field" for="<?php echo esc_attr($id . '-' . $choice); ?>">
                <input type="radio" name="<?php echo esc_attr($key); ?>" id="<?php echo esc_attr($id . '-' . $choice); ?>" value="<?php echo esc_attr($choice); ?>"<?php checked($value, $choice); ?>>
                <?php echo esc_html($title); ?>
            </label>
        <?php }

    } elseif ($option['type'] == 'page') { ?>

        <label class="wmacs-field" for="<?php echo esc_attr($id); ?>">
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

    <?php } elseif ($option['type'] == 'checkbox') { ?>

        <label class="wmacs-field" for="<?php echo esc_attr($id); ?>">
            <input type="checkbox" name="<?php echo esc_attr($key); ?>" id="<?php echo esc_attr($id); ?>" value="1"<?php checked(!empty($value)); ?>>
            <?php echo esc_html($option['title']); ?>
        </label>

    <?php } else {

        // The browser's color field takes only #rrggbb; a color saved in another form stays editable as text

        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $value, $m)) $value = '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];

        $type = preg_match('/^#[0-9a-f]{6}$/i', $value) ? 'color' : 'text'; ?>

        <label class="wmacs-field wmacs-field-color" for="<?php echo esc_attr($id); ?>">
            <input type="<?php echo esc_attr($type); ?>" name="<?php echo esc_attr($key); ?>" id="<?php echo esc_attr($id); ?>" value="<?php echo esc_attr($value); ?>" data-default="<?php echo esc_attr($option['default']); ?>">
            <span><?php echo esc_html($option['title']); ?></span>
        </label>

    <?php }

}
