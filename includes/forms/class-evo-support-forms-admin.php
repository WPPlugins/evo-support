<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Forms_Admin {

	const ASKED = array( 'never', 'outside', 'always' );

	const NOT_BEFORE = array( 'files', 'page' );

	public static function init(): void {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 5 );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 25, 2 );
		add_filter( 'wordplus_forms_check', array( __CLASS__, 'check' ), 10, 3 );
		add_filter( 'wordplus_forms_check_extras', array( __CLASS__, 'extras' ), 10, 3 );
	}

	public static function can(): bool {
		return current_user_can( Evo_Support_Team::MANAGE );
	}

	public static function enqueue( $hook_suffix ): void {
		$part = Evo_Support_Forms_Part::part();
		if ( ! $part || 'settings' !== Evo_Support_Admin::screen( (string) $hook_suffix ) || ! self::can() ) {
			return;
		}

		$part->enqueue_admin();
	}

	public static function admin_data( $data, $screen ): array {
		$data = (array) $data;
		$part = Evo_Support_Forms_Part::part();

		if ( 'settings' !== $screen || ! $part || ! self::can() ) {
			return $data;
		}

		self::seed_before();
		$data['formsAdmin'] = self::options();

		return $data;
	}

	public static function seed_before(): void {
		$part = Evo_Support_Forms_Part::part();
		if ( ! $part || null !== $part->get( Evo_Support_Forms_Part::OWNER, Evo_Support_Forms::BEFORE ) ) {
			return;
		}

		$part->put( Evo_Support_Forms_Part::OWNER, Evo_Support_Forms_Part::before_to_part( Evo_Support_Forms::before_form() ) );
	}

	public static function options(): array {
		$part   = Evo_Support_Forms_Part::part();
		$forms  = $part ? (array) $part->all( Evo_Support_Forms_Part::OWNER ) : array();
		$placed = array();
		$pages  = array();

		foreach ( $forms as $form ) {
			$key = (string) ( $form['key'] ?? '' );
			if ( '' === $key ) {
				continue;
			}
			$on    = Evo_Support_Forms::BEFORE === $key ? array() : Evo_Support_Forms::pages_of( $key );
			$words = Evo_Support_Forms::BEFORE === $key ? self::asked_words( self::asked_of( $form ) ) : self::placed_words( $on );
			if ( '' !== $words ) {
				$placed[ $key ] = $words;
			}
			if ( ! empty( $on ) ) {
				$pages[ $key ] = array_map(
					static function ( $page ) {
						return array(
							'title' => (string) $page['title'],
							'url'   => (string) $page['url'],
						);
					},
					$on
				);
			}
		}

		return array(
			'owner'        => Evo_Support_Forms_Part::OWNER,
			'rest'         => array(
				'root'  => esc_url_raw( rest_url() ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
			),
			'kinds'        => self::kinds(),
			'targets'      => self::targets(),
			'integrations' => array_values( array_map( 'strval', array_keys( Evo_Support_Integrations::all() ) ) ),
			'becomes'      => array( 'ticket', 'chat', 'note' ),
			'words'        => array(
				'name'           => __( 'Evo Support', 'evo-support' ),
				'placed'         => (object) $placed,
				'becomes'        => (object) array( Evo_Support_Forms::BEFORE => __( 'Opens the chat, in the department its rules choose', 'evo-support' ) ),
				'entryLink'      => admin_url( 'admin.php?page=' . Evo_Support_Admin::MENU ) . '#chat={id}',
				'entryLinkLabel' => __( 'Open the ticket', 'evo-support' ),
				'notifications'  => __( 'By Settings, Notifications, as every new ticket', 'evo-support' ),
				'panelTab'       => __( 'A tab of the chat panel for visitors of these departments. None ticked offers it to every one', 'evo-support' ),
			),
			'before'       => self::before_state(),
			'pages'        => (object) $pages,
			'shortcode'    => '[' . Evo_Support_Form_Page::SHORTCODE . ' id="{key}"]',
			'look'         => array( 'color' => (string) Evo_Support_Settings::get( 'color' ) ),
			'elsewhere'    => Evo_Support_Form_Embed::elsewhere(),
			'spamPanel'    => current_user_can( 'manage_options' ) && function_exists( 'wordplus_captcha' ) && wordplus_captcha(),
		);
	}

	public static function kinds(): array {
		$out = array();

		foreach ( Evo_Support_Integrations::fields() as $kind => $field ) {
			$integration = (string) ( $field['integration'] ?? '' );
			$group       = Evo_Support_Integrations::get( $integration );
			$one         = array(
				'kind'       => (string) $kind,
				'label'      => (string) ( '' !== (string) $field['badge'] ? $field['badge'] : $field['label'] ),
				'icon'       => 'order' === $kind ? '#' : '▦',
				'group'      => '' !== $integration ? $integration : 'integrations',
				'groupLabel' => sprintf(
					/* translators: %s: an integration, such as WooCommerce. */
					__( 'From %s', 'evo-support' ),
					(string) ( $group['title'] ?? $integration )
				),
				'keywords'   => (string) $field['label'],
				'parts'      => array(),
			);

			if ( 'order' === $kind ) {
				$one['parts']  = self::order_parts();
				$one['starts'] = array(
					'label'       => __( 'Order number', 'evo-support' ),
					'placeholder' => __( 'For example #1094', 'evo-support' ),
				);
				$one['drawn'] = array(
					'kind'    => 'one',
					'shown'   => 'list',
					'options' => array(
						array(
							'value' => 'KB-1094',
							'label' => 'KB-1094',
							'hint'  => __( '12 November, Moka pot 6 cups and Guji beans 250 g, €64.90', 'evo-support' ),
						),
						array(
							'value' => 'KB-1061',
							'label' => 'KB-1061',
							'hint'  => __( '28 October, Kettle Pro 1.7 litres, €129.00', 'evo-support' ),
						),
						array(
							'value' => 'another',
							'label' => _x( 'Another order, I will type its number', 'Form field of an order: the answer that opens a line for its number', 'evo-support' ),
						),
					),
					'help'    => __( 'Your orders of the last 90 days, as you are signed in.', 'evo-support' ),
				);
			}
			if ( 'product' === $kind ) {
				$one['starts'] = array( 'label' => __( 'Which product', 'evo-support' ) );
				$one['drawn']  = array(
					'kind'        => 'text',
					'placeholder' => __( 'Start typing its name', 'evo-support' ),
					'help'        => __( 'The products of the store are offered as it is typed.', 'evo-support' ),
				);
			}

			$out[] = $one;
		}

		return $out;
	}

	public static function order_parts(): array {
		$states = array();
		if ( function_exists( 'wc_get_order_statuses' ) ) {
			foreach ( (array) wc_get_order_statuses() as $value => $label ) {
				$states[] = array(
					'value' => (string) preg_replace( '/^wc-/', '', (string) $value ),
					'label' => (string) $label,
				);
			}
		}

		return array(
			array(
				'part'  => 'total',
				'label' => __( 'Its total', 'evo-support' ),
				'kind'  => 'number',
			),
			array(
				'part'    => 'state',
				'label'   => __( 'Its state', 'evo-support' ),
				'kind'    => 'one',
				'options' => $states,
			),
			array(
				'part'  => 'products',
				'label' => __( 'Its products', 'evo-support' ),
				'kind'  => 'text',
			),
		);
	}

	public static function targets(): array {
		$departments = array();
		if ( class_exists( 'Evo_Support_Departments' ) && ! Evo_Support_Departments::one() ) {
			foreach ( Evo_Support_Departments::all() as $department ) {
				$departments[] = array(
					'id'    => (int) $department['id'],
					'name'  => (string) $department['name'],
					'color' => (string) ( $department['color'] ?? '' ),
				);
			}
		}

		$members = array();
		foreach ( Evo_Support_Team::members() as $user_id ) {
			$member    = Evo_Support_Team::present( (int) $user_id );
			$members[] = array(
				'id'   => (int) $member['id'],
				'name' => (string) $member['name'],
			);
		}

		$websites = array();
		if ( Evo_Support_Websites::many() ) {
			foreach ( Evo_Support_Websites::names( true ) as $website ) {
				$websites[] = array_merge(
					array(
						'id'    => (string) $website['id'],
						'name'  => (string) $website['name'],
						'color' => (string) $website['color'],
						'short' => (string) $website['tag'],
					),
					empty( $website['gone'] ) ? array() : array( 'gone' => true )
				);
			}
		}

		$names      = array(
			'normal' => _x( 'Normal', 'A priority of a ticket', 'evo-support' ),
			'high'   => _x( 'High', 'A priority of a ticket', 'evo-support' ),
			'urgent' => _x( 'Urgent', 'A priority of a ticket', 'evo-support' ),
		);
		$priorities = array();
		foreach ( Evo_Support_Tickets::PRIORITIES as $priority ) {
			$priorities[] = array(
				'id'   => (string) $priority,
				'name' => (string) ( $names[ $priority ] ?? $priority ),
			);
		}

		return array(
			'departments' => $departments,
			'members'     => $members,
			'websites'    => $websites,
			'priorities'  => $priorities,
		);
	}

	public static function placed_words( array $pages ): string {
		if ( empty( $pages ) ) {
			return '';
		}

		$first = (string) $pages[0]['title'];
		$more  = count( $pages ) - 1;

		return $more > 0
			/* translators: 1: a page, 2: how many other pages. */
			? sprintf( _n( 'On %1$s and %2$d more page', 'On %1$s and %2$d more pages', $more, 'evo-support' ), $first, $more )
			/* translators: %s: a page. */
			: sprintf( __( 'On %s', 'evo-support' ), $first );
	}

	public static function asked_of( array $form ): string {
		$extras = (array) json_decode( (string) wp_json_encode( $form['extras'] ?? array() ), true );
		$asked  = (string) ( $extras[ Evo_Support_Forms_Part::OWNER ]['asked'] ?? 'never' );

		return in_array( $asked, self::ASKED, true ) ? $asked : 'never';
	}

	public static function asked_words( string $asked ): string {
		if ( 'always' === $asked ) {
			return __( 'Asked before every chat', 'evo-support' );
		}
		if ( 'outside' === $asked ) {
			return __( 'Asked before a chat outside office hours', 'evo-support' );
		}

		return __( 'Not asked, the chat starts at once', 'evo-support' );
	}

	public static function before_state(): array {
		$form = Evo_Support_Forms::before();
		$more = 0;

		foreach ( (array) ( $form['fields'] ?? array() ) as $field ) {
			if ( ! in_array( (string) ( $field['kind'] ?? '' ), array( 'name', 'email', 'heading', 'textblock', 'divider', 'hidden', 'page', 'files' ), true ) ) {
				++$more;
			}
		}

		return array(
			'asked' => $form ? self::asked_of( $form ) : 'never',
			'more'  => $more,
		);
	}

	public static function check( $result, $form, $owner ): array {
		$result = (array) $result;
		if ( Evo_Support_Forms_Part::OWNER !== $owner || Evo_Support_Forms::BEFORE !== (string) ( $form['key'] ?? '' ) ) {
			return $result;
		}

		$errors = (array) ( $result['errors'] ?? array() );
		foreach ( (array) ( $form['fields'] ?? array() ) as $field ) {
			$kind = (string) ( $field['kind'] ?? '' );
			if ( in_array( $kind, self::NOT_BEFORE, true ) ) {
				$errors[] = array(
					'code'    => 'before_kind',
					'field'   => (string) ( $field['id'] ?? '' ),
					'message' => 'page' === $kind
						? __( 'Before a chat is one step: take the page break away', 'evo-support' )
						: __( 'Before a chat asks no files: they go in the chat itself', 'evo-support' ),
				);
			}
		}
		$result['errors'] = $errors;

		return $result;
	}

	public static function extras( $extras, $form, $owner ): array {
		$extras = (array) $extras;
		if ( Evo_Support_Forms_Part::OWNER !== $owner || ! isset( $extras[ Evo_Support_Forms_Part::OWNER ] ) || ! is_array( $extras[ Evo_Support_Forms_Part::OWNER ] ) ) {
			return $extras;
		}

		$mine = $extras[ Evo_Support_Forms_Part::OWNER ];
		if ( array_key_exists( 'known', $mine ) ) {
			if ( Evo_Support_Forms::BEFORE === (string) ( is_array( $form ) ? ( $form['key'] ?? '' ) : '' ) ) {
				$mine['known'] = 'ask' === (string) $mine['known'] ? 'ask' : 'skip';
			} else {
				unset( $mine['known'] );
			}
		}
		if ( array_key_exists( 'asked', $mine ) ) {
			$before = Evo_Support_Forms::BEFORE === (string) ( is_array( $form ) ? ( $form['key'] ?? '' ) : '' );
			if ( $before && in_array( (string) $mine['asked'], self::ASKED, true ) ) {
				$mine['asked'] = (string) $mine['asked'];
			} elseif ( $before ) {
				$mine['asked'] = 'never';
			} else {
				unset( $mine['asked'] );
			}
		}
		$extras[ Evo_Support_Forms_Part::OWNER ] = $mine;

		return $extras;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Forms_Admin', 'init' ) );
