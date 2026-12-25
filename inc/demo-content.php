<?php
/**
 * Demo content — the whole starter site in one click.
 *
 * Tools -> OfflineOps demo data. Builds the catalogue (products, colour and size
 * attributes with their swatches, category images), sets up the Home page,
 * and can fill About and Contact with placeholder copy so a fresh install
 * looks like the demo rather than an empty shop.
 *
 * Theme code rather than a mu-plugin: the point is that installing the theme
 * somewhere else reproduces the same site. A mu-plugin has to be copied by
 * hand and is invisible on the Plugins screen, which is exactly the thing that
 * does not travel with a theme.
 *
 * Administrators only, and nothing here runs on its own — every action is a
 * button press on that screen.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const OFFLINEOPS_SEED_FLAG = 'offlineops_demo_seeded';
/** Marks a sideloaded demo image with its source filename, so it is only ever sideloaded once. */
const OFFLINEOPS_SEED_IMAGE_META = '_offlineops_seed_file';
/** Marks a seeded product, so the undo removes demo data and nothing else. */
const OFFLINEOPS_SEED_PRODUCT_META = '_offlineops_seed_sku';

add_action( 'admin_menu', function () {
	add_management_page(
		'OfflineOps demo data',
		'OfflineOps demo data',
		'manage_options',
		'offlineops-seed',
		'offlineops_seed_screen'
	);
} );

function offlineops_seed_screen(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Nope.' );
	}
	$done = get_option( OFFLINEOPS_SEED_FLAG );

	if ( isset( $_POST['offlineops_seed_go'] ) && check_admin_referer( 'offlineops_seed' ) ) {
		$result = offlineops_seed_run();
		echo '<div class="notice notice-success"><p><strong>Seeded.</strong> ' . esc_html( $result ) . '</p></div>';
		$done = true;
	}
	if ( isset( $_POST['offlineops_seed_undo'] ) && check_admin_referer( 'offlineops_seed' ) ) {
		$n = offlineops_seed_undo();
		echo '<div class="notice notice-warning"><p>Removed ' . (int) $n . ' demo products.</p></div>';
		$done = false;
	}
	if ( isset( $_POST['offlineops_rebuild_lookup'] ) && check_admin_referer( 'offlineops_seed' ) ) {
		echo '<div class="notice notice-success"><p>Lookup tables: ' . esc_html( offlineops_rebuild_lookup_tables() ) . '</p></div>';
	}
	if ( isset( $_POST['offlineops_seed_media'] ) && check_admin_referer( 'offlineops_seed' ) ) {
		echo '<div class="notice notice-success"><p>Media: ' . esc_html( offlineops_seed_media() ) . '</p></div>';
	}
	if ( isset( $_POST['offlineops_create_pages'] ) && check_admin_referer( 'offlineops_seed' ) ) {
		echo '<div class="notice notice-info"><p>Pages: ' . esc_html( offlineops_seed_create_pages_only() ) . '</p></div>';
	}
	if ( isset( $_POST['offlineops_seed_pages'] ) && check_admin_referer( 'offlineops_seed' ) ) {
		echo '<div class="notice notice-success"><p>Pages: ' . esc_html( offlineops_seed_pages() ) . '</p></div>';
	}
	if ( isset( $_POST['offlineops_checkout_classic'] ) && check_admin_referer( 'offlineops_seed' ) ) {
		echo '<div class="notice notice-success"><p>' . esc_html( offlineops_switch_checkout( 'classic' ) ) . '</p></div>';
	}
	if ( isset( $_POST['offlineops_checkout_block'] ) && check_admin_referer( 'offlineops_seed' ) ) {
		echo '<div class="notice notice-success"><p>' . esc_html( offlineops_switch_checkout( 'block' ) ) . '</p></div>';
	}
	?>
	<div class="wrap">
		<h1>OfflineOps demo data</h1>
		<p>Creates a clothing catalogue — 24 products across women's, men's,
		   shoes, bags and accessories — with colour and size attributes wired
		   to the theme's swatches. Also sets up a storefront homepage if none is configured.</p>
		<p><strong>Demo content.</strong> This ships with the theme so a new install can be filled in one click. On a real store, use <em>Undo</em> below before handover so the client does not inherit the sample products.</p>
		<form method="post">
			<?php wp_nonce_field( 'offlineops_seed' ); ?>
			<p>
				<button class="button button-primary" name="offlineops_seed_go" value="1">
					<?php echo $done ? 'Re-seed' : 'Seed demo products + homepage'; ?>
				</button>
				<button class="button" name="offlineops_seed_media" value="1">Add slider + category images</button>
				<button class="button" name="offlineops_create_pages" value="1">Create pages only</button>
				<button class="button" name="offlineops_seed_pages" value="1">Fill About + Contact pages</button>
				<button class="button" name="offlineops_rebuild_lookup" value="1">Rebuild Woo lookup tables (fixes filters)</button>
				<?php if ( $done ) : ?>
					<button class="button" name="offlineops_seed_undo" value="1"
						onclick="return confirm('Delete all demo products?')">Remove demo data</button>
				<?php endif; ?>
			</p>
		</form>
		<hr>
		<h2>Checkout mode</h2>
		<p>The theme adds Iran's provinces and cities natively (Store Settings → General → تسویه‌حساب).
		   The province select is server-rendered and works in both modes; the city dropdown loads on
		   classic checkout only — block checkout keeps the native state select and a text city field.
		   Persian WooCommerce, if active with its own cities feature on, takes precedence. Current mode:
		   <strong><?php echo esc_html( offlineops_checkout_mode() ); ?></strong>.</p>
		<form method="post">
			<?php wp_nonce_field( 'offlineops_seed' ); ?>
			<button class="button button-primary" name="offlineops_checkout_classic" value="1">Use classic checkout</button>
			<button class="button" name="offlineops_checkout_block" value="1">Back to block checkout</button>
		</form>
	</div>
	<?php
}


