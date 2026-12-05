<?php
/**
 * Deletes every demo product (tag "dk-demo", from scripts/day04-shop-data.php) with its
 * variations, then the tag. Run before launch, from the LocalWP Site Shell:
 *   wp eval-file ../../scripts/remove-demo.php
 *
 * Keeps: the categories, the 4 real products, and the placeholder sketches in the
 * Media Library (some categories use them as their photo until real ones arrive).
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( "Run with: wp eval-file ../../scripts/remove-demo.php\n" );
}

$ids = get_posts( array(
	'post_type'   => 'product',
	'post_status' => 'any',
	'numberposts' => -1,
	'fields'      => 'ids',
	'tax_query'   => array( array( 'taxonomy' => 'product_tag', 'field' => 'slug', 'terms' => 'dk-demo' ) ),
) );

foreach ( $ids as $id ) {
	$p = wc_get_product( $id );
	if ( ! $p ) {
		continue;
	}
	// Belt and braces: only products whose SKU says demo.
	if ( strpos( (string) $p->get_sku(), 'dk-demo-' ) !== 0 ) {
		WP_CLI::warning( "Skipped #$id {$p->get_name()}: tagged dk-demo but its SKU isn't a demo SKU" );
		continue;
	}
	if ( $p->is_type( 'variable' ) ) {
		foreach ( $p->get_children() as $vid ) {
			wp_delete_post( $vid, true );
		}
	}
	$name = $p->get_name();
	$p->delete( true );
	WP_CLI::log( "  − $name (#$id)" );
}

$tag = get_term_by( 'slug', 'dk-demo', 'product_tag' );
if ( $tag ) {
	wp_delete_term( $tag->term_id, 'product_tag' );
}

wc_delete_product_transients();
WP_CLI::success( count( $ids ) . ' demo products removed.' );
