<?php
/**
 * Zelle payment method.
 * WooCommerce → Settings → Payments → Zelle. Orders come in "On hold" until you see the money and
 * mark them Processing. Zelle has no website connection, so every payment is confirmed by hand.
 */
if (!defined('ABSPATH')) exit;

add_action('after_setup_theme', function () {
    if (!class_exists('WC_Payment_Gateway') || class_exists('ZX_Gateway_Zelle')) return;

    class ZX_Gateway_Zelle extends WC_Payment_Gateway {
        public function __construct() {
            $this->id = 'zx_zelle';
            $this->method_title = 'Zelle';
            $this->method_description = 'Customers place the order, then send the total with Zelle. Orders wait as "On hold" until you confirm the money arrived and mark them Processing.';
            $this->has_fields = false;
            $this->supports = array('products');
            $this->init_form_fields();
            $this->init_settings();
            $this->title = $this->get_option('title', 'Zelle');
            $this->description = '';
            $this->enabled = $this->get_option('enabled', 'no');
            add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
        }

        public function init_form_fields() {
            $this->form_fields = array(
                'enabled' => array('title' => 'Enable', 'type' => 'checkbox', 'label' => 'Offer Zelle at checkout', 'default' => 'no'),
                'title' => array('title' => 'Name at checkout', 'type' => 'text', 'default' => 'Zelle'),
                'recipient_name' => array('title' => 'Recipient name', 'type' => 'text', 'default' => 'Zythex Labs LLC',
                    'description' => 'The name customers will see in their bank app when they send the payment.'),
                'recipient' => array('title' => 'Zelle email or phone', 'type' => 'text', 'default' => '',
                    'description' => 'The email or US phone number your Zelle is registered to. Use your business account.'),
                'logo' => array('title' => 'Zelle logo image URL', 'type' => 'text', 'default' => '',
                    'description' => 'Optional. Upload the official Zelle logo to Media → Add New and paste its URL here. Without it, the word "Zelle" is shown.'),
                'qr' => array('title' => 'Zelle QR code image URL', 'type' => 'text', 'default' => '',
                    'description' => 'Optional. Save your Zelle QR code from your bank app, upload it to Media, and paste its URL here.'),
                'note' => array('title' => 'Extra note', 'type' => 'textarea', 'default' => 'Orders ship within 24 hours of payment confirmation. Orders not paid within 48 hours may be cancelled.'),
            );
        }

        public function is_available() {
            return parent::is_available() && trim((string) $this->get_option('recipient')) !== '';
        }

        public function get_icon() {
            $logo = trim((string) $this->get_option('logo'));
            $icon = $logo ? '<img class="zxz-logo" src="' . esc_url($logo) . '" alt="Zelle">' : '<span class="zxz-word">Zelle</span>';
            return apply_filters('woocommerce_gateway_icon', $icon, $this->id);
        }

        public function payment_fields() {
            echo '<div class="zxz-co">'
                . '<p>Place your order, then send the total with Zelle from your bank app. We show you exactly where to send it.</p>'
                . '<ol><li><b>Place order</b><span>Get your order number</span></li><li><b>Send with Zelle</b><span>Order number in the memo</span></li><li><b>We confirm &amp; ship</b><span>Within 24 hours of payment</span></li></ol>'
                . '</div>';
        }

        public function process_payment($order_id) {
            $order = wc_get_order($order_id);
            $order->update_status('on-hold', 'Waiting for Zelle payment.');
            wc_reduce_stock_levels($order_id);
            WC()->cart->empty_cart();
            return array('result' => 'success', 'redirect' => $this->get_return_url($order));
        }
    }

    add_filter('woocommerce_payment_gateways', function ($g) { $g[] = 'ZX_Gateway_Zelle'; return $g; });
}, 20);

function zx_zelle_opts() { return get_option('woocommerce_zx_zelle_settings', array()); }
function zx_zelle_pending($order) {
    return $order && $order->get_payment_method() === 'zx_zelle' && $order->has_status(array('on-hold', 'pending'));
}

