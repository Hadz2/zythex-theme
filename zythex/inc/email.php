<?php
if (!defined('ABSPATH')) exit;

/* ============================================================
   Zythex Labs branded email framework
   One layout for every email the site sends: partner emails,
   verification codes, WooCommerce emails (via the templates in
   woocommerce/emails/) and WordPress's own account emails.
   Table-based HTML with inline styles, an Outlook button, a dark
   layout that stays readable if a mail app inverts colors, and a
   plain-text version of every email.
   ============================================================ */

function zx_em_c($k) {
    $c = array(
        'page' => '#0B0B0B', 'panel' => '#191816', 'card' => '#1D1B19', 'well' => '#171514',
        'line' => '#211F1D', 'cardline' => '#2B2825', 'wellline' => '#312E2A', 'blue' => '#B9A285', 'link' => '#DBCEBD',
        'white' => '#FFFFFF', 'body' => '#D4D1CE', 'muted' => '#B1ADA8', 'faint' => '#858079', 'ok' => '#C4AE92',
    );
    return $c[$k];
}
function zx_em_font($head = false) {
    return $head ? "Gloock,Georgia,'Times New Roman',serif"
                 : "'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif";
}
function zx_em_img($file) { return get_template_directory_uri() . '/assets/img/email/' . $file; }
function zx_em_e($s) { return esc_html($s); }

/** Turn HTML into readable plain text (links become "text (url)"). */
function zx_em_h2t($html) {
    $h = preg_replace('#<(head|style|script|title)[^>]*>.*?</\1>#is', '', (string) $html);
    $h = preg_replace('#<!--.*?-->#s', '', $h);
    $h = preg_replace('#<img[^>]*alt=["\']([^"\']*)["\'][^>]*>#i', '$1', $h);
    $h = preg_replace('#<div[^>]*display:none[^>]*>.*?</div>#is', '', $h);
    $h = preg_replace_callback('#<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#is', function ($m) {
        $t = trim(wp_strip_all_tags($m[2])); $u = html_entity_decode($m[1]);
        return ($t === '' || $t === $u || $t === preg_replace('#^https?://#', '', $u)) ? $u : $t . ' (' . $u . ')';
    }, $h);
    $h = preg_replace('#<br\s*/?>#i', "\n", $h);
    $h = preg_replace('#</(p|div|h[1-6]|tr|li|table)>#i', "\n", $h);
    $h = preg_replace('#<li[^>]*>#i', '- ', $h);
    $h = html_entity_decode(wp_strip_all_tags($h), ENT_QUOTES, 'UTF-8');
    $h = preg_replace("/[ \t]+/", ' ', $h);
    $h = preg_replace("/ *\n */", "\n", $h);
    return trim(preg_replace("/\n{3,}/", "\n\n", $h));
}

/* ---------- Gmail dark-mode lock ----------
   Gmail's iPhone app flips the colors of every email in dark mode. Two things keep ours navy:
   1. Backgrounds also carry a same-color gradient image, which Gmail leaves alone.
   2. Text sits inside a pair of blend layers (zx-gs / zx-gd). Only Gmail matches the CSS that
      switches them on; there they undo Gmail's flip, so white text stays white.
   Every other mail app ignores both. Layers never nest; images and colored blocks stay outside. */
function zx_em_bg($k) { $c = zx_em_c($k); return 'background-color:' . $c . ';background-image:linear-gradient(' . $c . ',' . $c . ');'; }
$GLOBALS['zx_em_in_gb'] = false;
function zx_em_gb_open() { if ($GLOBALS['zx_em_in_gb']) return ''; $GLOBALS['zx_em_in_gb'] = true; return '<div class="zx-gs"><div class="zx-gd">'; }
function zx_em_gb_close() { if (!$GLOBALS['zx_em_in_gb']) return ''; $GLOBALS['zx_em_in_gb'] = false; return '</div></div>'; }
/** Wrap text in the blend layers (no-op if already inside them). */
function zx_em_gb($html) { if ($GLOBALS['zx_em_in_gb']) return $html; return zx_em_gb_open() . $html . zx_em_gb_close(); }
/** Run something that must sit outside the layers (buttons, colored blocks), reopening them after. */
function zx_em_gb_out($html) { $was = $GLOBALS['zx_em_in_gb']; return ($was ? zx_em_gb_close() : '') . $html . ($was ? zx_em_gb_open() : ''); }
/** Text color class, so Gmail gets a neutral version of the same shade. */
function zx_em_tc($hex) {
    $m = array(zx_em_c('white') => 'zx-tw', zx_em_c('body') => 'zx-tb', zx_em_c('muted') => 'zx-tm', zx_em_c('faint') => 'zx-tf');
    $hex = strtoupper($hex); return isset($m[$hex]) ? $m[$hex] : 'zx-tb';
}
/** A box with a 1px edge made of background (Gmail flips borders, not gradient backgrounds). */
function zx_em_box($inner, $bg = 'card', $edge = 'cardline', $r = 14, $pad = '20px 22px', $margin = '0', $tdcls = '') {
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . zx_em_c($edge) . '" style="' . zx_em_bg($edge) . 'border-radius:' . $r . 'px;margin:' . $margin . ';"><tr><td style="padding:1px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="zx-card" bgcolor="' . zx_em_c($bg) . '" style="' . zx_em_bg($bg) . 'border-radius:' . ($r - 1) . 'px;"><tr><td' . ($tdcls ? ' class="' . $tdcls . '"' : '') . ' style="padding:' . $pad . ';">'
        . $inner . '</td></tr></table></td></tr></table>';
}

