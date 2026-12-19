<?php
/**
 * Admin: the Help page, the "ready to go" notice after activation, the review request and the links in the
 * list of plugins. Notices show only to admins, can always be closed, and never on the editor of a bar.
 */

defined( 'ABSPATH' ) || exit;

define( 'RUNLINE_SUPPORT_URL', 'https://wordpress.org/support/plugin/runline/' );
define( 'RUNLINE_REVIEW_URL', 'https://wordpress.org/support/plugin/runline/reviews/#new-post' );
define( 'RUNLINE_SITE_URL', 'https://creonix.pl/' );
if ( ! defined( 'RUNLINE_DAYSLOT_URL' ) ) {
	define( 'RUNLINE_DAYSLOT_URL', 'https://wordpress.org/plugins/dayslot/' );
}

/**
 * Whether Dayslot (our plugin for WooCommerce delivery dates) is installed, switched on or not.
 */
function runline_dayslot_installed() {
	return defined( 'DAYSLOT_VERSION' ) || file_exists( WP_PLUGIN_DIR . '/dayslot/dayslot.php' );
}

/**
 * The notes about Dayslot on Runline screens an admin can close for good (user meta runline_hint_<name>).
 */
function runline_hints() {
	return array( 'dayslot', 'dayslot_gallery', 'dayslot_wizard', 'dayslot_vars', 'dayslot_list', 'dayslot_ready', 'dayslot_product', 'dayslot_xmas', 'dayslot_shop' );
}

/**
 * The ones the current admin has closed.
 */
function runline_hints_closed() {
	$closed = array();
	foreach ( runline_hints() as $hint ) {
		if ( get_user_meta( get_current_user_id(), 'runline_hint_' . $hint, true ) ) {
			$closed[] = $hint;
		}
	}
	return $closed;
}

/**
 * The one-line hint about Dayslot in the bar editor: only with WooCommerce, without Dayslot, until the admin closes it.
 */
function runline_dayslot_hint() {
	return class_exists( 'WooCommerce' ) && ! runline_dayslot_installed() && ! get_user_meta( get_current_user_id(), 'runline_hint_dayslot', true );
}

/**
 * How to get Dayslot from Runline screens: the WordPress window "Install plugin" (one click, no leaving the
 * dashboard), "Activate" when it is installed but off, or the page on WordPress.org for users who cannot install.
 *
 * @return array{url: string, modal: bool, label: string}
 */
function runline_dayslot_get() {
	if ( defined( 'DAYSLOT_VERSION' ) ) {
		return array(
			'url'   => RUNLINE_DAYSLOT_URL,
			'modal' => false,
			'label' => __( 'Dayslot on WordPress.org', 'runline' ),
		);
	}
	if ( runline_dayslot_installed() && current_user_can( 'activate_plugins' ) ) {
		return array(
			'url'   => add_query_arg( '_wpnonce', wp_create_nonce( 'activate-plugin_dayslot/dayslot.php' ), admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( 'dayslot/dayslot.php' ) ) ), // Not wp_nonce_url(): its "&amp;" would break the link in React.
			'modal' => false,
			'label' => __( 'Activate Dayslot', 'runline' ),
		);
	}
	if ( current_user_can( 'install_plugins' ) ) {
		return array(
			'url'   => self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=dayslot&TB_iframe=true&width=772&height=640' ),
			'modal' => true,
			'label' => __( 'Install Dayslot — free', 'runline' ),
		);
	}
	return array(
		'url'   => RUNLINE_DAYSLOT_URL,
		'modal' => false,
		'label' => __( 'Dayslot on WordPress.org', 'runline' ),
	);
}

/**
 * The link of runline_dayslot_get() as HTML (the Help page).
 *
 * @param string $classes Extra classes.
 */
function runline_dayslot_link_html( $classes = 'button' ) {
	$get = runline_dayslot_get();
	if ( $get['modal'] ) {
		add_thickbox();
		wp_enqueue_script( 'plugin-install' );
		return '<a class="' . esc_attr( $classes . ' thickbox open-plugin-details-modal' ) . '" href="' . esc_url( $get['url'] ) . '">' . esc_html( $get['label'] ) . '</a>';
	}
	$external = 0 === strpos( $get['url'], 'https://wordpress.org/' );
	return '<a class="' . esc_attr( $classes ) . '" href="' . esc_url( $get['url'] ) . '"' . ( $external ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $get['label'] ) . '</a>';
}

