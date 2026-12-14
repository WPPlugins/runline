/**
 * One card about delivery dates above the list of bars (WooCommerce shops only, Runline screen only, closable for
 * good): without Dayslot it shows what the bar can do with it and how to get it; once Dayslot is on and no bar uses
 * its dates yet, it leads to the delivery designs.
 */
import apiFetch from '@wordpress/api-fetch';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button } from '@wordpress/components';
import { config } from './api';
import { DayslotLink } from './dayslot-link';

const DAYSLOT_VARS = /\{(delivery_date|pickup_date|places_left)\}/;

/**
 * Whether a bar already shows something from Dayslot.
 *
 * @param {Object} settings Bar settings.
 */
function usesDayslot( settings ) {
	return (
		( settings.countdown &&
			settings.countdown.on &&
			'dayslot' === settings.countdown.source ) ||
		( settings.items || [] ).some( ( item ) =>
			DAYSLOT_VARS.test( item.text || '' )
		)
	);
}

export default function DayslotCard( { bars } ) {
	const closedHints = ( config.hintsClosed = config.hintsClosed || [] );
	let hint = '';
	if ( config.woo && ! config.dayslotOn ) {
		hint = 'dayslot_list';
	} else if (
		config.dayslotOn &&
		! ( bars || [] ).some( ( bar ) => usesDayslot( bar.settings ) )
	) {
		hint = 'dayslot_ready';
	}
	const [ closed, setClosed ] = useState( closedHints.includes( hint ) );
	if ( ! hint || closed || ! bars ) {
		return null;
	}
	const designs = config.adminUrl + '&bar=new&cat=delivery';
	const close = () => {
		closedHints.push( hint );
		setClosed( true );
		apiFetch( {
			path: '/runline/v1/hint',
			method: 'POST',
			data: { hint },
		} ).catch( () => {} );
	};
	const ready = 'dayslot_ready' === hint;

	return (
		<div className="runline-ds-card">
			<div className="runline-ds-card__text">
				<h2>
					{ ready
						? __(
								'Dayslot is on — show your next delivery date',
								'runline'
							)
						: __(
								'Show your delivery dates in the bar',
								'runline'
							) }
				</h2>
				<ul className="runline-ds-card__examples" aria-hidden="true">
					<li>🚚 { __( 'Next delivery: tomorrow', 'runline' ) }</li>
					<li>
						⏰{ ' ' }
						{ __(
							'Order in 02:15:30 — delivery today',
							'runline'
						) }
					</li>
					<li>
						🔥 { __( '3 places left for Saturday', 'runline' ) }
					</li>
				</ul>
				<p>
					{ ready
						? __(
								'Pick one of the ready delivery bars or answer 3 questions: the dates come from Dayslot and change by themselves every day.',
								'runline'
							)
						: __(
								'With Dayslot, our free plugin for WooCommerce delivery dates, customers choose the day and time at checkout, and the bar shows the dates by itself — also on cached pages.',
								'runline'
							) }
				</p>
				<p className="runline-ds-card__actions">
					{ ready ? (
						<Button variant="primary" href={ designs }>
							{ __( 'Make a delivery bar', 'runline' ) }
						</Button>
					) : (
						<>
							<DayslotLink className="button button-primary" />
							<Button variant="secondary" href={ designs }>
								{ __( 'See the delivery designs', 'runline' ) }
							</Button>
						</>
					) }
				</p>
			</div>
			<Button
				className="runline-ds-card__close"
				icon="no-alt"
				size="small"
				label={ __( 'Do not show again', 'runline' ) }
				onClick={ close }
			/>
		</div>
	);
}