/* ---------- pieces ---------- */
function zx_em_p($html, $align = 'left', $size = 16, $color = '') {
    $color = $color ? $color : zx_em_c('body');
    return zx_em_gb('<p class="' . zx_em_tc($color) . '" style="margin:0 0 16px;font-family:' . zx_em_font() . ';font-size:' . (int) $size . 'px;line-height:' . round($size * 1.6) . 'px;color:' . $color . ';text-align:' . $align . ';">' . $html . '</p>');
}
function zx_em_label($t, $align = 'left', $wrap = true) {
    $h = '<p class="zx-tm" style="margin:0 0 10px;font-family:' . zx_em_font() . ';font-size:12px;line-height:16px;font-weight:600;letter-spacing:1.6px;text-transform:uppercase;color:' . zx_em_c('muted') . ';text-align:' . $align . ';">' . zx_em_e($t) . '</p>';
    return $wrap ? zx_em_gb($h) : $h;
}
function zx_em_button($label, $url) {
    $u = esc_url($url); $l = zx_em_e($label);
    return zx_em_gb_out('<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td align="center" style="padding:8px 0 8px;">'
        . '<!--[if mso]><v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="' . $u . '" style="height:54px;v-text-anchor:middle;width:320px;" arcsize="20%" stroke="f" fillcolor="' . zx_em_c('blue') . '"><w:anchorlock/><center style="color:#ffffff;font-family:Arial,sans-serif;font-size:16px;font-weight:bold;">' . $l . '</center></v:roundrect><![endif]-->'
        . '<!--[if !mso]><!-- --><a href="' . $u . '" class="zx-btn" style="display:inline-block;min-width:240px;' . zx_em_bg('blue') . 'border-radius:12px;padding:17px 32px;font-family:' . zx_em_font() . ';font-size:16px;line-height:20px;font-weight:600;color:#ffffff;text-decoration:none;text-align:center;mso-hide:all;">'
        . '<span class="zx-gs" style="display:block;"><span class="zx-gd zx-tw" style="display:block;color:#ffffff;">' . $l . '</span></span></a><!--<![endif]-->'
        . '</td></tr></table>');
}
function zx_em_spacer($h) { return '<div style="height:' . (int) $h . 'px;line-height:' . (int) $h . 'px;font-size:1px;">&nbsp;</div>'; }
function zx_em_mono($size, $ls, $text, $extra = '') {
    return zx_em_gb('<div class="zx-tw" style="font-family:\'SF Mono\',Menlo,Consolas,\'Courier New\',monospace;font-size:' . $size . 'px;line-height:' . ($size + 6) . 'px;font-weight:700;letter-spacing:' . $ls . 'px;color:#FFFFFF;' . $extra . '">' . $text . '</div>');
}

