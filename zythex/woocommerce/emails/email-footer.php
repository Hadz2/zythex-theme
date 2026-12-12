<?php
/**
 * Zythex Labs branded email footer (all WooCommerce emails).
 * Overrides woocommerce/templates/emails/email-footer.php
 *
 * @version 7.4.0
 */
if (!defined('ABSPATH')) exit;
$zx_e = (isset($email) && is_object($email)) ? $email : (isset($GLOBALS['zx_cur_email']) ? $GLOBALS['zx_cur_email'] : null);
$zx_id = ($zx_e && !empty($zx_e->id)) ? $zx_e->id : '';
$zx_admin = in_array($zx_id, array('new_order', 'cancelled_order', 'failed_order'), true);
echo zx_em_gb_close();
?>
</div>
<?php
echo zx_email_close(array('reason' => $zx_admin ? 'Admin notification from your Zythex Labs store.' : 'You’re receiving this because you have an account or placed an order at Zythex Labs.'));
