<?php
if (!defined('ABSPATH')) exit;

/* ============================================================
   Launch Case (v3): nine reward cards, drawn on the server.

   - Rewards and integer weights: assets/case-rewards.json (the artwork's rewards.json, verbatim; the
     v3 app bundles the same file and also receives this copy in window.ZXWP.caseRewards).
   - Draw: one random_int(0, 99999); the first reward whose cumulative exclusive upper bound is above
     it wins. The table must sum to exactly 100000 or the case refuses to draw (no substitute prize).
   - One opening per email (shared with the Holiday Wheel). The browser sends an opening id it keeps;
     the result is saved against email + opening id BEFORE the answer is sent, and the same email +
     opening id always gets the saved result back (retries, reloads). Another opening id for the same
     email is refused.
   - Redemption is OFF until the owner turns it on (option zx_case_redeem = yes). Even then only
     rewards whose every part the store can honour today get a code; see zx_case_parts().
   ============================================================ */

const ZX_CASE_TOTAL = 100000;

/** The table from assets/case-rewards.json: id, rarity, reward, weight (in file order). */
function zx_case_rewards() {
    static $list = null;
    if ($list !== null) return $list;
    $list = array();
    $raw = @file_get_contents(get_template_directory() . '/assets/case-rewards.json');
    $j = $raw ? json_decode($raw, true) : null;
    if (!is_array($j)) return $list;
    foreach ($j as $r) {
        if (!isset($r['id'], $r['rarity'], $r['reward'], $r['weight'])) { $list = array(); return $list; }
        $list[] = array('id' => (string) $r['id'], 'rarity' => (string) $r['rarity'], 'reward' => (string) $r['reward'], 'weight' => $r['weight'], 'webp' => isset($r['webp']) ? (string) $r['webp'] : '');
    }
    return $list;
}

/** True only for integer weights > 0 that sum to exactly ZX_CASE_TOTAL. */
function zx_case_valid($list = null) {
    $list = $list === null ? zx_case_rewards() : $list;
    if (!$list) return false;
    $sum = 0;
    foreach ($list as $r) { if (!is_int($r['weight']) || $r['weight'] <= 0) return false; $sum += $r['weight']; }
    return $sum === ZX_CASE_TOTAL;
}

/** Cumulative exclusive upper bounds, in file order. */
function zx_case_bounds($list = null) {
    $list = $list === null ? zx_case_rewards() : $list;
    $acc = 0; $ub = array();
    foreach ($list as $r) { $acc += $r['weight']; $ub[] = $acc; }
    return $ub;
}

/** The reward index for one outcome 0..99999 (-1 if out of range). */
function zx_case_index($n, $ub = null) {
    $ub = $ub === null ? zx_case_bounds() : $ub;
    foreach ($ub as $i => $u) if ($n < $u) return $i;
    return -1;
}

/** One draw: a uniform, cryptographically secure integer 0..99999. */
function zx_case_draw() {
    return zx_case_index(random_int(0, ZX_CASE_TOTAL - 1));
}

/**
 * What each reward is made of, and which parts checkout can honour today.
 * bogo: existing wheel BOGO (cheapest vial free with 2+, worked out in leads.php).
 * ship: coupon free shipping.
 * Not supported yet (needs the owner's rules first): h2o / ghk (a free product: which size, must it be
 * in the cart, stock), pct with BOGO (the order the two discounts apply in), credit800 (WooCommerce has
 * no store-credit balance; a one-time $800 code is not the same thing).
 */
function zx_case_parts() {
    return array(
        'bogo' => array('bogo'), 'bogo-h2o' => array('bogo', 'h2o'), 'bogo-ghk-cu' => array('bogo', 'ghk'),
        'bogo-shipping' => array('bogo', 'ship'), 'bogo-shipping-h2o' => array('bogo', 'ship', 'h2o'),
        'bogo-shipping-ghk-cu' => array('bogo', 'ship', 'ghk'), 'bogo-25' => array('bogo', 'pct25'),
        'bogo-50' => array('bogo', 'pct50'), 'credit-800' => array('credit800'),
    );
}
function zx_case_supported_parts() { return apply_filters('zx_case_supported_parts', array('bogo', 'ship')); }
function zx_case_redeem_on() { return get_option('zx_case_redeem') === 'yes'; }
/** A code is issued only when redemption is on AND checkout can honour every part of the reward. */
function zx_case_can_redeem($id) {
    $parts = zx_case_parts();
    if (!zx_case_redeem_on() || !isset($parts[$id])) return false;
    return !array_diff($parts[$id], zx_case_supported_parts());
}

function zx_case_coupon($r) {
    $parts = zx_case_parts(); $p = $parts[$r['id']];
    $code = 'ZX-' . strtoupper(wp_generate_password(8, false, false));
    $c = new WC_Coupon();
    $c->set_code($code);
    $c->set_description('Launch Case: ' . $r['reward']);
    $c->set_individual_use(true);
    $c->set_usage_limit(1);
    $c->set_usage_limit_per_user(1);
    $c->set_date_expires(time() + 30 * DAY_IN_SECONDS);
    $c->set_discount_type('fixed_cart'); $c->set_amount(0);
    if (in_array('ship', $p, true)) $c->set_free_shipping(true);
    if (in_array('bogo', $p, true)) $c->update_meta_data('_zx_prize', 'bogo'); // worked out in leads.php
    $c->update_meta_data('_zx_case', $r['id']);
    $c->save();
    return $code;
}

