<?php
/**
 * Research Library illustrations: one 16:9 SVG per article, drawn in code in the v3 palette.
 * zxl_art($kind, $seed) returns the SVG. The same drawings are exported to 1600x900 and 1200x630 WebP files
 * (assets/img/learn-{slug}.webp, learn-{slug}-og.webp) for featured and social images.
 * Sequences and formulas shown are the published ones for each compound; documents are marked as illustrations.
 */
defined('ABSPATH') || exit;

const ZXA_INK = '#0B2A2C';
const ZXA_TEAL = '#0E7F7A';
const ZXA_AQUA = '#5CC8B8';
const ZXA_MINT = '#DDF5EF';
const ZXA_MONO = "ui-monospace,'Geist Mono',SFMono-Regular,Menlo,monospace";

/** Deterministic 0..1 values from a seed string. */
function zxa_rng($seed) {
    $h = crc32((string) $seed);
    return function () use (&$h) { $h = ($h * 1103515245 + 12345) & 0x7fffffff; return $h / 0x7fffffff; };
}

function zxa_open($id, $dark, $r) {
    $a = (int) (20 + $r() * 40);
    $o = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMid slice" width="1600" height="900" focusable="false">';
    $o .= '<defs><linearGradient id="g' . $id . '" gradientTransform="rotate(' . $a . ')" x1="0" y1="0" x2="1" y2="1">';
    $o .= $dark ? '<stop offset="0" stop-color="#0B2A2C"/><stop offset=".6" stop-color="#0D3A3B"/><stop offset="1" stop-color="#0E4F4C"/>'
                : '<stop offset="0" stop-color="#F3FBF8"/><stop offset=".55" stop-color="#E2F5EF"/><stop offset="1" stop-color="#C9ECE3"/>';
    $o .= '</linearGradient><radialGradient id="r' . $id . '" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="' . ($dark ? '#5CC8B8' : '#FFFFFF') . '" stop-opacity="' . ($dark ? '.28' : '.9') . '"/><stop offset="1" stop-color="' . ($dark ? '#5CC8B8' : '#FFFFFF') . '" stop-opacity="0"/></radialGradient>';
    $o .= '<pattern id="p' . $id . '" width="32" height="32" patternUnits="userSpaceOnUse"><circle cx="1.5" cy="1.5" r="1.5" fill="' . ($dark ? '#5CC8B8' : ZXA_TEAL) . '" opacity="' . ($dark ? '.14' : '.10') . '"/></pattern></defs>';
    $o .= '<rect width="1600" height="900" fill="url(#g' . $id . ')"/><rect width="1600" height="900" fill="url(#p' . $id . ')"/>';
    $o .= '<ellipse cx="' . (int) (400 + $r() * 800) . '" cy="' . (int) (250 + $r() * 400) . '" rx="720" ry="460" fill="url(#r' . $id . ')"/>';
    return $o;
}
function zxa_close($dark) {
    return '<text x="64" y="852" font-family="' . ZXA_MONO . '" font-size="20" letter-spacing="3" fill="' . ($dark ? '#9EDFD3' : ZXA_TEAL) . '" opacity=".75">ZYTHEX RESEARCH LIBRARY</text></svg>';
}
function zxa_t($x, $y, $s, $txt, $fill, $extra = '') {
    return '<text x="' . $x . '" y="' . $y . '" font-family="' . ZXA_MONO . '" font-size="' . $s . '" fill="' . $fill . '" ' . $extra . '>' . esc_html($txt) . '</text>';
}

/** Amino-acid beads along a gentle wave. $seq: one-letter codes. */
function zxa_beads($seq, $x0, $y0, $w, $amp, $dark, $r, $rad = 34, $labels = true) {
    $n = strlen($seq); if (!$n) return '';
    $pts = array();
    for ($i = 0; $i < $n; $i++) { $t = $n > 1 ? $i / ($n - 1) : .5; $pts[] = array($x0 + $t * $w, $y0 + sin($t * M_PI * 2.2 + $r() * .4) * $amp); }
    $d = 'M' . implode(' L', array_map(function ($p) { return round($p[0]) . ' ' . round($p[1]); }, $pts));
    $o = '<path d="' . $d . '" fill="none" stroke="' . ($dark ? '#5CC8B8' : ZXA_TEAL) . '" stroke-width="6" stroke-linecap="round" opacity=".55"/>';
    foreach ($pts as $i => $p) {
        $c = $seq[$i];
        $hydro = strpos('AVLIMFWPG', $c) !== false;
        $fill = $dark ? ($hydro ? '#123F40' : '#0E7F7A') : ($hydro ? '#FFFFFF' : ZXA_TEAL);
        $o .= '<circle cx="' . round($p[0]) . '" cy="' . round($p[1]) . '" r="' . $rad . '" fill="' . $fill . '" stroke="' . ($dark ? '#5CC8B8' : ZXA_TEAL) . '" stroke-width="3"/>';
        if ($labels) $o .= '<text x="' . round($p[0]) . '" y="' . round($p[1] + $rad * .36) . '" text-anchor="middle" font-family="' . ZXA_MONO . '" font-weight="700" font-size="' . round($rad * .95) . '" fill="' . ($hydro && !$dark ? ZXA_TEAL : '#FFFFFF') . '">' . esc_html($c) . '</text>';
    }
    return $o;
}

