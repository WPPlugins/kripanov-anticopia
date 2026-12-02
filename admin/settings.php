<?php
/**
 * Admin settings page for Kripanov Anticopia.
 *
 * @package KripanovAnticopia
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the options page under the Settings menu.
 *
 * @since 1.0.0
 * @return void
 */
function kripanov_anticopia_admin_menu() {
	add_options_page(
		__( 'Kripanov Anticopia', 'kripanov-anticopia' ),
		__( 'Anticopia', 'kripanov-anticopia' ),
		'manage_options',
		'kripanov-anticopia',
		'kripanov_anticopia_render_settings_page'
	);
}
add_action( 'admin_menu', 'kripanov_anticopia_admin_menu' );

/**
 * Enqueues admin styles on the plugin settings screen only.
 *
 * @since 1.3.1
 * @param string $hook_suffix Current admin page hook.
 * @return void
 */
function kripanov_anticopia_admin_assets( $hook_suffix ) {
	if ( 'settings_page_kripanov-anticopia' !== $hook_suffix ) {
		return;
	}

	wp_enqueue_style(
		'kripanov-anticopia-admin',
		KRIPANOV_ANTICOPIA_URL . 'assets/css/admin.css',
		array(),
		KRIPANOV_ANTICOPIA_VERSION
	);

	wp_enqueue_script(
		'kripanov-anticopia-admin',
		KRIPANOV_ANTICOPIA_URL . 'assets/js/admin.js',
		array(),
		KRIPANOV_ANTICOPIA_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'kripanov_anticopia_admin_assets' );

/**
 * Registers the plugin setting and its sanitization callback.
 *
 * @since 1.0.0
 * @return void
 */
function kripanov_anticopia_register_settings() {
	register_setting(
		'kripanov_anticopia_group',
		KRIPANOV_ANTICOPIA_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'kripanov_anticopia_sanitize_options',
			'default'           => kripanov_anticopia_default_options(),
		)
	);
}
add_action( 'admin_init', 'kripanov_anticopia_register_settings' );

/**
 * Notices admins to purge page cache when the master switch changes.
 *
 * @since 1.4.15
 * @param mixed $old_value Previous option value.
 * @param mixed $value     New option value.
 * @return void
 */
function kripanov_anticopia_on_settings_updated( $old_value, $value ) {
	if ( ! is_array( $old_value ) || ! is_array( $value ) ) {
		return;
	}

	$old_on = ! empty( $old_value['enabled'] );
	$new_on = ! empty( $value['enabled'] );
	if ( $old_on === $new_on ) {
		return;
	}

	set_transient( 'kripanov_anticopia_cache_notice', 1, MINUTE_IN_SECONDS * 10 );
}
add_action( 'update_option_' . KRIPANOV_ANTICOPIA_OPTION, 'kripanov_anticopia_on_settings_updated', 10, 2 );

/**
 * Renders admin notice after the master protection toggle changes.
 *
 * @since 1.4.15
 * @return void
 */
function kripanov_anticopia_cache_admin_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! get_transient( 'kripanov_anticopia_cache_notice' ) ) {
		return;
	}
	delete_transient( 'kripanov_anticopia_cache_notice' );

	printf(
		'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
		esc_html__( 'Protection on/off was changed. Purge your site page cache (Newspaper/tagDiv, CDN, or caching plugin) so visitors get the update. Test in a private window while logged out.', 'kripanov-anticopia' )
	);
}
add_action( 'admin_notices', 'kripanov_anticopia_cache_admin_notice' );

/**
 * Sanitizes the plugin options array before saving.
 *
 * @since 1.0.0
 * @param array<string, mixed> $input Raw options submitted from the settings form.
 * @return array<string, mixed>
 */
