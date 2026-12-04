<?php
/**
 * ACF Repeater Grid: reads a repeater field and renders its rows as cards or
 * as an accordion. Works with ACF PRO and with Secure Custom Fields, which
 * both include the repeater field.
 *
 * Sub-fields can be text, textarea, WYSIWYG, image (array, ID or URL) and
 * link (array or URL), so most real field groups work without changes.
 *
 * @package StoreKit
 */

defined( 'ABSPATH' ) || exit;

/**
 * ACF repeater logic.
 */
class Store_Kit_Acf_Repeater {

	/**
	 * Rows of the repeater, or an empty array.
	 *
	 * @param string     $field   Repeater field name.
	 * @param string     $source  current, post or option.
	 * @param int|string $post_id Post id for the "post" source.
	 * @return array[]
	 */
	public static function rows( $field, $source, $post_id ) {
		$field = self::clean_key( $field );
		if ( '' === $field || ! function_exists( 'get_field' ) ) {
			return array();
		}

		switch ( $source ) {
			case 'option':
				$where = 'option';
				break;
			case 'post':
				$where = absint( $post_id );
				break;
			default:
				$where = get_the_ID();
		}
		if ( ! $where ) {
			return array();
		}

		$rows = get_field( $field, $where );
		if ( ! is_array( $rows ) ) {
			return array();
		}
		return array_values( array_filter( $rows, 'is_array' ) );
	}

