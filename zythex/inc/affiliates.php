<?php
if (!defined('ABSPATH')) exit;

/* ============================================================
   Partner (affiliate) program: applications (approved by hand),
   referral links + codes, order attribution, commissions with a
   30 day confirmation window, partner dashboard, admin screens.
   Payouts are made by you, by hand (WooCommerce > Partners).
   ============================================================ */

function zx_aff_tiers() {
    /* Flat 20% for every partner. Existing commission rows keep the rate they were recorded at. */
    return array(array('n' => 'Partner', 'r' => 20, 'min' => 0, 't' => 'Flat rate on every eligible order'));
}
function zx_aff_tier_for($sales) { $t = null; foreach (zx_aff_tiers() as $x) if ($sales >= $x['min']) $t = $x; return $t; }
function zx_aff_next_tier($sales) { foreach (zx_aff_tiers() as $x) if ($sales < $x['min']) return $x; return null; }
function zx_aff_cfg($k) { $c = array('customer_pct' => 10, 'confirm_days' => 30, 'min_payout' => 50, 'cookie_days' => 30,
        /* true: partners get their code the moment they join. false: you approve each one in WooCommerce > Partners. */
        'auto_approve' => true); return $c[$k]; }

function zx_aff_t($n) { global $wpdb; return $wpdb->prefix . 'zx_' . $n; }

function zx_aff_install() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $cs = $wpdb->get_charset_collate();
    dbDelta('CREATE TABLE ' . zx_aff_t('affiliates') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        created datetime NOT NULL,
        user_id bigint(20) unsigned NOT NULL DEFAULT 0,
        name varchar(120) NOT NULL DEFAULT '',
        email varchar(190) NOT NULL DEFAULT '',
        platform varchar(40) NOT NULL DEFAULT '',
        handle varchar(190) NOT NULL DEFAULT '',
        code varchar(40) NOT NULL DEFAULT '',
        status varchar(12) NOT NULL DEFAULT 'pending',
        payout_note text,
        PRIMARY KEY  (id),
        KEY user_id (user_id),
        KEY code (code)
    ) $cs;");
    dbDelta('CREATE TABLE ' . zx_aff_t('commissions') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        created datetime NOT NULL,
        aff_id bigint(20) unsigned NOT NULL,
        order_id bigint(20) unsigned NOT NULL,
        base decimal(12,2) NOT NULL DEFAULT 0,
        rate decimal(5,2) NOT NULL DEFAULT 0,
        amount decimal(12,2) NOT NULL DEFAULT 0,
        status varchar(12) NOT NULL DEFAULT 'pending',
        confirm_date datetime NOT NULL,
        paid_date datetime DEFAULT NULL,
        PRIMARY KEY  (id),
        KEY aff_id (aff_id),
        KEY order_id (order_id)
    ) $cs;");
    dbDelta('CREATE TABLE ' . zx_aff_t('clicks') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        created datetime NOT NULL,
        aff_id bigint(20) unsigned NOT NULL,
        iph char(32) NOT NULL DEFAULT '',
        PRIMARY KEY  (id),
        KEY aff_id (aff_id)
    ) $cs;");
    update_option('zx_aff_db', '1');
}
add_action('init', function () {
    if (get_option('zx_aff_db') !== '1') zx_aff_install();
    if (get_option('zx_aff_pages') !== '1') {
        foreach (array('partner-program' => array('Partner Program', 'page-partner.php'), 'partner-dashboard' => array('Partner Dashboard', 'page-partner-dashboard.php')) as $slug => $p) {
            if (get_page_by_path($slug)) continue;
            $id = wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => $p[0], 'post_name' => $slug, 'post_content' => ''));
            if ($id) update_post_meta($id, '_wp_page_template', $p[1]);
        }
        update_option('zx_aff_pages', '1');
    }
    if (!wp_next_scheduled('zx_aff_daily')) wp_schedule_event(time() + 600, 'daily', 'zx_aff_daily');
});

/* ---------- lookups ---------- */
function zx_aff_get($id) { global $wpdb; return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . zx_aff_t('affiliates') . ' WHERE id=%d', $id)); }
function zx_aff_by_code($code) {
    global $wpdb; $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    if ($code === '') return null;
    return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . zx_aff_t('affiliates') . " WHERE code=%s AND status='approved'", $code));
}
function zx_aff_by_user($uid) {
    global $wpdb; if (!$uid) return null;
    return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . zx_aff_t('affiliates') . ' WHERE user_id=%d ORDER BY id DESC LIMIT 1', $uid));
}
function zx_aff_sales30($id, $before = null) {
    global $wpdb; $since = gmdate('Y-m-d H:i:s', current_time('timestamp', true) - 30 * DAY_IN_SECONDS);
    return (float) $wpdb->get_var($wpdb->prepare('SELECT COALESCE(SUM(base),0) FROM ' . zx_aff_t('commissions') . " WHERE aff_id=%d AND status<>'void' AND created>=%s", $id, get_date_from_gmt($since)));
}
function zx_aff_link($a) { return add_query_arg('ref', $a->code, home_url('/')); }
/** Plain dollar amount for the dashboard. */
function zx_money($n) { return '$' . number_format((float) $n, 2); }
function zx_aff_payout_methods() { return array('Zelle', 'PayPal', 'Cash App', 'Venmo', 'Other'); }

/* ---------- joining ----------
   Works signed in or signed out. Signed out, the form also creates the customer account. */
function zx_aff_handle_apply() {
    $back = zx_url('partner');
    $go = function ($q) use ($back) { wp_safe_redirect(add_query_arg($q, $back) . '#AAFFFF-apply'); exit; };
    if (!wp_verify_nonce(isset($_POST['_wpnonce']) ? $_POST['_wpnonce'] : '', 'zx_aff_apply')) $go(array('e' => 'x'));
    if (!empty($_POST['zx_hp'])) $go(array('e' => 'x'));
    if (!zx_rate_ok('aff', 8)) $go(array('e' => 'r'));
    $name = sanitize_text_field(wp_unslash(isset($_POST['pn']) ? $_POST['pn'] : ''));
    $plat = sanitize_text_field(wp_unslash(isset($_POST['pp']) ? $_POST['pp'] : ''));
    $handle = sanitize_text_field(wp_unslash(isset($_POST['ph']) ? $_POST['ph'] : ''));
    if ($name === '' || $handle === '' || empty($_POST['pa'])) $go(array('e' => 'f'));
    $want = isset($_POST['pc']) ? trim(wp_unslash($_POST['pc'])) : '';
    if ($want !== '') { $chk = zx_aff_code_check($want); if (!$chk[0]) $go(array('e' => 'c', 'cm' => rawurlencode(wp_strip_all_tags(html_entity_decode($chk[1]))), 'pc' => rawurlencode(zx_aff_norm_code($want)), 'ph' => rawurlencode($handle), 'pp' => rawurlencode($plat))); }
    if (!is_user_logged_in()) { wp_safe_redirect(add_query_arg(array('tab' => 'register', 'redirect_to' => rawurlencode($back . '#AAFFFF-apply')), zx_url('account'))); exit; }
    if (function_exists('zx_needs_verify') && zx_needs_verify()) { wp_safe_redirect(add_query_arg('redirect_to', rawurlencode($back . '#AAFFFF-apply'), zx_url('account'))); exit; }
    $u = wp_get_current_user();
    if (zx_aff_by_user($u->ID)) { wp_safe_redirect(zx_url('partner-dash')); exit; }
    if ($want !== '') update_user_meta($u->ID, '_zx_aff_wanted', strtoupper($want)); else delete_user_meta($u->ID, '_zx_aff_wanted');
    global $wpdb;
    $wpdb->insert(zx_aff_t('affiliates'), array('created' => current_time('mysql'), 'user_id' => $u->ID, 'name' => $name, 'email' => $u->user_email, 'platform' => $plat, 'handle' => $handle, 'status' => 'pending'));
    $a = zx_aff_get($wpdb->insert_id);
    if ($a && zx_aff_cfg('auto_approve')) {
        $code = zx_aff_approve($a);
        zx_mail(get_option('admin_email'), 'New Zythex partner: ' . $name, array('eyebrow' => 'Admin alert', 'icon' => 'user', 'title' => 'New partner joined',
            'intro' => zx_em_e($name) . ' just joined the partner program and their code is live.', 'reason' => 'Admin notification from your Zythex Labs website.',
            'sections' => array(array('type' => 'rows', 'items' => array(array('Name', zx_em_e($name)), array('Email', zx_em_e($u->user_email)), array('Platform', zx_em_e($plat)), array('Handle or link', zx_em_e($handle)), array('Code', zx_em_e($code)))),
                array('type' => 'button', 'label' => 'Manage Partners', 'url' => admin_url('admin.php?page=zx-partners')))));
        wp_safe_redirect(add_query_arg('welcome', '1', zx_url('partner-dash'))); exit;
    }
    zx_mail(get_option('admin_email'), 'New Zythex partner application', array('eyebrow' => 'Admin alert', 'icon' => 'user', 'title' => 'New partner application',
        'intro' => zx_em_e($name) . ' applied to the partner program and is waiting for your review.', 'reason' => 'Admin notification from your Zythex Labs website.',
        'sections' => array(array('type' => 'rows', 'items' => array(array('Name', zx_em_e($name)), array('Email', zx_em_e($u->user_email)), array('Platform', zx_em_e($plat)), array('Handle or link', zx_em_e($handle)))),
            array('type' => 'button', 'label' => 'Review Application', 'url' => admin_url('admin.php?page=zx-partners')))));
    wp_safe_redirect(add_query_arg('ok', '1', $back) . '#AAFFFF-apply'); exit;
}
add_action('admin_post_zx_aff_apply', 'zx_aff_handle_apply');
add_action('admin_post_nopriv_zx_aff_apply', function () { wp_safe_redirect(add_query_arg(array('tab' => 'register', 'redirect_to' => rawurlencode(zx_url('partner') . '#AAFFFF-apply')), zx_url('account'))); exit; });

