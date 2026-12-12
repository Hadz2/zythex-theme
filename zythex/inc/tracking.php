<?php
/**
 * Built-in order tracking.
 *
 * - Picks up the tracking number Pirate Ship writes into the order note (or one typed in the order screen).
 * - Shows a live USPS timeline on the Order Status page, in My Account and via a link in the shipped email,
 *   so customers never leave the site.
 * - Live events come from the free USPS Tracking API (WooCommerce > USPS Tracking). Without keys it still
 *   shows the progress bar and the tracking number.
 */
defined('ABSPATH') || exit;

/* ---------- tracking number on the order ---------- */

/** Finds a USPS (or UPS) tracking number in a piece of text. Returns array(number, carrier) or null. */
function zx_trk_parse($text) {
    $t = preg_replace('/(\d)\s+(?=\d)/', '$1', wp_strip_all_tags((string) $text)); // "9400 1000 ..." -> "94001000..."
    if (preg_match('/\b(9[1-5]\d{18,24})\b/', $t, $m)) return array($m[1], 'USPS');
    if (preg_match('/\b([A-Z]{2}\d{9}US)\b/', $t, $m)) return array($m[1], 'USPS');
    if (preg_match('/\b(1Z[0-9A-Z]{16})\b/', $t, $m)) return array($m[1], 'UPS');
    return null;
}

/** The order's tracking number, filled in from its notes the first time it is needed. */
function zx_trk_get($order) {
    if (!$order instanceof WC_Order) return null;
    $n = $order->get_meta('_zx_tracking');
    if ($n) return array('number' => $n, 'carrier' => $order->get_meta('_zx_carrier') ?: 'USPS');
    if (!in_array($order->get_status(), array('processing', 'completed'), true)) return null;
    foreach (wc_get_order_notes(array('order_id' => $order->get_id())) as $note) {
        if ($p = zx_trk_parse($note->content)) { zx_trk_set($order, $p[0], $p[1], false); return array('number' => $p[0], 'carrier' => $p[1]); }
    }
    return null;
}

function zx_trk_set($order, $number, $carrier = 'USPS', $notify = true) {
    $number = strtoupper(preg_replace('/\s+/', '', $number));
    if ($number === '' || $number === $order->get_meta('_zx_tracking')) return;
    $order->update_meta_data('_zx_tracking', $number);
    $order->update_meta_data('_zx_carrier', $carrier);
    $order->save();
    // The completed email may already have gone out without the number (Pirate Ship can complete first): send it again once.
    if ($notify && $order->has_status('completed') && !$order->get_meta('_zx_trk_mailed')) {
        $mails = WC()->mailer()->get_emails();
        if (isset($mails['WC_Email_Customer_Completed_Order'])) $mails['WC_Email_Customer_Completed_Order']->trigger($order->get_id(), $order);
    }
}

/* Pirate Ship adds a note with the carrier, number and link when you buy the label. */
add_action('woocommerce_order_note_added', function ($note_id, $order) {
    $c = get_comment($note_id);
    if (!$c || !$order instanceof WC_Order || $order->get_meta('_zx_tracking')) return;
    if ($p = zx_trk_parse($c->comment_content)) zx_trk_set($order, $p[0], $p[1]);
}, 10, 2);

