/**
 * Editor Sidebar — NewsroomOS module.
 *
 * Restores and manages the post editor sidebar panels for the
 * Colorado Sun reporter workflow.
 *
 * @package NewsroomOS
 */

(function (wp) {
	if ( ! wp || ! wp.data ) {
		return;
	}

	var settings = window.NewsroomOS_EditorSettings || {};

	/**
	 * Apply excerpt panel settings on editor load.
	 *
	 * Uses subscribe to wait until the editor store is ready,
	 * then ensures the Excerpt panel is enabled and opened.
	 */
	if ( settings.excerpt && settings.excerpt.enabled !== false ) {
		var unsubscribe = wp.data.subscribe( function () {
			var dispatch = wp.data.dispatch( 'core/edit-post' );
			if ( ! dispatch ) {
				return;
			}

			// Re-enable the Excerpt panel (in case a theme or plugin removed it).
			dispatch.toggleEditorPanelEnabled( 'post-excerpt' );

			// Open the Excerpt panel so reporters see it by default.
			if ( ! wp.data.select( 'core/edit-post' ).isEditorPanelOpened( 'post-excerpt' ) ) {
				dispatch.toggleEditorPanelOpened( 'post-excerpt' );
			}

			// Run once — unsubscribe after applying settings.
			unsubscribe();
		} );
	}

	/**
	 * Apply any additional panel visibility settings.
	 */
	if ( settings.panels ) {
		var currentPostType = wp.data.select( 'core/editor' ).getCurrentPostType();

		settings.panels.forEach( function ( panel ) {
			// Skip panels that don't apply to this post type.
			if (
				panel.post_types &&
				panel.post_types.length &&
				panel.post_types.indexOf( currentPostType ) === -1
			) {
				return;
			}

			if ( panel.hidden ) {
				wp.data.dispatch( 'core/edit-post' ).removeEditorPanel( panel.name );
			} else {
				wp.data.dispatch( 'core/edit-post' ).toggleEditorPanelEnabled( panel.name );
			}

			if ( panel.opened ) {
				wp.data.dispatch( 'core/edit-post' ).toggleEditorPanelOpened( panel.name );
			}
		} );
	}
})( window.wp );