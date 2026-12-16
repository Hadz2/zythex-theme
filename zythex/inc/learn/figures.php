<?php
/**
 * Research Library figures. An article body can hold a placeholder such as <div data-zxl="coa"></div>
 * (a Custom HTML block in the editor); it is replaced here by the figure. All figures are illustrations
 * and say so; none shows a real test result.
 */
defined('ABSPATH') || exit;

function zxl_expand_figures($html) {
    return preg_replace_callback('#<div data-zxl="([a-z0-9-]+)"[^>]*>\s*</div>#', function ($m) {
        $f = 'zxl_fig_' . str_replace('-', '_', $m[1]);
        return function_exists($f) ? $f() : '';
    }, $html);
}

function zxl_fig_wrap($svg, $caption, $class = '') {
    return '<figure class="zxl-fig ' . esc_attr($class) . '"><div class="zxl-fig-c">' . $svg . '</div><figcaption>' . wp_kses_post($caption) . '</figcaption></figure>';
}

/** Small SVG canvas for figures (no background art). */
function zxl_svg($w, $h, $inner, $label) {
    return '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . esc_attr($label) . '" xmlns="http://www.w3.org/2000/svg">' . $inner . '</svg>';
}

/** Annotated HPLC chromatogram. */
function zxl_fig_chromatogram() {
    $in = zxa_chrom(70, 30, 820, 300, array(array(.2, .06, .012), array(.48, .9, .018), array(.55, .08, .011), array(.74, .035, .012)), ZXA_TEAL);
    $notes = array(array(70 + .48 * 820, 52, '1', 'Main peak'), array(70 + .55 * 820 + 6, 278, '2', 'Related impurity'), array(70 + .2 * 820, 290, '3', 'Early-eluting impurity'), array(820, 360, '4', 'Retention time'));
    foreach ($notes as $n) $in .= '<circle cx="' . round($n[0]) . '" cy="' . $n[1] . '" r="13" fill="' . ZXA_INK . '"/><text x="' . round($n[0]) . '" y="' . ($n[1] + 5) . '" text-anchor="middle" font-size="14" font-weight="700" fill="#fff" font-family="' . ZXA_MONO . '">' . $n[2] . '</text>';
    $in .= '<text x="70" y="22" font-size="13" fill="#4F6B6B" font-family="' . ZXA_MONO . '">UV absorbance (e.g. 214–220 nm)</text>';
    $legend = '<ol class="zxl-legend"><li><b>Main peak:</b> the signal attributed to the target peptide.</li><li><b>Related impurity:</b> a closely eluting species such as a deletion or modified sequence.</li><li><b>Early-eluting impurity:</b> a more polar component.</li><li><b>Retention time:</b> when each component reaches the detector under this method.</li></ol>';
    return zxl_fig_wrap(zxl_svg(920, 380, $in, 'Illustrative reversed-phase HPLC chromatogram with a main peak and three smaller impurity peaks') . $legend, 'Illustrative chromatogram drawn for teaching. It is not data from any sample or product.');
}

/** Area-percent purity worked example. */
function zxl_fig_purity_math() {
    $rows = array(array('Impurity A', '3.1', '0.6'), array('Main peak', '502.4', '98.6'), array('Impurity B', '2.6', '0.5'), array('Impurity C', '1.4', '0.3'));
    $o = '<div class="zxl-table"><table><caption>Hypothetical peak table (illustrative numbers)</caption><thead><tr><th scope="col">Peak</th><th scope="col">Area (mAU·s)</th><th scope="col">Area %</th></tr></thead><tbody>';
    foreach ($rows as $r) $o .= '<tr' . ($r[0] === 'Main peak' ? ' class="hl"' : '') . '><th scope="row">' . $r[0] . '</th><td>' . $r[1] . '</td><td>' . $r[2] . '</td></tr>';
    $o .= '</tbody><tfoot><tr><th scope="row">Total</th><td>509.5</td><td>100.0</td></tr></tfoot></table></div>';
    $o .= '<p class="zxl-eq"><span>Purity (area %)</span> = <span>502.4</span> ÷ <span>509.5</span> × 100 ≈ <b>98.6 %</b></p>';
    return '<figure class="zxl-fig">' . $o . '<figcaption>A worked example of area-percent purity with invented numbers. Real reports list their own peaks, integration settings and method.</figcaption></figure>';
}

