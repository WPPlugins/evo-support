<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Mailbox {

	const STATUS = 'evo_support_mailbox';

	const HOOK = 'evo_support_mailbox_check';

	const SCHEDULE = 'evo_support_minute';

	const EVERY = 60;

	const FOLDER = 'INBOX';

	const BATCH = 100;

	const PER_RUN = 20;

	const MAX_BYTES = 26214400;

	const PART_BYTES = 1048576;

	const FIRST_DAYS = 7;

	const UNREACHABLE_AFTER = 900;

	const NOTICE = 'mailbox';

	public static function init(): void {
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) );
		add_action( self::HOOK, array( __CLASS__, 'scheduled' ) );
		add_action( 'admin_init', array( __CLASS__, 'schedule' ) );
		foreach ( array( Evo_Support_Settings::OPTION, Evo_Support_Secrets::OPTION ) as $option ) {
			add_action( 'add_option_' . $option, array( __CLASS__, 'schedule' ) );
			add_action( 'update_option_' . $option, array( __CLASS__, 'schedule' ) );
		}
		add_action( 'evo_support_conversation_started', array( __CLASS__, 'schedule' ) );
		add_filter( 'rest_request_after_callbacks', array( __CLASS__, 'after_poll' ), 10, 3 );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
		register_deactivation_hook( EVO_SUPPORT_FILE, array( __CLASS__, 'unschedule' ) );
	}

	public static function box(): ?WordPlus_SDK_Mail_Mailbox {
		$account = Evo_Support_Mail_Part::account();

		return $account ? $account->mailbox() : null;
	}

	public static function schedules( $schedules ): array {
		$schedules                   = (array) $schedules;
		$schedules[ self::SCHEDULE ] = array(
			'interval' => self::EVERY,
			'display'  => __( 'Once a minute', 'evo-support' ),
		);

		return $schedules;
	}

	public static function schedule(): void {
		$next = wp_next_scheduled( self::HOOK );
		$need = self::needed();

		if ( $need && ! $next ) {
			wp_schedule_event( time() + self::EVERY, self::SCHEDULE, self::HOOK );
		} elseif ( ! $need && $next ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	public static function needed(): bool {
		return self::ready() || Evo_Support_Tickets::any_open();
	}

	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::HOOK );
	}

	public static function ready(): bool {
		$account = Evo_Support_Mail_Part::account();
		if ( $account && Evo_Support_Addresses::can() ) {
			return $account->any_ready();
		}

		$box = self::box();

		return $box && $box->ready();
	}

	public static function scheduled( $now = null ): void {
		if ( ! self::needed() ) {
			self::unschedule();
			return;
		}

		if ( self::due() ) {
			self::check();
		}

		self::minute( $now );
	}

	public static function minute( $now = null ): void {
		Evo_Support_Schema::maybe_install();

		if ( Evo_Support_Tickets::minute_due( is_int( $now ) ? $now : null ) ) {
			do_action( 'evo_support_minute' );
		}
	}

	public static function due(): bool {
		$account = Evo_Support_Mail_Part::account();
		if ( $account && Evo_Support_Addresses::can() ) {
			foreach ( $account->own_mailboxes() as $mailbox ) {
				if ( $mailbox->due( self::EVERY ) ) {
					return true;
				}
			}

			return false;
		}

		$box = self::box();

		return $box && $box->due( self::EVERY );
	}

	public static function after_poll( $response, $handler, $request ) {
		if ( ! $request instanceof WP_REST_Request || '/' . Evo_Support_Rest::NS . '/inbox/events' !== $request->get_route() || is_wp_error( $response ) || ! Evo_Support_Rest::is_team() ) {
			return $response;
		}

		if ( self::can_finish_early() ) {
			if ( self::due() || Evo_Support_Tickets::minute_due() ) {
				add_action( 'shutdown', array( __CLASS__, 'check_after_response' ) );
			}
		} elseif ( self::due() ) {
			$account = Evo_Support_Mail_Part::account();
			foreach ( $account && Evo_Support_Addresses::can() ? $account->own_mailboxes() : array( self::box() ) as $mailbox ) {
				if ( $mailbox && $mailbox->due( self::EVERY ) ) {
					$mailbox->spawn();
				}
			}
		}

		return $response;
	}

	public static function can_finish_early(): bool {
		return function_exists( 'fastcgi_finish_request' ) || function_exists( 'litespeed_finish_request' );
	}

	public static function check_after_response(): void {
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		} elseif ( function_exists( 'litespeed_finish_request' ) ) {
			litespeed_finish_request();
		}

		if ( self::due() ) {
			self::check();
		}

		self::minute();
	}

	public static function check(): array {
		$box     = self::box();
		$account = Evo_Support_Mail_Part::account();

		if ( $account && Evo_Support_Addresses::several() ) {
			$account->check_due( 40, 5 );

			return self::status();
		}

		return $box ? $box->check() : self::status();
	}

	public static function notice_of( int $id ): string {
		return Evo_Support_Addresses::MAIN === $id || $id <= 0 ? self::NOTICE : self::NOTICE . '_' . $id;
	}

	public static function checked( array $state, string $began, string $mailbox = 'main' ): void {
		$id     = Evo_Support_Addresses::from_part( $mailbox );
		$notice = self::notice_of( $id );

		if ( 'ok' === ( $state['state'] ?? '' ) ) {
			if ( isset( Evo_Support_Notices::all()[ $notice ] ) ) {
				Evo_Support_Notices::clear( $notice, array( 'count' => Evo_Support_Mail_Log::taken_since( $began ) ) );
			}
			return;
		}

		self::notice( $state, $id );
	}

	private static function notice( array $state, int $id = Evo_Support_Addresses::MAIN ): void {
		$since   = (int) $state['since'];
		$entry   = Evo_Support_Addresses::several() ? Evo_Support_Addresses::get( $id ) : null;
		$address = $entry ? (string) $entry['address'] : '';
		$notice  = self::notice_of( $id );
		$tickets = $entry ? Evo_Support_Addresses::tickets_since( $id ) > 0 : Evo_Support_Settings::get( 'mailTickets' );
		$text    = $tickets
			/* translators: %s: the time emails stopped coming in */
			? sprintf( __( 'So emails have not been brought in since %s. They wait in the mailbox and come in once it connects again.', 'evo-support' ), self::when( $since ) )
			/* translators: %s: the time replies stopped coming in */
			: sprintf( __( 'So replies by email have not been brought in since %s. They wait in the mailbox and come in once it connects again.', 'evo-support' ), self::when( $since ) );

		if ( 'auth' === $state['kind'] ) {
			Evo_Support_Notices::set(
				$notice,
				array(
					'type'     => 'warning',
					/* translators: %s: a support address */
					'title'    => '' !== $address ? sprintf( __( 'The mailbox of %s refused the password', 'evo-support' ), $address ) : __( 'The mailbox refused the password', 'evo-support' ),
					'text'     => $text,
					'since'    => $since * 1000,
					'settings' => 'email',
				)
			);
			return;
		}

		if ( time() - $since >= self::UNREACHABLE_AFTER ) {
			if ( '' !== $address ) {
				/* translators: %s: a support address */
				$title = 'folder' === $state['kind'] ? sprintf( __( 'The mailbox of %s has no inbox', 'evo-support' ), $address ) : sprintf( __( 'The mailbox of %s could not be reached', 'evo-support' ), $address );
			} else {
				$title = 'folder' === $state['kind'] ? __( 'The mailbox has no inbox', 'evo-support' ) : __( 'The mailbox could not be reached', 'evo-support' );
			}
			Evo_Support_Notices::set(
				$notice,
				array(
					'type'     => 'warning',
					'title'    => $title,
					'text'     => $text,
					'since'    => $since * 1000,
					'settings' => 'email',
				)
			);
		}
	}

	private static function when( int $time ): string {
		$format = (string) get_option( 'time_format' );

		if ( wp_date( 'Y-m-d', $time ) !== wp_date( 'Y-m-d' ) ) {
			$format = (string) get_option( 'date_format' ) . ' ' . $format;
		}

		return (string) wp_date( $format, $time );
	}

	public static function status(): array {
		$box = self::box();

		return $box ? $box->status() : array(
			'password' => Evo_Support_Secrets::has( 'mailbox' ),
			'status'   => 'never',
			'checked'  => 0,
			'today'    => 0,
			'news'     => 0,
			'exists'   => -1,
			'error'    => '',
		);
	}

	public static function reset(): void {
		if ( self::box() ) {
			self::box()->reset();
		}
	}

	public static function lock_name(): string {
		$box = self::box();

		return $box ? $box->lock_name() : '';
	}

	public static function uninstall(): void {
		delete_option( self::STATUS );
		self::unschedule();
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Mailbox', 'init' ) );
