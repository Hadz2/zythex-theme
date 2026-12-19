<?php
if (!defined('ABSPATH')) exit;

/* ============================================================
   Zythex Rewards, phase 1: the points ledger, its settings
   (everything off until an admin turns it on), the admin
   screen, and the Rewards and Wallet pages in My Account.

   - One ledger table keyed to WordPress user IDs: no second
     customer list and no balance stored anywhere else. A
     balance is always the sum of its ledger rows.
   - Every row carries a unique "ref", so the same award can
     never be written twice (verify:<uid>, profile:<uid>, ...).
   - Nothing is backfilled: bonuses go only to accounts made
     after earning was first switched on.
   - Test accounts (zxqa-<digits>@example.com) always see and
     earn, so the program can be checked on the live site while
     it stays hidden and off for customers.
   - Earning on orders and redeeming at checkout come in a
     later phase; their switches stay locked until then.
   ============================================================ */

define('ZX_RW_DB', 1);

function zx_rw_t() { global $wpdb; return $wpdb->prefix . 'zx_points'; }

function zx_rw_defaults() {
    return array(
        'visible' => 0,        // show Rewards and Wallet to customers
        'earn' => 0,           // award points
        'redeem' => 0,         // spend points at checkout (later phase)
        'verify_bonus' => 250, // verified email
        'profile_bonus' => 100,// completed profile
        'per_dollar' => 3,     // points per $1 paid on eligible products (later phase)
        'pts_per_usd' => 100,  // points that make $1
        'step' => 100,         // redeem in steps of this many points (later phase)
        'started' => '',       // UTC time earning was first switched on; accounts made before it get no bonuses
    );
}
function zx_rw($k = null) {
    $o = wp_parse_args((array) get_option('zx_rewards', array()), zx_rw_defaults());
    return $k === null ? $o : (isset($o[$k]) ? $o[$k] : null);
}
/** Order earning and redemption are built in a later phase; until then their switches can't be turned on. */
function zx_rw_orders_ready() { return (bool) apply_filters('zx_rw_orders_ready', false); }
function zx_rw_redeem_ready() { return (bool) apply_filters('zx_rw_redeem_ready', false); }

function zx_rw_is_tester($uid = 0) {
    $u = $uid ? get_userdata($uid) : wp_get_current_user();
    return $u && $u->ID && preg_match('/^zxqa-[0-9]+@example\.com$/', $u->user_email);
}
/** Can this person see the Rewards and Wallet pages? */
function zx_rw_visible($uid = 0) {
    $uid = $uid ? (int) $uid : get_current_user_id();
    if (!$uid) return false;
    return (bool) zx_rw('visible') || user_can($uid, 'manage_woocommerce') || zx_rw_is_tester($uid);
}
/** Does this person earn points right now? */
function zx_rw_earning($uid) {
    return (bool) zx_rw('earn') || zx_rw_is_tester($uid);
}

/* ---------- Table ---------- */
add_action('init', function () {
    if ((int) get_option('zx_rw_db') >= ZX_RW_DB) return;
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta('CREATE TABLE ' . zx_rw_t() . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  email varchar(190) NOT NULL DEFAULT '',
  points int(11) NOT NULL,
  kind varchar(20) NOT NULL,
  status varchar(12) NOT NULL,
  order_id bigint(20) unsigned NOT NULL DEFAULT 0,
  ref varchar(80) NOT NULL,
  note varchar(255) NOT NULL DEFAULT '',
  actor bigint(20) unsigned NOT NULL DEFAULT 0,
  created datetime NOT NULL,
  updated datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY ref (ref),
  KEY user_status (user_id,status),
  KEY order_id (order_id),
  KEY email (email)
) " . $wpdb->get_charset_collate() . ';');
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', zx_rw_t())) === zx_rw_t()) update_option('zx_rw_db', ZX_RW_DB, false);
}, 5);

/* ---------- Ledger ---------- */

/**
 * Write one ledger row. Returns the new row ID, or 0 when that ref is already in the ledger
 * (so calling it twice for the same event never awards twice).
 * kind: verify | profile | order | redeem | reverse | adjust | claim
 * status: pending (not spendable yet) | available | reserved (held for a checkout) | void
 */
