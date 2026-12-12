<?php
/**
 * Holiday mode: a Santa hat on the header logo and gentle snowfall.
 * Appearance → Customize → Holiday Mode: Auto (Dec 1 – Jan 6), Always on, or Off.
 */
if (!defined('ABSPATH')) exit;

add_action('customize_register', function ($wp) {
    $wp->add_section('zx_holiday', array('title' => 'Holiday Mode', 'priority' => 30,
        'description' => 'Santa hat on the logo and falling snow. Auto shows them from December 1 to January 6.'));
    $wp->add_setting('zx_holiday_mode', array('default' => 'auto', 'type' => 'theme_mod', 'sanitize_callback' => function ($v) {
        return in_array($v, array('auto', 'on', 'off'), true) ? $v : 'auto';
    }));
    $wp->add_control('zx_holiday_mode', array('section' => 'zx_holiday', 'label' => 'Show holiday decorations', 'type' => 'radio',
        'choices' => array('auto' => 'Auto (Dec 1 – Jan 6)', 'on' => 'Always on', 'off' => 'Off')));
    $wp->add_setting('zx_holiday_snow', array('default' => true, 'type' => 'theme_mod', 'sanitize_callback' => 'wp_validate_boolean'));
    $wp->add_control('zx_holiday_snow', array('section' => 'zx_holiday', 'label' => 'Falling snow', 'type' => 'checkbox'));
    $wp->add_setting('zx_holiday_hat', array('default' => true, 'type' => 'theme_mod', 'sanitize_callback' => 'wp_validate_boolean'));
    $wp->add_control('zx_holiday_hat', array('section' => 'zx_holiday', 'label' => 'Santa hat on the logo', 'type' => 'checkbox'));
});

function zx_holiday_on() {
    $m = get_theme_mod('zx_holiday_mode', 'auto');
    if ($m === 'on') return true;
    if ($m === 'off') return false;
    $md = (int) wp_date('nd');            // e.g. 1205 for Dec 5, 104 for Jan 4
    return $md >= 1201 || $md <= 106;
}
function zx_holiday_hat_on() { return false; } // v1.62: clean logo for the obsidian look
function zx_holiday_snow_on() {
    return false; // v1.60: emerald particles replace the snow
    if (!zx_holiday_on() || !get_theme_mod('zx_holiday_snow', true)) return false;
    // keep checkout calm
    return !(function_exists('is_checkout') && is_checkout());
}

/** The hat, placed over the "Z" of the header logo. */
function zx_holiday_hat() {
    if (!zx_holiday_hat_on()) return '';
    return '<span class="zx-hat" aria-hidden="true"><svg viewBox="0 0 64 48" width="40" height="30">'
        . '<path d="M7 38 C12 14 30 2 46 8 C52 10 56 16 57 22 L50 26 C47 19 42 16 36 17 C27 19 21 28 19 38 Z" fill="#D7263D"/>'
        . '<path d="M46 8 C52 10 56 16 57 22 L50 26 C48 20 45 17 41 16 Z" fill="#A81830"/>'
        . '<rect x="3" y="34" width="34" height="11" rx="5.5" fill="#111312"/>'
        . '<circle cx="54" cy="27" r="6.5" fill="#111312"/></svg></span>';
}

/** Snow layer: pure CSS, no clicks blocked, off for people who reduce motion. */
add_action('wp_footer', function () {
    if (is_admin() || !zx_holiday_snow_on()) return;
    $out = '<style>#fx{display:none!important}</style><div class="zx-snow" aria-hidden="true">'; // snowflakes replace the white particles while it snows
    for ($i = 0; $i < 34; $i++) {
        $left = ($i * 37 + 11) % 100;             // spread across the width
        $dur = 14 + ($i * 11) % 13;               // 14–26 s fall
        $delay = ($i * 5) % 24;
        $op = 0.45 + (($i * 13) % 45) / 100;      // 0.45–0.89
        $sway = ($i % 2) ? 'zxSnowA' : 'zxSnowB';
        $fs = 14 + ($i * 7) % 19;                 // 14–32 px
        $out .= '<i class="zx-fl' . ($i >= 20 ? ' zx-sx' : '') . '" style="left:' . $left . '%;width:' . $fs . 'px;height:' . $fs . 'px;opacity:' . $op
            . ';animation:' . $sway . ' ' . $dur . 's linear -' . $delay . 's infinite"></i>'; // flake drawn by CSS background: one image, rasterised once
    }
    echo $out . '</div>';
}, 5);
