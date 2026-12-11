<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Knowledge_Sources {

	const OPTION = 'evo_support_kb_sources';

	const TAGS = array(
		'articles'  => 'AR',
		'pages'     => 'PG',
		'category'  => 'PO',
		'type'      => 'PT',
		'products'  => 'WC',
		'questions' => 'QA',
		'file'      => 'FL',
		'website'   => 'WB',
		'search'    => 'SR',
	);

	const KINDS = array( 'articles', 'pages', 'category', 'type', 'products', 'integration', 'file', 'questions', 'website', 'search' );

	const ARTICLES = 'articles';

	const QUESTIONS = 'questions-';

	const SEARCH = 'Evo_Support_Knowledge_Search';

	const READ_AT_ONCE = 2097152;

	const PRODUCTS = 'woocommerce/products';

	public static function init(): void {
		add_action( 'delete_term', array( __CLASS__, 'term_deleted' ), 10, 3 );
	}

	public static function stored(): array {
		$option = get_option( self::OPTION, array() );

		return is_array( $option ) && isset( $option['list'] ) && is_array( $option['list'] ) ? array_values( $option['list'] ) : array();
	}

	private static function save( array $list ): void {
		$option = get_option( self::OPTION, array() );
		$next   = is_array( $option ) ? (int) ( $option['next'] ?? 1 ) : 1;

		update_option(
			self::OPTION,
			array(
				'next'  => $next,
				'list'  => array_values( $list ),
				'bases' => is_array( $option ) ? (array) ( $option['bases'] ?? array() ) : array(),
			),
			false
		);
	}

	public static function bases( string $id ): array {
		if ( 0 === strpos( $id, self::QUESTIONS ) ) {
			$base = (int) substr( $id, strlen( self::QUESTIONS ) );
			return null !== Evo_Support_Knowledge_Bases::get( $base ) ? array( $base ) : array();
		}

		$option = get_option( self::OPTION, array() );
		$kept   = is_array( $option ) ? ( $option['bases'][ $id ] ?? null ) : null;

		return is_array( $kept ) ? array_values( array_unique( array_map( 'intval', $kept ) ) ) : array();
	}

	private static function has_bases( string $id ): bool {
		$option = get_option( self::OPTION, array() );

		return is_array( $option ) && isset( $option['bases'] ) && is_array( $option['bases'] ) && array_key_exists( $id, $option['bases'] );
	}

	public static function article_bases(): array {
		return array_values( array_intersect( self::bases( self::ARTICLES ), Evo_Support_Knowledge_Bases::ids() ) );
	}

	public static function include_base( string $id, int $base ): array {
		return self::set_bases( $id, array_merge( self::bases( $id ), array( $base ) ) );
	}

	public static function set_bases( string $id, array $bases ): array {
		if ( 0 === strpos( $id, self::QUESTIONS ) ) {
			return self::bases( $id );
		}

		$option = get_option( self::OPTION, array() );
		$option = is_array( $option ) ? $option : array();
		$kept   = array_values( array_intersect( Evo_Support_Knowledge_Bases::ids(), array_map( 'absint', array_filter( $bases, 'is_numeric' ) ) ) );
		$help   = self::ARTICLES === $id ? Evo_Support_Knowledge::help_on() : null;
		$was    = self::ARTICLES === $id ? self::article_bases() : null;

		$option['bases']        = (array) ( $option['bases'] ?? array() );
		$option['bases'][ $id ] = $kept;
		update_option( self::OPTION, $option, false );

		if ( self::ARTICLES === $id ) {
			Evo_Support_Knowledge_Index::rebase( 'article' );
			if ( $help !== Evo_Support_Knowledge::help_on() || empty( $was ) !== empty( $kept ) ) {
				update_option( Evo_Support_Knowledge::FLUSH, 1, true );
			}
			return $kept;
		}

		$source = self::find( $id );
		switch ( (string) ( $source['kind'] ?? '' ) ) {
			case 'pages':
			case 'category':
			case 'type':
				foreach ( self::ids( (array) $source ) as $post ) {
					$type = get_post_type( $post );
					if ( $type ) {
						Evo_Support_Knowledge_Index::rebase( Evo_Support_Knowledge_Index::source_of_type( (string) $type ), (int) $post );
					}
				}
				break;
			case 'questions':
				Evo_Support_Knowledge_Index::rebase( 'question' );
				break;
			case 'file':
				Evo_Support_Knowledge_Index::rebase( 'file', (int) $source['number'] );
				break;
			case 'website':
				Evo_Support_Knowledge_Index::rebase( Evo_Support_Knowledge_Websites::KIND, (int) $source['number'] );
				break;
			case 'products':
			case 'integration':
				Evo_Support_Knowledge_Index::rebase( (string) $source['source'] );
				break;
		}

		return $kept;
	}

	public static function bases_of_passages( string $source, int $source_id ): array {
		if ( 'question' === $source ) {
			return Evo_Support_Knowledge_Bases::of_article( $source_id );
		}

		if ( in_array( $source, Evo_Support_Knowledge_Index::POSTS, true ) ) {
			$bases = array();
			foreach ( self::stored() as $kept ) {
				if ( in_array( $kept['kind'] ?? '', array( 'pages', 'category', 'type' ), true ) && in_array( $source_id, self::ids( $kept ), true ) ) {
					$bases = array_merge( $bases, self::bases( (string) $kept['id'] ) );
				}
			}

			return array_values( array_unique( $bases ) );
		}

		if ( Evo_Support_Knowledge_Websites::KIND === $source ) {
			return self::bases( Evo_Support_Knowledge_Websites::KIND . '-' . $source_id );
		}

		if ( 'file' === $source ) {
			foreach ( self::stored() as $kept ) {
				if ( 'file' === ( $kept['kind'] ?? '' ) && (int) $kept['number'] === $source_id ) {
					return self::bases( (string) $kept['id'] );
				}
			}

			return array();
		}

		return self::bases( self::PRODUCTS === $source ? 'products' : $source );
	}

	public static function base_removed( int $base ): void {
		$option = get_option( self::OPTION, array() );
		if ( ! is_array( $option ) || empty( $option['bases'] ) ) {
			return;
		}

		foreach ( $option['bases'] as $id => $kept ) {
			$option['bases'][ $id ] = array_values( array_diff( array_map( 'intval', (array) $kept ), array( $base ) ) );
		}
		unset( $option['bases'][ self::QUESTIONS . $base ] );
		update_option( self::OPTION, $option, false );
	}

	public static function in_none(): array {
		return array_values(
			array_filter(
				self::all(),
				static function ( $source ) {
					return 'questions' !== $source['kind'] && empty( self::bases( (string) $source['id'] ) );
				}
			)
		);
	}

	private static function next_number(): int {
		$option = get_option( self::OPTION, array() );
		$option = is_array( $option ) ? $option : array();
		$next   = max( 1, (int) ( $option['next'] ?? 1 ) );

		update_option(
			self::OPTION,
			array(
				'next'  => $next + 1,
				'list'  => isset( $option['list'] ) && is_array( $option['list'] ) ? $option['list'] : array(),
				'bases' => (array) ( $option['bases'] ?? array() ),
			),
			false
		);

		return $next;
	}

	private static function put( array $source, string $replace ): void {
		$list   = self::stored();
		$placed = false;

		foreach ( $list as $index => $kept ) {
			if ( '' !== $replace && ( $kept['id'] ?? '' ) === $replace ) {
				if ( 'file' === ( $kept['kind'] ?? '' ) ) {
					Evo_Support_Knowledge_Index::remove( 'file', (int) $kept['number'] );
					Evo_Support_Knowledge_Files::delete( (string) $kept['path'] );
				}
				if ( Evo_Support_Knowledge_Websites::KIND === ( $kept['kind'] ?? '' ) && $kept['id'] !== $source['id'] ) {
					Evo_Support_Knowledge_Websites::forget( (int) $kept['number'] );
				}
				$list[ $index ] = $source;
				$placed         = true;
			} elseif ( ( $kept['id'] ?? '' ) === $source['id'] ) {
				unset( $list[ $index ] );
			}
		}

		if ( ! $placed ) {
			$list[] = $source;
		}

		self::save( $list );

		if ( '' !== $replace && $replace !== $source['id'] && ! $placed ) {
			self::remove( $replace );
		}
	}

	public static function integrations(): array {
		$out = array();

		foreach ( Evo_Support_Knowledge_Index::integration_sources() as $source ) {
			if ( ! empty( $source['on'] ) ) {
				$out[ self::PRODUCTS === $source['id'] ? 'products' : (string) $source['id'] ] = $source;
			}
		}

		return $out;
	}

	private static function integration_source( string $id ): ?array {
		$wanted = 'products' === $id ? self::PRODUCTS : $id;

		foreach ( Evo_Support_Knowledge_Index::integration_sources() as $source ) {
			if ( $source['id'] === $wanted ) {
				return $source;
			}
		}

		return null;
	}

	private static function switch_integration( string $integration, bool $on ): void {
		$found   = class_exists( 'Evo_Support_Integrations' ) ? Evo_Support_Integrations::get( $integration ) : null;
		$changes = array();

		foreach ( (array) ( $found['rows'] ?? array() ) as $row ) {
			if ( in_array( 'knowledge', (array) ( $row['controls'] ?? array() ), true ) ) {
				$changes[ (string) $row['key'] ] = $on;
			}
		}

		if ( ! empty( $changes ) ) {
			Evo_Support_Settings::save( $changes );
		}
	}

	public static function all(): array {
		$stored = self::stored();
		$list   = array();

		if ( ! empty( self::article_bases() ) ) {
			$list[] = array(
				'id'   => self::ARTICLES,
				'kind' => 'articles',
			);
		}

		foreach ( $stored as $source ) {
			if ( ! in_array( $source['kind'] ?? '', array( 'file', Evo_Support_Knowledge_Websites::KIND, 'search' ), true ) ) {
				$list[] = $source;
			}
		}

		foreach ( self::integrations() as $id => $source ) {
			$list[] = array(
				'id'     => $id,
				'kind'   => 'products' === $id ? 'products' : 'integration',
				'source' => (string) $source['id'],
				'label'  => (string) $source['label'],
				'detail' => (string) $source['detail'],
			);
		}

		foreach ( Evo_Support_Knowledge_Bases::ids() as $base ) {
			$id = self::QUESTIONS . $base;
			if ( self::has_bases( $id ) || self::question_count( $base ) > 0 ) {
				$list[] = array(
					'id'   => $id,
					'kind' => 'questions',
					'base' => $base,
				);
			}
		}

		foreach ( $stored as $source ) {
			if ( 'file' === ( $source['kind'] ?? '' ) ) {
				$list[] = $source;
			}
		}

		foreach ( array( Evo_Support_Knowledge_Websites::KIND, 'search' ) as $kind ) {
			foreach ( $stored as $source ) {
				if ( ( $source['kind'] ?? '' ) === $kind ) {
					$list[] = $source;
				}
			}
		}

		return $list;
	}

	public static function of_base( int $base ): array {
		return array_values(
			array_filter(
				self::all(),
				static function ( $source ) use ( $base ) {
					return in_array( $base, self::bases( (string) $source['id'] ), true );
				}
			)
		);
	}

	public static function add_to_base( int $base, string $kind, array $args ) {
		if ( null === Evo_Support_Knowledge_Bases::get( $base ) ) {
			return new WP_Error( 'evo_support_base_missing', __( 'That knowledge base is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$id = (string) ( $args['id'] ?? '' );

		if ( '' === $kind && '' !== $id ) {
			$source = self::find( $id );
			if ( null === $source || 'questions' === $source['kind'] ) {
				return new WP_Error( 'evo_support_no_source', __( 'This source does not exist.', 'evo-support' ), array( 'status' => 404 ) );
			}
			self::include_base( $id, $base );
			return self::present( $source );
		}

		switch ( $kind ) {
			case 'articles':
				self::include_base( self::ARTICLES, $base );
				return self::present( (array) self::find( self::ARTICLES ) );
			case 'questions':
				$option                = get_option( self::OPTION, array() );
				$option                = is_array( $option ) ? $option : array();
				$option['bases']       = (array) ( $option['bases'] ?? array() );
				$option['bases'][ self::QUESTIONS . $base ] = array( $base );
				update_option( self::OPTION, $option, false );
				return self::present( (array) self::find( self::QUESTIONS . $base ) );
		}

		$args['bases'] = array_merge( '' !== $id ? self::bases( $id ) : array(), array( $base ) );
		$added         = self::add( $kind, $args );
		if ( is_wp_error( $added ) ) {
			return $added;
		}

		self::set_bases( (string) $added['id'], array_merge( self::bases( (string) $added['id'] ), array( $base ) ) );

		return self::present( (array) self::find( (string) $added['id'] ) );
	}

	public static function remove_from_base( int $base, string $id ) {
		$source = self::find( $id );
		if ( null === $source || ! in_array( $base, self::bases( $id ), true ) ) {
			return new WP_Error( 'evo_support_no_source', __( 'This source does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$left = array_values( array_diff( self::bases( $id ), array( $base ) ) );
		if ( ! empty( $left ) ) {
			self::set_bases( $id, $left );
			return true;
		}

		return self::remove( $id );
	}

	public static function find( string $id ): ?array {
		foreach ( self::all() as $source ) {
			if ( $source['id'] === $id ) {
				return $source;
			}
		}

		return null;
	}

	public static function add( string $kind, array $args ) {
		$replace = (string) ( $args['id'] ?? '' );
		if ( '' !== $replace && ! self::find( $replace ) ) {
			return new WP_Error( 'evo_support_no_source', __( 'This source does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		switch ( $kind ) {
			case 'category':
				$term = get_term( (int) ( $args['category'] ?? 0 ), 'category' );
				if ( ! $term instanceof WP_Term ) {
					return new WP_Error( 'evo_support_no_category', __( 'Choose a category of posts.', 'evo-support' ), array( 'status' => 400 ) );
				}
				$id = 'category-' . $term->term_id;
				if ( ! self::find( $id ) || $id === $replace ) {
					self::put(
						array(
							'id'   => $id,
							'kind' => 'category',
							'term' => (int) $term->term_id,
						),
						$replace
					);
				} elseif ( '' !== $replace ) {
					self::remove( $replace );
				}
				Evo_Support_Knowledge_Index::schedule();
				return self::present( (array) self::find( $id ) );

			case 'type':
				$types = self::post_types();
				$type  = sanitize_key( (string) ( $args['type'] ?? '' ) );
				if ( ! isset( $types[ $type ] ) ) {
					return new WP_Error( 'evo_support_no_type', __( 'Choose a kind of content.', 'evo-support' ), array( 'status' => 400 ) );
				}
				$taxonomy = (string) $types[ $type ]['taxonomy'];
				$term     = (int) ( $args['term'] ?? 0 );
				if ( $term > 0 && ( '' === $taxonomy || ! get_term( $term, $taxonomy ) instanceof WP_Term ) ) {
					return new WP_Error( 'evo_support_no_category', __( 'Choose one of its categories, or all of them.', 'evo-support' ), array( 'status' => 400 ) );
				}
				$id = 'type-' . $type . ( $term > 0 ? '-' . $term : '' );
				if ( ! self::find( $id ) || $id === $replace ) {
					self::put(
						array(
							'id'       => $id,
							'kind'     => 'type',
							'type'     => $type,
							'taxonomy' => $term > 0 ? $taxonomy : '',
							'term'     => $term,
						),
						$replace
					);
				} elseif ( '' !== $replace ) {
					self::remove( $replace );
				}
				Evo_Support_Knowledge_Index::schedule();
				return self::present( (array) self::find( $id ) );

			case 'pages':
				$pages = array_values(
					array_unique(
						array_filter(
							array_map( 'absint', (array) ( $args['pages'] ?? array() ) ),
							static function ( $page ) {
								return 'page' === get_post_type( $page );
							}
						)
					)
				);
				if ( empty( $pages ) ) {
					return new WP_Error( 'evo_support_no_pages', __( 'Choose the pages the assistant reads.', 'evo-support' ), array( 'status' => 400 ) );
				}
				$old = '' !== $replace ? self::find( $replace ) : null;
				$id  = $old && 'pages' === $old['kind'] ? $replace : 'pages-' . self::next_number();
				self::put(
					array(
						'id'    => $id,
						'kind'  => 'pages',
						'pages' => $pages,
					),
					$replace
				);
				Evo_Support_Knowledge_Index::schedule();
				return self::present( (array) self::find( $id ) );

			case 'products':
			case 'integration':
				$id     = 'products' === $kind ? 'products' : (string) ( $args['source'] ?? '' );
				$source = self::integration_source( $id );
				if ( ! $source ) {
					return 'products' === $kind
						? new WP_Error( 'evo_support_no_woocommerce', __( 'The products come from WooCommerce, which is not active on this site.', 'evo-support' ), array( 'status' => 400 ) )
						: new WP_Error( 'evo_support_no_source', __( 'This source does not exist.', 'evo-support' ), array( 'status' => 404 ) );
				}
				self::switch_integration( (string) $source['integration'], true );
				if ( '' !== $replace && $replace !== $id ) {
					self::remove( $replace );
				}
				return self::present( (array) self::find( $id ) );

			case 'website':
				$settings = Evo_Support_Knowledge_Websites::settings( $args );
				if ( is_wp_error( $settings ) ) {
					return $settings;
				}
				$old    = '' !== $replace ? self::find( $replace ) : null;
				$same   = $old && Evo_Support_Knowledge_Websites::KIND === $old['kind'];
				$number = $same ? (int) $old['number'] : self::next_number();
				$source = Evo_Support_Knowledge_Websites::source( $settings, $number, $same ? $old : null );
				self::put( $source, $replace );
				if ( ! empty( $args['bases'] ) && is_array( $args['bases'] ) ) {
					self::set_bases( $source['id'], $args['bases'] );
				}
				return self::present( (array) self::find( $source['id'] ) );

			case 'file':
				$stored = Evo_Support_Knowledge_Files::store( (array) ( $args['file'] ?? array() ) );
				if ( is_wp_error( $stored ) ) {
					return $stored;
				}
				$number = self::next_number();
				$source = array(
					'id'     => 'file-' . $number,
					'kind'   => 'file',
					'number' => $number,
					'name'   => $stored['name'],
					'path'   => $stored['path'],
					'mime'   => $stored['mime'],
					'size'   => $stored['size'],
					'pages'  => 0,
					'state'  => 'reading',
					'error'  => '',
				);
				self::put( $source, $replace );

				if ( $stored['size'] <= self::READ_AT_ONCE ) {
					self::read_file( $source['id'] );
				} else {
					Evo_Support_Knowledge_Index::schedule();
				}
				return self::present( (array) self::find( $source['id'] ) );

			case 'search':
				if ( ! class_exists( self::SEARCH ) || ! is_callable( array( self::SEARCH, 'settings' ) ) || ! is_callable( array( self::SEARCH, 'source' ) ) ) {
					return new WP_Error( 'evo_support_no_kind', __( 'Search at a website is not here yet.', 'evo-support' ), array( 'status' => 400 ) );
				}
				$settings = call_user_func( array( self::SEARCH, 'settings' ), $args );
				if ( is_wp_error( $settings ) ) {
					return $settings;
				}
				$old    = '' !== $replace ? self::find( $replace ) : null;
				$same   = $old && 'search' === $old['kind'];
				$number = $same ? (int) $old['number'] : self::next_number();
				$source = (array) call_user_func( array( self::SEARCH, 'source' ), (array) $settings, $number, $same ? $old : null );
				$source = array_merge(
					$source,
					array(
						'id'     => 'search-' . $number,
						'kind'   => 'search',
						'number' => $number,
					)
				);
				self::put( $source, $replace );
				if ( ! empty( $args['bases'] ) && is_array( $args['bases'] ) ) {
					self::set_bases( $source['id'], $args['bases'] );
				}
				return self::present( (array) self::find( $source['id'] ) );
		}

		return new WP_Error( 'evo_support_no_kind', __( 'This kind of source does not exist.', 'evo-support' ), array( 'status' => 400 ) );
	}

	public static function remove( string $id ) {
		$source = self::find( $id );
		if ( ! $source ) {
			return new WP_Error( 'evo_support_no_source', __( 'This source does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		switch ( $source['kind'] ) {
			case 'articles':
				self::set_bases( self::ARTICLES, array() );
				break;
			case 'products':
			case 'integration':
				$found = self::integration_source( $id );
				if ( $found ) {
					self::switch_integration( (string) $found['integration'], false );
				}
				break;
			case 'questions':
				foreach ( self::question_ids( (int) ( $source['base'] ?? 0 ) ) as $question ) {
					wp_delete_post( $question, true );
				}
				break;
			default:
				self::save(
					array_filter(
						self::stored(),
						static function ( $kept ) use ( $id ) {
							return ( $kept['id'] ?? '' ) !== $id;
						}
					)
				);
				if ( 'file' === $source['kind'] ) {
					Evo_Support_Knowledge_Index::remove( 'file', (int) $source['number'] );
					Evo_Support_Knowledge_Files::delete( (string) $source['path'] );
				}
				if ( Evo_Support_Knowledge_Websites::KIND === $source['kind'] ) {
					Evo_Support_Knowledge_Websites::forget( (int) $source['number'] );
				}
				if ( 'search' === $source['kind'] && class_exists( self::SEARCH ) && is_callable( array( self::SEARCH, 'forget' ) ) ) {
					call_user_func( array( self::SEARCH, 'forget' ), (int) $source['number'] );
				}
		}

		if ( self::ARTICLES !== $id ) {
			$option = get_option( self::OPTION, array() );
			if ( is_array( $option ) && isset( $option['bases'][ $id ] ) ) {
				unset( $option['bases'][ $id ] );
				update_option( self::OPTION, $option, false );
			}
		}

		Evo_Support_Knowledge_Index::prune();

		return true;
	}

	public static function term_deleted( $term, $tt_id, $taxonomy ): void {
		if ( 'category' === $taxonomy && self::find( 'category-' . (int) $term ) ) {
			self::remove( 'category-' . (int) $term );
		}

		foreach ( self::stored() as $kept ) {
			if ( 'type' === ( $kept['kind'] ?? '' ) && (int) ( $kept['term'] ?? 0 ) === (int) $term && (string) ( $kept['taxonomy'] ?? '' ) === (string) $taxonomy ) {
				self::remove( (string) $kept['id'] );
			}
		}
	}

	public static function post_types(): array {
		$out  = array();
		$skip = array( 'post', 'page', 'attachment', Evo_Support_Knowledge::POST_TYPE, Evo_Support_Knowledge::QUESTIONS );

		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $name => $object ) {
			if ( in_array( $name, $skip, true ) ) {
				continue;
			}

			$taxonomy = '';
			foreach ( get_object_taxonomies( $name, 'objects' ) as $tax ) {
				if ( $tax->hierarchical && $tax->public ) {
					$taxonomy = (string) $tax->name;
					break;
				}
			}

			$out[ (string) $name ] = array(
				'label'    => html_entity_decode( (string) $object->labels->name, ENT_QUOTES, 'UTF-8' ),
				'taxonomy' => $taxonomy,
			);
		}

		return $out;
	}

	public static function chosen_type( string $type ): bool {
		foreach ( self::stored() as $kept ) {
			if ( 'type' === ( $kept['kind'] ?? '' ) && (string) ( $kept['type'] ?? '' ) === $type ) {
				return true;
			}
		}

		return false;
	}

	public static function covers( WP_Post $post ): bool {
		if ( 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return false;
		}

		foreach ( self::stored() as $source ) {
			if ( 'page' === $post->post_type && 'pages' === $source['kind'] && in_array( (int) $post->ID, array_map( 'intval', (array) $source['pages'] ), true ) ) {
				return true;
			}
			if ( 'post' === $post->post_type && 'category' === $source['kind'] && has_term( self::with_children( (int) $source['term'] ), 'category', $post ) ) {
				return true;
			}
			if ( 'type' === $source['kind'] && (string) $source['type'] === $post->post_type && ( empty( $source['term'] ) || has_term( self::with_children( (int) $source['term'], (string) $source['taxonomy'] ), (string) $source['taxonomy'], $post ) ) ) {
				return true;
			}
		}

		return false;
	}

	private static function with_children( int $term, string $taxonomy = 'category' ): array {
		$children = get_term_children( $term, $taxonomy );

		return array_merge( array( $term ), is_array( $children ) ? array_map( 'intval', $children ) : array() );
	}

	public static function ids( array $source ): array {
		$args = array(
			'post_status'    => 'publish',
			'has_password'   => false,
			'fields'         => 'ids',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		);

		switch ( $source['kind'] ) {
			case 'category':
				$args['post_type']    = 'post';
				$args['category__in'] = self::with_children( (int) $source['term'] );
				break;
			case 'type':
				$args['post_type'] = (string) $source['type'];
				if ( ! empty( $source['term'] ) ) {
					$args['tax_query'] = array(
						array(
							'taxonomy' => (string) $source['taxonomy'],
							'terms'    => self::with_children( (int) $source['term'], (string) $source['taxonomy'] ),
						),
					);
				}
				break;
			case 'pages':
				$pages = array_map( 'intval', (array) $source['pages'] );
				if ( empty( $pages ) ) {
					return array();
				}
				$args['post_type'] = 'page';
				$args['post__in']  = $pages;
				break;
			default:
				return array();
		}

		return array_map( 'intval', get_posts( $args ) );
	}

	public static function covered_ids(): array {
		$ids = array();

		foreach ( self::all() as $source ) {
			foreach ( self::ids( $source ) as $id ) {
				$ids[ $id ] = true;
			}
		}

		return array_keys( $ids );
	}

	public static function question_ids( int $base = 0 ): array {
		Evo_Support_Knowledge_Bases::register();

		$args = array(
			'post_type'      => Evo_Support_Knowledge::QUESTIONS,
			'post_status'    => 'any',
			'fields'         => 'ids',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		);
		if ( $base > 0 ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => Evo_Support_Knowledge_Bases::TAXONOMY,
					'terms'    => $base,
				),
			);
		}

		return array_map( 'intval', get_posts( $args ) );
	}

	public static function question_count( int $base = 0 ): int {
		return count( self::question_ids( $base ) );
	}

	public static function questions_base(): int {
		$ids = Evo_Support_Knowledge_Bases::ids();
		foreach ( $ids as $base ) {
			if ( null !== self::find( self::QUESTIONS . $base ) ) {
				return $base;
			}
		}

		$first = Evo_Support_Knowledge_Bases::first();

		return $first > 0 ? $first : (int) ( $ids[0] ?? 0 );
	}

	public static function add_question( string $question, string $answer, int $base = 0 ) {
		$fields = self::question_fields( $question, $answer );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}

		$base = $base > 0 ? $base : self::questions_base();
		if ( null === Evo_Support_Knowledge_Bases::get( $base ) ) {
			return new WP_Error( 'evo_support_base_missing', __( 'Make a knowledge base first.', 'evo-support' ), array( 'status' => 404 ) );
		}

		return self::insert_question( $fields[0], $fields[1], $base );
	}

	private static function insert_question( string $question, string $answer, int $base, int $author = 0 ) {
		$id = wp_insert_post(
			array(
				'post_type'    => Evo_Support_Knowledge::QUESTIONS,
				'post_status'  => 'publish',
				'post_title'   => $question,
				'post_content' => $answer,
				'post_author'  => $author > 0 ? $author : get_current_user_id(),
			),
			true
		);

		if ( ! is_wp_error( $id ) ) {
			wp_set_object_terms( (int) $id, array( $base ), Evo_Support_Knowledge_Bases::TAXONOMY );
		}

		return $id;
	}

	public static function questions( int $base = 0 ): array {
		$ids = self::question_ids( $base );
		sort( $ids );

		$out = array();
		foreach ( $ids as $id ) {
			$post  = get_post( $id );
			$out[] = array(
				'id'       => $id,
				'question' => $post ? (string) $post->post_title : '',
				'answer'   => $post ? (string) $post->post_content : '',
			);
		}

		return $out;
	}

	public static function upgrade( int $first ): void {
		$option = get_option( self::OPTION, array() );
		$option = is_array( $option ) ? $option : array();
		$kept   = isset( $option['bases'] ) && is_array( $option['bases'] ) ? $option['bases'] : array();

		if ( ! array_key_exists( self::ARTICLES, $kept ) ) {
			$with = array();
			foreach ( Evo_Support_Knowledge_Bases::ids() as $base ) {
				$found = Evo_Support_Knowledge_Bases::get( $base );
				if ( $found && $found['articles'] > 0 ) {
					$with[] = $base;
				}
			}
			$kept[ self::ARTICLES ] = $with;
		}

		$ids = array_map(
			static function ( $source ) {
				return (string) $source['id'];
			},
			self::stored()
		);
		$ids = array_merge( $ids, array_keys( self::integrations() ) );
		foreach ( $ids as $id ) {
			if ( ! array_key_exists( $id, $kept ) ) {
				$kept[ $id ] = array( $first );
			}
		}

		$list = array_key_exists( 'questions', $kept ) ? array_values( array_filter( array_map( 'intval', (array) $kept['questions'] ) ) ) : array( $first );
		$list = array_values( array_intersect( $list, Evo_Support_Knowledge_Bases::ids() ) );
		unset( $kept['questions'] );

		$option['bases'] = $kept;
		update_option( self::OPTION, $option, false );

		if ( empty( $list ) ) {
			return;
		}

		foreach ( self::question_ids() as $question ) {
			if ( ! empty( Evo_Support_Knowledge_Bases::of_article( $question ) ) ) {
				continue;
			}
			$post = get_post( $question );
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			wp_set_object_terms( $question, array( (int) $list[0] ), Evo_Support_Knowledge_Bases::TAXONOMY );
			foreach ( array_slice( $list, 1 ) as $base ) {
				self::insert_question( (string) $post->post_title, (string) $post->post_content, (int) $base, (int) $post->post_author );
			}
		}
	}

	public static function change_question( int $id, string $question, string $answer ) {
		if ( Evo_Support_Knowledge::QUESTIONS !== get_post_type( $id ) ) {
			return self::no_question();
		}

		$fields = self::question_fields( $question, $answer );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}

		return wp_update_post(
			array(
				'ID'           => $id,
				'post_title'   => $fields[0],
				'post_content' => $fields[1],
			),
			true
		);
	}

	public static function remove_question( int $id ) {
		if ( Evo_Support_Knowledge::QUESTIONS !== get_post_type( $id ) ) {
			return self::no_question();
		}

		wp_delete_post( $id, true );

		return true;
	}

	private static function question_fields( string $question, string $answer ) {
		$question = sanitize_text_field( $question );
		$answer   = sanitize_textarea_field( $answer );

		if ( '' === $question || '' === $answer ) {
			return new WP_Error( 'evo_support_question_empty', __( 'Write the question and its answer.', 'evo-support' ), array( 'status' => 400 ) );
		}

		return array( $question, $answer );
	}

	private static function no_question(): WP_Error {
		return new WP_Error( 'evo_support_no_question', __( 'This question is not there any more.', 'evo-support' ), array( 'status' => 404 ) );
	}

	public static function read_files( int $most ): bool {
		$waiting = array_values(
			array_filter(
				self::stored(),
				static function ( $source ) {
					return 'file' === $source['kind'] && 'reading' === ( $source['state'] ?? '' );
				}
			)
		);

		foreach ( array_slice( $waiting, 0, $most ) as $source ) {
			self::read_file( (string) $source['id'] );
		}

		return count( $waiting ) > $most;
	}

	public static function read_file( string $id ): void {
		$list = self::stored();

		foreach ( $list as $index => $source ) {
			if ( ( $source['id'] ?? '' ) !== $id || 'file' !== $source['kind'] ) {
				continue;
			}

			$text = Evo_Support_Knowledge_Files::text( (string) $source['path'], (string) $source['mime'] );

			if ( is_wp_error( $text ) ) {
				$list[ $index ]['state'] = 'failed';
				$list[ $index ]['error'] = $text->get_error_message();
				Evo_Support_Knowledge_Index::remove( 'file', (int) $source['number'] );
			} else {
				$sections = array();
				foreach ( preg_split( "/\f/", (string) $text['text'] ) as $page ) {
					$sections[] = array(
						'heading' => '',
						'lines'   => array_values( array_filter( array_map( 'trim', explode( "\n", (string) $page ) ), 'strlen' ) ),
					);
				}
				Evo_Support_Knowledge_Index::replace( 'file', (int) $source['number'], (string) $source['name'], '', false, Evo_Support_Knowledge_Index::cut( $sections ) );
				$list[ $index ]['state'] = 'ok';
				$list[ $index ]['error'] = '';
				$list[ $index ]['pages'] = (int) $text['pages'];
			}
		}

		self::save( $list );
	}

	public static function present( array $source, ?array $pending = null, int $for = 0 ): array {
		$kind    = (string) ( $source['kind'] ?? '' );
		$extra   = array();
		$pending = null === $pending ? array_flip( Evo_Support_Knowledge_Index::pending() ) : $pending;
		$ids     = in_array( $kind, array( 'category', 'pages', 'type' ), true ) ? self::ids( $source ) : array();
		$status  = 'ok';
		$waiting = 0;
		$count = count( $ids );
		$name  = '';
		$done  = null;
		$total = null;

		foreach ( $ids as $id ) {
			if ( isset( $pending[ $id ] ) ) {
				$status = 'reading';
				++$waiting;
			}
		}
		if ( 'reading' === $status ) {
			$total = count( $ids );
			$done  = $total - $waiting;
		}

		switch ( $kind ) {
			case 'category':
				$term = get_term( (int) $source['term'], 'category' );
				$name = $term instanceof WP_Term ? html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) : '';
				/* translators: %s: a category of posts */
				$title = sprintf( _x( 'Posts in %s', 'A source of the knowledge base', 'evo-support' ), $term instanceof WP_Term ? $term->name : '' );
				/* translators: %d: how many posts */
				$detail = sprintf( _n( '%d post, new ones added as they are published', '%d posts, new ones added as they are published', count( $ids ), 'evo-support' ), count( $ids ) );
				break;
			case 'type':
				$types = self::post_types();
				$kinds = (string) ( $types[ (string) $source['type'] ]['label'] ?? $source['type'] );
				$term  = ! empty( $source['term'] ) ? get_term( (int) $source['term'], (string) $source['taxonomy'] ) : null;
				$title = $term instanceof WP_Term
					/* translators: 1: a kind of content, such as Products, 2: one of its categories */
					? sprintf( _x( '%1$s in %2$s', 'A source of the knowledge base', 'evo-support' ), $kinds, html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) )
					: $kinds;
				$name  = $term instanceof WP_Term ? html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) : $kinds;
				/* translators: %d: how many of them */
				$detail = sprintf( _n( '%d in all, new ones added as they are published', '%d in all, new ones added as they are published', count( $ids ), 'evo-support' ), count( $ids ) );
				break;
			case 'pages':
				$names = array();
				foreach ( array_map( 'intval', (array) $source['pages'] ) as $page ) {
					if ( 'publish' === get_post_status( $page ) ) {
						$names[] = html_entity_decode( get_the_title( $page ), ENT_QUOTES, 'UTF-8' );
					}
				}
				$title = __( 'Pages', 'evo-support' );
				/* translators: 1: how many pages, 2: their names */
				$detail = sprintf( _n( '%1$d chosen: %2$s', '%1$d chosen: %2$s', count( $names ), 'evo-support' ), count( $names ), self::names( $names ) );
				break;
			case 'products':
			case 'integration':
				$title  = (string) ( $source['label'] ?? '' );
				$detail = (string) ( $source['detail'] ?? '' );
				$status = isset( Evo_Support_Knowledge_Index::reading()[ (string) ( $source['source'] ?? '' ) ] ) ? 'reading' : 'ok';
				$found  = self::integration_source( (string) $source['id'] );
				$count  = (int) ( $found['count'] ?? 0 );
				$name   = $title;
				break;
			case 'articles':
				$count  = self::article_count( $for );
				$title  = __( 'Articles written here', 'evo-support' );
				$detail = self::articles_detail( $for, $count );
				$status = 0 === $count ? 'empty' : 'ok';
				break;
			case 'questions':
				$count = self::question_count( (int) ( $source['base'] ?? 0 ) );
				$title = __( 'Questions with answers', 'evo-support' );
				/* translators: %d: how many questions */
				$detail = sprintf( _n( '%d question, written here', '%d questions, written here', $count, 'evo-support' ), $count );
				$status = 0 === $count ? 'empty' : 'ok';
				break;
			case 'search':
				$read   = class_exists( self::SEARCH ) && is_callable( array( self::SEARCH, 'present' ) ) ? (array) call_user_func( array( self::SEARCH, 'present' ), $source ) : array();
				$title  = (string) ( $read['title'] ?? ( $source['name'] ?? '' ) );
				$detail = (string) ( $read['detail'] ?? '' );
				$status = in_array( $read['status'] ?? '', array( 'live', 'key', 'failed' ), true ) ? (string) $read['status'] : 'live';
				$name   = (string) ( $read['name'] ?? (string) preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( (string) ( $source['url'] ?? '' ), PHP_URL_HOST ) ) ) );
				$count  = null;
				unset( $read['title'], $read['detail'], $read['status'], $read['name'] );
				$extra = $read;
				break;
			case 'website':
				$read   = Evo_Support_Knowledge_Websites::present( $source );
				$title  = $read['title'];
				$detail = $read['detail'];
				$status = $read['status'];
				$extra  = array( 'website' => $read['website'] );
				$count  = null;
				$name   = (string) $read['host'];
				$done   = $read['done'];
				$total  = $read['total'];
				break;
			default:
				$count  = 1;
				$name   = (string) ( $source['name'] ?? '' );
				$title  = (string) ( $source['name'] ?? '' );
				$status = in_array( $source['state'] ?? '', array( 'reading', 'failed' ), true ) ? (string) $source['state'] : 'ok';
				$pages  = (int) ( $source['pages'] ?? 0 );
				/* translators: %d: how many pages the file has */
				$detail = 'failed' === $status ? (string) $source['error'] : ( $pages > 0 ? sprintf( _n( 'File, %d page', 'File, %d pages', $pages, 'evo-support' ), $pages ) : __( 'File', 'evo-support' ) );
		}

		return array(
			'id'     => (string) $source['id'],
			'kind'   => $kind,
			'tag'    => self::TAGS[ $kind ] ?? mb_strtoupper( mb_substr( (string) preg_replace( '/[^\p{L}\p{N}]/u', '', $title ), 0, 2 ) ),
			'title'  => $title,
			'detail' => $detail,
			'status' => 'ok' === $status && in_array( $kind, array( 'category', 'pages', 'type' ), true ) && empty( $ids ) ? 'empty' : $status,
			'bases'  => self::bases( (string) $source['id'] ),
			'count'  => $count,
			'name'   => $name,
			'done'   => $done,
			'total'  => $total,
		) + $extra;
	}

	private static function articles_detail( int $base, int $count ): string {
		$ids = $base > 0 ? self::article_ids( array( $base ) ) : self::article_ids( self::article_bases() );

		$categories = array();
		$public     = 0;
		$drafts     = 0;
		foreach ( $ids as $id ) {
			foreach ( (array) wp_get_object_terms( $id, Evo_Support_Knowledge::TAXONOMY, array( 'fields' => 'ids' ) ) as $term ) {
				$categories[ (int) $term ] = true;
			}
			$public += Evo_Support_Knowledge::is_public( $id ) ? 1 : 0;
			$drafts += in_array( get_post_status( $id ), array( 'draft', 'pending', 'future' ), true ) ? 1 : 0;
		}

		/* translators: %d: how many articles */
		$line = sprintf( _n( '%d article', '%d articles', $count, 'evo-support' ), $count );
		if ( ! empty( $categories ) ) {
			/* translators: 1: how many articles, as 18 articles, 2: how many categories */
			$line = sprintf( _n( '%1$s in %2$d category', '%1$s in %2$d categories', count( $categories ), 'evo-support' ), $line, count( $categories ) );
		}
		if ( $count > 0 ) {
			/* translators: %d: how many articles visitors may open */
			$parts = array( sprintf( _n( '%d public', '%d public', $public, 'evo-support' ), $public ) );
			if ( $drafts > 0 ) {
				/* translators: %d: how many drafts */
				$parts[] = sprintf( _n( '%d draft', '%d drafts', $drafts, 'evo-support' ), $drafts );
			}
			$line .= ', ' . self::names( $parts, true );
		}

		return $line;
	}

	private static function article_ids( array $bases ): array {
		if ( empty( $bases ) ) {
			return array();
		}

		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => Evo_Support_Knowledge::POST_TYPE,
					'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
					'fields'         => 'ids',
					'posts_per_page' => -1,
					'no_found_rows'  => true,
					Evo_Support_Knowledge::ALL => true,
					'tax_query'      => array(
						array(
							'taxonomy' => Evo_Support_Knowledge_Bases::TAXONOMY,
							'terms'    => array_map( 'intval', $bases ),
						),
					),
				)
			)
		);
	}

	public static function public_count( int $base ): int {
		return count( array_filter( self::article_ids( array( $base ) ), array( 'Evo_Support_Knowledge', 'is_public' ) ) );
	}

	public static function kept_articles(): int {
		$counts = wp_count_posts( Evo_Support_Knowledge::POST_TYPE );

		return (int) array_sum( array_intersect_key( (array) $counts, array_flip( array( 'publish', 'draft', 'pending', 'future', 'private' ) ) ) );
	}

	public static function article_count( int $base = 0 ): int {
		if ( $base > 0 ) {
			$found = Evo_Support_Knowledge_Bases::get( $base );
			return $found ? (int) $found['articles'] : 0;
		}

		$ids = array();
		foreach ( self::article_bases() as $id ) {
			$ids = array_merge( $ids, get_objects_in_term( $id, Evo_Support_Knowledge_Bases::TAXONOMY ) );
		}

		return count(
			array_filter(
				array_unique( array_map( 'intval', $ids ) ),
				static function ( $id ) {
					return Evo_Support_Knowledge::POST_TYPE === get_post_type( $id ) && ! in_array( get_post_status( $id ), array( 'trash', 'auto-draft' ), true );
				}
			)
		);
	}

	public static function present_base( int $base ): array {
		$pending = array_flip( Evo_Support_Knowledge_Index::pending() );

		return array_map(
			static function ( $source ) use ( $pending, $base ) {
				return self::present( $source, $pending, $base );
			},
			self::of_base( $base )
		);
	}

	public static function present_all(): array {
		$pending = array_flip( Evo_Support_Knowledge_Index::pending() );

		return array_map(
			static function ( $source ) use ( $pending ) {
				return self::present( $source, $pending );
			},
			self::all()
		);
	}

	public static function names( array $names, bool $all = false ): string {
		$names = array_values( $names );

		if ( ! $all && count( $names ) > 3 ) {
			/* translators: %s: the first names of a list */
			return sprintf( _x( '%s and more', 'Names, then more', 'evo-support' ), implode( ', ', array_slice( $names, 0, 3 ) ) );
		}
		if ( count( $names ) <= 1 ) {
			return (string) ( $names[0] ?? '' );
		}

		/* translators: 1: names, 2: the last name */
		return sprintf( _x( '%1$s and %2$s', 'Names in a sentence', 'evo-support' ), implode( ', ', array_slice( $names, 0, -1 ) ), (string) end( $names ) );
	}
}