/** Report which checkout the Checkout page currently uses. */
function offlineops_checkout_mode(): string {
	// This screen is reachable with WooCommerce switched off, and a fatal here
	// takes out the whole Tools page.
	if ( ! function_exists( 'wc_get_page_id' ) ) {
		return 'WooCommerce is not active';
	}
	$id = wc_get_page_id( 'checkout' );
	if ( $id <= 0 ) {
		return 'no checkout page';
	}
	$content = (string) get_post_field( 'post_content', $id );
	if ( false !== strpos( $content, 'woocommerce/checkout' ) ) {
		return 'block';
	}
	if ( false !== strpos( $content, 'woocommerce_checkout' ) ) {
		return 'classic';
	}
	return 'unknown';
}

/**
 * Swap the Checkout page between the block and the shortcode.
 *
 * The previous content is kept in post meta, so switching back restores the
 * exact markup rather than a reconstruction of it.
 */
function offlineops_switch_checkout( string $mode ): string {
	if ( ! function_exists( 'wc_get_page_id' ) ) {
		return 'WooCommerce is not active.';
	}
	$id = wc_get_page_id( 'checkout' );
	if ( $id <= 0 ) {
		return 'No checkout page found.';
	}
	$current = (string) get_post_field( 'post_content', $id );

	if ( 'classic' === $mode ) {
		if ( false === strpos( $current, 'woocommerce/checkout' ) ) {
			return 'Already on classic checkout.';
		}
		update_post_meta( $id, '_offlineops_block_checkout_backup', $current );
		wp_update_post( array( 'ID' => $id, 'post_content' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->' ) );
		return 'Switched to classic checkout. Persian WooCommerce province/city should now load.';
	}

	$backup = (string) get_post_meta( $id, '_offlineops_block_checkout_backup', true );
	if ( '' === $backup ) {
		$backup = '<!-- wp:woocommerce/checkout /-->';
	}
	wp_update_post( array( 'ID' => $id, 'post_content' => $backup ) );
	return 'Restored block checkout.';
}

/** Create (or fetch) a global product attribute and return its taxonomy name. */
function offlineops_seed_attribute( string $label, string $slug, string $swatch ): string {
	$taxonomy = wc_attribute_taxonomy_name( $slug );
	$id       = wc_attribute_taxonomy_id_by_name( $slug );

	if ( ! $id ) {
		$id = wc_create_attribute( array(
			'name'         => $label,
			'slug'         => $slug,
			'type'         => 'select',
			'order_by'     => 'menu_order',
			'has_archives' => false,
		) );
		if ( is_wp_error( $id ) ) {
			return '';
		}
		// Register immediately; Woo normally does this on the next request.
		register_taxonomy(
			$taxonomy,
			'product',
			array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false )
		);
	}
	update_option( 'offlineops_swatch_type_' . $id, $swatch );
	return $taxonomy;
}

/** Create a term and attach its swatch colour. */
function offlineops_seed_term( string $taxonomy, string $name, string $slug, string $color = '' ): int {
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( $term ) {
		$id = (int) $term->term_id;
	} else {
		$new = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
		if ( is_wp_error( $new ) ) {
			return 0;
		}
		$id = (int) $new['term_id'];
	}
	if ( $color ) {
		update_term_meta( $id, 'offlineops_swatch_color', $color );
	}
	return $id;
}

/** Sideload one generated image from the theme's seed-assets folder. */
function offlineops_seed_image( string $file, string $title ): int {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	// One attachment per source file. The catalogue reuses the same handful
	// of photographs across many products, and re-running the seeder used to
	// sideload a fresh copy every time — a media library full of duplicates
	// and a slower run each pass.
	$existing = get_posts( array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => OFFLINEOPS_SEED_IMAGE_META,
		'meta_value'     => $file,
	) );
	if ( $existing ) {
		return (int) $existing[0];
	}

	$path = get_template_directory() . '/seed-assets/' . $file;
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	$tmp = wp_tempnam( $file );
	copy( $path, $tmp );

	$id = media_handle_sideload(
		array( 'name' => $file, 'tmp_name' => $tmp ),
		0,
		$title
	);
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp );
		return 0;
	}

	update_post_meta( (int) $id, OFFLINEOPS_SEED_IMAGE_META, $file );

	return (int) $id;
}


/**
 * Attach category thumbnails and populate the Store Settings slider.
 *
 * Both are theme-side concerns the seeder would otherwise leave empty: the
 * category tiles fall back to a flat colour and the slider renders nothing
 * at all, which looks like a broken home page rather than an unconfigured one.
 */
