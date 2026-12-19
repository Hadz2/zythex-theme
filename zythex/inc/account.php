<?php
if (!defined('ABSPATH')) exit;

/* ============================================================
   Accounts: sign up with a password (no email link needed),
   21+ research-use confirmation, instant sign-in, redirects,
   My Account menu with the partner dashboard.
   ============================================================ */

/* Registration settings are fixed by the theme so an admin toggle can't break sign-up:
   customers choose their own password and are signed in right away. */
add_filter('pre_option_woocommerce_enable_myaccount_registration', function () { return 'yes'; });
add_filter('pre_option_woocommerce_registration_generate_password', function () { return 'no'; });
add_filter('pre_option_woocommerce_registration_generate_username', function () { return 'yes'; });
add_filter('woocommerce_min_password_strength', function () { return 1; });

/** Where to send someone after they sign in or sign up. Only our own site. */
function zx_acct_redirect_target($fallback = '') {
    $r = '';
    if (!empty($_REQUEST['redirect'])) $r = wp_unslash($_REQUEST['redirect']);
    elseif (!empty($_REQUEST['redirect_to'])) $r = wp_unslash($_REQUEST['redirect_to']);
    $r = $r ? wp_validate_redirect(esc_url_raw($r), '') : '';
    return $r ? $r : ($fallback ? $fallback : wc_get_page_permalink('myaccount'));
}

/* ---------- Sign-up checks ---------- */
add_action('woocommerce_register_post', function ($username, $email, $errors) {
    if (!isset($_POST['zx_first'])) return; // not our form (e.g. checkout), WooCommerce handles it
    $first = trim(sanitize_text_field(wp_unslash($_POST['zx_first'])));
    $pass = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';
    if ($first === '') $errors->add('zx_first', 'Please enter your first name.');
    if (strlen($pass) < 8) $errors->add('zx_pass', 'Your password needs at least 8 characters.');
    if (empty($_POST['zx_ruo'])) $errors->add('zx_ruo', 'Please confirm you are 18 or older and that any purchase is for laboratory research only.');
    if (!empty($_POST['zx_hp'])) $errors->add('zx_bot', 'Something went wrong. Please try again.');
}, 10, 3);

add_action('woocommerce_created_customer', function ($customer_id) {
    if (!empty($_POST['zx_first'])) {
        $first = sanitize_text_field(wp_unslash($_POST['zx_first']));
        wp_update_user(array('ID' => $customer_id, 'first_name' => $first, 'display_name' => $first));
        update_user_meta($customer_id, 'billing_first_name', $first);
    }
    if (!empty($_POST['zx_ruo'])) update_user_meta($customer_id, '_zx_ruo_confirmed', current_time('mysql'));
    if (!empty($_POST['zx_news'])) update_user_meta($customer_id, '_zx_marketing_ok', current_time('mysql'));
});

/* Signed-up customers are already signed in; send them where they were going. */
add_filter('woocommerce_registration_redirect', function ($r) { return zx_acct_redirect_target(); }, 20);
add_filter('woocommerce_login_redirect', function ($r, $user) { return zx_acct_redirect_target($r); }, 20, 2);

/* Friendlier wording for common errors. */
add_filter('woocommerce_registration_error_email_exists', function () {
    return 'An account already uses that email. <a href="' . esc_url(add_query_arg('tab', 'signin', wc_get_page_permalink('myaccount'))) . '">Sign in instead</a> or reset your password.';
});

/* ---------- My Account menu ----------
   Overview, My Orders, Zythex Rewards, My Wallet, Addresses, Account Settings, then anything else, Sign Out last.
   Rewards and Wallet show only to people who can see the program (rewards.php). */
add_filter('woocommerce_account_menu_items', function ($items) {
    unset($items['downloads']);
    $names = array('dashboard' => 'Overview', 'orders' => 'My Orders', 'rewards' => 'Zythex Rewards', 'wallet' => 'My Wallet', 'edit-address' => 'Addresses', 'edit-account' => 'Account Settings');
    $rw = function_exists('zx_rw_visible') && zx_rw_visible();
    $out = array();
    foreach ($names as $k => $v) {
        if ($k === 'rewards' || $k === 'wallet') { if ($rw) $out[$k] = $v; continue; }
        if (isset($items[$k])) $out[$k] = $v;
    }
    foreach ($items as $k => $v) if (!isset($out[$k]) && !isset($names[$k]) && $k !== 'customer-logout') $out[$k] = $v;
    if (isset($items['customer-logout'])) $out['customer-logout'] = 'Sign Out';
    return $out;
}, 20);
add_filter('woocommerce_get_endpoint_url', function ($url, $endpoint) {
    return $endpoint === 'zx-partner' ? zx_url('partner-dash') : $url;
}, 10, 2);

