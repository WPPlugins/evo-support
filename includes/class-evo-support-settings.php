<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Settings {

	const OPTION = 'evo_support_settings';

	const NOTIFICATIONS = array(
		'sound'        => true,
		'browserNotes' => true,
		'tabCount'     => true,
		'emailTeam'    => true,
		'emailReplies' => true,
		'push'         => true,
		'ticketsNew'     => true,
		'ticketsMine'    => true,
		'ticketsOverdue' => true,
	);

	const CHOICES = array(
		'corner'     => array( 'right', 'left' ),
		'scheme'     => array( 'light', 'dark' ),
		'font'       => array( 'page', 'system', 'humanist', 'geometric', 'rounded', 'serif', 'oldstyle', 'mono' ),
		'shows'    => array( 'all', 'some', 'signed' ),
		'reopen'     => array( 'same', 'new' ),
		'reopenDays' => array( '1', '3', '7', '14', '30', 'always' ),
		'reopenTo'   => array( 'member', 'team' ),
		'away'       => array( 'assistant', 'message' ),
		'consent'    => array( 'consent', 'always' ),
		'ipMode'     => array( 'keep', 'mask', 'none' ),
		'visitsKeep' => array( 'always', 'year', '90', '30' ),
		'replyVia'   => array( 'mailbox', 'webhook' ),
		'inbound'    => array( 'mailgun', 'postmark', 'sendgrid', 'ses' ),
		'mailTaken'  => array( 'read', 'folder' ),
		'mailFrom'   => array( 'support', 'site' ),
		'storage'    => array( 'site', 'storage' ),
		'keep'       => array( 'always', 'year', '90' ),
		'callWho'    => array( 'both', 'team', 'nobody' ),
		'callTake'   => array( 'members', 'everyone' ),
		'inviteOnce' => array( 'visit', 'day', 'week' ),
		'blockWho'   => array( 'members', 'admins' ),
		'blockKeep'  => array( '7', '30', '90' ),
		'dueNormal'   => array( '1d', '2d', '8h' ),
		'dueHigh'     => array( '4h', '8h', '1d' ),
		'dueUrgent'   => array( '1h', '2h', '4h' ),
		'remindAfter' => array( '3', '2', '5', 'never' ),
		'solveAfter'  => array( '7', '14', '30', 'never' ),
		'undoSend'    => array( '60', '30', '10', '120', '0' ),
	);

	const LISTS = array(
		'kinds' => array( 'pictures', 'documents', 'other' ),
	);

	public static function defaults(): array {
		return (array) apply_filters( 'evo_support_settings_defaults', self::core() );
	}

	private static function core(): array {
		return array(
			'color'         => '#2563EB',
			'icon'          => Evo_Support_Icons::DEFAULT_ICON,
			'corner'        => 'right',
			'scheme'        => 'light',
			'font'          => 'page',
			'welcome'       => '',
			'teaserOn'      => true,
			'maximizeOn'    => true,
			'popoutOn'      => true,
			'shows'         => 'all',
			'showsPages'    => '',
			'beforeForm'    => null,
			'rating'        => true,
			'reopen'        => 'same',
			'reopenDays'    => '7',
			'reopenTo'      => 'member',
			'away'          => 'assistant',
			'hoursOn'       => false,
			'hours'         => array(
				array( 'key' => 'mon', 'open' => true, 'from' => '09:00', 'to' => '18:00' ),
				array( 'key' => 'tue', 'open' => true, 'from' => '09:00', 'to' => '18:00' ),
				array( 'key' => 'wed', 'open' => true, 'from' => '09:00', 'to' => '18:00' ),
				array( 'key' => 'thu', 'open' => true, 'from' => '09:00', 'to' => '18:00' ),
				array( 'key' => 'fri', 'open' => true, 'from' => '09:00', 'to' => '18:00' ),
				array( 'key' => 'sat', 'open' => false, 'from' => '10:00', 'to' => '14:00' ),
				array( 'key' => 'sun', 'open' => false, 'from' => '10:00', 'to' => '14:00' ),
			),
			'hoursLine'     => '',
			'hoursOnline'   => true,
			'phoneWait'     => 3,
			'browsingOn'    => true,
			'consent'       => 'consent',
			'ipMode'        => 'keep',
			'botAgents'     => '',
			'visitsKeep'    => 'always',
			'geoDatabase'   => false,
			'inviteText'    => '',
			'autoInvite'    => true,
			'skipClosed'    => true,
			'inviteOnce'    => 'visit',
			'rules'         => array(),
			'blockWho'      => 'members',
			'blockKeep'     => '30',
			'ticketChats'   => true,
			'ticketNext'    => 0,
			'dueOn'         => true,
			'dueNormal'     => '1d',
			'dueHigh'       => '4h',
			'dueUrgent'     => '1h',
			'dueHours'      => true,
			'dueEmail'      => true,
			'remindAfter'   => 'never',
			'solveAfter'    => '7',
			'undoSend'      => '60',
			'requestsPage'  => true,
			'requestsAccount' => true,
			'forms'         => null,
			'turnstileSite' => '',
			'formWords'     => '',
			'notifications' => self::NOTIFICATIONS,
			'pushOn'        => true,
			'visitorSound'  => true,
			'aiTyping'      => true,
			'emailTeamOn'   => true,
			'teamAddress'   => '',
			'emailVisitors' => true,
			'emailSolved'   => false,
			'emailTold'     => false,
			'emailOutcome'  => false,
			'replyAddress'  => '',
			'replyVia'      => 'mailbox',
			'imapHost'      => '',
			'imapPort'      => 993,
			'inbound'       => 'mailgun',
			'mailTickets'   => false,
			'mailTaken'     => 'read',
			'mailFolder'    => 'Evo Support',
			'mailFrom'      => 'support',
			'mailAck'       => false,
			'mailAckText'   => '',
			'mailSpam'      => true,
			'mailDmarc'     => true,
			'mailPerHour'   => 10,
			'mailSpamDays'  => 365,
			'filesOn'       => true,
			'kinds'         => array( 'pictures', 'documents' ),
			'maxSize'       => 10,
			'storage'       => 'site',
			'keep'          => 'always',
			'callWho'       => 'both',
			'callTake'      => 'members',
			'callVideo'     => true,
			'callScreen'    => true,
			'callRing'      => true,
			'coBrowse'      => true,
			'coControl'     => true,
			'coHide'        => '',
			'helpOn'        => true,
			'helpSlug'      => 'help',
			'helpInChat'    => true,
			'wcPanel'       => true,
			'wcLookup'      => true,
			'wcProducts'    => true,
			'replies'       => array(),
		);
	}

	public static function all(): array {
		$saved = get_option( self::OPTION, array() );

		return array_merge( self::defaults(), self::moved( is_array( $saved ) ? $saved : array() ) );
	}

	private static function moved( array $saved ): array {
		if ( array_key_exists( 'before', $saved ) ) {
			if ( ! isset( $saved['beforeForm'] ) ) {
				$saved['beforeForm'] = array( 'on' => 'name-email' === $saved['before'] ) + Evo_Support_Forms::before_defaults();
			}
			unset( $saved['before'] );
		}
		if ( isset( $saved['scheme'] ) && ! in_array( (string) $saved['scheme'], self::CHOICES['scheme'], true ) ) {
			$saved['scheme'] = 'light';
		}

		return $saved;
	}

	public static function get( string $key ) {
		$all = self::all();

		return $all[ $key ] ?? null;
	}

	public static function save( array $changes ): array {
		$defaults = self::defaults();
		$saved    = get_option( self::OPTION, array() );
		$saved    = self::moved( is_array( $saved ) ? $saved : array() );

		if ( array_key_exists( 'before', $changes ) && ! array_key_exists( 'beforeForm', $changes ) ) {
			$changes['beforeForm'] = array( 'on' => 'name-email' === $changes['before'] ) + ( is_array( $saved['beforeForm'] ?? null ) ? $saved['beforeForm'] : Evo_Support_Forms::before_defaults() );
		}

		foreach ( $changes as $key => $value ) {
			if ( ! array_key_exists( $key, $defaults ) ) {
				continue;
			}

			$checked = self::check( (string) $key, $value, $defaults[ $key ] );
			if ( null !== $checked ) {
				$saved[ $key ] = $checked;
			}
		}

		update_option( self::OPTION, $saved, false );

		return self::all();
	}

	public static function reset( array $keys ): array {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		foreach ( $keys as $key ) {
			unset( $saved[ $key ] );
		}
		update_option( self::OPTION, $saved, false );

		return self::all();
	}

	public static function checked( string $key, $value ) {
		$defaults = self::defaults();

		return array_key_exists( $key, $defaults ) && 'ticketNext' !== $key ? self::check( $key, $value, $defaults[ $key ] ) : null;
	}

	private static function check( string $key, $value, $default ) {
		if ( isset( self::CHOICES[ $key ] ) ) {
			return in_array( (string) $value, self::CHOICES[ $key ], true ) ? (string) $value : null;
		}

		switch ( $key ) {
			case 'color':
				$color = sanitize_hex_color( (string) $value );
				return $color ? strtoupper( $color ) : null;
			case 'icon':
				return Evo_Support_Icons::has( $value ) ? $value : null;
			case 'hours':
				return is_array( $value ) ? self::check_hours( $value ) : null;
			case 'rules':
				return is_array( $value ) && class_exists( 'Evo_Support_Invitations' ) ? Evo_Support_Invitations::check_rules( $value ) : null;
			case 'replies':
				return is_array( $value ) && class_exists( 'Evo_Support_Replies' ) ? Evo_Support_Replies::check( $value ) : null;
			case 'forms':
				return is_array( $value ) ? Evo_Support_Forms::check( $value ) : null;
			case 'beforeForm':
				return is_array( $value ) ? Evo_Support_Forms::check_before( $value ) : null;
			case 'turnstileSite':
				$site = trim( (string) $value );
				return '' === $site || preg_match( '/^[A-Za-z0-9_-]{1,100}$/', $site ) ? $site : null;
			case 'notifications':
				if ( ! is_array( $value ) ) {
					return null;
				}
				$out = array();
				foreach ( self::NOTIFICATIONS as $name => $on ) {
					$out[ $name ] = array_key_exists( $name, $value ) ? (bool) $value[ $name ] : $on;
				}
				return $out;
			case 'teamAddress':
				$emails = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) $value ) ) ), 'is_email' );
				return implode( ', ', $emails );
			case 'replyAddress':
				$email = sanitize_email( (string) $value );
				return '' === $email || is_email( $email ) ? $email : null;
			case 'coHide':
				return sanitize_text_field( (string) $value );
			case 'formWords':
			case 'botAgents':
				return is_scalar( $value ) ? self::word_lines( (string) $value ) : null;
			case 'mailFolder':
				$folder = trim( str_replace( array( '/', '\\', '*', '%', '"' ), '', sanitize_text_field( (string) $value ) ) );
				return '' === $folder || 0 === strcasecmp( $folder, 'INBOX' ) ? null : mb_substr( $folder, 0, 100 );
			case 'mailAckText':
				return mb_substr( sanitize_textarea_field( (string) $value ), 0, 1000 );
			case 'mailPerHour':
				return is_numeric( $value ) ? max( 1, min( 1000, (int) $value ) ) : null;
			case 'mailSpamDays':
				return is_numeric( $value ) ? max( 1, min( 3650, (int) $value ) ) : null;
			case 'helpSlug':
				$slug = sanitize_title( (string) $value );
				return '' === $slug ? null : $slug;
			case 'ticketNext':
				return is_numeric( $value ) ? Evo_Support_Tickets::raise_next( (int) $value ) : null;
		}

		if ( is_bool( $default ) ) {
			return (bool) $value;
		}
		if ( is_int( $default ) ) {
			return is_numeric( $value ) ? max( 0, (int) $value ) : null;
		}
		if ( is_array( $default ) ) {
			if ( ! is_array( $value ) ) {
				return null;
			}
			$list = array_values( array_unique( array_map( 'sanitize_key', array_filter( $value, 'is_scalar' ) ) ) );
			return isset( self::LISTS[ $key ] ) ? array_values( array_intersect( $list, self::LISTS[ $key ] ) ) : $list;
		}

		return in_array( $key, array( 'welcome', 'hoursLine', 'inviteText', 'showsPages' ), true ) ? sanitize_textarea_field( (string) $value ) : sanitize_text_field( (string) $value );
	}

	public static function word_lines( string $value ): string {
		$out  = array();
		$seen = array();
		foreach ( (array) preg_split( '/\R/u', sanitize_textarea_field( $value ) ) as $line ) {
			$line = mb_substr( trim( (string) preg_replace( '/\s+/u', ' ', (string) $line ) ), 0, 200 );
			$low  = mb_strtolower( $line );
			if ( '' === $line || isset( $seen[ $low ] ) ) {
				continue;
			}
			$seen[ $low ] = true;
			$out[]        = $line;
			if ( count( $out ) >= 1000 ) {
				break;
			}
		}

		return implode( "\n", $out );
	}

	public static function check_hours( array $days ): array {
		$out = array();

		foreach ( self::defaults()['hours'] as $day ) {
			$given = array();
			foreach ( $days as $candidate ) {
				if ( is_array( $candidate ) && ( $candidate['key'] ?? '' ) === $day['key'] ) {
					$given = $candidate;
				}
			}

			$time  = static function ( $value, $fallback ) {
				return is_string( $value ) && preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $value ) ? $value : $fallback;
			};
			$out[] = array(
				'key'  => $day['key'],
				'open' => array_key_exists( 'open', $given ) ? (bool) $given['open'] : $day['open'],
				'from' => $time( $given['from'] ?? null, $day['from'] ),
				'to'   => $time( $given['to'] ?? null, $day['to'] ),
			);
		}

		return $out;
	}
}