function kripanov_anticopia_sanitize_options( $input ) {
	$defaults = kripanov_anticopia_default_options();
	$output   = array();

	if ( ! is_array( $input ) ) {
		$input = array();
	}

	$checkboxes = array(
		'enabled',
		'disable_rightclick',
		'disable_selection',
		'disable_copy',
		'disable_cut',
		'disable_paste',
		'disable_shortcuts',
		'disable_devtools',
		'disable_dragimg',
		'disable_print',
		'empty_clipboard',
		'disable_mobile_gestures',
		'protect_images',
		'watermark_enabled',
		'watermark_overlay',
		'watermark_burned',
		'watermark_featured',
		'watermark_content',
		'exclude_admins',
		'show_message',
	);

	foreach ( $checkboxes as $key ) {
		$output[ $key ] = ( isset( $input[ $key ] ) && $input[ $key ] ) ? 1 : 0;
	}

	// Overlay and Burned are mutually exclusive (never both active).
	if ( ! empty( $output['watermark_burned'] ) && ! empty( $output['watermark_overlay'] ) ) {
		// Prefer the mode the user just turned on; if both posted, prefer burned.
		$output['watermark_overlay'] = 0;
	}

	$output['custom_message'] = isset( $input['custom_message'] )
		? sanitize_text_field( wp_unslash( $input['custom_message'] ) )
		: $defaults['custom_message'];

	if ( '' === $output['custom_message'] ) {
		$output['custom_message'] = $defaults['custom_message'];
	}

	$output['clipboard_text'] = isset( $input['clipboard_text'] )
		? sanitize_text_field( wp_unslash( $input['clipboard_text'] ) )
		: $defaults['clipboard_text'];

	if ( '' === $output['clipboard_text'] ) {
		$output['clipboard_text'] = $output['custom_message'];
	}

	$roles_raw = isset( $input['exclude_roles'] )
		? sanitize_textarea_field( wp_unslash( $input['exclude_roles'] ) )
		: '';
	$output['exclude_roles'] = implode( "\n", kripanov_anticopia_parse_list( $roles_raw ) );

	$urls_raw = isset( $input['exclude_urls'] )
		? sanitize_textarea_field( wp_unslash( $input['exclude_urls'] ) )
		: '';
	$output['exclude_urls'] = implode( "\n", kripanov_anticopia_parse_list( $urls_raw ) );

	$output['watermark_text'] = isset( $input['watermark_text'] )
		? sanitize_text_field( wp_unslash( $input['watermark_text'] ) )
		: '';

	$opacity = isset( $input['watermark_opacity'] ) ? absint( $input['watermark_opacity'] ) : 35;
	$output['watermark_opacity'] = max( 5, min( 95, $opacity ) );

	$size_map  = kripanov_anticopia_watermark_size_map();
	$size_raw  = isset( $input['watermark_size'] ) ? sanitize_key( wp_unslash( (string) $input['watermark_size'] ) ) : 'medium';
	$output['watermark_size'] = isset( $size_map[ $size_raw ] ) ? $size_raw : 'medium';

	$positions = kripanov_anticopia_watermark_positions();
	$pos_feat  = isset( $input['watermark_position_featured'] ) ? sanitize_key( wp_unslash( (string) $input['watermark_position_featured'] ) ) : 'bottom-right';
	$pos_cont  = isset( $input['watermark_position_content'] ) ? sanitize_key( wp_unslash( (string) $input['watermark_position_content'] ) ) : 'bottom-right';
	$output['watermark_position_featured'] = isset( $positions[ $pos_feat ] ) ? $pos_feat : 'bottom-right';
	$output['watermark_position_content']  = isset( $positions[ $pos_cont ] ) ? $pos_cont : 'bottom-right';

	$cats_raw = isset( $input['watermark_exclude_categories'] )
		? sanitize_textarea_field( wp_unslash( $input['watermark_exclude_categories'] ) )
		: '';
	$output['watermark_exclude_categories'] = implode( "\n", kripanov_anticopia_parse_list( $cats_raw ) );

	return $output;
}

/**
 * Renders a modern toggle switch control.
 *
 * @since 1.3.1
 * @param string               $key     Option key.
 * @param string               $label   Title.
 * @param string               $desc    Description.
 * @param array<string, mixed> $options Current options.
 * @return void
 */
