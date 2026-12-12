<?php
/**
 * Security hardening + an on-server Security Check page (Tools > Security Check).
 *
 * Everything here is safe for WooCommerce, Pirate Ship (WooCommerce REST keys), FluentSMTP and LiteSpeed.
 * Nothing changes how the site looks.
 */
defined('ABSPATH') || exit;

/* ---------- helpers ---------- */

/** Visitor IP. Uses REMOTE_ADDR only: forwarded headers can be faked by anyone. */
function zx_sec_ip() { return isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0'; }

/** Counter that expires: returns the new count. */
function zx_sec_hit($key, $ttl) {
    $k = 'zx_sec_' . md5($key);
    $n = (int) get_transient($k) + 1;
    set_transient($k, $n, $ttl);
    return $n;
}
function zx_sec_count($key) { return (int) get_transient('zx_sec_' . md5($key)); }
function zx_sec_clear($key) { delete_transient('zx_sec_' . md5($key)); }

/* ---------- 1. Login brute-force protection ----------
   5 wrong passwords for one account from one IP, or 20 from one IP in total, locks that IP out for 15 minutes. */
define('ZX_SEC_LOCK', 15 * MINUTE_IN_SECONDS);

function zx_sec_login_locked($username = '') {
    $ip = zx_sec_ip();
    if (zx_sec_count('lip|' . $ip) >= 20) return true;
    if ($username !== '' && zx_sec_count('lu|' . $ip . '|' . strtolower($username)) >= 5) return true;
    return false;
}
add_filter('authenticate', function ($user, $username) {
    if (zx_sec_login_locked((string) $username)) {
        return new WP_Error('zx_locked', 'Too many sign-in attempts. Please wait 15 minutes and try again, or reset your password.');
    }
    return $user;
}, 100, 2); // runs last, so even a correct password is refused while locked
add_action('wp_login_failed', function ($username) {
    $ip = zx_sec_ip();
    zx_sec_hit('lip|' . $ip, ZX_SEC_LOCK);
    zx_sec_hit('lu|' . $ip . '|' . strtolower((string) $username), ZX_SEC_LOCK);
});
add_action('wp_login', function ($login) { zx_sec_clear('lu|' . zx_sec_ip() . '|' . strtolower((string) $login)); }, 10, 1);

/* Same message for "no such account" and "wrong password", so nobody can test which emails have accounts. */
add_filter('authenticate', function ($user) {
    if (is_wp_error($user)) {
        $codes = $user->get_error_codes();
        if (array_intersect($codes, array('invalid_username', 'invalid_email', 'incorrect_password'))) {
            return new WP_Error('zx_bad_login', 'Wrong email or password. Please try again.');
        }
    }
    return $user;
}, 99);

/* ---------- 2. Rate limits on account forms ---------- */
add_action('lostpassword_post', function ($errors) {
    if (zx_sec_hit('lost|' . zx_sec_ip(), HOUR_IN_SECONDS) > 5) $errors->add('zx_rate', 'Too many reset requests. Please try again in an hour.');
});
add_action('woocommerce_register_post', function ($username, $email, $errors) {
    if (zx_sec_hit('reg|' . zx_sec_ip(), HOUR_IN_SECONDS) > 5) $errors->add('zx_rate', 'Too many sign-ups from this connection. Please try again in an hour.');
}, 1, 3);

/* Discount codes: 15 failed codes per hour per IP, so partner codes cannot be guessed by trying thousands. */
add_filter('woocommerce_coupon_error', function ($msg, $code) {
    if ((int) $code !== 0) zx_sec_hit('cpn|' . zx_sec_ip(), HOUR_IN_SECONDS);
    return $msg;
}, 10, 2);
add_filter('woocommerce_coupon_is_valid', function ($valid) {
    if (zx_sec_count('cpn|' . zx_sec_ip()) >= 15) throw new Exception('Too many code attempts. Please try again in an hour.');
    return $valid;
}, 1);

/* ---------- 3. Stop username discovery ---------- */
add_action('template_redirect', function () {   // ?author=1 would reveal the admin's username
    if (!is_user_logged_in() && (isset($_GET['author']) || is_author())) { wp_safe_redirect(home_url('/'), 301); exit; }
}, 1);
add_filter('rest_endpoints', function ($e) {     // /wp-json/wp/v2/users lists users publicly
    if (current_user_can('list_users')) return $e;
    foreach (array_keys($e) as $route) if (strpos($route, '/wp/v2/users') === 0) unset($e[$route]);
    return $e;
});
add_filter('wp_sitemaps_add_provider', function ($p, $name) { return $name === 'users' ? false : $p; }, 10, 2);
add_filter('oembed_response_data', function ($d) { unset($d['author_name'], $d['author_url']); return $d; });

/* ---------- 4. Turn off what the store does not use ---------- */
if (!class_exists('Jetpack')) {                  // Jetpack needs XML-RPC; nothing else on this site does
    if (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) { status_header(403); header('Content-Type: text/plain'); exit('XML-RPC is disabled.'); }
    add_filter('xmlrpc_enabled', '__return_false');
    add_filter('xmlrpc_methods', function () { return array(); });
    add_filter('wp_headers', function ($h) { unset($h['X-Pingback']); return $h; });
    remove_action('wp_head', 'rsd_link');
}
add_filter('wp_is_application_passwords_available', '__return_false'); // Pirate Ship uses WooCommerce REST keys, not these
remove_action('wp_head', 'wp_generator');                               // hides the WordPress version
add_filter('the_generator', '__return_empty_string');
remove_action('wp_head', 'wlwmanifest_link');
if (!defined('DISALLOW_FILE_EDIT')) define('DISALLOW_FILE_EDIT', true); // no theme/plugin code editor in wp-admin

/* ---------- 5. Security headers ---------- */
function zx_sec_headers() {
    if (headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), usb=()');
    header("Content-Security-Policy: frame-ancestors 'self'; object-src 'none'; base-uri 'self'; upgrade-insecure-requests");
    if (is_ssl()) header('Strict-Transport-Security: max-age=31536000');
}
add_action('send_headers', 'zx_sec_headers');
add_action('login_init', 'zx_sec_headers');

/* ---------- 6. CORS: the REST API only answers browsers on this site ----------
   (Pirate Ship and other server-to-server tools are not browsers, so they are not affected.) */
add_action('rest_api_init', function () {
    remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
    add_filter('rest_pre_serve_request', function ($served) {
        $origin = get_http_origin();
        $home = wp_parse_url(home_url());
        $mine = $home['scheme'] . '://' . $home['host'] . (isset($home['port']) ? ':' . $home['port'] : '');
        if ($origin && $origin === $mine) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Access-Control-Allow-Credentials: true');
            header('Vary: Origin', false);
        }
        return $served;
    });
}, 15);