function zx_rw_add($uid, $points, $kind, $ref, $status = 'available', $args = array()) {
    global $wpdb;
    $uid = (int) $uid; $points = (int) $points;
    if (!$uid || !$points || !$ref) return 0;
    $u = get_userdata($uid); if (!$u) return 0;
    $now = current_time('mysql', true);
    $ok = $wpdb->query($wpdb->prepare('INSERT IGNORE INTO ' . zx_rw_t() . ' (user_id,email,points,kind,status,order_id,ref,note,actor,created,updated) VALUES (%d,%s,%d,%s,%s,%d,%s,%s,%d,%s,%s)',
        $uid, strtolower($u->user_email), $points, $kind, $status, isset($args['order_id']) ? (int) $args['order_id'] : 0, substr($ref, 0, 80),
        isset($args['note']) ? substr(wp_strip_all_tags($args['note']), 0, 255) : '', isset($args['actor']) ? (int) $args['actor'] : 0, $now, $now));
    return $ok ? (int) $wpdb->insert_id : 0;
}
function zx_rw_has($ref) {
    global $wpdb;
    return (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . zx_rw_t() . ' WHERE ref=%s', $ref));
}
/** Points by status for one person: available (spendable, after held points), pending, lifetime earned. */
function zx_rw_balance($uid) {
    global $wpdb;
    $r = array('available' => 0, 'pending' => 0, 'earned' => 0);
    if (!$uid || (int) get_option('zx_rw_db') < ZX_RW_DB) return $r;
    $rows = $wpdb->get_results($wpdb->prepare('SELECT status, SUM(points) p, SUM(GREATEST(points,0)) e FROM ' . zx_rw_t() . ' WHERE user_id=%d GROUP BY status', $uid));
    foreach ($rows as $x) {
        if ($x->status === 'available' || $x->status === 'reserved') $r['available'] += (int) $x->p;
        if ($x->status === 'pending') $r['pending'] += (int) $x->p;
        if ($x->status === 'available') $r['earned'] += (int) $x->e;
    }
    $r['available'] = max(0, $r['available']);
    return $r;
}
/** Dollar value of a number of points, e.g. 350 -> 3.50 */
function zx_rw_usd($points) { $per = max(1, (int) zx_rw('pts_per_usd')); return floor($points / $per * 100) / 100; }
function zx_rw_fmt($points) { return number_format_i18n((int) $points); }

/* ---------- Bonuses (verified email, completed profile) ---------- */

function zx_rw_after_start($uid) {
    if (zx_rw_is_tester($uid)) return true;
    $start = zx_rw('started'); $u = get_userdata($uid);
    return $start && $u && strtotime($u->user_registered . ' UTC') >= strtotime($start . ' UTC');
}

/** Fired by verify.php once the emailed code is accepted. */
add_action('zx_email_verified', function ($uid) {
    if (!zx_rw_earning($uid) || !zx_rw_after_start($uid) || user_can($uid, 'manage_woocommerce')) return;
    $pts = (int) zx_rw('verify_bonus');
    if ($pts > 0) zx_rw_add($uid, $pts, 'verify', 'verify:' . $uid, 'available', array('note' => 'Verified email'));
    zx_rw_profile_check($uid);
});

function zx_rw_profile_done($uid) {
    $need = array('first_name', 'last_name');
    foreach ($need as $k) if (trim((string) get_user_meta($uid, $k, true)) === '') return false;
    foreach (array('shipping', 'billing') as $t) {
        $ok = true;
        foreach (array('address_1', 'city', 'postcode', 'country') as $f) if (trim((string) get_user_meta($uid, $t . '_' . $f, true)) === '') { $ok = false; break; }
        if ($ok) return true;
    }
    return false;
}
function zx_rw_profile_check($uid) {
    $uid = (int) $uid;
    if (!$uid || !zx_rw_earning($uid) || !zx_rw_after_start($uid) || user_can($uid, 'manage_woocommerce')) return;
    if (function_exists('zx_needs_verify') && zx_needs_verify($uid)) return; // verified accounts only
    if (zx_rw_has('profile:' . $uid) || !zx_rw_profile_done($uid)) return;
    $pts = (int) zx_rw('profile_bonus');
    if ($pts > 0) zx_rw_add($uid, $pts, 'profile', 'profile:' . $uid, 'available', array('note' => 'Completed profile'));
}
add_action('woocommerce_customer_save_address', function ($uid) { zx_rw_profile_check($uid); }, 20);
add_action('woocommerce_save_account_details', function ($uid) { zx_rw_profile_check($uid); }, 20);

/* ---------- My Account: Rewards and Wallet pages ---------- */

