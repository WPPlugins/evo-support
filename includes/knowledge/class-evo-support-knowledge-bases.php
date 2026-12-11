<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Knowledge_Bases {

	const TAXONOMY = 'evo_support_base';

	const COVERS = 'evo_support_covers';

	const COLOR = 'evo_support_color';

	const IMAGE = 'evo_support_image';

	const ADDRESS = 'evo_support_address';

	const PURPOSE = 'evo_support_purpose';

	const PLACES_META = 'evo_support_places';

	const PLACES = array( 'help', 'tab' );

	const FIRST = 'evo_support_kb_first';

	const COLOURS = array( '#2563EB', '#0F766E', '#B45309', '#7C3AED', '#BE185D', '#0E7490', '#4D7C0F', '#475569' );

	const MAX_NAME = 80;

	const MAX_COVERS = 500;

	private static $ids = null;

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'init', array( __CLASS__, 'rewrites' ), 6 );
		add_action( 'wp_after_insert_post', array( __CLASS__, 'saved' ), 10, 2 );
		add_action( 'save_post_' . Evo_Support_Knowledge::POST_TYPE, array( __CLASS__, 'opened' ), 10, 3 );
	}

	public static function register(): void {
		if ( taxonomy_exists( self::TAXONOMY ) ) {
			return;
		}

		$cap = Evo_Support_Team::CAPABILITY;

		register_taxonomy(
			self::TAXONOMY,
			array( Evo_Support_Knowledge::POST_TYPE, Evo_Support_Knowledge::QUESTIONS ),
			array(
				'labels'             => array(
					'name'          => __( 'Knowledge bases', 'evo-support' ),
					'singular_name' => __( 'Knowledge base', 'evo-support' ),
				),
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => false,
				'show_in_rest'       => true,
				'rest_base'          => 'evo-support-bases',
				'hierarchical'       => false,
				'rewrite'            => false,
				'query_var'          => false,
				'capabilities'       => array(
					'manage_terms' => Evo_Support_Team::MANAGE,
					'edit_terms'   => Evo_Support_Team::MANAGE,
					'delete_terms' => Evo_Support_Team::MANAGE,
					'assign_terms' => $cap,
				),
			)
		);
	}

	public static function rewrites(): void {
		if ( ! Evo_Support_Knowledge::help_on() ) {
			return;
		}

		add_rewrite_tag( '%evo_support_help_base%', '([^/]+)' );

		foreach ( self::visible( 'help' ) as $id ) {
			$base = self::get( $id );
			if ( $base && '' !== $base['address'] ) {
				add_rewrite_rule( '^' . Evo_Support_Knowledge::slug() . '/' . preg_quote( $base['address'], '/' ) . '/?$', 'index.php?post_type=' . Evo_Support_Knowledge::POST_TYPE . '&evo_support_help_base=' . $base['address'], 'top' );
			}
		}
	}

	public static function ids(): array {
		if ( null !== self::$ids && ! defined( 'EVO_SUPPORT_TESTING' ) ) {
			return self::$ids;
		}

		self::register();

		$first = self::first();
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAXONOMY,
				'hide_empty' => false,
				'fields'     => 'ids',
				'orderby'    => 'term_id',
				'order'      => 'ASC',
			)
		);

		$ids = is_wp_error( $terms ) ? array() : array_map( 'intval', (array) $terms );

		self::$ids = array_values( array_unique( array_merge( $first > 0 ? array( $first ) : array(), $ids ) ) );
		if ( self::$ids ) {
			update_termmeta_cache( self::$ids );
		}

		return self::$ids;
	}

	public static function first(): int {
		self::register();

		$id   = (int) get_option( self::FIRST, 0 );
		$term = $id > 0 ? get_term( $id, self::TAXONOMY ) : null;

		return $term instanceof WP_Term ? $id : 0;
	}

	public static function adopt(): int {
		self::register();

		$first = self::first();
		if ( $first > 0 ) {
			return $first;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => self::TAXONOMY,
				'hide_empty' => false,
				'fields'     => 'ids',
				'orderby'    => 'term_id',
				'order'      => 'ASC',
				'number'     => 1,
			)
		);
		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			return 0;
		}

		if ( ! self::has_knowledge() ) {
			return 0;
		}

		$made = wp_insert_term( __( 'Your knowledge base', 'evo-support' ), self::TAXONOMY, array( 'slug' => 'knowledge-base' ) );
		if ( is_wp_error( $made ) ) {
			$found = get_term_by( 'slug', 'knowledge-base', self::TAXONOMY );
			$id    = $found instanceof WP_Term ? (int) $found->term_id : 0;
		} else {
			$id = (int) $made['term_id'];
			update_term_meta( $id, self::COLOR, self::COLOURS[0] );
		}

		if ( $id > 0 ) {
			update_option( self::FIRST, $id, false );
			self::$ids = null;
			self::adopt_articles( $id );
		}

		return $id;
	}

	private static function adopt_articles( int $base ): void {
		$ids = get_posts(
			array(
				'post_type'   => Evo_Support_Knowledge::POST_TYPE,
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
				Evo_Support_Knowledge::ALL => true,
			)
		);

		foreach ( (array) $ids as $id ) {
			wp_set_object_terms( (int) $id, $base, self::TAXONOMY, true );
		}
	}

	public static function get( int $id ): ?array {
		$term = $id > 0 ? get_term( $id, self::TAXONOMY ) : null;
		if ( ! $term instanceof WP_Term ) {
			return null;
		}

		$id       = (int) $term->term_id;
		$articles = self::count_of( $id, Evo_Support_Knowledge::POST_TYPE );

		return array(
			'id'        => $id,
			'name'      => html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' ),
			'covers'    => (string) get_term_meta( $id, self::COVERS, true ),
			'color'     => (string) ( get_term_meta( $id, self::COLOR, true ) ?: self::COLOURS[0] ),
			'image'     => self::image_of( $id ),
			'address'   => (string) get_term_meta( $id, self::ADDRESS, true ),
			'first'     => $id === (int) get_option( self::FIRST, 0 ),
			'purpose'   => self::purpose( $id ),
			'places'    => self::places( $id ),
			'articles'  => $articles,
			'questions' => self::count_of( $id, Evo_Support_Knowledge::QUESTIONS ),
			'count'     => $articles,
		);
	}

	private static function image_of( int $id ): array {
		$image = (int) get_term_meta( $id, self::IMAGE, true );
		$url   = $image > 0 ? wp_get_attachment_image_url( $image, 'thumbnail' ) : false;

		return $url ? array(
			'id'  => $image,
			'url' => (string) $url,
		) : array(
			'id'  => 0,
			'url' => '',
		);
	}

	private static function count_of( int $id, string $type ): int {
		$ids = get_posts(
			array(
				'post_type'              => $type,
				'post_status'            => array_values( array_diff( get_post_stati(), array( 'trash', 'auto-draft', 'inherit' ) ) ),
				'tax_query'              => array(
					array(
						'taxonomy'         => self::TAXONOMY,
						'terms'            => array( $id ),
						'include_children' => false,
					),
				),
				'fields'                 => 'ids',
				'numberposts'            => -1,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				Evo_Support_Knowledge::ALL => true,
			)
		);

		return count( (array) $ids );
	}

	public static function purpose( int $id ): string {
		return 'public' === get_term_meta( $id, self::PURPOSE, true ) ? 'public' : 'private';
	}

	public static function places( int $id ): array {
		if ( 'public' !== self::purpose( $id ) ) {
			return array();
		}

		return array_values( array_intersect( self::PLACES, (array) get_term_meta( $id, self::PLACES_META, true ) ) );
	}

	public static function visible( string $place, ?array $among = null ): array {
		$articles = Evo_Support_Knowledge_Sources::article_bases();
		$out      = array();

		foreach ( null === $among ? self::ids() : array_map( 'intval', $among ) as $id ) {
			$places = self::places( $id );
			$help   = in_array( 'help', $places, true ) && in_array( $id, $articles, true );
			$tab    = in_array( 'tab', $places, true );
			if ( ( 'help' === $place && $help ) || ( 'tab' === $place && $tab ) || ( 'any' === $place && ( $help || $tab ) ) ) {
				$out[] = $id;
			}
		}

		return array_values( array_unique( $out ) );
	}

	public static function shown( int $id ): bool {
		return ! empty( self::visible( 'any', array( $id ) ) );
	}

	public static function all(): array {
		return array_values( array_filter( array_map( array( __CLASS__, 'get' ), self::ids() ) ) );
	}

	public static function one(): bool {
		return count( self::ids() ) < 2;
	}

	public static function by_address( string $address ): ?array {
		foreach ( self::all() as $base ) {
			if ( '' !== $address && $base['address'] === $address ) {
				return $base;
			}
		}

		return null;
	}

	public static function url( array $base ): string {
		$home = Evo_Support_Knowledge::help_url();

		return '' === $base['address'] ? $home : trailingslashit( $home ) . user_trailingslashit( $base['address'] );
	}

	public static function of_article( int $post ): array {
		self::register();

		$terms = wp_get_object_terms( $post, self::TAXONOMY, array( 'fields' => 'ids' ) );

		return is_wp_error( $terms ) ? array() : array_map( 'intval', (array) $terms );
	}

	public static function packed( array $ids ): string {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
		sort( $ids );

		return empty( $ids ) ? '' : ',' . implode( ',', $ids ) . ',';
	}

	public static function of_passage( array $passage, ?array $among ): ?array {
		$in = array_map( 'intval', array_filter( explode( ',', (string) ( $passage['bases'] ?? '' ) ) ) );

		foreach ( null === $among ? $in : array_intersect( $among, $in ) as $id ) {
			$base = self::get( (int) $id );
			if ( $base ) {
				return $base;
			}
		}

		return null;
	}

	public static function create( array $fields ) {
		$name = mb_substr( trim( sanitize_text_field( (string) ( $fields['name'] ?? '' ) ) ), 0, self::MAX_NAME );
		if ( '' === $name ) {
			return self::no_name();
		}

		$purpose = (string) ( $fields['purpose'] ?? 'public' );
		if ( ! in_array( $purpose, array( 'public', 'private' ), true ) ) {
			return self::no_purpose();
		}
		$fields['purpose'] = $purpose;
		$fields['places']  = 'public' === $purpose ? ( isset( $fields['places'] ) ? (array) $fields['places'] : self::PLACES ) : array();
		$fields['confirm'] = true;

		self::ids();

		$made = wp_insert_term( $name, self::TAXONOMY );
		if ( is_wp_error( $made ) ) {
			return new WP_Error( 'evo_support_base_name', __( 'A knowledge base has this name already.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$id = (int) $made['term_id'];
		update_term_meta( $id, self::COLOR, self::COLOURS[ count( self::ids() ) % count( self::COLOURS ) ] );
		self::$ids = null;

		$saved = self::save( $id, array_merge( $fields, array( 'address' => '' !== trim( (string) ( $fields['address'] ?? '' ) ) ? $fields['address'] : $name ) ) );
		update_option( Evo_Support_Knowledge::FLUSH, 1, true );
		if ( is_wp_error( $saved ) ) {
			wp_delete_term( $id, self::TAXONOMY );
			self::$ids = null;
			return $saved;
		}

		foreach ( Evo_Support_Departments::all() as $department ) {
			if ( empty( $department['bases'] ) ) {
				Evo_Support_Departments::save( (int) $department['id'], array( 'bases' => array( $id ) ) );
			}
		}

		$kinds = array_key_exists( 'sources', $fields ) ? (array) $fields['sources'] : ( Evo_Support_Knowledge::articles_on() ? array( 'articles' ) : array() );

		$pending = array();
		foreach ( array_unique( array_map( 'strval', $kinds ) ) as $kind ) {
			if ( 'articles' === $kind ) {
				Evo_Support_Knowledge_Sources::include_base( 'articles', $id );
			} elseif ( 'products' === $kind && ! is_wp_error( Evo_Support_Knowledge_Sources::add_to_base( $id, 'products', array() ) ) ) {
				continue;
			} elseif ( 'questions' !== $kind && in_array( $kind, Evo_Support_Knowledge_Sources::KINDS, true ) ) {
				$pending[] = $kind;
			}
		}

		return (array) self::get( $id ) + array( 'pending' => $pending );
	}

	public static function takes_down( int $id, array $fields ): array {
		$now    = array();
		$places = self::places( $id );
		if ( in_array( $id, self::visible( 'help' ), true ) ) {
			$now[] = 'help';
		}
		if ( in_array( 'tab', $places, true ) ) {
			$now[] = 'tab';
		}

		$purpose = array_key_exists( 'purpose', $fields ) ? (string) $fields['purpose'] : self::purpose( $id );
		$after   = 'public' === $purpose ? ( array_key_exists( 'places', $fields ) ? array_map( 'strval', (array) $fields['places'] ) : $places ) : array();

		return array_values( array_diff( $now, $after ) );
	}

	public static function save( int $id, array $fields ) {
		$base = self::get( $id );
		if ( null === $base ) {
			return self::missing();
		}

		if ( array_key_exists( 'purpose', $fields ) && ! in_array( $fields['purpose'], array( 'public', 'private' ), true ) ) {
			return self::no_purpose();
		}
		if ( array_key_exists( 'places', $fields ) && ( ! is_array( $fields['places'] ) || array_diff( array_map( 'strval', $fields['places'] ), self::PLACES ) ) ) {
			return new WP_Error( 'evo_support_base_places', __( 'A knowledge base shows in the help center, the Help tab, or neither.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$goes = self::takes_down( $id, $fields );
		if ( ! empty( $goes ) && empty( $fields['confirm'] ) ) {
			return new WP_Error(
				'evo_support_base_confirm',
				in_array( 'help', $goes, true ) && in_array( 'tab', $goes, true )
					? __( 'This takes the help center and the Help tab of this knowledge base down. Confirm to go on.', 'evo-support' )
					: ( in_array( 'help', $goes, true )
						? __( 'This takes the help center of this knowledge base down. Confirm to go on.', 'evo-support' )
						: __( 'This takes the Help tab of this knowledge base down. Confirm to go on.', 'evo-support' ) ),
				array(
					'status' => 409,
					'goes'   => $goes,
				)
			);
		}

		if ( array_key_exists( 'name', $fields ) ) {
			$name = mb_substr( trim( sanitize_text_field( (string) $fields['name'] ) ), 0, self::MAX_NAME );
			if ( '' === $name ) {
				return self::no_name();
			}
			if ( $name !== $base['name'] ) {
				$changed = wp_update_term( $id, self::TAXONOMY, array( 'name' => $name ) );
				if ( is_wp_error( $changed ) ) {
					return new WP_Error( 'evo_support_base_name', __( 'A knowledge base has this name already.', 'evo-support' ), array( 'status' => 400 ) );
				}
			}
		}

		if ( array_key_exists( 'covers', $fields ) ) {
			update_term_meta( $id, self::COVERS, mb_substr( trim( sanitize_textarea_field( (string) $fields['covers'] ) ), 0, self::MAX_COVERS ) );
		}

		if ( array_key_exists( 'color', $fields ) ) {
			$color = sanitize_hex_color( (string) $fields['color'] );
			if ( ! $color || 7 !== strlen( $color ) ) {
				return new WP_Error( 'evo_support_base_color', __( 'Give the colour as a hex, as #2563EB.', 'evo-support' ), array( 'status' => 400 ) );
			}
			update_term_meta( $id, self::COLOR, strtoupper( $color ) );
		}

		if ( array_key_exists( 'image', $fields ) ) {
			$image = (int) $fields['image'];
			if ( $image <= 0 ) {
				delete_term_meta( $id, self::IMAGE );
			} elseif ( ! wp_attachment_is_image( $image ) ) {
				return new WP_Error( 'evo_support_base_image', __( 'That image is not in the media library.', 'evo-support' ), array( 'status' => 400 ) );
			} else {
				update_term_meta( $id, self::IMAGE, $image );
			}
		}

		if ( array_key_exists( 'address', $fields ) ) {
			$address = sanitize_title( (string) $fields['address'] );
			$taken   = self::by_address( $address );
			if ( null !== $taken && $taken['id'] !== $id ) {
				return new WP_Error( 'evo_support_base_address', __( 'Another knowledge base has this address.', 'evo-support' ), array( 'status' => 400 ) );
			}
			if ( 'category' === $address || ( '' === $address && ! $base['first'] ) ) {
				return new WP_Error( 'evo_support_base_address', __( 'Give it another address.', 'evo-support' ), array( 'status' => 400 ) );
			}
			update_term_meta( $id, self::ADDRESS, $address );
			update_option( Evo_Support_Knowledge::FLUSH, 1, true );
		}

		if ( array_key_exists( 'purpose', $fields ) || array_key_exists( 'places', $fields ) ) {
			$help = Evo_Support_Knowledge::help_on();
			if ( array_key_exists( 'purpose', $fields ) ) {
				update_term_meta( $id, self::PURPOSE, (string) $fields['purpose'] );
			}
			if ( array_key_exists( 'places', $fields ) ) {
				update_term_meta( $id, self::PLACES_META, array_values( array_intersect( self::PLACES, array_map( 'strval', (array) $fields['places'] ) ) ) );
			}
			if ( $help !== Evo_Support_Knowledge::help_on() || '' !== $base['address'] ) {
				update_option( Evo_Support_Knowledge::FLUSH, 1, true );
			}
		}

		return (array) self::get( $id );
	}

	public static function remove( int $id, bool $confirm = true ) {
		$base = self::get( $id );
		if ( null === $base ) {
			return self::missing();
		}

		$goes = self::takes_down( $id, array( 'purpose' => 'private' ) );
		if ( ! empty( $goes ) && ! $confirm ) {
			return new WP_Error(
				'evo_support_base_confirm',
				__( 'Visitors see this knowledge base. Confirm to delete it.', 'evo-support' ),
				array(
					'status' => 409,
					'goes'   => $goes,
				)
			);
		}

		foreach ( Evo_Support_Knowledge_Sources::question_ids( $id ) as $question ) {
			wp_delete_post( $question, true );
		}

		wp_delete_term( $id, self::TAXONOMY );
		if ( $base['first'] ) {
			delete_option( self::FIRST );
		}
		self::$ids = null;
		Evo_Support_Knowledge_Sources::base_removed( $id );
		Evo_Support_Knowledge_Index::base_removed( $id );
		Evo_Support_Departments::base_removed( $id );
		update_option( Evo_Support_Knowledge::FLUSH, 1, true );

		return true;
	}

	public static function opened( $id, $post, $update ): void {
		$home = self::for_articles();
		if ( ! $update && 'auto-draft' === $post->post_status && $home > 0 ) {
			wp_set_object_terms( (int) $id, $home, self::TAXONOMY, true );
		}
	}

	public static function for_articles(): int {
		$bases = Evo_Support_Knowledge_Sources::article_bases();
		$first = self::first();

		return in_array( $first, $bases, true ) ? $first : (int) ( $bases[0] ?? 0 );
	}

	public static function saved( $id, $post = null ): void {
		if ( ! $post instanceof WP_Post || Evo_Support_Knowledge::POST_TYPE !== $post->post_type || 'auto-draft' === $post->post_status ) {
			return;
		}

		if ( 1 === count( Evo_Support_Knowledge_Sources::article_bases() ) && empty( self::of_article( (int) $id ) ) ) {
			wp_set_object_terms( (int) $id, self::for_articles(), self::TAXONOMY, true );
		}
	}

	private static function has_knowledge(): bool {
		$found = get_posts(
			array(
				'post_type'      => array( Evo_Support_Knowledge::POST_TYPE, Evo_Support_Knowledge::QUESTIONS ),
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
				Evo_Support_Knowledge::ALL => true,
			)
		);

		return ! empty( $found ) || ! empty( Evo_Support_Knowledge_Sources::stored() );
	}

	public static function upgrade(): void {
		self::register();
		self::$ids = null;

		$first = self::adopt();
		$ids   = self::ids();
		if ( empty( $ids ) ) {
			return;
		}

		$settings = get_option( Evo_Support_Settings::OPTION, array() );
		$settings = is_array( $settings ) ? $settings : array();
		$help     = ! array_key_exists( 'helpOn', $settings ) || (bool) $settings['helpOn'];
		$in_chat  = ! array_key_exists( 'helpInChat', $settings ) || (bool) $settings['helpInChat'];

		foreach ( $ids as $id ) {
			if ( '' !== (string) get_term_meta( $id, self::PURPOSE, true ) ) {
				continue;
			}
			$public = $help || $in_chat;
			$places = array();
			if ( $public && $help && self::count_of( $id, Evo_Support_Knowledge::POST_TYPE ) > 0 ) {
				$places[] = 'help';
			}
			if ( $public && $help && $in_chat ) {
				$places[] = 'tab';
			}
			update_term_meta( $id, self::PURPOSE, $public ? 'public' : 'private' );
			update_term_meta( $id, self::PLACES_META, $places );
		}

		Evo_Support_Knowledge_Sources::upgrade( $first > 0 ? $first : (int) $ids[0] );
		self::$ids = null;
		update_option( Evo_Support_Knowledge::FLUSH, 1, true );
	}

	private static function no_name(): WP_Error {
		return new WP_Error( 'evo_support_base_name', __( 'Give the knowledge base a name.', 'evo-support' ), array( 'status' => 400 ) );
	}

	private static function no_purpose(): WP_Error {
		return new WP_Error( 'evo_support_base_purpose', __( 'A knowledge base is public or private.', 'evo-support' ), array( 'status' => 400 ) );
	}

	private static function missing(): WP_Error {
		return new WP_Error( 'evo_support_base_missing', __( 'That knowledge base is gone.', 'evo-support' ), array( 'status' => 404 ) );
	}

	public static function forget(): void {
		self::$ids = null;
	}

	public static function uninstall(): void {
		delete_option( self::FIRST );
		self::forget();
	}
}
