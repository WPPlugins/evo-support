<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Knowledge {

	const POST_TYPE = 'wordplus_kb_article';

	const TAXONOMY = 'evo_support_topic';

	const QUESTIONS = 'wordplus_kb_question';

	const ALL = 'evo_support_all';

	const AUDIENCE = 'evo_support_audience';

	const NEVER_SUGGEST = 'evo_support_never_suggest';

	const ORDER = 'evo_support_order';

	const VIEWS = '_evo_support_views';

	const READ = '_evo_support_read';

	const FROM_SEARCH = '_evo_support_search';

	const SCHEMA = 4;

	const SEALED_SCHEMA = 4;

	const DB_OPTION = 'evo_support_kb_db';

	const FLUSH = 'evo_support_kb_flush';

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		add_action( 'evo_support_install', array( __CLASS__, 'install' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'maybe_install' ), 1 );
		add_filter( 'evo_support_settings_defaults', array( __CLASS__, 'settings_defaults' ) );
		add_action( 'add_option_' . Evo_Support_Settings::OPTION, array( __CLASS__, 'settings_added' ), 10, 2 );
		add_action( 'update_option_' . Evo_Support_Settings::OPTION, array( __CLASS__, 'settings_changed' ), 10, 2 );
		add_action( 'pre_get_posts', array( __CLASS__, 'hide_from_visitors' ) );
		add_filter( 'rest_request_before_callbacks', array( __CLASS__, 'rest_guard' ), 10, 3 );
		add_filter( 'rest_prepare_' . self::POST_TYPE, array( __CLASS__, 'rest_prepare' ), 10, 3 );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'sitemap_args' ), 10, 2 );
		add_filter( 'oembed_request_post_id', array( __CLASS__, 'oembed_post_id' ) );
		add_action( 'evo_support_daily', array( 'Evo_Support_Knowledge_Feedback', 'prune' ) );
		add_action( 'evo_support_daily', array( 'Evo_Support_Knowledge_Index', 'schedule' ) );

		Evo_Support_Knowledge_Bases::init();
		Evo_Support_Knowledge_Index::init();
		Evo_Support_Knowledge_Sources::init();
		Evo_Support_Knowledge_Websites::init();
		Evo_Support_Knowledge_Proposals::init();
		Evo_Support_Knowledge_Rest::init();
		Evo_Support_Help_Centre::init();
		Evo_Support_Knowledge_Admin::init();
		Evo_Support_Knowledge_Chat::init();
	}

	public static function settings_defaults( $defaults ): array {
		return array_merge(
			(array) $defaults,
			array(
				'helpLead' => '',
				'helpHint' => '',
			)
		);
	}

	public static function register(): void {
		$help = self::help_on();
		$slug = self::slug();
		$cap  = Evo_Support_Team::CAPABILITY;
		$used = self::articles_on();

		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			array(
				'labels'             => self::taxonomy_labels(),
				'description'        => __( 'The categories of the help center.', 'evo-support' ),
				'public'             => $help,
				'publicly_queryable' => $help,
				'hierarchical'       => true,
				'show_ui'            => $used,
				'show_in_menu'       => false,
				'show_in_nav_menus'  => $help,
				'show_in_rest'       => true,
				'rest_base'          => 'evo-support-topics',
				'show_tagcloud'      => false,
				'show_in_quick_edit' => true,
				'show_admin_column'  => false,
				'query_var'          => self::TAXONOMY,
				'rewrite'            => $help ? array(
					'slug'         => $slug . '/category',
					'with_front'   => false,
					'hierarchical' => false,
				) : false,
				'capabilities'       => array(
					'manage_terms' => $cap,
					'edit_terms'   => $cap,
					'delete_terms' => $cap,
					'assign_terms' => $cap,
				),
			)
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => self::labels(),
				'description'         => __( 'The articles of the help center, which the assistant answers from.', 'evo-support' ),
				'public'              => $help,
				'publicly_queryable'  => $help,
				'exclude_from_search' => ! $help,
				'show_ui'             => $used,
				'show_in_menu'        => $used ? Evo_Support_Admin::MENU : false,
				'show_in_nav_menus'   => $help,
				'show_in_admin_bar'   => $used,
				'show_in_rest'        => true,
				'rest_base'           => 'evo-support-articles',
				'menu_icon'           => 'dashicons-book',
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author', 'custom-fields' ),
				'taxonomies'          => array( self::TAXONOMY ),
				'has_archive'         => $help ? $slug : false,
				'query_var'           => self::POST_TYPE,
				'rewrite'             => $help ? array(
					'slug'       => $slug,
					'with_front' => false,
					'feeds'      => false,
					'pages'      => false,
				) : false,
				'capability_type'     => array( 'evo_support_article', 'evo_support_articles' ),
				'capabilities'        => array(
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'edit_private_posts'     => $cap,
					'edit_published_posts'   => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'delete_posts'           => $cap,
					'delete_private_posts'   => $cap,
					'delete_published_posts' => $cap,
					'delete_others_posts'    => $cap,
					'create_posts'           => $cap,
				),
				'map_meta_cap'        => true,
				'delete_with_user'    => false,
			)
		);

		register_post_meta(
			self::POST_TYPE,
			self::AUDIENCE,
			array(
				'type'              => 'string',
				'description'       => __( 'Who the article is shown to.', 'evo-support' ),
				'single'            => true,
				'default'           => 'public',
				'show_in_rest'      => array(
					'schema' => array(
						'type' => 'string',
						'enum' => array( 'public', 'assistant' ),
					),
				),
				'sanitize_callback' => array( __CLASS__, 'sanitize_audience' ),
				'auth_callback'     => array( __CLASS__, 'can_edit_meta' ),
			)
		);

		register_post_meta(
			self::POST_TYPE,
			self::NEVER_SUGGEST,
			array(
				'type'              => 'boolean',
				'description'       => __( 'Whether the article is never suggested in Popular.', 'evo-support' ),
				'single'            => true,
				'default'           => false,
				'show_in_rest'      => true,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'auth_callback'     => array( __CLASS__, 'can_edit_meta' ),
			)
		);

		register_term_meta(
			self::TAXONOMY,
			self::ORDER,
			array(
				'type'              => 'integer',
				'description'       => __( 'The place of the category in the help center, lower first.', 'evo-support' ),
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => true,
				'sanitize_callback' => array( __CLASS__, 'sanitize_order' ),
				'auth_callback'     => array( __CLASS__, 'can_edit_term_meta' ),
			)
		);

		register_post_type(
			self::QUESTIONS,
			array(
				'labels'          => array(
					'name'          => _x( 'Questions with answers', 'post type general name', 'evo-support' ),
					'singular_name' => _x( 'Question with its answer', 'post type singular name', 'evo-support' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'can_export'      => true,
				'supports'        => array( 'title', 'editor', 'revisions' ),
				'capability_type' => array( 'evo_support_question', 'evo_support_questions' ),
				'capabilities'    => array(
					'edit_posts'             => Evo_Support_Team::MANAGE,
					'edit_others_posts'      => Evo_Support_Team::MANAGE,
					'edit_private_posts'     => Evo_Support_Team::MANAGE,
					'edit_published_posts'   => Evo_Support_Team::MANAGE,
					'publish_posts'          => Evo_Support_Team::MANAGE,
					'read_private_posts'     => Evo_Support_Team::MANAGE,
					'delete_posts'           => Evo_Support_Team::MANAGE,
					'delete_private_posts'   => Evo_Support_Team::MANAGE,
					'delete_published_posts' => Evo_Support_Team::MANAGE,
					'delete_others_posts'    => Evo_Support_Team::MANAGE,
					'create_posts'           => Evo_Support_Team::MANAGE,
				),
				'map_meta_cap'    => true,
			)
		);
	}

	private static function labels(): array {
		return array(
			'name'                     => _x( 'Articles', 'post type general name', 'evo-support' ),
			'singular_name'            => _x( 'Article', 'post type singular name', 'evo-support' ),
			'add_new'                  => __( 'Add article', 'evo-support' ),
			'add_new_item'             => __( 'Add article', 'evo-support' ),
			'new_item'                 => __( 'New article', 'evo-support' ),
			'edit_item'                => __( 'Edit Article', 'evo-support' ),
			'view_item'                => __( 'View article', 'evo-support' ),
			'view_items'               => __( 'View articles', 'evo-support' ),
			'search_items'             => __( 'Search Articles', 'evo-support' ),
			'not_found'                => __( 'No articles found.', 'evo-support' ),
			'not_found_in_trash'       => __( 'No articles found in the Trash.', 'evo-support' ),
			'all_items'                => __( 'Articles', 'evo-support' ),
			'archives'                 => __( 'Help', 'evo-support' ),
			'attributes'               => __( 'Article attributes', 'evo-support' ),
			'insert_into_item'         => __( 'Insert into the article', 'evo-support' ),
			'uploaded_to_this_item'    => __( 'Uploaded to this article', 'evo-support' ),
			'featured_image'           => __( 'Featured image', 'evo-support' ),
			'set_featured_image'       => __( 'Set featured image', 'evo-support' ),
			'remove_featured_image'    => __( 'Remove', 'evo-support' ),
			'use_featured_image'       => __( 'Use as featured image', 'evo-support' ),
			'menu_name'                => __( 'Articles', 'evo-support' ),
			'filter_items_list'        => __( 'Filter the articles', 'evo-support' ),
			'items_list_navigation'    => __( 'Pages of articles', 'evo-support' ),
			'items_list'               => __( 'Articles', 'evo-support' ),
			'item_published'           => __( 'Article published.', 'evo-support' ),
			'item_published_privately' => __( 'Article published privately.', 'evo-support' ),
			'item_reverted_to_draft'   => __( 'Article reverted to draft.', 'evo-support' ),
			'item_scheduled'           => __( 'Article scheduled.', 'evo-support' ),
			'item_updated'             => __( 'Article updated.', 'evo-support' ),
			'item_link'                => __( 'Article link', 'evo-support' ),
			'item_link_description'    => __( 'A link to an article of the help center.', 'evo-support' ),
		);
	}

	private static function taxonomy_labels(): array {
		return array(
			'name'                  => _x( 'Categories', 'taxonomy general name', 'evo-support' ),
			'singular_name'         => _x( 'Category', 'taxonomy singular name', 'evo-support' ),
			'search_items'          => __( 'Search Categories', 'evo-support' ),
			'all_items'             => __( 'All categories', 'evo-support' ),
			'parent_item'           => __( 'Parent category', 'evo-support' ),
			'parent_item_colon'     => __( 'Parent category:', 'evo-support' ),
			'edit_item'             => __( 'Edit Category', 'evo-support' ),
			'view_item'             => __( 'View category', 'evo-support' ),
			'update_item'           => __( 'Update Category', 'evo-support' ),
			'add_new_item'          => __( 'Add New Category', 'evo-support' ),
			'new_item_name'         => __( 'New category name', 'evo-support' ),
			'not_found'             => __( 'No categories found.', 'evo-support' ),
			'no_terms'              => __( 'No categories', 'evo-support' ),
			'menu_name'             => __( 'Categories', 'evo-support' ),
			'back_to_items'         => __( '← Go to Categories', 'evo-support' ),
			'items_list_navigation' => __( 'Pages of categories', 'evo-support' ),
			'items_list'            => __( 'Categories', 'evo-support' ),
			'item_link'             => __( 'Category link', 'evo-support' ),
			'item_link_description' => __( 'A link to a category of the help center.', 'evo-support' ),
		);
	}

	public static function sanitize_audience( $value ): string {
		return 'assistant' === $value ? 'assistant' : 'public';
	}

	public static function sanitize_order( $value ): int {
		return is_numeric( $value ) ? (int) $value : 0;
	}

	public static function can_edit_meta( $allowed, $meta_key = '', $post_id = 0 ): bool {
		return current_user_can( 'edit_post', (int) $post_id );
	}

	public static function can_edit_term_meta(): bool {
		return current_user_can( Evo_Support_Team::CAPABILITY );
	}

	public static function help_on(): bool {
		return ! empty( Evo_Support_Knowledge_Bases::visible( 'help' ) );
	}

	public static function tab_on( ?array $bases = null ): bool {
		return ! empty( Evo_Support_Knowledge_Bases::visible( 'tab', $bases ) );
	}

	public static function articles_on(): bool {
		return ! empty( Evo_Support_Knowledge_Sources::article_bases() );
	}

	public static function shown_bases(): array {
		return array_values( array_intersect( Evo_Support_Knowledge_Bases::visible( 'any' ), Evo_Support_Knowledge_Sources::article_bases() ) );
	}

	public static function slug(): string {
		$slug = sanitize_title( (string) Evo_Support_Settings::get( 'helpSlug' ) );

		return '' === $slug ? 'help' : $slug;
	}

	public static function help_url(): string {
		if ( '' !== (string) get_option( 'permalink_structure' ) ) {
			return home_url( user_trailingslashit( '/' . self::slug(), 'post_type_archive' ) );
		}

		return add_query_arg( 'post_type', self::POST_TYPE, home_url( '/' ) );
	}

	public static function audience( $post ): string {
		$post = get_post( $post );

		return $post && 'assistant' === get_post_meta( $post->ID, self::AUDIENCE, true ) ? 'assistant' : 'public';
	}

	public static function is_open( $post ): bool {
		$post = get_post( $post );

		return $post instanceof WP_Post
			&& self::POST_TYPE === $post->post_type
			&& 'publish' === $post->post_status
			&& '' === $post->post_password
			&& 'public' === self::audience( $post );
	}

	public static function is_public( $post ): bool {
		$post = get_post( $post );

		return $post instanceof WP_Post && self::is_open( $post ) && ! empty( array_intersect( Evo_Support_Knowledge_Bases::of_article( (int) $post->ID ), self::shown_bases() ) );
	}

	public static function search( string $query, int $limit = 5, bool $public_only = true, ?array $bases = null ): array {
		return Evo_Support_Knowledge_Index::search( $query, $limit, $public_only, $public_only ? 'all' : 'auto', $bases );
	}

	public static function quoted( int $article_id ): void {
		Evo_Support_Knowledge_Feedback::quoted( $article_id );
	}

	public static function article( int $article_id ): ?array {
		$post = get_post( $article_id );

		if ( ! $post || self::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return null;
		}

		$public = self::is_public( $post );

		return array(
			'id'     => (int) $post->ID,
			'title'  => get_the_title( $post ),
			'url'    => $public ? (string) get_permalink( $post ) : '',
			'public' => $public,
			'text'   => Evo_Support_Knowledge_Index::text_of_html( (string) $post->post_content ),
		);
	}

	public static function hide_from_visitors( $query ): void {
		if ( ! $query instanceof WP_Query || current_user_can( Evo_Support_Team::CAPABILITY ) || $query->get( self::ALL ) ) {
			return;
		}

		$types  = $query->get( 'post_type' );
		$listed = 'any' === $types
			|| in_array( self::POST_TYPE, (array) $types, true )
			|| ( empty( $types ) && ( $query->is_search() || $query->is_tax( self::TAXONOMY ) ) )
			|| ( empty( $types ) && absint( $query->get( 'p' ) ) > 0 )
			|| '' !== (string) $query->get( self::TAXONOMY );

		if ( ! $listed ) {
			return;
		}

		$query->set( 'meta_query', self::with_public_clause( $query->get( 'meta_query' ) ) );

		$hidden = self::hidden_ids();
		if ( empty( $hidden ) ) {
			return;
		}

		$asked = absint( $query->get( 'p' ) );
		if ( $asked > 0 && in_array( $asked, $hidden, true ) ) {
			$query->set( 'p', 0 );
			$query->set( 'post__in', array( 0 ) );
			return;
		}
		$in = array_filter( array_map( 'intval', (array) $query->get( 'post__in' ) ) );
		if ( ! empty( $in ) ) {
			$left = array_values( array_diff( $in, $hidden ) );
			$query->set( 'post__in', empty( $left ) ? array( 0 ) : $left );
		}

		$query->set( 'post__not_in', array_values( array_unique( array_merge( array_map( 'intval', (array) $query->get( 'post__not_in' ) ), $hidden ) ) ) );
	}

	public static function hidden_ids(): array {
		static $kept = array();

		$shown = self::shown_bases();
		$key   = implode( ',', $shown );
		if ( isset( $kept[ $key ] ) && ! defined( 'EVO_SUPPORT_TESTING' ) ) {
			return $kept[ $key ];
		}

		$args = array(
			'post_type'              => self::POST_TYPE,
			'post_status'            => array_values( get_post_stati() ),
			'fields'                 => 'ids',
			'numberposts'            => -1,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			self::ALL                => true,
		);
		if ( ! empty( $shown ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy'         => Evo_Support_Knowledge_Bases::TAXONOMY,
					'terms'            => array_map( 'intval', $shown ),
					'operator'         => 'NOT IN',
					'include_children' => false,
				),
			);
		}

		$kept[ $key ] = array_map( 'intval', (array) get_posts( $args ) );

		return $kept[ $key ];
	}

	public static function suggested_clause(): array {
		return array(
			'relation' => 'OR',
			array(
				'key'     => self::NEVER_SUGGEST,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => self::NEVER_SUGGEST,
				'value'   => '1',
				'compare' => '!=',
			),
		);
	}

	public static function with_public_clause( $meta_query ): array {
		$clause = array(
			'relation' => 'OR',
			array(
				'key'     => self::AUDIENCE,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => self::AUDIENCE,
				'value'   => 'assistant',
				'compare' => '!=',
			),
		);

		return empty( $meta_query ) || ! is_array( $meta_query ) ? array( $clause ) : array(
			'relation' => 'AND',
			$meta_query,
			$clause,
		);
	}

	public static function rest_guard( $response, $handler, $request ) {
		if ( is_wp_error( $response ) || ! $request instanceof WP_REST_Request ) {
			return $response;
		}

		if ( preg_match( '#^/wp/v2/evo-support-bases(/|$)#', $request->get_route() ) && ! current_user_can( Evo_Support_Team::CAPABILITY ) ) {
			return new WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.', 'evo-support' ), array( 'status' => rest_authorization_required_code() ) );
		}

		if ( ! preg_match( '#^/wp/v2/evo-support-articles/(\d+)#', $request->get_route(), $match ) ) {
			return $response;
		}

		$post = get_post( (int) $match[1] );
		if ( $post && self::POST_TYPE === $post->post_type && ! self::is_public( $post ) && ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'rest_post_invalid_id', __( 'This article does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		return $response;
	}

	public static function rest_prepare( $response, $post, $request ) {
		if ( $response instanceof WP_REST_Response && $post instanceof WP_Post && 'assistant' === self::audience( $post ) ) {
			$data = $response->get_data();
			unset( $data['permalink_template'], $data['generated_slug'] );
			$response->set_data( $data );
		}

		return $response;
	}

	public static function sitemap_args( $args, $post_type ): array {
		$args = (array) $args;

		if ( self::POST_TYPE === $post_type ) {
			$args['meta_query'] = self::with_public_clause( $args['meta_query'] ?? array() );
			$args['post__not_in'] = array_values( array_unique( array_merge( array_map( 'intval', (array) ( $args['post__not_in'] ?? array() ) ), self::hidden_ids() ) ) );
		}

		return $args;
	}

	public static function oembed_post_id( $post_id ): int {
		$post_id = (int) $post_id;

		if ( $post_id > 0 && self::POST_TYPE === get_post_type( $post_id ) && ! self::is_public( $post_id ) && ! current_user_can( Evo_Support_Team::CAPABILITY ) ) {
			return 0;
		}

		return $post_id;
	}

	public static function settings_added( $option, $value ): void {
		self::settings_changed( array(), $value );
	}

	public static function settings_changed( $old, $new ): void {
		$defaults = Evo_Support_Settings::defaults();
		$before   = array_merge( $defaults, is_array( $old ) ? $old : array() );
		$after    = array_merge( $defaults, is_array( $new ) ? $new : array() );

		if ( (bool) $before['helpOn'] !== (bool) $after['helpOn'] || (string) $before['helpSlug'] !== (string) $after['helpSlug'] ) {
			update_option( self::FLUSH, 1, true );
		}
	}

	public static function maybe_flush(): void {
		if ( get_option( self::FLUSH ) ) {
			delete_option( self::FLUSH );
			flush_rewrite_rules( false );
		}
	}

	public static function maybe_install(): void {
		if ( (int) get_option( self::DB_OPTION, 0 ) < self::SCHEMA && Evo_Support_Install::in_place() ) {
			self::install();
		}
	}

	public static function install(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset  = $wpdb->get_charset_collate();
		$passages = Evo_Support_Schema::table( 'passages' );
		$feedback = Evo_Support_Schema::table( 'feedback' );
		$log      = Evo_Support_Schema::table( 'help_log' );

		if ( (int) get_option( self::DB_OPTION, 0 ) < self::SEALED_SCHEMA && $log === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $log ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $wpdb->get_row( $wpdb->prepare( "SHOW INDEX FROM %i WHERE Key_name = %s", $log, 'kind_query' ) ) ) {
				$wpdb->query( $wpdb->prepare( "ALTER TABLE %i DROP INDEX kind_query", $log ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			}
		}

		dbDelta(
			array(
				"CREATE TABLE {$passages} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  source varchar(60) NOT NULL DEFAULT '',
  source_id bigint(20) unsigned NOT NULL DEFAULT 0,
  source_key varchar(100) NOT NULL DEFAULT '',
  part smallint(5) unsigned NOT NULL DEFAULT 0,
  public tinyint(1) unsigned NOT NULL DEFAULT 0,
  title varchar(1500) NOT NULL DEFAULT '',
  url varchar(500) NOT NULL DEFAULT '',
  text text NOT NULL,
  bases varchar(190) NOT NULL DEFAULT '',
  updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY source (source,source_id),
  KEY source_key (source,source_key),
  KEY public (public)
) {$charset};",
				"CREATE TABLE {$feedback} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  article bigint(20) unsigned NOT NULL DEFAULT 0,
  kind varchar(10) NOT NULL DEFAULT 'vote',
  vote varchar(5) NOT NULL DEFAULT '',
  text text NOT NULL,
  place varchar(10) NOT NULL DEFAULT '',
  page_url varchar(500) NOT NULL DEFAULT '',
  page_title varchar(255) NOT NULL DEFAULT '',
  page_type varchar(20) NOT NULL DEFAULT '',
  who char(40) NOT NULL DEFAULT '',
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  done_at datetime DEFAULT NULL,
  done_by bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY article (article,kind),
  KEY who (who,article)
) {$charset};",
				"CREATE TABLE {$log} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  kind varchar(10) NOT NULL DEFAULT '',
  article bigint(20) unsigned NOT NULL DEFAULT 0,
  query varchar(1200) NOT NULL DEFAULT '',
  query_hash varchar(64) NOT NULL DEFAULT '',
  place varchar(10) NOT NULL DEFAULT '',
  term bigint(20) unsigned NOT NULL DEFAULT 0,
  who char(40) NOT NULL DEFAULT '',
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY kind_article (kind,article,created_at),
  KEY kind_query (kind,query(100),created_at),
  KEY kind_hash (kind,query_hash,created_at),
  KEY created_at (created_at)
) {$charset};",
			)
		);

		Evo_Support_Knowledge_Index::make_fulltext();

		Evo_Support_Knowledge_Index::adopt_passages( (int) get_option( self::DB_OPTION, 0 ) );

		update_option( self::DB_OPTION, self::SCHEMA, true );
		update_option( self::FLUSH, 1, true );
		Evo_Support_Knowledge_Index::schedule();
	}

	public static function uninstall(): void {
		global $wpdb;

		self::forget_questions();
		Evo_Support_Knowledge_Websites::uninstall();

		foreach ( array( 'passages', 'feedback', 'help_log' ) as $name ) {
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', Evo_Support_Schema::table( $name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		}

		foreach ( array( self::DB_OPTION, self::FLUSH, Evo_Support_Knowledge_Index::FULLTEXT, Evo_Support_Knowledge_Index::READING, Evo_Support_Knowledge_Index::READ_SOURCES, Evo_Support_Knowledge_Index::CUT_OPTION, Evo_Support_Knowledge_Sources::OPTION, Evo_Support_Knowledge_Feedback::DISMISSED ) as $option ) {
			delete_option( $option );
		}

		delete_post_meta_by_key( self::VIEWS );
		delete_post_meta_by_key( self::READ );
		Evo_Support_Knowledge_Bases::uninstall();
		wp_unschedule_hook( Evo_Support_Knowledge_Index::SYNC );
		Evo_Support_Knowledge_Files::uninstall();
	}

	public static function forget_questions(): void {
		do {
			$ids = get_posts(
				array(
					'post_type'      => self::QUESTIONS,
					'post_status'    => array_keys( get_post_stati() ),
					'fields'         => 'ids',
					'posts_per_page' => 100,
					'orderby'        => 'ID',
					'order'          => 'ASC',
					'no_found_rows'  => true,
				)
			);

			$gone = 0;
			foreach ( $ids as $id ) {
				$gone += wp_delete_post( (int) $id, true ) ? 1 : 0;
			}
		} while ( count( $ids ) === 100 && $gone > 0 );

		delete_option( self::TAXONOMY . '_children' );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Knowledge', 'init' ) );
