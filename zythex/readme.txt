Zythex Labs theme 1.39.0
Install: Appearance > Themes > Add New > Upload Theme > choose the zip > Install > Activate.
Requires WooCommerce. For laboratory research use only. No dosing, no human-use claims.

2.04.0
- Research Library at /learn/: hub with search, filters and sort, 5 categories, article pages (contents, reading
  progress, FAQs, references, share, related articles) and a glossary at /learn/glossary/. Code in inc/learn/.
- 30 articles and 58 glossary terms ship with the theme. Import them under Content Library > Import library
  (or wp zxl import --user=<admin>). Articles arrive as Pending review and terms as Drafts; nothing is published.
- An imported article can only be published after its Verification status is set to "Approved for publication".
- SEO: titles, descriptions, canonical to ZXL_PROD (default https://zythexlabs.com), Open Graph, JSON-LD,
  noindex on any other host and on search results, library pages in wp-sitemap.xml.
- Content Library admin menu: SEO settings (Search Console code and key), Analytics (off until switched on).
- Footer: Research Library column. Mobile menu: Learn. Product pages: Research Resources (published articles only).

2.03.0
- Launch Case: nine reward cards drawn on the server (assets/case-rewards.json, weights out of 100000, random_int).
  One opening per email; the result is saved before the case opens and retries return the same result.
  Codes are only issued when the zx_case_redeem option is set to yes, and only for rewards checkout supports.

2.02.0
- Mix & Match: 15% off a set of 3 different compounds added from the Mix & Match tray (lab supplies excluded).
  Not combined with other offers: during the launch sale the cart uses whichever saves more. Codes can't be added to a set.

1.32.0
- Sign up now asks for a password and signs the customer in right away (no emailed set-password link needed).
- New sign in / create account screen with 21+ research-use confirmation saved on the account.
- New My Account home: orders, addresses, lab results and partner status.
- Partner program: anyone 21+ can join in one step (account created if needed) and gets their code instantly.
  To review partners by hand instead, set 'auto_approve' => false in inc/affiliates.php.
- Partner dashboard: earnings, orders, clicks, daily chart, balance and payout progress, referred orders,
  link builder for any product, captions, and saved payout method.
- Partners get an email for each new referral. Account and partner pages are excluded from page caching.

1.33.0
- Phones: account icon next to the menu button (green dot when signed in).
- Menu: Create Account and Sign In buttons at the top, or a My Account card when signed in. Order Status now opens the Orders list.
- Checkout: signed-out shoppers are sent to Create Account first, then straight back to checkout with their cart.

1.34.0
- Email verification: new accounts get a 6-digit code by email and must enter it before using their account,
  checking out or joining the partner program. Codes expire in 15 minutes, 5 tries, resend after 60 seconds.
  WooCommerce's "account created" email now goes out after the email is verified. Existing accounts are not affected.
- Partner program: signed-out visitors see "Create an Account" / "Log In", which use the main account pages
  and bring them back to the join form afterward.

1.35.0
- Custom partner codes: partners pick their code when joining (a free one is suggested) and can change it from
  the dashboard once every 30 days. Codes are 4-15 letters/numbers and must be unique across every partner and
  every store coupon, ignoring capitals. ZYTHEX..., ADMIN, FREE and similar are reserved. Live "available / taken"
  check while typing, re-checked on the server. Changing a code renames the same coupon, so past sales and
  commissions stay with the partner; the old code and link stop working.
- Sign Out: in the phone menu under My Account, and in a new Account dropdown on desktop
  (My Account, Orders, Partner Dashboard, Sign Out).

1.36.0
- Deleting a user in Users > All Users now also deletes their partner record, clicks, commissions and
  discount code, so the code can be used again. Orders are not touched.

1.37.0
- The verification code email now greets people by their first name instead of "Hi there".

1.38.0
- Branded email framework (inc/email.php): dark navy layout matching the site, hosted logo and icons
  (assets/img/email/), table-based HTML with inline styles, Outlook button, mobile stacking, dark-mode safe,
  and a plain-text version attached to every email.
- Redesigned partner approval email (welcome, commission and discount cards, code and link, dashboard button,
  guidelines, research-use disclaimer). All values come from the partner record and program settings.
- Same layout for: email verification code, referral earned, 20% welcome code, contact-form messages,
  admin partner alerts, every WooCommerce email (woocommerce/emails/ header, footer, styles; reset password and
  new account redesigned with buttons) and WordPress's own plain account emails.
- WooCommerce > Email Previews: view every email and send test copies to yourself.
- To use an official logo file instead of the site wordmark, replace assets/img/email/logo.png
  (keep it about 470 x 172 px on a dark background).

1.39.0
- Emails stay navy in the Gmail iPhone app's dark mode (it used to flip them to light lavender):
  backgrounds carry a same-color gradient Gmail leaves alone, and text sits in blend layers that undo
  Gmail's color flip. Card and panel edges are drawn with backgrounds instead of borders for the same reason.
  Other mail apps look the same as before. In Gmail, links and the small heading above the title show in
  light gray instead of blue.
- WooCommerce emails keep these Gmail and Outlook.com rules (its CSS inliner used to drop them).
- After uploading a theme update, purge LiteSpeed Cache (Toolbox > Purge All, and Purge All - Opcode Cache)
  so the site doesn't keep running old theme files.

1.40.0
- White shine sweeps across solid buttons every few seconds (faster on hover). Outline buttons, disabled
  buttons and the hero's dark secondary button stay plain. Turned off for people who reduce motion.

1.41.0
- Holiday mode: Santa hat on the header logo and gentle falling snow (fewer flakes on phones, none at
  checkout or for people who reduce motion). Appearance > Customize > Holiday Mode: Auto (Dec 1 - Jan 6),
  Always on or Off, with separate snow and hat switches.

1.42.0
- Zelle payment method (WooCommerce > Settings > Payments > Zelle): branded checkout steps, a payment panel on
  the thank-you and order pages with copy buttons (amount, recipient, memo) and an optional QR code, the same
  details in the order email, and a reminder on waiting orders in admin. Orders wait as On hold until confirmed.

1.43.0
- Free-shipping line on the homepage now reads the minimum from WooCommerce (Free shipping method), so it
  stays correct when the minimum changes ($120 if none is set).
- When an order qualifies for free shipping, the paid flat rate is hidden at cart and checkout.

1.44.0
- Fixed the checkout order summary showing "Your Order" twice (one box inside another) after the page refreshed totals.

1.44.1
- Replaced leftover placeholder wording (product storage, About, Quality Standards, FAQ and Contact delivery and payment answers) with real text.
- Returns page now says "outside laboratory" instead of "independent laboratory".
- One-time update swaps that wording in the pages already saved in WordPress.

1.44.2
- Card and Apple/Google Pay logos are hidden in the side cart and on the cart page until a card processor approves the store. To show them later, add: add_filter("zx_show_card_logos", "__return_true");

1.45.1
- Partners can join at 18 or older. The site entry check and account sign-up ask for 18+ (21+ to purchase). Checkout still requires 21+.
- Removed "Placeholder legal pages" from the footer. "Draft for review" notes on Terms, Privacy, Research-Use and Contact now only show to admins.
- Sample home-page reviews are hidden until real ones are added: add_filter("zx_show_reviews", "__return_true");
- Newsletter Privacy Policy link now opens the real page. Empty CAS/Formula/Weight rows removed from product pages.
- Product links renamed to /product/zl-r3/, /zl-t2/ and /zl-s1/ (old links redirect).
- One-time update reruns the placeholder fixes and adds a Shipping Rates & Delivery section ($9.99 Priority, free over $120) to the Shipping page.
- Lab Results and product pages now show a purity % for every COA (taken from the purity row of each report).
- Shipping, Returns and Terms no longer mention shipping protection sold at checkout; they describe USPS Priority carrier coverage (up to $100) and the support claim process. "Last updated" dates refresh on changed pages.
- Footer shows the business address under the phone and email.

1.45.2
- Holiday snow is now only six-arm snowflakes (icy blue, slowly spinning), falling behind the page content. The white background particles are hidden while it snows.

1.46.0
- Built-in order tracking. The tracking number from Pirate Ship is picked up from the order note automatically (or type it in the new Tracking box on the order screen).
- Order Status page now shows a progress bar, the tracking number with a Copy button, and live USPS scans. Customers look up by order number + email, or open the private link from their shipped email.
- My Account > View order shows the same tracking card.
- The Completed (shipped) email includes the tracking number and a Track your order button. If Pirate Ship completes the order before adding the note, the email is sent again once with tracking.
- WooCommerce > USPS Tracking: paste your free USPS API Consumer Key and Secret to turn on live scans.

1.47.0 (UI/UX audit)
- Cart: the quantity + button was cut off on phones. Fixed.
- Tap targets raised to 44px: header account/search icons, quantity steppers, Add buttons, footer links, lab report buttons, catalog page dots, hero button.
- Product cards on phones: price on its own line and a full-width Add button (they used to overlap).
- Cart summary: removed a stray bullet and aligned the shipping row.
- Currency label never smaller than 11px. Visible focus ring on the newsletter email field. Header fits 320px phones.
- Lab Results: removed the empty gap above the report buttons.

1.48.0 (LukeW form guidance)
- Checkout labels stay visible after a field is filled (they float on the border), instead of disappearing with the placeholder.
- Contact Information heading sits above the email field again (WooCommerce had re-sorted it).
- State shows one native picker; the duplicate search pill is gone.
- Apartment/suite line is tucked behind "+ Add apartment, suite or unit" until needed.
- Email field: email keyboard, no auto-capitalising or autocorrect. ZIP field: number pad.

1.49.0 (security)
- Sign-in lockout: 5 wrong passwords for one account (or 20 in total) from one connection locks it for 15 minutes, even if the next password is right.
- Same "Wrong email or password" message for unknown emails and wrong passwords.
- Rate limits: sign-ups and password resets (5/hour), discount code guesses (15/hour), order lookups (20/hour), on top of the existing contact/partner/newsletter limits.
- Usernames hidden: ?author=1, /wp-json/wp/v2/users, author sitemap and oEmbed author fields.
- XML-RPC blocked (unless Jetpack is installed), application passwords off, WordPress version hidden, wp-admin code editor disabled.
- Security headers: nosniff, frame protection, referrer policy, permissions policy, CSP (frame-ancestors, object-src, base-uri, upgrade-insecure-requests), HSTS on HTTPS.
- REST API CORS limited to this site (server tools like Pirate Ship are unaffected).
- PHP errors never shown to visitors.
- New Tools > Security Check page: debug mode, HTTPS, secret keys, admin usernames, outdated/unused plugins and themes, exposed files (.env, backups, logs, .git), folder listing, headers, user enumeration.

1.50.0
- Purity numbers count up from 0 when they come into view (Lab Results list and the product page lab report); the PASS mark pops in after.
- Product page vial photo tilts with your finger or mouse, sways gently on its own, and a soft glint sweeps across it. Both effects are off when the visitor has reduced motion turned on.

1.51.0
- Removed the product vial tilt and glint.
- Order tracking: progress bar fills, steps light up in turn, latest USPS scan slides in with a pulse.
- Add to cart: the product photo flies into the cart icon (badge pop was already there).
- Homepage: product cards and the Every Lot steps fade up in a stagger as you scroll (added to the existing scroll reveal).
- Partner dashboard: Earned, Orders, Link clicks and Avg. order count up.
- New order details layout (thank-you page and My Account > View order): item cards with photo, quantity pill and price, then a totals card. All WooCommerce hooks kept.

1.52.0 (My Account refresh, same fonts and background)
- My Account: subtitle under the title, icon tabs (swipeable row on phones, sidebar on desktop).
- Order History: one card per order with number, date, colour-coded status pill, item count, total and a View Order button.
- View order: back link to My Orders, big order number, placed date and status pill; tracking card gets an icon tile; order details show the item count on the right, savings in green and the Zelle badge on the payment row (now listed after the total).= 1.61.0 =
* Vials restyled to the mockup: deep emerald glass, light grey labels with black text and black strength pills.
* Hero text and buttons matched to the mockup (white/mint headline, glowing primary button, side-by-side buttons on phones, shipping pill removed).

= 1.65.0 =
* Phone hero uses the approved artwork 1:1 (rock, lighting, vials), with live text and buttons on top.
* Colors re-sampled from the approved design (headline, description, logo, buttons).

= 1.64.0 =
* Approved black-rock background in the homepage hero; vials sit on the rock ledge.

= 1.63.0 =
* New identity: black + muted champagne, Gloock serif headings and wordmark, Inter body (self-hosted fonts).
* Vials: black caps, silver collars, clear glass, ivory labels with black text and champagne "Labs".
* Homepage hero rebuilt to the approved mobile design (proportional sizing), header floats over hero.
* Removed green palette, glows, particles and page banners.

= 1.60.0 =
* Obsidian look: green theme, black-rock hero with emerald light beams (slow shimmer), green vials.
* Snow replaced by tiny emerald particles that rise, drift and fade.
* Page banners from the same scene, glowing card hover edges, glowing footer line.

= 1.58.0 =
* Product photos switch to the green versions automatically (matched by file name), no re-uploading needed.

= 1.57.0 =
* All theme images recolored blue to green (hero vials, product vials, lab photos, email icons and logo).
* Heading accent words in mint.

= 1.56.0 =
* Color scheme switched from navy/blue to dark forest green across the whole theme (CSS, inline styles, emails, JS effects). Layout, fonts, copy and spacing unchanged.

= 1.55.0 =
* Product page: the vial now launches from the Add to Cart button (not the off-screen photo), a bit bigger and slower.
* My Account overview redesigned: underline tabs (Overview, Orders, Addresses, Settings), welcome row, row tiles, order rows, partner card with copy code, Sign Out link.
* Title Case labels across My Account (Account Details, Recent Orders, On Hold, etc).
* Fixed order count showing None Yet.

= 1.54.0 =
* All Compounds tile uses the GHK-Cu image.
* Smoother scrolling: snowflakes are one pre-drawn image each with a single animation (no per-frame glow filter); hidden particle loop no longer runs while it snows.

= 1.53.0 =
* Fly-to-cart now uses a small glowing cut-out vial, launched on tap; drawer opens after it lands.
* Side cart opens instantly (add returns the cart; cart icon shows last cart, refreshes quietly).
* Cart drawer rows ~20% smaller, same look.



= 2.01.0 =
* Undid 2.00 (trio homepage section and emerald color pass). Site is back to the 1.99 look.

= 1.99.0 =
* Typography system: Switzer for everything (Fontshare official CDN), Geist Mono (self-hosted) for lots, purity, specs, codes, order numbers and the countdown. Central tokens (--f-sans, --f-mono, --t-*, --ls-*, colors). No weights above 600. Headings -0.025em / -0.015em, body 1.6. Emerald no longer splits headlines. Inputs 16px minimum. Satoshi, Geist Sans and Inter removed.

= 1.98.0 =
* Fix broken product images: resized image links WordPress builds from the swapped URL (e.g. assets/img/name-768x768.webp) are now mapped to the real photo too.

= 1.97.0 =
* Fix broken product images: product photos back in assets/img as {name}-r1.webp (the p1/ and vault2/ folders weren't served by the host). Deploy now sets folder 755 / file 644 permissions.

= 1.96.0 =
* Type system: Satoshi for headlines, headings, product names and the menu (Fontshare web CDN); Geist for text and UI (600 for buttons and prices); Geist Mono for lot numbers, purity, specs and the countdown. Self-hosted Geist fonts; Inter and Gloock removed.
* Tighter heading tracking (-0.035em), 1.6 body line height, responsive heading sizes.
* Mobile menu redesigned: Explore links with arrows, Account & Support rows with icons, Partner Program card.

= 1.95.0 =
* Countdown card: Same-Day Dispatch label, labeled hours/minutes/seconds, cleaner type.
* Shipping steps with outlined icons and dashed connectors.
* Compact newsletter (The Zythex Network).
* Dark emerald footer with icons; fixes light-on-light text and an unclosed footer tag.

= 1.94.0 =
* Product photos moved to assets/img/p1/ (ZX_PIMG) and other recently changed images renamed, so the CDN can't serve stale copies (fixes 10mg photos looking different).
* Bigger vials in photos, badge still clear.
* Pastel mint tint across the whole site, closer to the reference.

= 1.93.0 =
* Softer, barely-there mint instead of strong green.
* Product images rebuilt with a glass reflection and contact shadow so vials sit on a surface.

= 1.92.0 =
* Emerald pastel wash across the whole site (soft mint gradient background), mint-glass header, mint photo areas on product cards and gallery, softly faded edges on the BOGO artwork.

= 1.91.0 =
* Product cards: smaller vials with room above them so the 8x Tested badge never overlaps.
* Homepage catalog shows only 8x-tested products (shop still shows everything).

= 1.90.0 =
* All product images, cutouts, vault textures, hero lineup, homepage vials, menu vial and the BOGO launch artwork rebuilt from the new MOTS-C master (no molecule, green Labs wordmark).

= 1.89.0 =
* Header: menu button on the left, logo beside it, cart on the right.

= 1.88.0 =
* Smaller header logo (19px phone, 22px desktop) and slimmer header pill.

= 1.87.0 =
* New Zythex Labs wordmark logo everywhere (dark Zythex, green Labs; white version for dark areas).
* Floating pill header: logo left, cart and menu right (search and sign in on desktop).
* Launch artwork and vault doors use the new wordmark.

= 1.86.0 =
* Launch hero now uses the approved BOGO mailer-box artwork with our real GHK-CU, BPC-157 and BAC Water vials; whole image links to the shop.

= 1.85.0 =
* Site Opening Sale (Dec 11-25 CT, inc/launch.php): open mailer box hero with live countdown, automatic BOGO (cheaper vial of each pair free), codes blocked while BOGO applies, multi-vial savings paused, product page tiers show the BOGO. Free BAC Water/GHK-Cu come from the $100/$200 spend tiers. Normal hero returns automatically after the sale.

= 1.84.0 =
* Emerald Vault loop shortened to about 5.5 seconds (2 second hold).

= 1.83.0 =
* Emerald Vault now loops like the concept: doors open, vials rise, hold with the Zythex Labs / Research Compounds caption, vials sink, doors close, repeat. Front-facing case, Zythex on the left door and Labs on the right.

= 1.82.0 =
* The Emerald Vault: 3D opening on the Researcher Verification gate (Three.js + GSAP, assets/js/vault.min.js, source in assets/js/src/vault.js). Doors open, five vials rise, crystal particles, idle float. Loaded only when the gate shows; static vial lineup if WebGL is missing or reduced motion is on. Stops when the gate closes.

= 1.81.0 =
* All 24 product images, cutouts, hero lineup, homepage vials and menu vial rebuilt from the new green-cap master.

= 1.80.0 =
* New Researcher Verification gate: emerald header with vial lineup, perks list, one confirmation checkbox (21+, research only, terms), bottom sheet on phones.

= 1.79.0 =
* New page hero on Contact, FAQ, Track Order, Lab Results, Quality Standards and all info/legal pages: pill, big headline, floating vials (static on reduced motion).
* Contact: Email Us / Call Us buttons and a Looking for Your Order card.
* Same-day cutoff countdown (2 PM CT, 7 days a week) on product pages and the homepage.

= 1.78.0 =
* Spend gifts: free H2O at $100, free shipping at the WooCommerce minimum, free GHK-Cu 50mg at $200. Gifts are added and removed automatically and priced at $0.
* Cart drawer tier bar, wheel prize note, same-day 2 PM CT cutoff line.
* Holiday Wheel prize strip under the header (Spin before playing, View after).
* "8x Tested" badge on product cards and product pages, shown only for products whose posted lot passed all 8 tests.

= 1.77.0 =
* Removed the Standard / Extended panel section from the homepage.

= 1.76.0 =
* Vial labels: product name smaller and better placed, matching the master label.
* Proper cutout vials for the 1 / 2 / 3+ vial bundle tiles (no more faded edges).
* Strength buttons readable; selected strength black with white text.
* Stops the page from sliding sideways on phones.

= 1.75.0 =
* New white-label emerald vial photos for every product (made from the approved BPC-157 master), hero vials and fly-to-cart vial.
* Product cards and product gallery on white.

= 1.74.0 =
* Spin the Wheel welcome offer (replaces the 20% email popup): 8 prizes, real one-time coupons, animated spin that lands on the prize the server picked.
* Prizes: Buy 1 Get 1 Free, Buy 1 Get 2 Free, 15/20/25% off, $10 off, Free Shipping, Mystery Gift. Odds are set in zx_prizes() and shown under Offer Details.

= 1.73.0 =
* New high-res Zythex Labs logo and favicon.
* Logo size locked on every page (it no longer blows up on product pages).
* Headlines switched from the serif to bold Inter.
* Bottom tab bar labels and cart badge cleaned up.

= 1.72.0 =
* Menu redesigned: big serif links (Shop Compounds, Lab Results, Partner Program, Quality Standards, Contact) with account and help links below.
* Cart drawer: free-shipping progress bar, 'Orders ship within 24 hours', one-tap Zythex H2O add-on, and a Total line.

= 1.71.0 =
* New Zythex Labs image logo (green Z) in the header, footer, menu, age gate and cart drawer.
* Favicon from the Z icon (used when no Site Icon is set in WordPress).

= 1.70.0 =
* New Clean Light + emerald design across every page: home, shop, product, cart, checkout, account, lab results, age gate, menu and cart drawer.
* New homepage: hero, trust row, catalog, Tested in Layers (Standard 4x / Extended 8x panels), lot lookup, fulfillment tracker, updates, FAQ.
* Mobile bottom tab bar (Menu, Search, Cart, Account).
* Lab Results accepts ?lot= to open straight to a lot.