/** Approve a partner: create their personal discount code (a WooCommerce coupon) and email them. Returns the code. */
function zx_aff_approve($a) {
    global $wpdb;
    if ($a->status === 'approved' && $a->code) return $a->code;
    $code = zx_aff_make_code($a);
    $c = new WC_Coupon(); $c->set_code($code); $c->set_discount_type('percent'); $c->set_amount(zx_aff_cfg('customer_pct'));
    $c->set_individual_use(true); $c->set_description('Partner code for ' . $a->name);
    $c->update_meta_data('_zx_aff_id', (int) $a->id); $c->save();
    $wpdb->update(zx_aff_t('affiliates'), array('status' => 'approved', 'code' => $code), array('id' => $a->id));
    $a = zx_aff_get($a->id); $w = zx_em_partner_welcome($a);
    zx_mail($a->email, $w['subject'], $w['o']);
    return $code;
}

/* ---------- custom codes ---------- */
function zx_aff_code_rules() { return array('min' => 4, 'max' => 15, 'change_days' => 30); }
function zx_aff_norm_code($c) { return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $c)); }
/** Is this code free to use? Checks every partner (any status) and every discount code in the store, ignoring capitals. */
function zx_aff_code_check($raw, $aff_id = 0) {
    $r = zx_aff_code_rules();
    $raw = trim((string) $raw);
    if ($raw === '') return array(false, 'Enter a code.', '');
    if (!preg_match('/^[A-Za-z0-9]+$/', $raw)) return array(false, 'Use letters and numbers only (no spaces or symbols).', '');
    $code = strtoupper($raw);
    if (strlen($code) < $r['min'] || strlen($code) > $r['max']) return array(false, 'Use ' . $r['min'] . ' to ' . $r['max'] . ' letters or numbers.', $code);
    $reserved = array('ADMIN', 'STAFF', 'SUPPORT', 'OFFICIAL', 'TEST', 'TESTING', 'FREE', 'WELCOME', 'DISCOUNT', 'SALE', 'PROMO', 'COUPON', 'GIFT', 'REFUND', 'OWNER', 'NULL');
    if (in_array($code, $reserved, true) || strpos($code, 'ZYTHEX') === 0 || strpos($code, 'ZXLABS') === 0) return array(false, 'That code is reserved. Try another.', $code);
    global $wpdb;
    $owner = $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . zx_aff_t('affiliates') . ' WHERE UPPER(code)=%s AND id<>%d LIMIT 1', $code, (int) $aff_id));
    if ($owner) return array(false, $code . ' is already taken. Try another.', $code);
    $cid = function_exists('wc_get_coupon_id_by_code') ? wc_get_coupon_id_by_code($code) : 0;
    if ($cid && (int) get_post_meta($cid, '_zx_aff_id', true) !== (int) $aff_id) return array(false, $code . ' is already taken. Try another.', $code);
    if ($cid && !$aff_id) return array(false, $code . ' is already taken. Try another.', $code);
    return array(true, $code . ' is available.', $code);
}
/** Live availability check while typing (signed-in users only). */
add_action('wp_ajax_zx_code_check', function () {
    if (!zx_rate_ok('codechk', 120)) wp_send_json(array('ok' => false, 'msg' => 'Slow down a little and try again.'));
    $a = zx_aff_by_user(get_current_user_id());
    $r = zx_aff_code_check(isset($_POST['code']) ? wp_unslash($_POST['code']) : '', $a ? (int) $a->id : 0);
    if ($r[0] && $a && strtoupper((string) $a->code) === $r[2]) $r[1] = 'That&rsquo;s your current code.';
    wp_send_json(array('ok' => $r[0], 'msg' => $r[1], 'code' => $r[2]));
});
/** Suggested code for the join form. */
function zx_aff_suggest_code($name) {
    $base = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', strtok((string) $name, ' ')), 0, 8));
    if (strlen($base) < 2) $base = 'LAB';
    foreach (array('10', '', '20', 'LAB') as $suf) { $c = $base . $suf; if (strlen($c) >= 4 && zx_aff_code_check($c)[0]) return $c; }
    for ($i = 0; $i < 20; $i++) { $c = $base . wp_rand(11, 99); if (zx_aff_code_check($c)[0]) return $c; }
    return $base . wp_rand(1000, 9999);
}

