<?php
/**
 * "Why don't I see my bar?" in the editor: the reasons Runline can find for a saved bar, in plain words.
 * REST GET runline/v1/bars/<id>/why. The browser adds what only it knows (closed or subscribed in this browser).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reasons for one saved bar: list of { level: stop|note|ok, text, link? }. "stop" = the bar cannot show because of it.
 *
 * @param int $id Bar ID.
 * @return array
 */
function runline_why( $id ) {
	$settings = runline_get_settings( $id );
	$out      = array();
	$add      = function ( $level, $text, $link = '' ) use ( &$out ) {
		$out[] = array_filter(
			array(
				'level' => $level,
				'text'  => $text,
				'link'  => $link,
			)
		);
	};

	if ( '1' !== get_post_meta( $id, RUNLINE_ACTIVE_META, true ) || 'publish' !== get_post_status( $id ) ) {
		$add( 'stop', __( 'The bar is switched off. Switch "On the site" on and save.', 'runline' ) );
	}

	// Messages.
	if ( 'manual' === $settings['source']['type'] ) {
		$all   = runline_items( $settings );
		$today = runline_items_today( $all );
		if ( ! $all ) {
			$add( 'stop', __( 'The bar has no messages. Write at least one on the Content tab.', 'runline' ) );
		} elseif ( ! $today ) {
			$add( 'stop', __( 'None of the messages shows today: each has dates ("Show from… until…") that do not include today.', 'runline' ) );
		} elseif ( ! runline_dayslot_drop_items( $today, runline_dayslot_vars() ) ) {
			$add( 'stop', __( 'Every message uses a delivery date of Dayslot, and there is none now (Dayslot is off or no free day is set), so the messages are not shown.', 'runline' ) );
		} elseif ( count( $today ) < count( $all ) ) {
			$add( 'note', __( 'Some messages have dates and do not show today; the others do.', 'runline' ) );
		}
	} elseif ( ! runline_items( $settings ) && empty( $settings['source']['mix'] ) ) {
		$add( 'stop', __( 'The messages come from your posts, products or a feed, and there is nothing to show from there now.', 'runline' ) );
	}

	// Schedule.
	$schedule = $settings['schedule'];
	if ( ! empty( $schedule['on'] ) ) {
		$sched = runline_rules_schedule_for_browser( $schedule );
		$now   = time() * 1000;
		if ( false === $sched ) {
			$add( 'stop', __( 'The schedule has ended (Display tab → Schedule).', 'runline' ) );
		} elseif ( $sched['start'] && $sched['start'] > $now ) {
			/* translators: %s: date and time. */
			$add( 'stop', sprintf( __( 'The schedule starts on %s (Display tab → Schedule).', 'runline' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) ( $sched['start'] / 1000 ) ) ) );
		} else {
			$local   = new DateTime( 'now', wp_timezone() );
			$day     = (int) $local->format( 'N' );
			$minutes = (int) $local->format( 'G' ) * 60 + (int) $local->format( 'i' );
			if ( $sched['days'] && ! in_array( $day, array_map( 'intval', $sched['days'] ), true ) ) {
				$add( 'stop', __( 'The schedule does not include today (Display tab → Schedule → days of the week).', 'runline' ) );
			} elseif ( ( $sched['from'] >= 0 && $minutes < $sched['from'] ) || ( $sched['to'] >= 0 && $minutes >= $sched['to'] ) ) {
				/* translators: 1: from time, 2: until time. */
				$add( 'stop', sprintf( __( 'The bar shows only between %1$s and %2$s (Display tab → Schedule).', 'runline' ), '' !== $schedule['from'] ? $schedule['from'] : '00:00', '' !== $schedule['to'] ? $schedule['to'] : '24:00' ) );
			} else {
				$add( 'ok', __( 'The schedule allows the bar now.', 'runline' ) );
			}
		}
	}

	// Countdown.
	if ( ! empty( $settings['countdown']['on'] ) ) {
		$end    = runline_countdown_end( $settings );
		$source = $settings['countdown']['source'];
		if ( 'dayslot' === $source && ! $end ) {
			$add( 'stop', __( 'The timer counts down to the next delivery of Dayslot, and there is none now (Dayslot is off or has no free day), so the bar is not shown.', 'runline' ) );
		} elseif ( 'current_product' === $source ) {
			$add( 'note', __( 'The timer shows the end of the sale of the product page it is on: on other pages, and on products without a sale end, there is no timer.', 'runline' ) );
		} elseif ( in_array( $source, array( 'date', 'product' ), true ) && $end && $end <= time() && 'hide' === $settings['countdown']['after'] ) {
			$add( 'stop', __( 'The countdown has ended, and the bar is set to hide when the time is over (Offers tab → Countdown).', 'runline' ) );
		} elseif ( in_array( $source, array( 'date', 'product' ), true ) && ! $end ) {
			$add( 'note', __( 'The countdown has no end date, so it is not shown.', 'runline' ) );
		}
	}

	// Devices.
	$devices = array_filter( (array) $settings['devices'] );
	if ( ! $devices ) {
		$add( 'stop', __( 'The bar is switched off for computers, tablets and phones (Display tab → Devices).', 'runline' ) );
	} elseif ( count( $devices ) < 3 ) {
		$names = array(
			'desktop' => __( 'computers', 'runline' ),
			'tablet'  => __( 'tablets', 'runline' ),
			'mobile'  => __( 'phones', 'runline' ),
		);
		/* translators: %s: list of devices, e.g. "computers, phones". */
		$add( 'note', sprintf( __( 'The bar shows only on %s.', 'runline' ), implode( ', ', array_intersect_key( $names, $devices ) ) ) );
	}

	// Display rules.
	$types = runline_rules_types();
	$label = function ( $rule ) use ( $types ) {
		return isset( $types[ $rule['type'] ] ) ? $types[ $rule['type'] ]['label'] : $rule['type'];
	};
	if ( $settings['rules']['show'] ) {
		/* translators: %s: list of conditions. */
		$add( 'note', sprintf( __( 'The bar shows only where one of these is true: %s.', 'runline' ), implode( '; ', array_map( $label, $settings['rules']['show'] ) ) ) );
	}
	if ( $settings['rules']['hide'] ) {
		/* translators: %s: list of conditions. */
		$add( 'note', sprintf( __( 'The bar is hidden where one of these is true: %s.', 'runline' ), implode( '; ', array_map( $label, $settings['rules']['hide'] ) ) ) );
	}
	$who = array_intersect( array( 'logged_in', 'guest', 'role' ), wp_list_pluck( array_merge( $settings['rules']['show'], $settings['rules']['hide'] ), 'type' ) );
	if ( $who ) {
		$add( 'note', __( 'Some rules depend on who is logged in: check the site also in a private window, as a guest.', 'runline' ) );
	}

	// Place.
	if ( 'manual' === $settings['position'] ) {
		$places = runline_why_places( $id );
		if ( ! $places ) {
			$add( 'stop', __( 'The bar is set to show only where you put it with the Runline block, the Elementor widget or the shortcode — and Runline found it on no page yet. Copy the shortcode from the list of bars into a page, or add the block.', 'runline' ) );
		} else {
			foreach ( array_slice( $places, 0, 3 ) as $place ) {
				/* translators: %s: page title. */
				$add( 'ok', sprintf( __( 'Placed on: %s', 'runline' ), $place['title'] ), $place['url'] );
			}
		}
	} elseif ( 'product' === $settings['position'] ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			$add( 'stop', __( 'The bar is set to show on product pages, and WooCommerce is not active.', 'runline' ) );
		} else {
			$add( 'note', __( 'The bar shows only on product pages, under the "Add to cart" button. If your theme has no such button (for example a product that cannot be bought), the bar is not shown there.', 'runline' ) );
		}
	} elseif ( runline_options()['one_per_place'] ) {
		// One bar per place: a bar with a higher priority wins.
		foreach ( runline_active_bars( true ) as $other => $other_settings ) {
			if ( $other !== $id && $other_settings['position'] === $settings['position'] && (int) $other_settings['priority'] > (int) $settings['priority'] ) {
				/* translators: %s: name of the other bar. */
				$add( 'note', sprintf( __( '"Only one bar per place" is on in the Runline settings, and "%s" has a higher priority: where both may show, only that one is shown.', 'runline' ), get_the_title( $other ) ) );
				break;
			}
		}
	}

	// Coming in later.
	if ( ! empty( $settings['appear']['delay'] ) || ! empty( $settings['appear']['scroll'] ) ) {
		$add( 'note', __( 'The bar comes in after some seconds or after scrolling (Display tab → When it comes in): wait or scroll down.', 'runline' ) );
	}
	if ( ! empty( $settings['signup']['on'] ) && ! empty( $settings['signup']['hide_after'] ) ) {
		$add( 'note', __( 'After subscribing, the bar hides itself for that visitor.', 'runline' ) );
	}

	$add( 'note', __( 'Still not there? A page cache (of a plugin or your hosting) may show the page as it was before: clear the cache, or open the site in a private window.', 'runline' ) );
	return $out;
}

