<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Mail {

	const TEAM_DELAY = 60;

	const HOOK_TEAM = 'evo_support_team_email';

	const LINK_ARG = 'evo-support';

	const RATING_ARG = 'evo-support-rating';

	public static function init(): void {
		add_action( 'evo_support_message', array( __CLASS__, 'on_message' ), 20, 2 );
		add_action( 'evo_support_conversation_started', array( __CLASS__, 'on_started' ), 10, 2 );
		add_action( 'evo_support_conversation_closed', array( __CLASS__, 'on_closed' ), 20, 2 );
		add_action( 'evo_support_conversation_moved', array( __CLASS__, 'on_moved' ) );
		add_action( self::HOOK_TEAM, array( __CLASS__, 'team_new_chat' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
		register_deactivation_hook( EVO_SUPPORT_FILE, array( __CLASS__, 'unschedule' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'unschedule' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'parse_request', array( __CLASS__, 'old_link' ), 0 );
	}

	public static function unschedule(): void {
		wp_unschedule_hook( self::HOOK_TEAM );
	}

	public static function site_name(): string {
		$own = Evo_Support_Websites::own_site_name();

		return '' !== $own ? $own : self::site_title();
	}

	public static function site_title(): string {
		return html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
	}

	public static function sender( string $name, string $site ): string {
		$name = trim( html_entity_decode( $name, ENT_QUOTES, 'UTF-8' ) );
		$site = trim( html_entity_decode( $site, ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $site ) {
			return $name;
		}
		if ( '' === $name ) {
			return $site;
		}
		if ( 1 === preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( $site, '/' ) . '(?![\p{L}\p{N}])/iu', $name ) ) {
			return $name;
		}

		/* translators: 1: the team member, 2: the site's name. Who an email to a visitor comes from, "Ann at Kettle & Bean" */
		return sprintf( _x( '%1$s at %2$s', 'The sender of an email to a visitor', 'evo-support' ), $name, $site );
	}

	public static function host(): string {
		return (string) wp_parse_url( home_url(), PHP_URL_HOST );
	}

	public static function key( array $conversation ): string {
		return (int) $conversation['id'] . self::reply_key( $conversation );
	}

	private static function reply_key( array $conversation ): string {
		$secret = (string) $conversation['secret'];

		return 32 === strlen( $secret ) ? substr( hash_hmac( 'sha256', 'evo-support-reply|' . (int) $conversation['id'], $secret ), 0, 32 ) : '';
	}

	public static function conversation_for_key( string $key ): ?array {
		if ( ! preg_match( '/^(\d+)([0-9a-f]{32})$/i', $key, $m ) ) {
			return null;
		}

		$row = Evo_Support_Conversations::find( (int) $m[1] );
		if ( ! $row ) {
			return null;
		}

		$expected = self::reply_key( $row );

		return '' !== $expected && hash_equals( $expected, strtolower( $m[2] ) ) ? $row : null;
	}

	public static function conversation_in( array $addresses ): ?array {
		foreach ( $addresses as $address ) {
			if ( preg_match( '/\+([0-9]+[0-9a-f]{32})@/i', (string) $address, $m ) ) {
				$row = self::conversation_for_key( $m[1] );
				if ( $row ) {
					return $row;
				}
			}
		}

		return null;
	}

	public static function reply_to( array $conversation ): string {
		if ( Evo_Support_Addresses::several() ) {
			return Evo_Support_Addresses::reply_to( $conversation );
		}

		$address = (string) Evo_Support_Settings::get( 'replyAddress' );
		$at      = strrpos( $address, '@' );

		if ( '' === $address || false === $at ) {
			return '';
		}

		return substr( $address, 0, $at ) . '+' . self::key( $conversation ) . substr( $address, $at );
	}

	public static function continue_url( array $conversation, string $rating = '' ): string {
		$page = (string) $conversation['page_url'];
		$url  = '' !== $page && wp_parse_url( $page, PHP_URL_HOST ) === self::host() ? $page : home_url( '/' );

		if ( self::elsewhere( $conversation ) ) {
			$website = Evo_Support_Websites::get( Evo_Support_Conversations::website_of( $conversation ) );
			$origin  = self::origin_of( $page );
			$own     = array_filter( array_map( array( 'WordPlus_SDK_Cors', 'normalize' ), Evo_Support_Websites::origins( $website ) ) );
			$url     = '' !== $origin && WordPlus_SDK_Cors::matches( $origin, $own ) ? $page : Evo_Support_Websites::origin( (string) preg_replace( '/^\*\./', '', (string) ( $website['addresses'][0] ?? '' ) ) ) . '/';
		}
		$url      = remove_query_arg( array( self::LINK_ARG, self::RATING_ARG ), (string) strtok( $url, '#' ) );
		$fragment = self::LINK_ARG . '=' . (int) $conversation['id'] . '.' . $conversation['secret'];
		if ( in_array( $rating, array( 'good', 'bad' ), true ) ) {
			$fragment .= '&' . self::RATING_ARG . '=' . $rating;
		}

		return add_query_arg( self::LINK_ARG, (int) $conversation['id'], $url ) . '#' . $fragment;
	}

	public static function query_vars( $vars ): array {
		$vars   = (array) $vars;
		$vars[] = self::LINK_ARG;

		return $vars;
	}

	public static function old_link( $wp ): void {
		if ( ! $wp instanceof WP || ! isset( $wp->query_vars[ self::LINK_ARG ] ) ) {
			return;
		}

		$value = (string) $wp->query_vars[ self::LINK_ARG ];
		unset( $wp->query_vars[ self::LINK_ARG ] );
		if ( ! preg_match( '/^(\d+)\.([A-Za-z0-9]{32})$/D', $value, $link ) ) {
			return;
		}

		$to = add_query_arg( self::LINK_ARG, (int) $link[1], remove_query_arg( self::LINK_ARG ) ) . '#' . self::LINK_ARG . '=' . (int) $link[1] . '.' . $link[2];
		nocache_headers();
		if ( wp_safe_redirect( $to, 302, 'Evo Support' ) ) {
			exit;
		}
	}

	private static function origin_of( string $url ): string {
		$parts = wp_parse_url( $url );

		return is_array( $parts ) && ! empty( $parts['host'] ) && ! empty( $parts['scheme'] ) ? strtolower( $parts['scheme'] . '://' . $parts['host'] ) . ( empty( $parts['port'] ) ? '' : ':' . (int) $parts['port'] ) : '';
	}

	public static function inbox_url( int $id ): string {
		return admin_url( 'admin.php?page=' . Evo_Support_Admin::MENU ) . '#chat=' . $id;
	}

	public static function settings_url( string $hash ): string {
		return admin_url( 'admin.php?page=evo-support-settings' ) . ( '' !== $hash ? '#' . $hash : '' );
	}

	public static function new_id( int $conversation = 0 ): string {
		return Evo_Support_Mail_Part::account() ? WordPlus_SDK_Mail_Account::new_id( $conversation ) : '<' . strtolower( wp_generate_password( 10, false, false ) ) . '@localhost>';
	}

	public static function send( array $args ): array {
		$account = Evo_Support_Mail_Part::account();
		if ( ! $account ) {
			return array(
				'sent'       => false,
				'message_id' => '',
				'error'      => 'The mail part of the WordPlus SDK is missing.',
				'queued'     => false,
				'log'        => 0,
			);
		}

		if ( is_array( $args['conversation'] ?? null ) ) {
			if ( Evo_Support_Addresses::has_halves() ) {
				$args['mailbox'] = Evo_Support_Addresses::part_id( (int) Evo_Support_Addresses::of_conversation( $args['conversation'] )['id'] );
			}
			unset( $args['conversation'] );
		}

		return $account->send( $args ) + array(
			'queued' => false,
			'log'    => 0,
		);
	}

	public static function logged( array $sent, string $kind, int $conversation, int $message, string $address ): void {
		if ( $sent['sent'] && empty( $sent['log'] ) ) {
			Evo_Support_Mail_Log::add( 'out', $kind, (string) $sent['message_id'], $conversation, $message, $address );
		}
	}

	public static function log_as( string $kind, int $conversation, int $message, string $address ): array {
		return array(
			'kind'         => $kind,
			'conversation' => $conversation,
			'message'      => $message,
			'to'           => $address,
		);
	}

	public static function on_message( $message, $conversation ): void {
		if ( ! is_array( $message ) || 'team' !== $message['author_type'] || 'text' !== $message['kind'] || 'email' !== ( $message['meta']['via'] ?? '' ) ) {
			return;
		}

		self::to_visitor( $message );
	}

	public static function to_visitor( array $message, bool $copies = true ): bool {
		$conversation = Evo_Support_Conversations::find( (int) $message['conversation'] );
		$visitor      = $conversation ? Evo_Support_Visitors::find( (int) $conversation['visitor'] ) : null;

		if ( ! $conversation || ! $visitor || '' === $visitor['email'] || ! Evo_Support_Settings::get( 'emailVisitors' ) ) {
			return false;
		}

		$address = (string) $visitor['email'];

		if ( 'bounced' === $visitor['email_state'] ) {
			self::update_meta(
				(int) $message['id'],
				array(
					'bounced'   => __( 'the address came back before, so this reply was not sent', 'evo-support' ),
					'bouncedTo' => $address,
					'bouncedAt' => Evo_Support_Time::ms( Evo_Support_Time::now() ),
				)
			);
			return false;
		}

		$sent = self::with_locale(
			self::visitor_locale( $visitor ),
			static function () use ( $message, $conversation, $visitor, $copies ) {
				return self::visitor_email( $message, $conversation, $visitor, $copies );
			}
		);

		if ( $sent['sent'] ) {
			self::logged( $sent, 'visitor', (int) $conversation['id'], (int) $message['id'], $address );
			self::update_meta(
				(int) $message['id'],
				array(
					'emailId'    => $sent['message_id'],
					'emailTo'    => $address,
					'emailLog'   => (int) $sent['log'],
					'emailState' => 'sent',
					'emailVia'   => (string) ( $sent['via'] ?? '' ),
				),
				array( 'bounced', 'bouncedTo', 'bouncedAt', 'failed', 'waiting' )
			);
			return true;
		}

		if ( ! empty( $sent['queued'] ) ) {
			Evo_Support_Mail_Status::waiting( (int) $message['id'], $sent );
			return false;
		}

		self::update_meta(
			(int) $message['id'],
			array(
				'bounced'   => __( 'the mail of this site could not send it', 'evo-support' ),
				'bouncedTo' => $address,
				'bouncedAt' => Evo_Support_Time::ms( Evo_Support_Time::now() ),
				'failed'    => true,
			)
		);

		return false;
	}

	private static function visitor_email( array $message, array $conversation, array $visitor, bool $copies = true ): array {
		$args = self::visitor_letter( $message, $conversation, $visitor );
		if ( ! $copies ) {
			unset( $args['cc'], $args['bcc'] );
		}

		return self::send( $args );
	}

	public static function send_to_me_on(): bool {
		$on = ( defined( 'EVO_SUPPORT_SEND_TO_ME' ) && EVO_SUPPORT_SEND_TO_ME ) || ( defined( 'EVO_SUPPORT_DEV' ) && EVO_SUPPORT_DEV );

		return (bool) apply_filters( 'evo_support_send_to_me', $on );
	}

	public static function send_to_me( int $user, int $conversation, string $text, array $files = array() ) {
		$row     = Evo_Support_Conversations::find( $conversation );
		$visitor = $row ? Evo_Support_Visitors::find( (int) $row['visitor'] ) : null;
		$member  = get_userdata( $user );

		if ( ! $row || ! $visitor ) {
			return new WP_Error( 'evo_support_no_conversation', __( 'This chat does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}
		if ( ! $member || ! is_email( $member->user_email ) ) {
			return new WP_Error( 'evo_support_no_email', __( 'Your account has no email address.', 'evo-support' ), array( 'status' => 409 ) );
		}
		if ( '' === trim( $text ) && empty( $files ) ) {
			return new WP_Error( 'evo_support_empty', __( 'Write the reply first.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$meta = empty( $files ) ? array() : array( 'files' => $files );
		$as   = Evo_Support_Identities::in_conversation( $user, $row );
		if ( $as > 0 ) {
			$meta['as'] = Evo_Support_Identities::kept( $as );
		}

		$message = array(
			'id'           => PHP_INT_MAX,
			'conversation' => $conversation,
			'author_type'  => 'team',
			'author'       => $user,
			'kind'         => 'text',
			'text'         => $text,
			'meta'         => $meta,
		);

		$to   = (string) $member->user_email;
		$sent = self::with_locale(
			self::visitor_locale( $visitor ),
			static function () use ( $message, $row, $visitor, $to ) {
				$args = self::visitor_letter( $message, $row, $visitor );
				unset( $args['cc'], $args['bcc'], $args['log'], $args['in_reply_to'], $args['references'], $args['sender'] );

				return self::send(
					array(
						'to'          => $to,
						'reply_to'    => $to,
						'message_id'  => self::new_id(),
						'track_opens' => false,
					) + $args
				);
			}
		);

		if ( empty( $sent['sent'] ) ) {
			return new WP_Error( 'evo_support_not_sent', __( 'The mail of this site could not send it.', 'evo-support' ), array( 'status' => 502 ) );
		}

		return array( 'to' => $to );
	}

	private static function visitor_letter( array $message, array $conversation, array $visitor ): array {
		$site    = self::site_of( $conversation );
		$member  = self::author_name( $message );
		$reply   = self::reply_to( $conversation );
		$subject = Evo_Support_Letter::subject( $conversation );

		$blocks = Evo_Support_Tickets::is_ticket( $conversation ) ? array() : array(
			array(
				'type' => 'text',
				'text' => self::greeting( $visitor ),
			),
		);
		$blocks   = array_merge( $blocks, Evo_Support_Letter::words( $message ) );
		$blocks[] = Evo_Support_Letter::signature( $conversation, $member );
		$blocks[] = Evo_Support_Letter::line( $conversation, $member );
		$quote    = Evo_Support_Letter::quote( self::question( $conversation, (int) $message['id'] ), $visitor, $conversation );
		if ( $quote ) {
			$blocks[] = $quote;
		}
		$blocks[] = Evo_Support_Letter::footer( $conversation );

		$layout = Evo_Support_Email::render( $blocks, $subject, true );
		$parent = Evo_Support_Mail_Log::parent( (int) $conversation['id'] );

		return array(
			'to'           => $visitor['email'],
			'subject'      => $subject,
			'html'         => $layout['html'],
			'text'         => $layout['text'],
			'message_id'   => self::new_id( (int) $conversation['id'] ),
			'from_name'    => self::sender( $member, $site ),
			'from'         => Evo_Support_Mail_Test::from_address( $conversation ),
			'reply_to'     => $reply,
			'in_reply_to'  => $parent,
			'references'   => $parent,
			'sender'       => self::envelope( $reply ),
			'conversation' => $conversation,
			'log'          => self::log_as( 'visitor', (int) $conversation['id'], (int) $message['id'], (string) $visitor['email'] ),
			'track_opens'  => true,
		) + self::copies( $message, $conversation );
	}

	public static function copies( array $message, array $conversation ): array {
		$meta = (array) ( $message['meta'] ?? array() );
		$list = static fn ( $value ): array => array_values( array_filter( array_map( 'strval', (array) $value ), 'is_email' ) );
		$cc   = is_array( $meta['cc'] ?? null ) ? $list( $meta['cc'] ) : Evo_Support_Store_Mail::cc_kept( $conversation );
		$bcc  = is_array( $meta['bcc'] ?? null ) && self::takes_bcc() ? $list( $meta['bcc'] ) : array();

		return array_filter(
			array(
				'cc'  => $cc,
				'bcc' => $bcc,
			)
		);
	}

	public static function takes_bcc(): bool {
		return null !== Evo_Support_Mail_Part::account() && class_exists( 'WordPlus_SDK_Mail_Message', false ) && defined( 'WordPlus_SDK_Mail_Message::BCC' );
	}

	public static function envelope( string $reply ): string {
		return (string) apply_filters( 'evo_support_mail_sender', $reply );
	}

	public static function site_of( array $conversation ): string {
		return Evo_Support_Websites::name_of( Evo_Support_Conversations::website_of( $conversation ) );
	}

	public static function color_of( array $conversation ): string {
		$website = self::named_elsewhere( $conversation ) ? Evo_Support_Websites::known( Evo_Support_Conversations::website_of( $conversation ) ) : null;

		return $website ? Evo_Support_Websites::color( $website ) : (string) Evo_Support_Settings::get( 'color' );
	}

	public static function elsewhere( array $conversation ): bool {
		$website = Evo_Support_Conversations::website_of( $conversation );

		return Evo_Support_Websites::THIS_SITE !== $website && null !== Evo_Support_Websites::get( $website );
	}

	private static function named_elsewhere( array $conversation ): bool {
		$website = Evo_Support_Conversations::website_of( $conversation );

		return Evo_Support_Websites::THIS_SITE !== $website && null !== Evo_Support_Websites::known( $website );
	}

	public static function visitor_footer( string $site, ?array $conversation = null ): array {
		if ( $conversation && self::named_elsewhere( $conversation ) && Evo_Support_Addresses::of_conversation( $conversation )['website'] === Evo_Support_Conversations::website_of( $conversation ) ) {
			return array(
				'type' => 'footer',
				/* translators: 1: the website's name, 2: its address without https:// */
				'text' => sprintf( _x( '%1$s · %2$s. You get this email because you left your address in the chat.', 'The footer of an email to a visitor', 'evo-support' ), $site, Evo_Support_Websites::host_of( Evo_Support_Conversations::website_of( $conversation ) ) ),
			);
		}

		if ( $conversation && self::named_elsewhere( $conversation ) ) {
			return array(
				'type' => 'footer',
				'text' => sprintf(
					/* translators: 1: the website's name, 2: its address, 3: this site's name, 4: this site's address */
					_x( '%1$s · %2$s. Its chat is answered by the team of %3$s, so this email comes from %4$s. You get it because you left your address in the chat.', 'The footer of an email to a visitor of another website', 'evo-support' ),
					$site,
					Evo_Support_Websites::host_of( Evo_Support_Conversations::website_of( $conversation ) ),
					self::site_name(),
					self::host()
				),
			);
		}

		return array(
			'type' => 'footer',
			/* translators: 1: the site's name, 2: its address without https:// */
			'text' => sprintf( _x( '%1$s · %2$s. You get this email because you left your address in the chat.', 'The footer of an email to a visitor', 'evo-support' ), $site, self::host() ),
		);
	}

	public static function greeting( array $visitor ): string {
		$first = '' !== $visitor['name'] ? (string) preg_split( '/\s+/', trim( (string) $visitor['name'] ) )[0] : '';

		/* translators: %s: the visitor's first name */
		return '' !== $first ? sprintf( _x( 'Hi %s,', 'The greeting of an email to a visitor', 'evo-support' ), $first ) : _x( 'Hi,', 'The greeting of an email to a visitor who gave no name', 'evo-support' );
	}

	private static function question( array $conversation, int $before ): ?array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'messages' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE conversation = %d AND id < %d AND author_type = 'visitor' AND kind IN ('text','email','form') AND ( text <> '' OR kind = 'form' ) ORDER BY id DESC LIMIT 1", $table, $conversation['id'], $before ) );

		return $id > 0 ? Evo_Support_Messages::find( $id ) : null;
	}

	public static function on_closed( $id, $by ): void {
		if ( ! Evo_Support_Settings::get( 'emailSolved' ) ) {
			return;
		}

		$conversation = Evo_Support_Conversations::find( (int) $id );
		$visitor      = $conversation ? Evo_Support_Visitors::find( (int) $conversation['visitor'] ) : null;

		if ( ! $conversation || ! $visitor || ! Evo_Support_Settings::get( 'emailVisitors' ) ) {
			return;
		}

		$ticket = Evo_Support_Tickets::is_ticket( $conversation );
		if ( ! $ticket && ! Evo_Support_Settings::get( 'rating' ) ) {
			return;
		}
		if ( ( ! $ticket && 'email' !== $conversation['channel'] ) || '' === $visitor['email'] || 'bounced' === $visitor['email_state'] || '' !== $conversation['rating'] || Evo_Support_Visitors::is_online( $visitor ) ) {
			return;
		}

		$line = $ticket ? Evo_Support_Messages::last_event( (int) $id, 'solved' ) : null;
		if ( $line && ( ! empty( $line['meta']['visitor'] ) || ! empty( $line['meta']['silent'] ) ) ) {
			return;
		}

		$member = (int) $by > 0 && Evo_Support_Team::is_member( (int) $by ) ? (int) $by : (int) $conversation['assigned'];
		if ( $member <= 0 ) {
			return;
		}

		$sent = self::with_locale(
			self::visitor_locale( $visitor ),
			static function () use ( $conversation, $visitor, $member ) {
				return self::closing_email( $conversation, $visitor, $member );
			}
		);

		self::logged( $sent, 'closing', (int) $conversation['id'], 0, (string) $visitor['email'] );
	}

	private static function closing_email( array $conversation, array $visitor, int $member ): array {
		$site   = self::site_of( $conversation );
		$name   = self::member_name( $member, $conversation );
		$reply  = self::reply_to( $conversation );
		$ticket = Evo_Support_Tickets::is_ticket( $conversation );
		$number = (int) ( $conversation['number'] ?? 0 );
		$parent = Evo_Support_Mail_Log::parent( (int) $conversation['id'] );
		$solved = $ticket ? Evo_Support_Messages::last_event( (int) $conversation['id'], 'solved' ) : null;
		$waited = $solved && ! empty( $solved['meta']['waited'] );
		$rating = (bool) Evo_Support_Settings::get( 'rating' ) && ! $waited;

		if ( $ticket ) {
			/* translators: %d: the request's number */
			$line  = $waited ? sprintf( __( 'We did not hear from you, so we marked request %d solved.', 'evo-support' ), $number )
				/* translators: %d: the request's number */
				: sprintf( __( 'I marked request %d solved.', 'evo-support' ), $number );
			$line .= ' ' . ( '' !== $reply ? __( 'If there is anything more, reply to this email and it opens again.', 'evo-support' ) : __( 'If there is anything more, write to us on the site and it opens again.', 'evo-support' ) );
		} else {
			$line = '' !== $reply
				? __( 'I closed our chat. If there is anything more, reply to this email or continue the chat, and it opens again.', 'evo-support' )
				: __( 'I closed our chat. If there is anything more, continue the chat, and it opens again.', 'evo-support' );
		}

		$blocks = array(
			array(
				'type' => 'text',
				'text' => self::greeting( $visitor ),
			),
			array(
				'type' => 'text',
				'text' => $line,
			),
		);
		if ( $rating ) {
			$blocks[] = array(
				'type'  => 'choices',
				/* translators: %s: the team member who helped */
				'label' => sprintf( _x( 'How was the help from %s?', 'The rating in the last email to a visitor', 'evo-support' ), $name ),
				'items' => array(
					array(
						'label' => _x( 'Good', 'A rating of the help', 'evo-support' ),
						'url'   => self::continue_url( $conversation, 'good' ),
					),
					array(
						'label' => _x( 'Not good', 'A rating of the help', 'evo-support' ),
						'url'   => self::continue_url( $conversation, 'bad' ),
					),
				),
				'color' => self::color_of( $conversation ),
			);
		}
		$blocks[] = Evo_Support_Letter::signature( $conversation, $waited ? '' : $name );
		$blocks[] = Evo_Support_Letter::line( $conversation, $waited ? '' : $name );
		$blocks[] = Evo_Support_Letter::footer( $conversation );

		$subject = Evo_Support_Letter::subject( $conversation );
		$layout  = Evo_Support_Email::render( $blocks, $subject, true );

		return self::send(
			array(
				'to'          => $visitor['email'],
				'subject'     => $subject,
				'html'        => $layout['html'],
				'text'        => $layout['text'],
				'message_id'  => self::new_id( (int) $conversation['id'] ),
				'from_name'   => $waited ? $site : self::sender( $name, $site ),
				'from'        => Evo_Support_Mail_Test::from_address( $conversation ),
				'reply_to'    => $reply,
				'in_reply_to' => $parent,
				'references'  => $parent,
				'sender'      => self::envelope( $reply ),
				'conversation' => $conversation,
				'log'          => self::log_as( 'closing', (int) $conversation['id'], 0, (string) $visitor['email'] ),
			)
		);
	}

	public static function on_started( $id, $visitor ): void {
		$row = Evo_Support_Conversations::find( (int) $id );
		if ( ! $row || ! Evo_Support_Settings::get( 'emailTeamOn' ) || count( Evo_Support_Departments::online( (int) $row['department'] ) ) > 0 || Evo_Support_Tickets::is_ticket( $row ) ) {
			return;
		}

		wp_schedule_single_event( time() + self::TEAM_DELAY, self::HOOK_TEAM, array( (int) $id ) );
	}

	public static function on_moved( $id ): void {
		self::on_started( (int) $id, 0 );
	}

	public static function team_new_chat( $id ): bool {
		$conversation = Evo_Support_Conversations::find( (int) $id );
		$department   = $conversation ? (int) $conversation['department'] : 0;
		$to           = self::team_recipients( $department );

		if ( ! $conversation || 'open' !== $conversation['status'] || empty( $to ) || count( Evo_Support_Departments::online( $department ) ) > 0 || Evo_Support_Websites_Rest::is_test( $conversation ) ) {
			return false;
		}

		$messages = self::first_messages( (int) $id );
		foreach ( $messages as $message ) {
			if ( 'team' === $message['author_type'] ) {
				return false;
			}
		}

		$visitor = Evo_Support_Visitors::find( (int) $conversation['visitor'] );
		$first   = '';
		foreach ( $messages as $message ) {
			if ( 'visitor' === $message['author_type'] && '' !== $message['text'] ) {
				$first = (string) $message['text'];
				break;
			}
		}

		$site      = self::site_name();
		$elsewhere = self::named_elsewhere( $conversation );
		$website   = self::site_of( $conversation );
		$subject   = $elsewhere ? sprintf(
			/* translators: 1: the website it came on, 2: the first words of the visitor's first message */
			_x( 'New chat on %1$s while nobody was online: %2$s', 'The subject of the email to the team', 'evo-support' ),
			$website,
			self::short( $first )
		) : sprintf(
			/* translators: %s: the first words of the visitor's first message */
			_x( 'New chat while nobody was online: %s', 'The subject of the email to the team', 'evo-support' ),
			self::short( $first )
		);

		$blocks = array(
			array(
				'type'    => 'brand',
				'site'    => $site,
				'product' => true,
			),
			array(
				'type' => 'heading',
				/* translators: %s: the website it came on */
				'text' => $elsewhere ? sprintf( __( 'A new chat came on %s while nobody was online', 'evo-support' ), $website ) : __( 'A new chat came while nobody was online', 'evo-support' ),
			),
			array(
				'type'  => 'badges',
				'items' => self::team_badges( $conversation ),
			),
		);
		$blocks = array_merge( $blocks, self::message_quotes( $messages, $conversation, $visitor ) );

		$who = self::quoted_as( $visitor );
		if ( $visitor && '' !== $visitor['email'] ) {
			$blocks[] = array(
				'type' => 'text',
				/* translators: %s: the visitor's name */
				'text' => sprintf( __( '%s left their email, so your answer reaches them by email too.', 'evo-support' ), $who ),
			);
		} else {
			$blocks[] = array(
				'type' => 'text',
				/* translators: %s: the visitor's name */
				'text' => sprintf( __( '%s left no email yet, so they see your answer when they come back to the site.', 'evo-support' ), $who ),
			);
		}

		$blocks[] = array(
			'type'  => 'button',
			'label' => __( 'Answer in the inbox', 'evo-support' ),
			'url'   => self::inbox_url( (int) $id ),
			'color' => Evo_Support_Email::ADMIN_ACCENT,
		);
		$blocks[] = self::team_footer( $site );

		$layout = Evo_Support_Email::render( $blocks, $subject );
		$sent   = self::send(
			array(
				'to'         => $to,
				'subject'    => $subject,
				'html'       => $layout['html'],
				'text'       => $layout['text'],
				'message_id' => self::new_id( (int) $id ),
				'from_name'  => $site,
				'automatic'  => true,
			)
		);

		if ( $sent['sent'] ) {
			Evo_Support_Mail_Log::add( 'out', 'team', $sent['message_id'], (int) $id, 0, implode( ',', $to ) );
		}

		return $sent['sent'];
	}

	public static function tool_request( array $call ): bool {
		$chat = (int) $call['conversation_id'];
		$row  = Evo_Support_Conversations::find( $chat );
		if ( ! $row ) {
			return false;
		}

		$to = array();
		foreach ( Evo_Support_Tool_Calls::approvers( $row, (string) ( $call['meta']['who'] ?? 'department' ) ) as $member ) {
			$user = get_userdata( (int) $member );
			if ( $user && is_email( $user->user_email ) && ! Evo_Support_Team::is_online( (int) $member ) ) {
				$to[] = (string) $user->user_email;
			}
		}

		if ( empty( $to ) ) {
			return false;
		}

		$site    = self::site_name();
		$visitor = Evo_Support_Visitors::find( (int) $row['visitor'] );
		$who     = $visitor ? Evo_Support_Visitors::name( $visitor ) : '';
		$line    = (string) ( $call['meta']['line'] ?? '' );
		$subject = sprintf(
			/* translators: 1: what the assistant asks, such as Booking a seat, 2: the visitor's name */
			_x( 'To approve: %1$s for %2$s', 'The subject of the email to the team', 'evo-support' ),
			$line,
			$who
		);

		$blocks = array(
			array(
				'type'    => 'brand',
				'site'    => $site,
				'product' => true,
			),
			array(
				'type' => 'heading',
				'text' => __( 'The assistant asks the team to approve something', 'evo-support' ),
			),
			array(
				'type'  => 'quote',
				'label' => (string) $call['tool'],
				'text'  => (string) ( $call['meta']['description'] ?? '' ),
			),
			array(
				'type' => 'text',
				/* translators: 1: the visitor's name, 2: a date and time */
				'text' => sprintf( __( 'Nothing runs until a person approves it. %1$s waits in the chat, and the request is declined by itself on %2$s.', 'evo-support' ), $who, Evo_Support_Time::stamp( (int) ( $call['meta']['until'] ?? time() ) ) ),
			),
			array(
				'type'  => 'button',
				'label' => __( 'Open it in the inbox', 'evo-support' ),
				'url'   => self::inbox_url( $chat ),
				'color' => Evo_Support_Email::ADMIN_ACCENT,
			),
			self::team_footer( $site ),
		);

		$layout = Evo_Support_Email::render( $blocks, $subject );
		$sent   = self::send(
			array(
				'to'         => $to,
				'subject'    => $subject,
				'html'       => $layout['html'],
				'text'       => $layout['text'],
				'message_id' => self::new_id( $chat ),
				'from_name'  => $site,
				'automatic'  => true,
			)
		);

		if ( $sent['sent'] ) {
			Evo_Support_Mail_Log::add( 'out', 'team', $sent['message_id'], $chat, 0, implode( ',', $to ) );
		}

		return $sent['sent'];
	}

	public static function tool_outcome( array $call, string $text ): bool {
		if ( ! Evo_Support_Settings::get( 'emailOutcome' ) || ! Evo_Support_Settings::get( 'emailVisitors' ) ) {
			return false;
		}

		$conversation = Evo_Support_Conversations::find( (int) $call['conversation_id'] );
		$visitor      = $conversation ? Evo_Support_Visitors::find( (int) $conversation['visitor'] ) : null;

		if ( ! $conversation || ! $visitor || 'email' !== Evo_Support_Chat::via( $visitor ) || 'bounced' === $visitor['email_state'] ) {
			return false;
		}

		$sent = self::with_locale(
			self::visitor_locale( $visitor ),
			static function () use ( $call, $text, $conversation, $visitor ) {
				$site    = self::site_of( $conversation );
				$outcome = '' !== $text ? $text : self::outcome_words( $call );
				$subject = Evo_Support_Letter::subject( $conversation );
				$reply   = self::reply_to( $conversation );
				$parent  = Evo_Support_Mail_Log::parent( (int) $conversation['id'] );
				$blocks  = array(
					array(
						'type' => 'text',
						'text' => self::greeting( $visitor ),
					),
					array(
						'type' => 'text',
						'text' => $outcome,
					),
					Evo_Support_Letter::signature( $conversation ),
					Evo_Support_Letter::line( $conversation ),
				);
				$quote   = Evo_Support_Letter::quote( self::question( $conversation, PHP_INT_MAX ), $visitor, $conversation );
				if ( $quote ) {
					$blocks[] = $quote;
				}
				$blocks[] = Evo_Support_Letter::footer( $conversation );
				$layout   = Evo_Support_Email::render( $blocks, $subject, true );

				return self::send(
					array(
						'to'          => $visitor['email'],
						'subject'     => $subject,
						'html'        => $layout['html'],
						'text'        => $layout['text'],
						'message_id'  => self::new_id( (int) $conversation['id'] ),
						'from_name'   => $site,
						'from'        => Evo_Support_Mail_Test::from_address( $conversation ),
						'reply_to'    => $reply,
						'in_reply_to' => $parent,
						'references'  => $parent,
						'sender'      => self::envelope( $reply ),
						'conversation' => $conversation,
						'log'          => self::log_as( 'visitor', (int) $conversation['id'], 0, (string) $visitor['email'] ),
					)
				);
			}
		);

		self::logged( $sent, 'visitor', (int) $conversation['id'], 0, (string) $visitor['email'] );

		return $sent['sent'];
	}

	private static function outcome_words( array $call ): string {
		switch ( (string) $call['status'] ) {
			case 'approved':
				return __( 'The team approved your request, and it is done.', 'evo-support' );
			case 'declined':
				return __( 'The team looked at your request and could not do it. Nothing was done.', 'evo-support' );
			case 'expired':
				return __( 'Nobody of the team answered your request in time, so nothing was done. Write to us if you still need it.', 'evo-support' );
			case 'cancelled':
				return __( 'You cancelled your request. Nothing was done.', 'evo-support' );
		}

		return __( 'Your request could not be done, and the team knows why.', 'evo-support' );
	}

	public static function answered( array $conversation, array $message ): bool {
		$member = (int) $conversation['assigned'];

		if ( $member > 0 ) {
			$user    = get_userdata( $member );
			$profile = Evo_Support_Team::profile( $member );
			if ( ! $user || empty( $profile['notifications']['emailReplies'] ) || Evo_Support_Team::is_online( $member ) || ! is_email( $user->user_email ) ) {
				return false;
			}
			$to     = array( (string) $user->user_email );
			$footer = __( 'Sent to you as the chat is yours and your inbox was not open. You change this in Evo Support, Your profile.', 'evo-support' );
		} else {
			$department = (int) $conversation['department'];
			$to         = Evo_Support_Settings::get( 'emailTeamOn' ) && 0 === count( Evo_Support_Departments::online( $department ) ) ? self::team_recipients( $department ) : array();
			if ( empty( $to ) ) {
				return false;
			}
			$footer = '';
		}

		$visitor = Evo_Support_Visitors::find( (int) $conversation['visitor'] );
		$who     = $visitor ? Evo_Support_Visitors::name( $visitor ) : '';
		$site    = self::site_name();
		$subject = sprintf(
			/* translators: 1: the visitor's name, 2: the first words of their answer */
			_x( '%1$s answered by email: %2$s', 'The subject of the email to the team', 'evo-support' ),
			$who,
			self::short( (string) $message['text'] )
		);

		$blocks = array(
			array(
				'type'    => 'brand',
				'site'    => $site,
				'product' => true,
			),
			array(
				'type' => 'heading',
				/* translators: %s: the visitor's name */
				'text' => sprintf( __( '%s answered by email', 'evo-support' ), $who ),
			),
			array(
				'type'  => 'badges',
				'items' => self::team_badges( $conversation ),
			),
			array(
				'type'  => 'quote',
				'label' => sprintf(
					/* translators: 1: the visitor's email or name, 2: a time */
					_x( '%1$s wrote at %2$s', 'Above a message in the email to the team', 'evo-support' ),
					$visitor && '' !== $visitor['email'] ? $visitor['email'] : $who,
					self::time( (string) $message['created_at'] )
				),
				'text'  => (string) $message['text'],
			),
			array(
				'type'  => 'button',
				'label' => __( 'Answer in the inbox', 'evo-support' ),
				'url'   => self::inbox_url( (int) $conversation['id'] ),
				'color' => Evo_Support_Email::ADMIN_ACCENT,
			),
			'' !== $footer ? array(
				'type' => 'footer',
				'text' => $footer,
			) : self::team_footer( $site ),
		);

		$layout = Evo_Support_Email::render( $blocks, $subject );
		$sent   = self::send(
			array(
				'to'         => $to,
				'subject'    => $subject,
				'html'       => $layout['html'],
				'text'       => $layout['text'],
				'message_id' => self::new_id( (int) $conversation['id'] ),
				'from_name'  => $site,
				'automatic'  => true,
			)
		);

		if ( $sent['sent'] ) {
			Evo_Support_Mail_Log::add( 'out', 'answered', $sent['message_id'], (int) $conversation['id'], 0, implode( ',', $to ) );
		}

		return $sent['sent'];
	}

	public static function notice( array $notice ): bool {
		$to = (string) get_option( 'admin_email' );
		if ( ! is_email( $to ) ) {
			return false;
		}

		$site    = self::site_name();
		$subject = sprintf(
			/* translators: %s: what went wrong, such as "The mailbox refused the password" */
			_x( 'Evo Support: %s', 'The subject of the email to an administrator', 'evo-support' ),
			(string) $notice['title']
		);

		$blocks = array(
			array(
				'type'    => 'brand',
				'site'    => $site,
				'product' => true,
			),
			array(
				'type' => 'heading',
				'text' => (string) $notice['title'],
			),
			array(
				'type' => 'text',
				'text' => (string) $notice['text'],
			),
		);
		if ( '' !== (string) ( $notice['settings'] ?? '' ) ) {
			$blocks[] = array(
				'type'  => 'button',
				'label' => __( 'Open settings', 'evo-support' ),
				'url'   => self::settings_url( (string) $notice['settings'] ),
				'color' => Evo_Support_Email::ADMIN_ACCENT,
			);
		}
		$blocks[] = array(
			'type' => 'footer',
			/* translators: %s: the site's name */
			'text' => sprintf( __( 'Sent once to the administrator of %s, when this started. The inbox shows it to the team until it is fixed.', 'evo-support' ), $site ),
		);

		$layout = Evo_Support_Email::render( $blocks, $subject );
		$sent   = self::send(
			array(
				'to'        => $to,
				'subject'   => $subject,
				'html'      => $layout['html'],
				'text'      => $layout['text'],
				'from_name' => $site,
				'automatic' => true,
			)
		);

		if ( $sent['sent'] ) {
			Evo_Support_Mail_Log::add( 'out', 'notice', $sent['message_id'], 0, 0, $to );
		}

		return $sent['sent'];
	}

	public static function team_recipients( int $department = 0 ): array {
		if ( ! Evo_Support_Settings::get( 'emailTeamOn' ) ) {
			return array();
		}

		$out = array();
		foreach ( explode( ',', (string) Evo_Support_Settings::get( 'teamAddress' ) ) as $address ) {
			$address = sanitize_email( trim( $address ) );
			if ( is_email( $address ) ) {
				$out[ strtolower( $address ) ] = $address;
			}
		}

		foreach ( ( $department > 0 ? Evo_Support_Departments::told( $department ) : null ) ?? Evo_Support_Team::members() as $member ) {
			$profile = Evo_Support_Team::profile( $member );
			$user    = get_userdata( $member );
			if ( $user && ! empty( $profile['notifications']['emailTeam'] ) && is_email( $user->user_email ) ) {
				$out[ strtolower( (string) $user->user_email ) ] = (string) $user->user_email;
			}
		}

		return array_values( $out );
	}

	public static function team_badges( array $conversation, bool $kind = true ): array {
		$items = array();
		if ( $kind ) {
			$items[] = array(
				'text' => Evo_Support_Tickets::is_ticket( $conversation )
					/* translators: %d: the ticket's number */
					? sprintf( _x( 'Ticket %d', 'A badge in an email to the team', 'evo-support' ), (int) $conversation['number'] )
					: _x( 'Chat', 'A badge in an email to the team', 'evo-support' ),
			);
		}
		if ( Evo_Support_Websites::many() ) {
			$items[] = array( 'text' => self::site_of( $conversation ) );
		}
		if ( ! Evo_Support_Departments::one() ) {
			$name = Evo_Support_Departments::label( (int) $conversation['department'] )['name'];
			if ( '' !== $name ) {
				$items[] = array( 'text' => $name );
			}
		}

		return $items;
	}

	private static function team_footer( string $site ): array {
		return array(
			'type' => 'footer',
			'text' => sprintf(
				Evo_Support_Departments::one()
					/* translators: %s: the site's name */
					? __( 'Sent to the Evo Support team of %s while nobody had the inbox open. Who gets these is set in Evo Support, Settings, Notifications.', 'evo-support' )
					/* translators: %s: the site's name */
					: __( 'Sent to the Evo Support team of %s while nobody of the department had the inbox open. Who gets these is set in Evo Support, Settings, Departments.', 'evo-support' ),
				$site
			),
		);
	}

	private static function first_messages( int $id, int $limit = 6 ): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'messages' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE conversation = %d AND kind IN ('text','email','form') ORDER BY id ASC LIMIT %d", $table, $id, $limit ) );

		return array_values( array_filter( array_map( array( 'Evo_Support_Messages', 'find' ), array_map( 'intval', (array) $ids ) ) ) );
	}

	private static function message_quotes( array $messages, array $conversation, ?array $visitor ): array {
		$blocks = array();
		$who    = self::quoted_as( $visitor );
		$page   = (string) $conversation['page_title'];
		$first  = true;

		foreach ( $messages as $message ) {
			if ( '' === $message['text'] ) {
				continue;
			}

			if ( 'visitor' === $message['author_type'] ) {
				$time  = self::time( (string) $message['created_at'] );
				$label = $first && '' !== $page
					/* translators: 1: the visitor's email or name, 2: a time, 3: the page they were on */
					? sprintf( _x( '%1$s wrote at %2$s, on %3$s', 'Above a message in the email to the team', 'evo-support' ), $who, $time, $page )
					/* translators: 1: the visitor's email or name, 2: a time */
					: sprintf( _x( '%1$s wrote at %2$s', 'Above a message in the email to the team', 'evo-support' ), $who, $time );
				$first = false;
			} elseif ( 'bot' === $message['author_type'] ) {
				$bases = array();
				foreach ( (array) ( $message['meta']['sources'] ?? array() ) as $source ) {
					if ( is_array( $source ) && '' !== (string) ( $source['base'] ?? '' ) ) {
						$bases[ (string) $source['base'] ] = true;
					}
				}
				$label = $bases
					/* translators: %s: the knowledge bases an answer came from, as a list */
					? sprintf( _x( 'The assistant answered, from %s', 'Above an answer of the assistant in the email to the team', 'evo-support' ), Evo_Support_Knowledge_Sources::names( array_map( 'strval', array_keys( $bases ) ), true ) )
					: __( 'The assistant answered', 'evo-support' );
			} else {
				continue;
			}

			$blocks[] = array(
				'type'  => 'quote',
				'label' => $label,
				'text'  => (string) $message['text'],
			);
		}

		return $blocks;
	}

	private static function quoted_as( ?array $visitor ): string {
		if ( ! $visitor ) {
			return '';
		}

		return '' !== $visitor['email'] ? (string) $visitor['email'] : Evo_Support_Visitors::name( $visitor );
	}

	public static function team_was_emailed( int $conversation ): bool {
		return Evo_Support_Mail_Log::sent_about( $conversation, 'team' );
	}

	public static function admin_data( $data, $screen ) {
		$data = (array) $data;

		if ( 'inbox' === $screen ) {
			$data['emailVisitors'] = (bool) Evo_Support_Settings::get( 'emailVisitors' );
			$data['sendToMe']      = self::send_to_me_on();
		}

		return $data;
	}

	public static function time( string $datetime ): string {
		return (string) wp_date( (string) get_option( 'time_format' ), (int) ( Evo_Support_Time::ms( $datetime ) / 1000 ) );
	}

	public static function short( string $text ): string {
		$line = trim( (string) preg_split( '/\n/', trim( $text ) )[0] );

		return mb_strlen( $line ) > 80 ? rtrim( mb_substr( $line, 0, 79 ) ) . '…' : $line;
	}

	public static function member_name( int $user, ?array $conversation = null ): string {
		$name = trim( (string) ( $conversation ? Evo_Support_Identities::face_in( $user, $conversation )['name'] : Evo_Support_Team::profile( $user )['name'] ) );

		return '' !== $name ? $name : self::site_name();
	}

	public static function author_name( array $message ): string {
		$user   = (int) $message['author'];
		$author = Evo_Support_Identities::for_visitor(
			array(
				'type' => 'team',
				'name' => (string) Evo_Support_Team::profile( $user )['name'],
			),
			(array) ( $message['meta'] ?? array() )
		);
		$name   = trim( (string) $author['name'] );

		return '' !== $name ? $name : self::site_name();
	}

	public static function files( array $message ): array {
		if ( empty( $message['meta']['files'] ) || ! is_array( $message['meta']['files'] ) ) {
			return array();
		}

		return array_map(
			static function ( $file ) {
				return array(
					'name' => (string) $file['name'],
					'url'  => (string) $file['url'],
				);
			},
			Evo_Support_Files::present_many( $message['meta']['files'] )
		);
	}

	public static function visitor_locale( array $visitor ): string {
		$language = str_replace( '-', '_', (string) $visitor['language'] );
		if ( '' === $language ) {
			return '';
		}

		$installed = array_merge( array( 'en_US' ), get_available_languages() );
		foreach ( $installed as $locale ) {
			if ( 0 === strcasecmp( $locale, $language ) ) {
				return $locale;
			}
		}
		foreach ( $installed as $locale ) {
			if ( 0 === strcasecmp( substr( $locale, 0, 2 ), substr( $language, 0, 2 ) ) ) {
				return $locale;
			}
		}

		return '';
	}

	public static function with_locale( string $locale, callable $run ) {
		$switched = '' !== $locale && $locale !== determine_locale() && switch_to_locale( $locale );

		try {
			return $run();
		} finally {
			if ( $switched ) {
				restore_previous_locale();
			}
		}
	}

	public static function update_meta( int $id, array $changes, array $remove = array() ): ?array {
		global $wpdb;

		$row = Evo_Support_Messages::find( $id );
		if ( ! $row || ! empty( $row['unreadable'] ) ) {
			return $row;
		}

		$meta = array_merge( $row['meta'], $changes );
		foreach ( $remove as $key ) {
			unset( $meta[ $key ] );
		}

		$wpdb->update( Evo_Support_Schema::table( 'messages' ), array( 'meta' => Evo_Support_Stored::store_meta( $row['kind'], $meta, (int) $row['conversation'] ) ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$row = Evo_Support_Messages::find( $id );
		Evo_Support_Events::add( 'team', 'message', array( 'conversation' => (int) $row['conversation'] ) + Evo_Support_Messages::for_team_room( $row ) );

		return $row;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Mail', 'init' ) );
