<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Stored {

	const ROOMS = array(
		'email'    => 512,
		'ip'       => 255,
		'city'     => 255,
		'referrer' => 512,
		'reason'   => 0,
		'subject'  => 1024,
		'name'     => 512,
		'address'  => 512,
		'title'    => 1500,
		'query'    => 1200,
	);

	const VISITOR_FIELDS = array( 'email', 'ip', 'city', 'referrer' );

	const BLOCK_FIELDS = array( 'email', 'ip', 'reason' );

	const NO_HASH = '-';

	private static $handler = '';

	public static function handle( string $handler ): void {
		self::$handler = '' !== $handler && class_exists( $handler ) ? $handler : '';
	}

	public static function handled(): bool {
		return '' !== self::$handler;
	}

	public static function ready(): bool {
		return self::handled() && (bool) call_user_func( array( self::$handler, 'ready' ) );
	}

	private static function ask( string $method, array $args ) {
		return call_user_func_array( array( self::$handler, $method ), $args );
	}

	public static function context( string $what, ?int $blog = null ): string {
		return ( null === $blog ? get_current_blog_id() : $blog ) . ':' . $what;
	}

	public static function kind( string $kind, ?int $blog = null ): string {
		return $kind . '.' . ( null === $blog ? get_current_blog_id() : $blog );
	}

	public static function passage_context( string $source, int $source_id, string $key, ?int $blog = null ): string {
		return self::context( 'passage:' . $source . ':' . $source_id . ':' . $key . ':', $blog );
	}

	public static function knowledge_wide( ?int $blog = null ): bool {
		$version = null !== $blog && is_multisite() && get_current_blog_id() !== $blog ? get_blog_option( $blog, Evo_Support_Knowledge::DB_OPTION ) : get_option( Evo_Support_Knowledge::DB_OPTION );

		return (int) $version >= Evo_Support_Knowledge::SEALED_SCHEMA;
	}

	public static function wanted(): bool {
		return self::handled() && (bool) self::ask( 'wanted', array() );
	}

	public static function widened(): bool {
		return self::handled() && (bool) self::ask( 'widened', array() );
	}

	public static function active(): bool {
		return self::handled() && (bool) self::ask( 'active', array() );
	}

	public static function knowledge_active(): bool {
		return self::handled() && (bool) self::ask( 'knowledge_active', array() );
	}

	public static function searching(): bool {
		return self::handled() && (bool) self::ask( 'searching', array() );
	}

	public static function is_kept( $value ): bool {
		if ( self::handled() ) {
			return (bool) self::ask( 'is_kept', array( $value ) );
		}

		return is_string( $value ) && 1 === preg_match( '/^wpe1\.[0-9a-f]{8}\.[A-Za-z0-9_-]{54,}$/', $value );
	}

	public static function store( string $value, string $context, int $room = 0 ): string {
		return self::handled() ? (string) self::ask( 'store', array( $value, $context, $room ) ) : $value;
	}

	public static function read( $value, string $context, string $fallback = '' ) {
		if ( self::handled() ) {
			return self::ask( 'read', array( $value, $context, $fallback ) );
		}

		return self::is_kept( $value ) ? $fallback : $value;
	}

	public static function read_or_null( $value, string $context ) {
		if ( self::handled() ) {
			return self::ask( 'read_or_null', array( $value, $context ) );
		}

		return self::is_kept( $value ) ? null : $value;
	}

	public static function unreadable(): string {
		return self::handled() ? (string) self::ask( 'unreadable', array() ) : __( 'This message cannot be read on this site.', 'evo-support' );
	}

	public static function hash( string $field, string $value ): string {
		return self::handled() ? (string) self::ask( 'hash', array( $field, $value ) ) : '';
	}

	public static function lookup( string $field, string $value ): string {
		return self::handled() ? (string) self::ask( 'lookup', array( $field, $value ) ) : '';
	}

	public static function lookups( string $field, string $value ): array {
		return self::handled() ? (array) self::ask( 'lookups', array( $field, $value ) ) : array();
	}

	public static function hashes( string $field, string $value ): array {
		return array_merge( array( self::NO_HASH ), array_map( 'strval', self::lookups( $field, $value ) ) );
	}

	public static function where( string $column, string $hash, string $field, string $value ): string {
		global $wpdb;

		if ( self::handled() ) {
			return (string) self::ask( 'where', array( $column, $hash, $field, $value ) );
		}

		$names = explode( '.', $column, 2 );
		$value = strtolower( trim( $value ) );

		return 2 === count( $names ) ? $wpdb->prepare( '%i.%i = %s', $names[0], $names[1], $value ) : $wpdb->prepare( '%i = %s', $column, $value );
	}

	public static function store_meta( string $kind, array $meta, int $conversation ): string {
		return self::handled() ? (string) self::ask( 'store_meta', array( $kind, $meta, $conversation ) ) : (string) wp_json_encode( (object) $meta );
	}

	public static function read_meta( string $kind, string $stored, int $conversation ): ?array {
		if ( self::handled() ) {
			$meta = self::ask( 'read_meta', array( $kind, $stored, $conversation ) );

			return is_array( $meta ) ? $meta : null;
		}

		if ( self::is_kept( $stored ) ) {
			return null;
		}

		$meta = json_decode( $stored, true );
		$meta = is_array( $meta ) ? $meta : array();
		foreach ( $meta as $field => $value ) {
			if ( self::is_kept( $value ) ) {
				$meta[ $field ] = '';
			}
		}

		return $meta;
	}

	public static function store_files( string $context, array $paths ): string {
		return self::handled() ? (string) self::ask( 'store_files', array( $context, $paths ) ) : '';
	}

	public static function file_response( array $row, WP_REST_Request $request ): ?WP_REST_Response {
		if ( ! self::handled() ) {
			return null;
		}

		$response = self::ask( 'file_response', array( $row, $request ) );

		return $response instanceof WP_REST_Response ? $response : null;
	}

	public static function file_bytes( array $row, string $path ): ?string {
		if ( ! self::handled() ) {
			return null;
		}

		$bytes = self::ask( 'file_bytes', array( $row, $path ) );

		return is_string( $bytes ) ? $bytes : null;
	}

	public static function index_message( array $message ): void {
		if ( self::handled() ) {
			self::ask( 'index_message', array( $message ) );
		}
	}

	public static function index_visitor( int $id, string $email ): void {
		if ( self::handled() ) {
			self::ask( 'index_visitor', array( $id, $email ) );
		}
	}

	public static function index_subject( int $id, string $subject ): void {
		if ( self::handled() ) {
			self::ask( 'index_subject', array( $id, $subject ) );
		}
	}

	public static function unindex_conversation( int $id ): void {
		if ( self::handled() ) {
			self::ask( 'unindex_conversation', array( $id ) );
		}
	}

	public static function unindex_visitors( array $ids ): void {
		if ( self::handled() ) {
			self::ask( 'unindex_visitors', array( $ids ) );
		}
	}

	public static function find_visitors( string $query, int $limit = 200 ): array {
		return self::handled() ? array_map( 'intval', (array) self::ask( 'find_visitors', array( $query, $limit ) ) ) : array();
	}

	public static function find_conversations( string $query, int $limit = 200 ): array {
		return self::handled() ? array_map( 'intval', (array) self::ask( 'find_conversations', array( $query, $limit ) ) ) : array();
	}

	public static function store_passage( string $title, string $text, string $context ): array {
		return self::handled() ? (array) self::ask( 'store_passage', array( $title, $text, $context ) ) : array( $title, $text );
	}

	public static function read_passage( array $row ): array {
		if ( self::handled() ) {
			return (array) self::ask( 'read_passage', array( $row ) );
		}

		$row['title'] = (string) self::read( (string) $row['title'], '' );
		$row['text']  = (string) self::read( (string) $row['text'], '' );

		return $row;
	}

	public static function index_passages( array $passages ): void {
		if ( self::handled() ) {
			self::ask( 'index_passages', array( $passages ) );
		}
	}

	public static function unindex_passages( array $ids ): void {
		if ( self::handled() ) {
			self::ask( 'unindex_passages', array( $ids ) );
		}
	}

	public static function find_passages( string $word ): array {
		return self::handled() ? array_map( 'intval', (array) self::ask( 'find_passages', array( $word ) ) ) : array();
	}
}
