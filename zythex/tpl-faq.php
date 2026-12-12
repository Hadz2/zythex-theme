<?php defined('ABSPATH') || exit; get_header(); ?>
<main><section class="doc zxpg"><div class="wrap">
 <?php zx_hero(array('pill' => 'Quick Answers', 'icon' => 'info', 'title' => 'Frequently Asked Questions', 'sub' => 'Everything you need to know about research use, lot documentation, ordering and shipping.', 'vials' => array('semax-10mg', 'glow-70mg', 'mots-c-10mg', 'selank-10mg'))); ?>
 <?php zx_faq_render(true, true); ?>
 <p class="zx-more">Still need help? <a href="<?php echo esc_url(zx_url('contact')); ?>">Contact our team</a></p>
</div></section></main>
<?php get_footer(); ?>
