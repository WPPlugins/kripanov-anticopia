<?php
/**
 * Text watermark for featured and post content images.
 *
 * Modes: CSS overlay, burned file copies, or both (burned wins for pixels;
 * overlay is skipped when burned is on to avoid a double mark).
 *
 * @package KripanovAnticopia
 * @since   1.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once KRIPANOV_ANTICOPIA_DIR . 'includes/watermark-burn.php';

/**
 * Allowed watermark positions.
 *
 * @since 1.2.0
 * @return array<string, string>
 */
function kripanov_anticopia_watermark_positions() {
	return array(
		'top-left'     => __( 'Top left', 'kripanov-anticopia' ),
		'top-right'    => __( 'Top right', 'kripanov-anticopia' ),
		'center'       => __( 'Center', 'kripanov-anticopia' ),
		'bottom-left'  => __( 'Bottom left', 'kripanov-anticopia' ),
		'bottom-right' => __( 'Bottom right', 'kripanov-anticopia' ),
	);
}

/**
 * Allowed watermark size presets (font-size in px).
 *
 * @since 1.2.0
 * @return array<string, int>
 */
function kripanov_anticopia_watermark_size_map() {
	return array(
		'small'  => 12,
		'medium' => 16,
		'large'  => 22,
		'xlarge' => 30,
	);
}

/**
 * Whether overlay watermark mode should be used.
 *
 * @since 1.3.0
 * @param array<string, mixed>|null $options Options.
 * @return bool
 */
function kripanov_anticopia_watermark_is_overlay( $options = null ) {
	if ( null === $options ) {
		$options = kripanov_anticopia_get_options();
	}

	if ( empty( $options['watermark_enabled'] ) ) {
		return false;
	}

	// If burned is on, skip CSS overlay to avoid stacking two marks.
	if ( kripanov_anticopia_watermark_is_burned( $options ) ) {
		return false;
	}

	return ! empty( $options['watermark_overlay'] );
}

/**
 * Collects category slugs and IDs for a post, including ancestor categories.
 *
 * @since 1.3.0
 * @param int $post_id Post ID.
 * @return array{slugs:array<int,string>,ids:array<int,int>}
 */
function kripanov_anticopia_post_category_tokens( $post_id ) {
	$out = array(
		'slugs' => array(),
		'ids'   => array(),
	);

	$post_id = absint( $post_id );
	if ( ! $post_id ) {
		return $out;
	}

	$terms = get_the_terms( $post_id, 'category' );
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return $out;
	}

	foreach ( $terms as $term ) {
		$out['slugs'][] = (string) $term->slug;
		$out['ids'][]   = (int) $term->term_id;

		$ancestors = get_ancestors( (int) $term->term_id, 'category' );
		foreach ( $ancestors as $ancestor_id ) {
			$ancestor = get_term( (int) $ancestor_id, 'category' );
			if ( $ancestor && ! is_wp_error( $ancestor ) ) {
				$out['slugs'][] = (string) $ancestor->slug;
				$out['ids'][]   = (int) $ancestor->term_id;
			}
		}
	}

	$out['slugs'] = array_values( array_unique( $out['slugs'] ) );
	$out['ids']   = array_values( array_unique( array_map( 'intval', $out['ids'] ) ) );

	return $out;
}

/**
 * Whether watermark should be skipped for a post (excluded category/subcategory).
 *
 * Matches category slugs or term IDs. Excluding a parent also skips posts in its children
 * because ancestor slugs/IDs of the post are checked (and vice versa when excluding a child slug).
 *
 * @since 1.3.0
 * @param int|null $post_id Post ID (defaults to current).
 * @return bool True = do NOT apply watermark.
 */
function kripanov_anticopia_post_excludes_watermark( $post_id = null ) {
	$options = kripanov_anticopia_get_options();
	$list    = kripanov_anticopia_parse_list( (string) $options['watermark_exclude_categories'] );
	if ( empty( $list ) ) {
		return false;
	}

	if ( null === $post_id ) {
		$post_id = get_the_ID();
	}
	$post_id = absint( $post_id );
	if ( ! $post_id ) {
		return false;
	}

	$tokens = kripanov_anticopia_post_category_tokens( $post_id );
	if ( empty( $tokens['slugs'] ) && empty( $tokens['ids'] ) ) {
		return false;
	}

	foreach ( $list as $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			continue;
		}

		// Numeric term ID.
		if ( ctype_digit( $raw ) ) {
			if ( in_array( (int) $raw, $tokens['ids'], true ) ) {
				return true;
			}
			continue;
		}

		$slug = sanitize_title( $raw );
		if ( $slug && in_array( $slug, $tokens['slugs'], true ) ) {
			return true;
		}

		// Also allow matching by category name (case-insensitive).
		foreach ( $tokens['ids'] as $term_id ) {
			$term = get_term( $term_id, 'category' );
			if ( $term && ! is_wp_error( $term ) && 0 === strcasecmp( $term->name, $raw ) ) {
				return true;
			}
		}
	}

	return false;
}