/** A document card with field rows. */
function zxa_doc($x, $y, $w, $h, $rot, $rows, $title, $stamp = true) {
    $o = '<g transform="rotate(' . $rot . ' ' . ($x + $w / 2) . ' ' . ($y + $h / 2) . ')">';
    $o .= '<rect x="' . ($x + 14) . '" y="' . ($y + 22) . '" width="' . $w . '" height="' . $h . '" rx="22" fill="#0B2A2C" opacity=".10"/>';
    $o .= '<rect x="' . $x . '" y="' . $y . '" width="' . $w . '" height="' . $h . '" rx="22" fill="#FFFFFF" stroke="#CFE7E1" stroke-width="2"/>';
    $o .= '<rect x="' . $x . '" y="' . $y . '" width="' . $w . '" height="86" rx="22" fill="' . ZXA_MINT . '"/><rect x="' . $x . '" y="' . ($y + 60) . '" width="' . $w . '" height="26" fill="' . ZXA_MINT . '"/>';
    $o .= zxa_t($x + 36, $y + 54, 26, $title, ZXA_INK, 'font-weight="700" letter-spacing="2"');
    $yy = $y + 130;
    foreach ($rows as $row) {
        $o .= zxa_t($x + 36, $yy, 19, $row[0], '#4F6B6B', 'letter-spacing="1.5"');
        $o .= '<rect x="' . ($x + $w * .46) . '" y="' . ($yy - 18) . '" width="' . ($w * .46 * $row[1]) . '" height="22" rx="11" fill="' . (isset($row[2]) ? $row[2] : '#D5ECE6') . '"/>';
        $yy += 52;
    }
    if ($stamp) $o .= '<g transform="translate(' . ($x + $w - 40) . ' ' . ($y + $h - 40) . ') rotate(-8)"><rect x="-340" y="-76" width="340" height="76" rx="10" fill="#FFFFFF" fill-opacity=".85" stroke="#C2410C" stroke-width="3"/>' . zxa_t(-322, -44, 17, 'ILLUSTRATIVE EXAMPLE', '#C2410C', 'font-weight="700" letter-spacing="2"') . zxa_t(-322, -18, 15, 'NOT A REAL TEST REPORT', '#C2410C', 'font-weight="700" letter-spacing="1.5"') . '</g>';
    return $o . '</g>';
}

/** Chromatogram path: list of peaks [retention 0..1, height 0..1, width]. */
function zxa_chrom($x, $y, $w, $h, $peaks, $stroke, $fillMain = true, $dark = false) {
    $axis = $dark ? '#5CC8B8' : '#7FA9A3';
    $o = '<path d="M' . $x . ' ' . $y . ' V' . ($y + $h) . ' H' . ($x + $w) . '" fill="none" stroke="' . $axis . '" stroke-width="3" opacity=".7"/>';
    for ($i = 1; $i <= 4; $i++) $o .= '<path d="M' . $x . ' ' . ($y + $h - $i * $h / 5) . ' H' . ($x + $w) . '" stroke="' . $axis . '" stroke-width="1" opacity=".18"/>';
    $pts = array(); $steps = 260; $main = null; $mh = 0;
    foreach ($peaks as $p) if ($p[1] > $mh) { $mh = $p[1]; $main = $p; }
    for ($i = 0; $i <= $steps; $i++) {
        $t = $i / $steps; $v = .012 * sin($t * 40);
        foreach ($peaks as $p) $v += $p[1] * exp(-pow(($t - $p[0]) / $p[2], 2));
        $pts[] = array($x + $t * $w, $y + $h - 6 - $v * ($h - 30));
    }
    $d = 'M' . implode(' L', array_map(function ($p) { return round($p[0], 1) . ' ' . round($p[1], 1); }, $pts));
    if ($fillMain && $main) {
        $a = array(); foreach ($pts as $i => $p) { $t = $i / $steps; if (abs($t - $main[0]) < $main[2] * 2.2) $a[] = $p; }
        if ($a) $o .= '<path d="M' . round($a[0][0]) . ' ' . ($y + $h) . ' L' . implode(' L', array_map(function ($p) { return round($p[0], 1) . ' ' . round($p[1], 1); }, $a)) . ' L' . round(end($a)[0]) . ' ' . ($y + $h) . 'Z" fill="' . ZXA_AQUA . '" opacity=".35"/>';
    }
    return $o . '<path d="' . $d . '" fill="none" stroke="' . $stroke . '" stroke-width="5" stroke-linejoin="round"/>';
}

