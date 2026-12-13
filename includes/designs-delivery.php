<?php
/**
 * Designs of 1.3.1 for the group "Delivery dates (Dayslot)": one ready bar for each kind of shop that delivers on a
 * chosen day. The dates, places left and the timer come from Dayslot, our free plugin for WooCommerce delivery dates;
 * without it the messages with these variables are not shown on the site. Merged into runline_designs(); every one
 * passes WCAG AA contrast (tests/run-tests.php).
 */

defined( 'ABSPATH' ) || exit;

/**
 * The delivery designs of 1.3.1.
 */
function runline_designs_delivery() {
	$item     = function ( $icon, $text ) {
		return runline_design_item( $icon, $text );
	};
	$timer    = function ( $bg, $color ) {
		return array(
			'on'     => true,
			'source' => 'dayslot',
			'place'  => 'text',
			'after'  => 'hide',
			'bg'     => $bg,
			'color'  => $color,
		);
	};
	$carousel = array(
		'mode'       => 'slideleft',
		'interval'   => 5,
		'arrows'     => true,
		'timer_line' => true,
	);

	return array(
		array(
			'id'       => 'balloons-delivery',
			'name'     => __( 'Balloons for your party (with Dayslot)', 'runline' ),
			'category' => 'delivery',
			'settings' => array(
				'bg'          => '#7e22ce',
				'bg2'         => '#be185d',
				'color'       => '#ffffff',
				'font'        => 'g:Poppins',
				'font_weight' => '700',
				'separator'   => '🎈',
				'items'       => array(
					$item( '🎈', __( 'Balloons for your party — delivered {delivery_date}', 'runline' ) ),
					$item( '🎉', __( 'Choose the day and the hour at checkout', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'delivery-timer',
			'name'     => __( 'Same-day delivery timer (with Dayslot)', 'runline' ),
			'category' => 'delivery',
			'settings' => array(
				'bg'          => '#1e3a8a',
				'color'       => '#ffffff',
				'font'        => 'g:Inter',
				'font_weight' => '700',
				'mode'        => 'static',
				'countdown'   => $timer( '#facc15', '#111827' ),
				'items'       => array(
					$item( '⚡', __( 'Order in {countdown} and we deliver {delivery_date}', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'saturday-delivery',
			'name'     => __( 'We deliver on weekends too (with Dayslot)', 'runline' ),
			'category' => 'delivery',
			'settings' => array(
				'bg'          => '#0f766e',
				'color'       => '#ffffff',
				'font'        => 'g:DM Sans',
				'font_weight' => '600',
				'separator'   => '•',
				'items'       => array(
					$item( '📅', __( 'We deliver on Saturdays too — next delivery {delivery_date}', 'runline' ) ),
					$item( '🚚', __( 'Pick the day that suits you at checkout', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'groceries-delivery',
			'name'     => __( 'Fresh groceries tomorrow morning (with Dayslot)', 'runline' ),
			'category' => 'delivery',
			'settings' => array(
				'bg'          => '#14532d',
				'color'       => '#ffffff',
				'font'        => 'g:Nunito',
				'font_weight' => '700',
				'separator'   => '🥕',
				'countdown'   => $timer( '#bbf7d0', '#14532d' ),
				'items'       => array(
					$item( '🥬', __( 'Fresh groceries {delivery_date} — order in {countdown}', 'runline' ) ),
					$item( '🧺', __( 'Pick a delivery hour that suits you', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'catering-dates',
			'name'     => __( 'Catering for your event (with Dayslot)', 'runline' ),
			'category' => 'delivery',
			'settings' => array(
				'bg'          => '#292524',
				'color'       => '#fafaf9',
				'font'        => 'g:Playfair Display',
				'font_weight' => '600',
				'mode'        => 'fade',
				'interval'    => 5,
				'items'       => array(
					$item( '🍽️', __( 'Catering for your event — the next free date is {delivery_date}', 'runline' ) ),
					$item( '🥂', __( 'Book your date online, we bring everything', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'furniture-delivery',
			'name'     => __( 'Furniture delivery slot (with Dayslot)', 'runline' ),
			'category' => 'delivery',
			'settings' => array(
				'bg'           => '#f5f5f4',
				'color'        => '#1c1917',
				'font'         => 'g:Work Sans',
				'font_weight'  => '600',
				'separator'    => '•',
				'border_width' => 1,
				'border_color' => '#d6d3d1',
				'items'        => array(
					$item( '🛋️', __( 'Furniture delivery: the next free day is {delivery_date}', 'runline' ) ),
					$item( '🕑', __( 'You choose the time window, we call 30 minutes before', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'gift-on-the-day',
			'name'     => __( 'A gift on the day you choose (with Dayslot)', 'runline' ),
			'category' => 'delivery',
			'settings' => array(
				'bg'          => '#9f1239',
				'color'       => '#ffffff',
				'font'        => 'g:Montserrat',
				'font_weight' => '600',
				'separator'   => '♥',
				'items'       => array(
					$item( '🎁', __( 'We deliver your gift exactly on the day you choose', 'runline' ) ),
					$item( '🚚', __( 'The next free delivery day: {delivery_date}', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'bakery-delivery',
			'name'     => __( 'Bread for breakfast (with Dayslot)', 'runline' ),
			'category' => 'delivery',
			'settings' => array(
				'bg'          => '#fffbeb',
				'color'       => '#713f12',
				'font'        => 'g:Merriweather',
				'font_weight' => '700',
				'separator'   => '🥐',
				'items'       => array(
					$item( '🥖', __( 'Fresh bread and pastries for breakfast — delivered {delivery_date}', 'runline' ) ),
					$item( '🛍️', __( 'Or pick them up at the bakery: {pickup_date}', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'book-your-date',
			'name'     => __( 'Book your date, few left (with Dayslot)', 'runline' ),
			'category' => 'delivery',
			'settings' => array(
				'bg'          => '#312e81',
				'color'       => '#ffffff',
				'font'        => 'g:Space Grotesk',
				'font_weight' => '700',
				'mode'        => 'static',
				'items'       => array(
					$item( '📆', __( 'Few dates left — the next free one is {delivery_date}. Book it now', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'how-delivery-works',
			'name'     => __( 'How delivery works, step by step (with Dayslot)', 'runline' ),
			'category' => 'delivery',
			'settings' => array_merge(
				$carousel,
				array(
					'bg'          => '#0c4a6e',
					'color'       => '#ffffff',
					'font'        => 'g:Rubik',
					'font_weight' => '600',
					'items'       => array(
						$item( '1️⃣', __( 'Choose your products', 'runline' ) ),
						$item( '2️⃣', __( 'Pick the day and time of delivery at checkout', 'runline' ) ),
						$item( '3️⃣', __( 'We bring it to you — the next delivery is {delivery_date}', 'runline' ) ),
					),
				)
			),
		),
		// 1.4.0: a quiet line on product pages, under "Add to cart".
		array(
			'id'       => 'product-page-delivery',
			'name'     => __( 'Product page: next delivery (with Dayslot)', 'runline' ),
			'category' => 'delivery',
			'settings' => array(
				'position'     => 'product',
				'bg'           => '#ecfdf5',
				'color'        => '#14532d',
				'border_width' => 1,
				'border_color' => '#86efac',
				'font_size'    => 14,
				'font_weight'  => '600',
				'height'       => 40,
				'radius'       => 8,
				'mode'         => 'static',
				'closable'     => false,
				'items'        => array(
					$item( '🚚', __( 'Order now — next delivery {delivery_date}', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'product-page-timer',
			'name'     => __( 'Product page: order in time (with Dayslot)', 'runline' ),
			'category' => 'delivery',
			'settings' => array(
				'position'     => 'product',
				'bg'           => '#fff7ed',
				'color'        => '#7c2d12',
				'border_width' => 1,
				'border_color' => '#fdba74',
				'font_size'    => 14,
				'font_weight'  => '600',
				'height'       => 40,
				'radius'       => 8,
				'mode'         => 'static',
				'closable'     => false,
				'countdown'    => $timer( '#7c2d12', '#ffffff' ),
				'items'        => array(
					$item( '⏰', __( 'Order in {countdown} — delivery {delivery_date}', 'runline' ) ),
				),
			),
		),
		// 1.4.0: after the last order time of the day (Display → rule "From a time of day").
		array(
			'id'       => 'orders-closed-today',
			'name'     => __( 'Orders for today are closed', 'runline' ),
			'category' => 'delivery',
			'settings' => array(
				'bg'          => '#1f2937',
				'color'       => '#ffffff',
				'font'        => 'g:Inter',
				'font_weight' => '600',
				'mode'        => 'static',
				'rules'       => array(
					'show' => array(
						array(
							'type'  => 'after_time',
							'value' => '14:00',
						),
					),
					'hide' => array(),
				),
				'items'       => array(
					$item( '🌙', __( 'Orders for today are closed — order now and we deliver tomorrow', 'runline' ) ),
				),
			),
		),
	);
}
