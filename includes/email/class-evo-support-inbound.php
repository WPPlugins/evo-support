<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Inbound {

	const WAITED = 300;

	const MAX_FILES = 10;

	const REFUSED = array( 'kind', 'size', 'off', 'many', 'large', 'room', 'failed' );

	const TEAM_KINDS = array( 'team', 'answered', 'ticket', 'overdue', 'notice', 'form' );

	public static function take( array $email ): string {
		$account = Evo_Support_Mail_Part::account();

		return $account ? $account->receive( $email ) : 'other';
	}

	public static function handle( array $email, array $info ): string {
		$mid = (string) $info['mid'];

		if ( (int) $info['thread'] > 0 && self::answers_team( $email ) ) {
			Evo_Support_Mail_Log::add( 'in', 'toteam', $mid, 0, 0, (string) ( $email['from']['email'] ?? '' ) );
			return 'team';
		}

		$conversation = (int) $info['thread'] > 0 ? Evo_Support_Conversations::find( (int) $info['thread'] ) : null;
		$conversation = $conversation ?? Evo_Support_Store_Mail::by_number( $email );
		if ( ! $conversation ) {
			return Evo_Support_Store_Mail::take( $email, $mid, $info );
		}

		$from = (string) ( $email['from']['email'] ?? '' );

		if ( ! empty( $info['automatic'] ) ) {
			Evo_Support_Mail_Log::add( 'in', 'auto', $mid, (int) $conversation['id'], 0, $from );
			return 'auto';
		}

		$visitor = Evo_Support_Visitors::find( (int) $conversation['visitor'] );
		if ( ! $visitor ) {
			return 'other';
		}

		$whole = WordPlus_SDK_Mail_Mime::tidy( (string) ( $email['text'] ?? '' ) );
		$text  = WordPlus_SDK_Mail_Reply_Text::trim( $whole, self::reply_hints( (string) ( $email['html'] ?? '' ), (int) $conversation['id'], array( $from, Evo_Support_Store_Mail::sender( $email )['email'] ) ) );
		$files = array_slice( (array) ( $email['attachments'] ?? array() ), 0, self::MAX_FILES );

		if ( '' === $text && empty( $files ) ) {
			Evo_Support_Mail_Log::add( 'in', 'empty', $mid, (int) $conversation['id'], 0, $from );
			return 'empty';
		}

		$once = 'mail-' . substr( Evo_Support_Mail_Log::key( $mid ), 0, 32 );

		if ( Evo_Support_Blocks::of_visitor( $visitor ) || Evo_Support_Blocks::email_held( $from ) || Evo_Support_Conversations::SPAM === $conversation['status'] ) {
			$kept  = self::keep_files( $files, (int) $conversation['id'], 'v' . (int) $visitor['id'] );
			$saved = Evo_Support_Messages::hold(
				(int) $conversation['id'],
				(int) $visitor['id'],
				array(
					'text'      => '' !== $text ? $text : $whole,
					'client_id' => $once,
					'meta'      => empty( $kept ) ? array() : array( 'files' => $kept ),
				)
			);
			Evo_Support_Blocks::keep_held_files(
				$kept,
				is_wp_error( $saved ) ? $saved : array(
					'conversation' => $conversation,
					'message'      => $saved,
				)
			);
			Evo_Support_Mail_Log::add( 'in', 'held', $mid, (int) $conversation['id'], 0, $from );

			return 'held';
		}

		$conversation = self::open( $conversation, (string) ( $email['subject'] ?? '' ), $once );
		$id           = (int) $conversation['id'];
		$who          = 'v' . (int) $visitor['id'];
		$kept         = array();

		$refused = array();
		foreach ( (array) ( $email['skipped'] ?? array() ) as $name ) {
			$refused[] = array(
				'name' => (string) $name,
				'why'  => 'large',
			);
		}

		foreach ( $files as $file ) {
			$saved = self::keep_file( $file, $id, $who );
			if ( is_wp_error( $saved ) ) {
				$refused[] = array(
					'name' => (string) $file['name'],
					'why'  => self::refused_why( $saved ),
				);
			} else {
				$kept[] = (int) $saved;
			}
		}
		foreach ( array_slice( (array) ( $email['attachments'] ?? array() ), self::MAX_FILES ) as $file ) {
			$refused[] = array(
				'name' => (string) $file['name'],
				'why'  => 'many',
			);
		}

		$now  = time();
		$sent = (int) ( $email['date'] ?? 0 );
		$sent = $sent > 0 && $sent <= $now + 60 && $sent >= $now - 30 * DAY_IN_SECONDS ? min( $sent, $now ) : $now;

		Evo_Support_Messages::event(
			$id,
			'email_answer',
			array(
				'sent'   => $sent * 1000,
				'came'   => $now * 1000,
				'waited' => $now - $sent > self::WAITED,
			),
			Evo_Support_Messages::line_id( $once, 'email_answer' )
		);

		$meta = array(
			'via'   => 'email',
			'whole' => $whole,
		);
		$html = Evo_Support_Mail_Html::clean( (string) ( $email['html'] ?? '' ) );
		if ( '' !== $html ) {
			$meta['html'] = $html;
		}
		if ( ! empty( $kept ) ) {
			$meta['files'] = $kept;
		}
		$meta += self::refused_meta( $refused );
		if ( '' !== $from && strtolower( $from ) !== strtolower( (string) $visitor['email'] ) ) {
			$meta['from'] = strtolower( $from );
		}

		$message = Evo_Support_Messages::add(
			$id,
			array(
				'author_type' => 'visitor',
				'author'      => (int) $visitor['id'],
				'kind'        => 'email',
				'text'        => $text,
				'meta'        => $meta,
				'client_id'   => $once,
				'created_at'  => Evo_Support_Time::mysql( $sent ),
			)
		);

		if ( is_wp_error( $message ) ) {
			return 'other';
		}

		if ( ! empty( $message['earlier'] ) ) {
			array_map( array( 'Evo_Support_Files', 'delete' ), $kept );
			return 'duplicate';
		}

		$message = self::keep_time( $message, $sent );

		if ( ! empty( $kept ) ) {
			Evo_Support_Files::attach( $kept, (int) $message['id'] );
		}

		Evo_Support_Mail_Log::add( 'in', 'reply', $mid, $id, (int) $message['id'], $from );

		$fields = array( 'channel' => 'email' );
		Evo_Support_Conversations::update( $id, $fields );
		if ( 'bounced' === $visitor['email_state'] && strtolower( $from ) === strtolower( (string) $visitor['email'] ) ) {
			Evo_Support_Visitors::update( (int) $visitor['id'], array( 'email_state' => '' ) );
		}
		Evo_Support_Conversations::announce( $id, 'email' );

		Evo_Support_Mail::answered( Evo_Support_Conversations::find( $id ), $message );

		return 'reply';
	}

	public static function conversation( array $email ): ?array {
		$account = Evo_Support_Mail_Part::account();
		$thread  = $account ? $account->thread_of( $email ) : 0;

		return $thread > 0 ? Evo_Support_Conversations::find( $thread ) : null;
	}

	private static function answers_team( array $email ): bool {
		$ids = array_merge( (array) ( $email['in_reply_to'] ?? array() ), array_reverse( (array) ( $email['references'] ?? array() ) ) );

		foreach ( $ids as $id ) {
			$row = Evo_Support_Mail_Log::find( array( (string) $id ), 'out' );
			$out = null !== $row;
			$row = $row ?? Evo_Support_Mail_Log::find( array( (string) $id ), 'in' );
			if ( $row && (int) $row['conversation'] > 0 && Evo_Support_Mail_Part::thread_exists( (int) $row['conversation'] ) ) {
				return $out && in_array( (string) $row['kind'], self::TEAM_KINDS, true );
			}
		}

		return false;
	}

	public static function automatic( array $email ): bool {
		return Evo_Support_Mail_Part::account() && WordPlus_SDK_Mail_Bounces::automatic( $email );
	}

	private static function open( array $conversation, string $subject, string $client_id ): array {
		$conversation = Evo_Support_Conversations::back_from_deleted( $conversation );
		$after        = Evo_Support_Conversations::after_close( $conversation );

		if ( 'same' === $after ) {
			Evo_Support_Conversations::reopen( (int) $conversation['id'], 0, 'team' === Evo_Support_Settings::get( 'reopenTo' ) );
		} elseif ( 'new' === $after ) {
			$id = Evo_Support_Conversations::create(
				(int) $conversation['visitor'],
				array(
					'subject'    => (string) preg_replace( '/^((re|aw|sv|antw|vs|odp|r|ref)\s*:\s*)+/i', '', $subject ),
					'page_url'   => (string) $conversation['page_url'],
					'page_title' => (string) $conversation['page_title'],
					'client_id'  => $client_id,
				)
			);
			if ( $id > 0 ) {
				Evo_Support_Conversations::update( $id, array( 'channel' => 'email' ) );
				return Evo_Support_Conversations::find( $id );
			}

			$started = Evo_Support_Conversations::started_by( (int) $conversation['visitor'], $client_id );
			if ( $started ) {
				return $started;
			}
		}

		return Evo_Support_Conversations::find( (int) $conversation['id'] );
	}

	private static function keep_time( array $message, int $sent ): array {
		global $wpdb;

		$time = Evo_Support_Time::mysql( $sent );
		if ( $message['created_at'] === $time ) {
			return $message;
		}

		$wpdb->update( Evo_Support_Schema::table( 'messages' ), array( 'created_at' => $time ), array( 'id' => (int) $message['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$message = Evo_Support_Messages::find( (int) $message['id'] );
		$payload = Evo_Support_Messages::for_team_room( $message );
		Evo_Support_Events::add( 'team', 'message', array( 'conversation' => (int) $message['conversation'] ) + $payload );
		Evo_Support_Events::add( Evo_Support_Events::room( (int) $message['conversation'] ), 'message', Evo_Support_Messages::present( $message, false ) );

		return $message;
	}

	public static function reply_hints( string $html, int $conversation = 0, array $from = array() ): array {
		$sent = array();
		if ( $conversation > 0 ) {
			$page = Evo_Support_Messages::page( $conversation, array( 'limit' => 30 ) );
			foreach ( array_reverse( (array) ( $page['messages'] ?? array() ) ) as $message ) {
				if ( 'team' === ( $message['author']['type'] ?? '' ) && '' !== trim( (string) ( $message['text'] ?? '' ) ) ) {
					$sent[] = (string) $message['text'];
				}
				if ( count( $sent ) >= 3 ) {
					break;
				}
			}
		}

		return array(
			'html' => $html,
			'ours' => array_values( array_filter( array_map( static fn ( $entry ) => (string) $entry['address'], Evo_Support_Addresses::all() ) ) ),
			'sent' => $sent,
			'from' => array_values( array_unique( array_filter( array_map( 'strtolower', array_map( 'strval', $from ) ), 'is_email' ) ) ),
		);
	}

	public static function refused_why( WP_Error $error ): string {
		$codes = array(
			'evo_support_file_kind' => 'kind',
			'evo_support_file_size' => 'size',
			'evo_support_files_off' => 'off',
		);

		return $codes[ $error->get_error_code() ] ?? 'failed';
	}

	public static function refused_meta( array $refused ): array {
		$list = array();
		$seen = array();

		foreach ( $refused as $one ) {
			$name = (string) ( $one['name'] ?? '' );
			if ( isset( $seen[ 'n' . $name ] ) ) {
				continue;
			}
			$seen[ 'n' . $name ] = true;
			$why                 = (string) ( $one['why'] ?? '' );
			$list[]              = array(
				'name' => $name,
				'why'  => in_array( $why, self::REFUSED, true ) ? $why : '',
			);
		}

		return empty( $list ) ? array() : array(
			'skipped' => array_column( $list, 'name' ),
			'refused' => $list,
		);
	}

	public static function refused_of( array $meta ): array {
		if ( ! empty( $meta['refused'] ) && is_array( $meta['refused'] ) ) {
			$out = array();
			foreach ( $meta['refused'] as $one ) {
				if ( is_array( $one ) ) {
					$why   = (string) ( $one['why'] ?? '' );
					$out[] = array(
						'name' => (string) ( $one['name'] ?? '' ),
						'why'  => in_array( $why, self::REFUSED, true ) ? $why : '',
					);
				}
			}
			return $out;
		}

		return array_map(
			static fn ( $name ) => array(
				'name' => is_scalar( $name ) ? (string) $name : '',
				'why'  => '',
			),
			array_values( (array) ( $meta['skipped'] ?? array() ) )
		);
	}

	public static function keep_files( array $files, int $conversation, string $who ): array {
		$kept = array();

		foreach ( array_slice( $files, 0, self::MAX_FILES ) as $file ) {
			$saved = is_array( $file ) ? self::keep_file( $file, $conversation, $who ) : null;
			if ( is_int( $saved ) ) {
				$kept[] = $saved;
			}
		}

		return $kept;
	}

	public static function keep_file( array $file, int $conversation, string $who ) {
		$name = Evo_Support_Files::clean_name( (string) $file['name'] );
		$data = (string) $file['data'];

		$allowed = Evo_Support_Files::allowed( $name, strlen( $data ), false );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$temp = wp_tempnam( $name );
		if ( ! $temp || false === file_put_contents( $temp, $data ) ) {
			return new WP_Error( 'evo_support_upload', __( 'The file could not be kept. Try again.', 'evo-support' ) );
		}

		$row = Evo_Support_Files::keep_file( $temp, $name, $conversation, $who );
		if ( is_file( $temp ) ) {
			wp_delete_file( $temp );
		}

		return is_wp_error( $row ) ? $row : (int) $row['id'];
	}
}
