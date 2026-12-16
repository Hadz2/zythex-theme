<?php
/**
 * Research Library analytics.
 * - First-party reader counts (off until switched on in SEO Settings): views, readers (first view per browser),
 *   reading time, referrer type and library searches. No cookies; IP addresses are only hashed briefly for rate limiting.
 * - Google Search Console (clicks, impressions, CTR, position) once a property and service-account key are saved.
 * Nothing is estimated: empty data shows as empty.
 */
defined('ABSPATH') || exit;

function zxl_tracking_on() { return (bool) get_option('zxl_track', 0); }
/** Popularity sorting appears only once enough real views exist to rank by. */
function zxl_has_popularity() { return zxl_tracking_on() && (int) get_option('zxl_views_total', 0) >= 100; }

function zxl_is_bot() {
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
    return $ua === '' || preg_match('/bot|crawl|spider|slurp|preview|monitor|headless|lighthouse|pingdom|curl|wget|python|fetch/i', $ua);
}

function zxl_ajax_hit() {
    nocache_headers();
    if (!zxl_tracking_on() || zxl_is_bot()) wp_send_json(array('ok' => false));
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $rk = 'zxl_rl_' . substr(hash('sha256', $ip . wp_salt('nonce') . gmdate('YmdH')), 0, 20);
    $n = (int) get_transient($rk);
    if ($n > 60) wp_send_json(array('ok' => false));
    set_transient($rk, $n + 1, HOUR_IN_SECONDS);

    $kind = isset($_POST['k']) ? sanitize_key($_POST['k']) : '';
    $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    if ($kind === 'search') {
        $q = strtolower(trim(sanitize_text_field(wp_unslash($_POST['q'] ?? ''))));
        $q = mb_substr(preg_replace('/\s+/', ' ', $q), 0, 60);
        if (mb_strlen($q) < 2) wp_send_json(array('ok' => false));
        $all = (array) get_option('zxl_searches', array());
        $all[$q] = (isset($all[$q]) ? (int) $all[$q] : 0) + 1;
        arsort($all); $all = array_slice($all, 0, 300, true);
        update_option('zxl_searches', $all, false);
        wp_send_json(array('ok' => true));
    }
    $p = $id ? get_post($id) : null;
    if (!$p || $p->post_type !== 'zx_article' || $p->post_status !== 'publish') wp_send_json(array('ok' => false));
    if ($kind === 'view') {
        update_post_meta($id, 'zxl_views', (int) get_post_meta($id, 'zxl_views', true) + 1);
        if (!empty($_POST['first'])) update_post_meta($id, 'zxl_uniq', (int) get_post_meta($id, 'zxl_uniq', true) + 1);
        $src = sanitize_key($_POST['src'] ?? 'other');
        if (!in_array($src, array('search', 'social', 'direct', 'internal', 'ai', 'other'), true)) $src = 'other';
        $s = (array) get_post_meta($id, 'zxl_src', true); $s[$src] = (isset($s[$src]) ? (int) $s[$src] : 0) + 1;
        update_post_meta($id, 'zxl_src', $s);
        update_option('zxl_views_total', (int) get_option('zxl_views_total', 0) + 1, false);
        $d = (array) get_option('zxl_daily', array()); $k = gmdate('Y-m-d'); $d[$k] = (isset($d[$k]) ? (int) $d[$k] : 0) + 1;
        ksort($d); $d = array_slice($d, -90, 90, true); update_option('zxl_daily', $d, false);
    } elseif ($kind === 'time') {
        $sec = min(1800, max(0, (int) ($_POST['s'] ?? 0)));
        if ($sec >= 3) {
            update_post_meta($id, 'zxl_time', (int) get_post_meta($id, 'zxl_time', true) + $sec);
            update_post_meta($id, 'zxl_reads', (int) get_post_meta($id, 'zxl_reads', true) + 1);
        }
    }
    wp_send_json(array('ok' => true));
}
add_action('wp_ajax_zxl_hit', 'zxl_ajax_hit');
add_action('wp_ajax_nopriv_zxl_hit', 'zxl_ajax_hit');

/* ---------------------------------------------------------------- Search Console */

