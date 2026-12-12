<?php
defined('ABSPATH') || exit;

/* ---------- Release 2: content-page helpers ---------- */

/** Use the dedicated templates for these pages, whatever template the page was saved with. */
add_filter('template_include', function ($t) {
    if (!is_page()) return $t;
    $map = array('contact' => 'tpl-contact.php', 'faq' => 'tpl-faq.php', 'track' => 'tpl-track.php', 'order-status' => 'tpl-track.php',
        'lab-results' => 'page-lab-results.php');
    $slug = get_post_field('post_name', get_queried_object_id());
    if (isset($map[$slug]) && file_exists(get_template_directory() . '/' . $map[$slug])) return get_template_directory() . '/' . $map[$slug];
    return $t;
});

function zx_crumbs($label) {
    echo '<nav class="zx-crumbs" aria-label="Breadcrumb"><a href="' . esc_url(home_url('/')) . '">Home</a><span aria-hidden="true">/</span><span>' . esc_html($label) . '</span></nav>';
}
function zx_ico($n) {
    $p = array(
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'pin' => '<path d="M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'arrow' => '<path d="M7 17L17 7M8 7h9v9"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
        'dl' => '<path d="M12 4v11M7.5 11L12 15.5 16.5 11M5 20h14"/>',
    );
    return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . (isset($p[$n]) ? $p[$n] : '') . '</svg>';
}

/* ---------- Legal / policy pages: numbered sections + table of contents (content is left exactly as written) ---------- */
add_filter('the_content', function ($c) {
    if (!is_page() || !in_the_loop() || !is_main_query()) return $c;
    $slug = get_post_field('post_name', get_the_ID());
    if (!in_array($slug, array('terms-of-service', 'privacy-policy', 'research-use-policy', 'shipping-handling', 'returns-refunds'), true)) return $c;
    $n = 0; $toc = array();
    $c = preg_replace_callback('#<h2([^>]*)>(.*?)</h2>#is', function ($m) use (&$n, &$toc) {
        $n++; $id = 'sec-' . $n; $t = trim(wp_strip_all_tags($m[2])); $t = preg_replace('/^\s*\d+[\.\)]\s*/', '', $t);
        $toc[] = array($id, $t);
        return '<h2 id="' . $id . '"' . $m[1] . '>' . $m[2] . '</h2>';
    }, $c);
    if ($n < 3) return $c;
    $h = '<details class="zx-toc" open><summary>Table of Contents</summary><ol>';
    foreach ($toc as $t) $h .= '<li><a href="#' . esc_attr($t[0]) . '">' . esc_html(preg_replace('/^\s*\d+[\.\)]\s*/', '', $t[1])) . '</a></li>';
    $h .= '</ol></details>';
    /* put the TOC after the "Last updated" line if the page starts with one */
    if (preg_match('#^\s*(<p[^>]*>\s*(?:<[^>]+>)*\s*Last updated.*?</p>)#is', $c, $m)) return $m[1] . $h . substr($c, strlen($m[0]));
    return $h . $c;
}, 20);
/* admin-only reminder on policy pages that still carry placeholder wording */
add_action('wp_footer', function () {
    if (!is_page() || !current_user_can('manage_options')) return;
    $slug = get_post_field('post_name', get_queried_object_id());
    if (!in_array($slug, array('terms-of-service', 'privacy-policy', 'research-use-policy', 'shipping-handling', 'returns-refunds', 'faq', 'contact'), true)) return;
    if (stripos(get_post_field('post_content', get_queried_object_id()), 'placeholder') === false) return;
    echo '<div class="zx-adminbar">Only you can see this: this page still has placeholder wording. Have a lawyer review it before launch.</div>';
});