/**
 * Whether watermark rendering should run for the current request/post.
 *
 * @since 1.2.0
 * @param int|null $post_id Optional post ID for category checks.
 * @return bool
 */
function kripanov_anticopia_watermark_should_apply( $post_id = null ) {
	if ( ! kripanov_anticopia_should_apply() ) {
		return false;
	}

	$options = kripanov_anticopia_get_options();
	if ( empty( $options['watermark_enabled'] ) ) {
		return false;
	}

	if ( empty( $options['watermark_featured'] ) && empty( $options['watermark_content'] ) ) {
		return false;
	}

	$has_burned  = ! empty( $options['watermark_burned'] );
	$has_overlay = ! empty( $options['watermark_overlay'] );
	if ( ! $has_burned && ! $has_overlay ) {
		return false;
	}

	if ( kripanov_anticopia_post_excludes_watermark( $post_id ) ) {
		return false;
	}

	return true;
}

/**
 * Resolves watermark font size in pixels.
 *
 * @since 1.2.0
 * @param array<string, mixed> $options Plugin options.
 * @return int
 */
function kripanov_anticopia_watermark_font_size( $options ) {
	$map  = kripanov_anticopia_watermark_size_map();
	$size = isset( $options['watermark_size'] ) ? (string) $options['watermark_size'] : 'medium';

	if ( isset( $map[ $size ] ) ) {
		return (int) $map[ $size ];
	}

	$custom = absint( $size );
	if ( $custom >= 8 && $custom <= 72 ) {
		return $custom;
	}

	return 16;
}

/**
 * Normalizes a watermark position slug.
 *
 * @since 1.2.0
 * @param string $position Raw position.
 * @return string
 */
function kripanov_anticopia_watermark_normalize_position( $position ) {
	$positions = kripanov_anticopia_watermark_positions();
	$position  = sanitize_key( (string) $position );

	if ( isset( $positions[ $position ] ) ) {
		return $position;
	}

	return 'bottom-right';
}

/**
 * Builds the watermark label markup (overlay mode).
 *
 * @since 1.2.0
 * @param array<string, mixed> $options Plugin options.
 * @return string
 */
function kripanov_anticopia_watermark_label_html( $options ) {
	$text = kripanov_anticopia_watermark_resolved_text( $options );

	return '<span class="anticopia-wm__label" aria-hidden="true">' . esc_html( $text ) . '</span>';
}

/**
 * Wraps an image HTML string with the watermark container (overlay mode).
 *
 * @since 1.2.0
 * @param string               $html     Image HTML.
 * @param string               $context  Context: featured|content.
 * @param array<string, mixed> $options  Plugin options.
 * @return string
 */
function kripanov_anticopia_watermark_wrap_html( $html, $context, $options ) {
	$html = (string) $html;
	if ( '' === trim( $html ) ) {
		return $html;
	}

	if ( false !== strpos( $html, 'anticopia-wm' ) ) {
		return $html;
	}

	if ( ! preg_match( '/<img\b/i', $html ) ) {
		return $html;
	}

	$pos_key  = ( 'featured' === $context ) ? 'watermark_position_featured' : 'watermark_position_content';
	$position = kripanov_anticopia_watermark_normalize_position(
		isset( $options[ $pos_key ] ) ? (string) $options[ $pos_key ] : 'bottom-right'
	);

	$classes = array(
		'anticopia-wm',
		'anticopia-wm--' . $context,
		'anticopia-wm--' . $position,
	);

	return sprintf(
		'<span class="%1$s">%2$s%3$s</span>',
		esc_attr( implode( ' ', $classes ) ),
		$html,
		kripanov_anticopia_watermark_label_html( $options )
	);
}

/**
 * Applies the active watermark mode to an image HTML fragment.
 *
 * @since 1.3.0
 * @param string               $html       Image or thumbnail HTML.
 * @param string               $context    featured|content.
 * @param array<string, mixed> $options    Options.
 * @param int                  $attachment Forced attachment ID.
 * @return string
 */