function offlineops_seed_media(): string {
	$done = array();

	// Category thumbnails. Woo reads term meta 'thumbnail_id'. Every
	// category has its own seed asset; a tile with no image falls back to a
	// flat colour, which reads as a broken tile rather than an unconfigured
	// one.
	$cat_imgs = array(
		'women'       => array( 'cat-women.jpg',       'زنانه' ),
		'men'         => array( 'cat-men.jpg',         'مردانه' ),
		'shoes'       => array( 'cat-shoes.jpg',       'کفش' ),
		'bags'        => array( 'cat-bags.jpg',        'کیف' ),
		'accessories' => array( 'cat-accessories.jpg', 'اکسسوری' ),
	);
	foreach ( $cat_imgs as $slug => $info ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term || is_wp_error( $term ) ) {
			continue;
		}
		if ( get_term_meta( $term->term_id, 'thumbnail_id', true ) ) {
			continue; // Never overwrite a real image someone uploaded.
		}
		$id = offlineops_seed_image( $info[0], $info[1] );
		if ( $id ) {
			update_term_meta( $term->term_id, 'thumbnail_id', $id );
			$done[] = 'cat:' . $slug;
		}
	}

	// Slider slides, written into the theme's own option array.
	$opts = get_option( 'offlineops_settings', array() );
	if ( ! is_array( $opts ) ) {
		$opts = array();
	}
	$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	$slides = array(
		array( 'banner-collection.jpg', 'استایلی که خودت هستی', 'پوشاک زنانه و مردانه با پارچه‌های باکیفیت و دوخت تمیز.', 'مشاهده فروشگاه', $shop ),
		array( 'banner-style.jpg',      'پاییز، لایه‌لایه',      'بافت، شال و پالتو؛ کالکشن جدید رسیده است.',            'دیدن کالکشن',     $shop ),
		array( 'banner-sale.jpg',       'تخفیف‌های این هفته',    'تا ۱۵٪ تخفیف روی مدل‌های منتخب.',                      'دیدن تخفیف‌ها',   $shop ),
	);
	foreach ( $slides as $i => $slide ) {
		$n = $i + 1;
		if ( ! empty( $opts[ "slide{$n}_image" ] ) ) {
			continue; // A slide already configured is left alone.
		}
		$id = offlineops_seed_image( $slide[0], $slide[1] );
		if ( ! $id ) {
			continue;
		}
		$opts[ "slide{$n}_image" ] = $id;
		$opts[ "slide{$n}_title" ] = $slide[1];
		$opts[ "slide{$n}_text" ]  = $slide[2];
		$opts[ "slide{$n}_cta" ]   = $slide[3];
		$opts[ "slide{$n}_url" ]   = $slide[4];
		$done[] = 'slide:' . $n;
	}
	// Home rows. The theme defaults slots six and seven to "none" so a fresh
	// install is not noisy, but the demo catalogue has five categories and
	// the point of five slots is lost if they sit half empty. Only ever
	// fills a slot the client has never touched.
	$demo_rows = array(
		1 => array( 'women',       'جدیدترین‌های زنانه', 'شومیز، پالتو، مانتو و شلوار' ),
		2 => array( 'men',         'جدیدترین‌های مردانه', 'کت‌تک، پیراهن و شلوار کتان' ),
		3 => array( 'shoes',       'کفش‌های تازه',       'کتانی، بوت، پاشنه‌دار و رسمی' ),
		4 => array( 'bags',        'کیف و کوله',         'دوشی، زنجیری و کوله‌پشتی' ),
		5 => array( 'accessories', 'اکسسوری',            'شال، کمربند و لوازم جانبی' ),
	);
	foreach ( $demo_rows as $n => $row ) {
		if ( isset( $opts[ "row{$n}_cat" ] ) && '' !== trim( (string) $opts[ "row{$n}_cat" ] ) ) {
			continue;
		}
		$opts[ "row{$n}_cat" ]   = $row[0];
		$opts[ "row{$n}_title" ] = $row[1];
		$opts[ "row{$n}_sub" ]   = $row[2];
		$done[]                  = 'row:' . $n;
	}

	update_option( 'offlineops_settings', $opts );

	return $done ? implode( ', ', $done ) : 'nothing to add (already present)';
}

/**
 * Rebuild WooCommerce's lookup tables.
 *
 * The filter blocks do not count products by querying posts; they read
 * wc_product_attributes_lookup and wc_product_meta_lookup. Those tables are
 * maintained by Woo's admin save path, so products created programmatically
 * never land in them. Every count then comes back zero and Woo marks each
 * filter wc-block-product-filter--hidden — the filters render but are
 * display:none, which looks exactly like them not existing.
 */
function offlineops_rebuild_lookup_tables(): string {
	$done = array();

	// Price / stock lookup, per product.
	if ( function_exists( 'wc_update_product_lookup_tables' ) ) {
		$ids = wc_get_products( array( 'limit' => -1, 'return' => 'ids', 'status' => 'any' ) );
		foreach ( $ids as $id ) {
			if ( function_exists( 'wc_update_product_lookup_tables_column' ) ) {
				foreach ( array( 'min_max_price', 'stock_quantity', 'sku', 'stock_status', 'rating_count', 'average_rating', 'total_sales', 'downloadable', 'virtual', 'onsale' ) as $column ) {
					wc_update_product_lookup_tables_column( $column );
					break; // Column helpers run store-wide; one call is enough.
				}
			}
			$product = wc_get_product( $id );
			if ( $product ) {
				$product->save(); // Triggers the lookup write for this product.
			}
		}
		$done[] = sprintf( 'meta lookup: %d products', count( $ids ) );
	}

	// Attribute lookup — what the colour and size filters count from.
	$regenerator = '\\Automattic\\WooCommerce\\Internal\\ProductAttributesLookup\\DataRegenerator';
	if ( class_exists( $regenerator ) && function_exists( 'wc_get_container' ) ) {
		try {
			$instance = wc_get_container()->get( $regenerator );
			if ( method_exists( $instance, 'initiate_regeneration' ) ) {
				$instance->initiate_regeneration();
				$done[] = 'attribute lookup: regeneration started';
			}
		} catch ( \Throwable $e ) {
			$done[] = 'attribute lookup failed: ' . $e->getMessage();
		}
	}

	// The lookup table is only consulted when this option is on.
	update_option( 'woocommerce_attribute_lookup_enabled', 'yes' );
	wc_delete_product_transients();

	return $done ? implode( ' | ', $done ) : 'nothing to rebuild';
}

/**
 * Claim a product the old seeder made, instead of duplicating it.
 *
 * Matches on the exact title and refuses anything that already carries a SKU
 * or a marker — so a product the shop added itself is never silently
 * absorbed into the demo catalogue and then removed by the undo.
 *
 * @return int Adopted product id, or 0.
 */
