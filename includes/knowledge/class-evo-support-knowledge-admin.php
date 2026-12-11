<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Knowledge_Admin {

	const ARTICLES = 'evo-support-articles';

	const EDITOR = 'evo-support-editor';

	const SHOWN = 'evo_support_shown';

	const BASE = 'evo_support_base_filter';

	const TRASHED = 'evo_support_trashed_';

	const DRAFTED = 'evo_support_drafted_';

	public static function init(): void {
		$type = Evo_Support_Knowledge::POST_TYPE;

		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 11 );
		add_action( 'admin_menu', array( __CLASS__, 'menu_order' ), 999 );
		add_filter( 'parent_file', array( __CLASS__, 'parent_file' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'submenu_file' ) );

		add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_date_column_status', array( __CLASS__, 'date_status' ), 10, 2 );
		add_filter( 'post_date_column_time', array( __CLASS__, 'date_time' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'filters' ), 10, 2 );
		add_filter( 'disable_months_dropdown', array( __CLASS__, 'no_months' ), 10, 2 );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 100 );
		add_action( 'pre_get_posts', array( __CLASS__, 'list_query' ) );
		add_filter( 'the_posts', array( __CLASS__, 'prefetch' ), 10, 2 );
		add_filter( 'views_edit-' . $type, array( __CLASS__, 'cards' ) );
		add_filter( 'bulk_post_updated_messages', array( __CLASS__, 'bulk_messages' ), 10, 2 );
		add_action( 'trashed_post', array( __CLASS__, 'trashed' ) );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_assets' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );

		add_action( Evo_Support_Knowledge::TAXONOMY . '_add_form_fields', array( __CLASS__, 'order_field' ) );
		add_action( Evo_Support_Knowledge::TAXONOMY . '_edit_form_fields', array( __CLASS__, 'order_row' ) );
		add_action( 'created_' . Evo_Support_Knowledge::TAXONOMY, array( __CLASS__, 'save_order' ) );
		add_action( 'edited_' . Evo_Support_Knowledge::TAXONOMY, array( __CLASS__, 'save_order' ) );
	}

	public static function menu(): void {
		if ( ! Evo_Support_Knowledge::articles_on() ) {
			return;
		}

		add_submenu_page(
			Evo_Support_Admin::MENU,
			__( 'Categories', 'evo-support' ),
			__( 'Categories', 'evo-support' ),
			Evo_Support_Team::CAPABILITY,
			self::categories_slug()
		);
	}

	private static function categories_slug(): string {
		return 'edit-tags.php?taxonomy=' . Evo_Support_Knowledge::TAXONOMY . '&post_type=' . Evo_Support_Knowledge::POST_TYPE;
	}

	public static function menu_order(): void {
		global $submenu;

		$menu = Evo_Support_Admin::MENU;
		if ( empty( $submenu[ $menu ] ) || ! is_array( $submenu[ $menu ] ) ) {
			return;
		}

		$first = array();
		$ours  = array();
		$rest  = array();
		foreach ( $submenu[ $menu ] as $item ) {
			$slug = (string) ( $item[2] ?? '' );
			if ( $menu === $slug ) {
				$first[] = $item;
			} elseif ( 'edit.php?post_type=' . Evo_Support_Knowledge::POST_TYPE === $slug ) {
				array_unshift( $ours, $item );
			} elseif ( self::categories_slug() === $slug ) {
				$ours[] = $item;
			} else {
				$rest[] = $item;
			}
		}

		$submenu[ $menu ] = array_merge( $first, $ours, $rest );
	}

	public static function parent_file( $parent_file ) {
		return self::on_categories() ? Evo_Support_Admin::MENU : $parent_file;
	}

	public static function submenu_file( $submenu_file ) {
		return self::on_categories() ? self::categories_slug() : $submenu_file;
	}

	private static function on_categories(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen && Evo_Support_Knowledge::TAXONOMY === $screen->taxonomy;
	}

	public static function columns( $columns ): array {
		return array(
			'cb'                => $columns['cb'] ?? '<input type="checkbox" />',
			'title'             => __( 'Title', 'evo-support' ),
			'wordplus_shown'    => __( 'Shown to', 'evo-support' ),
			'wordplus_category' => __( 'Category', 'evo-support' ),
			'wordplus_helpful'  => __( 'Helpful', 'evo-support' ),
			'wordplus_missing'  => __( 'What was missing', 'evo-support' ),
			'wordplus_quoted'   => esc_html__( 'Quoted in chats', 'evo-support' ) . '<span class="bsp-col-sub">' . esc_html__( '30 days', 'evo-support' ) . '</span>',
			'date'              => __( 'Date', 'evo-support' ),
		);
	}

	public static function date_status( $status, $post = null ) {
		if ( ! $post instanceof WP_Post || Evo_Support_Knowledge::POST_TYPE !== $post->post_type || 'future' === $post->post_status ) {
			return $status;
		}

		return 'publish' === $post->post_status ? esc_html__( 'Published', 'evo-support' ) : esc_html__( 'Last modified', 'evo-support' );
	}

	public static function date_time( $time, $post = null ) {
		if ( ! $post instanceof WP_Post || Evo_Support_Knowledge::POST_TYPE !== $post->post_type || '0000-00-00 00:00:00' === $post->post_date ) {
			return $time;
		}

		return esc_html( (string) get_the_time( 'Y/m/d', $post ) );
	}

	private static $counts = array();

	public static function prefetch( $posts, $query ) {
		if ( is_admin() && $query instanceof WP_Query && $query->is_main_query() && Evo_Support_Knowledge::POST_TYPE === $query->get( 'post_type' ) && is_array( $posts ) ) {
			self::$counts = Evo_Support_Knowledge_Feedback::counts( wp_list_pluck( $posts, 'ID' ) );
		}

		return $posts;
	}

	private static function counts_of( int $id ): array {
		if ( ! isset( self::$counts[ $id ] ) ) {
			self::$counts += Evo_Support_Knowledge_Feedback::counts( array( $id ) );
		}

		return self::$counts[ $id ];
	}

	public static function column( $column, $post_id ): void {
		$post = get_post( (int) $post_id );
		if ( ! $post ) {
			return;
		}

		$public    = 'public' === Evo_Support_Knowledge::audience( $post );
		$published = 'publish' === $post->post_status;

		switch ( $column ) {
			case 'wordplus_shown':
				$bases = Evo_Support_Knowledge_Bases::of_article( (int) $post->ID );
				if ( $public && ! empty( $bases ) && empty( array_intersect( $bases, Evo_Support_Knowledge_Bases::visible( 'any' ) ) ) ) {
					echo '<span class="wplus-badge">' . esc_html__( 'Private', 'evo-support' ) . '</span>';
					break;
				}
				echo $public
					? '<span class="wplus-badge wplus-badge--success">' . esc_html__( 'Public', 'evo-support' ) . '</span>'
					: '<span class="wplus-badge">' . esc_html__( 'Only the assistant', 'evo-support' ) . '</span>';
				break;

			case 'wordplus_category':
				$category = Evo_Support_Help_Centre::category_of( $post );
				if ( $category ) {
					$url = add_query_arg(
						array(
							'post_type'                         => Evo_Support_Knowledge::POST_TYPE,
							Evo_Support_Knowledge::TAXONOMY => $category->slug,
						),
						admin_url( 'edit.php' )
					);
					echo '<a class="bsp-category" href="' . esc_url( $url ) . '">' . esc_html( $category->name ) . '</a>';
				} else {
					echo esc_html__( 'No category', 'evo-support' );
				}
				break;

			case 'wordplus_helpful':
				if ( ! $published || 'trash' === $post->post_status ) {
					self::none( 'trash' === $post->post_status ? __( 'Visitors do not see it', 'evo-support' ) : __( 'Not published yet', 'evo-support' ) );
					break;
				}
				if ( ! $public ) {
					self::none( __( 'Visitors do not see it', 'evo-support' ) );
					break;
				}
				$counts = self::counts_of( (int) $post->ID );
				$total  = $counts['yes'] + $counts['no'];
				/* translators: 1: how many said yes, 2: how many said no */
				echo '<span class="bsp-helpful">' . esc_html( sprintf( __( '%1$s yes, %2$s no', 'evo-support' ), number_format_i18n( $counts['yes'] ), number_format_i18n( $counts['no'] ) ) ) . '</span>';
				if ( $total > 0 ) {
					/* translators: %s: the share of visitors who found the article helpful, such as 94 */
					echo '<span class="bsp-helpful-share">' . esc_html( sprintf( __( '%s%% found it helpful', 'evo-support' ), number_format_i18n( round( $counts['yes'] * 100 / $total ) ) ) ) . '</span>';
				}
				break;

			case 'wordplus_missing':
				$count = self::counts_of( (int) $post->ID )['missing'];
				if ( $count <= 0 ) {
					self::none();
					break;
				}
				/* translators: %d: how many visitors said something was missing */
				$label = sprintf( _n( '%d visitor said something was missing, show what', '%d visitors said something was missing, show what', $count, 'evo-support' ), $count );
				echo '<button type="button" class="bsp-missing-pill" data-article="' . esc_attr( (string) $post->ID ) . '" aria-expanded="false" aria-label="' . esc_attr( $label ) . '">'
					. '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>'
					. '<span class="bsp-missing-count">' . esc_html( number_format_i18n( $count ) ) . '</span></button>';
				break;

			case 'wordplus_quoted':
				if ( $published || 'trash' === $post->post_status ) {
					echo esc_html( number_format_i18n( self::counts_of( (int) $post->ID )['quoted'] ) );
				} else {
					self::none();
				}
				break;
		}
	}

	private static function none( string $why = '' ): void {
		echo '<span class="bsp-none" aria-hidden="true">—</span>';
		if ( '' !== $why ) {
			echo '<span class="screen-reader-text">' . esc_html( $why ) . '</span>';
		}
	}

	public static function row_actions( $actions, $post ) {
		if ( $post instanceof WP_Post && Evo_Support_Knowledge::POST_TYPE === $post->post_type && 'assistant' === Evo_Support_Knowledge::audience( $post ) ) {
			unset( $actions['view'], $actions['preview'] );
		}

		return $actions;
	}

	public static function filters( $post_type, $which = 'top' ): void {
		if ( Evo_Support_Knowledge::POST_TYPE !== $post_type || 'top' !== $which ) {
			return;
		}

		$category = sanitize_title( self::filter( Evo_Support_Knowledge::TAXONOMY ) );
		$shown    = sanitize_key( self::filter( self::SHOWN ) );

		echo '<label class="screen-reader-text" for="bsp-filter-category">' . esc_html__( 'Filter by category', 'evo-support' ) . '</label>';
		wp_dropdown_categories(
			array(
				'taxonomy'        => Evo_Support_Knowledge::TAXONOMY,
				'name'            => Evo_Support_Knowledge::TAXONOMY,
				'id'              => 'bsp-filter-category',
				'show_option_all' => __( 'All categories', 'evo-support' ),
				'value_field'     => 'slug',
				'selected'        => $category,
				'hide_empty'      => false,
				'hierarchical'    => true,
				'class'           => 'bsp-filter',
			)
		);

		echo '<label class="screen-reader-text" for="bsp-filter-shown">' . esc_html__( 'Filter by who sees it', 'evo-support' ) . '</label>';
		echo '<select name="' . esc_attr( self::SHOWN ) . '" id="bsp-filter-shown" class="bsp-filter">';
		foreach (
			array(
				''          => __( 'Shown to anyone', 'evo-support' ),
				'public'    => __( 'Public', 'evo-support' ),
				'assistant' => __( 'Only the assistant', 'evo-support' ),
			) as $value => $label
		) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $shown, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';

		$bases = array_values( array_filter( array_map( array( 'Evo_Support_Knowledge_Bases', 'get' ), Evo_Support_Knowledge_Sources::article_bases() ) ) );
		if ( count( $bases ) > 1 ) {
			$picked = absint( self::filter( self::BASE ) );
			echo '<label class="screen-reader-text" for="bsp-filter-base">' . esc_html__( 'Filter by knowledge base', 'evo-support' ) . '</label>';
			echo '<select name="' . esc_attr( self::BASE ) . '" id="bsp-filter-base" class="bsp-filter">';
			echo '<option value="0">' . esc_html__( 'All knowledge bases', 'evo-support' ) . '</option>';
			foreach ( $bases as $base ) {
				echo '<option value="' . esc_attr( (string) $base['id'] ) . '"' . selected( $picked, (int) $base['id'], false ) . '>' . esc_html( 'private' === $base['purpose'] ? sprintf( /* translators: %s: a knowledge base */ __( '%s, private', 'evo-support' ), $base['name'] ) : $base['name'] ) . '</option>';
			}
			echo '</select>';
		}
	}

	public static function query_vars( $vars ): array {
		$vars = (array) $vars;
		if ( is_admin() ) {
			$vars[] = self::SHOWN;
			$vars[] = self::BASE;
		}

		return $vars;
	}

	private static function filter( string $name, $query = null ): string {
		$value = $query instanceof WP_Query ? $query->get( $name ) : get_query_var( $name );

		return is_scalar( $value ) ? wp_unslash( (string) $value ) : '';
	}

	public static function no_months( $disable, $post_type = '' ): bool {
		return Evo_Support_Knowledge::POST_TYPE === $post_type ? true : (bool) $disable;
	}

	public static function admin_bar( $bar ): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $bar instanceof WP_Admin_Bar || ! $screen || Evo_Support_Knowledge::POST_TYPE !== $screen->post_type || 'edit' !== $screen->base ) {
			return;
		}

		$node = $bar->get_node( 'archive' );
		if ( $node && ! Evo_Support_Knowledge::help_on() ) {
			$bar->remove_node( 'archive' );
		} elseif ( $node ) {
			$bar->add_node(
				array(
					'id'    => 'archive',
					'title' => __( 'View the help center', 'evo-support' ),
					'href'  => Evo_Support_Knowledge::help_url(),
				)
			);
		}
	}

	public static function list_query( $query ): void {
		global $pagenow;

		if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query instanceof WP_Query || ! $query->is_main_query() || Evo_Support_Knowledge::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}

		$shown = sanitize_key( self::filter( self::SHOWN, $query ) );

		if ( 'assistant' === $shown ) {
			$query->set(
				'meta_query',
				array(
					array(
						'key'   => Evo_Support_Knowledge::AUDIENCE,
						'value' => 'assistant',
					),
				)
			);
		} elseif ( 'public' === $shown ) {
			$query->set( 'meta_query', Evo_Support_Knowledge::with_public_clause( array() ) );
		}

		$base = absint( self::filter( self::BASE, $query ) );
		if ( $base > 0 ) {
			$query->set(
				'tax_query',
				array(
					array(
						'taxonomy' => Evo_Support_Knowledge_Bases::TAXONOMY,
						'terms'    => $base,
					),
				)
			);
		}
	}

	public static function cards( $views ) {
		echo '<div id="evo-support-articles" class="bsp-articles-cards"></div>';

		return $views;
	}

	public static function trashed( $post_id ): void {
		$user = get_current_user_id();

		if ( $user > 0 && Evo_Support_Knowledge::POST_TYPE === get_post_type( (int) $post_id ) ) {
			set_transient( self::TRASHED . $user, (int) $post_id, MINUTE_IN_SECONDS );
		}
	}

	public static function drafted( int $post_id ): void {
		$user = get_current_user_id();

		if ( $user > 0 && $post_id > 0 ) {
			set_transient( self::DRAFTED . $user, $post_id, MINUTE_IN_SECONDS );
		}
	}

	private static function trashed_title(): string {
		$user = get_current_user_id();
		$post = $user > 0 ? get_post( absint( get_transient( self::TRASHED . $user ) ) ) : null;

		if ( ! $post instanceof WP_Post || Evo_Support_Knowledge::POST_TYPE !== $post->post_type || 'trash' !== $post->post_status || ! current_user_can( 'edit_post', $post->ID ) ) {
			return '';
		}

		return esc_html( html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) );
	}

	public static function bulk_messages( $messages, $counts ) {
		$counts = (array) $counts;
		$title  = 1 === (int) ( $counts['trashed'] ?? 0 ) ? str_replace( '%', '%%', self::trashed_title() ) : '';

		$messages[ Evo_Support_Knowledge::POST_TYPE ] = array(
			/* translators: %s: how many articles */
			'updated'   => _n( '%s article updated.', '%s articles updated.', (int) ( $counts['updated'] ?? 0 ), 'evo-support' ),
			/* translators: %s: how many articles */
			'locked'    => _n( '%s article not updated, somebody is editing it.', '%s articles not updated, somebody is editing them.', (int) ( $counts['locked'] ?? 0 ), 'evo-support' ),
			/* translators: %s: how many articles */
			'deleted'   => _n( '%s article permanently deleted.', '%s articles permanently deleted.', (int) ( $counts['deleted'] ?? 0 ), 'evo-support' ),
			'trashed'   => 1 === (int) ( $counts['trashed'] ?? 0 ) && '' !== $title
				/* translators: %s: the article's title */
				? sprintf( __( '“%s” moved to the Trash.', 'evo-support' ), $title )
				/* translators: %s: how many articles */
				: _n( '%s article moved to the Trash.', '%s articles moved to the Trash.', (int) ( $counts['trashed'] ?? 0 ), 'evo-support' ),
			/* translators: %s: how many articles */
			'untrashed' => _n( '%s article restored from the Trash.', '%s articles restored from the Trash.', (int) ( $counts['untrashed'] ?? 0 ), 'evo-support' ),
		);

		return $messages;
	}

	public static function messages( $messages ) {
		$messages[ Evo_Support_Knowledge::POST_TYPE ] = array(
			0  => '',
			1  => __( 'Article updated.', 'evo-support' ),
			2  => __( 'Article updated.', 'evo-support' ),
			3  => __( 'Article updated.', 'evo-support' ),
			4  => __( 'Article updated.', 'evo-support' ),
			5  => __( 'Article restored to an earlier version.', 'evo-support' ),
			6  => __( 'Article published.', 'evo-support' ),
			7  => __( 'Article saved.', 'evo-support' ),
			8  => __( 'Article submitted.', 'evo-support' ),
			9  => __( 'Article scheduled.', 'evo-support' ),
			10 => __( 'Article draft updated.', 'evo-support' ),
		);

		return $messages;
	}

	public static function help_address(): string {
		return (string) preg_replace( '#^https?://#', '', Evo_Support_Knowledge::help_url() );
	}

	public static function enqueue( $hook_suffix ): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( 'edit.php' !== $hook_suffix || ! $screen || Evo_Support_Knowledge::POST_TYPE !== $screen->post_type ) {
			if ( $screen && Evo_Support_Knowledge::TAXONOMY === $screen->taxonomy ) {
				self::style( 'articles' );
			}
			return;
		}

		if ( function_exists( 'wordplus_sdk_ui_enqueue' ) ) {
			wordplus_sdk_ui_enqueue();
		}
		self::style( 'articles' );

		$script = Evo_Support_Admin::asset( 'articles.js' );
		if ( ! is_file( EVO_SUPPORT_DIR . $script ) ) {
			return;
		}

		wp_enqueue_script( self::ARTICLES, EVO_SUPPORT_URL . $script, array_merge( wp_script_is( 'wordplus-ui', 'registered' ) ? array( 'wordplus-ui' ) : array(), array( 'wp-element', 'wp-i18n' ) ), Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $script ), true );
		wp_add_inline_script( self::ARTICLES, 'window.evoSupportArticles = ' . wp_json_encode( self::articles_data() ) . ';', 'before' );
	}

	private static function style( string $name ): void {
		$style = Evo_Support_Admin::asset( $name . '.css' );

		if ( is_file( EVO_SUPPORT_DIR . $style ) ) {
			wp_enqueue_style( 'evo-support-' . $name, EVO_SUPPORT_URL . $style, wp_style_is( 'wordplus-ui', 'registered' ) ? array( 'wordplus-ui' ) : array(), Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $style ) );
		}
	}

	public static function articles_data(): array {
		$total = count(
			get_posts(
				array(
					'post_type'              => Evo_Support_Knowledge::POST_TYPE,
					'post_status'            => 'any',
					'numberposts'            => 1,
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					Evo_Support_Knowledge::ALL => true,
				)
			)
		);

		$answers = Evo_Support_Knowledge_Feedback::answers();
		$ids     = array_values( array_unique( wp_list_pluck( $answers, 'article' ) ) );
		$stats   = Evo_Support_Knowledge_Feedback::counts( $ids );
		$titles  = array();
		foreach ( $ids as $id ) {
			$titles[ $id ] = array(
				'title'   => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
				'yes'     => $stats[ $id ]['yes'] ?? 0,
				'no'      => $stats[ $id ]['no'] ?? 0,
				'editUrl' => (string) get_edit_post_link( $id, 'raw' ),
			);
		}

		$user    = get_current_user_id();
		$drafted = $user > 0 ? get_post( absint( get_transient( self::DRAFTED . $user ) ) ) : null;
		if ( $user > 0 ) {
			delete_transient( self::DRAFTED . $user );
		}

		return array(
			'restUrl'  => esc_url_raw( rest_url( Evo_Support_Rest::NS . '/' ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'nonceUrl' => admin_url( 'admin-ajax.php?action=rest-nonce' ),
			'help'     => self::help_address(),
			'helpUrl'  => Evo_Support_Knowledge::help_url(),
			'newUrl'   => admin_url( 'post-new.php?post_type=' . Evo_Support_Knowledge::POST_TYPE ),
			'empty'    => 0 === $total,
			'searches' => 0 === $total ? array() : Evo_Support_Knowledge_Feedback::searches(),
			'answers'  => $answers,
			'articles' => (object) $titles,
			'drafted'  => $drafted instanceof WP_Post && Evo_Support_Knowledge::POST_TYPE === $drafted->post_type && current_user_can( 'edit_post', $drafted->ID ) ? array(
				'id'      => (int) $drafted->ID,
				'title'   => html_entity_decode( get_the_title( $drafted ), ENT_QUOTES, 'UTF-8' ),
				'query'   => (string) get_post_meta( $drafted->ID, Evo_Support_Knowledge::FROM_SEARCH, true ),
				'editUrl' => (string) get_edit_post_link( $drafted->ID, 'raw' ),
			) : null,
		);
	}

	public static function editor_assets(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$post   = get_post();
		$script = Evo_Support_Admin::asset( 'editor.js' );

		if ( ! $screen || Evo_Support_Knowledge::POST_TYPE !== $screen->post_type || ! $post instanceof WP_Post || ! is_file( EVO_SUPPORT_DIR . $script ) ) {
			return;
		}

		if ( class_exists( 'WordPlus_SDK_UI' ) ) {
			WordPlus_SDK_UI::register();
		}
		self::style( 'editor' );
		wp_enqueue_script(
			self::EDITOR,
			EVO_SUPPORT_URL . $script,
			array( 'wp-plugins', 'wp-edit-post', 'wp-editor', 'wp-data', 'wp-components', 'wp-element', 'wp-i18n', 'wp-hooks', 'wp-block-editor', 'wp-compose' ),
			Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $script ),
			true
		);
		wp_add_inline_script(
			self::EDITOR,
			'window.evoSupportEditor = ' . wp_json_encode(
				array(
					'restUrl'  => esc_url_raw( rest_url( Evo_Support_Rest::NS . '/' ) ),
					'nonce'    => wp_create_nonce( 'wp_rest' ),
					'nonceUrl' => admin_url( 'admin-ajax.php?action=rest-nonce' ),
					'postType' => Evo_Support_Knowledge::POST_TYPE,
					'taxonomy' => Evo_Support_Knowledge::TAXONOMY,
					'websites' => array( Evo_Support_Mail::site_name() ),
					'help'     => self::help_address(),
					'altGroup' => self::alt_group(),
					'article'  => self::editor_data( $post ),
				)
			) . ';',
			'before'
		);
	}

	public static function alt_group(): string {
		return version_compare( (string) get_bloginfo( 'version' ), '7.0-alpha', '>=' ) ? 'content' : 'default';
	}

	public static function editor_data( WP_Post $post ): array {
		$counts = Evo_Support_Knowledge_Feedback::counts( array( (int) $post->ID ) )[ (int) $post->ID ];
		$read   = (string) get_post_meta( $post->ID, Evo_Support_Knowledge::READ, true );
		$public = Evo_Support_Knowledge::is_public( $post );

		return array(
			'id'       => (int) $post->ID,
			'status'   => (string) $post->post_status,
			'audience' => Evo_Support_Knowledge::audience( $post ),
			'yes'      => $counts['yes'],
			'no'       => $counts['no'],
			'quoted'   => $counts['quoted'],
			'quotedOn' => self::quoted_on( (int) $post->ID ),
			'views'    =>Evo_Support_Knowledge_Feedback::views( (int) $post->ID ),
			'read'     => '' !== $read ? Evo_Support_Time::ms( $read ) : 0,
			'readText' => '' !== $read ? Evo_Support_Knowledge_Feedback::day( $read ) : '',
			'modified' => Evo_Support_Time::ms( $post->post_modified_gmt ),
			'link'     => $public ? (string) preg_replace( '#^https?://#', '', (string) get_permalink( $post ) ) : '',
			'missing'  => Evo_Support_Knowledge_Feedback::answers( (int) $post->ID ),
			'bases'    => count( Evo_Support_Knowledge_Sources::article_bases() ) < 2 ? array() : self::editor_bases(),
			'private'  => ! empty( Evo_Support_Knowledge_Bases::of_article( (int) $post->ID ) ) && ! $public && Evo_Support_Knowledge::is_open( $post ),
			'site'     => Evo_Support_Mail::site_name(),
		);
	}

	private static function quoted_on( int $article ): array {
		if ( ! class_exists( 'Evo_Support_Websites' ) || ! Evo_Support_Websites::many() ) {
			return array();
		}

		$out = array();
		foreach ( Evo_Support_Knowledge_Feedback::quoted_on( $article ) as $website => $count ) {
			$out[] = array(
				'name'  => Evo_Support_Websites::name_of( (string) $website ),
				'count' => (int) $count,
			);
		}

		return $out;
	}

	private static function editor_bases(): array {
		$many = class_exists( 'Evo_Support_Websites' ) && Evo_Support_Websites::many();

		return array_map(
			static function ( $base ) use ( $many ) {
				$using    = Evo_Support_Departments::with_base( (int) $base['id'] );
				$websites = array();
				foreach ( $many ? $using : array() as $department ) {
					foreach ( Evo_Support_Offers::websites_of( (int) $department['id'] ) as $website ) {
						$websites[ $website ] = Evo_Support_Websites::name_of( $website );
					}
				}

				return array(
					'id'          => (int) $base['id'],
					'name'        => (string) $base['name'],
					'color'       => (string) $base['color'],
					'departments' => array_values( array_column( $using, 'name' ) ),
					'websites'    => array_values( $websites ),
					'purpose'     => (string) $base['purpose'],
				);
			},
			array_values( array_filter( array_map( array( 'Evo_Support_Knowledge_Bases', 'get' ), Evo_Support_Knowledge_Sources::article_bases() ) ) )
		);
	}

	public static function admin_data( $data, $screen ) {
		if ( 'settings' === $screen && current_user_can( Evo_Support_Team::MANAGE ) ) {
			$data['knowledge'] = self::settings_data();
		}

		return $data;
	}

	public static function bases_data(): array {
		return array(
			'bases' => array_values( array_filter( array_map( array( __CLASS__, 'base_data' ), Evo_Support_Knowledge_Bases::ids() ) ) ),
		);
	}

	public static function base_data( int $id ): ?array {
		$base = Evo_Support_Knowledge_Bases::get( $id );
		if ( null === $base ) {
			return null;
		}

		$using      = Evo_Support_Departments::with_base( $id );
		$websites   = array();
		$assistants = array();
		foreach ( $using as $department ) {
			foreach ( Evo_Support_Offers::websites_of( (int) $department['id'] ) as $website ) {
				$websites[ (string) $website ] = array(
					'id'   => (string) $website,
					'name' => class_exists( 'Evo_Support_Websites' ) ? Evo_Support_Websites::name_of( (string) $website ) : (string) $website,
				);
			}
			$bot = Evo_Support_Assistants::of_department( (int) $department['id'] );
			if ( $bot ) {
				$assistants[ (int) $bot['id'] ] = array(
					'id'   => (int) $bot['id'],
					'name' => (string) $bot['name'],
				);
			}
		}

		$sources = Evo_Support_Knowledge_Sources::present_base( $id );
		$order   = array( 'failed', 'key', 'reading', 'empty', 'live', 'ok' );
		$status  = 'ok';
		foreach ( $sources as $source ) {
			if ( array_search( $source['status'], $order, true ) < array_search( $status, $order, true ) ) {
				$status = (string) $source['status'];
			}
		}

		return array_merge(
			$base,
			array(
				'status'      => $status,
				'sources'     => $sources,
				'public'      => Evo_Support_Knowledge_Sources::public_count( $id ),
				'departments' => array_map(
					static function ( $department ) {
						return array(
							'id'    => (int) $department['id'],
							'name'  => (string) $department['name'],
							'color' => (string) $department['color'],
						);
					},
					$using
				),
				'assistants'  => array_values( $assistants ),
				'websites'    => array_values( $websites ),
				'url'         => in_array( $id, Evo_Support_Knowledge_Bases::visible( 'help' ), true ) ? Evo_Support_Knowledge_Bases::url( $base ) : '',
			)
		);
	}

	public static function settings_data(): array {
		$type  = Evo_Support_Knowledge::POST_TYPE;
		$terms = get_terms(
			array(
				'taxonomy'   => Evo_Support_Knowledge::TAXONOMY,
				'hide_empty' => false,
			)
		);
		$posts = get_posts(
			array(
				'post_type'        => $type,
				'post_status'      => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page'   => 200,
				'no_found_rows'    => true,
				'orderby'          => 'date',
				'order'            => 'DESC',
			)
		);
		$stats = Evo_Support_Knowledge_Feedback::counts( wp_list_pluck( $posts, 'ID' ) );
		$list  = admin_url( 'edit.php?post_type=' . $type );

		$articles = array();
		foreach ( $posts as $post ) {
			$counts     = $stats[ (int) $post->ID ];
			$category   = Evo_Support_Help_Centre::category_of( $post );
			$public     = 'public' === Evo_Support_Knowledge::audience( $post );
			$votes      = $counts['yes'] + $counts['no'];
			$articles[] = array(
				'id'         => (int) $post->ID,
				'title'      => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
				'category'   => $category ? html_entity_decode( $category->name, ENT_QUOTES, 'UTF-8' ) : '',
				'public'     => $public,
				'status'     => (string) $post->post_status,
				'views'      => Evo_Support_Knowledge_Feedback::views( (int) $post->ID ),
				'helpful'    => $public && $votes > 0 ? (int) round( $counts['yes'] * 100 / $votes ) : null,
				'quoted'     => $counts['quoted'],
				'missing'    => $counts['missing'],
				'editUrl'    => (string) get_edit_post_link( $post->ID, 'raw' ),
				'missingUrl' => add_query_arg( 'evo_support_missing', (int) $post->ID, $list ),
			);
		}

		$categories = array();
		foreach ( get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
			)
		) as $term ) {
			if ( $term instanceof WP_Term ) {
				$categories[] = array(
					'value' => (int) $term->term_id,
					'label' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
				);
			}
		}

		return array(
			'bases'          => self::bases_data()['bases'],
			'proposals'      => Evo_Support_Knowledge_Proposals::list(),
			'websites'       => array_map(
				static function ( $website ) {
					return array(
						'value' => $website['id'],
						'label' => $website['name'],
					);
				},
				Evo_Support_Websites::allowed() ? Evo_Support_Websites::names() : array( Evo_Support_Websites::names()[0] )
			),
			'helpUrl'        => Evo_Support_Knowledge::help_url(),
			'help'           => self::help_address(),
			'categories'     => array_map(
				static function ( $term ) {
					return html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
				},
				is_array( $terms ) ? Evo_Support_Help_Centre::ordered( $terms ) : array()
			),
			'categoriesUrl'  => admin_url( self::categories_slug() ),
			'articlesUrl'    => $list,
			'newUrl'         => admin_url( 'post-new.php?post_type=' . $type ),
			'articles'       => $articles,
			'articlesOn'     => array(
				'on'   => Evo_Support_Knowledge::articles_on(),
				'kept' => Evo_Support_Knowledge_Sources::kept_articles(),
			),
			'helpOn'         => Evo_Support_Knowledge::help_on(),
			'tabOn'          => Evo_Support_Knowledge::tab_on(),
			'sources'        => Evo_Support_Knowledge_Sources::present_all(),
			'inNone'         => array_map( array( 'Evo_Support_Knowledge_Sources', 'present' ), Evo_Support_Knowledge_Sources::in_none() ),
			'postCategories' => $categories,
			'postTypes'      => self::post_types(),
			'products'       => class_exists( 'WooCommerce' ),
		);
	}

	private static function post_types(): array {
		$out = array();

		foreach ( Evo_Support_Knowledge_Sources::post_types() as $type => $about ) {
			$terms = '' === $about['taxonomy'] ? array() : get_terms(
				array(
					'taxonomy'   => $about['taxonomy'],
					'hide_empty' => false,
					'number'     => 200,
				)
			);
			$out[] = array(
				'value'      => $type,
				'label'      => $about['label'],
				'categories' => array_values(
					array_map(
						static function ( $term ) {
							return array(
								'value' => (int) $term->term_id,
								'label' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
							);
						},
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

		return $out;
	}

	public static function order_field(): void {
		echo '<div class="form-field term-order-wrap"><label for="bsp-term-order">' . esc_html__( 'Order', 'evo-support' ) . '</label>';
		echo '<input type="number" name="' . esc_attr( Evo_Support_Knowledge::ORDER ) . '" id="bsp-term-order" value="0" step="1">';
		echo '<p>' . esc_html__( 'Lower numbers come first in the help center.', 'evo-support' ) . '</p></div>';
	}

	public static function order_row( $term ): void {
		$order = $term instanceof WP_Term ? (int) get_term_meta( $term->term_id, Evo_Support_Knowledge::ORDER, true ) : 0;

		echo '<tr class="form-field term-order-wrap"><th scope="row"><label for="bsp-term-order">' . esc_html__( 'Order', 'evo-support' ) . '</label></th>';
		echo '<td><input type="number" name="' . esc_attr( Evo_Support_Knowledge::ORDER ) . '" id="bsp-term-order" value="' . esc_attr( (string) $order ) . '" step="1">';
		echo '<p class="description">' . esc_html__( 'Lower numbers come first in the help center.', 'evo-support' ) . '</p></td></tr>';
	}

	public static function save_order( $term_id ): void {
		$term_id = (int) $term_id;
		$nonced  = ( isset( $_POST['_wpnonce_add-tag'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce_add-tag'] ) ), 'add-tag' ) )
			|| ( isset( $_POST['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'update-tag_' . $term_id ) );
		if ( ! $nonced || ! isset( $_POST[ Evo_Support_Knowledge::ORDER ] ) || ! current_user_can( Evo_Support_Team::CAPABILITY ) ) {
			return;
		}

		update_term_meta( $term_id, Evo_Support_Knowledge::ORDER, (int) sanitize_text_field( wp_unslash( $_POST[ Evo_Support_Knowledge::ORDER ] ) ) );
	}
}
