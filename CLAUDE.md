# Zythex Labs theme

The WordPress + WooCommerce theme for **zythexlabs.com**, a US research-use-only (RUO) peptide store on HostArmada. The theme lives in `zythex/`.

## How changes go live
- Every push to `main` that changes `zythex/` runs `.github/workflows/deploy.yml`. It checks PHP syntax, backs up the live theme on the server (`~/zythex-backups`, last 10 kept), uploads the theme with rsync, and purges the LiteSpeed cache.
- **Pushing to main means the change is live for customers in about a minute.** Work on main only when the owner asks for a change, and keep each push to one finished change.
- If a deploy fails, read the Action log. If the site breaks, revert the commit and push again; the backups on the server are the last resort.

## Every change
1. Edit files in `zythex/`.
2. Bump the version: `ZX_VER` on line 8 of `zythex/functions.php`, `Version:` in `zythex/style.css`, and a short entry at the top of the changelog in `zythex/readme.txt`.
3. Run `php -l` on every PHP file you touched (the Action checks again).
4. Commit with a plain message and push to `main`.
5. Tell the owner in 2–3 lines what changed and what to check on his phone. He doesn't need to purge anything.

## v3 theme (`zythex-v3/`, new look)
- A child theme of `zythex` ("Zythex Labs v3" in Appearance > Themes). It only changes how these pages look: home, `/shop/`, `/product/{slug}/`, `/mix-match/`, `/lab-results/`, `/verify/`. Everything else (cart page, checkout, My Account, partner program, policies, emails, BOGO, gifts, Zelle) still runs from the parent `zythex` theme.
- Pushes that change `zythex-v3/` run `.github/workflows/deploy-v3.yml` (same steps as deploy.yml, into `wp-content/themes/zythex-v3/`). Uploading does nothing for customers until the owner activates the theme. Once it is active, a push to main is live in about a minute, same as the parent theme.
- `zythex-v3/site/` is a generated build, so don't edit it by hand. Its source is the Next.js app in **Hadz2/zythex-v2** (`components/v3/`, built with `NEXT_PUBLIC_ZX_TARGET=wp`). To change the look, edit there, then run `./scripts/build-wp-theme.sh <path to zythex/assets/reports.json>` in zythex-v2 and copy `wp-theme/zythex-v3/` over `zythex-v3/` here.
- `zythex-v3/functions.php` routes those pages to the built HTML (`template_include`) wrapped in `wp_head`/`wp_footer`, and injects `window.ZXWP` (product ids, prices, stock, cart and checkout URLs). The v3 cart uses the WooCommerce Store API, so BOGO, gifts and shipping come from WooCommerce itself. Bump `ZX3_VER` and `Version:` in `zythex-v3/style.css` on changes.
- Sale dates, gift tiers and shipping copy for v3 are in zythex-v2 `components/v3/config.ts` (LIVE_SALE / LIVE SHIPPING / LIVE_LINKS). Keep them matching `inc/launch.php` and `inc/gifts.php`.
- The Launch Case (v3) runs on the parent's Holiday Wheel prize draw (`zx_welcome` in inc/leads.php): email entry, the server picks the prize with the published odds, issues a single-use coupon and puts it on the cart; the case only reveals it. Prizes and odds come from `zx_prizes()` via `ZXWP.prizes`. One prize per email, shared with the wheel (localStorage `zx_welcome_res`). Membership stays off in v3.
- v3 product pages show the lot certificate animated from `assets/reports.json` (tests, purity, peak table), and parent-theme pages load `zythex-v3/particles.js` for the falling particles.
- **LiteSpeed gotcha:** its JS minify/combine/defer and image lazy-load break the built React pages. `template_include` defines `LITESPEED_NO_OPTM` / `LITESPEED_NO_LAZY` on v3 routes and every built `<script>` gets `data-no-optimize`. After a deploy, check a v3 page in a real browser for console errors.
- To switch back: activate "Zythex Labs" in Appearance > Themes.

