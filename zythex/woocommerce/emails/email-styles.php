<?php
/**
 * Zythex Labs branded email styles. WooCommerce inlines these into every email.
 * Overrides woocommerce/templates/emails/email-styles.php
 *
 * @version 9.3.0
 */
if (!defined('ABSPATH')) exit;
$f = "'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif";
$hf = "Inter,'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif";
?>
.zx-wc { font-family: <?php echo $f; ?>; font-size: 15px; line-height: 24px; color: #D4D1CE; }
.zx-wc p { margin: 0 0 16px; font-family: <?php echo $f; ?>; font-size: 15px; line-height: 24px; color: #D4D1CE; }
.zx-wc a { color: #DBCEBD; text-decoration: underline; }
.zx-wc strong, .zx-wc b { color: #FFFFFF; }
.zx-wc h2 { margin: 28px 0 12px; font-family: <?php echo $hf; ?>; font-size: 19px; line-height: 26px; font-weight: 600; color: #FFFFFF; text-align: left; }
.zx-wc h2 a { color: #FFFFFF; text-decoration: none; }
.zx-wc h3 { margin: 22px 0 10px; font-family: <?php echo $hf; ?>; font-size: 16px; line-height: 22px; font-weight: 600; color: #FFFFFF; }
.zx-wc ul { margin: 0 0 16px; padding-left: 18px; color: #D4D1CE; }
.zx-wc table.td { width: 100%; border-collapse: collapse; background-color: #1D1B19; border: 1px solid rgba(255,255,255,.12); margin: 0 0 20px; font-family: <?php echo $f; ?>; }
.zx-wc .td, .zx-wc table.td th, .zx-wc table.td td { border: 1px solid rgba(255,255,255,.12); padding: 12px 14px; color: #E0DBD4; font-size: 14px; line-height: 20px; vertical-align: middle; text-align: left; }
.zx-wc table.td thead th { color: #B1ADA8; font-size: 12px; letter-spacing: 1px; text-transform: uppercase; font-weight: 600; }
.zx-wc table.td tfoot th { color: #B1ADA8; font-weight: 500; }
.zx-wc table.td tfoot td { color: #FFFFFF; font-weight: 600; }
.zx-wc .order_item td { color: #FFFFFF; }
.zx-wc .wc-item-meta, .zx-wc small { color: #B1ADA8; font-size: 12px; }
.zx-wc .wc-item-meta p { margin: 0; font-size: 12px; color: #B1ADA8; }
.zx-wc img { border: none; display: inline-block; outline: none; text-decoration: none; vertical-align: middle; margin-right: 10px; max-width: 100%; height: auto; }
.zx-wc #addresses { width: 100%; margin: 0 0 16px; }
.zx-wc address, .zx-wc .address { display: block; padding: 14px 16px; color: #D4D1CE; font-style: normal; background-color: #1D1B19; border: 1px solid rgba(255,255,255,.12); font-size: 14px; line-height: 22px; }
.zx-wc .address a { color: #DBCEBD; }
.zx-wc .link { color: #DBCEBD; }
.zx-wc .text { color: #D4D1CE; }
.zx-wc #body_content_inner { color: #D4D1CE; }
