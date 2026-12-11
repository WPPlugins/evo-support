<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Limits {

	const PLUGIN = 'wordplus-support';

	const RULES = array(
		'start'   => array(
			'visitor' => array( 10, HOUR_IN_SECONDS ),
			'ip'      => array( 30, HOUR_IN_SECONDS ),
		),
		'message' => array(
			'visitor' => array( 60, 10 * MINUTE_IN_SECONDS ),
			'ip'      => array( 300, 10 * MINUTE_IN_SECONDS ),
		),
		'visit'   => array(
			'visitor' => array( 60, MINUTE_IN_SECONDS ),
			'ip'      => array( 600, MINUTE_IN_SECONDS ),
		),
		'answer'  => array(
			'ip' => array( 100, HOUR_IN_SECONDS ),
		),
		'link'    => array(
			'visitor' => array( 1, HOUR_IN_SECONDS ),
			'ip'      => array( 10, HOUR_IN_SECONDS ),
		),
		'form'    => array(
			'visitor' => array( 5, HOUR_IN_SECONDS ),
			'ip'      => array( 5, HOUR_IN_SECONDS ),
		),
		'upload'  => array(
			'visitor' => array( 60, HOUR_IN_SECONDS ),
			'ip'      => array( 60, HOUR_IN_SECONDS ),
		),
		'details' => array(
			'visitor' => array( 20, HOUR_IN_SECONDS ),
			'ip'      => array( 600, HOUR_IN_SECONDS ),
		),
		'call'    => array(
			'visitor' => array( 10, 10 * MINUTE_IN_SECONDS ),
			'ip'      => array( 60, 10 * MINUTE_IN_SECONDS ),
		),
		'refused' => array(
			'ip' => array( 10, HOUR_IN_SECONDS ),
		),
	);

	private static $limits = null;

	public static function init(): void {
		add_action( 'evo_support_daily', array( __CLASS__, 'clean' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	public static function install(): void {
		$engine = self::limits();
		if ( $engine ) {
			$engine->store()->install();
		}

		$spam = function_exists( 'wordplus_spam' ) ? wordplus_spam() : null;
		if ( $spam ) {
			$spam->store()->install();
		}
	}

	public static function limits() {
		if ( null !== self::$limits ) {
			return self::$limits;
		}

		$spam = function_exists( 'wordplus_spam' ) ? wordplus_spam() : null;

		if ( $spam && method_exists( $spam, 'limits' ) ) {
			self::$limits = $spam->limits();
		} else {
			foreach ( array( 'limits', 'counters' ) as $file ) {
				$path = EVO_SUPPORT_DIR . 'vendor/sdk/src/class-spam-' . $file . '.php';
				if ( is_readable( $path ) ) {
					require_once $path;
				}
			}

			self::$limits = class_exists( 'WordPlus_SDK_Spam_Limits' ) ? new WordPlus_SDK_Spam_Limits( $spam ) : null;
		}

		return self::$limits;
	}

	public static function who(): string {
		$user = get_current_user_id();
		if ( $user > 0 ) {
			return 'u' . $user;
		}

		$guest = Evo_Support_Visitors::guest_id();

		return $guest < 0 ? 'g' . $guest : '';
	}

	public static function actor(): int {
		$user = get_current_user_id();
		if ( $user > 0 ) {
			return $user;
		}

		$guest = Evo_Support_Visitors::guest_id();

		return $guest < 0 ? $guest : 0;
	}

	public static function actor_of( array $visitor ): int {
		$user = (int) ( $visitor['user_id'] ?? 0 );

		return $user > 0 ? $user : min( 0, (int) ( $visitor['visitor_id'] ?? 0 ) );
	}

	public static function writes( int $conversation ) {
		$who = self::who();

		$row = $conversation > 0 ? Evo_Support_Conversations::find( $conversation ) : null;
		if ( $conversation <= 0 || ( $row && 'new' === Evo_Support_Conversations::after_close( $row ) ) ) {
			$start = self::hit( 'start', $who );
			if ( is_wp_error( $start ) ) {
				return $start;
			}
		}

		return self::hit( 'message', $who );
	}

	public static function uploads() {
		return self::hit( 'message', self::who() );
	}

	public static function hit( string $action, string $who, ?int $now = null ) {
		$engine = self::limits();
		if ( ! isset( self::RULES[ $action ] ) || ! $engine ) {
			return true;
		}

		$limits = array();
		foreach ( array( 'visitor' => $who, 'ip' => Evo_Support_Client::raw_ip( Evo_Support_Client::server() ) ) as $scope => $value ) {
			if ( '' === $value || ! isset( self::RULES[ $action ][ $scope ] ) ) {
				continue;
			}

			list( $most, $window ) = self::rule( $action, $scope );
			$limits[ $scope ]      = array(
				'subject' => $value,
				'limit'   => $most,
				'window'  => $window,
			);
		}

		$answer = $engine->throttle(
			array(
				'plugin' => self::PLUGIN,
				'action' => $action,
				'actor'  => self::actor(),
				'limits' => $limits,
				'now'    => $now ?? time(),
			)
		);

		if ( ! empty( $answer['allowed'] ) ) {
			return true;
		}

		do_action( 'evo_support_limited', $action, (array) $answer['over'], self::actor() );

		return self::refusal( $action, (int) $answer['retry'] );
	}

	public static function rule( string $action, string $scope ): array {
		list( $most, $window ) = self::RULES[ $action ][ $scope ];

		$limit = (array) apply_filters(
			'evo_support_limit',
			array(
				'most'   => $most,
				'window' => $window,
			),
			$action,
			$scope
		);

		return array( max( 0, (int) ( $limit['most'] ?? $most ) ), max( 1, (int) ( $limit['window'] ?? $window ) ) );
	}

	private static function refusal( string $action, int $retry ): WP_Error {
		switch ( $action ) {
			case 'start':
				$text = __( 'Many chats were started from here lately. Wait a few minutes, then try again.', 'evo-support' );
				break;
			case 'message':
				$text = __( 'That was a lot of messages at once. Wait a moment, then send this one again.', 'evo-support' );
				break;
			case 'form':
				$text = __( 'This form was sent many times from here in the last hour. Try again later, or write to us in the chat.', 'evo-support' );
				break;
			case 'upload':
				$text = __( 'Many files were picked from here in the last hour. Try again later.', 'evo-support' );
				break;
			case 'details':
				$text = __( 'Your details were changed many times from here lately. Try again later.', 'evo-support' );
				break;
			default:
				$text = __( 'The site is busy. It will try again in a moment.', 'evo-support' );
		}

		return new WP_Error(
			'evo_support_slow_down',
			$text,
			array(
				'status' => 429,
				'retry'  => max( 1, $retry ),
			)
		);
	}

	public static function adopt( string $table ): bool {
		global $wpdb;

		$engine = self::limits();
		if ( ! $engine ) {
			return false;
		}

		$now  = time();
		$last = '';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		do {
			$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT name, hits, ends FROM %i WHERE ends > %d AND name > %s ORDER BY name ASC LIMIT 500', $table, $now, $last ), ARRAY_A );
			if ( ! empty( $rows ) ) {
				$engine->import( self::PLUGIN, $rows );
				$last = (string) end( $rows )['name'];
			}
		} while ( count( $rows ) >= 500 );

		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) );
		// phpcs:enable

		return true;
	}

	public static function clean(): void {
		$engine = self::limits();
		if ( $engine ) {
			$engine->prune();
		}
	}

	public static function uninstall(): void {
		$engine = self::limits();
		if ( $engine ) {
			$engine->clear( self::PLUGIN );
		}
	}

	public static function forget( array $visitors ): bool {
		$spam = function_exists( 'wordplus_spam' ) ? wordplus_spam() : null;
		if ( ! $spam ) {
			return false;
		}

		$gone = 0;
		foreach ( array_unique( array_map( array( __CLASS__, 'actor_of' ), $visitors ) ) as $actor ) {
			if ( 0 !== $actor ) {
				$gone += (int) $spam->forget( self::PLUGIN, $actor );
			}
		}

		return $gone > 0;
	}

	public static function note( array $visitor, string $event, int $by ): void {
		$spam  = function_exists( 'wordplus_spam' ) ? wordplus_spam() : null;
		$actor = self::actor_of( $visitor );

		if ( $spam && 0 !== $actor ) {
			$spam->note( self::PLUGIN, $actor, $event, (string) $by );
		}
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Limits', 'init' ) );
