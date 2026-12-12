<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="h2"><div class="hb2">
 <button class="mn" id="burger" type="button" aria-label="Menu"><span class="bars" aria-hidden="true"></span><span class="mt">Menu</span></button><a class="lg" href="<?php echo esc_url(home_url('/')); ?>"><img class="zxlogo" src="<?php echo esc_url(ZX_IMG); ?>zx-logo.png" alt="Zythex Labs" width="240" height="50"></a>
 <div class="rt"><?php if (is_user_logged_in()) : ?><details class="sg-in hdd"><summary>Account <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary><div class="hdd-m"><a href="<?php echo esc_url(zx_url('account')); ?>">My Account</a><a href="<?php echo esc_url(function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('orders') : zx_url('account')); ?>">Orders</a><a href="<?php echo esc_url(zx_url('partner-dash')); ?>">Partner Dashboard</a><a class="hdd-out" href="<?php echo esc_url(function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('customer-logout') : wp_logout_url(home_url('/'))); ?>">Sign Out</a></div></details><?php else : ?><a class="sg-in" href="<?php echo esc_url(zx_url('account')); ?>">Sign in</a><?php endif; ?><a class="hsr" href="<?php echo esc_url(add_query_arg('s', '1', zx_url('shop'))); ?>#catalog" aria-label="Search products"><svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/></svg></a><a class="ct" href="<?php echo esc_url(zx_url('cart')); ?>" aria-label="Cart"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5.5 8h13l-1 12.5h-11z"/><path d="M9 10.5V7a3 3 0 0 1 6 0v3.5"/></svg><span class="bc zx-count"><?php echo (int) zx_cart_count(); ?></span></a></div>
</div></header>
