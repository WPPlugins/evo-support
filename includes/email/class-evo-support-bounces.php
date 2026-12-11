<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Bounces {

	public static function looks_like( array $email ): bool {
		return Evo_Support_Mail_Part::account() && WordPlus_SDK_Mail_Bounces::looks_like( $email );
	}

	public static function returned( array $ids, string $recipient, string $status, string $diagnostic, string $action, string $mid ): bool {
		$account = Evo_Support_Mail_Part::account();

		return $account && $account->bounces()->returned( $ids, $recipient, $status, $diagnostic, $action, $mid );
	}

	public static function reason( string $status, string $diagnostic ): string {
		return Evo_Support_Mail_Part::account() ? WordPlus_SDK_Mail_Bounces::reason( $status, $diagnostic ) : '';
	}

	public static function bounced( array $sent, array $info ): void {
		if ( ! empty( $info['delayed'] ) ) {
			return;
		}

		$recipient = strtolower( trim( (string) ( $info['recipient'] ?? '' ) ) );
		$own       = '' !== $recipient && strtolower( trim( (string) $sent['address'] ) ) === $recipient;
		if ( '' !== $recipient && ! $own ) {
			$conversation = Evo_Support_Conversations::find( (int) $sent['conversation'] );
			$message      = (int) $sent['message'] > 0 ? Evo_Support_Messages::find( (int) $sent['message'] ) : null;
			$copies       = $conversation ? array_merge(
				Evo_Support_Store_Mail::cc_of( $conversation ),
				Evo_Support_Store_Mail::cc_kept( $conversation ),
				(array) ( $message['meta']['cc'] ?? array() ),
				(array) ( $message['meta']['bcc'] ?? array() )
			) : array();
			if ( in_array( $recipient, array_map( 'strtolower', array_map( 'strval', $copies ) ), true ) ) {
				return;
			}
		}

		if ( 'visitor' === $sent['kind'] && $sent['message'] > 0 ) {
			self::mark( $sent, (string) $info['reason'], $own );
		} elseif ( 'closing' === $sent['kind'] && $own ) {
			self::mark_address( $sent );
		}
	}

	private static function mark( array $sent, string $reason, bool $address ): void {
		$message = Evo_Support_Messages::find( (int) $sent['message'] );
		if ( ! $message ) {
			return;
		}

		Evo_Support_Mail::update_meta(
			(int) $message['id'],
			array(
				'bounced'   => $reason,
				'bouncedTo' => (string) $sent['address'],
				'bouncedAt' => Evo_Support_Time::ms( Evo_Support_Time::now() ),
			),
			array( 'resent', 'failed' )
		);

		if ( $address ) {
			self::mark_address( $sent );
		}

		$conversation = Evo_Support_Conversations::find( (int) $message['conversation'] );
		if ( $conversation && 'open' === $conversation['status'] ) {
			Evo_Support_Conversations::update( (int) $conversation['id'], array( 'waiting' => 'team' ) );
		}
		Evo_Support_Conversations::announce( (int) $message['conversation'], 'bounced' );
	}

	private static function mark_address( array $sent ): void {
		$conversation = Evo_Support_Conversations::find( (int) $sent['conversation'] );
		$visitor      = $conversation ? Evo_Support_Visitors::find( (int) $conversation['visitor'] ) : null;

		if ( $visitor && '' !== $sent['address'] && strtolower( (string) $visitor['email'] ) === strtolower( (string) $sent['address'] ) ) {
			Evo_Support_Visitors::update( (int) $visitor['id'], array( 'email_state' => 'bounced' ) );
			Evo_Support_Events::add( 'team', 'visitor', array( 'id' => (int) $visitor['id'], 'emailState' => 'bounced' ) );
		}
	}
}