/**
 * Pages, posts and widgets that show the bar with the block, the shortcode or the Elementor widget: list of
 * { title, url } (at most 10 are looked for).
 *
 * @param int $id Bar ID.
 * @return array
 */
function runline_why_places( $id ) {
	global $wpdb;
	$first = (int) key( runline_active_bars( true ) );
	$any   = $first === (int) $id; // [runline] and blocks without an ID show the first bar that is on.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a one-off check started by the admin.
	$rows  = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ID, post_content FROM %i WHERE post_status = 'publish' AND post_type NOT IN ('revision', %s) AND (post_content LIKE %s OR post_content LIKE %s) LIMIT 50",
			$wpdb->posts,
			RUNLINE_POST_TYPE,
			'%[runline%',
			'%wp:runline/bar%'
		)
	);
	$found = array();
	foreach ( $rows as $row ) {
		$content = $row->post_content;
		$ids     = array();
		if ( preg_match_all( '/\[runline(?:\s[^\]]*)?\]/', $content, $codes ) ) {
			foreach ( $codes[0] as $code ) {
				$ids[] = preg_match( '/\bid\s*=\s*["\']?(\d+)/', $code, $m ) ? (int) $m[1] : 0;
			}
		}
		if ( preg_match_all( '/<!-- wp:runline\/bar(\s+\{[^}]*\})?\s*\/?-->/', $content, $blocks ) ) {
			foreach ( $blocks[1] as $attrs ) {
				$ids[] = preg_match( '/"barId"\s*:\s*(\d+)/', $attrs, $m ) ? (int) $m[1] : 0;
			}
		}
		if ( in_array( (int) $id, $ids, true ) || ( $any && in_array( 0, $ids, true ) ) ) {
			$found[] = (int) $row->ID;
		}
	}
	// Elementor widgets.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a one-off check started by the admin.
	$elementor = $wpdb->get_col(
		$wpdb->prepare(
			'SELECT post_id FROM %i WHERE meta_key = %s AND meta_value LIKE %s LIMIT 50',
			$wpdb->postmeta,
			'_elementor_data',
			'%"widgetType":"runline"%'
		)
	);
	foreach ( $elementor as $post_id ) {
		$data = (string) get_post_meta( (int) $post_id, '_elementor_data', true );
		if ( 'publish' === get_post_status( (int) $post_id ) && ( preg_match( '/"bar_id"\s*:\s*"?' . (int) $id . '"?[,}]/', $data ) || ( $any && ! preg_match( '/"bar_id"\s*:\s*"?[1-9]/', $data ) ) ) ) {
			$found[] = (int) $post_id;
		}
	}
	$places = array();
	foreach ( array_slice( array_unique( $found ), 0, 10 ) as $post_id ) {
		$places[] = array(
			'title' => get_the_title( $post_id ) ? get_the_title( $post_id ) : __( '(no title)', 'runline' ),
			'url'   => (string) get_permalink( $post_id ),
		);
	}
	// Widgets (block and text widgets).
	foreach ( array( 'widget_block', 'widget_text' ) as $option ) {
		$widgets = wp_json_encode( get_option( $option, array() ) );
		if ( preg_match( '/runline(\/bar| id=\\\\"' . (int) $id . '\b| id=' . (int) $id . '\b|\])/', (string) $widgets ) ) {
			$places[] = array(
				'title' => __( 'A widget', 'runline' ),
				'url'   => '',
			);
			break;
		}
	}
	return $places;
}