/* Order screen: a small box to see or type the tracking number. */
add_action('add_meta_boxes', function () {
    $screens = array('shop_order');
    if (function_exists('wc_get_page_screen_id')) $screens[] = wc_get_page_screen_id('shop-order');
    foreach (array_unique($screens) as $s) {
        add_meta_box('zx-trk', 'Tracking', function ($post_or_order) {
            $o = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order($post_or_order->ID);
            $t = zx_trk_get($o);
            echo '<p style="margin:0 0 6px;color:#9BA29E">Filled in automatically when you buy the label in Pirate Ship.</p>'
                . '<input type="text" name="zx_tracking" value="' . esc_attr($t ? $t['number'] : '') . '" placeholder="USPS tracking number" style="width:100%;font-family:monospace">';
            if ($t) echo '<p style="margin:8px 0 0"><a href="' . esc_url(zx_trk_link($o)) . '" target="_blank">Open the customer tracking page</a></p>';
        }, $s, 'side', 'high');
    }
});
add_action('woocommerce_process_shop_order_meta', function ($id) {
    if (!isset($_POST['zx_tracking'])) return;
    $o = wc_get_order($id); $n = sanitize_text_field(wp_unslash($_POST['zx_tracking']));
    if (!$o) return;
    if ($n === '') { $o->delete_meta_data('_zx_tracking'); $o->save(); return; }
    $p = zx_trk_parse($n);
    zx_trk_set($o, $p ? $p[0] : $n, $p ? $p[1] : 'USPS');
}, 50);

/** Private link that opens this order's tracking without typing anything. */
function zx_trk_link($order) {
    return add_query_arg(array('order' => $order->get_id(), 'key' => $order->get_order_key()), zx_url('track'));
}

/* ---------- USPS API ---------- */

add_action('admin_menu', function () {
    add_submenu_page('woocommerce', 'USPS Tracking', 'USPS Tracking', 'manage_woocommerce', 'zx-usps', function () {
        if (isset($_POST['zx_usps_nonce']) && wp_verify_nonce($_POST['zx_usps_nonce'], 'zx_usps')) {
            update_option('zx_usps_id', sanitize_text_field(wp_unslash($_POST['zx_usps_id'] ?? '')));
            if (!empty($_POST['zx_usps_secret'])) update_option('zx_usps_secret', sanitize_text_field(wp_unslash($_POST['zx_usps_secret'])));
            delete_transient('zx_usps_tok');
            $ok = zx_usps_token();
            echo '<div class="notice ' . ($ok ? 'notice-success' : 'notice-error') . '"><p>' . ($ok ? 'Saved. Connected to USPS.' : 'Saved, but USPS did not accept these keys. Check the Consumer Key and Secret.') . '</p></div>';
        }
        $has = (bool) get_option('zx_usps_secret');
        echo '<div class="wrap"><h1>USPS Tracking</h1><p style="max-width:640px">Live tracking on your site uses the free USPS API. Create a USPS business account, sign in at <a href="https://developers.usps.com" target="_blank">developers.usps.com</a>, choose <b>Apps &rarr; Add App</b>, and paste the <b>Consumer Key</b> and <b>Consumer Secret</b> here.</p>'
            . '<form method="post">' . wp_nonce_field('zx_usps', 'zx_usps_nonce', true, false)
            . '<table class="form-table"><tr><th>Consumer Key</th><td><input class="regular-text" name="zx_usps_id" value="' . esc_attr(get_option('zx_usps_id')) . '"></td></tr>'
            . '<tr><th>Consumer Secret</th><td><input class="regular-text" type="password" name="zx_usps_secret" placeholder="' . ($has ? 'Saved (leave blank to keep)' : '') . '"></td></tr></table>'
            . '<p><button class="button button-primary">Save and test</button></p></form>'
            . '<p>Status: <b>' . ($has && zx_usps_token() ? 'Connected' : 'Not connected') . '</b>. Without keys, customers still see their tracking number and order progress.</p></div>';
    });
});

function zx_usps_token() {
    $id = get_option('zx_usps_id'); $sec = get_option('zx_usps_secret');
    if (!$id || !$sec) return '';
    $tok = get_transient('zx_usps_tok');
    if ($tok) return $tok;
    $r = wp_remote_post('https://apis.usps.com/oauth2/v3/token', array('timeout' => 12, 'headers' => array('Content-Type' => 'application/json'),
        'body' => wp_json_encode(array('client_id' => $id, 'client_secret' => $sec, 'grant_type' => 'client_credentials'))));
    $b = json_decode(wp_remote_retrieve_body($r), true);
    if (empty($b['access_token'])) return '';
    set_transient('zx_usps_tok', $b['access_token'], max(60, (int) ($b['expires_in'] ?? 3600) - 120));
    return $b['access_token'];
}

