<?php
/**
 * Plugin Name: WP Security Audit Toolkit
 * Description: Read-only security configuration review for authorized WordPress administrators.
 * Version: 0.1.0
 * Requires at least: 6.3
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 * Text Domain: wp-security-audit-toolkit
 */
namespace Portfolio\SecurityAudit;

if (!defined('ABSPATH')) { exit; }
require_once __DIR__ . '/security-checks.php';

add_action('admin_menu', static function (): void {
    add_management_page('Security Audit Toolkit', 'Security Audit Toolkit', 'manage_options', 'wp-security-audit-toolkit', __NAMESPACE__ . '\\render_page');
});

function render_page(): void {
    if (!current_user_can('manage_options')) {
        wp_die('Access denied.', '', ['response' => 403]);
        return;
    }
    $multi = is_multisite();
    $rows = security_evaluate([
        'admin_ssl' => force_ssl_admin(),
        'registration' => $multi ? null : registration_setting(get_option('users_can_register', null)),
        'default_role' => $multi ? null : get_option('default_role', null),
        'automatic_updater_disabled' => defined('AUTOMATIC_UPDATER_DISABLED') ? AUTOMATIC_UPDATER_DISABLED : false,
        'file_modifications_disabled' => defined('DISALLOW_FILE_MODS') ? DISALLOW_FILE_MODS : false,
    ]);
    echo '<div class="wrap"><h1>WP Security Audit Toolkit</h1><p>Read-only configuration review. A pass is not proof that your site is secure. Review recommendations with your administrator.</p>';
    render_checks('Security configuration', $rows);
    echo '</div>';
}

function render_checks(string $heading, array $checks): void {
    echo '<h2>' . esc_html($heading) . '</h2><table class="widefat striped"><thead><tr><th scope="col">Check</th><th scope="col">Status</th><th scope="col">Recommendation</th></tr></thead><tbody>';
    foreach ($checks as $row) {
        echo '<tr><th scope="row">' . esc_html($row[0]) . '</th><td>' . esc_html($row[1]) . '</td><td>' . esc_html($row[2]) . '</td></tr>';
    }
    echo '</tbody></table>';
}
