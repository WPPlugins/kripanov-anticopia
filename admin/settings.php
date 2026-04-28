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

    return $output;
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
        <p><?php esc_html_e( 'Protect your content from theft and web scraping by disabling right-click, selection, copy, paste, keyboard shortcuts and browser inspection tools.', 'kripanov-anticopia' ); ?></p>

        <form action="options.php" method="post">
            <?php settings_fields( 'kripanov_anticopia_group' ); ?>

            <h2 class="title"><?php esc_html_e( 'General status', 'kripanov-anticopia' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Enable protection', 'kripanov-anticopia' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[enabled]" value="1" <?php checked( 1, $options['enabled'] ); ?> />
                            <?php esc_html_e( 'Enable anti-copy protection on the site', 'kripanov-anticopia' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Exclude administrators', 'kripanov-anticopia' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[exclude_admins]" value="1" <?php checked( 1, $options['exclude_admins'] ); ?> />
                            <?php esc_html_e( 'Do not apply the protection to users with administrator privileges', 'kripanov-anticopia' ); ?>
                        </label>
                    </td>
                </tr>
            </table>

            <h2 class="title"><?php esc_html_e( 'Protections', 'kripanov-anticopia' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Right-click', 'kripanov-anticopia' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[disable_rightclick]" value="1" <?php checked( 1, $options['disable_rightclick'] ); ?> />
                            <?php esc_html_e( 'Disable the right-click context menu', 'kripanov-anticopia' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Content selection', 'kripanov-anticopia' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[disable_selection]" value="1" <?php checked( 1, $options['disable_selection'] ); ?> />
                            <?php esc_html_e( 'Prevent text selection', 'kripanov-anticopia' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Copy', 'kripanov-anticopia' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[disable_copy]" value="1" <?php checked( 1, $options['disable_copy'] ); ?> />
                            <?php esc_html_e( 'Block the copy action', 'kripanov-anticopia' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Cut', 'kripanov-anticopia' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[disable_cut]" value="1" <?php checked( 1, $options['disable_cut'] ); ?> />
                            <?php esc_html_e( 'Block the cut action', 'kripanov-anticopia' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Paste', 'kripanov-anticopia' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[disable_paste]" value="1" <?php checked( 1, $options['disable_paste'] ); ?> />
                            <?php esc_html_e( 'Block the paste action outside form fields', 'kripanov-anticopia' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Keyboard shortcuts', 'kripanov-anticopia' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[disable_shortcuts]" value="1" <?php checked( 1, $options['disable_shortcuts'] ); ?> />
                            <?php esc_html_e( 'Disable Ctrl+C, Ctrl+X, Ctrl+V, Ctrl+A and Ctrl+S', 'kripanov-anticopia' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Inspection tools', 'kripanov-anticopia' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[disable_devtools]" value="1" <?php checked( 1, $options['disable_devtools'] ); ?> />
                            <?php esc_html_e( 'Block F12, Ctrl+Shift+I/J/C/K and Ctrl+U (view source)', 'kripanov-anticopia' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Image dragging', 'kripanov-anticopia' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[disable_dragimg]" value="1" <?php checked( 1, $options['disable_dragimg'] ); ?> />
                            <?php esc_html_e( 'Prevent dragging and saving of images', 'kripanov-anticopia' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Printing', 'kripanov-anticopia' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[disable_print]" value="1" <?php checked( 1, $options['disable_print'] ); ?> />
                            <?php esc_html_e( 'Block Ctrl+P and hide content when printing', 'kripanov-anticopia' ); ?>
                        </label>
                    </td>
                </tr>
            </table>

            <h2 class="title"><?php esc_html_e( 'Notice message', 'kripanov-anticopia' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Show notice', 'kripanov-anticopia' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[show_message]" value="1" <?php checked( 1, $options['show_message'] ); ?> />
                            <?php esc_html_e( 'Display a notification when the visitor tries to copy content', 'kripanov-anticopia' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="kripanov_anticopia_custom_message"><?php esc_html_e( 'Notice text', 'kripanov-anticopia' ); ?></label>
                    </th>
                    <td>
                        <input type="text" id="kripanov_anticopia_custom_message" class="regular-text" name="<?php echo esc_attr( KRIPANOV_ANTICOPIA_OPTION ); ?>[custom_message]" value="<?php echo esc_attr( $options['custom_message'] ); ?>" />
                        <p class="description"><?php esc_html_e( 'Briefly displayed when the visitor tries to copy content.', 'kripanov-anticopia' ); ?></p>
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