/** One section of an email. Types: text, cards, code, bigcode, button, bullets, note, rows, raw, divider. */
function zx_em_section($s) {
    $t = isset($s['type']) ? $s['type'] : 'text';
    $C = 'zx_em_c';
    switch ($t) {
        case 'text':
            $h = $s['html'];
            if (strpos($h, '<p') === false) return zx_em_p($h, isset($s['align']) ? $s['align'] : 'left');
            return strpos($h, 'zx-gs') !== false ? $h : zx_em_gb('<div class="zx-tb" style="font-family:' . zx_em_font() . ';">' . $h . '</div>');
        case 'divider':
            return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td style="padding:8px 0 24px;"><div style="height:1px;line-height:1px;font-size:1px;' . zx_em_bg('line') . '">&nbsp;</div></td></tr></table>';
        case 'cards':
            $items = $s['items']; $n = count($items);
            $out = '<div class="zx-cols" style="font-size:0;text-align:center;margin:0 0 20px;"><!--[if mso]><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><![endif]-->';
            foreach ($items as $i => $it) {
                $inner = zx_em_gb(zx_em_label($it[0], 'left', false)
                    . '<p class="zx-tw" style="margin:0;font-family:' . zx_em_font(true) . ';font-size:34px;line-height:40px;font-weight:700;letter-spacing:-0.5px;color:' . $C('white') . ';">' . zx_em_e($it[1]) . '</p>'
                    . (!empty($it[2]) ? '<p class="zx-tm" style="margin:6px 0 0;font-family:' . zx_em_font() . ';font-size:13px;line-height:19px;color:' . $C('muted') . ';">' . zx_em_e($it[2]) . '</p>' : ''));
                $out .= '<!--[if mso]><td width="' . floor(100 / $n) . '%" valign="top" style="padding:0 ' . ($i < $n - 1 ? '6' : '0') . 'px 0 ' . ($i > 0 ? '6' : '0') . 'px;"><![endif]-->'
                    . '<div class="zx-col" style="display:inline-block;width:100%;max-width:' . ($n > 1 ? 250 : 516) . 'px;vertical-align:top;margin:0 ' . ($i < $n - 1 ? '5px' : '0') . ' 0 ' . ($i > 0 ? '5px' : '0') . ';text-align:left;">'
                    . zx_em_box($inner, 'card', 'cardline', 14, '20px 22px 22px')
                    . '</div><!--[if mso]></td><![endif]-->';
            }
            return $out . '<!--[if mso]></tr></table><![endif]--></div>';
        case 'code':
            $o = zx_em_label($s['label'])
                . zx_em_box(zx_em_mono(26, 3, zx_em_e($s['code']), 'text-align:center;'), 'well', 'wellline', 12, '16px 12px');
            if (!empty($s['link'])) {
                $o .= zx_em_spacer(18) . zx_em_label(isset($s['link_label']) ? $s['link_label'] : 'Your link')
                    . zx_em_box(zx_em_gb('<div style="font-family:\'SF Mono\',Menlo,Consolas,\'Courier New\',monospace;font-size:14px;line-height:20px;word-break:break-all;"><a href="' . esc_url($s['link']) . '" class="zx-tl" style="color:' . $C('link') . ';text-decoration:none;">' . zx_em_e($s['link']) . '</a></div>'), 'well', 'wellline', 12, '14px 16px');
            }
            if (!empty($s['hint'])) $o .= zx_em_gb('<p class="zx-tm" style="margin:12px 0 0;font-family:' . zx_em_font() . ';font-size:13px;line-height:19px;color:' . $C('muted') . ';">' . zx_em_e($s['hint']) . '</p>');
            return zx_em_box($o, 'card', 'cardline', 14, '22px 24px 24px', '0 0 24px', 'zx-pad-s');
        case 'bigcode':
            return zx_em_box(zx_em_mono(38, 10, zx_em_e($s['code']), 'text-align:center;'), 'well', 'wellline', 14, '22px 12px', '4px 0 20px');
        case 'button':
            return zx_em_button($s['label'], $s['url']) . zx_em_spacer(16);
        case 'bullets':
            $o = (!empty($s['title']) ? zx_em_gb('<p class="zx-tw" style="margin:0 0 12px;font-family:' . zx_em_font(true) . ';font-size:17px;line-height:24px;font-weight:600;color:' . $C('white') . ';">' . zx_em_e($s['title']) . '</p>') : '')
                . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;">';
            foreach ($s['items'] as $it) $o .= '<tr><td width="22" valign="top" style="padding:9px 0 0;"><div style="width:7px;height:7px;border-radius:4px;' . zx_em_bg('blue') . 'font-size:1px;line-height:1px;">&nbsp;</div></td><td valign="top" style="padding:0 0 10px;">' . zx_em_gb('<div class="zx-tb" style="font-family:' . zx_em_font() . ';font-size:15px;line-height:24px;color:' . $C('body') . ';">' . $it . '</div>') . '</td></tr>';
            return $o . '</table>';
        case 'note':
            $o = (!empty($s['title']) ? '<p class="zx-tw" style="margin:0 0 12px;font-family:' . zx_em_font(true) . ';font-size:16px;line-height:22px;font-weight:600;color:' . $C('white') . ';">' . zx_em_e($s['title']) . '</p>' : '');
            if (!empty($s['items'])) foreach ($s['items'] as $it) $o .= '<p class="zx-tb" style="margin:0 0 10px;font-family:' . zx_em_font() . ';font-size:14px;line-height:21px;color:' . $C('body') . ';">&#8212;&nbsp;&nbsp;' . $it . '</p>';
            if (!empty($s['html'])) $o .= '<div class="zx-tb" style="font-family:' . zx_em_font() . ';font-size:14px;line-height:21px;color:' . $C('body') . ';padding:0 0 10px;">' . $s['html'] . '</div>';
            return zx_em_box(zx_em_gb($o), 'card', 'cardline', 14, '20px 22px 12px', '4px 0 8px', 'zx-pad-s');
        case 'rows':
            $o = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">';
            $last = count($s['items']) - 1;
            foreach (array_values($s['items']) as $i => $r) {
                $o .= '<tr><td style="padding:14px 20px;">' . zx_em_gb('<div class="zx-tm" style="font-family:' . zx_em_font() . ';font-size:14px;line-height:20px;color:' . $C('muted') . ';">' . zx_em_e($r[0]) . '</div>') . '</td>'
                    . '<td align="right" style="padding:14px 20px;">' . zx_em_gb('<div class="zx-tw" style="font-family:' . zx_em_font() . ';font-size:15px;line-height:20px;font-weight:600;color:' . $C('white') . ';word-break:break-word;text-align:right;">' . $r[1] . '</div>') . '</td></tr>';
                if ($i < $last) $o .= '<tr><td colspan="2" style="padding:0;"><div style="height:1px;line-height:1px;font-size:1px;' . zx_em_bg('line') . '">&nbsp;</div></td></tr>';
            }
            return zx_em_box($o . '</table>', 'card', 'cardline', 14, '0', '0 0 22px');
        case 'raw':
            return $s['html'];
    }
    return '';
}