/** Live status for a tracking number, cached. Returns array(category, summary, eta, delivered, events[]) or null. */
function zx_usps_track($num, $zip = '', $shipped = '') {
    $ck = 'zx_trk_' . md5($num);
    $c = get_transient($ck);
    if (is_array($c)) return $c;
    $tok = zx_usps_token();
    if (!$tok) return null;
    $h = array('Authorization' => 'Bearer ' . $tok, 'Accept' => 'application/json');
    $r = wp_remote_get('https://apis.usps.com/tracking/v3/tracking/' . rawurlencode($num) . '?expand=DETAIL', array('timeout' => 12, 'headers' => $h));
    $b = json_decode(wp_remote_retrieve_body($r), true);
    if (wp_remote_retrieve_response_code($r) !== 200 && $zip) { // newer USPS accounts use Tracking 3.2, which also wants the ZIP and ship date
        $r = wp_remote_post('https://apis.usps.com/tracking/v3r2/tracking', array('timeout' => 12, 'headers' => $h + array('Content-Type' => 'application/json'),
            'body' => wp_json_encode(array(array_filter(array('trackingNumber' => $num, 'destinationZIPCode' => substr($zip, 0, 5), 'mailingDate' => $shipped))))));
        $b = json_decode(wp_remote_retrieve_body($r), true);
        if (isset($b[0]) && is_array($b[0])) $b = $b[0];
    }
    if (wp_remote_retrieve_response_code($r) !== 200 || !is_array($b) || (empty($b['trackingEvents']) && empty($b['statusCategory']) && empty($b['status']))) {
        set_transient($ck, array(), 10 * MINUTE_IN_SECONDS); // not scanned yet or USPS busy: try again soon
        return null;
    }
    $ev = array();
    foreach ((array) ($b['trackingEvents'] ?? array()) as $e) {
        $loc = trim(implode(', ', array_filter(array(ucwords(strtolower($e['eventCity'] ?? '')), $e['eventState'] ?? ''))));
        $ev[] = array('t' => $e['eventTimestamp'] ?? '', 'e' => $e['eventType'] ?? '', 'loc' => $loc);
    }
    usort($ev, function ($a, $b) { return strcmp($b['t'], $a['t']); });
    $cat = $b['statusCategory'] ?? ($b['status'] ?? '');
    $eta = '';
    foreach ($b as $k => $v) if (is_string($v) && stripos($k, 'expectedDelivery') === 0) { $eta = $v; break; }
    $out = array('category' => $cat, 'summary' => $b['statusSummary'] ?? '', 'eta' => $eta,
        'delivered' => stripos($cat, 'delivered') !== false && stripos($cat, 'out for') === false, 'events' => $ev);
    set_transient($ck, $out, $out['delivered'] ? 12 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS);
    return $out;
}

/* ---------- the tracking card ---------- */

function zx_trk_time($t) {
    $ts = strtotime($t);
    return $ts ? wp_date('M j, g:i A', $ts, new DateTimeZone('UTC')) : '';
}

