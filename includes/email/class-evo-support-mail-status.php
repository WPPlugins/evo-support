<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Mail_Status {

	const CONTEXT = 'mail_queue';

	public static function init(): void {
		add_action( 'evo_support_minute', array( __CLASS__, 'run_queue' ) );
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	public static function run_queue(): void {
		$account = Evo_Support_Mail_Part::account();
		if ( $account && method_exists( $account, 'queue' ) ) {
			$account->queue()->run();
			self::sync_notices();
		}
	}

	public static function sync_notices(): void {
		$held = array();
		foreach ( self::held() as $one ) {
			$id          = 'sending_' . (int) $one['id'];
			$held[ $id ] = true;
			Evo_Support_Notices::set(
				$id,
				array(
					'type'     => 'error',
					/* translators: %s: a support address */
					'title'    => sprintf( __( '%s cannot send answers', 'evo-support' ), $one['address'] ),
					'text'     => self::why( $one ) . ' ' . sprintf(
						/* translators: %d: how many answers wait */
						_n( '%d answer waits and goes out as soon as it works again.', '%d answers wait and go out as soon as it works again.', (int) $one['count'], 'evo-support' ),
						(int) $one['count']
					),
					'since'    => (int) $one['since'],
					'settings' => 'email',
				)
			);
		}
		foreach ( array_keys( Evo_Support_Notices::all() ) as $id ) {
			if ( 0 === strpos( (string) $id, 'sending_' ) && ! isset( $held[ $id ] ) ) {
				Evo_Support_Notices::clear( (string) $id );
			}
		}
	}

	public static function why( array $one ): string {
		$name = $one['service'] ? ( '' !== $one['service']['name'] ? $one['service']['name'] : ucfirst( (string) $one['service']['kind'] ) ) : __( 'Its mailbox', 'evo-support' );

		switch ( (string) $one['kind'] ) {
			case 'auth':
				/* translators: %s: the way out, such as Amazon SES, Kettle Pro account */
				return sprintf( __( '%s refused its key or password. It may have been removed or changed.', 'evo-support' ), $name );
			case 'domain':
				/* translators: %s: the way out */
				return sprintf( __( '%s does not allow sending from this address yet.', 'evo-support' ), $name );
			default:
				/* translators: %s: the way out */
				return sprintf( __( '%s did not answer after several tries.', 'evo-support' ), $name );
		}
	}

	public static function routes( string $ns ): void {
		register_rest_route(
			$ns,
			'/inbox/(?P<id>\d+)/email-by-site',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'by_site' ),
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
				),
			)
		);
	}

	public static function by_site( WP_REST_Request $request ) {
		$conversation = Evo_Support_Conversations::find( (int) $request['id'] );
		$message      = Evo_Support_Messages::find( (int) $request->get_param( 'message' ) );
		$log          = $message ? (int) ( $message['meta']['emailLog'] ?? 0 ) : 0;
		$account      = Evo_Support_Mail_Part::account();

		if ( ! $conversation || ! $message || $message['conversation'] !== $conversation['id'] || 'team' !== $message['author_type'] || $log <= 0 ) {
			return new WP_Error( 'evo_support_no_message', __( 'This message does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}
		if ( ! $account || ! method_exists( $account, 'queue' ) ) {
			return new WP_Error( 'evo_support_not_sent', __( 'The email could not be sent. Try again.', 'evo-support' ), array( 'status' => 502 ) );
		}

		$did = $account->queue()->site( '', array( $log ), 'log' );
		if ( $did['sent'] < 1 ) {
			return new WP_Error( 'evo_support_not_sent', __( 'The mail of this site could not send it either. Try again.', 'evo-support' ), array( 'status' => 502 ) );
		}

		$saved = Evo_Support_Messages::find( (int) $message['id'] );
		Evo_Support_Conversations::announce( (int) $conversation['id'], 'email' );
		self::sync_notices();

		return new WP_REST_Response(
			array(
				'conversation' => Evo_Support_Conversations::present_for_team( Evo_Support_Conversations::find( (int) $conversation['id'] ), get_current_user_id() ),
				'message'      => Evo_Support_Messages::present( (array) $saved, true ),
			)
		);
	}

	public static function changed( $row, $status, $detail = array() ): void {
		$row     = (array) $row;
		$message = (int) ( $row['message'] ?? 0 );
		if ( $message <= 0 || 'out' !== ( $row['direction'] ?? '' ) ) {
			return;
		}
		$now = Evo_Support_Time::ms( Evo_Support_Time::now() );

		switch ( (string) $status ) {
			case 'sent':
				Evo_Support_Mail::update_meta(
					$message,
					array(
						'emailId'    => (string) ( $row['message_id'] ?? '' ),
						'emailTo'    => (string) ( $row['address'] ?? '' ),
						'emailState' => 'sent',
						'emailVia'   => (string) ( $row['via'] ?? '' ),
					),
					array( 'waiting', 'failed', 'bounced', 'bouncedTo', 'bouncedAt' )
				);
				break;
			case 'delivered':
			case 'complained':
				Evo_Support_Mail::update_meta( $message, array( 'emailState' => (string) $status ) );
				break;
			case 'opened':
				Evo_Support_Mail::update_meta( $message, array( 'emailOpened' => $now ) );
				break;
			case 'failed':
				Evo_Support_Mail::update_meta(
					$message,
					array(
						'emailState' => 'failed',
						'bounced'    => '' !== (string) ( $row['error'] ?? '' ) ? (string) $row['error'] : __( 'the way out of this address could not send it', 'evo-support' ),
						'bouncedTo'  => (string) ( $row['address'] ?? '' ),
						'bouncedAt'  => $now,
						'failed'     => true,
					),
					array( 'waiting' )
				);
				break;
			case 'bounced':
				Evo_Support_Mail::update_meta( $message, array( 'emailState' => 'bounced' ) );
				break;
		}
	}

	public static function track_opens( $args = array() ): bool {
		$id    = Evo_Support_Addresses::from_part( (string) ( ( (array) $args )['mailbox'] ?? '' ) );
		$entry = $id > 0 ? Evo_Support_Addresses::get( $id ) : null;

		return $entry && ! empty( $entry['opens'] );
	}

	public static function seal_payload( $json ): string {
		return Evo_Support_Stored::store( (string) $json, Evo_Support_Stored::context( self::CONTEXT ) );
	}

	public static function open_payload( $sealed ): ?string {
		$open = Evo_Support_Stored::read_or_null( (string) $sealed, Evo_Support_Stored::context( self::CONTEXT ) );

		return is_string( $open ) ? $open : null;
	}

	public static function waiting( int $message, array $sent ): void {
		Evo_Support_Mail::update_meta(
			$message,
			array(
				'emailLog' => (int) ( $sent['log'] ?? 0 ),
				'emailId'  => (string) ( $sent['message_id'] ?? '' ),
				'waiting'  => array(
					'kind'  => (string) ( $sent['kind'] ?? '' ),
					'error' => (string) ( $sent['error'] ?? '' ),
					'via'   => (string) ( $sent['via'] ?? '' ),
					'at'    => Evo_Support_Time::ms( Evo_Support_Time::now() ),
				),
			),
			array( 'bounced', 'bouncedTo', 'bouncedAt', 'failed' )
		);
		self::sync_notices();
	}

	public static function held(): array {
		$account = Evo_Support_Mail_Part::account();
		if ( ! $account || ! method_exists( $account, 'queue' ) ) {
			return array();
		}

		$out = array();
		foreach ( $account->queue()->summary() as $box => $waits ) {
			if ( $waits['held'] < 1 ) {
				continue;
			}
			$id    = Evo_Support_Addresses::from_part( (string) $box );
			$entry = $id > 0 ? Evo_Support_Addresses::get( $id ) : null;
			if ( ! $entry ) {
				continue;
			}
			$service = in_array( $entry['send']['via'], array( 'smtp', 'service' ), true ) ? $account->services()->get( $entry['send']['service'] ) : null;
			$out[]   = array(
				'id'      => $id,
				'address' => $entry['address'],
				'count'   => (int) $waits['count'],
				'held'    => (int) $waits['held'],
				'kind'    => (string) $waits['kind'],
				'error'   => (string) $waits['error'],
				'since'   => (int) $waits['since'],
				'at'      => (int) $waits['at'],
				'via'     => $entry['send']['via'],
				'service' => $service ? array(
					'id'   => $service['id'],
					'kind' => $service['kind'],
					'name' => $service['name'],
				) : null,
			);
		}

		return $out;
	}

	const NAMES = array(
		'ses'        => 'Amazon SES',
		'mailgun'    => 'Mailgun',
		'postmark'   => 'Postmark',
		'sendgrid'   => 'SendGrid',
		'sparkpost'  => 'SparkPost',
		'cloudflare' => 'Cloudflare Email Routing',
	);

	public static function privacy(): array {
		$account = Evo_Support_Mail_Part::account();
		if ( ! $account || ! Evo_Support_Addresses::has_halves() ) {
			return array();
		}

		$names = array();
		$opens = false;
		foreach ( Evo_Support_Addresses::all() as $entry ) {
			if ( '' === $entry['address'] ) {
				continue;
			}
			$opens = $opens || ! empty( $entry['opens'] );
			foreach ( array( 'provider' === $entry['via'] ? $entry['receive']['service'] : '', $entry['send']['service'] ) as $id ) {
				$record = '' !== $id ? $account->services()->get( $id ) : null;
				if ( $record && isset( self::NAMES[ $record['kind'] ] ) ) {
					$names[ $record['kind'] ] = self::NAMES[ $record['kind'] ];
				}
			}
		}

		$out = array();
		if ( ! empty( $names ) ) {
			$out[] = sprintf(
				/* translators: %s: the mail services, such as Amazon SES and Postmark */
				__( 'Some of our emails are sent and received through %s, on our own account there: it carries your email address, the subject and the words of the email, delivers them, and tells this site whether an email arrived or came back. Its own privacy policy applies.', 'evo-support' ),
				implode( ', ', array_values( $names ) )
			);
		}
		if ( $opens ) {
			$out[] = __( 'Our answers by email carry a tiny picture that your mail app loads from this site when it shows the email, so our team sees when an answer was opened. It tells this site nothing else about you. Some mail apps load it by themselves or never load it, and you may turn pictures off in your mail app.', 'evo-support' );
		}

		return $out;
	}

	public static function uninstall(): void {
		global $wpdb;

		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', Evo_Support_Schema::table( Evo_Support_Mail_Log::TABLE ) . '_queue' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		delete_option( Evo_Support_Mail_Log::OPTION . '_queue' );
		delete_option( self::SERVICES );
		wp_clear_scheduled_hook( 'wordplus_mail_queue', array( Evo_Support_Mail_Part::PLUGIN ) );
	}

	const SERVICES = 'wordplus_mail_better_support_services';
}

add_action( 'evo_support_boot', array( 'Evo_Support_Mail_Status', 'init' ) );