add_filter('woocommerce_get_query_vars', function ($v) { $v['rewards'] = 'rewards'; $v['wallet'] = 'wallet'; return $v; });
add_action('init', function () { // new endpoints need the rewrite rules rebuilt once
    if (get_option('zx_rw_rw') === 'v1') return;
    flush_rewrite_rules(false); update_option('zx_rw_rw', 'v1', false);
}, 99);
add_filter('woocommerce_endpoint_rewards_title', function () { return 'Zythex Rewards'; });
add_filter('woocommerce_endpoint_wallet_title', function () { return 'My Wallet'; });

/* People who can't see the program yet are sent back to the overview. */
add_action('template_redirect', function () {
    if (!function_exists('is_wc_endpoint_url') || !is_user_logged_in()) return;
    if ((is_wc_endpoint_url('rewards') || is_wc_endpoint_url('wallet')) && !zx_rw_visible()) { wp_safe_redirect(wc_get_page_permalink('myaccount')); exit; }
}, 6);

add_action('woocommerce_account_rewards_endpoint', 'zx_rw_page_rewards');
add_action('woocommerce_account_wallet_endpoint', 'zx_rw_page_wallet');

function zx_rw_preview_note() {
    $uid = get_current_user_id();
    if (zx_rw('visible') && zx_rw('earn')) return;
    $who = zx_rw_is_tester($uid) ? 'test account' : 'admin';
    echo '<p class="zrw-pre">' . zx_aico('eye', 16) . '<span>Preview for your ' . esc_html($who) . '. Zythex Rewards is ' . (zx_rw('visible') ? 'visible to customers, but not earning yet.' : 'hidden from customers and turned off.') . '</span></p>';
}

/** The wallet card: available points, their dollar value, and what's still pending. */
function zx_rw_card($b, $link = '') {
    $tag = $link ? 'a href="' . esc_url($link) . '"' : 'div';
    echo '<' . $tag . ' class="zrw-card">';
    echo '<span class="zrw-cl"><span>Zythex Rewards</span><span class="zrw-cv">' . zx_aico('cash', 18) . '</span></span>';
    echo '<span class="zrw-cb"><b>' . esc_html(zx_rw_fmt($b['available'])) . '</b><small>points available</small></span>';
    echo '<span class="zrw-cf"><span>Worth <b>' . wp_kses_post(wc_price(zx_rw_usd($b['available']))) . '</b></span>';
    if ($b['pending'] > 0) echo '<span>' . esc_html(zx_rw_fmt($b['pending'])) . ' pending</span>';
    echo '</span></' . ($link ? 'a' : 'div') . '>';
}

function zx_rw_page_rewards() {
    $uid = get_current_user_id(); $b = zx_rw_balance($uid); $per = (int) zx_rw('pts_per_usd');
    $vb = (int) zx_rw('verify_bonus'); $pb = (int) zx_rw('profile_bonus');
    $done_v = zx_rw_has('verify:' . $uid); $done_p = zx_rw_has('profile:' . $uid); ?>
<div class="zxm zrw">
 <?php zx_rw_preview_note(); ?>
 <div class="zrw-head"><h2>Zythex Rewards</h2><p>Free for every account. Points never expire.</p></div>
 <?php zx_rw_card($b, wc_get_account_endpoint_url('wallet')); ?>
 <section class="zxm-card">
  <div class="zxm-ch"><h3>Ways to earn</h3></div>
  <ul class="zrw-ways">
   <?php if ($vb > 0) : ?><li><span class="zrw-wi"><?php echo zx_aico('mail', 20); ?></span><span class="zrw-wt"><b>Verify your email</b><small>One time, for accounts made after Rewards launched.</small></span><span class="zrw-wp<?php echo $done_v ? ' is-done' : ''; ?>"><?php echo $done_v ? zx_aico('check', 16) . 'Earned' : '+' . esc_html(zx_rw_fmt($vb)); ?></span></li><?php endif; ?>
   <?php if ($pb > 0) : ?><li><span class="zrw-wi"><?php echo zx_aico('user', 20); ?></span><span class="zrw-wt"><b>Complete your profile</b><small>Your first and last name and a full address. <?php if (!$done_p) : ?><a href="<?php echo esc_url(wc_get_account_endpoint_url('edit-address')); ?>">Add your address</a><?php endif; ?></small></span><span class="zrw-wp<?php echo $done_p ? ' is-done' : ''; ?>"><?php echo $done_p ? zx_aico('check', 16) . 'Earned' : '+' . esc_html(zx_rw_fmt($pb)); ?></span></li><?php endif; ?>
   <?php if (zx_rw_orders_ready()) : ?><li><span class="zrw-wi"><?php echo zx_aico('box', 20); ?></span><span class="zrw-wt"><b>Shop</b><small><?php echo esc_html((int) zx_rw('per_dollar')); ?> points for every $1 you pay on eligible products. Points become available once your order ships.</small></span><span class="zrw-wp"><?php echo esc_html((int) zx_rw('per_dollar')); ?>&nbsp;/&nbsp;$1</span></li><?php endif; ?>
  </ul>
 </section>
 <section class="zxm-card zrw-rules">
  <div class="zxm-ch"><h3>How points work</h3></div>
  <ul>
   <li><?php echo zx_aico('check', 16); ?><span><?php echo esc_html(zx_rw_fmt($per)); ?> points are worth $1.</span></li>
   <li><?php echo zx_aico('check', 16); ?><span>Points don&rsquo;t expire while your account is open.</span></li>
   <?php if (zx_rw_redeem_ready() && zx_rw('redeem')) : ?><li><?php echo zx_aico('check', 16); ?><span>Use them at checkout in steps of <?php echo esc_html(zx_rw_fmt((int) zx_rw('step'))); ?> points.</span></li><?php endif; ?>
   <li><?php echo zx_aico('check', 16); ?><span>Points have no cash value and can&rsquo;t be transferred.</span></li>
  </ul>
 </section>
</div>
<?php }

