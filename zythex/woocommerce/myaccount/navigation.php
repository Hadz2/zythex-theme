<?php
/**
 * My Account tabs with icons.
 *
 * @version 9.3.0
 */
defined('ABSPATH') || exit;
$zx_icons = array('dashboard' => 'chart', 'orders' => 'box', 'edit-address' => 'pin', 'edit-account' => 'user', 'zx-partner' => 'cash', 'customer-logout' => 'arrow');
do_action('woocommerce_before_account_navigation'); ?>
<nav class="woocommerce-MyAccount-navigation zxnav zxtabs" aria-label="<?php esc_attr_e('Account pages', 'woocommerce'); ?>">
	<ul>
		<?php foreach (wc_get_account_menu_items() as $endpoint => $label) : if ($endpoint === 'customer-logout') continue; ?>
			<li class="<?php echo esc_attr(wc_get_account_menu_item_classes($endpoint)); ?>">
				<a href="<?php echo esc_url(wc_get_account_endpoint_url($endpoint)); ?>" <?php echo wc_is_current_account_menu_item($endpoint) ? 'aria-current="page"' : ''; ?>><span><?php echo esc_html($label); ?></span></a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
<script>(function(){var n=document.querySelector('.zxtabs'),a=n&&n.querySelector('[aria-current=page]');if(a&&n.scrollWidth>n.clientWidth)n.scrollLeft+=a.getBoundingClientRect().left-n.getBoundingClientRect().left-(n.clientWidth-a.offsetWidth)/2;})();</script>
<?php do_action('woocommerce_after_account_navigation');