/** The saved opening for this email, if any. */
function zx_case_row($email) {
    global $wpdb;
    return $wpdb->get_row($wpdb->prepare('SELECT id, prize, reward_id, code, opening FROM ' . zx_leads_table() . ' WHERE source=%s AND ckey=%s ORDER BY id ASC LIMIT 1', 'case', hash('sha256', strtolower($email))));
}

function zx_case_answer($r, $code) {
    $hint = $code ? 'Single use, valid for 30 days. It goes on your cart automatically.' : 'Your reward is saved to your email. It can’t be used at checkout yet.';
    return array('ok' => true, 'id' => $r['id'], 'reward' => $r['reward'], 'rarity' => $r['rarity'], 'code' => (string) $code, 'redeem' => (bool) $code, 'hint' => $hint);
}

function zx_ajax_case_open() {
    if (!function_exists('WC')) wp_send_json(array('ok' => false, 'msg' => 'The store is not ready yet. Please try again.'));
    $email = zx_post_email();
    if (!$email) wp_send_json(array('ok' => false, 'msg' => 'Enter a valid email address.'));
    $opening = isset($_POST['opening']) ? sanitize_text_field(wp_unslash($_POST['opening'])) : '';
    if (!preg_match('/^[a-f0-9]{32}$/', $opening)) wp_send_json(array('ok' => false, 'msg' => 'Something went wrong. Please reload and try again.'));
    $list = zx_case_rewards();
    if (!zx_case_valid($list)) wp_send_json(array('ok' => false, 'msg' => 'The Launch Case is closed right now.'));

    // a retry of the same opening: the saved result, never a new draw
    $row = zx_case_row($email);
    if ($row) {
        if (hash_equals((string) $row->opening, $opening)) {
            foreach ($list as $r) if ($r['id'] === $row->reward_id) wp_send_json(zx_case_answer($r, $row->code));
            wp_send_json(array('ok' => false, 'msg' => 'This reward could not be shown. Please contact support.'));
        }
        wp_send_json(array('ok' => false, 'msg' => 'That email has already opened its case.'));
    }
    if (zx_lead_exists('welcome', $email)) wp_send_json(array('ok' => false, 'msg' => 'That email has already received its welcome reward.'));
    if (!zx_rate_ok('case', 10)) wp_send_json(array('ok' => false, 'msg' => 'Too many attempts. Please try again later.'));

    // one draw per email, even with two requests at once
    $lock = 'zx_case_lock_' . substr(hash('sha256', $email), 0, 32);
    if (!add_option($lock, time(), '', 'no')) {
        if ((int) get_option($lock) < time() - 30) delete_option($lock);
        wp_send_json(array('ok' => false, 'msg' => 'Please wait a moment and try again.'));
    }
    $row = zx_case_row($email);
    if ($row) { delete_option($lock); wp_send_json(array('ok' => false, 'msg' => 'Please try again.')); }

    $idx = zx_case_draw();
    // development fixtures only (never defined on the live site): force a reward to test its card
    if (defined('ZX_CASE_FIXTURES') && ZX_CASE_FIXTURES && defined('WP_DEBUG') && WP_DEBUG && isset($_POST['fixture'])) {
        foreach ($list as $i => $r) if ($r['id'] === $_POST['fixture']) $idx = $i;
    }
    if ($idx < 0 || !isset($list[$idx])) { delete_option($lock); wp_send_json(array('ok' => false, 'msg' => 'The Launch Case is closed right now.')); }
    $r = $list[$idx];

    // save the result first; the code (if any) is added to the same row
    global $wpdb;
    $wpdb->insert(zx_leads_table(), array('created' => current_time('mysql'), 'source' => 'case', 'email' => $email,
        'ckey' => hash('sha256', strtolower($email)), 'consent' => 1,
        'consent_text' => 'Opened the Launch Case and agreed to receive emails from Zythex Labs. Unsubscribe line shown on the form.',
        'prize' => $r['reward'], 'reward_id' => $r['id'], 'code' => '', 'opening' => $opening));
    $row_id = (int) $wpdb->insert_id;
    delete_option($lock);
    if (!$row_id) wp_send_json(array('ok' => false, 'msg' => 'Something went wrong. Please try again.'));

    $code = '';
    if (zx_case_can_redeem($r['id'])) {
        $code = zx_case_coupon($r);
        $wpdb->update(zx_leads_table(), array('code' => $code), array('id' => $row_id));
        if (null === WC()->cart) wc_load_cart();
        WC()->session->set_customer_session_cookie(true);
        WC()->session->set('zx_pending', $code);
        zx_apply_pending();
        wc_clear_notices();
        zx_mail($email, 'Your Launch Case reward: ' . $r['reward'], array('eyebrow' => 'Launch Case', 'icon' => 'check', 'title' => $r['reward'],
            'preheader' => 'Use ' . $code . ' for ' . $r['reward'] . '.', 'intro' => $r['rarity'] . ' reward from the Zythex Launch Case.',
            'reason' => 'You’re receiving this because you opened the Launch Case at Zythex Labs. To unsubscribe, reply with the word UNSUBSCRIBE.',
            'sections' => array(array('type' => 'code', 'label' => 'Your code', 'code' => $code, 'hint' => 'Single use, valid for 30 days. Cannot be combined with other offers.'),
                array('type' => 'button', 'label' => 'Shop the catalog', 'url' => zx_url('shop')))));
    }
    wp_send_json(zx_case_answer($r, $code));
}
add_action('wp_ajax_zx_case_open', 'zx_ajax_case_open');
add_action('wp_ajax_nopriv_zx_case_open', 'zx_ajax_case_open');
