<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Identities_Rest {

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
	}

	public static function routes( string $ns ): void {
		$id = array(
			'id' => array(
				'type'     => 'integer',
				'required' => true,
			),
		);

		register_rest_route(
			$ns,
			'/settings/identities',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'read' ),
					'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'add' ),
					'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/identities/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'save' ),
					'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
					'args'                => $id,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'remove' ),
					'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
					'args'                => $id,
				),
			)
		);
		register_rest_route(
			$ns,
			'/profile/identities',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'add_own' ),
				'permission_callback' => array( 'Evo_Support_Settings_Page', 'is_member' ),
			)
		);
		register_rest_route(
			$ns,
			'/profile/identities/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'save_own' ),
					'permission_callback' => array( 'Evo_Support_Settings_Page', 'is_member' ),
					'args'                => $id,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'remove_own' ),
					'permission_callback' => array( 'Evo_Support_Settings_Page', 'is_member' ),
					'args'                => $id,
				),
			)
		);
	}

	public static function admin_data( $data, $screen ): array {
		$data = is_array( $data ) ? $data : array();
		$user = get_current_user_id();

		if ( 'settings' === $screen && current_user_can( Evo_Support_Team::MANAGE ) ) {
			$data['identities'] = self::data();
		}

		if ( 'profile' === $screen && Evo_Support_Team::is_member( $user ) ) {
			$data['identities'] = self::mine( $user );
		}

		if ( 'inbox' === $screen && Evo_Support_Team::is_member( $user ) ) {
			$data['identities'] = array_map( array( __CLASS__, 'card' ), Evo_Support_Identities::usable( $user ) );
		}

		return $data;
	}

	public static function data(): array {
		return array(
			'list'        => array_map( array( __CLASS__, 'present' ), Evo_Support_Identities::all() ),
			'websites'    => self::websites(),
			'departments' => array_map(
				static function ( $department ) {
					return array(
						'id'    => (int) $department['id'],
						'name'  => (string) $department['name'],
						'color' => (string) $department['color'],
					);
				},
				Evo_Support_Departments::all()
			),
			'canUpload'   => Evo_Support_Settings_Page::can_upload_photo(),
		);
	}

	public static function mine( int $user ): array {
		$mine = array();
		$team = array();
		foreach ( Evo_Support_Identities::usable( $user ) as $identity ) {
			if ( (int) $identity['owner'] === $user ) {
				$mine[] = self::present( $identity );
			} else {
				$team[] = self::present( $identity );
			}
		}

		return array(
			'mine'        => $mine,
			'team'        => $team,
			'websites'    => self::websites(),
			'canUpload'   => Evo_Support_Settings_Page::can_upload_photo(),
			'departments' => array_map(
				static function ( $department ) {
					return array(
						'id'   => (int) $department['id'],
						'name' => (string) $department['name'],
					);
				},
				Evo_Support_Departments::all()
			),
		);
	}

	private static function websites(): array {
		return array_map(
			static function ( $website ) {
				return array(
					'id'   => (string) $website['id'],
					'name' => (string) $website['name'],
				);
			},
			array_values( array_filter( Evo_Support_Websites::names(), static fn( $one ) => empty( $one['gone'] ) ) )
		);
	}

	public static function present( array $identity ): array {
		$owner = (int) $identity['owner'];
		$photo = (int) $identity['photo'];

		return array(
			'id'          => (int) $identity['id'],
			'name'        => (string) $identity['name'],
			'title'       => (string) $identity['title'],
			'photo'       => $photo,
			'photoUrl'    => Evo_Support_Identities::photo_url( $identity ),
			'photoName'   => $photo > 0 ? wp_basename( (string) get_attached_file( $photo ) ) : '',
			'order'       => Evo_Support_Identities::order( $identity ),
			'who'         => (string) $identity['who'],
			'members'     => array_map( 'intval', (array) $identity['members'] ),
			'departments' => array_map( 'intval', (array) $identity['departments'] ),
			'on'          => array(
				'websites'    => array_map( 'strval', (array) $identity['on']['websites'] ),
				'departments' => array_map( 'intval', (array) $identity['on']['departments'] ),
			),
			'owner'       => $owner,
			'ownerName'   => $owner > 0 ? (string) Evo_Support_Team::profile( $owner )['name'] : '',
		);
	}

	public static function card( array $identity ): array {
		return array(
			'id'    => (int) $identity['id'],
			'name'  => (string) $identity['name'],
			'title' => (string) $identity['title'],
			'photo' => Evo_Support_Identities::photo_url( $identity ),
			'order' => Evo_Support_Identities::order( $identity ),
			'own'   => (int) $identity['owner'] > 0,
		);
	}

	public static function read(): WP_REST_Response {
		return new WP_REST_Response( self::data() );
	}

	public static function add( WP_REST_Request $request ) {
		$made = Evo_Support_Identities::create( self::given( $request ), 0 );

		return is_wp_error( $made ) ? $made : self::answer( $made, self::data() );
	}

	public static function save( WP_REST_Request $request ) {
		$saved = Evo_Support_Identities::save( (int) $request['id'], self::given( $request ) );

		return is_wp_error( $saved ) ? $saved : self::answer( $saved, self::data() );
	}

	public static function remove( WP_REST_Request $request ) {
		if ( ! Evo_Support_Identities::remove( (int) $request['id'] ) ) {
			return Evo_Support_Identities::missing();
		}

		return new WP_REST_Response( self::data() );
	}

	public static function add_own( WP_REST_Request $request ) {
		$user = get_current_user_id();
		$made = Evo_Support_Identities::create( self::given( $request ), $user );

		return is_wp_error( $made ) ? $made : self::answer( $made, self::mine( $user ) );
	}

	public static function save_own( WP_REST_Request $request ) {
		$user = get_current_user_id();
		if ( ! self::owns( (int) $request['id'], $user ) ) {
			return Evo_Support_Identities::missing();
		}

		$saved = Evo_Support_Identities::save( (int) $request['id'], self::given( $request ) );

		return is_wp_error( $saved ) ? $saved : self::answer( $saved, self::mine( $user ) );
	}

	public static function remove_own( WP_REST_Request $request ) {
		$user = get_current_user_id();
		if ( ! self::owns( (int) $request['id'], $user ) || ! Evo_Support_Identities::remove( (int) $request['id'] ) ) {
			return Evo_Support_Identities::missing();
		}

		return new WP_REST_Response( self::mine( $user ) );
	}

	private static function owns( int $id, int $user ): bool {
		$identity = Evo_Support_Identities::get( $id );

		return $identity && $user > 0 && (int) $identity['owner'] === $user;
	}

	private static function given( WP_REST_Request $request ): array {
		$given = array();
		foreach ( array( 'name', 'title', 'photo', 'who', 'members', 'departments', 'on' ) as $key ) {
			if ( $request->has_param( $key ) ) {
				$given[ $key ] = $request->get_param( $key );
			}
		}

		return $given;
	}

	private static function answer( array $identity, array $data ): WP_REST_Response {
		return new WP_REST_Response( array( 'identity' => self::present( $identity ) ) + $data );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Identities_Rest', 'init' ) );
