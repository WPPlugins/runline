/**
 * The link to Dayslot (our free plugin for WooCommerce delivery dates) on Runline screens: the WordPress window
 * "Install plugin" when the admin may install plugins, "Activate Dayslot" when it is installed but off, or its page
 * on WordPress.org (runline_dayslot_get() in PHP).
 */
import apiFetch from '@wordpress/api-fetch';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button } from '@wordpress/components';
import { config } from './api';

export function DayslotLink( { className = '' } ) {
	const get = config.dayslotGet || {
		url: config.dayslotUrl,
		modal: false,
		label: __( 'Dayslot on WordPress.org', 'runline' ),
	};
	if ( get.modal ) {
		// WordPress opens links with these classes in its "Install plugin" window (thickbox).
		return (
			<a
				className={ (
					className + ' thickbox open-plugin-details-modal'
				).trim() }
				href={ get.url }
			>
				{ get.label }
			</a>
		);
	}
	const external = 0 === get.url.indexOf( 'https://wordpress.org/' );
	return (
		<a
			className={ className || undefined }
			href={ get.url }
			{ ...( external
				? { target: '_blank', rel: 'noopener noreferrer' }
				: {} ) }
		>
			{ get.label }
		</a>
	);
}

/**
 * A note about Dayslot with a close button ("Do not show again", remembered for this admin).
 * hint: one of runline_hints() in PHP.
 */
export function DayslotNote( { hint, className = '', children } ) {
	const closedHints = ( config.hintsClosed = config.hintsClosed || [] );
	const [ closed, setClosed ] = useState( closedHints.includes( hint ) );
	if ( closed ) {
		return null;
	}
	return (
		<p className={ ( 'runline-hint ' + className ).trim() }>
			<span>
				{ children } <DayslotLink />
			</span>
			<Button
				icon="no-alt"
				size="small"
				label={ __( 'Do not show again', 'runline' ) }
				onClick={ () => {
					closedHints.push( hint );
					setClosed( true );
					apiFetch( {
						path: '/runline/v1/hint',
						method: 'POST',
						data: { hint },
					} ).catch( () => {} );
				} }
			/>
		</p>
	);
}
