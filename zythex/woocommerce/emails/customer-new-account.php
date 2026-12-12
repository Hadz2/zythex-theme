<?php
/**
 * Customer new account email (Zythex Labs branded).
 * Overrides woocommerce/templates/emails/customer-new-account.php
 *
 * @version 6.0.0
 */
defined('ABSPATH') || exit;
$zx_u = get_user_by('login', $user_login);
$zx_name = ($zx_u && $zx_u->first_name) ? $zx_u->first_name : $user_login;
do_action('woocommerce_email_header', $email_heading, $email); ?>
<p style="text-align:center;">Hi <?php echo esc_html($zx_name); ?>, your Zythex Labs account is ready. You can track orders, open the lab reports for your lots, and save your shipping details for faster checkout.</p>
<?php if ('yes' === get_option('woocommerce_registration_generate_password') && $password_generated && $set_password_url) : ?>
<?php echo zx_em_button('Set Your Password', $set_password_url); ?>
<?php else : ?>
<?php echo zx_em_button('Go to My Account', wc_get_page_permalink('myaccount')); ?>
<?php endif; ?>
<?php echo zx_em_spacer(8); ?>
<p style="text-align:center;font-size:13px;line-height:20px;color:#B1ADA8;">Signed up as <?php echo esc_html($zx_u ? $zx_u->user_email : $user_login); ?>. Interested in earning with us? <a href="<?php echo esc_url(zx_url('partner')); ?>" style="color:#DBCEBD;">See the partner program</a>.</p>
<?php
if ($additional_content) echo '<div style="text-align:center;">' . wp_kses_post(wpautop(wptexturize($additional_content))) . '</div>';
do_action('woocommerce_email_footer', $email);
