# OfflineOps-Clothing — WooCommerce block theme for fashion stores

A Persian, RTL-first WordPress block theme for clothing and fashion WooCommerce stores.
Forked from [OfflineOps](https://github.com/saqi-sn/offlineops-wp-theme) with a product-card
redesign: every product card across the theme is a full-bleed portrait photo (3:4) with the
title and price beneath it — no wishlist, no add-to-cart button on cards, no hover panels.
Shoppers tap through to the product page to buy.

The header adapts per layout: desktop keeps the classic logo/nav/icon row, while mobile centres
the logo with search + menu on one edge and account + cart on the other, the menu opening as a
drawer with all categories one scroll away.

## Requirements

- WordPress 6.7+
- PHP 8.1+
- WooCommerce (the theme will prompt to install it)
- Persian WooCommerce is **optional** — only for the Jalali calendar, Iranian
  payment gateways and the Toman currency unit. Iran's provinces and cities at
  checkout are handled by the theme itself (below).
- **Anar SMS Toolkit is optional** — passwordless SMS-OTP login/registration,
  WooCommerce SMS order notifications, abandoned-cart recovery and loyalty
  campaigns. When active, the theme picks it up automatically: the My Account
  and checkout sign-in forms, the cart/checkout recovery forms, the
  back-in-stock alert on product pages, and the header account link opening
  the sign-in popup. If Anar's «require sign-in before checkout» is on, the
  theme renders that gate as a branded page at the checkout URL instead of
  Anar's bare admin-environment endpoint. An `[anar_account]` panel page also
  absorbs the WooCommerce account sections — orders, addresses, downloads and
  account details appear as tabs of the Anar dashboard, so the page needs
  only that one shortcode. It is listed under
  **Appearance → Theme plugins**.

## Province and city at checkout

Out of the box (Store Settings → General → تسویه‌حساب, on by default):

- **Province** rides WooCommerce's native state select — server-rendered with
  the 31 provinces, zero JavaScript, works in both classic and block checkout.
- **City** stays a plain text field on the server and is enhanced into a
  dropdown by two small cached scripts on classic checkout (`iran-cities-data.js`
  + `checkout-iran-cities.js`, no jQuery). Names only — no postal codes — about
  14 KB gzipped for all 2,700+ cities, loaded only on checkout pages. With
  JavaScript off, or on block checkout, the city remains a text input.
- Province and city are required on checkout; the country is locked to Iran.
- If Persian WooCommerce is active with its own cities feature enabled, it owns
  the fields and the theme steps aside instead of stacking duplicate selects.

The city dataset is derived from the Persian WooCommerce plugin's dataset
(GPL), stripped to city names and sorted alphabetically.

## Install

**From a release (recommended):** download `offlineops-clothing-X.Y.Z.zip` from
[Releases](https://github.com/saqi-sn/OfflineOps-Clothing/releases), then in wp-admin go to
**Appearance → Themes → Add New → Upload Theme** and upload it. Activate, and WooCommerce will
offer its own setup wizard.

**LocalWP:** right-click your site → **Go to site folder** → `app/public/wp-content/themes/`
and drop the `offlineops-clothing` folder there (or upload the release ZIP as above).

The theme checks this repository for updates from **Appearance → Themes** (a "Check for
OfflineOps-Clothing updates" button appears there for admins). Auto-updates are disabled by
design; updates are manual.

## First steps after activation

1. **Tools → OfflineOps demo data** can create the Home/About/Contact pages and seed a
   24-product clothing demo catalogue (women, men, shoes, bags, accessories) so you can see
   the cards with real catalogues before importing client content. Its images are generated
   gradient placeholders — replace the files in `seed-assets/` with real photos (filenames are
   the contract) and re-run the seeder.
2. **Appearance → Store Settings** drives the storefront: brand colours and radius, header and
   footer menus, contact details, homepage hero and product rows, category slider, Stories
   toggle, eNAMAD.
3. **Store Settings → Home → Stories** controls the homepage Stories block. Enable it only
   when the OfflineOps Stories plugin is active; without the toggle, or without the plugin,
   the block renders nothing — never literal `[stories]` text. On an existing static homepage
   the block must be inserted once under the slider via the Site Editor.
4. **Store Settings → General → Product Card** has opt-ins for category links, ratings and
   variation colour swatches on cards (all off by default; the client design shows only the
   photo, title and price).
5. Compose pages in the Site Editor / Gutenberg from the bundled patterns; the homepage
   product rows are configured under **Store Settings → Home**.
6. Category archives are redesigned for browsing with no extra configuration: breadcrumb,
   large category title, a sort/filter toolbar (filters open in a right-side drawer with
   category counts and «حذف فیلترها»), a 4-column 3:4 portrait grid, and a
   «نمایش بیشتر (۱ / ۲)» load-more link. Sorting defaults to newest.

## Layout

| Path | Role |
|---|---|
| `theme.json` | Design tokens — colour, type scale, spacing, layout widths |
| `templates/` | Block templates, including the WooCommerce overrides |
| `parts/` | Header and footer block-editor previews; PHP renderers in `inc/site-chrome.php` |
| `patterns/` | Curated sections; `patterns/product-card.php` documents the card and must stay in sync with `inc/product-cards.php` |
| `inc/product-cards.php` | The single PHP product-card renderer used by every listing |
| `inc/options-page.php` | "Store Settings" admin page (WP Settings API, no plugin) |
| `inc/css-variables.php` | Pipes those settings into CSS custom properties |
| `assets/css/app.css` | Product cards, header, search and global component styles |
| `assets/` | Motion and the few components blocks don't cover |

## Releases

Push a `vX.Y.Z` tag whose number matches `Version:` in `style.css`. The
`Publish theme release` GitHub Action validates the tag, builds `offlineops-clothing-X.Y.Z.zip`
(containing an `offlineops-clothing/` folder) and publishes the GitHub release. The in-theme
update checker installs exactly that asset.

## Notes

- The code prefix, text domain and block namespaces remain `offlineops` (inherited from the
  parent theme); only the theme name, slug folder and update channel differ.
- Product images: WooCommerce crops thumbnails to square by default. The card CSS cover-crops
  into the 3:4 frame, but portrait source photos give the best result.
- License: GPL-2.0-or-later, same as the parent theme.