function zx_em_section_text($s) {
    $t = isset($s['type']) ? $s['type'] : 'text';
    switch ($t) {
        case 'text': case 'raw': return zx_em_h2t($s['html']);
        case 'cards': $o = array(); foreach ($s['items'] as $it) $o[] = $it[0] . ': ' . $it[1] . (!empty($it[2]) ? ' (' . $it[2] . ')' : ''); return implode("\n", $o);
        case 'code': return $s['label'] . ': ' . $s['code'] . (!empty($s['link']) ? "\n" . (isset($s['link_label']) ? $s['link_label'] : 'Your link') . ': ' . $s['link'] : '');
        case 'bigcode': return 'Code: ' . $s['code'];
        case 'button': return $s['label'] . ': ' . $s['url'];
        case 'bullets': return (!empty($s['title']) ? $s['title'] . "\n" : '') . implode("\n", array_map(function ($x) { return '- ' . zx_em_h2t($x); }, $s['items']));
        case 'note': return (!empty($s['title']) ? strtoupper($s['title']) . "\n" : '') . (!empty($s['items']) ? implode("\n", array_map(function ($x) { return '- ' . zx_em_h2t($x); }, $s['items'])) : '') . (!empty($s['html']) ? zx_em_h2t($s['html']) : '');
        case 'rows': return implode("\n", array_map(function ($r) { return $r[0] . ': ' . zx_em_h2t($r[1]); }, $s['items']));
    }
    return '';
}

/* ---------- frame ---------- */
/** CSS that only Gmail matches (it puts a <u> right before the email body). */
function zx_em_gmail_css() {
    $g = 'u + .body ';
    $wc = array('p', 'td', 'th', 'li', 'div', 'span', 'address', 'small');
    $wcs = implode(',', array_map(function ($e) use ($g) { return $g . '.zx-wc .zx-gd ' . $e; }, $wc));
    return $g . '.zx-gs{background-color:#000000!important;mix-blend-mode:screen!important}'
        . $g . '.zx-gd{background-color:#000000!important;mix-blend-mode:difference!important}'
        . $g . '.zx-tw{color:#FFFFFF!important}' . $g . '.zx-tb{color:#CFCECD!important}' . $g . '.zx-tm{color:#A4ABA6!important}' . $g . '.zx-tf{color:#7C847F!important}' . $g . '.zx-te{color:#D7D6D5!important}'
        . $g . '.zx-gd a{color:#FFFFFF!important}' . $g . '.zx-gd a.zx-tm{color:#A4ABA6!important}' . $g . '.zx-gd a.zx-tf{color:#7C847F!important}'
        /* WooCommerce content: neutral shades and gray-blue tables, so the flip and un-flip land on the same colors */
        . $wcs . '{color:#CFCECD!important}'
        . $g . '.zx-wc .zx-gd h2,' . $g . '.zx-wc .zx-gd h3,' . $g . '.zx-wc .zx-gd strong,' . $g . '.zx-wc .zx-gd b,' . $g . '.zx-wc .zx-gd tfoot td,' . $g . '.zx-wc .zx-gd .order_item td{color:#FFFFFF!important}'
        . $g . '.zx-wc .zx-gd thead th,' . $g . '.zx-wc .zx-gd tfoot th,' . $g . '.zx-wc .zx-gd .wc-item-meta,' . $g . '.zx-wc .zx-gd small{color:#A4ABA6!important}'
        . $g . '.zx-wc .zx-gd table.td,' . $g . '.zx-wc .zx-gd address{background-color:#191816!important;border-color:rgba(255,255,255,.12)!important}'
        . $g . '.zx-wc .zx-gd table.td td,' . $g . '.zx-wc .zx-gd table.td th{border-color:rgba(255,255,255,.12)!important}';
}

