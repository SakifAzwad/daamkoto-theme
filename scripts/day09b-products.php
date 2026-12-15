<?php
/**
 * Day 9, part 2 (15 Dec 2026): five more real products from the client.
 * Fusion: Navy Top, White Top, Kaftan Set. Ethnic: Midnight Set, Olive Set.
 *
 * Run from the LocalWP Site Shell (opens in app/public), after a backup:
 *   wp db export ..\..\backups\before-day09b.sql --host=127.0.0.1 --port=10004
 *   wp eval-file ../../scripts/day09b-products.php
 *
 * Photos: content/day09b/<key>-N.jpg at the site root (outside Git), the first is the main photo.
 *
 * Saved through dk_admin_save(), the same function as her "Add a product" screen, so they open
 * and edit there like the ones she makes. Every body size 32–54 and pant size S–XL; stock is not
 * counted (like Day 9's) until she turns "Count stock" on.
 *
 * Safe to run twice: a product that's already there (meta _dk_key, the bin included) is left
 * alone, so nothing edited since is overwritten. Photos are found again by _dk_src.
 *
 * New option names: Length "Extra long" (White) · Set "Single kaftan" (Kaftan) and
 * "2-piece, no dupatta" (Olive: both its options come with the pant).
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( "Run with: wp eval-file ../../scripts/day09b-products.php\n" );
}

require_once ABSPATH . 'wp-admin/includes/image.php';

$dir = dirname( __DIR__ ) . '/content/day09b';

$P = function ( $text ) {
	return '<p>' . implode( "</p>\n<p>", (array) $text ) . '</p>';
};

/*
 * key, name, category, number of photos, short description, details, preset (her screen's),
 * size guide (sleeve, length, pant length), options: name, price, comes with a pant.
 */
$products = array(
	array(
		'key'    => 'navy',
		'name'   => 'Navy Top',
		'cat'    => 'fusion',
		'pics'   => 4,
		'short'  => 'Cute and still modest: a semi-long round top in deep navy, with red and white embroidery. Looks great with basic jeans.',
		'desc'   => $P( array( 'Colour: navy, in a deeper tone. Material: 70% cotton, 30% polyester.', 'It has an adjustable belt at the waist.' ) ),
		'preset' => 'one',
		'sg'     => array( '21', '35', '' ),
		'opts'   => array( array( 'Standard', 1150, false ) ),
	),
	array(
		'key'    => 'white',
		'name'   => 'White Top',
		'cat'    => 'fusion',
		'pics'   => 4,
		'short'  => 'Light and easy to wear to the office, to class or to brunch. Cross-stitch embroidery, with box cutwork along the edges.',
		'desc'   => $P( array( 'Colour: a butter cream shade of white. Material: soft mixed cotton.', 'Three lengths: short (26 inches), long (30 inches) or extra long (36 inches).' ) ),
		'preset' => 'length',
		'sg'     => array( '21', 'Short 26 · Long 30 · Extra long 36', '' ),
		'opts'   => array( array( 'Short', 1100, false ), array( 'Long', 1150, false ), array( 'Extra long', 1250, false ) ),
	),
	array(
		'key'    => 'kaftan',
		'name'   => 'Kaftan Set',
		'cat'    => 'fusion',
		'pics'   => 5,
		'short'  => 'A kaftan for hot days: very soft georgette with a soft butterfly lining, and an embroidered check border.',
		'desc'   => $P( array( 'Colour: brick orange, with an off-white pant. Material: georgette with a soft lining.', 'Take the full set with the pant, or the kaftan on its own.' ) ),
		'preset' => 'set',
		'sg'     => array( '21', '42', '39' ),
		'opts'   => array( array( 'Full set', 1500, true ), array( 'Single kaftan', 1300, false ) ),
	),
	array(
		'key'    => 'midnight',
		'name'   => 'Midnight Set',
		'cat'    => 'ethnic',
		'pics'   => 3,
		'short'  => 'One of our finest embroidery works: a beautiful shade of blue over black. A piece that stands out in a crowd.',
		'desc'   => $P( array( 'Colour: black, with blue embroidery. Material: textured synthetic silk.', 'Take the full set with the pant, or the top on its own.' ) ),
		'preset' => 'set',
		'sg'     => array( '21', '35–36', '40' ),
		'opts'   => array( array( 'Full set', 1750, true ), array( 'Single top', 1500, false ) ),
	),
	array(
		'key'    => 'olive',
		'name'   => 'Olive Set',
		'cat'    => 'ethnic',
		'pics'   => 6,
		'short'  => 'Olive green with sky blue and golden zari embroidery.',
		'desc'   => $P( array(
			'Colour: olive green. Material: georgette with a soft inner, the sleeves included.',
			'The full set is three pieces: kurti, straight pant and dupatta (90 inches long). The 2-piece is the kurti and the pant.',
		) ),
		'preset' => 'set',
		'sg'     => array( '21', '42', '39' ),
		'opts'   => array( array( 'Full set', 1950, true ), array( '2-piece, no dupatta', 1650, true ) ),
	),
);

