<?php
if (!defined('ABSPATH')) exit;

/* ============================================================
   Sign in with an emailed code (alongside passwords), and
   guest orders claimed with a verified email.

   - Same accounts and same WordPress sign-in cookie as the
     password form: no second login system.
   - Anti-enumeration: asking for a code always gives the same
     answer and the same next screen, whether or not an account
     uses that email. Codes only go to customer accounts.
   - Limits: one code per email per minute, 5 per email and 10
     per connection per hour; 5 tries per code; 20 wrong codes
     per connection per hour; codes last 10 minutes and are
     stored only as a keyed hash.
   - A correct code proves the person owns the email, so an
     account still waiting for email verification is verified.
   ============================================================ */

function zx_cl_cfg($k) {
    $c = array('ttl' => 10 * MINUTE_IN_SECONDS, 'cooldown' => 60, 'per_email_hour' => 5, 'per_ip_hour' => 10, 'tries' => 5, 'bad_per_ip_hour' => 20);
    return $c[$k];
}
function zx_cl_hash($uid, $code) { return hash_hmac('sha256', $uid . '|' . $code, wp_salt('auth')); }
function zx_cl_ip_ok() { return function_exists('zx_sec_count') ? zx_sec_count('clbad|' . zx_sec_ip()) < zx_cl_cfg('bad_per_ip_hour') : true; }

/** Who can sign in this way: customer accounts only (never staff or admins). */
function zx_cl_user_for($email) {
    $u = get_user_by('email', $email);
    if (!$u || user_can($u, 'edit_posts') || user_can($u, 'manage_woocommerce')) return null;
    return $u;
}

/** The screen between "send me a code" and "enter it" is keyed by a random token, not the email in the URL. */
function zx_cl_token_new($email) {
    $t = wp_generate_password(24, false, false);
    set_transient('zx_cl_t_' . $t, strtolower($email), zx_cl_cfg('ttl') + 5 * MINUTE_IN_SECONDS);
    return $t;
}
function zx_cl_token_email($t) {
    $t = preg_replace('/[^A-Za-z0-9]/', '', (string) $t);
    return $t ? (string) get_transient('zx_cl_t_' . $t) : '';
}

function zx_cl_url($args = array()) { return add_query_arg(array_merge(array('tab' => 'code'), $args), wc_get_page_permalink('myaccount')); }

/** Send a code if the email belongs to a customer and the limits allow it. Says nothing about which happened. */
function zx_cl_send($email) {
    $u = zx_cl_user_for($email); if (!$u) return;
    $now = time();
    if ((int) get_user_meta($u->ID, '_zx_lsent', true) + zx_cl_cfg('cooldown') > $now) return;
    if (function_exists('zx_sec_hit') && zx_sec_hit('clmail|' . $u->ID, HOUR_IN_SECONDS) > zx_cl_cfg('per_email_hour')) return;
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    update_user_meta($u->ID, '_zx_lcode', zx_cl_hash($u->ID, $code));
    update_user_meta($u->ID, '_zx_lexp', $now + zx_cl_cfg('ttl'));
    update_user_meta($u->ID, '_zx_lsent', $now);
    update_user_meta($u->ID, '_zx_ltries', 0);
    // test accounts (zxqa-<digits>@example.com) can't receive mail: keep their code where only the server-side test workflow can read it
    if (function_exists('zx_rw_is_tester') && zx_rw_is_tester($u->ID)) set_transient('zx_cl_qa_' . $u->ID, $code, zx_cl_cfg('ttl'));
    $first = $u->first_name ? $u->first_name : 'there'; $min = (int) (zx_cl_cfg('ttl') / 60);
    $to = $u->user_email;
    // sent after the reply has gone out, so how long the page takes doesn't reveal whether an account exists
    add_action('shutdown', function () use ($to, $code, $first, $min) {
        if (function_exists('litespeed_finish_request')) litespeed_finish_request();
        elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
        zx_cl_mail($to, $code, $first, $min);
    }, 1);
}
function zx_cl_mail($to, $code, $first, $min) {
    zx_mail($to, 'Your Zythex Labs sign-in code: ' . $code, array('eyebrow' => 'Account', 'icon' => 'lock',
        'title' => 'Your sign-in code', 'preheader' => 'Your code is ' . $code . '. It expires in ' . $min . ' minutes.',
        'intro' => 'Hi ' . zx_em_e($first) . ', enter this code to sign in to your Zythex Labs account.',
        'reason' => 'You’re receiving this because someone asked to sign in with this email. If it wasn’t you, ignore this email: nobody can sign in without the code.',
        'sections' => array(array('type' => 'bigcode', 'code' => $code),
            array('type' => 'text', 'html' => zx_em_p('This code expires in ' . $min . ' minutes and works once. Never share it with anyone, including Zythex Labs staff.', 'center', 14, zx_em_c('muted'))))));
}