function zx_email_open($o) {
    $C = 'zx_em_c';
    $GLOBALS['zx_em_in_gb'] = false;
    $title = isset($o['title']) ? $o['title'] : '';
    $pre = isset($o['preheader']) ? $o['preheader'] : '';
    $h = '<!DOCTYPE html><html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office"><head>'
        . '<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta http-equiv="X-UA-Compatible" content="IE=edge">'
        . '<meta name="x-apple-disable-message-reformatting"><meta name="format-detection" content="telephone=no,address=no,email=no,date=no,url=no">'
        . '<meta name="color-scheme" content="dark"><meta name="supported-color-schemes" content="dark">'
        . '<title>' . zx_em_e($title ? $title : get_bloginfo('name')) . '</title>'
        . '<!--[if mso]><noscript><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript><style>body,table,td,p,a,h1,h2,h3,span,div{font-family:Arial,Helvetica,sans-serif!important}</style><![endif]-->'
        . '<!--[if !mso]><!--><link href="https://fonts.googleapis.com/css2?family=Gloock&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"><!--<![endif]-->'
        . '<style>'
        . ':root{color-scheme:dark;supported-color-schemes:dark}'
        . 'body{margin:0!important;padding:0!important;width:100%!important;background-color:' . $C('page') . ';-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%}'
        . 'table{border-collapse:separate;mso-table-lspace:0;mso-table-rspace:0}img{border:0;outline:none;text-decoration:none;-ms-interpolation-mode:bicubic;display:block}'
        . 'a[x-apple-data-detectors]{color:inherit!important;text-decoration:none!important}'
        . '@media screen and (max-width:620px){.zx-wrap{width:100%!important}.zx-px{padding-left:16px!important;padding-right:16px!important}.zx-in{padding:30px 22px 26px!important}.zx-col{max-width:100%!important;margin:0 0 12px!important}.zx-btn{display:block!important;min-width:0!important}.zx-h1{font-size:27px!important;line-height:33px!important}.zx-pad-s{padding:18px 16px 18px!important}.zx-wc td,.zx-wc th{padding:10px 8px!important}}'
        /* Outlook.com dark mode keeps our colors */
        . '[data-ogsc] .zx-tw{color:#FFFFFF!important}[data-ogsc] .zx-tb{color:' . $C('body') . '!important}[data-ogsb] .zx-page{background-color:' . $C('page') . '!important}[data-ogsb] .zx-panel{background-color:' . $C('panel') . '!important}[data-ogsb] .zx-card{background-color:' . $C('card') . '!important}'
        . '@media screen{' . zx_em_gmail_css() . '}'
        . (isset($o['css']) ? $o['css'] : '')
        . '</style></head>'
        . '<body class="body zx-page" style="margin:0;padding:0;' . zx_em_bg('page') . '" bgcolor="' . $C('page') . '">'
        . '<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:' . $C('page') . ';opacity:0;">' . zx_em_e($pre) . str_repeat('&#8199;&#847; ', 40) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="zx-page" bgcolor="' . $C('page') . '" style="' . zx_em_bg('page') . '"><tr><td align="center" class="zx-px" style="padding:0 20px;">'
        . '<!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" align="center"><tr><td><![endif]-->'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" class="zx-wrap" style="width:600px;max-width:600px;margin:0 auto;">'
        /* header */
        . '<tr><td align="center" style="padding:34px 0 10px;"><a href="' . esc_url(home_url('/')) . '" style="text-decoration:none;"><img src="' . esc_url(zx_em_img('logo.png')) . '" width="200" height="73" alt="Zythex Labs" style="display:block;width:200px;height:auto;max-width:200px;border:0;color:#FFFFFF;font-family:Arial,sans-serif;font-size:24px;font-weight:bold;"></a></td></tr>'
        . (!empty($o['eyebrow']) ? '<tr><td align="center" style="padding:2px 0 18px;font-family:' . zx_em_font() . ';font-size:12px;line-height:16px;font-weight:600;letter-spacing:2.4px;text-transform:uppercase;color:' . $C('link') . ';">' . zx_em_gb('<div class="zx-te" style="color:' . $C('link') . ';text-align:center;">' . zx_em_e($o['eyebrow']) . '</div>') . '</td></tr>' : '')
        . '<tr><td align="center" style="padding:0 0 26px;"><table role="presentation" width="96" cellpadding="0" cellspacing="0" border="0" align="center"><tr><td height="2" bgcolor="' . $C('blue') . '" style="height:2px;line-height:2px;font-size:1px;' . zx_em_bg('blue') . '">&nbsp;</td></tr></table></td></tr>'
        /* panel: 1px edge made of background, then the panel itself */
        . '<tr><td bgcolor="' . $C('line') . '" style="' . zx_em_bg('line') . 'border-radius:20px;padding:1px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="zx-panel" bgcolor="' . $C('panel') . '" style="' . zx_em_bg('panel') . 'border-radius:19px;"><tr><td class="zx-in" style="padding:40px 40px 32px;">';
    if (!empty($o['icon'])) $h .= '<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center"><tr><td style="padding:0 0 20px;"><img src="' . esc_url(zx_em_img('icon-' . $o['icon'] . '.png')) . '" width="64" height="64" alt="" style="display:block;width:64px;height:64px;border:0;"></td></tr></table>';
    if ($title !== '') $h .= zx_em_gb('<h1 class="zx-h1 zx-tw" style="margin:0 0 14px;font-family:' . zx_em_font(true) . ';font-size:32px;line-height:38px;font-weight:700;letter-spacing:-0.6px;color:' . $C('white') . ';text-align:' . (isset($o['align']) ? $o['align'] : 'center') . ';">' . zx_em_e($title) . '</h1>');
    if (!empty($o['intro'])) $h .= '<div style="padding:0 0 10px;">' . zx_em_p($o['intro'], isset($o['align']) ? $o['align'] : 'center', 16) . '</div>';
    return $h;
}

