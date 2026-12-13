<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Isolated WordPress API stubs: not a real WordPress integration test.
define('ABSPATH', __DIR__);
$GLOBALS['allowed'] = false;
$GLOBALS['reads'] = 0;
$GLOBALS['multi'] = false;
function add_action($hook, $callback) { if ($hook === 'admin_menu') { $callback(); } }
function add_management_page($title, $menu, $cap, $slug, $callback) { $GLOBALS['menu'] = [$cap, $callback]; }
function current_user_can($cap) { return $cap === 'manage_options' && $GLOBALS['allowed']; }
function wp_die($message, $title, $args) { throw new RuntimeException((string)$args['response']); }
function get_site_transient($key) { ++$GLOBALS['reads']; return false; }
function wp_parse_url($url, $component) { return parse_url($url, $component); }
function home_url() { return 'https://example.invalid'; }
function force_ssl_admin() { return true; }
function is_multisite() { return $GLOBALS['multi']; }
function get_option($name, $default = null) { ++$GLOBALS['reads']; return ['users_can_register'=>'1','default_role'=>'subscriber'][$name] ?? $default; }
function esc_html($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
require __DIR__ . '/../wp-security-audit-toolkit.php';
function check(bool $ok, string $name): void { if (!$ok) { throw new RuntimeException($name); } echo "PASS: $name\n"; }
check($GLOBALS['menu'][0] === 'manage_options' && is_callable($GLOBALS['menu'][1]), 'menu capability and callback');
try { Portfolio\SecurityAudit\render_page(); $denied = false; } catch (RuntimeException $e) { $denied = $e->getMessage() === '403'; }
check($denied && $GLOBALS['reads'] === 0, 'denied before collecting observations');
$GLOBALS['allowed'] = true;
ob_start(); Portfolio\SecurityAudit\render_page(); $html = ob_get_clean();
check(str_contains($html, 'Security configuration') && substr_count($html, '<tr><th scope="row">') === 5, 'security table shows five checks');
check(str_contains($html, 'Registration default role</th><td>PASS'), 'single-site role observation');
$GLOBALS['multi'] = true;
ob_start(); Portfolio\SecurityAudit\render_page(); $html = ob_get_clean();
check(str_contains($html, 'Registration default role</th><td>UNKNOWN') && str_contains($html, 'Public registration</th><td>UNKNOWN'), 'multisite registration not inferred');
ob_start(); Portfolio\SecurityAudit\render_checks('<script>', [['<b>','<img>','<svg>']]); $html = ob_get_clean();
check(!str_contains($html, '<script>') && !str_contains($html, '<img>') && str_contains($html, '&lt;svg&gt;'), 'dynamic table output escaped');
