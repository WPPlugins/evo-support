<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Help_Centre {

	const BLOCK = 'evo-support/help-centre';

	const HANDLE = 'evo-support-help';

	const STORE = 'evo-support/help';

	const SEARCH = 'q';

	const TEMPLATE = 'evo-support-help';

	const TEMPLATE_TYPES = array( 'index', '404', 'archive', 'author', 'category', 'tag', 'taxonomy', 'date', 'embed', 'home', 'frontpage', 'privacypolicy', 'page', 'paged', 'search', 'single', 'singular', 'attachment' );

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'main_query' ) );
		foreach ( self::TEMPLATE_TYPES as $type ) {
			add_filter( $type . '_template_hierarchy', array( __CLASS__, 'hierarchy' ) );
		}
		add_filter( 'get_block_templates', array( __CLASS__, 'block_templates' ), 10, 3 );
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_filter( 'document_title_parts', array( __CLASS__, 'title' ) );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 2 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );

		foreach ( array( 'wpseo_canonical', 'wpseo_opengraph_url', 'rank_math/frontend/canonical', 'aioseo_canonical_url' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'seo_address' ), 20 );
		}
		foreach ( array( 'wpseo_title', 'wpseo_opengraph_title', 'rank_math/frontend/title', 'aioseo_title', 'seopress_titles_title' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'seo_title' ), 20 );
		}
		foreach ( array( 'wpseo_metadesc', 'wpseo_opengraph_desc', 'rank_math/frontend/description', 'aioseo_description', 'seopress_titles_desc' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'seo_description' ), 20 );
		}
		add_filter( 'seopress_titles_canonical', array( __CLASS__, 'seopress_canonical' ), 20 );
	}

	public static function is_help(): bool {
		return Evo_Support_Knowledge::help_on()
			&& ( is_post_type_archive( Evo_Support_Knowledge::POST_TYPE ) || is_tax( Evo_Support_Knowledge::TAXONOMY ) || is_singular( Evo_Support_Knowledge::POST_TYPE ) );
	}

	public static function color(): string {
		$base  = Evo_Support_Knowledge_Bases::by_address( (string) get_query_var( 'evo_support_help_base' ) );
		$bases = $base ? array( (int) $base['id'] ) : ( is_singular( Evo_Support_Knowledge::POST_TYPE ) ? Evo_Support_Knowledge_Bases::of_article( get_queried_object_id() ) : Evo_Support_Knowledge_Bases::visible( 'help' ) );

		$departments = array();
		foreach ( (array) $bases as $id ) {
			$departments = array_merge( $departments, array_column( Evo_Support_Departments::with_base( (int) $id ), 'id' ) );
		}

		return empty( $departments ) ? (string) Evo_Support_Settings::get( 'color' ) : Evo_Support_Websites::color_for( $departments );
	}

	public static function register_block(): void {
		register_block_type(
			self::BLOCK,
			array(
				'api_version'     => 2,
				'title'           => __( 'Help center', 'evo-support' ),
				'category'        => 'widgets',
				'attributes'      => array(),
				'supports'        => array(
					'inserter' => false,
					'html'     => false,
				),
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	public static function main_query( $query ): void {
		if ( ! $query instanceof WP_Query || ! $query->is_main_query() || is_admin() || ! Evo_Support_Knowledge::help_on() ) {
			return;
		}

		if ( $query->is_post_type_archive( Evo_Support_Knowledge::POST_TYPE ) || $query->is_tax( Evo_Support_Knowledge::TAXONOMY ) ) {
			$query->set( 'posts_per_page', 1 );
			$query->set( 'no_found_rows', true );
		}
	}

	public static function template_part( string $area ): string {
		$attributes = array(
			'slug'    => $area,
			'theme'   => get_stylesheet(),
			'area'    => $area,
			'tagName' => $area,
		);
		$json       = function_exists( 'serialize_block_attributes' ) ? serialize_block_attributes( $attributes ) : wp_json_encode( $attributes );

		return '<!-- wp:template-part ' . $json . ' /-->';
	}

	public static function template( $template ) {
		if ( ! self::is_help() || ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) ) {
			return $template;
		}

		$theme = locate_template( array( 'evo-support/help.php' ) );

		return '' !== $theme ? $theme : __DIR__ . '/views/help-page.php';
	}

	public static function hierarchy( $templates ): array {
		return self::first_template( (array) $templates, self::TEMPLATE, self::is_help() );
	}

	public static function block_templates( $templates, $query = array(), $type = 'wp_template' ): array {
		if ( ! self::is_help() ) {
			return (array) $templates;
		}

		$content = (string) apply_filters(
			'evo_support_help_template',
			self::template_part( 'header' )
			. '<!-- wp:group {"tagName":"main","className":"bsph-main","layout":{"type":"default"}} --><main class="wp-block-group bsph-main"><!-- wp:' . self::BLOCK . ' /--></main><!-- /wp:group -->'
			. self::template_part( 'footer' )
		);

		return self::with_template( (array) $templates, (array) $query, (string) $type, self::TEMPLATE, __( 'Help center', 'evo-support' ), $content );
	}

	public static function first_template( array $templates, string $slug, bool $asked ): array {
		if ( $asked && function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() && ! in_array( $slug . '.php', $templates, true ) ) {
			array_unshift( $templates, $slug . '.php' );
		}

		return $templates;
	}

	public static function with_template( array $templates, array $query, string $type, string $slug, string $title, string $content ): array {
		if ( 'wp_template' !== $type || ! in_array( $slug, (array) ( $query['slug__in'] ?? array() ), true ) || ! class_exists( 'WP_Block_Template' ) ) {
			return $templates;
		}

		$template                 = new WP_Block_Template();
		$template->type           = 'wp_template';
		$template->theme          = get_stylesheet();
		$template->slug           = $slug;
		$template->id             = $template->theme . '//' . $slug;
		$template->title          = $title;
		$template->description    = '';
		$template->source         = 'plugin';
		$template->origin         = 'plugin';
		$template->content        = $content;
		$template->status         = 'publish';
		$template->has_theme_file = false;
		$template->is_custom      = true;
		$template->post_types     = array();

		array_unshift( $templates, $template );

		return $templates;
	}

	public static function render_block(): string {
		return self::is_help() ? wp_kses( self::render(), self::allowed_html() ) : '';
	}

	public static function print_page(): void {
		echo wp_kses( self::render(), self::allowed_html() );
	}

	private static function allowed_html(): array {
		$allowed             = Evo_Support_Form_Page::allowed_html();
		$allowed['template'] = $allowed['div'] ?? array(
			'id'     => true,
			'class'  => true,
			'data-*' => true,
		);

		return $allowed;
	}

	public static function render(): string {
		$html = self::page();

		return function_exists( 'wp_interactivity_process_directives' ) ? wp_interactivity_process_directives( $html ) : $html;
	}

	private static function shown_base(): ?array {
		$base = Evo_Support_Knowledge_Bases::by_address( (string) get_query_var( 'evo_support_help_base' ) );

		return null !== $base && in_array( (int) $base['id'], Evo_Support_Knowledge_Bases::visible( 'help' ), true ) ? $base : null;
	}

	private static function page(): string {
		$base = self::shown_base();
		if ( null !== $base ) {
			return self::base_page( $base, self::query() );
		}

		if ( is_singular( Evo_Support_Knowledge::POST_TYPE ) ) {
			$post = get_queried_object();
			return $post instanceof WP_Post ? self::article_page( $post ) : '';
		}

		if ( is_tax( Evo_Support_Knowledge::TAXONOMY ) ) {
			$term = get_queried_object();
			return $term instanceof WP_Term ? self::category_page( $term ) : '';
		}

		return self::home_page( self::query() );
	}

	public static function query_vars( $vars ): array {
		$vars   = (array) $vars;
		$vars[] = self::SEARCH;

		return $vars;
	}

	private static function query(): string {
		$words = get_query_var( self::SEARCH );

		return is_scalar( $words ) ? sanitize_text_field( wp_unslash( (string) $words ) ) : '';
	}

	public static function categories( int $base = 0 ): array {
		$terms = get_terms(
			array(
				'taxonomy'   => Evo_Support_Knowledge::TAXONOMY,
				'hide_empty' => false,
			)
		);
		if ( ! is_array( $terms ) || empty( $terms ) ) {
			return array();
		}

		$shown        = self::bases_clause( $base > 0 ? array( $base ) : null )['terms'];
		$shown        = array_map( 'intval', $shown );

		$counts = array();
		if ( ! empty( $shown ) ) {
			$articles = get_posts(
				array(
					'post_type'              => Evo_Support_Knowledge::POST_TYPE,
					'post_status'            => 'publish',
					'has_password'           => false,
					'fields'                 => 'ids',
					'numberposts'            => -1,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					Evo_Support_Knowledge::ALL => true,
					'meta_query'             => array(
						'relation' => 'OR',
						array(
							'key'     => Evo_Support_Knowledge::AUDIENCE,
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'     => Evo_Support_Knowledge::AUDIENCE,
							'value'   => 'assistant',
							'compare' => '!=',
						),
					),
					'tax_query'              => array(
						array(
							'taxonomy'         => Evo_Support_Knowledge_Bases::TAXONOMY,
							'terms'            => $shown,
							'include_children' => false,
						),
					),
				)
			);
			$pairs    = empty( $articles ) ? array() : wp_get_object_terms( array_map( 'intval', $articles ), Evo_Support_Knowledge::TAXONOMY, array( 'fields' => 'all_with_object_id' ) );
			$seen     = array();
			foreach ( is_array( $pairs ) ? $pairs : array() as $pair ) {
				$seen[ (int) $pair->term_id ][ (int) $pair->object_id ] = true;
			}
			$counts = array_map( 'count', $seen );
		}

		$terms = self::ordered( $terms );
		$out   = array();
		foreach ( $terms as $term ) {
			if ( empty( $counts[ $term->term_id ] ) ) {
				continue;
			}
			$out[] = self::present_category( $term ) + array( 'count' => $counts[ $term->term_id ] );
		}

		return $out;
	}

	public static function ordered( array $terms ): array {
		usort(
			$terms,
			static function ( $a, $b ) {
				$order = (int) get_term_meta( $a->term_id, Evo_Support_Knowledge::ORDER, true ) - (int) get_term_meta( $b->term_id, Evo_Support_Knowledge::ORDER, true );
				return 0 !== $order ? $order : strcasecmp( $a->name, $b->name );
			}
		);

		return $terms;
	}

	public static function present_category( WP_Term $term ): array {
		$url = get_term_link( $term );

		return array(
			'id'          => (int) $term->term_id,
			'name'        => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
			'description' => wp_strip_all_tags( (string) $term->description ),
			'url'         => is_wp_error( $url ) ? '' : (string) $url,
		);
	}

	public static function base_clause( int $base ): array {
		return array( self::bases_clause( $base > 0 ? array( $base ) : null ) );
	}

	public static function bases_clause( ?array $among, string $place = 'help' ): array {
		$shown = 'help' === $place ? Evo_Support_Knowledge_Bases::visible( 'help' ) : Evo_Support_Knowledge::shown_bases();
		$terms = null === $among ? $shown : array_values( array_intersect( array_map( 'intval', $among ), $shown ) );

		return array(
			'taxonomy' => Evo_Support_Knowledge_Bases::TAXONOMY,
			'terms'    => empty( $terms ) ? array( 0 ) : $terms,
		);
	}

	public static function articles( array $args = array() ): array {
		$query = array(
			'post_type'        => Evo_Support_Knowledge::POST_TYPE,
			'post_status'      => 'publish',
			'has_password'     => false,
			'posts_per_page'   => (int) ( $args['number'] ?? 100 ),
			'no_found_rows'    => true,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'meta_query'       => Evo_Support_Knowledge::with_public_clause( array() ),
			'tax_query'        => self::base_clause( (int) ( $args['base'] ?? 0 ) ),
			'suppress_filters' => false,
		);

		if ( ! empty( $args['term'] ) ) {
			$query['tax_query'][] = array(
				'taxonomy'         => Evo_Support_Knowledge::TAXONOMY,
				'terms'            => (int) $args['term'],
				'include_children' => false,
			);
		}
		if ( ! empty( $args['exclude'] ) ) {
			$query['post__not_in'] = array( (int) $args['exclude'] );
		}

		return array_map( array( __CLASS__, 'present' ), get_posts( $query ) );
	}

	public static function popular( int $count, int $base = 0, ?array $among = null, array $first = array() ): array {
		$posts = get_posts(
			array(
				'post_type'        => Evo_Support_Knowledge::POST_TYPE,
				'post_status'      => 'publish',
				'has_password'     => false,
				'posts_per_page'   => 200,
				'no_found_rows'    => true,
				'orderby'          => 'date',
				'order'            => 'DESC',
				'meta_query'       => Evo_Support_Knowledge::with_public_clause( Evo_Support_Knowledge::suggested_clause() ),
				'tax_query'        => null !== $among ? array( self::bases_clause( $among, 'any' ) ) : self::base_clause( $base ),
				'suppress_filters' => false,
			)
		);

		$views = array();
		foreach ( $posts as $index => $post ) {
			$near               = ! empty( $first ) && ! empty( array_intersect( Evo_Support_Knowledge_Bases::of_article( (int) $post->ID ), $first ) );
			$views[ $post->ID ] = array( $near ? 1 : 0, Evo_Support_Knowledge_Feedback::views( (int) $post->ID ), -$index );
		}
		usort(
			$posts,
			static function ( $a, $b ) use ( $views ) {
				return $views[ $b->ID ] <=> $views[ $a->ID ];
			}
		);

		return array_map( array( __CLASS__, 'present' ), array_slice( $posts, 0, $count ) );
	}

	public static function search( string $query, int $count, ?array $bases = null ): array {
		$ids = array();

		foreach ( Evo_Support_Knowledge_Index::search( $query, 50, true, 'all', null === $bases ? Evo_Support_Knowledge_Bases::visible( 'help' ) : $bases ) as $passage ) {
			if ( 'article' === $passage['source'] && ! in_array( (int) $passage['source_id'], $ids, true ) ) {
				$ids[] = (int) $passage['source_id'];
			}
		}

		$out = array();
		foreach ( $ids as $id ) {
			if ( Evo_Support_Knowledge::is_public( $id ) ) {
				$out[] = self::present( get_post( $id ) );
			}
			if ( count( $out ) >= $count ) {
				break;
			}
		}

		return $out;
	}

	public static function category_of( WP_Post $post ): ?WP_Term {
		$terms = get_the_terms( $post, Evo_Support_Knowledge::TAXONOMY );

		return is_array( $terms ) && ! empty( $terms ) ? self::ordered( $terms )[0] : null;
	}

	public static function present( WP_Post $post, bool $full = false ): array {
		$category = self::category_of( $post );
		$modified = strtotime( $post->post_modified_gmt . ' UTC' );

		$out = array(
			'id'          => (int) $post->ID,
			'title'       => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'snippet'     => self::snippet( $post ),
			'url'         => (string) get_permalink( $post ),
			'category'    => $category ? self::present_category( $category ) : null,
			'updated'     => false === $modified ? 0 : $modified * 1000,
			'updatedText' => Evo_Support_Knowledge_Feedback::day( $post->post_modified_gmt ),
		);

		if ( $full ) {
			$out['html']    = self::content( $post );
			$out['related'] = $category ? self::articles(
				array(
					'term'    => (int) $category->term_id,
					'exclude' => (int) $post->ID,
					'number'  => 3,
				)
			) : array();
		}

		return $out;
	}

	public static function snippet( WP_Post $post ): string {
		if ( '' !== trim( $post->post_excerpt ) ) {
			return html_entity_decode( wp_strip_all_tags( $post->post_excerpt ), ENT_QUOTES, 'UTF-8' );
		}

		return wp_trim_words( Evo_Support_Knowledge_Index::text_of_html( (string) $post->post_content ), 16, '…' );
	}

	public static function content( WP_Post $post ): string {
		if ( post_password_required( $post ) ) {
			return get_the_password_form( $post );
		}

		$before = $GLOBALS['post'] ?? null;
		$GLOBALS['post'] = $post;
		setup_postdata( $post );
		$html = (string) apply_filters( 'the_content', str_replace( ']]>', ']]&gt;', (string) $post->post_content ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		$GLOBALS['post'] = $before;
		if ( $before instanceof WP_Post ) {
			setup_postdata( $before );
		}

		$used = array();

		return (string) preg_replace_callback(
			'#<h2(\s[^>]*)?>(.*?)</h2>#is',
			static function ( $match ) use ( &$used ) {
				$attributes = (string) ( $match[1] ?? '' );
				if ( preg_match( '#\bid\s*=#i', $attributes ) ) {
					return $match[0];
				}
				$id = sanitize_title( wp_strip_all_tags( $match[2] ) );
				$id = '' === $id ? 'section' : $id;
				$at = $id;
				for ( $n = 2; isset( $used[ $at ] ); $n++ ) {
					$at = $id . '-' . $n;
				}
				$used[ $at ] = true;
				return '<h2 id="' . esc_attr( $at ) . '"' . $attributes . '>' . $match[2] . '</h2>';
			},
			$html
		);
	}

	private static function team(): array {
		$answers = Evo_Support_Hours::team_answers();
		$members = Evo_Support_Identities::distinct( Evo_Support_Rest::team_for_visitors() );
		$online  = array();

		foreach ( $members as $member ) {
			if ( $answers && $member['online'] ) {
				$online[] = Evo_Support_Identities::called( $member );
			}
		}

		return array(
			'online' => array_values( array_filter( $online ) ),
			'faces'  => array_slice( $members, 0, 2 ),
		);
	}

	private static function chat_here(): bool {
		return is_file( EVO_SUPPORT_DIR . Evo_Support_Admin::asset( 'bubble.js' ) ) && Evo_Support_Widget::shows();
	}

	private static function home_page( string $query ): string {
		$settings = Evo_Support_Settings::all();
		$site     = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
		/* translators: %s: the site's name */
		$lead = '' !== trim( (string) ( $settings['helpLead'] ?? '' ) ) ? (string) $settings['helpLead'] : sprintf( __( 'Guides and answers from the %s team.', 'evo-support' ), $site );

		$html  = '<div class="bsph-title is-home"><h1>' . esc_html__( 'Help', 'evo-support' ) . '</h1><p class="bsph-lead">' . esc_html( $lead ) . '</p></div>';
		$html .= self::search_form( $query, 0 );

		if ( '' !== $query ) {
			$html .= self::results( $query );
		} else {
			$bases = self::bases_list();
			$base  = self::home_base();
			$html .= $bases . self::topics_and_popular( $base, '' === $bases || $base > 0 );
		}

		$html .= self::band();

		return self::wrap( $html, 'home', array() );
	}

	private static function topics_and_popular( int $base, bool $topics = true ): string {
		$html       = '';
		$categories = $topics ? self::categories( $base ) : array();
		if ( ! empty( $categories ) ) {
			$html .= '<section class="bsph-topics"' . ( $base > 0 ? ' id="bsph-topics"' : '' ) . ' aria-label="' . esc_attr__( 'Topics', 'evo-support' ) . '">';
			foreach ( $categories as $category ) {
				$html .= '<a class="bsph-topic" href="' . esc_url( $category['url'] ) . '">'
					. '<span class="bsph-topic-title">' . esc_html( $category['name'] ) . '</span>'
					. ( '' !== $category['description'] ? '<span class="bsph-topic-desc">' . esc_html( $category['description'] ) . '</span>' : '' )
					/* translators: %s: how many articles */
					. '<span class="bsph-topic-count">' . esc_html( sprintf( _n( '%s article', '%s articles', $category['count'], 'evo-support' ), number_format_i18n( $category['count'] ) ) ) . '</span>'
					. '</a>';
			}
			$html .= '</section>';
		}

		$popular = self::popular( 5, $base );
		if ( ! empty( $popular ) ) {
			$html .= '<section class="bsph-popular" aria-labelledby="bsph-popular-title"><h2 id="bsph-popular-title">' . esc_html__( 'Popular', 'evo-support' ) . '</h2>' . self::rows( $popular, false ) . '</section>';
		}

		if ( empty( $popular ) ) {
			$html .= '<p class="bsph-empty">' . esc_html__( 'No articles yet. Ask in the chat, and the team answers.', 'evo-support' ) . '</p>';
		}

		return $html;
	}

	private static function home_base(): int {
		$shown = Evo_Support_Knowledge_Bases::visible( 'help' );
		if ( count( $shown ) < 2 ) {
			return 0;
		}

		$first = Evo_Support_Knowledge_Bases::first();

		return in_array( $first, $shown, true ) ? $first : 0;
	}

	private static function bases_list(): string {
		$shown = Evo_Support_Knowledge_Bases::visible( 'help' );
		if ( count( $shown ) < 2 ) {
			return '';
		}

		$html = '<section class="bsph-topics bsph-bases" aria-label="' . esc_attr__( 'Knowledge bases', 'evo-support' ) . '">';
		foreach ( array_filter( array_map( array( 'Evo_Support_Knowledge_Bases', 'get' ), $shown ) ) as $base ) {
			$html .= '<a class="bsph-topic" href="' . esc_url( '' === $base['address'] ? '#bsph-topics' : Evo_Support_Knowledge_Bases::url( $base ) ) . '">'
				. '<span class="bsph-topic-title">' . esc_html( $base['name'] ) . '</span>'
				. ( '' !== $base['covers'] ? '<span class="bsph-topic-desc">' . esc_html( $base['covers'] ) . '</span>' : '' )
				/* translators: %s: how many articles */
				. '<span class="bsph-topic-count">' . esc_html( sprintf( _n( '%s article', '%s articles', $base['count'], 'evo-support' ), number_format_i18n( $base['count'] ) ) ) . '</span>'
				. '</a>';
		}

		return $html . '</section>';
	}

	private static function base_page( array $base, string $query ): string {
		$html  = self::crumbs( array() );
		$html .= '<div class="bsph-title"><h1>' . esc_html( $base['name'] ) . '</h1>' . ( '' !== $base['covers'] ? '<p class="bsph-lead">' . esc_html( $base['covers'] ) . '</p>' : '' ) . '</div>';
		$html .= self::search_form( $query, 0, (int) $base['id'] );
		$html .= '' !== $query ? self::results( $query, (int) $base['id'] ) : self::topics_and_popular( (int) $base['id'] );
		$html .= self::band();

		return self::wrap(
			$html,
			'base',
			array(
				'title' => $base['name'],
				'base'  => (int) $base['id'],
			)
		);
	}

	private static function results( string $query, int $base = 0 ): string {
		$found = self::search( $query, 20, $base > 0 ? array( $base ) : null );
		/* translators: %s: what the visitor searched for */
		$html = '<section class="bsph-found" aria-labelledby="bsph-found-title"><h2 id="bsph-found-title">' . esc_html( sprintf( __( 'Results for “%s”', 'evo-support' ), $query ) ) . '</h2>';

		if ( empty( $found ) ) {
			Evo_Support_Knowledge_Feedback::nothing_found( $query, 'centre', 0, Evo_Support_Knowledge_Feedback::who() );
			return $html . '<p class="bsph-empty">' . esc_html__( 'No article matches yet.', 'evo-support' ) . '</p></section>';
		}

		return $html . self::rows( $found, true ) . '</section>';
	}

	private static function category_page( WP_Term $term ): string {
		$category = self::present_category( $term );
		$articles = self::articles( array( 'term' => (int) $term->term_id ) );

		$html  = '<div class="bsph-title is-category">' . self::crumbs( array() ) . '<h1>' . esc_html( $category['name'] ) . '</h1>';
		$html .= '' !== $category['description'] ? '<p class="bsph-desc">' . esc_html( $category['description'] ) . '</p>' : '';
		$html .= '</div>' . self::search_form( '', (int) $term->term_id );
		$html .= '<section class="bsph-list" aria-label="' . esc_attr__( 'Articles', 'evo-support' ) . '">';
		$html .= empty( $articles ) ? '<p class="bsph-empty">' . esc_html__( 'No articles in this category yet.', 'evo-support' ) . '</p>' : self::rows( $articles, true );
		$html .= '</section>' . self::band();

		return self::wrap( $html, 'category', array( 'term' => (int) $term->term_id ) );
	}

	private static function article_page( WP_Post $post ): string {
		if ( post_password_required( $post ) ) {
			return self::locked_page( $post );
		}

		$article  = self::present( $post );
		$category = self::category_of( $post );
		$content  = self::content( $post );
		$crumbs   = $category ? array( self::present_category( $category ) ) : array();

		$html  = '<article class="bsph-article">' . self::crumbs( $crumbs );
		/* translators: %s: the day the article was updated, such as 18 October */
		$html .= '<header class="bsph-article-head"><h1>' . esc_html( $article['title'] ) . '</h1><p class="bsph-updated">' . esc_html( sprintf( __( 'Updated %s', 'evo-support' ), $article['updatedText'] ) ) . '</p></header>';

		$thumbnail = (int) get_post_thumbnail_id( $post );
		if ( $thumbnail > 0 && false === strpos( $content, 'wp-image-' . $thumbnail . '"' ) && false === strpos( $content, 'wp-image-' . $thumbnail . ' ' ) ) {
			$html .= '<figure class="bsph-featured">' . get_the_post_thumbnail( $post, 'large', array( 'loading' => 'eager' ) ) . '</figure>';
		}

		$html .= self::contents( $content );
		$html .= '<div class="bsph-body">' . $content . '</div>';
		$html .= self::feedback();

		$related = $category ? self::articles(
			array(
				'term'    => (int) $category->term_id,
				'exclude' => (int) $post->ID,
				'number'  => 3,
			)
		) : array();
		if ( ! empty( $related ) ) {
			/* translators: %s: the article's category */
			$html .= '<section class="bsph-related" aria-labelledby="bsph-related-title"><h2 id="bsph-related-title">' . esc_html( sprintf( __( 'More in %s', 'evo-support' ), $category->name ) ) . '</h2>' . self::rows( $related, false ) . '</section>';
		}
		$html .= '</article>';

		if ( self::chat_here() ) {
			$html .= self::aside();
		}

		return self::wrap(
			'<div class="bsph-grid">' . $html . '</div>',
			'article',
			array(
				'article' => (int) $post->ID,
				'title'   => $article['title'],
				'url'     => (string) get_permalink( $post ),
			)
		);
	}

	private static function locked_page( WP_Post $post ): string {
		$category = self::category_of( $post );
		$title    = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );

		$html  = '<article class="bsph-article">' . self::crumbs( $category ? array( self::present_category( $category ) ) : array() );
		$html .= '<header class="bsph-article-head"><h1>' . esc_html( $title ) . '</h1></header>';
		$html .= '<div class="bsph-body">' . get_the_password_form( $post ) . '</div></article>';

		return self::wrap( '<div class="bsph-grid">' . $html . '</div>', 'article', array( 'title' => $title ) );
	}

	private static function contents( string $content ): string {
		if ( ! preg_match_all( '#<h2\s[^>]*\bid="([^"]+)"[^>]*>(.*?)</h2>#is', $content, $headings, PREG_SET_ORDER ) || count( $headings ) < 4 ) {
			return '';
		}

		$html = '<nav class="bsph-contents" aria-label="' . esc_attr__( 'In this article', 'evo-support' ) . '"><p class="bsph-contents-title">' . esc_html__( 'In this article', 'evo-support' ) . '</p><ol>';
		foreach ( $headings as $heading ) {
			$html .= '<li><a href="#' . esc_attr( $heading[1] ) . '">' . esc_html( wp_strip_all_tags( $heading[2] ) ) . '</a></li>';
		}

		return $html . '</ol></nav>';
	}

	private static function feedback(): string {
		$html  = '<div class="bsph-feedback" data-wp-bind--hidden="!context.ready" hidden>';
		$html .= '<div class="bsph-question" data-lsh-step="ask" data-wp-bind--hidden="!context.stepAsk"><span class="bsph-question-label">' . esc_html__( 'Was this helpful?', 'evo-support' ) . '</span>';
		$html .= '<button type="button" class="bsph-btn is-line" data-lsh-vote="yes" data-wp-on--click="actions.vote">' . esc_html__( 'Yes', 'evo-support' ) . '</button>';
		$html .= '<button type="button" class="bsph-btn is-line" data-lsh-vote="no" data-wp-on--click="actions.vote">' . esc_html__( 'No', 'evo-support' ) . '</button></div>';
		$html .= '<form class="bsph-missing" data-lsh-step="missing" data-wp-on--submit="actions.missing" data-wp-bind--hidden="!context.stepMissing" hidden><label for="bsph-missing-text">' . esc_html__( 'What was missing?', 'evo-support' ) . '</label>';
		$html .= '<textarea id="bsph-missing-text" rows="3" maxlength="1000"></textarea>';
		$html .= '<p class="bsph-error" role="alert" data-wp-bind--hidden="!context.error" data-wp-text="state.words.error" hidden></p>';
		$html .= '<div class="bsph-actions"><button type="submit" class="bsph-btn is-dark" data-wp-bind--disabled="context.sending">' . esc_html__( 'Send', 'evo-support' ) . '</button>';
		if ( self::chat_here() ) {
			$html .= '<button type="button" class="bsph-btn is-line" data-lsh-chat="article" data-wp-on--click="actions.chatArticle" data-wp-bind--hidden="!context.chatOn">' . esc_html__( 'Ask in the chat instead', 'evo-support' ) . '</button>';
		}
		$html .= '</div></form>';
		$html .= '<p class="bsph-thanks" data-lsh-step="yes" data-wp-bind--hidden="!context.stepYes" hidden>' . esc_html__( 'Thanks, glad it helped.', 'evo-support' ) . '</p>';
		$html .= '<p class="bsph-thanks" data-lsh-step="sent" data-wp-bind--hidden="!context.stepSent" hidden>' . esc_html__( 'Thanks. The team sees this beside the article, and fixes what was missing.', 'evo-support' ) . '</p>';

		return $html . '</div>';
	}

	private static function aside(): string {
		$team = self::team();
		$bot  = Evo_Support_Assistant::ready();

		if ( ! empty( $team['online'] ) ) {
			$line = 1 === count( $team['online'] )
				/* translators: %s: the first name of the team member online */
				? sprintf( __( '%s is online. The chat knows which article you were reading.', 'evo-support' ), $team['online'][0] )
				/* translators: %s: the first names of the team members online, such as Ann and Tom */
				: sprintf( __( '%s are online. The chat knows which article you were reading.', 'evo-support' ), Evo_Support_Knowledge_Sources::names( $team['online'] ) );
		} else {
			$line = $bot
				? __( 'The assistant answers at any hour. The chat knows which article you were reading.', 'evo-support' )
				: __( 'The team replies by email. The chat knows which article you were reading.', 'evo-support' );
		}

		$html = '<aside class="bsph-aside" data-wp-bind--hidden="!context.chatOn" hidden><div class="bsph-faces" aria-hidden="true">';
		foreach ( $team['faces'] as $member ) {
			$html .= self::face( $member );
		}
		$html .= '</div><p class="bsph-aside-title">' . esc_html__( 'Still need help?', 'evo-support' ) . '</p><p class="bsph-aside-text">' . esc_html( $line ) . '</p>';

		return $html . '<button type="button" class="bsph-btn is-accent" data-lsh-chat="article" data-wp-on--click="actions.chatArticle">' . esc_html__( 'Ask about this article', 'evo-support' ) . '</button></aside>';
	}

	private static function face( array $member ): string {
		$colors = array( array( '#FDE68A', '#78350F' ), array( '#BFDBFE', '#1E3A8A' ), array( '#E9D5FF', '#5B21B6' ), array( '#BBF7D0', '#14532D' ), array( '#FECDD3', '#881337' ), array( '#C7D2FE', '#312E81' ) );
		$color  = $colors[ abs( (int) $member['order'] ) % count( $colors ) ];
		$name   = trim( (string) $member['name'] );

		return '<span class="bsph-face" style="background:' . esc_attr( $color[0] ) . ';color:' . esc_attr( $color[1] ) . '">'
			. esc_html( mb_strtoupper( mb_substr( '' === $name ? '?' : $name, 0, 1 ) ) )
			. ( '' !== (string) $member['photo'] ? '<img src="' . esc_url( (string) $member['photo'] ) . '" alt="" loading="lazy">' : '' )
			. '</span>';
	}

	private static function band(): string {
		if ( ! self::chat_here() ) {
			return '';
		}

		$team = self::team();
		$bot  = Evo_Support_Assistant::ready();
		$many = count( $team['online'] ) > 1;
		$who  = Evo_Support_Knowledge_Sources::names( $team['online'] );

		if ( ! empty( $team['online'] ) ) {
			if ( $bot ) {
				$line = $many
					/* translators: %s: the first names of the team members online, such as Ann and Tom */
					? sprintf( __( '%s are online now, and the assistant answers at any hour.', 'evo-support' ), $who )
					/* translators: %s: the first name of the team member online */
					: sprintf( __( '%s is online now, and the assistant answers at any hour.', 'evo-support' ), $who );
			} else {
				/* translators: %s: the first names of the team members online */
				$line = $many ? sprintf( __( '%s are online now.', 'evo-support' ), $who ) : sprintf( __( '%s is online now.', 'evo-support' ), $who );
			}
		} else {
			$line = $bot ? __( 'The assistant answers at any hour, and the team replies by email.', 'evo-support' ) : __( 'Write to us, and the team replies by email.', 'evo-support' );
		}

		return '<div class="bsph-band" data-wp-bind--hidden="!context.chatOn" hidden><div class="bsph-band-text"><p class="bsph-band-title">' . esc_html__( 'Cannot find it?', 'evo-support' ) . '</p><p>' . esc_html( $line ) . '</p></div>'
			. '<button type="button" class="bsph-btn is-accent" data-lsh-chat="help" data-wp-on--click="actions.chatHelp">' . esc_html__( 'Chat with us', 'evo-support' ) . '</button></div>';
	}

	private static function crumbs( array $categories ): string {
		$html = '<nav class="bsph-crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'evo-support' ) . '"><a href="' . esc_url( Evo_Support_Knowledge::help_url() ) . '">' . esc_html__( 'Help', 'evo-support' ) . '</a>';

		if ( empty( $categories ) && is_tax( Evo_Support_Knowledge::TAXONOMY ) ) {
			$term  = get_queried_object();
			$html .= '<span class="bsph-sep" aria-hidden="true">›</span><span aria-current="page">' . esc_html( $term instanceof WP_Term ? $term->name : '' ) . '</span>';
		}
		foreach ( $categories as $category ) {
			$html .= '<span class="bsph-sep" aria-hidden="true">›</span><a href="' . esc_url( $category['url'] ) . '">' . esc_html( $category['name'] ) . '</a>';
		}

		return $html . '</nav>';
	}

	private static function search_form( string $query, int $term, int $base = 0 ): string {
		$hint = trim( (string) Evo_Support_Settings::get( 'helpHint' ) );

		$html  = '<form class="bsph-search" role="search" method="get" action="' . esc_url( Evo_Support_Knowledge::help_url() ) . '" data-lsh-term="' . esc_attr( (string) $term ) . '">';
		$html .= '<div class="bsph-field"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';
		$html .= '<label class="bsph-hidden" for="bsph-q">' . esc_html__( 'Search help', 'evo-support' ) . '</label>';
		$html .= '<input id="bsph-q" name="q" type="search" autocomplete="off" spellcheck="false" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="bsph-results" data-wp-on--input="actions.type" data-wp-on--keydown="actions.key" data-wp-on--focus="actions.focus" data-wp-bind--aria-expanded="context.open" data-wp-bind--aria-activedescendant="context.activeId" data-wp-bind--value="context.query" placeholder="' . esc_attr( '' !== $hint ? $hint : __( 'Search help', 'evo-support' ) ) . '">';
		$html .= '</div><div class="bsph-results" id="bsph-results" role="listbox" aria-label="' . esc_attr__( 'Results', 'evo-support' ) . '" data-wp-bind--hidden="!context.open" hidden>';
		$html .= '<template data-wp-each--found="context.results" data-wp-each-key="context.found.id"><a class="bsph-result" role="option" data-wp-bind--id="context.found.domId" data-wp-bind--href="context.found.url" data-wp-bind--aria-selected="context.found.selected"><span class="bsph-result-title" data-wp-text="context.found.title"></span><span class="bsph-result-line" data-wp-text="context.found.line"></span></a></template>';
		$html .= '<p class="bsph-none" data-wp-bind--hidden="!context.none" data-wp-text="state.words.none" hidden></p>';
		$html .= '<button type="button" class="bsph-result is-ask" id="bsph-result-ask" role="option" aria-selected="false" data-wp-bind--hidden="!context.canAsk" data-wp-bind--aria-selected="context.askSelected" data-wp-on--click="actions.ask" hidden><span class="bsph-result-title" data-wp-text="context.askTitle"></span><span class="bsph-result-line" data-wp-text="state.words.askLine"></span></button>';
		$html .= '</div></form>';

		return $html;
	}

	private static function rows( array $articles, bool $two ): string {
		$html = '<ul class="bsph-rows' . ( $two ? ' is-two' : '' ) . '">';

		foreach ( $articles as $article ) {
			$html .= '<li><a class="bsph-row" href="' . esc_url( $article['url'] ) . '"><span class="bsph-row-text"><span class="bsph-row-title">' . esc_html( $article['title'] ) . '</span>';
			$html .= $two && '' !== $article['snippet'] ? '<span class="bsph-row-snippet">' . esc_html( $article['snippet'] ) . '</span>' : '';
			$html .= '</span><span class="bsph-chevron" aria-hidden="true">›</span></a></li>';
		}

		return $html . '</ul>';
	}

	private static function wrap( string $inner, string $view, array $page ): string {
		if ( function_exists( 'wp_interactivity_state' ) ) {
			wp_interactivity_state(
				self::STORE,
				array(
					'rest'  => esc_url_raw( rest_url( Evo_Support_Rest::NS . '/' ) ),
					'words' => array(
						'none'    => __( 'No article matches yet.', 'evo-support' ),
						/* translators: %s: what the visitor typed in the search */
						'ask'     => Evo_Support_Assistant::ready() ? __( 'Ask the assistant: “%s”', 'evo-support' ) : __( 'Ask in the chat: “%s”', 'evo-support' ),
						'askLine' => Evo_Support_Assistant::ready() ? __( 'It answers from these articles and your orders, and brings in the team', 'evo-support' ) : __( 'The team answers in the chat, or by email', 'evo-support' ),
						'error'   => __( 'That did not go through. Try again.', 'evo-support' ),
					),
				)
			);
		}

		$context = array(
			'view'         => $view,
			'article'      => (int) ( $page['article'] ?? 0 ),
			'title'        => (string) ( $page['title'] ?? '' ),
			'url'          => (string) ( $page['url'] ?? '' ),
			'term'         => (int) ( $page['term'] ?? 0 ),
			'base'         => (int) ( $page['base'] ?? 0 ),
			'chat'         => self::chat_here(),
			'chatOn'       => false,
			'ready'        => false,
			'sending'      => false,
			'error'        => false,
			'query'        => self::query(),
			'open'         => false,
			'active'       => -1,
			'activeId'     => null,
			'results'      => array(),
			'none'         => false,
			'canAsk'       => false,
			'askTitle'     => '',
			'askSelected'  => false,
			'stepAsk'      => true,
			'stepMissing'  => false,
			'stepYes'      => false,
			'stepSent'     => false,
		);
		$key     = 'evo-help-' . $view . '-' . $context['article'] . '-' . $context['term'] . '-' . $context['base'] . '-' . md5( self::query() );

		$attributes = ' data-wp-interactive="' . esc_attr( self::STORE ) . '" data-wp-init="callbacks.init" data-wp-on-document--click="actions.outside" data-wp-key="' . esc_attr( $key ) . '"';
		$attributes .= function_exists( 'wp_interactivity_data_wp_context' ) ? ' ' . wp_interactivity_data_wp_context( $context, self::STORE ) : '';

		return '<div class="lsh bsph-' . esc_attr( $view ) . '" data-lsh="' . esc_attr( $view ) . '"' . $attributes . '><div class="bsph-inner">' . $inner . '</div></div>';
	}

	public static function enqueue(): void {
		if ( ! self::is_help() ) {
			return;
		}

		$style = Evo_Support_Admin::asset( 'help.css' );
		if ( is_file( EVO_SUPPORT_DIR . $style ) ) {
			wp_enqueue_style( self::HANDLE, EVO_SUPPORT_URL . $style, array(), Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $style ) );
			wp_add_inline_style( self::HANDLE, '.lsh{--bsph-accent:' . sanitize_hex_color( self::color() ) . '}' );
		}

		$script = Evo_Support_Admin::asset( 'help.js' );
		if ( is_file( EVO_SUPPORT_DIR . $script ) && function_exists( 'wp_enqueue_script_module' ) && function_exists( 'wp_interactivity' ) ) {
			wp_enqueue_script_module(
				self::STORE,
				EVO_SUPPORT_URL . $script,
				array( '@wordpress/interactivity' ),
				Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $script )
			);
			if ( method_exists( wp_interactivity(), 'add_client_navigation_support_to_script_module' ) ) {
				wp_interactivity()->add_client_navigation_support_to_script_module( self::STORE );
			}
		}
	}

	public static function title( $parts ): array {
		$parts = (array) $parts;

		if ( Evo_Support_Knowledge::help_on() && is_post_type_archive( Evo_Support_Knowledge::POST_TYPE ) ) {
			$query = self::query();
			$base           = self::shown_base();
			$parts['title'] = '' !== $query
				/* translators: %s: what the visitor searched for */
				? sprintf( __( 'Results for “%s”', 'evo-support' ), $query )
				: ( null !== $base ? (string) $base['name'] : __( 'Help', 'evo-support' ) );
		}

		return $parts;
	}

	private static function seo_base(): ?array {
		return Evo_Support_Knowledge::help_on() && is_post_type_archive( Evo_Support_Knowledge::POST_TYPE ) && '' === self::query() ? self::shown_base() : null;
	}

	public static function seo_address( $address ) {
		$base = self::seo_base();

		return null !== $base ? Evo_Support_Knowledge_Bases::url( $base ) : $address;
	}

	public static function seopress_canonical( $tag ) {
		$base = self::seo_base();

		return null !== $base ? '<link rel="canonical" href="' . esc_url( Evo_Support_Knowledge_Bases::url( $base ) ) . '" />' . "\n" : $tag;
	}

	public static function seo_title( $title ) {
		$base = self::seo_base();
		if ( null === $base ) {
			return $title;
		}

		$separator = '-';
		if ( class_exists( 'WPSEO_Utils' ) && method_exists( 'WPSEO_Utils', 'get_title_separator' ) ) {
			$separator = (string) WPSEO_Utils::get_title_separator();
		} elseif ( class_exists( '\RankMath\Helper' ) && method_exists( '\RankMath\Helper', 'get_settings' ) ) {
			$separator = (string) \RankMath\Helper::get_settings( 'titles.title_separator' );
		}
		$separator = '' !== trim( $separator ) ? html_entity_decode( $separator, ENT_QUOTES, 'UTF-8' ) : '-';

		return html_entity_decode( (string) $base['name'], ENT_QUOTES, 'UTF-8' ) . ' ' . $separator . ' ' . html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
	}

	public static function seo_description( $description ) {
		$base = self::seo_base();

		return null !== $base && '' !== trim( (string) $base['covers'] ) ? wp_html_excerpt( (string) $base['covers'], 160, '…' ) : $description;
	}

	public static function head(): void {
		if ( ! self::is_help() || defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || class_exists( 'The_SEO_Framework\Load' ) ) {
			return;
		}

		$crumbs = array(
			array(
				'name' => __( 'Help', 'evo-support' ),
				'url'  => Evo_Support_Knowledge::help_url(),
			),
		);

		if ( is_singular( Evo_Support_Knowledge::POST_TYPE ) ) {
			$post        = get_queried_object();
			$locked      = $post instanceof WP_Post && post_password_required( $post );
			$description = $post instanceof WP_Post && ! $locked ? self::snippet( $post ) : '';
			$category    = $post instanceof WP_Post ? self::category_of( $post ) : null;
			if ( $category ) {
				$crumbs[] = array(
					'name' => $category->name,
					'url'  => (string) get_term_link( $category ),
				);
			}
			if ( $post instanceof WP_Post ) {
				$crumbs[] = array(
					'name' => get_the_title( $post ),
					'url'  => (string) get_permalink( $post ),
				);
				$image = $locked ? false : get_the_post_thumbnail_url( $post, 'large' );
				if ( $image ) {
					echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
				}
			}
		} elseif ( is_tax( Evo_Support_Knowledge::TAXONOMY ) ) {
			$term        = get_queried_object();
			$description = $term instanceof WP_Term ? wp_strip_all_tags( (string) $term->description ) : '';
			if ( $term instanceof WP_Term ) {
				$crumbs[] = array(
					'name' => $term->name,
					'url'  => (string) get_term_link( $term ),
				);
				echo '<link rel="canonical" href="' . esc_url( (string) get_term_link( $term ) ) . '">' . "\n";
			}
		} else {
			$lead        = trim( (string) Evo_Support_Settings::get( 'helpLead' ) );
			/* translators: %s: the site's name */
			$description = '' !== $lead ? $lead : sprintf( __( 'Guides and answers from the %s team.', 'evo-support' ), html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) );
			$address     = Evo_Support_Knowledge::help_url();
			$base = self::shown_base();
			if ( null !== $base ) {
				$address     = Evo_Support_Knowledge_Bases::url( $base );
				$description = '' !== trim( (string) $base['covers'] ) ? (string) $base['covers'] : $description;
				$crumbs[]    = array(
					'name' => $base['name'],
					'url'  => $address,
				);
			}
			if ( '' === self::query() ) {
				echo '<link rel="canonical" href="' . esc_url( $address ) . '">' . "\n";
			}
		}

		if ( '' !== $description ) {
			echo '<meta name="description" content="' . esc_attr( wp_html_excerpt( $description, 160, '…' ) ) . '">' . "\n";
		}

		if ( count( $crumbs ) > 1 ) {
			$items = array();
			foreach ( $crumbs as $index => $crumb ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => $index + 1,
					'name'     => html_entity_decode( (string) $crumb['name'], ENT_QUOTES, 'UTF-8' ),
					'item'     => (string) $crumb['url'],
				);
			}
			wp_print_inline_script_tag(
				(string) wp_json_encode(
					array(
						'@context'        => 'https://schema.org',
						'@type'           => 'BreadcrumbList',
						'itemListElement' => $items,
					),
					JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
				),
				array( 'type' => 'application/ld+json' )
			);
		}
	}

	public static function robots( $robots ): array {
		$robots = (array) $robots;

		if ( self::is_help() && '' !== self::query() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}

		return $robots;
	}

	public static function body_class( $classes ): array {
		$classes = (array) $classes;

		if ( self::is_help() ) {
			$classes[] = 'evo-support-help';
		}

		return $classes;
	}
}