// ---------------------------------------------------------------- checks, before anything is written
if ( ! function_exists( 'dk_admin_save' ) ) {
	WP_CLI::error( 'dk_admin_save() is missing: is astra-child active and up to date?' );
}
foreach ( array( 'pa_body', 'pa_pant', 'pa_set', 'pa_length' ) as $tax ) {
	if ( ! taxonomy_exists( $tax ) ) {
		WP_CLI::error( "Attribute $tax is missing: run scripts/day09-products.php first." );
	}
}
$cat = array();
foreach ( array( 'ethnic' => 'Ethnic', 'fusion' => 'Fusion' ) as $slug => $name ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' ) ?: get_term_by( 'name', $name, 'product_cat' );
	if ( ! $t ) {
		WP_CLI::error( "Category '$name' is missing." );
	}
	$cat[ $slug ] = $t;
}
foreach ( $products as $d ) {
	for ( $n = 1; $n <= $d['pics']; $n++ ) {
		if ( ! file_exists( "$dir/{$d['key']}-$n.jpg" ) ) {
			WP_CLI::error( "Photo not found: $dir/{$d['key']}-$n.jpg. Nothing was added." );
		}
	}
}

// ---------------------------------------------------------------- helpers

// A photo from content/day09b, imported once (found again by _dk_src).
function dk09b_photo( $file, $alt ) {
	$base  = basename( $file );
	$found = get_posts( array(
		'post_type'   => 'attachment',
		'post_status' => 'any',
		'meta_key'    => '_dk_src',
		'meta_value'  => 'day09b/' . $base,
		'numberposts' => 1,
		'fields'      => 'ids',
	) );
	if ( $found ) {
		return (int) $found[0];
	}
	$up = wp_upload_bits( 'daamkoto-' . $base, null, file_get_contents( $file ) );
	if ( ! empty( $up['error'] ) ) {
		WP_CLI::error( "Upload $base: {$up['error']}" );
	}
	$id = wp_insert_attachment( array(
		'post_mime_type' => 'image/jpeg',
		'post_title'     => $alt,
		'post_status'    => 'inherit',
	), $up['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	update_post_meta( $id, '_dk_src', 'day09b/' . $base );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return (int) $id;
}

// ---------------------------------------------------------------- new option names, after the old ones
foreach ( array(
	array( 'pa_length', 'Extra long', 2 ),
	array( 'pa_set', 'Single kaftan', 2 ),
	array( 'pa_set', '2-piece, no dupatta', 3 ),
) as $o ) {
	if ( get_term_by( 'name', $o[1], $o[0] ) ) {
		continue;
	}
	$t = dk_admin_term( $o[0], $o[1] );
	if ( ! $t ) {
		WP_CLI::error( "Couldn't add the option {$o[1]}." );
	}
	update_term_meta( $t->term_id, 'order', $o[2] );
	WP_CLI::log( "  + option {$o[1]} ({$o[0]})" );
}

// ---------------------------------------------------------------- products
foreach ( $products as $i => $d ) {
	$found = get_posts( array(
		'post_type'   => 'product',
		'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future', 'trash' ),
		'meta_key'    => '_dk_key',
		'meta_value'  => $d['key'],
		'numberposts' => 1,
		'fields'      => 'ids',
	) );
	if ( $found ) {
		WP_CLI::log( "  = {$d['name']} (#{$found[0]}) is already there, left as it is" );
		continue;
	}

	$photos = array();
	for ( $n = 1; $n <= $d['pics']; $n++ ) {
		$photos[] = dk09b_photo( "$dir/{$d['key']}-$n.jpg", $d['name'] );
	}

	// What her "Add a product" form would send. Lengths are different tops to count; the rest is one.
	$form             = dk_admin_blank();
	$form['name']     = $d['name'];
	$form['cat']      = (int) $cat[ $d['cat'] ]->term_id;
	$form['short']    = $d['short'];
	$form['desc']     = $d['desc'];
	$form['photos']   = $photos;
	$form['preset']   = $d['preset'];
	$form['stock_on'] = false;
	$form['sg']       = array( 'sleeve' => $d['sg'][0], 'length' => $d['sg'][1], 'pant' => $d['sg'][2] );
	$form['options']  = array();
	if ( $d['preset'] === 'length' ) {
		$form['tops'] = array();
	}
	foreach ( $d['opts'] as $o ) {
		$kind = 'top';
		if ( $d['preset'] === 'length' ) {
			$kind                  = sanitize_title( $o[0] );
			$form['tops'][ $kind ] = $o[0];
		}
		$form['options'][] = array( 'name' => $o[0], 'price' => (string) $o[1], 'sale' => '', 'pant' => $o[2], 'top' => $kind );
	}

	$pid = dk_admin_save( $form, 'publish' );
	if ( is_wp_error( $pid ) ) {
		WP_CLI::error( "{$d['name']}: " . $pid->get_error_message() );
	}
	$p = wc_get_product( $pid );
	$p->set_date_created( time() - $i * MINUTE_IN_SECONDS ); // newest first in the shop, in this list's order
	$p->update_meta_data( '_dk_key', $d['key'] );
	$p->save();

	$prices = implode( ' / ', array_map( function ( $o ) { return $o[0] . ' ৳' . $o[1]; }, $d['opts'] ) );
	WP_CLI::log( sprintf( '  + %s (#%d) · %s · %d photos · %s', $d['name'], $pid, $cat[ $d['cat'] ]->name, count( $photos ), $prices ) );
}

wc_delete_product_transients();
do_action( 'litespeed_purge_all' );
WP_CLI::success( 'Done. Check /shop/ and the five product pages, then re-run the snapshot: wp eval-file ../../scripts/snapshot.php' );
