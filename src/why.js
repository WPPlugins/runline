/**
 * "Why don't I see it?" in the editor: what can keep the saved bar off the site (REST /bars/<id>/why), plus what
 * only this browser knows: the bar was closed here, or the e-mail form was used here.
 */
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button, Modal, Spinner, Notice } from '@wordpress/components';
import { api, errorText } from './api';

/**
 * Keys of this browser that hide a bar (closed with the cross, or subscribed).
 *
 * @param {number} id Bar ID.
 */
function storedKeys( id ) {
	const keys = [];
	try {
		for ( let i = 0; i < window.localStorage.length; i++ ) {
			const key = window.localStorage.key( i );
			if (
				0 === key.indexOf( 'runline-closed-' + id + '-' ) ||
				key === 'runline-subscribed-' + id
			) {
				keys.push( key );
			}
		}
	} catch {}
	return keys;
}

export default function WhyButton( { id, dirty } ) {
	const [ open, setOpen ] = useState( false );
	const [ reasons, setReasons ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ local, setLocal ] = useState( [] );

	const check = () => {
		setOpen( true );
		setReasons( null );
		setError( '' );
		setLocal( storedKeys( id ) );
		api.why( id )
			.then( setReasons )
			.catch( ( e ) => setError( errorText( e ) ) );
	};

	const forget = () => {
		local.forEach( ( key ) => {
			try {
				window.localStorage.removeItem( key );
			} catch {}
		} );
		setLocal( [] );
	};

	const stops = ( reasons || [] ).filter( ( r ) => 'stop' === r.level );
	const icon = { stop: '⛔', note: 'ℹ️', ok: '✅' };

	return (
		<>
			<Button variant="tertiary" icon="search" onClick={ check }>
				{ __( 'Why don’t I see it?', 'runline' ) }
			</Button>
			{ open && (
				<Modal
					title={ __( 'Why don’t I see my bar?', 'runline' ) }
					onRequestClose={ () => setOpen( false ) }
					className="runline-why"
				>
					{ dirty && (
						<Notice status="warning" isDismissible={ false }>
							{ __(
								'You have changes that are not saved: this checks the bar as it is saved.',
								'runline'
							) }
						</Notice>
					) }
					{ error && (
						<Notice status="error" isDismissible={ false }>
							{ error }
						</Notice>
					) }
					{ ! reasons && ! error && <Spinner /> }
					{ reasons && (
						<ul className="runline-why__list">
							{ local.length > 0 && (
								<li className="is-stop">
									<span aria-hidden="true">
										{ icon.stop }
									</span>{ ' ' }
									{ __(
										'You closed this bar (or subscribed with it) in this browser, so this browser does not show it any more. Visitors still see it.',
										'runline'
									) }{ ' ' }
									<Button variant="link" onClick={ forget }>
										{ __(
											'Show it again in this browser',
											'runline'
										) }
									</Button>
								</li>
							) }
							{ ! stops.length && ! local.length && (
								<li className="is-ok">
									<span aria-hidden="true">{ icon.ok }</span>{ ' ' }
									{ __(
										'Runline found nothing that stops this bar. Check the notes below.',
										'runline'
									) }
								</li>
							) }
							{ reasons.map( ( reason, i ) => (
								<li
									key={ i }
									className={ 'is-' + reason.level }
								>
									<span aria-hidden="true">
										{ icon[ reason.level ] }
									</span>{ ' ' }
									{ reason.link ? (
										<a
											href={ reason.link }
											target="_blank"
											rel="noopener noreferrer"
										>
											{ reason.text }
										</a>
									) : (
										reason.text
									) }
								</li>
							) ) }
						</ul>
					) }
				</Modal>
			) }
		</>
	);
}
