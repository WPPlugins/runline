<?php
/**
 * Designs of 1.3: carousels (one message at a time that slides in from a side, with arrows and a time line),
 * messages with their own colours, messages for phones / computers, a random order.
 * Merged into runline_designs(); every one passes WCAG AA contrast, each message with its own colours too
 * (tests/run-tests.php).
 */

defined( 'ABSPATH' ) || exit;

/**
 * The carousel designs of 1.3.
 */
function runline_designs_carousel() {
	// A message with a link (the "#" stays until you write yours) and, optionally, its own colours, device, seconds.
	$item     = function ( $icon, $text, $extra = array() ) {
		return array_merge( runline_design_item( $icon, $text ), $extra );
	};
	$home     = home_url( '/' );
	$lilac    = array(
		'bg'    => '#ede9fe',
		'color' => '#3b0764',
	);
	$peach    = array(
		'bg'    => '#ffedd5',
		'color' => '#7c2d12',
	);
	$carousel = array(
		'mode'       => 'slideleft',
		'interval'   => 5,
		'arrows'     => true,
		'timer_line' => true,
	);

	return array(
		array(
			'id'       => 'announce-arrows',
			'name'     => __( 'Announcement with arrows', 'runline' ),
			'category' => 'carousel',
			'settings' => array_merge(
				$carousel,
				array(
					'bg'          => '#b91c1c',
					'color'       => '#ffffff',
					'font'        => 'g:Montserrat',
					'font_weight' => '700',
					'font_size'   => 14,
					'uppercase'   => true,
					'items'       => array(
						$item( '📐', __( 'Interior design course: enrolment is open — sign up', 'runline' ) ),
						$item( '🎓', __( 'Free online class every Thursday at 18:00', 'runline' ) ),
						$item( '✉️', __( 'Questions? Write to us — we answer within a day', 'runline' ) ),
					),
				)
			),
		),
		array(
			'id'       => 'three-reasons',
			'name'     => __( '3 reasons to buy here', 'runline' ),
			'category' => 'carousel',
			'settings' => array_merge(
				$carousel,
				array(
					'bg'          => '#1e293b',
					'color'       => '#ffffff',
					'font'        => 'g:Inter',
					'font_weight' => '600',
					'items'       => array(
						$item( '🚚', __( 'Free delivery on orders over $50', 'runline' ) ),
						$item( '↩️', __( '30 days to return — no questions asked', 'runline' ) ),
						$item( '💬', __( 'Real people help you 7 days a week', 'runline' ) ),
					),
				)
			),
		),
		array(
			'id'       => 'weekly-offers',
			'name'     => __( 'Offers of the week, each in its colour', 'runline' ),
			'category' => 'carousel',
			'settings' => array_merge(
				$carousel,
				array(
					'bg'          => '#b91c1c',
					'color'       => '#ffffff',
					'font'        => 'g:Poppins',
					'font_weight' => '600',
					'items'       => array(
						$item( '🔥', __( 'Sale: up to −40% on the whole collection', 'runline' ) ),
						$item( '🌿', __( 'New: the spring collection has arrived', 'runline' ), array( 'bg' => '#15803d' ) ),
						$item( '🎁', __( 'Gift wrapping is free this week', 'runline' ), array( 'bg' => '#1d4ed8' ) ),
					),
				)
			),
		),
		array(
			'id'       => 'review-carousel',
			'name'     => __( 'Reviews one by one, with arrows', 'runline' ),
			'category' => 'carousel',
			'settings' => array_merge(
				$carousel,
				array(
					'interval'    => 7,
					'bg'          => '#fffbeb',
					'color'       => '#451a03',
					'font'        => 'g:Merriweather',
					'font_weight' => '500',
					'height'      => 48,
					'items'       => array(
						$item( '⭐', __( '“Beautiful bouquet, delivered right on time!”', 'runline' ), array( 'author' => __( 'Anna, Kraków', 'runline' ) ) ),
						$item( '⭐', __( '“Fast, friendly and exactly as in the photos.”', 'runline' ), array( 'author' => __( 'Mark, Berlin', 'runline' ) ) ),
						$item( '⭐', __( '“My third order here — always perfect.”', 'runline' ), array( 'author' => __( 'Sofia, Lisbon', 'runline' ) ) ),
					),
				)
			),
		),
		array(
			'id'       => 'news-carousel',
			'name'     => __( 'News one by one', 'runline' ),
			'category' => 'carousel',
			'settings' => array_merge(
				$carousel,
				array(
					'interval'     => 6,
					'bg'           => '#ffffff',
					'color'        => '#111827',
					'label'        => __( 'NEWS', 'runline' ),
					'label_bg'     => '#111827',
					'label_color'  => '#ffffff',
					'font'         => 'g:Roboto',
					'font_weight'  => '500',
					'border_width' => 1,
					'border_color' => '#e5e7eb',
					'items'        => array(
						$item( '', __( 'We opened a second shop in the city centre', 'runline' ) ),
						$item( '', __( 'Read our guide: how to choose the right gift', 'runline' ) ),
						$item( '', __( 'Our team is growing — see the open jobs', 'runline' ) ),
					),
				)
			),
		),
		array(
			'id'       => 'events-carousel',
			'name'     => __( 'Upcoming events', 'runline' ),
			'category' => 'carousel',
			'settings' => array_merge(
				$carousel,
				array(
					'bg'          => '#4c1d95',
					'color'       => '#ffffff',
					'font'        => 'g:DM Sans',
					'font_weight' => '600',
					'items'       => array(
						$item( '🎤', __( 'Friday 19:00 — live music in the garden', 'runline' ) ),
						$item( '🍷', __( 'Saturday — wine tasting, book your seat', 'runline' ) ),
						$item( '🧒', __( 'Sunday morning — workshop for children', 'runline' ) ),
					),
				)
			),
		),
		array(
			'id'       => 'menu-of-the-day',
			'name'     => __( 'Menu of the day', 'runline' ),
			'category' => 'carousel',
			'settings' => array_merge(
				$carousel,
				array(
					'mode'        => 'slideright',
					'bg'          => '#78350f',
					'color'       => '#fffbeb',
					'font'        => 'g:Playfair Display',
					'font_weight' => '600',
					'items'       => array(
						$item( '🥣', __( 'Soup of the day: pumpkin cream with seeds', 'runline' ) ),
						$item( '🍝', __( 'Main course: homemade pasta with mushrooms', 'runline' ) ),
						$item( '🍰', __( 'Dessert: cheesecake with berries', 'runline' ) ),
					),
				)
			),
		),
		array(
			'id'       => 'course-enrolment',
			'name'     => __( 'Courses and enrolment', 'runline' ),
			'category' => 'carousel',
			'settings' => array_merge(
				$carousel,
				array(
					'bg'          => '#111111',
					'color'       => '#ffffff',
					'font'        => 'g:Work Sans',
					'font_weight' => '600',
					'button'      => array(
						'on'     => true,
						'text'   => __( 'Sign up', 'runline' ),
						'url'    => $home,
						'bg'     => '#facc15',
						'color'  => '#111111',
						'radius' => 4,
					),
					'items'       => array(
						$item( '🎨', __( 'Interior design — new group starts on Monday', 'runline' ) ),
						$item( '📷', __( 'Photography for beginners — 6 evenings', 'runline' ) ),
						$item( '💻', __( 'Web design online — learn at your own pace', 'runline' ) ),
					),
				)
			),
		),
		array(
			'id'       => 'carousel-white',
			'name'     => __( 'Minimal white carousel', 'runline' ),
			'category' => 'minimal',
			'settings' => array_merge(
				$carousel,
				array(
					'bg'           => '#ffffff',
					'color'        => '#1f2937',
					'font'         => 'g:Inter',
					'font_weight'  => '500',
					'border_width' => 1,
					'border_color' => '#e5e7eb',
					'items'        => array(
						$item( '', __( 'Free delivery over $50', 'runline' ) ),
						$item( '', __( 'New arrivals every week', 'runline' ) ),
						$item( '', __( 'Secure payment', 'runline' ) ),
					),
				)
			),
		),
		array(
			'id'       => 'carousel-black',
			'name'     => __( 'Minimal black carousel', 'runline' ),
			'category' => 'minimal',
			'settings' => array_merge(
				$carousel,
				array(
					'bg'          => '#0a0a0a',
					'color'       => '#fafafa',
					'font'        => 'g:Manrope',
					'font_weight' => '600',
					'font_size'   => 13,
					'uppercase'   => true,
					'items'       => array(
						$item( '', __( 'Free shipping worldwide', 'runline' ) ),
						$item( '', __( 'New season — now online', 'runline' ) ),
						$item( '', __( 'Members get early access', 'runline' ) ),
					),
				)
			),
		),
		array(
			'id'       => 'pastel-carousel',
			'name'     => __( 'Pastel carousel, each message in its colour', 'runline' ),
			'category' => 'minimal',
			'settings' => array_merge(
				$carousel,
				array(
					'bg'          => '#ecfdf5',
					'color'       => '#064e3b',
					'font'        => 'g:Nunito',
					'font_weight' => '700',
					'items'       => array(
						$item( '🌱', __( 'Natural ingredients only', 'runline' ) ),
						$item( '💜', __( 'Made by hand in small batches', 'runline' ), $lilac ),
						$item( '🍑', __( 'Gift sets for every occasion', 'runline' ), $peach ),
					),
				)
			),
		),
		array(
			'id'       => 'outline-carousel',
			'name'     => __( 'Carousel with a frame', 'runline' ),
			'category' => 'minimal',
			'settings' => array_merge(
				$carousel,
				array(
					'bg'           => '#f8fafc',
					'color'        => '#0f172a',
					'font'         => 'g:DM Sans',
					'font_weight'  => '600',
					'border_width' => 2,
					'border_color' => '#0f172a',
					'radius'       => 8,
					'width'        => 'boxed',
					'max_width'    => 1100,
					'items'        => array(
						$item( '✔', __( 'Order today, delivered tomorrow', 'runline' ) ),
						$item( '✔', __( 'Two years of warranty', 'runline' ) ),
						$item( '✔', __( 'Free returns', 'runline' ) ),
					),
				)
			),
		),
		array(
			'id'       => 'phone-short',
			'name'     => __( 'Short on phones, longer on computers', 'runline' ),
			'category' => 'shop',
			'settings' => array_merge(
				$carousel,
				array(
					'arrows'      => false,
					'bg'          => '#0c4a6e',
					'color'       => '#ffffff',
					'font'        => 'g:Inter',
					'font_weight' => '600',
					'items'       => array(
						$item( '🚚', __( 'Free delivery on all orders over $50 — order by 14:00 and it ships today', 'runline' ), array( 'device' => 'desktop' ) ),
						$item( '🚚', __( 'Free delivery over $50', 'runline' ), array( 'device' => 'mobile' ) ),
						$item( '⭐', __( 'Rated 4.9 by 2,000 customers', 'runline' ) ),
					),
				)
			),
		),
		array(
			'id'       => 'random-tips',
			'name'     => __( 'Tips in a random order', 'runline' ),
			'category' => 'news',
			'settings' => array(
				'bg'           => '#fef9c3',
				'color'        => '#713f12',
				'font'         => 'g:Nunito',
				'font_weight'  => '700',
				'separator'    => '💡',
				'shuffle'      => true,
				'pause_button' => true,
				'items'        => array(
					$item( '', __( 'Water your plants in the morning, not at noon', 'runline' ) ),
					$item( '', __( 'Keep cut flowers away from fruit — they last longer', 'runline' ) ),
					$item( '', __( 'Change the water in a vase every two days', 'runline' ) ),
					$item( '', __( 'Cut the stems at an angle with a sharp knife', 'runline' ) ),
				),
			),
		),
	);
}