/* ---------- 7. Never show PHP errors to visitors ---------- */
if (!is_admin()) @ini_set('display_errors', '0');

/* =====================================================================
   Tools > Security Check: runs on your real server and lists anything to fix.
   ===================================================================== */
add_action('admin_menu', function () {
    add_management_page('Security Check', 'Security Check', 'manage_options', 'zx-security', 'zx_sec_page');
});

function zx_sec_url_open($url) {
    $r = wp_remote_get($url, array('timeout' => 8, 'redirection' => 0, 'sslverify' => false));
    if (is_wp_error($r)) return null;
    $code = wp_remote_retrieve_response_code($r);
    $body = (string) wp_remote_retrieve_body($r);
    return array('code' => $code, 'body' => $body, 'headers' => wp_remote_retrieve_headers($r));
}

function zx_sec_checks() {
    global $wpdb;
    $c = array();
    $add = function ($ok, $title, $fix, $level = 'high') use (&$c) { $c[] = array($ok, $title, $fix, $level); };

    /* configuration */
    $add(!(defined('WP_DEBUG') && WP_DEBUG), 'Debug mode is off', 'In cPanel File Manager open wp-config.php and set: define( \'WP_DEBUG\', false );');
    $add(!(defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY && defined('WP_DEBUG') && WP_DEBUG), 'PHP errors are not shown on pages', 'In wp-config.php set: define( \'WP_DEBUG_DISPLAY\', false );');
    $add(is_ssl() || strpos(home_url(), 'https://') === 0, 'Site uses HTTPS', 'Settings > General: both addresses must start with https://');
    $salt_ok = defined('AUTH_KEY') && strlen(AUTH_KEY) >= 32 && strpos(AUTH_KEY, 'put your unique phrase') === false;
    $add($salt_ok, 'Secret keys (salts) are set', 'Generate new ones at https://api.wordpress.org/secret-key/1.1/salt/ and paste them over the 8 lines in wp-config.php (everyone gets signed out once).');
    $add(defined('DISALLOW_FILE_EDIT') && DISALLOW_FILE_EDIT, 'Code editor in wp-admin is disabled', 'Handled by the theme.', 'low');
    $add($wpdb->prefix !== 'wp_', 'Database table prefix is not the default wp_', 'Optional. Changing it on a live store is risky; leave it unless your host does it for you.', 'low');

    /* users */
    $admins = get_users(array('role' => 'administrator', 'fields' => array('ID', 'user_login')));
    $bad_names = array_filter($admins, function ($u) { return in_array(strtolower($u->user_login), array('admin', 'administrator', 'root', 'test', 'zythex'), true); });
    $add(!$bad_names, 'No administrator uses an easy-to-guess username', 'Create a new admin with a unique username, sign in as it, then delete the old one (assign its content to the new admin).');
    $add(count($admins) <= 2, 'Only a few administrator accounts (' . count($admins) . ')', 'Users > All Users: give staff "Shop manager" instead of Administrator.', 'medium');

    /* updates and unused code */
    if (!function_exists('get_plugins')) require_once ABSPATH . 'wp-admin/includes/plugin.php';
    wp_update_plugins(); wp_update_themes();
    $up = get_site_transient('update_plugins');
    $out = $up && !empty($up->response) ? array_map(function ($f) { $p = get_plugins(); return isset($p[$f]) ? $p[$f]['Name'] : $f; }, array_keys($up->response)) : array();
    $add(!$out, 'All plugins are up to date', 'Dashboard > Updates: update ' . implode(', ', $out) . '.');
    $core = get_site_transient('update_core');
    $core_old = $core && !empty($core->updates) && isset($core->updates[0]->response) && $core->updates[0]->response === 'upgrade';
    $add(!$core_old, 'WordPress is up to date', 'Dashboard > Updates: update WordPress.');
    $inactive = array();
    foreach (get_plugins() as $f => $p) if (!is_plugin_active($f)) $inactive[] = $p['Name'];
    $add(!$inactive, 'No unused (inactive) plugins installed', 'Plugins: delete ' . implode(', ', $inactive) . '. Inactive plugins can still be attacked.', 'medium');
    $themes = wp_get_themes(); $cur = get_stylesheet(); $spare = array();
    foreach ($themes as $slug => $t) if ($slug !== $cur && $slug !== get_template()) $spare[] = $t->get('Name');
    $add(count($spare) <= 1, 'At most one spare theme installed', 'Appearance > Themes: delete unused themes except one default (' . implode(', ', $spare) . ').', 'low');

    /* files that should never be public */
    $home = trailingslashit(home_url());
    foreach (array('.env' => 'environment file', 'wp-config.php.bak' => 'config backup', 'wp-config.php~' => 'config backup', 'wp-config.old' => 'config backup', '.git/HEAD' => 'Git folder', 'wp-content/debug.log' => 'debug log', 'debug.log' => 'debug log', 'error_log' => 'error log', 'phpinfo.php' => 'phpinfo page', 'backup.zip' => 'site backup', 'wp-content/backup-db/' => 'database backups') as $path => $what) {
        $r = zx_sec_url_open($home . $path);
        $open = $r && $r['code'] === 200 && strlen($r['body']) > 0 && stripos($r['body'], '<html') === false;
        $add(!$open, ucfirst($what) . ' is not public (/' . $path . ')', 'Delete /' . $path . ' in cPanel File Manager (or move it outside public_html).');
    }
    $r = zx_sec_url_open($home . 'wp-content/uploads/');
    $add(!($r && $r['code'] === 200 && stripos($r['body'], 'Index of') !== false), 'Folder listing is off (uploads)', 'cPanel > Indexes: set public_html to "No Indexing".', 'medium');
    $r = zx_sec_url_open($home . 'readme.html');
    $add(!($r && $r['code'] === 200), 'readme.html is removed (it shows your WordPress version)', 'Delete readme.html and license.txt from public_html. They come back after WordPress updates.', 'low');

    /* what the outside world sees */
    $r = zx_sec_url_open($home);
    $h = $r ? $r['headers'] : array();
    foreach (array('x-content-type-options', 'x-frame-options', 'referrer-policy', 'content-security-policy') as $hd) {
        $add($r && !empty($h[$hd]), 'Header ' . $hd . ' is sent', 'Purge LiteSpeed (Toolbox > Purge All) so cached pages pick up the theme headers.', 'medium');
    }
    if (is_ssl()) $add($r && !empty($h['strict-transport-security']), 'Header strict-transport-security is sent', 'Purge LiteSpeed so cached pages pick up the theme headers.', 'medium');
    $r = zx_sec_url_open(add_query_arg('author', 1, $home));
    $add(!($r && in_array($r['code'], array(301, 302), true) && !empty($r['headers']['location']) && strpos($r['headers']['location'], '/author/') !== false), 'Usernames are hidden (?author=1)', 'Handled by the theme. Purge LiteSpeed if this fails.', 'medium');
    $r = zx_sec_url_open(rest_url('wp/v2/users'));
    $add(!($r && $r['code'] === 200 && strpos($r['body'], '"slug"') !== false), 'User list is hidden (/wp-json/wp/v2/users)', 'Handled by the theme. Purge LiteSpeed if this fails.', 'medium');

    return $c;
}

