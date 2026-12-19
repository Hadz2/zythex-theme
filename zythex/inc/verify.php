<?php
if (!defined('ABSPATH')) exit;

/* ============================================================
   Email verification: new accounts get a 6-digit code by email
   and must enter it before they can use their account, check
   out or join the partner program. Accounts made before this
   feature existed are treated as verified.
   ============================================================ */

function zx_vcfg($k) { $c = array('ttl' => 15 * MINUTE_IN_SECONDS, 'cooldown' => 60, 'max_tries' => 5); return $c[$k]; }

function zx_needs_verify($uid = 0) {
    $uid = $uid ? (int) $uid : get_current_user_id();
    return $uid && get_user_meta($uid, '_zx_verify_pending', true) && !user_can($uid, 'manage_woocommerce');
}
function zx_vhash($code) { return hash_hmac('sha256', (string) $code, wp_salt('auth')); }

/** Make a new code, store it (hashed) and email it. */
function zx_send_verify_code($uid) {
    $u = get_userdata($uid); if (!$u) return false;
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    update_user_meta($uid, '_zx_vcode', zx_vhash($code));
    update_user_meta($uid, '_zx_vexp', time() + zx_vcfg('ttl'));
    update_user_meta($uid, '_zx_vsent', time());
    update_user_meta($uid, '_zx_vtries', 0);
    $first = $u->first_name ? $u->first_name : (!empty($_POST['zx_first']) ? sanitize_text_field(wp_unslash($_POST['zx_first'])) : 'there');
    return zx_mail($u->user_email, 'Your Zythex Labs code: ' . $code, array('eyebrow' => 'Account', 'icon' => 'mail',
        'title' => 'Verify your email', 'preheader' => 'Your code is ' . $code . '. It expires in ' . (int) (zx_vcfg('ttl') / 60) . ' minutes.',
        'intro' => 'Hi ' . zx_em_e($first) . ', enter this code to verify your email and finish creating your Zythex Labs account.',
        'reason' => 'You’re receiving this because someone created a Zythex Labs account with this email. If it wasn’t you, you can ignore it.',
        'sections' => array(array('type' => 'bigcode', 'code' => $code),
            array('type' => 'text', 'html' => zx_em_p('This code expires in ' . (int) (zx_vcfg('ttl') / 60) . ' minutes. Never share it with anyone, including Zythex Labs staff.', 'center', 14, zx_em_c('muted'))))));
}

/* New customers start unverified (checked before WooCommerce's welcome email goes out). */
add_action('woocommerce_created_customer', function ($uid) {
    if (defined('WOOCOMMERCE_CHECKOUT') && WOOCOMMERCE_CHECKOUT) return; // account made while paying: don't interrupt the order
    update_user_meta($uid, '_zx_verify_pending', 1);
    zx_send_verify_code($uid);
}, 1);

/* Hold WooCommerce's "your account has been created" email until the email is verified. */
add_filter('woocommerce_email_enabled_customer_new_account', function ($on, $user) {
    if ($user instanceof WP_User && zx_needs_verify($user->ID)) return false;
    return $on;
}, 10, 2);

/* After sign-up, go to the account page (which shows the code screen) and remember where they were headed. */
add_filter('woocommerce_registration_redirect', function ($r) {
    $acct = wc_get_page_permalink('myaccount');
    $to = zx_acct_redirect_target('');
    return ($to && $to !== $acct) ? add_query_arg('redirect_to', rawurlencode($to), $acct) : $acct;
}, 30);

