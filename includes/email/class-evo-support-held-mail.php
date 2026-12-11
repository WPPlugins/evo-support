<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Held_Mail {

	const TABLE = 'held_mail';

	const KEEP_DAYS = 365;

	const BLOCKED = 'evo_support_mail_blocked';

	const TRUSTED = 'evo_support_mail_trusted';

	const RELAYS = 'evo_support_mail_relays';

	const MOST = 1000;

	const PAGE = 50;

	const TEXT_MAX = 65536;

	const FILES_MAX = 268435456;

	const SHARED = array( 'gmail.com', 'googlemail.com', 'outlook.com', 'hotmail.com', 'live.com', 'msn.com', 'yahoo.com', 'ymail.com', 'icloud.com', 'me.com', 'mac.com', 'aol.com', 'gmx.de', 'gmx.net', 'gmx.com', 'web.de', 't-online.de', 'mail.ru', 'yandex.ru', 'yandex.com', 'proton.me', 'protonmail.com', 'zoho.com', 'zohomail.com', 'fastmail.com', 'qq.com', '163.com', 'orange.fr', 'free.fr', 'libero.it', 'seznam.cz', 'wp.pl', 'o2.pl', 'interia.pl', 'mail.com' );

	public static function init(): void {
		add_action( 'evo_support_daily', array( __CLASS__, 'clean' ) );
		add_action( 'update_option_' . Evo_Support_Settings::OPTION, array( __CLASS__, 'days_changed' ), 10, 2 );
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	public static function why( array $email, string $from ): string {
		$person  = strtolower( trim( $from ) );
		$sent_by = strtolower( trim( (string) ( $email['from']['email'] ?? '' ) ) );
		$other   = '' !== $sent_by && $sent_by !== $person;
		if ( $other && null !== self::blocked( $sent_by, true ) ) {
			return 'blocked';
		}
		if ( Evo_Support_Settings::get( 'mailDmarc' ) && self::fails_dmarc( $email ) ) {
			return 'dmarc';
		}
		$from_trusted = $other && self::trusted( $sent_by );
		if ( self::trusted( $from ) && ( ! $other || $from_trusted ) ) {
			return '';
		}
		if ( null !== self::blocked( $from ) ) {
			return 'blocked';
		}
		if ( Evo_Support_Settings::get( 'mailSpam' ) && ( self::in_junk( $email ) || self::marked_spam( $email ) ) ) {
			return 'spam';
		}

		$limit = max( 1, (int) Evo_Support_Settings::get( 'mailPerHour' ) );
		$since = Evo_Support_Time::mysql( time() - HOUR_IN_SECONDS );
		$relay = self::is_relay( $sent_by ) && self::passes_dmarc( $email );
		foreach ( array_filter( array( $person, $other && ! $from_trusted && ! $relay ? $sent_by : '' ) ) as $who ) {
			if ( Evo_Support_Mail_Log::taken_since( $since, array( 'new', Evo_Support_Store_Mail::SENT_BY ), $who ) >= $limit ) {
				return 'limit';
			}
		}

		return '';
	}

	public static function in_junk( array $email ): bool {
		return ! empty( $email['junk'] );
	}

	public static function marked_spam( array $email ): bool {
		$headers = (array) ( $email['headers'] ?? array() );
		$header  = static function ( string $name ) use ( $headers ): string {
			return strtolower( trim( WordPlus_SDK_Mail_Mime::first( $headers, $name ) ) );
		};

		if ( in_array( $header( 'x-spam-flag' ), array( 'yes', 'true' ), true ) || in_array( $header( 'x-spam' ), array( 'yes', 'true', 'spam' ), true ) ) {
			return true;
		}
		if ( 0 === strpos( $header( 'x-spam-status' ), 'yes' ) || in_array( $header( 'x-mailgun-sflag' ), array( 'yes' ), true ) || 'fail' === $header( 'x-ses-spam-verdict' ) ) {
			return true;
		}
		if ( in_array( $header( 'x-rspamd-action' ), array( 'reject', 'add header', 'rewrite subject' ), true ) || in_array( $header( 'x-spam-verdict' ), array( 'spam', 'junk' ), true ) ) {
			return true;
		}

		$scl = $header( 'x-ms-exchange-organization-scl' );

		return '' !== $scl && is_numeric( $scl ) && (int) $scl >= 5;
	}

	public static function fails_dmarc( array $email ): bool {
		$results = strtolower( WordPlus_SDK_Mail_Mime::first( (array) ( $email['headers'] ?? array() ), 'authentication-results' ) );

		return 1 === preg_match( '/\bdmarc\s*=\s*fail\b/', $results );
	}

	public static function passes_dmarc( array $email ): bool {
		$results = strtolower( WordPlus_SDK_Mail_Mime::first( (array) ( $email['headers'] ?? array() ), 'authentication-results' ) );

		return 1 === preg_match( '/\bdmarc\s*=\s*pass\b(?![\w-])/', $results );
	}

	public static function hold( array $mail, string $why ): int {
		global $wpdb;

		$mid     = Evo_Support_Mail_Log::key( (string) $mail['mid'] );
		$quiet   = $wpdb->suppress_errors();
		$address = substr( (string) $mail['from'], 0, 190 );
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			Evo_Support_Schema::table( self::TABLE ),
			array(
				'mid'          => $mid,
				'message_id'   => substr( (string) $mail['mid'], 0, 255 ),
				'address'      => Evo_Support_Stored::store( $address, self::context( $mid, 'address' ), Evo_Support_Stored::ROOMS['address'] ),
				'name'         => Evo_Support_Stored::store( (string) $mail['name'], self::context( $mid, 'name' ), Evo_Support_Stored::ROOMS['name'] ),
				'subject'      => Evo_Support_Stored::store( (string) $mail['subject'], self::context( $mid, 'subject' ), Evo_Support_Stored::ROOMS['subject'] ),
				'text'         => Evo_Support_Stored::store( mb_substr( (string) $mail['whole'], 0, self::TEXT_MAX ), self::context( $mid, 'text' ) ),
				'meta'         => '{}',
				'why'          => sanitize_key( $why ),
				'sent_at'      => Evo_Support_Time::mysql( (int) $mail['sent'] ),
				'created_at'   => Evo_Support_Time::now(),
			) + array_filter( array( 'address_hash' => Evo_Support_Stored::hash( 'address', $address ) ), 'strlen' )
		);
		$id = (int) $wpdb->insert_id;
		$wpdb->suppress_errors( $quiet );
		if ( $id <= 0 ) {
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE mid = %s', Evo_Support_Schema::table( self::TABLE ), $mid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		$kept    = array();
		$refused = array_map(
			static fn ( $name ) => array(
				'name' => (string) $name,
				'why'  => 'large',
			),
			(array) $mail['skipped']
		);
		$room    = self::files_max() - self::files_bytes();
		foreach ( array_slice( (array) $mail['files'], 0, Evo_Support_Store_Mail::MAX_FILES ) as $file ) {
			$size = strlen( (string) ( $file['data'] ?? '' ) );
			if ( $size > $room ) {
				$refused[] = array(
					'name' => (string) $file['name'],
					'why'  => 'room',
				);
				continue;
			}
			$saved = Evo_Support_Inbound::keep_file( $file, 0, 'h' . $id );
			if ( is_wp_error( $saved ) ) {
				$refused[] = array(
					'name' => (string) $file['name'],
					'why'  => Evo_Support_Inbound::refused_why( $saved ),
				);
			} else {
				$room  -= $size;
				$kept[] = (int) $saved;
			}
		}
		foreach ( array_slice( (array) $mail['files'], Evo_Support_Store_Mail::MAX_FILES ) as $file ) {
			$refused[] = array(
				'name' => (string) $file['name'],
				'why'  => 'many',
			);
		}

		$meta = array(
			'to'      => (string) $mail['to'],
			'address' => (int) ( $mail['address'] ?? Evo_Support_Addresses::MAIN ),
			'cc'      => array_values( (array) $mail['cc'] ),
			'files'   => $kept,
		) + Evo_Support_Inbound::refused_meta( $refused ) + array( 'skipped' => array() );
		$sent_by = strtolower( trim( (string) ( $mail['sent_by'] ?? '' ) ) );
		if ( is_email( $sent_by ) && strtolower( (string) $mail['from'] ) !== $sent_by ) {
			$meta['sent_by'] = $sent_by;
			if ( 'pass' === ( $mail['dmarc'] ?? '' ) ) {
				$meta['dmarc'] = 'pass';
			}
		}
		$wpdb->update( Evo_Support_Schema::table( self::TABLE ), array( 'meta' => (string) wp_json_encode( $meta ) ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		Evo_Support_Mail_Log::add( 'in', 'held', (string) $mail['mid'], 0, 0, (string) $mail['from'] );
		self::tell();

		return $id;
	}

	public static function files_max(): int {
		return max( 0, (int) apply_filters( 'evo_support_held_mail_bytes', self::FILES_MAX ) );
	}

	private static function files_bytes(): int {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(size), 0) FROM %i WHERE conversation = 0 AND who LIKE %s', Evo_Support_Schema::table( 'files' ), 'h%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	private static function tell(): void {
		Evo_Support_Events::add( 'team', 'held_mail', array( 'count' => self::count() ) );
	}

	public static function find( int $id ): ?array {
		global $wpdb;

		$table = Evo_Support_Schema::table( self::TABLE );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $row ? self::typed( $row ) : null;
	}

	public static function count(): int {
		global $wpdb;

		$table = Evo_Support_Schema::table( self::TABLE );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i", $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function listed( int $before = 0, int $limit = self::PAGE ): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( self::TABLE );
		$limit = max( 1, min( 200, $limit ) );
		$rows  = $before > 0
			? (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE id < %d ORDER BY id DESC LIMIT %d", $table, $before, $limit ), ARRAY_A ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			: (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i ORDER BY id DESC LIMIT %d", $table, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array_map(
			static function ( $row ) {
				return self::present( self::typed( $row ) );
			},
			$rows
		);
	}

	public static function page( int $before = 0 ): array {
		$rows = self::listed( $before, self::PAGE + 1 );

		return array(
			'held' => array_slice( $rows, 0, self::PAGE ),
			'more' => count( $rows ) > self::PAGE,
		);
	}

	public static function whole( int $id ): ?array {
		$row = self::find( $id );
		if ( ! $row ) {
			return null;
		}

		$files = array();
		foreach ( array_map( 'intval', (array) ( $row['meta']['files'] ?? array() ) ) as $file ) {
			$kept = Evo_Support_Files::find( $file );
			if ( $kept ) {
				$files[] = (string) $kept['name'];
			}
		}

		return self::present( $row ) + array(
			'text'    => (string) $row['text'],
			'to'      => (string) ( $row['meta']['to'] ?? '' ),
			'cc'      => array_values( array_map( 'strval', (array) ( $row['meta']['cc'] ?? array() ) ) ),
			'sent'    => Evo_Support_Time::ms( (string) ( $row['sent_at'] ?? $row['created_at'] ) ),
			'files'   => $files,
			'skipped' => array_values( array_map( 'strval', (array) ( $row['meta']['skipped'] ?? array() ) ) ),
			'refused' => Evo_Support_Inbound::refused_of( (array) $row['meta'] ),
		);
	}

	public static function days(): int {
		$days = (int) Evo_Support_Settings::get( 'mailSpamDays' );

		return $days > 0 ? $days : self::KEEP_DAYS;
	}

	public static function present( array $row ): array {
		$who     = self::block_target( (string) $row['address'] );
		$sent_by = (string) ( $row['meta']['sent_by'] ?? '' );

		return array(
			'id'      => (int) $row['id'],
			'subject' => (string) $row['subject'],
			'from'    => (string) $row['address'],
			'name'    => (string) $row['name'],
			'why'     => (string) $row['why'],
			'words'   => self::why_words( $row ),
			'at'      => Evo_Support_Time::ms( (string) $row['created_at'] ),
			'block'   => $who,
			'blocked' => null !== self::blocked( (string) $row['address'] ),
		) + ( '' !== $sent_by ? array(
			'sentBy' => $sent_by,
			'relay'  => self::is_relay( $sent_by ),
		) : array() );
	}

	private static function why_words( array $row ): string {
		switch ( $row['why'] ) {
			case 'spam':
				return __( 'Marked as spam by your mail service', 'evo-support' );
			case 'dmarc':
				return __( 'Failed the sender check of its domain', 'evo-support' );
			case 'blocked':
				return __( 'Its sender is blocked', 'evo-support' );
			default:
				$limit = max( 1, (int) Evo_Support_Settings::get( 'mailPerHour' ) );
				/* translators: %d: how many new emails one address sent in an hour */
				return sprintf( _n( 'More than %d new email in an hour from this address', 'More than %d new emails in an hour from this address', $limit, 'evo-support' ), $limit );
		}
	}

	public static function release( int $id ) {
		$row = self::find( $id );
		if ( ! $row ) {
			return new WP_Error( 'evo_support_no_held', __( 'This email is no longer held.', 'evo-support' ), array( 'status' => 404 ) );
		}
		if ( Evo_Support_Store_Mail::blocked( (string) $row['address'] ) ) {
			return new WP_Error( 'evo_support_blocked', __( 'Its sender is a blocked visitor. Unblock them in Settings, Blocked visitors to open a ticket from it.', 'evo-support' ), array( 'status' => 409 ) );
		}

		$meta = $row['meta'];
		$sent_by = strtolower( (string) ( $meta['sent_by'] ?? '' ) );
		$relayed = '' !== $sent_by && 'pass' === ( $meta['dmarc'] ?? '' ) && ! self::is_relay( $sent_by ) && ! is_wp_error( self::relay( $sent_by ) );
		$opened  = Evo_Support_Store_Mail::open(
			array(
				'from'    => (string) $row['address'],
				'name'    => (string) $row['name'],
				'subject' => (string) $row['subject'],
				'whole'   => (string) $row['text'],
				'files'   => array(),
				'kept'    => array_map( 'intval', (array) ( $meta['files'] ?? array() ) ),
				'skipped' => (array) ( $meta['skipped'] ?? array() ),
				'refused' => Evo_Support_Inbound::refused_of( (array) $meta ),
				'cc'      => (array) ( $meta['cc'] ?? array() ),
				'sent_by' => $sent_by,
				'dmarc'   => (string) ( $meta['dmarc'] ?? '' ),
				'to'      => (string) ( $meta['to'] ?? Evo_Support_Settings::get( 'replyAddress' ) ),
				'address' => (int) ( $meta['address'] ?? Evo_Support_Addresses::MAIN ),
				'mid'     => (string) $row['message_id'],
				'sent'    => (int) ( Evo_Support_Time::ms( (string) ( $row['sent_at'] ?? $row['created_at'] ) ) / 1000 ),
			)
		);
		if ( is_wp_error( $opened ) ) {
			if ( $relayed ) {
				self::unrelay( $sent_by );
			}
			return $opened;
		}

		self::trust( (string) $row['address'] );
		self::unblock( (string) $row['address'] );
		self::remove( $id, false );

		return $opened;
	}

	public static function delete( int $id ): bool {
		return self::remove( $id, true );
	}

	private static function remove( int $id, bool $files ): bool {
		global $wpdb;

		$row = self::find( $id );
		if ( ! $row ) {
			return false;
		}

		if ( $files ) {
			foreach ( array_map( 'intval', (array) ( $row['meta']['files'] ?? array() ) ) as $file ) {
				$kept = Evo_Support_Files::find( $file );
				if ( $kept && 'h' . $id === (string) $kept['who'] ) {
					Evo_Support_Files::delete( $file );
				}
			}
		}

		$wpdb->delete( Evo_Support_Schema::table( self::TABLE ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		self::tell();

		return true;
	}

	public static function clean( $now = null ): void {
		global $wpdb;

		$now   = null === $now ? time() : (int) $now;
		$table = Evo_Support_Schema::table( self::TABLE );
		$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE created_at < %s LIMIT 500", $table, Evo_Support_Time::mysql( $now - self::days() * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		foreach ( (array) $ids as $id ) {
			self::remove( (int) $id, true );
		}

		Evo_Support_Conversations::clean_spam( self::days(), $now );
		Evo_Support_Forms_Part::follow_spam_days( self::days() );
	}

	public static function days_changed( $before, $after ): void {
		$was = is_array( $before ) ? (int) ( $before['mailSpamDays'] ?? 0 ) : 0;
		$now = is_array( $after ) ? (int) ( $after['mailSpamDays'] ?? 0 ) : 0;
		if ( $was !== $now ) {
			Evo_Support_Forms_Part::follow_spam_days( self::days() );
		}
	}

	public static function block_target( string $address ): string {
		$address = strtolower( trim( $address ) );
		$domain  = substr( (string) strrchr( $address, '@' ), 1 );
		$own     = array_merge(
			Evo_Support_Addresses::domains(),
			array( strtolower( (string) preg_replace( '/^www\./i', '', Evo_Support_Mail::host() ) ) )
		);

		return '' === $domain || in_array( $domain, self::SHARED, true ) || in_array( $domain, $own, true ) ? $address : $domain;
	}

	public static function blocked( string $address, bool $as_from = false ): ?array {
		$address = strtolower( trim( $address ) );
		$domain  = substr( (string) strrchr( $address, '@' ), 1 );
		if ( '' === $domain ) {
			return null;
		}

		foreach ( self::list( self::BLOCKED ) as $entry ) {
			if ( $as_from && ! empty( $entry['sender'] ) ) {
				continue;
			}
			if ( self::covers( (string) $entry['who'], $address ) ) {
				return $entry;
			}
		}

		return null;
	}

	private static function covers( string $who, string $address ): bool {
		$domain = substr( (string) strrchr( $address, '@' ), 1 );

		return $who === $address || ( '' !== $domain && false === strpos( $who, '@' ) && ( $who === $domain || substr( $domain, -strlen( $who ) - 1 ) === '.' . $who ) );
	}

	public static function block( string $who, int $by, bool $sender = false ) {
		$who = strtolower( trim( $who ) );
		$ok  = false !== strpos( $who, '@' ) ? (bool) is_email( $who ) : 1 === preg_match( '/^(?=.{3,190}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $who );
		if ( ! $ok || Evo_Support_Store_Mail::ours( $who ) ) {
			return new WP_Error( 'evo_support_block_sender', __( 'This sender cannot be blocked.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$list = array_values(
			array_filter(
				self::list( self::BLOCKED ),
				static function ( $entry ) use ( $who ) {
					return $entry['who'] !== $who;
				}
			)
		);
		$list[] = array(
			'who' => $who,
			'by'  => $by,
			'at'  => time(),
		) + ( $sender ? array( 'sender' => true ) : array() );
		update_option( self::BLOCKED, array_slice( $list, -self::MOST ), false );
		self::unrelay( $who );

		return $who;
	}

	public static function unblock( string $who ): bool {
		$who    = strtolower( trim( $who ) );
		$before = self::list( self::BLOCKED );
		$after  = array_values(
			array_filter(
				$before,
				static function ( $entry ) use ( $who ) {
					return $entry['who'] !== $who;
				}
			)
		);

		if ( count( $after ) === count( $before ) ) {
			return false;
		}

		update_option( self::BLOCKED, $after, false );

		return true;
	}

	public static function blocked_list(): array {
		return self::shown( self::BLOCKED );
	}

	private static function shown( string $option ): array {
		$out = array();

		foreach ( array_reverse( self::list( $option ) ) as $entry ) {
			$by    = (int) $entry['by'];
			$out[] = array(
				'who'    => (string) $entry['who'],
				'by'     => $by,
				'byName' => $by > 0 ? (string) Evo_Support_Team::profile( $by )['name'] : '',
				'at'     => (int) $entry['at'] * 1000,
			);
		}

		return $out;
	}

	public static function relay( string $address ) {
		$address = strtolower( trim( $address ) );
		if ( ! is_email( $address ) || Evo_Support_Store_Mail::ours( $address ) ) {
			return new WP_Error( 'evo_support_relay', __( 'This address cannot be a trusted form. Give the email address the form sends from.', 'evo-support' ), array( 'status' => 400 ) );
		}

		if ( ! self::is_relay( $address ) ) {
			$list   = self::list( self::RELAYS );
			$list[] = array(
				'who' => $address,
				'by'  => get_current_user_id(),
				'at'  => time(),
			);
			update_option( self::RELAYS, array_slice( $list, -self::MOST ), false );
		}

		return $address;
	}

	public static function unrelay( string $who ): bool {
		$who    = strtolower( trim( $who ) );
		$before = self::list( self::RELAYS );
		$after  = array_values(
			array_filter(
				$before,
				static function ( $entry ) use ( $who ) {
					return ! self::covers( $who, (string) $entry['who'] );
				}
			)
		);

		if ( count( $after ) === count( $before ) ) {
			return false;
		}

		update_option( self::RELAYS, $after, false );

		return true;
	}

	public static function is_relay( string $address ): bool {
		$address = strtolower( trim( $address ) );

		foreach ( self::list( self::RELAYS ) as $entry ) {
			if ( '' !== $address && $entry['who'] === $address ) {
				return true;
			}
		}

		return false;
	}

	public static function relays_list(): array {
		return self::shown( self::RELAYS );
	}

	public static function trust( string $address ): void {
		$address = strtolower( trim( $address ) );
		if ( self::trusted( $address ) || ! is_email( $address ) ) {
			return;
		}

		$list   = self::list( self::TRUSTED );
		$list[] = array(
			'who' => $address,
			'by'  => get_current_user_id(),
			'at'  => time(),
		);
		update_option( self::TRUSTED, array_slice( $list, -self::MOST ), false );
	}

	public static function untrust( string $address ): void {
		$address = strtolower( trim( $address ) );
		$before  = self::list( self::TRUSTED );
		$after   = array_values(
			array_filter(
				$before,
				static function ( $entry ) use ( $address ) {
					return $entry['who'] !== $address;
				}
			)
		);

		if ( count( $after ) !== count( $before ) ) {
			update_option( self::TRUSTED, $after, false );
		}
	}

	public static function spam_sender( string $address, int $by ): string {
		$address = strtolower( trim( $address ) );
		if ( ! is_email( $address ) || Evo_Support_Store_Mail::ours( $address ) ) {
			return '';
		}

		self::untrust( $address );
		self::unrelay( $address );
		$target = self::block_target( $address );
		foreach ( self::list( self::BLOCKED ) as $entry ) {
			if ( $entry['who'] === $target && empty( $entry['sender'] ) ) {
				return $target;
			}
		}
		$who = self::block( $target, $by, true );

		return is_wp_error( $who ) ? '' : $who;
	}

	public static function not_spam_sender( string $address ): void {
		$address = strtolower( trim( $address ) );
		if ( ! is_email( $address ) ) {
			return;
		}

		self::unblock( self::block_target( $address ) );
		self::unblock( $address );
		self::trust( $address );
	}

	public static function trusted( string $address ): bool {
		$address = strtolower( trim( $address ) );

		foreach ( self::list( self::TRUSTED ) as $entry ) {
			if ( $entry['who'] === $address ) {
				return true;
			}
		}

		return false;
	}

	private static function list( string $option ): array {
		$list = get_option( $option, array() );
		$out  = array();

		foreach ( is_array( $list ) ? $list : array() as $entry ) {
			if ( is_array( $entry ) && isset( $entry['who'] ) && is_string( $entry['who'] ) ) {
				$out[] = array(
					'who' => $entry['who'],
					'by'  => (int) ( $entry['by'] ?? 0 ),
					'at'  => (int) ( $entry['at'] ?? 0 ),
				) + ( empty( $entry['sender'] ) ? array() : array( 'sender' => true ) );
			}
		}

		return $out;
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
			'/inbox/held',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_list' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				'args'                => array(
					'before' => array(
						'type'    => 'integer',
						'minimum' => 0,
						'default' => 0,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/inbox/held/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_one' ),
					'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
					'args'                => $id,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'rest_delete' ),
					'permission_callback' => array( 'Evo_Support_Rest', 'may_mark_spam' ),
					'args'                => $id,
				),
			)
		);
		register_rest_route(
			$ns,
			'/inbox/held/(?P<id>\d+)/release',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_release' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'may_mark_spam' ),
				'args'                => $id,
			)
		);
		register_rest_route(
			$ns,
			'/inbox/held/(?P<id>\d+)/block',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_block' ),
				'permission_callback' => array( __CLASS__, 'can_block' ),
				'args'                => $id,
			)
		);
		register_rest_route(
			$ns,
			'/inbox/held/(?P<id>\d+)/relay',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_trust_form' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'may_mark_spam' ),
				'args'                => $id,
			)
		);
		$who = array(
			'who' => array(
				'type'     => 'string',
				'required' => true,
			),
		);
		register_rest_route(
			$ns,
			'/settings/mail-relays',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_relays' ),
					'permission_callback' => array( 'Evo_Support_Rest', 'may_mark_spam' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_relay' ),
					'permission_callback' => array( 'Evo_Support_Rest', 'may_mark_spam' ),
					'args'                => $who,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'rest_unrelay' ),
					'permission_callback' => array( 'Evo_Support_Rest', 'may_mark_spam' ),
					'args'                => $who,
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/mail-blocked',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'rest_unblock' ),
				'permission_callback' => array( 'Evo_Support_Mail_Rest', 'can_manage' ),
				'args'                => array(
					'who' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	public static function can_block(): bool {
		return Evo_Support_Blocks::may_block( get_current_user_id() );
	}

	public static function rest_list( $request = null ): WP_REST_Response {
		$before   = $request instanceof WP_REST_Request ? max( 0, (int) $request->get_param( 'before' ) ) : 0;
		$response = new WP_REST_Response( self::page( $before ) + array( 'count' => self::count() ) );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}

	public static function rest_one( WP_REST_Request $request ) {
		$held = self::whole( (int) $request['id'] );
		if ( ! $held ) {
			return new WP_Error( 'evo_support_no_held', __( 'This email is no longer held.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$response = new WP_REST_Response( $held );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}

	public static function rest_delete( WP_REST_Request $request ) {
		if ( ! self::delete( (int) $request['id'] ) ) {
			return new WP_Error( 'evo_support_no_held', __( 'This email is no longer held.', 'evo-support' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response( array( 'count' => self::count() ) );
	}

	public static function rest_release( WP_REST_Request $request ) {
		$opened = self::release( (int) $request['id'] );
		if ( is_wp_error( $opened ) ) {
			return $opened;
		}

		return new WP_REST_Response(
			array(
				'conversation' => Evo_Support_Conversations::present_for_team( $opened['conversation'], get_current_user_id() ),
				'count'        => self::count(),
			)
		);
	}

	public static function rest_block( WP_REST_Request $request ) {
		$row = self::find( (int) $request['id'] );
		if ( ! $row ) {
			return new WP_Error( 'evo_support_no_held', __( 'This email is no longer held.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$who = self::block( self::block_target( (string) $row['address'] ), get_current_user_id() );
		if ( is_wp_error( $who ) ) {
			return $who;
		}

		self::delete( (int) $row['id'] );

		return new WP_REST_Response(
			array(
				'who'   => $who,
				'count' => self::count(),
			)
		);
	}

	public static function rest_unblock( WP_REST_Request $request ): WP_REST_Response {
		self::unblock( (string) $request->get_param( 'who' ) );

		return new WP_REST_Response( array( 'blocked' => self::blocked_list() ) );
	}

	public static function rest_trust_form( WP_REST_Request $request ) {
		$row = self::find( (int) $request['id'] );
		if ( ! $row ) {
			return new WP_Error( 'evo_support_no_held', __( 'This email is no longer held.', 'evo-support' ), array( 'status' => 404 ) );
		}
		$sent_by = (string) ( $row['meta']['sent_by'] ?? '' );
		if ( '' === $sent_by ) {
			return new WP_Error( 'evo_support_no_form', __( 'This email came from its sender alone. No form sent it for them.', 'evo-support' ), array( 'status' => 409 ) );
		}

		$who = self::relay( $sent_by );
		if ( is_wp_error( $who ) ) {
			return $who;
		}

		return new WP_REST_Response( array( 'who' => $who ) );
	}

	public static function rest_relays(): WP_REST_Response {
		return new WP_REST_Response( array( 'relays' => self::relays_list() ) );
	}

	public static function rest_relay( WP_REST_Request $request ) {
		$who = self::relay( (string) $request->get_param( 'who' ) );
		if ( is_wp_error( $who ) ) {
			return $who;
		}

		return new WP_REST_Response(
			array(
				'who'    => $who,
				'relays' => self::relays_list(),
			)
		);
	}

	public static function rest_unrelay( WP_REST_Request $request ): WP_REST_Response {
		self::unrelay( (string) $request->get_param( 'who' ) );

		return new WP_REST_Response( array( 'relays' => self::relays_list() ) );
	}

	public static function admin_data( $data, $screen ) {
		$data = (array) $data;

		if ( 'inbox' === $screen ) {
			$data['heldMail'] = array(
				'count'    => self::count(),
				'address'  => (string) Evo_Support_Settings::get( 'replyAddress' ),
				'perHour'  => max( 1, (int) Evo_Support_Settings::get( 'mailPerHour' ) ),
				'days'     => self::days(),
				'settings' => Evo_Support_Mail::settings_url( 'email' ),
				'canBlock' => self::can_block(),
			);
		}

		return $data;
	}

	public static function of_person( string $email ): array {
		global $wpdb;

		$hashes = Evo_Support_Stored::hashes( 'address', $email );
		$rows   = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE ( address = %s' . ' OR address_hash IN (' . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ')' . ' ) ORDER BY id ASC', array_merge( array( Evo_Support_Schema::table( self::TABLE ), strtolower( trim( $email ) ) ), $hashes ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array_map( array( __CLASS__, 'typed' ), $rows );
	}

	public static function erase_person( string $email ): bool {
		global $wpdb;

		$email   = strtolower( trim( $email ) );
		$removed = false;
		if ( '' === $email ) {
			return false;
		}

		foreach ( self::of_person( $email ) as $row ) {
			$removed = self::remove( (int) $row['id'], true ) || $removed;
		}

		$mail = Evo_Support_Schema::table( Evo_Support_Mail_Log::TABLE );
		list( $value, $hashes ) = Evo_Support_Mail_Log::address_match( $email );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( null === $hashes ) {
			$removed = (bool) $wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE conversation = 0 AND kind IN ('held','test') AND address = %s", $mail, $value ) ) || $removed;
		} else {
			$removed = (bool) $wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE conversation = 0 AND kind IN ('held','test') AND ( address = %s OR address_hash IN (" . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ') )', array_merge( array( $mail, $value ), $hashes ) ) ) || $removed;
		}
		// phpcs:enable

		$removed = self::unblock( $email ) || $removed;
		$removed = ( is_email( $email ) && self::unrelay( $email ) ) || $removed;
		$trusted = self::list( self::TRUSTED );
		$kept    = array_values(
			array_filter(
				$trusted,
				static function ( $entry ) use ( $email ) {
					return $entry['who'] !== $email;
				}
			)
		);
		if ( count( $kept ) !== count( $trusted ) ) {
			update_option( self::TRUSTED, $kept, false );
			$removed = true;
		}

		return $removed;
	}

	public static function uninstall(): void {
		delete_option( self::BLOCKED );
		delete_option( self::TRUSTED );
		delete_option( self::RELAYS );
	}

	private static function typed( array $row ): array {
		$row['id']   = (int) $row['id'];
		$meta        = json_decode( (string) $row['meta'], true );
		$row['meta'] = is_array( $meta ) ? $meta : array();

		foreach ( array( 'address', 'name', 'subject', 'text' ) as $field ) {
			$row[ $field ] = (string) Evo_Support_Stored::read( $row[ $field ] ?? '', self::context( (string) $row['mid'], $field ) );
		}
		unset( $row['address_hash'] );

		return $row;
	}

	public static function context( string $mid, string $field ): string {
		return Evo_Support_Stored::context( 'held:' . $mid . ':' . $field );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Held_Mail', 'init' ) );
