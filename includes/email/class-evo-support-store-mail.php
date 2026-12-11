<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Store_Mail {

	const STATE = 'evo_support_store_mail';

	const MOVED = 'evo_support_email_moved';

	const TAKEN = array( 'reply', 'bounce', 'ticket', 'held', 'test' );

	const LIST_HEADERS = array( 'list-id', 'list-unsubscribe', 'list-post', 'list-help', 'list-archive', 'list-owner', 'list-subscribe', 'x-mailing-list', 'mailing-list' );

	const ROBOTS = '/^(mailer-daemon|postmaster|no-?reply|do-?not-?reply|donotreply|bounces?|notifications?-noreply)([+._-].*)?$/i';

	const SENDS_FOR = '/^(no-?reply|do-?not-?reply|donotreply|notifications?-noreply)([+._-].*)?$/i';

	const MAX_CC = 10;

	const MAX_FILES = 10;

	const ACK_EVERY = DAY_IN_SECONDS;

	const SENT_BY = 'sentby';

	public static function init(): void {
		add_action( 'add_option_' . Evo_Support_Settings::OPTION, array( __CLASS__, 'added' ), 10, 2 );
		add_action( 'update_option_' . Evo_Support_Settings::OPTION, array( __CLASS__, 'changed' ), 10, 2 );
		add_filter( 'evo_support_ticket_ways', array( __CLASS__, 'ways' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 20, 2 );
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	public static function on(): bool {
		return (bool) Evo_Support_Settings::get( 'mailTickets' ) && is_email( (string) Evo_Support_Settings::get( 'replyAddress' ) );
	}

	public static function since(): int {
		return self::on() ? (int) ( self::state()['since'] ?? 0 ) : 0;
	}

	private static function state(): array {
		$state = get_option( self::STATE, array() );

		return is_array( $state ) ? $state : array();
	}

	public static function added( $option, $value ): void {
		self::changed( array(), $value );
	}

	public static function changed( $old, $new ): void {
		$was = is_array( $old ) && ! empty( $old['mailTickets'] );
		$now = is_array( $new ) && ! empty( $new['mailTickets'] );

		if ( $now && ! $was ) {
			$mailbox = Evo_Support_Mailbox::status();
			update_option(
				self::STATE,
				array(
					'since'  => time(),
					'before' => (int) $mailbox['exists'],
				),
				false
			);
		} elseif ( $was && ! $now ) {
			update_option( self::STATE, array(), false );
		}

		$had = is_array( $old ) && '' !== trim( (string) ( $old['replyAddress'] ?? '' ) );
		$has = is_array( $new ) && '' !== trim( (string) ( $new['replyAddress'] ?? '' ) );
		if ( $has && ! $had ) {
			self::on_by_default();
		}
	}

	public static function on_by_default(): bool {
		$saved = get_option( Evo_Support_Settings::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		if ( array_key_exists( 'mailTickets', $saved ) || ! is_email( (string) ( $saved['replyAddress'] ?? '' ) ) ) {
			return false;
		}
		Evo_Support_Settings::save( array( 'mailTickets' => true ) );

		return true;
	}

	public static function ways( $ways ): array {
		$ways = (array) $ways;

		$ways['email'] = array(
			'on'      => self::on(),
			'address' => (string) Evo_Support_Settings::get( 'replyAddress' ),
			'url'     => Evo_Support_Mail::settings_url( 'email' ),
		);

		return $ways;
	}

	public static function wanted( array $email, int $arrived, array $info = array() ): bool {
		$since = isset( $info['recipients'] ) ? Evo_Support_Addresses::tickets_since( Evo_Support_Addresses::came_to( (array) $info['recipients'], (string) ( $info['mailbox'] ?? 'main' ) ) ) : self::since();
		if ( $since <= 0 ) {
			return false;
		}

		$at = $arrived > 0 ? $arrived : (int) ( $email['date'] ?? 0 );
		if ( $at <= 0 || $at < $since ) {
			return false;
		}

		return '' === self::screen( $email ) || self::spam_anyway( $email );
	}

	public static function spam_anyway( array $email ): bool {
		if ( ! Evo_Support_Settings::get( 'mailSpam' ) || ! in_array( self::screen( $email ), array( 'list', 'auto' ), true ) ) {
			return false;
		}
		if ( ! Evo_Support_Held_Mail::in_junk( $email ) && ! Evo_Support_Held_Mail::marked_spam( $email ) ) {
			return false;
		}

		$from = self::sender( $email )['email'];

		return is_email( $from ) && ! self::ours( $from );
	}

	public static function screen( array $email ): string {
		$headers = (array) ( $email['headers'] ?? array() );

		foreach ( self::LIST_HEADERS as $name ) {
			if ( '' !== WordPlus_SDK_Mail_Mime::first( $headers, $name ) ) {
				return 'list';
			}
		}
		if ( in_array( strtolower( WordPlus_SDK_Mail_Mime::first( $headers, 'precedence' ) ), array( 'bulk', 'list', 'junk' ), true ) ) {
			return 'list';
		}

		if ( Evo_Support_Inbound::automatic( $email ) || Evo_Support_Bounces::looks_like( $email ) ) {
			return 'auto';
		}

		$from = self::sender( $email )['email'];
		if ( ! is_email( $from ) ) {
			return 'nobody';
		}
		if ( preg_match( self::ROBOTS, (string) strstr( $from, '@', true ) ) ) {
			return 'auto';
		}

		if ( self::ours( $from ) ) {
			return 'own';
		}

		return '';
	}

	public static function sender( array $email ): array {
		$from = array(
			'email' => strtolower( trim( (string) ( $email['from']['email'] ?? '' ) ) ),
			'name'  => (string) ( $email['from']['name'] ?? '' ),
		);

		$local = (string) strstr( $from['email'], '@', true );
		if ( preg_match( self::ROBOTS, $local ) && ! preg_match( self::SENDS_FOR, $local ) ) {
			return $from;
		}

		$headers = (array) ( $email['headers'] ?? array() );
		if ( '' !== WordPlus_SDK_Mail_Mime::first( $headers, 'x-wordplus-support' ) ) {
			return $from;
		}

		$value = WordPlus_SDK_Mail_Mime::decode_words( WordPlus_SDK_Mail_Mime::first( $headers, 'reply-to' ) );
		if ( 1 !== count( WordPlus_SDK_Mail_Mime::addresses( $value ) ) ) {
			return $from;
		}

		$reply   = WordPlus_SDK_Mail_Mime::address( $value );
		$address = strtolower( trim( (string) $reply['email'] ) );
		if ( ! is_email( $address ) || $address === $from['email'] || self::ours( $address ) || preg_match( self::ROBOTS, (string) strstr( $address, '@', true ) ) ) {
			return $from;
		}

		return array(
			'email' => $address,
			'name'  => (string) $reply['name'],
		);
	}

	public static function ours( string $address ): bool {
		if ( Evo_Support_Addresses::several() ) {
			return Evo_Support_Addresses::ours( $address );
		}

		$address = strtolower( trim( $address ) );
		$support = strtolower( (string) Evo_Support_Settings::get( 'replyAddress' ) );

		if ( '' === $address ) {
			return false;
		}
		if ( $address === $support || $address === strtolower( Evo_Support_Mail_Test::site_sender() ) ) {
			return true;
		}

		$at = strrpos( $support, '@' );

		return false !== $at && 1 === preg_match( '/^' . preg_quote( substr( $support, 0, $at ), '/' ) . '\+[^@]*' . preg_quote( substr( $support, $at ), '/' ) . '$/', $address );
	}

	public static function by_number( array $email ): ?array {
		global $wpdb;

		if ( ! ( self::on() || Evo_Support_Addresses::any_tickets() ) || ! preg_match( '/\[[^\[\]\d]{1,40}?\s#?(\d{1,12})\]/u', (string) ( $email['subject'] ?? '' ), $m ) ) {
			return null;
		}

		if ( ! Evo_Support_Held_Mail::passes_dmarc( $email ) ) {
			return null;
		}

		$table = Evo_Support_Schema::table( 'conversations' );
		$id    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE kind = 'ticket' AND number = %d ORDER BY id DESC LIMIT 1", $table, (int) $m[1] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row   = $id > 0 ? Evo_Support_Conversations::find( $id ) : null;
		$owner = $row ? Evo_Support_Visitors::find( (int) $row['visitor'] ) : null;
		$from  = strtolower( (string) ( $email['from']['email'] ?? '' ) );

		return $owner && '' !== $from && strtolower( (string) $owner['email'] ) === $from ? $row : null;
	}

	public static function take( array $email, string $mid, array $info = array() ): string {
		$address = isset( $info['recipients'] ) ? Evo_Support_Addresses::came_to( (array) $info['recipients'], (string) ( $info['mailbox'] ?? 'main' ) ) : Evo_Support_Addresses::MAIN;
		if ( Evo_Support_Addresses::tickets_since( $address ) <= 0 || ! is_email( (string) Evo_Support_Settings::get( 'replyAddress' ) ) ) {
			return 'other';
		}

		$why = self::screen( $email );
		if ( '' !== $why ) {
			if ( self::spam_anyway( $email ) ) {
				return Evo_Support_Held_Mail::hold( self::mail_of( $email, $mid, $address ), 'spam' ) > 0 ? 'held' : 'other';
			}

			return $why;
		}

		$from = self::sender( $email )['email'];
		$mail = self::mail_of( $email, $mid, $address );

		foreach ( array_unique( array( $from, strtolower( trim( (string) ( $email['from']['email'] ?? '' ) ) ) ) ) as $who ) {
			if ( '' !== $who && self::blocked( $who ) ) {
				return self::hold_blocked( array_merge( $mail, array( 'from' => $who ) ) ) ? 'held' : 'other';
			}
		}

		$held = Evo_Support_Held_Mail::why( $email, $from );
		if ( '' !== $held ) {
			return Evo_Support_Held_Mail::hold( $mail, $held ) > 0 ? 'held' : 'other';
		}

		$opened = self::open( $mail );
		if ( is_wp_error( $opened ) ) {
			return 'other';
		}

		return empty( $opened['message']['earlier'] ) ? 'ticket' : 'duplicate';
	}

	public static function blocked( string $from ): bool {
		if ( Evo_Support_Blocks::email_held( $from ) ) {
			return true;
		}

		$user = is_email( $from ) ? get_user_by( 'email', $from ) : false;

		return $user && null !== Evo_Support_Blocks::of_visitor(
			array(
				'visitor_id' => 0,
				'user_id'    => (int) $user->ID,
				'email'      => $from,
			)
		);
	}

	public static function mail_of( array $email, string $mid, int $address = Evo_Support_Addresses::MAIN ): array {
		$entry = Evo_Support_Addresses::get( $address ) ?? Evo_Support_Addresses::main();
		$now  = time();
		$sent = (int) ( $email['date'] ?? 0 );
		$sent = $sent > 0 && $sent <= $now + 60 && $sent >= $now - 30 * DAY_IN_SECONDS ? min( $sent, $now ) : $now;
		$who  = self::sender( $email );

		return array(
			'sent_by' => strtolower( trim( (string) ( $email['from']['email'] ?? '' ) ) ),
			'from'    => $who['email'],
			'name'    => mb_substr( sanitize_text_field( $who['name'] ), 0, 190 ),
			'subject' => self::subject( (string) ( $email['subject'] ?? '' ) ),
			'whole'   => WordPlus_SDK_Mail_Mime::tidy( (string) ( $email['text'] ?? '' ) ),
			'html'    => (string) ( $email['html'] ?? '' ),
			'files'   => (array) ( $email['attachments'] ?? array() ),
			'skipped' => array_values( array_map( 'strval', (array) ( $email['skipped'] ?? array() ) ) ),
			'cc'      => self::cc( $email ),
			'to'      => (string) $entry['address'],
			'address' => (int) $entry['id'],
			'mid'     => $mid,
			'sent'    => $sent,
			'dmarc'   => Evo_Support_Held_Mail::passes_dmarc( $email ) ? 'pass' : '',
		);
	}

	private static function subject( string $subject ): string {
		$subject = trim( (string) preg_replace( '/^((re|aw|sv|antw|vs|odp|r|ref)\s*:\s*)+/iu', '', trim( sanitize_text_field( $subject ) ) ) );

		return mb_substr( $subject, 0, 200 );
	}

	public static function cc( array $email ): array {
		$headers = (array) ( $email['headers'] ?? array() );
		$from    = self::sender( $email )['email'];
		$own     = array_filter(
			array_merge(
				Evo_Support_Addresses::domains(),
				array( strtolower( (string) preg_replace( '/^www\./i', '', Evo_Support_Mail::host() ) ) )
			)
		);
		$out     = array();

		foreach ( array( 'to', 'cc' ) as $name ) {
			foreach ( (array) ( $headers[ $name ] ?? array() ) as $value ) {
				foreach ( WordPlus_SDK_Mail_Mime::addresses( WordPlus_SDK_Mail_Mime::decode_words( (string) $value ) ) as $address ) {
					$domain = substr( (string) strrchr( $address, '@' ), 1 );
					if ( $address === $from || ! is_email( $address ) || in_array( $domain, $own, true ) || preg_match( self::ROBOTS, (string) strstr( $address, '@', true ) ) ) {
						continue;
					}
					$out[] = $address;
				}
			}
		}

		return array_slice( array_values( array_unique( $out ) ), 0, self::MAX_CC );
	}

	public static function cc_of( array $conversation ): array {
		$row = self::first_email( $conversation );
		if ( ! $row || self::named_by_reply_to( $row ) ) {
			return array();
		}

		return array_slice( array_values( array_filter( array_map( 'strval', (array) ( $row['meta']['cc'] ?? array() ) ), 'is_email' ) ), 0, self::MAX_CC );
	}

	public static function cc_kept( array $conversation ): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'messages' );
		$ids   = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE conversation = %d AND author_type = 'team' AND kind = 'text' ORDER BY id DESC LIMIT 50", $table, (int) $conversation['id'] ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$found = Evo_Support_Messages::find_many( $ids );
		foreach ( $ids as $id ) {
			$cc = $found[ $id ]['meta']['cc'] ?? null;
			if ( is_array( $cc ) ) {
				return array_slice( array_values( array_filter( array_map( 'strval', $cc ), 'is_email' ) ), 0, self::MAX_CC );
			}
		}

		return self::cc_of( $conversation );
	}

	public static function given( $value, string $to ) {
		$out = array();
		foreach ( is_array( $value ) ? $value : (array) preg_split( '/[\s,;]+/', (string) $value ) as $one ) {
			$one = strtolower( trim( (string) $one ) );
			if ( '' === $one ) {
				continue;
			}
			if ( ! is_email( $one ) ) {
				return new WP_Error(
					'evo_support_copy_wrong',
					/* translators: %s: what was typed as an email address */
					sprintf( __( '%s does not look like an email address. Check it and send again.', 'evo-support' ), $one ),
					array( 'status' => 400 )
				);
			}
			if ( Evo_Support_Addresses::ours( $one ) ) {
				return new WP_Error(
					'evo_support_copy_ours',
					/* translators: %s: an email address of the site */
					sprintf( __( '%s is an address of this site. A copy to it would come back into the inbox, so leave it out.', 'evo-support' ), $one ),
					array( 'status' => 400 )
				);
			}
			if ( strtolower( trim( $to ) ) !== $one && ! in_array( $one, $out, true ) ) {
				$out[] = $one;
			}
		}

		if ( count( $out ) > self::MAX_CC ) {
			return new WP_Error(
				'evo_support_copy_many',
				/* translators: %d: how many addresses at most */
				sprintf( _n( 'Cc and Bcc each take %d address at most.', 'Cc and Bcc each take %d addresses at most.', self::MAX_CC, 'evo-support' ), self::MAX_CC ),
				array( 'status' => 400 )
			);
		}

		return $out;
	}

	public static function by_reply_to( array $conversation ): bool {
		$row = self::first_email( $conversation );

		return $row && self::named_by_reply_to( $row );
	}

	public static function relayed_by_trusted( array $conversation ): bool {
		$row = self::first_email( $conversation );

		return $row
			&& self::named_by_reply_to( $row )
			&& 'pass' === ( $row['meta']['dmarc'] ?? '' )
			&& Evo_Support_Held_Mail::is_relay( (string) $row['meta']['from'] );
	}

	public static function no_automatic( array $conversation ): bool {
		return self::by_reply_to( $conversation ) && ! self::relayed_by_trusted( $conversation );
	}

	private static function named_by_reply_to( array $row ): bool {
		return '' !== (string) ( $row['meta']['from'] ?? '' );
	}

	private static function first_email( array $conversation ): ?array {
		global $wpdb;

		if ( 'email' !== ( $conversation['source'] ?? '' ) ) {
			return null;
		}

		$table = Evo_Support_Schema::table( 'messages' );
		$first = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE conversation = %d AND author_type = 'visitor' AND kind = 'email' ORDER BY id ASC LIMIT 1", $table, (int) $conversation['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $first > 0 ? Evo_Support_Messages::find( $first ) : null;
	}

	private static function hold_blocked( array $mail ): bool {
		$visitor = null;
		$block   = null;

		$user = Evo_Support_Blocks::any() ? get_user_by( 'email', (string) $mail['from'] ) : false;
		if ( $user ) {
			$account = Evo_Support_Visitors::for_user( (int) $user->ID );
			$block   = $account ? Evo_Support_Blocks::of_visitor( $account ) : null;
			$visitor = $block ? $account : null;
		}

		if ( ! $visitor ) {
			$visitor = Evo_Support_Visitors::for_address( $mail['from'], $mail['name'] );
			if ( ! $visitor ) {
				return false;
			}

			$block = Evo_Support_Blocks::of_visitor( $visitor ) ?? Evo_Support_Blocks::of_visitor(
				array(
					'visitor_id' => 0,
					'user_id'    => 0,
					'email'      => $mail['from'],
				)
			);
		}
		if ( ! $block ) {
			return false;
		}

		$text = WordPlus_SDK_Mail_Reply_Text::trim( $mail['whole'], Evo_Support_Inbound::reply_hints( (string) ( $mail['html'] ?? '' ), 0, array( (string) $mail['from'] ) ) );
		$kept = Evo_Support_Inbound::keep_files( (array) $mail['files'], 0, 'v' . (int) $visitor['id'] );
		$held = Evo_Support_Blocks::hold(
			$visitor,
			null,
			$block,
			array(
				'text'      => '' !== $text ? $text : $mail['whole'],
				'client_id' => 'mail-' . substr( Evo_Support_Mail_Log::key( $mail['mid'] ), 0, 32 ),
				'meta'      => empty( $kept ) ? array() : array( 'files' => $kept ),
			),
			array( 'subject' => $mail['subject'] )
		);
		Evo_Support_Blocks::keep_held_files( $kept, $held );
		if ( is_wp_error( $held ) ) {
			return false;
		}

		Evo_Support_Mail_Log::add( 'in', 'held', $mail['mid'], 0, 0, $mail['from'] );

		return true;
	}

	public static function open( array $mail ) {
		$visitor = Evo_Support_Visitors::for_address( (string) $mail['from'], (string) $mail['name'] );
		if ( ! $visitor ) {
			return new WP_Error( 'evo_support_email', __( 'Check the email address.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$who  = 'v' . (int) $visitor['id'];
		$kept = array_values( array_map( 'intval', (array) ( $mail['kept'] ?? array() ) ) );
		$room = max( 0, self::MAX_FILES - count( $kept ) );
		$new = array();

		$refused = isset( $mail['refused'] ) ? (array) $mail['refused'] : array_map(
			static fn ( $name ) => array(
				'name' => (string) $name,
				'why'  => 'large',
			),
			(array) $mail['skipped']
		);

		foreach ( array_slice( (array) $mail['files'], 0, $room ) as $file ) {
			$saved = Evo_Support_Inbound::keep_file( $file, 0, $who );
			if ( is_wp_error( $saved ) ) {
				$refused[] = array(
					'name' => (string) $file['name'],
					'why'  => Evo_Support_Inbound::refused_why( $saved ),
				);
			} else {
				$kept[] = (int) $saved;
				$new[]  = (int) $saved;
			}
		}
		foreach ( array_slice( (array) $mail['files'], $room ) as $file ) {
			$refused[] = array(
				'name' => (string) $file['name'],
				'why'  => 'many',
			);
		}
		self::own_files( $kept, $who );

		$whole = (string) $mail['whole'];
		$text  = WordPlus_SDK_Mail_Reply_Text::trim( $whole, Evo_Support_Inbound::reply_hints( (string) ( $mail['html'] ?? '' ), 0, array( (string) $mail['from'] ) ) );
		$meta  = array( 'whole' => $whole );
		$html = Evo_Support_Mail_Html::clean( (string) ( $mail['html'] ?? '' ) );
		if ( '' !== $html ) {
			$meta['html'] = $html;
		}
		if ( ! empty( $kept ) ) {
			$meta['files'] = $kept;
		}
		$meta += Evo_Support_Inbound::refused_meta( $refused );
		$sent_by  = strtolower( trim( (string) ( $mail['sent_by'] ?? '' ) ) );
		$by_reply = is_email( $sent_by ) && strtolower( (string) $mail['from'] ) !== $sent_by;
		if ( $by_reply ) {
			$meta['from'] = $sent_by;
			if ( 'pass' === ( $mail['dmarc'] ?? '' ) ) {
				$meta['dmarc'] = 'pass';
			}
		} elseif ( ! empty( $mail['cc'] ) ) {
			$meta['cc'] = array_values( (array) $mail['cc'] );
		}

		$entry  = Evo_Support_Addresses::get( (int) ( $mail['address'] ?? Evo_Support_Addresses::MAIN ) ) ?? Evo_Support_Addresses::main();
		$opened = Evo_Support_Tickets::open(
			array(
				'source'             => 'email',
				'visitor'            => (int) $visitor['id'],
				'subject'            => (string) $mail['subject'],
				'text'               => '' !== $text || ! empty( $kept ) ? $text : $whole,
				'meta'               => $meta,
				'to'                 => (string) $mail['to'],
				'mail_address'       => (int) $entry['id'],
				'website'            => Evo_Support_Addresses::several() || Evo_Support_Websites::THIS_SITE !== $entry['website'] ? (string) $entry['website'] : '',
				'address_department' => (int) $entry['department'],
				'message_id'         => (string) $mail['mid'],
				'client_id'          => 'mail-' . substr( Evo_Support_Mail_Log::key( (string) $mail['mid'] ), 0, 32 ),
				'created_at'         => Evo_Support_Time::mysql( (int) $mail['sent'] ),
			)
		);

		if ( is_wp_error( $opened ) ) {
			foreach ( $kept as $id ) {
				Evo_Support_Files::delete( $id );
			}
			return $opened;
		}

		if ( ! empty( $opened['message']['earlier'] ) ) {
			array_map( array( 'Evo_Support_Files', 'delete' ), $new );
			return $opened;
		}

		if ( $by_reply ) {
			Evo_Support_Mail_Log::add( 'in', self::SENT_BY, (string) $mail['mid'], (int) $opened['conversation']['id'], (int) $opened['message']['id'], $sent_by );
		}

		Evo_Support_Files::claim( $kept, $opened );
		self::ack( $opened['conversation'], (string) $mail['from'] );

		return $opened;
	}

	private static function own_files( array $ids, string $who ): void {
		global $wpdb;

		foreach ( $ids as $id ) {
			$wpdb->update( Evo_Support_Schema::table( 'files' ), array( 'who' => $who ), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
	}

	public static function ack_words(): string {
		$words = trim( (string) Evo_Support_Settings::get( 'mailAckText' ) );

		if ( '' !== $words ) {
			return $words;
		}

		return Evo_Support_Addresses::several()
			/* translators: keep {first name}, {website}, {number} and {answer time} as they are: the site fills them in */
			? __( 'Hi {first name}, thank you for your email to {website}. It is request {number}, and the team answers within {answer time}.', 'evo-support' )
			/* translators: keep {first name}, {number} and {answer time} as they are: the site fills them in */
			: __( 'Hi {first name}, thank you for your email. It is request {number}, and the team answers within {answer time}.', 'evo-support' );
	}

	public static function ack( array $conversation, string $from, bool $later = false ): bool {
		if ( ! Evo_Support_Settings::get( 'mailAck' ) || '' === $from ) {
			return false;
		}
		if ( self::no_automatic( $conversation ) ) {
			return false;
		}
		if ( ! $later && class_exists( 'Evo_Support_Fast_Replies' ) && Evo_Support_Fast_Replies::waits( $conversation ) ) {
			return false;
		}
		if ( Evo_Support_Mail_Log::sent_to_since( 'ack', $from, Evo_Support_Time::mysql( time() - self::ACK_EVERY ) ) ) {
			return false;
		}

		$visitor = Evo_Support_Visitors::find( (int) $conversation['visitor'] );
		if ( ! $visitor ) {
			return false;
		}

		return Evo_Support_Ticket_Mail::got_email(
			$conversation,
			$visitor,
			static function () use ( $conversation, $visitor ) {
				return self::filled( self::ack_words(), $conversation, $visitor );
			}
		);
	}

	public static function filled( string $words, array $conversation, array $visitor ): string {
		$first = '' !== trim( (string) $visitor['name'] ) ? (string) preg_split( '/\s+/', trim( (string) $visitor['name'] ) )[0] : '';
		$text  = strtr(
			$words,
			array(
				'{first name}'  => $first,
				'{number}'      => (string) (int) $conversation['number'],
				'{answer time}' => Evo_Support_Ticket_Mail::within( (int) $conversation['priority'], (int) ( $conversation['department'] ?? 0 ) ),
				'{website}'     => Evo_Support_Mail::site_of( $conversation ),
			)
		);

		return trim( (string) preg_replace( '/[ \t]+([,.!?])/u', '$1', $text ) );
	}

	public static function routes( string $ns ): void {

		register_rest_route(
			$ns,
			'/settings/email-moved',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'rest_dismiss' ),
				'permission_callback' => array( 'Evo_Support_Mail_Rest', 'can_manage' ),
			)
		);
	}

	public static function rest_dismiss(): WP_REST_Response {
		update_option( self::MOVED, 0, false );

		return new WP_REST_Response( array( 'moved' => false ) );
	}

	public static function upgrade(): void {
		$set = '' !== (string) Evo_Support_Settings::get( 'replyAddress' ) || Evo_Support_Secrets::has( 'mailbox' ) || Evo_Support_Secrets::has( 'inbound' );
		if ( $set ) {
			add_option( self::MOVED, 1, '', false );
		}

		$notices = Evo_Support_Notices::all();
		$moved   = false;
		foreach ( $notices as $id => $notice ) {
			if ( is_array( $notice ) && 'notify' === ( $notice['settings'] ?? '' ) && Evo_Support_Mailbox::NOTICE === (string) $id ) {
				$notices[ $id ]['settings'] = 'email';
				$moved                      = true;
			}
		}
		if ( $moved ) {
			update_option( Evo_Support_Notices::OPTION, $notices, false );
		}
	}

	public static function admin_data( $data, $screen ) {
		$data = (array) $data;

		if ( 'inbox' === $screen && isset( $data['tickets'] ) && is_array( $data['tickets'] ) ) {
			$from                    = Evo_Support_Mail_Test::from_address();
			$data['tickets']['from'] = '' !== $from ? (string) strstr( $from, '@', true ) . '@' : '';
		}

		if ( 'settings' === $screen && current_user_can( Evo_Support_Team::MANAGE ) ) {
			$state  = self::state();
			$member = Evo_Support_Mail::member_name( get_current_user_id() );
			$site   = Evo_Support_Mail::site_name();
			$name   = Evo_Support_Mail::sender( $member, $site );

			$data['storeMail'] = array(
				'since'   => self::since() * 1000,
				'before'  => isset( $state['before'] ) ? (int) $state['before'] : -1,
				'moved'   => (bool) get_option( self::MOVED, false ),
				'name'    => $name,
				'sender'  => Evo_Support_Mail_Test::site_sender(),
				'test'    => Evo_Support_Mail_Test::status(),
				'blocked' => Evo_Support_Held_Mail::blocked_list(),
			) + (
				Evo_Support_Held_Mail::can_block() ? array( 'relays' => Evo_Support_Held_Mail::relays_list() ) : array()
			);
		}

		return $data;
	}

	public static function uninstall(): void {
		delete_option( self::STATE );
		delete_option( self::MOVED );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Store_Mail', 'init' ) );
