/**
 * Editor Sidebar — NewsroomOS module.
 *
 * Manages post editor sidebar panel visibility and excerpt state
 * from the NewsroomOS Editor Sidebar settings page.
 *
 * @param {Object} wp WordPress global with data stores.
 * @return {void}
 */
( function ( wp ) {
	if ( ! wp || ! wp.data ) {
		return;
	}

	const settings = window.NewsroomOS_EditorSettings || {};
	const STORE    = 'core/editor';

	if ( ! settings.excerpt && ! settings.panels ) {
		return;
	}

	const unsubscribe = wp.data.subscribe( function () {
		// Unsubscribe FIRST — prevents infinite dispatch→emit→subscribe recursion.
		unsubscribe();

		const dispatch = wp.data.dispatch( STORE );
		if ( ! dispatch ) {
			return;
		}

		// --- Excerpt panel ---
		if ( settings.excerpt ) {
			if ( settings.excerpt.enabled !== false ) {
				dispatch.toggleEditorPanelEnabled( 'post-excerpt' );
				if ( ! wp.data.select( STORE ).isEditorPanelOpened( 'post-excerpt' ) ) {
					dispatch.toggleEditorPanelOpened( 'post-excerpt' );
				}
			}
		}

		// --- Panel visibility by post type ---
		if ( settings.panels ) {
			const currentPostType = wp.data
				.select( 'core/editor' )
				.getCurrentPostType();

			Object.keys( settings.panels ).forEach( function ( panelId ) {
				const config = settings.panels[ panelId ];
				if ( config.show === false ) {
					dispatch.removeEditorPanel( panelId );
				} else {
					dispatch.toggleEditorPanelEnabled( panelId );
				}
			} );
		}
	} );
} )( window.wp );