/* Don't ask for a password again to sign out. */
add_action('template_redirect', function () {
    if (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('customer-logout') && is_user_logged_in()) {
        wp_logout(); $to = !empty($_GET['redirect_to']) ? wp_validate_redirect(esc_url_raw(wp_unslash($_GET['redirect_to'])), '') : ''; wp_safe_redirect($to ? $to : home_url('/')); exit;
    }
});

/* our sign-up form has its own privacy line */
add_action('woocommerce_register_form', function () { remove_action('woocommerce_register_form', 'wc_registration_privacy_policy_text', 20); }, 1);

/** Small inline icons for the account screens. */
function zx_aico($n, $s = 20) {
    $p = array(
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20c1-4 4-5.5 7.5-5.5s6.5 1.5 7.5 5.5"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 6.5l8.5 6.5 8.5-6.5"/>',
        'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'box' => '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3.3 7.5L12 12l8.7-4.5M12 12v9"/>',
        'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9.5 14l2 2 3.5-4"/>',
        'pin' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'gear' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'flask' => '<path d="M9 3h6M10 3v6L4.5 18.5A2 2 0 0 0 6.2 21.5h11.6a2 2 0 0 0 1.7-3L14 9V3"/><path d="M7.5 15h9"/>',
        'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/>',
        'link' => '<path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1"/>',
        'cash' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 10v4M18 10v4"/>',
        'cursor' => '<path d="M5 3l14 7-6 2-2 6z"/>',
        'cart' => '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.7 12.2a1 1 0 0 0 1 .8h8.8a1 1 0 0 0 1-.8L20 7H6"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5 6.5-5s5.7 1.4 6.5 5"/><circle cx="17" cy="9" r="2.8"/><path d="M17.5 14.6c2.3.3 3.6 1.7 4 4.4"/>',
        'chev' => '<path d="M9 5l7 7-7 7"/>',
        'out' => '<path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4"/><path d="M10 8l-4 4 4 4M6 12h10"/>',
    );
    return '<svg viewBox="0 0 24 24" width="' . (int) $s . '" height="' . (int) $s . '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . (isset($p[$n]) ? $p[$n] : '') . '</svg>';
}

/** Status pill for an order. */
function zx_order_pill($status) {
    $map = array('pending' => array('Awaiting Payment', 'w'), 'processing' => array('Processing', 'b'), 'on-hold' => array('On Hold', 'w'),
        'completed' => array('Shipped', 'g'), 'cancelled' => array('Cancelled', 'm'), 'refunded' => array('Refunded', 'm'), 'failed' => array('Failed', 'r'));
    $s = isset($map[$status]) ? $map[$status] : array(wc_get_order_status_name($status), 'm');
    return '<span class="zpill zp-' . $s[1] . '">' . esc_html($s[0]) . '</span>';
}

/* Pages that show per-person data or carry a form token must never come from a page cache. */
add_action('template_redirect', function () {
    if ((function_exists('is_account_page') && is_account_page()) || is_page(array('partner-program', 'partner-dashboard'))) {
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
        nocache_headers();
    }
}, 1);

/* Signed-out shoppers who head to checkout go to Create Account first, then come straight back with their cart. */
add_action('template_redirect', function () {
    if (is_user_logged_in() || !function_exists('is_checkout') || !is_checkout() || is_wc_endpoint_url()) return;
    if (get_option('woocommerce_enable_guest_checkout') === 'yes') return;
    if (!WC()->cart || WC()->cart->is_empty()) return;
    wc_add_notice('Create a free account or sign in to check out. Your cart is saved.', 'notice');
    wp_safe_redirect(add_query_arg(array('tab' => 'register', 'redirect_to' => rawurlencode(wc_get_checkout_url())), wc_get_page_permalink('myaccount')));
    exit;
}, 5);

/* Sign Out link under every account page (it's no longer a tab). */
add_action('woocommerce_account_content', function () {
    echo '<a class="zxm-out" href="' . esc_url(wc_logout_url()) . '">' . zx_aico('out', 20) . '<span>Sign Out</span></a>';
}, 99);
