<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Help_Pages {

	const READ = 40;

	public static function search( string $query, int $limit, array $among ): array {
		$bases = Evo_Support_Knowledge_Bases::visible( 'tab', $among );
		if ( empty( $bases ) || $limit < 1 ) {
			return array();
		}

		$out  = array();
		$seen = array();
		foreach ( Evo_Support_Knowledge_Index::search( $query, self::READ, true, 'all', $bases, true ) as $passage ) {
			$url = (string) $passage['url'];
			if ( isset( $seen[ $url ] ) ) {
				continue;
			}
			$row = self::row( $passage, count( $bases ) > 1 ? $bases : null );
			if ( null === $row ) {
				continue;
			}
			$seen[ $url ] = true;
			$out[]        = $row;
			if ( count( $out ) >= $limit ) {
				break;
			}
		}

		return $out;
	}

	private static function row( array $passage, ?array $named ): ?array {
		$kind = self::kind( $passage );
		$url  = (string) $passage['url'];
		$host = self::host( $url );
		if ( ! in_array( $kind, array( 'page', 'post', 'product', 'website' ), true ) || '' === $host || ! self::linked( $passage, $kind ) ) {
			return null;
		}

		$what = 'website' === $kind ? '' : self::what( $passage, $kind );
		/* translators: 1: what a result is, as "Journal" or "Product", 2: the website it is on. */
		$detail = '' === $what ? $host : sprintf( _x( '%1$s, %2$s', 'The Help tab, what a result is and its website', 'evo-support' ), $what, $host );
		$row    = array(
			'title'   => html_entity_decode( wp_strip_all_tags( (string) $passage['title'] ), ENT_QUOTES, 'UTF-8' ),
			'url'     => $url,
			'snippet' => wp_trim_words( (string) $passage['text'], 16, '…' ),
			'kind'    => $kind,
			'host'    => $host,
			'detail'  => $detail,
		);

		$base = null === $named ? null : Evo_Support_Knowledge_Bases::of_passage( $passage, $named );
		if ( $base ) {
			$row['base'] = $base['name'];
			/* translators: 1: a knowledge base, 2: what a result is and its website. */
			$row['detail'] = sprintf( _x( '%1$s · %2$s', 'The Help tab, the knowledge base of a result', 'evo-support' ), $base['name'], $detail );
		}

		return $row;
	}

	private static function linked( array $passage, string $kind ): bool {
		$url = (string) $passage['url'];
		if ( 'website' === $kind ) {
			return 0 === strpos( $url, 'https://' );
		}

		$post = self::post( $passage );

		return $post instanceof WP_Post && '' === $post->post_password && is_post_publicly_viewable( $post ) && false === strpos( $url, '/wp-admin/' );
	}

	private static function post( array $passage ): ?WP_Post {
		$id = in_array( (string) $passage['source'], array( 'post', 'page' ), true ) ? (int) $passage['source_id'] : 0;
		if ( 0 === $id && preg_match( '/^product:(\d+)$/', (string) ( $passage['key'] ?? '' ), $match ) ) {
			$id = (int) $match[1];
		}
		if ( 0 === $id ) {
			$id = (int) url_to_postid( (string) $passage['url'] );
		}

		$post = $id > 0 ? get_post( $id ) : null;

		return $post instanceof WP_Post ? $post : null;
	}

	private static function what( array $passage, string $kind ): string {
		$post = self::post( $passage );
		if ( ! $post ) {
			return '';
		}

		if ( 'post' === $post->post_type ) {
			$terms = get_the_category( $post->ID );
			if ( ! empty( $terms ) && 'uncategorized' !== $terms[0]->slug ) {
				return html_entity_decode( (string) $terms[0]->name, ENT_QUOTES, 'UTF-8' );
			}
		}

		$type = get_post_type_object( $post->post_type );

		return $type ? (string) $type->labels->singular_name : '';
	}

	public static function kind( array $passage ): string {
		$source = (string) ( $passage['source'] ?? '' );

		if ( 'post' === $source ) {
			$type = get_post_type( (int) ( $passage['source_id'] ?? 0 ) );
			return 'product' === $type ? 'product' : 'post';
		}

		return Evo_Support_Knowledge_Sources::PRODUCTS === $source ? 'product' : $source;
	}

	public static function host( string $url ): string {
		return strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	}
}
