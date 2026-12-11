<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Websites {

	const OPTION = 'evo_support_websites';

	const SEEN = 'evo_support_websites_seen';

	const GONE = 'evo_support_websites_gone';

	const SITE_SQUARE = 'evo_support_site_square';

	const SITE_NAME = 'evo_support_site_name';

	const SENT_FOR = 'evo_support_websites_licence';

	const THIS_SITE = 'site';

	const PRODUCT = EVO_SUPPORT_PRODUCT;

	const MAX = 100;

	const MAX_ADDRESSES = 20;

	const LOCAL_ENDINGS = array( '.localhost', '.test', '.local', '.internal', '.home.arpa' );

	private static $suffixes = null;

	public static function domain_suffixes(): array {
		if ( null === self::$suffixes ) {
			$list           = wp_json_file_decode( __DIR__ . '/domain-suffixes.json', array( 'associative' => true ) );
			self::$suffixes = is_array( $list ) ? array_values( array_map( 'strval', $list ) ) : array();
		}

		return self::$suffixes;
	}

	const MAX_NAME = 100;

	const SEEN_EVERY = 300;

	const ROUTES = array( '/evo-support/v1/chat', '/evo-support/v1/help', '/evo-support/v1/embed/' );

	const FEATURES = array( 'files', 'calls', 'guide', 'invites', 'browsing', 'maximize' );

	private static $current = false;

	private static $origin = null;

	public static function init(): void {
		add_filter( 'wordplus_allowed_origins', array( __CLASS__, 'allowed_origins' ), 10, 2 );
		add_action( 'rest_api_init', array( __CLASS__, 'open_routes' ), 5 );
		add_filter( 'rest_pre_dispatch', array( __CLASS__, 'guard' ), 5, 3 );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
		add_action( 'wordplus_sdk_licence_activated', array( __CLASS__, 'sync' ), 10, 0 );
	}

	public static function allowed(): bool {
		return (bool) apply_filters( 'evo_support_websites_allowed', self::cors_ready() );
	}

	public static function cors_ready(): bool {
		if ( ! class_exists( 'WordPlus_SDK_Cors' ) && function_exists( 'wordplus_cors' ) ) {
			wordplus_cors();
		}

		return class_exists( 'WordPlus_SDK_Cors' );
	}

	public static function self_hosted(): bool {
		$data = (array) apply_filters( 'evo_support_cloud_account', array() );

		return 'self_hosted' === (string) ( $data['plan'] ?? '' );
	}

	public static function all(): array {
		$saved = get_option( self::OPTION, array() );
		$list  = array();

		foreach ( is_array( $saved ) ? $saved : array() as $website ) {
			$website = is_array( $website ) ? self::normalize( $website ) : null;
			if ( null !== $website ) {
				$list[] = $website;
			}
		}

		return $list;
	}

	public static function get( string $id ): ?array {
		if ( self::THIS_SITE === $id || '' === $id ) {
			return self::this_site();
		}

		foreach ( self::all() as $website ) {
			if ( $website['id'] === $id ) {
				return $website;
			}
		}

		return null;
	}

	public static function gone( string $id ): ?array {
		$gone = get_option( self::GONE, array() );

		return is_array( $gone ) && isset( $gone[ $id ] ) && is_array( $gone[ $id ] ) ? array_merge( $gone[ $id ], array( 'id' => $id, 'gone' => true ) ) : null;
	}

	public static function known( string $id ): ?array {
		return self::get( $id ) ?? self::gone( $id );
	}

	public static function this_site(): array {
		$host = Evo_Support_Mail::host();

		return array(
			'id'        => self::THIS_SITE,
			'name'      => Evo_Support_Mail::site_name(),
			'nameOwn'   => self::own_site_name(),
			'title'     => Evo_Support_Mail::site_title(),
			'addresses' => '' === $host ? array() : array( $host ),
			'own'       => array(),
			'helpTab'   => true,
			'helpLink'  => true,
			'files'     => true,
			'calls'     => true,
			'guide'     => true,
			'invites'   => true,
			'browsing'  => true,
			'maximize'  => true,
			'consent'   => 'none',
			'paused'    => false,
			'key'       => '',
			'created'   => 0,
		);
	}

	public static function names( bool $gone = false ): array {
		$removed = array();
		if ( $gone ) {
			foreach ( array_keys( (array) get_option( self::GONE, array() ) ) as $id ) {
				$found = self::gone( (string) $id );
				if ( $found ) {
					$removed[] = $found;
				}
			}
		}

		return array_map(
			static function ( $website ) {
				return array_merge(
					array(
						'id'    => $website['id'],
						'name'  => $website['name'],
						'tag'   => self::tag( $website['name'] ),
						'color' => self::square( $website ),
						'host'  => ltrim( (string) ( $website['addresses'][0] ?? '' ), '*.' ),
						'hosts' => array_values( array_map( 'strval', (array) ( $website['addresses'] ?? array() ) ) ),
						'icon'  => empty( $website['gone'] ) ? self::icon( $website['id'] )['url'] : '',
					),
					empty( $website['gone'] ) ? array() : array( 'gone' => true )
				);
			},
			array_merge( array( self::this_site() ), self::all(), $removed )
		);
	}

	public static function many(): bool {
		return self::allowed() && ! empty( self::all() );
	}

	public static function name_of( string $id ): string {
		$website = self::THIS_SITE === $id || '' === $id ? null : self::known( $id );

		return $website ? $website['name'] : Evo_Support_Mail::site_name();
	}

	public static function host_of( string $id ): string {
		$website = self::THIS_SITE === $id || '' === $id ? null : self::known( $id );
		$host    = $website ? (string) ( $website['addresses'][0] ?? '' ) : '';

		return '' !== $host ? ltrim( $host, '*.' ) : Evo_Support_Mail::host();
	}

	public static function tag( string $name ): string {
		$words = preg_split( '/[\s&+\/,.\-]+/u', trim( $name ), -1, PREG_SPLIT_NO_EMPTY );
		$words = is_array( $words ) ? array_values( $words ) : array();

		if ( empty( $words ) ) {
			return '?';
		}

		$first = mb_substr( $words[0], 0, 1 );
		$last  = count( $words ) > 1 ? mb_substr( $words[ count( $words ) - 1 ], 0, 1 ) : mb_substr( $words[0], 1, 1 );

		return mb_strtoupper( $first . $last );
	}

	public static function color( array $website ): string {
		if ( isset( $website['own']['color'] ) ) {
			return (string) $website['own']['color'];
		}
		if ( 'own' === ( $website['look'] ?? '' ) && ! empty( $website['color'] ) ) {
			return (string) $website['color'];
		}

		return (string) Evo_Support_Settings::get( 'color' );
	}

	public static function square( array $website ): string {
		$own = self::own_square( $website );

		return '' !== $own ? $own : self::color( $website );
	}

	public static function own_square( array $website ): string {
		return self::THIS_SITE === ( $website['id'] ?? '' ) ? (string) get_option( self::SITE_SQUARE, '' ) : (string) ( $website['square'] ?? '' );
	}

	public static function square_given( $given ): ?string {
		$given = trim( (string) $given );
		if ( '' === $given ) {
			return '';
		}
		$color = sanitize_hex_color( $given );

		return $color && 7 === strlen( $color ) ? strtoupper( $color ) : null;
	}

	public static function save_site_picture( $given ) {
		$icons = self::icons();
		if ( ! $icons || absint( $given ) === self::icon( self::THIS_SITE )['picture'] ) {
			return true;
		}
		$picture = $icons->picture( self::ICONS, self::THIS_SITE, absint( $given ) );

		return is_wp_error( $picture ) ? $picture : true;
	}

	public static function own_site_name(): string {
		return trim( (string) get_option( self::SITE_NAME, '' ) );
	}

	public static function save_site_name( $given ): bool {
		$name = is_scalar( $given ) ? mb_substr( trim( sanitize_text_field( (string) $given ) ), 0, self::MAX_NAME ) : '';
		if ( '' === $name || Evo_Support_Mail::site_title() === $name ) {
			delete_option( self::SITE_NAME );
		} else {
			update_option( self::SITE_NAME, $name, true );
		}

		return true;
	}

	public static function save_site_square( $given ) {
		$color = self::square_given( $given );
		if ( null === $color ) {
			return self::no_square();
		}
		if ( '' === $color ) {
			delete_option( self::SITE_SQUARE );
		} else {
			update_option( self::SITE_SQUARE, $color, true );
		}

		return true;
	}

	private static function no_square(): WP_Error {
		return new WP_Error( 'evo_support_website_square', __( 'Give the colour as a hex, as #2563EB.', 'evo-support' ), array( 'status' => 400 ) );
	}

	public static function color_of( string $id ): string {
		$website = '' === $id || self::THIS_SITE === $id ? null : self::known( $id );

		return $website ? self::color( $website ) : (string) Evo_Support_Settings::get( 'color' );
	}

	public static function color_for( array $departments ): string {
		$on = array();
		foreach ( array_unique( array_map( 'intval', $departments ) ) as $department ) {
			$on = array_merge( $on, Evo_Support_Offers::websites_of( $department ) );
		}
		$on = array_values( array_unique( $on ) );

		return 1 === count( $on ) && self::allowed() ? self::color_of( (string) $on[0] ) : (string) Evo_Support_Settings::get( 'color' );
	}

	const ICONS = 'wordplus-support';

	public static function icons() {
		return function_exists( 'wordplus_site_icons' ) ? wordplus_site_icons() : null;
	}

	public static function icon( string $id ): array {
		$none  = array( 'url' => '', 'from' => '', 'picture' => 0, 'favicon' => array( 'url' => '', 'at' => 0, 'error' => '', 'message' => '' ) );
		$icons = self::icons();
		if ( ! $icons ) {
			return $none;
		}

		$mine = self::THIS_SITE === $id || '' === $id;
		$key  = $mine ? self::THIS_SITE : $id;
		$got  = $icons->get( self::ICONS, $key );
		$site = $mine ? $icons->site( 96 ) : '';
		if ( $mine && 'picture' !== $got['from'] && '' !== $site ) {
			$got = array_merge( $got, array( 'url' => $site, 'from' => 'site' ) );
		} elseif ( $mine && '' === (string) $got['url'] ) {
			$icons->soon( self::ICONS, $key, home_url( '/' ) );
		}

		return array(
			'url'     => (string) $got['url'],
			'from'    => (string) $got['from'],
			'site'    => $site,
			'picture' => (int) $got['picture'],
			'favicon' => array(
				'url'     => (string) $got['favicon']['url'],
				'at'      => (int) $got['favicon']['at'],
				'error'   => (string) $got['favicon']['error'],
				'message' => (string) $got['favicon']['message'],
			),
		);
	}

	public static function fetch_icon( string $id ) {
		$mine    = self::THIS_SITE === $id;
		$website = $mine ? null : self::get( $id );
		$icons   = self::icons();
		if ( ! $mine && ! $website ) {
			return new WP_Error( 'evo_support_no_website', __( 'That website is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}
		if ( ! $icons ) {
			return new WP_Error( 'evo_support_no_icons', __( 'Icons need a newer WordPlus SDK. Update the plugins of this site.', 'evo-support' ), array( 'status' => 501 ) );
		}

		$got = $icons->fetch( self::ICONS, $id, $mine ? home_url( '/' ) : self::icon_address( $website ) );

		return is_wp_error( $got ) ? $got : self::icon( $id );
	}

	private static function icon_address( array $website ): string {
		foreach ( $website['addresses'] as $address ) {
			if ( 0 !== strpos( (string) $address, '*.' ) ) {
				return (string) $address;
			}
		}

		return (string) ( $website['addresses'][0] ?? '' );
	}

	private static function icon_soon( array $website ): void {
		$icons = self::icons();
		if ( $icons ) {
			$icons->soon( self::ICONS, $website['id'], self::icon_address( $website ) );
		}
	}

	private static function normalize( array $given ): ?array {
		$id = (string) ( $given['id'] ?? '' );
		if ( 1 !== preg_match( '/^[a-z0-9][a-z0-9-]{0,63}$/D', $id ) || self::THIS_SITE === $id ) {
			return null;
		}

		$addresses = array();
		foreach ( (array) ( $given['addresses'] ?? array() ) as $address ) {
			$address = self::address( (string) $address );
			if ( null !== $address && ! in_array( $address, $addresses, true ) ) {
				$addresses[] = $address;
			}
		}

		$website = array(
			'id'        => $id,
			'name'      => mb_substr( trim( sanitize_text_field( (string) ( $given['name'] ?? '' ) ) ), 0, self::MAX_NAME ),
			'addresses' => array_slice( $addresses, 0, self::MAX_ADDRESSES ),
			'own'       => Evo_Support_Scope::check_website( self::own_given( $given ) ),
			'helpTab'   => ! array_key_exists( 'helpTab', $given ) || ! empty( $given['helpTab'] ),
			'helpLink'  => ! array_key_exists( 'helpLink', $given ) || ! empty( $given['helpLink'] ),
			'consent'   => 'none' === ( $given['consent'] ?? '' ) ? 'none' : 'wait',
			'paused'    => ! empty( $given['paused'] ),
			'websocket' => ! array_key_exists( 'websocket', $given ) || ! empty( $given['websocket'] ),
			'square'    => (string) self::square_given( $given['square'] ?? '' ),
			'key'       => preg_match( '/^[A-Za-z0-9]{32,64}$/D', (string) ( $given['key'] ?? '' ) ) ? (string) $given['key'] : '',
			'created'   => (int) ( $given['created'] ?? 0 ),
		);

		foreach ( self::FEATURES as $feature ) {
			$website[ $feature ] = ! array_key_exists( $feature, $given ) || ! empty( $given[ $feature ] );
		}

		if ( '' === $website['name'] ) {
			$website['name'] = $website['addresses'][0] ?? $id;
		}

		return $website;
	}

	private static function own_given( array $given ): array {
		if ( isset( $given['own'] ) && is_array( $given['own'] ) ) {
			return $given['own'];
		}
		if ( 'own' !== ( $given['look'] ?? '' ) ) {
			return array();
		}

		return array(
			'color'   => (string) ( $given['color'] ?? '' ),
			'corner'  => (string) ( $given['corner'] ?? '' ),
			'welcome' => (string) ( $given['welcome'] ?? '' ),
		);
	}

	public static function address( string $given ): ?string {
		$given = strtolower( trim( $given ) );
		$plain = 0 === strpos( $given, 'http://' );
		$given = (string) preg_replace( '#^[a-z][a-z0-9+.-]*://#', '', $given );
		$given = (string) preg_replace( '#[/?\#].*$#', '', $given );
		$given = rtrim( $given, '.' );

		if ( '' === $given || strlen( $given ) > 253 ) {
			return null;
		}

		$local = 1 === preg_match( '/^(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]{1,5})?$/D', $given );
		if ( $plain && ! $local ) {
			$plain = false;
		}

		$origin = ( $local ? 'http://' : 'https://' ) . $given;
		if ( ! self::cors_ready() || null === WordPlus_SDK_Cors::normalize( $origin ) ) {
			return null;
		}

		$host = (string) preg_replace( array( '#^\*\.#', '#:[0-9]+$#' ), '', $given );
		if ( ! $local && false === strpos( $host, '.' ) ) {
			return null;
		}

		if ( 0 === strpos( $given, '*.' ) && in_array( $host, self::domain_suffixes(), true ) ) {
			return null;
		}

		return $given;
	}

	public static function fits( array $addresses, string $address ): bool {
		$on = self::domain_of( $address );
		if ( null === $on ) {
			return true;
		}
		foreach ( $addresses as $one ) {
			$theirs = self::domain_of( (string) $one );
			if ( null !== $theirs ) {
				return $theirs === $on;
			}
		}

		return true;
	}

	public static function domain_of( string $address ): ?string {
		$host = rtrim( (string) preg_replace( array( '#^\*\.#', '#:[0-9]+$#' ), '', strtolower( $address ) ), '.' );
		$host = trim( $host, '[]' );

		if ( '' === $host || 'localhost' === $host ) {
			return null;
		}
		if ( false !== filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return false === filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ? null : $host;
		}
		foreach ( self::LOCAL_ENDINGS as $ending ) {
			if ( substr( $host, -strlen( $ending ) ) === $ending ) {
				return null;
			}
		}

		$keep = 2;
		foreach ( self::domain_suffixes() as $suffix ) {
			if ( substr( $host, -strlen( '.' . $suffix ) ) === '.' . $suffix ) {
				$keep = max( $keep, substr_count( $suffix, '.' ) + 2 );
			}
		}

		return implode( '.', array_slice( explode( '.', $host ), -$keep ) );
	}

	public static function origin( string $address ): string {
		$local = 1 === preg_match( '/^(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]{1,5})?$/D', $address );

		return ( $local ? 'http://' : 'https://' ) . $address;
	}

	public static function origins( array $website ): array {
		return array_values( array_unique( array_map( array( __CLASS__, 'origin' ), $website['addresses'] ) ) );
	}

	private static function is_own( string $address ): bool {
		return self::cors_ready() && false === strpos( $address, '*' ) && WordPlus_SDK_Cors::own( self::origin( $address ) );
	}

	public static function add( array $fields ) {
		if ( ! self::allowed() ) {
			return new WP_Error( 'evo_support_no_websites', __( 'Other websites need a newer WordPlus SDK. Update the WordPlus plugins of this site.', 'evo-support' ), array( 'status' => 403 ) );
		}

		$list = self::all();
		if ( count( $list ) >= self::MAX ) {
			/* translators: %d: how many websites a site may have */
			return new WP_Error( 'evo_support_too_many_websites', sprintf( __( 'A site has %d websites at most.', 'evo-support' ), self::MAX ), array( 'status' => 400 ) );
		}

		$name    = mb_substr( trim( sanitize_text_field( (string) ( $fields['name'] ?? '' ) ) ), 0, self::MAX_NAME );
		$address = self::checked_address( (string) ( $fields['address'] ?? '' ), '' );
		if ( is_wp_error( $address ) ) {
			return $address;
		}
		if ( '' === $name ) {
			return new WP_Error( 'evo_support_website_name', __( 'Give the website a name.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$settings = Evo_Support_Settings::all();
		$website  = self::normalize(
			array(
				'id'        => self::new_id( $name ),
				'name'      => $name,
				'addresses' => array( $address ),
				'own'       => array(),
				'helpTab'   => Evo_Support_Knowledge::tab_on(),
				'helpLink'  => true,
				'files'     => (bool) $settings['filesOn'],
				'calls'     => 'nobody' !== (string) $settings['callWho'],
				'guide'     => (bool) $settings['coBrowse'],
				'invites'   => (bool) $settings['autoInvite'],
				'browsing'  => (bool) $settings['browsingOn'],
				'maximize'  => (bool) $settings['maximizeOn'],
				'consent'   => 'wait',
				'paused'    => false,
				'key'       => self::new_key(),
				'created'   => time(),
			)
		);

		$list[] = $website;
		self::store( $list );
		self::icon_soon( $website );

		$departments = array_filter( array_map( 'absint', (array) ( $fields['departments'] ?? array() ) ) );
		Evo_Support_Offers::save( array( 'departments' => empty( $departments ) ? array( Evo_Support_Offers::start( self::THIS_SITE ) ) : array_values( $departments ) ), $website['id'] );

		self::sync();

		return $website;
	}

	public static function save( string $id, array $fields ) {
		$list  = self::all();
		$found = null;

		foreach ( $list as $index => $website ) {
			if ( $website['id'] === $id ) {
				$found = $index;
			}
		}

		if ( null === $found ) {
			return new WP_Error( 'evo_support_no_website', __( 'That website is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$website = $list[ $found ];

		if ( array_key_exists( 'name', $fields ) ) {
			$name = mb_substr( trim( sanitize_text_field( (string) $fields['name'] ) ), 0, self::MAX_NAME );
			if ( '' === $name ) {
				return new WP_Error( 'evo_support_website_name', __( 'Give the website a name.', 'evo-support' ), array( 'status' => 400 ) );
			}
			$website['name'] = $name;
		}

		if ( array_key_exists( 'addresses', $fields ) && is_array( $fields['addresses'] ) ) {
			$addresses = array();
			foreach ( $fields['addresses'] as $given ) {
				$address = self::checked_address( (string) $given, $id );
				if ( is_wp_error( $address ) ) {
					return $address;
				}
				if ( ! in_array( $address, $addresses, true ) ) {
					$addresses[] = $address;
				}
			}
			if ( empty( $addresses ) ) {
				return new WP_Error( 'evo_support_website_address', __( 'A website keeps one address at least.', 'evo-support' ), array( 'status' => 400 ) );
			}
			if ( count( $addresses ) > self::MAX_ADDRESSES ) {
				/* translators: %d: how many addresses a website may have */
				return new WP_Error( 'evo_support_website_address', sprintf( __( 'A website has %d addresses at most.', 'evo-support' ), self::MAX_ADDRESSES ), array( 'status' => 400 ) );
			}
			$domain = '';
			foreach ( $addresses as $address ) {
				$on = self::domain_of( $address );
				if ( null === $on ) {
					continue;
				}
				if ( '' === $domain ) {
					$domain = $on;
				} elseif ( $on !== $domain ) {
					return new WP_Error(
						'evo_support_website_domain',
						/* translators: 1: an address on another domain, 2: the domain of the website, 3: the address again */
						sprintf( __( '%1$s is on another domain than %2$s. A website keeps the addresses of one domain, so add %3$s as a website of its own.', 'evo-support' ), $address, $domain, $address ),
						array(
							'status'  => 400,
							'address' => $address,
						)
					);
				}
			}
			$website['addresses'] = $addresses;
		}

		if ( array_key_exists( 'consent', $fields ) ) {
			$website['consent'] = $fields['consent'];
		}

		if ( array_key_exists( 'square', $fields ) ) {
			$square = self::square_given( $fields['square'] );
			if ( null === $square ) {
				return self::no_square();
			}
			$website['square'] = $square;
		}
		if ( isset( $fields['own'] ) && is_array( $fields['own'] ) ) {
			$website['own'] = $fields['own'];
		} elseif ( array_key_exists( 'look', $fields ) ) {
			$website['own'] = 'own' === $fields['look'] ? self::own_given(
				array(
					'look'    => 'own',
					'color'   => $fields['color'] ?? ( $website['own']['color'] ?? Evo_Support_Settings::get( 'color' ) ),
					'corner'  => $fields['corner'] ?? ( $website['own']['corner'] ?? Evo_Support_Settings::get( 'corner' ) ),
					'welcome' => $fields['welcome'] ?? ( $website['own']['welcome'] ?? '' ),
				)
			) : array();
		}
		foreach ( array_merge( array( 'helpTab', 'helpLink', 'paused', 'websocket' ), self::FEATURES ) as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$website[ $key ] = (bool) $fields[ $key ];
			}
		}

		$icons = self::icons();
		if ( array_key_exists( 'picture', $fields ) && $icons && absint( $fields['picture'] ) !== self::icon( $id )['picture'] ) {
			$picture = $icons->picture( self::ICONS, $id, absint( $fields['picture'] ) );
			if ( is_wp_error( $picture ) ) {
				return $picture;
			}
		}

		$list[ $found ] = self::normalize( $website );
		self::store( $list );
		self::sync();
		self::icon_soon( $list[ $found ] );

		return $list[ $found ];
	}

	public static function remove( string $id ): bool {
		$list = self::all();
		$left = array_values(
			array_filter(
				$list,
				static function ( $website ) use ( $id ) {
					return $website['id'] !== $id;
				}
			)
		);

		if ( count( $left ) === count( $list ) ) {
			return false;
		}

		foreach ( $list as $website ) {
			if ( $website['id'] === $id ) {
				$gone        = get_option( self::GONE, array() );
				$gone        = is_array( $gone ) ? $gone : array();
				$gone[ $id ] = array(
					'name'      => $website['name'],
					'own'       => array( 'color' => self::color( $website ) ),
					'addresses' => $website['addresses'],
				);
				update_option( self::GONE, $gone, false );
			}
		}

		self::store( $left );

		$offers = get_option( Evo_Support_Offers::OPTION, array() );
		if ( is_array( $offers ) && isset( $offers[ $id ] ) ) {
			unset( $offers[ $id ] );
			update_option( Evo_Support_Offers::OPTION, $offers, false );
		}

		$seen = get_option( self::SEEN, array() );
		if ( is_array( $seen ) && isset( $seen[ $id ] ) ) {
			unset( $seen[ $id ] );
			update_option( self::SEEN, $seen, false );
		}

		if ( self::icons() ) {
			self::icons()->forget( self::ICONS, $id );
		}

		self::sync();

		return true;
	}

	public static function renew_key( string $id ) {
		$list = self::all();

		foreach ( $list as $index => $website ) {
			if ( $website['id'] === $id ) {
				$list[ $index ]['key'] = self::new_key();
				self::store( $list );

				return $list[ $index ]['key'];
			}
		}

		return new WP_Error( 'evo_support_no_website', __( 'That website is gone.', 'evo-support' ), array( 'status' => 404 ) );
	}

	public static function signed( string $id, string $email, string $signature ): bool {
		$website = self::THIS_SITE === $id ? null : self::get( $id );
		$email   = strtolower( trim( $email ) );

		if ( ! $website || '' === $website['key'] || '' === $email || '' === $signature ) {
			return false;
		}

		return hash_equals( hash_hmac( 'sha256', $email, $website['key'] ), strtolower( trim( $signature ) ) );
	}

	private static function checked_address( string $given, string $id ) {
		$address = self::address( $given );

		if ( null === $address ) {
			return new WP_Error( 'evo_support_website_address', __( 'That is no address of a website, such as example.com or *.example.com.', 'evo-support' ), array( 'status' => 400 ) );
		}
		if ( self::is_own( $address ) ) {
			return new WP_Error( 'evo_support_website_address', __( 'That is the address of this site, which shows the chat already.', 'evo-support' ), array( 'status' => 400 ) );
		}

		foreach ( self::all() as $other ) {
			if ( $other['id'] !== $id && in_array( $address, $other['addresses'], true ) ) {
				/* translators: %s: the website that has the address */
				return new WP_Error( 'evo_support_website_address', sprintf( __( 'That address is one of %s already.', 'evo-support' ), $other['name'] ), array( 'status' => 400 ) );
			}
		}

		return $address;
	}

	private static function new_id( string $name ): string {
		$letters = strtolower( (string) preg_replace( '/[^a-z0-9]/i', '', remove_accents( self::tag( $name ) ) ) );
		$letters = '' === $letters ? 'w' : $letters;
		$taken   = array_column( self::all(), 'id' );

		do {
			$id = $letters . '-' . bin2hex( random_bytes( 3 ) );
		} while ( in_array( $id, $taken, true ) || self::THIS_SITE === $id );

		return $id;
	}

	private static function new_key(): string {
		return wp_generate_password( 40, false, false );
	}

	private static function store( array $list ): void {
		update_option( self::OPTION, array_values( $list ), false );
		self::$current = false;
	}

	public static function current(): ?string {
		if ( false !== self::$current ) {
			return self::$current;
		}

		$origin = null !== self::$origin ? self::$origin : ( isset( $_SERVER['HTTP_ORIGIN'] ) ? trim( sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_ORIGIN'] ) ) ) : '' );

		self::$current = self::of_origin( $origin );

		return self::$current;
	}

	public static function of_origin( string $origin ): ?string {
		if ( '' === $origin || ! self::cors_ready() || WordPlus_SDK_Cors::own( $origin ) ) {
			return self::THIS_SITE;
		}

		if ( ! self::allowed() ) {
			return null;
		}

		foreach ( self::all() as $website ) {
			if ( ! $website['paused'] && WordPlus_SDK_Cors::matches( $origin, array_filter( array_map( array( 'WordPlus_SDK_Cors', 'normalize' ), self::origins( $website ) ) ) ) ) {
				return $website['id'];
			}
		}

		return null;
	}

	public static function here(): string {
		return self::current() ?? self::THIS_SITE;
	}

	public static function feature_on( string $feature ): bool {
		return self::takes( self::here(), $feature );
	}

	public static function takes( string $website, string $feature ): bool {
		if ( self::THIS_SITE === $website ) {
			return true;
		}
		$found = self::get( $website );

		return null !== $found && in_array( $feature, self::FEATURES, true ) && ! empty( $found[ $feature ] );
	}

	public static function use_origin( ?string $origin ): void {
		self::$origin  = $origin;
		self::$current = false;
	}

	public static function act_for( $website ) {
		$before        = self::$current;
		self::$current = false === $website || null === $website ? $website : (string) $website;

		return $before;
	}

	public static function visitor_route( string $route ): bool {
		foreach ( self::ROUTES as $prefix ) {
			if ( 0 === strpos( $route, rtrim( $prefix, '/' ) ) ) {
				return true;
			}
		}

		return false;
	}

	public static function guard( $result, $server, $request ) {
		if ( ! $request instanceof WP_REST_Request ) {
			return $result;
		}

		$origin = (string) $request->get_header( 'origin' );
		self::use_origin( '' !== $origin ? trim( $origin ) : null );

		if ( null !== $result || ! self::visitor_route( (string) $request->get_route() ) || 0 === strpos( (string) $request->get_route(), '/evo-support/v1/embed/' ) ) {
			return $result;
		}

		$website = self::current();
		if ( null === $website ) {
			return new WP_Error( 'evo_support_not_a_website', __( 'The chat does not show on this address.', 'evo-support' ), array( 'status' => 403 ) );
		}

		if ( self::THIS_SITE !== $website && '/evo-support/v1/chat' === $request->get_route() && 'GET' === $request->get_method() ) {
			self::seen( $website, self::page_on( (string) $request->get_param( 'page' ), $website ) );
		}

		return $result;
	}

	public static function page_on( string $page, string $website ): string {
		$parts = wp_parse_url( $page );
		$found = self::get( $website );

		if ( ! is_array( $parts ) || empty( $parts['host'] ) || ! $found ) {
			return '';
		}

		$origin = strtolower( ( $parts['scheme'] ?? '' ) . '://' . $parts['host'] ) . ( empty( $parts['port'] ) ? '' : ':' . (int) $parts['port'] );

		return WordPlus_SDK_Cors::matches( $origin, array_filter( array_map( array( 'WordPlus_SDK_Cors', 'normalize' ), self::origins( $found ) ) ) ) ? $page : '';
	}

	public static function allowed_origins( $origins, $route = '' ): array {
		$origins = is_array( $origins ) ? $origins : array();

		if ( ! self::allowed() ) {
			return $origins;
		}

		foreach ( self::all() as $website ) {
			if ( ! $website['paused'] ) {
				$origins = array_merge( $origins, self::origins( $website ) );
			}
		}

		return $origins;
	}

	public static function open_routes(): void {
		$cors = function_exists( 'wordplus_cors' ) ? wordplus_cors() : null;
		if ( ! $cors ) {
			return;
		}

		$tag = static function ( $request ) {
			$asked = $request instanceof WP_REST_Request ? sanitize_key( (string) $request->get_param( 'website' ) ) : '';

			return null !== self::get( $asked ) && self::THIS_SITE !== $asked ? $asked : '';
		};

		$cors->open( '/evo-support/v1/chat*', $tag )->open( '/evo-support/v1/help*', $tag );
	}

	public static function refused( string $origin, string $website ): void {
		$cors = function_exists( 'wordplus_cors' ) ? wordplus_cors() : null;
		if ( ! $cors ) {
			return;
		}

		$page = class_exists( 'WordPlus_SDK_Cors' ) ? WordPlus_SDK_Cors::parts( $origin ) : null;
		$new  = $page && ! in_array( strtolower( (string) $page['host'] ), array_map( 'strtolower', array_column( $cors->refusals( 8 ), 'address' ) ), true );
		if ( $new && is_wp_error( Evo_Support_Limits::hit( 'refused', '' ) ) ) {
			return;
		}

		$cors->count( $origin, '/evo-support/v1/embed', $website );
	}

	public static function refusals(): array {
		$cors = function_exists( 'wordplus_cors' ) ? wordplus_cors() : null;
		if ( ! $cors || ! self::allowed() ) {
			return array();
		}

		$ids  = array_column( self::all(), 'id' );
		$list = array();

		foreach ( $cors->refusals( 7 ) as $refusal ) {
			$tags = array_intersect_key( (array) $refusal['tags'], array_flip( $ids ) );
			arsort( $tags );
			$website = (string) ( array_key_first( $tags ) ?? '' );
			$found   = '' !== $website ? self::get( $website ) : null;
			$list[]  = array(
				'address'    => (string) $refusal['address'],
				'origin'     => (string) $refusal['origin'],
				'count'      => (int) $refusal['count'],
				'last'       => (int) $refusal['last'] * 1000,
				'website'    => $website,
				'sameDomain' => null === $found || self::fits( $found['addresses'], (string) $refusal['address'] ),
			);
		}

		return $list;
	}

	public static function forget_refusals( string $address ): void {
		$cors = function_exists( 'wordplus_cors' ) ? wordplus_cors() : null;
		if ( $cors ) {
			$cors->forget( strtolower( trim( $address ) ) );
		}
	}

	public static function seen( string $id, string $page = '' ): void {
		if ( self::THIS_SITE === $id ) {
			return;
		}

		$seen = get_option( self::SEEN, array() );
		$seen = is_array( $seen ) ? $seen : array();
		$last = is_array( $seen[ $id ] ?? null ) ? $seen[ $id ] : array();
		$page = mb_substr( esc_url_raw( $page ), 0, 500 );

		if ( time() - (int) ( $last['at'] ?? 0 ) < self::SEEN_EVERY && ( '' === $page || $page === (string) ( $last['page'] ?? '' ) || '' !== (string) ( $last['page'] ?? '' ) ) ) {
			return;
		}

		$seen[ $id ] = array(
			'at'   => time(),
			'page' => '' !== $page ? $page : (string) ( $last['page'] ?? '' ),
		);
		update_option( self::SEEN, $seen, false );
	}

	public static function last_seen( string $id ): ?array {
		$seen = get_option( self::SEEN, array() );
		$last = is_array( $seen ) && is_array( $seen[ $id ] ?? null ) ? $seen[ $id ] : null;

		return $last && (int) ( $last['at'] ?? 0 ) > 0 ? array(
			'at'   => (int) $last['at'] * 1000,
			'page' => (string) ( $last['page'] ?? '' ),
		) : null;
	}

	public static function sync(): void {
		$part = function_exists( 'wordplus_websites' ) ? wordplus_websites() : null;
		if ( ! $part || ! Evo_Support_Cloud::product() ) {
			return;
		}

		$list = self::allowed() && ! self::self_hosted() ? array_map(
			static function ( $website ) {
				return array(
					'id'      => $website['id'],
					'name'    => $website['name'],
					'origins' => self::origins( $website ),
					'paused'  => $website['paused'],
				);
			},
			array_values(
				array_filter(
					self::all(),
					static function ( $website ) {
						return ! empty( $website['addresses'] ) && $website['websocket'];
					}
				)
			)
		) : array();

		$part->update( self::PRODUCT, $list, true );
		update_option( self::SENT_FOR, self::licence_id(), false );
	}

	public static function catch_up(): void {
		$part = function_exists( 'wordplus_websites' ) ? wordplus_websites() : null;
		if ( ! $part || ! Evo_Support_Cloud::product() || ! self::all() ) {
			return;
		}

		$licence = self::licence_id();
		if ( '' !== $licence && (string) get_option( self::SENT_FOR, '' ) !== $licence ) {
			self::sync();
		}
	}

	private static function licence_id(): string {
		$data = (array) apply_filters( 'evo_support_cloud_account', array() );

		return (string) ( $data['license_id'] ?? '' );
	}

	public static function slots(): ?array {
		$part = function_exists( 'wordplus_websites' ) ? wordplus_websites() : null;
		if ( ! $part || ! Evo_Support_Cloud::product() ) {
			return null;
		}

		$state = (array) $part->state( self::PRODUCT );
		$by    = array();

		foreach ( (array) ( $state['websites'] ?? array() ) as $website ) {
			if ( is_array( $website ) && isset( $website['id'] ) ) {
				$by[ (string) $website['id'] ] = array(
					'live'    => ! empty( $website['live'] ),
					'counted' => ! empty( $website['counted'] ),
					'reason'  => isset( $website['reason'] ) ? (string) $website['reason'] : null,
				);
			}
		}

		$error = is_array( $state['error'] ?? null ) ? (string) ( $state['error']['code'] ?? '' ) : '';

		return array(
			'cloud'      => ! empty( $state['cloud'] ),
			'quota'      => isset( $state['quota'] ) ? (int) $state['quota'] : null,
			'used'       => (int) ( $state['used'] ?? 0 ),
			'accountUrl' => (string) ( $state['account_url'] ?? '' ),
			'error'      => $error,
			'address'    => is_array( $state['error'] ?? null ) ? (string) ( $state['error']['address'] ?? '' ) : '',
			'websites'   => $by,
		);
	}

	public static function live( string $id ): bool {
		if ( ! Evo_Support_Cloud::active() ) {
			return false;
		}

		if ( self::THIS_SITE === $id ) {
			return true;
		}

		if ( self::self_hosted() ) {
			return false;
		}

		$website = self::get( $id );
		if ( $website && isset( $website['websocket'] ) && ! $website['websocket'] ) {
			return false;
		}

		$slots = self::slots();
		$slot  = $slots['websites'][ $id ] ?? null;

		return (bool) apply_filters( 'evo_support_website_live', null === $slot || $slot['live'] || in_array( $slot['reason'], array( 'pending', null ), true ), $id );
	}

	public static function uninstall(): void {
		delete_option( self::OPTION );
		delete_option( self::SEEN );
		delete_option( self::GONE );
		delete_option( self::SITE_SQUARE );
		delete_option( self::SITE_NAME );
		delete_option( self::SENT_FOR );
		$icons = self::icons();
		if ( ! $icons ) {
			$file = EVO_SUPPORT_DIR . 'vendor/sdk/src/class-site-icons.php';
			if ( ! class_exists( 'WordPlus_SDK_Site_Icons' ) && is_readable( $file ) ) {
				require_once $file;
			}
			$icons = class_exists( 'WordPlus_SDK_Site_Icons' ) ? new WordPlus_SDK_Site_Icons() : null;
		}
		if ( $icons ) {
			$icons->forget_plugin( self::ICONS );
		}
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Websites', 'init' ) );
