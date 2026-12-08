<?php
/**
 * Day 9: the client's first 8 real products, with her photos, prices, sizes and size guides.
 *
 * Run from the LocalWP Site Shell (opens in app/public), after a backup:
 *   wp db export ..\..\backups\before-day09.sql --host=127.0.0.1 --port=10004
 *   wp eval-file ../../scripts/day09-products.php
 *
 * Photos: content/day09/<key>-N.jpg at the site root (outside Git), the first is the main photo.
 *
 * Safe to run twice: attributes and terms are found by slug, photos by the meta _dk_src,
 * products by the meta _dk_key, variations by their options. A second run sets the name,
 * text, category, prices and sizes again, so edits made in wp-admin to those are overwritten.
 *
 * 1. Attributes, in this order on the page:
 *      Set (Full set, Single top) · Length (Short, Long) · Sleeve inner: used for variations,
 *        they set the price.
 *      Body size (32–54, even) · Pant size (S–XL, waist in the term's description): NOT
 *        variations, the shopper picks them (functions.php, PRODUCT OPTIONS).
 * 2. Products: Ethnic: Dark, Flower, Jelly, Moss sets. Fusion: Brown Mandarin set,
 *    Black, Burgundy, Butter tops. Stock is ready: no stock counts, all in stock.
 *    Variations that include the pant are ticked "Comes with a pant" (_dk_has_pant).
 * 3. Size guide numbers per product (meta _dk_sg_sleeve, _dk_sg_length, _dk_sg_pant_length).
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( "Run with: wp eval-file ../../scripts/day09-products.php\n" );
}

require_once ABSPATH . 'wp-admin/includes/image.php';

$dir = dirname( __DIR__ ) . '/content/day09';
if ( ! is_dir( $dir ) ) {
	WP_CLI::error( "Photos not found: $dir" );
}

// ---------------------------------------------------------------- helpers

// A global attribute (custom order) and its terms: name => description. Returns name => term id.
function dk09_attr( $slug, $label, $terms ) {
	$tax = 'pa_' . $slug;
	if ( ! wc_attribute_taxonomy_id_by_name( $tax ) ) {
		$id = wc_create_attribute( array(
			'name'         => $label,
			'slug'         => $slug,
			'type'         => 'select',
			'order_by'     => 'menu_order',
			'has_archives' => false,
		) );
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( "Attribute $label: " . $id->get_error_message() );
		}
		WP_CLI::log( "  + attribute $label ($tax)" );
	}
	if ( ! taxonomy_exists( $tax ) ) {
		// Registered by WooCommerce on the next page load; needed now to add the terms.
		register_taxonomy( $tax, array( 'product', 'product_variation' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => false, 'rewrite' => false ) );
	}
	$ids   = array();
	$order = 0;
	foreach ( $terms as $name => $desc ) {
		$name = (string) $name;
		$t    = get_term_by( 'name', $name, $tax );
		if ( $t ) {
			$tid = (int) $t->term_id;
			if ( $desc !== '' && $t->description !== $desc ) {
				wp_update_term( $tid, $tax, array( 'description' => $desc ) );
			}
		} else {
			$r = wp_insert_term( $name, $tax, array( 'description' => $desc ) );
			if ( is_wp_error( $r ) ) {
				WP_CLI::error( "Term $name ($tax): " . $r->get_error_message() );
			}
			$tid = (int) $r['term_id'];
		}
		update_term_meta( $tid, 'order', $order++ );
		$ids[ $name ] = $tid;
	}
	return $ids;
}

// A photo from content/day09, imported once (found again by _dk_src).
function dk09_photo( $file, $alt ) {
	$base  = basename( $file );
	$found = get_posts( array(
		'post_type'   => 'attachment',
		'post_status' => 'any',
		'meta_key'    => '_dk_src',
		'meta_value'  => 'day09/' . $base,
		'numberposts' => 1,
		'fields'      => 'ids',
	) );
	if ( $found ) {
		return (int) $found[0];
	}
	$up = wp_upload_bits( 'daamkoto-' . $base, null, file_get_contents( $file ) );
	if ( ! empty( $up['error'] ) ) {
		WP_CLI::warning( "Upload $base: {$up['error']}" );
		return 0;
	}
	$id = wp_insert_attachment( array(
		'post_mime_type' => 'image/jpeg',
		'post_title'     => $alt,
		'post_status'    => 'inherit',
	), $up['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	update_post_meta( $id, '_dk_src', 'day09/' . $base );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return (int) $id;
}

// A WC_Product_Attribute for a global attribute.
function dk09_pa( $slug, $term_ids, $variation ) {
	$a = new WC_Product_Attribute();
	$a->set_id( wc_attribute_taxonomy_id_by_name( 'pa_' . $slug ) );
	$a->set_name( 'pa_' . $slug );
	$a->set_options( array_values( $term_ids ) );
	$a->set_visible( ! $variation );
	$a->set_variation( $variation );
	return $a;
}

// ---------------------------------------------------------------- 1. attributes
WP_CLI::log( 'Attributes' );
$body = array();
for ( $n = 32; $n <= 54; $n += 2 ) {
	$body[ $n ] = '';
}
$t_body  = dk09_attr( 'body', 'Body size', $body );
$t_pant  = dk09_attr( 'pant', 'Pant size', array( 'S' => '26–30', 'M' => '30–36', 'L' => '36–40', 'XL' => '40–44' ) );
$t_set   = dk09_attr( 'set', 'Set', array( 'Full set' => '', 'Single top' => '' ) );
$t_len   = dk09_attr( 'length', 'Length', array( 'Short' => '', 'Long' => '' ) );
$t_inner = dk09_attr( 'sleeve-inner', 'Sleeve inner', array( 'No sleeve inner' => '', 'With sleeve inner' => '' ) );

$slug_of = function ( $tax, $name ) {
	$t = get_term_by( 'name', $name, $tax );
	return $t ? $t->slug : sanitize_title( $name );
};

// ---------------------------------------------------------------- 2. products
$cat = array();
foreach ( array( 'ethnic', 'fusion' ) as $c ) {
	$t = get_term_by( 'slug', $c, 'product_cat' );
	if ( ! $t ) {
		WP_CLI::error( "Category '$c' is missing" );
	}
	$cat[ $c ] = (int) $t->term_id;
}

$P = function ( $text ) {
	return '<p>' . implode( "</p>\n<p>", (array) $text ) . '</p>';
};

/*
 * key, name, category, photos, short description, details,
 * size guide (sleeve, length, pant length), variations: [ options, price, comes with a pant ].
 * Options are attribute slug => term name; the first variation is the default.
 */
