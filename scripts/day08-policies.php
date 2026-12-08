<?php
/**
 * Day 8: the four policy pages' text, rewritten.
 *
 * Run from the LocalWP Site Shell (opens in app/public), after a backup:
 *   wp db export ..\..\backups\before-day08.sql --host=127.0.0.1 --port=10004
 *   wp eval-file ../../scripts/day08-policies.php
 * Safe to run twice (the first run's backup is kept).
 *
 * - Titles in sentence case; slugs unchanged (the footer and other pages link to them).
 * - Plain HTML (the editor's Classic block), so the client can edit it as normal text.
 * - Placeholders the client must confirm are wrapped in <span class="dk-ph">: logged-in admins see them
 *   outlined in amber (assets/policy.css), shoppers see plain text. List: docs/client-info.md.
 * - The old text and title are kept in the page's meta _dk_policy_backup / _dk_policy_backup_title.
 * - No phone numbers or emails in the text: it links to the Contact page, so dk_contact() stays the one place.
 * - Cash on delivery only: bKash is added on Day 9 (then update Delivery, Privacy and Terms).
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( "Run with: wp eval-file ../../scripts/day08-policies.php\n" );
}

$ph = function ( $t ) { return '<span class="dk-ph">' . $t . '</span>'; };
$ul = function ( $items ) { return "<ul>\n<li>" . implode( "</li>\n<li>", $items ) . "</li>\n</ul>"; };
$ol = function ( $items ) { return "<ol>\n<li>" . implode( "</li>\n<li>", $items ) . "</li>\n</ol>"; };
$h  = function ( $t ) { return '<h2>' . $t . '</h2>'; };
$p  = function ( $t ) { return '<p>' . $t . '</p>'; };

$contact  = '<a href="/contact-us/">Contact page</a>';
$returns  = '<a href="/return-exchange-policy/">Return and exchange policy</a>';
$delivery = '<a href="/delivery-policy/">Delivery policy</a>';

$pages = array();

$pages['delivery-policy'] = array( 'Delivery policy', array(
	$p( 'We deliver to all 64 districts of Bangladesh. The charge is set by the district you choose at checkout.' ),
	"<table>\n<thead>\n<tr><th>Where</th><th>How long</th><th>Charge</th></tr>\n</thead>\n<tbody>\n"
		. '<tr><td>Chittagong district</td><td>' . $ph( '1–3 days' ) . "</td><td>৳70</td></tr>\n"
		. '<tr><td>Anywhere else in Bangladesh</td><td>' . $ph( '3–7 days' ) . "</td><td>৳150</td></tr>\n"
		. "</tbody>\n</table>",
	$h( 'How it works' ),
	$ol( array(
		'We pack your order and hand it to ' . $ph( 'our courier' ) . ' ' . $ph( 'within 24 hours' ) . '.',
		$ph( 'The rider calls you before coming' ) . ', so keep your phone on.',
		'You pay in cash when it arrives.',
	) ),
	$h( 'Good to know' ),
	$ul( array(
		'Public holidays, the Eid rush and bad weather can add a day or two.',
		'Please have the exact amount ready if you can.',
		'Courier delays are outside our control, but we follow them up for you.',
		'If something arrives damaged or wrong, message us within ' . $ph( '3 days' ) . ' with photos. See our ' . $returns . '.',
	) ),
) );

$pages['return-exchange-policy'] = array( 'Return and exchange policy', array(
	$p( "We want you to love what you order. If the size is wrong or something isn't right, here's how we fix it." ),
	$h( 'What can be exchanged' ),
	$ul( array(
		'Ask within ' . $ph( '3 days' ) . ' of delivery.',
		$ph( 'Unworn, unwashed, with the tags still on' ) . '.',
		$ph( "Sale items and altered pieces can't be exchanged" ) . '.',
	) ),
	$h( 'How to ask' ),
	$ol( array(
		'Message us on WhatsApp or Messenger within ' . $ph( '3 days' ) . ' (see the ' . $contact . ').',
		'Send your order number, what you would like instead, and photos if something is damaged or wrong.',
		"We'll tell you how to send it back.",
		'Once it reaches us and we have checked it, we send the new size or piece.',
	) ),
	$h( 'Delivery charges' ),
	$ul( array(
		'Size swap: ' . $ph( 'you pay the delivery both ways' ) . '.',
		'Our mistake (damaged, wrong item or wrong size): ' . $ph( 'we pay' ) . ', and we replace it or refund you in full.',
	) ),
	$h( 'Refunds' ),
	$p( $ph( 'Refunds are for damaged or wrong items. We send them by bKash within 3–5 working days after the item reaches us.' )
		. " The delivery charge isn't refunded unless the mistake was ours." ),
) );

$pages['privacy-policy'] = array( 'Privacy policy', array(
	$p( 'This page explains what Daam Koto collects when you order, and what we do with it.' ),
	$h( 'What we collect' ),
	$ul( array(
		'Your name, phone number, email, district and address, to deliver your order and contact you about it.',
		'Your order history, so we can help with exchanges and questions.',
		'Small browser cookies that keep your cart working.',
	) ),
	$h( "What we don't do" ),
	$ul( array(
		"We don't sell or trade your details.",
		"We don't take online payments yet, so we never see or keep card or bKash details.",
		'We share only your name, phone number, address and the amount to collect with ' . $ph( 'our courier' ) . ', to deliver your order.',
	) ),
	$h( 'Emails' ),
	$p( 'We email you an order confirmation and updates about that order. No newsletters unless you ask for them.' ),
	$h( 'Your rights' ),
	$p( 'You can ask to see, correct or delete your details at any time. Message us (see the ' . $contact . ') and we will reply within ' . $ph( '48 hours' ) . '.' ),
) );

$pages['terms-conditions'] = array( 'Terms and conditions', array(
	$p( "By ordering from Daam Koto you agree to these terms. They're short, so please read them." ),
	$h( 'Orders' ),
	$ul( array(
		"Every order depends on stock. If a piece has run out, we'll tell you and cancel it at no cost.",
		'Prices are in Bangladeshi Taka (৳). They can change, but you pay the price shown when you order.',
		'You get an order confirmation by email.',
		"We may cancel an order we can't deliver, for example a wrong phone number or an address we can't reach.",
	) ),
	$h( 'Payment' ),
	$p( 'Cash on delivery: you pay the rider when your order arrives.' ),
	$h( 'Delivery and exchanges' ),
	$p( 'See our ' . $delivery . ' and ' . $returns . '.' ),
	$h( 'Photos and colours' ),
	$p( 'We photograph every piece as it is, but screens differ, so colours can look slightly different in person.' ),
	$h( 'Our content' ),
	$p( 'The photos, logo and text on this site belong to ' . $ph( 'Daam Koto' ) . '. Please ask before using them.' ),
	$h( 'Changes' ),
	$p( 'We may update these terms. The date at the top of this page shows the last change.' ),
) );

kses_remove_filters(); // keep the dk-ph spans and the table as written

foreach ( $pages as $slug => $data ) {
	list( $title, $blocks ) = $data;
	$page = get_page_by_path( $slug );
	if ( ! $page ) {
		WP_CLI::warning( "No page with slug $slug, skipped." );
		continue;
	}
	if ( ! get_post_meta( $page->ID, '_dk_policy_backup', true ) ) {
		update_post_meta( $page->ID, '_dk_policy_backup', wp_slash( $page->post_content ) );
		update_post_meta( $page->ID, '_dk_policy_backup_title', wp_slash( $page->post_title ) );
	}
	$r = wp_update_post( array(
		'ID'           => $page->ID,
		'post_title'   => $title,
		'post_content' => implode( "\n\n", $blocks ),
	), true );
	if ( is_wp_error( $r ) ) {
		WP_CLI::warning( "$slug: " . $r->get_error_message() );
	} else {
		WP_CLI::log( "$slug ({$page->ID}): \"$title\", " . substr_count( implode( '', $blocks ), 'dk-ph' ) . ' placeholders' );
	}
}

WP_CLI::success( 'Policy pages updated. Purge LiteSpeed, then check them logged in (placeholders outlined) and logged out.' );