/* ---------- FAQ: read the questions from the FAQ page and sort them into categories ---------- */
function zx_faq_items() {
    $pg = get_page_by_path('faq'); $c = $pg ? $pg->post_content : '';
    $out = array();
    if (preg_match_all('#<details[^>]*>\s*<summary>(.*?)</summary>(.*?)</details>#is', $c, $m, PREG_SET_ORDER)) {
        foreach ($m as $x) {
            $q = trim(wp_strip_all_tags($x[1])); $a = trim($x[2]); $l = strtolower($q);
            $cat = 'General';
            if (preg_match('/human|research|purpose|veterinary|intended/', $l)) $cat = 'Research Use';
            elseif (preg_match('/document|batch|certificate|coa|lot|report|lab result/', $l)) $cat = 'Documentation';
            elseif (preg_match('/ship|deliver|processing|track/', $l)) $cat = 'Shipping';
            elseif (preg_match('/pay|card|accept/', $l)) $cat = 'Payments';
            elseif (preg_match('/order|cancel|change|refund|return|account/', $l)) $cat = 'Orders';
            $out[] = array('q' => $q, 'a' => $a, 'cat' => $cat, 'ph' => stripos($a, 'placeholder') !== false);
        }
    }
    return $out;
}
function zx_faq_render($search = true, $chips = true) {
    $items = zx_faq_items(); if (!$items) return;
    $cats = array(); foreach ($items as $i) $cats[$i['cat']] = 1;
    $order = array('Research Use', 'Documentation', 'Orders', 'Shipping', 'Payments', 'General'); $cl = array();
    foreach ($order as $o) if (isset($cats[$o])) $cl[] = $o;
    echo '<div class="zx-faq">';
    if ($search) echo '<label class="zx-search">' . zx_ico('search') . '<input type="search" id="zxfq" placeholder="Search questions" aria-label="Search questions"></label>';
    if ($chips && count($cl) > 1) {
        echo '<div class="zx-chips" role="group" aria-label="Categories"><button type="button" class="on" data-c="">All</button>';
        foreach ($cl as $o) echo '<button type="button" data-c="' . esc_attr($o) . '">' . esc_html($o) . '</button>';
        echo '</div>';
    }
    echo '<div class="zx-fl">';
    foreach ($items as $i) {
        echo '<details data-c="' . esc_attr($i['cat']) . '"><summary>' . esc_html($i['q']) . '</summary><div class="zx-fa">' . wp_kses_post($i['a']);
        if ($i['ph'] && current_user_can('manage_options')) echo '<p class="zx-phn">Placeholder answer: only you can see this note.</p>';
        echo '</div></details>';
    }
    echo '<p class="zx-none" hidden>No questions match your search.</p></div></div>';
}

/* ---------- Contact form: saved in the dashboard (Messages) and emailed to the business address ---------- */
add_action('init', function () {
    register_post_type('zx_message', array('labels' => array('name' => 'Messages', 'singular_name' => 'Message'), 'public' => false, 'show_ui' => true,
        'show_in_menu' => 'woocommerce', 'supports' => array('title', 'editor'), 'capability_type' => 'post', 'map_meta_cap' => true,
        'capabilities' => array('create_posts' => 'do_not_allow')));
});
function zx_ajax_contact() {
    if (!empty($_POST['website'])) wp_send_json(array('ok' => true, 'msg' => 'Thank you. Your message has been sent.'));
    $name = sanitize_text_field(wp_unslash(isset($_POST['name']) ? $_POST['name'] : ''));
    $email = sanitize_email(wp_unslash(isset($_POST['email']) ? $_POST['email'] : ''));
    $order = sanitize_text_field(wp_unslash(isset($_POST['order']) ? $_POST['order'] : ''));
    $subj = sanitize_text_field(wp_unslash(isset($_POST['subject']) ? $_POST['subject'] : ''));
    $msg = sanitize_textarea_field(wp_unslash(isset($_POST['message']) ? $_POST['message'] : ''));
    if (!$name || !is_email($email) || !$subj || !$msg) wp_send_json(array('ok' => false, 'msg' => 'Please fill in your name, a valid email, a subject and your message.'));
    if (function_exists('zx_rate_ok') && !zx_rate_ok('contact', 5)) wp_send_json(array('ok' => false, 'msg' => 'Too many messages. Please try again later.'));
    $id = wp_insert_post(array('post_type' => 'zx_message', 'post_status' => 'publish', 'post_title' => $subj . ' (' . $name . ')',
        'post_content' => "Name: $name\nEmail: $email\nOrder number: " . ($order ? $order : 'not given') . "\n\n" . $msg));
    $to = 'info@zythexlabs.com';
    zx_mail($to, 'Website message: ' . $subj, array('eyebrow' => 'Website message', 'icon' => 'mail', 'title' => $subj, 'align' => 'left',
        'intro' => 'New message from the contact form. Reply to this email to answer ' . zx_em_e($name) . ' directly.', 'reason' => 'Sent from the contact form on your Zythex Labs website.',
        'sections' => array(array('type' => 'rows', 'items' => array(array('From', zx_em_e($name)), array('Email', zx_em_e($email)), array('Order number', zx_em_e($order ? $order : 'Not given')))),
            array('type' => 'note', 'title' => 'Message', 'html' => nl2br(zx_em_e($msg))))), array('Reply-To: ' . $name . ' <' . $email . '>'));
    wp_send_json(array('ok' => (bool) $id, 'msg' => $id ? 'Thank you. Your message has been sent. We will reply by email.' : 'Something went wrong. Please email us directly.'));
}
add_action('wp_ajax_zx_contact', 'zx_ajax_contact');
add_action('wp_ajax_nopriv_zx_contact', 'zx_ajax_contact');

