<?php
/**
 * Burned (file) watermark generation and URL rewriting.
 *
 * Creates cached copies under uploads/kripanov-anticopia-wm/ — originals are never modified.
 *
 * @package KripanovAnticopia
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether burned watermark mode is active.
 *
 * @since 1.3.0
 * @param array<string, mixed>|null $options Options.
 * @return bool
 */
function kripanov_anticopia_watermark_is_burned( $options = null ) {
	if ( null === $options ) {
		$options = kripanov_anticopia_get_options();
	}
	return ! empty( $options['watermark_enabled'] ) && ! empty( $options['watermark_burned'] );
}

/**
 * Resolved watermark text.
 *
 * @since 1.3.0
 * @param array<string, mixed> $options Options.
 * @return string
 */
function kripanov_anticopia_watermark_resolved_text( $options ) {
	$text = isset( $options['watermark_text'] ) ? trim( (string) $options['watermark_text'] ) : '';
	if ( '' === $text ) {
		$text = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	}
	return $text;
}

/**
 * Hash of watermark settings (invalidates cache when options change).
 *
 * @since 1.3.0
 * @param array<string, mixed> $options Options.
 * @param string               $context featured|content.
 * @return string
 */
function kripanov_anticopia_watermark_cache_key( $options, $context ) {
	$pos_key = ( 'featured' === $context ) ? 'watermark_position_featured' : 'watermark_position_content';

	$payload = array(
		'text'     => kripanov_anticopia_watermark_resolved_text( $options ),
		'opacity'  => (int) $options['watermark_opacity'],
		'size'     => (string) $options['watermark_size'],
		'position' => kripanov_anticopia_watermark_normalize_position(
			isset( $options[ $pos_key ] ) ? (string) $options[ $pos_key ] : 'bottom-right'
		),
		'context'  => $context,
		'v'        => '1.3.0',
	);

	return substr( md5( wp_json_encode( $payload ) ), 0, 12 );
}

/**
 * Absolute path to the watermark cache directory for a given key.
 *
 * @since 1.3.0
 * @param string $cache_key Cache key.
 * @return string
 */