$products = array(
	array(
		'key'   => 'black',
		'name'  => 'Black Top',
		'cat'   => 'fusion',
		'pics'  => 4,
		'short' => 'A black top with white embroidery that suits everyone. Easy to style for a casual date or a uni day.',
		'desc'  => $P( array( 'Colour: black. Material: polycotton with embroidery.', 'Two lengths: short (30 inches) or long (34 inches).' ) ),
		'sg'    => array( '21', 'Short 30 · Long 34', '' ),
		'vars'  => array(
			array( array( 'length' => 'Short' ), 1100, false ),
			array( array( 'length' => 'Long' ), 1150, false ),
		),
	),
	array(
		'key'   => 'burgundy',
		'name'  => 'Burgundy Top',
		'cat'   => 'fusion',
		'pics'  => 3,
		'short' => 'First drawn as a shirt, then made without the collar so it is more comfortable. Burgundy, with cross-work embroidery.',
		'desc'  => $P( array( 'Colour: burgundy. Material: polycotton with embroidery.', 'Two lengths: short (28 inches) or long (34 inches).' ) ),
		'sg'    => array( '21', 'Short 28 · Long 34', '' ),
		'vars'  => array(
			array( array( 'length' => 'Short' ), 1150, false ),
			array( array( 'length' => 'Long' ), 1200, false ),
		),
	),
	array(
		'key'   => 'butter',
		'name'  => 'Butter Top',
		'cat'   => 'fusion',
		'pics'  => 4,
		'short' => 'Festive without the glitter: butter yellow with embroidery in shades of blue and yellow. Wear it with denim.',
		'desc'  => $P( array( 'Colour: butter yellow. Material: soft polycotton. It is light, so wear an inner.', 'Two lengths: short (30 inches) or long (36 inches, with side slits).' ) ),
		'sg'    => array( '21', 'Short 30 · Long 36', '' ),
		'vars'  => array(
			array( array( 'length' => 'Short' ), 1150, false ),
			array( array( 'length' => 'Long' ), 1250, false ),
		),
	),
	array(
		'key'   => 'brown',
		'name'  => 'Brown Mandarin Set',
		'cat'   => 'fusion',
		'pics'  => 4,
		'short' => 'A faded brown with a self print. The fabric is flowy, and the pant has more room at the hip.',
		'desc'  => $P( array( 'Colour: faded brown. Material: textured silk.', 'Take the full set with the pant, or the top on its own.' ) ),
		'sg'    => array( '21', '44', '40' ),
		'vars'  => array(
			array( array( 'set' => 'Full set' ), 1450, true ),
			array( array( 'set' => 'Single top' ), 1150, false ),
		),
	),
	array(
		'key'   => 'dark',
		'name'  => 'Dark Set',
		'cat'   => 'ethnic',
		'pics'  => 5,
		'short' => 'Intricate embroidery over a dark chocolate shade, in soft georgette with a soft butterfly lining. Comfortable for this weather.',
		'desc'  => $P( array(
			'Colour: dark chocolate brown. Outdoor light can make it look lighter in the photos.',
			'Material: soft georgette with a soft mixed-cotton lining. The full set comes with a bell-bottom pant.',
			'Sleeve inner: the sleeves come with or without a lining.',
		) ),
		'sg'    => array( '21', '34', '39' ),
		'vars'  => array(
			array( array( 'set' => 'Full set', 'sleeve-inner' => 'No sleeve inner' ), 1850, true ),
			array( array( 'set' => 'Full set', 'sleeve-inner' => 'With sleeve inner' ), 1900, true ),
			array( array( 'set' => 'Single top', 'sleeve-inner' => 'No sleeve inner' ), 1450, false ),
			array( array( 'set' => 'Single top', 'sleeve-inner' => 'With sleeve inner' ), 1500, false ),
		),
	),
	array(
		'key'   => 'flower',
		'name'  => 'Flower Set',
		'cat'   => 'ethnic',
		'pics'  => 4,
		'short' => 'Intricate rose embroidery over a cream shade, with a loose pant.',
		'desc'  => $P( array( 'Colour: cream / off-white. Material: soft polycotton. The colour is light and the fabric a little thin, so wear an inner.' ) ),
		'sg'    => array( '21', '38', '39' ),
		'vars'  => array(
			array( array( 'set' => 'Full set' ), 1400, true ),
			array( array( 'set' => 'Single top' ), 1050, false ),
		),
	),
	array(
		'key'   => 'jelly',
		'name'  => 'Jelly Set',
		'cat'   => 'ethnic',
		'pics'  => 5,
		'short' => 'Deep navy with ash pants and minimal embroidery. The top is short, so the pants have extra flare for a relaxed fit.',
		'desc'  => $P( array( 'Colour: deep navy top, ash pant. Material: textured synthetic silk.' ) ),
		'sg'    => array( '21', '31–32', '40' ),
		'vars'  => array(
			array( array( 'set' => 'Full set' ), 1450, true ),
			array( array( 'set' => 'Single top' ), 1150, false ),
		),
	),
	array(
		'key'   => 'moss',
		'name'  => 'Moss Set',
		'cat'   => 'ethnic',
		'pics'  => 4,
		'short' => 'Soft pastel green with embroidery, a colour you don’t see often. A piece that turns heads.',
		'desc'  => $P( array( 'Colour: soft pastel green. Material: synthetic silk with embroidery. The full set comes with a loose pant.' ) ),
		'sg'    => array( '21', '36', '39' ),
		'vars'  => array(
			array( array( 'set' => 'Full set' ), 1500, true ),
			array( array( 'set' => 'Single top' ), 1200, false ),
		),
	),
);

