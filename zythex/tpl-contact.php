<?php defined('ABSPATH') || exit; get_header(); ?>
<main><section class="doc zxpg"><div class="wrap">
 <?php zx_hero(array('pill' => 'Support: Monday to Friday, 9 AM to 5 PM Central', 'dot' => true, 'title' => 'How Can We Help?',
   'sub' => 'Our team can help with orders, invoices, lot documentation and compound questions.',
   'actions' => '<a class="btn big" href="mailto:info@zythexlabs.com">' . zx_ico('mail') . 'Email Us</a><a class="btn big ghost" href="tel:+18153647776">' . zx_ico('phone') . 'Call Us</a>',
   'vials' => array('tb-500-10mg', 'bpc-157-10mg', 'zythex-h2o-10ml', 'ghk-cu-50mg'))); ?>
 <a class="zx-find" href="<?php echo esc_url(zx_url('track')); ?>"><span class="zi"><?php echo zx_ico('search'); ?></span><span class="zt"><b>Looking for Your Order?</b><small>Check order status, shipping updates and your tracking number. No account needed.</small></span><span class="za"><?php echo zx_ico('arrow'); ?></span></a>
 <div class="zx-cards">
  <a class="zx-card" href="mailto:info@zythexlabs.com"><span class="zi"><?php echo zx_ico('mail'); ?></span><span class="zt"><b>Email Support</b><small>info@zythexlabs.com</small></span><span class="za"><?php echo zx_ico('arrow'); ?></span></a>
  <a class="zx-card" href="tel:+18153647776"><span class="zi"><?php echo zx_ico('phone'); ?></span><span class="zt"><b>Phone Support</b><small>(815) 364-7776<br>Monday to Friday, 9 AM to 5 PM Central</small></span><span class="za"><?php echo zx_ico('arrow'); ?></span></a>
  <div class="zx-card"><span class="zi"><?php echo zx_ico('pin'); ?></span><span class="zt"><b>Mailing Address</b><small>422 S Main Street #1157, Lombard, IL 60148, United States</small></span></div>
 </div>
 <h2 class="zx-h2">Send Us a Message</h2>
 <form id="zxcf" class="zx-form" novalidate>
  <div class="zx-row2"><div><label for="zcn">Full Name</label><input id="zcn" name="name" autocomplete="name" placeholder="Enter your name" required></div>
  <div><label for="zce">Email</label><input id="zce" name="email" type="email" autocomplete="email" placeholder="you@lab.com" required></div></div>
  <div class="zx-row2"><div><label for="zco">Order Number <em>(optional)</em></label><input id="zco" name="order" placeholder="e.g. 12345"></div>
  <div><label for="zcs">Subject</label><input id="zcs" name="subject" placeholder="How can we help?" required></div></div>
  <div><label for="zcm">Message</label><textarea id="zcm" name="message" rows="5" placeholder="Tell us a bit more" required></textarea></div>
  <input class="zx-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
  <button class="btn" type="submit">Send Message</button>
  <p class="msg" id="zxcm" role="status" aria-live="polite"></p>
 </form>
 <h2 class="zx-h2">Frequently Asked Questions</h2>
 <?php zx_faq_render(false, false); ?>
</div></section></main>
<?php get_footer(); ?>