/* Unverified: account pages show the code screen; checkout and partner pages send them there first. */
add_action('template_redirect', function () {
    if (!zx_needs_verify() || !function_exists('is_account_page')) return;
    if (is_account_page()) {
        if (is_wc_endpoint_url('customer-logout')) return;
        if (is_wc_endpoint_url()) { wp_safe_redirect(wc_get_page_permalink('myaccount')); exit; }
        return;
    }
    if (is_checkout() || is_page(array('partner-program', 'partner-dashboard'))) {
        $here = (is_ssl() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        wp_safe_redirect(add_query_arg('redirect_to', rawurlencode($here), wc_get_page_permalink('myaccount'))); exit;
    }
}, 4);

/* Code form: verify or resend. */
add_action('template_redirect', function () {
    if (empty($_POST['zx_verify_action']) || !is_user_logged_in() || !zx_needs_verify()) return;
    $back = add_query_arg(array_filter(array('redirect_to' => !empty($_REQUEST['redirect_to']) ? rawurlencode(wp_unslash($_REQUEST['redirect_to'])) : '')), wc_get_page_permalink('myaccount'));
    if (!wp_verify_nonce(isset($_POST['_wpnonce']) ? $_POST['_wpnonce'] : '', 'zx_verify')) { wc_add_notice('Your session expired. Please try again.', 'error'); wp_safe_redirect($back); exit; }
    $uid = get_current_user_id();
    if ($_POST['zx_verify_action'] === 'resend') {
        $wait = (int) get_user_meta($uid, '_zx_vsent', true) + zx_vcfg('cooldown') - time();
        if ($wait > 0) wc_add_notice('Please wait ' . $wait . ' seconds before asking for another code.', 'error');
        else { zx_send_verify_code($uid); wc_add_notice('We sent a new code. Check your inbox (and spam).', 'success'); }
        wp_safe_redirect($back); exit;
    }
    $code = preg_replace('/\D/', '', isset($_POST['zx_code']) ? wp_unslash($_POST['zx_code']) : '');
    $tries = (int) get_user_meta($uid, '_zx_vtries', true);
    $hash = (string) get_user_meta($uid, '_zx_vcode', true);
    if ($tries >= zx_vcfg('max_tries') || !$hash) { wc_add_notice('Too many tries. Tap "Send a new code" to get another one.', 'error'); wp_safe_redirect($back); exit; }
    if ((int) get_user_meta($uid, '_zx_vexp', true) < time()) { wc_add_notice('That code expired. Tap "Send a new code" to get another one.', 'error'); wp_safe_redirect($back); exit; }
    if (strlen($code) !== 6 || !hash_equals($hash, zx_vhash($code))) {
        update_user_meta($uid, '_zx_vtries', $tries + 1);
        $left = zx_vcfg('max_tries') - $tries - 1;
        wc_add_notice($left > 0 ? 'That code isn&rsquo;t right. ' . $left . ' ' . ($left === 1 ? 'try' : 'tries') . ' left.' : 'Too many tries. Tap "Send a new code" to get another one.', 'error');
        wp_safe_redirect($back); exit;
    }
    foreach (array('_zx_verify_pending', '_zx_vcode', '_zx_vexp', '_zx_vsent', '_zx_vtries') as $k) delete_user_meta($uid, $k);
    update_user_meta($uid, '_zx_email_verified', current_time('mysql'));
    do_action('zx_email_verified', $uid);
    if (function_exists('WC') && WC()->mailer()) { $m = WC()->mailer()->get_emails(); if (isset($m['WC_Email_Customer_New_Account'])) $m['WC_Email_Customer_New_Account']->trigger($uid); }
    wc_add_notice('Email verified. Welcome to Zythex Labs.', 'success');
    wp_safe_redirect(zx_acct_redirect_target()); exit;
}, 3);

/** The "enter your code" screen. */
function zx_verify_screen() {
    $u = wp_get_current_user();
    $wait = max(0, (int) get_user_meta($u->ID, '_zx_vsent', true) + zx_vcfg('cooldown') - time());
    $rt = !empty($_GET['redirect_to']) ? wp_unslash($_GET['redirect_to']) : '';
    ob_start(); wc_print_notices(); $notes = trim(ob_get_clean()); ?>
<div class="zxau zxv" data-tab="verify">
 <div class="zxa-card">
  <div class="zxa-brand"><span class="zxa-logo">Zythex<small>Labs</small></span><span class="zxa-badge"><?php echo zx_aico('flask', 16); ?>Research Use Only</span></div>
  <div class="zxv-ic"><?php echo zx_aico('mail', 30); ?></div>
  <h1 class="zxa-h">Check your email</h1>
  <p class="zxa-sub">We sent a 6-digit code to <b style="color:#111312;word-break:break-all"><?php echo esc_html($u->user_email); ?></b>. Enter it below to finish creating your account.</p>
  <?php if ($notes !== '') echo '<div class="zxa-notes">' . $notes . '</div>'; ?>
  <form method="post" class="zxa-form" id="zxv-form" novalidate>
   <?php wp_nonce_field('zx_verify'); ?>
   <?php if ($rt) : ?><input type="hidden" name="redirect_to" value="<?php echo esc_attr($rt); ?>"><?php endif; ?>
   <input type="hidden" name="zx_verify_action" value="verify">
   <label for="zx_code" class="sr">Verification code</label>
   <input class="zxv-code" id="zx_code" name="zx_code" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" maxlength="6" placeholder="••••••" required autofocus>
   <button type="submit" class="btn zxa-go"><span>Verify Email</span><?php echo zx_aico('arrow', 20); ?></button>
  </form>
  <form method="post" class="zxv-resend">
   <?php wp_nonce_field('zx_verify'); ?>
   <?php if ($rt) : ?><input type="hidden" name="redirect_to" value="<?php echo esc_attr($rt); ?>"><?php endif; ?>
   <input type="hidden" name="zx_verify_action" value="resend">
   <p>Didn&rsquo;t get it? Check spam, or <button type="submit" class="zxa-sw" id="zxv-rs" data-wait="<?php echo (int) $wait; ?>"<?php echo $wait ? ' disabled' : ''; ?>>send a new code<?php echo $wait ? ' (' . (int) $wait . 's)' : ''; ?></button></p>
  </form>
  <p class="zxa-alt">Wrong email? <a class="zxa-sw" href="<?php echo esc_url(add_query_arg('redirect_to', rawurlencode(add_query_arg('tab', 'register', wc_get_page_permalink('myaccount'))), wc_get_account_endpoint_url('customer-logout'))); ?>">Sign out and start over</a></p>
 </div>
</div>
<?php }
