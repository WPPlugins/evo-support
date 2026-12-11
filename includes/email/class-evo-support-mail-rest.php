<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Mail_Rest {

	const MAX_SECRET = 1024;

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
	}

	public static function routes( string $ns ): void {

		register_rest_route(
			$ns,
			'/inbox/mailbox-check',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'check' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
			)
		);
		register_rest_route(
			$ns,
			'/inbox/(?P<id>\d+)/email',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'send_again' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				'args'                => array(
					'id'      => array(
						'type'     => 'integer',
						'required' => true,
					),
					'message' => array(
						'type'     => 'integer',
						'required' => true,
					),
					'email'   => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/chat/claim',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'claim' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_visitor' ),
				'args'                => array(
					'key' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	public static function can_manage(): bool {
		return current_user_can( Evo_Support_Team::MANAGE );
	}

	public static function check(): WP_REST_Response {
		return self::response( array( 'mailbox' => Evo_Support_Mailbox::check() ) );
	}

	public static function send_again( WP_REST_Request $request ) {
		$conversation = Evo_Support_Conversations::find( (int) $request['id'] );
		$message      = Evo_Support_Messages::find( (int) $request->get_param( 'message' ) );

		if ( ! $conversation || ! $message || $message['conversation'] !== $conversation['id'] || 'team' !== $message['author_type'] || 'email' !== ( $message['meta']['via'] ?? '' ) ) {
			return new WP_Error( 'evo_support_no_message', __( 'This message does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		if ( ! array_key_exists( 'bounced', (array) $message['meta'] ) && empty( $message['meta']['failed'] ) ) {
			return new WP_Error( 'evo_support_not_returned', __( 'Only a reply whose email came back or could not be sent is sent again.', 'evo-support' ), array( 'status' => 409 ) );
		}

		$visitor = Evo_Support_Visitors::find( (int) $conversation['visitor'] );
		$email   = sanitize_email( trim( (string) $request->get_param( 'email' ) ) );

		if ( ! $visitor || ! preg_match( '/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', $email ) || ! is_email( $email ) ) {
			return new WP_Error( 'evo_support_email', __( 'This address looks wrong. Check it and send again.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$before  = (string) ( $message['meta']['bouncedTo'] ?? $visitor['email'] );
		$changed = 0 !== strcasecmp( $email, $before );
		if ( ! $changed && empty( $message['meta']['failed'] ) ) {
			return new WP_Error( 'evo_support_same_email', __( 'This is the address that came back. Change it to send again.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$untold = (string) ( $message['meta']['changing'] ?? '' );

		Evo_Support_Visitors::update( (int) $visitor['id'], array( 'email' => $email ) );

		if ( ! Evo_Support_Mail::to_visitor( $message, empty( $message['meta']['emailId'] ) ) ) {
			if ( $changed ) {
				Evo_Support_Mail::update_meta( (int) $message['id'], array( 'changing' => $email ) );
			}
			Evo_Support_Conversations::announce( (int) $conversation['id'], 'email' );
			return new WP_Error( 'evo_support_not_sent', __( 'The email could not be sent. Try again.', 'evo-support' ), array( 'status' => 502 ) );
		}

		if ( $changed || 0 === strcasecmp( $untold, $email ) ) {
			Evo_Support_Messages::event(
				(int) $conversation['id'],
				'email_changed',
				array(
					'by'    => get_current_user_id(),
					'email' => $email,
				)
			);
		}

		$saved = Evo_Support_Mail::update_meta(
			(int) $message['id'],
			array(
				'resent' => array(
					'to' => $email,
					'at' => Evo_Support_Time::ms( Evo_Support_Time::now() ),
				),
			),
			array( 'changing' )
		);
		Evo_Support_Conversations::announce( (int) $conversation['id'], 'email' );

		return self::response(
			array(
				'conversation' => Evo_Support_Conversations::present_for_team( Evo_Support_Conversations::find( (int) $conversation['id'] ), get_current_user_id() ),
				'message'      => Evo_Support_Messages::present( $saved, true ),
			)
		);
	}

	public static function claim( WP_REST_Request $request ) {
		$none = new WP_Error( 'evo_support_no_conversation', __( 'This chat does not exist.', 'evo-support' ), array( 'status' => 404 ) );

		if ( ! preg_match( '/^(\d+)\.([A-Za-z0-9]{32})$/', trim( (string) $request->get_param( 'key' ) ), $m ) ) {
			return $none;
		}

		$row = Evo_Support_Conversations::find_by_secret( (int) $m[1], $m[2] );
		if ( ! $row || strlen( (string) $row['secret'] ) !== 32 ) {
			return $none;
		}

		$own = Evo_Support_Conversations::website_of( $row );
		if ( null === Evo_Support_Websites::get( $own ) ) {
			$own = Evo_Support_Websites::THIS_SITE;
		}
		if ( $own !== Evo_Support_Websites::here() ) {
			return $none;
		}

		$owner = Evo_Support_Visitors::find( (int) $row['visitor'] );
		if ( Evo_Support_Blocks::of_visitor( $owner ) ) {
			return $none;
		}
		$account = $owner ? (int) $owner['user_id'] : 0;
		if ( $owner && 0 === $account && '' !== (string) $owner['email'] && Evo_Support_Websites::THIS_SITE === Evo_Support_Websites::here() ) {
			$account = (int) email_exists( (string) $owner['email'] );
		}
		if ( $account > 0 && get_current_user_id() !== $account ) {
			return new WP_Error(
				'evo_support_sign_in',
				__( 'Sign in to continue this chat.', 'evo-support' ),
				array(
					'status' => 403,
					'login'  => wp_login_url( Evo_Support_Mail::continue_url( $row ) ),
				)
			);
		}

		$visitor = Evo_Support_Visitors::current();
		if ( ! $visitor ) {
			return Evo_Support_Rest::is_visitor();
		}

		if ( (int) $visitor['id'] !== (int) $row['visitor'] ) {
			Evo_Support_Conversations::update(
				(int) $row['id'],
				array(
					'visitor'    => (int) $visitor['id'],
					'updated_at' => $row['updated_at'],
				)
			);

			$carry = array();
			if ( $owner && '' === $visitor['name'] && '' !== $owner['name'] ) {
				$carry['name'] = $owner['name'];
			}
			if ( $owner && '' === $visitor['email'] && '' !== $owner['email'] && null === Evo_Support_Visitors::email_refused( $visitor, (string) $owner['email'] ) ) {
				$carry['email']       = $owner['email'];
				$carry['email_state'] = $owner['email_state'];
			}
			Evo_Support_Visitors::update( (int) $visitor['id'], $carry );
		}

		Evo_Support_Visitors::seen( (int) $visitor['id'] );

		if ( 'email' === $row['channel'] ) {
			Evo_Support_Messages::event( (int) $row['id'], 'back' );
			Evo_Support_Conversations::update( (int) $row['id'], array( 'channel' => 'chat' ) );
			Evo_Support_Events::add( 'team', 'visitor', array( 'id' => (int) $visitor['id'], 'online' => true ) );
			Evo_Support_Conversations::announce( (int) $row['id'], 'back' );
		}

		return self::response(
			array(
				'conversation' => Evo_Support_Conversations::present_for_visitor( Evo_Support_Conversations::find( (int) $row['id'] ) ),
				'page'         => Evo_Support_Messages::page( (int) $row['id'] ),
				'cursor'       => Evo_Support_Events::last(),
			)
		);
	}

	public static function admin_data( $data, $screen ) {
		$data = (array) $data;

		if ( 'settings' === $screen && current_user_can( Evo_Support_Team::MANAGE ) ) {
			$account       = Evo_Support_Mail_Part::account();
			$part          = $account ? $account->rest()->data() : array();
			$data['email'] = array(
				'mailbox'    => Evo_Support_Mailbox::status(),
				'inbound'    => (string) ( $part['inbound'] ?? '' ),
				'signingKey' => Evo_Support_Secrets::has( 'inbound' ),
				'keyChanged' => (int) ( $part['keyChanged'] ?? 0 ),
				'hints'      => (array) ( $part['hints'] ?? array() ),
			);
		}

		return $data;
	}

	private static function response( array $data ): WP_REST_Response {
		$response = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Mail_Rest', 'init' ) );