function zxl_b64u($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

/** OAuth token for the saved service account, or WP_Error. */
function zxl_gsc_token() {
    $key = get_option('zxl_gsc_key');
    if (!is_array($key) || empty($key['private_key'])) return new WP_Error('nokey', 'No service-account key saved.');
    $tok = get_transient('zxl_gsc_tok');
    if ($tok) return $tok;
    $now = time();
    $head = zxl_b64u(wp_json_encode(array('alg' => 'RS256', 'typ' => 'JWT')));
    $claim = zxl_b64u(wp_json_encode(array('iss' => $key['client_email'], 'scope' => 'https://www.googleapis.com/auth/webmasters.readonly', 'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600)));
    $sig = '';
    if (!openssl_sign($head . '.' . $claim, $sig, $key['private_key'], 'sha256WithRSAEncryption')) return new WP_Error('sign', 'The saved key could not sign a request.');
    $r = wp_remote_post('https://oauth2.googleapis.com/token', array('timeout' => 15, 'body' => array('grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $head . '.' . $claim . '.' . zxl_b64u($sig))));
    if (is_wp_error($r)) return $r;
    $j = json_decode(wp_remote_retrieve_body($r), true);
    if (empty($j['access_token'])) return new WP_Error('token', 'Google did not issue a token: ' . (isset($j['error_description']) ? $j['error_description'] : wp_remote_retrieve_response_code($r)));
    set_transient('zxl_gsc_tok', $j['access_token'], 3000);
    return $j['access_token'];
}

/** Last 28 days of Search Console data for /learn/ pages: totals and top pages. Cached for 6 hours. */
function zxl_gsc_data() {
    $site = trim((string) get_option('zxl_gsc_site', ''));
    if ($site === '') return new WP_Error('nosite', 'No Search Console property saved.');
    $c = get_transient('zxl_gsc');
    if (is_array($c)) return $c;
    $tok = zxl_gsc_token();
    if (is_wp_error($tok)) return $tok;
    $end = gmdate('Y-m-d', strtotime('-2 days')); $start = gmdate('Y-m-d', strtotime('-30 days'));
    $url = 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode($site) . '/searchAnalytics/query';
    $filter = array(array('filters' => array(array('dimension' => 'page', 'operator' => 'contains', 'expression' => '/learn/'))));
    $call = function ($body) use ($url, $tok) {
        $r = wp_remote_post($url, array('timeout' => 20, 'headers' => array('Authorization' => 'Bearer ' . $tok, 'Content-Type' => 'application/json'), 'body' => wp_json_encode($body)));
        if (is_wp_error($r)) return $r;
        $j = json_decode(wp_remote_retrieve_body($r), true);
        if (wp_remote_retrieve_response_code($r) !== 200) return new WP_Error('gsc', isset($j['error']['message']) ? $j['error']['message'] : 'Search Console request failed.');
        return isset($j['rows']) ? $j['rows'] : array();
    };
    $tot = $call(array('startDate' => $start, 'endDate' => $end, 'dimensionFilterGroups' => $filter));
    if (is_wp_error($tot)) return $tot;
    $pages = $call(array('startDate' => $start, 'endDate' => $end, 'dimensions' => array('page'), 'rowLimit' => 25, 'dimensionFilterGroups' => $filter));
    if (is_wp_error($pages)) return $pages;
    $queries = $call(array('startDate' => $start, 'endDate' => $end, 'dimensions' => array('query'), 'rowLimit' => 25, 'dimensionFilterGroups' => $filter));
    $out = array('range' => array($start, $end), 'total' => $tot ? $tot[0] : null, 'pages' => $pages, 'queries' => is_wp_error($queries) ? array() : $queries);
    set_transient('zxl_gsc', $out, 6 * HOUR_IN_SECONDS);
    return $out;
}

/* ---------------------------------------------------------------- report page */

function zxl_analytics_page() {
    if (!current_user_can('edit_posts')) wp_die('Not allowed.', 403);
    echo '<div class="wrap"><h1>Research Library analytics</h1>';
    $on = zxl_tracking_on();
    if (!$on) echo '<div class="zxl-empty-box"><b>Reader analytics are off.</b> Turn them on under Content Library › SEO Settings to start counting views, reading time, referrers and searches. Nothing has been recorded yet, so nothing is shown.</div>';
    $rows = get_posts(array('post_type' => 'zx_article', 'post_status' => 'publish', 'numberposts' => -1));
    $tv = 0; $tu = 0; $tt = 0; $tr = 0; $src = array(); $list = array();
    foreach ($rows as $p) {
        $v = (int) get_post_meta($p->ID, 'zxl_views', true); $u = (int) get_post_meta($p->ID, 'zxl_uniq', true);
        $t = (int) get_post_meta($p->ID, 'zxl_time', true); $r = (int) get_post_meta($p->ID, 'zxl_reads', true);
        $tv += $v; $tu += $u; $tt += $t; $tr += $r;
        foreach ((array) get_post_meta($p->ID, 'zxl_src', true) as $k => $n) if ($k) $src[$k] = (isset($src[$k]) ? $src[$k] : 0) + (int) $n;
        if ($v) $list[] = array($p, $v, $u, $r ? round($t / $r) : 0);
    }
    if ($on || $tv) {
        echo '<div class="zxl-stat"><div><span>Article views</span><b>' . number_format_i18n($tv) . '</b></div><div><span>Readers (first view per browser)</span><b>' . number_format_i18n($tu) . '</b></div><div><span>Average engagement time</span><b>' . ($tr ? esc_html(gmdate('i:s', (int) round($tt / $tr))) : '—') . '</b></div><div><span>Published articles</span><b>' . count($rows) . '</b></div></div>';
        usort($list, function ($a, $b) { return $b[1] - $a[1]; });
        echo '<h2>Most popular articles</h2>';
        if ($list) { echo '<table class="widefat striped"><thead><tr><th>Article</th><th>Views</th><th>Readers</th><th>Avg. time</th></tr></thead><tbody>'; foreach (array_slice($list, 0, 15) as $l) echo '<tr><td><a href="' . esc_url(get_permalink($l[0])) . '">' . esc_html(get_the_title($l[0])) . '</a></td><td>' . number_format_i18n($l[1]) . '</td><td>' . number_format_i18n($l[2]) . '</td><td>' . ($l[3] ? esc_html(gmdate('i:s', $l[3])) : '—') . '</td></tr>'; echo '</tbody></table>'; }
        else echo '<div class="zxl-empty-box">No article views recorded yet.</div>';
        echo '<h2>Referral sources</h2>';
        if ($src) { arsort($src); $names = array('search' => 'Search engines', 'ai' => 'AI assistants', 'social' => 'Social', 'direct' => 'Direct / unknown', 'internal' => 'This site', 'other' => 'Other websites'); echo '<table class="widefat striped"><tbody>'; foreach ($src as $k => $n) echo '<tr><td>' . esc_html($names[$k] ?? $k) . '</td><td>' . number_format_i18n($n) . '</td></tr>'; echo '</tbody></table>'; }
        else echo '<div class="zxl-empty-box">No referral data yet.</div>';
        echo '<h2>Library searches</h2>';
        $s = (array) get_option('zxl_searches', array());
        if ($s) { echo '<table class="widefat striped"><thead><tr><th>Search</th><th>Times</th></tr></thead><tbody>'; foreach (array_slice($s, 0, 30, true) as $q => $n) echo '<tr><td>' . esc_html($q) . '</td><td>' . (int) $n . '</td></tr>'; echo '</tbody></table>'; }
        else echo '<div class="zxl-empty-box">No searches recorded yet.</div>';
    }
    echo '<h2>Google Search (last 28 days)</h2>';
    $g = zxl_gsc_data();
    if (is_wp_error($g)) {
        echo '<div class="zxl-empty-box"><b>Search Console is not connected.</b> ' . esc_html($g->get_error_message()) . ' Organic clicks, impressions, click-through rate and average position appear here once a property and key are saved in SEO Settings.</div>';
    } elseif (!$g['total']) {
        echo '<div class="zxl-empty-box">Search Console returned no data for /learn/ pages between ' . esc_html($g['range'][0]) . ' and ' . esc_html($g['range'][1]) . '. New pages usually take days to weeks to appear.</div>';
    } else {
        $t = $g['total'];
        echo '<div class="zxl-stat"><div><span>Clicks</span><b>' . number_format_i18n($t['clicks']) . '</b></div><div><span>Impressions</span><b>' . number_format_i18n($t['impressions']) . '</b></div><div><span>Click-through rate</span><b>' . esc_html(round($t['ctr'] * 100, 1)) . '%</b></div><div><span>Average position</span><b>' . esc_html(round($t['position'], 1)) . '</b></div></div>';
        echo '<table class="widefat striped"><thead><tr><th>Page</th><th>Clicks</th><th>Impressions</th><th>CTR</th><th>Position</th></tr></thead><tbody>';
        foreach ($g['pages'] as $r) echo '<tr><td>' . esc_html(wp_parse_url($r['keys'][0], PHP_URL_PATH)) . '</td><td>' . (int) $r['clicks'] . '</td><td>' . (int) $r['impressions'] . '</td><td>' . esc_html(round($r['ctr'] * 100, 1)) . '%</td><td>' . esc_html(round($r['position'], 1)) . '</td></tr>';
        echo '</tbody></table>';
        if ($g['queries']) { echo '<h3>Top search queries</h3><table class="widefat striped"><tbody>'; foreach ($g['queries'] as $r) echo '<tr><td>' . esc_html($r['keys'][0]) . '</td><td>' . (int) $r['clicks'] . ' clicks</td><td>' . (int) $r['impressions'] . ' impressions</td></tr>'; echo '</tbody></table>'; }
    }
    echo '</div>';
}
