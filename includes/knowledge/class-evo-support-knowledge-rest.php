<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Knowledge_Rest {

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
	}

	public static function routes( $ns ): void {
		$id    = array(
			'id' => array(
				'type'     => 'integer',
				'required' => true,
			),
		);
		$where = array(
			'place'      => array(
				'type' => 'string',
				'enum' => Evo_Support_Knowledge_Feedback::PLACES,
			),
			'page_url'   => array( 'type' => 'string' ),
			'page_title' => array( 'type' => 'string' ),
			'page_type'  => array( 'type' => 'string' ),
		);

		self::help_route( $ns, '/help', 'GET', 'help' );
		self::help_route(
			$ns,
			'/help/search',
			'GET',
			'help_search',
			array(
				'q'     => array(
					'type'     => 'string',
					'required' => true,
				),
				'limit' => array( 'type' => 'integer' ),
			)
		);
		self::help_route(
			$ns,
			'/help/searches',
			'POST',
			'help_nothing_found',
			array(
				'query' => array(
					'type'     => 'string',
					'required' => true,
				),
				'place' => $where['place'],
				'term'  => array( 'type' => 'integer' ),
			)
		);
		self::help_route( $ns, '/help/categories/(?P<id>\d+)', 'GET', 'help_category', $id );
		self::help_route( $ns, '/help/articles/(?P<id>\d+)', 'GET', 'help_article', $id );
		self::help_route( $ns, '/help/articles/(?P<id>\d+)/view', 'POST', 'help_view', $id );
		self::help_route(
			$ns,
			'/help/articles/(?P<id>\d+)/vote',
			'POST',
			'help_vote',
			$id + $where + array(
				'vote' => array(
					'type'     => 'string',
					'enum'     => array( 'yes', 'no' ),
					'required' => true,
				),
			)
		);
		self::help_route(
			$ns,
			'/help/articles/(?P<id>\d+)/missing',
			'POST',
			'help_missing',
			$id + $where + array(
				'text' => array(
					'type'     => 'string',
					'required' => true,
				),
			)
		);

		self::team_route( $ns, '/knowledge/missing', 'GET', 'missing', array( 'article' => array( 'type' => 'integer' ) ) );
		self::team_route( $ns, '/knowledge/missing/(?P<id>\d+)/done', 'POST', 'done', $id );
		self::team_route( $ns, '/knowledge/searches', 'GET', 'searches' );
		$query = array(
			'query' => array(
				'type'     => 'string',
				'required' => true,
			),
		);
		self::team_route( $ns, '/knowledge/searches/dismiss', 'POST', 'dismiss', $query );
		self::team_route( $ns, '/knowledge/searches/restore', 'POST', 'restore', $query );
		register_rest_route(
			$ns,
			'/knowledge/searches/write',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'write' ),
				'permission_callback' => array( __CLASS__, 'can_write_articles' ),
				'args'                => $query,
			)
		);
		register_rest_route(
			$ns,
			'/knowledge/articles/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'article' ),
					'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
					'args'                => $id,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'trash' ),
					'permission_callback' => array( __CLASS__, 'is_admin' ),
					'args'                => $id,
				),
			)
		);

		self::admin_route( $ns, '/knowledge', 'GET', 'overview' );
		self::admin_route(
			$ns,
			'/knowledge/sources',
			'POST',
			'add_source',
			self::source_args( true )
		);
		self::admin_route(
			$ns,
			'/knowledge/proposals/dismiss',
			'POST',
			'dismiss_proposal',
			array(
				'website' => array(
					'type'     => 'string',
					'required' => true,
					'pattern'  => '^[a-z0-9][a-z0-9-]{0,63}$',
				),
			)
		);
		self::admin_route( $ns, '/knowledge/sources/(?P<id>website-\d+)/refresh', 'POST', 'refresh_source', array( 'id' => array( 'type' => 'string' ) ) );
		self::admin_route(
			$ns,
			'/knowledge/websites/detect',
			'POST',
			'detect_website',
			array(
				'url' => array(
					'type'      => 'string',
					'required'  => true,
					'maxLength' => 500,
				),
			)
		);
		self::admin_route(
			$ns,
			'/knowledge/sources/(?P<id>[\w-]+)',
			'DELETE',
			'remove_source',
			array(
				'id' => array(
					'type'     => 'string',
					'required' => true,
				),
			)
		);
		self::admin_route(
			$ns,
			'/knowledge/questions',
			'POST',
			'add_question',
			array(
				'question' => array(
					'type'     => 'string',
					'required' => true,
				),
				'answer'   => array(
					'type'     => 'string',
					'required' => true,
				),
			)
		);
		self::admin_route( $ns, '/knowledge/questions', 'GET', 'questions' );
		self::admin_route(
			$ns,
			'/knowledge/questions/(?P<id>\d+)',
			'POST',
			'change_question',
			$id + array(
				'question' => array(
					'type'     => 'string',
					'required' => true,
				),
				'answer'   => array(
					'type'     => 'string',
					'required' => true,
				),
			)
		);
		self::admin_route( $ns, '/knowledge/questions/(?P<id>\d+)', 'DELETE', 'remove_question', $id );
		self::admin_route(
			$ns,
			'/knowledge/try',
			'POST',
			'try_question',
			array(
				'question' => array(
					'type'     => 'string',
					'required' => true,
				),
				'website'  => array( 'type' => 'string' ),
				'base'     => array( 'type' => 'integer' ),
			)
		);

		$base = array(
			'name'    => array( 'type' => 'string' ),
			'covers'  => array( 'type' => 'string' ),
			'color'   => array( 'type' => 'string' ),
			'image'   => array( 'type' => 'integer' ),
			'address' => array( 'type' => 'string' ),
			'purpose' => array(
				'type' => 'string',
				'enum' => array( 'public', 'private' ),
			),
			'places'  => array(
				'type'  => 'array',
				'items' => array(
					'type' => 'string',
					'enum' => Evo_Support_Knowledge_Bases::PLACES,
				),
			),
			'confirm' => array( 'type' => 'boolean' ),
		);
		self::admin_route( $ns, '/knowledge/bases', 'GET', 'bases' );
		self::admin_route(
			$ns,
			'/knowledge/bases',
			'POST',
			'add_base',
			$base + array(
				'sources' => array(
					'type'  => 'array',
					'items' => array(
						'type' => 'string',
						'enum' => Evo_Support_Knowledge_Sources::KINDS,
					),
				),
			)
		);
		self::admin_route( $ns, '/knowledge/bases/(?P<id>\d+)', 'GET', 'base', $id );
		self::admin_route( $ns, '/knowledge/bases/(?P<id>\d+)', 'POST', 'save_base', $id + $base );
		self::admin_route( $ns, '/knowledge/bases/(?P<id>\d+)', 'DELETE', 'remove_base', $id + array( 'confirm' => array( 'type' => 'boolean' ) ) );

		$source = array(
			'id'     => array(
				'type'     => 'integer',
				'required' => true,
			),
			'sid'    => array(
				'type'     => 'string',
				'required' => true,
			),
		);
		self::admin_route( $ns, '/knowledge/bases/(?P<id>\d+)/sources', 'GET', 'base_sources', $id );
		self::admin_route( $ns, '/knowledge/bases/(?P<id>\d+)/sources', 'POST', 'add_base_source', $id + array( 'existing' => array( 'type' => 'string' ) ) + self::source_args( false ) );
		self::admin_route( $ns, '/knowledge/bases/(?P<id>\d+)/sources/(?P<sid>website-\d+)/refresh', 'POST', 'refresh_base_source', $source );
		self::admin_route( $ns, '/knowledge/bases/(?P<id>\d+)/sources/(?P<sid>[\w/-]+)', 'POST', 'change_base_source', $source + self::source_args( false ) );
		self::admin_route( $ns, '/knowledge/bases/(?P<id>\d+)/sources/(?P<sid>[\w/-]+)', 'DELETE', 'remove_base_source', $source );
		self::admin_route( $ns, '/knowledge/bases/(?P<id>\d+)/questions', 'GET', 'base_questions', $id );
		self::admin_route(
			$ns,
			'/knowledge/bases/(?P<id>\d+)/questions',
			'POST',
			'add_base_question',
			$id + array(
				'question' => array(
					'type'     => 'string',
					'required' => true,
				),
				'answer'   => array(
					'type'     => 'string',
					'required' => true,
				),
			)
		);
		self::admin_route( $ns, '/knowledge/sources/(?P<id>[\w-]+)/bases', 'POST', 'source_bases', array( 'id' => array( 'type' => 'string' ) ) );
		self::admin_route( $ns, '/knowledge/pages', 'GET', 'pages', array( 'search' => array( 'type' => 'string' ) ) );
	}

	private static function source_args( bool $kind ): array {
		return array(
			'kind'     => array(
				'type'     => 'string',
				'enum'     => $kind ? array( 'category', 'type', 'pages', 'products', 'integration', 'file', 'website', 'search' ) : array_merge( array( '' ), Evo_Support_Knowledge_Sources::KINDS ),
				'required' => $kind,
			),
			'id'       => array( 'type' => 'string' ),
			'source'   => array( 'type' => 'string' ),
			'category' => array( 'type' => 'integer' ),
			'type'     => array( 'type' => 'string' ),
			'term'     => array( 'type' => 'integer' ),
			'pages'    => array(
				'type'  => array( 'array', 'string' ),
				'items' => array( 'type' => 'integer' ),
			),
			'url'      => array( 'type' => 'string' ),
			'include'  => array(
				'type'  => array( 'array', 'string' ),
				'items' => array( 'type' => 'string' ),
			),
			'skip'     => array(
				'type'  => array( 'array', 'string' ),
				'items' => array( 'type' => 'string' ),
			),
			'optional' => array( 'type' => 'boolean' ),
			'bases'    => array(
				'type'  => 'array',
				'items' => array( 'type' => 'integer' ),
			),
		);
	}

	private static function help_route( string $ns, string $route, string $method, string $callback, array $args = array() ): void {
		register_rest_route(
			$ns,
			$route,
			array(
				'methods'             => $method,
				'callback'            => array( __CLASS__, $callback ),
				'permission_callback' => array( __CLASS__, 'is_help_open' ),
				'args'                => $args,
			)
		);
	}

	private static function team_route( string $ns, string $route, string $method, string $callback, array $args = array() ): void {
		register_rest_route(
			$ns,
			$route,
			array(
				'methods'             => $method,
				'callback'            => array( __CLASS__, $callback ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				'args'                => $args,
			)
		);
	}

	private static function admin_route( string $ns, string $route, string $method, string $callback, array $args = array() ): void {
		register_rest_route(
			$ns,
			$route,
			array(
				'methods'             => $method,
				'callback'            => array( __CLASS__, $callback ),
				'permission_callback' => array( __CLASS__, 'is_admin' ),
				'args'                => $args,
			)
		);
	}

	public static function is_help_open() {
		return Evo_Support_Knowledge::help_on() || Evo_Support_Knowledge::tab_on() ? true : new WP_Error( 'evo_support_help_off', __( 'The help center is off on this site.', 'evo-support' ), array( 'status' => 404 ) );
	}

	public static function can_write_articles(): bool {
		$type = get_post_type_object( Evo_Support_Knowledge::POST_TYPE );

		return Evo_Support_Rest::is_team() && $type && current_user_can( $type->cap->create_posts );
	}

	public static function is_admin(): bool {
		return current_user_can( Evo_Support_Team::MANAGE );
	}

	private static function response( array $data ): WP_REST_Response {
		$response = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}

	private static function no_article(): WP_Error {
		return new WP_Error( 'evo_support_no_article', __( 'This article does not exist.', 'evo-support' ), array( 'status' => 404 ) );
	}

	public static function help( WP_REST_Request $request ): WP_REST_Response {
		$offered = self::offered_bases();

		return self::response(
			array(
				'url'        => Evo_Support_Knowledge::help_on() ? Evo_Support_Knowledge::help_url() : '',
				'categories' => Evo_Support_Help_Centre::categories(),
				'popular'    => self::named_bases( Evo_Support_Help_Centre::popular( 5, 0, $offered, Evo_Support_Departments::bases( absint( $request->get_param( 'department' ) ) ) ), $offered ),
			)
		);
	}

	private static function named_bases( array $articles, ?array $bases ): array {
		if ( null === $bases || count( $bases ) < 2 ) {
			return $articles;
		}

		foreach ( $articles as $i => $article ) {
			$in   = array_values( array_intersect( Evo_Support_Knowledge_Bases::of_article( (int) $article['id'] ), $bases, Evo_Support_Knowledge_Bases::visible( 'any' ) ) );
			$base = $in ? Evo_Support_Knowledge_Bases::get( $in[0] ) : null;
			if ( $base ) {
				$articles[ $i ]['base'] = $base['name'];
			}
		}

		return $articles;
	}

	public static function offered_bases( string $website = '' ): array {
		$bases = array();
		foreach ( Evo_Support_Offers::get( $website )['departments'] as $department ) {
			$bases = array_merge( $bases, Evo_Support_Departments::bases( (int) $department ) );
		}

		return Evo_Support_Knowledge_Bases::visible( 'tab', array_values( array_unique( array_map( 'intval', $bases ) ) ) );
	}

	private static function searched_bases( WP_REST_Request $request ): array {
		$help = Evo_Support_Knowledge_Bases::visible( 'help' );
		$base = absint( $request->get_param( 'base' ) );
		if ( $base > 0 ) {
			return in_array( $base, $help, true ) ? array( $base ) : array();
		}

		return $request->get_param( 'tab' ) ? self::offered_bases() : $help;
	}

	public static function help_search( WP_REST_Request $request ): WP_REST_Response {
		$query = (string) $request->get_param( 'q' );
		$limit = (int) $request->get_param( 'limit' );
		$bases = self::searched_bases( $request );
		$count = $limit > 0 ? min( 20, $limit ) : 8;
		$out   = array(
			'query'    => $query,
			'articles' => self::named_bases( Evo_Support_Help_Centre::search( $query, $count, $bases ), $bases ),
		);

		if ( $request->get_param( 'tab' ) ) {
			$out['pages'] = self::linked( $query, $count, $bases );
		}

		return self::response( $out );
	}

	public static function linked( string $query, int $count, array $bases ): array {
		$out  = Evo_Support_Help_Pages::search( $query, $count, $bases );
		$seen = array_fill_keys( array_column( $out, 'url' ), true );

		if ( count( $out ) < $count && class_exists( 'Evo_Support_Knowledge_Search' ) ) {
			foreach ( Evo_Support_Knowledge_Search::help( $query, $bases ) as $row ) {
				if ( isset( $seen[ $row['url'] ] ) ) {
					continue;
				}
				$seen[ $row['url'] ] = true;
				$out[]               = $row + array( 'detail' => (string) ( $row['host'] ?? '' ) );
				if ( count( $out ) >= $count ) {
					break;
				}
			}
		}

		return $out;
	}

	public static function help_nothing_found( WP_REST_Request $request ): WP_REST_Response {
		$query = (string) $request->get_param( 'query' );
		$kept  = empty( Evo_Support_Help_Centre::search( $query, 1 ) ) && '' !== Evo_Support_Knowledge_Feedback::normal( $query );
		$kept = $kept && ( 'tab' !== $request->get_param( 'place' ) || empty( Evo_Support_Help_Pages::search( $query, 1, self::offered_bases() ) ) );

		if ( self::held() ) {
			return self::response( array( 'kept' => $kept ) );
		}

		if ( $kept ) {
			$term = (int) $request->get_param( 'term' );
			Evo_Support_Knowledge_Feedback::nothing_found( $query, (string) $request->get_param( 'place' ), term_exists( $term, Evo_Support_Knowledge::TAXONOMY ) ? $term : 0, Evo_Support_Knowledge_Feedback::who() );
		}

		return self::response( array( 'kept' => $kept ) );
	}

	public static function help_category( WP_REST_Request $request ) {
		$term = get_term( (int) $request->get_param( 'id' ), Evo_Support_Knowledge::TAXONOMY );
		if ( ! $term instanceof WP_Term ) {
			return new WP_Error( 'evo_support_no_category', __( 'This category does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		return self::response(
			array(
				'category' => Evo_Support_Help_Centre::present_category( $term ),
				'articles' => Evo_Support_Help_Centre::articles( array( 'term' => (int) $term->term_id ) ),
			)
		);
	}

	public static function help_article( WP_REST_Request $request ) {
		$post = get_post( (int) $request->get_param( 'id' ) );
		if ( ! Evo_Support_Knowledge::is_public( $post ) ) {
			return self::no_article();
		}

		return self::response( array( 'article' => Evo_Support_Help_Centre::present( $post, true ) ) );
	}

	public static function help_view( WP_REST_Request $request ) {
		$id = (int) $request->get_param( 'id' );
		if ( ! Evo_Support_Knowledge::is_public( $id ) ) {
			return self::no_article();
		}

		Evo_Support_Knowledge_Feedback::viewed( $id );

		return self::response( array( 'ok' => true ) );
	}

	public static function help_vote( WP_REST_Request $request ) {
		$id = (int) $request->get_param( 'id' );
		if ( ! Evo_Support_Knowledge::is_public( $id ) ) {
			return self::no_article();
		}

		if ( self::held() ) {
			return self::response( array( 'ok' => true ) );
		}

		Evo_Support_Knowledge_Feedback::vote( $id, (string) $request->get_param( 'vote' ), $request->get_params(), Evo_Support_Knowledge_Feedback::who() );

		return self::response( array( 'ok' => true ) );
	}

	public static function help_missing( WP_REST_Request $request ) {
		$id = (int) $request->get_param( 'id' );
		if ( ! Evo_Support_Knowledge::is_public( $id ) ) {
			return self::no_article();
		}

		if ( self::held() ) {
			return self::response( array( 'ok' => true ) );
		}

		$who = Evo_Support_Knowledge_Feedback::who();
		Evo_Support_Knowledge_Feedback::vote( $id, 'no', $request->get_params(), $who );
		$saved = Evo_Support_Knowledge_Feedback::missing( $id, (string) $request->get_param( 'text' ), $request->get_params(), $who );

		return is_wp_error( $saved ) ? $saved : self::response( array( 'ok' => true ) );
	}

	private static function held(): bool {
		return null !== Evo_Support_Blocks::holding( Evo_Support_Visitors::current( false ) );
	}

	public static function missing( WP_REST_Request $request ): WP_REST_Response {
		return self::response( array( 'answers' => Evo_Support_Knowledge_Feedback::answers( (int) $request->get_param( 'article' ) ) ) );
	}

	public static function done( WP_REST_Request $request ): WP_REST_Response {
		return self::response( array( 'done' => Evo_Support_Knowledge_Feedback::done( (int) $request->get_param( 'id' ), get_current_user_id() ) ) );
	}

	public static function searches(): WP_REST_Response {
		return self::response( array( 'searches' => Evo_Support_Knowledge_Feedback::searches() ) );
	}

	public static function dismiss( WP_REST_Request $request ): WP_REST_Response {
		Evo_Support_Knowledge_Feedback::dismiss( (string) $request->get_param( 'query' ) );

		return self::searches();
	}

	public static function restore( WP_REST_Request $request ): WP_REST_Response {
		Evo_Support_Knowledge_Feedback::restore( (string) $request->get_param( 'query' ) );

		return self::searches();
	}

	public static function write( WP_REST_Request $request ) {
		$draft = Evo_Support_Knowledge_Feedback::write( (string) $request->get_param( 'query' ), get_current_user_id() );
		if ( ! is_wp_error( $draft ) ) {
			Evo_Support_Knowledge_Admin::drafted( (int) $draft['id'] );
		}

		return is_wp_error( $draft ) ? $draft : self::response(
			array(
				'draft'    => $draft,
				'searches' => Evo_Support_Knowledge_Feedback::searches(),
			)
		);
	}

	public static function article( WP_REST_Request $request ) {
		$post = get_post( (int) $request->get_param( 'id' ) );
		if ( ! $post || Evo_Support_Knowledge::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) {
			return self::no_article();
		}

		return self::response( array( 'article' => Evo_Support_Knowledge_Admin::editor_data( $post ) ) );
	}

	public static function trash( WP_REST_Request $request ) {
		$post = get_post( (int) $request->get_param( 'id' ) );
		if ( ! $post || Evo_Support_Knowledge::POST_TYPE !== $post->post_type || ! current_user_can( 'delete_post', $post->ID ) ) {
			return self::no_article();
		}

		return self::response( array( 'ok' => (bool) wp_trash_post( $post->ID ) ) );
	}

	public static function overview(): WP_REST_Response {
		return self::response( Evo_Support_Knowledge_Admin::settings_data() );
	}

	public static function dismiss_proposal( WP_REST_Request $request ): WP_REST_Response {
		Evo_Support_Knowledge_Proposals::dismiss( (string) $request->get_param( 'website' ) );

		return self::response( array( 'proposals' => Evo_Support_Knowledge_Proposals::list() ) );
	}

	public static function add_source( WP_REST_Request $request ) {
		$args = self::source_fields( $request );
		$id   = (string) $request->get_param( 'id' );

		$bases = $args['bases'];
		if ( empty( $bases ) && '' !== $id ) {
			$bases = Evo_Support_Knowledge_Sources::bases( $id );
		} elseif ( empty( $bases ) ) {
			$first = Evo_Support_Knowledge_Bases::first();
			$ids   = Evo_Support_Knowledge_Bases::ids();
			$bases = $first > 0 ? array( $first ) : array_slice( $ids, 0, 1 );
		}
		$args['id'] = $id;

		$added = Evo_Support_Knowledge_Sources::add( (string) $request->get_param( 'kind' ), $args );
		if ( is_wp_error( $added ) ) {
			return $added;
		}
		if ( ! empty( $bases ) ) {
			Evo_Support_Knowledge_Sources::set_bases( (string) $added['id'], array_merge( Evo_Support_Knowledge_Sources::bases( (string) $added['id'] ), $bases ) );
			$added = Evo_Support_Knowledge_Sources::present( (array) Evo_Support_Knowledge_Sources::find( (string) $added['id'] ) );
		}

		return self::response( array( 'source' => $added ) );
	}

	private static function source_fields( WP_REST_Request $request ): array {
		$files = $request->get_file_params();
		$pages = $request->get_param( 'pages' );

		return array_merge(
			array_diff_key( (array) $request->get_params(), array_flip( array( 'id', 'sid', 'existing', 'kind', 'file' ) ) ),
			array(
				'source'   => (string) $request->get_param( 'source' ),
				'category' => (int) $request->get_param( 'category' ),
				'type'     => sanitize_key( (string) $request->get_param( 'type' ) ),
				'term'     => absint( $request->get_param( 'term' ) ),
				'pages'    => is_string( $pages ) ? wp_parse_id_list( $pages ) : (array) $pages,
				'file'     => isset( $files['file'] ) && is_array( $files['file'] ) ? $files['file'] : array(),
				'url'      => (string) $request->get_param( 'url' ),
				'include'  => $request->get_param( 'include' ) ?? array(),
				'skip'     => $request->get_param( 'skip' ) ?? array(),
				'optional' => (bool) $request->get_param( 'optional' ),
				'bases'    => array_map( 'absint', (array) ( $request->get_param( 'bases' ) ?? array() ) ),
			)
		);
	}

	public static function detect_website( WP_REST_Request $request ) {
		$found = Evo_Support_Knowledge_Websites::detect( array( 'url' => (string) $request->get_param( 'url' ) ) );

		return is_wp_error( $found ) ? $found : self::response( array( 'found' => $found ) );
	}

	public static function refresh_source( WP_REST_Request $request ) {
		$source = Evo_Support_Knowledge_Websites::refresh( (string) $request->get_param( 'id' ) );

		return is_wp_error( $source ) ? $source : self::response( array( 'source' => $source ) );
	}

	public static function remove_source( WP_REST_Request $request ) {
		$removed = Evo_Support_Knowledge_Sources::remove( (string) $request->get_param( 'id' ) );

		return is_wp_error( $removed ) ? $removed : self::response( array( 'ok' => true ) );
	}

	public static function add_question( WP_REST_Request $request ) {
		$base  = Evo_Support_Knowledge_Sources::questions_base();
		$added = Evo_Support_Knowledge_Sources::add_question( (string) $request->get_param( 'question' ), (string) $request->get_param( 'answer' ), $base );
		if ( is_wp_error( $added ) ) {
			return $added;
		}

		return self::response( array( 'source' => self::questions_source( $base ) ) );
	}

	private static function questions_source( int $base ): ?array {
		$source = Evo_Support_Knowledge_Sources::find( Evo_Support_Knowledge_Sources::QUESTIONS . $base );

		return $source ? Evo_Support_Knowledge_Sources::present( $source ) : null;
	}

	public static function questions(): WP_REST_Response {
		return self::response( array( 'questions' => Evo_Support_Knowledge_Sources::questions( Evo_Support_Knowledge_Sources::questions_base() ) ) );
	}

	public static function change_question( WP_REST_Request $request ) {
		$id      = (int) $request->get_param( 'id' );
		$changed = Evo_Support_Knowledge_Sources::change_question( $id, (string) $request->get_param( 'question' ), (string) $request->get_param( 'answer' ) );
		if ( is_wp_error( $changed ) ) {
			return $changed;
		}

		$base = (int) ( Evo_Support_Knowledge_Bases::of_article( $id )[0] ?? 0 );

		return self::response(
			array(
				'questions' => Evo_Support_Knowledge_Sources::questions( $base ),
				'source'    => self::questions_source( $base ),
			)
		);
	}

	public static function remove_question( WP_REST_Request $request ) {
		$id      = (int) $request->get_param( 'id' );
		$base    = (int) ( Evo_Support_Knowledge_Bases::of_article( $id )[0] ?? 0 );
		$removed = Evo_Support_Knowledge_Sources::remove_question( $id );
		if ( is_wp_error( $removed ) ) {
			return $removed;
		}

		return self::response(
			array(
				'questions' => Evo_Support_Knowledge_Sources::questions( $base ),
				'source'    => self::questions_source( $base ),
			)
		);
	}

	public static function base_questions( WP_REST_Request $request ) {
		$base = (int) $request['id'];
		if ( null === Evo_Support_Knowledge_Bases::get( $base ) ) {
			return self::no_base();
		}

		return self::response( array( 'questions' => Evo_Support_Knowledge_Sources::questions( $base ) ) );
	}

	public static function add_base_question( WP_REST_Request $request ) {
		$base = (int) $request['id'];
		if ( null === Evo_Support_Knowledge_Bases::get( $base ) ) {
			return self::no_base();
		}

		$added = Evo_Support_Knowledge_Sources::add_question( (string) $request->get_param( 'question' ), (string) $request->get_param( 'answer' ), $base );
		if ( is_wp_error( $added ) ) {
			return $added;
		}

		return self::response(
			array(
				'source'    => self::questions_source( $base ),
				'questions' => Evo_Support_Knowledge_Sources::questions( $base ),
			)
		);
	}

	private static function no_base(): WP_Error {
		return new WP_Error( 'evo_support_base_missing', __( 'That knowledge base is gone.', 'evo-support' ), array( 'status' => 404 ) );
	}

	public static function bases(): WP_REST_Response {
		return self::response( Evo_Support_Knowledge_Admin::bases_data() );
	}

	public static function base( WP_REST_Request $request ) {
		$base = Evo_Support_Knowledge_Admin::base_data( (int) $request['id'] );

		return null === $base ? self::no_base() : self::response( array( 'base' => $base ) );
	}

	private static function base_fields( WP_REST_Request $request ): array {
		$fields = array();
		foreach ( array( 'name', 'covers', 'color', 'image', 'address', 'purpose', 'places', 'confirm', 'sources' ) as $key ) {
			if ( null !== $request->get_param( $key ) ) {
				$fields[ $key ] = $request->get_param( $key );
			}
		}

		return $fields;
	}

	public static function add_base( WP_REST_Request $request ) {
		$made = Evo_Support_Knowledge_Bases::create( self::base_fields( $request ) );
		if ( is_wp_error( $made ) ) {
			return $made;
		}

		return self::response(
			array(
				'base'    => Evo_Support_Knowledge_Admin::base_data( (int) $made['id'] ),
				'pending' => $made['pending'],
			) + Evo_Support_Knowledge_Admin::bases_data()
		);
	}

	public static function save_base( WP_REST_Request $request ) {
		$fields = self::base_fields( $request );
		unset( $fields['sources'] );
		$saved = Evo_Support_Knowledge_Bases::save( (int) $request['id'], $fields );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return self::response( array( 'base' => Evo_Support_Knowledge_Admin::base_data( (int) $request['id'] ) ) + Evo_Support_Knowledge_Admin::bases_data() );
	}

	public static function remove_base( WP_REST_Request $request ) {
		$removed = Evo_Support_Knowledge_Bases::remove( (int) $request['id'], (bool) $request->get_param( 'confirm' ) );

		return is_wp_error( $removed ) ? $removed : self::response( Evo_Support_Knowledge_Admin::bases_data() );
	}

	public static function base_sources( WP_REST_Request $request ) {
		$base = (int) $request['id'];
		if ( null === Evo_Support_Knowledge_Bases::get( $base ) ) {
			return self::no_base();
		}

		return self::response( array( 'sources' => Evo_Support_Knowledge_Sources::present_base( $base ) ) );
	}

	public static function add_base_source( WP_REST_Request $request ) {
		$base     = (int) $request['id'];
		$args     = self::source_fields( $request );
		$existing = sanitize_text_field( (string) $request->get_param( 'existing' ) );
		$kind     = (string) $request->get_param( 'kind' );
		if ( '' !== $existing ) {
			$args['id'] = $existing;
			$kind       = '';
		} elseif ( '' === $kind ) {
			return new WP_Error( 'evo_support_no_kind', __( 'This kind of source does not exist.', 'evo-support' ), array( 'status' => 400 ) );
		}
		$args['bases'] = array();

		$added = Evo_Support_Knowledge_Sources::add_to_base( $base, $kind, $args );
		if ( is_wp_error( $added ) ) {
			return $added;
		}

		return self::response(
			array(
				'source' => Evo_Support_Knowledge_Sources::present( (array) Evo_Support_Knowledge_Sources::find( (string) $added['id'] ), null, $base ),
				'base'   => Evo_Support_Knowledge_Admin::base_data( $base ),
			)
		);
	}

	public static function change_base_source( WP_REST_Request $request ) {
		$base = (int) $request['id'];
		$id   = (string) $request['sid'];
		$old  = Evo_Support_Knowledge_Sources::find( $id );
		if ( null === $old || ! in_array( $base, Evo_Support_Knowledge_Sources::bases( $id ), true ) ) {
			return new WP_Error( 'evo_support_no_source', __( 'This source does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}
		if ( in_array( $old['kind'], array( 'articles', 'questions' ), true ) ) {
			return new WP_Error( 'evo_support_source_fixed', __( 'This source has nothing to change. Its articles and questions are changed one by one.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$bases      = Evo_Support_Knowledge_Sources::bases( $id );
		$args       = self::source_fields( $request );
		$args['id'] = $id;
		$kind       = (string) $request->get_param( 'kind' );
		$changed    = Evo_Support_Knowledge_Sources::add( '' !== $kind ? $kind : (string) $old['kind'], $args );
		if ( is_wp_error( $changed ) ) {
			return $changed;
		}
		Evo_Support_Knowledge_Sources::set_bases( (string) $changed['id'], array_merge( Evo_Support_Knowledge_Sources::bases( (string) $changed['id'] ), $bases ) );

		return self::response(
			array(
				'source' => Evo_Support_Knowledge_Sources::present( (array) Evo_Support_Knowledge_Sources::find( (string) $changed['id'] ), null, $base ),
				'base'   => Evo_Support_Knowledge_Admin::base_data( $base ),
			)
		);
	}

	public static function remove_base_source( WP_REST_Request $request ) {
		$base    = (int) $request['id'];
		$removed = Evo_Support_Knowledge_Sources::remove_from_base( $base, (string) $request['sid'] );

		return is_wp_error( $removed ) ? $removed : self::response( array( 'base' => Evo_Support_Knowledge_Admin::base_data( $base ) ) );
	}

	public static function refresh_base_source( WP_REST_Request $request ) {
		$id = (string) $request['sid'];
		if ( ! in_array( (int) $request['id'], Evo_Support_Knowledge_Sources::bases( $id ), true ) ) {
			return new WP_Error( 'evo_support_no_source', __( 'This source does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$source = Evo_Support_Knowledge_Websites::refresh( $id );

		return is_wp_error( $source ) ? $source : self::response( array( 'source' => $source ) );
	}

	public static function source_bases( WP_REST_Request $request ) {
		$id = (string) $request['id'];
		if ( null === Evo_Support_Knowledge_Sources::find( $id ) ) {
			return new WP_Error( 'evo_support_no_source', __( 'This source does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		return self::response( array( 'bases' => Evo_Support_Knowledge_Sources::set_bases( $id, (array) $request->get_param( 'bases' ) ) ) );
	}

	public static function try_question( WP_REST_Request $request ) {
		$question = sanitize_text_field( (string) $request->get_param( 'question' ) );

		$alone = absint( $request->get_param( 'base' ) );
		if ( $alone > 0 ) {
			$found = Evo_Support_Knowledge_Bases::get( $alone );
			if ( null === $found ) {
				return self::no_base();
			}

			return self::response( self::answer_from( $question, Evo_Support_Knowledge::search( $question, 4, false, array( $alone ) ) ) + array( 'route' => array( 'base' => array( 'name' => $found['name'], 'color' => $found['color'] ) ) ) );
		}

		$website  = sanitize_key( (string) $request->get_param( 'website' ) );
		$website  = '' === $website ? Evo_Support_Offers::THIS_SITE : $website;
		$offer    = Evo_Support_Offers::get( $website );
		$start    = (int) $offer['start'];

		if ( ! Evo_Support_Departments::one() && null === Evo_Support_Assistants::of_department( $start ) ) {
			$from = Evo_Support_Departments::label( $start );

			return self::response(
				array(
					'answer' => '',
					'from'   => array(),
					'route'  => array(
						'from'      => $from,
						'to'        => $from,
						'moved'     => false,
						'bot'       => '',
						'base'      => null,
						'elsewhere' => '',
						'members'   => Evo_Support_Knowledge_Sources::names( array_values( array_filter( array_map( array( 'Evo_Support_Team', 'first_name' ), Evo_Support_Departments::members( $start ) ) ) ) ),
					),
				)
			);
		}

		$answer = Evo_Support_Assistant::try_route( $question, $website, get_current_user_id() );
		if ( null !== $answer ) {
			return self::response( $answer );
		}

		$route = self::passages_route( $question, $offer );

		return self::response(
			self::answer_from( $question, $route['passages'] ) + array(
				'route' => array(
					'from'     => Evo_Support_Departments::label( $start ),
					'to'       => Evo_Support_Departments::label( (int) $route['department'] ),
					'moved'    => (int) $route['department'] !== $start,
					'bot'      => (string) ( Evo_Support_Assistants::of_department( (int) $route['department'] )['name'] ?? '' ),
					'base'     => $route['base'],
					'elsewhere' => $route['elsewhere'],
				),
			)
		);
	}

	public static function passages_route( string $question, array $offer ): array {
		return self::route_of( $question, $offer );
	}

	private static function answer_from( string $question, array $passages ): array {
		$answer = empty( $passages ) ? '' : self::first_sentences( (string) $passages[0]['text'] );

		$answer = (string) apply_filters( 'evo_support_knowledge_try', $answer, $question, $passages );

		$from = array();
		foreach ( $passages as $passage ) {
			$label = self::label( $passage );
			if ( ! in_array( $label, $from, true ) ) {
				$from[] = $label;
			}
		}

		return array(
			'answer' => '' !== $answer ? $answer : __( 'Nothing in the knowledge base answers this yet.', 'evo-support' ),
			'from'   => '' !== $answer ? $from : array(),
		);
	}

	private static function route_of( string $question, array $offer ): array {
		$start = (int) $offer['start'];
		$order = array_values( array_unique( array_merge( array( $start ), array_map( 'intval', $offer['departments'] ) ) ) );

		foreach ( $order as $department ) {
			$passages = Evo_Support_Knowledge::search( $question, 4, false, Evo_Support_Departments::bases( $department ) );
			if ( ! empty( $passages ) ) {
				$base = Evo_Support_Knowledge_Bases::of_passage( $passages[0], Evo_Support_Departments::bases( $department ) );

				return array(
					'department' => $department,
					'passages'   => $passages,
					'base'       => $base ? array(
						'name'  => $base['name'],
						'color' => $base['color'],
					) : null,
					'elsewhere'  => '',
				);
			}
		}

		$other = Evo_Support_Knowledge::search( $question, 1, false );
		$base  = empty( $other ) ? null : Evo_Support_Knowledge_Bases::of_passage( $other[0], null );

		return array(
			'department' => $start,
			'passages'   => array(),
			'base'       => null,
			'elsewhere'  => $base ? (string) $base['name'] : '',
		);
	}

	private static function first_sentences( string $text ): string {
		$text      = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		$sentences = preg_split( '/(?<=[.!?])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
		$out       = '';

		foreach ( (array) $sentences as $sentence ) {
			if ( '' !== $out && mb_strlen( $out . ' ' . $sentence ) > 320 ) {
				break;
			}
			$out = trim( $out . ' ' . $sentence );
		}

		return $out;
	}

	public static function label( array $passage ): string {
		switch ( $passage['source'] ) {
			case 'article':
				/* translators: %s: an article of the help center */
				return sprintf( _x( '%s, article', 'Where an answer came from', 'evo-support' ), $passage['title'] );
			case 'page':
				/* translators: %s: a page of the site */
				return sprintf( _x( '%s, page', 'Where an answer came from', 'evo-support' ), $passage['title'] );
			case 'post':
				$type   = get_post_type( (int) ( $passage['source_id'] ?? 0 ) );
				$object = $type && 'post' !== $type ? get_post_type_object( $type ) : null;
				if ( $object ) {
					/* translators: 1: a title, 2: its kind, such as Product */
					return sprintf( _x( '%1$s, %2$s', 'Where an answer came from: a title, a kind of content', 'evo-support' ), $passage['title'], html_entity_decode( (string) $object->labels->singular_name, ENT_QUOTES, 'UTF-8' ) );
				}
				/* translators: %s: a post of the site */
				return sprintf( _x( '%s, post', 'Where an answer came from', 'evo-support' ), $passage['title'] );
			case Evo_Support_Knowledge_Sources::PRODUCTS:
				/* translators: %s: a product */
				return sprintf( _x( '%s, product', 'Where an answer came from', 'evo-support' ), $passage['title'] );
			case 'question':
				/* translators: %s: a question written in Settings */
				return sprintf( _x( '%s, question', 'Where an answer came from', 'evo-support' ), $passage['title'] );
			case Evo_Support_Knowledge_Websites::KIND:
				/* translators: 1: a page of another website, 2: that website, as better-messages.com */
				return sprintf( _x( '%1$s, %2$s', 'Where an answer came from: a page, its website', 'evo-support' ), $passage['title'], (string) preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( (string) ( $passage['url'] ?? '' ), PHP_URL_HOST ) ) ) );
		}

		return (string) $passage['title'];
	}

	public static function pages( WP_REST_Request $request ): WP_REST_Response {
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				's'              => sanitize_text_field( (string) $request->get_param( 'search' ) ),
				'posts_per_page' => 20,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		return new WP_REST_Response(
			array_map(
				static function ( $page ) {
					return array(
						'id'    => (int) $page->ID,
						'title' => html_entity_decode( get_the_title( $page ), ENT_QUOTES, 'UTF-8' ),
					);
				},
				$pages
			)
		);
	}
}
