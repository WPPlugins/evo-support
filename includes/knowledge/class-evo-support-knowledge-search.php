<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Knowledge_Search {

	const KIND = 'search';

	const SERVICES = array( 'wordpress', 'algolia', 'meilisearch', 'typesense', 'json' );

	const STATE = 'evo_support_kb_search_';

	const RESULTS = 3;

	const MOST = 5;

	const CACHE = 600;

	const CACHED = 50;

	const DAYS = 30;

	const SECONDS = 3.0;

	const TOTAL = 4.0;

	const HELP_SECONDS = 2.0;

	const VISITOR_MINUTE = 10;

	const SOURCE_HOUR = 300;

	const ADDRESS_HOUR = 100;

	const PASSAGE = 600;

	private static $seen = array();

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'evo_support_link_hosts', array( __CLASS__, 'link_hosts' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	private static function client() {
		return function_exists( 'wordplus_web_search' ) ? wordplus_web_search() : null;
	}

	private static function no_client(): WP_Error {
		return new WP_Error( 'evo_support_no_search', __( 'Searching other websites needs a newer copy of the WordPlus SDK. Update Evo Support.', 'evo-support' ), array( 'status' => 400 ) );
	}

	public static function sources(): array {
		return array_values(
			array_filter(
				Evo_Support_Knowledge_Sources::stored(),
				static function ( $source ) {
					return self::KIND === ( $source['kind'] ?? '' );
				}
			)
		);
	}

	public static function settings( array $args ) {
		$client = self::client();
		if ( ! $client ) {
			return self::no_client();
		}

		$search = self::search_settings( $args );
		if ( is_wp_error( $search ) ) {
			return $search;
		}

		$located = $client->locate( $search );
		if ( is_wp_error( $located ) ) {
			return self::error( $located );
		}

		$name    = mb_substr( trim( sanitize_text_field( (string) ( $args['name'] ?? '' ) ) ), 0, 80 );
		$results = isset( $args['results'] ) && '' !== $args['results'] ? (int) $args['results'] : self::RESULTS;

		return array(
			'service'  => (string) $located['kind'],
			'search'   => $located,
			'name'     => '' !== $name ? $name : self::short( (string) $located['host'] ),
			'results'  => max( 1, min( self::MOST, $results ) ),
			'visitors' => ! empty( $args['visitors'] ) && 'false' !== $args['visitors'],
			'key'      => self::given_key( $args ),
		);
	}

	private static function search_settings( array $args ) {
		if ( ! class_exists( 'WordPlus_SDK_Web_Search' ) && ! self::client() ) {
			return self::no_client();
		}

		$service = sanitize_key( (string) ( $args['service'] ?? $args['preset'] ?? '' ) );
		if ( ! in_array( $service, self::SERVICES, true ) ) {
			return new WP_Error( 'evo_support_search_service', __( 'Choose what answers the search.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$given = array( 'kind' => $service );
		foreach ( array( 'site', 'app', 'index', 'host', 'collection', 'fields', 'address', 'header', 'list', 'title', 'url', 'text' ) as $field ) {
			if ( isset( $args[ $field ] ) && is_scalar( $args[ $field ] ) ) {
				$given[ $field ] = trim( (string) $args[ $field ] );
			}
		}
		if ( 'wordpress' === $service && empty( $given['site'] ) && ! empty( $given['url'] ) ) {
			$given['site'] = $given['url'];
		}

		$search = WordPlus_SDK_Web_Search::settings( $given );

		return is_wp_error( $search ) ? self::error( $search ) : $search;
	}

	private static function given_key( array $args ): string {
		$key = isset( $args['key'] ) && is_scalar( $args['key'] ) ? trim( (string) $args['key'] ) : '';

		return preg_match( '/[\r\n\0]/', $key ) ? '' : mb_substr( $key, 0, 1024 );
	}

	private static function error( WP_Error $error ): WP_Error {
		$data = (array) $error->get_error_data();

		return new WP_Error(
			'evo_support_search_' . (string) ( $data['why'] ?? 'failed' ),
			$error->get_error_message(),
			array(
				'status' => 400,
				'why'    => (string) ( $data['why'] ?? '' ),
				'hint'   => (string) ( $data['hint'] ?? '' ),
			)
		);
	}

	public static function source( array $settings, int $number, ?array $before = null ): array {
		$secret = self::secret( $number );
		$key    = (string) ( $settings['key'] ?? '' );
		$moved  = $before && (string) ( $before['search']['host'] ?? '' ) !== (string) $settings['search']['host'];

		if ( '' !== $key ) {
			Evo_Support_Secrets::set( $secret, $key );
		} elseif ( ! $before || $moved || empty( $settings['search']['needs_key'] ) ) {
			Evo_Support_Secrets::set( $secret, '' );
		}

		self::forget_cache( $number );

		return array(
			'id'       => self::KIND . '-' . $number,
			'kind'     => self::KIND,
			'number'   => $number,
			'service'  => (string) $settings['service'],
			'search'   => (array) $settings['search'],
			'name'     => (string) $settings['name'],
			'results'  => (int) $settings['results'],
			'visitors' => (bool) $settings['visitors'],
		);
	}

	public static function forget( int $number ): void {
		Evo_Support_Secrets::set( self::secret( $number ), '' );
		delete_option( self::STATE . $number );
	}

	private static function secret( int $number ): string {
		return self::KIND . '-' . $number;
	}

	public static function ready( array $source ): bool {
		return empty( $source['search']['needs_key'] ) || Evo_Support_Secrets::has( self::secret( (int) $source['number'] ) );
	}

	public static function set_key( string $id, string $key ) {
		$source = Evo_Support_Knowledge_Sources::find( $id );
		if ( ! $source || self::KIND !== ( $source['kind'] ?? '' ) ) {
			return new WP_Error( 'evo_support_no_source', __( 'This source does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		Evo_Support_Secrets::set( self::secret( (int) $source['number'] ), self::given_key( array( 'key' => $key ) ) );
		self::forget_cache( (int) $source['number'] );

		return self::present( $source );
	}

	public static function of_bases( ?array $bases ): array {
		$out = array();

		foreach ( self::sources() as $source ) {
			$in = Evo_Support_Knowledge_Sources::bases( (string) $source['id'] );
			$in = array_values( array_filter( $in ) );
			if ( empty( $in ) || ( null !== $bases && empty( array_intersect( $in, array_map( 'intval', $bases ) ) ) ) ) {
				continue;
			}
			if ( self::ready( $source ) ) {
				$out[] = $source;
			}
		}

		return $out;
	}

	private static function in_tab( int $base ): bool {
		$found = Evo_Support_Knowledge_Bases::get( $base );

		return is_array( $found ) && 'public' === ( $found['purpose'] ?? 'private' ) && in_array( 'tab', (array) ( $found['places'] ?? array() ), true );
	}

	public static function for_visitors( array $bases ): array {
		$open = array_values( array_filter( array_map( 'intval', $bases ), array( __CLASS__, 'in_tab' ) ) );
		if ( empty( $open ) ) {
			return array();
		}

		return array_values(
			array_filter(
				self::of_bases( $open ),
				static function ( $source ) {
					return ! empty( $source['visitors'] );
				}
			)
		);
	}

	public static function help( string $query, array $bases ): array {
		$sources = self::for_visitors( $bases );
		if ( empty( $sources ) ) {
			return array();
		}

		$open = array_values( array_filter( array_map( 'intval', $bases ), array( __CLASS__, 'in_tab' ) ) );
		$out  = array();
		foreach ( self::ask( $sources, $query, 0, true ) as $item ) {
			if ( '' === (string) $item['url'] ) {
				continue;
			}
			$row = array(
				'title'   => '' !== (string) $item['title'] ? (string) $item['title'] : (string) $item['name'],
				'url'     => (string) $item['url'],
				'snippet' => wp_trim_words( (string) $item['text'], 16, '…' ),
				'kind'    => 'website',
				'host'    => (string) $item['host'],
				'live'    => true,
			);
			$base = count( $bases ) > 1 ? Evo_Support_Knowledge_Bases::of_passage( $item, $open ) : null;
			if ( $base ) {
				$row['base'] = (string) $base['name'];
			}
			$out[] = $row;
		}

		return $out;
	}

	public static function ask( array $sources, string $query, int $limit, bool $visitors ): array {
		$client = self::client();
		$query  = class_exists( 'WordPlus_SDK_Web_Search' ) ? WordPlus_SDK_Web_Search::words( $query ) : trim( $query );
		if ( ! $client || '' === $query || empty( $sources ) ) {
			return array();
		}

		if ( $visitors ) {
			$sources = array_values(
				array_filter(
					$sources,
					static function ( $source ) {
						return ! empty( $source['visitors'] );
					}
				)
			);
			if ( empty( $sources ) || ! self::visitor_may() ) {
				return array();
			}
		}

		$jobs   = array();
		$found  = array();
		$cached = array();
		foreach ( $sources as $source ) {
			if ( self::KIND !== ( $source['kind'] ?? '' ) || ! self::ready( $source ) ) {
				continue;
			}
			$number = (int) $source['number'];
			$most   = $limit > 0 ? min( self::MOST, $limit ) : max( 1, min( self::MOST, (int) ( $source['results'] ?? self::RESULTS ) ) );
			$hit    = self::cached( $number, $query, $most );
			if ( null !== $hit ) {
				$cached[ $number ] = $hit;
				continue;
			}
			if ( $visitors && ! self::source_may( $number ) ) {
				continue;
			}
			$jobs[ $number ] = array(
				'settings' => (array) $source['search'],
				'query'    => $query,
				'limit'    => $most,
				'key'      => Evo_Support_Secrets::get( self::secret( $number ) ),
				'timeout'  => $visitors ? self::HELP_SECONDS : self::SECONDS,
				'most'     => $most,
			);
		}

		$answers = empty( $jobs ) ? array() : $client->many( $jobs, $visitors ? self::HELP_SECONDS : self::TOTAL );

		foreach ( $sources as $source ) {
			$number = (int) ( $source['number'] ?? 0 );
			if ( isset( $cached[ $number ] ) ) {
				$results = $cached[ $number ];
			} elseif ( isset( $answers[ $number ] ) ) {
				$answer = $answers[ $number ];
				self::count( $number, $answer );
				if ( isset( $answer['error'] ) ) {
					continue;
				}
				$results = (array) $answer['results'];
				self::keep( $number, $query, (int) $jobs[ $number ]['most'], $results );
			} else {
				continue;
			}

			foreach ( $results as $result ) {
				$found[] = self::item( $source, (array) $result );
			}
		}

		return $found;
	}

	private static function item( array $source, array $result ): array {
		$url  = (string) ( $result['url'] ?? '' );
		$host = '' !== $url ? strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) : '';
		$host = '' !== $host ? $host : (string) strtok( (string) ( $source['search']['host'] ?? '' ), ':' );

		if ( '' !== $host ) {
			self::$seen[ $host ] = true;
		}

		return array(
			'title'     => (string) ( $result['title'] ?? '' ),
			'url'       => $url,
			'text'      => (string) ( $result['text'] ?? '' ),
			'source'    => self::KIND,
			'source_id' => (int) $source['number'],
			'id'        => (string) $source['id'],
			'host'      => (string) preg_replace( '/^www\./', '', $host ),
			'name'      => (string) ( $source['name'] ?? '' ),
			'bases'     => implode( ',', Evo_Support_Knowledge_Sources::bases( (string) $source['id'] ) ),
			'live'      => true,
		);
	}

	public static function label( array $item ): string {
		$title = '' !== (string) $item['title'] ? (string) $item['title'] : (string) ( $item['name'] ?? '' );

		/* translators: 1: a page of another website, 2: that website, as better-messages.com */
		return '' !== (string) $item['host'] ? sprintf( _x( '%1$s, %2$s', 'Where an answer came from: a page, its website', 'evo-support' ), $title, (string) $item['host'] ) : $title;
	}

	public static function kept( array $item ): array {
		return array(
			'source'  => (string) $item['id'],
			'name'    => (string) $item['name'],
			'host'    => (string) $item['host'],
			'passage' => mb_substr( (string) $item['text'], 0, self::PASSAGE ),
			'read'    => time(),
		);
	}

	private static function visitor_may(): bool {
		$engine = Evo_Support_Limits::limits();
		if ( ! $engine ) {
			return false;
		}

		$who = Evo_Support_Limits::who();
		$address = (array) apply_filters(
			'evo_support_limit',
			array(
				'most'   => self::ADDRESS_HOUR,
				'window' => HOUR_IN_SECONDS,
			),
			'live-search',
			'ip'
		);
		$answer  = $engine->throttle(
			array(
				'plugin' => Evo_Support_Limits::PLUGIN,
				'action' => 'live-search',
				'actor'  => Evo_Support_Limits::actor(),
				'limits' => array(
					'visitor' => array(
						'subject' => '' !== $who ? $who : null,
						'limit'   => self::VISITOR_MINUTE,
						'window'  => MINUTE_IN_SECONDS,
					),
					'ip'      => array(
						'subject' => null,
						'limit'   => max( 0, (int) ( $address['most'] ?? self::ADDRESS_HOUR ) ),
						'window'  => max( 1, (int) ( $address['window'] ?? HOUR_IN_SECONDS ) ),
					),
				),
				'strike' => false,
			)
		);

		return ! empty( $answer['allowed'] );
	}

	private static function source_may( int $number ): bool {
		$engine = Evo_Support_Limits::limits();
		if ( ! $engine ) {
			return true;
		}

		$answer = $engine->throttle(
			array(
				'plugin' => Evo_Support_Limits::PLUGIN,
				'action' => 'live-search',
				'actor'  => 0,
				'limits' => array(
					'source' => array(
						'subject' => self::KIND . '-' . $number,
						'limit'   => self::SOURCE_HOUR,
						'window'  => HOUR_IN_SECONDS,
					),
				),
				'strike' => false,
			)
		);

		return ! empty( $answer['allowed'] );
	}

	public static function try_search( array $args, string $query ) {
		$client = self::client();
		if ( ! $client ) {
			return self::no_client();
		}

		$id   = (string) ( $args['id'] ?? '' );
		$kept = '' !== $id ? Evo_Support_Knowledge_Sources::find( $id ) : null;
		if ( '' !== $id && ( ! $kept || self::KIND !== ( $kept['kind'] ?? '' ) ) ) {
			return new WP_Error( 'evo_support_no_source', __( 'This source does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$typed  = isset( $args['service'] ) || isset( $args['preset'] ) || ! $kept;
		$search = $typed ? self::search_settings( $args ) : (array) $kept['search'];
		if ( is_wp_error( $search ) ) {
			return $search;
		}
		if ( $typed ) {
			$search = $client->locate( $search );
			if ( is_wp_error( $search ) ) {
				return self::error( $search );
			}
		}

		$key = self::given_key( $args );
		if ( '' === $key && $kept && (string) $kept['search']['host'] === (string) $search['host'] ) {
			$key = Evo_Support_Secrets::get( self::secret( (int) $kept['number'] ) );
		}

		$results = isset( $args['results'] ) && '' !== $args['results'] ? (int) $args['results'] : (int) ( $kept['results'] ?? self::RESULTS );
		$answer  = $client->ask( $search, $query, max( 1, min( self::MOST, $results ) ), $key );
		if ( is_wp_error( $answer ) ) {
			return self::error( $answer );
		}

		return array(
			'results' => array_map(
				static function ( $result ) use ( $search ) {
					$host = '' !== (string) $result['url'] ? strtolower( (string) wp_parse_url( (string) $result['url'], PHP_URL_HOST ) ) : (string) strtok( (string) $search['host'], ':' );

					return array(
						'title' => (string) $result['title'],
						'url'   => (string) $result['url'],
						'host'  => (string) preg_replace( '/^www\./', '', $host ),
						'text'  => (string) $result['text'],
					);
				},
				(array) $answer['results']
			),
			'ms'      => (int) $answer['ms'],
		);
	}

	public static function state( int $number ): array {
		$state = get_option( self::STATE . $number, array() );
		$state = is_array( $state ) ? $state : array();

		return array(
			'cache' => is_array( $state['cache'] ?? null ) ? $state['cache'] : array(),
			'days'  => is_array( $state['days'] ?? null ) ? $state['days'] : array(),
			'last'  => is_array( $state['last'] ?? null ) ? $state['last'] : array(),
		);
	}

	private static function put_state( int $number, array $state ): void {
		update_option( self::STATE . $number, $state, false );
	}

	public static function hash( int $number, string $query, int $limit ): string {
		$words = function_exists( 'mb_strtolower' ) ? mb_strtolower( $query ) : strtolower( $query );

		return substr( hash_hmac( 'sha256', $number . '|' . $limit . '|' . $words, wp_salt( 'auth' ) . 'evo-support-search' ), 0, 40 );
	}

	private static function context( int $number ): string {
		return Evo_Support_Stored::context( 'kb-search:' . $number );
	}

	private static function cached( int $number, string $query, int $limit ): ?array {
		$state = self::state( $number );
		$entry = $state['cache'][ self::hash( $number, $query, $limit ) ] ?? null;

		if ( ! is_array( $entry ) || (int) ( $entry['at'] ?? 0 ) < time() - self::CACHE ) {
			return null;
		}

		$json = Evo_Support_Stored::read_or_null( (string) ( $entry['value'] ?? '' ), self::context( $number ) );
		$list = null === $json ? null : json_decode( (string) $json, true );

		return is_array( $list ) ? $list : null;
	}

	private static function keep( int $number, string $query, int $limit, array $results ): void {
		$state = self::state( $number );
		$now   = time();

		$state['cache'] = array_filter(
			$state['cache'],
			static function ( $entry ) use ( $now ) {
				return is_array( $entry ) && (int) ( $entry['at'] ?? 0 ) >= $now - self::CACHE;
			}
		);
		$state['cache'][ self::hash( $number, $query, $limit ) ] = array(
			'at'    => $now,
			'value' => Evo_Support_Stored::store( (string) wp_json_encode( array_values( $results ) ), self::context( $number ) ),
		);
		if ( count( $state['cache'] ) > self::CACHED ) {
			uasort(
				$state['cache'],
				static function ( $a, $b ) {
					return (int) $b['at'] <=> (int) $a['at'];
				}
			);
			$state['cache'] = array_slice( $state['cache'], 0, self::CACHED, true );
		}

		self::put_state( $number, $state );
	}

	public static function forget_cache( int $number ): void {
		$state = self::state( $number );
		if ( ! empty( $state['cache'] ) ) {
			$state['cache'] = array();
			self::put_state( $number, $state );
		}
	}

	private static function count( int $number, array $answer ): void {
		$state = self::state( $number );
		$day   = gmdate( 'Ymd' );
		$from  = gmdate( 'Ymd', time() - self::DAYS * DAY_IN_SECONDS );

		$state['days'] = array_filter(
			$state['days'],
			static function ( $key ) use ( $from ) {
				return (string) $key > $from;
			},
			ARRAY_FILTER_USE_KEY
		);

		$today = (array) ( $state['days'][ $day ] ?? array() ) + array(
			'asked'  => 0,
			'slow'   => 0,
			'failed' => 0,
			'ms'     => 0,
		);
		++$today['asked'];
		$today['ms'] += (int) $answer['ms'];
		$error        = $answer['error'] ?? null;
		if ( ! empty( $answer['slow'] ) ) {
			++$today['slow'];
		} elseif ( is_wp_error( $error ) ) {
			++$today['failed'];
		}
		$state['days'][ $day ] = $today;

		$state['last'] = array(
			'at'    => time(),
			'ok'    => ! is_wp_error( $error ),
			'slow'  => ! empty( $answer['slow'] ),
			'error' => is_wp_error( $error ) ? $error->get_error_message() : '',
			'why'   => is_wp_error( $error ) && class_exists( 'WordPlus_SDK_Web_Search' ) ? WordPlus_SDK_Web_Search::why( $error ) : '',
		);

		self::put_state( $number, $state );
	}

	public static function counts( int $number ): array {
		$from = gmdate( 'Ymd', time() - self::DAYS * DAY_IN_SECONDS );
		$sum  = array(
			'asked'  => 0,
			'slow'   => 0,
			'failed' => 0,
			'ms'     => 0,
		);

		foreach ( self::state( $number )['days'] as $day => $counts ) {
			if ( (string) $day <= $from || ! is_array( $counts ) ) {
				continue;
			}
			foreach ( array_keys( $sum ) as $name ) {
				$sum[ $name ] += (int) ( $counts[ $name ] ?? 0 );
			}
		}

		return array(
			'asked'   => $sum['asked'],
			'slow'    => $sum['slow'],
			'failed'  => $sum['failed'],
			'average' => $sum['asked'] > 0 ? round( $sum['ms'] / $sum['asked'] / 1000, 1 ) : 0.0,
		);
	}

	private static function short( string $host ): string {
		return (string) preg_replace( '/^www\./', '', (string) strtok( strtolower( $host ), ':' ) );
	}

	private static function where( array $source ): string {
		$search = (array) ( $source['search'] ?? array() );

		return 'algolia' === ( $source['service'] ?? '' ) ? (string) ( $search['fields']['index'] ?? '' ) : self::short( (string) ( $search['host'] ?? '' ) );
	}

	public static function service_label( string $service ): string {
		switch ( $service ) {
			case 'wordpress':
				return __( 'A WordPress site', 'evo-support' );
			case 'algolia':
				return __( 'Algolia DocSearch', 'evo-support' );
			case 'meilisearch':
				return __( 'Meilisearch', 'evo-support' );
			case 'typesense':
				return __( 'Typesense', 'evo-support' );
		}

		return __( 'Another search, by its address', 'evo-support' );
	}

	public static function present( array $source ): array {
		$number  = (int) ( $source['number'] ?? 0 );
		$service = (string) ( $source['service'] ?? '' );
		$results = (int) ( $source['results'] ?? self::RESULTS );
		$counts  = self::counts( $number );
		$state   = self::state( $number );
		$key     = Evo_Support_Secrets::present( self::secret( $number ) );

		/* translators: 1: a website or an index, as docs.kettlepro.example, 2: what answers it, as Algolia DocSearch, 3: how many results */
		$detail = sprintf( _n( '%1$s, %2$s, %3$d result a search', '%1$s, %2$s, %3$d results a search', $results, 'evo-support' ), self::where( $source ), self::service_label( $service ), $results );

		if ( ! self::ready( $source ) ) {
			$status  = 'key';
			$detail .= '. ' . __( 'Waiting for its key: an administrator sets it with Edit.', 'evo-support' );
		} elseif ( ! empty( $state['last'] ) && empty( $state['last']['ok'] ) && empty( $state['last']['slow'] ) ) {
			$status  = 'failed';
			$detail .= '. ' . (string) $state['last']['error'];
		} else {
			$status = 'live';
			if ( $counts['asked'] > 0 ) {
				/* translators: 1: how many times, 2: seconds, as 0.4 */
				$detail .= '. ' . sprintf( _n( 'Asked %1$d time in 30 days, %2$s s on average', 'Asked %1$d times in 30 days, %2$s s on average', $counts['asked'], 'evo-support' ), $counts['asked'], number_format_i18n( $counts['average'], 1 ) );
				if ( $counts['slow'] > 0 ) {
					/* translators: %d: how many searches */
					$detail .= ', ' . sprintf( _n( '%d too slow', '%d too slow', $counts['slow'], 'evo-support' ), $counts['slow'] );
				}
				if ( $counts['failed'] > 0 ) {
					/* translators: %d: how many searches */
					$detail .= ', ' . sprintf( _n( '%d failed', '%d failed', $counts['failed'], 'evo-support' ), $counts['failed'] );
				}
			} else {
				$detail .= '. ' . __( 'Not asked yet', 'evo-support' );
			}
		}

		$search = (array) ( $source['search'] ?? array() );

		return array(
			'title'  => __( 'Search at a website', 'evo-support' ),
			'name'   => self::where( $source ),
			'detail' => $detail,
			'status' => $status,
			'search' => array(
				'service'  => $service,
				'fields'   => (array) ( $search['fields'] ?? array() ),
				'host'     => (string) ( $search['host'] ?? '' ),
				'name'     => (string) ( $source['name'] ?? '' ),
				'results'  => $results,
				'visitors' => ! empty( $source['visitors'] ),
				'needsKey' => ! empty( $search['needs_key'] ),
				'header'   => (string) ( $search['header'] ?? '' ),
				'key'      => array(
					'set' => (bool) $key['set'],
					'end' => (string) $key['end'],
				),
				'counts'   => $counts,
			),
		);
	}

	public static function routes(): void {
		$fields = array();
		foreach ( array( 'service', 'site', 'app', 'index', 'host', 'collection', 'fields', 'address', 'header', 'list', 'title', 'url', 'text', 'key', 'id' ) as $field ) {
			$fields[ $field ] = array( 'type' => 'string' );
		}
		$fields['results'] = array(
			'type'    => 'integer',
			'minimum' => 1,
			'maximum' => self::MOST,
		);

		register_rest_route(
			Evo_Support_Rest::NS,
			'/knowledge/search/try',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_try' ),
				'permission_callback' => array( 'Evo_Support_Knowledge_Rest', 'is_admin' ),
				'args'                => $fields + array(
					'query' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);

		register_rest_route(
			Evo_Support_Rest::NS,
			'/knowledge/sources/(?P<id>search-\d+)/key',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_key' ),
				'permission_callback' => array( 'Evo_Support_Knowledge_Rest', 'is_admin' ),
				'args'                => array(
					'id'  => array( 'type' => 'string' ),
					'key' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	public static function rest_try( WP_REST_Request $request ) {
		$params = $request->get_params();
		$query  = (string) $request->get_param( 'query' );
		if ( '' === trim( $query ) ) {
			return new WP_Error( 'evo_support_search_empty', __( 'Give a few words to search for.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$answer = self::try_search( $params, $query );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		$response = new WP_REST_Response( $answer );
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}

	public static function rest_key( WP_REST_Request $request ) {
		$source = self::set_key( (string) $request->get_param( 'id' ), (string) $request->get_param( 'key' ) );

		return is_wp_error( $source ) ? $source : new WP_REST_Response( array( 'source' => $source ) );
	}

	public static function link_hosts( $hosts ): array {
		$hosts = (array) $hosts;

		foreach ( self::sources() as $source ) {
			$host = (string) strtok( strtolower( (string) ( $source['search']['host'] ?? '' ) ), ':' );
			if ( '' !== $host && 'algolia' !== ( $source['service'] ?? '' ) ) {
				$hosts[] = $host;
			}
		}
		foreach ( array_keys( self::$seen ) as $host ) {
			$hosts[] = $host;
		}

		return array_values( array_unique( $hosts ) );
	}

	public static function uninstall(): void {
		foreach ( self::sources() as $source ) {
			self::forget( (int) $source['number'] );
		}
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Knowledge_Search', 'init' ) );