function offlineops_adopt_legacy_product( string $name, string $sku ): int {
	$q = new WP_Query( array(
		'post_type'      => 'product',
		'title'          => $name,
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'post_status'    => 'any',
		'no_found_rows'  => true,
	) );

	if ( empty( $q->posts ) ) {
		return 0;
	}

	$id      = (int) $q->posts[0];
	$product = wc_get_product( $id );

	if ( ! $product || $product->get_sku() || get_post_meta( $id, OFFLINEOPS_SEED_PRODUCT_META, true ) ) {
		return 0;
	}

	$product->set_sku( $sku );
	$product->save();
	update_post_meta( $id, OFFLINEOPS_SEED_PRODUCT_META, $sku );

	return $id;
}

function offlineops_seed_run(): string {
	if ( ! class_exists( 'WC_Product_Variable' ) ) {
		return 'WooCommerce is not active.';
	}
	@set_time_limit( 300 );

	$tax_color = offlineops_seed_attribute( 'رنگ', 'color', 'color' );
	$tax_size  = offlineops_seed_attribute( 'اندازه', 'size', 'label' );
	if ( ! $tax_color || ! $tax_size ) {
		return 'Could not create attributes.';
	}

	$colors = array(
		'white'    => array( 'سفید',    '#f2efe9' ),
		'black'    => array( 'مشکی',    '#2b2a28' ),
		'grey'     => array( 'طوسی',    '#8d9096' ),
		'cream'    => array( 'کرم',     '#ded3c0' ),
		'navy'     => array( 'سرمه‌ای', '#35435c' ),
		'olive'    => array( 'زیتونی',  '#5c6b4f' ),
		'brown'    => array( 'قهوه‌ای', '#7a5230' ),
		'burgundy' => array( 'شرابی',   '#6d2436' ),
	);
	foreach ( $colors as $slug => $c ) {
		offlineops_seed_term( $tax_color, $c[0], $slug, $c[1] );
	}

	// Clothing sizes: garment sizes for apparel, EU sizes for shoes.
	$sizes = array(
		's'  => 'S',
		'm'  => 'M',
		'l'  => 'L',
		'xl' => 'XL',
		'38' => '۳۸',
		'39' => '۳۹',
		'40' => '۴۰',
		'41' => '۴۱',
		'42' => '۴۲',
		'43' => '۴۳',
	);
	foreach ( $sizes as $slug => $name ) {
		offlineops_seed_term( $tax_size, $name, $slug );
	}

	// Five categories, because the home page offers five row slots and a
	// three-category catalogue leaves two of them untestable.
	$cats = array();
	foreach ( array(
		'women'       => 'زنانه',
		'men'         => 'مردانه',
		'shoes'       => 'کفش',
		'bags'        => 'کیف',
		'accessories' => 'اکسسوری',
	) as $slug => $name ) {
		$t = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $t ) {
			$t = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
			$cats[ $slug ] = is_wp_error( $t ) ? 0 : (int) $t['term_id'];
		} else {
			$cats[ $slug ] = (int) $t->term_id;
		}
	}

	/*
	 * The catalogue.
	 *
	 * Twenty-four products rather than six. Six was enough to see that a card
	 * renders and far too few to see how anything behaves: rows repeated the
	 * same products, pagination never appeared, the filters had nothing to
	 * filter, and every query-count measurement was taken against a catalogue
	 * no real shop would have.
	 *
	 * An entry with sizes becomes a variable product with one variation per
	 * colour and size. An entry without becomes a simple product that still
	 * carries its colours as a visible attribute, so the card swatches are
	 * exercised on both kinds.
	 *
	 * 'img' is a seed-assets basename and is deliberately reused across
	 * products — offlineops_seed_image() sideloads each file once and hands
	 * back the same attachment thereafter.
	 */
	$catalogue = array(
		/* ---- پوشاک زنانه ---- */
		array( 'sku' => 'OO-WMN-PALTO', 'name' => 'پالتو کتی وین', 'img' => 'coat', 'cat' => 'women',
			'desc' => 'پالتو کتی بلند با برش کلاسیک و یقه پهن. مناسب استایل رسمی و مهمانی.',
			'short' => 'برش کلاسیک، یقه پهن.',
			'price' => 12500000, 'colors' => array( 'black', 'cream', 'grey' ), 'sizes' => array( 's', 'm', 'l', 'xl' ) ),
		array( 'sku' => 'OO-WMN-SHIRT', 'name' => 'شومیز لوکا', 'img' => 'shirt', 'cat' => 'women',
			'desc' => 'شومیز سبک با یقه نرم، مناسب استفاده روزمره و رسمی.',
			'short' => 'پارچه سبک و نرم.',
			'price' => 4600000, 'colors' => array( 'white', 'cream', 'black' ), 'sizes' => array( 's', 'm', 'l', 'xl' ) ),
		array( 'sku' => 'OO-WMN-PONCHO', 'name' => 'پانچو الگانت', 'img' => 'coat', 'cat' => 'women',
			'desc' => 'پانچو با برش رها، روی استایل‌های زمستانی لایه‌لایه پوشیده شود.',
			'short' => 'برش رها، آزاد.',
			'price' => 8500000, 'colors' => array( 'cream', 'black' ), 'sizes' => array( 'm', 'l' ) ),
		array( 'sku' => 'OO-WMN-TROUSERS', 'name' => 'شلوار فلو زغالی', 'img' => 'trousers', 'cat' => 'women',
			'desc' => 'شلوار فلو با کمر بلند و اتوی ثابت، قد را کشیده‌تر نشان می‌دهد.',
			'short' => 'کمر بلند، فلو.',
			'price' => 5900000, 'colors' => array( 'black', 'grey' ), 'sizes' => array( 's', 'm', 'l', 'xl' ) ),
		array( 'sku' => 'OO-WMN-BLAZER', 'name' => 'کت مارال', 'img' => 'men', 'cat' => 'women',
			'desc' => 'کت ساختارمند با سرشانه تقویت‌شده، مناسب استایل رسمی و اداری.',
			'short' => 'برش ساختارمند، سرشانه.',
			'price' => 7900000, 'colors' => array( 'grey', 'black' ), 'sizes' => array( 's', 'm', 'l' ) ),
		array( 'sku' => 'OO-WMN-MANTO', 'name' => 'مانتو بهار', 'img' => 'coat', 'cat' => 'women',
			'desc' => 'مانتو سبک با برش روان، مناسب بهار و تابستان.',
			'short' => 'برش روان، سبک.',
			'price' => 6400000, 'colors' => array( 'olive', 'cream' ), 'sizes' => array( 's', 'm', 'l', 'xl' ) ),
		array( 'sku' => 'OO-WMN-BLOUSE', 'name' => 'بلوز حریر', 'img' => 'shirt', 'cat' => 'women',
			'desc' => 'بلوز حریر با آستین سرشانه‌دار، مناسب مهمانی و دورهمی.',
			'short' => 'حریر، آستین سرشانه‌دار.',
			'price' => 2800000, 'colors' => array( 'cream', 'black' ), 'sizes' => array() ),

		/* ---- پوشاک مردانه ---- */
		array( 'sku' => 'OO-MEN-BLAZER', 'name' => 'کت تک مردانه آریا', 'img' => 'men', 'cat' => 'men',
			'desc' => 'کت تک مردانه با برش اسلیم، مناسب مجالس رسمی و اداری.',
			'short' => 'برش اسلیم، دوم دکمه.',
			'price' => 9800000, 'colors' => array( 'navy', 'black', 'grey' ), 'sizes' => array( 's', 'm', 'l', 'xl' ) ),
		array( 'sku' => 'OO-MEN-SHIRT', 'name' => 'پیراهن جین لینک', 'img' => 'shirt', 'cat' => 'men',
			'desc' => 'پیراهن جین نخی با یقه دکمه‌دار، مناسب استفاده روزمره.',
			'short' => 'جین نخی، روزمره.',
			'price' => 3200000, 'colors' => array( 'navy', 'black' ), 'sizes' => array( 's', 'm', 'l', 'xl' ) ),
		array( 'sku' => 'OO-MEN-TROUSERS', 'name' => 'شلوار کتان اسلیم', 'img' => 'trousers', 'cat' => 'men',
			'desc' => 'شلوار کتان اسلیم با کمی کشسانی، برای نشستن طولانی راحت است.',
			'short' => 'برش اسلیم، کشسانی.',
			'price' => 2900000, 'colors' => array( 'black', 'navy', 'grey' ), 'sizes' => array( 's', 'm', 'l', 'xl' ) ),
		array( 'sku' => 'OO-MEN-COAT', 'name' => 'پالتو مردانه باران', 'img' => 'coat', 'cat' => 'men',
			'desc' => 'پالتو مردانه با آستر و یقه ایستاده، مناسب هوای سرد.',
			'short' => 'آستردار، یقه ایستاده.',
			'price' => 11200000, 'colors' => array( 'black', 'navy' ), 'sizes' => array( 'm', 'l', 'xl' ) ),
		array( 'sku' => 'OO-MEN-TSHIRT', 'name' => 'تی‌شرت پنبه‌ای', 'img' => 'men', 'cat' => 'men',
			'desc' => 'تی‌شرت نخی صد‌در‌صد با یقه گرد، در رنگ‌های مختلف.',
			'short' => 'نخ صد‌در‌صد، یقه گرد.',
			'price' => 1200000, 'colors' => array( 'white', 'black', 'olive' ), 'sizes' => array() ),
		array( 'sku' => 'OO-MEN-SUIT', 'name' => 'ست کت و شلوار مجلسی', 'img' => 'men', 'cat' => 'men',
			'desc' => 'ست کت و شلوار مجلسی با آستر ساتن، مناسب مراسم و مجالس رسمی.',
			'short' => 'ست، آستر ساتن.',
			'price' => 15500000, 'colors' => array( 'black', 'navy' ), 'sizes' => array( 's', 'm', 'l' ) ),

		/* ---- کفش ---- */
		array( 'sku' => 'OO-SHO-HEEL', 'name' => 'کفش پاشنه‌دار کانی', 'img' => 'heels', 'cat' => 'shoes',
			'desc' => 'کفش پاشنه‌دار با پاشنه ۷ سانتی و پنجه گرد، مناسب استایل رسمی.',
			'short' => 'پاشنه ۷ سانتی، پنجه گرد.',
			'price' => 4200000, 'colors' => array( 'black', 'burgundy' ), 'sizes' => array( '38', '39', '40', '41' ) ),
		array( 'sku' => 'OO-SHO-SNEAKER', 'name' => 'کتانی ری', 'img' => 'casual', 'cat' => 'shoes',
			'desc' => 'کتانی سبک با زیره نرم و ضدلغزش، مناسب استفاده روزمره و ورزشی.',
			'short' => 'زیره نرم، سبک.',
			'price' => 3800000, 'colors' => array( 'white', 'black' ), 'sizes' => array( '39', '40', '41', '42', '43' ) ),
		array( 'sku' => 'OO-SHO-BOOT', 'name' => 'نیم‌ بوت چرم', 'img' => 'casual', 'cat' => 'shoes',
			'desc' => 'نیم‌ بوت چرم طبیعی با زیپ کناری و زیره لغنده.',
			'short' => 'چرم طبیعی، زیپ کناری.',
			'price' => 5600000, 'colors' => array( 'brown', 'black' ), 'sizes' => array( '38', '39', '40', '41', '42', '43' ) ),
		array( 'sku' => 'OO-SHO-LOAFER', 'name' => 'کفش رسمی لوفر', 'img' => 'casual', 'cat' => 'shoes',
			'desc' => 'کفش رسمی لوفر با زیره چرم، مناسب کت و شلوار و استایل رسمی.',
			'short' => 'زیره چرم، رسمی.',
			'price' => 4900000, 'colors' => array( 'brown', 'black' ), 'sizes' => array( '40', '41', '42', '43' ) ),
		array( 'sku' => 'OO-SHO-SANDAL', 'name' => 'صندل تابستانی', 'img' => 'heels', 'cat' => 'shoes',
			'desc' => 'صندل تابستانی سبک با بند قابل تنظیم.',
			'short' => 'بند قابل تنظیم، سبک.',
			'price' => 1900000, 'colors' => array( 'cream', 'brown' ), 'sizes' => array() ),

		/* ---- کیف و کوله ---- */
		array( 'sku' => 'OO-BAG-MINI', 'name' => 'کیف دوشی مینی', 'img' => 'bag', 'cat' => 'bags',
			'desc' => 'کیف دوشی مینی با بند قابل تنظیم، مناسب استفاده روزمره و مهمانی.',
			'short' => 'بند قابل تنظیم، مینی.',
			'price' => 2400000, 'colors' => array( 'black', 'brown' ), 'sizes' => array() ),
		array( 'sku' => 'OO-BAG-BACKPACK', 'name' => 'کوله‌پشتی شهری', 'img' => 'bag', 'cat' => 'bags',
			'desc' => 'کوله‌پشتی شهری با محفظه لپ‌تاپ و پارچه ضدآب.',
			'short' => 'محفظه لپ‌تاپ، ضدآب.',
			'price' => 1800000, 'colors' => array( 'black', 'navy' ), 'sizes' => array() ),
		array( 'sku' => 'OO-BAG-CROSS', 'name' => 'کیف زنجیری چرم', 'img' => 'bag', 'cat' => 'bags',
			'desc' => 'کیف دوشی چرم با چند محفظه و زنجیر فلزی.',
			'short' => 'چند محفظه، زنجیر.',
			'price' => 3100000, 'colors' => array( 'brown', 'black' ), 'sizes' => array() ),

		/* ---- اکسسوری ---- */
		array( 'sku' => 'OO-ACC-SCARF', 'name' => 'شال ابریشم', 'img' => 'scarf', 'cat' => 'accessories',
			'desc' => 'شال ابریشم سبک با لبه دوخت دستی.',
			'short' => 'ابریشم، لبه دوخت دستی.',
			'price' => 950000, 'colors' => array( 'cream', 'navy', 'burgundy' ), 'sizes' => array() ),
		array( 'sku' => 'OO-ACC-BELT', 'name' => 'کمربند چرم', 'img' => 'scarf', 'cat' => 'accessories',
			'desc' => 'کمربند چرم طبیعی با سگک فلزی، در سایزهای مختلف.',
			'short' => 'چرم طبیعی، سگک فلزی.',
			'price' => 750000, 'colors' => array( 'brown', 'black' ), 'sizes' => array() ),
		array( 'sku' => 'OO-ACC-WOOL', 'name' => 'شال پشمی', 'img' => 'scarf', 'cat' => 'accessories',
			'desc' => 'شال پشمی گرم با ریشه، مناسب هوای سرد.',
			'short' => 'پشم گرم، ریشه‌دار.',
			'price' => 1350000, 'colors' => array( 'grey', 'burgundy', 'navy' ), 'sizes' => array() ),
	);

	$made    = 0;
	$adopted = 0;

	foreach ( $catalogue as $item ) {
		// SKU rather than title. get_page_by_title() has been deprecated
		// since WordPress 6.2, and a SKU is what a shop identifies a product
		// by anyway — so re-running the seeder adds what is missing instead
		// of duplicating what is there.
		if ( wc_get_product_id_by_sku( $item['sku'] ) ) {
			continue;
		}

		// An earlier version of this seeder created products with no SKU.
		// Adopt one of those rather than standing a duplicate beside it:
		// same name, no marker of its own, so it can only be ours.
		$previous = offlineops_adopt_legacy_product( $item['name'], $item['sku'] );
		if ( $previous ) {
			$adopted++;
			continue;
		}

		$variable = ! empty( $item['sizes'] );
		$p        = $variable ? new WC_Product_Variable() : new WC_Product_Simple();

		$p->set_name( $item['name'] );
		$p->set_sku( $item['sku'] );
		$p->set_status( 'publish' );
		$p->set_catalog_visibility( 'visible' );
		$p->set_description( $item['desc'] );
		$p->set_short_description( $item['short'] );
		$p->set_category_ids( array_filter( array( $cats[ $item['cat'] ] ?? 0 ) ) );

		$attributes = array();

		$a1 = new WC_Product_Attribute();
		$a1->set_id( wc_attribute_taxonomy_id_by_name( 'color' ) );
		$a1->set_name( $tax_color );
		$a1->set_options( $item['colors'] );
		$a1->set_visible( true );
		// A simple product still shows its colours on the card; it just has
		// no variations behind them.
		$a1->set_variation( $variable );
		$attributes[] = $a1;

		if ( $variable ) {
			$a2 = new WC_Product_Attribute();
			$a2->set_id( wc_attribute_taxonomy_id_by_name( 'size' ) );
			$a2->set_name( $tax_size );
			$a2->set_options( $item['sizes'] );
			$a2->set_visible( true );
			$a2->set_variation( true );
			$attributes[] = $a2;
		}

		$p->set_attributes( $attributes );

		if ( ! $variable ) {
			$p->set_regular_price( (string) $item['price'] );
		}

		$pid = $p->save();

		if ( ! $pid ) {
			continue;
		}

		update_post_meta( $pid, OFFLINEOPS_SEED_PRODUCT_META, $item['sku'] );

		wp_set_object_terms( $pid, $item['colors'], $tax_color );
		if ( $variable ) {
			wp_set_object_terms( $pid, $item['sizes'], $tax_size );
		}

		$main = offlineops_seed_image( $item['img'] . '-1.jpg', $item['name'] );
		$alt  = offlineops_seed_image( $item['img'] . '-2.jpg', $item['name'] . ' — نمای دوم' );
		if ( $main ) {
			set_post_thumbnail( $pid, $main );
		}
		if ( $alt ) {
			update_post_meta( $pid, '_product_image_gallery', (string) $alt );
		}

		if ( $variable ) {
			// One variation per colour and size combination.
			$i = 0;
			foreach ( $item['colors'] as $c ) {
				foreach ( $item['sizes'] as $s ) {
					$v = new WC_Product_Variation();
					$v->set_parent_id( $pid );
					$v->set_attributes( array( $tax_color => $c, $tax_size => $s ) );
					// Larger sizes cost more; a flat price across variations
					// would not exercise Woo's price-range display.
					$bump = in_array( $s, array( 'xl', '42', '43' ), true ) ? 1.18 : 1.0;
					$v->set_regular_price( (string) (int) round( $item['price'] * $bump ) );
					if ( 0 === $i ) {
						$v->set_sale_price( (string) (int) round( $item['price'] * $bump * 0.85 ) );
					}
					$v->set_stock_status( 3 === $i ? 'outofstock' : 'instock' );
					$v->set_manage_stock( false );
					$v->save();
					$i++;
				}
			}

			$p = wc_get_product( $pid );
			$p->save();
		}

		$made++;
	}

	$media  = offlineops_seed_media();
	$lookup = offlineops_rebuild_lookup_tables();

	wc_delete_product_transients();
	delete_transient( 'wc_attribute_taxonomies' );
	// Theme pattern files are cached against the theme version; clear it so
	// newly added patterns are picked up without a version bump.
	delete_transient( 'wp_theme_files_pattern_cache' );
	update_option( OFFLINEOPS_SEED_FLAG, time() );

	return sprintf(
		'%d products created, %d adopted from an earlier seed. Media: %s. Lookup: %s. Home: %s.',
		$made,
		$adopted,
		$media,
		$lookup,
		offlineops_seed_home_page()
	);
}

