<?php
/**
 * Editor Sidebar — streamline the post editor sidebar for staff.
 *
 * Restores the Excerpt panel, manages visibility and organization of
 * document settings panels, and provides a configurable settings page
 * under NewsroomOS.
 *
 * @package NewsroomOS
 */

namespace NewsroomOS\Modules\Editor;

defined( 'ABSPATH' ) || exit;

/**
 * Editor sidebar configuration and hooks.
 */
class Editor {

	const SETTINGS_KEY = 'newsroomos_editor_settings';

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function default_settings(): array {
		return [
			'excerpt' => [
				'enabled' => true,
				'opened'  => true,
			],
		];
	}

	/**
	 * Get saved settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get_settings(): array {
		$defaults = self::default_settings();
		$saved    = get_option( self::SETTINGS_KEY, [] );
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return $defaults;
		}
		return array_replace_recursive( $defaults, $saved );
	}

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_menu', [ __CLASS__, 'add_admin_menu' ] );
		add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_admin_assets' ] );

		// Block editor (Gutenberg) — restore and manage sidebar panels.
		add_action( 'enqueue_block_editor_assets', [ __CLASS__, 'enqueue_editor_assets' ] );

		// Classic editor fallback — reposition the Excerpt meta box.
		add_action( 'add_meta_boxes', [ __CLASS__, 'handle_classic_editor_excerpt' ], 999 );
	}

	/**
	 * Add the Editor submenu page under NewsroomOS.
	 *
	 * @return void
	 */
	public static function add_admin_menu(): void {
		add_submenu_page(
			'newsroomos',
			'Editor Sidebar',
			'Editor Sidebar',
			'manage_options',
			'newsroomos-editor',
			[ __CLASS__, 'render_settings_page' ]
		);
	}

	/**
	 * Register settings with the Settings API.
	 *
	 * @return void
	 */
	public static function register_settings(): void {
		register_setting(
			'newsroomos-editor',
			self::SETTINGS_KEY,
			[
				'sanitize_callback' => [ __CLASS__, 'sanitize_settings' ],
				'default'           => self::default_settings(),
			]
		);
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * @param array $input Raw POST data.
	 * @return array
	 */
	public static function sanitize_settings( $input ): array {
		$defaults = self::default_settings();
		$clean    = $defaults;

		if ( isset( $input['excerpt'] ) && is_array( $input['excerpt'] ) ) {
			$clean['excerpt']['enabled'] = ! empty( $input['excerpt']['enabled'] );
			$clean['excerpt']['opened']  = ! empty( $input['excerpt']['opened'] );
		}

		return $clean;
	}

	/**
	 * Render the Editor Sidebar settings page.
	 *
	 * @return void
	 */
	public static function render_settings_page(): void {
		$settings = self::get_settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Editor Sidebar', 'newsroomos' ); ?></h1>
			<p>
				<?php esc_html_e( 'Configure how the post editor sidebar panels appear for reporters and editors. Changes apply to the block editor (Gutenberg) and fall back to classic editor meta box positioning for the Excerpt field.', 'newsroomos' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'newsroomos-editor' ); ?>

				<h2 class="title"><?php esc_html_e( 'Excerpt Panel', 'newsroomos' ); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Show Excerpt Panel', 'newsroomos' ); ?></th>
						<td>
							<label>
								<input type="hidden" name="<?php echo esc_attr( self::SETTINGS_KEY ); ?>[excerpt][enabled]" value="0">
								<input type="checkbox" name="<?php echo esc_attr( self::SETTINGS_KEY ); ?>[excerpt][enabled]" value="1" <?php checked( $settings['excerpt']['enabled'] ); ?>>
								<?php esc_html_e( 'Display the Excerpt panel in the Document sidebar', 'newsroomos' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Open by Default', 'newsroomos' ); ?></th>
						<td>
							<label>
								<input type="hidden" name="<?php echo esc_attr( self::SETTINGS_KEY ); ?>[excerpt][opened]" value="0">
								<input type="checkbox" name="<?php echo esc_attr( self::SETTINGS_KEY ); ?>[excerpt][opened]" value="1" <?php checked( $settings['excerpt']['opened'] ); ?>>
								<?php esc_html_e( 'Expand the Excerpt panel automatically when editing a post', 'newsroomos' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'When enabled, the Excerpt field will be visible and open every time a post is opened in the editor.', 'newsroomos' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Coming Soon — Full Panel Management', 'newsroomos' ); ?></h2>
				<p>
					<?php esc_html_e( 'Future updates will let you show, hide, and reorder each sidebar panel independently, per post type — streamlining the editor to match the reporter workflow exactly.', 'newsroomos' ); ?>
				</p>

				<?php submit_button( 'Save Editor Settings' ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Enqueue admin styles for the settings page.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public static function enqueue_admin_assets( $hook ): void {
		if ( 'newsroomos_page_newsroomos-editor' !== $hook ) {
			return;
		}
		wp_add_inline_style(
			'wp-admin',
			'.newsroomos-editor-future{opacity:0.6}'
		);
	}

	/**
	 * Enqueue JS for the Block Editor (Gutenberg).
	 *
	 * Passes PHP settings to the front-end script that manages
	 * sidebar panel visibility and open/closed state.
	 *
	 * @return void
	 */
	public static function enqueue_editor_assets(): void {
		$settings = self::get_settings();

		wp_enqueue_script(
			'newsroomos-editor-sidebar',
			plugins_url( 'src/js/editor/sidebar.js', dirname( __DIR__, 2 ) ),
			[ 'wp-edit-post', 'wp-data', 'wp-plugins' ],
			'1.0.1',
			true
		);

		wp_localize_script(
			'newsroomos-editor-sidebar',
			'NewsroomOS_EditorSettings',
			[
				'excerpt' => $settings['excerpt'],
			]
		);
	}

	/**
	 * Classic editor fallback — reposition the Excerpt meta box.
	 *
	 * For users who still use the classic editor (or have it installed
	 * alongside Gutenberg), re-adds the Excerpt meta box to the sidebar
	 * at the top position.
	 *
	 * @return void
	 */
	public static function handle_classic_editor_excerpt(): void {
		$settings = self::get_settings();
		if ( empty( $settings['excerpt']['enabled'] ) ) {
			return;
		}

		// Remove and re-add at the top of the sidebar.
		remove_meta_box( 'postexcerpt', 'post', 'side' );
		add_meta_box(
			'postexcerpt',
			__( 'Excerpt', 'newsroomos' ),
			'post_excerpt_meta_box',
			'post',
			'side',
			'high'
		);
	}
}