	/**
	 * A field or sub-field name: letters, digits, _ and - only (case kept).
	 *
	 * @param string $key Name.
	 * @return string
	 */
	public static function clean_key( $key ) {
		return (string) preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $key );
	}

	/**
	 * A plain text value from a row.
	 *
	 * @param array  $row Row.
	 * @param string $key Sub-field name.
	 * @return string
	 */
	public static function text( array $row, $key ) {
		if ( '' === $key || ! isset( $row[ $key ] ) || ! is_scalar( $row[ $key ] ) ) {
			return '';
		}
		return trim( (string) $row[ $key ] );
	}

	/**
	 * Rich text: WYSIWYG HTML is kept (filtered), plain text gets paragraphs.
	 *
	 * @param array  $row Row.
	 * @param string $key Sub-field name.
	 * @return string Safe HTML.
	 */
	public static function rich( array $row, $key ) {
		$value = self::text( $row, $key );
		if ( '' === $value ) {
			return '';
		}
		if ( wp_strip_all_tags( $value ) !== $value ) {
			return wp_kses_post( $value );
		}
		return wpautop( esc_html( $value ) );
	}

	/**
	 * Image HTML from an ACF image value (array, attachment ID or URL).
	 *
	 * @param array  $row  Row.
	 * @param string $key  Sub-field name.
	 * @param string $size Image size.
	 * @param string $alt  Fallback alt text.
	 * @return string Safe HTML.
	 */
	public static function image( array $row, $key, $size, $alt = '' ) {
		if ( '' === $key || empty( $row[ $key ] ) ) {
			return '';
		}
		$value = $row[ $key ];
		$id    = 0;
		if ( is_array( $value ) ) {
			$id = isset( $value['ID'] ) ? (int) $value['ID'] : ( isset( $value['id'] ) ? (int) $value['id'] : 0 );
			if ( ! $id && ! empty( $value['url'] ) ) {
				$value = $value['url'];
			}
		} elseif ( is_numeric( $value ) ) {
			$id = (int) $value;
		}

		if ( $id ) {
			return (string) wp_get_attachment_image( $id, $size, false, array( 'loading' => 'lazy' ) );
		}
		if ( is_string( $value ) && wp_http_validate_url( $value ) ) {
			return sprintf( '<img src="%s" alt="%s" loading="lazy">', esc_url( $value ), esc_attr( $alt ) );
		}
		return '';
	}

	/**
	 * Link from an ACF link (array) or URL value.
	 *
	 * @param array  $row Row.
	 * @param string $key Sub-field name.
	 * @return array|null { url, title, target }
	 */
	public static function link( array $row, $key ) {
		if ( '' === $key || empty( $row[ $key ] ) ) {
			return null;
		}
		$value = $row[ $key ];
		if ( is_array( $value ) && ! empty( $value['url'] ) ) {
			return array(
				'url'    => (string) $value['url'],
				'title'  => isset( $value['title'] ) ? (string) $value['title'] : '',
				'target' => isset( $value['target'] ) && '_blank' === $value['target'] ? '_blank' : '',
			);
		}
		if ( is_string( $value ) && '' !== trim( $value ) ) {
			return array(
				'url'    => trim( $value ),
				'title'  => '',
				'target' => '',
			);
		}
		return null;
	}

	/**
	 * Cards or accordion.
	 *
	 * @param array[] $rows Rows.
	 * @param array   $a    Options: layout, keys (title, text, image, link),
	 *                      heading_tag, image_size, link_text, open_first, schema, uid.
	 * @return string
	 */
	public static function render( array $rows, array $a ) {
		if ( ! $rows ) {
			return '';
		}
		$keys = $a['keys'];
		$tag  = in_array( $a['heading_tag'], array( 'h2', 'h3', 'h4', 'h5', 'p' ), true ) ? $a['heading_tag'] : 'h3';

		ob_start();
		if ( 'accordion' === $a['layout'] ) {
			echo '<div class="sk-acf sk-acf--accordion" data-store-kit="acf-repeater">';
			foreach ( $rows as $i => $row ) {
				$title = self::text( $row, $keys['title'] );
				$body  = self::rich( $row, $keys['text'] );
				if ( '' === $title ) {
					continue;
				}
				printf(
					'<details class="sk-acf__item"%s><summary class="sk-acf__summary"><span class="sk-acf__question">%s</span><span class="sk-acf__icon" aria-hidden="true"></span></summary><div class="sk-acf__answer">%s</div></details>',
					( 0 === $i && $a['open_first'] ) ? ' open' : '',
					esc_html( $title ),
					$body // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in rich().
				);
			}
			echo '</div>';
			if ( $a['schema'] ) {
				echo self::faq_schema( $rows, $keys ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON from wp_json_encode().
			}
		} else {
			echo '<ul class="sk-acf sk-acf--cards" data-store-kit="acf-repeater">';
			foreach ( $rows as $row ) {
				$title = self::text( $row, $keys['title'] );
				$image = self::image( $row, $keys['image'], $a['image_size'], $title );
				$body  = self::rich( $row, $keys['text'] );
				$link  = self::link( $row, $keys['link'] );
				if ( '' === $title && '' === $body && '' === $image ) {
					continue;
				}
				echo '<li class="sk-acf__card">';
				if ( $image ) {
					echo '<div class="sk-acf__media">' . wp_kses_post( $image ) . '</div>';
				}
				echo '<div class="sk-acf__body">';
				if ( '' !== $title ) {
					printf( '<%1$s class="sk-acf__title">%2$s</%1$s>', esc_html( $tag ), esc_html( $title ) );
				}
				if ( '' !== $body ) {
					echo '<div class="sk-acf__text">' . $body . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in rich().
				}
				if ( $link ) {
					$label = '' !== $link['title'] ? $link['title'] : $a['link_text'];
					printf(
						'<a class="sk-acf__link" href="%1$s"%2$s>%3$s%4$s</a>',
						esc_url( $link['url'] ),
						'_blank' === $link['target'] ? ' target="_blank" rel="noopener"' : '',
						esc_html( $label ),
						'' !== $title && '' === $link['title'] ? '<span class="screen-reader-text"> ' . esc_html( $title ) . '</span>' : ''
					);
				}
				echo '</div></li>';
			}
			echo '</ul>';
		}
		return (string) ob_get_clean();
	}

	/**
	 * FAQPage JSON-LD for the accordion, so search engines can show the
	 * questions as rich results.
	 *
	 * @param array[] $rows Rows.
	 * @param array   $keys Sub-field names.
	 * @return string
	 */
	public static function faq_schema( array $rows, array $keys ) {
		$items = array();
		foreach ( $rows as $row ) {
			$question = self::text( $row, $keys['title'] );
			$answer   = trim( wp_strip_all_tags( self::rich( $row, $keys['text'] ) ) );
			if ( '' === $question || '' === $answer ) {
				continue;
			}
			$items[] = array(
				'@type'          => 'Question',
				'name'           => $question,
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $answer,
				),
			);
		}
		if ( ! $items ) {
			return '';
		}
		$json = wp_json_encode(
			array(
				'@context'   => 'https://schema.org',
				'@type'      => 'FAQPage',
				'mainEntity' => $items,
			),
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
		);
		return '<script type="application/ld+json">' . $json . '</script>';
	}
}