function zx_rw_filters() { return array('all' => 'All', 'earned' => 'Earned', 'spent' => 'Used', 'pending' => 'Pending', 'reversed' => 'Reversed'); }

function zx_rw_page_wallet() {
    global $wpdb;
    $uid = get_current_user_id(); $b = zx_rw_balance($uid);
    $f = isset($_GET['show']) ? sanitize_key(wp_unslash($_GET['show'])) : 'all';
    if (!isset(zx_rw_filters()[$f])) $f = 'all';
    $pg = max(1, isset($_GET['pg']) ? (int) $_GET['pg'] : 1); $per = 20;
    $where = $wpdb->prepare('user_id=%d', $uid);
    if ($f === 'earned') $where .= " AND points>0 AND status='available'";
    if ($f === 'spent') $where .= " AND kind='redeem' AND status IN ('available','reserved')";
    if ($f === 'pending') $where .= " AND status='pending'";
    if ($f === 'reversed') $where .= " AND (kind='reverse' OR status='void')";
    $rows = array(); $total = 0;
    if ((int) get_option('zx_rw_db') >= ZX_RW_DB) {
        $total = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . zx_rw_t() . ' WHERE ' . $where);
        $rows = $wpdb->get_results('SELECT * FROM ' . zx_rw_t() . ' WHERE ' . $where . ' ORDER BY id DESC LIMIT ' . (int) $per . ' OFFSET ' . (int) (($pg - 1) * $per));
    }
    $base = wc_get_account_endpoint_url('wallet'); ?>
