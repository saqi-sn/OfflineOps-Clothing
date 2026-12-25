<?php
/**
 * WooCommerce account endpoints inside the Anar account panel.
 *
 * Anar's [anar_account] renders a self-contained dashboard (overview, profile,
 * security) with no hooks for extra sections, while the shop's real account
 * lives in WooCommerce's endpoints (orders, addresses, payment methods,
 * downloads, account details). Putting both shortcodes on one page shows two
 * disconnected account UIs.
 *
 * This module merges them: the endpoint contents are rendered server-side into
 * a hidden container after the panel, and a few lines of JS move each one into
 * the panel as an extra tab, styled by Anar's own CSS. Endpoint links inside
 * the panels (pagination, view-order, save-address) are plain full-page links,
 * so the active tab is restored from the query vars on every load — the same
 * scan WooCommerce itself uses to pick the endpoint.
 *
 * The merge only happens on pages that actually contain [anar_account], only
 * for signed-in visitors, and only when Anar is active. On pages without the
 * shortcode nothing changes; when Anar is missing entirely its shortcode is
 * stripped before rendering so no literal `[anar_account]` text can leak
 * (the same lesson the Stories toggle taught).
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the merge can run: WooCommerce plus Anar's login feature.
 */
function offlineops_anar_account_available(): bool {
	if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_account_menu_items' ) ) {
		return false;
	}
	if ( ! class_exists( '\Anar\Login\Infrastructure\Features' ) ) {
		return false;
	}
	return \Anar\Login\Infrastructure\Features::enabled( 'login' );
}

/**
 * Persian labels and monochrome glyphs for the merged tabs, keyed by Woo
 * endpoint. Endpoints without an entry fall back to Woo's own label and a
 * neutral glyph. `dashboard` (the panel overview covers it) and
 * `customer-logout` (the panel has its own) are never merged.
 *
 * @return array<string, array{label: string, icon: string}>
 */
function offlineops_anar_account_tabs(): array {
	$tabs = array(
		'orders'          => array(
			/* translators: WooCommerce my-account endpoint. */
			'label' => __( 'سفارش‌ها', 'offlineops' ),
			'icon'  => '≡',
		),
		'edit-address'    => array(
			'label' => __( 'آدرس‌ها', 'offlineops' ),
			'icon'  => '⌖',
		),
		'payment-methods' => array(
			'label' => __( 'روش‌های پرداخت', 'offlineops' ),
			'icon'  => '⊞',
		),
		'downloads'       => array(
			'label' => __( 'دانلودها', 'offlineops' ),
			'icon'  => '⇩',
		),
		'edit-account'    => array(
			'label' => __( 'جزئیات حساب', 'offlineops' ),
			'icon'  => '✎',
		),
	);

	/**
	 * Filter the merged account tabs. Return an empty array to disable the
	 * merge entirely while keeping [anar_account] on the page.
	 *
	 * @param array $tabs Keyed by WooCommerce endpoint key.
	 */
	return apply_filters( 'offlineops_anar_account_tabs', $tabs );
}

/**
 * The endpoint the visitor is currently on, or '' for the account base page.
 * Mirrors WooCommerce's own endpoint scan (woocommerce_account_content).
 */
function offlineops_anar_account_current_endpoint(): string {
	global $wp;

	if ( empty( $wp->query_vars ) || ! is_array( $wp->query_vars ) ) {
		return '';
	}
	foreach ( $wp->query_vars as $key => $value ) {
		if ( 'pagename' === $key ) {
			continue;
		}
		if ( has_action( 'woocommerce_account_' . $key . '_endpoint' ) ) {
			return (string) $key;
		}
	}
	return '';
}

/**
 * Before shortcodes run (core renders them at priority 11):
 *
 * - No Anar? Strip [anar_account] (and its block wrapper) so the literal text
 *   never reaches the page; [woocommerce_my_account] then carries the page.
 * - Anar present? Strip [woocommerce_my_account] (and its block wrapper) —
 *   the panel replaces it, and its endpoints are merged into the panel below.
 */
function offlineops_anar_account_scrub( string $content ): string {
	$has_panel = has_shortcode( $content, 'anar_account' );

	if ( $has_panel && ! offlineops_anar_account_available() ) {
		$content = preg_replace(
			'/\s*<!--\s*wp:shortcode\s*-->\s*\[\s*\/?anar_account[^\]]*\]\s*<!--\s*\/wp:shortcode\s*-->\s*/mi',
			'',
			$content
		);
		$content = preg_replace( '/\s*\[\s*\/?anar_account[^\]]*\]\s*/mi', '', $content );
		return $content;
	}

	if ( $has_panel ) {
		$content = preg_replace(
			'/\s*<!--\s*wp:shortcode\s*-->\s*\[\s*woocommerce_my_account\s*\]\s*<!--\s*\/wp:shortcode\s*-->\s*/mi',
			'',
			$content
		);
		$content = preg_replace( '/\s*\[\s*woocommerce_my_account\s*\]\s*/mi', '', $content );
	}

	return $content;
}
add_filter( 'the_content', 'offlineops_anar_account_scrub', 9 );

