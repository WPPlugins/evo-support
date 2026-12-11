<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Mail_Log {

	const SCHEMA = 3;

	const OPTION = 'evo_support_mail_db';

	const TABLE = 'mail';

	public static function init(): void {
		add_action( 'evo_support_install', array( __CLASS__, 'install' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'maybe_install' ), 1 );
	}

	public static function log(): ?WordPlus_SDK_Mail_Log {
		$account = Evo_Support_Mail_Part::account();

		return $account ? $account->log() : null;
	}

	public static function maybe_install(): void {
		if ( (int) get_option( self::OPTION, 0 ) < self::SCHEMA && Evo_Support_Install::in_place() && self::log() ) {
			self::log()->maybe_install();
		}
	}

	public static function install(): void {
		if ( self::log() ) {
			self::log()->install();
		}
	}

	public static function uninstall(): void {
		global $wpdb;

		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', Evo_Support_Schema::table( self::TABLE ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		delete_option( self::OPTION );
	}

	public static function key( string $message_id ): string {
		return sha1( strtolower( trim( $message_id ) ) );
	}

	public static function add( string $direction, string $kind, string $message_id, int $conversation = 0, int $message = 0, string $address = '' ): int {
		return self::log() ? self::log()->add( $direction, $kind, $message_id, $conversation, $message, $address ) : 0;
	}

	public static function find( array $message_ids, string $direction = 'out' ): ?array {
		return self::log() ? self::log()->find( $message_ids, $direction ) : null;
	}

	public static function for_message( int $message ): ?array {
		return self::log() ? self::log()->for_message( $message ) : null;
	}

	public static function thread( int $conversation, int $limit = 20 ): array {
		return self::log() ? self::log()->thread( $conversation, $limit ) : array();
	}

	public static function parent( int $conversation ): string {
		return self::log() ? self::log()->parent( $conversation ) : '';
	}

	public static function taken_since( string $since, array $kinds = array( 'reply' ), string $address = '' ): int {
		return self::log() ? self::log()->taken_since( $since, $kinds, $address ) : 0;
	}

	private static function of_support( int $address ): array {
		return Evo_Support_Addresses::MAIN === $address ? array( 0, Evo_Support_Addresses::MAIN ) : array( $address, $address );
	}

	public static function came_to_since( int $address, string $since ): int {
		global $wpdb;

		if ( ! self::log() || ! Evo_Support_Schema::has_step( Evo_Support_Addresses::STEP ) ) {
			return 0;
		}

		$log  = self::log()->table();
		$conv = Evo_Support_Schema::table( 'conversations' );
		list( $first, $second ) = self::of_support( $address );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i m JOIN %i c ON c.id = m.conversation WHERE m.direction = 'in' AND m.kind IN ('new','reply') AND m.created_at >= %s AND c.mail_address IN (%d, %d)", $log, $conv, $since, $first, $second ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function last_to( int $address ): int {
		global $wpdb;

		if ( ! self::log() || ! Evo_Support_Schema::has_step( Evo_Support_Addresses::STEP ) ) {
			return 0;
		}

		$log  = self::log()->table();
		$conv = Evo_Support_Schema::table( 'conversations' );
		list( $first, $second ) = self::of_support( $address );
		$at   = (string) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(m.created_at) FROM %i m JOIN %i c ON c.id = m.conversation WHERE m.direction = 'in' AND m.kind IN ('new','reply') AND c.mail_address IN (%d, %d)", $log, $conv, $first, $second ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return '' !== $at ? (int) strtotime( $at . ' UTC' ) : 0;
	}

	public static function sent_to_since( string $kind, string $address, string $since ): bool {
		return self::log() && self::log()->sent_to_since( $kind, $address, $since );
	}

	public static function sent_about( int $conversation, string $kind ): bool {
		return self::log() && self::log()->sent_about( $conversation, $kind );
	}

	public static function widened(): bool {
		return (int) get_option( self::OPTION, 0 ) >= 2;
	}

	public static function store_address( string $address, string $mid ): array {
		return array(
			'address'      => Evo_Support_Stored::store( $address, self::context( $mid ), 512 ),
			'address_hash' => Evo_Support_Stored::hash( 'address', $address ),
		);
	}

	public static function read_address( string $stored, string $mid ): string {
		return (string) Evo_Support_Stored::read( $stored, self::context( $mid ) );
	}

	public static function context( string $mid ): string {
		return Evo_Support_Stored::context( 'mail:' . $mid . ':address' );
	}

	public static function of_address( string $address ): string {
		global $wpdb;

		list( $value, $hashes ) = self::address_match( $address );

		if ( null === $hashes ) {
			return $wpdb->prepare( 'address = %s', $value );
		}

		return $wpdb->prepare( '( address = %s OR address_hash IN (' . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ') )', array_merge( array( $value ), $hashes ) );
	}

	public static function address_match( string $address ): array {
		return array( strtolower( trim( $address ) ), self::widened() ? Evo_Support_Stored::hashes( 'address', $address ) : null );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Mail_Log', 'init' ) );
