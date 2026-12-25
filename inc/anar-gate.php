<?php
/**
 * Anar's "require sign-in before checkout" gate, rendered in the theme's voice.
 *
 * Anar (Anar SMS Toolkit) redirects guests from checkout to an admin-post.php
 * endpoint that prints a standalone document from inside the admin
 * environment: the admin stylesheet stack, the admin bar — which throws PHP
 * warnings on that endpoint because admin-post never sets a current screen —
 * and the theme's CSS over a body with none of the storefront DOM. The client
 * reported the result as broken CSS.
 *
 * The theme takes the render over instead. A guest reaching checkout while
 * Anar's gate is on sees a clean, branded page with the same Anar form, at
 * the checkout URL itself — no redirect hop, no admin environment. Anar's
 * own gate still owns everything else: the block-checkout 401 flow and
 * direct endpoint hits bounce back to checkout, where this page renders.
 *
 * Nothing here runs unless the Anar plugin is active, its login feature is
 * on, and the wc_require_login switch is set — with the plugin absent the
 * file is a no-op and Anar's own rendering (or nothing) proceeds as before.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether Anar's checkout sign-in gate is armed.
 *
 * Mirrors the plugin's own conditions: WooCommerce integration registered
 * (which needs the login feature flag) plus the wc_require_login switch.
 */
function offlineops_anar_gate_active(): bool {
	if ( ! class_exists( '\Anar\Login\Infrastructure\Features' ) || ! class_exists( 'WooCommerce' ) ) {
		return false;
	}
	if ( ! \Anar\Login\Infrastructure\Features::enabled( 'login' ) ) {
		return false;
	}
	$settings = (array) get_option( 'anar_login_settings', array() );
	return ! empty( $settings['wc_require_login'] );
}

/**
 * Remember the return-to-checkout intent, the way Anar's own redirect does,
 * so native wp-login flows started from this page also land back at checkout.
 */
function offlineops_anar_gate_remember(): void {
	if ( class_exists( '\Anar\Login\Integrations\CheckoutLogin' ) && function_exists( 'WC' ) && WC() && WC()->session ) {
		WC()->session->set( \Anar\Login\Integrations\CheckoutLogin::RETURN_KEY, time() + 30 * MINUTE_IN_SECONDS );
	}
}

/**
 * The gate page itself: brand mark on top, the Anar form in the middle, a
 * way back to the shop underneath. Exits.
 */
function offlineops_anar_gate_page(): void {
	$checkout = wc_get_checkout_url();

	offlineops_anar_gate_remember();

	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );

	// Built before wp_head() so Anar enqueues its form assets during the
	// render and they print with everything else.
	$form = do_shortcode( '[anar_login redirect="' . esc_url( $checkout ) . '"]' );

	wp_enqueue_style( 'offlineops-anar-gate', OFFLINEOPS_URI . '/assets/css/anar-gate.css', array(), OFFLINEOPS_VERSION );

	$name  = get_bloginfo( 'name' );
	$logo  = (int) offlineops_option( 'logo' ) ?: (int) get_theme_mod( 'custom_logo' );
	$brand = $logo
		? wp_get_attachment_image( $logo, 'medium', false, array( 'alt' => $name ) )
		: esc_html( $name );
	?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( sprintf( /* translators: %s: site name. */ __( 'ورود / ثبت‌نام — %s', 'offlineops' ), $name ) ); ?></title>
	<?php wp_head(); ?>
</head>
<body class="oo-anar-gate">
	<main class="oo-anar-gate__main">
		<a class="oo-anar-gate__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo $brand; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() / esc_html(). ?></a>
		<?php echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Anar form escapes its own output. ?>
		<p class="oo-anar-gate__back"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'بازگشت به فروشگاه', 'offlineops' ); ?></a></p>
	</main>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
	exit;
}

/**
 * Front-end gate: beats Anar's own admin-post redirect (template_redirect
 * priority 20) by rendering here at 15. Woo's empty-cart redirect runs at
 * 10, so a guest only ever reaches this with items in the cart.
 */
function offlineops_anar_gate_maybe(): void {
	if ( is_admin() || wp_doing_ajax() || is_user_logged_in() ) {
		return;
	}
	if ( ! is_checkout() || is_wc_endpoint_url() ) {
		return;
	}
	if ( ! offlineops_anar_gate_active() ) {
		return;
	}
	offlineops_anar_gate_page();
}
add_action( 'template_redirect', 'offlineops_anar_gate_maybe', 15 );

/**
 * Anar's endpoint, bounced back to checkout where the page above renders.
 * Covers the block-checkout 401 flow (its login_url points here) and stale
 * bookmarks. Registered at priority 5, ahead of Anar's own handler, so its
 * admin-environment render never runs while the theme is active.
 */
function offlineops_anar_gate_bounce(): void {
	if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_checkout_url' ) ) {
		return;
	}
	offlineops_anar_gate_remember();
	wp_safe_redirect( wc_get_checkout_url() );
	exit;
}
add_action( 'admin_post_nopriv_anar_checkout_login', 'offlineops_anar_gate_bounce', 5 );
add_action( 'admin_post_anar_checkout_login', 'offlineops_anar_gate_bounce', 5 );