function zx_trk_card($order) {
    $t = zx_trk_get($order);
    $st = $order->get_status();
    $live = $t && $t['carrier'] === 'USPS' ? zx_usps_track($t['number'], $order->get_shipping_postcode() ?: $order->get_billing_postcode(),
        $order->get_date_completed() ? $order->get_date_completed()->date('Y-m-d') : '') : null;
    if ($live && $live['delivered'] && !$order->get_meta('_zx_delivered')) {
        $order->update_meta_data('_zx_delivered', 1); $order->save(); $order->add_order_note('USPS: delivered.');
    }
    // 0 ordered, 1 shipped, 2 out for delivery, 3 delivered
    $stage = -1;
    if (in_array($st, array('processing', 'completed'), true)) $stage = 0;
    if ($t || $st === 'completed') $stage = 1;
    if ($live && stripos($live['category'], 'out for') !== false) $stage = 2;
    if (($live && $live['delivered']) || $order->get_meta('_zx_delivered')) $stage = 3;
    $labels = array('Confirmed', 'Shipped', 'Out for delivery', 'Delivered');
    $pill = array('Processing', 'In transit', 'Out for delivery', 'Delivered');
    $head = array(-1 => 'Waiting for payment', 0 => 'Preparing your order', 1 => 'On the way', 2 => 'Out for delivery today', 3 => 'Delivered');
    if (in_array($st, array('cancelled', 'refunded', 'failed'), true)) $head[-1] = 'Order ' . wc_get_order_status_name($st);
    $usps = $t ? ($t['carrier'] === 'UPS' ? 'https://www.ups.com/track?tracknum=' : 'https://tools.usps.com/go/TrackConfirmAction?tLabels=') . rawurlencode($t['number']) : '';
    ob_start(); ?>
<div class="zxt">
 <div class="zxt-top">
  <span class="zxt-ico" aria-hidden="true"><?php echo function_exists('zx_aico') ? zx_aico($stage >= 1 ? 'arrow' : 'box', 26) : ''; ?></span>
  <div class="zxt-hd"><span class="zxt-k">Order #<?php echo esc_html($order->get_order_number()); ?></span><h2><?php echo esc_html($head[$stage]); ?></h2>
   <?php if ($live && $live['eta'] && $stage < 3) : ?><p class="zxt-eta">Expected <?php echo esc_html(wp_date('l, M j', strtotime($live['eta']))); ?></p>
   <?php elseif ($stage === 0) : ?><p class="zxt-eta">Ships within 24 hours of payment. Your tracking number appears here when the label is created.</p>
   <?php elseif ($stage === -1 && $st === 'on-hold') : ?><p class="zxt-eta">We start packing as soon as your payment arrives.</p><?php endif; ?>
  </div>
  <span class="zxt-pill s<?php echo (int) $stage; ?>"><?php echo esc_html($stage >= 0 ? $pill[$stage] : wc_get_order_status_name($st)); ?></span>
 </div>
 <ol class="zxt-steps" style="--p:<?php echo max(0, $stage) / 3; ?>">
  <?php foreach ($labels as $i => $l) : ?><li class="<?php echo $i < $stage ? 'done' : ($i === $stage ? 'now' : ''); ?>"><i></i><span><?php echo esc_html($l); ?></span></li><?php endforeach; ?>
 </ol>
 <?php if ($t) : ?>
 <div class="zxt-num"><div><span class="zxt-k"><?php echo esc_html($t['carrier']); ?> Priority Mail tracking</span><b><?php echo esc_html(ctype_digit($t['number']) ? trim(chunk_split($t['number'], 4, ' ')) : $t['number']); ?></b></div>
  <button type="button" class="zxt-copy" data-copy="<?php echo esc_attr($t['number']); ?>">Copy</button></div>
 <?php endif; ?>
 <?php if ($live && $live['events']) : ?>
 <ul class="zxt-tl">
  <?php foreach ($live['events'] as $k => $e) : ?><li class="<?php echo $k === 0 ? 'on' : ''; ?>"><b><?php echo esc_html($e['e']); ?></b><span><?php echo esc_html(trim(zx_trk_time($e['t']) . ($e['loc'] ? ' · ' . $e['loc'] : ''), ' ·')); ?></span></li><?php endforeach; ?>
 </ul>
 <?php elseif ($t) : ?>
 <p class="zxt-wait">Label created. Live updates show here after USPS scans the package, usually the same day it is dropped off.</p>
 <?php endif; ?>
 <?php if ($usps) : ?><p class="zxt-ext"><a href="<?php echo esc_url($usps); ?>" target="_blank" rel="noopener">View on <?php echo esc_html($t['carrier']); ?>.com</a></p><?php endif; ?>
</div>
<?php return ob_get_clean();
}

