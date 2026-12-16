<?php
/** Research Library home (/learn/) and category pages (/learn/category/{slug}/). */
defined('ABSPATH') || exit;
get_header();
$zxl_term = is_tax('zx_topic') ? get_queried_object() : null;
$zxl_q = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
$zxl_sort = isset($_GET['sort']) ? sanitize_key($_GET['sort']) : '';
$zxl_paged = max(1, (int) get_query_var('paged'));
$zxl_front = !$zxl_term && $zxl_q === '' && $zxl_sort === '' && $zxl_paged === 1;
$zxl_base = $zxl_term ? get_term_link($zxl_term) : home_url('/learn/');
global $wp_query;
?>
<main id="main" class="zxl-main-el">
<div class="zxl zxl-hubpage">
 <section class="zxl-hero<?php echo $zxl_term ? ' zxl-hero--cat' : ''; ?>">
  <div class="zxl-hero-in">
   <div class="zxl-hero-txt">
    <?php if ($zxl_term) { echo zxl_crumbs(array(array('Home', home_url('/')), array('Research Library', home_url('/learn/')), array($zxl_term->name, ''))); } ?>
    <p class="zxl-eyebrow"><i></i><?php echo $zxl_term ? 'Research Library category' : 'Zythex Research Library'; ?></p>
    <h1><?php echo $zxl_term ? esc_html($zxl_term->name) : 'Explore the science.'; ?></h1>
    <p class="zxl-lede"><?php echo $zxl_term ? esc_html($zxl_term->description) : 'Independent educational resources covering peptide science, analytical testing and laboratory research.'; ?></p>
    <?php echo zxl_searchbar($zxl_q); ?>
   </div>
   <?php if (!$zxl_term) : ?>
   <div class="zxl-hero-art" aria-hidden="true">
    <span class="zxl-plate p1"><?php echo zxl_art('purity', 'hero1'); ?></span>
    <span class="zxl-plate p2"><?php echo zxl_art('seq-ghk', 'hero2'); ?></span>
    <span class="zxl-plate p3"><?php echo zxl_art('coa', 'hero3'); ?></span>
   </div>
   <?php endif; ?>
  </div>
 </section>

 <?php if ($zxl_front) { $zxl_feat = zxl_featured(); if ($zxl_feat) : ?>
 <section class="zxl-sec zxl-featured" aria-labelledby="zxl-feat-h">
  <div class="zxl-sec-h"><h2 id="zxl-feat-h">Featured</h2></div>
  <div class="zxl-feat-grid">
   <?php foreach ($zxl_feat as $i => $p) echo zxl_card($p, $i === 0 ? 'lead' : 'side'); ?>
  </div>
 </section>
 <?php endif; } ?>

 <section class="zxl-sec zxl-all" id="articles" aria-labelledby="zxl-all-h">
  <div class="zxl-sec-h">
   <h2 id="zxl-all-h"><?php
    if ($zxl_q !== '') echo 'Results for “' . esc_html($zxl_q) . '”';
    elseif ($zxl_term) echo 'Articles';
    else echo 'All articles'; ?></h2>
   <form class="zxl-sort" method="get" action="<?php echo esc_url($zxl_base); ?>">
    <?php if ($zxl_q !== '') echo '<input type="hidden" name="q" value="' . esc_attr($zxl_q) . '">'; ?>
    <label for="zxl-sort">Sort</label>
    <select id="zxl-sort" name="sort" onchange="this.form.submit()">
     <option value="">Newest</option>
     <option value="updated"<?php selected($zxl_sort, 'updated'); ?>>Recently updated</option>
     <?php if (zxl_has_popularity()) : ?><option value="popular"<?php selected($zxl_sort, 'popular'); ?>>Most popular</option><?php endif; ?>
    </select>
    <noscript><button type="submit">Apply</button></noscript>
   </form>
  </div>
  <?php echo zxl_chips($zxl_term ? $zxl_term->slug : ''); ?>
  <?php if (have_posts()) : ?>
   <div class="zxl-grid">
    <?php while (have_posts()) { the_post(); echo zxl_card(get_post()); } ?>
   </div>
   <?php
   $zxl_links = paginate_links(array('total' => $wp_query->max_num_pages, 'current' => $zxl_paged, 'type' => 'array', 'prev_text' => 'Previous', 'next_text' => 'Next', 'add_args' => array_filter(array('q' => $zxl_q, 'sort' => $zxl_sort))));
   if ($zxl_links) echo '<nav class="zxl-pages" aria-label="Article pages">' . implode('', $zxl_links) . '</nav>';
   ?>
  <?php else : ?>
   <div class="zxl-empty">
    <?php echo zxl_icon('book', 28); ?>
    <h3><?php echo $zxl_q !== '' ? 'No articles match that search' : 'Articles are on their way'; ?></h3>
    <p><?php echo $zxl_q !== '' ? 'Try a compound name, a test method such as HPLC, or a term like “purity”. The glossary may also have a definition.' : 'New articles in this category are being reviewed before publication.'; ?></p>
    <p><a class="zxl-btn ghost" href="<?php echo esc_url(home_url('/learn/glossary/')); ?>">Open the glossary</a></p>
   </div>
  <?php endif; ?>
 </section>

 <section class="zxl-sec zxl-glossband" aria-labelledby="zxl-gl-h">
  <div class="zxl-glossband-in">
   <div>
    <p class="zxl-eyebrow light"><i></i>Scientific glossary</p>
    <h2 id="zxl-gl-h">The vocabulary of analytical science, defined.</h2>
    <p>From amino acid to traceability: short, plain definitions linked to the articles that explain them.</p>
    <a class="zxl-btn" href="<?php echo esc_url(home_url('/learn/glossary/')); ?>">Open the glossary <?php echo zxl_icon('arrow', 16); ?></a>
   </div>
   <ul class="zxl-az" aria-label="Glossary letters">
    <?php foreach (zxl_glossary_letters() as $l) echo '<li><a href="' . esc_url(home_url('/learn/glossary/#letter-' . strtolower($l))) . '">' . esc_html($l) . '</a></li>'; ?>
   </ul>
  </div>
 </section>
 <div class="zxl-sec"><?php echo zxl_disclaimer(); ?></div>
 <script type="application/json" id="zxl-index"><?php echo zxl_index_json(); ?></script>
</div>
</main>
<?php get_footer();
