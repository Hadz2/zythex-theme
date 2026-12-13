<?php
if (!defined('ABSPATH')) exit;

/* ============================================================
   Leads list (wheel spins and lot-alert signups), welcome wheel
   prizes as real one-time WooCommerce coupons, admin list + CSV.
   ============================================================ */

/** Spin-the-wheel prizes, clockwise from the top. 'w' = weight (chance). Change odds with the zx_wheel_prizes filter. */
function zx_prizes() {
    return apply_filters('zx_wheel_prizes', array(
        array('n' => 'Buy 1 Get 1 Free', 'l' => array('Buy 1', 'Get 1 Free'), 't' => 'bogo', 'v' => 1,  'w' => 3),
        array('n' => '20% Off',          'l' => array('20%', 'OFF'),          't' => 'pct',  'v' => 20, 'w' => 12),
        array('n' => 'Free Shipping',    'l' => array('Free', 'Shipping'),    't' => 'ship', 'v' => 0,  'w' => 30),
        array('n' => '$10 Off',          'l' => array('$10', 'OFF'),          't' => 'amt',  'v' => 10, 'w' => 25),
        array('n' => '25% Off',          'l' => array('25%', 'OFF'),          't' => 'pct',  'v' => 25, 'w' => 1.5),
        array('n' => '15% Off',          'l' => array('15%', 'OFF'),          't' => 'pct',  'v' => 15, 'w' => 22),
        array('n' => 'Mystery Gift',     'l' => array('Mystery', 'Gift'),     't' => 'gift', 'v' => 15, 'w' => 6),
        array('n' => 'Buy 1 Get 2 Free', 'l' => array('Buy 1', 'Get 2 Free'), 't' => 'b1g2', 'v' => 2,  'w' => 0.5),
    ));
}
/** The wheel drawing (SVG). Slice 0 sits under the pointer at the top. */
function zx_wheel_svg() {
    $ps = zx_prizes(); $n = count($ps); $R = 160; $o = '';
    $step = 360 / $n;
    foreach ($ps as $i => $p) {
        $a0 = deg2rad($i * $step - $step / 2 - 90); $a1 = deg2rad($i * $step + $step / 2 - 90);
        $x0 = round($R * cos($a0), 2); $y0 = round($R * sin($a0), 2); $x1 = round($R * cos($a1), 2); $y1 = round($R * sin($a1), 2);
        $g = $i % 2;
        $o .= '<path d="M0 0L' . $x0 . ' ' . $y0 . 'A' . $R . ' ' . $R . ' 0 0 1 ' . $x1 . ' ' . $y1 . 'Z" fill="' . ($g ? '#0F7B5A' : '#F2F5F3') . '"/>';
        $tc = $g ? '#FFFFFF' : '#111312';
        $o .= '<g transform="rotate(' . ($i * $step) . ')"><text x="0" y="-104" text-anchor="middle" fill="' . $tc . '" font-family="Inter,sans-serif" font-weight="800" font-size="' . (strlen($p['l'][0]) > 5 ? 14 : 19) . '">' . esc_html($p['l'][0]) . '</text><text x="0" y="-84" text-anchor="middle" fill="' . $tc . '" font-family="Inter,sans-serif" font-weight="800" font-size="' . (strlen($p['l'][1]) > 6 ? 12.5 : 17) . '">' . esc_html($p['l'][1]) . '</text></g>';
    }
    return '<svg class="zw-svg" viewBox="-170 -170 340 340" aria-hidden="true"><circle r="168" fill="#0B5F46"/><g class="zw-rot">' . $o . '</g><circle r="166" fill="none" stroke="#0F7B5A" stroke-width="5"/></svg>';
}
function zx_wheel_odds() {
    $ps = zx_prizes(); $tot = 0; foreach ($ps as $p) $tot += $p['w'];
    $out = array(); foreach ($ps as $p) $out[] = esc_html($p['n']) . ' ' . rtrim(rtrim(number_format($p['w'] / $tot * 100, 1), '0'), '.') . '%';
    return implode(' &middot; ', $out);
}
function zx_pick_prize() {
    $ps = zx_prizes(); $tot = 0; foreach ($ps as $p) $tot += $p['w'];
    $r = mt_rand() / mt_getrandmax() * $tot;
    foreach ($ps as $i => $p) { $r -= $p['w']; if ($r <= 0) return $i; }
    return count($ps) - 1;
}

