<?php
/**
 * Day 4: the client's category tree, placeholder sketches, demo products.
 *
 * Run from the LocalWP Site Shell (opens in app/public), after a backup:
 *   wp db export ..\..\backups\before-day04.sql --host=127.0.0.1 --port=10004
 *   wp eval-file ../../scripts/day04-shop-data.php
 *
 * Safe to run twice: it finds what already exists (categories by slug, sketches by
 * meta, demo products by SKU) and only adds what is missing.
 *
 * 1. Categories: Ethnic (Three-piece set, Two-piece / Co-ords, Single kurti),
 *    Fusion (Skirt set, Shrug, Shirt, Top, Pants), Saree, Homewear.
 * 2. The 4 real products move into it; the 6 old categories are deleted once empty
 *    (their photos stay in the Media Library and become the new categories' photos).
 * 3. Tailor's-sketch placeholders (scripts/demo-images/) are imported once and used
 *    where there is no photo yet. They are NOT demo data: Saree, Homewear and four
 *    Fusion categories use them until the real photos arrive.
 * 4. 14 demo products, all tagged "dk-demo" with SKU dk-demo-NN. Remove them with
 *      wp eval-file ../../scripts/remove-demo.php
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( "Run with: wp eval-file ../../scripts/day04-shop-data.php\n" );
}

require_once ABSPATH . 'wp-admin/includes/image.php';

$dir = __DIR__ . '/demo-images';

// ---------------------------------------------------------------- helpers
function dk04_term( $name, $slug, $parent = 0, $order = 0 ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $t ) {
		if ( (int) $t->parent !== (int) $parent ) {
			wp_update_term( $t->term_id, 'product_cat', array( 'parent' => $parent ) );
		}
		$id = (int) $t->term_id;
	} else {
		$r = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug, 'parent' => $parent ) );
		if ( is_wp_error( $r ) ) {
			WP_CLI::error( "Category $slug: " . $r->get_error_message() );
		}
		$id = (int) $r['term_id'];
		WP_CLI::log( "  + category $name" );
	}
	update_term_meta( $id, 'order', $order ); // WooCommerce's custom category order
	return $id;
}

function dk04_sketch( $slug, $dir ) {
	$found = get_posts( array(
		'post_type'   => 'attachment',
		'post_status' => 'any',
		'meta_key'    => '_dk_sketch',
		'meta_value'  => $slug,
		'numberposts' => 1,
		'fields'      => 'ids',
	) );
	if ( $found ) {
		return (int) $found[0];
	}
	$file = "$dir/sk-$slug.jpg";
	if ( ! file_exists( $file ) ) {
		WP_CLI::warning( "Missing $file" );
		return 0;
	}
	$up = wp_upload_bits( "dk-sketch-$slug.jpg", null, file_get_contents( $file ) );
	if ( ! empty( $up['error'] ) ) {
		WP_CLI::warning( "Upload $slug: {$up['error']}" );
		return 0;
	}
	$id = wp_insert_attachment( array(
		'post_mime_type' => 'image/jpeg',
		'post_title'     => "Placeholder sketch: $slug",
		'post_status'    => 'inherit',
	), $up['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	update_post_meta( $id, '_dk_sketch', $slug );
	update_post_meta( $id, '_wp_attachment_image_alt', '' );
	WP_CLI::log( "  + sketch $slug (#$id)" );
	return (int) $id;
}

function dk04_old_thumb( $slug ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	return $t ? (int) get_term_meta( $t->term_id, 'thumbnail_id', true ) : 0;
}

// ---------------------------------------------------------------- 0. photos we already have
// Read the old categories' photos before those categories go.
$photo = array(
	'festive'     => dk04_old_thumb( 'festive-wear' ),
	'threepiece'  => dk04_old_thumb( 'traditional-three-pieces' ),
	'coord'       => dk04_old_thumb( 'trendy-co-ords' ),
	'kurti'       => dk04_old_thumb( 'casual-kurtis' ),
	'fusion'      => dk04_old_thumb( 'fusion-tunics' ),
);
// Second run: the old categories are gone; find the photos on the new ones instead.
$fallback = array( 'festive' => 'ethnic', 'threepiece' => 'three-piece-set', 'coord' => 'two-piece-co-ords', 'kurti' => 'single-kurti', 'fusion' => 'fusion' );
foreach ( $photo as $k => $id ) {
	if ( ! $id ) {
		$photo[ $k ] = dk04_old_thumb( $fallback[ $k ] );
	}
}

// ---------------------------------------------------------------- 1. sketches
WP_CLI::log( 'Sketches' );
$sk = array();
foreach ( array( 'three-piece', 'skirt-set', 'shrug', 'peplum-top', 'wide-pants', 'saree-indigo', 'saree-rose', 'kaftan', 'pyjama-set' ) as $s ) {
	$sk[ $s ] = dk04_sketch( $s, $dir );
}

// ---------------------------------------------------------------- 2. categories
WP_CLI::log( 'Categories' );
$c = array();
$c['ethnic']    = dk04_term( 'Ethnic', 'ethnic', 0, 1 );
$c['three']     = dk04_term( 'Three-piece set', 'three-piece-set', $c['ethnic'], 1 );
$c['two']       = dk04_term( 'Two-piece / Co-ords', 'two-piece-co-ords', $c['ethnic'], 2 );
$c['kurti']     = dk04_term( 'Single kurti', 'single-kurti', $c['ethnic'], 3 );
$c['fusion']    = dk04_term( 'Fusion', 'fusion', 0, 2 );
$c['skirt']     = dk04_term( 'Skirt set', 'skirt-set', $c['fusion'], 1 );
$c['shrug']     = dk04_term( 'Shrug', 'shrug', $c['fusion'], 2 );
$c['shirt']     = dk04_term( 'Shirt', 'shirt', $c['fusion'], 3 );
$c['top']       = dk04_term( 'Top', 'top', $c['fusion'], 4 );
$c['pants']     = dk04_term( 'Pants', 'pants', $c['fusion'], 5 );
$c['saree']     = dk04_term( 'Saree', 'saree', 0, 3 );
$c['homewear']  = dk04_term( 'Homewear', 'homewear', 0, 4 );

$thumbs = array(
	'ethnic'   => $photo['festive'],
	'three'    => $photo['threepiece'],
	'two'      => $photo['coord'],
	'kurti'    => $photo['kurti'],
	'fusion'   => $photo['fusion'],
	'shirt'    => $photo['fusion'],
	'skirt'    => $sk['skirt-set'],
	'shrug'    => $sk['shrug'],
	'top'      => $sk['peplum-top'],
	'pants'    => $sk['wide-pants'],
	'saree'    => $sk['saree-indigo'],
	'homewear' => $sk['kaftan'],
);
foreach ( $thumbs as $k => $img ) {
	if ( $img && ! get_term_meta( $c[ $k ], 'thumbnail_id', true ) ) {
		update_term_meta( $c[ $k ], 'thumbnail_id', $img );
	}
}

// ---------------------------------------------------------------- 3. the 4 real products
WP_CLI::log( 'Real products' );
$move = array(
	86 => 'kurti',  // Hand Block Print Kurta
	84 => 'kurti',  // Casual Kurti
	85 => 'two',    // Flowy Palazzo Set
	22 => 'fusion', // Embroidered Midi Dress (no dress category: Fusion for now)
);
foreach ( $move as $pid => $key ) {
	if ( get_post_type( $pid ) === 'product' ) {
		wp_set_object_terms( $pid, array( $c[ $key ] ), 'product_cat' );
		WP_CLI::log( "  #$pid → " . get_term( $c[ $key ] )->name );
	}
}

// Old categories: delete only when nothing is left in them.
foreach ( array( 'casual-kurtis', 'festive-wear', 'fusion-tunics', 'handcrafted-dupattas', 'traditional-three-pieces', 'trendy-co-ords' ) as $old ) {
	$t = get_term_by( 'slug', $old, 'product_cat' );
	if ( ! $t ) {
		continue;
	}
	$left = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids',
		'tax_query' => array( array( 'taxonomy' => 'product_cat', 'terms' => $t->term_id ) ) ) );
	if ( $left ) {
		WP_CLI::warning( "Kept '{$t->name}': it still has products" );
	} else {
		wp_delete_term( $t->term_id, 'product_cat' );
		WP_CLI::log( "  − old category {$t->name}" );
	}
}

// ---------------------------------------------------------------- 4. demo products
WP_CLI::log( 'Demo products' );
$size_ids = array();
foreach ( array( 's', 'm', 'l', 'xl', 'xxl' ) as $s ) {
	$t = get_term_by( 'slug', $s, 'pa_size' );
	if ( ! $t ) {
		WP_CLI::error( "pa_size term '$s' is missing" );
	}
	$size_ids[ $s ] = (int) $t->term_id;
}
$ranges = array(
	'S-XL'  => array( 's', 'm', 'l', 'xl' ),
	'S-XXL' => array( 's', 'm', 'l', 'xl', 'xxl' ),
	'M-XXL' => array( 'm', 'l', 'xl', 'xxl' ),
);

// name, category, image, regular price, sale price, sizes (null = one size), days old, sold out
$demo = array(
	array( 'Green Festive Three-Piece',      'three',    $photo['festive'],    2450, 1990, 'S-XL',  2,  false ),
	array( 'Indigo Tant Saree',              'saree',    $sk['saree-indigo'],  2200, 0,    null,    4,  false ),
	array( 'Rust Cotton Co-ord',             'two',      $photo['coord'],      1450, 0,    'S-XL',  6,  false ),
	array( 'Mustard Tiered Skirt Set',       'skirt',    $sk['skirt-set'],     1550, 1290, 'S-XL',  8,  false ),
	array( 'Olive Stripe Shirt',             'shirt',    $photo['fusion'],     990,  0,    'M-XXL', 10, false ),
	array( 'Indigo Block Print Three-Piece', 'three',    $photo['threepiece'], 2150, 0,    'S-XXL', 12, false ),
	array( 'Teal Peplum Top',                'top',      $sk['peplum-top'],    750,  0,    'S-XL',  40, false ),
	array( 'Rose Half-Silk Saree',           'saree',    $sk['saree-rose'],    3200, 0,    null,    45, true ),
	array( 'Sage Cotton Kaftan',             'homewear', $sk['kaftan'],        890,  0,    'M-XXL', 50, false ),
	array( 'Sky Stripe Kurti',               'kurti',    $photo['kurti'],      950,  0,    'S-XL',  55, false ),
	array( 'Sage Cotton Three-Piece',        'three',    $sk['three-piece'],   1850, 0,    'M-XXL', 60, false ),
	array( 'Rust Block Print Shrug',         'shrug',    $sk['shrug'],         690,  0,    'S-XL',  65, false ),
	array( 'Sand Wide-Leg Pants',            'pants',    $sk['wide-pants'],    850,  0,    'S-XXL', 70, false ),
	array( 'Sky Cotton Night Set',           'homewear', $sk['pyjama-set'],    1050, 0,    'S-XXL', 75, false ),
);

$note = 'Demo product for testing the shop layout. Removed before launch.';
foreach ( $demo as $i => $d ) {
	list( $name, $cat, $img, $reg, $sale, $range, $days, $out ) = $d;
	$sku = sprintf( 'dk-demo-%02d', $i + 1 );
	if ( wc_get_product_id_by_sku( $sku ) ) {
		WP_CLI::log( "  = $name (exists)" );
		continue;
	}
	$p = $range ? new WC_Product_Variable() : new WC_Product_Simple();
	$p->set_name( $name );
	$p->set_status( 'publish' );
	$p->set_sku( $sku );
	$p->set_category_ids( array( $c[ $cat ] ) );
	$p->set_short_description( $note );
	$p->set_description( $note );
	$p->set_date_created( time() - $days * DAY_IN_SECONDS );
	if ( $img ) {
		$p->set_image_id( $img );
	}
	if ( $range ) {
		$a = new WC_Product_Attribute();
		$a->set_id( wc_attribute_taxonomy_id_by_name( 'pa_size' ) );
		$a->set_name( 'pa_size' );
		$a->set_options( array_map( function ( $s ) use ( $size_ids ) { return $size_ids[ $s ]; }, $ranges[ $range ] ) );
		$a->set_visible( true );
		$a->set_variation( true );
		$p->set_attributes( array( $a ) );
	} else {
		$p->set_regular_price( $reg );
		if ( $sale ) {
			$p->set_sale_price( $sale );
		}
		$p->set_manage_stock( true );
		$p->set_stock_quantity( $out ? 0 : 4 );
		$p->set_stock_status( $out ? 'outofstock' : 'instock' );
	}
	$pid = $p->save();
	wp_set_object_terms( $pid, 'dk-demo', 'product_tag' );

	if ( $range ) {
		foreach ( $ranges[ $range ] as $s ) {
			$v = new WC_Product_Variation();
			$v->set_parent_id( $pid );
			$v->set_attributes( array( 'pa_size' => $s ) );
			$v->set_regular_price( $reg );
			if ( $sale ) {
				$v->set_sale_price( $sale );
			}
			$v->set_manage_stock( true );
			$v->set_stock_quantity( $out ? 0 : 5 );
			$v->set_stock_status( $out ? 'outofstock' : 'instock' );
			$v->save();
		}
		WC_Product_Variable::sync( $pid );
	}
	WP_CLI::log( "  + $name (#$pid)" );
}

// Shop sorts newest first by default (the Sort menu offers Newest and the two price orders).
// update_option( 'woocommerce_default_catalog_orderby', 'date' );

// wc_delete_product_transients();
// WP_CLI::success( 'Done. Check /shop/, then re-run the snapshot: wp eval-file ../../scripts/snapshot.php' );