/* ---------- Form posts (signed-out visitors on the account page) ---------- */
add_action('template_redirect', function () {
    if (empty($_POST['zx_cl_action']) || is_user_logged_in() || !function_exists('is_account_page') || !is_account_page()) return;
    $rt = !empty($_REQUEST['redirect_to']) ? wp_validate_redirect(esc_url_raw(wp_unslash($_REQUEST['redirect_to'])), '') : '';
    $keep = $rt ? array('redirect_to' => rawurlencode($rt)) : array();
    if (!wp_verify_nonce(isset($_POST['_wpnonce']) ? $_POST['_wpnonce'] : '', 'zx_cl')) { wp_safe_redirect(zx_cl_url($keep + array('m' => 'session'))); exit; }
    $act = sanitize_key($_POST['zx_cl_action']);

    if ($act === 'send') {
        $email = sanitize_email(wp_unslash(isset($_POST['zx_cl_email']) ? $_POST['zx_cl_email'] : ''));
        if (!is_email($email)) { wp_safe_redirect(zx_cl_url($keep + array('m' => 'email'))); exit; }
        if (!empty($_POST['zx_hp'])) { wp_safe_redirect(zx_cl_url($keep)); exit; }
        if (function_exists('zx_sec_hit') && zx_sec_hit('clip|' . zx_sec_ip(), HOUR_IN_SECONDS) > zx_cl_cfg('per_ip_hour')) {
            wp_safe_redirect(zx_cl_url($keep + array('m' => 'rate'))); exit;
        }
        zx_cl_send($email);
        wp_safe_redirect(zx_cl_url(array_merge($keep, array('t' => zx_cl_token_new($email))))); exit;
    }

    if ($act === 'verify' || $act === 'resend') {
        $t = isset($_POST['t']) ? sanitize_text_field(wp_unslash($_POST['t'])) : '';
        $email = zx_cl_token_email($t);
        if (!$email) { wp_safe_redirect(zx_cl_url($keep + array('m' => 'expired'))); exit; }
        $back = zx_cl_url(array_merge($keep, array('t' => $t)));
        if ($act === 'resend') {
            if (function_exists('zx_sec_hit') && zx_sec_hit('clip|' . zx_sec_ip(), HOUR_IN_SECONDS) > zx_cl_cfg('per_ip_hour')) $m = 'rate';
            else { zx_cl_send($email); $m = 'sent'; }
            wp_safe_redirect(add_query_arg('m', $m, $back)); exit;
        }
        if (!zx_cl_ip_ok()) { wp_safe_redirect(add_query_arg('m', 'locked', $back)); exit; }
        $code = preg_replace('/\D/', '', isset($_POST['zx_cl_code']) ? wp_unslash($_POST['zx_cl_code']) : '');
        $u = zx_cl_user_for($email);
        $ok = false;
        if ($u && strlen($code) === 6) {
            $tries = (int) get_user_meta($u->ID, '_zx_ltries', true);
            $hash = (string) get_user_meta($u->ID, '_zx_lcode', true);
            if ($hash && $tries < zx_cl_cfg('tries') && (int) get_user_meta($u->ID, '_zx_lexp', true) >= time()) {
                if (hash_equals($hash, zx_cl_hash($u->ID, $code))) $ok = true;
                else update_user_meta($u->ID, '_zx_ltries', $tries + 1);
            }
        }
        if (!$ok) {
            if (function_exists('zx_sec_hit')) zx_sec_hit('clbad|' . zx_sec_ip(), HOUR_IN_SECONDS);
            wp_safe_redirect(add_query_arg('m', 'bad', $back)); exit;
        }
        foreach (array('_zx_lcode', '_zx_lexp', '_zx_ltries') as $k) delete_user_meta($u->ID, $k);
        delete_transient('zx_cl_qa_' . $u->ID);
        delete_transient('zx_cl_t_' . preg_replace('/[^A-Za-z0-9]/', '', $t));
        // the code proves they own this email
        if (get_user_meta($u->ID, '_zx_verify_pending', true)) {
            foreach (array('_zx_verify_pending', '_zx_vcode', '_zx_vexp', '_zx_vsent', '_zx_vtries') as $k) delete_user_meta($u->ID, $k);
            update_user_meta($u->ID, '_zx_email_verified', current_time('mysql'));
            do_action('zx_email_verified', $u->ID);
        }
        wp_set_current_user($u->ID);
        wp_set_auth_cookie($u->ID, true, is_ssl());
        do_action('wp_login', $u->user_login, $u);
        do_action('zx_email_proven', $u->ID);
        wp_safe_redirect($rt ? $rt : wc_get_page_permalink('myaccount')); exit;
    }
}, 3);

