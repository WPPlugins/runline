/**
 * "Earlier versions" in the editor: the last 10 saved versions of the bar (kept by the server before each save).
 * "Use this version" puts it into the editor; it is kept only after Save. On / off stays as it is now.
 */
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button, Modal, Spinner, Notice } from '@wordpress/components';
import { api, errorText, fromServer } from './api';
import { plainText } from './render';

export default function HistoryButton( { id, onRestore } ) {
	const [ open, setOpen ] = useState( false );
	const [ versions, setVersions ] = useState( null );
	const [ error, setError ] = useState( '' );

	const show = () => {
		setOpen( true );
		setVersions( null );
		setError( '' );
		api.history( id )
			.then( setVersions )
			.catch( ( e ) => setError( errorText( e ) ) );
	};

	return (
		<>
			<Button variant="tertiary" icon="backup" onClick={ show }>
				{ __( 'Earlier versions', 'runline' ) }
			</Button>
			{ open && (
				<Modal
					title={ __( 'Earlier versions', 'runline' ) }
					onRequestClose={ () => setOpen( false ) }
					className="runline-history"
				>
					<p className="runline-help">
						{ __(
							'Runline keeps the last 10 saved versions of this bar. A version goes into the editor; it is kept only when you save.',
							'runline'
						) }
					</p>
					{ error && (
						<Notice status="error" isDismissible={ false }>
							{ error }
						</Notice>
					) }
					{ ! versions && ! error && <Spinner /> }
					{ versions && ! versions.length && (
						<p>
							{ __(
								'No earlier versions yet: they appear after you save changes.',
								'runline'
							) }
						</p>
					) }
					{ versions && versions.length > 0 && (
						<ul className="runline-history__list">
							{ versions.map( ( version ) => (
								<li key={ version.time }>
									<span>
										<strong>{ version.when }</strong>
										{ version.user
											? ' · ' + version.user
											: '' }
										<span className="runline-muted">
											{ version.title }
											{ ' — ' }
											{ plainText(
												(
													version.settings
														.items[ 0 ] || {}
												).text || ''
											) }
										</span>
									</span>
									<Button
										variant="secondary"
										size="small"
										onClick={ () => {
											onRestore(
												version.title,
												fromServer( version.settings )
											);
											setOpen( false );
										} }
									>
										{ __( 'Use this version', 'runline' ) }
									</Button>
								</li>
							) ) }
						</ul>
					) }
				</Modal>
			) }
		</>
	);
}
