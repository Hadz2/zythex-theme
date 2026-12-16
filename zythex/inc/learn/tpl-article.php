<?php
/** Research Library article (/learn/{slug}/). */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post();
$p = get_post();
$cat = zxl_cat($p);
list($body, $toc) = zxl_body($p);
$answer = zxl_meta($p, 'zxl_answer');
$takeaways = array_filter(array_map('trim', explode("\n", (string) zxl_meta($p, 'zxl_takeaways'))));
$faqs = zxl_list_meta($p, 'zxl_faqs');
$refs = zxl_list_meta($p, 'zxl_refs');
$extra = array();
if ($faqs) $extra[] = array('faq', 'Frequently asked questions');
if ($refs) $extra[] = array('references', 'References');
$reviewed = zxl_meta($p, 'zxl_reviewed');
$related = zxl_related($p, 3);
?>
<main id="main" class="zxl-main-el">
<div class="zxl zxl-articlepage">
<div class="zxl-progress" aria-hidden="true"><span></span></div>
 <?php if ($p->post_status !== 'publish') : ?>
  <p class="zxl-draftbar"><?php echo zxl_icon('info', 16); ?>Preview: this article is <b><?php echo esc_html(get_post_status_object($p->post_status)->label); ?></b> and is not visible to visitors.</p>
 <?php endif; ?>
 <article class="zxl-art-wrap">
  <header class="zxl-ahead">
   <?php
   $crumbs = array(array('Home', home_url('/')), array('Research Library', home_url('/learn/')));
   if ($cat) $crumbs[] = array($cat->name, get_term_link($cat));
   $crumbs[] = array(get_the_title(), '');
   echo zxl_crumbs($crumbs);
   ?>
   <?php if ($cat) echo '<a class="zxl-kicker zxl-kicker--pill" href="' . esc_url(get_term_link($cat)) . '">' . esc_html($cat->name) . '</a>'; ?>
   <h1><?php the_title(); ?></h1>
   <div class="zxl-byline">
    <span class="zxl-by"><span class="zxl-avatar" aria-hidden="true">Z</span><span><small>Written by</small><b><?php echo esc_html(zxl_meta($p, 'zxl_byline', ZXL_BYLINE)); ?></b></span></span>
    <span><small>Published</small><?php echo zxl_date($p); ?></span>
    <span><small>Updated</small><?php echo zxl_date($p, true); ?></span>
    <?php if ($reviewed) echo '<span><small>Last reviewed</small><time datetime="' . esc_attr($reviewed) . '">' . esc_html(wp_date('M j, Y', strtotime($reviewed))) . '</time></span>'; ?>
    <span><small>Reading time</small><?php echo zxl_minutes($p); ?> min</span>
   </div>
  </header>
  <figure class="zxl-hero-img"><?php echo zxl_thumb($p, 'hero', true); ?></figure>

  <div class="zxl-layout">
   <aside class="zxl-side" aria-label="On this page">
    <div class="zxl-toc-box">
     <p class="zxl-toc-h"><?php echo zxl_icon('list', 16); ?>On this page</p>
     <?php echo zxl_toc_html($toc, $extra); ?>
    </div>
    <?php echo zxl_share_html($p); ?>
   </aside>

   <div class="zxl-main">
    <?php if ($answer) : ?>
     <section class="zxl-answer" aria-labelledby="zxl-ans-h"><h2 id="zxl-ans-h" class="zxl-label">Short answer</h2><p><?php echo wp_kses_post($answer); ?></p></section>
    <?php endif; ?>
    <?php if ($takeaways) : ?>
     <section class="zxl-take" aria-labelledby="zxl-take-h"><h2 id="zxl-take-h" class="zxl-label">Key takeaways</h2><ul><?php foreach ($takeaways as $t) echo '<li>' . zxl_icon('check', 16) . '<span>' . wp_kses_post($t) . '</span></li>'; ?></ul></section>
    <?php endif; ?>
    <details class="zxl-toc-m"><summary><?php echo zxl_icon('list', 16); ?>On this page</summary><?php echo zxl_toc_html($toc, $extra); ?></details>
    <div class="zxl-prose"><?php echo $body; ?></div>
    <?php echo zxl_faq_html($faqs); ?>
    <?php echo zxl_refs_html($refs); ?>
    <div class="zxl-endrow"><?php echo zxl_share_html($p); ?></div>
    <?php echo zxl_disclaimer(); ?>
   </div>
  </div>
 </article>

 <?php if ($related) : ?>
 <section class="zxl-sec zxl-more" aria-labelledby="zxl-more-h">
  <div class="zxl-sec-h"><h2 id="zxl-more-h">Continue reading</h2><a class="zxl-link" href="<?php echo esc_url(home_url('/learn/')); ?>">All articles <?php echo zxl_icon('arrow', 16); ?></a></div>
  <div class="zxl-grid"><?php foreach ($related as $r) echo zxl_card($r); ?></div>
 </section>
 <?php endif; ?>
</div>
</main>
<?php endwhile;
get_footer();