function kripanov_anticopia_render_toggle( $key, $label, $desc, $options ) {
	$id = 'kripanov_anticopia_' . $key;
	?>
	<label class="ka-toggle" for="<?php echo esc_attr( $id ); ?>">
		<span class="ka-toggle__control">
			<input
				type="checkbox"
				id="<?php echo esc_attr( $id ); ?>"
				name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[<?php echo esc_attr( $key ); ?>]"
				value="1"
				<?php checked( 1, ! empty( $options[ $key ] ) ); ?>
			/>
			<span class="ka-toggle__track" aria-hidden="true"><span class="ka-toggle__thumb"></span></span>
		</span>
		<span class="ka-toggle__text">
			<span class="ka-toggle__title"><?php echo esc_html( $label ); ?></span>
			<span class="ka-toggle__desc"><?php echo esc_html( $desc ); ?></span>
		</span>
	</label>
	<?php
}

/**
 * Opens a settings card.
 *
 * @since 1.3.1
 * @param string $title Card title.
 * @param string $desc  Card description.
 * @param string $chip  Optional chip label.
 * @return void
 */
function kripanov_anticopia_card_open( $title, $desc = '', $chip = '' ) {
	?>
	<section class="ka-card">
		<div class="ka-card__head">
			<div>
				<h2><?php echo esc_html( $title ); ?></h2>
				<?php if ( '' !== $desc ) : ?>
					<p><?php echo esc_html( $desc ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( '' !== $chip ) : ?>
				<span class="ka-card__chip"><?php echo esc_html( $chip ); ?></span>
			<?php endif; ?>
		</div>
		<div class="ka-card__body">
	<?php
}

/**
 * Closes a settings card.
 *
 * @since 1.3.1
 * @return void
 */
function kripanov_anticopia_card_close() {
	echo '</div></section>';
}

/**
 * Counts how many core protections are enabled.
 *
 * @since 1.3.1
 * @param array<string, mixed> $options Options.
 * @return int
 */
function kripanov_anticopia_count_active_protections( $options ) {
	$keys = array(
		'disable_rightclick',
		'disable_selection',
		'disable_copy',
		'disable_cut',
		'disable_paste',
		'empty_clipboard',
		'disable_shortcuts',
		'disable_devtools',
		'disable_dragimg',
		'protect_images',
		'disable_mobile_gestures',
		'disable_print',
	);

	$count = 0;
	foreach ( $keys as $key ) {
		if ( ! empty( $options[ $key ] ) ) {
			++$count;
		}
	}

	return $count;
}

/**
 * Renders the settings page.
 *
 * @since 1.0.0
 * @return void
 */
function kripanov_anticopia_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$options      = kripanov_anticopia_get_options();
	$is_on        = ! empty( $options['enabled'] );
	$protections  = kripanov_anticopia_count_active_protections( $options );
	$wm_mode      = __( 'Off', 'kripanov-anticopia' );
	if ( ! empty( $options['watermark_enabled'] ) ) {
		if ( ! empty( $options['watermark_burned'] ) ) {
			$wm_mode = __( 'Burned', 'kripanov-anticopia' );
		} elseif ( ! empty( $options['watermark_overlay'] ) ) {
			$wm_mode = __( 'Overlay', 'kripanov-anticopia' );
		} else {
			$wm_mode = __( 'Enabled', 'kripanov-anticopia' );
		}
	}

	$size_labels = array(
		'small'  => __( 'Small', 'kripanov-anticopia' ),
		'medium' => __( 'Medium', 'kripanov-anticopia' ),
		'large'  => __( 'Large', 'kripanov-anticopia' ),
		'xlarge' => __( 'Extra large', 'kripanov-anticopia' ),
	);
	?>
	<div class="wrap ka-admin">
		<header class="ka-hero">
			<div class="ka-hero__brand">
				<p class="ka-hero__eyebrow"><?php esc_html_e( 'Content protection', 'kripanov-anticopia' ); ?></p>
				<h1><?php esc_html_e( 'Kripanov Anticopia', 'kripanov-anticopia' ); ?></h1>
				<p class="ka-hero__lead">
					<?php esc_html_e( 'Configure anti-copy shields, image watermarks and visitor notices from one place.', 'kripanov-anticopia' ); ?>
				</p>
			</div>
			<div class="ka-hero__meta">
				<span class="ka-badge <?php echo $is_on ? 'ka-badge--on' : 'ka-badge--off'; ?>">
					<?php echo $is_on ? esc_html__( 'Protection active', 'kripanov-anticopia' ) : esc_html__( 'Protection off', 'kripanov-anticopia' ); ?>
				</span>
				<span class="ka-badge ka-badge--soft">v<?php echo esc_html( KRIPANOV_ANTICOPIA_VERSION ); ?></span>
			</div>
		</header>

		<form action="options.php" method="post">
			<?php settings_fields( 'kripanov_anticopia_group' ); ?>

			<div class="ka-layout">
				<div class="ka-main">

					<?php
					kripanov_anticopia_card_open(
						__( 'General', 'kripanov-anticopia' ),
						__( 'Master switch and who should be excluded from protection.', 'kripanov-anticopia' ),
						__( 'Core', 'kripanov-anticopia' )
					);
					kripanov_anticopia_render_toggle(
						'enabled',
						__( 'Enable protection', 'kripanov-anticopia' ),
						__( 'Turn anti-copy protection on for the public site. Required to use the Protections options below.', 'kripanov-anticopia' ),
						$options
					);
					kripanov_anticopia_render_toggle(
						'exclude_admins',
						__( 'Exclude administrators', 'kripanov-anticopia' ),
						__( 'Do not apply protection to users with administrator privileges.', 'kripanov-anticopia' ),
						$options
					);
					?>
					<div class="ka-field">
						<label class="ka-field__label" for="kripanov_anticopia_exclude_roles"><?php esc_html_e( 'Exclude roles', 'kripanov-anticopia' ); ?></label>
						<textarea id="kripanov_anticopia_exclude_roles" class="code" rows="3" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[exclude_roles]" placeholder="editor&#10;author"><?php echo esc_textarea( (string) $options['exclude_roles'] ); ?></textarea>
						<p class="ka-field__hint"><?php esc_html_e( 'One role slug per line (e.g. editor, author, shop_manager).', 'kripanov-anticopia' ); ?></p>
					</div>
					<div class="ka-field">
						<label class="ka-field__label" for="kripanov_anticopia_exclude_urls"><?php esc_html_e( 'Exclude URLs / paths', 'kripanov-anticopia' ); ?></label>
						<textarea id="kripanov_anticopia_exclude_urls" class="code" rows="4" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[exclude_urls]" placeholder="/contacto/&#10;/mi-cuenta/*"><?php echo esc_textarea( (string) $options['exclude_urls'] ); ?></textarea>
						<p class="ka-field__hint"><?php esc_html_e( 'One path or URL per line. Wildcards (*) are supported.', 'kripanov-anticopia' ); ?></p>
					</div>
					<?php kripanov_anticopia_card_close(); ?>

					<?php
					kripanov_anticopia_card_open(
						__( 'Protections', 'kripanov-anticopia' ),
						__( 'Choose which copy, inspect and media actions to block. Available when Enable protection is on.', 'kripanov-anticopia' ),
						sprintf(
							/* translators: %d: number of active protections */
							__( '%d active', 'kripanov-anticopia' ),
							$protections
						)
					);
					?>
					<div class="ka-gated-deps" id="kripanov-anticopia-protect-deps" data-master="kripanov_anticopia_enabled">
					<div class="ka-toggle-grid">
						<?php
						kripanov_anticopia_render_toggle( 'disable_rightclick', __( 'Right-click', 'kripanov-anticopia' ), __( 'Disable the context menu.', 'kripanov-anticopia' ), $options );
						kripanov_anticopia_render_toggle( 'disable_selection', __( 'Content selection', 'kripanov-anticopia' ), __( 'Prevent text selection.', 'kripanov-anticopia' ), $options );
						kripanov_anticopia_render_toggle( 'disable_copy', __( 'Copy', 'kripanov-anticopia' ), __( 'Block the copy action.', 'kripanov-anticopia' ), $options );
						kripanov_anticopia_render_toggle( 'disable_cut', __( 'Cut', 'kripanov-anticopia' ), __( 'Block the cut action.', 'kripanov-anticopia' ), $options );
						kripanov_anticopia_render_toggle( 'disable_paste', __( 'Paste', 'kripanov-anticopia' ), __( 'Block paste outside form fields.', 'kripanov-anticopia' ), $options );
						kripanov_anticopia_render_toggle( 'empty_clipboard', __( 'Clipboard poison', 'kripanov-anticopia' ), __( 'Replace copied text with a notice.', 'kripanov-anticopia' ), $options );
						kripanov_anticopia_render_toggle( 'disable_shortcuts', __( 'Keyboard shortcuts', 'kripanov-anticopia' ), __( 'Block Ctrl/Cmd+C, X, V, A, S, plus Windows Ctrl+Insert and Shift+Insert.', 'kripanov-anticopia' ), $options );
						kripanov_anticopia_render_toggle( 'disable_devtools', __( 'Inspection tools', 'kripanov-anticopia' ), __( 'Block F12 and the DevTools keyboard shortcuts.', 'kripanov-anticopia' ), $options );
						kripanov_anticopia_render_toggle( 'disable_dragimg', __( 'Image dragging', 'kripanov-anticopia' ), __( 'Prevent dragging images.', 'kripanov-anticopia' ), $options );
						kripanov_anticopia_render_toggle( 'protect_images', __( 'Extra image protection', 'kripanov-anticopia' ), __( 'Figure overlays and block Ctrl/middle-click.', 'kripanov-anticopia' ), $options );
						kripanov_anticopia_render_toggle( 'disable_mobile_gestures', __( 'Mobile gestures', 'kripanov-anticopia' ), __( 'Reduce long-press on images and featured thumbnails.', 'kripanov-anticopia' ), $options );
						kripanov_anticopia_render_toggle( 'disable_print', __( 'Printing', 'kripanov-anticopia' ), __( 'Block Ctrl/Cmd+P and hide print output.', 'kripanov-anticopia' ), $options );
						?>
					</div>
					</div><!-- .ka-gated-deps -->
					<?php kripanov_anticopia_card_close(); ?>

					<?php
					kripanov_anticopia_card_open(
						__( 'Image watermark', 'kripanov-anticopia' ),
						__( 'Choose Overlay (CSS) or Burned (file). Only one mode can be active. Overlay does not appear in Save image or when the file URL is opened directly. Compatible with Gutenberg, Elementor, Divi and Newspaper.', 'kripanov-anticopia' ),
						$wm_mode
					);
					kripanov_anticopia_render_toggle( 'watermark_enabled', __( 'Enable watermark', 'kripanov-anticopia' ), __( 'Master switch for image watermarks. Turn on to configure the options below.', 'kripanov-anticopia' ), $options );
					?>
					<div class="ka-gated-deps ka-wm-deps" id="kripanov-anticopia-wm-deps" data-master="kripanov_anticopia_watermark_enabled">
					<?php
					kripanov_anticopia_render_toggle( 'watermark_overlay', __( 'Overlay mode (CSS)', 'kripanov-anticopia' ), __( 'Shows a text overlay in the browser only. It is not included in Save image or the direct file URL. Disables Burned mode.', 'kripanov-anticopia' ), $options );
					kripanov_anticopia_render_toggle( 'watermark_burned', __( 'Burned mode (file)', 'kripanov-anticopia' ), __( 'Stamp watermark into cached copies (Imagick/GD). Disables Overlay mode.', 'kripanov-anticopia' ), $options );
					kripanov_anticopia_render_toggle( 'watermark_featured', __( 'Featured image', 'kripanov-anticopia' ), __( 'Apply to the post/page featured image.', 'kripanov-anticopia' ), $options );
					kripanov_anticopia_render_toggle( 'watermark_content', __( 'Post content images', 'kripanov-anticopia' ), __( 'Apply to images inside post content.', 'kripanov-anticopia' ), $options );
					?>
					<div class="ka-field">
						<label class="ka-field__label" for="kripanov_anticopia_watermark_exclude_categories"><?php esc_html_e( 'Exclude categories', 'kripanov-anticopia' ); ?></label>
						<textarea id="kripanov_anticopia_watermark_exclude_categories" class="code" rows="3" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[watermark_exclude_categories]" placeholder="obituario"><?php echo esc_textarea( (string) $options['watermark_exclude_categories'] ); ?></textarea>
						<p class="ka-field__hint"><?php esc_html_e( 'One category slug, name or ID per line. Parent exclusions also skip children.', 'kripanov-anticopia' ); ?></p>
					</div>
					<div class="ka-field">
						<label class="ka-field__label" for="kripanov_anticopia_watermark_text"><?php esc_html_e( 'Watermark text', 'kripanov-anticopia' ); ?></label>
						<input type="text" id="kripanov_anticopia_watermark_text" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[watermark_text]" value="<?php echo esc_attr( (string) $options['watermark_text'] ); ?>" placeholder="<?php echo esc_attr( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ); ?>" />
						<p class="ka-field__hint"><?php esc_html_e( 'Leave empty to use the site name.', 'kripanov-anticopia' ); ?></p>
					</div>
					<div class="ka-field">
						<label class="ka-field__label" for="kripanov_anticopia_watermark_opacity"><?php esc_html_e( 'Transparency', 'kripanov-anticopia' ); ?></label>
						<div class="ka-range">
							<input type="range" id="kripanov_anticopia_watermark_opacity" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[watermark_opacity]" min="5" max="95" step="1" value="<?php echo esc_attr( (string) (int) $options['watermark_opacity'] ); ?>" oninput="this.nextElementSibling.value=this.value+'%'" />
							<output for="kripanov_anticopia_watermark_opacity"><?php echo esc_html( (string) (int) $options['watermark_opacity'] ); ?>%</output>
						</div>
						<p class="ka-field__hint"><?php esc_html_e( 'Higher values make the watermark more opaque.', 'kripanov-anticopia' ); ?></p>
					</div>
					<div class="ka-fields-2">
						<div class="ka-field">
							<label class="ka-field__label" for="kripanov_anticopia_watermark_size"><?php esc_html_e( 'Size', 'kripanov-anticopia' ); ?></label>
							<select id="kripanov_anticopia_watermark_size" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[watermark_size]">
								<?php
								foreach ( $size_labels as $size_key => $size_label ) {
									printf(
										'<option value="%1$s" %2$s>%3$s</option>',
										esc_attr( $size_key ),
										selected( (string) $options['watermark_size'], $size_key, false ),
										esc_html( $size_label )
									);
								}
								?>
							</select>
						</div>
						<div class="ka-field">
							<label class="ka-field__label" for="kripanov_anticopia_watermark_position_featured"><?php esc_html_e( 'Position (featured)', 'kripanov-anticopia' ); ?></label>
							<select id="kripanov_anticopia_watermark_position_featured" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[watermark_position_featured]">
								<?php
								foreach ( kripanov_anticopia_watermark_positions() as $pos_key => $pos_label ) {
									printf(
										'<option value="%1$s" %2$s>%3$s</option>',
										esc_attr( $pos_key ),
										selected( (string) $options['watermark_position_featured'], $pos_key, false ),
										esc_html( $pos_label )
									);
								}
								?>
							</select>
						</div>
						<div class="ka-field">
							<label class="ka-field__label" for="kripanov_anticopia_watermark_position_content"><?php esc_html_e( 'Position (post content)', 'kripanov-anticopia' ); ?></label>
							<select id="kripanov_anticopia_watermark_position_content" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[watermark_position_content]">
								<?php
								foreach ( kripanov_anticopia_watermark_positions() as $pos_key => $pos_label ) {
									printf(
										'<option value="%1$s" %2$s>%3$s</option>',
										esc_attr( $pos_key ),
										selected( (string) $options['watermark_position_content'], $pos_key, false ),
										esc_html( $pos_label )
									);
								}
								?>
							</select>
						</div>
					</div>
					</div><!-- .ka-wm-deps -->
					<?php kripanov_anticopia_card_close(); ?>

					<?php
					kripanov_anticopia_card_open(
						__( 'Visitor notice', 'kripanov-anticopia' ),
						__( 'Toast and clipboard text shown when a visitor tries to copy content.', 'kripanov-anticopia' ),
						__( 'Messages', 'kripanov-anticopia' )
					);
					kripanov_anticopia_render_toggle(
						'show_message',
						__( 'Show notice', 'kripanov-anticopia' ),
						__( 'Display a floating notification on blocked copy attempts.', 'kripanov-anticopia' ),
						$options
					);
					?>
					<div class="ka-field">
						<label class="ka-field__label" for="kripanov_anticopia_custom_message"><?php esc_html_e( 'Notice text', 'kripanov-anticopia' ); ?></label>
						<input type="text" id="kripanov_anticopia_custom_message" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[custom_message]" value="<?php echo esc_attr( $options['custom_message'] ); ?>" />
					</div>
					<div class="ka-field">
						<label class="ka-field__label" for="kripanov_anticopia_clipboard_text"><?php esc_html_e( 'Clipboard replacement text', 'kripanov-anticopia' ); ?></label>
						<input type="text" id="kripanov_anticopia_clipboard_text" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[clipboard_text]" value="<?php echo esc_attr( $options['clipboard_text'] ); ?>" />
						<p class="ka-field__hint"><?php esc_html_e( 'Used when clipboard poison is enabled.', 'kripanov-anticopia' ); ?></p>
					</div>
					<?php kripanov_anticopia_card_close(); ?>

				</div>

				<aside class="ka-side">
					<div class="ka-panel ka-save">
						<?php submit_button( __( 'Save changes', 'kripanov-anticopia' ), 'primary large', 'submit', false ); ?>
						<p class="ka-save__hint"><?php esc_html_e( 'Changes apply on the next page load for visitors.', 'kripanov-anticopia' ); ?></p>
					</div>

					<div class="ka-panel">
						<h3><?php esc_html_e( 'Status snapshot', 'kripanov-anticopia' ); ?></h3>
						<div class="ka-stat">
							<span><?php esc_html_e( 'Protection', 'kripanov-anticopia' ); ?></span>
							<strong><?php echo $is_on ? esc_html__( 'On', 'kripanov-anticopia' ) : esc_html__( 'Off', 'kripanov-anticopia' ); ?></strong>
						</div>
						<div class="ka-stat">
							<span><?php esc_html_e( 'Visitors (frontend)', 'kripanov-anticopia' ); ?></span>
							<strong><?php echo $is_on ? esc_html__( 'Protection active', 'kripanov-anticopia' ) : esc_html__( 'No Anticopia assets', 'kripanov-anticopia' ); ?></strong>
						</div>
						<div class="ka-stat">
							<span><?php esc_html_e( 'Active shields', 'kripanov-anticopia' ); ?></span>
							<strong><?php echo esc_html( (string) $protections ); ?>/12</strong>
						</div>
						<div class="ka-stat">
							<span><?php esc_html_e( 'Watermark', 'kripanov-anticopia' ); ?></span>
							<strong><?php echo esc_html( $wm_mode ); ?></strong>
						</div>
					</div>

					<div class="ka-panel ka-callout">
						<p>
							<?php esc_html_e( 'No client-side method is absolute. These tools stop casual copying and scraping; a skilled user can still bypass them.', 'kripanov-anticopia' ); ?>
						</p>
					</div>
				</aside>
			</div>
		</form>
	</div>
	<?php
}
