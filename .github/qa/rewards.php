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
