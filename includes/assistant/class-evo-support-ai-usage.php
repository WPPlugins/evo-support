<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_AI_Usage {

	const SCHEMA = 9;

	const PAGE = 50;

	const TYPICAL_CHAT = array(
		'input'  => 9000,
		'output' => 600,
	);

	const OPTION = 'evo_support_ai_db';

	const KINDS = array( 'answer', 'failed', 'try', 'moved' );

	const RECOUNT = 2000;

	public static $recounted = array();

	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'maybe_install' ), 1 );
	}

	public static function table(): string {
		return Evo_Support_Schema::table( 'ai' );
	}

	public static function maybe_install(): void {
		$version = (int) get_option( self::OPTION, 0 );

		if ( $version >= self::SCHEMA || ! Evo_Support_Install::in_place() ) {
			return;
		}

		if ( $version < 1 || ( $version < 6 && ( ! Evo_Support_Assistants::has_column( self::table(), 'moved_from' ) || ! Evo_Support_Assistants::has_column( self::table(), 'tool_tokens' ) ) ) || ( $version < 7 && ! Evo_Support_Assistants::has_column( self::table(), 'outcome' ) ) || ( $version < 8 && ! Evo_Support_Assistants::has_column( self::table(), 'used' ) ) ) {
			self::install();
		} elseif ( $version < self::SCHEMA ) {
			self::upgrade();
		}
	}

	public static function upgrade(): void {
		global $wpdb;

		Evo_Support_Assistants::upgrade();

		if ( (int) get_option( self::OPTION, 0 ) < 8 && Evo_Support_Assistants::has_column( self::table(), 'used' ) ) {
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET used = %d WHERE kind = 'try' AND used = 0 AND conversation > 0 AND user > 0", self::table(), Evo_Support_AI_Draft::USES['draft'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		$owned = (int) get_option( self::OPTION, 0 ) >= 9 || Evo_Support_AI::own_keys();
		update_option( self::OPTION, Evo_Support_AI::move_keys() && $owned ? self::SCHEMA : 1, true );
	}

	public static function install(): void {
		$usage = Evo_Support_AI_Part::usage();

		if ( null === $usage ) {
			return;
		}

		$usage->install();
		self::upgrade();
	}

	public static function uninstall(): void {
		global $wpdb;

		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

		Evo_Support_AI::forget_owner( Evo_Support_AI::OWNER );
		foreach ( array( self::OPTION, Evo_Support_AI::SET, Evo_Support_AI::OLD_KEYS, Evo_Support_AI::OLD_MODELS, Evo_Support_AI::MODELS, Evo_Support_AI_Notices::FAILURES ) as $option ) {
			delete_option( $option );
		}
		Evo_Support_AI_Notices::clear();
	}

	public static function log( string $kind, array $entry ): void {
		$usage = Evo_Support_AI_Part::usage();

		if ( $usage ) {
			$usage->log( $kind, $entry );
		}
	}

	public static function recount( string $provider = '', string $model = '' ): array {
		global $wpdb;

		$ai = Evo_Support_AI::ai();
		if ( ! $ai ) {
			return array();
		}

		$table = self::table();
		$rows = '' !== $provider && '' !== $model
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			? $wpdb->get_results( $wpdb->prepare( "SELECT id, conversation, message, provider, model, input_tokens, output_tokens, cache_read, cache_write, created_at FROM %i WHERE priced = 0 AND provider = %s AND model = %s ORDER BY id ASC LIMIT %d", $table, $provider, $model, self::RECOUNT ), ARRAY_A )
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			: $wpdb->get_results( $wpdb->prepare( "SELECT id, conversation, message, provider, model, input_tokens, output_tokens, cache_read, cache_write, created_at FROM %i WHERE priced = 0 AND provider <> '' AND model <> '' ORDER BY id ASC LIMIT %d", $table, self::RECOUNT ), ARRAY_A );
		$done = array();

		foreach ( (array) $rows as $row ) {
			$day  = substr( (string) $row['created_at'], 0, 10 );
			$cost = $ai->cost(
				array(
					'provider' => (string) $row['provider'],
					'model'    => (string) $row['model'],
					'usage'    => array(
						'input_tokens'                => (int) $row['input_tokens'],
						'output_tokens'               => (int) $row['output_tokens'],
						'cache_read_input_tokens'     => (int) $row['cache_read'],
						'cache_creation_input_tokens' => (int) $row['cache_write'],
					),
				),
				array(
					'day'   => $day,
					'owner' => Evo_Support_AI::OWNER,
				)
			);
			if ( ! isset( $cost['totalCost'] ) || empty( $cost['prices'] ) ) {
				continue;
			}

			$value = round( (float) $cost['totalCost'], 6 );
			$wpdb->update( $table, array( 'cost' => $value, 'priced' => 1, 'cost_without' => $value ), array( 'id' => (int) $row['id'], 'priced' => 0 ), array( '%f', '%d', '%f' ), array( '%d', '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			self::recount_chat( (int) $row['conversation'], (int) $row['message'], $value );

			$done[] = array(
				'provider' => (string) $row['provider'],
				'model'    => (string) $row['model'],
				'day'      => $day,
			);
		}

		self::$recounted = array_merge( self::$recounted, $done );

		return $done;
	}

	private static function recount_chat( int $conversation, int $message, float $cost ): void {
		global $wpdb;

		$chat = $conversation > 0 ? Evo_Support_Conversations::find( $conversation ) : null;
		if ( $chat && $cost > 0 ) {
			Evo_Support_Conversations::update(
				$conversation,
				array(
					'bot_cost'   => round( (float) $chat['bot_cost'] + $cost, 6 ),
					'updated_at' => $chat['updated_at'],
				)
			);
		}

		$answer = $message > 0 ? Evo_Support_Messages::find( $message ) : null;
		if ( $answer && is_array( $answer['meta']['ai'] ?? null ) && null === ( $answer['meta']['ai']['cost'] ?? null ) ) {
			$meta               = $answer['meta'];
			$meta['ai']['cost'] = $cost;
			$wpdb->update( Evo_Support_Schema::table( 'messages' ), array( 'meta' => Evo_Support_Stored::store_meta( (string) $answer['kind'], $meta, (int) $answer['conversation'] ) ), array( 'id' => $message ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
	}

	public static function tool_numbers( array $result, Evo_Support_AI_Tools $tools ): array {
		$outside = $tools->outside();
		$rounds  = max( 1, (int) ( $result['rounds'] ?? 1 ) );
		$each    = $outside->description_tokens();
		$results = $outside->result_tokens() * max( 1, $rounds - 1 );
		$first   = (array) ( $result['first'] ?? $result['usage'] ?? array() );
		$sent    = (int) ( $first['input'] ?? 0 ) + (int) ( $first['cache_read'] ?? 0 ) + (int) ( $first['cache_write'] ?? 0 );
		$cost    = (float) ( $first['cost'] ?? 0 );

		return array(
			'calls'     => count(
				array_filter(
					$outside->record(),
					static function ( $done ) {
						return 'would' !== $done['status'];
					}
				)
			),
			'rounds'    => $rounds,
			'tokens'    => $each * $rounds + $results,
			'results'   => $results,
			'knowledge' => $tools->read_tokens() * $rounds,
			'without'   => $sent > 0 ? $cost * max( 0, 1 - min( 1, $each / $sent ) ) : $cost,
		);
	}

	public static function month( string $provider = '', ?int $now = null, int $assistant = 0 ): array {
		global $wpdb;

		$table         = self::table();
		$messages      = Evo_Support_Schema::table( 'messages' );
		$conversations = Evo_Support_Schema::table( 'conversations' );
		$since         = self::month_start( $now );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT SUM(kind = 'answer') AS answers, COUNT(DISTINCT CASE WHEN kind = 'answer' THEN conversation END) AS chats FROM %i WHERE created_at >= %s AND ( %d = 0 OR assistant = %d )", $table, $since, $assistant, $assistant ), ARRAY_A );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$alone = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i c WHERE c.id IN ( SELECT DISTINCT conversation FROM %i WHERE kind = 'answer' AND created_at >= %s AND ( %d = 0 OR assistant = %d ) ) AND c.asked_at IS NULL AND ( c.status = 'closed' OR c.waiting <> 'team' ) AND NOT EXISTS ( SELECT 1 FROM %i m WHERE m.conversation = c.id AND m.author_type = 'team' AND m.kind IN ('text','email') )", $conversations, $table, $since, $assistant, $assistant, $messages ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$cost = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(cost) FROM %i WHERE created_at >= %s AND ( %s = '' OR provider = %s ) AND ( %d = 0 OR assistant = %d )", $table, $since, $provider, $provider, $assistant, $assistant ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$paid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT conversation) FROM %i WHERE kind = 'answer' AND created_at >= %s AND ( %s = '' OR provider = %s ) AND ( %d = 0 OR assistant = %d )", $table, $since, $provider, $provider, $assistant, $assistant ) );

		return array(
			'answers' => (int) ( $row['answers'] ?? 0 ),
			'chats'   => (int) ( $row['chats'] ?? 0 ),
			'alone'   => $alone,
			'cost'    => round( $cost, 6 ),
			'perChat' => $paid > 0 ? round( $cost / $paid, 6 ) : 0.0,
		);
	}

	public static function tools_month( int $assistant, ?int $now = null ): array {
		global $wpdb;

		$table = self::table();
		$calls = Evo_Support_Schema::table( 'tool_calls' );
		$since = self::month_start( $now );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT SUM(kind = 'answer') AS answers, SUM(rounds) AS requests, SUM(tool_calls > 0) AS with_tools, SUM(tool_calls) AS tool_calls, SUM(tool_tokens) AS tool_tokens, SUM(result_tokens) AS result_tokens, SUM(base_tokens) AS base_tokens, SUM(input_tokens + cache_read + cache_write) AS tokens_in, SUM(output_tokens) AS tokens_out, SUM(cost) AS cost, SUM(cost_without) AS without_tools FROM %i WHERE assistant = %d AND created_at >= %s AND kind <> 'failed'", $table, $assistant, $since ), ARRAY_A );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$run = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS calls, SUM(status = 'failed') AS failed, SUM(meta LIKE %s) AS asked, SUM(status = 'approved') AS approved, SUM(status = 'declined') AS declined FROM %i WHERE assistant_id = %d AND created_at >= %s", '%"request":true%', $calls, $assistant, $since ), ARRAY_A );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$who = $wpdb->get_results( $wpdb->prepare( "SELECT decided_by, COUNT(*) AS approved FROM %i WHERE assistant_id = %d AND created_at >= %s AND status = 'approved' AND decided_by > 0 GROUP BY decided_by ORDER BY approved DESC, decided_by ASC LIMIT 5", $calls, $assistant, $since ), ARRAY_A );

		$in           = (int) ( $row['tokens_in'] ?? 0 );
		$descriptions = max( 0, (int) ( $row['tool_tokens'] ?? 0 ) - (int) ( $row['result_tokens'] ?? 0 ) );
		$results      = (int) ( $row['result_tokens'] ?? 0 );
		$knowledge    = (int) ( $row['base_tokens'] ?? 0 );

		return array(
			'answers'   => (int) ( $row['answers'] ?? 0 ),
			'requests'  => (int) ( $row['requests'] ?? 0 ),
			'withTools' => (int) ( $row['with_tools'] ?? 0 ),
			'calls'     => (int) ( $run['calls'] ?? 0 ),
			'failed'    => (int) ( $run['failed'] ?? 0 ),
			'asked'     => (int) ( $run['asked'] ?? 0 ),
			'approved'  => (int) ( $run['approved'] ?? 0 ),
			'declined'  => (int) ( $run['declined'] ?? 0 ),
			'approvers' => array_map(
				static function ( $one ) {
					return array(
						'name'     => Evo_Support_Team::first_name( (int) $one['decided_by'] ),
						'approved' => (int) $one['approved'],
					);
				},
				(array) $who
			),
			'cost'      => round( (float) ( $row['cost'] ?? 0 ), 6 ),
			'without'   => round( (float) ( $row['without_tools'] ?? 0 ), 6 ),
			'tokens'    => array(
				'in'           => $in,
				'out'          => (int) ( $row['tokens_out'] ?? 0 ),
				'chat'         => max( 0, $in - $descriptions - $results - $knowledge ),
				'knowledge'    => $knowledge,
				'descriptions' => $descriptions,
				'results'      => $results,
			),
		);
	}

	public static function in_chat( int $conversation, bool $costs ): array {
		global $wpdb;

		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT assistant, SUM(kind = 'answer') AS answers, SUM(cost) AS cost FROM %i WHERE conversation = %d AND kind IN ('answer','moved','failed') GROUP BY assistant ORDER BY MIN(id) ASC", $table, $conversation ), ARRAY_A );
		$ended = empty( $rows ) ? array() : self::ended_in( $conversation );

		$out = array();
		foreach ( (array) $rows as $row ) {
			$id    = (int) $row['assistant'];
			$card  = Evo_Support_Assistants::signature( $id );
			$out[] = array(
				'id'      => $id,
				'name'    => (string) $card['name'],
				'photo'   => (string) $card['photo'],
				'answers' => (int) $row['answers'],
				'cost'    => $costs ? round( (float) $row['cost'], 6 ) : null,
				'ended'   => (string) ( $ended[ $id ] ?? '' ),
			);
		}

		return $out;
	}

	private static function ended_in( int $conversation ): array {
		global $wpdb;

		$table    = self::table();
		$messages = Evo_Support_Schema::table( 'messages' );
		$happened = array();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT assistant, created_at FROM %i WHERE conversation = %d AND kind = 'failed'", $table, $conversation ), ARRAY_A ) as $row ) {
			$happened[] = array( (string) $row['created_at'], (int) $row['assistant'], 'failed' );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT meta, created_at FROM %i WHERE conversation = %d AND kind = 'event' AND meta LIKE %s", $messages, $conversation, '%"type":"handover"%' ), ARRAY_A ) as $row ) {
			$meta = Evo_Support_Stored::read_meta( 'event', (string) $row['meta'], $conversation );
			if ( is_array( $meta ) && (int) ( $meta['bot'] ?? 0 ) > 0 ) {
				$handed     = 'assistant' === ( $meta['from'] ?? '' ) && 'asks' !== ( $meta['reason'] ?? '' );
				$happened[] = array( (string) $row['created_at'], (int) $meta['bot'], $handed ? 'handed' : 'asked' );
			}
		}

		usort(
			$happened,
			static function ( $a, $b ) {
				return strcmp( $a[0], $b[0] );
			}
		);

		$ended = array();
		foreach ( $happened as $one ) {
			$ended[ $one[1] ] = $one[2];
		}

		return $ended;
	}

	public static function topics( int $conversation ): array {
		global $wpdb;

		$messages = Evo_Support_Schema::table( 'messages' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows   = $wpdb->get_col( $wpdb->prepare( "SELECT meta FROM %i WHERE conversation = %d AND author_type = 'bot' AND kind = 'text' AND ( meta LIKE %s OR meta LIKE %s ) ORDER BY id ASC", $messages, $conversation, '%"base":%', 'wpe1.%' ) );
		$topics = array();

		foreach ( (array) $rows as $meta ) {
			$meta = Evo_Support_Stored::read_meta( 'text', (string) $meta, $conversation );
			foreach ( is_array( $meta['sources'] ?? null ) ? $meta['sources'] : array() as $source ) {
				$name = is_array( $source ) ? trim( (string) ( $source['base'] ?? '' ) ) : '';
				if ( '' !== $name && ! isset( $topics[ $name ] ) ) {
					$topics[ $name ] = array(
						'name'  => $name,
						'color' => (string) ( $source['color'] ?? '' ),
					);
				}
			}
		}

		return array_values( $topics );
	}

	public static function by_provider( ?int $now = null ): array {
		global $wpdb;

		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT provider, SUM(cost) AS cost FROM %i WHERE created_at >= %s AND provider <> '' GROUP BY provider HAVING SUM(cost) > 0 ORDER BY SUM(cost) DESC", $table, self::month_start( $now ) ), ARRAY_A );

		return array_map(
			static function ( $row ) {
				return array(
					'provider' => (string) $row['provider'],
					'cost'     => round( (float) $row['cost'], 6 ),
				);
			},
			(array) $rows
		);
	}

	public static function chat_length( ?int $now = null ): array {
		global $wpdb;

		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS chats, AVG(t.i) AS input, AVG(t.o) AS output FROM ( SELECT SUM(input_tokens + cache_read + cache_write) AS i, SUM(output_tokens) AS o FROM %i WHERE kind = 'answer' AND conversation > 0 AND created_at >= %s GROUP BY conversation ) t", $table, gmdate( 'Y-m-d H:i:s', ( $now ?? time() ) - 30 * DAY_IN_SECONDS ) ), ARRAY_A );

		if ( empty( $row['chats'] ) ) {
			return array_merge( self::TYPICAL_CHAT, array( 'chats' => 0 ) );
		}

		return array(
			'input'  => (int) round( (float) $row['input'] ),
			'output' => (int) round( (float) $row['output'] ),
			'chats'  => (int) $row['chats'],
		);
	}

	public static function team( bool $last = false, ?int $now = null ): array {
		global $wpdb;

		$start = self::month_start( $now );
		$from  = $last ? self::month_start( (int) strtotime( $start . ' UTC' ) - DAY_IN_SECONDS ) : $start;
		$to    = $last ? $start : '9999-12-31 00:00:00';
		$draft = Evo_Support_AI_Draft::USES['draft'];

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT user, SUM(used = %d AND error = \'\') AS drafts, SUM(used <> %d AND error = \'\') AS rewrites, SUM(error <> \'\') AS failed, SUM(cost) AS cost, SUM(priced = 0) AS unpriced FROM %i WHERE used > 0 AND user > 0 AND created_at >= %s AND created_at < %s GROUP BY user ORDER BY SUM(cost) DESC, user ASC', $draft, $draft, self::table(), $from, $to ), ARRAY_A );

		$out = array();
		foreach ( (array) $rows as $row ) {
			$user  = (int) $row['user'];
			$named = get_userdata( $user );
			$out[] = array(
				'user'     => $user,
				/* translators: %d: the id of a user no longer on the site */
				'name'     => $named ? (string) $named->display_name : sprintf( __( 'Former member %d', 'evo-support' ), $user ),
				'drafts'   => (int) $row['drafts'],
				'rewrites' => (int) $row['rewrites'],
				'failed'   => (int) $row['failed'],
				'cost'     => round( (float) $row['cost'], 6 ),
				'unpriced' => (int) $row['unpriced'],
			);
		}

		return $out;
	}

	public static function rows( int $assistant, int $page = 1 ): array {
		$usage = Evo_Support_AI_Part::usage();

		return $usage ? $usage->rows( $assistant, $page, array( __CLASS__, 'present' ) ) : array(
			'rows'  => array(),
			'total' => 0,
			'pages' => 1,
		);
	}

	public static function errors( int $assistant ): array {
		$usage = Evo_Support_AI_Part::usage();

		return $usage ? $usage->errors( $assistant, array( __CLASS__, 'present' ) ) : array();
	}

	public static function present( array $row ): array {
		static $names = array();

		$visitor = '';
		$id      = (int) $row['conversation'];
		if ( $id > 0 && ! isset( $names[ $id ] ) ) {
			$chat = Evo_Support_Conversations::find( $id );
			$who  = $chat ? Evo_Support_Visitors::find( (int) $chat['visitor'] ) : null;
			/* translators: %d: the number of a chat */
			$names[ $id ] = $who ? Evo_Support_Visitors::name( $who ) : sprintf( __( 'Chat %d', 'evo-support' ), $id );
		}
		if ( $id > 0 ) {
			$visitor = $names[ $id ];
		}

		$provider = (string) $row['provider'];
		$model    = (string) $row['model'];

		return array(
			'id'           => (int) $row['id'],
			'at'           => Evo_Support_Time::ms( (string) $row['created_at'] ),
			'kind'         => (string) $row['kind'],
			'used'         => (string) ( array_search( (int) ( $row['used'] ?? 0 ), Evo_Support_AI_Draft::USES, true ) ?: '' ),
			'conversation' => $id,
			'visitor'      => $visitor,
			'user'         => (int) $row['user'] > 0 ? Evo_Support_Team::first_name( (int) $row['user'] ) : '',
			'department'   => (int) ( $row['department'] ?? 0 ) > 0 ? Evo_Support_Departments::label( (int) $row['department'] )['name'] : '',
			'movedFrom'    => (int) ( $row['moved_from'] ?? 0 ) > 0 ? Evo_Support_Departments::label( (int) $row['moved_from'] )['name'] : '',
			'provider'     => $provider,
			'model'        => '' !== $model ? Evo_Support_AI::label( $provider, $model ) : $model,
			'input'        => (int) $row['input_tokens'] + (int) $row['cache_read'] + (int) $row['cache_write'],
			'output'       => (int) $row['output_tokens'],
			'cost'         => empty( $row['priced'] ) ? null : round( (float) $row['cost'], 6 ),
			'error'        => (string) $row['error'],
			'detail'       => (string) $row['detail'],
			'requests'     => max( 1, (int) ( $row['rounds'] ?? 1 ) ),
			'toolCalls'    => (int) ( $row['tool_calls'] ?? 0 ),
			'tools'        => self::tools_of_answer( (int) $row['message'] ),
			'after'        => self::after_of_answer( (int) $row['message'] ),
			'outcome'      => self::outcome( $row ),
		);
	}

	private static function after_of_answer( int $message ): array {
		$found = $message > 0 ? Evo_Support_Messages::find( $message ) : null;
		$after = (array) ( $found['meta']['ai']['after'] ?? array() );

		return array_values(
			array_map(
				static function ( $call ) {
					$by = (int) ( $call['by'] ?? 0 );

					return array(
						'tool'   => (string) ( $call['tool'] ?? '' ),
						'status' => (string) ( $call['status'] ?? '' ),
						'by'     => $by > 0 ? Evo_Support_Team::first_name( $by ) : '',
					);
				},
				array_filter( $after, 'is_array' )
			)
		);
	}

	private static function outcome( array $row ): ?array {
		$out = Evo_Support_AI_Part::get() ? WordPlus_SDK_Assistants_Usage::outcome( $row ) : null;

		if ( null !== $out && isset( $out['online'] ) ) {
			$out['went']    = array_values( array_filter( array_map( array( 'Evo_Support_Team', 'first_name' ), $out['went'] ) ) );
			$out['emailed'] = (int) $row['conversation'] > 0 && Evo_Support_Mail_Log::sent_about( (int) $row['conversation'], 'team' );
		}

		return $out;
	}

	private static function tools_of_answer( int $message ): array {
		global $wpdb;

		if ( $message <= 0 ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'tool_calls' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT tool, status FROM %i WHERE message_id = %d ORDER BY id ASC", $table, $message ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array_map(
			static function ( $row ) {
				return array(
					'tool'   => (string) $row['tool'],
					'status' => (string) $row['status'],
				);
			},
			(array) $rows
		);
	}

	public static function month_start( ?int $now = null ): string {
		$local = ( new DateTimeImmutable( '@' . ( $now ?? time() ) ) )->setTimezone( wp_timezone() );
		$start = $local->setDate( (int) $local->format( 'Y' ), (int) $local->format( 'n' ), 1 )->setTime( 0, 0 );

		return gmdate( 'Y-m-d H:i:s', $start->getTimestamp() );
	}

	public static function failed_in( int $conversation ): string {
		if ( Evo_Support_Inbox_Page::has( 'failed', (string) $conversation ) ) {
			return (string) Evo_Support_Inbox_Page::get( 'failed', (string) $conversation );
		}
		$usage = Evo_Support_AI_Part::usage();

		return $usage ? $usage->failed_in( $conversation ) : '';
	}

	public static function failed_in_many( array $conversations ): ?array {
		$usage = Evo_Support_AI_Part::usage();

		return $usage && method_exists( $usage, 'failed_in_many' ) ? $usage->failed_in_many( $conversations ) : null;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_AI_Usage', 'init' ) );
add_action( 'evo_support_install', array( 'Evo_Support_AI_Usage', 'install' ) );
add_action( 'evo_support_uninstall', array( 'Evo_Support_AI_Usage', 'uninstall' ) );
