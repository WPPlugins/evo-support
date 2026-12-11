<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Settings_Page {

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'data' ), 5, 2 );
	}

	public static function can_manage(): bool {
		return current_user_can( Evo_Support_Team::MANAGE );
	}

	public static function can_add_member(): bool {
		return self::can_manage() && ( current_user_can( 'promote_users' ) || current_user_can( 'create_users' ) );
	}

	public static function can_invite(): bool {
		return self::can_manage() && current_user_can( 'create_users' );
	}

	public static function can_manage_team(): bool {
		return self::can_manage() && current_user_can( 'promote_users' );
	}

	public static function can_find_users(): bool {
		return self::can_manage() && current_user_can( 'list_users' );
	}

	public static function can_upload_photo(): bool {
		return self::is_member() && current_user_can( 'upload_files' );
	}

	public static function is_member(): bool {
		return Evo_Support_Team::is_member( get_current_user_id() );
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
			'/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'get_settings' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'save_settings' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/replies',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'save_replies' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/settings/rules',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'save_rules' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/team',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'add_member' ),
				'permission_callback' => array( __CLASS__, 'can_add_member' ),
			)
		);
		register_rest_route(
			$ns,
			'/team/users',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'find_users' ),
				'permission_callback' => array( __CLASS__, 'can_find_users' ),
			)
		);
		register_rest_route(
			$ns,
			'/team/(?P<id>\d+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'remove_member' ),
				'permission_callback' => array( __CLASS__, 'can_manage_team' ),
				'args'                => $id,
			)
		);
		register_rest_route(
			$ns,
			'/team/(?P<id>\d+)/role',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'change_role' ),
				'permission_callback' => array( __CLASS__, 'can_manage_team' ),
				'args'                => $id,
			)
		);
		register_rest_route(
			$ns,
			'/profile',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'save_profile' ),
				'permission_callback' => array( __CLASS__, 'is_member' ),
			)
		);
		register_rest_route(
			$ns,
			'/profile/photo',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'upload_photo' ),
				'permission_callback' => array( __CLASS__, 'can_upload_photo' ),
			)
		);
	}

	public static function data( $data, $screen ): array {
		$data = (array) $data;
		$user = get_current_user_id();

		if ( 'settings' === $screen ) {
			$data += array(
				'settings'   => self::settings_for( $user ),
				'site'       => Evo_Support_Mail::site_name(),
				'icons'      => Evo_Support_Icons::catalogue(),
				'fonts'      => Evo_Support_Scope::FONTS,
				'sample'     => self::sample(),
				'me'         => $user,
				'team'       => self::team(),
				'roles'      => self::roles(),
				'canInvite'  => self::can_invite(),
				'timezone'   => self::timezone(),
				'startOfWeek' => (int) get_option( 'start_of_week', 1 ),
				'assistantReady' => Evo_Support_Assistant::ready_for( null ),
				'address'    => self::address(),
				'ruleStats'  => (object) Evo_Support_Invitations::stats(),
				'replyStats' => (object) Evo_Support_Replies::stats(),
				'country'    => self::country(),
				'uploadMax'  => max( 1, (int) floor( wp_max_upload_size() / MB_IN_BYTES ) ),
				'storage'    => function_exists( 'wordplus_storage' ) && null !== wordplus_storage(),
				'calls'      => Evo_Support_Cloud::calls(),
				'push'       => Evo_Support_Cloud::push(),
				'appOn'      => Evo_Support_App::on(),
				'consentApi' => function_exists( 'wp_has_consent' ),
			);
		}

		if ( 'profile' === $screen ) {
			$profile = Evo_Support_Team::profile( $user );
			$account = get_userdata( $user );
			$photo   = (int) $profile['photo'];

			$data += array(
				'profile'   => array(
					'name'          => (string) $profile['name'],
					'title'         => (string) $profile['title'],
					'photo'         => $photo,
					'photoUrl'      => $photo > 0 ? Evo_Support_Team::photo_url( $user ) : '',
					'photoName'     => $photo > 0 ? wp_basename( (string) get_attached_file( $photo ) ) : '',
					'startOnline'   => (bool) $profile['startOnline'],
					'stayOnline'    => (bool) $profile['stayOnline'],
					'awayAfter'     => (int) $profile['awayAfter'],
					'calls'        => ! empty( $profile['calls'] ),
					'notifications' => $profile['notifications'],
				),
				'me'          => Evo_Support_Team::present( $user ),
				'canUpload'   => self::can_upload_photo(),
				'avatar'      => Evo_Support_Team::avatar_url( $user, 96 ),
				'email'       => $account ? (string) $account->user_email : '',
				'account'     => $account ? (string) $account->display_name : '',
				'site'        => Evo_Support_Mail::site_name(),
				'color'       => (string) Evo_Support_Settings::get( 'color' ),
				'push'        => Evo_Support_Cloud::push(),
				'emailTeamOn' => (bool) Evo_Support_Settings::get( 'emailTeamOn' ),
				'dueEmail'    => (bool) Evo_Support_Settings::get( 'dueEmail' ),
				'appOn'       => Evo_Support_App::on(),
				'canManage'   => self::can_manage(),
				'said'        => self::said( $user ),
			);
		}

		return $data;
	}

	public static function said( int $user_id ): string {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'messages' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$last = $wpdb->get_row( $wpdb->prepare( "SELECT conversation, text FROM %i WHERE author_type = 'team' AND author = %d AND kind = 'text' AND deleted_at IS NULL AND text <> '' ORDER BY id DESC LIMIT 1", $table, $user_id ), ARRAY_A );
		$text = $last ? (string) Evo_Support_Stored::read( $last['text'], Evo_Support_Messages::context( (int) $last['conversation'] ) ) : '';

		return wp_html_excerpt( trim( preg_replace( '/\s+/', ' ', $text ) ), 140, '…' );
	}

	private static function settings_for( int $user_id ): array {
		$settings               = Evo_Support_Settings::all();
		$settings['replies']    = Evo_Support_Replies::for_user( $user_id );
		$settings['ticketNext'] = Evo_Support_Tickets::next_number();
		$settings['forms'] = Evo_Support_Forms::legacy();

		return $settings;
	}

	public static function get_settings(): WP_REST_Response {
		return new WP_REST_Response( array( 'settings' => self::settings_for( get_current_user_id() ) ) );
	}

	public static function save_settings( WP_REST_Request $request ): WP_REST_Response {
		$changes = (array) $request->get_json_params();
		unset( $changes['replies'], $changes['rules'] );

		Evo_Support_Settings::save( $changes );

		return self::get_settings();
	}

	public static function save_replies( WP_REST_Request $request ): WP_REST_Response {
		$replies = $request->get_param( 'replies' );

		return new WP_REST_Response( array( 'replies' => Evo_Support_Replies::save( is_array( $replies ) ? $replies : array(), get_current_user_id() ) ) );
	}

	public static function save_rules( WP_REST_Request $request ): WP_REST_Response {
		$rules = $request->get_param( 'rules' );
		$saved = Evo_Support_Settings::save( array( 'rules' => is_array( $rules ) ? $rules : array() ) );

		return new WP_REST_Response(
			array(
				'rules' => $saved['rules'],
				'stats' => (object) Evo_Support_Invitations::stats(),
			)
		);
	}

	public static function team(): array {
		return array_map( array( __CLASS__, 'member' ), Evo_Support_Team::members() );
	}

	public static function member( int $user_id ): array {
		$user  = get_userdata( $user_id );
		$roles = $user ? array_values( (array) $user->roles ) : array();
		$role  = (string) ( $roles[0] ?? '' );
		$names = wp_roles()->get_names();

		return Evo_Support_Team::present( $user_id ) + array(
			'account'   => $user ? (string) $user->display_name : '',
			'role'      => $role,
			'roleName'  => isset( $names[ $role ] ) ? translate_user_role( (string) $names[ $role ] ) : '',
			'canRemove' => get_current_user_id() !== $user_id && current_user_can( 'promote_user', $user_id ),
			'manages'   => user_can( $user_id, Evo_Support_Team::MANAGE ),
		);
	}

	private static function roles(): array {
		$roles = array();

		foreach ( self::editable_roles() as $key => $role ) {
			$roles[] = array(
				'value' => (string) $key,
				'label' => translate_user_role( (string) $role['name'] ),
			);
		}

		usort(
			$roles,
			static function ( $a, $b ) {
				return (int) ( Evo_Support_Team::ROLE !== $a['value'] ) - (int) ( Evo_Support_Team::ROLE !== $b['value'] );
			}
		);

		return $roles;
	}

	private static function editable_roles(): array {
		if ( ! function_exists( 'get_editable_roles' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}

		return (array) get_editable_roles();
	}

	public static function find_users( WP_REST_Request $request ): WP_REST_Response {
		$search = trim( sanitize_text_field( (string) $request->get_param( 'search' ) ) );
		$found  = array();

		if ( '' !== $search ) {
			$users = get_users(
				array(
					'search'         => '*' . $search . '*',
					'search_columns' => array( 'user_login', 'user_email', 'display_name', 'user_nicename' ),
					'number'         => 20,
					'orderby'        => 'display_name',
				)
			);

			foreach ( $users as $user ) {
				if ( Evo_Support_Team::is_member( (int) $user->ID ) || count( $found ) >= 8 ) {
					continue;
				}

				$roles   = array_values( (array) $user->roles );
				$names   = wp_roles()->get_names();
				$found[] = array(
					'id'       => (int) $user->ID,
					'name'     => (string) $user->display_name,
					'email'    => (string) $user->user_email,
					'avatar'   => Evo_Support_Team::avatar_url( (int) $user->ID, 64 ),
					'roleName' => isset( $roles[0], $names[ $roles[0] ] ) ? translate_user_role( (string) $names[ $roles[0] ] ) : '',
				);
			}
		}

		return new WP_REST_Response( array( 'users' => $found ) );
	}

	public static function add_member( WP_REST_Request $request ) {
		$as    = 'keep' === $request->get_param( 'as' ) ? 'keep' : 'agent';
		$email = sanitize_email( (string) $request->get_param( 'email' ) );
		$id    = absint( $request->get_param( 'user' ) );

		if ( ! $id && '' !== $email ) {
			if ( ! is_email( $email ) ) {
				return new WP_Error( 'evo_support_email', __( 'This email address looks wrong.', 'evo-support' ), array( 'status' => 400 ) );
			}

			$known = get_user_by( 'email', $email );
			$id    = $known ? (int) $known->ID : self::invite( $email );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$as = $known ? $as : 'agent';
		}

		$user = $id ? get_userdata( $id ) : false;
		if ( ! $user || ! current_user_can( 'promote_user', $id ) ) {
			return new WP_Error( 'evo_support_user', __( 'This user cannot join the team.', 'evo-support' ), array( 'status' => 400 ) );
		}

		if ( is_multisite() && ! is_user_member_of_blog( $id ) && ! current_user_can( 'manage_network_users' ) ) {
			return new WP_Error( 'evo_support_not_here', __( 'This person is not a user of this site. Add them under Users first.', 'evo-support' ), array( 'status' => 403 ) );
		}

		$user->remove_cap( Evo_Support_Team::CAPABILITY );

		if ( 'agent' === $as && ! user_can( $user, 'manage_options' ) ) {
			$user->set_role( Evo_Support_Team::ROLE );
		} elseif ( ! user_can( $user, Evo_Support_Team::CAPABILITY ) ) {
			$user->add_cap( Evo_Support_Team::CAPABILITY );
		}

		clean_user_cache( $id );

		return new WP_REST_Response(
			array(
				'member' => self::member( $id ),
				'team'   => self::team(),
			)
		);
	}

	private static function invite( string $email ) {
		if ( ! self::can_invite() ) {
			return new WP_Error( 'evo_support_invite', __( 'Nobody here has this email, and you cannot make accounts on this site. Add someone who has an account here.', 'evo-support' ), array( 'status' => 403 ) );
		}

		$base  = sanitize_user( (string) strstr( $email, '@', true ), true );
		$base  = '' === $base ? 'support' : $base;
		$login = $base;

		for ( $i = 2; username_exists( $login ); $i++ ) {
			$login = $base . $i;
		}

		$id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'user_pass'    => wp_generate_password( 24 ),
				'display_name' => $base,
				'role'         => Evo_Support_Team::ROLE,
			)
		);

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		wp_new_user_notification( $id, null, 'user' );

		return (int) $id;
	}

	public static function change_role( WP_REST_Request $request ) {
		$id   = (int) $request['id'];
		$role = (string) $request->get_param( 'role' );
		$user = get_userdata( $id );

		if ( ! $user || ! Evo_Support_Team::is_member( $id ) || ! current_user_can( 'promote_user', $id ) || ! array_key_exists( $role, self::editable_roles() ) ) {
			return new WP_Error( 'evo_support_role', __( 'This role cannot be given here.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$given = get_role( $role );
		if ( get_current_user_id() === $id && ( ! $given || ! $given->has_cap( 'promote_users' ) || ! $given->has_cap( Evo_Support_Team::MANAGE ) ) ) {
			return new WP_Error( 'evo_support_own_role', __( 'Your own role must still let you manage the team and these settings.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$user->set_role( $role );
		if ( ! user_can( $user, Evo_Support_Team::CAPABILITY ) ) {
			$user->add_cap( Evo_Support_Team::CAPABILITY );
		}
		clean_user_cache( $id );

		return new WP_REST_Response( array( 'team' => self::team() ) );
	}

	public static function remove_member( WP_REST_Request $request ) {
		global $wpdb;

		$id   = (int) $request['id'];
		$user = get_userdata( $id );

		if ( ! $user || ! Evo_Support_Team::is_member( $id ) || get_current_user_id() === $id || ! current_user_can( 'promote_user', $id ) ) {
			return new WP_Error( 'evo_support_remove', __( 'This member cannot be removed here.', 'evo-support' ), array( 'status' => 400 ) );
		}

		if ( in_array( Evo_Support_Team::ROLE, (array) $user->roles, true ) ) {
			$user->set_role( (string) get_option( 'default_role', 'subscriber' ) );
		}
		$user->remove_cap( Evo_Support_Team::CAPABILITY );
		clean_user_cache( $id );

		$user = get_userdata( $id );
		if ( $user && user_can( $user, Evo_Support_Team::CAPABILITY ) ) {
			$user->add_cap( Evo_Support_Team::CAPABILITY, false );
			clean_user_cache( $id );
		}

		$table = Evo_Support_Schema::table( 'conversations' );
		$open  = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE assigned = %d AND status = 'open'", $table, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( $open as $conversation ) {
			Evo_Support_Conversations::assign( (int) $conversation, 0, get_current_user_id() );
		}

		delete_user_meta( $id, Evo_Support_Team::STATUS );
		delete_user_meta( $id, Evo_Support_Team::SEEN );
		delete_user_meta( $id, Evo_Support_Team::IDLE );

		return new WP_REST_Response( array( 'team' => self::team() ) );
	}

	public static function save_profile( WP_REST_Request $request ): WP_REST_Response {
		$user    = get_current_user_id();
		$changes = (array) $request->get_json_params();
		$profile = Evo_Support_Team::save_profile( $user, $changes );

		if ( array_diff( array_keys( $changes ), array( 'sections', 'keys', 'sort', 'notifications' ) ) ) {
			Evo_Support_Events::add( 'team', 'member', array( 'user' => $user ) );
		}

		return new WP_REST_Response(
			array(
				'profile' => $profile,
				'me'      => Evo_Support_Team::present( $user ),
			)
		);
	}

	public static function upload_photo( WP_REST_Request $request ) {
		if ( ! current_user_can( 'upload_files' ) ) {
			return new WP_Error( 'evo_support_photo_upload', __( 'You cannot upload files on this site.', 'evo-support' ), array( 'status' => 403 ) );
		}

		$files = $request->get_file_params();
		$file  = $files['file'] ?? null;

		if ( ! is_array( $file ) || empty( $file['tmp_name'] ) ) {
			return new WP_Error( 'evo_support_photo', __( 'Choose a picture to upload.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$type = wp_check_filetype_and_ext( (string) $file['tmp_name'], (string) $file['name'] );
		if ( empty( $type['type'] ) || 0 !== strpos( (string) $type['type'], 'image/' ) ) {
			return new WP_Error( 'evo_support_photo', __( 'This file is not a picture. A JPEG, PNG or WebP picture can be used.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$size = function_exists( 'wp_getimagesize' ) ? wp_getimagesize( (string) $file['tmp_name'] ) : getimagesize( (string) $file['tmp_name'] );
		if ( ! $size || $size[0] < 96 || $size[1] < 96 ) {
			return new WP_Error( 'evo_support_photo', __( 'This picture is too small. A square picture of at least 96 by 96 pixels works best.', 'evo-support' ), array( 'status' => 400 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$_FILES['evo_support_photo'] = $file;
		$id                               = media_handle_upload( 'evo_support_photo', 0, array(), array( 'test_form' => false ) );
		unset( $_FILES['evo_support_photo'] );

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		return new WP_REST_Response(
			array(
				'id'   => (int) $id,
				'url'  => (string) wp_get_attachment_image_url( (int) $id, array( 96, 96 ) ),
				'name' => wp_basename( (string) get_attached_file( (int) $id ) ),
			)
		);
	}

	private static function sample(): array {
		global $wpdb;

		$sample = array(
			'name'  => __( 'Maria Lopez', 'evo-support' ),
			'order' => '#1042',
			'page'  => Evo_Support_Mail::site_name(),
		);

		$conversations = Evo_Support_Schema::table( 'conversations' );
		$visitors      = Evo_Support_Schema::table( 'visitors' );
		$row           = $wpdb->get_row( $wpdb->prepare( "SELECT v.name, c.page_title FROM %i c JOIN %i v ON v.id = c.visitor WHERE v.name <> '' ORDER BY c.id DESC LIMIT 1", $conversations, $visitors ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( $row ) {
			$sample['name'] = (string) $row['name'];
			$sample['page'] = '' !== (string) $row['page_title'] ? (string) $row['page_title'] : $sample['page'];
		}

		if ( function_exists( 'wc_get_orders' ) ) {
			$orders = wc_get_orders( array( 'limit' => 1 ) );
			if ( $orders ) {
				$sample['order'] = '#' . $orders[0]->get_order_number();
			}
		}

		$words           = preg_split( '/\s+/', trim( $sample['name'] ) );
		$sample['first'] = (string) ( $words[0] ?? $sample['name'] );

		return $sample;
	}

	private static function timezone(): string {
		$zone = function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : (string) get_option( 'timezone_string' );

		return '' === $zone ? 'UTC' : $zone;
	}

	private static function address(): string {
		return trailingslashit( (string) preg_replace( '#^https?://#', '', home_url( '/' ) ) );
	}

	private static function country(): array {
		return array(
			'keep' => Evo_Support_Client::keeps_addresses(),
			'days' => Evo_Support_Client::address_days(),
		);
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Settings_Page', 'init' ) );