function kripanov_anticopia_watermark_cache_dir( $cache_key ) {
	$upload = wp_upload_dir();
	$dir    = trailingslashit( $upload['basedir'] ) . 'kripanov-anticopia-wm/' . sanitize_file_name( $cache_key );

	if ( ! wp_mkdir_p( $dir ) ) {
		return '';
	}

	// Discourage direct listing.
	$index = trailingslashit( $dir ) . 'index.php';
	if ( ! file_exists( $index ) ) {
		file_put_contents( $index, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	return $dir;
}

/**
 * Public URL for a cached watermark file.
 *
 * @since 1.3.0
 * @param string $cache_key Cache key.
 * @param string $filename  File name.
 * @return string
 */
function kripanov_anticopia_watermark_cache_url( $cache_key, $filename ) {
	$upload = wp_upload_dir();
	return trailingslashit( $upload['baseurl'] ) . 'kripanov-anticopia-wm/' . rawurlencode( $cache_key ) . '/' . rawurlencode( $filename );
}

/**
 * Finds a usable TTF font path for GD.
 *
 * @since 1.3.0
 * @return string Empty if none found.
 */
function kripanov_anticopia_watermark_font_path() {
	$candidates = array(
		KRIPANOV_ANTICOPIA_DIR . 'assets/fonts/DejaVuSans.ttf',
		'C:/Windows/Fonts/arial.ttf',
		'C:/Windows/Fonts/segoeui.ttf',
		'/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
		'/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
		'/System/Library/Fonts/Supplemental/Arial.ttf',
		'/Library/Fonts/Arial.ttf',
	);

	foreach ( $candidates as $path ) {
		if ( $path && is_readable( $path ) ) {
			return $path;
		}
	}

	return '';
}

/**
 * Calculates watermark draw metrics for an image.
 *
 * @since 1.3.0
 * @param int                  $width   Image width.
 * @param int                  $height  Image height.
 * @param array<string, mixed> $options Options.
 * @param string               $context Context.
 * @return array{text:string,size:int,opacity:int,position:string,x:int,y:int,padding:int}
 */
function kripanov_anticopia_watermark_draw_metrics( $width, $height, $options, $context ) {
	$text     = kripanov_anticopia_watermark_resolved_text( $options );
	$base     = kripanov_anticopia_watermark_font_size( $options );
	// Scale with image so large photos keep a readable mark.
	$size     = (int) max( $base, min( (int) round( $width * 0.035 ), $base * 3 ) );
	$opacity  = max( 5, min( 95, (int) $options['watermark_opacity'] ) );
	$pos_key  = ( 'featured' === $context ) ? 'watermark_position_featured' : 'watermark_position_content';
	$position = kripanov_anticopia_watermark_normalize_position(
		isset( $options[ $pos_key ] ) ? (string) $options[ $pos_key ] : 'bottom-right'
	);
	$padding  = (int) max( 8, round( min( $width, $height ) * 0.03 ) );

	return array(
		'text'     => $text,
		'size'     => $size,
		'opacity'  => $opacity,
		'position' => $position,
		'padding'  => $padding,
		'x'        => 0,
		'y'        => 0,
	);
}

/**
 * Resolves x/y for text given approximate text box size.
 *
 * @since 1.3.0
 * @param array{position:string,padding:int} $metrics Metrics.
 * @param int                                $width   Image width.
 * @param int                                $height  Image height.
 * @param int                                $tw      Text width.
 * @param int                                $th      Text height.
 * @return array{0:int,1:int} x,y (baseline for TTF / top-left for bitmap).
 */
function kripanov_anticopia_watermark_xy( $metrics, $width, $height, $tw, $th ) {
	$pad = (int) $metrics['padding'];
	$pos = $metrics['position'];

	switch ( $pos ) {
		case 'top-left':
			return array( $pad, $pad + $th );
		case 'top-right':
			return array( max( $pad, $width - $tw - $pad ), $pad + $th );
		case 'bottom-left':
			return array( $pad, $height - $pad );
		case 'center':
			return array(
				(int) max( $pad, ( $width - $tw ) / 2 ),
				(int) max( $th, ( $height + $th ) / 2 ),
			);
		case 'bottom-right':
		default:
			return array( max( $pad, $width - $tw - $pad ), $height - $pad );
	}
}

/**
 * Burns watermark with Imagick.
 *
 * @since 1.3.0
 * @param string               $source  Source path.
 * @param string               $dest    Destination path.
 * @param array<string, mixed> $options Options.
 * @param string               $context Context.
 * @return true|WP_Error
 */
function kripanov_anticopia_burn_with_imagick( $source, $dest, $options, $context ) {
	if ( ! class_exists( 'Imagick' ) || ! class_exists( 'ImagickDraw' ) || ! class_exists( 'ImagickPixel' ) ) {
		return new WP_Error( 'no_imagick', 'Imagick not available' );
	}

	try {
		$image = new Imagick( $source );
		$image->setImageColorspace( Imagick::COLORSPACE_SRGB );

		$width  = $image->getImageWidth();
		$height = $image->getImageHeight();
		$m      = kripanov_anticopia_watermark_draw_metrics( $width, $height, $options, $context );

		$draw = new ImagickDraw();
		$font = kripanov_anticopia_watermark_font_path();
		if ( $font ) {
			$draw->setFont( $font );
		}
		$draw->setFontSize( $m['size'] );
		$alpha = max( 0.05, min( 0.95, $m['opacity'] / 100 ) );
		$draw->setFillColor( new ImagickPixel( sprintf( 'rgba(255,255,255,%s)', $alpha ) ) );
		$draw->setStrokeColor( new ImagickPixel( sprintf( 'rgba(0,0,0,%s)', min( 0.85, $alpha + 0.25 ) ) ) );
		$draw->setStrokeWidth( 1 );

		$metrics = $image->queryFontMetrics( $draw, $m['text'] );
		$tw      = isset( $metrics['textWidth'] ) ? (int) $metrics['textWidth'] : (int) ( strlen( $m['text'] ) * $m['size'] * 0.55 );
		$th      = isset( $metrics['textHeight'] ) ? (int) $metrics['textHeight'] : $m['size'];
		list( $x, $y ) = kripanov_anticopia_watermark_xy( $m, $width, $height, $tw, $th );

		$image->annotateImage( $draw, $x, $y, 0, $m['text'] );
		$draw->clear();
		unset( $draw );

		$format = strtolower( $image->getImageFormat() );
		if ( in_array( $format, array( 'jpeg', 'jpg' ), true ) ) {
			$image->setImageCompressionQuality( 85 );
		}

		$image->writeImage( $dest );
		$image->clear();
		unset( $image );

		return true;
	} catch ( Exception $e ) {
		return new WP_Error( 'imagick_fail', $e->getMessage() );
	}
}

/**
 * Burns watermark with GD.
 *
 * @since 1.3.0
 * @param string               $source  Source path.
 * @param string               $dest    Destination path.
 * @param array<string, mixed> $options Options.
 * @param string               $context Context.
 * @return true|WP_Error
 */
function kripanov_anticopia_burn_with_gd( $source, $dest, $options, $context ) {
	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return new WP_Error( 'no_gd', 'GD not available' );
	}

	$info = @getimagesize( $source ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	if ( ! $info ) {
		return new WP_Error( 'bad_image', 'Could not read image' );
	}

	$mime   = $info['mime'];
	$width  = (int) $info[0];
	$height = (int) $info[1];

	switch ( $mime ) {
		case 'image/jpeg':
			$im = @imagecreatefromjpeg( $source ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			break;
		case 'image/png':
			$im = @imagecreatefrompng( $source ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			break;
		case 'image/gif':
			$im = @imagecreatefromgif( $source ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			break;
		case 'image/webp':
			$im = function_exists( 'imagecreatefromwebp' ) ? @imagecreatefromwebp( $source ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			break;
		case 'image/avif':
			$im = function_exists( 'imagecreatefromavif' ) ? @imagecreatefromavif( $source ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			break;
		default:
			return new WP_Error( 'unsupported', 'Unsupported image type' );
	}

	if ( ! $im ) {
		return new WP_Error( 'gd_open', 'Could not open image with GD' );
	}

	imagealphablending( $im, true );
	imagesavealpha( $im, true );

	$m    = kripanov_anticopia_watermark_draw_metrics( $width, $height, $options, $context );
	$font = kripanov_anticopia_watermark_font_path();
	$alpha_gd = (int) round( 127 - ( 127 * ( $m['opacity'] / 100 ) ) );
	$alpha_gd = max( 0, min( 127, $alpha_gd ) );

	$white = imagecolorallocatealpha( $im, 255, 255, 255, $alpha_gd );
	$shadow = imagecolorallocatealpha( $im, 0, 0, 0, min( 127, $alpha_gd + 20 ) );

	if ( $font && function_exists( 'imagettftext' ) && function_exists( 'imagettfbbox' ) ) {
		$bbox = imagettfbbox( $m['size'], 0, $font, $m['text'] );
		$tw   = abs( $bbox[2] - $bbox[0] );
		$th   = abs( $bbox[1] - $bbox[7] );
		list( $x, $y ) = kripanov_anticopia_watermark_xy( $m, $width, $height, $tw, $th );
		imagettftext( $im, $m['size'], 0, $x + 1, $y + 1, $shadow, $font, $m['text'] );
		imagettftext( $im, $m['size'], 0, $x, $y, $white, $font, $m['text'] );
	} else {
		// Built-in bitmap font fallback (scaled roughly via size preset).
		$font_id = 5;
		$tw      = imagefontwidth( $font_id ) * strlen( $m['text'] );
		$th      = imagefontheight( $font_id );
		list( $x, $y ) = kripanov_anticopia_watermark_xy( $m, $width, $height, $tw, $th );
		// imagestring uses top-left; convert from baseline-ish y.
		$top = max( 0, $y - $th );
		imagestring( $im, $font_id, $x + 1, $top + 1, $m['text'], $shadow );
		imagestring( $im, $font_id, $x, $top, $m['text'], $white );
	}

	$dir = dirname( $dest );
	if ( ! wp_mkdir_p( $dir ) ) {
		// imagedestroy() frees a GD resource on PHP 7.4. Since 8.0 it is a no-op,
		// and PHP 8.5 deprecates it. GdImage is collected when this function returns.
		if ( PHP_VERSION_ID < 80500 ) {
			imagedestroy( $im );
		}
		return new WP_Error( 'mkdir', 'Could not create cache directory' );
	}

	$ok = false;
	switch ( $mime ) {
		case 'image/jpeg':
			$ok = imagejpeg( $im, $dest, 85 );
			break;
		case 'image/png':
			$ok = imagepng( $im, $dest, 6 );
			break;
		case 'image/gif':
			$ok = imagegif( $im, $dest );
			break;
		case 'image/webp':
			$ok = function_exists( 'imagewebp' ) ? imagewebp( $im, $dest, 85 ) : false;
			break;
		case 'image/avif':
			$ok = function_exists( 'imageavif' ) ? imageavif( $im, $dest, 85 ) : false;
			break;
	}

	if ( PHP_VERSION_ID < 80500 ) {
		imagedestroy( $im );
	}

	if ( ! $ok || ! file_exists( $dest ) ) {
		return new WP_Error( 'gd_save', 'Could not save watermarked image' );
	}

	return true;
}

/**
 * Creates (or returns cached) burned watermark file for a source path.
 *
 * @since 1.3.0
 * @param string               $source_path Absolute source file.
 * @param array<string, mixed> $options     Options.
 * @param string               $context     Context.
 * @param string               $hint        Unique file hint (e.g. attachment-size).
 * @return string|WP_Error Absolute path to watermarked file, or error.
 */
function kripanov_anticopia_ensure_burned_file( $source_path, $options, $context, $hint ) {
	if ( ! $source_path || ! is_readable( $source_path ) ) {
		return new WP_Error( 'missing', 'Source image missing' );
	}

	$cache_key = kripanov_anticopia_watermark_cache_key( $options, $context );
	$dir       = kripanov_anticopia_watermark_cache_dir( $cache_key );
	if ( '' === $dir ) {
		return new WP_Error( 'cache_dir', 'Could not create cache directory' );
	}

	$ext      = strtolower( pathinfo( $source_path, PATHINFO_EXTENSION ) );
	$ext      = $ext ? $ext : 'jpg';
	$filename = sanitize_file_name( $hint ) . '.' . $ext;
	$dest     = trailingslashit( $dir ) . $filename;

	if ( file_exists( $dest ) && filemtime( $dest ) >= filemtime( $source_path ) ) {
		return $dest;
	}

	$result = kripanov_anticopia_burn_with_imagick( $source_path, $dest, $options, $context );
	if ( is_wp_error( $result ) ) {
		$result = kripanov_anticopia_burn_with_gd( $source_path, $dest, $options, $context );
	}

	if ( is_wp_error( $result ) ) {
		return $result;
	}

	return $dest;
}

/**
 * Returns watermarked URL for an attachment image size.
 *
 * @since 1.3.0
 * @param int                  $attachment_id Attachment ID.
 * @param string               $size          Size name or full.
 * @param array<string, mixed> $options       Options.
 * @param string               $context       Context.
 * @return string Empty string on failure (caller keeps original URL).
 */
function kripanov_anticopia_get_burned_attachment_url( $attachment_id, $size, $options, $context ) {
	$attachment_id = absint( $attachment_id );
	if ( ! $attachment_id ) {
		return '';
	}

	$path = get_attached_file( $attachment_id );
	if ( ! $path || ! is_string( $path ) ) {
		return '';
	}

	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( ! is_array( $meta ) ) {
		$meta = array();
	}

	$src_path = $path;
	$hint     = $attachment_id . '-full';

	// Named size first must be a string; array sizes are width/height pairs.
	if ( is_array( $size ) && isset( $size[0], $size[1] ) ) {
		$img = image_get_intermediate_size( $attachment_id, $size );
		if ( is_array( $img ) ) {
			if ( ! empty( $img['path'] ) && is_string( $img['path'] ) ) {
				$src_path = $img['path'];
				$hint     = $attachment_id . '-' . (int) $size[0] . 'x' . (int) $size[1];
			} elseif ( ! empty( $img['file'] ) && is_string( $img['file'] ) ) {
				$src_path = path_join( dirname( $path ), $img['file'] );
				$hint     = $attachment_id . '-' . (int) $size[0] . 'x' . (int) $size[1];
			}
		}
	} elseif ( is_string( $size ) && 'full' !== $size && '' !== $size ) {
		$sizes = ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) ? $meta['sizes'] : array();
		if ( isset( $sizes[ $size ] ) && is_array( $sizes[ $size ] ) && ! empty( $sizes[ $size ]['file'] ) && is_string( $sizes[ $size ]['file'] ) ) {
			$src_path = path_join( dirname( $path ), $sizes[ $size ]['file'] );
			$hint     = $attachment_id . '-' . sanitize_key( $size );
			if ( ! empty( $sizes[ $size ]['width'] ) && ! empty( $sizes[ $size ]['height'] ) ) {
				$hint .= '-' . (int) $sizes[ $size ]['width'] . 'x' . (int) $sizes[ $size ]['height'];
			}
		}
	}

	if ( ! is_string( $src_path ) || ! is_readable( $src_path ) ) {
		$src_path = $path;
		$hint     = $attachment_id . '-full';
	}

	$dest = kripanov_anticopia_ensure_burned_file( $src_path, $options, $context, $hint );
	if ( is_wp_error( $dest ) || ! $dest ) {
		return '';
	}

	$cache_key = kripanov_anticopia_watermark_cache_key( $options, $context );
	return kripanov_anticopia_watermark_cache_url( $cache_key, basename( $dest ) );
}

/**
 * Removes the query string from a URL.
 *
 * Always returns a string. strtok() returns false on PHP 8 when the value is
 * empty or only "?", and internal string functions then raise a TypeError.
 *
 * @since 1.4.10
 * @param mixed $url Raw URL.
 * @return string
 */
function kripanov_anticopia_strip_query( $url ) {
	if ( ! is_string( $url ) ) {
		return '';
	}

	$url = trim( $url );
	$pos = strpos( $url, '?' );
	if ( false !== $pos ) {
		$url = substr( $url, 0, $pos );
	}

	return $url;
}

/**
 * Maps an image URL to an attachment ID.
 *
 * @since 1.3.0
 * @param string $url Image URL.
 * @return int
 */
function kripanov_anticopia_url_to_attachment_id( $url ) {
	$url = kripanov_anticopia_strip_query( $url );
	if ( '' === $url ) {
		return 0;
	}

	$id = attachment_url_to_postid( $url );
	if ( $id ) {
		return (int) $id;
	}

	// Try without size suffix (-300x200).
	$stripped = preg_replace( '/-\d+x\d+(?=\.[a-z]{3,4}$)/i', '', $url );
	if ( $stripped && $stripped !== $url ) {
		$id = attachment_url_to_postid( $stripped );
		if ( $id ) {
			return (int) $id;
		}
	}

	return 0;
}

/**
 * Replaces src / srcset on an img tag with burned watermark URLs.
 *
 * @since 1.3.0
 * @param string               $img_html img HTML.
 * @param array<string, mixed> $options  Options.
 * @param string               $context  Context.
 * @param int                  $forced_id Optional attachment ID.
 * @return string
 */
function kripanov_anticopia_burn_replace_img_tag( $img_html, $options, $context, $forced_id = 0 ) {
	try {
		$attachment_id = absint( $forced_id );

		if ( ! $attachment_id && preg_match( '/wp-image-(\d+)/', $img_html, $m ) ) {
			$attachment_id = absint( $m[1] );
		}

		if ( ! $attachment_id && preg_match( '/\ssrc=[\'"]([^\'"]+)[\'"]/i', $img_html, $m ) ) {
			$attachment_id = kripanov_anticopia_url_to_attachment_id( $m[1] );
		}

		if ( ! $attachment_id ) {
			return $img_html;
		}

		// Replace src.
		if ( preg_match( '/\ssrc=[\'"]([^\'"]+)[\'"]/i', $img_html, $m ) ) {
			$orig_src = $m[1];
			$size     = 'full';

			if ( preg_match( '/-(\d+)x(\d+)(?=\.[a-z]{3,4})/i', $orig_src, $sm ) ) {
				$size = array( (int) $sm[1], (int) $sm[2] );
			}

			$new_src = kripanov_anticopia_get_burned_attachment_url( $attachment_id, $size, $options, $context );
			if ( $new_src ) {
				$img_html = str_replace( $orig_src, $new_src, $img_html );
			}
		}

		// Replace each srcset candidate.
		if ( preg_match( '/\ssrcset=[\'"]([^\'"]+)[\'"]/i', $img_html, $m ) ) {
			$srcset    = $m[1];
			$parts     = array_map( 'trim', explode( ',', $srcset ) );
			$new_parts = array();

			foreach ( $parts as $part ) {
				if ( '' === $part ) {
					continue;
				}
				$bits = preg_split( '/\s+/', $part );
				$url  = $bits[0];
				$desc = isset( $bits[1] ) ? $bits[1] : '';
				$size = 'full';
				if ( preg_match( '/-(\d+)x(\d+)(?=\.[a-z]{3,4})/i', $url, $sm ) ) {
					$size = array( (int) $sm[1], (int) $sm[2] );
				}
				$new_url     = kripanov_anticopia_get_burned_attachment_url( $attachment_id, $size, $options, $context );
				$new_parts[] = ( $new_url ? $new_url : $url ) . ( $desc ? ' ' . $desc : '' );
			}

			if ( $new_parts ) {
				$img_html = preg_replace(
					'/\ssrcset=[\'"][^\'"]+[\'"]/i',
					' srcset="' . esc_attr( implode( ', ', $new_parts ) ) . '"',
					$img_html,
					1
				);
			}
		}

		return $img_html;
	} catch ( Exception $e ) {
		return $img_html;
	} catch ( Throwable $e ) {
		return $img_html;
	}
}

/**
 * Queues a background burn when WordPress finishes generating attachment sizes.
 *
 * The copies are written under uploads so the first page view can serve them
 * directly. Infinite scroll still falls back to the on-demand endpoint.
 *
 * @since 1.4.12
 * @param array<string, mixed> $metadata      Attachment metadata.
 * @param int                   $attachment_id Attachment ID.
 * @return array<string, mixed>
 */
function kripanov_anticopia_schedule_attachment_burn( $metadata, $attachment_id ) {
	$attachment_id = absint( $attachment_id );
	if ( ! $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
		return $metadata;
	}

	$options = kripanov_anticopia_get_options();
	if ( empty( $options['enabled'] ) ) {
		return $metadata;
	}

	if ( ! kripanov_anticopia_watermark_is_burned() ) {
		return $metadata;
	}

	$args = array( $attachment_id );
	if ( ! wp_next_scheduled( 'kripanov_anticopia_burn_attachment', $args ) ) {
		wp_schedule_single_event( time() + 15, 'kripanov_anticopia_burn_attachment', $args );
	}

	return $metadata;
}

/**
 * Burns watermark copies for the full image and each generated size.
 *
 * @since 1.4.12
 * @param int $attachment_id Attachment ID.
 * @return void
 */
function kripanov_anticopia_burn_attachment_sizes( $attachment_id ) {
	$attachment_id = absint( $attachment_id );
	if ( ! $attachment_id || ! kripanov_anticopia_watermark_is_burned() ) {
		return;
	}

	$options = kripanov_anticopia_get_options();
	if ( empty( $options['enabled'] ) ) {
		return;
	}
	$contexts = array();
	if ( ! empty( $options['watermark_featured'] ) ) {
		$contexts[] = 'featured';
	}
	if ( ! empty( $options['watermark_content'] ) ) {
		$contexts[] = 'content';
	}
	if ( empty( $contexts ) ) {
		return;
	}

	$sizes = array( 'full' );
	$meta  = wp_get_attachment_metadata( $attachment_id );
	if ( is_array( $meta ) && ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
		foreach ( array_keys( $meta['sizes'] ) as $size_name ) {
			if ( is_string( $size_name ) && '' !== $size_name ) {
				$sizes[] = $size_name;
			}
		}
	}

	foreach ( $contexts as $ctx ) {
		foreach ( $sizes as $size ) {
			kripanov_anticopia_get_burned_attachment_url( $attachment_id, $size, $options, $ctx );
		}
	}
}
/**
 * Registers burned-watermark cron hooks (only when master protection is on).
 *
 * @since 1.4.15
 * @return void
 */
function kripanov_anticopia_register_watermark_burn_hooks() {
	static $registered = false;
	if ( $registered ) {
		return;
	}
	$registered = true;

	add_filter( 'wp_generate_attachment_metadata', 'kripanov_anticopia_schedule_attachment_burn', 20, 2 );
}
