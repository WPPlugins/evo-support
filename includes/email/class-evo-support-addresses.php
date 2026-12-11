<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Addresses {

	const OPTION = 'evo_support_addresses';

	const OPENS_OFFER = 'evo_support_opens_offer';

	const MAIN = 1;

	const API = 4;

	const WAYS = array( 'forward', 'mailbox', 'provider' );

	const MOST = 200;

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 30, 2 );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	public static function can(): bool {
		$mail = function_exists( 'wordplus_mail' ) ? wordplus_mail() : null;

		return $mail && method_exists( $mail, 'api' ) && (int) $mail->api() >= self::API;
	}

	private static function stored(): array {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		return array(
			'next' => max( 2, (int) ( $saved['next'] ?? 2 ) ),
			'list' => is_array( $saved['list'] ?? null ) ? $saved['list'] : array(),
			'main' => is_array( $saved['main'] ?? null ) ? $saved['main'] : array(),
		);
	}

	private static function put( array $stored ): void {
		update_option( self::OPTION, $stored, false );
		self::forget();
	}

	public static function forget(): void {
		if ( function_exists( 'wordplus_mail' ) && wordplus_mail() ) {
			wordplus_mail()->forget_accounts();
		}
	}

	public static function main(): array {
		$main = self::stored()['main'];

		return array(
			'id'         => self::MAIN,
			'main'       => true,
			'address'    => strtolower( trim( (string) Evo_Support_Settings::get( 'replyAddress' ) ) ),
			'website'    => self::website_key( (string) ( $main['website'] ?? Evo_Support_Websites::THIS_SITE ) ),
			'department' => (int) ( $main['department'] ?? 0 ),
			'via'        => 'mailbox' === Evo_Support_Settings::get( 'replyVia' ) ? 'mailbox' : 'provider',
			'into'       => 0,
			'host'       => (string) Evo_Support_Settings::get( 'imapHost' ),
			'port'       => (int) Evo_Support_Settings::get( 'imapPort' ),
			'tickets'    => (bool) Evo_Support_Settings::get( 'mailTickets' ),
			'since'      => Evo_Support_Store_Mail::since(),
			'taken'      => (string) Evo_Support_Settings::get( 'mailTaken' ),
			'folder'     => (string) Evo_Support_Settings::get( 'mailFolder' ),
			'from'       => (string) Evo_Support_Settings::get( 'mailFrom' ),
			'added'      => 0,
		) + self::halves( $main );
	}

	const HALVES_API = 5;

	const SEND_WAYS = array( 'site', 'mailbox', 'smtp', 'service' );

	public static function has_halves(): bool {
		$mail = function_exists( 'wordplus_mail' ) ? wordplus_mail() : null;

		return $mail && method_exists( $mail, 'api' ) && (int) $mail->api() >= self::HALVES_API;
	}

	public static function halves( array $entry ): array {
		$send = is_array( $entry['send'] ?? null ) ? $entry['send'] : array();
		$recv = is_array( $entry['receive'] ?? null ) ? $entry['receive'] : array();
		$via  = (string) ( $send['via'] ?? 'site' );
		$via  = in_array( $via, self::SEND_WAYS, true ) ? $via : 'site';
		$port = (int) ( $send['port'] ?? 0 );

		return array(
			'opens'   => ! array_key_exists( 'opens', $entry ) || ! empty( $entry['opens'] ),
			'user'    => mb_substr( sanitize_text_field( (string) ( $entry['user'] ?? '' ) ), 0, 190 ),
			'receive' => array(
				'service' => sanitize_key( (string) ( $recv['service'] ?? '' ) ),
			),
			'send'    => array(
				'via'     => $via,
				'service' => in_array( $via, array( 'smtp', 'service' ), true ) ? sanitize_key( (string) ( $send['service'] ?? '' ) ) : '',
				'host'    => 'mailbox' === $via ? strtolower( (string) preg_replace( '/[^a-z0-9.-]/i', '', (string) ( $send['host'] ?? '' ) ) ) : '',
				'port'    => 'mailbox' === $via && $port > 0 && $port < 65536 ? $port : 0,
			),
		);
	}

	private static function checked_halves( array $given, array $before ) {
		$halves = self::halves( array_merge( self::halves( $before ), array_intersect_key( $given, array_flip( array( 'opens', 'user', 'receive', 'send' ) ) ) ) );
		$id     = self::part_id( (int) ( $before['id'] ?? 0 ) );
		$via    = (string) ( $given['via'] ?? $before['via'] ?? '' );
		$part   = Evo_Support_Mail_Part::account();
		$kinds  = class_exists( 'WordPlus_SDK_Mail_Services' ) ? WordPlus_SDK_Mail_Services::KINDS : array();

		$may = static function ( string $service, string $half, ?string $kind = null ) use ( $part, $kinds, $id, $before ): bool {
			$record = $part && method_exists( $part, 'services' ) ? $part->services()->get( $service ) : null;
			if ( ! $record || empty( $kinds[ $record['kind'] ][ $half ] ) ) {
				return false;
			}
			if ( null !== $kind && ( 'smtp' === $kind ) !== ( 'smtp' === $record['kind'] ) ) {
				return false;
			}

			return $record['shared'] || $record['owner'] === $id || ( empty( $before['id'] ) && '' === $record['owner'] );
		};

		if ( '' !== $halves['receive']['service'] && ( 'provider' !== $via || ! $may( $halves['receive']['service'], 'receive' ) ) ) {
			if ( 'provider' === $via ) {
				return new WP_Error( 'evo_support_address_receive', __( 'Pick an account of a mail service that brings emails in.', 'evo-support' ), array( 'status' => 400 ) );
			}
			$halves['receive']['service'] = '';
		}

		$send = $halves['send'];
		if ( 'mailbox' === $send['via'] && ! in_array( $via, array( 'mailbox', 'forward' ), true ) ) {
			return new WP_Error( 'evo_support_address_send', __( 'Answers go out through the mailbox only for an address this site reads in a mailbox.', 'evo-support' ), array( 'status' => 400 ) );
		}
		if ( in_array( $send['via'], array( 'smtp', 'service' ), true ) && ! $may( $send['service'], 'send', 'smtp' === $send['via'] ? 'smtp' : 'api' ) ) {
			return new WP_Error( 'evo_support_address_send', __( 'Pick an account this address may send through.', 'evo-support' ), array( 'status' => 400 ) );
		}

		return $halves;
	}

	public static function others(): array {
		if ( ! self::can() ) {
			return array();
		}

		$out = array();
		foreach ( self::stored()['list'] as $id => $entry ) {
			$entry = is_array( $entry ) ? self::normalize( $entry + array( 'id' => (int) $id ) ) : null;
			if ( $entry && $entry['id'] > self::MAIN ) {
				$out[] = $entry;
			}
		}

		return $out;
	}

	public static function all(): array {
		return array_merge( array( self::main() ), self::others() );
	}

	public static function several(): bool {
		return count( self::others() ) > 0;
	}

	public static function get( int $id ): ?array {
		foreach ( self::all() as $entry ) {
			if ( (int) $entry['id'] === $id ) {
				return $entry;
			}
		}

		return null;
	}

	private static function normalize( array $entry ): ?array {
		$address = strtolower( trim( (string) ( $entry['address'] ?? '' ) ) );
		if ( ! is_email( $address ) ) {
			return null;
		}
		$via = (string) ( $entry['via'] ?? 'forward' );

		return array(
			'id'         => (int) ( $entry['id'] ?? 0 ),
			'main'       => false,
			'address'    => $address,
			'website'    => self::website_key( (string) ( $entry['website'] ?? Evo_Support_Websites::THIS_SITE ) ),
			'department' => max( 0, (int) ( $entry['department'] ?? 0 ) ),
			'via'        => in_array( $via, self::WAYS, true ) ? $via : 'forward',
			'into'       => max( 0, (int) ( $entry['into'] ?? self::MAIN ) ),
			'host'       => mb_substr( trim( sanitize_text_field( (string) ( $entry['host'] ?? '' ) ) ), 0, 190 ),
			'port'       => min( 65535, max( 1, (int) ( $entry['port'] ?? 993 ) ) ),
			'tickets'    => ! array_key_exists( 'tickets', $entry ) || ! empty( $entry['tickets'] ),
			'since'      => max( 0, (int) ( $entry['since'] ?? 0 ) ),
			'taken'      => 'folder' === ( $entry['taken'] ?? '' ) ? 'folder' : 'read',
			'folder'     => mb_substr( sanitize_text_field( (string) ( $entry['folder'] ?? '' ) ), 0, 120 ),
			'from'       => 'site' === ( $entry['from'] ?? '' ) ? 'site' : 'support',
			'added'      => max( 0, (int) ( $entry['added'] ?? 0 ) ),
		) + self::halves( $entry );
	}

	private static function website_key( string $website ): string {
		$website = sanitize_key( $website );

		return '' === $website ? Evo_Support_Websites::THIS_SITE : $website;
	}

	public static function for_part(): array {
		$out = array();
		foreach ( self::others() as $entry ) {
			$out[] = array(
				'id'      => (string) $entry['id'],
				'address' => $entry['address'],
				'via'     => $entry['via'],
				'host'    => $entry['host'],
				'port'    => $entry['port'],
				'folder'  => $entry['tickets'] && 'folder' === $entry['taken'] ? $entry['folder'] : '',
				'into'    => self::MAIN === $entry['into'] ? 'main' : (string) $entry['into'],
				'user'    => $entry['user'],
				'receive' => $entry['receive'],
				'send'    => $entry['send'],
			);
		}

		return $out;
	}

	public static function part_id( int $id ): string {
		return self::MAIN === $id || $id <= 0 ? 'main' : (string) $id;
	}

	public static function from_part( string $id ): int {
		if ( 'main' === $id || 'provider' === $id || '' === $id ) {
			return self::MAIN;
		}

		return null !== self::get( (int) $id ) ? (int) $id : 0;
	}

	public static function same( string $address, string $other ): bool {
		$address = strtolower( trim( $address ) );
		$other   = strtolower( trim( $other ) );
		$at      = strrpos( $address, '@' );

		if ( '' === $address || false === $at ) {
			return false;
		}

		return $address === $other || 1 === preg_match( '/^' . preg_quote( substr( $address, 0, $at ), '/' ) . '\+[^@]*' . preg_quote( substr( $address, $at ), '/' ) . '$/', $other );
	}

	public static function id_of( string $address ): int {
		foreach ( self::all() as $entry ) {
			if ( self::same( $entry['address'], $address ) ) {
				return (int) $entry['id'];
			}
		}

		return 0;
	}

	public static function came_to( array $recipients, string $mailbox = 'main' ): int {
		foreach ( $recipients as $recipient ) {
			$id = self::id_of( (string) $recipient );
			if ( $id > 0 ) {
				return $id;
			}
		}

		$read = self::from_part( $mailbox );

		return $read > 0 ? $read : self::MAIN;
	}

	public static function of_conversation( array $conversation ): array {
		$kept = (int) ( $conversation['mail_address'] ?? 0 );
		if ( $kept > 0 ) {
			$entry = self::get( $kept );
			if ( $entry ) {
				return $entry;
			}
		}

		$others = self::others();
		if ( empty( $others ) ) {
			return self::main();
		}

		$website    = Evo_Support_Conversations::website_of( $conversation );
		$department = (int) ( $conversation['department'] ?? 0 );
		$all        = array_merge( array( self::main() ), $others );

		foreach ( array( true, false ) as $exact ) {
			foreach ( $all as $entry ) {
				if ( $entry['website'] === $website && ( $exact ? $department > 0 && $entry['department'] === $department : 0 === $entry['department'] ) ) {
					return $entry;
				}
			}
		}

		return self::main();
	}

	public static function of_website( string $website ): ?array {
		$website = self::website_key( $website );
		$first   = null;
		foreach ( self::all() as $entry ) {
			if ( $entry['website'] !== $website ) {
				continue;
			}
			if ( 0 === $entry['department'] ) {
				return $entry;
			}
			$first = $first ?? $entry;
		}

		return $first;
	}

	public static function ours( string $address ): bool {
		$address = strtolower( trim( $address ) );
		if ( '' === $address ) {
			return false;
		}
		if ( $address === strtolower( Evo_Support_Mail_Test::site_sender() ) ) {
			return true;
		}

		return self::id_of( $address ) > 0;
	}

	public static function domains(): array {
		$out = array();
		foreach ( self::all() as $entry ) {
			$domain = strtolower( (string) substr( (string) strrchr( $entry['address'], '@' ), 1 ) );
			if ( '' !== $domain ) {
				$out[] = $domain;
			}
		}

		return array_values( array_unique( $out ) );
	}

	public static function test( int $id ): ?WordPlus_SDK_Mail_Test {
		$account = Evo_Support_Mail_Part::account();
		if ( ! $account ) {
			return null;
		}

		return self::MAIN === $id || ! self::can() ? $account->test() : $account->test( self::part_id( $id ) );
	}

	public static function sender( array $entry ): string {
		if ( 'site' !== ( $entry['send']['via'] ?? 'site' ) && self::has_halves() ) {
			return (string) $entry['address'];
		}

		$test = self::test( (int) $entry['id'] );

		return 'support' === $entry['from'] && $test && $test->passed() ? (string) $entry['address'] : '';
	}

	public static function reply_to( array $conversation ): string {
		$entry   = self::of_conversation( $conversation );
		$address = (string) $entry['address'];
		$at      = strrpos( $address, '@' );

		if ( '' === $address || false === $at ) {
			return '';
		}

		$test = self::MAIN === (int) $entry['id'] ? null : self::test( (int) $entry['id'] );
		if ( $test && false === ( $test->status()['plus'] ?? null ) ) {
			return $address;
		}

		return substr( $address, 0, $at ) . '+' . Evo_Support_Mail::key( $conversation ) . substr( $address, $at );
	}

	public static function tickets_since( int $id ): int {
		if ( self::MAIN === $id ) {
			return Evo_Support_Store_Mail::since();
		}

		$entry = self::get( $id );

		return $entry && $entry['tickets'] ? (int) $entry['since'] : 0;
	}

	public static function any_tickets(): bool {
		foreach ( self::all() as $entry ) {
			if ( self::tickets_since( (int) $entry['id'] ) > 0 ) {
				return true;
			}
		}

		return false;
	}

	public static function matching( string $search ): array {
		$search = strtolower( trim( $search ) );
		if ( false === strpos( $search, '@' ) || strlen( $search ) < 2 || ! self::several() ) {
			return array();
		}

		$out = array();
		foreach ( self::all() as $entry ) {
			if ( false !== strpos( $entry['address'], $search ) ) {
				$out[] = (int) $entry['id'];
			}
		}

		return $out;
	}

	public static function short( string $address ): string {
		$domain = strtolower( (string) substr( (string) strrchr( $address, '@' ), 1 ) );
		$main   = strtolower( (string) substr( (string) strrchr( self::main()['address'], '@' ), 1 ) );
		$site   = strtolower( (string) preg_replace( '/^www\./i', '', Evo_Support_Mail::host() ) );

		return '' !== $domain && ( $domain === $main || $domain === $site ) ? (string) strstr( $address, '@', true ) . '@' : $address;
	}

	public static function refused( string $address, int $except = 0 ): string {
		$address = strtolower( trim( $address ) );
		if ( ! is_email( $address ) ) {
			return __( 'Check the email address.', 'evo-support' );
		}

		foreach ( self::all() as $entry ) {
			if ( (int) $entry['id'] === $except || '' === $entry['address'] ) {
				continue;
			}
			if ( $entry['address'] === $address ) {
				return __( 'This address is listed already.', 'evo-support' );
			}
			if ( self::same( $entry['address'], $address ) || self::same( $address, $entry['address'] ) ) {
				/* translators: %s: an address */
				return sprintf( __( 'This is a plus address of %s, which is listed already.', 'evo-support' ), $entry['address'] );
			}
		}

		return '';
	}

	private static function fields( array $given, array $before = array() ) {
		$entry = array_merge( $before, array_intersect_key( $given, array_flip( array( 'address', 'website', 'department', 'via', 'into', 'host', 'port', 'tickets', 'taken', 'folder', 'from' ) ) ) );

		$website = self::website_key( (string) ( $entry['website'] ?? Evo_Support_Websites::THIS_SITE ) );
		if ( Evo_Support_Websites::THIS_SITE !== $website && null === Evo_Support_Websites::get( $website ) ) {
			return new WP_Error( 'evo_support_address_website', __( 'Pick a website of this site.', 'evo-support' ), array( 'status' => 400 ) );
		}
		$entry['website'] = $website;

		$department = (int) ( $entry['department'] ?? 0 );
		if ( $department > 0 && ! in_array( $department, (array) Evo_Support_Offers::get( $website )['departments'], true ) ) {
			return new WP_Error( 'evo_support_address_department', __( 'Pick a department the website offers.', 'evo-support' ), array( 'status' => 400 ) );
		}

		if ( 'forward' === ( $entry['via'] ?? 'forward' ) ) {
			$into  = (int) ( $entry['into'] ?? self::MAIN );
			$entry['into'] = self::forwardable( $into, (int) ( $before['id'] ?? 0 ) ) ? $into : self::first_mailbox( (int) ( $before['id'] ?? 0 ) );
		}

		if ( self::has_halves() && ( isset( $given['send'] ) || isset( $given['receive'] ) || isset( $given['user'] ) || isset( $given['opens'] ) || isset( $given['via'] ) ) ) {
			$halves = self::checked_halves( $given + array( 'via' => $entry['via'] ?? '' ), $before );
			if ( is_wp_error( $halves ) ) {
				return $halves;
			}
			$entry = array_merge( $entry, $halves );
		}

		return $entry;
	}

	private static function own_accounts( array $entry ): void {
		$part = Evo_Support_Mail_Part::account();
		if ( ! $part || ! method_exists( $part, 'services' ) ) {
			return;
		}

		foreach ( array( (string) ( $entry['receive']['service'] ?? '' ), (string) ( $entry['send']['service'] ?? '' ) ) as $service ) {
			$record = '' !== $service ? $part->services()->get( $service ) : null;
			if ( $record && ! $record['shared'] && '' === $record['owner'] ) {
				$part->services()->save(
					array(
						'id'    => $record['id'],
						'owner' => self::part_id( (int) $entry['id'] ),
					)
				);
			}
		}
	}

	private static function forwardable( int $into, int $except ): bool {
		$target = $into !== $except ? self::get( $into ) : null;

		return $target && 'mailbox' === $target['via'];
	}

	private static function first_mailbox( int $except ): int {
		foreach ( self::all() as $entry ) {
			if ( (int) $entry['id'] !== $except && 'mailbox' === $entry['via'] ) {
				return (int) $entry['id'];
			}
		}

		return self::MAIN;
	}

	public static function add( array $given, string $password = '' ) {
		if ( ! self::can() ) {
			return new WP_Error( 'evo_support_address_sdk', __( 'This site runs an older copy of the WordPlus SDK, which takes one address.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$refused = self::refused( (string) ( $given['address'] ?? '' ) );
		if ( '' !== $refused ) {
			return new WP_Error( 'evo_support_address', $refused, array( 'status' => 400 ) );
		}

		$stored = self::stored();
		if ( count( $stored['list'] ) >= self::MOST ) {
			return new WP_Error( 'evo_support_address_most', __( 'This site has as many addresses as it keeps.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$entry = self::fields( $given );
		if ( is_wp_error( $entry ) ) {
			return $entry;
		}

		$id                    = (int) $stored['next'];
		$entry['id']           = $id;
		$entry['added']        = time();
		$entry['tickets']      = true;
		$entry['since']        = time();
		$stored['list'][ $id ] = self::normalize( $entry );
		$stored['next']        = $id + 1;
		self::put( $stored );

		if ( 'mailbox' === ( $entry['via'] ?? '' ) && '' !== $password ) {
			self::save_password( $id, $password );
		}
		self::own_accounts( (array) self::get( $id ) );
		Evo_Support_Mailbox::schedule();

		return (array) self::get( $id );
	}

	public static function update( int $id, array $given ) {
		$stored = self::stored();

		if ( self::MAIN === $id ) {
			$entry = self::fields( array_intersect_key( $given, array_flip( array( 'website', 'department', 'opens', 'user', 'receive', 'send' ) ) ), self::main() );
			if ( is_wp_error( $entry ) ) {
				return $entry;
			}
			$stored['main'] = array_merge(
				$stored['main'],
				array(
					'website'    => $entry['website'],
					'department' => (int) $entry['department'],
				),
				array_intersect_key( self::halves( $entry ), array_flip( array( 'opens', 'user', 'receive', 'send' ) ) )
			);
			self::put( $stored );
			self::own_accounts( self::main() );

			return self::main();
		}

		$before = $stored['list'][ $id ] ?? null;
		if ( ! is_array( $before ) ) {
			return self::missing();
		}

		if ( isset( $given['address'] ) ) {
			$refused = self::refused( (string) $given['address'], $id );
			if ( '' !== $refused ) {
				return new WP_Error( 'evo_support_address', $refused, array( 'status' => 400 ) );
			}
		}

		$entry = self::fields( $given, $before + array( 'id' => $id ) );
		if ( is_wp_error( $entry ) ) {
			return $entry;
		}

		$was = ! empty( $before['tickets'] );
		$now = ! empty( $entry['tickets'] );
		if ( $now && ! $was ) {
			$entry['since'] = time();
		} elseif ( ! $now ) {
			$entry['since'] = 0;
		}

		$stored['list'][ $id ] = self::normalize( $entry );
		self::put( $stored );
		Evo_Support_Mailbox::schedule();

		return (array) self::get( $id );
	}

	public static function open_count( int $id ): int {
		global $wpdb;

		if ( ! Evo_Support_Schema::has_step( self::STEP ) ) {
			return 0;
		}

		$table = Evo_Support_Schema::table( 'conversations' );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE mail_address = %d AND status IN ('open','held')", $table, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	const STEP = 21;

	public static function remove( int $id ) {
		global $wpdb;

		$stored = self::stored();
		if ( self::MAIN === $id ) {
			if ( count( self::others() ) > 0 ) {
				return new WP_Error( 'evo_support_address_main', __( 'Remove the other addresses first. This one is the first address, which the others fall back to.', 'evo-support' ), array( 'status' => 400 ) );
			}

			return self::remove_main();
		}
		if ( ! isset( $stored['list'][ $id ] ) ) {
			return self::missing();
		}

		$changed = self::open_count( $id );
		unset( $stored['list'][ $id ] );

		foreach ( $stored['list'] as $other => $entry ) {
			if ( is_array( $entry ) && 'forward' === ( $entry['via'] ?? '' ) && (int) ( $entry['into'] ?? 0 ) === $id ) {
				$stored['list'][ $other ]['into'] = self::MAIN;
			}
		}
		self::put( $stored );
		foreach ( $stored['list'] as $other => $entry ) {
			if ( is_array( $entry ) && 'forward' === ( $entry['via'] ?? '' ) && (int) ( $entry['into'] ?? 0 ) === self::MAIN && ! self::forwardable( self::MAIN, (int) $other ) ) {
				$stored['list'][ $other ]['into'] = self::first_mailbox( (int) $other );
			}
		}
		self::put( $stored );

		if ( Evo_Support_Schema::has_step( self::STEP ) ) {
			$table = Evo_Support_Schema::table( 'conversations' );
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET mail_address = 0 WHERE mail_address = %d", $table, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		self::forget_its_own( $id );
		Evo_Support_Notices::clear( Evo_Support_Mailbox::notice_of( $id ) );
		Evo_Support_Mailbox::schedule();

		return array( 'changed' => $changed );
	}

	private static function remove_main(): array {
		global $wpdb;

		$changed = self::open_count( self::MAIN );

		Evo_Support_Settings::reset( array( 'replyAddress', 'replyVia', 'imapHost', 'imapPort', 'inbound', 'mailTickets', 'mailTaken', 'mailFolder', 'mailFrom' ) );
		Evo_Support_Secrets::set( 'mailbox', '' );
		Evo_Support_Secrets::set( 'inbound', '' );
		delete_option( Evo_Support_Mailbox::STATUS );
		delete_option( Evo_Support_Mail_Test::OPTION );

		$stored         = self::stored();
		$stored['main'] = array();
		self::put( $stored );

		if ( Evo_Support_Schema::has_step( self::STEP ) ) {
			$table = Evo_Support_Schema::table( 'conversations' );
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET mail_address = 0 WHERE mail_address = %d", $table, self::MAIN ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		Evo_Support_Notices::clear( Evo_Support_Mailbox::notice_of( self::MAIN ) );
		Evo_Support_Mailbox::schedule();

		return array( 'changed' => $changed );
	}

	private static function forget_its_own( int $id ): void {
		Evo_Support_Secrets::set( 'mailbox.' . $id, '' );
		delete_option( Evo_Support_Mailbox::STATUS . '_' . $id );
		delete_option( Evo_Support_Mail_Test::OPTION . '_' . $id );
	}

	private static function save_password( int $id, string $password ): void {
		$account = Evo_Support_Mail_Part::account();
		if ( ! $account ) {
			return;
		}

		Evo_Support_Secrets::set( 'mailbox.' . $id, WordPlus_SDK_Mail_Rest::secret( $password ) );
		$mailbox = $account->mailbox( self::part_id( $id ) );
		$mailbox->reset();
		$mailbox->pin();
	}

	public static function department_removed( int $department ): int {
		$stored  = self::stored();
		$changed = 0;
		foreach ( $stored['list'] as $id => $entry ) {
			if ( is_array( $entry ) && (int) ( $entry['department'] ?? 0 ) === $department ) {
				$stored['list'][ $id ]['department'] = 0;
				++$changed;
			}
		}
		if ( (int) ( $stored['main']['department'] ?? 0 ) === $department ) {
			$stored['main']['department'] = 0;
			++$changed;
		}
		if ( $changed > 0 ) {
			self::put( $stored );
		}

		return $changed;
	}

	public static function of_department( int $department ): int {
		return count(
			array_filter(
				self::all(),
				static function ( $entry ) use ( $department ) {
					return (int) $entry['department'] === $department;
				}
			)
		);
	}

	private static function missing(): WP_Error {
		return new WP_Error( 'evo_support_address_missing', __( 'This address is not there any more.', 'evo-support' ), array( 'status' => 404 ) );
	}

	public static function routes( string $ns ): void {

		register_rest_route(
			$ns,
			'/settings/addresses/opens-offer',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_opens_offer' ),
				'permission_callback' => array( 'Evo_Support_Mail_Rest', 'can_manage' ),
				'args'                => array(
					'on' => array(
						'type'     => 'boolean',
						'required' => true,
					),
				),
			)
		);

		$fields = array(
			'address'    => array( 'type' => 'string' ),
			'website'    => array( 'type' => 'string' ),
			'department' => array( 'type' => 'integer' ),
			'via'        => array(
				'type' => 'string',
				'enum' => self::WAYS,
			),
			'into'       => array( 'type' => 'integer' ),
			'host'       => array( 'type' => 'string' ),
			'port'       => array( 'type' => 'integer' ),
			'tickets'    => array( 'type' => 'boolean' ),
			'taken'      => array(
				'type' => 'string',
				'enum' => array( 'read', 'folder' ),
			),
			'folder'     => array( 'type' => 'string' ),
			'from'       => array(
				'type' => 'string',
				'enum' => array( 'support', 'site' ),
			),
		);

		register_rest_route(
			$ns,
			'/settings/addresses',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_add' ),
				'permission_callback' => array( 'Evo_Support_Mail_Rest', 'can_manage' ),
				'args'                => $fields + array(
					'password' => array( 'type' => 'string' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/addresses/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_update' ),
					'permission_callback' => array( 'Evo_Support_Mail_Rest', 'can_manage' ),
					'args'                => $fields,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'rest_remove' ),
					'permission_callback' => array( 'Evo_Support_Mail_Rest', 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/inbox/(?P<id>\d+)/mail-address',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_pick' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				'args'                => array(
					'address' => array(
						'type'     => 'integer',
						'required' => true,
					),
				),
			)
		);
	}

	private static function given( WP_REST_Request $request ): array {
		$out = array();
		foreach ( array( 'address', 'website', 'department', 'via', 'into', 'host', 'port', 'tickets', 'taken', 'folder', 'from' ) as $key ) {
			if ( null !== $request->get_param( $key ) ) {
				$out[ $key ] = $request->get_param( $key );
			}
		}
		if ( isset( $out['address'] ) ) {
			$out['address'] = sanitize_email( (string) $out['address'] );
		}
		if ( isset( $out['website'] ) ) {
			$out['website'] = sanitize_key( (string) $out['website'] );
		}
		foreach ( array( 'receive', 'send' ) as $half ) {
			if ( is_array( $request->get_param( $half ) ) ) {
				$out[ $half ] = (array) $request->get_param( $half );
			}
		}
		if ( null !== $request->get_param( 'user' ) && is_scalar( $request->get_param( 'user' ) ) ) {
			$out['user'] = (string) $request->get_param( 'user' );
		}
		if ( null !== $request->get_param( 'opens' ) ) {
			$out['opens'] = filter_var( $request->get_param( 'opens' ), FILTER_VALIDATE_BOOLEAN );
		}

		return $out;
	}

	public static function rest_add( WP_REST_Request $request ) {
		$entry = self::add( self::given( $request ), is_scalar( $request->get_param( 'password' ) ) ? (string) $request->get_param( 'password' ) : '' );

		return is_wp_error( $entry ) ? $entry : self::answer( array( 'address' => self::shown( $entry ) ) );
	}

	public static function rest_update( WP_REST_Request $request ) {
		$entry = self::update( (int) $request['id'], self::given( $request ) );

		return is_wp_error( $entry ) ? $entry : self::answer( array( 'address' => self::shown( $entry ) ) );
	}

	public static function rest_remove( WP_REST_Request $request ) {
		$done = self::remove( (int) $request['id'] );

		return is_wp_error( $done ) ? $done : self::answer( $done );
	}

	public static function rest_pick( WP_REST_Request $request ) {
		$entry = self::get( (int) $request->get_param( 'address' ) );
		if ( ! $entry || ! Evo_Support_Schema::has_step( self::STEP ) ) {
			return self::missing();
		}

		return Evo_Support_Rest::team_act(
			$request,
			static function ( $id ) use ( $entry ) {
				$row = Evo_Support_Conversations::find( (int) $id );
				Evo_Support_Conversations::update(
					(int) $id,
					array(
						'mail_address' => (int) $entry['id'],
						'updated_at'   => $row ? (string) $row['updated_at'] : Evo_Support_Time::now(),
					)
				);
			}
		);
	}

	public static function from_line( array $conversation ): array {
		$entry = self::of_conversation( $conversation );

		return array(
			'id'      => (int) $entry['id'],
			'address' => (string) $entry['address'],
			'short'   => self::short( (string) $entry['address'] ),
		);
	}

	public static function for_team( array $conversation ): ?array {
		if ( ! self::several() ) {
			return null;
		}

		$kept = 'email' === ( $conversation['source'] ?? '' ) ? (int) ( $conversation['mail_address'] ?? 0 ) : 0;
		$to   = $kept > 0 ? self::get( $kept ) : null;

		return array(
			'to'      => $to ? (string) $to['address'] : '',
			'toShort' => $to ? self::short( (string) $to['address'] ) : '',
			'from'    => self::from_line( $conversation ),
		);
	}

	public static function reply_from( array $conversation ): array {
		$entry = self::of_conversation( $conversation );
		$sends = Evo_Support_Mail_Test::from_address( $conversation );
		$email = Evo_Support_Tickets::is_ticket( $conversation ) && 'email' === ( $conversation['source'] ?? '' );

		return array(
			'id'      => (int) $entry['id'],
			'address' => strtolower( (string) $entry['address'] ),
			'sends'   => '' !== $sends ? strtolower( $sends ) : Evo_Support_Mail_Test::site_sender(),
			'name'    => $email ? Evo_Support_Mail::site_name() : Evo_Support_Mail::site_of( $conversation ),
		);
	}

	public static function shown( array $entry ): array {
		$id      = (int) $entry['id'];
		$account = Evo_Support_Mail_Part::account();
		$part    = $account && self::can() ? $account->rest()->data( self::part_id( $id ) ) : array();
		$test    = self::test( $id );
		$website = Evo_Support_Websites::known( $entry['website'] );

		return array(
			'id'          => $id,
			'main'        => self::MAIN === $id,
			'address'     => (string) $entry['address'],
			'website'     => (string) $entry['website'],
			'websiteName' => $website ? (string) $website['name'] : Evo_Support_Mail::site_name(),
			'department'  => (int) $entry['department'],
			'via'         => (string) $entry['via'],
			'into'        => (int) $entry['into'],
			'host'        => (string) $entry['host'],
			'port'        => (int) $entry['port'],
			'tickets'     => (bool) $entry['tickets'],
			'since'       => self::tickets_since( $id ) * 1000,
			'taken'       => (string) $entry['taken'],
			'folder'      => (string) $entry['folder'],
			'from'        => (string) $entry['from'],
			'mailbox'     => (array) ( $part['mailbox'] ?? Evo_Support_Mailbox::status() ),
			'test'        => $test ? $test->status() : Evo_Support_Mail_Test::status(),
			'today'       => Evo_Support_Mail_Log::came_to_since( $id, self::today() ),
			'last'        => Evo_Support_Mail_Log::last_to( $id ) * 1000,
			'month'       => self::month_count( $id ),
			'open'        => self::open_count( $id ),
			'opens'       => (bool) $entry['opens'],
			'user'        => (string) $entry['user'],
			'receive'     => $entry['receive'],
			'send'        => $entry['send'],
			'status'      => $account && self::has_halves() ? $account->setup()->status( self::part_id( $id ) ) : null,
			'inboundUrl'  => $account && self::has_halves() && '' !== $entry['receive']['service'] ? $account->webhook()->service_url( $entry['receive']['service'] ) : '',
		);
	}

	private static function today(): string {
		return gmdate( 'Y-m-d H:i:s', ( new DateTimeImmutable( 'now', wp_timezone() ) )->setTime( 0, 0 )->getTimestamp() );
	}

	private static function month_count( int $id ): int {
		global $wpdb;

		if ( ! Evo_Support_Schema::has_step( self::STEP ) ) {
			return 0;
		}

		$table = Evo_Support_Schema::table( 'conversations' );
		$start = gmdate( 'Y-m-d H:i:s', ( new DateTimeImmutable( 'first day of this month', wp_timezone() ) )->setTime( 0, 0 )->getTimestamp() );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE mail_address = %d AND kind = 'ticket' AND created_at >= %s", $table, $id, $start ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function admin_data( $data, $screen ) {
		$data = (array) $data;

		if ( 'settings' === $screen && current_user_can( Evo_Support_Team::MANAGE ) ) {
			$data['addresses'] = array(
				'can'    => self::can(),
				'halves' => self::has_halves(),
				'opensOffer' => self::opens_offered(),
				'list'   => array_map( array( __CLASS__, 'shown' ), self::all() ),
			);
			$account = Evo_Support_Mail_Part::account();
			if ( $account && self::has_halves() ) {
				$data['mailServices'] = $account->setup()->services_data() + array( 'site' => $account->setup()->site_mail() );
			}
		}

		if ( current_user_can( Evo_Support_Team::MANAGE ) && self::has_halves() ) {
			$data['mailHeld'] = Evo_Support_Mail_Status::held();
		}

		if ( 'settings' === $screen && ! isset( $data['addresses'] ) ) {
			$data['addresses'] = array(
				'can'  => false,
				'list' => array_map(
					static function ( $entry ) {
						return array(
							'id'         => (int) $entry['id'],
							'main'       => (bool) $entry['main'],
							'address'    => (string) $entry['address'],
							'website'    => (string) $entry['website'],
							'department' => (int) $entry['department'],
						);
					},
					self::all()
				),
			);
		}

		if ( 'inbox' === $screen && self::several() ) {
			$data['addresses'] = array_map(
				static function ( $entry ) {
					return array(
						'id'      => (int) $entry['id'],
						'address' => (string) $entry['address'],
						'short'   => self::short( (string) $entry['address'] ),
						'main'    => (bool) $entry['main'],
						'website' => (string) $entry['website'],
					);
				},
				self::all()
			);
		}

		return $data;
	}

	private static function answer( array $data ): WP_REST_Response {
		$data['list'] = array_map( array( __CLASS__, 'shown' ), self::all() );
		$response     = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}

	public static function upgrade(): void {
		global $wpdb;

		$conversations = Evo_Support_Schema::table( 'conversations' );
		$log           = $wpdb->prefix . 'evo_support_' . Evo_Support_Mail_Log::TABLE;

		if ( $log !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $log ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return;
		}

		$wpdb->query( $wpdb->prepare( "UPDATE %i c SET c.mail_address = %d WHERE c.mail_address = 0 AND EXISTS ( SELECT 1 FROM %i m WHERE m.conversation = c.id )", $conversations, self::MAIN, $log ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function upgrade_halves(): void {
		$stored = self::stored();
		$offer  = false;
		$keep   = static function ( array $entry, bool $exists ) use ( &$offer ): array {
			if ( $exists && ! array_key_exists( 'opens', $entry ) ) {
				$entry['opens'] = false;
				$offer          = true;
			}

			return array_merge( $entry, self::halves( $entry ) );
		};

		$stored['main'] = $keep( $stored['main'], '' !== trim( (string) Evo_Support_Settings::get( 'replyAddress' ) ) );
		foreach ( $stored['list'] as $id => $entry ) {
			if ( is_array( $entry ) ) {
				$stored['list'][ $id ] = $keep( $entry, true );
			}
		}
		if ( $offer ) {
			update_option( self::OPENS_OFFER, 1, false );
		}

		update_option( self::OPTION, $stored, false );
		self::forget();

		$part = Evo_Support_Mail_Part::account();
		if ( $part && method_exists( $part, 'queue' ) ) {
			$part->log()->install();
			$part->queue()->maybe_install();
		}
	}

	public static function uninstall(): void {
		foreach ( array_keys( self::stored()['list'] ) as $id ) {
			self::forget_its_own( (int) $id );
		}
		delete_option( self::OPTION );
		delete_option( self::OPENS_OFFER );
	}

	public static function opens_offered(): bool {
		return (bool) get_option( self::OPENS_OFFER, false );
	}

	public static function rest_opens_offer( WP_REST_Request $request ): WP_REST_Response {
		if ( filter_var( $request->get_param( 'on' ), FILTER_VALIDATE_BOOLEAN ) ) {
			$stored                  = self::stored();
			$stored['main']['opens'] = true;
			foreach ( $stored['list'] as $id => $entry ) {
				if ( is_array( $entry ) ) {
					$stored['list'][ $id ]['opens'] = true;
				}
			}
			self::put( $stored );
		}
		delete_option( self::OPENS_OFFER );

		return self::answer( array() );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Addresses', 'init' ) );
