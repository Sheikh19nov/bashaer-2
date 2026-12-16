# Bashaer Functionality

Business logic for bashaer.pk. Survives a theme switch.

The main plugin file is procedural. `bashaer_require_files()` `require_once`s the existing shop files (`quick-view.php` and the rest) and the wholesale modules. `bashaer_boot()`, `bashaer_activate()` and `bashaer_deactivate()` replace any class-based bootstrap. There is no `\Bashaer\Plugin` or `\Bashaer\Activator`.

Requires WordPress 6.5, PHP 8.2 and WooCommerce. Advanced Custom Fields is optional: if it is missing, an admin notice is shown and `Acf_Fields` is skipped. Every other module still loads.

Uninstall leaves all data in place. Deactivation flushes rewrite rules and unschedules lot cron events.

## Shortcodes

| Shortcode | Output |
|---|---|
| `[bashaer_categories]` | Product category grid. Attributes: `parent` (term ID, default 0), `limit` (default 8), `columns` (default 2). Markup comes from the theme’s `template-parts/category-grid.php`. |
| `[bashaer_wholesale_register]` | Wholesale application form. Put this on the **Wholesale registration** page, slug `wholesale-register`. |
| `[bashaer_wholesale_dashboard]` | Wholesale portal (placeholder). On the **Wholesale** page, slug `wholesale`. Daily lots live at `/lots/`. |
| `[bashaer_wholesale_login]` | Reserved. Applicants sign in through My Account. |

## Options

Registered in the Settings API group `bashaer_settings` (WooCommerce → Bashaer). Each has a sanitize callback. None are exposed to the REST API.

| Option | Type | Default | Sanitize |
|---|---|---|---|
| `bashaer_whatsapp_number` | string | `''` | Digits only, E.164 without `+` |
| `bashaer_whatsapp_prefill` | string | `''` | `sanitize_textarea_field` |
| `bashaer_whatsapp_enabled` | string `yes`/`no` | `yes` | Yes/no |
| `bashaer_gtm_container_id` | string | `''` | `GTM-` plus alphanumeric, or empty |
| `bashaer_wholesale_notify_email` | string | `''` | `sanitize_email`, or empty |
| `bashaer_wholesale_page_id` | int | `0` | Published page ID, or `0` |
| `bashaer_wholesale_register_page_id` | int | `0` | Published page ID, or `0` |
| `bashaer_wholesale_terms_page_id` | int | `0` | Published page ID, or `0` |
| `bashaer_lot_expire_days` | int | `14` | 1–365. Available lots older than this are marked sold out nightly. |

Not a Settings API field:

| Option | Purpose |
|---|---|
| `bashaer_db_version` | Schema version. Currently `4`. Written by `bashaer_upgrade()`. Never deleted. |
| `bashaer_lot_ref_counter_{YEAR}` | Atomic yearly counter for `LOT-{YEAR}-{NNN}`. Autoload off. |
| `bashaer_lot_notify_queue` | Pending new-lot email batches: `{ lot_id => [ user_ids ] }`. Deleted when empty. |

User meta (not options): `bashaer_wholesale_status` (`pending` / `approved` / `rejected`), `bashaer_applied_at`, plus `bashaer_business_name`, `bashaer_contact_person`, `bashaer_phone`, `bashaer_city`, `bashaer_business_type`, `bashaer_ntn_cnic`, `bashaer_monthly_volume`, `bashaer_heard_about`, `bashaer_lot_email_unsubscribed` (`yes` when the buyer opted out of new-lot emails).

Post meta on lots: `bashaer_lot_notify` (`yes`/`no`) — opt-in “Email approved buyers” checkbox in the publish box.

## Filters

Hook prefix is `bashaer/` unless noted.

| Filter | Default | Purpose |
|---|---|---|
| `bashaer/wholesale_role` | `wholesale_customer` | Role slug |
| `bashaer/wholesale_pages` | Portal, registration and terms page args | Pages created on activation/upgrade |
| `bashaer/wholesale_url` | `/wholesale/` from the theme | Plugin replaces this with the stored portal page permalink when that page exists |
| `bashaer/whatsapp_number` | Theme fallback | Plugin replaces this with `bashaer_whatsapp_number` when set |
| `bashaer/whatsapp_enabled` | `true` | Plugin maps `bashaer_whatsapp_enabled` |
| `bashaer/gtm_container_id` | `''` | Plugin maps `bashaer_gtm_container_id` |
| `bashaer/admin_asset_hooks` | Settings, applications, users screens | Admin pages that enqueue `assets/admin/*` |
| `bashaer/buy_now_supported` | `true` | Whether Buy it now renders for a product |
| `bashaer_buy_now_empties_cart` | `false` | Whether Buy it now empties the cart first |
| `bashaer/products_per_page` | `12` | Archive and load-more page size (capped at 48) |
| `bashaer/products_meta_key_allowlist` | WooCommerce catalog meta keys | Meta keys the products REST endpoint may query |
| `bashaer/products_query_args` | Built query args | Last chance to adjust the load-more `WP_Query` |
| `bashaer/excluded_category_slugs` | `uncategorized` | Category slugs omitted from `[bashaer_categories]` |