function zx_leads_table() { global $wpdb; return $wpdb->prefix . 'zx_leads'; }

function zx_leads_install() {
    global $wpdb;
    $t = zx_leads_table();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta("CREATE TABLE $t (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        created datetime NOT NULL,
        source varchar(20) NOT NULL,
        email varchar(190) NOT NULL,
        ckey char(64) NOT NULL,
        consent tinyint(1) NOT NULL DEFAULT 0,
        consent_text text,
        prize varchar(60) NOT NULL DEFAULT '',
        code varchar(40) NOT NULL DEFAULT '',
        reward_id varchar(40) NOT NULL DEFAULT '',
        opening varchar(64) NOT NULL DEFAULT '',
        PRIMARY KEY  (id),
        KEY src_key (source, ckey)
    ) " . $wpdb->get_charset_collate() . ";");
    update_option('zx_leads_db', '2');
}
add_action('init', function () { if (get_option('zx_leads_db') !== '2') zx_leads_install(); }); // 2: Launch Case reward_id + opening

function zx_lead_exists($source, $email) {
    global $wpdb;
    return (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . zx_leads_table() . ' WHERE source=%s AND ckey=%s', $source, hash('sha256', strtolower($email))));
}
function zx_lead_add($source, $email, $consent, $text, $prize = '', $code = '') {
    global $wpdb;
    $wpdb->insert(zx_leads_table(), array('created' => current_time('mysql'), 'source' => $source, 'email' => $email,
        'ckey' => hash('sha256', strtolower($email)), 'consent' => $consent ? 1 : 0, 'consent_text' => $text, 'prize' => $prize, 'code' => $code));
}
/** At most $max tries per hour from one address. */
function zx_rate_ok($tag, $max) {
    $k = 'zx_rl_' . $tag . '_' . md5(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
    $n = (int) get_transient($k);
    if ($n >= $max) return false;
    set_transient($k, $n + 1, HOUR_IN_SECONDS);
    return true;
}
function zx_post_email() {
    $v = isset($_POST['email']) ? trim(wp_unslash($_POST['email'])) : '';
    return is_email($v) ? strtolower($v) : '';
}

/* ---------- Welcome wheel ---------- */
function zx_make_coupon($p) {
    $code = 'ZX-' . strtoupper(wp_generate_password(8, false, false));
    $c = new WC_Coupon();
    $c->set_code($code);
    $c->set_description('Spin the wheel: ' . $p['n']);
    $c->set_individual_use(true);
    $c->set_usage_limit(1);
    $c->set_usage_limit_per_user(1);
    $c->set_date_expires(time() + 30 * DAY_IN_SECONDS);
    switch ($p['t']) {
        case 'pct':  $c->set_discount_type('percent'); $c->set_amount($p['v']); break;
        case 'ship': $c->set_discount_type('fixed_cart'); $c->set_amount(0); $c->set_free_shipping(true); break;
        case 'amt':  $c->set_discount_type('fixed_cart'); $c->set_amount($p['v']); break;
        default: $c->set_discount_type('fixed_cart'); $c->set_amount(0); // bogo + vial are worked out in zx fee below
    }
    $c->update_meta_data('_zx_prize', $p['t']);
    $c->save();
    return $code;
}

/** Try to put the visitor's prize code on their cart (keeps trying until it is accepted). */
function zx_apply_pending() {
    if (!function_exists('WC') || !WC()->session || !WC()->cart) return;
    $code = WC()->session->get('zx_pending');
    if (!$code) return;
    if (WC()->cart->has_discount($code)) { WC()->session->set('zx_pending', null); return; }
    if (WC()->cart->apply_coupon($code)) WC()->session->set('zx_pending', null);
}
add_action('woocommerce_add_to_cart', function () { zx_apply_pending(); }, 99);
add_action('template_redirect', function () { if (function_exists('is_cart') && (is_cart() || is_checkout())) zx_apply_pending(); }, 20);

/** Wheel prizes worked out on the cart: BOGO (cheapest vial free with 2+), B1G2 (2 cheapest free with 3+), Mystery Gift (cheapest item free, up to $15). */
add_action('woocommerce_cart_calculate_fees', function ($cart) {
    if (is_admin() && !defined('DOING_AJAX')) return;
    foreach ($cart->get_applied_coupons() as $code) {
        $co = new WC_Coupon($code);
        $ty = $co->get_meta('_zx_prize');
        if (!in_array($ty, array('bogo', 'b1g2', 'gift', 'vial'), true)) continue;
        $units = array();
        foreach ($cart->get_cart() as $it) for ($i = 0; $i < (int) $it['quantity']; $i++) $units[] = (float) $it['data']->get_price();
        sort($units);
        $d = 0; $lab = '';
        if ($ty === 'bogo' && count($units) >= 2) { $d = $units[0]; $lab = 'Buy 1 Get 1 Free'; }
        if ($ty === 'b1g2' && count($units) >= 3) { $d = $units[0] + $units[1]; $lab = 'Buy 1 Get 2 Free'; }
        if ($ty === 'gift' && $units) { $d = min(15, $units[0]); $lab = 'Mystery Gift'; }
        if ($ty === 'vial' && $units) { $d = min(60, $units[0]); $lab = 'free vial'; }
        if ($d > 0) $cart->add_fee('Wheel prize: ' . $lab, -round($d, 2), false);
    }
}, 20);

function zx_ajax_welcome() {
    if (!function_exists('WC')) wp_send_json(array('ok' => false, 'msg' => 'The store is not ready yet. Please try again.'));
    $email = zx_post_email();
    if (!$email) wp_send_json(array('ok' => false, 'msg' => 'Enter a valid email address.'));
    if (!zx_rate_ok('welcome', 10)) wp_send_json(array('ok' => false, 'msg' => 'Too many attempts. Please try again later.'));
    if (zx_lead_exists('welcome', $email)) wp_send_json(array('ok' => false, 'msg' => 'That email has already received its code.'));
    $ps = zx_prizes(); $idx = zx_pick_prize(); $p = $ps[$idx];
    $code = zx_make_coupon($p);
    if (null === WC()->cart) wc_load_cart();
    WC()->session->set_customer_session_cookie(true);
    WC()->session->set('zx_pending', $code);
    zx_apply_pending();
    wc_clear_notices();
    $how = array('bogo' => 'Add 2 or more vials and the cheapest one is free.', 'b1g2' => 'Add 3 or more vials and the 2 cheapest are free.', 'gift' => 'Your cheapest item (up to $15) is free. Add a Zythex H2O to claim it.', 'ship' => 'Free shipping on your order.', 'amt' => '$' . $p['v'] . ' off your order.', 'pct' => $p['v'] . '% off your order.');
    $hint = isset($how[$p['t']]) ? $how[$p['t']] : '';
    zx_lead_add('welcome', $email, true, 'Spun the welcome wheel and agreed to receive emails from Zythex Labs. Unsubscribe line shown on the form.', $p['n'], $code);
    zx_mail($email, 'You won ' . $p['n'] . ' at Zythex Labs', array('eyebrow' => 'Spin the Wheel', 'icon' => 'check', 'title' => 'You won ' . $p['n'],
        'preheader' => 'Use ' . $code . ' for ' . $p['n'] . '.', 'intro' => $hint,
        'reason' => 'You’re receiving this because you spun the wheel at Zythex Labs. To unsubscribe, reply with the word UNSUBSCRIBE.',
        'sections' => array(array('type' => 'code', 'label' => 'Your code', 'code' => $code, 'hint' => 'Single use, valid for 30 days. Cannot be combined with other offers.'),
            array('type' => 'button', 'label' => 'Shop the Catalog', 'url' => zx_url('shop')))));
    wp_send_json(array('ok' => true, 'idx' => $idx, 'name' => $p['n'], 'type' => $p['t'], 'hint' => $hint, 'code' => $code, 'count' => WC()->cart->get_cart_contents_count()));
}
add_action('wp_ajax_zx_welcome', 'zx_ajax_welcome');
add_action('wp_ajax_nopriv_zx_welcome', 'zx_ajax_welcome');

/* ---------- New lot alerts ---------- */
function zx_ajax_alert() {
    $email = zx_post_email();
    if (!$email) wp_send_json(array('ok' => false, 'msg' => 'Enter a valid email address.'));
    if (!zx_rate_ok('alert', 8)) wp_send_json(array('ok' => false, 'msg' => 'Too many attempts. Please try again later.'));
    if (!zx_lead_exists('lot-alerts', $email)) zx_lead_add('lot-alerts', $email, true, 'Subscribed to new lot alert emails from Zythex Labs.');
    wp_send_json(array('ok' => true, 'msg' => 'You are on the list. We will email you when a new lot or compound is posted.'));
}
add_action('wp_ajax_zx_alert', 'zx_ajax_alert');
add_action('wp_ajax_nopriv_zx_alert', 'zx_ajax_alert');

/* ---------- Admin: WooCommerce > Zythex leads (+ CSV export) ---------- */
add_action('admin_menu', function () {
    add_submenu_page('woocommerce', 'Zythex leads', 'Zythex leads', 'manage_woocommerce', 'zx-leads', 'zx_leads_page');
});
function zx_leads_page() {
    if (!current_user_can('manage_woocommerce')) return;
    global $wpdb; $t = zx_leads_table();
    $rows = $wpdb->get_results("SELECT * FROM $t ORDER BY id DESC LIMIT 500");
    $n_w = (int) $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE source IN ('wheel','welcome')");
    $n_a = (int) $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE source='lot-alerts'");
    $csv = wp_nonce_url(admin_url('admin-post.php?action=zx_leads_csv'), 'zx_leads_csv');
    echo '<div class="wrap"><h1>Zythex leads</h1><p>Wheel spins: <b>' . $n_w . '</b> &middot; Lot-alert signups: <b>' . $n_a . '</b> &middot; <a class="button button-primary" href="' . esc_url($csv) . '">Download CSV</a></p>';
    echo '<p>Only email anyone who ticked the marketing box or signed up for lot alerts, and include an unsubscribe link in every email.</p>';
    echo '<table class="widefat striped"><thead><tr><th>Date</th><th>Source</th><th>Email</th><th>Marketing OK</th><th>Prize</th><th>Code</th></tr></thead><tbody>';
    foreach ($rows as $r) echo '<tr><td>' . esc_html($r->created) . '</td><td>' . esc_html($r->source) . '</td><td>' . esc_html($r->email) . '</td><td>' . ($r->consent ? 'Yes' : 'No') . '</td><td>' . esc_html($r->prize) . '</td><td>' . esc_html($r->code) . '</td></tr>';
    if (!$rows) echo '<tr><td colspan="6">No leads yet.</td></tr>';
    echo '</tbody></table></div>';
}
add_action('admin_post_zx_leads_csv', function () {
    if (!current_user_can('manage_woocommerce') || !wp_verify_nonce(isset($_GET['_wpnonce']) ? $_GET['_wpnonce'] : '', 'zx_leads_csv')) wp_die('Not allowed.');
    global $wpdb;
    $rows = $wpdb->get_results('SELECT created,source,email,consent,prize,code FROM ' . zx_leads_table() . ' ORDER BY id DESC', ARRAY_A);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=zythex-leads-' . gmdate('Y-m-d') . '.csv');
    $o = fopen('php://output', 'w');
    fputcsv($o, array('date', 'source', 'email', 'marketing_ok', 'prize', 'code'));
    foreach ($rows as $r) {
        foreach ($r as $k => $v) if (is_string($v) && preg_match('/^[=+\-@]/', $v)) $r[$k] = "'" . $v; // spreadsheet formula safety
        fputcsv($o, $r);
    }
    fclose($o); exit;
});