/** The two code screens: enter your email, then enter the code. Shown by form-login.php for ?tab=code. */
function zx_cl_screen() {
    $t = isset($_GET['t']) ? sanitize_text_field(wp_unslash($_GET['t'])) : '';
    $email = $t ? zx_cl_token_email($t) : '';
    $rt = !empty($_GET['redirect_to']) ? wp_validate_redirect(esc_url_raw(wp_unslash($_GET['redirect_to'])), '') : '';
    $signin = add_query_arg(array_filter(array('tab' => 'signin', 'redirect_to' => $rt ? rawurlencode($rt) : '')), wc_get_page_permalink('myaccount'));
    // signed-out visitors with an empty cart have no WooCommerce session, so messages travel as a fixed key in the URL
    $msgs = array('bad' => array('That code isn&rsquo;t right or has expired. Check it, or ask for a new one.', 'error'),
        'locked' => array('Too many wrong codes from this connection. Please try again in an hour.', 'error'),
        'rate' => array('Too many code requests from this connection. Please try again in an hour, or sign in with your password.', 'error'),
        'expired' => array('That sign-in link expired. Ask for a new code.', 'error'),
        'email' => array('Please enter a valid email address.', 'error'),
        'session' => array('Your session expired. Please try again.', 'error'),
        'sent' => array('If an account uses that email, a new code is on its way. Codes can be sent once a minute.', 'message'));
    $m = isset($_GET['m']) ? sanitize_key($_GET['m']) : '';
    ob_start(); wc_print_notices(); $notes = trim(ob_get_clean());
    if (isset($msgs[$m])) $notes .= '<ul class="woocommerce-' . $msgs[$m][1] . '" role="' . ($msgs[$m][1] === 'error' ? 'alert' : 'status') . '"><li>' . $msgs[$m][0] . '</li></ul>'; ?>
<div class="zxau zxv zxcl" data-tab="code">
 <div class="zxa-card">
  <div class="zxa-brand"><span class="zxa-logo">Zythex<small>Labs</small></span><span class="zxa-badge"><?php echo zx_aico('flask', 16); ?>Research Use Only</span></div>
  <div class="zxv-ic"><?php echo zx_aico($email ? 'mail' : 'lock', 30); ?></div>
  <?php if (!$email) : ?>
  <h1 class="zxa-h">Sign in with a code</h1>
  <p class="zxa-sub">No password needed. We&rsquo;ll email you a 6-digit code.</p>
  <?php if ($notes !== '') echo '<div class="zxa-notes">' . $notes . '</div>'; ?>
  <form method="post" class="zxa-form" novalidate>
   <?php wp_nonce_field('zx_cl'); ?><input type="hidden" name="zx_cl_action" value="send">
   <?php if ($rt) : ?><input type="hidden" name="redirect_to" value="<?php echo esc_attr($rt); ?>"><?php endif; ?>
   <div class="zxa-f"><label for="zx_cl_email">Email</label>
    <div class="zxa-in"><?php echo zx_aico('mail', 19); ?><input type="email" name="zx_cl_email" id="zx_cl_email" autocomplete="email" inputmode="email" placeholder="you@lab.com" required autofocus></div></div>
   <input class="zx-hp" type="text" name="zx_hp" tabindex="-1" autocomplete="off" aria-hidden="true">
   <button type="submit" class="btn zxa-go"><span>Email Me a Code</span><?php echo zx_aico('arrow', 20); ?></button>
  </form>
  <?php else : ?>
  <h1 class="zxa-h">Check your email</h1>
  <p class="zxa-sub">If an account uses <b style="color:#0A0A0A;word-break:break-all"><?php echo esc_html($email); ?></b>, we sent it a 6-digit code. It expires in <?php echo (int) (zx_cl_cfg('ttl') / 60); ?> minutes.</p>
  <?php if ($notes !== '') echo '<div class="zxa-notes">' . $notes . '</div>'; ?>
  <form method="post" class="zxa-form" novalidate>
   <?php wp_nonce_field('zx_cl'); ?><input type="hidden" name="zx_cl_action" value="verify"><input type="hidden" name="t" value="<?php echo esc_attr($t); ?>">
   <?php if ($rt) : ?><input type="hidden" name="redirect_to" value="<?php echo esc_attr($rt); ?>"><?php endif; ?>
   <label for="zx_cl_code" class="sr">Sign-in code</label>
   <input class="zxv-code" id="zx_cl_code" name="zx_cl_code" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" maxlength="6" placeholder="••••••" required autofocus>
   <button type="submit" class="btn zxa-go"><span>Sign In</span><?php echo zx_aico('arrow', 20); ?></button>
  </form>
  <form method="post" class="zxv-resend">
   <?php wp_nonce_field('zx_cl'); ?><input type="hidden" name="zx_cl_action" value="resend"><input type="hidden" name="t" value="<?php echo esc_attr($t); ?>">
   <?php if ($rt) : ?><input type="hidden" name="redirect_to" value="<?php echo esc_attr($rt); ?>"><?php endif; ?>
   <p>Didn&rsquo;t get it? Check spam, or <button type="submit" class="zxa-sw">send a new code</button></p>
  </form>
  <p class="zxa-alt"><a class="zxa-sw" href="<?php echo esc_url(zx_cl_url(array_filter(array('redirect_to' => $rt ? rawurlencode($rt) : '')))); ?>">Use a different email</a></p>
  <?php endif; ?>
  <p class="zxa-alt">Prefer your password? <a class="zxa-sw" href="<?php echo esc_url($signin); ?>">Sign in with password</a></p>
 </div>
</div>
<?php }