/* Order Status page: created once (WooCommerce order tracking form), and linked from the menu + footer */
add_action('init', function () {
    if (get_option('zx_track_page') || get_page_by_path('order-status')) return;
    wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Order Status', 'post_name' => 'order-status', 'post_content' => ''));
    update_option('zx_track_page', 1);
}, 20);

/* v1.44.1: one-time swap of leftover placeholder wording in pages that already exist in the database */
add_action('admin_init', function () {
    if (get_option('zx_fix_1441')) return;
    $map = array(
        "Placeholder. Add your processing time and delivery estimates here once you confirm them." => "Orders ship within 24 hours of payment confirmation. Delivery time depends on your location and the carrier service used (USPS or UPS). Tracking details are sent once your order ships.",
        "Placeholder. Add your accepted payment methods here once your payment processor is approved." => "We currently accept Zelle. Place your order, send the total with Zelle using your order number in the memo, and we confirm and ship within 24 hours of payment confirmation. We will list any new payment methods here when they are available.",
        "Placeholder. Tell your story here: who started the company, why lot-level documentation matters to you, and what you want researchers to expect from an order." => "We built Zythex Labs around one idea: researchers should be able to check the paperwork for a lot before they order, and again when it arrives. Every vial carries a batch number, a sample from each lot goes to an outside laboratory, and the certificate is posted on our Lab Results page.",
        "Placeholder. Describe how vials are stored and packed before shipping." => "Vials are packed sealed with the batch number on the label, so the lot printed on your vial matches the certificate posted on the Lab Results page. After delivery, see each product page for storage guidance.",
        "Name your testing lab here." => "The testing laboratory and test date are named on each certificate.",
        "If qualified independent laboratory testing" => "If qualified outside laboratory testing",
        "Supporting independent laboratory documentation" => "Supporting outside laboratory documentation",
    );
    $pages = get_posts(array('post_type' => 'page', 'post_status' => array('publish', 'draft', 'private'), 'numberposts' => -1));
    foreach ($pages as $pg) {
        $c = $pg->post_content; $n = str_replace(array_keys($map), array_values($map), $c);
        $n = preg_replace('#<p class="draft">Only state testing claims that are true for your lots[^<]*</p>#', '', $n);
        if ($n !== $c) wp_update_post(array('ID' => $pg->ID, 'post_content' => wp_slash($n)));
    }
    update_option('zx_fix_1441', 1);
});

/* v1.45.1: "Draft for review" notes on legal/contact pages are only shown to admins */
add_filter('the_content', function ($c) {
    if (current_user_can('manage_options') || strpos($c, 'class="draft"') === false) return $c;
    return preg_replace('#<p class="draft">.*?</p>#s', '', $c);
}, 20);