function zx_aff_make_code($a) {
    $want = $a->user_id ? (string) get_user_meta($a->user_id, '_zx_aff_wanted', true) : '';
    if ($want !== '' && zx_aff_code_check($want, (int) $a->id)[0]) return strtoupper($want);
    return zx_aff_suggest_code($a->name);
}
add_action('admin_post_zx_aff_review', function () {
    if (!current_user_can('manage_woocommerce') || !wp_verify_nonce(isset($_POST['_wpnonce']) ? $_POST['_wpnonce'] : '', 'zx_aff_review')) wp_die('Not allowed.');
    global $wpdb; $a = zx_aff_get(absint($_POST['id']));
    $d = isset($_POST['d']) ? $_POST['d'] : '';
    if ($a && $d === 'approve' && $a->status !== 'approved') {
        zx_aff_approve($a);
    } elseif ($a && $d === 'reject') {
        $wpdb->update(zx_aff_t('affiliates'), array('status' => 'rejected'), array('id' => $a->id));
    } elseif ($a && $d === 'suspend') {
        $wpdb->update(zx_aff_t('affiliates'), array('status' => 'suspended'), array('id' => $a->id));
        if ($a->code && ($cid = wc_get_coupon_id_by_code($a->code))) wp_trash_post($cid);
    }
    wp_safe_redirect(admin_url('admin.php?page=zx-partners')); exit;
});
add_action('admin_post_zx_aff_pay', function () {
    if (!current_user_can('manage_woocommerce') || !wp_verify_nonce(isset($_POST['_wpnonce']) ? $_POST['_wpnonce'] : '', 'zx_aff_pay')) wp_die('Not allowed.');
    global $wpdb;
    $wpdb->query($wpdb->prepare('UPDATE ' . zx_aff_t('commissions') . " SET status='paid', paid_date=%s WHERE aff_id=%d AND status='confirmed'", current_time('mysql'), absint($_POST['id'])));
    wp_safe_redirect(admin_url('admin.php?page=zx-partners')); exit;
});
add_action('admin_post_zx_aff_code', function () {
    $back = zx_url('partner-dash');
    $go = function ($q) use ($back) { wp_safe_redirect(add_query_arg($q, $back) . '#mycode'); exit; };
    $a = is_user_logged_in() ? zx_aff_by_user(get_current_user_id()) : null;
    if (!$a || $a->status !== 'approved' || !wp_verify_nonce(isset($_POST['_wpnonce']) ? $_POST['_wpnonce'] : '', 'zx_aff_code')) { wp_safe_redirect($back); exit; }
    if (!zx_rate_ok('codechg', 10)) $go(array('ce' => rawurlencode('Too many tries. Please wait a bit.')));
    $chk = zx_aff_code_check(isset($_POST['nc']) ? wp_unslash($_POST['nc']) : '', (int) $a->id);
    if (!$chk[0]) $go(array('ce' => rawurlencode(wp_strip_all_tags(html_entity_decode($chk[1]))), 'nc' => rawurlencode(zx_aff_norm_code(isset($_POST['nc']) ? wp_unslash($_POST['nc']) : ''))));
    $new = $chk[2];
    if ($new === strtoupper($a->code)) $go(array('ce' => rawurlencode('That is already your code.')));
    $last = (int) get_user_meta($a->user_id, '_zx_aff_code_changed', true);
    $days = (int) zx_aff_code_rules()['change_days'];
    if ($last && $last > time() - $days * DAY_IN_SECONDS) $go(array('ce' => rawurlencode('You can change your code once every ' . $days . ' days. Next change: ' . date_i18n('M j', $last + $days * DAY_IN_SECONDS) . '.')));
    $cid = wc_get_coupon_id_by_code($a->code);
    if ($cid) { $c = new WC_Coupon($cid); $c->set_code($new); $c->save(); }
    else { $c = new WC_Coupon(); $c->set_code($new); $c->set_discount_type('percent'); $c->set_amount(zx_aff_cfg('customer_pct')); $c->set_individual_use(true); $c->set_description('Partner code for ' . $a->name); $c->update_meta_data('_zx_aff_id', (int) $a->id); $c->save(); }
    global $wpdb;
    $wpdb->update(zx_aff_t('affiliates'), array('code' => $new), array('id' => $a->id));
    update_user_meta($a->user_id, '_zx_aff_code_changed', time());
    $go(array('cs' => '1'));
});
add_action('admin_post_zx_aff_payout', function () {
    $back = zx_url('partner-dash');
    $a = is_user_logged_in() ? zx_aff_by_user(get_current_user_id()) : null;
    if (!$a || $a->status !== 'approved' || !wp_verify_nonce(isset($_POST['_wpnonce']) ? $_POST['_wpnonce'] : '', 'zx_aff_payout')) { wp_safe_redirect($back); exit; }
    global $wpdb;
    $m = sanitize_text_field(wp_unslash(isset($_POST['pm']) ? $_POST['pm'] : ''));
    $h = sanitize_text_field(wp_unslash(isset($_POST['po']) ? $_POST['po'] : ''));
    if (!in_array($m, zx_aff_payout_methods(), true)) $m = 'Other';
    $wpdb->update(zx_aff_t('affiliates'), array('payout_note' => $h === '' ? '' : $m . ': ' . $h), array('id' => $a->id));
    wp_safe_redirect(add_query_arg('saved', '1', $back) . '#payout'); exit;
});

/* ---------- referral link tracking ---------- */
function zx_aff_track($code) {
    $a = zx_aff_by_code($code);
    if (!$a) return false;
    if (!headers_sent()) setcookie('zx_ref', $a->code, time() + zx_aff_cfg('cookie_days') * DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true);
    $_COOKIE['zx_ref'] = $a->code;
    global $wpdb; $iph = md5((isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '') . gmdate('Y-m-d'));
    $seen = $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . zx_aff_t('clicks') . ' WHERE aff_id=%d AND iph=%s LIMIT 1', $a->id, $iph));
    if (!$seen) $wpdb->insert(zx_aff_t('clicks'), array('created' => current_time('mysql'), 'aff_id' => $a->id, 'iph' => $iph));
    return true;
}
add_action('template_redirect', function () { if (!empty($_GET['ref']) && !is_admin()) zx_aff_track(wp_unslash($_GET['ref'])); }, 5);
function zx_ajax_ref() { $ok = !empty($_POST['ref']) && zx_aff_track(wp_unslash($_POST['ref'])); wp_send_json(array('ok' => (bool) $ok)); }
add_action('wp_ajax_zx_ref', 'zx_ajax_ref');
add_action('wp_ajax_nopriv_zx_ref', 'zx_ajax_ref');

