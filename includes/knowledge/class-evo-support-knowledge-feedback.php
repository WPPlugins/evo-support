<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Knowledge_Feedback {

	const DISMISSED = 'evo_support_kb_dismissed';

	const DAYS = 30;

	const MOST_A_DAY = 10;

	const BY_ADDRESS = array(
		'help-missing' => array( 'ip' => array( 20, HOUR_IN_SECONDS ) ),
		'help-vote'    => array( 'article' => array( 10, DAY_IN_SECONDS ) ),
		'help-view'    => array( 'article' => array( 10, DAY_IN_SECONDS ) ),
		'help-search'  => array(
			'query' => array( 1, 10 * MINUTE_IN_SECONDS ),
			'ip'    => array( 30, HOUR_IN_SECONDS ),
		),
	);

	const PLACES = array( 'centre', 'tab' );

	public static function who(): string {
		$user = get_current_user_id();

		if ( $user > 0 ) {
			return self::who_for( $user, 0 );
		}
		if ( Evo_Support_Visitors::guest_id() < 0 ) {
			return self::who_for( 0, Evo_Support_Visitors::guest_id() );
		}

		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		return sha1( 'a' . Evo_Support_Client::raw_ip( Evo_Support_Client::server() ) . '|' . $agent . '|' . wp_salt( 'nonce' ) );
	}

	public static function who_for( int $user, int $guest ): string {
		return sha1( ( $user > 0 ? 'u' . $user : 'v' . $guest ) . '|' . wp_salt( 'nonce' ) );
	}

	private static function by_address( string $action, array $with ): bool {
		$engine  = Evo_Support_Limits::limits();
		$address = Evo_Support_Client::raw_ip( Evo_Support_Client::server() );
		if ( ! $engine || '' === $address ) {
			return true;
		}

		foreach ( $with as $scope => $what ) {
			list( $most, $window ) = self::BY_ADDRESS[ $action ][ $scope ];
			$limit  = (array) apply_filters(
				'evo_support_limit',
				array(
					'most'   => $most,
					'window' => $window,
				),
				$action,
				$scope
			);
			$answer = $engine->throttle(
				array(
					'plugin' => Evo_Support_Limits::PLUGIN,
					'action' => $action,
					'actor'  => 0,
					'limits' => array(
						$scope => array(
							'subject' => '' === (string) $what ? $address : $address . '|' . $what,
							'limit'   => max( 0, (int) ( $limit['most'] ?? $most ) ),
							'window'  => max( 1, (int) ( $limit['window'] ?? $window ) ),
						),
					),
					'strike' => false,
				)
			);
			if ( empty( $answer['allowed'] ) ) {
				return false;
			}
		}

		return true;
	}

	private static function where( array $where ): array {
		$place = in_array( $where['place'] ?? '', self::PLACES, true ) ? (string) $where['place'] : 'centre';
		$title = self::without_site( html_entity_decode( sanitize_text_field( (string) ( $where['page_title'] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) );

		return array(
			'place'      => $place,
			'page_url'   => mb_substr( esc_url_raw( (string) ( $where['page_url'] ?? '' ) ), 0, 500 ),
			'page_title' => mb_substr( $title, 0, 255 ),
			'page_type'  => mb_substr( sanitize_key( (string) ( $where['page_type'] ?? '' ) ), 0, 20 ),
		);
	}

	public static function without_site( string $title ): string {
		$site = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );

		foreach ( array( ' – ', ' — ', ' - ', ' | ', ' · ' ) as $separator ) {
			$tail = $separator . $site;
			if ( '' !== $site && strlen( $title ) > strlen( $tail ) && substr( $title, -strlen( $tail ) ) === $tail ) {
				return substr( $title, 0, -strlen( $tail ) );
			}
		}

		return $title;
	}

	public static function vote( int $article, string $vote, array $where, string $who ): int {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'feedback' );
		$vote  = 'no' === $vote ? 'no' : 'yes';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE who = %s AND article = %d AND kind = 'vote' LIMIT 1", $table, $who, $article ) );

		if ( $id > 0 ) {
			$wpdb->update( $table, array( 'vote' => $vote ) + self::where( $where ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return $id;
		}

		if ( ! self::by_address( 'help-vote', array( 'article' => (string) $article ) ) ) {
			return 0;
		}

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$table,
			array(
				'article'    => $article,
				'kind'       => 'vote',
				'vote'       => $vote,
				'text'       => '',
				'who'        => $who,
				'created_at' => Evo_Support_Time::now(),
			) + self::where( $where )
		);

		return (int) $wpdb->insert_id;
	}

	public static function missing( int $article, string $text, array $where, string $who ) {
		global $wpdb;

		$text = trim( mb_substr( sanitize_textarea_field( $text ), 0, 1000 ) );
		if ( '' === $text ) {
			return new WP_Error( 'evo_support_missing_empty', __( 'Write what was missing.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$table = Evo_Support_Schema::table( 'feedback' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$today = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE who = %s AND kind = 'missing' AND created_at >= %s", $table, $who, Evo_Support_Time::mysql( time() - DAY_IN_SECONDS ) ) );
		if ( $today >= self::MOST_A_DAY || ! self::by_address( 'help-missing', array( 'ip' => '' ) ) ) {
			return new WP_Error( 'evo_support_missing_many', __( 'Thanks, the team has your answers. Ask in the chat for anything else.', 'evo-support' ), array( 'status' => 429 ) );
		}

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$table,
			array(
				'article'    => $article,
				'kind'       => 'missing',
				'vote'       => '',
				'text'       => Evo_Support_Stored::store( $text, self::context( $article ) ),
				'who'        => $who,
				'created_at' => Evo_Support_Time::now(),
			) + self::where( $where )
		);

		$id = (int) $wpdb->insert_id;

		do_action( 'evo_support_article_missing', $id, $article );

		return $id;
	}

	public static function done( int $id, int $user ): bool {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'feedback' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (bool) $wpdb->query( $wpdb->prepare( "UPDATE %i SET done_at = %s, done_by = %d WHERE id = %d AND kind = 'missing' AND done_at IS NULL", $table, Evo_Support_Time::now(), $user, $id ) );
	}

	public static function answers( int $article = 0 ): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'feedback' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE kind = 'missing' AND done_at IS NULL AND ( %d = 0 OR article = %d ) ORDER BY created_at DESC, id DESC LIMIT 200", $table, $article, $article ), ARRAY_A );

		return array_map( array( __CLASS__, 'present' ), $rows );
	}

	public static function text( array $row ): string {
		return (string) Evo_Support_Stored::read( (string) ( $row['text'] ?? '' ), self::context( (int) $row['article'] ) );
	}

	public static function context( int $article ): string {
		return Evo_Support_Stored::context( 'feedback:' . $article );
	}

	public static function present( array $row ): array {
		return array(
			'id'         => (int) $row['id'],
			'article'    => (int) $row['article'],
			'text'       => (string) self::text( $row ),
			'when'       => Evo_Support_Time::ms( (string) $row['created_at'] ),
			'whenText'   => self::day( (string) $row['created_at'] ),
			'where'      => self::place( $row, false ),
			'whereShort' => self::place( $row, true ),
		);
	}

	public static function day( string $datetime ): string {
		$time = strtotime( $datetime . ' UTC' );
		if ( false === $time ) {
			return '';
		}

		$same = wp_date( 'Y', $time ) === wp_date( 'Y' );

		return (string) wp_date( $same ? _x( 'j F', 'A day this year, PHP date format', 'evo-support' ) : _x( 'j F Y', 'A day of another year, PHP date format', 'evo-support' ), $time );
	}

	public static function place( array $row, bool $short ): string {
		if ( 'tab' !== $row['place'] ) {
			$url = preg_replace( '#^https?://#', '', (string) $row['page_url'] );
			/* translators: %s: the address of the article, without https:// */
			return $short || '' === $url ? __( 'On this article', 'evo-support' ) : sprintf( __( 'On this article, %s', 'evo-support' ), $url );
		}

		switch ( (string) $row['page_type'] ) {
			case 'cart':
				return __( 'In the Help tab, on the cart', 'evo-support' );
			case 'checkout':
				return __( 'In the Help tab, on the checkout', 'evo-support' );
			case 'home':
				return __( 'In the Help tab, on the home page', 'evo-support' );
		}

		if ( '' === (string) $row['page_title'] ) {
			return __( 'In the Help tab', 'evo-support' );
		}

		return $short
			/* translators: %s: the title of the page the visitor was on */
			? sprintf( __( 'In the Help tab, on %s', 'evo-support' ), $row['page_title'] )
			/* translators: %s: the title of the page the visitor was on */
			: sprintf( __( 'In the Help tab, on the page of %s', 'evo-support' ), $row['page_title'] );
	}

	public static function counts( array $articles ): array {
		global $wpdb;

		$articles = array_values( array_unique( array_filter( array_map( 'intval', $articles ) ) ) );
		$out      = array();
		foreach ( $articles as $article ) {
			$out[ $article ] = array(
				'yes'     => 0,
				'no'      => 0,
				'missing' => 0,
				'quoted'  => 0,
			);
		}
		if ( empty( $articles ) ) {
			return $out;
		}

		$ids      = array_map( 'intval', $articles );
		$feedback = Evo_Support_Schema::table( 'feedback' );
		$log      = Evo_Support_Schema::table( 'help_log' );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT article, SUM(kind = 'vote' AND vote = 'yes') AS yes, SUM(kind = 'vote' AND vote = 'no') AS no, SUM(kind = 'missing' AND done_at IS NULL) AS missing FROM %i WHERE article IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') GROUP BY article', array_merge( array( $feedback ), $ids ) ), ARRAY_A );
		foreach ( $rows as $row ) {
			$out[ (int) $row['article'] ]['yes']     = (int) $row['yes'];
			$out[ (int) $row['article'] ]['no']      = (int) $row['no'];
			$out[ (int) $row['article'] ]['missing'] = (int) $row['missing'];
		}

		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT article, COUNT(*) AS quoted FROM %i WHERE kind = 'quote' AND article IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') AND created_at >= %s GROUP BY article', array_merge( array( $log ), $ids, array( self::since() ) ) ), ARRAY_A );
		// phpcs:enable
		foreach ( $rows as $row ) {
			$out[ (int) $row['article'] ]['quoted'] = (int) $row['quoted'];
		}

		return $out;
	}

	private static function since(): string {
		return Evo_Support_Time::mysql( time() - self::DAYS * DAY_IN_SECONDS );
	}

	public static function quoted( int $article ): void {
		global $wpdb;

		if ( get_post_type( $article ) !== Evo_Support_Knowledge::POST_TYPE ) {
			return;
		}

		$website = class_exists( 'Evo_Support_Websites' ) ? (string) Evo_Support_Websites::current() : '';

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			Evo_Support_Schema::table( 'help_log' ),
			array(
				'kind'       => 'quote',
				'article'    => $article,
				'place'      => Evo_Support_Offers::THIS_SITE === $website ? '' : substr( $website, 0, 10 ),
				'created_at' => Evo_Support_Time::now(),
			)
		);
	}

	public static function quoted_on( int $article ): array {
		global $wpdb;

		$log  = Evo_Support_Schema::table( 'help_log' );
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT place, COUNT(*) AS quoted FROM %i WHERE kind = 'quote' AND article = %d AND created_at >= %s GROUP BY place ORDER BY quoted DESC, place ASC", $log, $article, self::since() ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$out = array();
		foreach ( $rows as $row ) {
			$out[ '' === (string) $row['place'] ? Evo_Support_Offers::THIS_SITE : (string) $row['place'] ] = (int) $row['quoted'];
		}

		return $out;
	}

	public static function viewed( int $article ): void {
		if ( ! self::by_address( 'help-view', array( 'article' => (string) $article ) ) ) {
			return;
		}

		update_post_meta( $article, Evo_Support_Knowledge::VIEWS, (int) get_post_meta( $article, Evo_Support_Knowledge::VIEWS, true ) + 1 );
	}

	public static function views( int $article ): int {
		return (int) get_post_meta( $article, Evo_Support_Knowledge::VIEWS, true );
	}

	public static function nothing_found( string $query, string $place, int $term, string $who ): void {
		global $wpdb;

		$query = self::normal( $query );
		if ( mb_strlen( $query ) < 2 ) {
			return;
		}

		$table = Evo_Support_Schema::table( 'help_log' );
		list( $words, $hashes ) = self::query_match( $query );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$again = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM %i WHERE kind = 'search' AND who = %s AND created_at >= %s AND ( query = %s"
				. ' OR query_hash IN (' . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ')'
				. ' ) LIMIT 1',
				array_merge( array( $table, $who, Evo_Support_Time::mysql( time() - 10 * MINUTE_IN_SECONDS ), $words ), $hashes )
			)
		);
		if ( $again || ! self::by_address( 'help-search', array( 'query' => $query, 'ip' => '' ) ) ) {
			return;
		}

		$row = array(
			'kind'       => 'search',
			'query'      => $query,
			'place'      => in_array( $place, self::PLACES, true ) ? $place : 'centre',
			'term'       => $term,
			'who'        => $who,
			'created_at' => Evo_Support_Time::now(),
		);
		if ( Evo_Support_Stored::knowledge_wide() ) {
			$row['query']      = Evo_Support_Stored::store( $query, self::search_context(), Evo_Support_Stored::ROOMS['query'] );
			$row['query_hash'] = Evo_Support_Stored::is_kept( $row['query'] ) ? Evo_Support_Stored::hash( 'query', $query ) : '';
		}

		$wpdb->insert( $table, $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
	}

	public static function search_context(): string {
		return Evo_Support_Stored::context( 'help:query' );
	}

	public static function query_of( string $stored ): string {
		return (string) Evo_Support_Stored::read( $stored, self::search_context() );
	}

	private static function query_match( string $query ): array {
		if ( ! Evo_Support_Stored::knowledge_wide() ) {
			return array( $query, array( Evo_Support_Stored::NO_HASH ) );
		}

		return array( strtolower( trim( $query ) ), Evo_Support_Stored::hashes( 'query', $query ) );
	}

	public static function normal( string $query ): string {
		$query = mb_strtolower( trim( (string) preg_replace( '/\s+/u', ' ', sanitize_text_field( $query ) ) ), 'UTF-8' );

		return mb_substr( $query, 0, 190 );
	}

	public static function searches(): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'help_log' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows      = self::merged( (array) $wpdb->get_results( $wpdb->prepare( "SELECT MAX(query) AS query, COUNT(*) AS times, MAX(created_at) AS last, MAX(id) AS last_id, GROUP_CONCAT(DISTINCT place ORDER BY place) AS places FROM %i WHERE kind = 'search' AND created_at >= %s GROUP BY IF( %d = 1 AND query_hash <> '', query_hash, query ) ORDER BY times DESC, last DESC LIMIT 40", $table, self::since(), (int) Evo_Support_Stored::knowledge_wide() ), ARRAY_A ) );
		$dismissed = self::dismissed();
		$out       = array();

		foreach ( $rows as $row ) {
			$query = (string) $row['query'];
			$taken = self::dismissed_entry( $dismissed, $query );
			if ( null !== $taken && (int) ( $taken['last'] ?? 0 ) >= (int) $row['last_id'] ) {
				continue;
			}
			if ( ! empty( Evo_Support_Knowledge_Index::search( $query, 1, true, 'all' ) ) ) {
				continue;
			}
			$out[] = array(
				'query'    => $query,
				'times'    => (int) $row['times'],
				'last'     => Evo_Support_Time::ms( (string) $row['last'] ),
				'lastText' => self::day( (string) $row['last'] ),
				'places'   => array_values( array_intersect( array( 'centre', 'tab' ), explode( ',', (string) $row['places'] ) ) ),
			);
			if ( count( $out ) >= 20 ) {
				break;
			}
		}

		return $out;
	}

	private static function dismissed(): array {
		$dismissed = get_option( self::DISMISSED, array() );

		return is_array( $dismissed ) ? $dismissed : array();
	}

	private static function merged( array $rows ): array {
		$out = array();

		foreach ( $rows as $row ) {
			$query = self::query_of( (string) $row['query'] );
			if ( '' === $query ) {
				continue;
			}
			if ( ! isset( $out[ $query ] ) ) {
				$out[ $query ] = array_merge( $row, array( 'query' => $query ) );
				continue;
			}
			$out[ $query ]['times']   = (int) $out[ $query ]['times'] + (int) $row['times'];
			$out[ $query ]['last']    = max( (string) $out[ $query ]['last'], (string) $row['last'] );
			$out[ $query ]['last_id'] = max( (int) $out[ $query ]['last_id'], (int) $row['last_id'] );
			$out[ $query ]['places']  = implode( ',', array_unique( array_merge( explode( ',', (string) $out[ $query ]['places'] ), explode( ',', (string) $row['places'] ) ) ) );
		}

		$out = array_values( $out );
		usort(
			$out,
			static function ( $a, $b ) {
				return array( (int) $b['times'], (string) $b['last'] ) <=> array( (int) $a['times'], (string) $a['last'] );
			}
		);

		return $out;
	}

	private static function dismissed_key( string $query ): string {
		$hash = Evo_Support_Stored::knowledge_active() ? Evo_Support_Stored::hash( 'query', $query ) : '';

		return '' === $hash ? $query : '#' . $hash;
	}

	private static function dismissed_keys( string $query ): array {
		$keys = array( $query );
		foreach ( Evo_Support_Stored::lookups( 'query', $query ) as $hash ) {
			$keys[] = '#' . $hash;
		}

		return $keys;
	}

	private static function dismissed_entry( array $dismissed, string $query ): ?array {
		foreach ( self::dismissed_keys( $query ) as $key ) {
			if ( isset( $dismissed[ $key ] ) && is_array( $dismissed[ $key ] ) ) {
				return $dismissed[ $key ];
			}
		}

		return null;
	}

	public static function dismiss( string $query, int $post = 0 ): void {
		global $wpdb;

		$dismissed = self::dismissed();
		$cutoff    = self::since();
		$query     = self::normal( $query );
		$table     = Evo_Support_Schema::table( 'help_log' );

		foreach ( $dismissed as $kept => $when ) {
			if ( ! is_array( $when ) || (string) ( $when['at'] ?? '' ) < $cutoff ) {
				unset( $dismissed[ $kept ] );
			}
		}

		foreach ( self::dismissed_keys( $query ) as $key ) {
			unset( $dismissed[ $key ] );
		}

		list( $words, $hashes ) = self::query_match( $query );

		$dismissed[ self::dismissed_key( $query ) ] = array(
			'at'   => Evo_Support_Time::now(),
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			'last' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM %i WHERE kind = 'search' AND ( query = %s" . ' OR query_hash IN (' . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ')' . ' )', array_merge( array( $table, $words ), $hashes ) ) ),
			'post' => $post,
		);

		update_option( self::DISMISSED, $dismissed, false );
	}

	public static function restore( string $query ): void {
		$dismissed = self::dismissed();
		foreach ( self::dismissed_keys( self::normal( $query ) ) as $key ) {
			unset( $dismissed[ $key ] );
		}

		update_option( self::DISMISSED, $dismissed, false );
	}

	public static function write( string $query, int $user ) {
		global $wpdb;

		$type = get_post_type_object( Evo_Support_Knowledge::POST_TYPE );
		if ( ! $type || ! user_can( $user, $type->cap->create_posts ) ) {
			return new WP_Error( 'evo_support_no_articles', __( 'You cannot write articles on this site.', 'evo-support' ), array( 'status' => 403 ) );
		}

		$query = self::normal( $query );
		if ( '' === $query ) {
			return new WP_Error( 'evo_support_no_search', __( 'This search does not exist.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$title = mb_strtoupper( mb_substr( $query, 0, 1 ) ) . mb_substr( $query, 1 );
		$post  = wp_insert_post(
			array(
				'post_type'   => Evo_Support_Knowledge::POST_TYPE,
				'post_status' => 'draft',
				'post_title'  => $title,
				'post_author' => $user,
				'meta_input'  => array(
					Evo_Support_Knowledge::AUDIENCE    => 'public',
					Evo_Support_Knowledge::FROM_SEARCH => $query,
				),
			),
			true
		);

		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$table = Evo_Support_Schema::table( 'help_log' );
		list( $words, $hashes ) = self::query_match( $query );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$term = (int) $wpdb->get_var( $wpdb->prepare( "SELECT term FROM %i WHERE kind = 'search' AND ( query = %s" . ' OR query_hash IN (' . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ')' . ' ) AND term > 0 GROUP BY term ORDER BY COUNT(*) DESC LIMIT 1', array_merge( array( $table, $words ), $hashes ) ) );
		if ( $term <= 0 ) {
			foreach ( Evo_Support_Knowledge_Index::search( $query, 5, true, 'auto' ) as $passage ) {
				if ( 'article' === $passage['source'] ) {
					$terms = wp_get_object_terms( (int) $passage['source_id'], Evo_Support_Knowledge::TAXONOMY, array( 'fields' => 'ids' ) );
					$term  = is_array( $terms ) && ! empty( $terms ) ? (int) $terms[0] : 0;
					break;
				}
			}
		}
		if ( $term > 0 && term_exists( $term, Evo_Support_Knowledge::TAXONOMY ) ) {
			wp_set_object_terms( (int) $post, array( $term ), Evo_Support_Knowledge::TAXONOMY );
		}

		self::dismiss( $query, (int) $post );

		return array(
			'id'      => (int) $post,
			'title'   => $title,
			'query'   => $query,
			'editUrl' => (string) get_edit_post_link( (int) $post, 'raw' ),
		);
	}

	public static function prune(): void {
		global $wpdb;

		$days = Evo_Support_Browsing::keep_days();
		if ( $days <= 0 ) {
			return;
		}

		$table  = Evo_Support_Schema::table( 'help_log' );
		$before = Evo_Support_Time::mysql( time() - ( max( $days, self::DAYS ) + 1 ) * DAY_IN_SECONDS );
		Evo_Support_Schema::in_slices(
			static function ( int $slice ) use ( $wpdb, $table, $before ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				return $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s ORDER BY created_at LIMIT %d', $table, $before, $slice ) );
			}
		);
	}
}
