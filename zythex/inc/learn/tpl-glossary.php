<?php
/** Scientific glossary (/learn/glossary/): alphabetical, searchable, one anchor per term. */
defined('ABSPATH') || exit;
get_header();
$terms = zxl_glossary_terms();
$by = array();
foreach ($terms as $t) { $l = strtoupper(substr(remove_accents($t->post_title), 0, 1)); if (!ctype_alpha($l)) $l = '#'; $by[$l][] = $t; }
ksort($by);
?>
<main id="main" class="zxl-main-el">
<div class="zxl zxl-glosspage">
 <section class="zxl-hero zxl-hero--cat">
  <div class="zxl-hero-in"><div class="zxl-hero-txt">
   <?php echo zxl_crumbs(array(array('Home', home_url('/')), array('Research Library', home_url('/learn/')), array('Scientific Glossary', ''))); ?>
   <p class="zxl-eyebrow"><i></i>Zythex Research Library</p>
   <h1>Scientific glossary</h1>
   <p class="zxl-lede">Plain definitions of the terms used in peptide science, analytical chemistry and laboratory documentation.</p>
   <div class="zxl-search zxl-gsearch"><label class="zxl-sr" for="zxl-gq">Filter glossary terms</label><?php echo zxl_icon('search', 20); ?><input id="zxl-gq" type="search" placeholder="Filter <?php echo count($terms); ?> terms" autocomplete="off"></div>
  </div></div>
 </section>
 <nav class="zxl-letters" aria-label="Glossary letters"><?php
  foreach (range('A', 'Z') as $l) echo isset($by[$l]) ? '<a href="#letter-' . strtolower($l) . '">' . $l . '</a>' : '<span aria-hidden="true">' . $l . '</span>';
 ?></nav>
 <div class="zxl-sec zxl-gloss">
  <?php if (!$terms) : ?><div class="zxl-empty"><h3>The glossary is being reviewed</h3><p>Definitions will appear here once they are published.</p></div><?php endif; ?>
  <?php foreach ($by as $l => $list) : ?>
   <section class="zxl-gl-group" id="letter-<?php echo esc_attr(strtolower($l)); ?>" aria-labelledby="gl-<?php echo esc_attr(strtolower($l)); ?>">
    <h2 id="gl-<?php echo esc_attr(strtolower($l)); ?>" class="zxl-gl-letter"><?php echo esc_html($l); ?></h2>
    <div class="zxl-gl-list">
    <?php foreach ($list as $t) :
      $rel = array();
      foreach (zxl_list_meta($t, 'zxl_related') as $slug) { $a = get_page_by_path($slug, OBJECT, 'zx_article'); if ($a && $a->post_status === 'publish') $rel[] = $a; }
      $def = wpautop(wp_kses_post($t->post_content)); ?>
     <div class="zxl-gl-item" id="<?php echo esc_attr($t->post_name); ?>" data-term="<?php echo esc_attr(strtolower($t->post_title . ' ' . wp_strip_all_tags($t->post_content))); ?>">
      <details open>
       <summary><h3 class="zxl-gl-t"><?php echo esc_html($t->post_title); ?></h3><a class="zxl-gl-anchor" href="#<?php echo esc_attr($t->post_name); ?>" aria-label="Link to <?php echo esc_attr($t->post_title); ?>"><?php echo zxl_icon('link', 14); ?></a></summary>
       <div class="zxl-gl-d"><?php echo $def; ?>
        <?php if ($rel) { echo '<p class="zxl-gl-rel"><span>Read more:</span> '; foreach ($rel as $i => $a) echo ($i ? ' · ' : '') . '<a href="' . esc_url(get_permalink($a)) . '">' . esc_html(get_the_title($a)) . '</a>'; echo '</p>'; } ?>
       </div>
      </details>
     </div>
    <?php endforeach; ?>
    </div>
   </section>
  <?php endforeach; ?>
  <p class="zxl-empty zxl-gl-none" hidden>No terms match that filter.</p>
 </div>
 <div class="zxl-sec"><?php echo zxl_disclaimer(); ?></div>
</div>
</main>
<?php get_footer();
