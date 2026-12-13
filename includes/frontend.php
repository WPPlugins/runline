<?php
/**
 * Bars on the site: which bars this page shows (display rules), where they go (top / bottom stacks, shortcode,
 * block, Elementor widget) and the two small files. Pages without a bar load nothing from the plugin.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Switched-on bars: ID => settings, highest priority first (then newest). Read once per request.
 *
 * @param bool $refresh Read again (after a bar was switched on or off in the same request).
 */
function runline_active_bars( $refresh = false ) {
	static $bars = null;
	if ( null !== $bars && ! $refresh ) {
		return $bars;
	}

	// All switched-on bars (IDs only, one query) up to the filter runline_active_limit (500): the priority is in the
	// settings, so the order can only be made after reading them — a limit in the query could drop a bar with a high
	// priority. Their settings are then read in one query too (update_meta_cache).
	$ids = get_posts(
		array(
			'post_type'      => RUNLINE_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, (int) apply_filters( 'runline_active_limit', 500 ) ),
			'fields'         => 'ids',
			'meta_key'       => RUNLINE_ACTIVE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		)
	);

	if ( $ids ) {
		update_meta_cache( 'post', $ids );
	}
	$list = array();
	foreach ( $ids as $i => $id ) {
		$settings = runline_translate_settings( $id, runline_get_settings( $id ) );
		if ( $settings['enabled'] && ( $settings['items'] || 'manual' !== $settings['source']['type'] ) ) {
			$list[] = array( $id, $settings, $i );
		}
	}
	usort(
		$list,
		function ( $a, $b ) {
			return $b[1]['priority'] === $a[1]['priority'] ? $a[2] - $b[2] : $b[1]['priority'] - $a[1]['priority'];
		}
	);
	$bars = array();
	foreach ( $list as $entry ) {
		$bars[ $entry[0] ] = $entry[1];
	}
	return $bars;
}

/**
 * Plugin-wide options.
 */
function runline_options() {
	return wp_parse_args(
		(array) get_option( 'runline_options', array() ),
		array(
			'delete_data'    => false,
			'one_per_place'  => false,
			'push_header'    => false,
			'stats'          => true,
			'mailchimp_key'  => '',
			'mailerlite_key' => '',
			'brevo_key'      => '',
			'kit_key'        => '',
			'klaviyo_key'    => '',
			'omnisend_key'   => '',
			'webhook_key'    => '',
			'language'       => '',
			'analytics'      => true,
			'weekly_report'  => false,
		)
	);
}

/**
 * What a bar needs on this page: false = not here, otherwise the checks left for the browser (see gate.js).
 *
 * @param int    $post_id  Bar ID.
 * @param array  $settings Bar settings.
 * @param string $place    "top", "bottom" or "manual".
 * @return array|false
 */
function runline_bar_gate( $post_id, $settings, $place ) {
	$gate = runline_rules_decide( $settings['rules'], $settings['schedule'] );
	$end  = runline_countdown_end( $settings );
	if ( false !== $gate && $end && $end <= time() && 'hide' === $settings['countdown']['after'] ) {
		$gate = false;
	}
	// "Until the next delivery date changes" without Dayslot or a free day: no timer, so no bar.
	if ( false !== $gate && ! $end && ! empty( $settings['countdown']['on'] ) && 'dayslot' === $settings['countdown']['source'] ) {
		$gate = false;
	}
	$gate = apply_filters( 'runline_bar_gate', $gate, $post_id, $settings, $place );
	if ( false === $gate ) {
		return false;
	}
	foreach ( array( 'show', 'hide' ) as $list ) {
		$types = ! empty( $gate[ $list ] ) ? wp_list_pluck( $gate[ $list ], 'type' ) : array();
		if ( array_intersect( array( 'ds_off_today', 'ds_off_tomorrow' ), $types ) ) {
			// Days without delivery, checked in the browser (cached pages stay right).
			$gate['dsOff'] = array(
				'd' => runline_dayslot_days_off(),
				'o' => runline_tz_offset(),
			);
		}
		if ( array_intersect( array( 'before_time', 'after_time' ), $types ) ) {
			// Minutes of the site time zone from UTC now (for the time of day in the browser).
			$gate['tzo'] = runline_tz_offset();
		}
		if ( in_array( 'cart_total', $types, true ) ) {
			$gate['cartUrl'] = esc_url_raw( rest_url( 'wc/store/v1/cart' ) );
		}
		if ( in_array( 'country', $types, true ) ) {
			$gate['countryUrl'] = esc_url_raw( rest_url( 'runline/v1/country' ) );
		}
	}
	if ( 'manual' !== $place && runline_options()['one_per_place'] ) {
		$gate['group'] = $place;
	}
	return $gate;
}

/**
 * Bars placed automatically at the top or the bottom on this page: list of [ id, settings, gate ].
 *
 * @param string $position "top" or "bottom".
 */
