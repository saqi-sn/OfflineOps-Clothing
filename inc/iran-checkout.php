<?php
/**
 * Native Iran province/city fields for checkout.
 *
 * The theme covers this itself so Persian WooCommerce stays optional:
 *
 * - Provinces ride WooCommerce's native state select — server-rendered, so
 *   they cost zero JavaScript and work with the block checkout too.
 * - The city field stays a plain text input on the server and is swapped for
 *   a dropdown by a small cached script (assets/js/checkout-iran-cities.js)
 *   on classic checkout. No jQuery, no postal codes in the payload: names
 *   only, ~14 KB gzipped for all 2,700+ cities.
 *
 * If Persian WooCommerce is active and running its own province/city cascade,
 * it owns the fields and this feature steps aside rather than stacking a
 * second set of selects on top.
 *
 * Toggle: Store Settings → General → تسویه‌حساب.
 *
 * @package OfflineOps-Clothing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The 31 provinces, keyed the way WooCommerce expects (code => name). */
const OFFLINEOPS_IRAN_PROVINCES = array(
	'ABZ' => 'البرز',
	'ADL' => 'اردبیل',
	'EAZ' => 'آذربایجان شرقی',
	'WAZ' => 'آذربایجان غربی',
	'BHR' => 'بوشهر',
	'CHB' => 'چهارمحال و بختیاری',
	'FRS' => 'فارس',
	'GIL' => 'گیلان',
	'GLS' => 'گلستان',
	'HDN' => 'همدان',
	'HRZ' => 'هرمزگان',
	'ILM' => 'ایلام',
	'ESF' => 'اصفهان',
	'KRN' => 'کرمان',
	'KRH' => 'کرمانشاه',
	'NKH' => 'خراسان شمالی',
	'RKH' => 'خراسان رضوی',
	'SKH' => 'خراسان جنوبی',
	'KHZ' => 'خوزستان',
	'KBD' => 'کهگیلویه و بویراحمد',
	'KRD' => 'کردستان',
	'LRS' => 'لرستان',
	'MKZ' => 'مرکزی',
	'MZN' => 'مازندران',
	'GZN' => 'قزوین',
	'QHM' => 'قم',
	'SMN' => 'سمنان',
	'SBN' => 'سیستان و بلوچستان',
	'THR' => 'تهران',
	'YZD' => 'یزد',
	'ZJN' => 'زنجان',
);

/**
 * Whether the theme should run its own province/city fields.
 *
 * Persian WooCommerce, when active with its cascade enabled, wins: two
 * plugins rewriting the same city field produce two selects and two
 * cascades. Its option is read defensively — a half-deactivated plugin must
 * not take the checkout down.
 */
function offlineops_iran_cities_enabled(): bool {
	if ( class_exists( 'Persian_Woocommerce_Address' ) && function_exists( 'PW' ) ) {
		$pw = PW();
		if ( is_object( $pw ) && method_exists( $pw, 'get_options' ) && 'no' !== $pw->get_options( 'enable_iran_cities', 'yes' ) ) {
			return false;
		}
	}
	return (bool) offlineops_option( 'checkout_iran_cities' );
}

/** The native state select becomes the 31-province list. */
add_filter( 'woocommerce_states', static function ( $states ) {
	if ( ! offlineops_iran_cities_enabled() ) {
		return $states;
	}
	$existing = isset( $states['IR'] ) && is_array( $states['IR'] ) ? $states['IR'] : array();
	$states['IR'] = array_merge( $existing, OFFLINEOPS_IRAN_PROVINCES );
	return $states;
} );

/**
 * Province and city are required on checkout — the standard Iranian address
 * form. The theme locks the country to IR (shop-behaviour.php), so this never
 * forces a province on a foreign address. Priority after the theme's own
 * 9999 pass so the required flags survive.
 */
add_filter( 'woocommerce_checkout_fields', static function ( array $fields ): array {
	if ( ! offlineops_iran_cities_enabled() ) {
		return $fields;
	}
	foreach ( array( 'billing', 'shipping' ) as $group ) {
		foreach ( array( 'state', 'city' ) as $field ) {
			$key = $group . '_' . $field;
			if ( isset( $fields[ $group ][ $key ] ) ) {
				$fields[ $group ][ $key ]['required'] = true;
			}
		}
	}
	return $fields;
}, 10000 );

/**
 * The city dropdown's two small files, only where they can do something:
 * classic checkout and the My Account address endpoints. Block checkout has
 * its own DOM and is left to the script's own guards.
 */
add_action( 'wp_enqueue_scripts', static function (): void {
	if ( ! function_exists( 'is_checkout' ) || ! offlineops_iran_cities_enabled() ) {
		return;
	}
	$on_addresses = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'edit-address' );
	if ( ! is_checkout() && ! $on_addresses ) {
		return;
	}
	wp_enqueue_script(
		'offlineops-iran-cities-data',
		OFFLINEOPS_URI . '/assets/js/iran-cities-data.js',
		array(),
		OFFLINEOPS_VERSION,
		true
	);
	wp_enqueue_script(
		'offlineops-iran-cities',
		OFFLINEOPS_URI . '/assets/js/checkout-iran-cities.js',
		array( 'offlineops-iran-cities-data' ),
		OFFLINEOPS_VERSION,
		true
	);
} );
