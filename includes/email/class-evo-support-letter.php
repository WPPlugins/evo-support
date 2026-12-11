<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Letter {

	public static function subject( array $conversation ): string {
		if ( Evo_Support_Tickets::is_ticket( $conversation ) ) {
			return Evo_Support_Ticket_Mail::subject( $conversation );
		}

		$first = self::first_words( (int) $conversation['id'] );

		return '' !== $first
			/* translators: %s: the first words the visitor wrote in the chat */
			? sprintf( _x( 'Re: %s', 'The subject of every email of a chat to its visitor', 'evo-support' ), $first )
			/* translators: %s: the name of the website */
			: sprintf( _x( 'Your chat with %s', 'The subject of every email of a chat to its visitor', 'evo-support' ), Evo_Support_Mail::site_of( $conversation ) );
	}

	public static function by_email( array $conversation ): bool {
		return 'email' === ( $conversation['source'] ?? '' );
	}

	public static function signature( array $conversation, string $member = '' ): array {
		return array(
			'type'  => 'signature',
			'lines' => array_values( array_filter( array( $member, Evo_Support_Mail::site_of( $conversation ) ), 'strlen' ) ),
		);
	}

	public static function line( array $conversation, string $member = '', string $add = '' ): ?array {
		if ( self::by_email( $conversation ) ) {
			return null;
		}

		$reply = '' !== Evo_Support_Mail::reply_to( $conversation );
		$where = self::where( $conversation );
		$color = Evo_Support_Mail::color_of( $conversation );
		$url   = Evo_Support_Mail::continue_url( $conversation );

		if ( Evo_Support_Tickets::is_ticket( $conversation ) ) {
			$number = (int) $conversation['number'];

			if ( $reply ) {
				return array(
					'type'  => 'quiet',
					'text'  => '' !== $add
						/* translators: 1: the request's number, 2: what replying does, as "Reply to this email to add something" */
						? sprintf( __( 'Request %1$d · %2$s.', 'evo-support' ), $number, $add )
						/* translators: %d: the request's number */
						: sprintf( __( 'Request %d · Reply to this email.', 'evo-support' ), $number ),
					'label' => '',
					'url'   => '',
					'color' => $color,
				);
			}

			return array(
				'type'  => 'quiet',
				/* translators: %d: the request's number. {link} stays as it is: the link to see it */
				'text'  => sprintf( __( 'Request %d · {link}.', 'evo-support' ), $number ),
				/* translators: %s: the site's address without https:// */
				'label' => sprintf( __( 'See it on %s', 'evo-support' ), $where ),
				'url'   => $url,
				'color' => $color,
			);
		}

		if ( ! $reply ) {
			$text = '{link}.';
		} elseif ( '' !== $member ) {
			/* translators: %s: the team member who answered. {link} stays as it is: the link to the chat */
			$text = sprintf( __( 'Reply to this email, or {link}. Both reach %s.', 'evo-support' ), $member );
		} else {
			/* translators: {link} stays as it is: the link to the chat */
			$text = __( 'Reply to this email, or {link}.', 'evo-support' );
		}

		return array(
			'type'  => 'quiet',
			'text'  => $text,
			'label' => $reply
				/* translators: %s: the site's address without https://, or the page of another website */
				? sprintf( _x( 'continue the chat on %s', 'The link of a chat in the line of an email to a visitor, after a comma', 'evo-support' ), $where )
				/* translators: %s: the site's address without https://, or the page of another website */
				: sprintf( _x( 'Continue the chat on %s', 'The link of a chat in the line of an email to a visitor', 'evo-support' ), $where ),
			'url'   => $url,
			'color' => $color,
		);
	}

	public static function quote( ?array $message, array $visitor, ?array $conversation = null ): ?array {
		if ( ! $message || ( $conversation && self::by_email( $conversation ) ) ) {
			return null;
		}

		$at   = (int) ( Evo_Support_Time::ms( (string) $message['created_at'] ) / 1000 );
		$day  = (string) wp_date( 'D j M', $at );
		$team = 'team' === ( $message['author_type'] ?? '' );
		$who  = $team ? Evo_Support_Mail::author_name( $message ) : Evo_Support_Visitors::name( $visitor );
		$form = is_array( $message['meta']['form'] ?? null ) ? $message['meta']['form'] : array();

		if ( ! $team && ! empty( $form['fields'] ) ) {
			return array(
				'type'   => 'answers',
				'quoted' => true,
				/* translators: 1: the visitor's name, 2: the form's name, 3: a date */
				'label'  => sprintf( _x( '%1$s sent the form %2$s on %3$s:', 'Above the answers of a form an email quotes', 'evo-support' ), $who, (string) ( $form['name'] ?? '' ), $day ),
				'rows'   => (array) $form['fields'],
			);
		}

		if ( '' === (string) $message['text'] ) {
			return null;
		}

		$time = (string) wp_date( (string) get_option( 'time_format' ), $at );

		return array(
			'type'  => 'sent',
			'label' => ! $team && 'email' !== ( $message['kind'] ?? '' )
				/* translators: 1: a date, 2: a time, 3: who wrote */
				? sprintf( _x( 'On %1$s at %2$s, %3$s wrote in the chat:', 'Above the message of a chat an email quotes', 'evo-support' ), $day, $time, $who )
				/* translators: 1: a date, 2: a time, 3: who wrote */
				: sprintf( _x( 'On %1$s at %2$s, %3$s wrote:', 'Above the email an answer quotes', 'evo-support' ), $day, $time, $who ),
			'text'  => (string) $message['text'],
		);
	}

	public static function footer( array $conversation ): ?array {
		if ( self::by_email( $conversation ) ) {
			return null;
		}

		if ( Evo_Support_Tickets::is_ticket( $conversation ) ) {
			return array(
				'type' => 'footer',
				/* translators: 1: the site's name, 2: its address without https://, 3: the request's number */
				'text' => sprintf( _x( '%1$s · %2$s. You get this email because you wrote to us about request %3$d.', 'The footer of an email to a visitor', 'evo-support' ), Evo_Support_Mail::site_of( $conversation ), self::host_of( $conversation ), (int) $conversation['number'] ),
			);
		}

		return Evo_Support_Mail::visitor_footer( Evo_Support_Mail::site_of( $conversation ), $conversation );
	}

	public static function words( array $message ): array {
		$blocks = array(
			array(
				'type' => 'text',
				'text' => (string) $message['text'],
			),
		);
		$files  = Evo_Support_Mail::files( $message );
		if ( ! empty( $files ) ) {
			$blocks[] = array(
				'type'  => 'files',
				'items' => $files,
			);
		}

		return $blocks;
	}

	private static function where( array $conversation ): string {
		if ( Evo_Support_Mail::elsewhere( $conversation ) ) {
			return rtrim( (string) preg_replace( '#^https?://|[?\#].*$#', '', Evo_Support_Mail::continue_url( $conversation ) ), '/' );
		}

		return Evo_Support_Mail::host();
	}

	private static function host_of( array $conversation ): string {
		$website = Evo_Support_Conversations::website_of( $conversation );

		return Evo_Support_Websites::THIS_SITE !== $website && null !== Evo_Support_Websites::known( $website ) ? Evo_Support_Websites::host_of( $website ) : Evo_Support_Mail::host();
	}

	private static function first_words( int $id ): string {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'messages' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$first = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE conversation = %d AND author_type = 'visitor' AND kind IN ('text','email','form') AND text <> '' ORDER BY id ASC LIMIT 1", $table, $id ) );
		$found = $first > 0 ? Evo_Support_Messages::find( $first ) : null;

		return $found ? Evo_Support_Mail::short( (string) $found['text'] ) : '';
	}
}