/**
 * Remove the demo catalogue.
 *
 * Scoped to products the seeder created, by the marker it writes on each one.
 * This used to delete every product on the site — fine on a fresh install and
 * catastrophic on a shop that had already started adding its own, which is
 * exactly when someone reaches for the undo button.
 */
function offlineops_seed_undo(): int {
	$q = new WP_Query( array(
		'post_type'      => 'product',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'post_status'    => 'any',
		'meta_key'       => OFFLINEOPS_SEED_PRODUCT_META,
		'meta_compare'   => 'EXISTS',
	) );
	$n = 0;
	foreach ( $q->posts as $pid ) {
		$p = wc_get_product( $pid );
		if ( $p ) {
			foreach ( $p->get_children() as $child ) {
				wp_delete_post( $child, true );
			}
		}
		wp_delete_post( $pid, true );
		$n++;
	}
	delete_option( OFFLINEOPS_SEED_FLAG );
	wc_delete_product_transients();
	return $n;
}

/**
 * Build the about and contact pages, and fill their copy with placeholders.
 *
 * Both pages are composed of dynamic blocks that read Store Settings, so
 * there are three things to do and they are easy to do out of order: write
 * the block markup into the page, point the page at the full-width template,
 * and put some words in the options the blocks read. A page with the blocks
 * but no options renders as a column of empty sections, which looks broken
 * rather than unconfigured.
 *
 * Every write is guarded. An option that already holds something is left
 * alone, so running this over the client's real copy cannot overwrite it.
 */
