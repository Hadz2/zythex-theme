<?php
/**
 * Shared page hero (pill, headline, subline, floating vials) and the same-day cutoff countdown.
 */
if (!defined('ABSPATH')) exit;

/** Small line icons for the hero pill. */
function zx_pill_ico($n) {
    $p = array(
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
        'truck' => '<path d="M3 6h11v9H3zM14 9h4l3 3v3h-7"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
        'flask' => '<path d="M9 3h6M10 3v6L4.5 19a1.5 1.5 0 0 0 1.3 2.2h12.4a1.5 1.5 0 0 0 1.3-2.2L14 9V3M7.5 15h9"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'return' => '<path d="M9 14L4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>',
        'pin' => '<path d="M12 21s7-6 7-12a7 7 0 0 0-14 0c0 6 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
    );
    return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . (isset($p[$n]) ? $p[$n] : $p['info']) . '</svg>';
}

/**
 * Print a page hero.
 * $a: pill (text), icon (zx_pill_ico name) or dot (true for a live green dot), title, sub, actions (HTML), vials (array of cut image basenames, or false)
 */
function zx_hero($a) {
    $a = wp_parse_args($a, array('pill' => '', 'icon' => 'info', 'dot' => false, 'title' => '', 'sub' => '', 'actions' => '', 'vials' => array('bpc-157-10mg', 'tb-500-10mg', 'zythex-h2o-10ml', 'glp3-rt-10mg')));
    $o = '<section class="zxh"><div class="zxh-in">';
    if ($a['vials']) {
        $pos = array('v1', 'v2', 'v3', 'v4');
        foreach (array_slice((array) $a['vials'], 0, 4) as $i => $v) {
            $f = get_template_directory() . '/assets/img/' . ZX_PIMG . '/' . $v . '-cut.webp';
            if (file_exists($f)) $o .= '<img class="zxh-v zxh-' . $pos[$i] . '" src="' . esc_url(ZX_IMG . ZX_PIMG . '/' . $v . '-cut.webp?v=' . ZX_VER) . '" alt="" width="180" height="400" aria-hidden="true">';
        }
    }
    if ($a['pill']) $o .= '<span class="zxh-p">' . ($a['dot'] ? '<i class="zxh-dot"></i>' : zx_pill_ico($a['icon'])) . esc_html($a['pill']) . '</span>';
    $o .= '<h1>' . wp_kses($a['title'], array('em' => array(), 'br' => array())) . '</h1>';
    if ($a['sub']) $o .= '<p class="zxh-s">' . wp_kses_post($a['sub']) . '</p>';
    if ($a['actions']) $o .= '<div class="zxh-a">' . $a['actions'] . '</div>';
    echo $o . '</div></section>';
}

/** Countdown to the next 2 PM Central cutoff. Orders ship 7 days a week. */
function zx_cutoff_html($compact = false) {
    $tz = new DateTimeZone('America/Chicago');
    $now = new DateTime('now', $tz);
    $cut = (clone $now)->setTime(14, 0, 0);
    $today = $now < $cut;
    if (!$today) $cut->modify('+1 day');
    $s = $cut->getTimestamp() - $now->getTimestamp();
    $h = floor($s / 3600); $m = floor(($s % 3600) / 60); $sec = $s % 60;
    $p2 = function ($n) { return sprintf('%02d', $n); };
    $o = '<div class="zcd zcd2' . ($compact ? ' sm' : '') . '" data-cut="' . (int) $cut->getTimestamp() . '">';
    $o .= '<p class="zcd-k"><i></i>Same-Day Dispatch</p>';
    $o .= '<p class="zcd-h">' . ($today ? 'Order today. Ships today.' : 'Order now. Ships tomorrow.') . '</p>';
    $o .= '<div class="zcd-n" aria-hidden="true"><span><b class="zh">' . $p2($h) . '</b><em>Hours</em></span><i>:</i><span><b class="zm">' . $p2($m) . '</b><em>Minutes</em></span><i>:</i><span><b class="zs">' . $p2($sec) . '</b><em>Seconds</em></span></div>';
    $o .= '<i class="zcd-b"><i style="width:' . round(100 - $s / 864, 1) . '%"></i></i>';
    $o .= '<p class="zcd-l">Daily shipping cutoff &middot; 2 PM CT</p></div>';
    return $o;
}
