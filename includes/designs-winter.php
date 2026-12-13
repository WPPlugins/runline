<?php
/**
 * Designs of 1.4.0 for the winter holidays: St. Nicholas Day, Christmas and New Year. Dated messages show only in
 * their days (runline_design_period()), timers count down to the next Christmas Eve or New Year. Merged into
 * runline_designs(); every one passes WCAG AA contrast (tests/run-tests.php).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Next time of a yearly day ("12-24") in the site time zone, for a countdown: "YYYY-12-24T00:00".
 *
 * @param string $month_day Month and day, "MM-DD".
 */
function runline_design_next_day( $month_day ) {
	$year = (int) wp_date( 'Y' );
	if ( wp_date( 'm-d' ) >= $month_day ) {
		++$year;
	}
	return $year . '-' . $month_day . 'T00:00';
}

/**
 * The winter holiday designs of 1.4.0.
 */
function runline_designs_winter() {
	$item     = 'runline_design_item';
	$dated    = function ( $icon, $text, $from, $to ) use ( $item ) {
		return array_merge( $item( $icon, $text ), runline_design_period( $from, $to ) );
	};
	$carousel = array(
		'mode'       => 'slideleft',
		'interval'   => 5,
		'arrows'     => true,
		'timer_line' => true,
	);

	return array(
		array(
			'id'       => 'christmas-carousel',
			'name'     => __( 'Christmas shop carousel', 'runline' ),
			'category' => 'holidays',
			'settings' => array_merge(
				$carousel,
				array(
					'bg'          => '#991b1b',
					'bg2'         => '#14532d',
					'color'       => '#ffffff',
					'font'        => 'g:Nunito',
					'font_weight' => '800',
					'items'       => array(
						$item( '🎄', __( 'Christmas gifts for everyone on your list', 'runline' ) ),
						$item( '🎁', __( 'Free gift wrapping on every order', 'runline' ) ),
						$item( '🚚', __( 'Order by December 20 — it arrives before Christmas', 'runline' ) ),
					),
				)
			),
		),
		array(
			'id'       => 'christmas-countdown',
			'name'     => __( 'Countdown to Christmas Eve', 'runline' ),
			'category' => 'holidays',
			'settings' => array(
				'bg'          => '#0b3d2e',
				'color'       => '#ffffff',
				'font'        => 'g:Poppins',
				'font_weight' => '700',
				'separator'   => '❄',
				'countdown'   => array(
					'on'     => true,
					'source' => 'date',
					'end'    => runline_design_next_day( '12-24' ),
					'place'  => 'right',
					'prefix' => __( 'Christmas Eve in', 'runline' ),
					'after'  => 'text',
					'bg'     => '#facc15',
					'color'  => '#0b3d2e',
				),
				'items'       => array(
					$item( '🎅', __( 'Christmas is coming — find the perfect gift', 'runline' ) ),
					$item( '✨', __( 'New Christmas collection is here', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'st-nicholas',
			'name'     => __( 'St. Nicholas Day (December 6)', 'runline' ),
			'category' => 'holidays',
			'settings' => array(
				'bg'          => '#b91c1c',
				'color'       => '#ffffff',
				'font'        => 'g:Rubik',
				'font_weight' => '700',
				'separator'   => '🍬',
				'items'       => array(
					$dated( '🎅', __( 'St. Nicholas Day — small gifts for big smiles', 'runline' ), '11-25', '12-06' ),
					$dated( '🍫', __( 'Sweet surprises until December 6', 'runline' ), '11-25', '12-06' ),
					$item( '🎁', __( 'Gifts for every budget', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'last-christmas-delivery',
			'name'     => __( 'Last day for Christmas delivery', 'runline' ),
			'category' => 'holidays',
			'settings' => array(
				'bg'          => '#7f1d1d',
				'color'       => '#ffffff',
				'font'        => 'g:Inter',
				'font_weight' => '700',
				'mode'        => 'static',
				'label'       => __( 'Last call', 'runline' ),
				'label_bg'    => '#fde68a',
				'label_color' => '#7f1d1d',
				'items'       => array(
					$dated( '⏳', __( 'Last day to order for delivery before Christmas — order today!', 'runline' ), '12-19', '12-20' ),
					$dated( '🎄', __( 'Orders from today arrive after Christmas — e-gift cards still arrive at once', 'runline' ), '12-21', '12-26' ),
				),
			),
		),
		array(
			'id'       => 'gift-wrapping',
			'name'     => __( 'Free gift wrapping', 'runline' ),
			'category' => 'holidays',
			'settings' => array(
				'bg'           => '#fdf2f8',
				'color'        => '#831843',
				'border_width' => 1,
				'border_color' => '#f9a8d4',
				'font'         => 'g:Playfair Display',
				'font_weight'  => '700',
				'separator'    => '🎀',
				'items'        => array(
					$item( '🎁', __( 'Free gift wrapping — just tick the box at checkout', 'runline' ) ),
					$item( '💌', __( 'Add a personal note to your gift', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'christmas-hours',
			'name'     => __( 'Opening hours over the holidays', 'runline' ),
			'category' => 'holidays',
			'settings' => array_merge(
				$carousel,
				array(
					'bg'          => '#1e293b',
					'color'       => '#ffffff',
					'font'        => 'g:Manrope',
					'font_weight' => '700',
					'items'       => array(
						$dated( '🕯️', __( 'December 24: open until 14:00', 'runline' ), '12-15', '12-24' ),
						$dated( '🎄', __( 'December 25–26: closed — Merry Christmas!', 'runline' ), '12-15', '12-26' ),
						$dated( '🥂', __( 'December 31: open until 15:00 · January 1: closed', 'runline' ), '12-15', '01-01' ),
					),
				)
			),
		),
		array(
			'id'       => 'new-year-countdown',
			'name'     => __( 'Countdown to the New Year', 'runline' ),
			'category' => 'holidays',
			'settings' => array(
				'bg'        => '#0f172a',
				'bg2'       => '#312e81',
				'color'     => '#ffffff',
				'font'      => 'g:Bebas Neue',
				'font_size' => 20,
				'uppercase' => true,
				'height'    => 46,
				'separator' => '✦',
				'countdown' => array(
					'on'     => true,
					'source' => 'date',
					'end'    => runline_design_next_day( '01-01' ),
					'place'  => 'right',
					'prefix' => __( 'New Year in', 'runline' ),
					'after'  => 'text',
					'bg'     => '#facc15',
					'color'  => '#0f172a',
				),
				'items'     => array(
					$item( '🥂', __( 'New Year sale: up to −50%', 'runline' ) ),
					$item( '🎆', __( 'Thank you for this year — see you in the next one!', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'new-year-sale',
			'name'     => __( 'New Year sale (January)', 'runline' ),
			'category' => 'holidays',
			'settings' => array(
				'bg'        => '#facc15',
				'color'     => '#111827',
				'font'      => 'g:Anton',
				'uppercase' => true,
				'height'    => 44,
				'separator' => '★',
				'items'     => array(
					$dated( '🎉', __( 'New Year, new deals — up to −40% until January 7', 'runline' ), '01-01', '01-07' ),
					$item( '🛍️', __( 'Winter sale on everything', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'winter-cafe',
			'name'     => __( 'Café: winter drinks', 'runline' ),
			'category' => 'niche',
			'settings' => array(
				'bg'        => '#451a03',
				'color'     => '#fef3c7',
				'font'      => 'g:Lobster',
				'font_size' => 18,
				'separator' => '❄',
				'items'     => array(
					$item( '☕', __( 'Gingerbread latte is back', 'runline' ) ),
					$item( '🍫', __( 'Hot chocolate with marshmallows', 'runline' ) ),
					$item( '🍷', __( 'Mulled wine every weekend', 'runline' ) ),
				),
			),
		),
		array(
			'id'       => 'happy-holidays',
			'name'     => __( 'Happy holidays (for everyone)', 'runline' ),
			'category' => 'holidays',
			'settings' => array(
				'bg'          => '#ecfeff',
				'color'       => '#164e63',
				'font'        => 'g:Raleway',
				'font_weight' => '700',
				'separator'   => '❄',
				'items'       => array(
					$item( '✨', __( 'Happy holidays from all of us!', 'runline' ) ),
					$item( '❄️', __( 'Warm wishes for the new year', 'runline' ) ),
				),
			),
		),
	);
}