function kripanov_anticopia_watermark_apply_to_html( $html, $context, $options, $attachment = 0 ) {
	if ( kripanov_anticopia_watermark_is_burned( $options ) ) {
		if ( preg_match( '/<img\b[^>]*>/i', $html ) ) {
			$replaced = preg_replace_callback(
				'/<img\b[^>]*>/i',
				static function ( $m ) use ( $options, $context, $attachment ) {
					return kripanov_anticopia_burn_replace_img_tag( $m[0], $options, $context, $attachment );
				},
				$html
			);
			if ( null !== $replaced ) {
				$html = $replaced;
			}
		}
		return $html;
	}

	if ( kripanov_anticopia_watermark_is_overlay( $options ) ) {
		return kripanov_anticopia_watermark_wrap_html( $html, $context, $options );
	}

	return $html;
}

/**
 * Adds watermark to the featured image HTML.
 *
 * @since 1.2.0
 * @param string         $html              The post thumbnail HTML.
 * @param int            $post_id           Post ID.
 * @param int            $post_thumbnail_id Attachment ID.
 * @param string|int[]   $size              Size.
 * @param string|array   $attr              Attributes.
 * @return string
 */
function kripanov_anticopia_watermark_featured( $html, $post_id = 0, $post_thumbnail_id = 0, $size = '', $attr = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
	if ( ! kripanov_anticopia_watermark_should_apply( $post_id ) ) {
		return $html;
	}

	$options = kripanov_anticopia_get_options();
	if ( empty( $options['watermark_featured'] ) ) {
		return $html;
	}

	$attachment_id = absint( $post_thumbnail_id );
	if ( ! $attachment_id ) {
		$attachment_id = (int) get_post_thumbnail_id( $post_id ? (int) $post_id : null );
	}

	return kripanov_anticopia_watermark_apply_to_html( $html, 'featured', $options, $attachment_id );
}
add_filter( 'post_thumbnail_html', 'kripanov_anticopia_watermark_featured', 20, 5 );

/**
 * Adds watermark to images inside post/page content.
 *
 * @since 1.2.0
 * @param string $content Post content.
 * @return string
 */
function kripanov_anticopia_watermark_content( $content ) {
	$post_id = get_the_ID();
	if ( ! kripanov_anticopia_watermark_should_apply( $post_id ) ) {
		return $content;
	}

	$options = kripanov_anticopia_get_options();
	if ( empty( $options['watermark_content'] ) ) {
		return $content;
	}

	if ( ! is_string( $content ) || false === stripos( $content, '<img' ) ) {
		return $content;
	}

	if ( is_feed() ) {
		return $content;
	}

	$burned = kripanov_anticopia_watermark_is_burned( $options );

	$replaced = preg_replace_callback(
		'/(<span\b[^>]*\banticopia-wm\b[^>]*>\s*)?(<img\b[^>]*>)/i',
		static function ( $matches ) use ( $options, $burned ) {
			if ( ! empty( $matches[1] ) ) {
				return $matches[0];
			}

			$img = $matches[2];

			if ( preg_match( '/\b(?:width|height)\s*=\s*[\'"]?1[\'"]?/i', $img ) ) {
				return $img;
			}

			if ( $burned ) {
				return kripanov_anticopia_burn_replace_img_tag( $img, $options, 'content' );
			}

			return kripanov_anticopia_watermark_wrap_html( $img, 'content', $options );
		},
		$content
	);

	return ( null === $replaced ) ? $content : $replaced;
}
add_filter( 'the_content', 'kripanov_anticopia_watermark_content', 18 );

// Elementor renders its own content pipeline (works across Elementor 2.x–3.x).
add_filter( 'elementor/frontend/the_content', 'kripanov_anticopia_watermark_content', 18 );

// Divi sometimes exposes layout HTML through this filter when available.
add_filter( 'et_builder_render_layout', 'kripanov_anticopia_watermark_content', 18 );

/**
 * Elementor widget HTML (images outside the_content, Theme Builder, loops).
 *
 * @since 1.4.0
 * @param string                 $widget_content Widget HTML.
 * @param \Elementor\Widget_Base $widget         Widget instance.
 * @return string
 */
