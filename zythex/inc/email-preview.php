<?php
if (!defined('ABSPATH')) exit;

/* ============================================================
   WooCommerce > Email Previews
   See every branded email and send test copies to yourself.
   Previews use clearly marked sample data; real emails always
   use the real customer, partner and order.
   ============================================================ */

add_action('admin_menu', function () {
    add_submenu_page('woocommerce', 'Email Previews', 'Email Previews', 'manage_woocommerce', 'zx-emails', 'zx_emails_page');
}, 60);

/** Sample partner for previews: your first real partner if there is one, otherwise a sample. */
function zx_em_sample_partner() {
    global $wpdb;
    $a = function_exists('zx_aff_t') ? $wpdb->get_row("SELECT * FROM " . zx_aff_t('affiliates') . " WHERE status='approved' ORDER BY id DESC LIMIT 1") : null;
    if ($a) return $a;
    return (object) array('id' => 0, 'user_id' => 0, 'name' => 'Sample Partner', 'email' => '', 'code' => 'SAMPLE10', 'status' => 'approved');
}

/** Every previewable email: key => array(label, callable returning array(subject, html)). */
function zx_em_previews() {
    $list = array();
    $list['partner'] = array('Partner approval', function () { $w = zx_em_partner_welcome(zx_em_sample_partner()); $w['o']['title'] = isset($w['o']['title']) ? $w['o']['title'] : $w['subject']; $m = zx_email_build($w['o']); return array($w['subject'], $m['html']); });
    $list['verify'] = array('Email verification code', function () {
        $m = zx_email_build(array('eyebrow' => 'Account', 'icon' => 'mail', 'title' => 'Verify your email', 'intro' => 'Hi Sample, enter this code to verify your email and finish creating your Zythex Labs account.',
            'reason' => 'You’re receiving this because someone created a Zythex Labs account with this email. If it wasn’t you, you can ignore it.',
            'sections' => array(array('type' => 'bigcode', 'code' => '482915'), array('type' => 'text', 'html' => zx_em_p('This code expires in 15 minutes. Never share it with anyone, including Zythex Labs staff.', 'center', 14, zx_em_c('muted'))))));
        return array('Your Zythex Labs code: 482915', $m['html']); });
    $list['commission'] = array('Referral earned', function () {
        $m = zx_email_build(array('eyebrow' => 'Partner Program', 'icon' => 'cash', 'partner' => true, 'title' => 'You earned $21.60', 'intro' => 'Nice work. Order #1042 came through your code or link.',
            'reason' => 'You’re receiving this because you’re a Zythex Labs partner.',
            'sections' => array(array('type' => 'cards', 'items' => array(array('Order total', '$107.99', 'after discounts, before shipping'), array('Your commission', '$21.60', '20% of the order'))),
                array('type' => 'text', 'html' => zx_em_p('It confirms in ' . (int) zx_aff_cfg('confirm_days') . ' days as long as the order isn’t refunded, then it’s added to your monthly payout.', 'center', 14, zx_em_c('muted'))),
                array('type' => 'button', 'label' => 'View Partner Dashboard', 'url' => zx_url('partner-dash')))));
        return array('New referral: you earned $21.60', $m['html']); });
    $list['welcome'] = array('20% welcome code', function () {
        $m = zx_email_build(array('eyebrow' => 'Welcome offer', 'icon' => 'check', 'title' => 'Your 20% code is ready', 'intro' => 'Thanks for signing up. Use this code for 20% off your first order.',
            'reason' => 'You’re receiving this because you asked for a welcome code at Zythex Labs. To unsubscribe, reply with the word UNSUBSCRIBE.',
            'sections' => array(array('type' => 'code', 'label' => 'Your code', 'code' => 'ZX-SAMPLE', 'hint' => 'Single use, valid for 30 days. Cannot be combined with other offers.'), array('type' => 'button', 'label' => 'Shop the Catalog', 'url' => zx_url('shop')))));
        return array('Your Zythex Labs 20% code', $m['html']); });
    $list['admin'] = array('Admin: new partner', function () {
        $m = zx_email_build(array('eyebrow' => 'Admin alert', 'icon' => 'user', 'title' => 'New partner joined', 'intro' => 'Sample Partner just joined the partner program and their code is live.', 'reason' => 'Admin notification from your Zythex Labs website.',
            'sections' => array(array('type' => 'rows', 'items' => array(array('Name', 'Sample Partner'), array('Email', 'partner@example.com'), array('Platform', 'TikTok'), array('Handle or link', '@samplelabs'), array('Code', 'SAMPLE10'))), array('type' => 'button', 'label' => 'Manage Partners', 'url' => admin_url('admin.php?page=zx-partners')))));
        return array('New Zythex partner: Sample Partner', $m['html']); });
    $list['core'] = array('WordPress account notice (e.g. email change)', function () {
        $a = apply_filters('wp_mail', array('to' => 'x@example.com', 'subject' => '[' . wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES) . '] Email Change Request', 'headers' => '', 'attachments' => array(),
            'message' => "Howdy Sample,\n\nYou recently requested to have the email address on your account changed.\n\nIf this is correct, please click on the following link to change it:\n" . admin_url('profile.php?newuseremail=sample') . "\n\nYou can safely ignore and delete this email if you do not want to take this action.\n\nRegards,\nAll at Zythex Labs"));
        $GLOBALS['zx_em_alt'] = null;
        return array('Email Change Request', $a['message']); });
    /* WooCommerce emails, rendered with WooCommerce's own code */
    if (function_exists('WC')) {
        $wc = function ($class, $setup) { return function () use ($class, $setup) {
            $mails = WC()->mailer()->get_emails(); if (empty($mails[$class])) return array('Not available', '<p>This email is not available.</p>');
            $e = $mails[$class]; $setup($e);
            return array($e->get_subject(), zx_em_wc_finish($e->style_inline($e->get_content_html()))); }; };
        $user = wp_get_current_user();
        $list['wc_reset'] = array('WooCommerce: reset password', $wc('WC_Email_Customer_Reset_Password', function ($e) use ($user) { $e->object = $user; $e->user_id = $user->ID; $e->user_login = $user->user_login; $e->reset_key = 'sample-preview-key'; $e->recipient = $user->user_email; }));
        $list['wc_new'] = array('WooCommerce: new account', $wc('WC_Email_Customer_New_Account', function ($e) use ($user) { $e->object = $user; $e->user_login = $user->user_login; $e->user_email = $user->user_email; $e->user_pass = ''; $e->password_generated = false; $e->set_password_url = ''; }));
        $orders = wc_get_orders(array('limit' => 1, 'orderby' => 'date', 'order' => 'DESC', 'type' => 'shop_order'));
        if ($orders) {
            $o = $orders[0];
            foreach (array('WC_Email_Customer_Processing_Order' => 'order received (processing)', 'WC_Email_Customer_Completed_Order' => 'order shipped (completed)', 'WC_Email_New_Order' => 'admin new order') as $cls => $lab)
                $list['wc_' . strtolower($cls)] = array('WooCommerce: ' . $lab . ' (uses order #' . $o->get_order_number() . ')', $wc($cls, function ($e) use ($o) { $e->object = $o; $e->recipient = $o->get_billing_email(); $set = function () use ($o) { $this->placeholders['{order_date}'] = wc_format_datetime($o->get_date_created()); $this->placeholders['{order_number}'] = $o->get_order_number(); }; \Closure::bind($set, $e, get_class($e))(); }));
        }
    }
    return $list;
}