/* v1.45.1: run the placeholder swap again (pages edited after v1.44.1) and add shipping rates */
add_action('admin_init', function () {
    if (get_option('zx_fix_1451')) return;
    $map = array(
        "Placeholder. Add your processing time and delivery estimates here once you confirm them." => "Orders ship within 24 hours of payment confirmation. Delivery time depends on your location and the carrier service used (USPS or UPS). Tracking details are sent once your order ships.",
        "Placeholder. Add your accepted payment methods here once your payment processor is approved." => "We currently accept Zelle. Place your order, send the total with Zelle using your order number in the memo, and we confirm and ship within 24 hours of payment confirmation. We will list any new payment methods here when they are available.",
        "Placeholder. Tell your story here: who started the company, why lot-level documentation matters to you, and what you want researchers to expect from an order." => "We built Zythex Labs around one idea: researchers should be able to check the paperwork for a lot before they order, and again when it arrives. Every vial carries a batch number, a sample from each lot goes to an outside laboratory, and the certificate is posted on our Lab Results page.",
        "Placeholder. Describe how vials are stored and packed before shipping." => "Vials are packed sealed with the batch number on the label, so the lot printed on your vial matches the certificate posted on the Lab Results page. After delivery, see each product page for storage guidance.",
        "Name your testing lab here." => "The testing laboratory and test date are named on each certificate.",
        "If qualified independent laboratory testing" => "If qualified outside laboratory testing",
        "Supporting independent laboratory documentation" => "Supporting outside laboratory documentation",
    );
    $rates = '<h2>Shipping Rates &amp; Delivery</h2><ul><li><b>Carrier:</b> USPS Priority Mail on every order.</li><li><b>Cost:</b> $9.99 flat rate. Free on orders of $120 or more.</li><li><b>Processing:</b> orders ship within 24 hours of payment confirmation (business days).</li><li><b>Delivery:</b> USPS Priority Mail usually arrives in 1 to 3 business days after shipping. A tracking number is emailed when your label is created.</li><li><b>Packaging:</b> plain, discreet mailer with vials cushioned inside.</li></ul>';
    $pages = get_posts(array('post_type' => 'page', 'post_status' => array('publish', 'draft', 'private'), 'numberposts' => -1));
    foreach ($pages as $pg) {
        $c = $pg->post_content; $n = str_replace(array_keys($map), array_values($map), $c);
        if ($pg->post_name === 'shipping-handling' && strpos($n, 'Shipping Rates &amp; Delivery') === false) {
            $k = strpos($n, '<h2>1. Order Processing');
            $n = $k !== false ? substr($n, 0, $k) . $rates . substr($n, $k) : $rates . $n;
        }
        if ($n !== $c) wp_update_post(array('ID' => $pg->ID, 'post_content' => wp_slash($n)));
    }
    update_option('zx_fix_1451', 1);
});

/* v1.45.1: product links use the ZL names (old /glp.../ links keep redirecting) */
add_action('admin_init', function () {
    if (get_option('zx_fix_slugs')) return;
    foreach (array('glp3-rt' => 'zl-r3', 'glp2-tr' => 'zl-t2', 'glp1-sm' => 'zl-s1') as $old => $new) {
        $p = get_page_by_path($old, OBJECT, 'product');
        if ($p && !get_page_by_path($new, OBJECT, 'product')) { wp_update_post(array('ID' => $p->ID, 'post_name' => $new)); add_post_meta($p->ID, '_wp_old_slug', $old); }
    }
    update_option('zx_fix_slugs', 1);
});