function zx_email_close($o) {
    $C = 'zx_em_c';
    $ruo = isset($o['ruo']) ? $o['ruo'] : 'Zythex Labs products are supplied strictly for laboratory research use only. They are not drugs, foods, dietary supplements or cosmetics, and are not for human or veterinary use.';
    $link = function ($u, $t) use ($C) { return '<a href="' . esc_url($u) . '" class="zx-tm" style="color:' . $C('muted') . ';text-decoration:underline;">' . zx_em_e($t) . '</a>'; };
    $l1 = array($link(zx_url('shop'), 'Shop'), $link(zx_url('lab'), 'Lab Results'), $link(zx_url('account'), 'My Account'));
    if (!empty($o['partner'])) $l1[] = $link(zx_url('partner-dash'), 'Partner Dashboard');
    $l1[] = $link(zx_url('contact'), 'Support');
    $l2 = array($link(zx_url('terms'), 'Terms'), $link(zx_url('privacy'), 'Privacy'), $link(zx_url('ruo'), 'Research-Use Policy'));
    $sep = '<span class="zx-tf" style="color:' . $C('faint') . ';">&nbsp;&nbsp;&middot;&nbsp;&nbsp;</span>';
    $host = wp_parse_url(home_url('/'), PHP_URL_HOST);
    $f = 'font-family:' . zx_em_font() . ';';
    return zx_em_gb_close() . '</td></tr></table></td></tr>'
        . '<tr><td style="padding:26px 24px 0;">' . zx_em_gb('<div class="zx-tf" style="' . $f . 'font-size:12px;line-height:19px;color:' . $C('faint') . ';text-align:center;">' . zx_em_e($ruo) . '</div>') . '</td></tr>'
        . '<tr><td align="center" style="padding:18px 10px 0;">' . zx_em_gb('<div class="zx-tm" style="' . $f . 'font-size:13px;line-height:22px;color:' . $C('muted') . ';text-align:center;">' . implode($sep, $l1) . '<br>' . implode($sep, $l2) . '</div>') . '</td></tr>'
        . '<tr><td align="center" style="padding:16px 10px 40px;">' . zx_em_gb('<div class="zx-tf" style="' . $f . 'font-size:12px;line-height:19px;color:' . $C('faint') . ';text-align:center;">'
        . (!empty($o['reason']) ? zx_em_e($o['reason']) . '<br>' : '')
        . 'Zythex Labs LLC &middot; Illinois, United States &middot; <a href="' . esc_url(home_url('/')) . '" class="zx-tf" style="color:' . $C('faint') . ';text-decoration:none;">' . zx_em_e($host) . '</a></div>') . '</td></tr>'
        . '</table><!--[if mso]></td></tr></table><![endif]--></td></tr></table></body></html>';
}