/* ---------- attribute orders, create commissions ---------- */
add_action('woocommerce_checkout_create_order', function ($order) {
    $aff = null;
    if (function_exists('WC') && WC()->cart) foreach (WC()->cart->get_applied_coupons() as $code) {
        $co = new WC_Coupon($code); $id = (int) $co->get_meta('_zx_aff_id');
        if ($id && ($a = zx_aff_get($id)) && $a->status === 'approved') { $aff = $a; break; }
    }
    if (!$aff && !empty($_COOKIE['zx_ref'])) $aff = zx_aff_by_code(wp_unslash($_COOKIE['zx_ref']));
    if ($aff) $order->update_meta_data('_zx_aff_id', (int) $aff->id);
});
function zx_aff_order_base($order) {
    return max(0, round((float) $order->get_total() - (float) $order->get_total_tax() - (float) $order->get_shipping_total(), 2));
}
function zx_aff_record($order_id) {
    global $wpdb; $order = wc_get_order($order_id); if (!$order) return;
    $aff_id = (int) $order->get_meta('_zx_aff_id'); if (!$aff_id) return;
    if ($wpdb->get_var($wpdb->prepare('SELECT id FROM ' . zx_aff_t('commissions') . ' WHERE order_id=%d', $order_id))) return;
    $a = zx_aff_get($aff_id); if (!$a || $a->status !== 'approved') return;
    $email = strtolower($order->get_billing_email());
    if (($a->user_id && (int) $order->get_customer_id() === (int) $a->user_id) || $email === strtolower($a->email)) { $order->add_order_note('Partner commission skipped: order placed by the partner.'); return; }
    $base = zx_aff_order_base($order); if ($base <= 0) return;
    $t = zx_aff_tier_for(zx_aff_sales30($aff_id)); $rate = $t['r'];
    $wpdb->insert(zx_aff_t('commissions'), array('created' => current_time('mysql'), 'aff_id' => $aff_id, 'order_id' => $order_id, 'base' => $base, 'rate' => $rate,
        'amount' => round($base * $rate / 100, 2), 'status' => 'pending', 'confirm_date' => get_date_from_gmt(gmdate('Y-m-d H:i:s', time() + zx_aff_cfg('confirm_days') * DAY_IN_SECONDS))));
    $order->add_order_note(sprintf('Partner commission recorded: %s at %s%% on %s.', $a->code, $rate, wc_price($base)));
    $amt = round($base * $rate / 100, 2);
    zx_mail($a->email, 'New referral: you earned $' . number_format($amt, 2), array('eyebrow' => 'Partner Program', 'icon' => 'cash', 'partner' => true,
        'title' => 'You earned $' . number_format($amt, 2), 'preheader' => 'Order #' . $order->get_order_number() . ' came through your code or link.',
        'intro' => 'Nice work. Order #' . zx_em_e($order->get_order_number()) . ' came through your code or link.', 'reason' => 'You’re receiving this because you’re a Zythex Labs partner.',
        'sections' => array(array('type' => 'cards', 'items' => array(array('Order total', '$' . number_format($base, 2), 'after discounts, before shipping'), array('Your commission', '$' . number_format($amt, 2), $rate . '% of the order'))),
            array('type' => 'text', 'html' => zx_em_p('It confirms in ' . (int) zx_aff_cfg('confirm_days') . ' days as long as the order isn’t refunded, then it’s added to your monthly payout.', 'center', 14, zx_em_c('muted'))),
            array('type' => 'button', 'label' => 'View Partner Dashboard', 'url' => zx_url('partner-dash')))));
}
add_action('woocommerce_order_status_processing', 'zx_aff_record');
add_action('woocommerce_order_status_completed', 'zx_aff_record');
foreach (array('cancelled', 'refunded', 'failed') as $s) {
    add_action('woocommerce_order_status_' . $s, function ($order_id) {
        global $wpdb; $wpdb->query($wpdb->prepare('UPDATE ' . zx_aff_t('commissions') . " SET status='void' WHERE order_id=%d AND status IN ('pending','confirmed')", $order_id));
    });
}
add_action('woocommerce_order_refunded', function ($order_id) {
    global $wpdb; $order = wc_get_order($order_id); if (!$order) return;
    $c = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . zx_aff_t('commissions') . " WHERE order_id=%d AND status IN ('pending','confirmed')", $order_id));
    if (!$c) return;
    $base = max(0, zx_aff_order_base($order) - (float) $order->get_total_refunded());
    $wpdb->update(zx_aff_t('commissions'), array('base' => $base, 'amount' => round($base * $c->rate / 100, 2)), array('id' => $c->id));
});
add_action('zx_aff_daily', function () {
    global $wpdb;
    $wpdb->query($wpdb->prepare('UPDATE ' . zx_aff_t('commissions') . " SET status='confirmed' WHERE status='pending' AND confirm_date<=%s", current_time('mysql')));
});

/* ---------- front end: apply page and dashboard ---------- */
function zx_aff_status_label($s) { $m = array('pending' => 'Pending', 'confirmed' => 'Confirmed', 'paid' => 'Paid', 'void' => 'Void'); return isset($m[$s]) ? $m[$s] : $s; }

