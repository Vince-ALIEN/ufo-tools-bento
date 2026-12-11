/**
 * Vidéo de survol des cartes UFO Bento.
 *
 * Chargé sur le site seulement (viewScript), là où le bloc est affiché.
 * Une carte a une vidéo quand le thème en fournit l'URL (filtre PHP
 * `ufo_bento_hover_video_url`, voir render.php) :
 * - rien n'est téléchargé avant le premier survol (data-src → src) ;
 * - la vidéo démarre au survol de la souris ou au focus clavier du lien de la
 *   carte, et s'arrête à la sortie ; elle n'apparaît (data-playing) qu'une
 *   fois lancée, l'image reste dessous jusque-là ;
 * - écrans tactiles (pas de survol), économie de données demandée ou
 *   animations réduites : la vidéo n'est jamais chargée, l'image reste.
 */

const canHover = window.matchMedia( '(hover: hover) and (pointer: fine)' );
const reduceMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );
const saveData = navigator.connection?.saveData === true;

const allowed = () => ! saveData && ! reduceMotion.matches;

const start = ( video ) => {
	if ( ! allowed() ) {
		return;
	}
	if ( video.dataset.src ) {
		video.src = video.dataset.src;
		delete video.dataset.src;
	}
	video.play().catch( () => {} );
};

const stop = ( video ) => {
	video.pause();
	delete video.dataset.playing;
};

const setup = () => {
	document
		.querySelectorAll( '.ufo-bento-container [data-ufo-bento-video]' )
		.forEach( ( video ) => {
			const card = video.closest( 'article' );
			if ( ! card ) {
				return;
			}

			// Affichée seulement quand elle joue vraiment (fondu CSS), pour ne
			// jamais masquer l'image par une vidéo encore noire.
			video.addEventListener( 'playing', () => {
				if ( card.matches( ':hover, :focus-within' ) ) {
					video.dataset.playing = '';
				}
			} );

			card.addEventListener( 'pointerenter', ( event ) => {
				if ( 'mouse' === event.pointerType && canHover.matches ) {
					start( video );
				}
			} );
			card.addEventListener( 'pointerleave', () => {
				if ( ! card.matches( ':focus-within' ) ) {
					stop( video );
				}
			} );
			card.addEventListener( 'focusin', () => start( video ) );
			card.addEventListener( 'focusout', ( event ) => {
				if (
					! card.contains( event.relatedTarget ) &&
					! card.matches( ':hover' )
				) {
					stop( video );
				}
			} );
		} );

	// Animations réduites activées en cours de visite : tout s'arrête.
	reduceMotion.addEventListener?.( 'change', () => {
		if ( reduceMotion.matches ) {
			document
				.querySelectorAll(
					'.ufo-bento-container [data-ufo-bento-video]'
				)
				.forEach( stop );
		}
	} );
};

if ( 'loading' === document.readyState ) {
	document.addEventListener( 'DOMContentLoaded', setup );
} else {
	setup();
}
