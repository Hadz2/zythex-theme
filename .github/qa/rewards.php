<?php
// Run by qa-user.yml through `wp eval-file - <user id> <verify|rewards>`, for zxqa test accounts only.
list($uid, $act) = array((int) $args[0], $args[1]);
$u = get_userdata($uid);
if (!$u || !preg_match('/^zxqa-[0-9]+@example\.com$/', $u->user_email)) { echo "not a QA test account\n"; return; }
if ($act === 'verify') {
    delete_user_meta($uid, '_zx_verify_pending');
    update_user_meta($uid, '_zx_email_verified', current_time('mysql'));
    do_action('zx_email_verified', $uid); // what the real code form fires
    echo "verified\n";
}
if ($act === 'code') { echo 'QACODE=' . get_transient('zx_cl_qa_' . $uid) . "\n"; return; }
if ($act === 'guest' || $act === 'unguest') {
    foreach (wc_get_orders(array('customer_id' => 0, 'billing_email' => $u->user_email, 'limit' => -1)) as $o) { $o->delete(true); echo 'removed guest order ' . $o->get_id() . "\n"; }
    foreach (wc_get_orders(array('customer_id' => $uid, 'limit' => -1)) as $o) if ($o->get_created_via() === 'zxqa') { $o->delete(true); echo 'removed claimed test order ' . $o->get_id() . "\n"; }
    if ($act === 'guest') {
        add_filter('woocommerce_email_enabled_new_order', '__return_false'); add_filter('woocommerce_email_enabled_customer_on_hold_order', '__return_false');
        $o = wc_create_order(array('customer_id' => 0, 'created_via' => 'zxqa'));
        $o->set_billing_email($u->user_email); $o->set_billing_first_name('QA'); $o->set_status('on-hold', 'QA test guest order (no items, never shipped).'); $o->save();
        echo 'guest order ' . $o->get_id() . ' customer ' . $o->get_customer_id() . "\n";
    }
    return;
}
if (!function_exists('zx_rw_balance')) { echo "rewards not installed\n"; return; }
global $wpdb;
$show = function () use ($wpdb, $uid) {
    foreach ($wpdb->get_results($wpdb->prepare('SELECT id,kind,points,status,ref,note FROM ' . zx_rw_t() . ' WHERE user_id=%d ORDER BY id', $uid)) as $r) echo implode(' | ', (array) $r) . "\n";
    echo 'balance ' . json_encode(zx_rw_balance($uid)) . "\n";
};
echo "table " . zx_rw_t() . " db v" . get_option('zx_rw_db') . " settings " . json_encode(zx_rw()) . "\n";
$ids = get_users(array('role' => 'customer', 'fields' => 'ID', 'number' => 500));
$seen = 0; $real = 0;
foreach ($ids as $id) { if (zx_rw_is_tester($id)) continue; $real++; if (zx_rw_visible($id)) $seen++; }
echo "real customers who can see Rewards now: $seen of $real\n";
$show();
if ($act === 'rewards') {
    do_action('zx_email_verified', $uid);
    zx_rw_profile_check($uid);
    echo "-- bonus hooks fired again --\n";
    $show();
}
$g = wc_get_orders(array('customer_id' => 0, 'limit' => -1, 'return' => 'ids', 'type' => 'shop_order'));
foreach (wc_get_orders(array('customer_id' => $uid, 'limit' => -1)) as $o) echo 'order ' . $o->get_id() . ' ' . $o->get_status() . ' via ' . $o->get_created_via() . "\n";
echo 'guest orders on the site: ' . count($g) . "\n";
