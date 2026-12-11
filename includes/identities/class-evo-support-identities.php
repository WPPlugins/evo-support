<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Identities {

	const OPTION = 'evo_support_identities';

	const MAX_NAME = 80;

	const MAX = 200;

	private static $cache = null;

	private static $used = array();

	private static $replied = array();

	public static function init(): void {
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'forget' ) );
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'forget' ) );
		add_action( 'delete_option_' . self::OPTION, array( __CLASS__, 'forget' ) );
		add_action( 'deleted_user', array( __CLASS__, 'member_gone' ) );
	}

	public static function forget(): void {
		self::$cache   = null;
		self::$used    = array();
		self::$replied = array();
	}

	public static function defaults(): array {
		return array(
			'name'        => '',
			'title'       => '',
			'photo'       => 0,
			'who'         => 'all',
			'members'     => array(),
			'departments' => array(),
			'on'          => array(
				'websites'    => array(),
				'departments' => array(),
			),
			'owner'       => 0,
		);
	}

	private static function stored(): array {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$option = get_option( self::OPTION, array() );
		$option = is_array( $option ) ? $option : array();

		self::$cache = array(
			'next' => max( 1, (int) ( $option['next'] ?? 1 ) ),
			'list' => array_values(
				array_map(
					static function ( $identity ) {
						$identity       = array_replace( self::defaults(), (array) $identity );
						$identity['on'] = array_replace( self::defaults()['on'], (array) $identity['on'] );
						return $identity;
					},
					array_filter( (array) ( $option['list'] ?? array() ), 'is_array' )
				)
			),
		);

		return self::$cache;
	}

	public static function all(): array {
		return self::stored()['list'];
	}

	public static function get( int $id ): ?array {
		if ( $id <= 0 ) {
			return null;
		}

		foreach ( self::all() as $identity ) {
			if ( (int) $identity['id'] === $id ) {
				return $identity;
			}
		}

		return null;
	}

	public static function any(): bool {
		return array() !== self::all();
	}

	public static function may_use( array $identity, int $user ): bool {
		if ( $user <= 0 || ! Evo_Support_Team::is_member( $user ) ) {
			return false;
		}

		if ( (int) $identity['owner'] > 0 ) {
			return (int) $identity['owner'] === $user;
		}

		if ( 'all' === $identity['who'] ) {
			return true;
		}

		if ( in_array( $user, array_map( 'intval', (array) $identity['members'] ), true ) ) {
			return true;
		}

		return array() !== array_intersect( array_map( 'intval', (array) $identity['departments'] ), Evo_Support_Departments::of_member( $user ) );
	}

	public static function usable( int $user ): array {
		$mine   = array();
		$shared = array();

		foreach ( self::all() as $identity ) {
			if ( ! self::may_use( $identity, $user ) ) {
				continue;
			}
			if ( (int) $identity['owner'] > 0 ) {
				$mine[] = $identity;
			} else {
				$shared[] = $identity;
			}
		}

		return array_merge( $mine, $shared );
	}

	public static function default_for( int $user, int $department, string $website ): int {
		if ( ! self::any() ) {
			return 0;
		}

		$website = '' === $website ? Evo_Support_Websites::THIS_SITE : $website;
		$usable  = self::usable( $user );

		if ( $department > 0 ) {
			foreach ( $usable as $identity ) {
				if ( in_array( $department, array_map( 'intval', (array) $identity['on']['departments'] ), true ) ) {
					return (int) $identity['id'];
				}
			}
		}

		foreach ( $usable as $identity ) {
			if ( in_array( $website, array_map( 'strval', (array) $identity['on']['websites'] ), true ) ) {
				return (int) $identity['id'];
			}
		}

		return 0;
	}

	public static function used_in( int $conversation, int $user ): ?int {
		$key = $conversation . ':' . $user;
		if ( array_key_exists( $key, self::$replied ) ) {
			return self::$replied[ $key ];
		}
		if ( array_key_exists( $key, self::$used ) && ! defined( 'EVO_SUPPORT_TESTING' ) ) {
			return self::$used[ $key ];
		}

		global $wpdb;

		$row = $conversation > 0 && $user > 0 ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE conversation = %d AND author_type = 'team' AND author = %d AND kind = 'text' ORDER BY id DESC LIMIT 1", Evo_Support_Schema::table( 'messages' ), $conversation, $user ), ARRAY_A ) : null; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$used = null;
		if ( is_array( $row ) ) {
			$meta = Evo_Support_Messages::from_row( $row )['meta'];
			$used = (int) ( is_array( $meta['as'] ?? null ) ? ( $meta['as']['id'] ?? 0 ) : 0 );
		}

		self::$used[ $key ] = $used;

		return $used;
	}

	public static function replied( int $conversation, int $user, int $identity ): void {
		self::$replied[ $conversation . ':' . $user ] = $identity;
	}

	public static function in_conversation( int $user, array $row ): int {
		if ( ! self::any() ) {
			return 0;
		}

		$used = self::used_in( (int) $row['id'], $user );
		if ( null !== $used ) {
			$identity = self::get( $used );
			if ( 0 === $used || ( $identity && self::may_use( $identity, $user ) ) ) {
				return $used;
			}
		}

		return self::default_for( $user, (int) ( $row['department'] ?? 0 ), Evo_Support_Conversations::website_of( $row ) );
	}

	public static function for_reply( int $user, array $row, $asked ) {
		if ( null === $asked || '' === $asked ) {
			return self::in_conversation( $user, $row );
		}

		$id = absint( $asked );
		if ( 0 === $id ) {
			return 0;
		}

		$identity = self::get( $id );
		if ( ! $identity || ! self::may_use( $identity, $user ) ) {
			return new WP_Error( 'evo_support_identity', __( 'You cannot reply as this name. Choose another one.', 'evo-support' ), array( 'status' => 400 ) );
		}

		return $id;
	}

	public static function logo_of( int $department ): ?array {
		foreach ( self::all() as $identity ) {
			if ( (int) $identity['owner'] > 0 || ! in_array( $department, array_map( 'intval', (array) $identity['on']['departments'] ), true ) ) {
				continue;
			}
			$photo = self::photo_url( $identity, 80 );

			return '' !== $photo ? array(
				'name'  => (string) $identity['name'],
				'photo' => $photo,
			) : null;
		}

		return null;
	}

	public static function photo_url( array $identity, int $size = 96 ): string {
		$photo = (int) $identity['photo'];
		if ( $photo <= 0 ) {
			return '';
		}

		$image = wp_get_attachment_image_src( $photo, array( $size, $size ) );

		return $image ? (string) $image[0] : '';
	}

	public static function order( array $identity ): int {
		return count( Evo_Support_Team::members() ) + (int) $identity['id'];
	}

	public static function kept( int $id ): ?array {
		$identity = self::get( $id );
		if ( ! $identity ) {
			return null;
		}

		return array(
			'id'    => (int) $identity['id'],
			'name'  => (string) $identity['name'],
			'title' => (string) $identity['title'],
			'photo' => self::photo_url( $identity ),
		);
	}

	public static function face( int $user, int $identity ): array {
		$found = self::get( $identity );

		if ( ! $found ) {
			$member = Evo_Support_Team::present( $user );

			return array(
				'id'    => $user,
				'name'  => (string) $member['name'],
				'title' => (string) $member['title'],
				'photo' => (string) $member['photo'],
				'order' => (int) $member['order'],
				'as'    => 0,
			);
		}

		return array(
			'id'    => $user,
			'name'  => (string) $found['name'],
			'title' => (string) $found['title'],
			'photo' => self::photo_url( $found ),
			'order' => self::order( $found ),
			'as'    => (int) $found['id'],
		);
	}

	public static function face_in( int $user, array $row ): array {
		return self::face( $user, self::in_conversation( $user, $row ) );
	}

	public static function face_on( int $user, int $department = 0, string $website = '' ): array {
		if ( ! self::any() ) {
			return self::face( $user, 0 );
		}

		$website = '' === $website ? Evo_Support_Websites::here() : $website;
		if ( $department <= 0 && ! Evo_Support_Offers::asks( $website ) ) {
			$department = Evo_Support_Offers::start( $website );
		}

		return self::face( $user, self::default_for( $user, $department, $website ) );
	}

	public static function over( array $member, array $face ): array {
		$keys = array( 'name', 'photo', 'order', 'as' );
		if ( array_key_exists( 'title', $member ) ) {
			$keys[] = 'title';
		}

		return array_merge( $member, array_intersect_key( $face, array_flip( $keys ) ) );
	}

	public static function present_on( int $user, int $department = 0 ): array {
		$member = Evo_Support_Team::present( $user );

		return self::any() ? self::over( $member, self::face_on( $user, $department ) ) : $member;
	}

	public static function name_in( int $user, int $conversation ): string {
		$row = $conversation > 0 ? Evo_Support_Conversations::find( $conversation ) : null;

		return $row ? (string) self::face_in( $user, $row )['name'] : (string) Evo_Support_Team::profile( $user )['name'];
	}

	public static function first_name_in( int $user, array $row ): string {
		$face = self::face_in( $user, $row );
		if ( 0 === $face['as'] ) {
			return Evo_Support_Team::first_name( $user );
		}

		return trim( (string) $face['name'] );
	}

	public static function called( array $face ): string {
		$name = trim( (string) ( $face['name'] ?? '' ) );

		return (int) ( $face['as'] ?? 0 ) > 0 || '' === $name ? $name : (string) preg_split( '/\s+/', $name )[0];
	}

	public static function for_visitor( array $author, array $meta ): array {
		$kept = is_array( $meta['as'] ?? null ) ? $meta['as'] : null;
		if ( 'team' !== ( $author['type'] ?? '' ) || ! $kept || (int) ( $kept['id'] ?? 0 ) <= 0 ) {
			return $author;
		}

		$now = self::get( (int) $kept['id'] );

		return array_merge(
			$author,
			$now ? array(
				'name'   => (string) $now['name'],
				'avatar' => self::photo_url( $now ),
				'title'  => (string) $now['title'],
				'order'  => self::order( $now ),
				'as'     => (int) $now['id'],
			) : array(
				'name'   => (string) ( $kept['name'] ?? '' ),
				'avatar' => (string) ( $kept['photo'] ?? '' ),
				'title'  => (string) ( $kept['title'] ?? '' ),
				'order'  => count( Evo_Support_Team::members() ) + (int) $kept['id'],
				'as'     => (int) $kept['id'],
			)
		);
	}

	public static function online_together( array $faces ): array {
		$online = array();
		foreach ( $faces as $face ) {
			if ( (int) ( $face['as'] ?? 0 ) > 0 && ! empty( $face['online'] ) ) {
				$online[ (int) $face['as'] ] = true;
			}
		}

		return array_map(
			static function ( $face ) use ( $online ) {
				if ( (int) ( $face['as'] ?? 0 ) > 0 && isset( $online[ (int) $face['as'] ] ) ) {
					$face['online'] = true;
				}
				return $face;
			},
			$faces
		);
	}

	public static function distinct( array $faces ): array {
		$seen = array();
		$out  = array();

		foreach ( $faces as $face ) {
			$as = (int) ( $face['as'] ?? 0 );
			if ( $as > 0 ) {
				if ( isset( $seen[ $as ] ) ) {
					continue;
				}
				$seen[ $as ] = true;
			}
			$out[] = $face;
		}

		return $out;
	}

	public static function check( array $given, ?array $current, int $owner ) {
		$out = $current ?? array_replace( self::defaults(), array( 'owner' => $owner ) );

		if ( array_key_exists( 'name', $given ) || null === $current ) {
			$name = mb_substr( trim( sanitize_text_field( (string) ( $given['name'] ?? '' ) ) ), 0, self::MAX_NAME );
			if ( '' === $name ) {
				return new WP_Error( 'evo_support_identity_name', __( 'Give the name visitors see.', 'evo-support' ), array( 'status' => 400 ) );
			}
			$out['name'] = $name;
		}

		if ( array_key_exists( 'title', $given ) ) {
			$out['title'] = mb_substr( trim( sanitize_text_field( (string) $given['title'] ) ), 0, self::MAX_NAME );
		}

		if ( array_key_exists( 'photo', $given ) ) {
			$photo = absint( $given['photo'] );
			$user = get_current_user_id();
			$may  = $photo === (int) $out['photo'] || ( $user > 0 && (int) get_post_field( 'post_author', $photo ) === $user ) || current_user_can( 'edit_post', $photo );
			if ( $photo > 0 && ( ! wp_attachment_is_image( $photo ) || ! $may ) ) {
				return new WP_Error( 'evo_support_identity_photo', __( 'This picture cannot be used. Choose another one.', 'evo-support' ), array( 'status' => 400 ) );
			}
			$out['photo'] = $photo;
		}

		if ( (int) $out['owner'] > 0 ) {
			$out['who']         = 'chosen';
			$out['members']     = array( (int) $out['owner'] );
			$out['departments'] = array();
		} else {
			if ( array_key_exists( 'who', $given ) ) {
				$out['who'] = 'chosen' === $given['who'] ? 'chosen' : 'all';
			}
			if ( array_key_exists( 'members', $given ) ) {
				$out['members'] = array_values( array_intersect( array_map( 'absint', (array) $given['members'] ), Evo_Support_Team::members() ) );
			}
			if ( array_key_exists( 'departments', $given ) ) {
				$known              = array_map( static fn( $one ) => (int) $one['id'], Evo_Support_Departments::all() );
				$out['departments'] = array_values( array_intersect( array_map( 'absint', (array) $given['departments'] ), $known ) );
			}
			if ( 'chosen' === $out['who'] && array() === $out['members'] && array() === $out['departments'] ) {
				return new WP_Error( 'evo_support_identity_who', __( 'Choose who may reply as it, or let the whole team.', 'evo-support' ), array( 'status' => 400 ) );
			}
		}

		if ( array_key_exists( 'on', $given ) && is_array( $given['on'] ) ) {
			if ( array_key_exists( 'websites', $given['on'] ) ) {
				$websites               = array_merge( array( Evo_Support_Websites::THIS_SITE ), array_map( static fn( $one ) => (string) $one['id'], Evo_Support_Websites::all() ) );
				$out['on']['websites'] = array_values( array_unique( array_intersect( array_map( 'strval', (array) $given['on']['websites'] ), $websites ) ) );
			}
			if ( array_key_exists( 'departments', $given['on'] ) && 0 === (int) $out['owner'] ) {
				$known                    = array_map( static fn( $one ) => (int) $one['id'], Evo_Support_Departments::all() );
				$out['on']['departments'] = array_values( array_unique( array_intersect( array_map( 'absint', (array) $given['on']['departments'] ), $known ) ) );
			}
		}
		if ( (int) $out['owner'] > 0 ) {
			$out['on']['departments'] = array();
		}

		return $out;
	}

	public static function create( array $given, int $owner = 0 ) {
		$stored = self::stored();
		if ( count( $stored['list'] ) >= self::MAX ) {
			return new WP_Error( 'evo_support_identity_many', __( 'The site has as many names as it can keep. Remove one first.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$identity = self::check( $given, null, $owner );
		if ( is_wp_error( $identity ) ) {
			return $identity;
		}

		$identity = array( 'id' => $stored['next'] ) + $identity;

		$stored['list'][] = $identity;
		$stored['next']   = $stored['next'] + 1;
		self::keep( $stored );

		return $identity;
	}

	public static function save( int $id, array $given ) {
		$current = self::get( $id );
		if ( ! $current ) {
			return self::missing();
		}

		$identity = self::check( $given, $current, (int) $current['owner'] );
		if ( is_wp_error( $identity ) ) {
			return $identity;
		}

		$stored         = self::stored();
		$stored['list'] = array_map(
			static function ( $one ) use ( $id, $identity ) {
				return (int) $one['id'] === $id ? $identity : $one;
			},
			$stored['list']
		);
		self::keep( $stored );

		return $identity;
	}

	public static function remove( int $id ): bool {
		if ( ! self::get( $id ) ) {
			return false;
		}

		$stored         = self::stored();
		$stored['list'] = array_values( array_filter( $stored['list'], static fn( $one ) => (int) $one['id'] !== $id ) );
		self::keep( $stored );

		return true;
	}

	public static function missing(): WP_Error {
		return new WP_Error( 'evo_support_identity_missing', __( 'That name is gone.', 'evo-support' ), array( 'status' => 404 ) );
	}

	private static function keep( array $stored ): void {
		update_option(
			self::OPTION,
			array(
				'next' => (int) $stored['next'],
				'list' => array_values( $stored['list'] ),
			),
			true
		);
		self::forget();
	}

	public static function member_gone( $user ): void {
		$user = (int) $user;
		if ( $user <= 0 || ! self::any() ) {
			return;
		}

		$stored         = self::stored();
		$stored['list'] = array_values(
			array_map(
				static function ( $one ) use ( $user ) {
					$one['members'] = array_values( array_diff( array_map( 'intval', (array) $one['members'] ), array( $user ) ) );
					return $one;
				},
				array_filter( $stored['list'], static fn( $one ) => (int) $one['owner'] !== $user )
			)
		);
		self::keep( $stored );
	}

	public static function uninstall(): void {
		delete_option( self::OPTION );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Identities', 'init' ) );
