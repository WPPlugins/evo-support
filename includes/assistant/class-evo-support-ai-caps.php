<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_AI_Caps {

	const SITE = 'evo_support_ai_cap';

	const TOLD = 'evo_support_ai_caps_told';

	const NEAR = 0.8;

	public static function init(): void {
		add_action( 'evo_support_assistant_answered', array( __CLASS__, 'after_answer' ), 20, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'admin_notices' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	public static function month( ?int $now = null ): string {
		return (string) wp_date( 'Y-m', $now ?? time() );
	}

	public static function site_cap(): float {
		return max( 0.0, (float) get_option( self::SITE, 0 ) );
	}

	public static function save_site_cap( $cap ): float {
		$cap = is_numeric( $cap ) ? round( max( 0.0, min( 100000.0, (float) $cap ) ), 2 ) : 0.0;
		update_option( self::SITE, $cap, false );
		self::check( 0 );

		return $cap;
	}

	public static function state( float $cap, int $assistant = 0, ?int $now = null ): array {
		$usage = Evo_Support_AI_Part::usage();
		if ( $usage && method_exists( $usage, 'cap_state' ) ) {
			return (array) $usage->cap_state( $cap, $assistant, $now );
		}

		$spent = (float) Evo_Support_AI_Usage::month( '', $now, $assistant )['cost'];

		return array(
			'cap'     => $cap,
			'spent'   => round( $spent, 6 ),
			'near'    => $cap > 0 && $spent >= $cap * self::NEAR,
			'reached' => $cap > 0 && $spent >= $cap,
			'month'   => self::month( $now ),
		);
	}

	public static function capped_month( array $bot ): string {
		$cap = (float) ( $bot['cap'] ?? 0 );
		if ( $cap <= 0 ) {
			return '';
		}

		$state = self::state( $cap, (int) $bot['id'] );

		return $state['reached'] ? (string) $state['month'] : '';
	}

	public static function site_capped(): string {
		$told = self::told();

		return isset( $told['site'] ) && 'reached' === $told['site']['told'] && self::site_cap() > 0 ? (string) $told['site']['month'] : '';
	}

	public static function capped( array $card ): bool {
		$month = self::month();

		return $month === (string) ( $card['capped'] ?? '' ) || $month === self::site_capped();
	}

	public static function after_answer( $message, $conversation ): void {
		$bot = is_array( $message ) ? (int) ( $message['author'] ?? 0 ) : 0;
		self::check( $bot );
	}

	public static function check( int $assistant ): void {
		$changed = false;

		if ( $assistant > 0 ) {
			$bot = Evo_Support_Assistants::get( $assistant );
			if ( $bot && (float) $bot['cap'] > 0 ) {
				$changed = self::tell( (string) $assistant, self::state( (float) $bot['cap'], $assistant ), (string) $bot['name'] ) || $changed;
			}
		}

		if ( self::site_cap() > 0 ) {
			$changed = self::tell( 'site', self::state( self::site_cap(), 0 ), '' ) || $changed;
		} else {
			$told = self::told();
			if ( isset( $told['site'] ) ) {
				unset( $told['site'] );
				update_option( self::TOLD, $told, false );
				Evo_Support_Notices::clear( 'ai-cap-site' );
			}
		}

		if ( $changed ) {
			Evo_Support_Assistants::reindex();
		}
	}

	private static function told(): array {
		$told = get_option( self::TOLD, array() );

		return is_array( $told ) ? $told : array();
	}

	private static function tell( string $id, array $state, string $name ): bool {
		$told   = self::told();
		$before = isset( $told[ $id ] ) && $told[ $id ]['month'] === $state['month'] ? (string) $told[ $id ]['told'] : '';
		$now    = $state['reached'] ? 'reached' : ( $state['near'] ? 'near' : '' );
		$notice = 'ai-cap-' . $id;

		if ( $now === $before ) {
			return false;
		}

		if ( '' === $now ) {
			unset( $told[ $id ] );
		} else {
			$told[ $id ] = array(
				'month' => (string) $state['month'],
				'told'  => $now,
				'cap'   => (float) $state['cap'],
				'spent' => (float) $state['spent'],
				'name'  => $name,
			);
		}
		update_option( self::TOLD, $told, false );

		$words = self::words( $now, $state, $name );
		if ( 'reached' === $now ) {
			Evo_Support_Notices::set(
				$notice,
				array(
					'type'     => 'warning',
					'title'    => $words['title'],
					'text'     => $words['team'],
					'settings' => Evo_Support_AI_Notices::TAB,
				)
			);
		} else {
			Evo_Support_Notices::clear( $notice );
		}
		if ( 'near' === $now ) {
			Evo_Support_Mail::notice(
				array(
					'title'    => $words['title'],
					'text'     => $words['admin'],
					'settings' => Evo_Support_AI_Notices::TAB,
				)
			);
		}

		return true;
	}

	public static function words( string $told, array $state, string $name ): array {
		$until = (string) wp_date( 'j F', (int) strtotime( 'first day of next month 00:00', time() ) );
		$cap   = '$' . number_format( (float) $state['cap'], 2 );
		$spent = '$' . number_format( (float) $state['spent'], 2 );

		if ( 'reached' === $told ) {
			return array(
				'title' => '' !== $name
					/* translators: %s: an assistant */
					? sprintf( __( '%s reached its spend limit of the month', 'evo-support' ), $name )
					: __( 'The assistants reached the spend limit of the month', 'evo-support' ),
				'admin' => '' !== $name
					/* translators: 1: an assistant, 2: what it spent, 3: its limit, 4: a day, such as 1 December */
					? sprintf( __( '%1$s spent %2$s of its %3$s this month, so its chats go to the team until %4$s.', 'evo-support' ), $name, $spent, $cap, $until )
					/* translators: 1: what was spent, 2: the limit, 3: a day, such as 1 December */
					: sprintf( __( 'The assistants of this site spent %1$s of its %2$s this month, so every chat goes to the team until %3$s.', 'evo-support' ), $spent, $cap, $until ),
				'team'  => '' !== $name
					/* translators: 1: an assistant, 2: a day, such as 1 December */
					? sprintf( __( 'So its chats go to the team until %2$s. An administrator may raise the limit of %1$s in Settings.', 'evo-support' ), $name, $until )
					/* translators: %s: a day, such as 1 December */
					: sprintf( __( 'So every chat goes to the team until %s. An administrator may raise the limit in Settings.', 'evo-support' ), $until ),
			);
		}

		return array(
			'title' => '' !== $name
				/* translators: %s: an assistant */
				? sprintf( __( '%s nears its spend limit of the month', 'evo-support' ), $name )
				: __( 'The assistants near the spend limit of the month', 'evo-support' ),
			'admin' => '' !== $name
				/* translators: 1: an assistant, 2: what it spent, 3: its limit */
				? sprintf( __( '%1$s spent %2$s of its %3$s this month. Past it, its chats go to the team until the month ends.', 'evo-support' ), $name, $spent, $cap )
				/* translators: 1: what was spent, 2: the limit */
				: sprintf( __( 'The assistants of this site spent %1$s of its %2$s this month. Past it, every chat goes to the team until the month ends.', 'evo-support' ), $spent, $cap ),
			'team'  => '',
		);
	}

	public static function admin_notices(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$month = self::month();
		foreach ( self::told() as $told ) {
			if ( ! is_array( $told ) || (string) ( $told['month'] ?? '' ) !== $month ) {
				continue;
			}
			$words = self::words( (string) $told['told'], $told, (string) ( $told['name'] ?? '' ) );
			printf(
				'<div class="notice notice-%1$s"><p><strong>%2$s</strong> %3$s <a href="%4$s">%5$s</a></p></div>',
				'reached' === $told['told'] ? 'error' : 'warning',
				esc_html( $words['title'] ),
				esc_html( $words['admin'] ),
				esc_url( admin_url( 'admin.php?page=evo-support-settings#/bots' ) ),
				esc_html__( 'Open settings', 'evo-support' )
			);
		}
	}

	public static function present(): array {
		return array(
			'site' => self::state( self::site_cap(), 0 ),
		);
	}

	public static function uninstall(): void {
		delete_option( self::SITE );
		delete_option( self::TOLD );
		Evo_Support_Notices::clear( 'ai-cap-site' );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_AI_Caps', 'init' ) );
