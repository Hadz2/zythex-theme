<?php
/**
 * Zythex Labs branded email header (all WooCommerce emails).
 * Overrides woocommerce/templates/emails/email-header.php
 *
 * @version 7.4.0
 */
if (!defined('ABSPATH')) exit;
$zx_e = (isset($email) && is_object($email)) ? $email : (isset($GLOBALS['zx_cur_email']) ? $GLOBALS['zx_cur_email'] : null);
$zx_id = ($zx_e && !empty($zx_e->id)) ? $zx_e->id : '';
$zx_map = array(
    'customer_new_account' => array('Account', 'user'), 'customer_new_account_blocks' => array('Account', 'user'),
    'customer_reset_password' => array('Account', 'key'),
    'customer_processing_order' => array('Your order', 'box'), 'customer_on_hold_order' => array('Your order', 'box'),
    'customer_completed_order' => array('Your order', 'box'), 'customer_invoice' => array('Your order', 'box'),
    'customer_note' => array('Your order', 'mail'), 'customer_refunded_order' => array('Refund', 'cash'),
    'customer_partially_refunded_order' => array('Refund', 'cash'), 'customer_cancelled_order' => array('Your order', 'box'),
    'customer_failed_order' => array('Your order', 'box'),
    'new_order' => array('Admin alert', 'box'), 'cancelled_order' => array('Admin alert', 'box'), 'failed_order' => array('Admin alert', 'box'),
);
$zx_m = isset($zx_map[$zx_id]) ? $zx_map[$zx_id] : array('Zythex Labs', '');
echo zx_email_open(array('eyebrow' => $zx_m[0], 'icon' => $zx_m[1], 'title' => isset($email_heading) ? wp_strip_all_tags($email_heading) : ''));
?>
<div class="zx-wc zx-tb" style="text-align:left;">
<?php echo zx_em_gb_open(); ?>
