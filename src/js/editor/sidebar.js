/**
 * Editor Sidebar — NewsroomOS module.
 *
 * Version 1.0.1 — Restores the post editor Excerpt panel in the block editor
 * Document sidebar, applying settings from the NewsroomOS
 * Editor Sidebar settings page.
 *
 * @param {Object} wp WordPress global with data stores.
 * @return {void}
 */
( function ( wp ) {
	if ( ! wp || ! wp.data ) {
		return;
	}

	const settings = window.NewsroomOS_EditorSettings || {};

	if ( ! settings.excerpt || settings.excerpt.enabled === false ) {
		return;
	}

	const STORE = 'core/editor';

	const unsubscribe = wp.data.subscribe( function () {
		// Unsubscribe FIRST — prevents infinite recursion when
		// dispatch triggers store state changes that re-emit to subscribers.
		unsubscribe();

		const dispatch = wp.data.dispatch( STORE );

		if ( ! dispatch ) {
			return;
		}

		// Re-enable the Excerpt panel (in case a theme or plugin removed it).
		dispatch.toggleEditorPanelEnabled( 'post-excerpt' );

		// Open the Excerpt panel so reporters see it by default.
		if ( ! wp.data.select( STORE ).isEditorPanelOpened( 'post-excerpt' ) ) {
			dispatch.toggleEditorPanelOpened( 'post-excerpt' );
		}
	} );
} )( window.wp );