/** Mass spectrum with charge states. */
function zxl_fig_ms() {
    $in = '<path d="M60 30 V320 H900" fill="none" stroke="#7FA9A3" stroke-width="2"/>';
    $sticks = array(array(.18, .25, ''), array(.36, .55, '[M+3H]³⁺'), array(.55, 1, '[M+2H]²⁺'), array(.86, .4, '[M+H]⁺'));
    foreach ($sticks as $s) { $x = 60 + $s[0] * 840; $y = 320 - $s[1] * 270; $in .= '<path d="M' . round($x) . ' 320 V' . round($y) . '" stroke="' . ZXA_TEAL . '" stroke-width="6" stroke-linecap="round"/>'; if ($s[2]) $in .= '<text x="' . round($x) . '" y="' . round($y - 12) . '" text-anchor="middle" font-size="15" font-family="' . ZXA_MONO . '" fill="' . ZXA_INK . '">' . $s[2] . '</text>'; }
    $in .= '<text x="830" y="350" font-size="14" font-family="' . ZXA_MONO . '" fill="#4F6B6B">m/z →</text><text x="66" y="22" font-size="14" font-family="' . ZXA_MONO . '" fill="#4F6B6B">relative intensity</text>';
    return zxl_fig_wrap(zxl_svg(920, 370, $in, 'Illustrative electrospray mass spectrum showing the same peptide at several charge states'), 'Illustration: in electrospray ionization one peptide can appear at several m/z values, one for each charge state. The neutral mass is calculated from them.');
}

/** Gross weight split into peptide, counter-ion and water. */
function zxl_fig_net() {
    $o = '<div class="zxl-stack" role="img" aria-label="Bar showing a powder made of peptide, counter-ion and water"><span style="flex:74" class="a">Peptide</span><span style="flex:16" class="b">Counter-ion</span><span style="flex:10" class="c">Water</span></div>';
    $o .= '<div class="zxl-cmp"><div><b>Purity</b><p>Of the peptide-related material detected by HPLC, what share is the target sequence?</p></div><div><b>Net peptide content</b><p>Of the total powder weighed, what share is peptide at all, as opposed to counter-ions and water?</p></div></div>';
    return '<figure class="zxl-fig">' . $o . '<figcaption>Illustrative proportions only. Net peptide content varies by sequence, salt form and drying, and is measured, not assumed.</figcaption></figure>';
}

/** Peptide bond (condensation) schematic. */
function zxl_fig_bond() {
    $t = function ($x, $y, $s, $c = ZXA_INK, $w = '400') { return '<text x="' . $x . '" y="' . $y . '" font-size="22" font-weight="' . $w . '" font-family="' . ZXA_MONO . '" fill="' . $c . '">' . $s . '</text>'; };
    $in = $t(20, 70, 'H₂N–CHR₁–COOH') . $t(300, 70, '+') . $t(340, 70, 'H₂N–CHR₂–COOH');
    $in .= '<path d="M380 110 V150" stroke="' . ZXA_TEAL . '" stroke-width="3"/><path d="M370 140 l10 12 10-12" stroke="' . ZXA_TEAL . '" stroke-width="3" fill="none"/>';
    $in .= $t(120, 200, 'H₂N–CHR₁–') . $t(290, 200, 'CO–NH', ZXA_TEAL, '700') . $t(400, 200, '–CHR₂–COOH') . $t(600, 200, '+ H₂O', '#4F6B6B');
    $in .= '<rect x="282" y="174" width="114" height="36" rx="8" fill="none" stroke="' . ZXA_TEAL . '" stroke-width="2"/>' . $t(262, 250, 'peptide (amide) bond', ZXA_TEAL);
    return zxl_fig_wrap(zxl_svg(720, 270, $in, 'Two amino acids joined by a peptide bond with the loss of water'), 'A peptide bond links the carboxyl group of one amino acid to the amino group of the next, releasing one molecule of water (a condensation reaction). R₁ and R₂ stand for side chains.');
}

/** Verification path. */
function zxl_fig_verify_flow() {
    $steps = array(array('Match', 'Lot number on the vial matches the lot on the report.'), array('Source', 'The report names a laboratory you can identify and contact.'), array('Confirm', 'The laboratory or a verification page confirms the report ID.'), array('Read', 'Dates, method and results are complete and consistent.'));
    $o = '<ol class="zxl-flow">';
    foreach ($steps as $i => $s) $o .= '<li><span>' . ($i + 1) . '</span><b>' . $s[0] . '</b><p>' . $s[1] . '</p></li>';
    return '<figure class="zxl-fig">' . $o . '</ol><figcaption>Four checks that connect a document to the material in hand.</figcaption></figure>';
}

/**
 * Flagship: an interactive sample certificate of analysis. Each field is a button; selecting it shows what the
 * field means. The sample describes a fictional "Example Peptide" and is labelled as an illustration throughout.
 */