/** Build a full email. Returns array('html' => ..., 'text' => ...). */
function zx_email_build($o) {
    $html = zx_email_open($o);
    $txt = array('ZYTHEX LABS' . (!empty($o['eyebrow']) ? ' - ' . strtoupper($o['eyebrow']) : ''), str_repeat('=', 32));
    if (!empty($o['title'])) $txt[] = $o['title'];
    if (!empty($o['intro'])) $txt[] = zx_em_h2t($o['intro']);
    foreach ((array) (isset($o['sections']) ? $o['sections'] : array()) as $s) { $html .= zx_em_section($s); $t = zx_em_section_text($s); if ($t !== '') $txt[] = $t; }
    $html .= zx_email_close($o);
    $txt[] = '--';
    $txt[] = isset($o['ruo']) ? $o['ruo'] : 'Zythex Labs products are supplied strictly for laboratory research use only. They are not drugs, foods, dietary supplements or cosmetics, and are not for human or veterinary use.';
    $txt[] = 'Shop: ' . zx_url('shop') . "\nLab Results: " . zx_url('lab') . "\nMy Account: " . zx_url('account') . (!empty($o['partner']) ? "\nPartner Dashboard: " . zx_url('partner-dash') : '') . "\nSupport: " . zx_url('contact');
    if (!empty($o['reason'])) $txt[] = $o['reason'];
    $txt[] = 'Zythex Labs LLC, Illinois, United States';
    return array('html' => $html, 'text' => implode("\n\n", $txt));
}

/* ---------- sending ---------- */
$GLOBALS['zx_em_alt'] = null;
/** Send a branded email with a plain-text version attached. */
function zx_mail($to, $subject, $o, $headers = array()) {
    $o['title'] = isset($o['title']) ? $o['title'] : $subject;
    $m = zx_email_build($o);
    $GLOBALS['zx_em_alt'] = $m['text'];
    $headers = array_merge((array) $headers, array('Content-Type: text/html; charset=UTF-8', 'X-ZX-Branded: 1'));
    $ok = wp_mail($to, $subject, $m['html'], $headers);
    $GLOBALS['zx_em_alt'] = null;
    return $ok;
}
/* Every HTML email gets a plain-text version (ours, WooCommerce's, anything else). */
add_action('phpmailer_init', function ($pm) {
    if (!empty($GLOBALS['zx_em_alt'])) { $pm->AltBody = $GLOBALS['zx_em_alt']; return; }
    if ($pm->ContentType === 'text/html' && trim((string) $pm->AltBody) === '' && $pm->Body !== '') $pm->AltBody = zx_em_h2t($pm->Body);
}, 99);

/* WordPress's own plain-text emails (email change, password changed, new user, admin notices)
   get the same branded frame. HTML emails and anything already branded are left alone. */
add_filter('wp_mail', function ($a) {
    $hdr = is_array($a['headers']) ? implode("\n", $a['headers']) : (string) $a['headers'];
    if (stripos($hdr, 'X-ZX-Branded') !== false || stripos($hdr, 'text/html') !== false || stripos($hdr, 'multipart/') !== false) return $a;
    $msg = (string) $a['message'];
    if ($msg === '' || preg_match('#<(html|body|table|p|div|br)\b#i', $msg)) return $a;
    $site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
    $title = trim(preg_replace('/^\[' . preg_quote($site, '/') . '\]\s*/', '', (string) $a['subject']));
    $clean = preg_replace('/<(https?:\/\/[^>\s]+)>/', '$1', $msg);
    $body = make_clickable(nl2br(esc_html(trim($clean))));
    $body = preg_replace('#<a href=#', '<a style="color:' . zx_em_c('link') . ';word-break:break-all;" href=', $body);
    $m = zx_email_build(array('eyebrow' => 'Account', 'icon' => 'user', 'title' => $title, 'align' => 'left',
        'sections' => array(array('type' => 'raw', 'html' => zx_em_gb('<div class="zx-tb" style="font-family:' . zx_em_font() . ';font-size:15px;line-height:24px;color:' . zx_em_c('body') . ';">' . $body . '</div>') . zx_em_spacer(8)))));
    $GLOBALS['zx_em_alt'] = $clean;
    add_action('wp_mail_succeeded', function () { $GLOBALS['zx_em_alt'] = null; });
    add_action('wp_mail_failed', function () { $GLOBALS['zx_em_alt'] = null; });
    $h = is_array($a['headers']) ? $a['headers'] : array_filter(explode("\n", str_replace("\r\n", "\n", $hdr)));
    $h[] = 'Content-Type: text/html; charset=UTF-8';
    $a['headers'] = $h;
    $a['message'] = $m['html'];
    return $a;
}, 20);

