<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Email {

	const ADMIN_ACCENT = '#3858e9';

	const PAGE = '#f6f7f7';
	const INK  = '#1e1e1e';

	public static function render( array $blocks, string $subject, bool $letter = false ): array {
		$blocks = array_values( array_filter( $blocks ) );
		$email  = self::email( $blocks, $subject );
		if ( $letter ) {
			$email['letter'] = true;
			unset( $email['inside'] );
		}
		$sdk = function_exists( 'wordplus_email' ) ? wordplus_email() : null;

		if ( $sdk ) {
			if ( ! defined( 'WordPlus_SDK_Email::LETTER' ) ) {
				$email['blocks'] = self::older( $email['blocks'] );
			}

			return $sdk->render( $email );
		}

		$text = implode( "\n\n", array_filter( array_map( 'strval', wp_list_pluck( $blocks, 'text' ) ) ) ) . "\n";

		return array(
			'html' => '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' . esc_html( $subject ) . '</title></head><body><pre style="white-space:pre-wrap;font-family:sans-serif;">' . esc_html( $text ) . '</pre></body></html>',
			'text' => $text,
		);
	}

	public static function older( array $blocks ): array {
		$out = array();
		foreach ( $blocks as $block ) {
			switch ( $block['type'] ) {
				case 'signature':
					$out[] = array(
						'type' => 'text',
						'text' => implode( "\n", (array) $block['lines'] ),
					);
					break;

				case 'files':
				case 'choices':
					$links = array();
					foreach ( (array) $block['items'] as $item ) {
						$name = (string) ( $item['name'] ?? $item['label'] ?? '' );
						if ( '' !== $name && '' !== (string) ( $item['url'] ?? '' ) ) {
							$links[] = '<a href="' . esc_url( (string) $item['url'] ) . '">' . esc_html( $name ) . '</a>';
						}
					}
					$label = '' !== (string) ( $block['label'] ?? '' ) ? esc_html( (string) $block['label'] ) . '<br>' : '';
					if ( $links ) {
						$out[] = array(
							'type' => 'html',
							'html' => $label . implode( 'files' === $block['type'] ? '<br>' : ' &middot; ', $links ),
						);
					}
					break;

				default:
					$out[] = $block;
			}
		}

		return $out;
	}

	public static function email( array $blocks, string $subject ): array {
		$email  = array(
			'title'  => $subject,
			'inside' => true,
			'blocks' => array(),
			'footer' => array(),
		);
		$accent = '';

		foreach ( $blocks as $block ) {
			$type = (string) ( $block['type'] ?? '' );

			switch ( $type ) {
				case 'brand':
					$email['brand'] = array(
						'name' => (string) ( $block['site'] ?? '' ),
						'tag'  => empty( $block['product'] ) ? '' : __( 'Evo Support', 'evo-support' ),
					);
					break;

				case 'heading':
					if ( ! isset( $email['heading'] ) && empty( $email['blocks'] ) ) {
						$email['heading'] = (string) $block['text'];
					} else {
						$email['blocks'][] = array(
							'type' => 'text',
							'text' => (string) $block['text'],
						);
					}
					break;

				case 'text':
				case 'plain':
					$email['blocks'][] = array(
						'type' => 'text',
						'text' => (string) $block['text'],
					);
					break;

				case 'quote':
				case 'note':
				case 'sent':
					$email['blocks'][] = array(
						'type'  => $type,
						'label' => (string) ( $block['label'] ?? '' ),
						'text'  => (string) $block['text'],
					);
					break;

				case 'button':
				case 'buttons':
					$color  = sanitize_hex_color( (string) ( $block['color'] ?? '' ) );
					$accent = '' === $accent && $color ? $color : $accent;

					$email['blocks'][] = array(
						'type'  => 'buttons',
						'items' => 'button' === $type ? array(
							array(
								'label' => (string) $block['label'],
								'url'   => (string) $block['url'],
							),
						) : (array) $block['items'],
						'color' => $color ? $color : self::ADMIN_ACCENT,
					);
					break;

				case 'quiet':
					$color  = sanitize_hex_color( (string) ( $block['color'] ?? '' ) );
					$accent = '' === $accent && $color ? $color : $accent;

					$email['blocks'][] = array(
						'type'  => 'quiet',
						'text'  => (string) $block['text'],
						'label' => (string) $block['label'],
						'url'   => (string) $block['url'],
					);
					break;

				case 'answers':
					$email['blocks'][] = array(
						'type'   => 'fields',
						'label'  => (string) ( $block['label'] ?? '' ),
						'rows'   => (array) $block['rows'],
						'quoted' => ! empty( $block['quoted'] ),
					);
					break;

				case 'signature':
					$email['blocks'][] = array(
						'type'  => 'signature',
						'lines' => array_map( 'strval', (array) $block['lines'] ),
					);
					break;

				case 'files':
					$email['blocks'][] = array(
						'type'  => 'files',
						'items' => (array) $block['items'],
					);
					break;

				case 'choices':
					$color  = sanitize_hex_color( (string) ( $block['color'] ?? '' ) );
					$accent = '' === $accent && $color ? $color : $accent;

					$email['blocks'][] = array(
						'type'  => 'choices',
						'label' => (string) ( $block['label'] ?? '' ),
						'items' => (array) $block['items'],
						'color' => $color ? $color : '',
					);
					break;

				case 'badges':
					$email['blocks'][] = array(
						'type'  => 'badges',
						'items' => (array) $block['items'],
					);
					break;

				case 'footer':
					$email['footer'][] = array( 'text' => (string) $block['text'] );
					break;
			}
		}

		$email['colors'] = array(
			'page'   => self::PAGE,
			'text'   => self::INK,
			'accent' => '' !== $accent ? $accent : self::ADMIN_ACCENT,
		);

		return $email;
	}
}
