/**
 * Design gallery: live thumbnails of the ready designs, filtered by category.
 * mode "new"   — a page: pick a design (or start from scratch) for a new bar.
 * mode "apply" — inside a modal of the editor: take the look of a design.
 */
import { useEffect, useRef, useState, useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button, SearchControl } from '@wordpress/components';
import { renderBar, plainText } from './render';
import { config, fromServer } from './api';
import { loadGoogleFont } from './fonts';
import { barLabels } from './bar-labels';
import { DayslotNote } from './dayslot-link';
import DeliveryWizard from './delivery-wizard';

export function designById( id ) {
	return ( config.designs || [] ).find( ( design ) => design.id === id );
}

export default function Gallery( { mode, onPick } ) {
	// ?cat=<group> opens the gallery on that group (link of the Help page).
	const [ category, setCategory ] = useState( () => {
		const cat = new URLSearchParams( window.location.search ).get( 'cat' );
		return cat && ( config.categories || {} )[ cat ] ? cat : 'all';
	} );
	const [ search, setSearch ] = useState( '' );
	const grid = useRef( null );
	const needle = search.trim().toLowerCase();
	// A search looks in every group: the name, the group and the messages of each design.
	const designs = useMemo(
		() =>
			( config.designs || [] ).filter( ( design ) =>
				needle
					? [
							design.name,
							( config.categories || {} )[ design.category ],
							...( design.settings.items || [] ).map( ( item ) =>
								plainText( item.text || '' )
							),
						]
							.join( '\n' )
							.toLowerCase()
							.includes( needle )
					: 'all' === category || design.category === category
			),
		[ category, needle ]
	);

	// Fonts of the designs (downloaded to the site once).
	useEffect( () => {
		( config.designs || [] ).forEach( ( design ) =>
			loadGoogleFont( design.settings.font )
		);
	}, [] );

	// Thumbnails are real bars: let runline.js set their speed.
	useEffect( () => {
		if ( ! grid.current ) {
			return;
		}
		// Thumbnails are pictures: nothing inside them can be clicked or focused.
		grid.current
			.querySelectorAll( '.runline-design__thumb' )
			.forEach( ( thumb ) => ( thumb.inert = true ) );
		if ( window.runlineInit ) {
			window.runlineInit( grid.current );
		}
	}, [ designs ] );

	const thumb = ( design ) =>
		renderBar( fromServer( design.settings ), {
			id: 'runline-design-' + design.id,
			fonts: config.fonts,
			maxItems: config.maxItems,
			announcements: design.name,
			close: __( 'Close', 'runline' ),
			labels: barLabels(),
			tzOffset: config.tzOffset,
			daysFormat: config.daysFormat,
			vars: config.vars,
			// Timers from Dayslot: its time when it is on, else an example (as in the editor).
			saleEnd:
				'dayslot' === ( design.settings.countdown || {} ).source
					? ( config.dayslotEnd ||
							Math.floor( Date.now() / 1000 ) +
								2 * 3600 +
								15 * 60 ) * 1000
					: 0,
		} );

	const categories = Object.entries( config.categories || {} );

	return (
		<div className={ 'runline-gallery runline-gallery--' + mode }>
			<SearchControl
				className="runline-gallery__search"
				label={ __( 'Search designs', 'runline' ) }
				placeholder={ __(
					'Search designs, e.g. Christmas, flowers, coupon',
					'runline'
				) }
				value={ search }
				onChange={ setSearch }
				__nextHasNoMarginBottom
			/>
			<div
				className="runline-gallery__filter"
				role="group"
				aria-label={ __( 'Category', 'runline' ) }
			>
				{ [ [ 'all', __( 'All', 'runline' ) ], ...categories ].map(
					( [ key, label ] ) => (
						<Button
							key={ key }
							className={
								! needle && category === key ? 'is-active' : ''
							}
							aria-pressed={ ! needle && category === key }
							onClick={ () => {
								setSearch( '' );
								setCategory( key );
							} }
						>
							{ label }
						</Button>
					)
				) }
			</div>
			{ needle && ! designs.length && (
				<p className="runline-gallery__none">
					{ __(
						'No design found. Try another word, or start from scratch.',
						'runline'
					) }
				</p>
			) }
			{ ! needle && 'delivery' === category && ! config.dayslotOn && (
				<DayslotNote
					hint="dayslot_gallery"
					className="runline-gallery__note"
				>
					{ __(
						'These bars show your real delivery and pickup dates, the places left and a timer until the next delivery. The dates come from Dayslot, our free plugin for WooCommerce: customers choose the day and time at checkout. Without Dayslot the messages with dates are not shown on the site.',
						'runline'
					) }
				</DayslotNote>
			) }
			{ ! needle && 'delivery' === category && 'new' === mode && (
				<DeliveryWizard onPick={ onPick } />
			) }
			<div className="runline-gallery__grid" ref={ grid }>
				{ 'new' === mode && ( 'all' === category || needle ) && (
					<div className="runline-design runline-design--blank">
						<div
							className="runline-design__thumb"
							aria-hidden="true"
						>
							<span className="dashicons dashicons-plus-alt2" />
						</div>
						<button
							type="button"
							className="runline-design__pick"
							onClick={ () => onPick( null ) }
						>
							{ __( 'Start from scratch', 'runline' ) }
						</button>
						<span className="runline-design__cat">
							{ __( 'Simple dark bar', 'runline' ) }
						</span>
					</div>
				) }
				{ designs.map( ( design ) => (
					<div className="runline-design" key={ design.id }>
						<div
							className="runline-design__thumb"
							aria-hidden="true"
							dangerouslySetInnerHTML={ {
								__html: thumb( design ),
							} }
						/>
						<button
							type="button"
							className="runline-design__pick"
							onClick={ () => onPick( design ) }
						>
							{ design.name }
						</button>
						<span className="runline-design__cat">
							{ ( config.categories || {} )[ design.category ] }
						</span>
					</div>
				) ) }
			</div>
		</div>
	);
}
