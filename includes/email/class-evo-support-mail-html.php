<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Mail_Html {

	const MAX_IN = 2097152;

	const MAX_KEPT = 524288;

	const QUOTE = 'data-evo-quote';

	const DROPPED = array( 'script', 'noscript', 'noembed', 'noframes', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'link', 'meta', 'base', 'title', 'svg', 'math', 'template', 'audio', 'video', 'canvas', 'portal', 'input', 'button', 'select', 'textarea', 'option', 'param', 'source', 'track', 'dialog' );

	const UNWRAPPED = array( 'form', 'html', 'body', 'head', 'label', 'fieldset', 'legend', 'details', 'summary', 'xmp', 'listing', 'plaintext' );

	const URL_ATTRIBUTES = array( 'href', 'src', 'background', 'poster', 'cite', 'longdesc', 'lowsrc', 'dynsrc', 'action', 'formaction', 'data', 'codebase', 'srcset', 'xlink:href', 'ping' );

	public static function clean( string $html ): string {
		if ( '' === trim( $html ) || strlen( $html ) > self::MAX_IN || ! class_exists( 'DOMDocument' ) || ! class_exists( 'DOMXPath' ) ) {
			return '';
		}

		$html = (string) preg_replace( '/<meta\b[^>]*>/i', '', $html );

		$dom      = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$loaded   = $dom->loadHTML( '<?xml encoding="UTF-8"?>' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		if ( ! $loaded ) {
			return '';
		}

		$xpath = new DOMXPath( $dom );

		foreach ( iterator_to_array( $xpath->query( '//comment() | //processing-instruction()' ) ) as $node ) {
			$node->parentNode->removeChild( $node );
		}

		$styles = array();
		foreach ( iterator_to_array( $dom->getElementsByTagName( 'style' ) ) as $style ) {
			$css = self::css( (string) $style->textContent );
			if ( '' !== $css ) {
				$styles[] = $css;
			}
			$style->parentNode->removeChild( $style );
		}

		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		if ( ! $body ) {
			return '';
		}

		self::walk( $body );
		self::mark_quote( $dom, $body );

		$out = '';
		foreach ( $body->childNodes as $child ) {
			$out .= (string) $dom->saveHTML( $child );
		}
		$out = trim( $out );

		if ( '' === trim( html_entity_decode( wp_strip_all_tags( $out ), ENT_QUOTES, 'UTF-8' ), " \t\n\r\0\x0B\xC2\xA0" ) && false === stripos( $out, '<img' ) ) {
			return '';
		}

		$look = self::body_look( $body );
		if ( '' !== $look ) {
			$out = '<div style="' . esc_attr( $look ) . '">' . $out . '</div>';
		}

		$kept = ( empty( $styles ) ? '' : '<style>' . str_ireplace( '</style', '<\/style', implode( "\n", $styles ) ) . '</style>' ) . $out;

		return strlen( $kept ) > self::MAX_KEPT ? '' : $kept;
	}

	public static function has( array $meta ): bool {
		return isset( $meta['html'] ) && is_string( $meta['html'] ) && '' !== $meta['html'];
	}

	private static function body_look( DOMElement $body ): string {
		$look = array();
		$bg   = sanitize_hex_color( (string) $body->getAttribute( 'bgcolor' ) );
		if ( $bg ) {
			$look[] = 'background-color:' . $bg;
		}
		$text = sanitize_hex_color( (string) $body->getAttribute( 'text' ) );
		if ( $text ) {
			$look[] = 'color:' . $text;
		}
		$picture = (string) $body->getAttribute( 'background' );
		if ( '' !== $picture && self::allowed( $picture, 'img' ) && false === strpbrk( $picture, '()"\'\\' ) ) {
			$look[] = 'background-image:url(' . $picture . ')';
		}
		$style = self::css( (string) $body->getAttribute( 'style' ) );
		if ( '' !== $style ) {
			$look[] = rtrim( $style, '; ' );
		}

		return implode( ';', $look );
	}

	private static function walk( DOMNode $parent ): void {
		foreach ( iterator_to_array( $parent->childNodes ) as $node ) {
			if ( ! $node instanceof DOMElement ) {
				continue;
			}

			$tag = strtolower( $node->tagName );

			if ( in_array( $tag, self::DROPPED, true ) || false !== strpos( $tag, ':' ) ) {
				$parent->removeChild( $node );
				continue;
			}

			if ( 'img' === $tag && ! self::allowed( (string) $node->getAttribute( 'src' ), 'img' ) ) {
				$parent->removeChild( $node );
				continue;
			}

			self::attributes( $node, $tag );
			self::walk( $node );

			if ( in_array( $tag, self::UNWRAPPED, true ) ) {
				while ( $node->firstChild ) {
					$parent->insertBefore( $node->firstChild, $node );
				}
				$parent->removeChild( $node );
			}
		}
	}

	private static function attributes( DOMElement $node, string $tag ): void {
		$names = array();
		foreach ( $node->attributes as $attribute ) {
			$names[] = $attribute->nodeName;
		}

		foreach ( $names as $name ) {
			$lower = strtolower( $name );
			$value = (string) $node->getAttribute( $name );

			if ( 0 === strpos( $lower, 'on' ) || self::QUOTE === $lower || ( 'name' === $lower && 'a' !== $tag ) || in_array( $lower, array( 'srcdoc', 'formaction', 'action', 'ping', 'http-equiv', 'xmlns' ), true ) || 0 === strpos( $lower, 'xmlns:' ) ) {
				$node->removeAttribute( $name );
				continue;
			}

			if ( 'srcset' === $lower ) {
				foreach ( explode( ',', $value ) as $candidate ) {
					if ( ! self::allowed( (string) strtok( trim( $candidate ), " \t" ), 'img' ) ) {
						$node->removeAttribute( $name );
						break;
					}
				}
				continue;
			}

			if ( in_array( $lower, self::URL_ATTRIBUTES, true ) ) {
				if ( ! self::allowed( $value, 'href' === $lower ? 'link' : 'img' ) ) {
					$node->removeAttribute( $name );
				}
				continue;
			}

			if ( 'style' === $lower ) {
				$css = self::css( $value );
				if ( '' === $css ) {
					$node->removeAttribute( $name );
				} elseif ( $css !== $value ) {
					$node->setAttribute( $name, $css );
				}
			}
		}

		if ( ( 'a' === $tag || 'area' === $tag ) && $node->hasAttribute( 'href' ) && 0 !== strpos( ltrim( (string) $node->getAttribute( 'href' ) ), '#' ) ) {
			$node->setAttribute( 'target', '_blank' );
			$node->setAttribute( 'rel', 'noopener noreferrer' );
		}
	}

	public static function allowed( string $url, string $kind ): bool {
		$url = strtolower( str_replace( array( "\t", "\n", "\r" ), '', trim( $url, "\x00..\x20" ) ) );
		if ( '' === $url ) {
			return false;
		}

		$host = '(https?:)?//[^/\\\\\s?#]';

		if ( 'img' === $kind ) {
			return 1 === preg_match( '~^(' . $host . '|data:image/(png|gif|jpe?g|webp|bmp);)~', $url ) && ! self::own_host( $url );
		}

		return 1 === preg_match( '~^(' . $host . '|mailto:|tel:|#)~', $url );
	}

	private static function own_host( string $url ): bool {
		if ( ! preg_match( '~^(?:https?:)?//([^/?#]*)~', str_replace( '\\', '/', $url ), $m ) ) {
			return false;
		}

		$host = $m[1];
		$at   = strrpos( $host, '@' );
		if ( false !== $at ) {
			$host = substr( $host, $at + 1 );
		}
		$host = strtolower( rawurldecode( $host ) );
		$host = (string) preg_replace( '/:\d*$/', '', $host );
		$bare = static function ( string $name ): string {
			return (string) preg_replace( '/^www\./', '', rtrim( $name, '.' ) );
		};

		$own = array();
		foreach ( array( home_url(), site_url() ) as $address ) {
			$name = strtolower( (string) wp_parse_url( $address, PHP_URL_HOST ) );
			if ( '' !== $name ) {
				$own[] = $bare( $name );
			}
		}

		return in_array( $bare( $host ), $own, true );
	}

	public static function css( string $css ): string {
		$plain = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
		$plain = (string) preg_replace_callback(
			'/url\(\s*([\'"]?)(.*?)\1\s*\)/is',
			static function ( $match ) {
				return self::allowed( (string) $match[2], 'img' ) ? $match[0] : 'none';
			},
			$plain
		);
		$plain = (string) preg_replace( '/@(import|charset)[^;]*;?/i', '', $plain );

		$check = (string) preg_replace_callback(
			'/\\\\([0-9a-f]{1,6})\s?/i',
			static function ( $match ) {
				$code = (int) hexdec( $match[1] );
				if ( $code <= 0 || $code >= 0x110000 ) {
					return '';
				}
				return function_exists( 'mb_chr' ) ? (string) mb_chr( $code, 'UTF-8' ) : ( $code < 128 ? chr( $code ) : '' );
			},
			$plain
		);
		$check = str_replace( '\\', '', $check );

		if ( preg_match( '/expression\s*\(|behaviou?r\s*:|-moz-binding|javascript\s*:|vbscript\s*:|-o-link|@import|url\s*\((?!\s*[\'"]?\s*(https?:|\/\/|data:image\/))/i', $check ) ) {
			return '';
		}

		foreach ( self::picture_strings( $check ) as $address ) {
			if ( ! self::allowed( $address, 'img' ) ) {
				return '';
			}
		}

		return trim( $plain );
	}

	private static function picture_strings( string $css ): array {
		$strings = array();
		if ( ! preg_match_all( '/(?<![\w-])(?:-webkit-)?(?:image-set|image|src)\s*\(/i', $css, $calls, PREG_OFFSET_CAPTURE ) ) {
			return $strings;
		}

		$length = strlen( $css );
		foreach ( $calls[0] as $call ) {
			$depth  = 1;
			$quote  = '';
			$string = '';
			for ( $at = $call[1] + strlen( $call[0] ); $at < $length && $depth > 0; $at++ ) {
				$char = $css[ $at ];
				if ( '' !== $quote ) {
					if ( $char === $quote ) {
						$strings[] = $string;
						$quote     = '';
						$string    = '';
					} else {
						$string .= $char;
					}
				} elseif ( '"' === $char || "'" === $char ) {
					$quote = $char;
				} elseif ( '(' === $char ) {
					++$depth;
				} elseif ( ')' === $char ) {
					--$depth;
				}
			}
			if ( '' !== $quote ) {
				$strings[] = $string;
			}
		}

		return $strings;
	}

	private static function mark_quote( DOMDocument $dom, DOMElement $body ): void {
		if ( ! class_exists( 'WordPlus_SDK_Mail_Reply_Text' ) || ! defined( 'WordPlus_SDK_Mail_Reply_Text::HTML_QUOTES' ) ) {
			return;
		}

		$found = ( new DOMXPath( $dom ) )->query( implode( ' | ', WordPlus_SDK_Mail_Reply_Text::HTML_QUOTES ) );
		$quote = $found && $found->length > 0 ? $found->item( 0 ) : null;
		if ( ! $quote instanceof DOMElement ) {
			return;
		}

		$marked = array( $quote );
		for ( $node = $quote; $node && ! $node->isSameNode( $body ); $node = $node->parentNode ) {
			for ( $next = $node->nextSibling; $next; $next = $next->nextSibling ) {
				$marked[] = $next;
			}
		}

		$copy = clone $body;
		$text = self::text_without( $body, $copy, $marked );
		if ( '' === trim( $text, " \t\n\r\0\x0B\xC2\xA0" ) ) {
			return;
		}

		foreach ( $marked as $node ) {
			if ( $node instanceof DOMElement ) {
				$node->setAttribute( self::QUOTE, '' );
			} elseif ( $node instanceof DOMText && '' !== trim( $node->nodeValue, " \t\n\r\0\x0B\xC2\xA0" ) ) {
				$span = $dom->createElement( 'span' );
				$span->setAttribute( self::QUOTE, '' );
				$node->parentNode->replaceChild( $span, $node );
				$span->appendChild( $node );
			}
		}
	}

	private static function text_without( DOMElement $body, DOMNode $copy, array $marked ): string {
		$paths = array();
		foreach ( $marked as $node ) {
			$path = array();
			for ( $at = $node; $at && ! $at->isSameNode( $body ); $at = $at->parentNode ) {
				$index = 0;
				for ( $before = $at->previousSibling; $before; $before = $before->previousSibling ) {
					++$index;
				}
				array_unshift( $path, $index );
			}
			$paths[] = $path;
		}

		$found = array();
		foreach ( $paths as $path ) {
			$at = $copy;
			foreach ( $path as $index ) {
				$at = $at ? $at->childNodes->item( $index ) : null;
			}
			if ( $at ) {
				$found[] = $at;
			}
		}
		foreach ( $found as $node ) {
			if ( $node->parentNode ) {
				$node->parentNode->removeChild( $node );
			}
		}

		return html_entity_decode( (string) $copy->textContent, ENT_QUOTES, 'UTF-8' );
	}
}