/* ---------- Guest orders, claimed with a verified email ----------
   When someone proves they own an email (verification code or sign-in code), paid guest orders placed with that
   billing email are linked to their account, using WooCommerce's own order fields. Only orders placed after Rewards
   earning was first switched on are linked, so nothing historical changes; test accounts are exempt. Points for a
   claimed order are added by the order-points part of Rewards (a later phase) through the zx_rw_order_claimed action. */
function zx_rw_claim_guest_orders($uid) {
    $u = get_userdata($uid); if (!$u || user_can($u, 'manage_woocommerce')) return 0;
    if (function_exists('zx_needs_verify') && zx_needs_verify($uid)) return 0;
    $tester = function_exists('zx_rw_is_tester') && zx_rw_is_tester($uid);
    $since = function_exists('zx_rw') ? zx_rw('started') : '';
    if (!$tester && !$since) return 0;
    $q = array('customer_id' => 0, 'billing_email' => $u->user_email, 'limit' => 50, 'type' => 'shop_order',
        'status' => array('wc-processing', 'wc-completed', 'wc-on-hold'));
    if (!$tester) $q['date_created'] = '>=' . strtotime($since . ' UTC');
    $n = 0;
    foreach (wc_get_orders($q) as $o) {
        if ($o->get_customer_id() || strcasecmp($o->get_billing_email(), $u->user_email) !== 0) continue;
        $o->set_customer_id($uid);
        $o->add_order_note('Linked to the customer’s account after they verified ' . $u->user_email . '.');
        $o->save();
        do_action('zx_rw_order_claimed', $o, $uid);
        $n++;
    }
    return $n;
}
add_action('zx_email_verified', 'zx_rw_claim_guest_orders', 20);
add_action('zx_email_proven', 'zx_rw_claim_guest_orders', 20);
