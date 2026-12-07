<?php
/**
 * Day 6: delivery by district, classic checkout, price format.
 *
 * Run from the LocalWP Site Shell (opens in app/public), after a backup:
 *   wp db export ..\..\backups\before-day06.sql --host=127.0.0.1 --port=10004
 *   wp eval-file ../../scripts/day06-checkout-settings.php
 * Safe to run twice.
 *
 * 1. Delivery: zone "Chittagong district" (BD-10) with ৳70, checked first; zone "Bangladesh"
 *    keeps only ৳150 ("Outside Chittagong district"). WooCommerce picks the zone from the
 *    district on the checkout, so the customer never chooses a price.
 * 2. Checkout page → the classic [woocommerce_checkout] (email can be optional there).
 *    The old block content is kept in the page's meta _dk_block_checkout_backup.
 * 3. Options: "৳850" (no space), delivery shown before an address is typed, delivery to the
 *    billing address only (one address form), phone required.
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( "Run with: wp eval-file ../../scripts/day06-checkout-settings.php\n" );
}

// ---------------------------------------------------------------- 1. zones
$zones = WC_Shipping_Zones::get_zones();
$ctg   = null;
$bd    = null;
foreach ( $zones as $z ) {
	$zone = new WC_Shipping_Zone( $z['zone_id'] );
	foreach ( $zone->get_zone_locations() as $loc ) {
		if ( $loc->type === 'state' && $loc->code === 'BD:BD-10' ) $ctg = $zone;
		if ( $loc->type === 'country' && $loc->code === 'BD' ) $bd = $zone;
	}
}
if ( ! $bd ) {
	WP_CLI::error( 'No shipping zone for Bangladesh found. Check WooCommerce → Settings → Shipping.' );
}

if ( ! $ctg ) {
	$ctg = new WC_Shipping_Zone();
	$ctg->set_zone_name( 'Chittagong district' );
	$ctg->add_location( 'BD:BD-10', 'state' );
	$ctg->save();
	WP_CLI::log( '  + zone Chittagong district' );
}
$ctg->set_zone_order( 0 );
$ctg->save();
$bd->set_zone_order( 1 );
$bd->save();

// A flat rate in a zone, with this title and cost (created or updated).
function dk06_rate( $zone, $title, $cost ) {
	foreach ( $zone->get_shipping_methods() as $m ) {
		if ( $m->id === 'flat_rate' && (float) $m->get_option( 'cost' ) === (float) $cost ) {
			$opt = get_option( $m->get_instance_option_key(), array() );
			$opt['title'] = $title;
			update_option( $m->get_instance_option_key(), $opt );
			return $m->get_instance_id();
		}
	}
	$id  = $zone->add_shipping_method( 'flat_rate' );
	$key = 'woocommerce_flat_rate_' . $id . '_settings';
	update_option( $key, array( 'title' => $title, 'tax_status' => 'none', 'cost' => (string) $cost ) );
	WP_CLI::log( "  + rate $title ৳$cost" );
	return $id;
}

dk06_rate( $ctg, 'Chittagong district', 70 );
dk06_rate( $bd, 'Outside Chittagong district', 150 );

// The ৳70 rate no longer belongs in the Bangladesh zone.
foreach ( $bd->get_shipping_methods() as $m ) {
	if ( $m->id === 'flat_rate' && (float) $m->get_option( 'cost' ) === 70.0 ) {
		$bd->delete_shipping_method( $m->get_instance_id() );
		WP_CLI::log( '  − ৳70 rate from the Bangladesh zone' );
	}
}
WP_CLI::log( 'Delivery: Chittagong district ৳70 · rest of Bangladesh ৳150' );

// ---------------------------------------------------------------- 2. classic checkout
$checkout_id = wc_get_page_id( 'checkout' );
if ( $checkout_id > 0 ) {
	$content = get_post_field( 'post_content', $checkout_id );
	if ( strpos( $content, '[woocommerce_checkout]' ) === false ) {
		update_post_meta( $checkout_id, '_dk_block_checkout_backup', wp_slash( $content ) );
		wp_update_post( array(
			'ID'           => $checkout_id,
			'post_content' => "<!-- wp:shortcode -->\n[woocommerce_checkout]\n<!-- /wp:shortcode -->",
		) );
		WP_CLI::log( "Checkout page #$checkout_id → [woocommerce_checkout] (block version kept in _dk_block_checkout_backup)" );
	} else {
		WP_CLI::log( "Checkout page #$checkout_id already classic" );
	}
}

// ---------------------------------------------------------------- 3. options
$opts = array(
	'woocommerce_currency_pos'                   => 'left',        // ৳850, not ৳ 850
	'woocommerce_shipping_cost_requires_address' => 'no',          // delivery shows straight away
	'woocommerce_ship_to_destination'            => 'billing_only',// one address form
	'woocommerce_checkout_phone_field'           => 'required',
	'woocommerce_checkout_company_field'         => 'hidden',
	'woocommerce_checkout_address_2_field'       => 'hidden',
);
foreach ( $opts as $k => $v ) {
	update_option( $k, $v );
}
WP_CLI::log( 'Options: price "৳850", delivery shown before an address, billing address only, phone required' );

WC_Cache_Helper::get_transient_version( 'shipping', true );
wc_delete_product_transients();
WP_CLI::success( 'Done. Purge LiteSpeed, then check /cart/ and /checkout/. Re-run the snapshot.' );