// The window "Install plugin" of WordPress on the Help page.
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( false !== strpos( (string) $hook, 'runline-help' ) && runline_dayslot_get()['modal'] ) {
			add_thickbox();
			wp_enqueue_script( 'plugin-install' );
		}
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page( RUNLINE_PAGE, __( 'Runline help', 'runline' ), __( 'Help', 'runline' ), 'manage_options', 'runline-help', 'runline_help_page' );
	},
	30
);

function runline_help_page() {
	$steps = array(
		__( 'Go to Runline → Add bar and pick one of the ready designs, or start from scratch.', 'runline' ),
		__( 'Write your messages. The preview shows the bar as it will look on your site.', 'runline' ),
		__( 'In the Display tab choose where the bar shows: top, bottom, or only where you put the block, the Elementor widget or the shortcode.', 'runline' ),
		__( 'Click Save. Switch bars on and off in the list.', 'runline' ),
	);
	$faq   = array(
		__( 'The bar does not show', 'runline' ) => __( 'Check that the bar is switched on in the list, that the display rules and the schedule fit the page, and that you did not close it yourself (closed bars stay hidden for the days set in the Appearance tab — try a private window). If you use page caching, clear the cache after changes.', 'runline' ),
		__( 'The bar is under the header of my theme', 'runline' ) => __( 'Switch on "Move a fixed (sticky) header of the theme below the top bars" in Runline → Settings, or put the bar into the header with the block or the Elementor widget.', 'runline' ),
		__( 'How do I put a bar into a page or a column?', 'runline' ) => __( 'Set Display → Where to "Only where I put the shortcode", then add the Runline bar block, the Runline bar Elementor widget, or the shortcode below. The bar takes the width of that place.', 'runline' ),
		__( 'How do I move my bars to another site?', 'runline' ) => __( 'Click Export in the list of bars and Import on the other site. Imported bars are switched off, so you can check them first.', 'runline' ),
	);
	?>
	<div class="wrap runline-help">
		<h1><?php esc_html_e( 'Runline help', 'runline' ); ?></h1>

		<h2><?php esc_html_e( 'Your first bar in two minutes', 'runline' ); ?></h2>
		<ol>
			<?php foreach ( $steps as $step ) : ?>
				<li><?php echo esc_html( $step ); ?></li>
			<?php endforeach; ?>
		</ol>
		<p><a class="button button-primary" href="<?php echo esc_url( runline_admin_url( 'new' ) ); ?>"><?php esc_html_e( 'Add bar', 'runline' ); ?></a></p>

		<h2><?php esc_html_e( 'Shortcode', 'runline' ); ?></h2>
		<p><?php esc_html_e( 'Use [runline id="123"] to put a bar into a page, a column, a sidebar widget or the Elementor Shortcode widget. The bar takes the width of the place you put it in. Without an ID it shows the first bar that is switched on. The ID is in the list of bars.', 'runline' ); ?></p>
		<p><?php esc_html_e( 'Options for one place only:', 'runline' ); ?></p>
		<ul class="ul-disc">
			<li><code>width="320"</code> — <?php esc_html_e( 'largest width in pixels', 'runline' ); ?></li>
			<li><code>align="left"</code> — <?php esc_html_e( 'left, center or right (with width)', 'runline' ); ?></li>
			<li><code>radius="8"</code> — <?php esc_html_e( 'rounded corners in pixels', 'runline' ); ?></li>
			<li><code>height="32"</code> — <?php esc_html_e( 'bar height in pixels', 'runline' ); ?></li>
			<li><code>size="13"</code> — <?php esc_html_e( 'text size in pixels', 'runline' ); ?></li>
		</ul>
		<p><code>[runline id="123" width="320" radius="8" size="13"]</code></p>

		<h2><?php esc_html_e( 'Variables in texts', 'runline' ); ?></h2>
		<ul class="ul-disc">
			<li><code>{date}</code> — <?php esc_html_e( 'today’s date', 'runline' ); ?></li>
			<li><code>{site_name}</code> — <?php esc_html_e( 'the name of your site', 'runline' ); ?></li>
			<li><code>{coupon}</code> — <?php esc_html_e( 'the coupon code of the bar (Offers tab)', 'runline' ); ?></li>
			<li><code>{countdown}</code> — <?php esc_html_e( 'the countdown timer of the bar (Offers tab)', 'runline' ); ?></li>
			<li><code>{free_shipping_left}</code> — <?php esc_html_e( 'how much is left to free shipping (WooCommerce)', 'runline' ); ?></li>
			<li><code>{cart_total}</code>, <code>{cart_count}</code> — <?php esc_html_e( 'the total and the number of products in the cart of the visitor (WooCommerce)', 'runline' ); ?></li>
			<li><code>{visitor_country}</code> — <?php esc_html_e( 'the country of the visitor (with Cloudflare or a hosting that tells the country)', 'runline' ); ?></li>
			<li><code>{open_now}</code> — <?php esc_html_e( '"Open now" or "Closed now" by the opening hours you set in the Content tab', 'runline' ); ?></li>
			<li><code>{delivery_date}</code> — <?php esc_html_e( 'the next delivery date: "today", "tomorrow" or the date (with Dayslot, our free plugin for WooCommerce delivery dates)', 'runline' ); ?></li>
			<li><code>{pickup_date}</code> — <?php esc_html_e( 'the next pickup date (with Dayslot)', 'runline' ); ?></li>
			<li><code>{places_left}</code> — <?php esc_html_e( 'delivery places left on the next delivery date, shown only when there are 5 or fewer (with Dayslot)', 'runline' ); ?></li>
		</ul>

		<?php if ( runline_design_delivery() ) : ?>
			<h2 id="delivery"><?php esc_html_e( 'Delivery dates in the bar (WooCommerce)', 'runline' ); ?></h2>
			<?php if ( ! runline_dayslot_on() ) : ?>
				<p><?php esc_html_e( '"Next delivery: tomorrow", "Order in 02:15:30 — delivery today", "3 places left for Saturday": the dates come from Dayslot, our free plugin for WooCommerce delivery dates, and change by themselves every day, also on cached pages.', 'runline' ); ?></p>
			<?php endif; ?>
			<ol>
				<?php if ( ! runline_dayslot_on() ) : ?>
					<li><?php esc_html_e( 'Install Dayslot: customers choose the day and time of delivery or pickup at checkout.', 'runline' ); ?> <?php echo runline_dayslot_link_html( '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in runline_dayslot_link_html(). ?></li>
					<li><?php esc_html_e( 'In its short setup wizard, set your delivery days, until what time you take orders and how many orders a day you can deliver.', 'runline' ); ?></li>
				<?php endif; ?>
				<li><?php esc_html_e( 'In Runline → Add bar open the group "Delivery dates (Dayslot)": pick a ready bar or answer 3 questions.', 'runline' ); ?></li>
				<li><?php esc_html_e( 'Or write your own message with {delivery_date}, {pickup_date} or {places_left} (button "Insert a variable").', 'runline' ); ?></li>
			</ol>
			<p><a class="button" href="<?php echo esc_url( add_query_arg( 'cat', 'delivery', runline_admin_url( 'new' ) ) ); ?>"><?php esc_html_e( 'Delivery designs', 'runline' ); ?></a></p>
		<?php endif; ?>

		<h2 id="works-with"><?php esc_html_e( 'Works with', 'runline' ); ?></h2>
		<ul class="ul-disc">
			<li><strong>WooCommerce</strong> — <?php esc_html_e( 'free shipping progress, products and recent sales as messages, a line on product pages, rules for the shop, cart and checkout', 'runline' ); ?></li>
			<li><strong><?php esc_html_e( 'Block editor', 'runline' ); ?></strong>, <strong>Elementor</strong> — <?php esc_html_e( 'the Runline block and the Runline widget put a bar into any page', 'runline' ); ?></li>
			<li><strong>WPML</strong>, <strong>Polylang</strong> — <?php esc_html_e( 'the texts of the bars are translated with your multilingual plugin', 'runline' ); ?></li>
			<li><strong>WP Rocket</strong>, <strong>LiteSpeed Cache</strong>, <strong>W3 Total Cache</strong> — <?php esc_html_e( 'rules about the visitor and the time are checked in the browser, so cached pages stay right', 'runline' ); ?></li>
			<li><strong>Google Analytics 4</strong>, <strong>Google Tag Manager</strong>, <strong>Meta Pixel</strong> — <?php esc_html_e( 'views, clicks, coupon copies and signups as events', 'runline' ); ?></li>
			<li><strong>Mailchimp</strong>, <strong>MailerLite</strong>, <strong>Brevo</strong>, <strong>Kit</strong>, <strong>Klaviyo</strong>, <strong>Omnisend</strong>, <strong>FluentCRM</strong>, <strong>MailPoet</strong> — <?php esc_html_e( 'addresses from the signup form', 'runline' ); ?></li>
			<li><strong>Dayslot</strong> — <?php esc_html_e( 'our free plugin for WooCommerce delivery dates: the next delivery or pickup date, places left and a timer until the next delivery right in the bar', 'runline' ); ?> <?php echo runline_dayslot_link_html( '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in runline_dayslot_link_html(). ?></li>
		</ul>

		<h2><?php esc_html_e( 'Questions', 'runline' ); ?></h2>
		<?php foreach ( $faq as $question => $answer ) : ?>
			<h3><?php echo esc_html( $question ); ?></h3>
			<p><?php echo esc_html( $answer ); ?></p>
		<?php endforeach; ?>

		<h2><?php esc_html_e( 'Need more help?', 'runline' ); ?></h2>
		<p><?php esc_html_e( 'Ask in the support forum: we answer every question. Runline is free, with no paid version — a short review helps other people find it.', 'runline' ); ?></p>
		<p>
			<a class="button" href="<?php echo esc_url( RUNLINE_SUPPORT_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Support forum', 'runline' ); ?></a>
			<a class="button" href="<?php echo esc_url( RUNLINE_REVIEW_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Leave a review', 'runline' ); ?></a>
			<a class="button" href="<?php echo esc_url( RUNLINE_SITE_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Runline by Creonix', 'runline' ); ?></a>
		</p>

		<h2><?php esc_html_e( 'More plugins by Creonix', 'runline' ); ?></h2>
		<div class="card runline-more">
			<h3>Dayslot</h3>
			<p><?php esc_html_e( 'Let customers choose the date and time of delivery or pickup — or of an event — right in the WooCommerce checkout.', 'runline' ); ?></p>
			<p><?php echo runline_dayslot_link_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in runline_dayslot_link_html(). ?></p>
		</div>
	</div>
	<?php
}

/* Settings → Privacy: a text for the privacy policy of the site. */
add_action(
	'admin_init',
	function () {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p class="privacy-policy-tutorial">' . esc_html__( 'Runline adds announcement bars to the site. Here is what it stores and shows; copy what fits your site.', 'runline' ) . '</p>'
			. '<p><strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'runline' ) . '</strong> '
			. esc_html__( 'When you subscribe with the form in an announcement bar, we keep your e-mail address, the date, the bar you used and, if the form asks for your consent, its text and the time you gave it. If the form is connected to an e-mail service (such as Mailchimp, MailerLite or Brevo), your address is also sent to that service.', 'runline' ) . '</p>'
			. '<p>' . esc_html__( 'We count how many times each announcement bar is shown and clicked, per day. These numbers contain no cookies, no IP addresses and nothing that identifies you. To count a view only once, your browser keeps a note for the length of your visit (session storage).', 'runline' ) . '</p>'
			. '<p>' . esc_html__( 'Against fake clicks and views, the site keeps for one day a scrambled code made from your IP address and browser name (not the address itself), with the times you saw or clicked a bar.', 'runline' ) . '</p>'
			. '<p>' . esc_html__( 'A bar can remember in your browser that you closed it, so it stays hidden.', 'runline' ) . '</p>'
			. '<p>' . esc_html__( 'If the "Recent orders" messages are on, the bar shows recent orders of our shop: the product, how long ago, and — as set by us — the first letter of the first name, the first name, or the city of the buyer.', 'runline' ) . '</p>';
		wp_add_privacy_policy_content( 'Runline', wp_kses_post( $text ) );
	}
);

/* Links in the list of plugins. */
add_filter(
	'plugin_row_meta',
	function ( $links, $file ) {
		if ( plugin_basename( RUNLINE_FILE ) === $file ) {
			$links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=runline-help' ) ) . '">' . esc_html__( 'Help', 'runline' ) . '</a>';
			$links[] = '<a href="' . esc_url( RUNLINE_SUPPORT_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Support', 'runline' ) . '</a>';
			$links[] = '<a href="' . esc_url( RUNLINE_REVIEW_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Rate Runline ★★★★★', 'runline' ) . '</a>';
		}
		return $links;
	},
	10,
	2
);

/**
 * When Runline was first used here (for the review request). Set on activation, or now for older installs.
 */
function runline_installed_at() {
	$time = (int) get_option( 'runline_installed' );
	if ( ! $time ) {
		$time = time();
		update_option( 'runline_installed', $time, false );
	}
	return $time;
}

add_action(
	'runline_install',
	function () {
		runline_installed_at();
		set_transient( 'runline_welcome', 1, DAY_IN_SECONDS );
	}
);

/**
 * Whether to tell the admin of a shop about Dayslot, our free plugin for delivery dates: only on the list of orders
 * and in the shipping settings of WooCommerce, only without Dayslot, a week after the start with Runline, until it is
 * closed and for two weeks at most. Not for admins who have already closed the card about it on the Runline screen.
 *
 * @param string $screen ID of the admin screen.
 */
function runline_dayslot_shop_notice( $screen ) {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only reads which screen this is.
	$orders   = 'edit-shop_order' === $screen || ( 'woocommerce_page_wc-orders' === $screen && ! isset( $_GET['action'] ) );
	$shipping = 'woocommerce_page_wc-settings' === $screen && isset( $_GET['tab'] ) && 'shipping' === $_GET['tab'];
	// phpcs:enable
	if ( ( ! $orders && ! $shipping ) || ! class_exists( 'WooCommerce' ) || ! current_user_can( 'manage_options' ) || ! current_user_can( 'install_plugins' ) || runline_dayslot_installed() ) {
		return false;
	}
	if ( array_intersect( array( 'dayslot_shop', 'dayslot_list' ), runline_hints_closed() ) || time() - runline_installed_at() < WEEK_IN_SECONDS ) {
		return false;
	}
	$since = (int) get_user_meta( get_current_user_id(), 'runline_dayslot_shop_since', true );
	return ! $since || time() - $since < 2 * WEEK_IN_SECONDS;
}

/**
 * Which notice an admin sees now: "welcome" (after activation, until a bar is made or the notice is closed),
 * "review" (two weeks after the start, with a bar switched on), "dayslot" (see runline_dayslot_shop_notice()) or "".
 *
 * @param string $screen ID of the admin screen.
 */
function runline_notice_now( $screen ) {
	if ( ! current_user_can( 'manage_options' ) || ( 'toplevel_page_' . RUNLINE_PAGE === $screen && isset( $_GET['bar'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads which screen this is.
		return '';
	}
	$user = get_current_user_id();
	if ( 'plugins' === $screen && get_transient( 'runline_welcome' ) && ! get_user_meta( $user, 'runline_welcome_done', true ) ) {
		$bars = get_posts(
			array(
				'post_type'      => RUNLINE_POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( ! $bars ) {
			return 'welcome';
		}
	}
	if ( runline_dayslot_shop_notice( $screen ) ) {
		return 'dayslot';
	}
	// Screens of Runline (the IDs of sub-pages start with the translated menu name, so only the slug is checked).
	if ( 'toplevel_page_' . RUNLINE_PAGE !== $screen && ! preg_match( '/_page_runline-(settings|help|subscribers)$/', $screen ) ) {
		return '';
	}
	$later = (int) get_user_meta( $user, 'runline_review_later', true );
	if ( get_user_meta( $user, 'runline_review_done', true ) || $later > time() || time() - runline_installed_at() < 14 * DAY_IN_SECONDS ) {
		return '';
	}
	$on = get_posts(
		array(
			'post_type'      => RUNLINE_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => RUNLINE_ACTIVE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	return $on ? 'review' : '';
}

add_action(
	'admin_notices',
	function () {
		$screen = get_current_screen();
		$notice = $screen ? runline_notice_now( $screen->id ) : '';
		if ( ! $notice ) {
			return;
		}
		$answer = function ( $choice ) {
			return wp_nonce_url(
				add_query_arg(
					array(
						'action' => 'runline_notice',
						'choice' => $choice,
					),
					admin_url( 'admin-post.php' )
				),
				'runline_notice'
			);
		};
		if ( 'welcome' === $notice ) {
			?>
			<div class="notice notice-success runline-notice">
				<p><strong><?php esc_html_e( 'Runline is ready.', 'runline' ); ?></strong> <?php esc_html_e( 'Pick one of 100+ designs and put your first bar on the site in two minutes.', 'runline' ); ?></p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( runline_admin_url( 'new' ) ); ?>"><?php esc_html_e( 'Create your first bar', 'runline' ); ?></a>
					<a class="button-link" href="<?php echo esc_url( $answer( 'welcome' ) ); ?>"><?php esc_html_e( 'Close', 'runline' ); ?></a>
				</p>
			</div>
			<?php
			return;
		}
		if ( 'dayslot' === $notice ) {
			if ( ! get_user_meta( get_current_user_id(), 'runline_dayslot_shop_since', true ) ) {
				update_user_meta( get_current_user_id(), 'runline_dayslot_shop_since', time() );
			}
			?>
			<div class="notice notice-info runline-notice runline-notice--dayslot">
				<p><strong><?php esc_html_e( 'Do you deliver orders?', 'runline' ); ?></strong> <?php esc_html_e( 'Let customers choose the delivery day and time at checkout with Dayslot, a free plugin from the makers of Runline.', 'runline' ); ?></p>
				<p>
					<?php echo runline_dayslot_link_html( 'button button-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in runline_dayslot_link_html(). ?>
					<a class="button-link" href="<?php echo esc_url( $answer( 'dayslot' ) ); ?>"><?php esc_html_e( 'Do not show again', 'runline' ); ?></a>
				</p>
			</div>
			<?php
			return;
		}
		?>
		<div class="notice notice-info runline-notice">
			<p><?php esc_html_e( 'You have been using Runline for a while — we hope it helps. Runline is free; a short review on WordPress.org helps other people find it and keeps it free.', 'runline' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( $answer( 'review' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Leave a review', 'runline' ); ?></a>
				<a class="button" href="<?php echo esc_url( $answer( 'later' ) ); ?>"><?php esc_html_e( 'Maybe later', 'runline' ); ?></a>
				<a class="button-link" href="<?php echo esc_url( $answer( 'done' ) ); ?>"><?php esc_html_e( 'I already did', 'runline' ); ?></a>
			</p>
		</div>
		<?php
	}
);

/* Answers to the notices: remembered per admin. */
add_action(
	'admin_post_runline_notice',
	function () {
		check_admin_referer( 'runline_notice' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot do this.', 'runline' ) );
		}
		$user   = get_current_user_id();
		$choice = isset( $_GET['choice'] ) ? sanitize_key( $_GET['choice'] ) : '';
		if ( 'welcome' === $choice ) {
			update_user_meta( $user, 'runline_welcome_done', 1 );
		} elseif ( 'dayslot' === $choice ) {
			update_user_meta( $user, 'runline_hint_dayslot_shop', 1 );
		} elseif ( 'later' === $choice ) {
			update_user_meta( $user, 'runline_review_later', time() + 30 * DAY_IN_SECONDS );
		} elseif ( 'done' === $choice || 'review' === $choice ) {
			update_user_meta( $user, 'runline_review_done', 1 );
		}
		if ( 'review' === $choice ) {
			wp_redirect( RUNLINE_REVIEW_URL ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- the review page on WordPress.org.
			exit;
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : runline_admin_url() );
		exit;
	}
);
