<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Tool_Calls {

	const STATUSES = array( 'ran', 'failed', 'waiting', 'running', 'approved', 'declined', 'expired', 'cancelled' );

	const EXPIRE = 'evo_support_tool_calls_expire';

	const MAX_RESULT = 8000;

	const PAGE = 50;

	public static function init(): void {
		add_action( self::EXPIRE, array( __CLASS__, 'expire_due' ) );
		add_action( 'evo_support_conversation_erased', array( __CLASS__, 'erase_conversation' ) );
	}

	public static function table(): string {
		return Evo_Support_Schema::table( 'tool_calls' );
	}

	public static function approvers( ?array $row, string $who = 'department' ): array {
		$members = array_map( 'intval', Evo_Support_Team::members() );
		$admins  = array_values(
			array_filter(
				$members,
				static function ( $user ) {
					return user_can( $user, 'manage_options' );
				}
			)
		);

		if ( 'admins' === $who ) {
			return $admins;
		}

		$department = (int) ( $row['department'] ?? 0 );
		if ( null === $row || $department <= 0 || ! class_exists( 'Evo_Support_Departments' ) ) {
			return $members;
		}

		$own = array_map( 'intval', Evo_Support_Departments::members( $department ) );

		return array_values( array_filter( $members, static fn( $user ) => in_array( $user, $own, true ) || in_array( $user, $admins, true ) ) );
	}

	public static function elsewhere( int $user ): array {
		if ( user_can( $user, 'manage_options' ) || ! class_exists( 'Evo_Support_Departments' ) ) {
			return array();
		}

		$ids = array();
		foreach ( Evo_Support_Departments::all() as $department ) {
			if ( ! in_array( $user, array_map( 'intval', Evo_Support_Departments::members( (int) $department['id'] ) ), true ) ) {
				$ids[] = (int) $department['id'];
			}
		}

		return $ids;
	}

	public static function may_approve( int $user, array $call ): bool {
		$row = Evo_Support_Conversations::find( (int) $call['conversation_id'] );

		return null !== $row && in_array( $user, self::approvers( $row, (string) ( $call['meta']['who'] ?? 'department' ) ), true );
	}

	private static function store() {
		return Evo_Support_AI_Part::calls();
	}

	public static function find( int $id ): ?array {
		$store = self::store();

		return $store ? $store->find( $id ) : null;
	}

	private static function typed( array $row ): array {
		return self::store()->typed( $row );
	}

	public static function meta_strings( array $meta ): array {
		$strings = array();

		if ( isset( $meta['outcome'] ) && is_string( $meta['outcome'] ) && '' !== $meta['outcome'] ) {
			$strings['outcome'] = $meta['outcome'];
		}
		foreach ( (array) ( $meta['words']['values'] ?? array() ) as $name => $value ) {
			if ( is_string( $value ) && '' !== $value ) {
				$strings[ 'values.' . $name ] = $value;
			}
		}

		return $strings;
	}

	public static function with_strings( array $meta, array $strings ): array {
		foreach ( $strings as $key => $value ) {
			if ( 'outcome' === $key ) {
				$meta['outcome'] = $value;
			} elseif ( 0 === strpos( (string) $key, 'values.' ) && is_array( $meta['words']['values'] ?? null ) ) {
				$meta['words']['values'][ substr( (string) $key, 7 ) ] = $value;
			}
		}

		return $meta;
	}

	public static function context( int $conversation, string $field ): string {
		return Evo_Support_Stored::context( 'tool:' . $conversation . ':' . $field );
	}

	public static function add( array $call ): int {
		$store = self::store();

		return $store ? $store->add( $call ) : 0;
	}

	public static function update( int $id, array $fields ): void {
		$store = self::store();

		if ( $store ) {
			$store->update( $id, $fields );
		}
	}

	public static function of_chat( int $conversation ): array {
		$store = self::store();

		return $store ? $store->of_conversation( $conversation ) : array();
	}

	public static function count_in_chat( int $conversation, int $server ): int {
		$store = self::store();

		return $store ? $store->count_in( $conversation, $server ) : 0;
	}

	public static function requests_in_chat( int $conversation, int $server ): int {
		$store = self::store();

		return $store ? $store->requests_in( $conversation, $server ) : 0;
	}

	public static function waiting_in( int $conversation ): array {
		if ( Evo_Support_Inbox_Page::has( 'waiting', (string) $conversation ) ) {
			return (array) Evo_Support_Inbox_Page::get( 'waiting', (string) $conversation );
		}
		$store = self::store();

		return $store ? $store->waiting_in( $conversation ) : array();
	}

	public static function waiting_in_many( array $conversations ): ?array {
		$store = self::store();

		return $store && method_exists( $store, 'waiting_in_many' ) ? $store->waiting_in_many( $conversations ) : null;
	}

	public static function to_approve( int $conversation, bool $admin ): ?array {
		$rows = array_values(
			array_filter(
				self::waiting_in( $conversation ),
				static function ( $call ) use ( $admin ) {
					return $admin || 'admins' !== ( $call['meta']['who'] ?? '' );
				}
			)
		);

		return empty( $rows ) ? null : array(
			'tool'  => (string) $rows[0]['tool'],
			'count' => count( $rows ),
		);
	}

	public static function decided_in( int $conversation, ?int $now = null ): ?array {
		global $wpdb;

		if ( null === $now && Evo_Support_Inbox_Page::has( 'decided', (string) $conversation ) ) {
			return Evo_Support_Inbox_Page::get( 'decided', (string) $conversation );
		}

		$table = self::table();
		$since = gmdate( 'Y-m-d H:i:s', ( $now ?? time() ) - DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT tool, status, decided_by, decided_at FROM %i WHERE conversation_id = %d AND status IN ('approved','declined','expired','cancelled','failed') AND meta LIKE %s AND decided_at >= %s AND NOT EXISTS ( SELECT 1 FROM %i w WHERE w.conversation_id = %d AND w.status IN ('waiting','running') ) ORDER BY decided_at DESC, id DESC LIMIT 1", $table, $conversation, '%"request":true%', $since, $table, $conversation ), ARRAY_A );

		return $row ? self::decided( $row ) : null;
	}

	public static function decided_many( array $conversations ): array {
		global $wpdb;

		$conversations = array_values( array_unique( array_filter( array_map( 'intval', $conversations ), static fn ( $id ) => $id > 0 ) ) );
		if ( empty( $conversations ) ) {
			return array();
		}

		$table = self::table();
		$since = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );
		$found = array_fill_keys( $conversations, null );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT t.conversation_id, t.tool, t.status, t.decided_by, t.decided_at FROM %i t WHERE t.status IN ('approved','declined','expired','cancelled','failed') AND t.meta LIKE %s AND t.decided_at >= %s AND t.conversation_id IN (" . implode( ',', array_fill( 0, count( $conversations ), '%d' ) ) . ") AND NOT EXISTS ( SELECT 1 FROM %i w WHERE w.conversation_id = t.conversation_id AND w.status IN ('waiting','running') ) ORDER BY t.decided_at DESC, t.id DESC", array_merge( array( $table, '%"request":true%', $since ), $conversations, array( $table ) ) ), ARRAY_A );
		foreach ( $rows as $row ) {
			$id = (int) $row['conversation_id'];
			if ( null === $found[ $id ] ) {
				$found[ $id ] = self::decided( $row );
			}
		}

		return $found;
	}

	private static function decided( array $row ): array {
		$by = (int) $row['decided_by'];

		return array(
			'tool'   => (string) $row['tool'],
			'status' => (string) $row['status'],
			'by'     => $by > 0 ? Evo_Support_Team::first_name( $by ) : '',
			'byId'   => $by,
			'at'     => Evo_Support_Time::ms( (string) $row['decided_at'] ),
		);
	}

	public static function untold( int $conversation ): array {
		$store = self::store();

		return $store ? $store->untold( $conversation ) : array();
	}

	public static function told( array $calls ): void {
		$store = self::store();

		if ( $store ) {
			$store->told( $calls );
		}
	}

	public static function emailed( array $call ): void {
		$now = self::find( (int) $call['id'] );

		if ( $now ) {
			self::update( (int) $now['id'], array( 'meta' => array_merge( (array) $now['meta'], array( 'emailed' => true ) ) ) );
		}
	}

	public static function approve( array $call, int $user, ?array $input = null ) {
		$store  = self::store();
		$server = Evo_Support_MCP_Servers::find( (int) $call['server_id'] );
		$tool   = $server ? ( $server['tools'][ $call['tool'] ] ?? null ) : null;

		if ( null === $store ) {
			return new WP_Error( 'evo_support_ai_unavailable', Evo_Support_AI::status()['message'], array( 'status' => 503 ) );
		}

		$done = $store->approve(
			$call,
			$user,
			$input,
			(array) ( $tool['input_schema'] ?? array() ),
			static function ( $values ) use ( $server, $tool, $call ) {
				return Evo_Support_MCP_Tools::run( $server, $tool, (string) $call['tool'], $values );
			},
			static function ( $text ) {
				return Evo_Support_MCP_Tools::clean( $text );
			}
		);

		return is_wp_error( $done ) ? self::said( $done ) : self::after_decision( (int) $call['id'], $user );
	}

	public static function decline( array $call, int $user, string $note ) {
		$done = self::store() ? self::store()->decline( $call, $user, $note ) : self::decided_already();

		return is_wp_error( $done ) ? self::said( $done ) : self::after_decision( (int) $call['id'], $user );
	}

	public static function cancel( array $call ) {
		$done = self::store() ? self::store()->end( $call, 'cancelled' ) : self::decided_already();

		return is_wp_error( $done ) ? self::said( $done ) : self::after_decision( (int) $call['id'], 0 );
	}

	public static function expire_due( $now = null ): int {
		$store = self::store();
		$done  = 0;

		foreach ( $store ? $store->due( is_numeric( $now ) ? (int) $now : time() ) : array() as $call ) {
			if ( ! is_wp_error( $store->end( $call, 'expired' ) ) ) {
				self::after_decision( (int) $call['id'], 0 );
				++$done;
			}
		}

		return $done;
	}

	public static function server_removed( array $server ): void {
		$store = self::store();
		if ( null === $store || ! method_exists( $store, 'waiting' ) ) {
			return;
		}

		foreach ( $store->waiting( (int) $server['id'] ) as $call ) {
			if ( ! is_wp_error( $store->end( $call, 'expired', __( 'Its server was removed.', 'evo-support' ) ) ) ) {
				self::after_decision( (int) $call['id'], 0 );
			}
		}
	}

	private static function said( WP_Error $error ): WP_Error {
		if ( 'wordplus_assistants_values' === $error->get_error_code() ) {
			return new WP_Error( 'evo_support_tool_values', $error->get_error_message(), array( 'status' => 400 ) );
		}

		return self::decided_already();
	}

	private static function decided_already(): WP_Error {
		return new WP_Error( 'evo_support_tool_decided', __( 'This request was decided already.', 'evo-support' ), array( 'status' => 409 ) );
	}

	private static function after_decision( int $id, int $user ): array {
		$call = (array) self::find( $id );
		$chat = (int) $call['conversation_id'];

		self::update_card( $call );

		$payload = array(
			'call'   => $id,
			'status' => (string) $call['status'],
		);
		Evo_Support_Events::add( Evo_Support_Events::room( $chat ), 'tool_decided', $payload );
		Evo_Support_Events::add( 'team', 'tool_decided', $payload + array( 'conversation' => $chat ) );

		if ( $user > 0 ) {
			Evo_Support_Messages::event(
				$chat,
				'tool_decided',
				array(
					'user'    => $user,
					'tool'    => (string) $call['tool'],
					'status'  => (string) $call['status'],
					'changed' => ! empty( $call['meta']['changed'] ),
				)
			);
		}

		Evo_Support_Conversations::announce( $chat, 'tool' );

		$row = Evo_Support_Conversations::find( $chat );

		if ( $row ) {
			if ( ! Evo_Support_Tickets::is_ticket( $row ) && 0 === (int) $row['assigned'] && empty( $row['asked_at'] ) && empty( self::waiting_in( $chat ) ) && 'team' === $row['waiting'] ) {
				Evo_Support_Conversations::update( $chat, array( 'waiting' => 'visitor' ) );
			}

			if ( class_exists( 'Evo_Support_Assistant' ) && Evo_Support_Assistant::answers( $row ) ) {
				Evo_Support_Assistant::later( $chat, 0 );
			} else {
				if ( Evo_Support_Mail::tool_outcome( $call, '' ) ) {
					self::emailed( $call );
				}
				self::told( array( (array) self::find( $id ) ) );
			}
		}

		return (array) self::find( $id );
	}

	public static function update_card( array $call ): void {
		$card = (int) ( $call['meta']['card'] ?? 0 );

		if ( $card > 0 ) {
			Evo_Support_Messages::set_meta( $card, array( 'call' => self::card( $call ) ) );
		}
	}

	public static function card( array $call ): array {
		$status = 'running' === $call['status'] ? 'waiting' : (string) $call['status'];
		$chat   = (int) $call['decided_by'] > 0 ? Evo_Support_Conversations::find( (int) $call['conversation_id'] ) : null;
		$member = $chat ? Evo_Support_Identities::first_name_in( (int) $call['decided_by'], $chat ) : ( (int) $call['decided_by'] > 0 ? Evo_Support_Team::first_name( (int) $call['decided_by'] ) : '' );
		$who    = (string) ( $call['meta']['approver'] ?? '' );
		$done    = (string) ( $call['meta']['words']['done'] ?? '' );
		$outcome = (string) ( $call['meta']['outcome'] ?? '' );
		/* translators: %s: what a request does once done, one word the assistant wrote, such as booked */
		$not = '' !== $done ? sprintf( __( 'Not %s', 'evo-support' ), $done ) : __( 'Not done', 'evo-support' );

		switch ( $status ) {
			case 'waiting':
				$word = __( 'Waiting for the team', 'evo-support' );
				$text = '' !== $who
					/* translators: %s: the first name of a team member */
					? sprintf( __( '%s confirms it in a few minutes. You get the answer here, and by email if you leave.', 'evo-support' ), $who )
					: __( 'The team confirms it soon. You get the answer here, and by email if you leave.', 'evo-support' );
				break;
			case 'approved':
				if ( '' !== $done ) {
					$word = '' !== $member
						/* translators: 1: what a request does once done, such as booked, 2: the first name of a team member */
						? sprintf( __( 'Done, %1$s by %2$s', 'evo-support' ), $done, $member )
						/* translators: %s: what a request does once done, such as booked */
						: sprintf( __( 'Done, %s', 'evo-support' ), $done );
				} else {
					/* translators: %s: the first name of a team member */
					$word = '' !== $member ? sprintf( __( 'Done, by %s', 'evo-support' ), $member ) : __( 'Done', 'evo-support' );
				}
				$text = '' !== $outcome ? $outcome : __( 'The assistant tells you the rest.', 'evo-support' );
				break;
			case 'cancelled':
				$word = __( 'You cancelled this request', 'evo-support' );
				/* translators: %s: what a request does once done, such as booked */
				$text = '' !== $done ? sprintf( __( 'Nothing was %s.', 'evo-support' ), $done ) : __( 'Nothing was done.', 'evo-support' );
				break;
			case 'expired':
				$word = $not;
				$text = __( 'Nobody of the team answered in time, so nothing was done.', 'evo-support' );
				break;
			case 'failed':
				$word = $not;
				$text = __( 'It could not be done, and the team knows why.', 'evo-support' );
				break;
			default:
				$word = $not;
				$text = '' !== $member
					/* translators: %s: the first name of a team member */
					? sprintf( __( '%s looked at it. The assistant tells you why.', 'evo-support' ), $member )
					: __( 'The team looked at it. The assistant tells you why.', 'evo-support' );
		}

		return array(
			'id'      => (int) $call['id'],
			'line'    => (string) ( $call['meta']['line'] ?? '' ),
			'summary' => (string) ( $call['meta']['summary'] ?? '' ),
			'state'   => $status,
			'word'    => $word,
			'text'    => $text,
		);
	}

	public static function check_values( array $schema, array $values ): string {
		return Evo_Support_AI_Part::get() ? WordPlus_SDK_Assistants_Calls::check_values( $schema, $values ) : Evo_Support_AI::status()['message'];
	}

	public static function present( array $call ): array {
		$server = Evo_Support_MCP_Servers::find( (int) $call['server_id'] );
		$tool   = $server ? ( $server['tools'][ $call['tool'] ] ?? null ) : null;
		$fills  = (array) ( $call['meta']['fills'] ?? array() );
		$change = (array) ( $call['meta']['changed'] ?? array() );
		$words  = (array) ( $call['meta']['words'] ?? array() );
		$values = array();
		$schema = (array) ( $tool['input_schema']['properties'] ?? array() );

		foreach ( array_keys( $schema + (array) $call['input'] ) as $name ) {
			if ( ! array_key_exists( $name, (array) $call['input'] ) ) {
				continue;
			}
			$values[] = array(
				'name'    => (string) $name,
				'value'   => $call['input'][ $name ],
				'by'      => in_array( $name, $change, true ) ? 'member' : (string) ( $fills[ $name ] ?? 'model' ),
				'words'   => in_array( $name, $change, true ) ? '' : (string) ( $words['values'][ $name ] ?? '' ),
				'type'    => is_array( $schema[ $name ] ?? null ) ? (string) ( is_array( $schema[ $name ]['type'] ?? null ) ? '' : ( $schema[ $name ]['type'] ?? '' ) ) : '',
				'enum'    => is_array( $schema[ $name ]['enum'] ?? null ) ? array_values( (array) $schema[ $name ]['enum'] ) : null,
				'minimum' => $schema[ $name ]['minimum'] ?? null,
				'maximum' => $schema[ $name ]['maximum'] ?? null,
			);
		}

		$member = (int) $call['decided_by'];
		$who    = (string) ( $call['meta']['who'] ?? 'department' );
		$chat   = Evo_Support_Conversations::find( (int) $call['conversation_id'] );
		$place  = (int) ( $chat['department'] ?? 0 );
		$named  = $place > 0 && 'admins' !== $who && class_exists( 'Evo_Support_Departments' ) ? Evo_Support_Departments::get( $place ) : null;

		return array(
			'id'          => (int) $call['id'],
			'conversation' => (int) $call['conversation_id'],
			'message'     => (int) $call['message_id'],
			'server'      => $server ? (string) $server['name'] : (string) ( $call['meta']['server'] ?? '' ),
			'tag'         => Evo_Support_MCP_Servers::tag( $server ? (string) $server['name'] : (string) ( $call['meta']['server'] ?? '' ) ),
			'tool'        => (string) $call['tool'],
			'kind'        => $tool ? Evo_Support_MCP_Servers::kind( $tool ) : 'change',
			'request'     => ! empty( $call['meta']['request'] ),
			'status'      => (string) $call['status'],
			'ms'          => (int) $call['ms'],
			'at'          => Evo_Support_Time::ms( (string) $call['created_at'] ),
			'until'       => (int) ( $call['meta']['until'] ?? 0 ) * 1000,
			'description' => (string) ( $call['meta']['description'] ?? '' ),
			'line'        => (string) ( $call['meta']['line'] ?? '' ),
			'ask'         => (string) ( $words['ask'] ?? '' ),
			'verb'        => (string) ( $words['verb'] ?? '' ),
			'values'      => $values,
			'result'      => (string) $call['result'],
			'error'       => (string) $call['error'],
			'modelRead'   => Evo_Support_MCP_Tools::FAILED,
			'before'      => (string) ( $call['meta']['before'] ?? '' ),
			'beforeTool'  => (string) ( $call['meta']['beforeTool'] ?? '' ),
			'decidedBy'   => $member > 0 ? Evo_Support_Team::first_name( $member ) : '',
			'decidedById' => $member,
			'decidedAt'   => Evo_Support_Time::ms( (string) $call['decided_at'] ),
			'note'        => (string) $call['note'],
			'who'         => $who,
			'department'  => $named && 'chosen' === ( $named['who'] ?? '' ) ? (string) $named['name'] : '',
			'mayApprove'  => 'waiting' === $call['status'] && self::may_approve( get_current_user_id(), $call ),
			'approvers'   => array_values(
				array_map(
					array( 'Evo_Support_Team', 'first_name' ),
					array_slice( self::approvers( $chat, $who ), 0, 5 )
				)
			),
			'failures'    => self::failures( $call ),
			'sources'     => array_values( (array) ( $call['meta']['sources'] ?? array() ) ),
		);
	}

	public static function failures( array $call ): ?array {
		$state = (array) ( $call['meta']['failures'] ?? array() );

		if ( 'failed' !== $call['status'] || empty( $state['count'] ) ) {
			return null;
		}

		return array(
			'count' => (int) $state['count'],
			'since' => (int) ( $state['since'] ?? 0 ) * 1000,
			'until' => (int) ( $state['until'] ?? 0 ) * 1000,
		);
	}

	public static function side( array $row ): array {
		global $wpdb;

		$calls   = self::of_chat( (int) $row['id'] );
		$limits  = array();
		$servers = array();
		$list    = array();

		foreach ( $calls as $call ) {
			$server = (int) $call['server_id'];

			if ( ! isset( $servers[ $server ] ) ) {
				$found              = Evo_Support_MCP_Servers::find( $server );
				$servers[ $server ] = $found ? (string) $found['name'] : (string) ( $call['meta']['server'] ?? '' );
				$limits[ $server ]  = $found ? (array) $found['limits'] : Evo_Support_MCP_Servers::LIMITS;
			}

			$list[] = array(
				'id'      => (int) $call['id'],
				'tool'    => (string) $call['tool'],
				'server'  => $servers[ $server ],
				'status'  => (string) $call['status'],
				'request' => ! empty( $call['meta']['request'] ),
				'ms'      => (int) $call['ms'],
				'at'      => Evo_Support_Time::ms( (string) $call['created_at'] ),
				'by'      => (int) $call['decided_by'] > 0 ? Evo_Support_Team::first_name( (int) $call['decided_by'] ) : '',
			);
		}

		$requests = count(
			array_filter(
				$calls,
				static function ( $call ) {
					return ! empty( $call['meta']['request'] );
				}
			)
		);

		$out = array(
			'calls'    => $list,
			'count'    => count( $calls ),
			'requests' => $requests,
			'most'     => array(
				'calls' => empty( $limits ) ? (int) Evo_Support_MCP_Servers::LIMITS['calls'] : (int) max( array_column( $limits, 'calls' ) ),
				'asks'  => empty( $limits ) ? (int) Evo_Support_MCP_Servers::LIMITS['asks'] : (int) max( array_column( $limits, 'asks' ) ),
			),
		);

		if ( current_user_can( 'manage_options' ) ) {
			$table = Evo_Support_AI_Usage::table();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$sum = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS answers, SUM(cost) AS cost, SUM(cost_without) AS without_tools, SUM(tool_calls) AS calls FROM %i WHERE conversation = %d AND kind = 'answer'", $table, (int) $row['id'] ), ARRAY_A );

			$out['cost'] = array(
				'answers' => (int) ( $sum['answers'] ?? 0 ),
				'cost'    => round( (float) ( $sum['cost'] ?? 0 ), 6 ),
				'without' => round( (float) ( $sum['without_tools'] ?? 0 ), 6 ),
				'calls'   => (int) ( $sum['calls'] ?? 0 ),
			);
		}

		return $out;
	}

	public static function month_of_server( int $server ): array {
		global $wpdb;

		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS calls, SUM(status = 'failed') AS failed, SUM(meta LIKE %s) AS requests, SUM(status = 'approved') AS approved FROM %i WHERE server_id = %d AND created_at >= %s", '%"request":true%', $table, $server, Evo_Support_AI_Usage::month_start() ), ARRAY_A );

		return array(
			'calls'    => (int) ( $row['calls'] ?? 0 ),
			'failed'   => (int) ( $row['failed'] ?? 0 ),
			'requests' => (int) ( $row['requests'] ?? 0 ),
			'approved' => (int) ( $row['approved'] ?? 0 ),
		);
	}

	public static function month_of_all(): array {
		global $wpdb;

		$table = self::table();
		$since = Evo_Support_AI_Usage::month_start();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS calls, COUNT(DISTINCT assistant_id) AS assistants, SUM(status = 'failed') AS failed, SUM(meta LIKE %s) AS requests, SUM(status = 'approved') AS approved FROM %i WHERE created_at >= %s", '%"request":true%', $table, $since ), ARRAY_A );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$worst = $wpdb->get_row( $wpdb->prepare( "SELECT server_id, COUNT(*) AS failed FROM %i WHERE created_at >= %s AND status = 'failed' GROUP BY server_id ORDER BY failed DESC LIMIT 1", $table, $since ), ARRAY_A );
		$named = $worst ? Evo_Support_MCP_Servers::find( (int) $worst['server_id'] ) : null;

		return array(
			'calls'      => (int) ( $row['calls'] ?? 0 ),
			'assistants' => (int) ( $row['assistants'] ?? 0 ),
			'requests'   => (int) ( $row['requests'] ?? 0 ),
			'approved'   => (int) ( $row['approved'] ?? 0 ),
			'failed'     => (int) ( $row['failed'] ?? 0 ),
			'worst'      => $named ? array(
				'name'   => (string) $named['name'],
				'failed' => (int) $worst['failed'],
			) : null,
		);
	}

	public static function of_server( int $server, int $page = 1 ): array {
		global $wpdb;

		$table = self::table();
		$page  = max( 1, $page );
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE server_id = %d", $table, $server ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE server_id = %d ORDER BY id DESC LIMIT %d OFFSET %d", $table, $server, self::PAGE, ( $page - 1 ) * self::PAGE ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$out   = array();

		foreach ( array_map( array( __CLASS__, 'typed' ), (array) $rows ) as $call ) {
			$chat    = Evo_Support_Conversations::find( (int) $call['conversation_id'] );
			$visitor = $chat ? Evo_Support_Visitors::find( (int) $chat['visitor'] ) : null;
			$out[]   = array(
				'id'           => (int) $call['id'],
				'at'           => Evo_Support_Time::ms( (string) $call['created_at'] ),
				'conversation' => (int) $call['conversation_id'],
				'visitor'      => $visitor ? Evo_Support_Visitors::name( $visitor ) : '',
				'tool'         => (string) $call['tool'],
				'status'       => (string) $call['status'],
				'ms'           => (int) $call['ms'],
				'error'        => (string) $call['error'],
				'by'           => (int) $call['decided_by'] > 0 ? Evo_Support_Team::first_name( (int) $call['decided_by'] ) : '',
				'note'         => (string) $call['note'],
				'decidedAt'    => Evo_Support_Time::ms( (string) $call['decided_at'] ),
				'hours'        => isset( $call['meta']['until'] ) ? max( 1, (int) round( ( (int) $call['meta']['until'] - (int) floor( Evo_Support_Time::ms( (string) $call['created_at'] ) / 1000 ) ) / HOUR_IN_SECONDS ) ) : 0,
				'emailed'      => ! empty( $call['meta']['emailed'] ),
			);
		}

		return array(
			'rows'  => $out,
			'total' => $total,
			'pages' => max( 1, (int) ceil( $total / self::PAGE ) ),
		);
	}

	public static function by_tool( int $assistant ): array {
		global $wpdb;

		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT server_id, tool, COUNT(*) AS calls, SUM(status = 'failed') AS failed, SUM(status = 'approved') AS approved, SUM(meta LIKE %s) AS requests, AVG(ms) AS ms, SUM(CHAR_LENGTH(result)) AS result_chars FROM %i WHERE assistant_id = %d AND created_at >= %s GROUP BY server_id, tool ORDER BY calls DESC", '%"request":true%', $table, $assistant, Evo_Support_AI_Usage::month_start() ), ARRAY_A );
		$out  = array();

		foreach ( (array) $rows as $row ) {
			$server = Evo_Support_MCP_Servers::find( (int) $row['server_id'] );
			$tool   = $server ? ( $server['tools'][ $row['tool'] ] ?? null ) : null;
			$out[]  = array(
				'server'      => $server ? (string) $server['name'] : '',
				'tag'         => $server ? Evo_Support_MCP_Servers::tag( (string) $server['name'] ) : '',
				'tool'        => (string) $row['tool'],
				'team'        => $tool ? 'team' === ( $tool['mode'] ?? '' ) : (int) $row['requests'] > 0,
				'calls'       => (int) $row['calls'],
				'failed'      => (int) $row['failed'],
				'approved'    => (int) $row['approved'],
				'requests'    => (int) $row['requests'],
				'ms'          => (int) round( (float) $row['ms'] ),
				'results'     => (int) ceil( (int) $row['result_chars'] / 4 ),
				'description' => $tool ? Evo_Support_MCP_Tools::tokens_of( $tool ) : 0,
			);
		}

		return $out;
	}

	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::EXPIRE ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::EXPIRE );
		}
	}

	public static function export_chat( int $conversation ): string {
		$lines = array();

		foreach ( self::of_chat( $conversation ) as $call ) {
			$lines[] = sprintf(
				/* translators: 1: a date and time, 2: the name of a tool, 3: what happened to it, 4: its values as JSON, 5: its result */
				__( '%1$s, %2$s, %3$s, values %4$s, result: %5$s', 'evo-support' ),
				wp_date( 'Y-m-d H:i', (int) floor( Evo_Support_Time::ms( (string) $call['created_at'] ) / 1000 ) ),
				(string) $call['tool'],
				(string) $call['status'],
				(string) wp_json_encode( $call['input'] ),
				(string) $call['result']
			);
		}

		return implode( "\n", $lines );
	}

	public static function erase_conversation( $conversation ): void {
		global $wpdb;

		$wpdb->delete( self::table(), array( 'conversation_id' => (int) $conversation ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Tool_Calls', 'init' ) );
