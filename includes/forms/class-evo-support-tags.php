<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Tags {

	const MOST   = 20;
	const LENGTH = 40;

	public static function clean( $tags ): array {
		$list = is_array( $tags ) ? $tags : explode( ',', (string) $tags );
		$out  = array();
		$seen = array();

		foreach ( $list as $tag ) {
			$tag = trim( str_replace( ',', ' ', sanitize_text_field( is_scalar( $tag ) ? (string) $tag : '' ) ) );
			$tag = trim( mb_substr( (string) preg_replace( '/\s+/u', ' ', $tag ), 0, self::LENGTH ) );
			$key = mb_strtolower( $tag );
			if ( '' === $tag || isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$out[]        = $tag;
		}

		return array_slice( $out, 0, self::MOST );
	}

	public static function column( array $tags ): string {
		$tags = self::clean( $tags );

		return empty( $tags ) ? '' : ',' . implode( ',', $tags ) . ',';
	}

	public static function of( ?array $row ): array {
		return self::clean( trim( (string) ( $row['tags'] ?? '' ), ',' ) );
	}

	public static function set( int $conversation, array $tags ): array {
		if ( $conversation <= 0 || ! Evo_Support_Schema::has_step( Evo_Support_Schema::FORMS_PART ) ) {
			return array();
		}

		$column = self::column( $tags );
		Evo_Support_Conversations::update( $conversation, array( 'tags' => $column ) );

		return self::clean( trim( $column, ',' ) );
	}

	public static function add( int $conversation, array $tags ): array {
		$row = Evo_Support_Conversations::find( $conversation );

		return self::set( $conversation, array_merge( self::of( $row ), $tags ) );
	}

	public static function where( string $alias, string $tag ): string {
		global $wpdb;

		$tag = self::clean( array( $tag ) )[0] ?? '';
		if ( '' === $tag ) {
			return '';
		}

		return $wpdb->prepare( '%i.tags LIKE %s', $alias, '%,' . $wpdb->esc_like( $tag ) . ',%' );
	}
}
