/**
 * "A bar for your deliveries in 3 questions" (gallery group "Delivery dates (Dayslot)"): what the shop offers, until
 * what time it takes orders, which colour. Builds the settings of a new bar and opens it in the editor.
 * With Dayslot the bar shows the real dates ({delivery_date}, {pickup_date}) and its timer; without it the bar uses
 * the timer "every day until a time" of Runline and texts without dates, and a line says what Dayslot would add.
 */
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import {
	Button,
	RadioControl,
	TextControl,
	CheckboxControl,
} from '@wordpress/components';
import { config } from './api';
import { DayslotNote } from './dayslot-link';

const COLOURS = [
	[ '#14532d', __( 'Green', 'runline' ) ],
	[ '#1e3a8a', __( 'Blue', 'runline' ) ],
	[ '#9f1239', __( 'Raspberry', 'runline' ) ],
	[ '#111827', __( 'Black', 'runline' ) ],
];

/** Settings (server shape) of the bar the answers describe. */
export function wizardSettings(
	{ offer, timer: wanted, until, colour },
	dayslot
) {
	// The timer speaks of deliveries: none for a shop with pickup only.
	const timer = wanted && 'pickup' !== offer;
	const base = config.defaults;
	const blank = base.items[ 0 ] || {};
	const item = ( icon, text ) => ( {
		...blank,
		icon,
		text,
		url: '',
		image: '',
		author: '',
	} );
	const items = [];
	if ( 'pickup' !== offer ) {
		items.push(
			dayslot
				? item(
						'🚚',
						__( 'Next delivery: {delivery_date}', 'runline' )
					)
				: item(
						'🚚',
						__( 'We deliver on the day you choose', 'runline' )
					)
		);
	}
	if ( 'delivery' !== offer ) {
		items.push(
			dayslot
				? item(
						'🛍️',
						__(
							'Pick up your order in our shop: {pickup_date}',
							'runline'
						)
					)
				: item(
						'🛍️',
						'pickup' === offer
							? __( 'Pickup in our shop', 'runline' )
							: __(
									'You can also pick up your order in our shop',
									'runline'
								)
					)
		);
	}
	if ( timer ) {
		items.unshift(
			dayslot
				? item(
						'⏰',
						__(
							'Order in {countdown} — delivery {delivery_date}',
							'runline'
						)
					)
				: item(
						'⏰',
						__(
							'Order in {countdown} for delivery tomorrow',
							'runline'
						)
					)
		);
	}
	if ( dayslot ) {
		items.push(
			item( '📅', __( 'Choose the day and time at checkout', 'runline' ) )
		);
	}
	return {
		...base,
		mode: 'slideleft',
		interval: 5,
		arrows: true,
		timer_line: true,
		bg: colour,
		color: '#ffffff',
		font: 'g:Inter',
		font_weight: '600',
		items,
		countdown: {
			...base.countdown,
			on: !! timer,
			source: dayslot ? 'dayslot' : 'daily',
			daily: until,
			place: 'text',
			after: 'hide',
			bg: '#facc15',
			color: '#111827',
		},
	};
}

export default function DeliveryWizard( { onPick } ) {
	const [ open, setOpen ] = useState( false );
	const [ offer, setOffer ] = useState( 'delivery' );
	const [ timer, setTimer ] = useState( true );
	const [ until, setUntil ] = useState( '14:00' );
	const [ colour, setColour ] = useState( COLOURS[ 0 ][ 0 ] );
	const dayslot = !! config.dayslotOn;

	if ( ! open ) {
		return (
			<div className="runline-wizard runline-wizard--closed">
				<strong>
					{ __(
						'A bar for your deliveries in 3 questions',
						'runline'
					) }
				</strong>
				<Button variant="secondary" onClick={ () => setOpen( true ) }>
					{ __( 'Start', 'runline' ) }
				</Button>
			</div>
		);
	}

	const make = () => {
		const id = 'delivery-wizard';
		const design = {
			id,
			name: __( 'Deliveries', 'runline' ),
			category: 'delivery',
			settings: wizardSettings(
				{ offer, timer, until, colour },
				dayslot
			),
		};
		config.designs = [
			...( config.designs || [] ).filter( ( d ) => d.id !== id ),
			design,
		];
		onPick( design );
	};

	return (
		<div className="runline-wizard">
			<h2>
				{ __( 'A bar for your deliveries in 3 questions', 'runline' ) }
			</h2>
			<RadioControl
				label={ __( '1. What do you offer?', 'runline' ) }
				selected={ offer }
				options={ [
					{ label: __( 'Delivery', 'runline' ), value: 'delivery' },
					{
						label: __( 'Pickup in our shop', 'runline' ),
						value: 'pickup',
					},
					{
						label: __( 'Delivery and pickup', 'runline' ),
						value: 'both',
					},
				] }
				onChange={ setOffer }
			/>
			{ 'pickup' !== offer && (
				<div className="runline-wizard__q">
					<CheckboxControl
						label={ __(
							'2. Show a timer: until what time do you take orders for the next delivery?',
							'runline'
						) }
						checked={ timer }
						onChange={ setTimer }
						__nextHasNoMarginBottom
					/>
					{ timer && ! dayslot && (
						<TextControl
							type="time"
							label={ __( 'Orders until', 'runline' ) }
							value={ until }
							onChange={ ( v ) => setUntil( v || '14:00' ) }
							__nextHasNoMarginBottom
						/>
					) }
					{ timer && dayslot && (
						<p className="runline-help">
							{ __(
								'The timer counts down to the time set in Dayslot.',
								'runline'
							) }
						</p>
					) }
				</div>
			) }
			<fieldset className="runline-wizard__q">
				<legend>{ __( '3. Colour', 'runline' ) }</legend>
				<div className="runline-wizard__colours">
					{ COLOURS.map( ( [ value, label ] ) => (
						<button
							type="button"
							key={ value }
							className={
								'runline-wizard__colour' +
								( colour === value ? ' is-active' : '' )
							}
							style={ { background: value } }
							aria-pressed={ colour === value }
							aria-label={ label }
							title={ label }
							onClick={ () => setColour( value ) }
						/>
					) ) }
				</div>
			</fieldset>
			<Button variant="primary" onClick={ make }>
				{ __( 'Make my bar', 'runline' ) }
			</Button>
			{ ! dayslot && (
				<DayslotNote hint="dayslot_wizard">
					{ __(
						'Without Dayslot the bar says "the day you choose" and the timer runs every day until your time. With Dayslot, our free plugin, customers pick the day and time at checkout and the bar shows the real dates by itself.',
						'runline'
					) }
				</DayslotNote>
			) }
		</div>
	);
}