function zxl_fig_coa() {
    $f = array(
        'lab' => array('Issuing laboratory', 'The organization that performed the testing. A reliable report names the laboratory and gives a way to contact it, so the report can be confirmed independently. Some suppliers issue their own in-house certificate; others send samples to an outside laboratory. The report should make clear which.'),
        'client' => array('Client', 'Who submitted the sample. On a third-party report this is usually the supplier. It tells you who requested the testing, which is different from who performed it.'),
        'product' => array('Sample description', 'The material as submitted: name, labelled amount and form (for example, lyophilized powder). It should match the product and size you are looking at.'),
        'lot' => array('Lot / batch number', 'The identifier that ties the report to one production lot. It is the most important field for traceability: the lot printed on a vial should match the lot on its certificate exactly.'),
        'rid' => array('Report ID', 'A unique number for this report. Laboratories that offer verification use it to look the report up and confirm it was issued as shown.'),
        'dates' => array('Dates', 'Received, tested and issued dates. They show when the sample was analysed. A report is a snapshot of the sample at that time; it does not describe storage afterwards.'),
        'appearance' => array('Appearance', 'A visual check of the sample (color, form) against an expected description. It is a basic screen, not a measure of identity or purity.'),
        'identity' => array('Identity (mass spectrometry)', 'Confirms the molecule is what the label says, usually by comparing the measured molecular mass with the theoretical mass of the sequence. Identity and purity are separate questions: a sample can be the right molecule and still contain impurities.'),
        'purity' => array('Purity (HPLC)', 'The share of the detected, peptide-related signal that belongs to the main peak, usually reported as area percent at a stated UV wavelength. It is not the same as how much of the powder\'s weight is peptide (net peptide content).'),
        'content' => array('Net peptide content', 'If reported, the share of the powder\'s total weight that is peptide, after accounting for counter-ions and water. Many certificates do not include it; when absent, it simply was not measured.'),
        'method' => array('Method references', 'Which analytical method produced each result (column, wavelength, ionization mode, or an internal method code). Without the method, a number is hard to interpret or compare.'),
        'spec' => array('Specification and result', 'Many reports list an acceptance criterion (for example, a minimum purity) next to the result, and a pass/fail conclusion. Read the result itself, not only the conclusion.'),
        'auth' => array('Authorization', 'The name or role of the person who reviewed and released the report, and the issue date. Real reports identify who authorized them; this illustration deliberately shows none.'),
    );
    $btn = function ($k, $inner, $cls = '') use ($f) { return '<button type="button" class="zxc-f ' . $cls . '" data-k="' . $k . '" aria-controls="zxc-panel" aria-pressed="false"><span class="zxc-pin" aria-hidden="true"></span>' . $inner . '</button>'; };
    $o = '<figure class="zxl-fig zxl-coa" id="interactive-coa" data-coa=\'' . esc_attr(wp_json_encode($f)) . '\'>';
    $o .= '<p class="zxc-tip">' . zxl_icon('info', 16) . 'Tap any field on the sample certificate to see what it means.</p>';
    $o .= '<div class="zxc-wrap"><div class="zxc-doc" aria-label="Sample certificate of analysis (illustrative)"><div class="zxc-ribbon">ILLUSTRATIVE EXAMPLE — NOT A REAL TEST REPORT</div>';
    $o .= '<div class="zxc-head">' . $btn('lab', '<b>Example Analytical Laboratory</b><small>Address and contact details appear here</small>') . '<span class="zxc-title">Certificate of Analysis</span></div>';
    $o .= '<div class="zxc-grid">' . $btn('client', '<small>Client</small><b>Example Supplier</b>') . $btn('rid', '<small>Report ID</small><b>EXAMPLE-0000</b>') . $btn('product', '<small>Sample</small><b>Example Peptide, 10 mg, lyophilized</b>') . $btn('lot', '<small>Lot / batch</small><b>LOT-EXAMPLE-01</b>', 'key') . $btn('dates', '<small>Received · Tested · Issued</small><b>DD-MM-YYYY · DD-MM-YYYY · DD-MM-YYYY</b>', 'wide') . '</div>';
    $o .= '<div class="zxc-tests" role="table" aria-label="Sample test results"><div class="zxc-row zxc-th" role="row"><span role="columnheader">Test</span><span role="columnheader">Method</span><span role="columnheader">Specification</span><span role="columnheader">Result</span></div>';
    $rows = array(array('appearance', 'Appearance', 'Visual', 'White powder', 'Conforms'), array('identity', 'Identity', 'ESI-MS', 'Mass consistent with sequence', 'Consistent'), array('purity', 'Purity', 'RP-HPLC, 214 nm', '≥ X.X %', 'XX.X %'), array('content', 'Net peptide content', 'If tested', 'Report value', 'Not tested'));
    foreach ($rows as $r) $o .= '<div class="zxc-row" role="row">' . $btn($r[0], '<span role="cell">' . $r[1] . '</span>', 'cell') . '<span role="cell" class="zxc-m">' . $btn('method', $r[2], 'inline') . '</span><span role="cell" class="zxc-s">' . $btn('spec', $r[3], 'inline') . '</span><span role="cell"><b>' . $r[4] . '</b></span></div>';
    $o .= '</div>' . $btn('auth', '<small>Reviewed and released by</small><b>Name, role, date</b>', 'foot') . '</div>';
    $o .= '<aside class="zxc-panel" id="zxc-panel" aria-live="polite"><span class="zxl-kicker">Field guide</span><h3 class="zxc-pt">Select a field</h3><p class="zxc-pd">Each part of a certificate answers a different question: who tested the sample, which lot it came from, what was measured and how. Choose a field on the sample to read about it.</p><div class="zxc-nav"><button type="button" class="zxc-prev">Previous</button><button type="button" class="zxc-next">Next field</button></div></aside></div>';
    $o .= '<figcaption>Interactive sample certificate. The laboratory, product, numbers and dates are placeholders written for teaching and do not describe any real sample, lot or product.</figcaption></figure>';
    return $o;
}