function runline_bars_at( $position ) {
	if ( is_admin() || is_feed() || is_embed() || ( 'product' === $position && ! is_singular( 'product' ) ) ) {
		return array();
	}
	$bars = array();
	foreach ( runline_active_bars() as $id => $settings ) {
		if ( $position !== $settings['position'] ) {
			continue;
		}
		$gate = runline_bar_gate( $id, $settings, $position );
		if ( false !== $gate ) {
			$bars[] = array( $id, $settings, $gate );
		}
	}
	return $bars;
}

// Registered early where the handles are asked for by name: the admin (block editor) and Elementor (widget
// dependencies). Other pages register them only when a bar is printed.
add_action(
	'init',
	function () {
		if ( is_admin() || did_action( 'elementor/loaded' ) ) {
			runline_register_assets();
		}
	}
);

function runline_register_assets() {
	if ( wp_script_is( 'runline', 'registered' ) ) {
		return;
	}
	$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
	if ( ! file_exists( RUNLINE_DIR . 'assets/js/runline' . $suffix . '.js' ) ) {
		$suffix = '';
	}
	wp_register_style( 'runline', RUNLINE_URL . 'assets/css/runline' . $suffix . '.css', array(), RUNLINE_VERSION );
	wp_register_script(
		'runline',
		RUNLINE_URL . 'assets/js/runline' . $suffix . '.js',
		array(),
		RUNLINE_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

/**
 * Whether the content of a post shows a bar that is switched on (with the block or the shortcode).
 *
 * @param WP_Post|null $post Post.
 */
function runline_content_has_bar( $post ) {
	if ( ! $post || ( ! has_shortcode( $post->post_content, 'runline' ) && ! has_block( 'runline/bar', $post ) ) ) {
		return false;
	}
	$active = array_keys( runline_active_bars() );
	if ( ! $active ) {
		return false;
	}
	$ids  = array();
	$walk = function ( $blocks ) use ( &$walk, &$ids ) {
		foreach ( $blocks as $block ) {
			if ( 'runline/bar' === $block['blockName'] ) {
				$ids[] = isset( $block['attrs']['barId'] ) ? (int) $block['attrs']['barId'] : 0;
			}
			$walk( $block['innerBlocks'] );
		}
	};
	$walk( parse_blocks( $post->post_content ) );
	if ( preg_match_all( '/' . get_shortcode_regex( array( 'runline' ) ) . '/', $post->post_content, $found, PREG_SET_ORDER ) ) {
		foreach ( $found as $shortcode ) {
			$atts  = shortcode_parse_atts( $shortcode[3] );
			$ids[] = is_array( $atts ) && isset( $atts['id'] ) ? absint( $atts['id'] ) : 0;
		}
	}
	// ID 0 = the first bar that is on.
	return in_array( 0, $ids, true ) || (bool) array_intersect( $ids, $active );
}

function runline_enqueue_assets() {
	if ( ! wp_script_is( 'runline', 'registered' ) ) {
		runline_register_assets();
	}
	wp_enqueue_style( 'runline' );
	wp_enqueue_script( 'runline' );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		runline_safely( 'runline_frontend_assets' );
	}
);

/**
 * The files of the bars (only on pages that show one) and the checker of visitor rules in <head>.
 */
function runline_frontend_assets() {
		$placed = array_merge( runline_bars_at( 'top' ), runline_bars_at( 'bottom' ), runline_bars_at( 'product' ) );
		$needed = (bool) $placed;
	if ( ! $needed && is_singular() ) {
		// A shortcode or block of a bar that is on: load the style in <head> so the bar does not jump.
		$needed = runline_content_has_bar( get_post() );
	}
	foreach ( $placed as $bar ) {
		runline_enqueue_font( $bar[1] );
	}
	if ( $needed ) {
		runline_enqueue_assets();
		// The checker of visitor rules goes into <head>, before any bar.
		add_action(
			'wp_head',
			function () {
				runline_safely(
					function () {
						wp_print_inline_script_tag( runline_gate_runtime() );
						do_action( 'runline_gate_printed' );
					}
				);
			},
			1
		);
	}
}

add_action(
	'wp_body_open',
	function () {
		runline_safely( 'runline_print_bars', '', 'top', false );
	},
	5
);

add_action(
	'wp_footer',
	function () {
		// Themes without wp_body_open: the top bars are printed here and moved to the top at once.
		if ( ! did_action( 'wp_body_open' ) ) {
			runline_safely( 'runline_print_bars', '', 'top', true );
		}
		runline_safely( 'runline_print_bars', '', 'bottom', false );
	},
	5
);

/**
 * Prints the bars of one position as a stack (several bars one under another). At the top, bars that keep
 * their place while scrolling share one sticky stack above the others.
 *
 * @param string $position "top" or "bottom".
 * @param bool   $move     Move the stack to the top of the page with a line of JavaScript.
 */
function runline_print_bars( $position, $move ) {
	$bars = runline_bars_at( $position );
	if ( ! $bars ) {
		return;
	}
	$stacks = array(
		'sticky' => '',
		'normal' => '',
	);
	foreach ( $bars as $bar ) {
		$stack             = 'top' === $position && $bar[1]['sticky'] ? 'sticky' : 'normal';
		$stacks[ $stack ] .= runline_render_bar( $bar[0], $bar[1], $position, $bar[2] );
	}
	$html = '';
	foreach ( $stacks as $stack => $content ) {
		if ( '' === $content ) {
			continue;
		}
		$id = 'runline-stack-' . $position . '-' . $stack;
		if ( 'bottom' === $position ) {
			// Spacers stay in the page; the bars go into the fixed stack.
			preg_match_all( '#<div id="[^"]+-spacer"[^>]*></div>#', $content, $spacers );
			$content = str_replace( $spacers[0], '', $content );
			$html   .= implode( '', $spacers[0] );
		}
		// A bar kept at the top always pushes a fixed header of the theme down, or the header would cover it.
		$push  = 'top' === $position && ( 'sticky' === $stack || runline_options()['push_header'] ) ? ' runline-stack--push' : '';
		$html .= '<div id="' . esc_attr( $id ) . '" class="runline-stack runline-stack--' . esc_attr( $position . ' runline-stack--' . $stack . $push ) . '">' . $content . '</div>';
		if ( $move ) {
			$html .= wp_get_inline_script_tag( '(function(){var s=document.getElementById(' . wp_json_encode( $id ) . ');if(s&&document.body)document.body.insertBefore(s,document.body.firstChild);})();' );
		}
	}
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in runline_render_bar().
}

/**
 * Bars of the place "Product pages, under Add to cart" (WooCommerce): printed once per page, after the form of the
 * classic product page or after the add to cart block of block themes.
 *
 * @param string $html Block HTML (empty for the classic hook, which prints).
 * @return string
 */
function runline_product_bars( $html = '' ) {
	static $done = false;
	if ( $done || ! is_singular( 'product' ) || ( in_the_loop() && get_queried_object_id() !== get_the_ID() ) ) {
		return $html;
	}
	$out = '';
	foreach ( runline_bars_at( 'product' ) as $bar ) {
		$out .= runline_render_bar( $bar[0], $bar[1], 'manual', $bar[2] );
	}
	$done = true;
	return '' === $out ? $html : $html . '<div class="runline-product-place">' . $out . '</div>';
}

add_action(
	'woocommerce_after_add_to_cart_form',
	function () {
		echo runline_safely( 'runline_product_bars', '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in runline_render_bar().
	}
);

add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( isset( $block['blockName'] ) && in_array( $block['blockName'], array( 'woocommerce/add-to-cart-form', 'woocommerce/add-to-cart-with-options' ), true ) ) {
			return runline_safely( 'runline_product_bars', $html, $html );
		}
		return $html;
	},
	10,
	2
);

