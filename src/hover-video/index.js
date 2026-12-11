/**
 * Panneau « Vidéo au survol » de la colonne Document.
 *
 * Une vidéo de la médiathèque, jouée au survol de la carte du contenu dans
 * les grilles UFO Bento, par-dessus l'image mise en avant. Méta
 * `_ufo_featured_video` (ID de la vidéo), enregistrée par
 * includes/class-ufo-tools-bento-hover-video.php pour les types que le bloc
 * peut afficher : le panneau n'apparaît que si le contenu a cette méta.
 */

import { __ } from '@wordpress/i18n';
import { registerPlugin } from '@wordpress/plugins';
import {
	PluginDocumentSettingPanel,
	store as editorStore,
} from '@wordpress/editor';
import { MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import { Button, Notice } from '@wordpress/components';
import { useSelect, useDispatch } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';

const META = '_ufo_featured_video';

function HoverVideoPanel() {
	const { meta, hasThumbnail } = useSelect( ( select ) => {
		const editor = select( editorStore );
		return {
			meta: editor.getEditedPostAttribute( 'meta' ),
			hasThumbnail: !! editor.getEditedPostAttribute( 'featured_media' ),
		};
	}, [] );

	const videoId = meta?.[ META ] || 0;

	const video = useSelect(
		( select ) =>
			videoId ? select( coreStore ).getMedia( videoId ) : null,
		[ videoId ]
	);

	const { editPost } = useDispatch( editorStore );

	// Type sans la méta (non affichable par le bloc) : pas de panneau.
	if ( ! meta || ! ( META in meta ) ) {
		return null;
	}

	const setVideo = ( id ) => editPost( { meta: { ...meta, [ META ]: id } } );

	return (
		<PluginDocumentSettingPanel
			name="ufo-bento-hover-video"
			title={ __( 'Vidéo au survol', 'ufo-tools-bento' ) }
		>
			{ videoId && video ? (
				<>
					<video
						src={ video.source_url }
						muted
						playsInline
						preload="metadata"
						style={ {
							width: '100%',
							height: 'auto',
							display: 'block',
						} }
					/>
					<p style={ { wordBreak: 'break-all' } }>
						{ video.title?.raw || video.source_url }
					</p>
				</>
			) : null }
			{ videoId && ! hasThumbnail ? (
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'Ajoutez une image mise en avant : sans elle, la carte n’affiche pas de vidéo.',
						'ufo-tools-bento'
					) }
				</Notice>
			) : null }
			<MediaUploadCheck>
				<div
					style={ { display: 'flex', gap: '8px', flexWrap: 'wrap' } }
				>
					<MediaUpload
						onSelect={ ( media ) => setVideo( media.id ) }
						allowedTypes={ [ 'video' ] }
						value={ videoId }
						render={ ( { open } ) => (
							<Button variant="secondary" onClick={ open }>
								{ videoId
									? __( 'Remplacer', 'ufo-tools-bento' )
									: __(
											'Choisir une vidéo',
											'ufo-tools-bento'
									  ) }
							</Button>
						) }
					/>
					{ videoId ? (
						<Button
							variant="tertiary"
							isDestructive
							onClick={ () => setVideo( 0 ) }
						>
							{ __( 'Retirer', 'ufo-tools-bento' ) }
						</Button>
					) : null }
				</div>
			</MediaUploadCheck>
			<p className="components-base-control__help">
				{ __(
					'Jouée au survol de la carte de ce contenu dans les grilles UFO Bento, par-dessus l’image mise en avant. MP4 (H.264) court et léger, sans le son.',
					'ufo-tools-bento'
				) }
			</p>
		</PluginDocumentSettingPanel>
	);
}

registerPlugin( 'ufo-bento-hover-video', { render: HoverVideoPanel } );
