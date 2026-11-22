/**
 * Translated labels of the bar buttons for renderBar() (render.js has no imports: the parity test loads it in Node).
 */
import { __ } from '@wordpress/i18n';

export function barLabels() {
	return {
		prev: __( 'Previous message', 'runline' ),
		next: __( 'Next message', 'runline' ),
		pause: __( 'Pause', 'runline' ),
	};
}
