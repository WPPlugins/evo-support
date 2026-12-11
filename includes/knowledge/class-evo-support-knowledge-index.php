<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Knowledge_Index {

	const FULLTEXT = 'evo_support_kb_fulltext';

	const SYNC = 'evo_support_knowledge_sync';

	const BATCH = 25;

	const PASSAGE = 1200;

	const MOST = 200;

	const STOPWORDS = array( 'a', 'about', 'an', 'and', 'are', 'as', 'at', 'be', 'by', 'can', 'com', 'de', 'did', 'do', 'does', 'en', 'for', 'from', 'has', 'have', 'how', 'i', 'in', 'is', 'it', 'la', 'me', 'my', 'of', 'on', 'or', 'our', 'that', 'the', 'this', 'to', 'und', 'was', 'we', 'what', 'when', 'where', 'which', 'who', 'why', 'will', 'with', 'www', 'you', 'your' );

	const POSTS = array( 'post', 'page' );

	const LINKED = array( 'post', 'page', 'woocommerce/products', 'website' );

	const READING = 'evo_support_kb_reading';

	const READ_SOURCES = 'evo_support_kb_read';

	const PER_PAGE = 50;

	const CUT = 2;

	const CUT_OPTION = 'evo_support_kb_cut';

	public static function init(): void {
		add_action( 'wp_after_insert_post', array( __CLASS__, 'post_saved' ), 20, 2 );
		add_action( 'deleted_post', array( __CLASS__, 'post_deleted' ) );
		add_action( 'added_post_meta', array( __CLASS__, 'meta_changed' ), 10, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'meta_changed' ), 10, 3 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'meta_changed' ), 10, 3 );
		add_action( 'set_object_terms', array( __CLASS__, 'terms_changed' ), 10, 4 );
		add_action( 'evo_support_knowledge_changed', array( __CLASS__, 'integration_changed' ), 10, 2 );
		add_action( self::SYNC, array( __CLASS__, 'sync' ) );
		add_action( 'init', array( __CLASS__, 'maybe_read_again' ), 30 );
	}

	public static function maybe_read_again(): void {
		$cut = get_option( self::CUT_OPTION );
		if ( is_array( $cut ) && (int) ( $cut['cut'] ?? 0 ) >= self::CUT ) {
			return;
		}
		if ( ! is_array( $cut ) ) {
			update_option(
				self::CUT_OPTION,
				array(
					'cut'   => 0,
					'after' => 0,
				),
				true
			);
		}
		self::schedule();
	}

	public static function read_articles_again( int $count ): bool {
		$cut = get_option( self::CUT_OPTION );
		if ( is_array( $cut ) && (int) ( $cut['cut'] ?? 0 ) >= self::CUT ) {
			return false;
		}

		$after = is_array( $cut ) ? (int) ( $cut['after'] ?? 0 ) : 0;
		$all   = get_posts(
			array(
				'post_type'        => Evo_Support_Knowledge::POST_TYPE,
				'post_status'      => array_values( get_post_stati() ),
				'fields'           => 'ids',
				'numberposts'      => -1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				Evo_Support_Knowledge::ALL => true,
			)
		);
		$ids   = array_slice( array_values( array_filter( array_map( 'intval', (array) $all ), static fn( $id ) => $id > $after ) ), 0, $count );

		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( $post instanceof WP_Post ) {
				self::index( $post );
			}
		}

		$more = count( $ids ) >= $count;
		update_option(
			self::CUT_OPTION,
			$more ? array(
				'cut'   => 0,
				'after' => (int) end( $ids ),
			) : array( 'cut' => self::CUT ),
			true
		);

		return $more;
	}

	public static function make_fulltext(): void {
		Evo_Support_Knowledge_Part::passages()->make_fulltext();
	}

	public static function has_fulltext(): bool {
		return Evo_Support_Knowledge_Part::passages()->has_fulltext();
	}

	public static function post_saved( $post_id, $post = null ): void {
		$post = get_post( $post_id );

		if ( ! $post instanceof WP_Post || in_array( $post->post_type, array( 'revision', 'attachment', 'nav_menu_item' ), true ) ) {
			return;
		}

		if ( Evo_Support_Knowledge::POST_TYPE === $post->post_type || Evo_Support_Knowledge::QUESTIONS === $post->post_type ) {
			self::index( $post );
			return;
		}

		if ( ! in_array( $post->post_type, self::POSTS, true ) && ! Evo_Support_Knowledge_Sources::chosen_type( $post->post_type ) ) {
			return;
		}

		if ( Evo_Support_Knowledge_Sources::covers( $post ) ) {
			self::index( $post );
		} else {
			self::remove( self::source_of_type( $post->post_type ), (int) $post->ID );
		}
	}

	public static function source_of_type( string $type ): string {
		return 'page' === $type ? 'page' : 'post';
	}

	public static function post_deleted( $post_id ): void {
		self::drop(
			array(
				'sources'   => array( 'article', 'question', 'post', 'page' ),
				'source_id' => (int) $post_id,
			)
		);
	}

	private static function drop( array $which ): void {
		if ( Evo_Support_Knowledge_Part::by_values() ) {
			Evo_Support_Knowledge_Part::passages()->drop( $which );
		}
	}

	public static function meta_changed( $meta_id, $post_id, $meta_key ): void {
		global $wpdb;

		if ( Evo_Support_Knowledge::AUDIENCE !== $meta_key || get_post_type( (int) $post_id ) !== Evo_Support_Knowledge::POST_TYPE ) {
			return;
		}

		$public = Evo_Support_Knowledge::is_open( (int) $post_id );
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			Evo_Support_Schema::table( 'passages' ),
			array(
				'public' => $public ? 1 : 0,
				'url'    => $public ? (string) get_permalink( (int) $post_id ) : '',
			),
			array(
				'source'    => 'article',
				'source_id' => (int) $post_id,
			)
		);
	}

	public static function terms_changed( $object_id, $terms, $tt_ids, $taxonomy ): void {
		global $wpdb;

		if ( Evo_Support_Knowledge_Bases::TAXONOMY === $taxonomy ) {
			$type = get_post_type( (int) $object_id );
			if ( Evo_Support_Knowledge::POST_TYPE === $type ) {
				self::rebase( 'article', (int) $object_id );
			} elseif ( Evo_Support_Knowledge::QUESTIONS === $type ) {
				self::rebase( 'question', (int) $object_id );
			}
			return;
		}

		$post = get_post( (int) $object_id );
		if ( ! $post instanceof WP_Post || ( 'category' === $taxonomy ? 'post' !== $post->post_type : ! Evo_Support_Knowledge_Sources::chosen_type( $post->post_type ) ) ) {
			return;
		}

		$table   = Evo_Support_Schema::table( 'passages' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$read    = (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM %i WHERE source = 'post' AND source_id = %d LIMIT 1", $table, $post->ID ) );
		$covered = Evo_Support_Knowledge_Sources::covers( $post );

		if ( $covered && ! $read ) {
			self::index( $post );
		} elseif ( ! $covered && $read ) {
			self::remove( 'post', (int) $post->ID );
		}
	}

	public static function index( WP_Post $post ): void {
		$source = Evo_Support_Knowledge::POST_TYPE === $post->post_type ? 'article' : ( Evo_Support_Knowledge::QUESTIONS === $post->post_type ? 'question' : self::source_of_type( $post->post_type ) );

		if ( 'publish' !== $post->post_status || '' !== $post->post_password ) {
			self::remove( $source, (int) $post->ID );
			return;
		}

		$title = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
		$url   = '';

		switch ( $source ) {
			case 'article':
				$public   = Evo_Support_Knowledge::is_open( $post );
				$url      = $public ? (string) get_permalink( $post ) : '';
				$sections = self::sections_of_html( (string) $post->post_content );
				$excerpt = trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $post->post_excerpt ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
				if ( '' !== $excerpt ) {
					array_unshift(
						$sections,
						array(
							'heading' => '',
							'lines'   => array( $excerpt ),
						)
					);
				}
				break;
			case 'question':
				$public   = false;
				$sections = array(
					array(
						'heading' => '',
						'lines'   => array_merge( array( $title ), self::lines( wpautop( (string) $post->post_content ) ) ),
					),
				);
				break;
			default:
				$public   = false;
				$url      = (string) get_permalink( $post );
				$sections = self::sections_of_html( (string) $post->post_content );
		}

		self::replace( $source, (int) $post->ID, $title, $url, $public, self::cut( $sections ) );

		if ( 'article' === $source ) {
			update_post_meta( $post->ID, Evo_Support_Knowledge::READ, Evo_Support_Time::now() );
		}
	}

	public static function replace( string $source, int $source_id, string $title, string $url, bool $public, array $passages ): void {
		Evo_Support_Knowledge_Part::passages()->replace( $source, $source_id, $title, $url, $public, $passages );
	}

	public static function bases_of( string $source, int $source_id ): string {
		if ( 'article' === $source ) {
			return Evo_Support_Knowledge_Bases::packed( array_intersect( Evo_Support_Knowledge_Bases::of_article( $source_id ), Evo_Support_Knowledge_Sources::article_bases() ) );
		}

		return Evo_Support_Knowledge_Bases::packed( Evo_Support_Knowledge_Sources::bases_of_passages( $source, $source_id ) );
	}

	public static function rebase( string $source, int $source_id = 0 ): void {
		global $wpdb;

		if ( 0 === $source_id && in_array( $source, array( 'article', 'question' ), true ) ) {
			$table = Evo_Support_Schema::table( 'passages' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT source_id FROM %i WHERE source = %s", $table, $source ) ) as $id ) {
				if ( (int) $id > 0 ) {
					self::rebase( $source, (int) $id );
				}
			}
			return;
		}

		$where = 0 === $source_id ? array( 'source' => $source ) : array(
			'source'    => $source,
			'source_id' => $source_id,
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update( Evo_Support_Schema::table( 'passages' ), array( 'bases' => self::bases_of( $source, $source_id ) ), $where );
	}

	public static function base_removed( int $base ): void {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'passages' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET bases = REPLACE( bases, %s, ',' ) WHERE bases LIKE %s", $table, ',' . $base . ',', '%,' . $base . ',%' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET bases = '' WHERE bases = ','", $table ) );
	}

	public static function adopt_passages( int $from ): void {
		global $wpdb;

		if ( $from >= 3 || Evo_Support_Knowledge_Bases::first() < 1 ) {
			return;
		}

		$table = Evo_Support_Schema::table( 'passages' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET bases = %s WHERE bases = ''", $table, Evo_Support_Knowledge_Bases::packed( array( Evo_Support_Knowledge_Bases::first() ) ) ) );
	}

	public static function remove( string $source, int $source_id ): void {
		Evo_Support_Knowledge_Part::passages()->remove( $source, $source_id );
	}

	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::SYNC ) ) {
			wp_schedule_single_event( time(), self::SYNC );
		}
	}

	public static function sync(): void {
		Evo_Support_Knowledge::maybe_install();

		$more = Evo_Support_Knowledge_Sources::read_files( 2 );
		$more = self::read_integrations( 4 ) || $more;
		$more = Evo_Support_Knowledge_Websites::read() || $more;
		$more = self::read_articles_again( self::BATCH ) || $more;

		self::prune();

		$pending = self::pending();
		foreach ( array_slice( $pending, 0, self::BATCH ) as $post_id ) {
			$post = get_post( $post_id );
			if ( $post ) {
				self::index( $post );
			}
		}

		if ( $more || count( $pending ) > self::BATCH ) {
			wp_schedule_single_event( time() + 10, self::SYNC );
		}
	}

	public static function integration_sources(): array {
		return class_exists( 'Evo_Support_Integrations' ) ? Evo_Support_Integrations::knowledge_sources() : array();
	}

	public static function integration_changed( $source, $key = '' ): void {
		$source = (string) $source;
		$key    = (string) $key;

		if ( '' === $source || ! class_exists( 'Evo_Support_Integrations' ) ) {
			return;
		}

		if ( '' === $key ) {
			self::read_whole( $source );
			return;
		}

		$document = Evo_Support_Integrations::knowledge_document( $source, $key );
		if ( null === $document ) {
			self::remove_key( $source, $key );
		} else {
			self::put_document( $source, $document );
		}
	}

	public static function read_whole( string $source ): void {
		$reading            = self::reading();
		$reading[ $source ] = array(
			'page'    => 1,
			'started' => Evo_Support_Time::now(),
		);

		update_option( self::READING, $reading, false );
		self::schedule();
	}

	public static function reading(): array {
		$reading = get_option( self::READING, array() );

		return is_array( $reading ) ? $reading : array();
	}

	public static function read_integrations( int $pages ): bool {
		$read    = get_option( self::READ_SOURCES, array() );
		$read    = is_array( $read ) ? $read : array();
		$reading = self::reading();
		$on      = array();

		foreach ( self::integration_sources() as $source ) {
			$on[ $source['id'] ] = (bool) $source['on'];
			if ( ! isset( $reading[ $source['id'] ] ) && ( $source['on'] ? empty( $read[ $source['id'] ] ) : ! empty( $read[ $source['id'] ] ) ) ) {
				$reading[ $source['id'] ] = array(
					'page'    => 1,
					'started' => Evo_Support_Time::now(),
				);
			}
		}

		foreach ( array_keys( $reading ) as $source ) {
			while ( $pages > 0 && isset( $reading[ $source ] ) ) {
				--$pages;
				$given = Evo_Support_Integrations::knowledge( (string) $source, (int) $reading[ $source ]['page'], self::PER_PAGE );
				foreach ( (array) $given['passages'] as $document ) {
					self::put_document( (string) $source, $document );
				}

				if ( ! empty( $given['more'] ) ) {
					++$reading[ $source ]['page'];
					continue;
				}

				if ( ! empty( $on[ $source ] ) ) {
					self::drop(
						array(
							'sources' => array( (string) $source ),
							'before'  => (string) $reading[ $source ]['started'],
						)
					);
					$read[ $source ] = Evo_Support_Time::now();
				} else {
					self::drop( array( 'sources' => array( (string) $source ) ) );
					unset( $read[ $source ] );
				}
				unset( $reading[ $source ] );
			}
		}

		update_option( self::READING, $reading, false );
		update_option( self::READ_SOURCES, $read, false );

		return ! empty( $reading );
	}

	public static function put_document( string $source, array $document ): void {
		Evo_Support_Knowledge_Part::passages()->put_document( $source, $document );
	}

	public static function put_keyed( string $source, int $source_id, string $key, string $title, string $url, array $sections ): void {
		Evo_Support_Knowledge_Part::passages()->put_keyed( $source, $source_id, $key, $title, $url, $sections );
	}

	public static function remove_key( string $source, string $key ): void {
		Evo_Support_Knowledge_Part::passages()->remove_key( $source, $key );
	}

	public static function remove_keyed( string $source, int $source_id, string $key ): void {
		Evo_Support_Knowledge_Part::passages()->remove_keyed( $source, $source_id, $key );
	}

	public static function keys( string $source, int $source_id ): array {
		return Evo_Support_Knowledge_Part::passages()->keys( $source, $source_id );
	}

	public static function has_key( string $source, int $source_id, string $key ): bool {
		return Evo_Support_Knowledge_Part::passages()->has_key( $source, $source_id, $key );
	}

	public static function pending(): array {
		global $wpdb;

		$covered = Evo_Support_Knowledge_Sources::covered_ids();
		if ( empty( $covered ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'passages' );
		$read  = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT source_id, MIN(updated_at) AS at FROM %i WHERE source IN ('post','page') GROUP BY source_id", $table ) ) as $row ) {
			$read[ (int) $row->source_id ] = (string) $row->at;
		}

		$pending = array();
		foreach ( array_chunk( $covered, 500 ) as $chunk ) {
			$posts = get_posts(
				array(
					'post__in'               => array_map( 'intval', $chunk ),
					'post_type'              => array_values( get_post_types() ),
					'post_status'            => array_values( get_post_stati() ),
					'numberposts'            => -1,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					Evo_Support_Knowledge::ALL => true,
				)
			);
			foreach ( $posts as $post ) {
				$id = (int) $post->ID;
				if ( ! isset( $read[ $id ] ) || (string) $post->post_modified_gmt > $read[ $id ] ) {
					$pending[] = $id;
				}
			}
		}

		return $pending;
	}

	public static function prune(): void {
		global $wpdb;

		$covered = array_flip( Evo_Support_Knowledge_Sources::covered_ids() );
		$table   = Evo_Support_Schema::table( 'passages' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT source, source_id FROM %i WHERE source IN ('post','page')", $table ) );

		foreach ( $rows as $row ) {
			if ( ! isset( $covered[ (int) $row->source_id ] ) ) {
				self::remove( (string) $row->source, (int) $row->source_id );
			}
		}
	}

	public static function sections_of_html( string $html ): array {
		Evo_Support_Knowledge_Part::owner();

		return WordPlus_SDK_Knowledge_Text::sections_of_html( $html );
	}

	public static function sections_of_markup( string $html ): array {
		Evo_Support_Knowledge_Part::owner();

		return WordPlus_SDK_Knowledge_Text::sections_of_markup( $html );
	}

	public static function text_of_html( string $html ): string {
		Evo_Support_Knowledge_Part::owner();

		return WordPlus_SDK_Knowledge_Text::text_of_html( $html );
	}

	public static function lines( string $html ): array {
		Evo_Support_Knowledge_Part::owner();

		return WordPlus_SDK_Knowledge_Text::lines( $html );
	}

	public static function cut( array $sections ): array {
		Evo_Support_Knowledge_Part::owner();

		return WordPlus_SDK_Knowledge_Text::cut( $sections );
	}

	public static function search( string $query, int $limit = 5, bool $public_only = true, string $match = 'auto', ?array $bases = null, bool $linked = false ): array {
		global $wpdb;

		return self::search_in( $wpdb, $query, $limit, $public_only, $match, self::has_fulltext(), $bases, $linked );
	}

	public static function search_in( $db, string $query, int $limit, bool $public_only, string $match, bool $fulltext, ?array $bases = null, bool $linked = false ): array {
		if ( $public_only ) {
			$seen  = $linked ? Evo_Support_Knowledge_Bases::visible( 'tab' ) : Evo_Support_Knowledge::shown_bases();
			$bases = array_values( array_intersect( null === $bases ? $seen : array_map( 'intval', $bases ), $seen ) );
		}

		if ( ! Evo_Support_Knowledge_Part::by_values() ) {
			return array();
		}

		return Evo_Support_Knowledge_Part::passages()->search(
			$query,
			$limit,
			array(
				'db'       => $db,
				'only'     => self::only( $public_only, $linked ),
				'groups'   => $bases,
				'match'    => $match,
				'fulltext' => $fulltext,
			)
		);
	}

	public static function words( string $query ): array {
		Evo_Support_Knowledge_Part::owner();

		return WordPlus_SDK_Knowledge_Text::words( $query );
	}

	private static function only( bool $public_only, bool $linked = false ): array {
		if ( ! $public_only ) {
			return array();
		}

		return $linked
			? array(
				'sources' => self::LINKED,
				'linked'  => true,
				'grouped' => true,
			)
			: array(
				'public'  => true,
				'sources' => array( 'article' ),
				'grouped' => true,
			);
	}
}