## Theme map
- `style.css`: all styles. Newer blocks are appended at the bottom with `/* vX.XX ... */` comments; later blocks override earlier ones.
- `functions.php`: core setup, cart drawer (`zx_side_cart_data`), multi-vial savings (paused during the launch sale).
- `header.php` / `footer.php`: floating pill header (menu left, logo, cart right), menu dialog, cart drawer, Researcher Verification gate (`#gate`), Holiday Wheel popup.
- `front-page.php`: homepage. While the sale runs it shows `zx_launch_hero()` (the BOGO mailer-box artwork, `assets/img/launch-hero.webp`).
- `inc/launch.php`: Site Opening Sale, Dec 11–25 Central. Automatic BOGO (cheaper vial of each pair free), codes blocked while BOGO applies.
- `inc/gifts.php`: spend tiers. Free BAC Water at $100, free shipping at the WooCommerce minimum ($120), free GHK-Cu 50mg at $200. Gifts are added and removed automatically and count what is paid after BOGO.
- `inc/leads.php`: Holiday Wheel, real one-time coupons, odds disclosed.
- `inc/hero.php`: page heroes and the 2 PM CT same-day cutoff countdown (ships 7 days a week).
- `inc/green-images.php`: serves `assets/img/{name}{ZX_PIMG}.webp` (product photos, e.g. `bpc-157-10mg-r1.webp`; suffix set by `ZX_PIMG` in functions.php) or `assets/img/{name}.webp` in place of Media Library files with the same name.
- **Caching gotcha:** a CDN in front of the site ignores `?v=` query strings. When you regenerate images, give them new file names: bump `ZX_PIMG` (-r1 → -r2) and rename the product files, or rename other images (e.g. `-2` → `-3`) and update references. Keep images directly in `assets/img/` — new subfolders were not served by the host.
- `woocommerce/single-product.php`: product page; "8x Tested" badge only for lots with all 8 tests.
- `assets/js/zythex.js`: site JS. `assets/js/vault.min.js` is the 3D gate animation; its source is `assets/js/src/vault.js`, built with esbuild + three + gsap: `npx esbuild assets/js/src/vault.js --bundle --minify --format=iife --target=es2020,safari15 --outfile=assets/js/vault.min.js`.

## Design rules
- Clean light theme with a soft mint wash: ink `#111312`, emerald `#0F7B5A`.
- Type: **Switzer** for all text (`--f-sans`, loaded from Fontshare in functions.php), **Geist Mono** only for technical data: lot numbers, purity, specs, CAS/formulas, dates, codes, order/tracking numbers, the countdown (`--f-mono`, or add class `mono`). Size tokens `--t-*` and spacing `--ls-*` live in the v1.99 block of style.css. Max weight 600 (never 700–900). Headings -0.025em (small -0.015em), body line-height 1.6, inputs ≥16px, emerald text used sparingly (no split black/emerald headlines). Colors: ink #111412, secondary #626B66, muted #717A75, emerald #087B59, footer #101C17, background #F5F7F6.
- Sentence case for headings and buttons (owner's typography spec, Dec 2026). Older templates still use Title Case; convert them when touching a page.
- Logo is the "Zythex Labs" wordmark (`assets/img/zx-logo.png`: dark Zythex, green Labs; `zx-logo-white.png` for dark areas).
- When the owner sends screenshots from other stores (Refined Biolabs, Amino Club, etc.), use them as a guide and make it our own. Nothing should look copied.
- Mobile first: he checks everything on his iPhone.
- Only call out "8x Tested" where a lot has 8 tests. Never mention 4x.
- RUO compliant: no human-use, dosing or health claims.

## Talking to the owner
- He's 18 and works from his phone. Keep answers short and plain; don't explain code unless he asks.
- Flag anything risky (money, checkout, deleting) once, then do what he decides.