/* My Account > View order */
add_action('woocommerce_view_order', function ($id) { $o = wc_get_order($id); if ($o) echo zx_trk_card($o); }, 4);

/* Copy button */
add_action('wp_footer', function () { ?>
<script>document.addEventListener("click",function(e){var b=e.target.closest(".zxt-copy");if(!b)return;var v=b.getAttribute("data-copy");(navigator.clipboard?navigator.clipboard.writeText(v):Promise.reject()).then(function(){b.textContent="Copied";setTimeout(function(){b.textContent="Copy"},1600)},function(){})});</script>
<?php }, 30);

/* ---------- Order Status page lookup ---------- */

/** Order for the Order Status page: from the private link, or order number + checkout email. Returns WC_Order, an error string, or null. */
function zx_trk_lookup() {
    if (!empty($_GET['order']) && !empty($_GET['key'])) {
        $o = wc_get_order(absint($_GET['order']));
        return ($o && hash_equals($o->get_order_key(), (string) wp_unslash($_GET['key']))) ? $o : 'That tracking link is not valid. Enter your order number and email instead.';
    }
    if (empty($_POST['zx_trk_nonce'])) return null;
    if (!wp_verify_nonce($_POST['zx_trk_nonce'], 'zx_trk')) return 'Your session expired. Please try again.';
    if (function_exists('zx_sec_hit') && zx_sec_hit('trk|' . zx_sec_ip(), HOUR_IN_SECONDS) > 20) return 'Too many lookups. Please try again in an hour, or use the link in your shipping email.';
    $num = absint(preg_replace('/\D/', '', wp_unslash($_POST['zx_trk_order'] ?? '')));
    $mail = strtolower(trim(sanitize_email(wp_unslash($_POST['zx_trk_email'] ?? ''))));
    $o = $num ? wc_get_order($num) : null;
    if (!$o || $o instanceof WC_Order_Refund || strtolower($o->get_billing_email()) !== $mail) return 'We could not find an order with that number and email. Check your confirmation email and try again.';
    return $o;
}

/* ---------- shipped email ---------- */

add_action('woocommerce_email_before_order_table', function ($order, $sent_to_admin, $plain_text, $email = null) {
    if ($sent_to_admin || !$email || $email->id !== 'customer_completed_order') return;
    $t = zx_trk_get($order);
    if (!$t) return;
    $order->update_meta_data('_zx_trk_mailed', 1); $order->save();
    $link = zx_trk_link($order);
    if ($plain_text) { echo "\nYOUR ORDER HAS SHIPPED\n" . $t['carrier'] . " tracking: " . $t['number'] . "\nTrack it: " . $link . "\n\n"; return; }
    echo '<h2 style="margin:0 0 6px;">Your order is on the way</h2>'
        . '<p style="margin:0 0 14px;">It shipped with ' . esc_html($t['carrier']) . ' Priority Mail. Follow every scan on our site.</p>'
        . '<table class="td" cellspacing="0" cellpadding="0" style="width:100%;border:1px solid rgba(17,24,20,0.09);border-radius:12px;margin:0 0 10px;border-collapse:separate;">'
        . '<tr><td style="padding:12px 16px;color:#4F5652;font-size:14px;">Tracking number</td><td style="padding:12px 16px;color:#111312;font-size:15px;font-weight:600;text-align:right;word-break:break-all;font-family:Menlo,Consolas,monospace;">' . esc_html($t['number']) . '</td></tr></table>'
        . (function_exists('zx_em_button') ? zx_em_button('Track your order', $link) : '<p><a href="' . esc_url($link) . '">Track your order</a></p>')
        . '<div style="height:14px;line-height:14px;font-size:1px;">&nbsp;</div>';
}, 6, 4);
