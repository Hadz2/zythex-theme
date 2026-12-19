<?php
/**
 * Sign in / Create account (Zythex Labs).
 * Overrides woocommerce/templates/myaccount/form-login.php
 *
 * @version 9.2.0
 */
defined('ABSPATH') || exit;

if (isset($_GET['tab']) && $_GET['tab'] === 'code' && function_exists('zx_cl_screen')) { zx_cl_screen(); do_action('woocommerce_after_customer_login_form'); return; }

$posted_reg = !empty($_POST['register']);
$tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : '';
$show_reg = $posted_reg || $tab === 'register' || ($tab === '' && !empty($_GET['join']));
$redirect = zx_acct_redirect_target('');
$redirect = $redirect === wc_get_page_permalink('myaccount') ? '' : $redirect;
$em = !empty($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
$un = !empty($_POST['username']) ? sanitize_text_field(wp_unslash($_POST['username'])) : '';
$fn = !empty($_POST['zx_first']) ? sanitize_text_field(wp_unslash($_POST['zx_first'])) : '';
?>
<div class="zxau" data-tab="<?php echo $show_reg ? 'register' : 'signin'; ?>">
 <div class="zxa-card">
  <div class="zxa-brand"><span class="zxa-logo">Zythex<small>Labs</small></span><span class="zxa-badge"><?php echo zx_aico('flask', 16); ?>Research Use Only</span></div>

  <h1 class="zxa-h zxa-for-signin">Welcome back</h1>
  <h1 class="zxa-h zxa-for-register">Create your account</h1>
  <p class="zxa-sub zxa-for-signin">Sign in to check out, track orders and open your lab reports.</p>
  <p class="zxa-sub zxa-for-register">Free, and takes under a minute. You&rsquo;re signed in as soon as it&rsquo;s done.</p>

  <div class="zxa-tabs" role="tablist" aria-label="Account">
   <button type="button" role="tab" id="zxa-t1" aria-controls="zxa-p1" aria-selected="<?php echo $show_reg ? 'false' : 'true'; ?>" data-t="signin">Sign In</button>
   <button type="button" role="tab" id="zxa-t2" aria-controls="zxa-p2" aria-selected="<?php echo $show_reg ? 'true' : 'false'; ?>" data-t="register">Create Account</button>
   <i class="zxa-ind" aria-hidden="true"></i>
  </div>

  <?php ob_start(); do_action('woocommerce_before_customer_login_form'); $zx_notes = trim(ob_get_clean()); if ($zx_notes !== '') echo '<div class="zxa-notes">' . $zx_notes . '</div>'; ?>

  <section class="zxa-panel" id="zxa-p1" role="tabpanel" aria-labelledby="zxa-t1"<?php echo $show_reg ? ' hidden' : ''; ?>>
   <form class="woocommerce-form woocommerce-form-login login zxa-form" method="post" novalidate>
    <?php do_action('woocommerce_login_form_start'); ?>
    <div class="zxa-f">
     <label for="username">Email</label>
     <div class="zxa-in"><?php echo zx_aico('mail', 19); ?><input type="text" name="username" id="username" autocomplete="username" inputmode="email" placeholder="you@lab.com" value="<?php echo esc_attr($un); ?>" required></div>
    </div>
    <div class="zxa-f">
     <div class="zxa-lr"><label for="password">Password</label><a class="zxa-lnk" href="<?php echo esc_url(wp_lostpassword_url()); ?>">Forgot password?</a></div>
     <div class="zxa-in"><?php echo zx_aico('lock', 19); ?><input type="password" name="password" id="password" autocomplete="current-password" placeholder="Your password" required><button type="button" class="zxa-eye" aria-label="Show password" aria-pressed="false"><?php echo zx_aico('eye', 19); ?></button></div>
    </div>
    <?php do_action('woocommerce_login_form'); ?>
    <label class="zxa-ck"><input name="rememberme" type="checkbox" id="rememberme" value="forever" checked><span>Keep me signed in</span></label>
    <?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>
    <?php if ($redirect) : ?><input type="hidden" name="redirect" value="<?php echo esc_url($redirect); ?>"><?php endif; ?>
    <button type="submit" class="btn zxa-go" name="login" value="Sign in"><span>Sign In</span><?php echo zx_aico('arrow', 20); ?></button>
    <?php do_action('woocommerce_login_form_end'); ?>
   </form>
   <?php if (function_exists('zx_cl_screen')) : ?><div class="zxa-or"><span>or</span></div>
   <a class="zxa-code" href="<?php echo esc_url(add_query_arg(array_filter(array('tab' => 'code', 'redirect_to' => $redirect ? rawurlencode($redirect) : '')), wc_get_page_permalink('myaccount'))); ?>"><?php echo zx_aico('mail', 19); ?><span>Email me a sign-in code</span></a><?php endif; ?>
   <p class="zxa-alt">New to Zythex Labs? <button type="button" class="zxa-sw" data-t="register">Create an account</button></p>
  </section>

  <section class="zxa-panel" id="zxa-p2" role="tabpanel" aria-labelledby="zxa-t2"<?php echo $show_reg ? '' : ' hidden'; ?>>
   <form method="post" class="woocommerce-form woocommerce-form-register register zxa-form" novalidate <?php do_action('woocommerce_register_form_tag'); ?>>
    <?php do_action('woocommerce_register_form_start'); ?>
    <div class="zxa-f">
     <label for="zx_first">First name</label>
     <div class="zxa-in"><?php echo zx_aico('user', 19); ?><input type="text" name="zx_first" id="zx_first" autocomplete="given-name" placeholder="Your first name" value="<?php echo esc_attr($fn); ?>" required></div>
    </div>
    <div class="zxa-f">
     <label for="reg_email">Email</label>
     <div class="zxa-in"><?php echo zx_aico('mail', 19); ?><input type="email" name="email" id="reg_email" autocomplete="email" placeholder="you@lab.com" value="<?php echo esc_attr($em); ?>" required></div>
    </div>
    <div class="zxa-f">
     <label for="reg_password">Password</label>
     <div class="zxa-in"><?php echo zx_aico('lock', 19); ?><input type="password" name="password" id="reg_password" autocomplete="new-password" placeholder="At least 8 characters" minlength="8" required><button type="button" class="zxa-eye" aria-label="Show password" aria-pressed="false"><?php echo zx_aico('eye', 19); ?></button></div>
     <div class="zxa-pw" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
     <p class="zxa-hint" id="zxa-pwh" aria-live="polite">Use 8 or more characters.</p>
    </div>
    <?php do_action('woocommerce_register_form'); ?>
    <label class="zxa-ck zxa-req"><input type="checkbox" name="zx_ruo" value="1" required <?php checked(!empty($_POST['zx_ruo'])); ?>><span>I am <b>18 or older</b> (21 or older to purchase) and will use these products for <b>laboratory research only</b>. I accept the <a href="<?php echo esc_url(zx_url('terms')); ?>" target="_blank" rel="noopener">terms</a> and <a href="<?php echo esc_url(zx_url('ruo')); ?>" target="_blank" rel="noopener">research-use policy</a>.</span></label>
    <label class="zxa-ck"><input type="checkbox" name="zx_news" value="1" <?php checked(!empty($_POST['zx_news'])); ?>><span>Email me about new lots and offers. Unsubscribe any time.</span></label>
    <input class="zx-hp" type="text" name="zx_hp" tabindex="-1" autocomplete="off" aria-hidden="true">
    <?php wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce'); ?>
    <?php if ($redirect) : ?><input type="hidden" name="redirect" value="<?php echo esc_url($redirect); ?>"><?php endif; ?>
    <button type="submit" class="btn zxa-go" name="register" value="Register"><span>Create Account</span><?php echo zx_aico('arrow', 20); ?></button>
    <p class="zxa-fine">We use your details to run your account and orders, as described in our <a href="<?php echo esc_url(zx_url('privacy')); ?>">Privacy Policy</a>.</p>
    <?php do_action('woocommerce_register_form_end'); ?>
   </form>
   <p class="zxa-alt">Already have an account? <button type="button" class="zxa-sw" data-t="signin">Sign in</button></p>
  </section>
 </div>

 <aside class="zxa-perks" aria-label="Why create an account">
  <h2>Your account includes</h2>
  <ul>
   <li><span><?php echo zx_aico('box'); ?></span><div><b>Order tracking</b><small>Every order and its status in one place.</small></div></li>
   <li><span><?php echo zx_aico('doc'); ?></span><div><b>Lab reports</b><small>Open the certificate for the lots you buy.</small></div></li>
   <li><span><?php echo zx_aico('pin'); ?></span><div><b>Faster checkout</b><small>Saved shipping and billing details.</small></div></li>
   <li><span><?php echo zx_aico('chart'); ?></span><div><b>Partner program</b><small>Earn 20% on every referred order.</small></div></li>
  </ul>
 </aside>
</div>
<?php do_action('woocommerce_after_customer_login_form'); ?>
