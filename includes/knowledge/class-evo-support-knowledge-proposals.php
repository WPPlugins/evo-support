<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Knowledge_Proposals {

	const OPTION = 'evo_support_kb_proposals';

	const HOOK = 'evo_support_kb_discover';

	const AGAIN = WEEK_IN_SECONDS;

	const RETRY = DAY_IN_SECONDS;

	const PER_RUN = 3;

	const SECONDS = 40;

	const PER_WEBSITE = 25;

	public static function init(): void {
		add_action( Evo_Support_Install::DAILY, array( __CLASS__, 'soon' ) );
		add_action( self::HOOK, array( __CLASS__, 'run' ) );
		add_action( 'add_option_' . Evo_Support_Websites::OPTION, array( __CLASS__, 'soon' ) );
		add_action( 'update_option_' . Evo_Support_Websites::OPTION, array( __CLASS__, 'soon' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	public static function soon(): void {
		if ( ! wp_next_scheduled( self::HOOK ) && self::due() ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::HOOK );
		}
	}

	public static function host_of( array $website ): ?string {
		foreach ( (array) ( $website['addresses'] ?? array() ) as $address ) {
			$address = (string) $address;
			if ( '' !== $address && false === strpos( $address, '*' ) ) {
				return $address;
			}
		}

		return null;
	}

	public static function state(): array {
		$state = get_option( self::OPTION, array() );

		return is_array( $state ) ? $state : array();
	}

	public static function due( ?int $now = null ): array {
		$now   = $now ?? time();
		$state = self::state();
		$due   = array();

		foreach ( Evo_Support_Websites::all() as $website ) {
			$host = self::host_of( $website );
			if ( null === $host ) {
				continue;
			}
			$kept = $state[ $website['id'] ] ?? null;
			$wait = ! empty( $kept['failed'] ) ? self::RETRY : self::AGAIN;
			if ( ! is_array( $kept ) || $host !== ( $kept['host'] ?? '' ) || $now - (int) ( $kept['checked'] ?? 0 ) >= $wait ) {
				$due[] = $website;
			}
		}

		return $due;
	}

	public static function run( ?int $now = null ): void {
		$now   = $now ?? time();
		$state = self::state();
		$ids   = array_column( Evo_Support_Websites::all(), 'id' );
		$until = microtime( true ) + self::SECONDS;

		$state = array_intersect_key( $state, array_flip( $ids ) );
		update_option( self::OPTION, $state, false );

		$due    = self::due( $now );
		$looked = 0;
		foreach ( array_slice( $due, 0, self::PER_RUN ) as $website ) {
			$left = (int) floor( $until - microtime( true ) );
			if ( $left < 5 ) {
				break;
			}
			++$looked;
			$host  = (string) self::host_of( $website );
			$kept  = $state[ $website['id'] ] ?? array();
			$same  = is_array( $kept ) && $host === ( $kept['host'] ?? '' );
			$found = Evo_Support_Knowledge_Part::websites()->discover( $host, min( self::PER_WEBSITE, $left ) );

			$state[ $website['id'] ] = array(
				'host'      => $host,
				'checked'   => $now,
				'failed'    => is_wp_error( $found ),
				'found'     => is_wp_error( $found ) ? ( $same ? (array) ( $kept['found'] ?? array() ) : array() ) : self::clean( $found ),
				'dismissed' => $same ? array_values( (array) ( $kept['dismissed'] ?? array() ) ) : array(),
			);
			update_option( self::OPTION, $state, false );
		}

		if ( count( $due ) > $looked && ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::HOOK );
		}
	}

	private static function clean( array $found ): array {
		$kept = array();
		foreach ( $found as $one ) {
			$url  = esc_url_raw( (string) ( $one['url'] ?? '' ), array( 'https' ) );
			$kind = (string) ( $one['kind'] ?? '' );
			if ( '' === $url || ! in_array( $kind, array( 'llms', 'sitemap' ), true ) ) {
				continue;
			}
			$kept[] = array(
				'url'     => $url,
				'kind'    => $kind,
				'title'   => sanitize_text_field( (string) ( $one['title'] ?? '' ) ),
				'count'   => max( 0, (int) ( $one['count'] ?? 0 ) ),
				'more'    => ! empty( $one['more'] ),
				'summary' => sanitize_text_field( (string) ( $one['summary'] ?? '' ) ),
			);
		}

		return $kept;
	}

	public static function list(): array {
		$state   = self::state();
		$sources = array_map(
			static function ( $source ) {
				return (string) ( $source['url'] ?? '' );
			},
			Evo_Support_Knowledge_Websites::sources()
		);
		$list    = array();

		foreach ( Evo_Support_Websites::all() as $website ) {
			$kept = $state[ $website['id'] ] ?? null;
			if ( ! is_array( $kept ) || self::host_of( $website ) !== ( $kept['host'] ?? '' ) ) {
				continue;
			}
			$dismissed = (array) ( $kept['dismissed'] ?? array() );
			$offers    = array();
			foreach ( (array) ( $kept['found'] ?? array() ) as $one ) {
				if ( in_array( $one['url'], $dismissed, true ) ) {
					continue;
				}
				foreach ( $sources as $read ) {
					if ( self::site_of( $read ) === self::site_of( $one['url'] ) ) {
						continue 3;
					}
				}
				$offers[] = array(
					'url'     => $one['url'],
					'kind'    => $one['kind'],
					'title'   => $one['title'],
					'summary' => $one['summary'],
				);
			}
			if ( $offers ) {
				$list[] = array(
					'website' => $website['id'],
					'name'    => $website['name'],
					'offers'  => $offers,
				);
			}
		}

		return $list;
	}

	private static function site_of( string $url ): string {
		$host = (string) preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );

		return '' === $host ? '-' : $host;
	}

	public static function dismiss( string $website ): bool {
		$state = self::state();
		if ( ! isset( $state[ $website ] ) || ! is_array( $state[ $website ] ) ) {
			return false;
		}
		$urls = array_column( (array) ( $state[ $website ]['found'] ?? array() ), 'url' );

		$state[ $website ]['dismissed'] = array_values( array_unique( array_merge( (array) ( $state[ $website ]['dismissed'] ?? array() ), $urls ) ) );
		update_option( self::OPTION, $state, false );

		return true;
	}

	public static function uninstall(): void {
		delete_option( self::OPTION );
		wp_clear_scheduled_hook( self::HOOK );
	}
}
