<?php
/**
 * Day 10: customer accounts and order tracking.
 *
 * Run from the LocalWP Site Shell (opens in app/public), after a backup:
 *   wp db export ..\..\backups\before-day10.sql --host=127.0.0.1 --port=10004
 *   wp eval-file ../../scripts/day10-accounts.php
 *
 * Safe to run twice.
 *
 * 1. Accounts (WooCommerce → Settings → Accounts & Privacy): sign up on the My account page and at
 *    checkout; the customer picks the password; the username is made from the email; guest
 *    checkout stays on; no "Returning customer? Log in" box on the checkout (the header icon does it).
 * 2. My account: no Downloads (nothing to download).
 * 3. The "Track your order" page (slug track-order, template page-track-order.php).
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( "Run with: wp eval-file ../../scripts/day10-accounts.php\n" );
}

WP_CLI::log( 'Accounts' );
$opts = array(
	'woocommerce_enable_guest_checkout'                 => 'yes',
	'woocommerce_enable_myaccount_registration'         => 'yes',
	'woocommerce_enable_signup_and_login_from_checkout' => 'yes',
	'woocommerce_registration_generate_username'        => 'yes',
	'woocommerce_registration_generate_password'        => 'no',
	'woocommerce_enable_checkout_login_reminder'        => 'no',
	'woocommerce_myaccount_downloads_endpoint'          => '',
);
foreach ( $opts as $k => $v ) {
	$old = get_option( $k, '(unset)' );
	update_option( $k, $v );
	WP_CLI::log( sprintf( '  %s: %s%s', $k, $v === '' ? '(empty)' : $v, $old === $v ? '' : "  (was $old)" ) );
}

WP_CLI::log( 'Track your order page' );
$page = get_page_by_path( 'track-order' );
if ( $page ) {
	if ( 'publish' !== $page->post_status ) {
		wp_update_post( array( 'ID' => $page->ID, 'post_status' => 'publish' ) );
	}
	WP_CLI::log( "  = exists (#{$page->ID})" );
} else {
	$id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Track your order',
		'post_name'    => 'track-order',
		'post_content' => '',
	) );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	WP_CLI::log( "  + created (#$id)" );
}

// The account endpoints changed: rebuild the permalinks.
flush_rewrite_rules( false );

WP_CLI::success( 'Done. Log out and open /my-account/ and /track-order/, then re-run the snapshot: wp eval-file ../../scripts/snapshot.php' );