Actions: `bashaer/wholesale_application_created`, `bashaer/wholesale_application_approved`, `bashaer/wholesale_application_rejected` (each passes a user ID).

## Roles, pages and emails

- Role `wholesale_customer`, cloned from WooCommerce `customer`, plus capability `view_wholesale`. Administrator and Shop manager also get `view_wholesale` and `wholesale_lot` caps. Capability changes run only in `bashaer_upgrade()`.
- Pages created if missing: `wholesale`, `wholesale-register`, `wholesale-terms`.
- WooCommerce emails (editable under WooCommerce → Settings → Emails), sent from `orders@bashaer.pk`: new application (admin, with approve link), application received, approved (login + lots links), not approved (neutral), **new daily lot** (approved buyers, batched 50 per cron run, unsubscribe link).

## Daily lots

Custom post type `wholesale_lot` (labels Daily Lot / Daily Lots). **Not a WooCommerce product.** Rewrite slug `lots`, archive on. REST and AJAX lot payloads return **403** unless `bashaer_can_view_wholesale()` is true.

- Taxonomies: `lot_category` (hierarchical), `lot_tag` (flat).
- ACF local group **Lot details** (free fields only). Requires ACF to edit lots in wp-admin.
- Admin list: thumbnail, reference, price, unit price, quantity, status pill, date. Sortable price/quantity/date. Status filter. Quick Edit status. Duplicate lot (copies skip reference and notify so a new `LOT-{YEAR}-{NNN}` is assigned). Bulk action **Mark as sold out**.
- Auto-reference: on first save, empty `bashaer_lot_ref` becomes `LOT-{YEAR}-{counter}`. Counter option `bashaer_lot_ref_counter_{YEAR}` is incremented with `LAST_INSERT_ID`.
- Auto-expire: daily WP-Cron `bashaer/expire_lots` marks published lots still `available` after `bashaer_lot_expire_days` (default 14) as `sold_out`. Each change is written to the WooCommerce logger source `bashaer`.
- New-lot notice: publish-box checkbox **Email approved buyers**. On first publish, approved wholesale customers (minus unsubscribes) are queued. Cron `bashaer/send_lot_notices` sends at most 50 per run. Unsubscribe is HMAC (`?bashaer_unsub_lots=1&uid=&token=`), stored as user meta `bashaer_lot_email_unsubscribed`.
- Mobile admin: `assets/admin/lot-edit.css` loads only on the lot edit/new screens (`post.php` / `post-new.php`). Classic editor is forced for this post type. Scoped to `body.post-type-wholesale_lot` at max-width 782px (usable at 390px): ACF fields, publish box, featured image. Does not restyle the rest of wp-admin.
- Dashboard widget **Wholesale at a glance** (capability `manage_woocommerce` or `edit_wholesale_lots`): pending applications, approved customers, available lots, lots expiring in the next 3 days. Each figure links to the filtered list.
- Templates: theme `archive-wholesale_lot.php` and `single-wholesale_lot.php`, with plugin copies under `templates/` located via `template_include`.
- Rewrite flush happens on plugin activation only. After this update, deactivate and reactivate once so `/lots/` and `/my-account/wholesale/` resolve.

## Wholesale access

One function, used everywhere. Do not copy the condition:

```
bashaer_can_view_wholesale( $user_id = null ): bool
```

True only when the user is logged in **and** has `view_wholesale` **and** `bashaer_wholesale_status` is `approved`.

When the rule fails on a lot single or archive: HTTP **200**, no redirect, no 404. The page is a teaser (title, thumbnail, category) plus a gate panel (“Log in to view wholesale pricing”, login form, apply link). Price, unit price, quantity, video, notes and the WhatsApp button are not rendered into the DOM. Gated views send `Cache-Control: private, no-store` and `noindex`.

My Account gets a **Wholesale** tab for approved users only (business details, approval date, link to current lots). Re-save Permalinks or reactivate the plugin so `/my-account/wholesale/` works.

Nav: `wp_nav_menu_objects` hides lot URLs from anyone who fails the check. Logged-out visitors see a portal item relabelled “Apply for wholesale”.

### LiteSpeed

Lot URLs, wholesale pages and the application page are excluded from the public cache via `litespeed_cache_is_cacheable` and `litespeed_control_set_nocache`. When LiteSpeed Cache is active, these URIs are also appended to **Do Not Cache URIs** (`cache-exc`):

```
/lots/
/lot-category/
/lot-tag/
/wholesale/
/wholesale-register/
/wholesale-terms/
/my-account/wholesale/
```

If a host strips those appends, add the same list under LiteSpeed Cache → Cache → Excludes → Do Not Cache URIs.

### Single lot — who sees what

