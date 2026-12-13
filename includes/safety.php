<?php
/**
 * The fuse: what Runline adds to the pages of the site runs through runline_safely(). If something goes wrong there
 * (a theme or another plugin in an unexpected state), the page opens without the bar instead of a WordPress
 * "critical error", and the admin sees the reason on the Runline screens.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Runs $callback; on any error returns $fallback and remembers the error for the admin.
 *
 * @param callable $callback What to run.
 * @param mixed    $fallback What to return when it fails.
 * @param mixed    ...$args  Arguments of $callback.
 * @return mixed
 */
function runline_safely( $callback, $fallback = '', ...$args ) {
	$level = ob_get_level();
	try {
		return call_user_func_array( $callback, $args );
	} catch ( Throwable $e ) {
		// Half-printed output of the failed part is dropped.
		while ( ob_get_level() > $level ) {
			ob_end_clean();
		}
		runline_note_error( $e );
		return $fallback;
	}
}

/**
 * Remembers the last error (shown on the Runline screens until the admin hides it).
 *
 * @param Throwable $e The error.
 */
function runline_note_error( $e ) {
	$file = str_replace( '\\', '/', $e->getFile() );
	$base = str_replace( '\\', '/', dirname( RUNLINE_DIR ) ) . '/';
	$file = 0 === strpos( $file, $base ) ? substr( $file, strlen( $base ) ) : basename( $file );
	$last = get_option( 'runline_last_error' );
	$note = array(
		'message' => substr( $e->getMessage(), 0, 300 ),
		'where'   => $file . ':' . $e->getLine(),
		'time'    => time(),
		'version' => RUNLINE_VERSION,
		'count'   => is_array( $last ) && isset( $last['where'], $last['count'] ) && $last['where'] === $file . ':' . $e->getLine() ? (int) $last['count'] + 1 : 1,
	);
	// Saved once an hour at most for the same error: a busy site does not write on every page view.
	if ( ! is_array( $last ) || $last['where'] !== $note['where'] || $last['time'] < time() - HOUR_IN_SECONDS ) {
		update_option( 'runline_last_error', $note, false );
	}
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( 'Runline: ' . $e->getMessage() . ' in ' . $note['where'] ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- only with WP_DEBUG.
	}
}

/**
 * The note about the last error, for the Runline screens (empty when there is none).
 */
function runline_error_note_html() {
	$last = get_option( 'runline_last_error' );
	if ( ! is_array( $last ) || empty( $last['where'] ) || ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	$hide = add_query_arg(
		array(
			'action'   => 'runline_error_seen',
			'_wpnonce' => wp_create_nonce( 'runline_error_seen' ),
		),
		admin_url( 'admin-post.php' )
	);
	return '<div class="notice notice-warning runline-error-note"><p><strong>'
		. esc_html__( 'Runline skipped a bar on your site because of an error, so the page opened without it.', 'runline' ) . '</strong> '
		. esc_html(
			sprintf(
				/* translators: 1: date and time, 2: error message, 3: file and line. */
				__( 'Last time: %1$s — "%2$s" (%3$s).', 'runline' ),
				wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $last['time'] ),
				$last['message'],
				$last['where']
			)
		) . ' '
		. esc_html__( 'If it happens again, please write to us on the support forum with this text.', 'runline' )
		. '</p><p><a href="https://wordpress.org/support/plugin/runline/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support forum', 'runline' ) . '</a> · '
		. '<a href="' . esc_url( $hide ) . '">' . esc_html__( 'Hide this note', 'runline' ) . '</a></p></div>';
}

add_action(
	'admin_post_runline_error_seen',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'runline_error_seen' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'runline' ) );
		}
		delete_option( 'runline_last_error' );
		wp_safe_redirect( admin_url( 'admin.php?page=runline' ) );
		exit;
	}
);