/* Raw preview for the iframe */
add_action('admin_post_zx_em_preview', function () {
    if (!current_user_can('manage_woocommerce')) wp_die('Not allowed.');
    $k = isset($_GET['k']) ? sanitize_key($_GET['k']) : ''; $l = zx_em_previews();
    if (!isset($l[$k])) wp_die('Unknown email.');
    $r = call_user_func($l[$k][1]);
    header('Content-Type: text/html; charset=utf-8'); echo $r[1]; exit;
});

/* Send test copies */
add_action('admin_post_zx_em_send', function () {
    if (!current_user_can('manage_woocommerce') || !wp_verify_nonce(isset($_POST['_wpnonce']) ? $_POST['_wpnonce'] : '', 'zx_em_send')) wp_die('Not allowed.');
    $to = wp_get_current_user()->user_email; $l = zx_em_previews(); $n = 0;
    $keys = !empty($_POST['k']) && isset($l[sanitize_key($_POST['k'])]) ? array(sanitize_key($_POST['k'])) : array_keys($l);
    foreach ($keys as $k) {
        $r = call_user_func($l[$k][1]);
        $GLOBALS['zx_em_alt'] = zx_em_h2t($r[1]);
        if (wp_mail($to, '[Test] ' . $r[0], $r[1], array('Content-Type: text/html; charset=UTF-8', 'X-ZX-Branded: 1'))) $n++;
        $GLOBALS['zx_em_alt'] = null;
    }
    wp_safe_redirect(add_query_arg(array('page' => 'zx-emails', 'sent' => $n), admin_url('admin.php'))); exit;
});

function zx_emails_page() {
    $l = zx_em_previews(); $cur = isset($_GET['k']) && isset($l[sanitize_key($_GET['k'])]) ? sanitize_key($_GET['k']) : key($l);
    echo '<div class="wrap"><h1>Email Previews</h1><p>Every email your site sends uses this Zythex Labs layout. Previews use sample data; real emails use the real customer, partner and order.</p>';
    if (isset($_GET['sent'])) echo '<div class="notice notice-success"><p>Sent ' . (int) $_GET['sent'] . ' test email(s) to ' . esc_html(wp_get_current_user()->user_email) . '. Check your inbox (and spam).</p></div>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:12px 0;display:flex;gap:8px;flex-wrap:wrap"><input type="hidden" name="action" value="zx_em_send">' . wp_nonce_field('zx_em_send', '_wpnonce', true, false)
        . '<button class="button button-primary" name="k" value="">Send all to me</button><button class="button" name="k" value="' . esc_attr($cur) . '">Send this one to me</button></form>';
    echo '<p style="display:flex;gap:6px;flex-wrap:wrap">';
    foreach ($l as $k => $v) echo '<a class="button' . ($k === $cur ? ' button-primary' : '') . '" href="' . esc_url(add_query_arg(array('page' => 'zx-emails', 'k' => $k), admin_url('admin.php'))) . '">' . esc_html($v[0]) . '</a>';
    echo '</p><iframe src="' . esc_url(add_query_arg(array('action' => 'zx_em_preview', 'k' => $cur), admin_url('admin-post.php'))) . '" style="width:100%;max-width:680px;height:1400px;border:1px solid #DBDAD9;background:#0B0B0B"></iframe></div>';
}