| Visitor | Page |
|---|---|
| Logged out | 200 teaser + gate. Login form + apply link. No price/qty/video/notes/WhatsApp in the HTML. `noindex`. |
| Logged-in retail customer | Same teaser + gate (no `view_wholesale`). Apply link; no login form. |
| Pending wholesale user | Cannot sign in (login gate). Hitting the URL logged out is the logged-out row. If a session still exists, same teaser + gate (status is not `approved`). |
| Rejected wholesale user | Cannot sign in. Same as pending if a session exists: teaser + gate. |
| Approved wholesale user | Full lot: video, prices, quantity, notes, WhatsApp reserve. Indexed unless sold out. |
| Shop manager | Teaser + gate on the front end (`view_wholesale` is granted, but `bashaer_wholesale_status` is not `approved`). wp-admin Daily Lots is unchanged. |
| Administrator | Same as shop manager on the front end. |

## REST (live, still procedural)

Namespace `bashaer/v1`. Cart count, load more and quick view are registered from `includes/cart-count.php`, `includes/products-rest.php` and `includes/quick-view.php` until they move into `class-rest.php`.

## Swing chair customizer

Customers in the **Swing Chair** category (`swing-chair` or `swing-chairs`) get a live preview on the product page. The theme draws it. This plugin owns the catalog, the price and the cart line.

No checkout fields and no database tables were added. The choice is stored as WooCommerce line-item meta, which already shows on the cart, the checkout, the thank-you page, the order email and the admin order screen.

### Add a color

Edit `includes/swing-chair/config.php`. Add one line to the `wicker` or `cushion` `colors` list:

```php
bashaer_swing_chair_color( 'slate', __( 'Slate', 'bashaer' ), '#5C6B73', 0 ),
```

The last number is an optional extra in PKR. Leave it at `0` when the color does not change the price. The id is what is stored on the order. Do not rename an id that is already on open orders.

Set `allowCustomColors` to `true` or `false` on the wicker or cushion palette to show or hide the custom picker. The frame ignores that flag and stays black or white. A custom choice is stored as the name Custom plus a `#RRGGBB` hex.

### Add a model

Add an array to `models` in the same file:

```php
array(
    'id'         => 'pod',
    'name'       => __( 'Pod chair', 'bashaer' ),
    'size'       => __( 'Seat about 90 × 70 cm', 'bashaer' ),
    'base_price' => 24900,
    'match'      => array( 'pod' ),
    'defaults'   => array(
        'wicker'  => 'natural',
        'cushion' => 'cream',
        'frame'   => 'black',
    ),
    'layers'     => array(
        'base_black'    => 'assets/swing-chairs/pod/base-black.webp',
        'base_white'    => 'assets/swing-chairs/pod/base-white.webp',
        'wicker_mask'   => 'assets/swing-chairs/pod/wicker-mask.png',
        'wicker_shade'  => 'assets/swing-chairs/pod/wicker-shade.webp',
        'cushion_mask'  => 'assets/swing-chairs/pod/cushion-mask.png',
        'cushion_shade' => 'assets/swing-chairs/pod/cushion-shade.webp',
    ),
),
```

`match` is matched against the product name. The longest phrase wins, so `double with stand` beats `double`. Paths are relative to the theme unless they are full `https://` URLs.

`bashaer/swing_chair_catalog` can replace the whole catalog. `bashaer/swing_chair_category_slugs` can change which categories show the customizer.

### Prepare the image layers

Each model needs five files in `assets/swing-chairs/{id}/`. The folders that ship are `ball`, `double` and `egg`. Every file is **1600 × 1600** with the same framing.

| File | What it is |
|---|---|
| `base-black.webp` | Full photo with the black frame |
| `base-white.webp` | The same photo with the white frame |
| `wicker-mask.png` | Alpha mask of the rattan only |
| `wicker-shade.webp` | Weave shading, multiplied over the wicker color |
| `cushion-mask.png` | Alpha mask of the cushion only |
| `cushion-shade.webp` | Cushion shading, multiplied over the cushion color |

The preview is one square. The base photo swaps with the frame toggle. Wicker and cushion are colored divs clipped with `mask-image`, and the shade image inside each div uses `mix-blend-mode: multiply`. Swatches only change those two background colors. Add a model by copying a folder and adding its paths, name, size and `base_price` in `config.php`.

Models that ship today:

| Folder | Chair |
|---|---|
| `single-egg` | Single-seater egg / basket, hanging |
| `double-seater` | Double-seater hanging swing |
| `egg-with-stand` | Hanging chair with floor stand and cushion (cushion about 41 × 41 in) |
| `ceiling-mount` | Hanging chair without a stand, ceiling or hook mount |
| `jhula` | Jhula / jhoola bench swing |
| `double-with-stand` | Double-seater with floor stand and cushion set |

### Cart lines

`tests/swing-chair-validate.php` checks that only catalog colors pass, the frame stays black or white, a custom wicker hex must be `#RRGGBB`, and two different color sets get different cart signatures. Run it from this plugin:

```
php tests/swing-chair-validate.php
```

### Turn it on

Create a product category with slug `swing-chair` (a child of Furniture is fine) and assign the swing products to it. The category cards then show **Customize** instead of Add to cart. The product page shows the preview. Set each product's WooCommerce price to whatever you like for the admin list. The amount charged is `base_price` plus any color `extra` from the config.
