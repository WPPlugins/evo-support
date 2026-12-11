<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Secrets {

	const OWNER = 'wordplus-support';

	const OPTION = 'evo_support_secrets';

	const PREFIX = 'ls1:';

	public static function init(): void {
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	private static function store() {
		return function_exists( 'wordplus_secrets' ) ? wordplus_secrets() : null;
	}

	public static function get( string $name ): string {
		$store = self::store();
		$value = $store ? (string) $store->get( self::OWNER, $name ) : '';

		return '' !== $value ? $value : self::before( $name );
	}

	public static function has( string $name ): bool {
		return '' !== self::get( $name );
	}

	public static function present( string $name ): array {
		$store = self::store();
		$shown = $store ? (array) $store->present( self::OWNER, $name ) : array();

		return array(
			'set' => ! empty( $shown['set'] ),
			'end' => (string) ( $shown['end'] ?? '' ),
		);
	}

	public static function set( string $name, string $value ): bool {
		$store = self::store();

		if ( ! $store ) {
			return false;
		}

		self::drop_before( $name );

		return (bool) $store->set( self::OWNER, $name, $value, self::OWNER );
	}

	public static function move(): bool {
		$store = self::store();
		$all   = get_option( self::OPTION, null );

		if ( null === $all ) {
			return true;
		}

		if ( ! $store ) {
			return false;
		}

		$left = array();
		foreach ( is_array( $all ) ? $all : array() as $name => $sealed ) {
			$plain = self::open( (string) $sealed );

			if ( null === $plain || '' === $plain ) {
				continue;
			}

			if ( ! $store->adopt( self::OWNER, (string) $name, $plain, self::OWNER ) ) {
				$left[ $name ] = $sealed;
			}
		}

		if ( empty( $left ) ) {
			delete_option( self::OPTION );

			return true;
		}

		update_option( self::OPTION, $left, false );

		return false;
	}

	private static function before( string $name ): string {
		$all = get_option( self::OPTION, array() );

		if ( ! is_array( $all ) || empty( $all[ $name ] ) ) {
			return '';
		}

		return (string) self::open( (string) $all[ $name ] );
	}

	private static function drop_before( string $name ): void {
		$all = get_option( self::OPTION, null );

		if ( ! is_array( $all ) || ! array_key_exists( $name, $all ) ) {
			return;
		}

		unset( $all[ $name ] );
		if ( empty( $all ) ) {
			delete_option( self::OPTION );
		} else {
			update_option( self::OPTION, $all, false );
		}
	}

	public static function open( string $sealed ): ?string {
		if ( 0 !== strpos( $sealed, self::PREFIX ) ) {
			return null;
		}

		$bytes = base64_decode( substr( $sealed, strlen( self::PREFIX ) ), true );
		if ( false === $bytes || strlen( $bytes ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES ) {
			return null;
		}

		try {
			$value = sodium_crypto_secretbox_open( substr( $bytes, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $bytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), self::key() );
		} catch ( Throwable $error ) {
			return null;
		}

		return false === $value ? null : $value;
	}

	private static function key(): string {
		return hash_hmac( 'sha256', 'evo-support-secrets', wp_salt( 'auth' ) . wp_salt( 'secure_auth' ), true );
	}

	public static function uninstall(): void {
		delete_option( self::OPTION );

		$store = self::store();
		if ( $store ) {
			$store->forget_owner( self::OWNER );
		}
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Secrets', 'init' ) );