/* v1.45.1: no shipping protection is sold at checkout, so the policies describe USPS Priority carrier coverage instead */
add_action('admin_init', function () {
    if (get_option('zx_fix_shipprot')) return;
    $ship = array(
        'shipment delivery, shipping protection, and research-material handling' => 'shipment delivery, lost or damaged packages, and research-material handling',
        ', subject to applicable law and any shipping-protection coverage purchased with the order.' => ', subject to applicable law.',
        ', subject to applicable law and any shipping-protection coverage purchased.' => ', subject to applicable law.',
        'are handled according to the applicable shipping-protection coverage and our' => 'are handled according to Section 3 below and our',
        '<p>For orders covered by shipping protection, transit-related claims should be submitted through the applicable shipping-protection provider.</p>' => '',
        'When a qualifying damage claim is handled directly by Zythex Labs and approved,' => 'When a qualifying damage claim is approved,',
        '<h2>3. Shipping Protection</h2><p>Shipping protection may be available during checkout to provide additional protection for qualifying shipment issues.</p><h3>Orders with shipping protection</h3><p>If shipping protection was purchased with your order, claims involving packages that are <b>lost, stolen, or damaged while in transit</b> should be submitted through the applicable shipping-protection provider.</p><p>For the quickest resolution, customers should submit their claim directly through the applicable provider and have their order number and shipment information available.</p><h3>Orders without shipping protection</h3><p>If shipping protection was not purchased with your order and the shipment is lost, stolen, or damaged during transit, please contact <b>Zythex Labs Support</b> with your order and shipment information.</p><p>Zythex Labs will review the circumstances. However, refunds or replacements for shipments without shipping protection are <b>not guaranteed and remain subject to our discretion</b>.</p>' => '<h2>3. Carrier Coverage</h2><p>Every order ships by USPS Priority Mail, which includes carrier insurance of up to $100 for qualifying loss or damage in transit. Shipping protection is not sold separately at checkout.</p><p>If your package is lost, stolen, or damaged while in transit, contact <b>Zythex Labs Support</b> with your order number and shipment information. We will review the circumstances and, where appropriate, file a claim with the carrier.</p><p>Refunds or replacements are decided after that review and remain <b>subject to our discretion</b>.</p>',
        '<h2>7. Lost or Stolen Packages</h2><p>If tracking or other shipment information indicates an issue with your delivery, please follow the applicable process based on whether shipping protection was purchased.</p><p>For protected shipments, claims should be directed to the applicable shipping-protection provider.</p><p>For unprotected shipments, please contact Zythex Labs Support with your <b>order number and shipment information</b> so that we can review the circumstances.</p><p>Refunds or replacements for unprotected lost or stolen shipments are not guaranteed.</p>' => '<h2>7. Lost or Stolen Packages</h2><p>If tracking shows a problem with your delivery, contact Zythex Labs Support with your <b>order number and shipment information</b> so we can review it and, where appropriate, file a claim with the carrier.</p><p>Refunds or replacements for lost or stolen shipments are not guaranteed and remain subject to our discretion.</p>',
        '<h2>4. Lost, Stolen &amp; Transit-Damaged Packages</h2><p>How a lost, stolen, or transit-damaged shipment is handled depends on whether shipping protection was purchased with the order.</p><h3>Orders with shipping protection</h3><p>If shipping protection was purchased during checkout, claims involving packages that are <b>lost, stolen, or damaged while in transit</b> are handled through the applicable shipping-protection provider.</p><p>For the quickest resolution, please submit your claim directly through the provider and have your order number and relevant shipment information available.</p><h3>Orders without shipping protection</h3><p>If shipping protection was not added to your order, please contact <b>Zythex Labs Support</b> with your order and shipment information.</p><p>We will review the circumstances of the shipment. However, refunds or replacements for unprotected shipments are <b>not guaranteed and remain subject to our discretion</b>.</p>' => '<h2>4. Lost, Stolen &amp; Transit-Damaged Packages</h2><p>Every order ships by USPS Priority Mail, which includes carrier insurance of up to $100. Shipping protection is not sold separately at checkout.</p><p>If a package is lost, stolen, or damaged while in transit, contact <b>Zythex Labs Support</b> with your order and shipment information. We will review the circumstances and, where appropriate, file a claim with the carrier.</p><p>Refunds or replacements remain <b>subject to our discretion</b> after that review.</p>',
    );
    $pages = get_posts(array('post_type' => 'page', 'post_status' => array('publish', 'draft', 'private'), 'numberposts' => -1));
    foreach ($pages as $pg) {
        $c = $pg->post_content; $n = str_replace(array_keys($ship), array_values($ship), $c);
        if ($n !== $c) {
            $n = preg_replace('#(<p class="upd"><b>Last updated:</b> )[^<]*(</p>)#', '${1}' . date_i18n('F j, Y') . '${2}', $n, 1);
            wp_update_post(array('ID' => $pg->ID, 'post_content' => wp_slash($n)));
        }
    }
    update_option('zx_fix_shipprot', 1);
}, 15);