<div class="zxm zrw">
 <?php zx_rw_preview_note(); ?>
 <div class="zrw-head"><h2>My Wallet</h2><p>Every point you&rsquo;ve earned or used, newest first.</p></div>
 <?php zx_rw_card($b); ?>
 <section class="zxm-card">
  <div class="zxm-ch"><h3>History</h3><a href="<?php echo esc_url(wc_get_account_endpoint_url('rewards')); ?>">Ways to earn <?php echo zx_aico('arrow', 16); ?></a></div>
  <nav class="zrw-f" aria-label="Filter history">
   <?php foreach (zx_rw_filters() as $k => $l) : ?><a href="<?php echo esc_url($k === 'all' ? $base : add_query_arg('show', $k, $base)); ?>"<?php echo $k === $f ? ' aria-current="page"' : ''; ?>><?php echo esc_html($l); ?></a><?php endforeach; ?>
  </nav>
  <?php if ($rows) : ?>
  <ul class="zrw-led">
   <?php foreach ($rows as $r) : $neg = (int) $r->points < 0; ?>
   <li class="<?php echo esc_attr('is-' . $r->status); ?>">
    <span class="zrw-li"><?php echo zx_aico(zx_rw_kind_icon($r->kind), 18); ?></span>
    <span class="zrw-lt"><b><?php echo esc_html(zx_rw_label($r)); ?></b><small><?php echo esc_html(wp_date('M j, Y', strtotime($r->created . ' UTC'))); ?><?php if ($r->order_id) echo ' &middot; Order #' . esc_html($r->order_id); ?><?php if ($r->status !== 'available') echo ' &middot; ' . esc_html(zx_rw_status_label($r->status)); ?></small></span>
    <span class="zrw-lp<?php echo $neg ? ' is-neg' : ''; ?>"><?php echo ($neg ? '&minus;' : '+') . esc_html(zx_rw_fmt(abs((int) $r->points))); ?></span>
   </li>
   <?php endforeach; ?>
  </ul>
  <?php if ($total > $per) : ?><div class="zrw-pg">
   <?php if ($pg > 1) : ?><a href="<?php echo esc_url(add_query_arg(array_filter(array('show' => $f === 'all' ? '' : $f, 'pg' => $pg - 1)), $base)); ?>">Newer</a><?php endif; ?>
   <span>Page <?php echo (int) $pg; ?> of <?php echo (int) ceil($total / $per); ?></span>
   <?php if ($pg * $per < $total) : ?><a href="<?php echo esc_url(add_query_arg(array_filter(array('show' => $f === 'all' ? '' : $f, 'pg' => $pg + 1)), $base)); ?>">Older</a><?php endif; ?>
  </div><?php endif; ?>
  <?php else : ?>
  <div class="zxm-empty"><p><?php echo $f === 'all' ? 'No points yet. Your history shows up here as soon as you earn some.' : 'Nothing here yet.'; ?></p></div>
  <?php endif; ?>
 </section>
</div>
<?php }

function zx_rw_kind_icon($k) { $m = array('verify' => 'mail', 'profile' => 'user', 'order' => 'box', 'redeem' => 'cart', 'reverse' => 'clock', 'adjust' => 'gear', 'claim' => 'link'); return isset($m[$k]) ? $m[$k] : 'cash'; }
function zx_rw_label($r) {
    if ($r->kind === 'adjust') return $r->note !== '' ? $r->note : 'Adjustment by Zythex Labs';
    $m = array('verify' => 'Verified email', 'profile' => 'Completed profile', 'order' => 'Order points', 'redeem' => 'Used at checkout', 'reverse' => 'Reversed', 'claim' => 'Points from a guest order');
    return isset($m[$r->kind]) ? $m[$r->kind] : 'Points';
}
function zx_rw_status_label($s) { $m = array('pending' => 'Pending', 'reserved' => 'Held for checkout', 'void' => 'Reversed'); return isset($m[$s]) ? $m[$s] : ucfirst($s); }

/* ---------- Admin: WooCommerce > Zythex Rewards ---------- */

add_action('admin_menu', function () { add_submenu_page('woocommerce', 'Zythex Rewards', 'Zythex Rewards', 'manage_woocommerce', 'zx-rewards', 'zx_rw_admin_page'); });

add_action('admin_post_zx_rw_settings', function () {
    if (!current_user_can('manage_woocommerce')) wp_die('Not allowed');
    check_admin_referer('zx_rw_settings');
    $o = zx_rw(); $p = wp_unslash($_POST);
    foreach (array('visible', 'earn') as $k) $o[$k] = empty($p[$k]) ? 0 : 1;
    $o['redeem'] = (!empty($p['redeem']) && zx_rw_redeem_ready()) ? 1 : 0;
    foreach (array('verify_bonus' => array(0, 100000), 'profile_bonus' => array(0, 100000), 'per_dollar' => array(0, 1000), 'pts_per_usd' => array(1, 100000), 'step' => array(1, 100000)) as $k => $lim)
        if (isset($p[$k])) $o[$k] = max($lim[0], min($lim[1], (int) $p[$k]));
    if ($o['earn'] && !$o['started']) $o['started'] = current_time('mysql', true);
    update_option('zx_rewards', $o, false);
    wp_safe_redirect(admin_url('admin.php?page=zx-rewards&saved=1')); exit;
});

