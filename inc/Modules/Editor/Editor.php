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
	 * Core editor panel identifiers used by Gutenberg.
	 *
	 * @return array<string, array{label: string, default_show: bool, post_types: string[]}>
	 */
	public static function get_known_panels(): array {
		return [
			'post-status'             => [
				'label'         => __( 'Status & Visibility', 'newsroomos' ),
				'default_show'  => true,
				'post_types'    => [ 'post', 'page' ],
			],
			'taxonomy-panel-category' => [
				'label'         => __( 'Categories', 'newsroomos' ),
				'default_show'  => true,
				'post_types'    => [ 'post' ],
			],
			'taxonomy-panel-post_tag'  => [
				'label'         => __( 'Tags', 'newsroomos' ),
				'default_show'  => true,
				'post_types'    => [ 'post' ],
			],
			'featured-image'          => [
				'label'         => __( 'Featured Image', 'newsroomos' ),
				'default_show'  => true,
				'post_types'    => [ 'post', 'page' ],
			],
			'post-excerpt'            => [
				'label'         => __( 'Excerpt', 'newsroomos' ),
				'default_show'  => true,
				'post_types'    => [ 'post' ],
			],
			'discussion-panel'        => [
				'label'         => __( 'Discussion', 'newsroomos' ),
				'default_show'  => false,
				'post_types'    => [ 'post' ],
			],
			'post-link'               => [
				'label'         => __( 'Permalink', 'newsroomos' ),
				'default_show'  => true,
				'post_types'    => [ 'post', 'page' ],
			],
			'page-attributes'         => [
				'label'         => __( 'Page Attributes', 'newsroomos' ),
				'default_show'  => false,
				'post_types'    => [ 'page' ],
			],
		];
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function default_settings(): array {
		$defaults = [
			'excerpt' => [
				'enabled' => true,
				'opened'  => true,
			],
			'panels'  => [],
		];

		foreach ( self::get_known_panels() as $panel_id => $info ) {
			foreach ( $info['post_types'] as $pt ) {
				if ( ! isset( $defaults['panels'][ $pt ] ) ) {
					$defaults['panels'][ $pt ] = [];
				}
				$defaults['panels'][ $pt ][ $panel_id ] = [
					'show' => $info['default_show'],
				];
			}
		}

		return $defaults;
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
		add_action( 'enqueue_block_editor_assets', [ __CLASS__, 'enqueue_editor_assets' ] );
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
		$clean = self::default_settings();

		if ( isset( $input['excerpt'] ) && is_array( $input['excerpt'] ) ) {
			$clean['excerpt']['enabled'] = ! empty( $input['excerpt']['enabled'] );
			$clean['excerpt']['opened']  = ! empty( $input['excerpt']['opened'] );
		}

		if ( isset( $input['panels'] ) && is_array( $input['panels'] ) ) {
			foreach ( $input['panels'] as $pt => $panel_data ) {
				if ( ! is_array( $panel_data ) ) {
					continue;
				}
				foreach ( $panel_data as $panel_id => $settings ) {
					if ( ! isset( $clean['panels'][ $pt ][ $panel_id ] ) ) {
						continue;
					}
					$clean['panels'][ $pt ][ $panel_id ]['show'] = ! empty( $settings['show'] );
				}
			}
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
		$known    = self::get_known_panels();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Editor Sidebar', 'newsroomos' ); ?></h1>
			<p>
				<?php esc_html_e( 'Configure how the post editor sidebar panels appear for reporters and editors. Changes apply to the block editor (Gutenberg).', 'newsroomos' ); ?>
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

				<h2 class="title"><?php esc_html_e( 'Panel Visibility by Post Type', 'newsroomos' ); ?></h2>
				<p>
					<?php esc_html_e( 'Show or hide each sidebar panel for each post type. Panels hidden here are removed from the Document sidebar entirely.', 'newsroomos' ); ?>
				</p>

				<?php foreach ( $settings['panels'] as $post_type => $panels ) : ?>
					<?php $pt_object = get_post_type_object( $post_type ); ?>
					<?php $pt_label  = $pt_object ? $pt_object->labels->singular_name : $post_type; ?>
					<h3><?php echo esc_html( $pt_label ); ?></h3>
					<table class="form-table">
						<tbody>
							<?php foreach ( $panels as $panel_id => $panel_config ) : ?>
								<?php
								if ( ! isset( $known[ $panel_id ] ) ) {
									continue;
								}
								$checkbox_name = sprintf(
									'%s[panels][%s][%s][show]',
									self::SETTINGS_KEY,
									$post_type,
									$panel_id
								);
								?>
								<tr>
									<th scope="row"><?php echo esc_html( $known[ $panel_id ]['label'] ); ?></th>
									<td>
										<label>
											<input type="hidden" name="<?php echo esc_attr( $checkbox_name ); ?>" value="0">
											<input type="checkbox" name="<?php echo esc_attr( $checkbox_name ); ?>" value="1" <?php checked( $panel_config['show'] ); ?>>
											<?php esc_html_e( 'Show in editor sidebar', 'newsroomos' ); ?>
										</label>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endforeach; ?>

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
	}

	/**
	 * Enqueue JS for the Block Editor (Gutenberg).
	 *
	 * @return void
	 */
	public static function enqueue_editor_assets(): void {
		$current_post_type = get_current_screen() ? get_current_screen()->post_type : 'post';
		$settings          = self::get_settings();
		$post_type_config  = $settings['panels'][ $current_post_type ] ?? [];

		wp_enqueue_script(
			'newsroomos-editor-sidebar',
			plugins_url( 'src/js/editor/sidebar.js', dirname( __DIR__, 3 ) . '/plugin.php' ),
			[ 'wp-edit-post', 'wp-data', 'wp-plugins' ],
			'1.1.0',
			true
		);

		wp_localize_script(
			'newsroomos-editor-sidebar',
			'NewsroomOS_EditorSettings',
			[
				'excerpt' => $settings['excerpt'],
				'panels'  => $post_type_config,
			]
		);
	}

	/**
	 * Classic editor fallback — reposition the Excerpt meta box.
	 *
	 * @return void
	 */
	public static function handle_classic_editor_excerpt(): void {
		$settings = self::get_settings();
		if ( empty( $settings['excerpt']['enabled'] ) ) {
			return;
		}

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