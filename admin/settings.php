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
		'exclude_admins',
		'show_message',
	);

	foreach ( $checkboxes as $key ) {
		$output[ $key ] = ( isset( $input[ $key ] ) && $input[ $key ] ) ? 1 : 0;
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

	return $output;
}

/**
 * Renders a checkbox row helper.
 *
 * @since 1.1.0
 * @param string               $key     Option key.
 * @param string               $label   Row label.
 * @param string               $desc    Checkbox description.
 * @param array<string, mixed> $options Current options.
 * @return void
 */
function kripanov_anticopia_render_checkbox_row( $key, $label, $desc, $options ) {
	?>
	<tr>
		<th scope="row"><?php echo esc_html( $label ); ?></th>
		<td>
			<label>
				<input type="checkbox" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( 1, ! empty( $options[ $key ] ) ); ?> />
				<?php echo esc_html( $desc ); ?>
			</label>
		</td>
	</tr>
	<?php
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

	$options = kripanov_anticopia_get_options();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Kripanov Anticopia', 'kripanov-anticopia' ); ?></h1>
		<p><?php esc_html_e( 'Protect your content from theft and web scraping by disabling right-click, selection, copy, paste, keyboard shortcuts, mobile long-press and browser inspection tools.', 'kripanov-anticopia' ); ?></p>

		<form action="options.php" method="post">
			<?php settings_fields( 'kripanov_anticopia_group' ); ?>

			<h2 class="title"><?php esc_html_e( 'General status', 'kripanov-anticopia' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				kripanov_anticopia_render_checkbox_row(
					'enabled',
					__( 'Enable protection', 'kripanov-anticopia' ),
					__( 'Enable anti-copy protection on the site', 'kripanov-anticopia' ),
					$options
				);
				kripanov_anticopia_render_checkbox_row(
					'exclude_admins',
					__( 'Exclude administrators', 'kripanov-anticopia' ),
					__( 'Do not apply the protection to users with administrator privileges', 'kripanov-anticopia' ),
					$options
				);
				?>
				<tr>
					<th scope="row">
						<label for="kripanov_anticopia_exclude_roles"><?php esc_html_e( 'Exclude roles', 'kripanov-anticopia' ); ?></label>
					</th>
					<td>
						<textarea id="kripanov_anticopia_exclude_roles" class="large-text code" rows="3" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[exclude_roles]"><?php echo esc_textarea( (string) $options['exclude_roles'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One role slug per line (e.g. editor, author, shop_manager). Users with these roles will not receive protection.', 'kripanov-anticopia' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="kripanov_anticopia_exclude_urls"><?php esc_html_e( 'Exclude URLs / paths', 'kripanov-anticopia' ); ?></label>
					</th>
					<td>
						<textarea id="kripanov_anticopia_exclude_urls" class="large-text code" rows="4" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[exclude_urls]"><?php echo esc_textarea( (string) $options['exclude_urls'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One path or URL per line. Examples: /contacto/, /mi-cuenta/*, /checkout. Wildcards (*) are supported.', 'kripanov-anticopia' ); ?></p>
					</td>
				</tr>
			</table>

			<h2 class="title"><?php esc_html_e( 'Protections', 'kripanov-anticopia' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				kripanov_anticopia_render_checkbox_row(
					'disable_rightclick',
					__( 'Right-click', 'kripanov-anticopia' ),
					__( 'Disable the right-click context menu', 'kripanov-anticopia' ),
					$options
				);
				kripanov_anticopia_render_checkbox_row(
					'disable_selection',
					__( 'Content selection', 'kripanov-anticopia' ),
					__( 'Prevent text selection', 'kripanov-anticopia' ),
					$options
				);
				kripanov_anticopia_render_checkbox_row(
					'disable_copy',
					__( 'Copy', 'kripanov-anticopia' ),
					__( 'Block the copy action', 'kripanov-anticopia' ),
					$options
				);
				kripanov_anticopia_render_checkbox_row(
					'disable_cut',
					__( 'Cut', 'kripanov-anticopia' ),
					__( 'Block the cut action', 'kripanov-anticopia' ),
					$options
				);
				kripanov_anticopia_render_checkbox_row(
					'disable_paste',
					__( 'Paste', 'kripanov-anticopia' ),
					__( 'Block the paste action outside form fields', 'kripanov-anticopia' ),
					$options
				);
				kripanov_anticopia_render_checkbox_row(
					'empty_clipboard',
					__( 'Clipboard poison', 'kripanov-anticopia' ),
					__( 'Replace copied text with a protection notice instead of the original content', 'kripanov-anticopia' ),
					$options
				);
				kripanov_anticopia_render_checkbox_row(
					'disable_shortcuts',
					__( 'Keyboard shortcuts', 'kripanov-anticopia' ),
					__( 'Disable Ctrl/Cmd+C, X, V, A and S', 'kripanov-anticopia' ),
					$options
				);
				kripanov_anticopia_render_checkbox_row(
					'disable_devtools',
					__( 'Inspection tools', 'kripanov-anticopia' ),
					__( 'Block F12, Ctrl/Cmd+Shift+I/J/C/K, Cmd+Option+I and Ctrl/Cmd+U', 'kripanov-anticopia' ),
					$options
				);
				kripanov_anticopia_render_checkbox_row(
					'disable_dragimg',
					__( 'Image dragging', 'kripanov-anticopia' ),
					__( 'Prevent dragging images', 'kripanov-anticopia' ),
					$options
				);
				kripanov_anticopia_render_checkbox_row(
					'protect_images',
					__( 'Extra image protection', 'kripanov-anticopia' ),
					__( 'Add overlays on figures and block Ctrl/Cmd+click / middle-click on images', 'kripanov-anticopia' ),
					$options
				);
				kripanov_anticopia_render_checkbox_row(
					'disable_mobile_gestures',
					__( 'Mobile gestures', 'kripanov-anticopia' ),
					__( 'Block long-press callouts and reduce mobile copy gestures', 'kripanov-anticopia' ),
					$options
				);
				kripanov_anticopia_render_checkbox_row(
					'disable_print',
					__( 'Printing', 'kripanov-anticopia' ),
					__( 'Block Ctrl/Cmd+P and hide content when printing', 'kripanov-anticopia' ),
					$options
				);
				?>
			</table>

			<h2 class="title"><?php esc_html_e( 'Notice message', 'kripanov-anticopia' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				kripanov_anticopia_render_checkbox_row(
					'show_message',
					__( 'Show notice', 'kripanov-anticopia' ),
					__( 'Display a notification when the visitor tries to copy content', 'kripanov-anticopia' ),
					$options
				);
				?>
				<tr>
					<th scope="row">
						<label for="kripanov_anticopia_custom_message"><?php esc_html_e( 'Notice text', 'kripanov-anticopia' ); ?></label>
					</th>
					<td>
						<input type="text" id="kripanov_anticopia_custom_message" class="regular-text" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[custom_message]" value="<?php echo esc_attr( $options['custom_message'] ); ?>" />
						<p class="description"><?php esc_html_e( 'Briefly displayed when the visitor tries to copy content.', 'kripanov-anticopia' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="kripanov_anticopia_clipboard_text"><?php esc_html_e( 'Clipboard replacement text', 'kripanov-anticopia' ); ?></label>
					</th>
					<td>
						<input type="text" id="kripanov_anticopia_clipboard_text" class="regular-text" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[clipboard_text]" value="<?php echo esc_attr( $options['clipboard_text'] ); ?>" />
						<p class="description"><?php esc_html_e( 'Text written to the clipboard when a copy attempt is blocked (if clipboard poison is enabled).', 'kripanov-anticopia' ); ?></p>
					</td>
				</tr>
			</table>

			<?php submit_button( __( 'Save changes', 'kripanov-anticopia' ) ); ?>
		</form>

		<div class="card" style="max-width:780px;margin-top:20px;">
			<h2><?php esc_html_e( 'Important notice', 'kripanov-anticopia' ); ?></h2>
			<p>
				<?php esc_html_e( 'These protections significantly hinder content copying by average users and simple bots; however, no client-side method provides absolute protection. A technically skilled user can disable JavaScript or use advanced tools.', 'kripanov-anticopia' ); ?>
			</p>
		</div>
	</div>
	<?php
}