/**
 * Buffer one WooCommerce account endpoint's HTML.
 */
function offlineops_anar_account_render_endpoint( string $key, string $arg = '' ): string {
	if ( ! has_action( 'woocommerce_account_' . $key . '_endpoint' ) ) {
		return '';
	}
	ob_start();
	do_action( 'woocommerce_account_' . $key . '_endpoint', $arg );
	return (string) ob_get_clean();
}

/**
 * After the panel has rendered (core runs shortcodes at 11): append the
 * hidden endpoint container the merge script pulls tabs from.
 */
function offlineops_anar_account_append( string $content ): string {
	if ( '' === trim( $content ) || false === strpos( $content, 'anar-panel' ) ) {
		return $content;
	}
	if ( ! is_user_logged_in() ) {
		return $content;
	}

	$tabs = offlineops_anar_account_tabs();
	if ( ! $tabs ) {
		return $content;
	}

	// Respect WooCommerce's own availability rules (a missing endpoint slug
	// or gateways without tokenization drop items from the menu).
	$available = array_keys( wc_get_account_menu_items() );

	$sections = '';
	foreach ( $tabs as $key => $tab ) {
		if ( ! in_array( $key, $available, true ) ) {
			continue;
		}
		$label = $tab['label'];
		$icon  = $tab['icon'];
		$html  = offlineops_anar_account_render_endpoint( $key );
		if ( '' === trim( $html ) ) {
			continue;
		}
		$sections .= sprintf(
			'<section data-oo-ep="%1$s" data-oo-label="%2$s" data-oo-icon="%3$s" hidden>%4$s</section>',
			esc_attr( $key ),
			esc_attr( $label ),
			esc_attr( $icon ),
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce endpoint templates escape their own output.
		);
	}

	// Sub-endpoints with no tab of their own: a single order keeps the Orders
	// tab highlighted, adding a payment method keeps Payment methods.
	global $wp;
	$active = offlineops_anar_account_current_endpoint();
	$parents = array(
		'view-order'          => 'orders',
		'add-payment-method'  => 'payment-methods',
	);
	foreach ( $parents as $child => $parent ) {
		if ( $child !== $active || ! in_array( $parent, $available, true ) ) {
			continue;
		}
		$arg  = isset( $wp->query_vars[ $child ] ) ? (string) $wp->query_vars[ $child ] : '';
		$html = offlineops_anar_account_render_endpoint( $child, $arg );
		if ( '' === trim( $html ) ) {
			continue;
		}
		$sections .= sprintf(
			'<section data-oo-ep="%1$s" data-oo-parent="%2$s" hidden>%3$s</section>',
			esc_attr( $child ),
			esc_attr( $parent ),
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce endpoint templates escape their own output.
		);
		break;
	}

	// Session notices (address saved, order received, …) live outside the
	// endpoint callbacks; render them once, above the views, so they show on
	// whatever tab the visitor lands on.
	ob_start();
	woocommerce_output_all_notices();
	$notices = (string) ob_get_clean();

	if ( '' === trim( $sections ) && '' === trim( $notices ) ) {
		return $content;
	}

	return $content . sprintf(
		'<div class="oo-anar-merge" data-oo-active="%1$s" hidden><div class="oo-anar-merge__notices">%2$s</div>%3$s</div>',
		esc_attr( $active ),
		$notices, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce notices escape themselves.
		$sections // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped attributes + template output.
	);
}
add_filter( 'the_content', 'offlineops_anar_account_append', 20 );

/**
 * Load the merge assets only where a merge can happen.
 */
function offlineops_anar_account_assets(): void {
	if ( ! is_singular() || ! is_user_logged_in() || ! offlineops_anar_account_available() ) {
		return;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || ! has_shortcode( $post->post_content, 'anar_account' ) ) {
		return;
	}
	wp_enqueue_style( 'offlineops-anar-account', OFFLINEOPS_URI . '/assets/css/anar-account.css', array(), OFFLINEOPS_VERSION );
	wp_enqueue_script( 'offlineops-anar-account', OFFLINEOPS_URI . '/assets/js/anar-account.js', array(), OFFLINEOPS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'offlineops_anar_account_assets', 20 );