<?php
/**
 * Customer Reset Password email (Zythex Labs branded).
 * Overrides woocommerce/templates/emails/customer-reset-password.php
 *
 * @version 9.3.0
 */
if (!defined('ABSPATH')) exit;
$zx_reset = add_query_arg(array('key' => $reset_key, 'id' => $user_id, 'login' => rawurlencode($user_login)), wc_get_endpoint_url('lost-password', '', wc_get_page_permalink('myaccount')));
$zx_u = get_user_by('id', $user_id);
$zx_name = ($zx_u && $zx_u->first_name) ? $zx_u->first_name : $user_login;
do_action('woocommerce_email_header', $email_heading, $email); ?>
<p style="text-align:center;">Hi <?php echo esc_html($zx_name); ?>, someone asked to reset the password for your Zythex Labs account. If that was you, tap the button below to choose a new one.</p>
<?php echo zx_em_button('Reset My Password', $zx_reset); ?>
<?php echo zx_em_spacer(8); ?>
<p style="text-align:center;font-size:13px;line-height:20px;color:#B1ADA8;">Account: <?php echo esc_html($zx_u ? $zx_u->user_email : $user_login); ?><br>If you didn&rsquo;t ask for this, ignore this email and your password stays the same.</p>
<p style="text-align:center;font-size:12px;line-height:18px;color:#858079;">Button not working? Paste this link into your browser:<br><a href="<?php echo esc_url($zx_reset); ?>" style="color:#DBCEBD;word-break:break-all;"><?php echo esc_html($zx_reset); ?></a></p>
<?php
if ($additional_content) echo '<div style="text-align:center;">' . wp_kses_post(wpautop(wptexturize($additional_content))) . '</div>';
do_action('woocommerce_email_footer', $email);