function zxa_vial($x, $y, $s, $cap, $label, $cake = false) {
    $o = '<g transform="translate(' . $x . ' ' . $y . ') scale(' . $s . ')">';
    $o .= '<ellipse cx="100" cy="498" rx="120" ry="18" fill="#0B2A2C" opacity=".14"/>';
    $o .= '<rect x="38" y="0" width="124" height="70" rx="12" fill="' . $cap . '"/><rect x="38" y="52" width="124" height="18" fill="#0B2A2C" opacity=".18"/>';
    $o .= '<rect x="50" y="70" width="100" height="34" fill="#C9D6D4"/>';
    $o .= '<path d="M50 104 Q0 120 4 170 V470 Q4 496 30 496 H170 Q196 496 196 470 V170 Q200 120 150 104Z" fill="#FFFFFF" fill-opacity=".55" stroke="#9CC9C1" stroke-width="3"/>';
    if ($cake) $o .= '<path d="M14 420 Q100 396 186 420 V468 Q186 486 168 486 H32 Q14 486 14 468Z" fill="#FFFFFF" stroke="#D7E5E2" stroke-width="2"/><path d="M30 430 l8 -6 M70 424 l10 4 M120 422 l6 6 M150 428 l10 -4" stroke="#C7D8D5" stroke-width="3"/>';
    $o .= '<rect x="4" y="220" width="192" height="170" fill="#FFFFFF"/><rect x="4" y="220" width="30" height="170" fill="' . ZXA_TEAL . '"/>';
    $o .= zxa_t(48, 282, 30, $label, ZXA_INK, 'font-weight="700"') . zxa_t(48, 320, 15, 'RESEARCH USE ONLY', '#4F6B6B', 'letter-spacing="1.5"') . zxa_t(48, 352, 15, 'LOT  ZX-0000-00', '#7A9692', 'letter-spacing="1"');
    $o .= '<path d="M20 130 Q12 260 20 450" stroke="#FFFFFF" stroke-width="10" stroke-linecap="round" opacity=".8"/>';
    return $o . '</g>';
}

/** Compound sequence plate: beads, name and formula. */
function zxa_compound($r, $dark, $name, $seq, $formula, $note = '') {
    $o = zxa_beads($seq, 180 + (15 - min(15, strlen($seq))) * 30, 420, min(1240, max(360, strlen($seq) * 86)), strlen($seq) > 6 ? 70 : 24, $dark, $r, strlen($seq) > 10 ? 34 : 48);
    $o .= zxa_t(180, 180, 64, $name, $dark ? '#FFFFFF' : ZXA_INK, 'font-weight="700" letter-spacing="2"');
    $o .= zxa_t(184, 236, 24, $formula, $dark ? '#9EDFD3' : ZXA_TEAL, 'letter-spacing="2"');
    if ($note) $o .= zxa_t(184, 700, 22, $note, $dark ? '#9EDFD3' : '#4F6B6B', 'letter-spacing="1.5"');
    return $o;
}

