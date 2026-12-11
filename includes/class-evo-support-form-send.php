<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Form_Send {

	const PLACE    = 'wordplus-support:form';
	const FALLBACK = 'altcha';

	const ANSWERS = 'lsf';
	const TOKEN   = 'lsf_token';
	const PAGE    = 'lsf_page';
	const TRAP    = 'lsf_site';
	const KEEP    = 'lsf_keep';
	const NONCE   = 'lsf_nonce';
	const ANSWER  = 'lsf_captcha';
	const PICK = 'lsf_pick';
	const FOLLOWS = 'lsf_follows';
	const QUERY = 'lsf_query';
	const PANEL = 'lsf_panel';
	const CAN_CAPTCHA = 'lsf_captcha_can';

	const FILES = 'lsf_files_';

	const FASTEST = 2;
	const LONGEST = DAY_IN_SECONDS;

	const SENT = 'evo_support_form_sent_';

	const LINE   = 255;
	const TEXT   = 5000;
	const NUMBER = 30;

	const SUBJECT = 80;

	const DOMAINS = array(
		'gmial.com'   => 'gmail.com',
		'gmal.com'    => 'gmail.com',
		'gmai.com'    => 'gmail.com',
		'gamil.com'   => 'gmail.com',
		'gnail.com'   => 'gmail.com',
		'gmail.co'    => 'gmail.com',
		'gmail.con'   => 'gmail.com',
		'gmaill.com'  => 'gmail.com',
		'hotmial.com' => 'hotmail.com',
		'hotmal.com'  => 'hotmail.com',
		'hotmai.com'  => 'hotmail.com',
		'hotmail.con' => 'hotmail.com',
		'yahooo.com'  => 'yahoo.com',
		'yaho.com'    => 'yahoo.com',
		'yahoo.con'   => 'yahoo.com',
		'outlok.com'  => 'outlook.com',
		'outloo.com'  => 'outlook.com',
		'outlook.con' => 'outlook.com',
		'iclod.com'   => 'icloud.com',
		'icould.com'  => 'icloud.com',
		'icloud.con'  => 'icloud.com',
		'exmaple.com' => 'example.com',
		'gmx.ne'      => 'gmx.net',
		'web.de.'     => 'web.de',
	);

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_filter( 'wordplus_captcha_work_fallback', array( __CLASS__, 'work_fallback' ) );
	}

	public static function routes( string $ns ): void {
		$key    = array(
			'key' => array(
				'type'     => 'string',
				'required' => true,
			),
		);

		register_rest_route(
			$ns,
			'/forms/(?P<key>[a-z0-9_-]{1,40})/token',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'token_route' ),
				'permission_callback' => '__return_true',
				'args'                => $key,
			)
		);
		register_rest_route(
			$ns,
			'/forms/(?P<key>[a-z0-9_-]{1,40})',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'send_route' ),
				'permission_callback' => '__return_true',
				'args'                => $key,
			)
		);
		register_rest_route(
			$ns,
			'/forms/(?P<key>[a-z0-9_-]{1,40})/files',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'upload_route' ),
				'permission_callback' => '__return_true',
				'args'                => $key,
			)
		);
		register_rest_route(
			$ns,
			'/chat/prechat',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'before_route' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_visitor' ),
			)
		);
	}

	public static function token( string $key, ?int $now = null ): string {
		$now = $now ?? time();

		return $now . '.' . substr( hash_hmac( 'sha256', $key . '|' . $now, wp_salt( 'nonce' ) ), 0, 32 );
	}

	public static function token_age( string $key, string $token, ?int $now = null ): ?int {
		if ( ! preg_match( '/^(\d{9,11})\.([0-9a-f]{32})$/', $token, $m ) ) {
			return null;
		}

		$expected = substr( hash_hmac( 'sha256', $key . '|' . $m[1], wp_salt( 'nonce' ) ), 0, 32 );

		return hash_equals( $expected, $m[2] ) ? ( $now ?? time() ) - (int) $m[1] : null;
	}

	public static function token_route( WP_REST_Request $request ) {
		$key  = (string) $request['key'];
		$form = Evo_Support_Forms::get( $key );
		if ( ! $form ) {
			return self::no_form();
		}
		$refused = Evo_Support_Form_Embed::refused( $form );
		if ( $refused ) {
			return $refused;
		}

		$query  = json_decode( (string) $request->get_param( 'query' ), true );
		$answer = array(
			'token'    => self::token( $key ),
			'online'   => Evo_Support_Form_Page::online_line(),
			'defaults' => (object) Evo_Support_Form_Answers::defaults( $form, Evo_Support_Form_Answers::context( is_array( $query ) ? $query : array(), absint( $request->get_param( 'page' ) ) ) ),
		);

		$guest   = get_current_user_id() > 0 ? 0 : Evo_Support_Visitors::guest_id();
		$account = $guest < 0 ? Evo_Support_Visitors::account( $guest ) : null;
		if ( $account && ( '' !== $account['name'] || '' !== $account['email'] ) ) {
			$answer['known'] = array(
				'name'  => $account['name'],
				'email' => $account['email'],
			);
		}

		$response = new WP_REST_Response( $answer );
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}

	public static function send_route( WP_REST_Request $request ) {
		$form = Evo_Support_Forms::get( (string) $request['key'] );
		if ( ! $form ) {
			return self::no_form();
		}

		$refused = Evo_Support_Form_Embed::refused( $form );
		$result  = $refused ? array(
			'ok'     => false,
			'error'  => $refused->get_error_message(),
			'status' => 403,
		) : self::send( $form, $request->get_params(), $request->get_file_params(), true );
		$response = new WP_REST_Response( $result, $result['ok'] || ! empty( $request->get_param( self::PANEL ) ) ? 200 : ( $result['status'] ?? 400 ) );
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}

	public static function picker( string $key, string $pick ): string {
		return 'f' . substr( hash_hmac( 'sha256', $key . '|' . $pick, wp_salt( 'nonce' ) ), 0, 23 );
	}

	public static function upload_route( WP_REST_Request $request ): WP_REST_Response {
		$key  = (string) $request['key'];
		$form = Evo_Support_Forms::get( $key );
		$takes = false;
		foreach ( (array) ( $form['fields'] ?? array() ) as $field ) {
			$takes = $takes || ( 'files' === $field['kind'] && self::can_show( $field ) );
		}
		$refuse = static function ( string $words, int $status = 400 ): WP_REST_Response {
			$response = new WP_REST_Response( array( 'error' => $words ), $status );
			$response->header( 'Cache-Control', 'no-store' );
			return $response;
		};
		if ( ! $form || ! $takes ) {
			return $refuse( __( 'This form takes no files.', 'evo-support' ), 404 );
		}
		$elsewhere = Evo_Support_Form_Embed::refused( $form );
		if ( $elsewhere ) {
			return $refuse( $elsewhere->get_error_message(), 403 );
		}

		$age = self::token_age( $key, (string) $request->get_param( 'token' ) );
		if ( null === $age || $age > self::LONGEST ) {
			return $refuse( __( 'This page was open for a long time. Load it again to add files.', 'evo-support' ) );
		}

		$pick = (string) $request->get_param( 'room' );
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $pick ) ) {
			return $refuse( __( 'The file did not arrive. Try again.', 'evo-support' ) );
		}

		$slow = Evo_Support_Limits::hit( 'upload', Evo_Support_Limits::who() );
		if ( is_wp_error( $slow ) ) {
			return $refuse( $slow->get_error_message(), 429 );
		}

		$files = $request->get_file_params();
		if ( empty( $files['file'] ) || ! is_array( $files['file'] ) ) {
			return $refuse( __( 'The file did not arrive. Try again.', 'evo-support' ) );
		}

		$room = Evo_Support_Files::unsent_room( $files['file'] );
		if ( is_wp_error( $room ) ) {
			return $refuse( $room->get_error_message(), 429 );
		}

		$row = Evo_Support_Files::store( $files['file'], 0, self::picker( $key, $pick ) );
		if ( is_wp_error( $row ) ) {
			return $refuse( $row->get_error_message() );
		}
		Evo_Support_Files::picked_now( (int) $row['id'] );

		$response = new WP_REST_Response(
			array(
				'id'   => (int) $row['id'],
				'name' => (string) $row['name'],
			)
		);
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}

	public static function before_route( WP_REST_Request $request ) {
		$slow = Evo_Support_Limits::hit( 'message', Evo_Support_Limits::who() );
		if ( is_wp_error( $slow ) ) {
			return $slow;
		}

		$visitor = Evo_Support_Visitors::current();
		if ( ! $visitor ) {
			return Evo_Support_Rest::is_visitor();
		}

		$form  = Evo_Support_Forms::before_as_form();
		$given = $request->get_param( 'answers' );
		$given = is_array( $given ) ? $given : array();
		if ( empty( $form['fields'] ) ) {
			Evo_Support_Forms::pending_before( (int) $visitor['id'], null );
			return new WP_REST_Response( array( 'ok' => true ) );
		}

		$checked = self::answers( $form, $given );
		if ( ! empty( $checked['errors'] ) ) {
			return new WP_Error(
				'evo_support_prechat',
				(string) reset( $checked['errors'] ),
				array(
					'status' => 400,
					'fields' => (object) $checked['errors'],
				)
			);
		}

		$shown = self::shown_answers( $checked['answers'] );
		$route = Evo_Support_Forms_Part::route( $form, $checked );
		Evo_Support_Forms::pending_before(
			(int) $visitor['id'],
			empty( $shown ) && $route['department'] <= 0 && empty( $route['rules'] ) ? null : array(
				'route' => array_intersect_key( $route, array_flip( array( 'department', 'tags', 'rules' ) ) ),
				'text'  => self::text_of( $form, $checked['answers'] ),
				'meta'  => array(
					'form' => array(
						'key'    => Evo_Support_Forms::BEFORE,
						'name'   => (string) $form['name'],
						'page'   => '',
						'fields' => $shown,
					) + ( $checked['consent'] ? array( 'consent' => $checked['consent'] ) : array() ),
				),
			)
		);

		return new WP_REST_Response( array( 'ok' => true ) );
	}

	public static function send( array $form, array $post, array $files, bool $script ): array {
		$key   = (string) $form['key'];
		$token = (string) ( $post[ self::TOKEN ] ?? '' );
		$given = isset( $post[ self::ANSWERS ] ) && is_array( $post[ self::ANSWERS ] ) ? $post[ self::ANSWERS ] : array();

		if ( '' !== trim( (string) ( $post[ self::TRAP ] ?? '' ) ) ) {
			return self::trapped( $key );
		}

		$age = self::token_age( $key, $token );
		if ( null === $age || $age > self::LONGEST ) {
			return self::refused( $form, $given, __( 'This page was open for a long time. Check what you wrote and send again.', 'evo-support' ), array(), 400, true );
		}

		$checked = self::answers( $form, $given, $post, $files );
		$uploads = self::uploads( $form, $files, $checked, $post );
		$errors  = $checked['errors'] + $uploads['errors'];
		if ( empty( $errors ) && ! is_email( $checked['email'] ) ) {
			return self::refused( $form, $given, __( 'This form cannot be sent right now. Write to us another way.', 'evo-support' ), array(), 400 );
		}
		if ( ! empty( $errors ) ) {
			$line = isset( $errors['*'] ) ? (string) $errors['*'] : self::needs_a_look( count( $errors ) );
			if ( 1 === count( $errors ) && 'suggest' === $checked['email_bad'] ) {
				$line = __( 'Check your email address, so the answer reaches you. Send again to keep it as it is.', 'evo-support' );
			}
			return self::refused( $form, $given, $line, $errors, 400, false, $checked['suggest'], $checked['codes'] );
		}

		if ( $age < self::FASTEST ) {
			return self::refused( $form, $given, __( 'That was quick. Check what you wrote and send again.', 'evo-support' ), array(), 400 );
		}

		$who   = Evo_Support_Limits::who();
		$who   = '' !== $who ? $who : Evo_Support_Client::raw_ip( Evo_Support_Client::server() );
		$once  = hash( 'sha256', $key . '|' . $token . '|' . $who . '|' . strtolower( $checked['email'] ) . '|' . wp_json_encode( $given ) );
		$again = self::sent_before( $once );
		if ( $again ) {
			return self::thanks( $form, $again, $given, false, $script );
		}

		$panel = $script && ! empty( $post[ self::PANEL ] ) && ( get_current_user_id() > 0 || Evo_Support_Visitors::guest_id() < 0 );
		$odd    = self::odd( $form, $checked );
		$answer = (string) ( $post[ self::ANSWER ] ?? '' );
		$asked  = ! $panel && self::asks_captcha( $form, ! empty( $odd ) );
		$when   = (string) ( $form['spam']['captcha'] ?? 'site' );
		$spam   = ! empty( $odd ) && ( 'odd' !== $when || ! $asked );
		if ( $asked && '' === $answer && 'odd' === $when ) {
			if ( $script && ! empty( $post[ self::CAN_CAPTCHA ] ) ) {
				$out            = self::refused( $form, $given, __( 'One more step: check that you are a person, then send again.', 'evo-support' ), array(), 400 );
				$out['captcha'] = self::captcha( $form, true );
				return $out;
			}
			$spam = true;
		}
		$person = $panel || ! $asked || ( $spam && 'odd' === $when ) ? true : self::check_captcha( $form, $answer, ! empty( $odd ) );
		if ( is_wp_error( $person ) ) {
			$status = (int) ( $person->get_error_data()['status'] ?? 400 );
			$line   = 503 === $status ? __( 'The check that you are a person cannot be done right now. Try again later.', 'evo-support' ) : __( 'The check that you are a person did not pass. Try again.', 'evo-support' );

			return self::refused( $form, $given, $line, array(), 503 === $status ? 503 : 400 );
		}

		$email = $checked['email'];
		$slow  = Evo_Support_Limits::hit( 'form', 'e' . strtolower( $email ) );
		if ( is_wp_error( $slow ) ) {
			return self::refused( $form, $given, $slow->get_error_message(), array(), 429 );
		}

		$visitor = self::visitor( $checked['name'], $email );
		if ( is_wp_error( $visitor ) ) {
			return self::refused( $form, $given, $visitor->get_error_message(), array( 'email' => $visitor->get_error_message() ), 400 );
		}
		if ( ! $visitor ) {
			return self::refused( $form, $given, __( 'It could not be sent. Try again.', 'evo-support' ), array(), 500 );
		}

		$ids = array();
		foreach ( $uploads['files'] as $upload ) {
			$file = Evo_Support_Files::store( $upload['file'], 0, 'v' . (int) $visitor['id'] );
			if ( is_wp_error( $file ) ) {
				self::forget( $ids );
				return self::refused( $form, $given, $file->get_error_message(), array( $upload['field'] => $file->get_error_message() ), 400 );
			}
			$ids[] = (int) $file['id'];
			$checked['answers'][ $upload['field'] ]['names'][] = (string) $file['name'];
		}

		if ( $spam ) {
			foreach ( $uploads['picked'] as $picked ) {
				$ids[] = (int) $picked['id'];
				$checked['answers'][ $picked['field'] ]['names'][] = (string) $picked['name'];
			}
			$entry = Evo_Support_Forms_Part::record( $form, $checked, 0, (int) $visitor['id'], self::page( $post ), true );
			if ( $entry > 0 ) {
				Evo_Support_Files::hold_for_entry( $ids, $entry );
			} else {
				self::forget( $ids );
			}

			return self::trapped( $key );
		}

		$kept = $ids;
		foreach ( $uploads['picked'] as $picked ) {
			$ids[] = (int) $picked['id'];
			$checked['answers'][ $picked['field'] ]['names'][] = (string) $picked['name'];
		}

		$page   = self::page( $post );
		$shown  = self::shown_answers( $checked['answers'] );
		$text   = self::text_of( $form, $checked['answers'] );
		$meta   = array(
			'form' => array(
				'key'    => $key,
				'name'   => (string) $form['name'],
				'page'   => $page['title'],
				'fields' => $shown,
			) + ( $checked['consent'] ? array( 'consent' => $checked['consent'] ) : array() ),
		);
		if ( ! empty( $ids ) ) {
			$meta['files'] = $ids;
		}
		$client = 'form-' . substr( $once, 0, 24 );
		$route = Evo_Support_Forms_Part::route( $form, $checked );
		$args  = array(
			'subject'  => self::subject( $form, $checked['answers'], $text ),
			'priority' => $route['priority'],
		);
		$department = $route['department'] > 0 ? $route['department'] : Evo_Support_Forms::department_of( $key );
		$columns    = array(
			'source'     => 'form',
			'source_key' => $key,
		) + ( $department > 0 ? array( 'department' => $department ) : array() );

		$block   = Evo_Support_Blocks::holding( $visitor );
		$follows = 'note' === $route['as'] ? self::follows( (string) ( $post[ self::FOLLOWS ] ?? '' ) ) : null;
		if ( $block ) {
			$result = self::hold( $form, $visitor, $block, $text, $meta, $client, $args, $page );
			$opened = 'ticket';
		} elseif ( $follows ) {
			$message = Evo_Support_Messages::add(
				(int) $follows['id'],
				array(
					'author_type' => 'system',
					'kind'        => 'note',
					'text'        => '' !== $text ? $text : (string) $form['name'],
					'meta'        => $meta,
					'client_id'   => $client,
				)
			);
			$result  = is_wp_error( $message ) ? $message : array(
				'conversation' => Evo_Support_Conversations::find( (int) $follows['id'] ),
				'message'      => $message,
			);
			$opened  = 'note';
		} elseif ( 'chat' === $route['as'] && $script && Evo_Support_Hours::team_answers( $department ) && ( get_current_user_id() > 0 || Evo_Support_Visitors::guest_id() < 0 ) ) {
			$result = Evo_Support_Chat::visitor_writes(
				$visitor,
				0,
				array(
					'text'      => $text,
					'meta'      => $meta,
					'client_id' => $client,
				),
				array(
					'page_url'   => $page['url'],
					'page_title' => $page['title'],
					'subject'    => $args['subject'],
					'ticket'     => $columns,
				)
			);
			$opened = 'chat';
		} else {
			$result = Evo_Support_Tickets::open(
				array(
					'source'     => 'form',
					'source_key' => $key,
					'visitor'    => (int) $visitor['id'],
					'subject'    => $args['subject'],
					'text'       => $text,
					'meta'       => $meta,
					'priority'   => $args['priority'],
					'assigned'   => $route['assignee'],
					'department' => $department,
					'page_url'   => $page['url'],
					'page_title' => $page['title'],
					'client_id'  => $client,
					'website'    => Evo_Support_Websites::here(),
				)
			);
			$opened = 'ticket';
		}

		if ( is_wp_error( $result ) ) {
			self::forget( $kept );
			return self::refused( $form, $given, __( 'It could not be sent. Try again.', 'evo-support' ), array(), 500 );
		}

		Evo_Support_Files::claim( $ids, $result );

		Evo_Support_Forms_Part::record( $form, $checked, (int) $result['conversation']['id'], (int) $visitor['id'], $page, (bool) $block );
		Evo_Support_Forms_Part::routed( (int) $result['conversation']['id'], $route );
		if ( ! $block ) {
			Evo_Support_Forms_Part::tell( $form, $checked, (array) $result['conversation'], $shown );
		}

		$copied = false;
		if ( 'ticket' === $opened && ! $block ) {
			$copy = self::visitor_copy( $form, $checked['answers'], $script );
			if ( Evo_Support_Fast_Replies::waits( $result['conversation'] ) ) {
				Evo_Support_Fast_Replies::keep_copy( $result['conversation'], $copy );
			} elseif ( $copy['send'] ) {
				$copied = Evo_Support_Ticket_Mail::form_copy( $result['conversation'], $copy );
			}
		}

		$sent = array(
			'conversation' => (int) $result['conversation']['id'],
			'chat'         => 'chat' === $opened,
			'copied'       => $copied,
			'first'        => self::first_name( $checked['name'] ),
			'email'        => $email,
		);
		set_transient( self::SENT . $once, $sent, self::LONGEST );

		return self::thanks( $form, $sent, $given, true, $script );
	}

	public static function follows_key( string $key ): string {
		$key = trim( $key );

		return preg_match( '/^\d{1,19}\.[A-Za-z0-9]{32}$/', $key ) ? $key : '';
	}

	public static function follows( string $key ): ?array {
		$key = self::follows_key( $key );
		if ( '' === $key ) {
			return null;
		}

		list( $id, $secret ) = explode( '.', $key, 2 );

		return Evo_Support_Conversations::find_by_secret( (int) $id, $secret );
	}

	public static function open_released( array $form, array $answers, int $visitor, array $page, int $entry ): int {
		$who = $visitor > 0 ? Evo_Support_Visitors::find( $visitor ) : null;
		if ( ! $who ) {
			return 0;
		}

		$rows = array();
		foreach ( (array) $form['fields'] as $field ) {
			$id   = (string) $field['id'];
			$kind = (string) $field['kind'];
			if ( in_array( $kind, Evo_Support_Form_Answers::LAYOUT, true ) || ! array_key_exists( $id, $answers ) ) {
				continue;
			}
			$value       = $answers[ $id ];
			$words       = is_array( $value ) && isset( $value['value'] ) && is_scalar( $value['value'] ) ? $value['value'] : $value;
			$rows[ $id ] = array(
				'label'   => '' !== (string) $field['label'] ? (string) $field['label'] : (string) ( $field['name'] ?? $id ),
				'value'   => 'files' === $kind ? '' : Evo_Support_Form_Answers::display( $field, $words ),
				'url'     => '',
				'kind'    => $kind,
				'private' => ! empty( $field['private'] ),
				'side'    => ! empty( $field['side'] ),
			) + ( 'files' === $kind ? array( 'names' => array_values( array_map( 'strval', (array) $value ) ) ) : array() );
		}

		$checked    = array(
			'answers' => $rows,
			'sent'    => $answers,
			'consent' => null,
			'email'   => (string) ( $who['email'] ?? '' ),
			'name'    => (string) ( $who['name'] ?? '' ),
		);
		$key        = (string) $form['key'];
		$text       = self::text_of( $form, $rows );
		$route      = Evo_Support_Forms_Part::route( $form, $checked );
		$department = $route['department'] > 0 ? $route['department'] : Evo_Support_Forms::department_of( $key );
		$shown      = self::shown_answers( $rows );
		$files      = Evo_Support_Files::of_entry( $entry );
		$result     = Evo_Support_Tickets::open(
			array(
				'source'     => 'form',
				'source_key' => $key,
				'visitor'    => $visitor,
				'subject'    => self::subject( $form, $rows, $text ),
				'text'       => $text,
				'meta'       => array(
					'form' => array(
						'key'    => $key,
						'name'   => (string) $form['name'],
						'page'   => (string) ( $page['title'] ?? '' ),
						'fields' => $shown,
					),
				) + ( ! empty( $files ) ? array( 'files' => $files ) : array() ),
				'priority'   => $route['priority'],
				'assigned'   => $route['assignee'],
				'department' => $department,
				'page_url'   => (string) ( $page['url'] ?? '' ),
				'page_title' => (string) ( $page['title'] ?? '' ),
				'client_id'  => 'form-released-' . $entry,
				'website'    => self::website_of_page( (string) ( $page['url'] ?? '' ) ),
			)
		);
		if ( is_wp_error( $result ) ) {
			return 0;
		}

		Evo_Support_Files::release_entry( $files, $result, $visitor );

		$conversation = (int) $result['conversation']['id'];
		Evo_Support_Forms_Part::routed( $conversation, $route );
		Evo_Support_Forms_Part::tell( $form, $checked, (array) $result['conversation'], $shown );

		return $conversation;
	}

	private static function trapped( string $key ): array {
		return array(
			'ok'      => true,
			'number'  => 0,
			'chat'    => false,
			'heading' => __( 'Thanks. Your message is with the team.', 'evo-support' ),
			'text'    => '',
			'url'     => '',
			'token'   => self::token( $key ),
		);
	}

	private static function sent_before( string $once ): ?array {
		$sent = get_transient( self::SENT . $once );

		return is_array( $sent ) && Evo_Support_Conversations::find( (int) ( $sent['conversation'] ?? 0 ) ) ? $sent : null;
	}

	private static function thanks( array $form, array $sent, array $given, bool $now, bool $script ): array {
		$row    = Evo_Support_Conversations::find( (int) $sent['conversation'] );
		$number = (int) ( $row['number'] ?? 0 );
		$known = get_current_user_id() > 0 || Evo_Support_Visitors::guest_id() < 0;
		$words  = Evo_Support_Form_Page::thanks_words( Evo_Support_Forms::shown( $form, $script ? Evo_Support_Forms::visitor_language() : null ), (string) $sent['first'], $number, (string) $sent['email'], ! empty( $sent['copied'] ), ! empty( $sent['chat'] ) );
		$out    = array(
			'ok'      => true,
			'number'  => $number,
			'chat'    => ! empty( $sent['chat'] ),
			'first'   => (string) $sent['first'],
			'email'   => (string) $sent['email'],
			'heading' => $words['heading'],
			'text'    => $words['text'],
			'url'     => $row && $known ? Evo_Support_Mail::continue_url( $row ) : '',
			'token'   => self::token( (string) $form['key'] ),
			'again'   => ! $now,
		);
		$out['conversation'] = $row && $known ? (int) $row['id'] : 0;

		$redirect = empty( $sent['chat'] ) ? self::after_address( $form, $number ) : '';
		if ( '' !== $redirect ) {
			$out['redirect'] = $redirect;
		}

		return $out;
	}

	public static function after_address( array $form, int $number ): string {
		$after = (array) ( $form['after'] ?? array() );
		$shows = (string) ( $after['shows'] ?? 'thanks' );

		if ( 'page' === $shows ) {
			$post = (int) ( $after['page'] ?? 0 ) > 0 ? get_post( (int) $after['page'] ) : null;

			return $post && 'publish' === $post->post_status ? add_query_arg( 'request', $number, (string) get_permalink( $post ) ) : '';
		}

		if ( 'address' === $shows ) {
			$values = array(
				'number' => (string) $number,
				'key'    => (string) ( $form['key'] ?? '' ),
			);
			$filled = class_exists( 'WordPlus_SDK_Forms' ) && method_exists( 'WordPlus_SDK_Forms', 'fill_address' )
				? WordPlus_SDK_Forms::fill_address( (string) ( $after['address'] ?? '' ), $values )
				: str_replace( array( '{number}', '{key}' ), array_map( 'rawurlencode', $values ), (string) ( $after['address'] ?? '' ) );

			return esc_url_raw( $filled );
		}

		return '';
	}

	public static function needs_a_look( int $count ): string {
		/* translators: %d: how many answers need a look */
		return sprintf( _n( '%d answer needs a look before sending', '%d answers need a look before sending', $count, 'evo-support' ), $count );
	}

	private static function refused( array $form, array $given, string $error, array $fields, int $status, bool $stale = false, string $suggest = '', array $codes = array() ): array {
		$out = array(
			'ok'     => false,
			'error'  => $error,
			'fields' => (object) $fields,
			'values' => $given,
			'status' => $status,
		);

		$out['token'] = self::token( (string) $form['key'] );
		if ( $stale ) {
			$out['stale'] = true;
		}
		if ( '' !== $suggest ) {
			$out['suggest'] = $suggest;
		}
		if ( ! empty( $codes ) ) {
			$out['codes'] = (object) $codes;
		}

		return $out;
	}

	private static function forget( array $ids ): void {
		foreach ( $ids as $id ) {
			Evo_Support_Files::delete( (int) $id );
		}
	}

	private static function visitor( string $name, string $email ): array|WP_Error|null {
		$user = get_current_user_id();
		if ( $user > 0 ) {
			return Evo_Support_Visitors::for_user( $user );
		}

		if ( Evo_Support_Visitors::guest_id() < 0 ) {
			$visitor = Evo_Support_Visitors::current();
			if ( ! $visitor ) {
				return null;
			}
			$fields = array();
			if ( $name !== (string) $visitor['name'] ) {
				$fields['name'] = $name;
			}
			if ( strtolower( $email ) !== strtolower( (string) $visitor['email'] ) ) {
				$fields['email'] = $email;
				$refused = Evo_Support_Visitors::email_refused( $visitor, $email );
				if ( $refused ) {
					return $refused;
				}
			}
			if ( ! empty( $fields ) ) {
				Evo_Support_Visitors::update( (int) $visitor['id'], $fields );
				$visitor = Evo_Support_Visitors::find( (int) $visitor['id'] );
			}

			return $visitor;
		}

		return Evo_Support_Visitors::for_address( $email, $name );
	}

	private static function hold( array $form, array $visitor, array $block, string $text, array $meta, string $client, array $args, array $page ) {
		$priority = Evo_Support_Tickets::priority_value( $args['priority'] );
		$now      = time();
		$in       = Evo_Support_Forms::department_of( (string) $form['key'] );
		$due      = Evo_Support_Tickets::due( $now, $priority, $in > 0 ? $in : Evo_Support_Offers::start() );

		return Evo_Support_Blocks::hold(
			$visitor,
			null,
			$block,
			array(
				'text'      => $text,
				'meta'      => $meta,
				'client_id' => $client,
			),
			array(
				'subject'    => $args['subject'],
				'page_url'   => $page['url'],
				'page_title' => $page['title'],
				'ticket'     => Evo_Support_Forms::ticket_fields(
					array(),
					array(
						'source'     => 'form',
						'source_key' => (string) $form['key'],
					)
				) + array(
					'kind'          => Evo_Support_Tickets::KIND,
					'source'        => 'form',
					'source_key'    => (string) $form['key'],
					'number'        => Evo_Support_Tickets::take_number(),
					'priority'      => $priority,
					'ticket_at'     => Evo_Support_Time::mysql( $now ),
					'waiting'       => 'team',
					'waiting_since' => Evo_Support_Time::mysql( $now ),
					'due_at'        => null === $due ? null : Evo_Support_Time::mysql( $due ),
				),
			)
		);
	}

	public static function can_show( array $field ): bool {
		if ( in_array( $field['kind'] ?? '', array( 'choice', 'checkboxes', 'dropdown', 'one', 'many' ), true ) && empty( $field['options'] ) ) {
			return false;
		}

		return 'files' !== ( $field['kind'] ?? '' ) || (bool) Evo_Support_Settings::get( 'filesOn' );
	}

	public static function answers( array $form, array $given, array $post = array(), array $files = array() ): array {
		$out = array(
			'name'      => '',
			'email'     => '',
			'answers'   => array(),
			'sent'      => array(),
			'consent'   => null,
			'errors'    => array(),
			'codes'     => array(),
			'suggest'   => '',
			'email_bad' => '',
		);
		if ( ! class_exists( 'WordPlus_SDK_Forms_Rules' ) ) {
			$out['errors']['*'] = __( 'It could not be sent. Try again.', 'evo-support' );
			return $out;
		}

		$integrations = Evo_Support_Integrations::fields();
		$context      = self::context( $post );
		$answers      = Evo_Support_Form_Answers::parse( $form, $given, isset( $post[ Evo_Support_Form_Answers::OTHER_POSTED ] ) && is_array( $post[ Evo_Support_Form_Answers::OTHER_POSTED ] ) ? $post[ Evo_Support_Form_Answers::OTHER_POSTED ] : array() );
		$by_id        = array();

		foreach ( (array) $form['fields'] as $field ) {
			$id           = (string) $field['id'];
			$by_id[ $id ] = $field;

			if ( 'hidden' === $field['kind'] ) {
				$value = Evo_Support_Form_Answers::default_of( $field, $context );
				unset( $answers[ $id ] );
				if ( '' !== $value ) {
					$answers[ $id ] = $value;
				}
			}
			if ( 'files' === $field['kind'] ) {
				$count = count( self::file_list( $files[ self::FILES . $id ] ?? null ) ) + count( isset( $post[ self::FILES . $id ] ) && is_array( $post[ self::FILES . $id ] ) ? $post[ self::FILES . $id ] : array() );
				if ( $count > 0 ) {
					$answers[ $id ] = array_map(
						static function ( $n ) {
							return 'file' . $n;
						},
						range( 1, $count )
					);
				}
			}
		}

		$shown = WordPlus_SDK_Forms_Rules::visible( $form, $answers )['fields'];
		$codes = WordPlus_SDK_Forms_Rules::check_answers( $form, $answers );
		$sent  = WordPlus_SDK_Forms_Rules::sent_answers( $form, $answers );

		foreach ( $shown as $id ) {
			$field = $by_id[ $id ] ?? null;
			if ( ! $field || in_array( $field['kind'], Evo_Support_Form_Answers::LAYOUT, true ) || ! self::can_show( $field ) ) {
				continue;
			}

			$kind  = (string) $field['kind'];
			$label = (string) $field['label'];
			$value = $sent[ $id ] ?? null;
			$url   = '';
			$error = isset( $codes[ $id ] ) ? Evo_Support_Form_Answers::words( $field, (string) $codes[ $id ] ) : '';

			if ( 'name' === $kind && '' === $out['name'] && null !== $value ) {
				$out['name'] = Evo_Support_Form_Answers::display( $field, $value );
			}
			if ( 'email' === $kind && '' === $error && is_string( $value ) ) {
				$better = self::suggest_email( $value );
				if ( '' !== $better && strtolower( $value ) !== strtolower( trim( (string) ( $post[ self::KEEP ] ?? '' ) ) ) ) {
					/* translators: %s: the email address as it was likely meant */
					$error            = sprintf( __( 'Did you mean %s?', 'evo-support' ), $better );
					$out['suggest']   = $better;
					$out['email_bad'] = 'suggest';
					$codes[ $id ]     = 'suggest';
				}
				if ( '' === $out['email'] ) {
					$out['email'] = sanitize_email( $value );
				}
			} elseif ( 'email' === $kind && '' !== $error && 'email' === ( $codes[ $id ] ?? '' ) ) {
				$out['email_bad'] = 'shape';
			}

			if ( '' === $error && is_string( $value ) && '' !== $value && isset( $integrations[ $kind ] ) ) {
				$checked = call_user_func(
					$integrations[ $kind ]['check'],
					$value,
					array(
						'email' => $out['email'],
						'user'  => get_current_user_id(),
					)
				);
				if ( is_wp_error( $checked ) ) {
					$error        = $checked->get_error_message();
					$codes[ $id ] = 'invalid';
				} elseif ( is_array( $checked ) ) {
					$value       = mb_substr( sanitize_text_field( (string) ( $checked['value'] ?? $value ) ), 0, self::LINE );
					$url         = esc_url_raw( (string) ( $checked['url'] ?? '' ) );
					$sent[ $id ] = $value;
					$parts = array_intersect_key( $checked, array_flip( array( 'total', 'state', 'products' ) ) );
					if ( ! empty( $parts ) ) {
						$sent[ $id ] = array( 'value' => $value ) + $parts;
					}
				}
			}

			if ( '' !== $error ) {
				$out['errors'][ $id ] = $error;
				$out['codes'][ $id ]  = (string) ( $codes[ $id ] ?? 'invalid' );
				continue;
			}

			if ( 'consent' === $kind && null !== $value ) {
				$words          = Evo_Support_Form_Page::consent_text( $field, false );
				$sent[ $id ]    = array(
					'agreed' => true,
					'words'  => $words,
					'at'     => time(),
				);
				$out['consent'] = array(
					'text' => $words,
					'at'   => time() * 1000,
				);
			}

			$row = array(
				'label'   => '' !== $label ? $label : (string) ( $field['name'] ?? $id ),
				'value'   => null === $value || 'files' === $kind ? '' : Evo_Support_Form_Answers::display( $field, $value ),
				'url'     => $url,
				'kind'    => $kind,
				'private' => ! empty( $field['private'] ),
				'side'    => ! empty( $field['side'] ),
			);
			if ( 'files' === $kind ) {
				$row['names'] = array();
				unset( $sent[ $id ] );
			}
			$out['answers'][ $id ] = $row;
		}

		$out['sent'] = $sent;

		if ( '' === $out['email'] || '' === $out['name'] ) {
			$user  = wp_get_current_user();
			$guest = $user->exists() ? 0 : Evo_Support_Visitors::guest_id();
			$known = $guest < 0 ? Evo_Support_Visitors::account( $guest ) : null;
			if ( '' === $out['email'] ) {
				$out['email'] = $user->exists() ? (string) $user->user_email : (string) ( $known['email'] ?? '' );
			}
			if ( '' === $out['name'] ) {
				$out['name'] = $user->exists() ? (string) $user->display_name : (string) ( $known['name'] ?? '' );
			}
		}

		return $out;
	}

	public static function context( array $post ): array {
		$query = json_decode( (string) ( $post[ self::QUERY ] ?? '' ), true );

		return Evo_Support_Form_Answers::context( is_array( $query ) ? $query : array(), absint( $post[ self::PAGE ] ?? 0 ) );
	}

	private static function uploads( array $form, array $files, array $checked, array $post = array() ): array {
		$out   = array(
			'files'  => array(),
			'picked' => array(),
			'errors' => array(),
		);
		foreach ( $form['fields'] as $field ) {
			$id = (string) $field['id'];
			if ( 'files' !== $field['kind'] || ! isset( $checked['answers'][ $id ] ) ) {
				continue;
			}

			$list = self::file_list( $files[ self::FILES . $id ] ?? null );
			$ids  = isset( $post[ self::FILES . $id ] ) && is_array( $post[ self::FILES . $id ] ) ? $post[ self::FILES . $id ] : array();
			$pick = (string) ( $post[ self::PICK ] ?? '' );
			if ( ! empty( $ids ) ) {
				$picked = preg_match( '/^[a-f0-9]{32}$/', $pick ) ? Evo_Support_Files::picked( $ids, self::picker( (string) $form['key'], $pick ), 0 ) : new WP_Error( 'evo_support_file_gone', '' );
				if ( is_wp_error( $picked ) ) {
					$out['errors'][ $id ] = __( 'A file of this form is no longer there. Remove it and pick it again.', 'evo-support' );
					continue;
				}
				foreach ( $picked as $file_id ) {
					$row             = Evo_Support_Files::find( (int) $file_id );
					$out['picked'][] = array(
						'field' => $id,
						'id'    => (int) $file_id,
						'name'  => (string) ( $row['name'] ?? '' ),
					);
				}
				$ids = $picked;
			}
			$count = count( $list ) + count( $ids );

			$most = max( 1, min( Evo_Support_Forms::MOST_FILES, (int) ( $field['checks']['most'] ?? 5 ) ) );
			if ( $count > $most ) {
				$out['errors'][ $id ] = Evo_Support_Form_Answers::words( array( 'checks' => array( 'most' => $most ) ) + $field, 'files_most' );
				continue;
			}
			if ( 0 === $count && ! empty( $field['required'] ) ) {
				$out['errors'][ $id ] = Evo_Support_Form_Answers::words( $field, 'required' );
				continue;
			}

			foreach ( $list as $file ) {
				if ( UPLOAD_ERR_INI_SIZE === (int) $file['error'] || UPLOAD_ERR_FORM_SIZE === (int) $file['error'] ) {
					/* translators: %s: the file's name */
					$out['errors'][ $id ] = sprintf( __( '%s is too large to send.', 'evo-support' ), Evo_Support_Files::clean_name( (string) $file['name'] ) );
					break;
				}
				$allowed = Evo_Support_Files::allowed( Evo_Support_Files::clean_name( (string) $file['name'] ), (int) $file['size'] );
				if ( is_wp_error( $allowed ) ) {
					$out['errors'][ $id ] = $allowed->get_error_message();
					break;
				}
				$out['files'][] = array(
					'field' => $id,
					'file'  => $file,
				);
			}
		}

		return $out;
	}

	private static function file_list( $field ): array {
		if ( ! is_array( $field ) || ! isset( $field['name'] ) ) {
			return array();
		}

		$out = array();
		foreach ( (array) $field['name'] as $index => $name ) {
			$error = (int) ( ( (array) $field['error'] )[ $index ] ?? UPLOAD_ERR_NO_FILE );
			if ( UPLOAD_ERR_NO_FILE === $error || '' === (string) $name ) {
				continue;
			}
			$out[] = array(
				'name'     => (string) $name,
				'tmp_name' => (string) ( ( (array) $field['tmp_name'] )[ $index ] ?? '' ),
				'size'     => (int) ( ( (array) $field['size'] )[ $index ] ?? 0 ),
				'error'    => $error,
			) + ( true === ( $field['local'] ?? null ) ? array( 'local' => true ) : array() );
		}

		return $out;
	}

	private static function visitor_copy( array $form, array $answers, bool $script ): array {
		$copy  = (array) ( $form['emails']['copy'] ?? array() );
		$send  = ! empty( $copy['on'] );
		$files = 'out' !== (string) ( $copy['files'] ?? 'links' );
		$shown = array_filter(
			$answers,
			static function ( $answer ) use ( $files ) {
				return empty( $answer['private'] ) && ( $files || 'files' !== ( $answer['kind'] ?? '' ) );
			}
		);

		$theirs = Evo_Support_Forms::shown( $form, $script ? Evo_Support_Forms::visitor_language() : null );
		$copy   = (array) ( $theirs['emails']['copy'] ?? $copy );
		foreach ( (array) $theirs['fields'] as $field ) {
			$id = (string) ( $field['id'] ?? '' );
			if ( isset( $shown[ $id ] ) && '' !== (string) ( $field['label'] ?? '' ) ) {
				$shown[ $id ]['label'] = (string) $field['label'];
			}
		}

		return array(
			'name'    => (string) $theirs['name'],
			'fields'  => self::shown_answers( $shown ),
			'subject' => (string) ( $copy['subject'] ?? '' ),
			'text'    => (string) ( $copy['text'] ?? '' ),
			'send'    => $send,
		);
	}

	private static function shown_answers( array $answers ): array {
		$out = array();

		foreach ( $answers as $answer ) {
			$value = 'files' === $answer['kind'] ? implode( ', ', (array) ( $answer['names'] ?? array() ) ) : (string) $answer['value'];
			if ( '' === $value ) {
				continue;
			}
			if ( 'date' === $answer['kind'] ) {
				$value = wp_date( (string) get_option( 'date_format' ), (int) strtotime( $value . ' 12:00:00' ) );
			}
			$row = array(
				'label' => (string) $answer['label'],
				'value' => $value,
				'kind'  => (string) $answer['kind'],
			);
			if ( '' !== (string) $answer['url'] ) {
				$row['url'] = (string) $answer['url'];
			}
			$out[] = $row;
		}

		return $out;
	}

	private static function text_of( array $form, array $answers ): string {
		$first = self::first_paragraph( $form );
		if ( '' !== $first && '' !== (string) ( $answers[ $first ]['value'] ?? '' ) ) {
			return (string) $answers[ $first ]['value'];
		}

		$lines = array();
		foreach ( $answers as $answer ) {
			if ( ! in_array( $answer['kind'], array( 'name', 'email', 'consent', 'hidden' ), true ) && '' !== (string) $answer['value'] ) {
				$lines[] = $answer['label'] . ': ' . $answer['value'];
			}
		}

		return '' !== implode( "\n", $lines ) ? implode( "\n", $lines ) : (string) $form['name'];
	}

	public static function first_paragraph( array $form ): string {
		foreach ( $form['fields'] as $field ) {
			if ( 'paragraph' === $field['kind'] ) {
				return (string) $field['id'];
			}
		}

		return '';
	}

	private static function subject( array $form, array $answers, string $text ): string {
		$becomes = (array) ( $form['becomes'] ?? array() );
		$how     = (string) ( $becomes['subject'] ?? 'choice' );
		if ( 'name' === $how ) {
			return (string) $form['name'];
		}
		if ( 'words' === $how && '' !== trim( (string) ( $becomes['words'] ?? '' ) ) ) {
			$line = (string) preg_replace_callback(
				'/\{([a-z0-9_-]+)\}/',
				static function ( $m ) use ( $answers ) {
					return (string) ( $answers[ $m[1] ]['value'] ?? '' );
				},
				(string) $becomes['words']
			);
			$line = trim( (string) preg_replace( '/\s+/', ' ', $line ) );
			return mb_strlen( $line ) > self::SUBJECT ? rtrim( mb_substr( $line, 0, self::SUBJECT - 1 ) ) . '…' : $line;
		}

		$line = trim( (string) preg_split( '/\n/', trim( $text ) )[0] );
		if ( 'choice' === $how ) {
			foreach ( $answers as $answer ) {
				if ( in_array( $answer['kind'], array( 'one', 'dropdown' ), true ) && '' !== (string) $answer['value'] ) {
					$line = (string) $answer['value'] . ': ' . $line;
					break;
				}
			}
		}

		return mb_strlen( $line ) > self::SUBJECT ? rtrim( mb_substr( $line, 0, self::SUBJECT - 1 ) ) . '…' : $line;
	}

	public static function website_of_page( string $url ): string {
		$parts = '' !== $url ? wp_parse_url( $url ) : null;
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
			return '';
		}
		$website = Evo_Support_Websites::of_origin( strtolower( $parts['scheme'] . '://' . $parts['host'] ) . ( empty( $parts['port'] ) ? '' : ':' . (int) $parts['port'] ) );

		return null === $website || Evo_Support_Websites::THIS_SITE === $website ? '' : $website;
	}

	private static function page( array $post ): array {
		$website = Evo_Support_Websites::here();
		if ( Evo_Support_Websites::THIS_SITE !== $website ) {
			$referer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( (string) $_SERVER['HTTP_REFERER'] ) ) : '';

			return array(
				'url'   => '' !== $referer ? Evo_Support_Websites::page_on( $referer, $website ) : '',
				'title' => '',
			);
		}

		$id   = absint( $post[ self::PAGE ] ?? 0 );
		$page = $id > 0 ? get_post( $id ) : null;

		if ( ! $page || 'publish' !== $page->post_status || '' !== (string) $page->post_password || ! is_post_type_viewable( $page->post_type ) ) {
			return array(
				'url'   => '',
				'title' => '',
			);
		}

		return array(
			'url'   => (string) get_permalink( $page ),
			'title' => html_entity_decode( get_the_title( $page ), ENT_QUOTES ),
		);
	}

	public static function first_name( string $name ): string {
		$parts = preg_split( '/\s+/u', trim( $name ) );

		return (string) ( $parts[0] ?? '' );
	}

	private static function too_long( string $label, int $most ): string {
		/* translators: 1: the field's label, 2: how many characters it takes */
		return sprintf( __( '%1$s is too long. It takes up to %2$d characters.', 'evo-support' ), $label, $most );
	}

	private static function is_date( string $value ): bool {
		return (bool) preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}

	public static function suggest_email( string $email ): string {
		$at = strrpos( $email, '@' );
		if ( false === $at || $at < 1 ) {
			return '';
		}

		$domain = strtolower( substr( $email, $at + 1 ) );

		return isset( self::DOMAINS[ $domain ] ) ? substr( $email, 0, $at + 1 ) . self::DOMAINS[ $domain ] : '';
	}

	private static function captcha_part() {
		return function_exists( 'wordplus_captcha' ) ? wordplus_captcha() : null;
	}

	public static function captcha( array $form, ?bool $odd = null ): ?array {
		$part = self::asks_captcha( $form, $odd ) ? self::captcha_part() : null;

		return $part ? $part->client( self::PLACE, self::FALLBACK ) : null;
	}

	public static function check_captcha( array $form, string $answer, ?bool $odd = null ) {
		if ( ! self::asks_captcha( $form, $odd ) ) {
			return true;
		}

		$part = self::captcha_part();
		if ( ! $part ) {
			return new WP_Error( 'wordplus_captcha_unavailable', __( 'The check that you are a person cannot be done right now. Try again later.', 'evo-support' ), array( 'status' => 503 ) );
		}

		if ( null === $part->in_use( self::FALLBACK ) ) {
			return new WP_Error( 'wordplus_captcha_unavailable', __( 'The check that you are a person cannot be done right now. Try again later.', 'evo-support' ), array( 'status' => 503 ) );
		}

		return $part->check( $answer, self::PLACE, self::FALLBACK );
	}

	public static function work_fallback( $wanted ): bool {
		if ( $wanted ) {
			return true;
		}

		foreach ( Evo_Support_Forms::all() as $form ) {
			if ( 'never' !== (string) ( $form['spam']['captcha'] ?? 'site' ) ) {
				return true;
			}
		}

		return false;
	}

	public static function asks_captcha( array $form, ?bool $odd = null ): bool {
		$spam = (array) ( $form['spam'] ?? array() );
		$mode = (string) ( $spam['captcha'] ?? 'site' );
		if ( 'never' === $mode || ( 'odd' === $mode && true !== $odd ) ) {
			return false;
		}

		return ! ( is_user_logged_in() && 'skip' === (string) ( $spam['signed'] ?? 'skip' ) );
	}

	public static function odd( array $form, array $checked ): array {
		$part = function_exists( 'wordplus_spam' ) ? wordplus_spam() : null;
		if ( ! $part ) {
			return array();
		}

		$spam  = (array) ( $form['spam'] ?? array() );
		$lines = array();
		foreach ( (array) ( $checked['answers'] ?? array() ) as $answer ) {
			if ( 'files' !== ( $answer['kind'] ?? '' ) && 'hidden' !== ( $answer['kind'] ?? '' ) ) {
				$lines[] = (string) ( $answer['value'] ?? '' );
			}
		}
		$text = implode( "\n", $lines );
		$out  = array();

		$most = (int) ( $spam['links'] ?? 2 );
		if ( '' !== trim( $text ) && count( (array) $part->links( esc_html( $text ) ) ) > $most ) {
			$out[] = 'links';
		}

		if ( ! array_key_exists( 'words', $spam ) || ! empty( $spam['words'] ) ) {
			$words = (string) apply_filters( 'evo_support_form_blocked_words', (string) Evo_Support_Settings::get( 'formWords' ), $form );
			if ( '' !== trim( $words ) && '' !== trim( $text ) && $part->words( $part->text( esc_html( $text ) ), $words ) ) {
				$out[] = 'words';
			}
		}

		return $out;
	}

	public static function captcha_state(): array {
		$part     = self::captcha_part();
		$provider = $part ? $part->in_use( self::FALLBACK ) : null;

		return array(
			'name'       => $provider ? (string) $provider->name() : '',
			'site'       => $part && $part->ready(),
			'selfHosted' => $provider ? (bool) $provider->self_hosted() : true,
		);
	}

	public static function captcha_service(): ?array {
		$part = self::captcha_part();
		if ( ! $part || ! self::work_fallback( false ) ) {
			return null;
		}

		$provider = $part->in_use( self::FALLBACK );
		$url      = method_exists( $part, 'privacy_url' ) ? (string) $part->privacy_url( self::FALLBACK ) : '';

		return $provider && '' !== $url ? array(
			'name' => (string) $provider->name(),
			'url'  => $url,
		) : null;
	}

	private static function no_form(): WP_Error {
		return new WP_Error( 'evo_support_no_form', __( 'This form does not exist.', 'evo-support' ), array( 'status' => 404 ) );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Form_Send', 'init' ) );
