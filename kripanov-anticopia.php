<?php
/**
 * Plugin Name:       Kripanov Anticopia
 * Description:       Anti-copy protection for WordPress. Disables right-click, keyboard shortcuts (copy, paste, cut, save, print), content selection, image dragging and inspection tools (DevTools) to prevent content theft and web scraping.
 * Version:           1.0.1
 * Requires at least: 6.3
 * Tested up to:      7.0
 * Requires PHP:      7.4
 * Author:            Kripanov
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kripanov-anticopia
 *
 * @package KripanovAnticopia
 *
 * Kripanov Anticopia is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * Kripanov Anticopia is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Kripanov Anticopia. If not, see https://www.gnu.org/licenses/gpl-2.0.html.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'KRIPANOV_ANTICOPIA_VERSION', '1.0.1' );
define( 'KRIPANOV_ANTICOPIA_FILE', __FILE__ );
define( 'KRIPANOV_ANTICOPIA_DIR', plugin_dir_path( __FILE__ ) );
define( 'KRIPANOV_ANTICOPIA_URL', plugin_dir_url( __FILE__ ) );
define( 'KRIPANOV_ANTICOPIA_BASENAME', plugin_basename( __FILE__ ) );
define( 'KRIPANOV_ANTICOPIA_OPTION', 'kripanov_anticopia_settings' );

/**
 * Returns the default plugin options.
 *
 * @since 1.0.0
 * @return array<string, mixed>
 */
function kripanov_anticopia_default_options() {
    return array(
        'enabled'            => 1,
        'disable_rightclick' => 1,
        'disable_selection'  => 1,
        'disable_copy'       => 1,
        'disable_cut'        => 1,
        'disable_paste'      => 1,
        'disable_shortcuts'  => 1,
        'disable_devtools'   => 1,
        'disable_dragimg'    => 1,
        'disable_print'      => 1,
        'exclude_admins'     => 1,
        'show_message'       => 1,
        'custom_message'     => __( 'Protected content. Copying is not allowed.', 'kripanov-anticopia' ),
    );
}

/**
 * Gets saved options merged with defaults.
 *
 * @since 1.0.0
 * @return array<string, mixed>
 */
function kripanov_anticopia_get_options() {
    $saved = get_option( KRIPANOV_ANTICOPIA_OPTION, array() );
    if ( ! is_array( $saved ) ) {
        $saved = array();
    }
    return wp_parse_args( $saved, kripanov_anticopia_default_options() );
}

/**
 * Plugin activation: sets default options if none exist.
 *
 * @since 1.0.0
 * @return void
 */
function kripanov_anticopia_activate() {
    if ( false === get_option( KRIPANOV_ANTICOPIA_OPTION ) ) {
        add_option( KRIPANOV_ANTICOPIA_OPTION, kripanov_anticopia_default_options() );
    }
}
register_activation_hook( __FILE__, 'kripanov_anticopia_activate' );

/**
 * Determines whether the anti-copy protection should be applied to the current request.
 *
 * @since 1.0.0
 * @return bool
 */
function kripanov_anticopia_should_apply() {
    $options = kripanov_anticopia_get_options();

    if ( empty( $options['enabled'] ) ) {
        return false;
    }

    if ( is_admin() ) {
        return false;
    }

    if ( ! empty( $options['exclude_admins'] ) && current_user_can( 'manage_options' ) ) {
        return false;
    }

    return true;
}

/**
 * Enqueues frontend scripts and styles.
 *
 * @since 1.0.0
 * @return void
 */
function kripanov_anticopia_enqueue_assets() {
    if ( ! kripanov_anticopia_should_apply() ) {
        return;
    }

    $options = kripanov_anticopia_get_options();

    wp_enqueue_style(
        'kripanov-anticopia',
        KRIPANOV_ANTICOPIA_URL . 'assets/css/anticopia.css',
        array(),
        KRIPANOV_ANTICOPIA_VERSION
    );

    wp_enqueue_script(
        'kripanov-anticopia',
        KRIPANOV_ANTICOPIA_URL . 'assets/js/anticopia.js',
        array(),
        KRIPANOV_ANTICOPIA_VERSION,
        array(
            'in_footer' => true,
            'strategy'  => 'defer',
        )
    );

    $js_options = array(
        'disableRightClick' => ! empty( $options['disable_rightclick'] ),
        'disableSelection'  => ! empty( $options['disable_selection'] ),
        'disableCopy'       => ! empty( $options['disable_copy'] ),
        'disableCut'        => ! empty( $options['disable_cut'] ),
        'disablePaste'      => ! empty( $options['disable_paste'] ),
        'disableShortcuts'  => ! empty( $options['disable_shortcuts'] ),
        'disableDevtools'   => ! empty( $options['disable_devtools'] ),
        'disableDragImg'    => ! empty( $options['disable_dragimg'] ),
        'disablePrint'      => ! empty( $options['disable_print'] ),
        'showMessage'       => ! empty( $options['show_message'] ),
        'customMessage'     => wp_kses_post( (string) $options['custom_message'] ),
    );

    wp_add_inline_script(
        'kripanov-anticopia',
        'window.KripanovAnticopia = ' . wp_json_encode( $js_options ) . ';',
        'before'
    );
}
add_action( 'wp_enqueue_scripts', 'kripanov_anticopia_enqueue_assets' );

/**
 * Adds body classes so the CSS selectors can react to configuration.
 *
 * @since 1.0.0
 * @param array<int, string> $classes Existing body classes.
 * @return array<int, string>
 */
function kripanov_anticopia_body_class( $classes ) {
    if ( ! kripanov_anticopia_should_apply() ) {
        return $classes;
    }

    $options = kripanov_anticopia_get_options();

    if ( ! empty( $options['disable_selection'] ) ) {
        $classes[] = 'anticopia-no-select';
    }
    if ( ! empty( $options['disable_dragimg'] ) ) {
        $classes[] = 'anticopia-no-drag';
    }
    if ( ! empty( $options['disable_print'] ) ) {
        $classes[] = 'anticopia-no-print';
    }

    return $classes;
}
add_filter( 'body_class', 'kripanov_anticopia_body_class' );

/**
 * Loads the admin settings page.
 */
if ( is_admin() ) {
    require_once KRIPANOV_ANTICOPIA_DIR . 'admin/settings.php';
}

/**
 * Adds a "Settings" link in the plugins list.
 *
 * @since 1.0.0
 * @param array<string, string> $links Existing plugin action links.
 * @return array<string, string>
 */
function kripanov_anticopia_action_links( $links ) {
    $settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=kripanov-anticopia' ) ) . '">' . esc_html__( 'Settings', 'kripanov-anticopia' ) . '</a>';
    array_unshift( $links, $settings_link );
    return $links;
}
add_filter( 'plugin_action_links_' . KRIPANOV_ANTICOPIA_BASENAME, 'kripanov_anticopia_action_links' );