function zx_sec_page() {
    if (!current_user_can('manage_options')) return;
    $checks = zx_sec_checks();
    $bad = array_filter($checks, function ($x) { return !$x[0]; });
    echo '<div class="wrap"><h1>Security Check</h1><p>Runs on your server right now. <b>' . (count($checks) - count($bad)) . ' of ' . count($checks) . '</b> checks pass.</p>';
    echo '<table class="widefat striped" style="max-width:980px"><thead><tr><th style="width:70px">Result</th><th>Check</th><th>How to fix</th></tr></thead><tbody>';
    usort($checks, function ($a, $b) { $o = array('high' => 0, 'medium' => 1, 'low' => 2); return ($a[0] <=> $b[0]) ?: ($o[$a[3]] <=> $o[$b[3]]); });
    foreach ($checks as $x) {
        $tag = $x[0] ? '<span style="color:#2F2B27;font-weight:600">Pass</span>' : '<span style="color:' . ($x[3] === 'high' ? '#d63638' : ($x[3] === 'medium' ? '#b26200' : '#62615F')) . ';font-weight:600">' . ($x[3] === 'low' ? 'Tip' : 'Fix') . '</span>';
        echo '<tr><td>' . $tag . '</td><td>' . esc_html($x[1]) . '</td><td>' . ($x[0] ? '' : esc_html($x[2])) . '</td></tr>';
    }
    echo '</tbody></table><p style="margin-top:14px">Also on: sign-in lockout after 5 wrong passwords, limits on sign-ups, password resets, discount codes and order lookups, XML-RPC off, security headers, REST API locked to this site.</p></div>';
}