/** Payment panel on the thank-you page and the customer's order page. */
function zx_zelle_panel($order_id) {
    $order = wc_get_order($order_id);
    if (!zx_zelle_pending($order)) return;
    $o = zx_zelle_opts();
    $to = isset($o['recipient']) ? $o['recipient'] : '';
    $name = !empty($o['recipient_name']) ? $o['recipient_name'] : get_bloginfo('name');
    $memo = 'Order ' . $order->get_order_number();
    $amount = html_entity_decode(wp_strip_all_tags(wc_price($order->get_total(), array('currency' => $order->get_currency()))));
    $logo = !empty($o['logo']) ? '<img class="zxz-logo" src="' . esc_url($o['logo']) . '" alt="Zelle">' : '<span class="zxz-word">Zelle</span>';
    $copy = function ($label, $val, $big = false) {
        return '<div class="zxz-row' . ($big ? ' zxz-big' : '') . '"><small>' . esc_html($label) . '</small><div><b>' . esc_html($val) . '</b>'
            . '<button type="button" class="zxz-cp" data-zxz="' . esc_attr($val) . '" aria-label="Copy ' . esc_attr(strtolower($label)) . '">Copy</button></div></div>';
    };
    echo '<section class="zxz" aria-labelledby="zxz-h">'
        . '<div class="zxz-top">' . $logo . '<span class="zxz-pill">Payment pending</span></div>'
        . '<h2 id="zxz-h">Send ' . esc_html($amount) . ' with Zelle</h2>'
        . '<p class="zxz-sub">Open your bank app, choose Zelle, and send the exact amount below. Your order is saved and ships once the payment arrives.</p>'
        . '<div class="zxz-grid"><div class="zxz-fields">'
        . $copy('Amount', $amount, true)
        . $copy('Send to', $to)
        . '<div class="zxz-row"><small>Recipient name</small><div><b>' . esc_html($name) . '</b></div></div>'
        . $copy('Memo', $memo)
        . '</div>';
    if (!empty($o['qr'])) echo '<div class="zxz-qr"><img src="' . esc_url($o['qr']) . '" alt="Zelle QR code for ' . esc_attr($name) . '"><small>Scan in your bank app</small></div>';
    echo '</div>'
        . '<ol class="zxz-steps"><li>Send the <b>exact amount</b> so we can match it fast.</li><li>Put <b>' . esc_html($memo) . '</b> in the memo.</li><li>We confirm the payment and email you when your order ships.</li></ol>'
        . (!empty($o['note']) ? '<p class="zxz-note">' . esc_html($o['note']) . '</p>' : '')
        . '<p class="zxz-safe">We will never ask you to send a payment anywhere except the details shown here.</p>'
        . '</section>'
        . '<script>document.querySelectorAll(".zxz-cp").forEach(function(b){b.addEventListener("click",function(){var v=b.getAttribute("data-zxz");(navigator.clipboard?navigator.clipboard.writeText(v):Promise.reject()).then(function(){b.textContent="Copied";setTimeout(function(){b.textContent="Copy"},1600)}).catch(function(){window.prompt("Copy:",v)})})})</script>';
}
add_action('woocommerce_thankyou_zx_zelle', 'zx_zelle_panel', 5);
add_action('woocommerce_view_order', function ($id) { zx_zelle_panel($id); }, 5);

/** Same details in the customer's "order on hold" email. */
add_action('woocommerce_email_before_order_table', function ($order, $sent_to_admin, $plain_text) {
    if ($sent_to_admin || !zx_zelle_pending($order)) return;
    $o = zx_zelle_opts();
    $to = isset($o['recipient']) ? $o['recipient'] : '';
    $name = !empty($o['recipient_name']) ? $o['recipient_name'] : get_bloginfo('name');
    $memo = 'Order ' . $order->get_order_number();
    $amount = html_entity_decode(wp_strip_all_tags(wc_price($order->get_total(), array('currency' => $order->get_currency()))));
    if ($plain_text) {
        echo "\nPAY WITH ZELLE\nAmount: $amount\nSend to: $to\nRecipient name: $name\nMemo: $memo\nYour order ships once the payment arrives.\n\n";
        return;
    }
    $row = function ($l, $v) {
        return '<tr><td style="padding:11px 16px;color:#4F5652;font-size:14px;border-bottom:1px solid rgba(17,24,20,0.09);">' . esc_html($l) . '</td>'
            . '<td style="padding:11px 16px;color:#111312;font-size:15px;font-weight:600;text-align:right;border-bottom:1px solid rgba(17,24,20,0.09);word-break:break-all;">' . esc_html($v) . '</td></tr>';
    };
    echo '<h2 style="margin:0 0 6px;">Pay with Zelle</h2>'
        . '<p style="margin:0 0 14px;">Open your bank app, choose Zelle and send the exact amount. Your order ships once the payment arrives.</p>'
        . '<table class="td" cellspacing="0" cellpadding="0" style="width:100%;border:1px solid rgba(17,24,20,0.09);border-radius:12px;margin:0 0 22px;border-collapse:separate;">'
        . $row('Amount', $amount) . $row('Send to', $to) . $row('Recipient name', $name)
        . '<tr><td style="padding:11px 16px;color:#4F5652;font-size:14px;">Memo</td><td style="padding:11px 16px;color:#111312;font-size:15px;font-weight:600;text-align:right;">' . esc_html($memo) . '</td></tr>'
        . '</table>';
}, 5, 3);

/** Admin: a reminder on Zelle orders that are waiting. */
add_action('woocommerce_admin_order_data_after_billing_address', function ($order) {
    if (!zx_zelle_pending($order)) return;
    echo '<p style="padding:10px 12px;background:#E7F0FC;border-left:4px solid #17428F;margin-top:12px"><strong>Zelle payment:</strong> check your bank for '
        . esc_html(wp_strip_all_tags(wc_price($order->get_total()))) . ' with memo "Order ' . esc_html($order->get_order_number())
        . '". When it has arrived, change the status to <strong>Processing</strong>.</p>';
});