function kripanov_anticopia_elementor_widget_content( $widget_content, $widget = null ) {
	if ( ! is_string( $widget_content ) || '' === $widget_content ) {
		return $widget_content;
	}
	if ( false === stripos( $widget_content, '<img' ) ) {
		return $widget_content;
	}

	$options = kripanov_anticopia_get_options();
	if ( empty( $options['watermark_enabled'] ) ) {
		return $widget_content;
	}

	$post_id = get_the_ID();
	if ( ! kripanov_anticopia_watermark_should_apply( $post_id ) ) {
		return $widget_content;
	}

	$name = '';
	if ( is_object( $widget ) && method_exists( $widget, 'get_name' ) ) {
		$name = (string) $widget->get_name();
	}

	$featured_widgets = array(
		'theme-post-featured-image',
		'post-featured-image',
	);
	$is_featured = in_array( $name, $featured_widgets, true );

	if ( $is_featured && empty( $options['watermark_featured'] ) ) {
		return $widget_content;
	}
	if ( ! $is_featured && empty( $options['watermark_content'] ) ) {
		return $widget_content;
	}

	// Prefer DOM applicator for layout safety; only burn URLs server-side here.
	if ( ! kripanov_anticopia_watermark_is_burned( $options ) ) {
		return $widget_content;
	}

	$context = $is_featured ? 'featured' : 'content';
	$replaced = preg_replace_callback(
		'/<img\b[^>]*>/i',
		static function ( $matches ) use ( $options, $context ) {
			return kripanov_anticopia_burn_replace_img_tag( $matches[0], $options, $context );
		},
		$widget_content
	);

	return ( null === $replaced ) ? $widget_content : $replaced;
}
add_filter( 'elementor/widget/render_content', 'kripanov_anticopia_elementor_widget_content', 20, 2 );

/**
 * Inline CSS variables for overlay watermark mode.
 *
 * @since 1.2.0
 * @return void
 */
function kripanov_anticopia_watermark_enqueue_css() {
	if ( ! kripanov_anticopia_should_apply() ) {
		return;
	}

	$options = kripanov_anticopia_get_options();
	if ( empty( $options['watermark_enabled'] ) ) {
		return;
	}

	// Overlay CSS is also required by the DOM applicator (Newspaper / tagDiv).
	if ( empty( $options['watermark_overlay'] ) && empty( $options['watermark_burned'] ) ) {
		return;
	}

	// Burned-only still benefits from wrapper layout helpers when JS wraps elements.
	$opacity = isset( $options['watermark_opacity'] ) ? (int) $options['watermark_opacity'] : 35;
	$opacity = max( 5, min( 95, $opacity ) );
	$font_px = kripanov_anticopia_watermark_font_size( $options );
	$css_op  = round( $opacity / 100, 2 );

	$css = sprintf(
		':root{--anticopia-wm-opacity:%1$s;--anticopia-wm-size:%2$dpx;}',
		esc_attr( (string) $css_op ),
		(int) $font_px
	);

	// Hide overlay label when only burned mode is active.
	if ( empty( $options['watermark_overlay'] ) || ! empty( $options['watermark_burned'] ) ) {
		$css .= '.anticopia-wm__label{display:none!important;}';
	}

	wp_add_inline_style( 'kripanov-anticopia', $css );
}
add_action( 'wp_enqueue_scripts', 'kripanov_anticopia_watermark_enqueue_css', 20 );

/**
 * JS config for the DOM watermark applicator.
 *
 * @since 1.3.2
 * @param array<string, mixed> $options Options.
 * @return array<string, mixed>
 */
function kripanov_anticopia_watermark_js_config( $options ) {
	$skip_page = false;
	if ( is_singular() ) {
		$skip_page = kripanov_anticopia_post_excludes_watermark( get_queried_object_id() );
	}

	return array(
		'enabled'           => ! empty( $options['watermark_enabled'] ),
		'overlay'           => ! empty( $options['watermark_overlay'] ),
		'burned'            => ! empty( $options['watermark_burned'] ),
		'featured'          => ! empty( $options['watermark_featured'] ),
		'content'           => ! empty( $options['watermark_content'] ),
		'text'              => kripanov_anticopia_watermark_resolved_text( $options ),
		'positionFeatured'  => kripanov_anticopia_watermark_normalize_position(
			isset( $options['watermark_position_featured'] ) ? (string) $options['watermark_position_featured'] : 'bottom-right'
		),
		'positionContent'   => kripanov_anticopia_watermark_normalize_position(
			isset( $options['watermark_position_content'] ) ? (string) $options['watermark_position_content'] : 'bottom-right'
		),
		'skipPage'          => $skip_page,
		'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
	);
}