function offlineops_seed_pages(): string {
	$done = offlineops_seed_missing_pages( offlineops_seed_info_pages() );

	// The layout of both pages lives in the theme — templates/page-about.html
	// and templates/page-contact.html — not in post content. WordPress resolves
	// those from the slug alone, so the pages only need to exist with the right
	// slug; their content is never rendered and is deliberately left empty.
	foreach ( array_keys( offlineops_seed_info_pages() ) as $slug ) {
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( ! $existing ) {
			continue;
		}

		$id = (int) $existing->ID;

		// An explicit template assignment outranks page-{slug}.html, so a stale
		// one would quietly hold the page on the wrong layout.
		if ( get_post_meta( $id, '_wp_page_template', true ) ) {
			delete_post_meta( $id, '_wp_page_template' );
			$done[] = $slug . ':template-reset';
		}

		// Leftover block markup from the editable-page era. It renders nowhere
		// now — the template has no post-content — so clearing it stops it
		// looking like content that has gone missing.
		if ( '' !== trim( (string) $existing->post_content ) ) {
			wp_update_post( array( 'ID' => $id, 'post_content' => '' ) );
			$done[] = $slug . ':content-cleared';
		}
	}

	$opts = get_option( 'offlineops_settings', array() );
	if ( ! is_array( $opts ) ) {
		$opts = array();
	}

	$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );

	$copy = array(
		/* Contact page. */
		'contact_intro' => 'برای مشاوره خرید، پیگیری سفارش یا هر پرسش دیگری در دسترس شما هستیم. در روزهای کاری معمولاً کمتر از دو ساعت پاسخ می‌دهیم.',
		'contact_hours' => "شنبه تا چهارشنبه: ۹ تا ۱۸\nپنجشنبه: ۹ تا ۱۳\nجمعه و روزهای تعطیل: بسته",
		'contact_form_heading' => 'ارسال پیام',
		'contact_form_intro'   => 'فرم زیر را پر کنید. وارد کردن شماره تماس الزامی است تا بتوانیم سریع‌تر با شما تماس بگیریم.',

		/* About page. */
		'about_lead' => 'فروشگاه ما از یک بوتیک کوچک با انتخابی محدود شروع شد و امروز پوشاک زنانه، مردانه، کفش و اکسسوری می‌فروشد؛ لباسی که قرار است سال‌ها در کمد بماند، نه یک فصل.',
		'about_story_heading' => 'از یک بوتیک کوچک تا کمدهای شما',
		'about_story' => "کار ما با یک بوتیک کوچک و اعتماد مشتری‌های محلی شروع شد. همان روزها یک چیز را یاد گرفتیم: لباس خوب از جایی شروع می‌شود که دیده نمی‌شود — از انتخاب پارچه، از دوخت تمیز، از سایزی که همان اول درست نشسته باشد.\n\nامروز انتخاب بزرگ‌تر است اما ترتیب کار عوض نشده. هر مدل را پیش از ارسال خودمان بررسی می‌کنیم؛ اگر دوخت یا سایزی ایراد داشته باشد، پیش از بسته‌بندی کنار گذاشته می‌شود.\n\nبرای ما لباس کالای یک‌بارمصرف نیست. به همین دلیل راهنمای سایز هر محصول را دقیق می‌نویسیم و اگر سایز مناسب نبود، تا هفت روز بعد بدون قید و شرط تعویض می‌کنیم.",
		'about_craft_heading' => 'آنچه برای ما اهمیت دارد',
		'about_craft_intro'   => 'سه چیزی که در هر سفارش به آن پایبندیم.',
		'about_value1_title'  => 'پارچه باکیفیت و بادوام',
		'about_value1_text'   => 'عمده مدل‌ها از الیاف طبیعی یا پارچه‌های درجه‌یک دوخته می‌شوند؛ پارچه‌ای که بعد از چند بار شست‌وشو شکل و رنگ خودش را نگه دارد.',
		'about_value2_title'  => 'انتخاب دقیق، نه انبوه',
		'about_value2_text'   => 'هر مدل پیش از ورود به فروشگاه بررسی می‌شود. بهتر است ده لباس خوب موجود باشد تا صدها لباسی که هیچ‌کدام دوخت مطمئنی ندارند.',
		'about_value3_title'  => 'تعویض سایز بدون قید و شرط',
		'about_value3_text'   => 'اگر سایز مناسب نبود، تا هفت روز بعد لباس را تعویض می‌کنیم. راهنمای سایز هر محصول را با دقت نوشته‌ایم تا انتخاب از همان اول درست باشد.',
		'about_cta_heading'   => 'استایل خودتان را انتخاب کنید',
		'about_cta_text'      => 'مجموعه کامل پوشاک زنانه، مردانه، کفش، کیف و اکسسوری را در فروشگاه ببینید.',
		'about_cta_label'     => 'رفتن به فروشگاه',
		'about_cta_url'       => $shop,
	);

	foreach ( $copy as $key => $value ) {
		if ( isset( $opts[ $key ] ) && '' !== trim( (string) $opts[ $key ] ) ) {
			continue; // Already filled in — leave the client's words alone.
		}
		$opts[ $key ] = $value;
		$done[]       = 'opt:' . $key;
	}

	// The story image. A generated placeholder, and it reads as one — swap it
	// for a photograph of the actual shop before launch.
	if ( empty( $opts['about_image'] ) ) {
		$img = offlineops_seed_image( 'banner-collection.jpg', 'ویترین فروشگاه پوشاک' );
		if ( $img ) {
			$opts['about_image'] = $img;
			$done[]              = 'opt:about_image';
		}
	}

	update_option( 'offlineops_settings', $opts );

	return $done ? implode( ', ', $done ) : 'nothing to add (already present)';
}