function zxl_art($kind, $seed = '') {
    $r = zxa_rng($kind . $seed);
    $id = substr(md5($kind . $seed), 0, 6);
    $darkKinds = array('hplc', 'ms', 'endotoxin', 'seq-bpc', 'seq-semax', 'seq-tb', 'nad', 'degradation', 'thirdparty', 'natural', 'report');
    $dark = in_array($kind, $darkKinds, true);
    $o = zxa_open($id, $dark, $r);
    $ink = $dark ? '#FFFFFF' : ZXA_INK; $sub = $dark ? '#9EDFD3' : ZXA_TEAL;
    switch ($kind) {
        case 'chain':
            $o .= zxa_beads('HAEGTFTSDV', 200, 470, 1200, 120, $dark, $r, 46);
            $o .= zxa_t(200, 210, 26, 'N-TERMINUS', $sub, 'letter-spacing="3"') . zxa_t(1250, 760, 26, 'C-TERMINUS', $sub, 'letter-spacing="3"');
            $o .= zxa_t(200, 250, 20, 'amino acid residues joined by peptide bonds', '#4F6B6B', 'letter-spacing="1"');
            break;
        case 'compare':
            $o .= zxa_beads('GHKPV', 170, 450, 420, 40, false, $r, 40);
            $o .= zxa_t(170, 640, 26, 'PEPTIDE', ZXA_INK, 'font-weight="700" letter-spacing="3"') . zxa_t(170, 676, 20, 'short chain of residues', '#4F6B6B');
            $pts = array(); for ($i = 0; $i < 46; $i++) { $a = $i * .52; $rad = 170 - $i * 2.2; $pts[] = array(1130 + cos($a) * $rad, 440 + sin($a) * $rad * .7 + sin($i) * 14); }
            $d = 'M' . implode(' L', array_map(function ($p) { return round($p[0]) . ' ' . round($p[1]); }, $pts));
            $o .= '<path d="' . $d . '" fill="none" stroke="' . ZXA_TEAL . '" stroke-width="16" stroke-linecap="round" stroke-linejoin="round" opacity=".85"/>';
            foreach ($pts as $i => $p) if ($i % 3 === 0) $o .= '<circle cx="' . round($p[0]) . '" cy="' . round($p[1]) . '" r="11" fill="#FFFFFF" stroke="' . ZXA_TEAL . '" stroke-width="3"/>';
            $o .= zxa_t(980, 760, 26, 'PROTEIN', ZXA_INK, 'font-weight="700" letter-spacing="3"') . zxa_t(980, 796, 20, 'long chain folded into a 3D structure', '#4F6B6B');
            $o .= '<path d="M680 450 H860" stroke="' . ZXA_TEAL . '" stroke-width="3" stroke-dasharray="6 10"/>';
            break;
        case 'research':
            $o .= zxa_vial(980, 230, 1.15, ZXA_TEAL, 'PEPTIDE');
            $o .= zxa_beads('KPVGHK', 160, 360, 620, 50, false, $r, 40) . zxa_doc(170, 520, 560, 270, -3, array(array('CATALOG NO.', .6), array('LOT', .8), array('PURPOSE', .9, '#BFE8DD')), 'RESEARCH MATERIAL', false);
            break;
        case 'ruo':
            $o .= zxa_vial(250, 200, 1.2, ZXA_INK, 'RUO');
            $o .= '<g transform="translate(760 230)"><rect width="640" height="440" rx="36" fill="#FFFFFF" stroke="#CFE7E1" stroke-width="2"/>';
            $o .= zxa_t(56, 110, 60, 'RESEARCH', ZXA_INK, 'font-weight="700" letter-spacing="4"') . zxa_t(56, 186, 60, 'USE ONLY', ZXA_TEAL, 'font-weight="700" letter-spacing="4"');
            $o .= '<path d="M56 236 H584" stroke="#CFE7E1" stroke-width="2"/>' . zxa_t(56, 296, 22, 'not for human or veterinary use', '#4F6B6B', 'letter-spacing="1"') . zxa_t(56, 340, 22, 'not for diagnostic procedures', '#4F6B6B', 'letter-spacing="1"') . '</g>';
            break;
        case 'lyo':
            $o .= zxa_vial(300, 190, 1.2, ZXA_TEAL, 'LYO', true) . zxa_vial(640, 250, 1.0, ZXA_INK, 'LYO', true);
            $o .= '<g transform="translate(1040 250)" stroke="' . ZXA_TEAL . '" stroke-width="3" fill="none"><path d="M0 0 h360 v360 h-360z" opacity=".25"/>';
            $o .= '<path d="M40 300 C120 300 120 80 200 80 S300 200 340 200" stroke-width="5"/></g>' . zxa_t(1060, 670, 20, 'FREEZE  ·  PRIMARY DRY  ·  SECONDARY DRY', ZXA_TEAL, 'letter-spacing="2"');
            $o .= zxa_t(1060, 240, 20, 'TEMPERATURE / PRESSURE', '#4F6B6B', 'letter-spacing="2"');
            break;
        case 'natural':
            $o .= '<ellipse cx="420" cy="440" rx="210" ry="150" fill="#0E7F7A" opacity=".35"/><ellipse cx="420" cy="440" rx="130" ry="80" fill="#0E7F7A" opacity=".55"/>';
            $o .= zxa_beads('MKTAYIA', 560, 420, 280, 30, true, $r, 28, false) . zxa_t(260, 700, 24, 'BIOSYNTHESIS  (RIBOSOME)', '#9EDFD3', 'letter-spacing="2"');
            $o .= '<circle cx="1050" cy="460" r="80" fill="#123F40" stroke="#5CC8B8" stroke-width="4"/>' . zxa_beads('GEPPPGK', 1130, 460, 300, 26, true, $r, 26, false);
            $o .= zxa_t(950, 700, 24, 'SOLID-PHASE SYNTHESIS (RESIN)', '#9EDFD3', 'letter-spacing="2"');
            break;
        case 'coa':
        case 'coa-read':
            $o .= zxa_doc(520, 120, 640, 680, -2, array(array('PRODUCT', .7), array('LOT / BATCH', .55), array('TEST DATE', .45), array('METHOD', .8), array('IDENTITY', .5, '#BFE8DD'), array('PURITY (HPLC)', .35, '#BFE8DD'), array('LABORATORY', .75), array('REPORT ID', .6)), 'CERTIFICATE OF ANALYSIS');
            if ($kind === 'coa-read') foreach (array(array(250, 300, 1), array(250, 456, 2), array(1340, 520, 3), array(1340, 610, 4)) as $c) {
                $o .= '<circle cx="' . $c[0] . '" cy="' . $c[1] . '" r="34" fill="' . ZXA_TEAL . '"/>' . zxa_t($c[0], $c[1] + 11, 30, (string) $c[2], '#FFFFFF', 'text-anchor="middle" font-weight="700"');
                $o .= '<path d="M' . ($c[0] < 800 ? $c[0] + 34 : $c[0] - 34) . ' ' . $c[1] . ' H' . ($c[0] < 800 ? 560 : 1120) . '" stroke="' . ZXA_TEAL . '" stroke-width="3" stroke-dasharray="4 8"/>';
            }
            break;
        case 'verify':
            $o .= zxa_doc(260, 150, 600, 620, -4, array(array('LOT', .5), array('REPORT ID', .7), array('ISSUED BY', .8), array('DATE', .4), array('CONTACT', .6)), 'TEST REPORT');
            $o .= '<g transform="translate(1000 240)"><rect width="440" height="150" rx="24" fill="#FFFFFF" stroke="#CFE7E1" stroke-width="2"/>' . zxa_t(36, 62, 20, 'VIAL LABEL', '#4F6B6B', 'letter-spacing="2"') . zxa_t(36, 112, 34, 'LOT ZX-0000-00', ZXA_INK, 'font-weight="700"') . '</g>';
            $o .= '<g transform="translate(1000 470)"><rect width="440" height="150" rx="24" fill="#FFFFFF" stroke="#CFE7E1" stroke-width="2"/>' . zxa_t(36, 62, 20, 'REPORT', '#4F6B6B', 'letter-spacing="2"') . zxa_t(36, 112, 34, 'LOT ZX-0000-00', ZXA_INK, 'font-weight="700"') . '</g>';
            $o .= '<circle cx="1440" cy="430" r="44" fill="' . ZXA_TEAL . '"/><path d="M1420 430 l14 14 26 -28" stroke="#FFFFFF" stroke-width="7" fill="none" stroke-linecap="round" stroke-linejoin="round"/>';
            break;
        case 'purity':
            $o .= zxa_chrom(180, 180, 1240, 520, array(array(.18, .05, .012), array(.46, .92, .02), array(.52, .07, .012), array(.71, .04, .014)), ZXA_TEAL);
            $o .= zxa_t(640, 160, 22, 'MAIN PEAK AREA ÷ TOTAL PEAK AREA', ZXA_TEAL, 'letter-spacing="2"') . zxa_t(1160, 760, 20, 'RETENTION TIME →', '#4F6B6B', 'letter-spacing="2"');
            break;
        case 'hplc':
            $o .= '<g transform="translate(160 200)"><rect width="90" height="460" rx="20" fill="#123F40" stroke="#5CC8B8" stroke-width="3"/>';
            for ($i = 0; $i < 9; $i++) $o .= '<rect x="16" y="' . (30 + $i * 46) . '" width="58" height="30" rx="8" fill="#5CC8B8" opacity="' . (.18 + $i * .07) . '"/>';
            $o .= '</g>' . zxa_t(140, 720, 20, 'COLUMN', '#9EDFD3', 'letter-spacing="3"');
            $o .= '<path d="M250 430 H360" stroke="#5CC8B8" stroke-width="3" stroke-dasharray="6 8"/>';
            $o .= zxa_chrom(400, 200, 1040, 460, array(array(.22, .1, .016), array(.5, .88, .022), array(.6, .12, .014), array(.8, .06, .014)), '#5CC8B8', true, true);
            $o .= zxa_t(400, 720, 20, 'DETECTOR SIGNAL (UV)  ·  TIME →', '#9EDFD3', 'letter-spacing="2"');
            break;
        case 'ms':
            $o .= '<path d="M180 160 V700 H1440" fill="none" stroke="#5CC8B8" stroke-width="3" opacity=".7"/>';
            $sticks = array(array(.12, .18), array(.2, .3), array(.34, .62), array(.36, .2), array(.52, 1), array(.54, .34), array(.56, .1), array(.74, .44), array(.76, .14), array(.9, .12));
            foreach ($sticks as $s) { $x = 180 + $s[0] * 1260; $o .= '<path d="M' . round($x) . ' 700 V' . round(700 - $s[1] * 500) . '" stroke="#5CC8B8" stroke-width="' . ($s[1] > .9 ? 9 : 6) . '" stroke-linecap="round"/>'; }
            $o .= zxa_t(800, 172, 22, '[M+2H]²⁺', '#FFFFFF', 'font-weight="700"') . zxa_t(1100, 440, 22, '[M+H]⁺', '#FFFFFF', 'font-weight="700"') . zxa_t(1260, 760, 20, 'm/z →', '#9EDFD3', 'letter-spacing="2"') . zxa_t(120, 150, 20, 'INTENSITY', '#9EDFD3', 'letter-spacing="2"');
            break;
        case 'net':
            $segs = array(array('PEPTIDE', .74, ZXA_TEAL), array('COUNTER-ION', .16, ZXA_AQUA), array('WATER', .1, '#BFE3DC'));
            $x = 200;
            foreach ($segs as $s) { $w = 1200 * $s[1]; $o .= '<rect x="' . round($x) . '" y="360" width="' . round($w) . '" height="180" fill="' . $s[2] . '"/>'; $o .= zxa_t(round($x + 22), 600, 20, $s[0], ZXA_INK, 'font-weight="700" letter-spacing="2"'); $x += $w; }
            $o .= '<rect x="200" y="360" width="1200" height="180" rx="0" fill="none" stroke="' . ZXA_INK . '" stroke-width="3"/>';
            $o .= zxa_t(200, 320, 22, 'GROSS WEIGHT OF POWDER (ILLUSTRATIVE PROPORTIONS)', '#4F6B6B', 'letter-spacing="2"');
            $o .= '<g transform="translate(200 680)">' . zxa_chrom(0, -40, 520, 120, array(array(.5, .9, .03), array(.62, .06, .02)), ZXA_TEAL) . '</g>' . zxa_t(780, 720, 22, 'PURITY: share of peptide-related signal', ZXA_TEAL);
            break;
        case 'thirdparty':
            foreach (array(array(160, 'SUPPLIER'), array(640, 'INDEPENDENT LAB'), array(1120, 'REPORT')) as $i => $b) {
                $o .= '<rect x="' . $b[0] . '" y="330" width="320" height="220" rx="28" fill="#123F40" stroke="#5CC8B8" stroke-width="3"/>' . zxa_t($b[0] + 34, 460, 26, $b[1], '#FFFFFF', 'font-weight="700" letter-spacing="2"');
                if ($i < 2) $o .= '<path d="M' . ($b[0] + 330) . ' 440 H' . ($b[0] + 470) . '" stroke="#5CC8B8" stroke-width="4"/><path d="M' . ($b[0] + 456) . ' 428 l14 12 -14 12" stroke="#5CC8B8" stroke-width="4" fill="none"/>';
            }
            $o .= zxa_t(160, 640, 22, 'SAMPLE  →  ANALYSIS  →  DOCUMENTED RESULT', '#9EDFD3', 'letter-spacing="2"');
            break;
        case 'endotoxin':
            $o .= '<g transform="translate(360 180)">';
            for ($i = 0; $i < 6; $i++) $o .= '<path d="M' . (zxa_ix($i)) . ' 520 V360" stroke="#5CC8B8" stroke-width="8" stroke-linecap="round"/>';
            $o .= '<rect x="-20" y="300" width="300" height="70" rx="20" fill="#0E7F7A"/>' . zxa_t(10, 346, 22, 'LIPID A', '#FFFFFF', 'font-weight="700" letter-spacing="2"');
            for ($i = 0; $i < 6; $i++) $o .= '<circle cx="130" cy="' . (260 - $i * 42) . '" r="18" fill="#123F40" stroke="#5CC8B8" stroke-width="3"/>';
            $o .= zxa_t(190, 180, 22, 'CORE OLIGOSACCHARIDE', '#9EDFD3', 'letter-spacing="2"');
            for ($i = 0; $i < 8; $i++) $o .= '<rect x="' . (116 + ($i % 2) * 10) . '" y="' . (-20 - $i * 30) . '" width="28" height="24" rx="6" fill="#5CC8B8" opacity=".6"/>';
            $o .= zxa_t(190, -80, 22, 'O-ANTIGEN', '#9EDFD3', 'letter-spacing="2"') . '</g>';
            $o .= zxa_t(980, 420, 40, 'LPS', '#FFFFFF', 'font-weight="700" letter-spacing="4"') . zxa_t(980, 470, 22, 'lipopolysaccharide from the outer', '#9EDFD3') . zxa_t(980, 504, 22, 'membrane of Gram-negative bacteria', '#9EDFD3');
            break;
        case 'sterility':
            $o .= '<circle cx="480" cy="450" r="250" fill="#FFFFFF" stroke="#9CC9C1" stroke-width="4"/><circle cx="480" cy="450" r="226" fill="none" stroke="#CFE7E1" stroke-width="2"/>';
            $o .= zxa_t(330, 790, 22, 'STERILITY: no viable microbes', ZXA_TEAL, 'letter-spacing="1"');
            $o .= '<path d="M800 180 V720" stroke="#CFE7E1" stroke-width="3" stroke-dasharray="8 10"/>';
            $o .= zxa_chrom(900, 260, 540, 380, array(array(.4, .9, .03), array(.6, .08, .02)), ZXA_TEAL) . zxa_t(900, 790, 22, 'PURITY: chemical composition', ZXA_TEAL, 'letter-spacing="1"');
            break;
        case 'seq-bpc': $o .= zxa_compound($r, $dark, 'BPC-157', 'GEPPPGKPADDAGLV', 'C62H98N16O22', 'pentadecapeptide · 15 residues'); break;
        case 'seq-ghk':
            $o .= zxa_compound($r, $dark, 'GHK-Cu', 'GHK', 'Gly-His-Lys : Cu(II)', 'tripeptide–copper complex');
            $o .= '<circle cx="1300" cy="300" r="70" fill="#C46A2B" opacity=".9"/>' . zxa_t(1300, 316, 44, 'Cu', '#FFFFFF', 'text-anchor="middle" font-weight="700"');
            break;
        case 'seq-semax': $o .= zxa_compound($r, $dark, 'SEMAX', 'MEHFPGP', 'Met-Glu-His-Phe-Pro-Gly-Pro', 'ACTH(4–7) + Pro-Gly-Pro'); break;
        case 'seq-selank': $o .= zxa_compound($r, $dark, 'SELANK', 'TKPRPGP', 'Thr-Lys-Pro-Arg-Pro-Gly-Pro', 'tuftsin (TKPR) + Pro-Gly-Pro'); break;
        case 'seq-tb': $o .= zxa_compound($r, $dark, 'THYMOSIN β4', 'LKKTETQ', 'Ac-LKKTETQ  ·  residues 17–23', 'fragment of the 43-residue protein'); break;
        case 'seq-kpv': $o .= zxa_compound($r, $dark, 'KPV', 'KPV', 'Lys-Pro-Val', 'α-MSH residues 11–13'); break;
        case 'seq-gsh':
            $o .= zxa_compound($r, $dark, 'GLUTATHIONE', 'ECG', 'γ-Glu-Cys-Gly  ·  C10H17N3O6S', 'gamma-linked tripeptide thiol');
            break;
        case 'nad':
            $blocks = array(array('ADENINE', '#0E7F7A'), array('RIBOSE', '#123F40'), array('P', '#5CC8B8'), array('P', '#5CC8B8'), array('RIBOSE', '#123F40'), array('NICOTINAMIDE', '#0E7F7A'));
            $x = 150;
            foreach ($blocks as $i => $b) { $w = strlen($b[0]) * 22 + 60; $o .= '<rect x="' . $x . '" y="390" width="' . $w . '" height="110" rx="24" fill="' . $b[1] . '" stroke="#5CC8B8" stroke-width="3"/>' . zxa_t($x + 30, 456, 22, $b[0], '#FFFFFF', 'font-weight="700" letter-spacing="2"'); $x += $w + 26; if ($i < 5) $o .= '<path d="M' . ($x - 26) . ' 445 H' . $x . '" stroke="#5CC8B8" stroke-width="4"/>'; }
            $o .= zxa_t(150, 250, 64, 'NAD⁺', '#FFFFFF', 'font-weight="700" letter-spacing="2"') . zxa_t(154, 306, 24, 'dinucleotide coenzyme  ·  not a peptide', '#9EDFD3', 'letter-spacing="1"');
            break;
        case 'stability':
            $o .= '<path d="M200 160 V700 H1420" fill="none" stroke="#7FA9A3" stroke-width="3"/>';
            foreach (array(array(.02, ZXA_TEAL, '−20 °C'), array(.12, ZXA_AQUA, '4 °C'), array(.45, '#C2410C', '25 °C')) as $c) {
                $d = 'M200 200'; for ($i = 1; $i <= 60; $i++) { $t = $i / 60; $d .= ' L' . round(200 + $t * 1200) . ' ' . round(200 + (1 - exp(-$c[0] * $t * 6)) * 480); }
                $o .= '<path d="' . $d . '" fill="none" stroke="' . $c[1] . '" stroke-width="6"/>';
            }
            $o .= zxa_t(1240, 236, 20, '−20 °C', ZXA_TEAL) . zxa_t(1240, 330, 20, '4 °C', '#3FA899') . zxa_t(1240, 560, 20, '25 °C', '#C2410C') . zxa_t(210, 150, 20, 'INTACT (%)', '#4F6B6B', 'letter-spacing="2"') . zxa_t(1200, 760, 20, 'TIME →  (CONCEPTUAL)', '#4F6B6B', 'letter-spacing="2"');
            break;
        case 'degradation':
            $o .= zxa_beads('GEPPP', 160, 450, 460, 30, true, $r, 40) . zxa_beads('GKPAD', 900, 450, 460, 30, true, $r, 40);
            $o .= '<path d="M700 410 l40 40 -40 40" stroke="#FFB27A" stroke-width="6" fill="none"/><path d="M780 410 l-40 40 40 40" stroke="#FFB27A" stroke-width="6" fill="none"/>';
            $o .= zxa_t(620, 600, 26, 'H₂O → HYDROLYSIS', '#FFB27A', 'letter-spacing="2" font-weight="700"') . zxa_t(160, 300, 22, 'OXIDATION · DEAMIDATION · AGGREGATION', '#9EDFD3', 'letter-spacing="2"');
            break;
        case 'mw':
            $o .= '<path d="M800 220 V640" stroke="' . ZXA_INK . '" stroke-width="10"/><path d="M420 300 H1180" stroke="' . ZXA_INK . '" stroke-width="10" stroke-linecap="round"/><path d="M640 660 H960" stroke="' . ZXA_INK . '" stroke-width="14" stroke-linecap="round"/>';
            $o .= '<path d="M420 300 L340 470 H500Z M1180 300 L1100 470 H1260Z" fill="none" stroke="' . ZXA_TEAL . '" stroke-width="4"/>';
            $o .= zxa_beads('GHK', 330, 430, 180, 0, false, $r, 26) . zxa_t(1110, 450, 30, 'g/mol', ZXA_TEAL, 'font-weight="700"');
            $o .= zxa_t(560, 160, 26, 'MONOISOTOPIC  vs  AVERAGE MASS', '#4F6B6B', 'letter-spacing="2"');
            break;
        case 'salt':
            $o .= zxa_beads('KPRPG', 200, 440, 560, 40, false, $r, 44) . '<text x="820" y="420" font-family="' . ZXA_MONO . '" font-size="48" fill="' . ZXA_TEAL . '">+</text>';
            foreach (array(array('TFA⁻', 980, 300), array('ACETATE⁻', 1040, 460), array('Cl⁻', 980, 620)) as $c) $o .= '<rect x="' . $c[1] . '" y="' . ($c[2] - 50) . '" width="' . (strlen($c[0]) * 26 + 60) . '" height="80" rx="40" fill="#FFFFFF" stroke="' . ZXA_TEAL . '" stroke-width="3"/>' . zxa_t($c[1] + 30, $c[2] + 4, 28, $c[0], ZXA_INK, 'font-weight="700"');
            $o .= zxa_t(200, 220, 22, 'BASIC RESIDUES PAIR WITH COUNTER-IONS', '#4F6B6B', 'letter-spacing="2"');
            break;
        case 'supplier':
            $items = array('Lot-specific reports', 'Named testing laboratory', 'Identity and purity methods', 'Report matches the vial', 'Clear research-use labeling');
            $o .= '<g transform="translate(420 150)"><rect width="760" height="620" rx="36" fill="#FFFFFF" stroke="#CFE7E1" stroke-width="2"/>';
            foreach ($items as $i => $t) { $y = 90 + $i * 106; $o .= '<rect x="56" y="' . ($y - 40) . '" width="56" height="56" rx="16" fill="' . ZXA_MINT . '" stroke="' . ZXA_TEAL . '" stroke-width="3"/><path d="M70 ' . ($y - 12) . ' l12 12 20 -22" stroke="' . ZXA_TEAL . '" stroke-width="6" fill="none" stroke-linecap="round"/>' . zxa_t(140, $y, 30, $t, ZXA_INK); }
            $o .= '</g>';
            break;
        case 'report':
            $o .= '<g opacity=".95">' . zxa_doc(240, 160, 560, 600, -3, array(array('SAMPLE ID', .6), array('METHOD', .8), array('INSTRUMENT', .5), array('ACCEPTANCE', .7), array('RESULT', .4, '#BFE8DD'), array('ISSUED', .5)), 'LAB REPORT') . '</g>';
            foreach (array(array(980, 260, 'TRACEABLE SAMPLE'), array(980, 420, 'DOCUMENTED METHOD'), array(980, 580, 'QUALIFIED LABORATORY')) as $c) $o .= '<rect x="' . $c[0] . '" y="' . $c[1] . '" width="440" height="110" rx="24" fill="#123F40" stroke="#5CC8B8" stroke-width="3"/>' . zxa_t($c[0] + 34, $c[1] + 66, 24, $c[2], '#FFFFFF', 'font-weight="700" letter-spacing="2"');
            break;
        default:
            $o .= zxa_beads('GHKPVE', 300, 450, 1000, 60, $dark, $r, 46);
    }
    return $o . zxa_close($dark);
}
function zxa_ix($i) { return 10 + $i * 46; }