add_shortcode(
	'runline',
	function ( $atts ) {
		return runline_safely( 'runline_shortcode', '', $atts );
	}
);

/**
 * [runline id="123"] — the bar in the content, sized by its container. Without an ID: the first switched-on bar.
 * Optional, for this place only: width="320" (largest width in px), align="left|center|right", radius="8",
 * height="32", size="13" (text size in px).
 *
 * @param array $atts Shortcode attributes.
 */
function runline_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'     => 0,
			'width'  => '',
			'align'  => '',
			'radius' => '',
			'height' => '',
			'size'   => '',
		),
		$atts,
		'runline'
	);
	$id   = absint( $atts['id'] );
	$bars = runline_active_bars();
	if ( ! $id ) {
		$id = (int) key( $bars );
	}
	if ( ! $id || ! isset( $bars[ $id ] ) ) {
		return '';
	}
	$settings = $bars[ $id ];
	$changes  = array();
	if ( '' !== $atts['width'] ) {
		$changes['width']     = 'boxed';
		$changes['max_width'] = absint( $atts['width'] );
	}
	foreach ( array(
		'align'  => 'align',
		'radius' => 'radius',
		'height' => 'height',
		'size'   => 'font_size',
	) as $att => $key ) {
		if ( '' !== $atts[ $att ] ) {
			$changes[ $key ] = sanitize_key( $atts[ $att ] );
		}
	}
	if ( isset( $changes['font_size'] ) ) {
		$changes['font_size_mobile'] = min( (int) $changes['font_size'], $settings['font_size_mobile'] );
	}
	if ( $changes ) {
		$settings = runline_sanitize_settings( array_merge( $settings, $changes ) );
	}
	$gate = runline_bar_gate( $id, $settings, 'manual' );
	if ( false === $gate ) {
		return '';
	}
	runline_enqueue_assets();
	return runline_render_bar( $id, $settings, 'manual', $gate );
}
