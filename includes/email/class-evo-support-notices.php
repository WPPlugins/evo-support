<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Notices {

	const OPTION = 'evo_support_notices';

	const TYPES = array( 'warning', 'error' );

	public static function init(): void {
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	public static function all(): array {
		$all = get_option( self::OPTION, array() );

		return is_array( $all ) ? $all : array();
	}

	public static function listed(): array {
		$out = array();

		foreach ( self::all() as $id => $notice ) {
			$out[] = array( 'id' => (string) $id ) + $notice;
		}

		usort(
			$out,
			static function ( $a, $b ) {
				return (int) $b['since'] - (int) $a['since'];
			}
		);

		return $out;
	}

	public static function set( string $id, array $notice ): bool {
		$id  = sanitize_key( $id );
		$all = self::all();
		$new = ! isset( $all[ $id ] );

		$kept = array(
			'type'     => in_array( $notice['type'] ?? '', self::TYPES, true ) ? $notice['type'] : 'warning',
			'title'    => sanitize_text_field( (string) ( $notice['title'] ?? '' ) ),
			'text'     => sanitize_textarea_field( (string) ( $notice['text'] ?? '' ) ),
			'since'    => $new ? (int) ( $notice['since'] ?? Evo_Support_Time::ms( Evo_Support_Time::now() ) ) : (int) $all[ $id ]['since'],
			'settings' => sanitize_key( (string) ( $notice['settings'] ?? '' ) ),
		);

		if ( ! $new && $all[ $id ] === $kept ) {
			return false;
		}

		$all[ $id ] = $kept;
		update_option( self::OPTION, $all, false );
		self::tell();

		if ( $new ) {
			Evo_Support_Mail::notice( $kept );
		}

		return $new;
	}

	public static function clear( string $id, array $details = array() ): void {
		$all = self::all();
		$id  = sanitize_key( $id );

		if ( ! isset( $all[ $id ] ) ) {
			return;
		}

		unset( $all[ $id ] );
		update_option( self::OPTION, $all, false );
		Evo_Support_Events::add( 'team', 'notice_fixed', array( 'id' => $id ) + $details );
		self::tell();
	}

	private static function tell(): void {
		Evo_Support_Events::add( 'team', 'notices', array( 'notices' => self::listed() ) );
	}

	public static function admin_data( $data, $screen ) {
		$data = (array) $data;

		if ( 'inbox' === $screen ) {
			$data['notices']        = self::listed();
			$data['manageSettings'] = current_user_can( Evo_Support_Team::MANAGE );
		}

		return $data;
	}

	public static function uninstall(): void {
		delete_option( self::OPTION );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Notices', 'init' ) );