/* ---------- the site's own emails ---------- */
function zx_em_guidelines() {
    return array('type' => 'note', 'title' => 'Partner guidelines', 'items' => array(
        'Describe products only as research materials for laboratory use.',
        'Disclose that you are a partner in every post, video or message (for example, #ad).',
        'No dosing, injection or use instructions, and no claims about effects on people or animals.',
        'No before-and-after content or personal results, and nothing aimed at anyone under 21.',
    ));
}

/** Partner approval email. All values come from the partner record and current program settings. */
function zx_em_partner_welcome($a) {
    $first = strtok((string) $a->name, ' ');
    $rate = function_exists('zx_aff_tier_for') ? (int) zx_aff_tier_for(zx_aff_sales30($a->id))['r'] : (int) zx_aff_tiers()[0]['r'];
    $pct = (int) zx_aff_cfg('customer_pct');
    return array(
        'subject' => 'Welcome to the Zythex Labs partner program',
        'o' => array(
            'eyebrow' => 'Partner Program', 'icon' => 'check', 'partner' => true,
            'title' => 'Welcome to the team.',
            'preheader' => 'You’re approved. Your code ' . $a->code . ' is live and earns ' . $rate . '% on every eligible order.',
            'intro' => 'Hi ' . zx_em_e($first) . ', your Zythex Labs partner account is approved and live. Your personal code and link are ready to share right now.',
            'reason' => 'You’re receiving this because you joined the Zythex Labs partner program.',
            'sections' => array(
                array('type' => 'cards', 'items' => array(
                    array('Your commission', $rate . '%', 'on every eligible order'),
                    array('Audience discount', $pct . '% off', 'with your code at checkout'),
                )),
                array('type' => 'code', 'label' => 'Your referral code', 'code' => $a->code, 'link_label' => 'Your referral link', 'link' => zx_aff_link($a),
                    'hint' => 'Visitors who use your link are credited to you for ' . (int) zx_aff_cfg('cookie_days') . ' days.'),
                array('type' => 'button', 'label' => 'Access Partner Dashboard', 'url' => zx_url('partner-dash')),
                array('type' => 'bullets', 'title' => 'Your dashboard shows', 'items' => array(
                    'Live earnings, referred orders and link clicks',
                    'Your balance, with progress toward the $' . (int) zx_aff_cfg('min_payout') . ' monthly payout minimum',
                    'A link builder for any product, ready-made captions, and your payout settings',
                )),
                array('type' => 'text', 'html' => zx_em_p('Commissions confirm ' . (int) zx_aff_cfg('confirm_days') . ' days after an order, as long as it isn’t refunded, and are paid monthly.', 'left', 14, zx_em_c('muted'))),
                zx_em_guidelines(),
            ),
        ),
    );
}

/* WooCommerce's CSS inliner drops rules that only Gmail or Outlook.com match, so add them back after it runs. */
function zx_em_wc_finish($html) {
    if (strpos($html, 'zx-gs') === false || strpos($html, 'u + .body .zx-gs') !== false) return $html;
    $css = '<style>[data-ogsc] .zx-tw{color:#FFFFFF!important}[data-ogsc] .zx-tb{color:' . zx_em_c('body') . '!important}[data-ogsb] .zx-page{background-color:' . zx_em_c('page') . '!important}[data-ogsb] .zx-panel{background-color:' . zx_em_c('panel') . '!important}[data-ogsb] .zx-card{background-color:' . zx_em_c('card') . '!important}@media screen{' . zx_em_gmail_css() . '}</style>';
    return stripos($html, '</head>') !== false ? preg_replace('#</head>#i', $css . '</head>', $html, 1) : $css . $html;
}
add_filter('woocommerce_mail_content', 'zx_em_wc_finish', 20);

/* WooCommerce doesn't always pass the email object to the header/footer templates, so remember it here. */
add_action('woocommerce_email_header', function ($heading, $email = null) { if (is_object($email)) $GLOBALS['zx_cur_email'] = $email; }, 1, 2);
