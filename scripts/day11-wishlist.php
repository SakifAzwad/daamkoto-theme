<?php
/**
 * Day 11: the Wishlist page.
 *
 * Run from the LocalWP Site Shell (opens in app/public):
 *   wp eval-file ../../scripts/day11-wishlist.php
 *
 * Safe to run twice. Makes the page with slug "wishlist" (template page-wishlist.php). Until it
 * exists, the hearts still save, but the header heart and the My account link don't show.
 * Live search needs nothing in the database.
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( "Run with: wp eval-file ../../scripts/day11-wishlist.php\n" );
}

$page = get_page_by_path( 'wishlist' );
if ( $page ) {
	if ( 'publish' !== $page->post_status ) {
		wp_update_post( array( 'ID' => $page->ID, 'post_status' => 'publish' ) );
	}
	WP_CLI::log( "= Wishlist page exists (#{$page->ID})" );
} else {
	$id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Wishlist',
		'post_name'    => 'wishlist',
		'post_content' => '',
	) );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	WP_CLI::log( "+ Wishlist page created (#$id)" );
}

WP_CLI::success( 'Done. Purge LiteSpeed, then tap a heart on /shop/ and open /wishlist/.' );