add_action('admin_post_zx_rw_adjust', function () {
    if (!current_user_can('manage_woocommerce')) wp_die('Not allowed');
    check_admin_referer('zx_rw_adjust');
    $p = wp_unslash($_POST); $back = admin_url('admin.php?page=zx-rewards');
    $who = trim((string) $p['who']); $pts = (int) $p['points']; $note = trim(sanitize_text_field($p['note']));
    $u = is_numeric($who) ? get_userdata((int) $who) : get_user_by('email', $who);
    if (!$u || !$pts || $note === '') { wp_safe_redirect(add_query_arg('err', 'adj', $back)); exit; }
    if ($pts < 0 && zx_rw_balance($u->ID)['available'] + $pts < 0) { wp_safe_redirect(add_query_arg('err', 'neg', $back)); exit; }
    zx_rw_add($u->ID, $pts, 'adjust', 'adj:' . $u->ID . ':' . wp_generate_uuid4(), 'available', array('note' => $note, 'actor' => get_current_user_id()));
    wp_safe_redirect(add_query_arg(array('adj' => 1, 'q' => rawurlencode($u->user_email)), $back)); exit;
});

function zx_rw_admin_page() {
    global $wpdb;
    $o = zx_rw(); $t = zx_rw_t(); $ready = (int) get_option('zx_rw_db') >= ZX_RW_DB;
    $q = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
    $stats = $ready ? $wpdb->get_row("SELECT COUNT(DISTINCT user_id) members, COALESCE(SUM(CASE WHEN status IN ('available','reserved') THEN points END),0) avail, COALESCE(SUM(CASE WHEN status='pending' THEN points END),0) pend, COALESCE(SUM(CASE WHEN status='available' AND points>0 THEN points END),0) issued FROM $t") : null;
    $where = '1=1';
    if ($q !== '') $where = is_numeric($q) ? $wpdb->prepare('user_id=%d', (int) $q) : $wpdb->prepare('email LIKE %s', '%' . $wpdb->esc_like(strtolower($q)) . '%');
    $rows = $ready ? $wpdb->get_results("SELECT * FROM $t WHERE $where ORDER BY id DESC LIMIT 100") : array(); ?>
<div class="wrap">
 <h1>Zythex Rewards</h1>
 <?php if (!empty($_GET['saved'])) echo '<div class="notice notice-success"><p>Settings saved.</p></div>'; ?>
 <?php if (!empty($_GET['adj'])) echo '<div class="notice notice-success"><p>Adjustment added to the ledger.</p></div>'; ?>
 <?php if (!empty($_GET['err'])) echo '<div class="notice notice-error"><p>' . ($_GET['err'] === 'neg' ? 'That would take the balance below zero.' : 'Enter a customer email or user ID, a non-zero number of points, and a reason.') . '</p></div>'; ?>
 <?php if (!$ready) echo '<div class="notice notice-warning"><p>The points table isn&rsquo;t set up yet. Reload this page; if this stays, check the database user can create tables.</p></div>'; ?>

 <p>Points are kept in one ledger tied to each customer&rsquo;s account. Balances are always added up from it, and the same award can&rsquo;t be written twice. Accounts named <code>zxqa-&lt;digits&gt;@example.com</code> are test accounts: they always see and earn, so you can check the program before switching it on.</p>

 <?php if ($stats) : ?>
 <table class="widefat striped" style="max-width:720px;margin:16px 0"><tbody>
  <tr><th>Customers with points</th><td><?php echo (int) $stats->members; ?></td></tr>
  <tr><th>Points available (unspent)</th><td><?php echo esc_html(zx_rw_fmt($stats->avail)); ?> &nbsp;(<?php echo wp_kses_post(wc_price(zx_rw_usd($stats->avail))); ?> owed if all were used)</td></tr>
  <tr><th>Points pending</th><td><?php echo esc_html(zx_rw_fmt($stats->pend)); ?></td></tr>
  <tr><th>Points issued, all time</th><td><?php echo esc_html(zx_rw_fmt($stats->issued)); ?></td></tr>
 </tbody></table>
 <?php endif; ?>

 <h2>Settings</h2>
 <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
  <input type="hidden" name="action" value="zx_rw_settings"><?php wp_nonce_field('zx_rw_settings'); ?>
  <table class="form-table" role="presentation"><tbody>
   <tr><th>Show to customers</th><td><label><input type="checkbox" name="visible" value="1"<?php checked($o['visible']); ?>> Show Zythex Rewards and My Wallet in every customer&rsquo;s account</label></td></tr>
   <tr><th>Earning</th><td><label><input type="checkbox" name="earn" value="1"<?php checked($o['earn']); ?>> Award points</label>
    <p class="description"><?php echo $o['started'] ? 'First switched on ' . esc_html(get_date_from_gmt($o['started'], 'M j, Y g:i a')) . '. Only accounts made after then get the sign-up bonuses.' : 'Only accounts made after you first switch this on get the sign-up bonuses. Nothing is backfilled.'; ?></p></td></tr>
   <tr><th>Redeeming at checkout</th><td><label><input type="checkbox" name="redeem" value="1"<?php checked($o['redeem']); disabled(!zx_rw_redeem_ready()); ?>> Let customers use points at checkout</label>
    <?php if (!zx_rw_redeem_ready()) echo '<p class="description">Not built yet. This unlocks when the checkout part of Rewards is installed.</p>'; ?></td></tr>
   <tr><th><label for="zrw-v">Verified email bonus</label></th><td><input id="zrw-v" type="number" min="0" name="verify_bonus" value="<?php echo (int) $o['verify_bonus']; ?>" class="small-text"> points</td></tr>
   <tr><th><label for="zrw-p">Completed profile bonus</label></th><td><input id="zrw-p" type="number" min="0" name="profile_bonus" value="<?php echo (int) $o['profile_bonus']; ?>" class="small-text"> points <p class="description">First and last name plus a full shipping or billing address, on a verified account.</p></td></tr>
   <tr><th><label for="zrw-d">Points per $1 paid</label></th><td><input id="zrw-d" type="number" min="0" name="per_dollar" value="<?php echo (int) $o['per_dollar']; ?>" class="small-text"> <?php if (!zx_rw_orders_ready()) echo '<p class="description">Used once order points are installed (not built yet).</p>'; ?></td></tr>
   <tr><th><label for="zrw-u">Points worth $1</label></th><td><input id="zrw-u" type="number" min="1" name="pts_per_usd" value="<?php echo (int) $o['pts_per_usd']; ?>" class="small-text"></td></tr>
   <tr><th><label for="zrw-s">Redeem in steps of</label></th><td><input id="zrw-s" type="number" min="1" name="step" value="<?php echo (int) $o['step']; ?>" class="small-text"> points</td></tr>
  </tbody></table>
  <?php submit_button('Save settings'); ?>
 </form>

 <h2>Adjust a balance</h2>
 <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
  <input type="hidden" name="action" value="zx_rw_adjust"><?php wp_nonce_field('zx_rw_adjust'); ?>
  <input name="who" placeholder="Customer email or user ID" required style="min-width:240px">
  <input name="points" type="number" placeholder="Points, e.g. 100 or -100" required style="width:180px">
  <input name="note" placeholder="Reason (customer sees this)" required maxlength="200" style="min-width:260px">
  <?php submit_button('Add to ledger', 'secondary', 'submit', false); ?>
 </form>

 <h2>Ledger</h2>
 <form method="get"><input type="hidden" name="page" value="zx-rewards"><input name="q" value="<?php echo esc_attr($q); ?>" placeholder="Search email or user ID"> <?php submit_button('Search', 'secondary', '', false); ?></form>
 <table class="widefat striped" style="margin-top:10px"><thead><tr><th>Date (UTC)</th><th>Customer</th><th>Kind</th><th>Points</th><th>Status</th><th>Order</th><th>Note</th><th>By</th></tr></thead><tbody>
 <?php if (!$rows) echo '<tr><td colspan="8">No entries yet.</td></tr>';
 foreach ($rows as $r) : ?>
  <tr><td><?php echo esc_html($r->created); ?></td><td><a href="<?php echo esc_url(admin_url('admin.php?page=zx-rewards&q=' . rawurlencode($r->email))); ?>"><?php echo esc_html($r->email); ?></a> (#<?php echo (int) $r->user_id; ?>)</td><td><?php echo esc_html($r->kind); ?></td><td><?php echo esc_html((int) $r->points > 0 ? '+' . $r->points : $r->points); ?></td><td><?php echo esc_html($r->status); ?></td><td><?php $oo = $r->order_id ? wc_get_order((int) $r->order_id) : null; echo $oo ? '<a href="' . esc_url($oo->get_edit_order_url()) . '">#' . (int) $r->order_id . '</a>' : ($r->order_id ? '#' . (int) $r->order_id : ''); ?></td><td><?php echo esc_html($r->note); ?></td><td><?php echo $r->actor ? esc_html(get_the_author_meta('display_name', $r->actor)) : 'System'; ?></td></tr>
 <?php endforeach; ?>
 </tbody></table>
</div>
<?php }
