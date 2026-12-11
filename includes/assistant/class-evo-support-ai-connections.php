<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_AI_Connections {

	const OPTION = 'evo_support_ai_connections';

	const OWNER = 'wordplus-support:connection:';

	const MAX_NAME = 60;

	const MANY = array( 'openai', 'anthropic', 'gemini' );

	public static function init(): void {
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	private static function named(): array {
		$all = get_option( self::OPTION, array() );

		return is_array( $all ) ? $all : array();
	}

	public static function main_id( string $provider ): string {
		return 'site:' . $provider;
	}

	public static function get( string $id ): ?array {
		if ( 0 === strpos( $id, 'site:' ) ) {
			$provider = substr( $id, 5 );

			return Evo_Support_AI::offers( $provider ) ? array(
				'id'       => $id,
				'provider' => $provider,
				'owner'    => '',
				'name'     => Evo_Support_AI::name( $provider ),
				'main'     => true,
			) : null;
		}

		if ( ! preg_match( '/^c(\d+)$/', $id, $match ) ) {
			return null;
		}

		$named = self::named()[ (int) $match[1] ] ?? null;

		return is_array( $named ) && Evo_Support_AI::offers( (string) $named['provider'] ) ? array(
			'id'       => $id,
			'provider' => (string) $named['provider'],
			'owner'    => self::OWNER . (int) $match[1],
			'name'     => (string) $named['name'],
			'main'     => false,
		) : null;
	}

	public static function ready( array $connection ): bool {
		return Evo_Support_AI::answers( (string) $connection['provider'], (string) $connection['owner'] );
	}

	public static function all(): array {
		$out = array();

		foreach ( Evo_Support_AI::offered() as $provider ) {
			$main = self::get( self::main_id( $provider ) );
			if ( $main && self::set_up( $provider ) ) {
				$out[] = $main;
			}
		}
		foreach ( array_keys( self::named() ) as $number ) {
			$named = self::get( 'c' . (int) $number );
			if ( $named ) {
				$out[] = $named;
			}
		}

		return $out;
	}

	public static function set_up( string $provider ): bool {
		if ( Evo_Support_AI_Endpoints::is( $provider ) ) {
			$present = Evo_Support_AI_Endpoints::present( $provider );

			return is_array( $present ) && ! empty( $present['saved'] );
		}

		return ! empty( Evo_Support_AI::present( $provider )['set'] );
	}

	public static function of( array $bot ): ?array {
		if ( 'own' === ( $bot['key'] ?? 'site' ) ) {
			return null;
		}

		$named = (string) ( $bot['connection'] ?? '' );
		$found = '' !== $named ? self::get( $named ) : null;

		return $found ?? self::get( self::main_id( (string) ( $bot['provider'] ?? '' ) ) );
	}

	public static function add( string $provider, string $key, string $name = '' ) {
		$key = (string) preg_replace( '/\s+/', '', $key );
		if ( ! in_array( $provider, self::MANY, true ) || ! Evo_Support_AI::offers( $provider ) ) {
			return new WP_Error( 'evo_support_ai_provider', __( 'Pick a provider of the list.', 'evo-support' ), array( 'status' => 400 ) );
		}
		if ( '' === $key ) {
			return new WP_Error( 'evo_support_ai_no_key', __( 'Paste the API key of your account.', 'evo-support' ), array( 'status' => 400 ) );
		}

		if ( ! self::set_up( $provider ) ) {
			Evo_Support_Assistant::check_key( $provider, $key );
			self::rename( self::main_id( $provider ), $name );

			return self::present( (array) self::get( self::main_id( $provider ) ) );
		}

		$named  = self::named();
		$number = empty( $named ) ? 1 : max( array_map( 'intval', array_keys( $named ) ) ) + 1;
		$named[ $number ] = array(
			'provider' => $provider,
			'name'     => self::clean_name( $name, sprintf( /* translators: %s: a provider, such as Anthropic */ __( '%s, another account', 'evo-support' ), Evo_Support_AI::name( $provider ) ) ),
		);
		update_option( self::OPTION, $named, false );
		self::check( 'c' . $number, $key );

		return self::present( (array) self::get( 'c' . $number ) );
	}

	public static function check( string $id, string $key ) {
		$connection = self::get( $id );
		if ( null === $connection ) {
			return self::gone();
		}

		$key = (string) preg_replace( '/\s+/', '', $key );
		if ( '' === $key ) {
			return new WP_Error( 'evo_support_ai_no_key', __( 'Paste the API key of your account.', 'evo-support' ), array( 'status' => 400 ) );
		}

		if ( $connection['main'] ) {
			Evo_Support_Assistant::check_key( (string) $connection['provider'], $key );
		} else {
			$instance = Evo_Support_AI::available() ? Evo_Support_AI::provider( (string) $connection['provider'], $key ) : null;
			$models   = null !== $instance ? $instance->models( array( 'fresh' => true ) ) : null;
			Evo_Support_AI::save(
				(string) $connection['provider'],
				$key,
				is_wp_error( $models ) || null === $models
					? array(
						'working' => false,
						'kind'    => is_wp_error( $models ) ? Evo_Support_AI::kind( $models ) : 'key',
						'said'    => is_wp_error( $models ) ? Evo_Support_AI::said( $models->get_error_message() ) : '',
					)
					: array( 'working' => true ),
				(string) $connection['owner']
			);
		}

		Evo_Support_Assistants::reindex();

		return self::present( $connection );
	}

	public static function rename( string $id, string $name ) {
		$connection = self::get( $id );
		if ( null === $connection ) {
			return self::gone();
		}

		$names = get_option( self::OPTION . '_main', array() );
		$names = is_array( $names ) ? $names : array();

		if ( $connection['main'] ) {
			$clean = self::clean_name( $name, '' );
			if ( '' === $clean ) {
				unset( $names[ $connection['provider'] ] );
			} else {
				$names[ $connection['provider'] ] = $clean;
			}
			update_option( self::OPTION . '_main', $names, false );
		} else {
			$named = self::named();
			$at    = (int) substr( $id, 1 );
			$named[ $at ]['name'] = self::clean_name( $name, (string) $named[ $at ]['name'] );
			update_option( self::OPTION, $named, false );
		}

		Evo_Support_Assistants::reindex();

		return self::present( (array) self::get( $id ) );
	}

	public static function remove( string $id ): bool {
		$connection = self::get( $id );
		if ( null === $connection ) {
			return false;
		}

		if ( $connection['main'] ) {
			if ( Evo_Support_AI_Endpoints::is( (string) $connection['provider'] ) ) {
				Evo_Support_AI_Endpoints::remove( (string) $connection['provider'] );
			} else {
				Evo_Support_AI::remove( (string) $connection['provider'] );
			}
			self::rename( $id, '' );
		} else {
			Evo_Support_AI::forget_owner( (string) $connection['owner'] );
			$named = self::named();
			unset( $named[ (int) substr( $id, 1 ) ] );
			update_option( self::OPTION, $named, false );
		}

		foreach ( Evo_Support_Assistants::all() as $bot ) {
			if ( $id === (string) ( $bot['connection'] ?? '' ) ) {
				Evo_Support_Assistants::save( (int) $bot['id'], array( 'connection' => '' ) );
			}
		}
		Evo_Support_Assistants::reindex();

		return true;
	}

	public static function name_of( array $connection ): string {
		if ( ! $connection['main'] ) {
			return (string) $connection['name'];
		}

		$names = get_option( self::OPTION . '_main', array() );
		$own   = is_array( $names ) ? (string) ( $names[ $connection['provider'] ] ?? '' ) : '';
		if ( '' !== $own ) {
			return $own;
		}

		foreach ( self::named() as $named ) {
			if ( (string) $named['provider'] === $connection['provider'] ) {
				/* translators: %s: a provider, such as Anthropic */
				return sprintf( __( '%s, main account', 'evo-support' ), Evo_Support_AI::name( (string) $connection['provider'] ) );
			}
		}

		return Evo_Support_AI::name( (string) $connection['provider'] );
	}

	public static function present( array $connection ): array {
		$used = array();
		$ids  = array();
		foreach ( Evo_Support_Assistants::all() as $bot ) {
			$on = self::of( $bot );
			if ( $on && $on['id'] === $connection['id'] ) {
				$used[] = (string) $bot['name'];
				$ids[]  = (int) $bot['id'];
			}
		}

		$endpoint = Evo_Support_AI_Endpoints::is( (string) $connection['provider'] ) ? Evo_Support_AI_Endpoints::present( (string) $connection['provider'] ) : null;
		$cost     = 0.0;
		foreach ( $ids as $bot ) {
			$cost += (float) Evo_Support_AI_Usage::month( '', null, $bot )['cost'];
		}

		return array(
			'id'       => (string) $connection['id'],
			'provider' => (string) $connection['provider'],
			'name'     => self::name_of( $connection ),
			'main'     => (bool) $connection['main'],
			'key'      => Evo_Support_AI::present( (string) $connection['provider'], (string) $connection['owner'] ),
			'endpoint' => is_array( $endpoint ) && 'url' === (string) ( $endpoint['address'] ?? '' ) ? (string) ( '' !== (string) $endpoint['typed'] ? $endpoint['typed'] : $endpoint['base'] ) : '',
			'ready'    => self::ready( $connection ),
			'error'    => is_array( $endpoint ) ? (string) ( $endpoint['error'] ?? '' ) : '',
			'used'     => $used,
			'cost'     => round( $cost, 6 ),
		);
	}

	public static function listed(): array {
		return array_map( array( __CLASS__, 'present' ), self::all() );
	}

	private static function clean_name( string $name, string $default ): string {
		$name = mb_substr( trim( sanitize_text_field( $name ) ), 0, self::MAX_NAME );

		return '' !== $name ? $name : $default;
	}

	private static function gone(): WP_Error {
		return new WP_Error( 'evo_support_ai_connection', __( 'That provider is not set up any more.', 'evo-support' ), array( 'status' => 404 ) );
	}

	public static function uninstall(): void {
		foreach ( array_keys( self::named() ) as $number ) {
			Evo_Support_AI::forget_owner( self::OWNER . (int) $number );
		}
		delete_option( self::OPTION );
		delete_option( self::OPTION . '_main' );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_AI_Connections', 'init' ) );