/**
 * Marks excluded posts so the DOM applicator can skip their thumbs in loops.
 *
 * @since 1.3.2
 * @param array<int, string> $classes Post classes.
 * @param array<int, string> $class   Additional classes.
 * @param int                $post_id Post ID.
 * @return array<int, string>
 */
function kripanov_anticopia_watermark_post_class( $classes, $class, $post_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
	if ( kripanov_anticopia_post_excludes_watermark( (int) $post_id ) ) {
		$classes[] = 'anticopia-wm-skip';
	}
	return $classes;
}
add_filter( 'post_class', 'kripanov_anticopia_watermark_post_class', 20, 3 );

/**
 * Newspaper / tagDiv Composer: mark excluded module cards.
 *
 * @since 1.3.2
 * @param array<int, string> $classes Module classes.
 * @param WP_Post|object     $post    Post object.
 * @return array<int, string>
 */
function kripanov_anticopia_watermark_td_module_class( $classes, $post ) {
	$post_id = 0;
	if ( is_object( $post ) && isset( $post->ID ) ) {
		$post_id = (int) $post->ID;
	}
	if ( $post_id && kripanov_anticopia_post_excludes_watermark( $post_id ) ) {
		$classes[] = 'anticopia-wm-skip';
	}
	return $classes;
}
add_filter( 'td_composer_module_exclusive_class', 'kripanov_anticopia_watermark_td_module_class', 20, 2 );

/**
 * AJAX: return / redirect to a burned watermark copy for a media URL.
 *
 * @since 1.3.2
 * @return void
 */
function kripanov_anticopia_ajax_watermark() {
	if ( ! kripanov_anticopia_should_apply() ) {
		status_header( 403 );
		exit;
	}

	$options = kripanov_anticopia_get_options();
	if ( empty( $options['watermark_enabled'] ) || empty( $options['watermark_burned'] ) ) {
		status_header( 404 );
		exit;
	}

	$src = isset( $_GET['src'] ) ? esc_url_raw( wp_unslash( (string) $_GET['src'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$ctx = isset( $_GET['ctx'] ) ? sanitize_key( wp_unslash( (string) $_GET['ctx'] ) ) : 'content'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! in_array( $ctx, array( 'featured', 'content' ), true ) ) {
		$ctx = 'content';
	}

	if ( '' === $src ) {
		status_header( 400 );
		exit;
	}

	$upload = wp_upload_dir();
	$base   = trailingslashit( (string) $upload['baseurl'] );
	if ( 0 !== strpos( $src, $base ) && 0 !== strpos( $src, set_url_scheme( $base, 'http' ) ) && 0 !== strpos( $src, set_url_scheme( $base, 'https' ) ) ) {
		status_header( 403 );
		exit;
	}

	$attachment_id = kripanov_anticopia_url_to_attachment_id( $src );
	if ( ! $attachment_id ) {
		// Fallback: burn from filesystem path mapped from uploads URL.
		$path = str_replace(
			array( $upload['baseurl'], set_url_scheme( $upload['baseurl'], 'http' ), set_url_scheme( $upload['baseurl'], 'https' ) ),
			$upload['basedir'],
			strtok( $src, '?' )
		);
		$path = wp_normalize_path( $path );
		if ( ! is_readable( $path ) ) {
			status_header( 404 );
			exit;
		}
		$hint = 'url-' . substr( md5( $src ), 0, 12 );
		$dest = kripanov_anticopia_ensure_burned_file( $path, $options, $ctx, $hint );
		if ( is_wp_error( $dest ) ) {
			status_header( 500 );
			exit;
		}
		$cache_key = kripanov_anticopia_watermark_cache_key( $options, $ctx );
		$wm_url    = kripanov_anticopia_watermark_cache_url( $cache_key, basename( $dest ) );
		wp_safe_redirect( $wm_url, 302 );
		exit;
	}

	$size = 'full';
	if ( preg_match( '/-(\d+)x(\d+)(?=\.[a-z]{3,4})/i', $src, $sm ) ) {
		$size = array( (int) $sm[1], (int) $sm[2] );
	}

	$wm_url = kripanov_anticopia_get_burned_attachment_url( $attachment_id, $size, $options, $ctx );
	if ( ! $wm_url ) {
		status_header( 500 );
		exit;
	}

	wp_safe_redirect( $wm_url, 302 );
	exit;
}
add_action( 'wp_ajax_kripanov_anticopia_wm', 'kripanov_anticopia_ajax_watermark' );
add_action( 'wp_ajax_nopriv_kripanov_anticopia_wm', 'kripanov_anticopia_ajax_watermark' );