function zx_aff_apply_page() {
    $me = is_user_logged_in() ? zx_aff_by_user(get_current_user_id()) : null;
    $cus = (int) zx_aff_cfg('customer_pct'); $rate = (int) zx_aff_tiers()[0]['r'];
    $ic = array(
     'flask' => '<path d="M9 3h6M10 3v6L4.5 18.5A2 2 0 0 0 6.2 21.5h11.6a2 2 0 0 0 1.7-3L14 9V3"/><path d="M7.5 15h9"/>',
     'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
     'eye' => '<path d="M2 12s3.600-7 10-7 10 7 10 7-3.600 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
     'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    );
    $svg = function ($k) use ($ic) { return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ic[$k] . '</svg>'; };
    $faq = array(
     array('Who Can Join?', 'Anyone 18 or older. There is no follower minimum and no fee. You join with your regular Zythex Labs account, so create one (and verify your email) first.'),
     array('How Fast Do I Get My Code?', (zx_aff_cfg('auto_approve') ? 'Right away. As soon as you join, your personal code, link and dashboard are ready. We may remove partners who break the rules.' : 'You apply with your name, main platform and handle or link. We review it and email you. Once approved you get your personal code and link.')),
     array('How Is My Commission Calculated?', "You earn $rate% of each eligible referred order. Eligible means the order total after discounts, refunds, shipping and tax. Orders you place yourself do not earn a commission."),
     array('When Do I Get Paid?', 'Commissions are confirmed ' . (int) zx_aff_cfg('confirm_days') . ' days after the order, then paid monthly once your confirmed balance reaches $' . (int) zx_aff_cfg('min_payout') . '. Refunded or cancelled orders are removed.'),
     array('How Are Referrals Tracked?', 'Your link remembers a visitor for ' . (int) zx_aff_cfg('cookie_days') . " days, and customers can also enter your code at checkout for $cus% off. Everything shows in your partner dashboard."),
     array('What Are the Program Rules?', 'Describe products as research materials for laboratory use only. Disclose that you are a partner in every post (for example, #ad). No dosing or use instructions, no claims about effects on people or animals, no weight-loss or healing claims, no before-and-after content, and nothing aimed at anyone under 21.'),
    );
    ?>
<main><section class="aff pp"><div class="ppw">

 <div class="pph">
  <p class="pk">Zythex Partner Program</p>
  <h1>Connecting Researchers. Creating Opportunities.</h1>
  <p class="plead">Partner with a research-focused brand committed to quality, transparency and third-party testing.</p>
  <div class="pstats">
   <div><b><?php echo $rate; ?>%</b><span>Flat partner commission</span></div>
   <div><b><?php echo $cus; ?>%</b><span>Referral discount</span></div>
   <div><b>Monthly</b><span>Payouts</span></div>
  </div>
  <div class="pcta"><a class="btn big" href="#AAFFFF-apply">Become a Partner <span aria-hidden="true">&rarr;</span></a><?php if ($me && $me->status === 'approved') : ?><a class="btn ghost big" href="<?php echo esc_url(zx_url('partner-dash')); ?>">Open my dashboard</a><?php endif; ?></div>
 </div>

 <section class="ppc" aria-labelledby="pc-h">
  <p class="pk">Example</p><h2 id="pc-h">What a Partner Could Earn</h2>
  <div class="pbox">
   <span class="pl">Example: $1,500 in Eligible Referred Sales</span>
   <div class="pbig"><?php echo '$' . number_format(1500 * $rate / 100); ?></div>
   <span class="psub">Commission at a flat <?php echo $rate; ?>%</span>
   <div class="prow"><span class="pl2">Eligible Referred Sales</span><output>$1,500</output></div>
   <div class="prow"><span class="pl2">Commission Rate</span><output><?php echo $rate; ?>% Flat</output></div>
   <div class="prow"><span class="pl2">Your Commission</span><output><?php echo '$' . number_format(1500 * $rate / 100); ?></output></div>
   <p class="pfine">Example only. Not a guarantee of earnings. Commissions are based on the eligible order total after discounts, refunds, shipping and tax, are confirmed <?php echo (int) zx_aff_cfg('confirm_days'); ?> days after the order, and are paid monthly once your confirmed balance reaches $<?php echo (int) zx_aff_cfg('min_payout'); ?>.</p>
   <a class="btn big" href="#AAFFFF-apply">Become a Partner <span aria-hidden="true">&rarr;</span></a>
  </div>
 </section>

 <section aria-labelledby="ph-h">
  <p class="pk">How it works</p><h2 id="ph-h">Three Steps</h2>
  <ol class="ptl">
   <li><span class="pn">01</span><div><b>Apply</b><span>Submit your partner application for review.</span></div></li>
   <li><span class="pn">02</span><div><b>Connect</b><span>Receive your unique referral code and link upon approval.</span></div></li>
   <li><span class="pn">03</span><div><b>Earn</b><span>Track eligible referrals, commissions and monthly payouts.</span></div></li>
  </ol>
 </section>

 <section aria-labelledby="pd-h">
  <p class="pk">Partner Dashboard</p><h2 id="pd-h">See Every Referral in One Place</h2>
  <div class="pdf">
   <div class="pdf-t"><h3>Partner Dashboard</h3><p>Track referrals, commissions and payouts in a simple dashboard.</p><em class="pdf-ex">Example Data</em></div>
   <div class="pdf-p" role="img" aria-label="Example partner dashboard on a phone. Illustrative data only.">
    <div class="ph-s">
     <div class="ph-h"><span class="ph-lg">Zythex<small>Labs</small></span><u><s></s><s></s><s></s></u></div>
     <b class="ph-t">Partner Dashboard</b>
     <div class="ph-c"><div><span>Total Commissions</span><strong>$1,000.00</strong></div><svg viewBox="0 0 60 32" width="46" height="26" fill="none" stroke="#2357B5" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 28l16-14 10 8L56 4"/><path d="M42 4h14v14"/></svg></div>
     <div class="ph-g"><div><span>Referrals</span><strong>25</strong></div><div><span>Link Clicks</span><strong>412</strong></div></div>
     <div class="ph-r"><span>Your Code</span><code>EXAMPLE20</code></div>
     <div class="ph-o"><span>#1042</span><span>$36.00</span><em>Confirmed</em></div>
     <div class="ph-o"><span>#1047</span><span>$19.00</span><em>Pending</em></div>
    </div>
   </div>
  </div>
  <p class="pfine">Illustrative example only. Not real partner data and not a guarantee of earnings.</p>
 </section>

 <section aria-labelledby="pf-h">
  <p class="pk">FAQ</p><h2 id="pf-h">Questions, Answered</h2>
  <div class="pfaq"><?php foreach ($faq as $f) echo '<details><summary>' . esc_html($f[0]) . '</summary><p>' . esc_html($f[1]) . '</p></details>'; ?></div>
 </section>

 <section aria-labelledby="pg-h">
  <p class="pk">Ground rules</p><h2 id="pg-h">Research Use Only, Always</h2>
  <div class="two"><div class="card"><b>DO</b><ul><li>Call products research materials for laboratory use only</li><li>Disclose you are a partner in every post, video or message (for example, #ad)</li><li>Send people to the lab results and quality pages</li><li>Be honest, and leave out claims you cannot prove</li></ul></div>
  <div class="card no"><b>DO NOT</b><ul><li>Give dosing, injection or use instructions</li><li>Claim effects on people or animals, or make weight-loss, therapeutic or healing claims</li><li>Post before-and-after content or personal results</li><li>Target anyone under 21, or buy with your own code</li></ul></div></div>
  <p class="pfine" style="margin-top:12px">Partners must clearly disclose their relationship with Zythex Labs in line with FTC endorsement guidance. We can decline or remove a partner who breaks these rules. Summary only. The full partner agreement is provided on approval.</p>
 </section>

 <section class="pfin" id="aff-apply">
  <h2>Become a Zythex Partner.</h2>
  <p class="plead">Connect eligible research customers with a research-focused supplier.</p>
  <div class="card pform">
  <?php
  $e = isset($_GET['e']) ? sanitize_key($_GET['e']) : '';
  $errs = array('c' => !empty($_GET['cm']) ? sanitize_text_field(wp_unslash($_GET['cm'])) : 'That code is not available.', 'f' => 'Please fill in your name and handle, and tick the box.',       'r' => 'Too many tries. Please wait a bit and try again.', 'x' => 'Something went wrong. Please try again.');
  if (!empty($_GET['ok'])) : ?><p class="live">Thanks. Your application is in. We will review it and email you.</p>
  <?php elseif ($me && $me->status === 'approved') : ?><p style="margin-bottom:14px">You&rsquo;re already a partner.</p><a class="btn big" href="<?php echo esc_url(zx_url('partner-dash')); ?>">Open my dashboard <span aria-hidden="true">&rarr;</span></a>
  <?php elseif ($me && $me->status === 'pending') : ?><p>Your application is under review. We will email you when it is approved.</p>
  <?php elseif ($me) : ?><p>Your partner account is <?php echo esc_html($me->status); ?>. <a href="<?php echo esc_url(zx_url('contact')); ?>" style="color:#2357B5">Contact us</a> with questions.</p>
  <?php elseif (!is_user_logged_in()) :
    $to = rawurlencode(zx_url('partner') . '#AAFFFF-apply'); ?>
  <div class="pgate">
   <span class="pgate-ic"><?php echo zx_aico('user', 26); ?></span>
   <h3>Step 1: your Zythex Labs account</h3>
   <p>Partners use their regular Zythex Labs account. Create one or log in, verify your email, and you&rsquo;ll come right back here to get your code.</p>
   <a class="btn big" href="<?php echo esc_url(add_query_arg(array('tab' => 'register', 'redirect_to' => $to), zx_url('account'))); ?>">Create an Account <span aria-hidden="true">&rarr;</span></a>
   <a class="btn ghost big" href="<?php echo esc_url(add_query_arg('redirect_to', $to, zx_url('account'))); ?>">Log In</a>
  </div>
  <?php else :
    $cu = wp_get_current_user(); $in = true; ?>
  <?php if (isset($errs[$e])) echo '<p class="live" role="alert" style="color:#FF8A8F">' . esc_html($errs[$e]) . '' . '</p>'; ?>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="zx_aff_apply"><?php wp_nonce_field('zx_aff_apply'); ?>
   <div class="zxa-f"><label for="pn">Your name</label><div class="zxa-in"><?php echo zx_aico('user', 19); ?><input id="pn" name="pn" autocomplete="name" required value="<?php echo esc_attr(trim($cu->first_name . ' ' . $cu->last_name) ?: $cu->display_name); ?>" placeholder="First and last name"></div></div>
   <?php $pcv = !empty($_GET['pc']) ? zx_aff_norm_code(wp_unslash($_GET['pc'])) : zx_aff_suggest_code(trim($cu->first_name . ' ' . $cu->last_name) ?: $cu->display_name); ?>
   <div class="zxa-f zxc-f"><label for="pc">Choose your discount code</label>
    <div class="zxa-in zxc-in"><?php echo zx_aico('flask', 19); ?><input id="pc" name="pc" value="<?php echo esc_attr($pcv); ?>" maxlength="15" autocomplete="off" autocapitalize="characters" spellcheck="false" data-zxcode="1" aria-describedby="pc-m"></div>
    <p class="zxc-m" id="pc-m" aria-live="polite">4&ndash;15 letters or numbers. Customers type this at checkout for <?php echo (int) zx_aff_cfg('customer_pct'); ?>% off.</p>
   </div>
   <div class="row2"><div><label for="pp">Main platform</label><select class="fld" id="pp" name="pp"><?php $ppv = !empty($_GET['pp']) ? sanitize_text_field(wp_unslash($_GET['pp'])) : ''; foreach (array('Instagram', 'TikTok', 'YouTube', 'X', 'Website or blog', 'Other') as $o) echo '<option' . selected($ppv, $o, false) . '>' . esc_html($o) . '</option>'; ?></select></div>
   <div><label for="ph">Your handle or link</label><input class="fld" id="ph" name="ph" placeholder="@yourhandle" required value="<?php echo esc_attr(!empty($_GET['ph']) ? sanitize_text_field(wp_unslash($_GET['ph'])) : ''); ?>"></div></div>
   <input class="zx-hp" type="text" name="zx_hp" tabindex="-1" autocomplete="off" aria-hidden="true">
   <label class="ck zxa-ck" for="pa"><input id="pa" name="pa" type="checkbox" value="1" required><span>I am <b>18 or older</b>, I will disclose that I am a partner, and I will follow the ground rules above.</span></label>
   <button class="btn big" type="submit" style="width:100%">Join &amp; Get My Code <span aria-hidden="true">&rarr;</span></button>
  </form>
  <?php endif; ?>
  </div>
 </section>

</div></section></main>
<?php }

function zx_aff_dashboard() {
    global $wpdb;
    $a = is_user_logged_in() ? zx_aff_by_user(get_current_user_id()) : null;
    echo '<main><section class="zxd"><div class="wrap">';
    $state = function ($icon, $title, $text, $btn = '', $url = '') {
        echo '<div class="zxd-c zxd-state"><div class="ic">' . zx_aico($icon, 30) . '</div><h1>' . esc_html($title) . '</h1><p>' . $text . '</p>' . ($btn ? '<a class="btn big" href="' . esc_url($url) . '">' . esc_html($btn) . '</a>' : '') . '</div>';
    };
    if (!is_user_logged_in()) {
        $state('lock', 'Sign in to see your dashboard', 'Use the account you joined the partner program with.', 'Sign In', add_query_arg('redirect_to', rawurlencode(zx_url('partner-dash')), zx_url('account')));
    } elseif (!$a) {
        $state('chart', 'You&rsquo;re not a partner yet', 'Join in about a minute. Your audience gets ' . (int) zx_aff_cfg('customer_pct') . '% off and you earn ' . (int) zx_aff_tiers()[0]['r'] . '% on every eligible order.', 'Become a Partner', zx_url('partner') . '#AAFFFF-apply');
    } elseif ($a->status !== 'approved') {
        $state('clock', $a->status === 'pending' ? 'Application under review' : 'Partner account ' . $a->status, $a->status === 'pending' ? 'We&rsquo;ll email you as soon as it&rsquo;s approved.' : 'Contact us if you have questions.', $a->status === 'pending' ? '' : 'Contact Us', zx_url('contact'));
    } else {
        $T = zx_aff_t('commissions'); $K = zx_aff_t('clicks');
        $range = isset($_GET['range']) ? sanitize_key($_GET['range']) : '30';
        if (!in_array($range, array('7', '30', 'all'), true)) $range = '30';
        $since = $range === 'all' ? '1970-01-01 00:00:00' : date('Y-m-d H:i:s', current_time('timestamp') - (int) $range * DAY_IN_SECONDS);
        $clicks = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $K WHERE aff_id=%d AND created>=%s", $a->id, $since));
        $agg = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) n, COALESCE(SUM(base),0) sales, COALESCE(SUM(amount),0) earned FROM $T WHERE aff_id=%d AND status<>'void' AND created>=%s", $a->id, $since));
        $orders = (int) $agg->n; $sales = (float) $agg->sales; $earned = (float) $agg->earned;
        $conv = $clicks ? round($orders / $clicks * 100, 1) : 0;
        $sum = function ($st) use ($wpdb, $T, $a) { return (float) $wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(amount),0) FROM $T WHERE aff_id=%d AND status=%s", $a->id, $st)); };
        $pend = $sum('pending'); $conf = $sum('confirmed'); $paid = $sum('paid');
        $min = (float) zx_aff_cfg('min_payout'); $pct = $min > 0 ? min(100, round($conf / $min * 100)) : 100;
        $next = date('F j', strtotime('first day of next month', current_time('timestamp')));
        $rate = (int) zx_aff_tier_for(zx_aff_sales30($a->id))['r'];
        /* daily earnings chart */
        $days = $range === '7' ? 7 : 30;
        $from = date('Y-m-d', current_time('timestamp') - ($days - 1) * DAY_IN_SECONDS);
        $rows = $wpdb->get_results($wpdb->prepare("SELECT DATE(created) d, SUM(amount) amt, COUNT(*) n FROM $T WHERE aff_id=%d AND status<>'void' AND created>=%s GROUP BY DATE(created)", $a->id, $from . ' 00:00:00'));
        $by = array(); foreach ($rows as $r) $by[$r->d] = array((float) $r->amt, (int) $r->n);
        $max = 0; foreach ($by as $v) $max = max($max, $v[0]);
        $recent = $wpdb->get_results($wpdb->prepare("SELECT * FROM $T WHERE aff_id=%d ORDER BY id DESC LIMIT 20", $a->id));
        $link = zx_aff_link($a); $code = $a->code; $first = strtok($a->name, ' ');
        $pm = ''; $ph = (string) $a->payout_note;
        if (preg_match('/^(Zelle|PayPal|Cash App|Venmo|Other):\s*(.*)$/s', $ph, $mm)) { $pm = $mm[1]; $ph = $mm[2]; }
        $u = zx_url('partner-dash');
        $per = '';
        foreach (array('7' => '7 days', '30' => '30 days', 'all' => 'All time') as $k => $l) $per .= '<a href="' . esc_url(add_query_arg('range', $k, $u)) . '"' . ($k === $range ? ' aria-current="true"' : '') . '>' . $l . '</a>';
        $label = $range === 'all' ? 'all time' : 'last ' . $range . ' days';

        if (!empty($_GET['welcome'])) echo '<div class="zxd-c" style="border-color:#2357B5;background:linear-gradient(160deg,rgba(62,100,182,0.072),rgba(255,255,255,0.405))"><h2 style="margin:0 0 4px!important">You&rsquo;re in, ' . esc_html($first) . '.</h2><p style="margin:0;color:#1A1C1B">Your code and link are live. Share them and every eligible order shows up here.</p></div>';

        echo '<div class="zxd-top"><div><span class="zxd-eb"><i></i>Partner Dashboard</span><h1>Hi ' . esc_html($first) . '</h1><p>You earn <b style="color:#111312">' . $rate . '%</b> on every eligible order. Your audience saves ' . (int) zx_aff_cfg('customer_pct') . '%.</p></div><nav class="zxd-per" aria-label="Time range">' . $per . '</nav></div>';

        echo '<div class="zxd-c zxd-hero">';
        $ce = !empty($_GET['ce']) ? sanitize_text_field(wp_unslash($_GET['ce'])) : ''; $cs = !empty($_GET['cs']);
        $lastc = (int) get_user_meta($a->user_id, '_zx_aff_code_changed', true); $cdays = (int) zx_aff_code_rules()['change_days'];
        $canc = !$lastc || $lastc <= time() - $cdays * DAY_IN_SECONDS;
        echo '<div class="zxd-k" id="mycode"><small>Your discount code</small><div class="zxd-cp"><code id="zcc" class="zxd-big">' . esc_html($code) . '</code><button type="button" class="zxd-cb" data-zcopy="zcc">' . zx_aico('copy', 17) . '<span>Copy</span></button></div><p>Customers enter it at checkout for ' . (int) zx_aff_cfg('customer_pct') . '% off.' . ($cs ? ' <b style="color:#2357B5">Code updated.</b>' : '') . '</p>';
        echo '<details class="zxd-chg"' . ($ce ? ' open' : '') . '><summary>' . zx_aico('gear', 15) . 'Customize code</summary>';
        if ($canc) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="zx_aff_code">' . wp_nonce_field('zx_aff_code', '_wpnonce', true, false)
                . '<div class="zxd-cp"><input class="zxd-ci" name="nc" maxlength="15" autocomplete="off" autocapitalize="characters" spellcheck="false" data-zxcode="1" aria-describedby="nc-m" value="' . esc_attr(!empty($_GET['nc']) ? zx_aff_norm_code(wp_unslash($_GET['nc'])) : '') . '" placeholder="NEWCODE" aria-label="New code"><button type="submit" class="zxd-cb">Save</button></div>'
                . '<p class="zxc-m' . ($ce ? ' bad' : '') . '" id="nc-m" aria-live="polite">' . ($ce ? esc_html($ce) : '4&ndash;15 letters or numbers.') . '</p>'
                . '<p class="zxd-warn">Your old code and link stop working as soon as you change it, so update anywhere you&rsquo;ve shared them. You can change it once every ' . $cdays . ' days.</p></form>';
        } else {
            echo '<p class="zxd-warn">You changed your code recently. You can change it again on ' . esc_html(date_i18n('F j', $lastc + $cdays * DAY_IN_SECONDS)) . '.</p>';
        }
        echo '</details></div>';
        echo '<div class="zxd-k"><small>Your referral link</small><div class="zxd-cp"><code id="zcl">' . esc_html($link) . '</code><button type="button" class="zxd-cb" data-zcopy="zcl">' . zx_aico('copy', 17) . '<span>Copy</span></button></div><p>Visitors are tracked to you for ' . (int) zx_aff_cfg('cookie_days') . ' days.</p></div>';
        echo '</div>';

        echo '<div class="zxd-stats">';
        echo '<div class="zxd-s zxd-hl"><span>' . zx_aico('cash', 17) . 'Earned</span><b data-zxc>' . zx_money($earned) . '</b><small>' . esc_html($label) . '</small></div>';
        echo '<div class="zxd-s"><span>' . zx_aico('cart', 17) . 'Orders</span><b data-zxc>' . $orders . '</b><small>' . zx_money($sales) . ' in sales</small></div>';
        echo '<div class="zxd-s"><span>' . zx_aico('cursor', 17) . 'Link clicks</span><b data-zxc>' . number_format($clicks) . '</b><small>unique per day</small></div>';
        echo '<div class="zxd-s"><span>' . zx_aico('chart', 17) . 'Avg. order</span><b data-zxc>' . zx_money($orders ? $sales / $orders : 0) . '</b><small>per referred order</small></div>';
        echo '</div>';

        echo '<div class="zxd-g2">';
        echo '<div class="zxd-c"><div class="zxd-ch"><h2>Daily earnings</h2><small>Last ' . $days . ' days</small></div><div class="zxd-chart" role="img" aria-label="Daily earnings for the last ' . $days . ' days">';
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', current_time('timestamp') - $i * DAY_IN_SECONDS); $v = isset($by[$d]) ? $by[$d] : array(0, 0);
            $h = $max > 0 ? max(2, round($v[0] / $max * 100)) : 2;
            echo '<i' . ($v[0] > 0 ? '' : ' class="z"') . ' style="height:' . $h . '%" tabindex="0" data-t="' . esc_attr(date('M j', strtotime($d)) . ': $' . number_format($v[0], 2) . ' (' . $v[1] . ' ' . ($v[1] === 1 ? 'order' : 'orders') . ')') . '"></i>';
        }
        echo '</div><div class="zxd-ax"><span>' . esc_html(date('M j', strtotime($from))) . '</span><span>Today</span></div>';
        if ($max <= 0) echo '<p class="zxd-note" style="margin-top:12px">No earnings in this window yet. Share your link or code and orders will show up here.</p>';
        echo '</div>';
        echo '<div class="zxd-c zxd-bal"><div class="zxd-ch"><h2>Your balance</h2></div>';
        echo '<div class="zxd-row main"><span>Ready to pay</span><b>' . zx_money($conf) . '</b></div>';
        echo '<div class="zxd-bar" role="progressbar" aria-valuemin="0" aria-valuemax="' . esc_attr($min) . '" aria-valuenow="' . esc_attr($conf) . '" aria-label="Progress to minimum payout"><i style="width:' . $pct . '%"></i></div>';
        echo '<p class="zxd-note">' . ($conf >= $min ? 'You&rsquo;re over the $' . (int) $min . ' minimum. Next payout around ' . esc_html($next) . '.' : zx_money($min - $conf) . ' more confirmed to reach the $' . (int) $min . ' payout minimum.') . '</p>';
        echo '<div class="zxd-row"><span>Pending (' . (int) zx_aff_cfg('confirm_days') . '-day hold)</span><b>' . zx_money($pend) . '</b></div>';
        echo '<div class="zxd-row" style="border:0"><span>Paid to you so far</span><b>' . zx_money($paid) . '</b></div>';
        echo '</div></div>';

        echo '<div class="zxd-c"><div class="zxd-ch"><h2>Referred orders</h2><small>' . count($recent) . ($recent && count($recent) === 20 ? '+ ' : ' ') . 'shown</small></div>';
        if ($recent) {
            echo '<div class="zxd-tw"><table><thead><tr><th>Order</th><th>Date</th><th>Order total</th><th>You earn</th><th>Status</th></tr></thead><tbody>';
            $pill = array('pending' => 'w', 'confirmed' => 'b', 'paid' => 'g', 'void' => 'm');
            foreach ($recent as $r) {
                $st = zx_aff_status_label($r->status);
                if ($r->status === 'pending') $st .= ' &middot; confirms ' . esc_html(mysql2date('M j', $r->confirm_date));
                echo '<tr><td class="o"><b>#' . (int) $r->order_id . '</b></td><td class="d">' . esc_html(mysql2date('M j, Y', $r->created)) . '</td><td class="t">' . zx_money($r->base) . '<span class="m"> order</span></td><td class="e"><b>' . zx_money($r->amount) . '</b></td><td class="s"><span class="zpill zp-' . (isset($pill[$r->status]) ? $pill[$r->status] : 'm') . '">' . $st . '</span></td></tr>';
            }
            echo '</tbody></table></div>';
        } else {
            echo '<p class="zxd-empty">No referred orders yet. When someone orders with your code or link, it shows up here right away.</p>';
        }
        echo '</div>';

        /* link builder: home, shop, lab results and every product */
        $opts = array(array('Home page', home_url('/')), array('All products', zx_url('shop')), array('Lab results', zx_url('lab')));
        foreach (get_posts(array('post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 60, 'orderby' => 'menu_order title', 'order' => 'ASC')) as $pp) $opts[] = array($pp->post_title, get_permalink($pp));
        echo '<div class="zxd-g2"><div class="zxd-c zxd-lb"><div class="zxd-ch"><h2>Link to any page</h2></div><p class="zxd-note" style="margin-top:-6px">Pick a page and share a link that still credits you.</p><select id="zxd-lbs" data-code="' . esc_attr($code) . '" aria-label="Page to link to">';
        foreach ($opts as $o) echo '<option value="' . esc_url($o[1]) . '">' . esc_html($o[0]) . '</option>';
        echo '</select><div class="zxd-cp"><code id="zxd-lbo"></code><button type="button" class="zxd-cb" data-zcopy="zxd-lbo">' . zx_aico('copy', 17) . '<span>Copy</span></button></div></div>';
        echo '<div class="zxd-c"><div class="zxd-ch"><h2>Ground rules</h2></div><ul class="zxd-rules">';
        foreach (array('Call products research materials for laboratory use only', 'Add #ad or say you are a partner in every post', 'No dosing, use instructions or health claims', 'No before-and-after content, and nothing aimed at anyone under 21') as $rr) echo '<li>' . zx_aico('check', 17) . '<span>' . esc_html($rr) . '</span></li>';
        echo '</ul></div></div>';

        $caps = array("New batch posted. Every lot has its lab report on the site: $link\nUse code $code for " . zx_aff_cfg('customer_pct') . "% off. For laboratory research use only. #ad",
            "I only link to suppliers that publish third-party lab results. Mine is Zythex Labs. Code $code saves you " . zx_aff_cfg('customer_pct') . "%. Research use only. #ad",
            "Reading the certificate of analysis before you buy is the bare minimum. Zythex posts theirs. Code $code for " . zx_aff_cfg('customer_pct') . "% off. Not for human use. #ad");
        echo '<div class="zxd-c"><div class="zxd-ch"><h2>Ready-made captions</h2><small>Edit to sound like you. Keep #ad.</small></div><div class="zxd-caps">';
        foreach ($caps as $i => $cap) echo '<div class="zxd-cap"><p id="zcp' . $i . '">' . esc_html($cap) . '</p><button type="button" class="zxd-cb" data-zcopy="zcp' . $i . '">' . zx_aico('copy', 16) . '<span>Copy caption</span></button></div>';
        echo '</div></div>';

        echo '<div class="zxd-c" id="payout"><div class="zxd-ch"><h2>How you get paid</h2>' . ($a->payout_note ? '<span class="zpill zp-g">Saved</span>' : '<span class="zpill zp-w">Not set</span>') . '</div>';
        if (!empty($_GET['saved'])) echo '<p class="zxd-live" style="margin:0 0 10px">Saved. We&rsquo;ll pay you here.</p>';
        echo '<form class="zxd-pf" method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="zx_aff_payout">' . wp_nonce_field('zx_aff_payout', '_wpnonce', true, false);
        echo '<div><label for="zpm">Method</label><select id="zpm" name="pm">';
        foreach (zx_aff_payout_methods() as $m) echo '<option' . selected($pm, $m, false) . '>' . esc_html($m) . '</option>';
        echo '</select></div><div><label for="zpo">Email, phone or username</label><input id="zpo" name="po" value="' . esc_attr($ph) . '" placeholder="For example: you@email.com"></div><button class="btn" type="submit">Save</button></form>';
        echo '<p class="zxd-note" style="margin-top:10px">Payouts go out monthly once your confirmed balance reaches $' . (int) $min . '. Never enter bank or card numbers here.</p></div>';
    }
    echo '</div></section></main>';
}

/* ---------- admin: WooCommerce > Partners ---------- */
add_action('admin_menu', function () { add_submenu_page('woocommerce', 'Partners', 'Partners', 'manage_woocommerce', 'zx-partners', 'zx_partners_page'); });
function zx_partners_page() {
    if (!current_user_can('manage_woocommerce')) return;
    global $wpdb; $A = zx_aff_t('affiliates'); $C = zx_aff_t('commissions');
    $btn = function ($id, $d, $label, $action = 'zx_aff_review', $nonce = 'zx_aff_review', $cls = 'button') {
        return '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline"><input type="hidden" name="action" value="' . esc_attr($action) . '"><input type="hidden" name="id" value="' . (int) $id . '">' . ($d ? '<input type="hidden" name="d" value="' . esc_attr($d) . '">' : '') . wp_nonce_field($nonce, '_wpnonce', true, false) . '<button class="' . $cls . '" type="submit">' . esc_html($label) . '</button></form> ';
    };
    echo '<div class="wrap"><h1>Partners</h1>';
    $pend = $wpdb->get_results("SELECT * FROM $A WHERE status='pending' ORDER BY id DESC");
    echo '<h2>Applications waiting (' . count($pend) . ')</h2><table class="widefat striped"><thead><tr><th>Date</th><th>Name</th><th>Email</th><th>Platform</th><th>Handle or link</th><th></th></tr></thead><tbody>';
    foreach ($pend as $r) echo '<tr><td>' . esc_html($r->created) . '</td><td>' . esc_html($r->name) . '</td><td>' . esc_html($r->email) . '</td><td>' . esc_html($r->platform) . '</td><td>' . esc_html($r->handle) . '</td><td>' . $btn($r->id, 'approve', 'Approve', 'zx_aff_review', 'zx_aff_review', 'button button-primary') . $btn($r->id, 'reject', 'Reject') . '</td></tr>';
    if (!$pend) echo '<tr><td colspan="6">None.</td></tr>';
    echo '</tbody></table>';
    $min = zx_aff_cfg('min_payout');
    $parts = $wpdb->get_results("SELECT * FROM $A WHERE status IN ('approved','suspended') ORDER BY id DESC");
    echo '<h2 style="margin-top:28px">Partners</h2><p>Pay confirmed balances by hand (Zelle, ACH, etc.), then click Mark paid. Pay monthly once the balance is at least $' . (int) $min . '.</p><table class="widefat striped"><thead><tr><th>Name</th><th>Code</th><th>Status</th><th>30 day sales</th><th>Tier</th><th>Pending</th><th>Confirmed (owed)</th><th>Paid</th><th>Payout details</th><th></th></tr></thead><tbody>';
    foreach ($parts as $r) {
        $s = function ($st) use ($wpdb, $C, $r) { return (float) $wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(amount),0) FROM $C WHERE aff_id=%d AND status=%s", $r->id, $st)); };
        $sales = zx_aff_sales30($r->id); $t = zx_aff_tier_for($sales); $owed = $s('confirmed');
        echo '<tr><td>' . esc_html($r->name) . '<br><small>' . esc_html($r->email) . '</small></td><td>' . esc_html($r->code) . '</td><td>' . esc_html($r->status) . '</td><td>' . wc_price($sales) . '</td><td>' . esc_html($t['n']) . ' ' . (int) $t['r'] . '%</td><td>' . wc_price($s('pending')) . '</td><td><b>' . wc_price($owed) . '</b>' . ($owed >= $min ? ' (due)' : '') . '</td><td>' . wc_price($s('paid')) . '</td><td>' . nl2br(esc_html((string) $r->payout_note)) . '</td><td>' . ($owed > 0 ? $btn($r->id, '', 'Mark paid', 'zx_aff_pay', 'zx_aff_pay', 'button button-primary') : '') . ($r->status === 'approved' ? $btn($r->id, 'suspend', 'Suspend') : '') . '</td></tr>';
    }
    if (!$parts) echo '<tr><td colspan="10">No partners yet.</td></tr>';
    echo '</tbody></table>';
    $rec = $wpdb->get_results("SELECT c.*, a.code FROM $C c LEFT JOIN $A a ON a.id=c.aff_id ORDER BY c.id DESC LIMIT 50");
    echo '<h2 style="margin-top:28px">Recent commissions</h2><table class="widefat striped"><thead><tr><th>Date</th><th>Order</th><th>Partner code</th><th>Base</th><th>Rate</th><th>Commission</th><th>Status</th><th>Confirms</th></tr></thead><tbody>';
    foreach ($rec as $r) echo '<tr><td>' . esc_html($r->created) . '</td><td><a href="' . esc_url(get_edit_post_link($r->order_id) ?: admin_url('admin.php?page=wc-orders&action=edit&id=' . (int) $r->order_id)) . '">#' . (int) $r->order_id . '</a></td><td>' . esc_html($r->code) . '</td><td>' . wc_price($r->base) . '</td><td>' . esc_html($r->rate) . '%</td><td>' . wc_price($r->amount) . '</td><td>' . esc_html($r->status) . '</td><td>' . esc_html(mysql2date('M j', $r->confirm_date)) . '</td></tr>';
    if (!$rec) echo '<tr><td colspan="8">None yet.</td></tr>';
    echo '</tbody></table></div>';
}

/* Deleting a user (Users > All Users > Delete) also removes their partner record, clicks, commissions
   and discount code, so the code becomes free again. Orders themselves are not touched. */
add_action('delete_user', function ($uid) {
    global $wpdb;
    $a = zx_aff_by_user($uid);
    if (!$a) return;
    $cid = $a->code ? wc_get_coupon_id_by_code($a->code) : 0;
    if ($cid && (int) get_post_meta($cid, '_zx_aff_id', true) === (int) $a->id) wp_delete_post($cid, true);
    $wpdb->delete(zx_aff_t('clicks'), array('aff_id' => $a->id));
    $wpdb->delete(zx_aff_t('commissions'), array('aff_id' => $a->id));
    $wpdb->delete(zx_aff_t('affiliates'), array('id' => $a->id));
});