$attr_terms = array( 'set' => $t_set, 'length' => $t_len, 'sleeve-inner' => $t_inner );
$order      = array( 'set', 'length', 'sleeve-inner' );

WP_CLI::log( 'Products' );
foreach ( $products as $i => $d ) {
	$found = get_posts( array(
		'post_type'   => 'product',
		'post_status' => 'any',
		'meta_key'    => '_dk_key',
		'meta_value'  => $d['key'],
		'numberposts' => 1,
		'fields'      => 'ids',
	) );
	$p   = $found ? wc_get_product( $found[0] ) : new WC_Product_Variable();
	$new = ! $found;
	if ( ! $p || ! $p->is_type( 'variable' ) ) {
		WP_CLI::warning( "{$d['name']}: #{$found[0]} is not a variable product, skipped" );
		continue;
	}

	// Photos
	$pics = array();
	for ( $n = 1; $n <= $d['pics']; $n++ ) {
		$file = "$dir/{$d['key']}-$n.jpg";
		if ( ! file_exists( $file ) ) {
			WP_CLI::warning( "Missing $file" );
			continue;
		}
		$id = dk09_photo( $file, $d['name'] );
		if ( $id ) {
			$pics[] = $id;
		}
	}

	// Which price options this product uses, in page order
	$used = array();
	foreach ( $order as $a ) {
		foreach ( $d['vars'] as $v ) {
			if ( isset( $v[0][ $a ] ) ) {
				$used[ $a ][ $v[0][ $a ] ] = $attr_terms[ $a ][ $v[0][ $a ] ];
			}
		}
	}
	$has_pant = false;
	foreach ( $d['vars'] as $v ) {
		$has_pant = $has_pant || $v[2];
	}

	$attrs = array();
	foreach ( $used as $a => $ids ) {
		$attrs[] = dk09_pa( $a, $ids, true );
	}
	$attrs[] = dk09_pa( 'body', $t_body, false );
	if ( $has_pant ) {
		$attrs[] = dk09_pa( 'pant', $t_pant, false );
	}

	$p->set_name( $d['name'] );
	$p->set_status( 'publish' );
	$p->set_category_ids( array( $cat[ $d['cat'] ] ) );
	$p->set_short_description( $d['short'] );
	$p->set_description( $d['desc'] );
	$p->set_attributes( $attrs );
	$defaults = array();
	foreach ( $d['vars'][0][0] as $a => $name ) {
		$defaults[ 'pa_' . $a ] = $slug_of( 'pa_' . $a, $name );
	}
	$p->set_default_attributes( $defaults );
	$p->set_manage_stock( false );
	$p->set_stock_status( 'instock' );
	if ( $pics ) {
		$p->set_image_id( $pics[0] );
		$p->set_gallery_image_ids( array_slice( $pics, 1 ) );
	}
	if ( $new ) {
		// Newest first in the shop, in the order of this list
		$p->set_date_created( time() - $i * MINUTE_IN_SECONDS );
	}
	$p->update_meta_data( '_dk_key', $d['key'] );
	$p->update_meta_data( '_dk_sg_sleeve', $d['sg'][0] );
	$p->update_meta_data( '_dk_sg_length', $d['sg'][1] );
	$p->update_meta_data( '_dk_sg_pant_length', $d['sg'][2] );
	$pid = $p->save();

	// Variations: found by their options, else created
	$existing = array();
	foreach ( $p->get_children() as $cid ) {
		$c = wc_get_product( $cid );
		if ( $c ) {
			$ca = $c->get_attributes();
			ksort( $ca );
			$existing[ wp_json_encode( $ca ) ] = $c;
		}
	}
	$keep = array();
	foreach ( $d['vars'] as $n => $v ) {
		$va = array();
		foreach ( $order as $a ) {
			if ( isset( $v[0][ $a ] ) ) {
				$va[ 'pa_' . $a ] = $slug_of( 'pa_' . $a, $v[0][ $a ] );
			}
		}
		$k = $va;
		ksort( $k );
		$k   = wp_json_encode( $k );
		$var = isset( $existing[ $k ] ) ? $existing[ $k ] : new WC_Product_Variation();
		$var->set_parent_id( $pid );
		$var->set_attributes( $va );
		$var->set_regular_price( (string) $v[1] );
		$var->set_sale_price( '' );
		$var->set_manage_stock( false );
		$var->set_stock_status( 'instock' );
		$var->set_status( 'publish' );
		$var->set_menu_order( $n );
		$var->update_meta_data( '_dk_has_pant', $v[2] ? 'yes' : 'no' );
		$keep[] = $var->save();
	}
	// Variations no longer in the list (none on a first run)
	foreach ( $existing as $c ) {
		if ( ! in_array( $c->get_id(), $keep, true ) ) {
			$c->delete( true );
		}
	}
	WC_Product_Variable::sync( $pid );
	wc_delete_product_transients( $pid );

	$prices = implode( ' / ', array_map( function ( $v ) { return '৳' . $v[1]; }, $d['vars'] ) );
	WP_CLI::log( sprintf( '  %s %s (#%d) · %s · %d photos · %s', $new ? '+' : '=', $d['name'], $pid, ucfirst( $d['cat'] ), count( $pics ), $prices ) );
}

wc_delete_product_transients();
WP_CLI::success( 'Done. Check /shop/ and a product page, then re-run the snapshot: wp eval-file ../../scripts/snapshot.php' );
