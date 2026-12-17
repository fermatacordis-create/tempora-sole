<?php

declare(strict_types=1);

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Solo se borra si el administrador lo pidió en Ajustes. Los pedidos no se tocan.
(static function (): void {
    $clean = static function (): void {
        $settings = get_option('tempora_settings');
        if (!is_array($settings) || empty($settings['wipe'])) {
            return;
        }
        foreach (['tempora_settings', 'tempora_soldout', 'tempora_reviewed_year'] as $option) {
            delete_option($option);
        }
        wp_clear_scheduled_hook('tempora_change');
        wp_unschedule_hook('tempora_release');
    };

    if (!is_multisite()) {
        $clean();

        return;
    }
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $site) {
        switch_to_blog((int) $site);
        $clean();
        restore_current_blog();
    }
})();
