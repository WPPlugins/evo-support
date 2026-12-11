<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Replies {

	const USES = 'evo_support_reply_uses';

	const MONTHS = 3;

	public static function init(): void {
		add_action( 'evo_support_message', array( __CLASS__, 'counted' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	public static function check( array $replies ): array {
		$out   = array();
		$seen  = array();
		$known = array_map( 'intval', array_column( Evo_Support_Departments::all(), 'id' ) );

		foreach ( $replies as $reply ) {
			if ( ! is_array( $reply ) ) {
				continue;
			}

			$id = sanitize_key( (string) ( $reply['id'] ?? '' ) );
			if ( '' === $id || isset( $seen[ $id ] ) ) {
				$id = 'r' . strtolower( wp_generate_password( 8, false ) );
			}
			$seen[ $id ] = true;

			$shared = ! array_key_exists( 'shared', $reply ) || (bool) $reply['shared'];
			$owner  = absint( $reply['owner'] ?? 0 );

			$out[] = array(
				'id'     => $id,
				'title'  => sanitize_text_field( (string) ( $reply['title'] ?? '' ) ),
				'text'   => sanitize_textarea_field( (string) ( $reply['text'] ?? '' ) ),
				'shared' => $shared || 0 === $owner,
				'owner'  => $shared ? 0 : $owner,
				'departments' => is_array( $reply['departments'] ?? null ) ? array_values( array_intersect( $known, array_map( 'absint', array_filter( $reply['departments'], 'is_numeric' ) ) ) ) : array(),
			);
		}

		return $out;
	}

	public static function department_removed( int $id ): void {
		$replies = (array) Evo_Support_Settings::get( 'replies' );
		$changed = false;

		foreach ( $replies as $index => $reply ) {
			$kept = array_map( 'intval', (array) ( $reply['departments'] ?? array() ) );
			if ( in_array( $id, $kept, true ) ) {
				$replies[ $index ]['departments'] = array_values( array_diff( $kept, array( $id ) ) );
				$changed                          = true;
			}
		}

		if ( $changed ) {
			Evo_Support_Settings::save( array( 'replies' => $replies ) );
		}
	}

	public static function for_user( int $user_id ): array {
		return array_values(
			array_filter(
				(array) Evo_Support_Settings::get( 'replies' ),
				static function ( $reply ) use ( $user_id ) {
					return is_array( $reply ) && ( ! empty( $reply['shared'] ) || (int) ( $reply['owner'] ?? 0 ) === $user_id );
				}
			)
		);
	}

	public static function save( array $replies, int $user_id ): array {
		foreach ( $replies as $index => $reply ) {
			if ( is_array( $reply ) && array_key_exists( 'shared', $reply ) && ! $reply['shared'] ) {
				$replies[ $index ]['owner'] = $user_id;
			}
		}

		$others = array_values(
			array_filter(
				(array) Evo_Support_Settings::get( 'replies' ),
				static function ( $reply ) use ( $user_id ) {
					return is_array( $reply ) && empty( $reply['shared'] ) && (int) ( $reply['owner'] ?? 0 ) !== $user_id;
				}
			)
		);

		Evo_Support_Settings::save( array( 'replies' => array_merge( self::check( $replies ), $others ) ) );

		return self::for_user( $user_id );
	}

	public static function counted( array $message ): void {
		$meta = is_array( $message['meta'] ?? null ) ? $message['meta'] : array();

		if ( 'team' === ( $message['author_type'] ?? '' ) && ! empty( $meta['reply'] ) ) {
			self::used( (string) $meta['reply'] );
		}
	}

	public static function used( string $id, ?int $now = null ): void {
		$id = sanitize_key( $id );
		if ( '' === $id ) {
			return;
		}

		$month = gmdate( 'Y-m', $now ?? time() );
		$uses  = get_option( self::USES, array() );
		$uses  = is_array( $uses ) ? $uses : array();

		$uses[ $month ][ $id ] = (int) ( $uses[ $month ][ $id ] ?? 0 ) + 1;

		krsort( $uses );
		update_option( self::USES, array_slice( $uses, 0, self::MONTHS, true ), false );
	}

	public static function stats( ?int $now = null ): array {
		$uses  = get_option( self::USES, array() );
		$month = is_array( $uses ) ? ( $uses[ gmdate( 'Y-m', $now ?? time() ) ] ?? array() ) : array();

		return array_map( 'intval', (array) $month );
	}

	public static function uninstall(): void {
		delete_option( self::USES );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Replies', 'init' ) );
