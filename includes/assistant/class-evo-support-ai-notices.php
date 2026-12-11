<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_AI_Notices {

	const OPTION = 'evo_support_notices';

	const ID = 'assistant';

	const TAB = 'bots';

	const FAILURES = 'evo_support_ai_failures';

	const SHOW_AFTER = 3;

	public static function current(): ?array {
		$notices = get_option( self::OPTION, array() );

		return is_array( $notices ) && isset( $notices[ self::ID ] ) && is_array( $notices[ self::ID ] ) ? $notices[ self::ID ] : null;
	}

	public static function failed( string $provider, string $kind, string $said = '' ): void {
		$code = self::code( $kind );
		if ( '' === $code ) {
			return;
		}

		$current = self::current();

		if ( 'down' === $code && null === $current ) {
			$count = (int) get_option( self::FAILURES, 0 ) + 1;
			update_option( self::FAILURES, $count, false );
			if ( $count < self::SHOW_AFTER ) {
				return;
			}
		}
		delete_option( self::FAILURES );

		$since  = null !== $current ? (int) $current['since'] : Evo_Support_Time::ms( Evo_Support_Time::now() );
		$notice = array(
			'type'     => 'down' === $code ? 'warning' : 'error',
			'title'    => self::title( $code, $provider ),
			'text'     => self::text( $code, (int) floor( $since / 1000 ) ),
			'since'    => $since,
			'settings' => self::TAB,
		);

		if ( class_exists( 'Evo_Support_Notices' ) ) {
			Evo_Support_Notices::set( self::ID, $notice );
			return;
		}

		$notices             = get_option( self::OPTION, array() );
		$notices             = is_array( $notices ) ? $notices : array();
		$started             = ! isset( $notices[ self::ID ] );
		$notices[ self::ID ] = $notice;
		update_option( self::OPTION, $notices, false );

		Evo_Support_Events::add( 'team', 'notices', array( 'notices' => array( array( 'id' => self::ID ) + $notice ) ) );
		if ( $started ) {
			self::email( $notice, $provider, $said );
		}
	}

	public static function working(): void {
		delete_option( self::FAILURES );

		if ( null === self::current() ) {
			return;
		}

		if ( class_exists( 'Evo_Support_Notices' ) ) {
			Evo_Support_Notices::clear( self::ID );
			return;
		}

		self::clear();
		Evo_Support_Events::add( 'team', 'notices', array( 'notices' => array() ) );
	}

	public static function clear(): void {
		$notices = get_option( self::OPTION, array() );
		if ( is_array( $notices ) && isset( $notices[ self::ID ] ) ) {
			unset( $notices[ self::ID ] );
			update_option( self::OPTION, $notices, false );
		}
	}

	public static function code( string $kind ): string {
		switch ( $kind ) {
			case 'key':
			case 'model':
				return $kind;
			case 'quota':
			case 'rate':
				return 'quota';
			case 'down':
			case 'request':
				return 'down';
		}

		return '';
	}

	public static function title( string $code, string $provider ): string {
		$name = Evo_Support_AI::name( $provider );

		switch ( $code ) {
			case 'key':
				/* translators: %s: the provider, such as OpenAI */
				return sprintf( __( 'The %s key was refused', 'evo-support' ), $name );
			case 'quota':
				/* translators: %s: the provider, such as OpenAI */
				return sprintf( __( 'The %s account has no credit left or reached its limit', 'evo-support' ), $name );
			case 'model':
				/* translators: %s: the provider, such as OpenAI */
				return sprintf( __( 'The %s account does not have the model of the assistant', 'evo-support' ), $name );
		}

		/* translators: %s: the provider, such as OpenAI */
		return sprintf( __( '%s is not answering', 'evo-support' ), $name );
	}

	public static function text( string $code, int $since ): string {
		$today = wp_date( 'Y-m-d' ) === wp_date( 'Y-m-d', $since );
		$time  = (string) wp_date( $today ? (string) get_option( 'time_format', 'H:i' ) : (string) get_option( 'date_format', 'j F Y' ), $since );

		return 'down' === $code
			/* translators: %s: a time, such as 07:50 */
			? sprintf( __( 'So since %s the assistant hands new chats to the team until it answers again. Visitors see that the team will reply.', 'evo-support' ), $time )
			/* translators: %s: a time, such as 07:50 */
			: sprintf( __( 'So since %s the assistant hands every new chat to the team. Visitors see that the team will reply.', 'evo-support' ), $time );
	}

	private static function email( array $notice, string $provider, string $said ): void {
		$to = (string) get_option( 'admin_email' );
		if ( ! is_email( $to ) ) {
			return;
		}

		$site = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );

		/* translators: 1: the name of the site, 2: what went wrong */
		$subject = sprintf( __( '[%1$s] Evo Support: %2$s', 'evo-support' ), $site, $notice['title'] );
		$lines   = array( $notice['text'] );
		if ( '' !== $said ) {
			$lines[] = '';
			/* translators: 1: the provider, such as OpenAI, 2: what it said */
			$lines[] = sprintf( __( '%1$s said: %2$s', 'evo-support' ), Evo_Support_AI::name( $provider ), $said );
		}
		$lines[] = '';
		/* translators: %s: the address of the settings */
		$lines[] = sprintf( __( 'Open settings: %s', 'evo-support' ), admin_url( 'admin.php?page=evo-support-settings#' . self::TAB ) );
		$lines[] = '';
		/* translators: %s: the name of the site */
		$lines[] = sprintf( __( 'Sent once to the administrator of %s, when this started. The inbox shows it to the team until it is fixed.', 'evo-support' ), $site );

		wp_mail( $to, $subject, implode( "\n", $lines ) );
	}
}
