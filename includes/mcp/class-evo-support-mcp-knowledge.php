<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_MCP_Knowledge {

	public static function init(): void {
		if ( ! Evo_Support_MCP_Agents::available() ) {
			return;
		}

		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register' ) );
	}

	const MOST = 20;

	private static function has_audience(): bool {
		return defined( 'Evo_Support_Knowledge::AUDIENCE' );
	}

	private static function extra_fields(): array {
		$fields = array();

		if ( self::has_audience() ) {
			$fields['shown_to'] = array(
				'type'        => 'string',
				'enum'        => array( 'public', 'assistant' ),
				'description' => __( 'Who reads it: public (the help center, the Help tab of the chat and the assistant), or assistant (the assistant alone, for what visitors should not read word for word).', 'evo-support' ),
			);
		}

		if ( class_exists( 'Evo_Support_Knowledge_Bases' ) ) {
			$fields['bases'] = array(
				'type'        => 'array',
				'items'       => array(
					'type'    => 'integer',
					'minimum' => 1,
				),
				'description' => __( 'The knowledge bases it is in, by id, as get-article names those of an article, which replace those it had. Only bases that use articles (that have the source articles). Left out, a new article goes in the first of them, as the editor puts it there.', 'evo-support' ),
			);
		}

		return $fields;
	}

	private static function audience( WP_Post $post ): string {
		if ( method_exists( 'Evo_Support_Knowledge', 'audience' ) ) {
			return (string) Evo_Support_Knowledge::audience( $post );
		}

		return 'assistant' === get_post_meta( $post->ID, constant( 'Evo_Support_Knowledge::AUDIENCE' ), true ) ? 'assistant' : 'public';
	}

	private static function is_public( WP_Post $post ): bool {
		if ( 'publish' !== $post->post_status || ! post_type_exists( Evo_Support_Knowledge::POST_TYPE ) || ! is_post_type_viewable( Evo_Support_Knowledge::POST_TYPE ) ) {
			return false;
		}

		return ! self::has_audience() || 'public' === self::audience( $post );
	}

	public static function register(): void {
		$extra   = self::extra_fields();
		$article = self::article_schema( $extra );
		$status  = array(
			'type'        => 'string',
			'enum'        => array( 'draft', 'publish' ),
			'description' => __( 'draft, or publish where the member may publish articles.', 'evo-support' ),
		);
		$topics  = array(
			'type'        => 'array',
			'items'       => array( 'type' => 'string' ),
			'description' => __( 'The topics of the article by name, which replace those it had. A topic not there yet is added where the member may add topics.', 'evo-support' ),
		);
		$content = array(
			'type'        => 'string',
			'description' => __( 'The article in Markdown (headings, lists, bold, italics, links, code) or HTML. It becomes blocks of the block editor.', 'evo-support' ),
		);

		Evo_Support_MCP_Abilities::ability(
			'list-articles',
			array(
				'label'         => __( 'List articles', 'evo-support' ),
				'description'   => __( 'Lists and searches the articles of the knowledge base, which the assistant answers from and visitors read in the help center. Drafts are listed where the member may edit articles.', 'evo-support' ),
				'input_schema'  => array(
					'type'                 => 'object',
					'default'              => array(),
					'properties'           => array(
						'search'   => array(
							'type'        => 'string',
							'description' => __( 'Words to find in the title and the text.', 'evo-support' ),
						),
						'topic'    => array(
							'type'        => 'string',
							'description' => __( 'Only the articles of this topic, by its name.', 'evo-support' ),
						),
						'status'   => array(
							'type'        => 'string',
							'enum'        => array( 'any', 'publish', 'draft' ),
							'default'     => 'any',
							'description' => __( 'any, publish or draft.', 'evo-support' ),
						),
						'page'     => array(
							'type'    => 'integer',
							'minimum' => 1,
							'default' => 1,
						),
						'per_page' => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 50,
							'default' => 20,
						),
					),
					'additionalProperties' => false,
				),
				'output_schema' => array(
					'type'       => 'object',
					'properties' => array(
						'articles' => array(
							'type'  => 'array',
							'items' => self::article_schema( $extra, false ),
						),
						'total'    => array( 'type' => 'integer' ),
						'pages'    => array( 'type' => 'integer' ),
					),
				),
				'readonly'      => true,
			),
			array( __CLASS__, 'list_articles' )
		);

		Evo_Support_MCP_Abilities::ability(
			'get-article',
			array(
				'label'         => __( 'Read an article', 'evo-support' ),
				'description'   => __( 'Reads an article of the knowledge base: its text, and its content as blocks for changing it.', 'evo-support' ),
				'input_schema'  => array(
					'type'                 => 'object',
					'properties'           => array(
						'id' => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => __( 'The id of the article.', 'evo-support' ),
						),
					),
					'required'             => array( 'id' ),
					'additionalProperties' => false,
				),
				'output_schema' => $article,
				'readonly'      => true,
			),
			array( __CLASS__, 'get_article' )
		);

		$create = array(
			'type'                 => 'object',
			'properties'           => array_merge(
				array(
					'title'   => array(
						'type'        => 'string',
						'minLength'   => 1,
						'description' => __( 'The title, as a visitor would ask about it.', 'evo-support' ),
					),
					'content' => $content,
					'excerpt' => array(
						'type'        => 'string',
						'description' => __( 'A sentence on what the article answers, for search results.', 'evo-support' ),
					),
					'status'  => $status + array( 'default' => 'draft' ),
					'topics'  => $topics,
				),
				$extra
			),
			'required'             => array( 'title', 'content' ),
			'additionalProperties' => false,
		);

		Evo_Support_MCP_Abilities::ability(
			'create-article',
			array(
				'label'         => __( 'Write an article', 'evo-support' ),
				'description'   => __( 'Writes a new article of the knowledge base, as a draft for the team to look over, or published where the member may publish articles. The assistant answers from it once published.', 'evo-support' ),
				'input_schema'  => $create,
				'output_schema' => $article,
				'readonly'      => false,
				'destructive'   => false,
				'idempotent'    => false,
			),
			array( __CLASS__, 'create_article' )
		);

		Evo_Support_MCP_Abilities::ability(
			'update-article',
			array(
				'label'         => __( 'Change an article', 'evo-support' ),
				'description'   => __( 'Changes an article of the knowledge base: only the fields given change. The content given replaces the whole content, so read the article first.', 'evo-support' ),
				'input_schema'  => array(
					'type'                 => 'object',
					'properties'           => array_merge(
						array(
							'id'      => array(
								'type'        => 'integer',
								'minimum'     => 1,
								'description' => __( 'The id of the article.', 'evo-support' ),
							),
							'title'   => array(
								'type'      => 'string',
								'minLength' => 1,
							),
							'content' => $content,
							'excerpt' => array( 'type' => 'string' ),
							'status'  => $status,
							'topics'  => $topics,
						),
						$extra
					),
					'required'             => array( 'id' ),
					'additionalProperties' => false,
				),
				'output_schema' => $article,
				'readonly'      => false,
				'destructive'   => true,
				'idempotent'    => false,
			),
			array( __CLASS__, 'update_article' )
		);

		Evo_Support_MCP_Abilities::ability(
			'create-articles',
			array(
				'label'         => __( 'Write several articles', 'evo-support' ),
				/* translators: %d: the most articles in one call */
				'description'   => sprintf( __( 'Writes up to %d articles of the knowledge base in one call, each as create-article writes one, for filling a new knowledge base. Each is reported on its own: written, with the article, or not, with why. One that fails leaves the others written.', 'evo-support' ), self::MOST ),
				'input_schema'  => array(
					'type'                 => 'object',
					'properties'           => array(
						'articles' => array(
							'type'     => 'array',
							'minItems' => 1,
							'maxItems' => self::MOST,
							'items'    => $create,
						),
					),
					'required'             => array( 'articles' ),
					'additionalProperties' => false,
				),
				'output_schema' => array(
					'type'       => 'object',
					'properties' => array(
						'written' => array( 'type' => 'integer' ),
						'failed'  => array( 'type' => 'integer' ),
						'results' => array(
							'type'  => 'array',
							'items' => array(
								'type'       => 'object',
								'properties' => array(
									'title'   => array( 'type' => 'string' ),
									'ok'      => array( 'type' => 'boolean' ),
									'article' => array( 'type' => array( 'object', 'null' ) ),
									'error'   => array( 'type' => 'string' ),
								),
							),
						),
					),
				),
				'readonly'      => false,
				'destructive'   => false,
				'idempotent'    => false,
			),
			array( __CLASS__, 'create_articles' )
		);

		self::register_categories();
	}

	private static function register_categories(): void {
		$category = array(
			'type'       => 'object',
			'properties' => array(
				'id'          => array( 'type' => 'integer' ),
				'name'        => array( 'type' => 'string' ),
				'description' => array( 'type' => 'string' ),
				'parent'      => array( 'type' => 'integer' ),
				'articles'    => array( 'type' => 'integer' ),
			),
		);

		Evo_Support_MCP_Abilities::ability(
			'list-categories',
			array(
				'label'         => __( 'List categories', 'evo-support' ),
				'description'   => __( 'Lists the categories of the articles, which the help center groups them by and an article names in topics, with how many articles each has.', 'evo-support' ),
				'input_schema'  => array(
					'type'                 => 'object',
					'default'              => array(),
					'properties'           => array(),
					'additionalProperties' => false,
				),
				'output_schema' => array(
					'type'       => 'object',
					'properties' => array(
						'categories' => array(
							'type'  => 'array',
							'items' => $category,
						),
					),
				),
				'readonly'      => true,
			),
			array( __CLASS__, 'list_categories' )
		);

		Evo_Support_MCP_Abilities::ability(
			'create-category',
			array(
				'label'         => __( 'Add a category', 'evo-support' ),
				'description'   => __( 'Adds a category of articles, as Brewing or Orders and delivery, with a line on what it holds for the help center. Where the member may add categories.', 'evo-support' ),
				'input_schema'  => array(
					'type'                 => 'object',
					'properties'           => array(
						'name'        => array(
							'type'      => 'string',
							'minLength' => 1,
							'maxLength' => 120,
						),
						'description' => array(
							'type'      => 'string',
							'maxLength' => 500,
						),
						'parent'      => array(
							'type'        => 'integer',
							'minimum'     => 0,
							'description' => __( 'A category it goes under, by id, 0 for none.', 'evo-support' ),
						),
					),
					'required'             => array( 'name' ),
					'additionalProperties' => false,
				),
				'output_schema' => array(
					'type'       => 'object',
					'properties' => array( 'category' => $category ),
				),
				'readonly'      => false,
				'destructive'   => false,
				'idempotent'    => false,
			),
			array( __CLASS__, 'create_category' )
		);
	}

	public static function create_articles( $input = array() ): array {
		$results = array();
		$written = 0;

		foreach ( array_slice( (array) ( ( (array) $input )['articles'] ?? array() ), 0, self::MOST ) as $given ) {
			$given = (array) $given;
			$made  = self::create_article( $given );
			$ok    = ! is_wp_error( $made );
			$written += $ok ? 1 : 0;

			$results[] = array(
				'title'   => (string) ( $given['title'] ?? '' ),
				'ok'      => $ok,
				'article' => $ok ? $made : null,
				'error'   => $ok ? '' : $made->get_error_message(),
			);
		}

		return array(
			'written' => $written,
			'failed'  => count( $results ) - $written,
			'results' => $results,
		);
	}

	private static function category( WP_Term $term ): array {
		return array(
			'id'          => (int) $term->term_id,
			'name'        => html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' ),
			'description' => (string) $term->description,
			'parent'      => (int) $term->parent,
			'articles'    => (int) $term->count,
		);
	}

	public static function list_categories(): array {
		$terms = taxonomy_exists( Evo_Support_Knowledge::TAXONOMY ) ? get_terms(
			array(
				'taxonomy'   => Evo_Support_Knowledge::TAXONOMY,
				'hide_empty' => false,
				'number'     => 500,
			)
		) : array();

		return array(
			'categories' => array_values(
				array_map(
					array( __CLASS__, 'category' ),
					array_filter(
						is_array( $terms ) ? $terms : array(),
						static function ( $term ) {
							return $term instanceof WP_Term;
						}
					)
				)
			),
		);
	}

	public static function create_category( $input = array() ) {
		$input    = (array) $input;
		$taxonomy = get_taxonomy( Evo_Support_Knowledge::TAXONOMY );

		if ( ! $taxonomy ) {
			return new WP_Error( 'evo_support_mcp_no_topics', __( 'The knowledge base has no topics on this site.', 'evo-support' ), array( 'status' => 409 ) );
		}
		if ( ! current_user_can( $taxonomy->cap->manage_terms ) ) {
			return new WP_Error( 'evo_support_mcp_no_categories', __( 'This member may not add categories.', 'evo-support' ), array( 'status' => 403 ) );
		}

		$parent = (int) ( $input['parent'] ?? 0 );
		if ( $parent > 0 && ! get_term( $parent, Evo_Support_Knowledge::TAXONOMY ) instanceof WP_Term ) {
			return new WP_Error( 'evo_support_mcp_no_topic', __( 'That category is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$made = wp_insert_term(
			sanitize_text_field( (string) ( $input['name'] ?? '' ) ),
			Evo_Support_Knowledge::TAXONOMY,
			array(
				'description' => sanitize_textarea_field( (string) ( $input['description'] ?? '' ) ),
				'parent'      => $parent,
			)
		);
		if ( is_wp_error( $made ) ) {
			return new WP_Error(
				'evo_support_mcp_no_topic',
				'term_exists' === $made->get_error_code() ? __( 'A category has this name already.', 'evo-support' ) : __( 'The category could not be added.', 'evo-support' ),
				array( 'status' => 400 )
			);
		}

		return array( 'category' => self::category( get_term( (int) $made['term_id'], Evo_Support_Knowledge::TAXONOMY ) ) );
	}

	private static function check_bases( array $input ) {
		if ( ! isset( $input['bases'] ) || ! class_exists( 'Evo_Support_Knowledge_Bases' ) ) {
			return true;
		}

		$with_articles = Evo_Support_Knowledge_Sources::article_bases();
		foreach ( (array) $input['bases'] as $base ) {
			if ( null === Evo_Support_Knowledge_Bases::get( (int) $base ) ) {
				/* translators: %d: the id of a knowledge base */
				return new WP_Error( 'evo_support_base_missing', sprintf( __( 'There is no knowledge base %d.', 'evo-support' ), (int) $base ), array( 'status' => 404 ) );
			}
			if ( ! in_array( (int) $base, $with_articles, true ) ) {
				/* translators: %d: the id of a knowledge base */
				return new WP_Error( 'evo_support_base_no_articles', sprintf( __( 'The knowledge base %d does not use articles. An administrator adds the source articles to it in Settings, Knowledge base.', 'evo-support' ), (int) $base ), array( 'status' => 409 ) );
			}
		}

		return true;
	}

	private static function no_articles_base(): ?WP_Error {
		if ( Evo_Support_Knowledge::articles_on() ) {
			return null;
		}

		return new WP_Error( 'evo_support_base_no_articles', __( 'No knowledge base uses articles. An administrator adds the source articles written here to a knowledge base in Settings, Knowledge base, then the article can be written.', 'evo-support' ), array( 'status' => 409 ) );
	}

	private static function time_of( WP_Post $post, string $field ): ?string {
		$time = get_post_datetime( $post, $field, 'gmt' );
		if ( ! $time ) {
			$time = get_post_datetime( $post, $field, 'local' );
		}

		return $time ? $time->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d\TH:i:s\Z' ) : null;
	}

	public static function list_articles( $input = array() ) {
		$input    = (array) $input;
		$can_edit = current_user_can( self::cap( 'edit_posts' ) );
		$status   = (string) ( $input['status'] ?? 'any' );

		if ( 'draft' === $status && ! $can_edit ) {
			return new WP_Error( 'evo_support_mcp_drafts', __( 'Only those who may edit articles see their drafts.', 'evo-support' ), array( 'status' => 403 ) );
		}

		$args = array(
			'post_type'              => Evo_Support_Knowledge::POST_TYPE,
			'post_status'            => 'any' === $status ? ( $can_edit ? array( 'publish', 'draft', 'pending' ) : array( 'publish' ) ) : $status,
			'posts_per_page'         => isset( $input['per_page'] ) ? max( 1, min( 50, (int) $input['per_page'] ) ) : 20,
			'paged'                  => max( 1, (int) ( $input['page'] ?? 1 ) ),
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'ignore_sticky_posts'    => true,
			'suppress_filters'       => false,
			'update_post_meta_cache' => false,
		);

		$search = trim( (string) ( $input['search'] ?? '' ) );
		if ( '' !== $search ) {
			$args['s']       = $search;
			$args['orderby'] = 'relevance';
		}

		$topic = trim( (string) ( $input['topic'] ?? '' ) );
		if ( '' !== $topic ) {
			$term = taxonomy_exists( Evo_Support_Knowledge::TAXONOMY ) ? self::find_topic( $topic ) : null;
			if ( ! $term ) {
				return new WP_Error(
					'evo_support_mcp_no_topic',
					/* translators: %s: the name of a topic */
					sprintf( __( 'There is no topic named %s.', 'evo-support' ), $topic ),
					array( 'status' => 404 )
				);
			}
			$args['tax_query'] = array(
				array(
					'taxonomy' => Evo_Support_Knowledge::TAXONOMY,
					'field'    => 'term_id',
					'terms'    => array( (int) $term->term_id ),
				),
			);
		}

		$query = new WP_Query( $args );

		return array(
			'articles' => array_map(
				static function ( $post ) {
					return self::article( $post, false );
				},
				$query->posts
			),
			'total'    => (int) $query->found_posts,
			'pages'    => (int) $query->max_num_pages,
		);
	}

	public static function get_article( $input = array() ) {
		$post = self::find( (array) $input );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		if ( 'publish' !== $post->post_status && ! self::can_edit( $post ) ) {
			return self::no_article();
		}

		return self::article( $post );
	}

	public static function create_article( $input = array() ) {
		$input = (array) $input;

		if ( ! current_user_can( self::cap( 'edit_posts' ) ) ) {
			return new WP_Error( 'evo_support_mcp_no_articles', __( 'This member may not write articles.', 'evo-support' ), array( 'status' => 403 ) );
		}

		$status = self::status( (string) ( $input['status'] ?? 'draft' ) );
		if ( is_wp_error( $status ) ) {
			return $status;
		}

		$terms = isset( $input['topics'] ) ? self::topics( (array) $input['topics'] ) : null;
		if ( is_wp_error( $terms ) ) {
			return $terms;
		}

		$none = self::no_articles_base();
		if ( $none ) {
			return $none;
		}

		$bases = self::check_bases( $input );
		if ( is_wp_error( $bases ) ) {
			return $bases;
		}
		if ( ! isset( $input['bases'] ) && class_exists( 'Evo_Support_Knowledge_Bases' ) ) {
			$input['bases'] = array( Evo_Support_Knowledge_Bases::for_articles() );
		}

		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => Evo_Support_Knowledge::POST_TYPE,
					'post_status'  => $status,
					'post_author'  => get_current_user_id(),
					'post_title'   => sanitize_text_field( (string) $input['title'] ),
					'post_content' => self::content( (string) $input['content'] ),
					'post_excerpt' => sanitize_textarea_field( (string) ( $input['excerpt'] ?? '' ) ),
				)
			),
			true
		);

		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'evo_support_mcp_not_saved', __( 'The article could not be saved. Try again.', 'evo-support' ), array( 'status' => 500 ) );
		}

		return self::saved( (int) $id, $terms, $input );
	}

	public static function update_article( $input = array() ) {
		$input = (array) $input;
		$post  = self::find( $input );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		if ( ! self::can_edit( $post ) ) {
			return new WP_Error( 'evo_support_mcp_no_articles', __( 'This member may not change this article.', 'evo-support' ), array( 'status' => 403 ) );
		}

		$changes = array( 'ID' => $post->ID );

		if ( isset( $input['status'] ) && $input['status'] !== $post->post_status ) {
			$status = self::status( (string) $input['status'] );
			if ( is_wp_error( $status ) ) {
				return $status;
			}
			$changes['post_status'] = $status;
		} elseif ( 'publish' === $post->post_status && ! current_user_can( self::cap( 'publish_posts' ) ) ) {
			return new WP_Error( 'evo_support_mcp_no_publish', __( 'This member may not publish articles, so may not change a published one.', 'evo-support' ), array( 'status' => 403 ) );
		}

		if ( isset( $input['title'] ) ) {
			$changes['post_title'] = sanitize_text_field( (string) $input['title'] );
		}
		if ( isset( $input['content'] ) ) {
			$changes['post_content'] = self::content( (string) $input['content'] );
		}
		if ( isset( $input['excerpt'] ) ) {
			$changes['post_excerpt'] = sanitize_textarea_field( (string) $input['excerpt'] );
		}

		$terms = isset( $input['topics'] ) ? self::topics( (array) $input['topics'] ) : null;
		if ( is_wp_error( $terms ) ) {
			return $terms;
		}

		$bases = self::check_bases( $input );
		if ( is_wp_error( $bases ) ) {
			return $bases;
		}

		$id = wp_update_post( wp_slash( $changes ), true );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'evo_support_mcp_not_saved', __( 'The article could not be saved. Try again.', 'evo-support' ), array( 'status' => 500 ) );
		}

		return self::saved( (int) $post->ID, $terms, $input );
	}

	private static function saved( int $id, ?array $terms, array $input ): array {
		if ( null !== $terms ) {
			wp_set_object_terms( $id, $terms, Evo_Support_Knowledge::TAXONOMY );
		}

		if ( isset( $input['bases'] ) && class_exists( 'Evo_Support_Knowledge_Bases' ) ) {
			wp_set_object_terms( $id, array_values( array_unique( array_map( 'intval', (array) $input['bases'] ) ) ), Evo_Support_Knowledge_Bases::TAXONOMY );
		}

		if ( self::has_audience() && isset( $input['shown_to'] ) ) {
			update_post_meta( $id, constant( 'Evo_Support_Knowledge::AUDIENCE' ), 'assistant' === $input['shown_to'] ? 'assistant' : 'public' );
		}

		do_action( 'evo_support_mcp_article_saved', $id, $input );

		clean_post_cache( $id );

		return self::article( get_post( $id ) );
	}

	private static function status( string $status ) {
		if ( 'publish' !== $status ) {
			return 'draft';
		}

		if ( ! current_user_can( self::cap( 'publish_posts' ) ) ) {
			return new WP_Error( 'evo_support_mcp_no_publish', __( 'This member may not publish articles. Save it as a draft for the team to publish.', 'evo-support' ), array( 'status' => 403 ) );
		}

		return 'publish';
	}

	private static function topics( array $names ) {
		$taxonomy = get_taxonomy( Evo_Support_Knowledge::TAXONOMY );
		if ( ! $taxonomy ) {
			return new WP_Error( 'evo_support_mcp_no_topics', __( 'The knowledge base has no topics on this site.', 'evo-support' ), array( 'status' => 409 ) );
		}

		$ids = array();
		foreach ( array_filter( array_map( 'trim', array_map( 'strval', array_filter( $names, 'is_scalar' ) ) ) ) as $name ) {
			$term = self::find_topic( $name );

			if ( ! $term ) {
				if ( ! current_user_can( $taxonomy->cap->manage_terms ) ) {
					return new WP_Error(
						'evo_support_mcp_no_topic',
						/* translators: %s: the name of a topic */
						sprintf( __( 'There is no topic named %s, and this member may not add topics.', 'evo-support' ), $name ),
						array( 'status' => 403 )
					);
				}

				$made = wp_insert_term( sanitize_text_field( $name ), Evo_Support_Knowledge::TAXONOMY );
				if ( is_wp_error( $made ) ) {
					return new WP_Error(
						'evo_support_mcp_no_topic',
						/* translators: %s: the name of a topic */
						sprintf( __( 'The topic %s could not be added.', 'evo-support' ), $name ),
						array( 'status' => 400 )
					);
				}
				$ids[] = (int) $made['term_id'];
				continue;
			}

			$ids[] = (int) $term->term_id;
		}

		return array_values( array_unique( $ids ) );
	}

	private static function find_topic( string $name ): ?WP_Term {
		foreach ( array( 'name', 'slug' ) as $field ) {
			$term = get_term_by( $field, 'slug' === $field ? sanitize_title( $name ) : $name, Evo_Support_Knowledge::TAXONOMY );
			if ( $term instanceof WP_Term ) {
				return $term;
			}
		}

		return null;
	}

	private static function find( array $input ) {
		$post = get_post( (int) ( $input['id'] ?? 0 ) );

		if ( ! $post instanceof WP_Post || Evo_Support_Knowledge::POST_TYPE !== $post->post_type || in_array( $post->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
			return self::no_article();
		}

		return $post;
	}

	private static function no_article(): WP_Error {
		return new WP_Error( 'evo_support_mcp_no_article', __( 'This article does not exist.', 'evo-support' ), array( 'status' => 404 ) );
	}

	private static function cap( string $which ): string {
		$type = get_post_type_object( Evo_Support_Knowledge::POST_TYPE );

		return $type && isset( $type->cap->$which ) ? (string) $type->cap->$which : $which;
	}

	private static function can_edit( WP_Post $post ): bool {
		if ( post_type_exists( Evo_Support_Knowledge::POST_TYPE ) ) {
			return current_user_can( 'edit_post', $post->ID );
		}

		return current_user_can( 'edit_others_posts' ) || ( (int) $post->post_author === get_current_user_id() && current_user_can( 'edit_posts' ) );
	}

	public static function article( WP_Post $post, bool $full = true ): array {
		$text   = self::text( (string) $post->post_content );
		$topics = taxonomy_exists( Evo_Support_Knowledge::TAXONOMY ) ? wp_get_object_terms( $post->ID, Evo_Support_Knowledge::TAXONOMY, array( 'fields' => 'names' ) ) : array();

		$data = array(
			'id'       => (int) $post->ID,
			'title'    => (string) $post->post_title,
			'status'   => (string) $post->post_status,
			'excerpt'  => '' !== $post->post_excerpt ? (string) $post->post_excerpt : mb_substr( (string) preg_replace( '/\s+/', ' ', $text ), 0, 200 ),
			'topics'   => is_array( $topics ) ? array_values( array_map( 'strval', $topics ) ) : array(),
			'url'      => self::is_public( $post ) ? (string) get_permalink( $post ) : null,
			'modified' => self::time_of( $post, 'modified' ),
		);

		if ( self::has_audience() ) {
			$data['shown_to'] = self::audience( $post );
		}
		if ( class_exists( 'Evo_Support_Knowledge_Bases' ) ) {
			$data['bases'] = Evo_Support_Knowledge_Bases::of_article( (int) $post->ID );
		}

		if ( $full ) {
			$data += array(
				'text'    => $text,
				'content' => (string) $post->post_content,
				'created' => self::time_of( $post, 'date' ),
			);
		}

		return (array) apply_filters( 'evo_support_mcp_article', $data, $post, $full );
	}

	private static function iso( string $gmt ): ?string {
		return Evo_Support_MCP_Abilities::iso( $gmt );
	}

	public static function text( string $content ): string {
		$text = (string) preg_replace( '/<!--.*?-->/s', '', $content );
		$text = (string) preg_replace( '/<br\s*\/?>/i', "\n", $text );
		$text = (string) preg_replace( '/<\/(p|h[1-6]|li|pre|blockquote|div|figure|figcaption|tr)>/i', "$0\n\n", $text );
		$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
		$text = (string) preg_replace( "/[ \t]+\n/", "\n", $text );

		return trim( (string) preg_replace( "/\n{3,}/", "\n\n", $text ) );
	}

	public static function content( string $content ): string {
		return wp_kses_post( self::blocks( $content ) );
	}

	public static function blocks( string $content ): string {
		$content = str_replace( array( "\r\n", "\r" ), "\n", trim( $content ) );

		if ( false !== strpos( $content, '<!-- wp:' ) || preg_match( '/<(p|h[1-6]|ul|ol|li|div|figure|img|table|blockquote|pre|br)\b/i', $content ) ) {
			return $content;
		}

		$blocks    = array();
		$paragraph = array();
		$list      = null;
		$code      = null;

		$close_paragraph = static function () use ( &$paragraph, &$blocks ) {
			if ( ! empty( $paragraph ) ) {
				$blocks[]  = "<!-- wp:paragraph -->\n<p>" . implode( '<br>', array_map( array( __CLASS__, 'inline' ), $paragraph ) ) . "</p>\n<!-- /wp:paragraph -->";
				$paragraph = array();
			}
		};
		$close_list      = static function () use ( &$list, &$blocks ) {
			if ( null !== $list ) {
				$tag   = $list['ordered'] ? 'ol' : 'ul';
				$items = '';
				foreach ( $list['items'] as $item ) {
					$items .= "<!-- wp:list-item -->\n<li>" . self::inline( $item ) . "</li>\n<!-- /wp:list-item -->";
				}
				$blocks[] = '<!-- wp:list' . ( $list['ordered'] ? ' {"ordered":true}' : '' ) . " -->\n<{$tag} class=\"wp-block-list\">{$items}</{$tag}>\n<!-- /wp:list -->";
				$list     = null;
			}
		};

		foreach ( explode( "\n", $content ) as $line ) {
			if ( null !== $code ) {
				if ( preg_match( '/^\s*```/', $line ) ) {
					$blocks[] = "<!-- wp:code -->\n<pre class=\"wp-block-code\"><code>" . esc_html( implode( "\n", $code ) ) . "</code></pre>\n<!-- /wp:code -->";
					$code     = null;
				} else {
					$code[] = $line;
				}
				continue;
			}

			if ( preg_match( '/^\s*```/', $line ) ) {
				$close_paragraph();
				$close_list();
				$code = array();
			} elseif ( preg_match( '/^(#{1,6})\s+(.+?)\s*#*\s*$/', $line, $m ) ) {
				$close_paragraph();
				$close_list();
				$level    = max( 2, strlen( $m[1] ) );
				$blocks[] = '<!-- wp:heading' . ( 2 === $level ? '' : ' {"level":' . $level . '}' ) . " -->\n<h{$level} class=\"wp-block-heading\">" . self::inline( $m[2] ) . "</h{$level}>\n<!-- /wp:heading -->";
			} elseif ( preg_match( '/^\s*(?:([-*+])|(\d+)[.)])\s+(.*)$/', $line, $m ) ) {
				$close_paragraph();
				$ordered = '' === $m[1];
				if ( null !== $list && $list['ordered'] !== $ordered ) {
					$close_list();
				}
				if ( null === $list ) {
					$list = array(
						'ordered' => $ordered,
						'items'   => array(),
					);
				}
				$list['items'][] = $m[3];
			} elseif ( '' === trim( $line ) ) {
				$close_paragraph();
				$close_list();
			} else {
				$close_list();
				$paragraph[] = trim( $line );
			}
		}

		if ( null !== $code ) {
			$blocks[] = "<!-- wp:code -->\n<pre class=\"wp-block-code\"><code>" . esc_html( implode( "\n", $code ) ) . "</code></pre>\n<!-- /wp:code -->";
		}
		$close_paragraph();
		$close_list();

		return implode( "\n\n", $blocks );
	}

	public static function inline( string $text ): string {
		$codes = array();
		$text  = (string) preg_replace_callback(
			'/`([^`]+)`/',
			static function ( $m ) use ( &$codes ) {
				$codes[] = '<code>' . esc_html( $m[1] ) . '</code>';
				return "\x01" . ( count( $codes ) - 1 ) . "\x01";
			},
			$text
		);

		$text = esc_html( $text );
		$text = (string) preg_replace_callback(
			'/\[([^\]]+)\]\(([^)\s]+)\)/',
			static function ( $m ) {
				$url = esc_url( html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' ) );
				return '' !== $url ? '<a href="' . $url . '">' . $m[1] . '</a>' : $m[1];
			},
			$text
		);
		$text = (string) preg_replace( '/\*\*(.+?)\*\*|__(.+?)__/', '<strong>$1$2</strong>', $text );
		$text = (string) preg_replace( '/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])|(?<![\w])_(?!\s)(.+?)(?<!\s)_(?![\w])/', '<em>$1$2</em>', $text );

		return (string) preg_replace_callback(
			"/\x01(\d+)\x01/",
			static function ( $m ) use ( $codes ) {
				return $codes[ (int) $m[1] ] ?? '';
			},
			$text
		);
	}

	private static function article_schema( array $extra, bool $full = true ): array {
		$time       = array( 'type' => array( 'string', 'null' ) );
		$properties = array(
			'id'       => array( 'type' => 'integer' ),
			'title'    => array( 'type' => 'string' ),
			'status'   => array( 'type' => 'string' ),
			'excerpt'  => array( 'type' => 'string' ),
			'topics'   => array(
				'type'  => 'array',
				'items' => array( 'type' => 'string' ),
			),
			'url'      => array(
				'type'        => array( 'string', 'null' ),
				'description' => __( 'Where visitors read it, null where they cannot: a draft, an article for the assistant alone, or a site with the help center off.', 'evo-support' ),
			),
			'modified' => $time,
		);

		if ( $full ) {
			$properties += array(
				'text'    => array( 'type' => 'string' ),
				'content' => array(
					'type'        => 'string',
					'description' => __( 'The content as blocks of the block editor.', 'evo-support' ),
				),
				'created' => $time,
			);
		}

		return array(
			'type'       => 'object',
			'properties' => array_merge( $properties, $extra ),
		);
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_MCP_Knowledge', 'init' ) );