function offlineops_seed_info_pages(): array {
	return array( 'about' => 'درباره ما', 'contact' => 'تماس با ما' );
}

function offlineops_seed_missing_pages( array $pages ): array {
	$result = array();
	foreach ( $pages as $slug => $title ) {
		if ( get_page_by_path( $slug, OBJECT, 'page' ) ) {
			continue;
		}
		$id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => '',
		), true );
		$result[] = $slug . ( is_wp_error( $id ) || ! $id ? ':failed' : ':created' );
	}
	return $result;
}

function offlineops_seed_home_page(): string {
	if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
		return 'existing static homepage kept';
	}

	$page = get_page_by_path( 'home', OBJECT, 'page' );
	if ( $page ) {
		if ( 'publish' !== $page->post_status || 'page-storefront' !== get_page_template_slug( $page ) || (int) get_option( 'page_for_posts' ) === (int) $page->ID ) {
			return 'existing Home page kept; choose a homepage in Settings → Reading';
		}
		$id = $page->ID;
	} else {
		$patterns   = WP_Block_Patterns_Registry::get_instance();
		$categories = $patterns->get_registered( 'offlineops/section-categories' );
		if ( ! $categories ) {
			return 'could not load starter homepage sections';
		}
		$content = implode( "\n\n", array(
			'<!-- wp:offlineops/slider {"align":"wide"} /-->',
			'<!-- wp:offlineops/home-stories /-->',
			trim( $categories['content'] ),
			'<!-- wp:offlineops/home-sale {"align":"full"} /-->',
			'<!-- wp:offlineops/home-product-rows {"align":"full"} /-->',
			'<!-- wp:offlineops/home-about {"align":"wide"} /-->',
			'<!-- wp:offlineops/home-features {"align":"full"} /-->',
		) );
		$id = wp_insert_post( wp_slash( array(
			'post_type'     => 'page',
			'post_status'   => 'publish',
			'post_title'    => __( 'صفحه اصلی', 'offlineops' ),
			'post_name'     => 'home',
			'post_content'  => $content,
			'page_template' => 'page-storefront',
		) ), true );
		if ( is_wp_error( $id ) || ! $id ) {
			return 'could not create the homepage';
		}
	}

	update_option( 'page_on_front', (int) $id );
	update_option( 'show_on_front', 'page' );
	return 'Storefront Home set as the static front page';
}

function offlineops_seed_create_pages_only(): string {
	$done   = offlineops_seed_missing_pages( offlineops_seed_info_pages() );
	$done[] = 'Home: ' . offlineops_seed_home_page();
	return implode( ', ', $done );
}
