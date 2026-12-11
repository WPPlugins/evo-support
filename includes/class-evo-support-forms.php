<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Forms {

	const KINDS = array( 'name', 'email', 'line', 'paragraph', 'choice', 'checkboxes', 'number', 'date', 'files', 'consent' );

	const ALWAYS = array( 'name', 'email' );

	const OPENS = array( 'ticket', 'chat' );

	const SUBJECTS = array( 'choice', 'text', 'name' );

	const BEFORE = 'before-a-chat';

	const NOT_BEFORE = array( 'files' );

	const PENDING      = 'evo_support_before_';
	const PENDING_KEEP = DAY_IN_SECONDS;

	const PLACES = 'evo_support_form_places';

	const ASKED = 'evo_support_before_asked';

	const MOST_FORMS   = 50;
	const MOST_FIELDS  = 30;
	const MOST_OPTIONS = 30;

	const MOST_FILES = 10;

	const LABEL  = 120;
	const HELP   = 240;
	const THANKS = 600;
	const WORDS  = 400;

	public static function init(): void {
		add_filter( 'evo_support_ticket_ways', array( __CLASS__, 'ways' ) );
		add_filter( 'evo_support_ticket_fields', array( __CLASS__, 'ticket_fields' ), 10, 2 );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 20, 2 );
		add_action( 'save_post', array( __CLASS__, 'post_saved' ), 10, 2 );
		add_action( 'deleted_post', array( __CLASS__, 'post_gone' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
		add_action( 'wordplus_forms_saved', array( __CLASS__, 'asked_saved' ), 10, 3 );
	}

	public static function uninstall(): void {
		delete_option( self::PLACES );
		delete_option( self::ASKED );
		delete_option( Evo_Support_Panel_Forms::OPTION );
	}

	public static function defaults(): array {
		return array(
			array(
				'key'       => 'contact-us',
				'name'      => __( 'Contact us', 'evo-support' ),
				'fields'    => array(
					self::field( 'name', 'name', __( 'Your name', 'evo-support' ) ),
					self::field( 'email', 'email', __( 'Your email', 'evo-support' ), array( 'help' => __( 'Where the answer goes.', 'evo-support' ) ) ),
					self::field( 'message', 'paragraph', __( 'Your message', 'evo-support' ) ),
					self::field(
						'files',
						'files',
						__( 'Photos or files', 'evo-support' ),
						array(
							'required' => false,
							'most'     => 5,
						)
					),
					self::field( 'consent', 'consent', __( 'Privacy', 'evo-support' ) ),
				),
				'opens'     => 'ticket',
				'subject'   => 'choice',
				'priority'  => 'normal',
				'assigned'  => 0,
				'department' => 0,
				'thanks'    => '',
				'copy'      => false,
				'captcha'   => true,
			),
		);
	}

	public static function field( string $id, string $kind, string $label, array $more = array() ): array {
		return array(
			'id'       => $id,
			'kind'     => $kind,
			'label'    => $label,
			'help'     => (string) ( $more['help'] ?? '' ),
			'required' => (bool) ( $more['required'] ?? true ),
			'options'  => (array) ( $more['options'] ?? array() ),
			'when'     => $more['when'] ?? null,
			'text'     => (string) ( $more['text'] ?? '' ),
			'most'     => (int) ( $more['most'] ?? 0 ),
		);
	}

	public static function all(): array {
		$part = Evo_Support_Forms_Part::part();
		if ( ! $part ) {
			return array();
		}

		$kept = $part->all( Evo_Support_Forms_Part::OWNER );
		if ( empty( $kept ) ) {
			$kept = array();
			foreach ( self::legacy() as $form ) {
				$kept[] = $part->normalize( Evo_Support_Forms_Part::to_part( $form ), Evo_Support_Forms_Part::OWNER );
			}
		}

		return array_values(
			array_filter(
				$kept,
				static function ( $form ) {
					return self::BEFORE !== $form['key'];
				}
			)
		);
	}

	public static function get( string $key ): ?array {
		if ( '' === $key || self::BEFORE === $key ) {
			return null;
		}

		foreach ( self::all() as $form ) {
			if ( (string) $form['key'] === $key ) {
				return $form;
			}
		}

		return null;
	}

	public static function translating(): bool {
		return has_filter( 'wpml_translate_single_string' ) || function_exists( 'pll__' );
	}

	public static function shown( array $form, ?string $lang = null ): array {
		if ( ! self::translating() ) {
			return $form;
		}

		$part = Evo_Support_Forms_Part::part();

		return $part && method_exists( $part, 'translated' ) ? (array) $part->translated( Evo_Support_Forms_Part::OWNER, $form, $lang ) : $form;
	}

	public static function visitor_language(): ?string {
		if ( ! self::translating() ) {
			return null;
		}

		$part = Evo_Support_Forms_Part::part();
		$lang = $part && method_exists( $part, 'visitor_language' ) ? $part->visitor_language() : null;

		return is_string( $lang ) && '' !== $lang ? $lang : null;
	}

	public static function legacy(): array {
		$forms = Evo_Support_Settings::get( 'forms' );

		return is_array( $forms ) ? array_values( array_filter( $forms, 'is_array' ) ) : self::defaults();
	}

	public static function before(): ?array {
		$part = Evo_Support_Forms_Part::part();
		if ( ! $part ) {
			return null;
		}

		$form = $part->get( Evo_Support_Forms_Part::OWNER, self::BEFORE );

		return $form ? $form : $part->normalize( Evo_Support_Forms_Part::before_to_part( self::before_form() ), Evo_Support_Forms_Part::OWNER );
	}

	public static function asked(): string {
		$kept = get_option( self::ASKED, '' );
		if ( in_array( $kept, array( 'never', 'outside', 'always' ), true ) ) {
			return $kept;
		}

		$form   = self::before();
		$extras = $form ? (array) json_decode( (string) wp_json_encode( $form['extras'] ), true ) : array();
		$asked  = (string) ( $extras[ Evo_Support_Forms_Part::OWNER ]['asked'] ?? 'never' );
		$asked  = in_array( $asked, array( 'never', 'outside', 'always' ), true ) ? $asked : 'never';
		if ( $form ) {
			update_option( self::ASKED, $asked, true );
		}

		return $asked;
	}

	public static function asked_saved( $form, $was = null, $owner = '' ): void {
		unset( $was );
		if ( Evo_Support_Forms_Part::OWNER === $owner && self::BEFORE === ( $form['key'] ?? '' ) ) {
			delete_option( self::ASKED );
		}
	}

	public static function before_on(): bool {
		$asked = self::asked();

		return 'always' === $asked || ( 'outside' === $asked && ! Evo_Support_Hours::team_answers() );
	}

	public static function kinds(): array {
		$kinds = array_fill_keys( self::KINDS, '' );

		foreach ( Evo_Support_Integrations::fields() as $kind => $field ) {
			if ( ! isset( $kinds[ $kind ] ) ) {
				$kinds[ $kind ] = (string) $field['integration'];
			}
		}

		return $kinds;
	}

	public static function check( array $forms ): array {
		$out   = array();
		$seen  = array( self::BEFORE => true );
		$kinds = self::kinds();

		foreach ( array_slice( array_values( array_filter( $forms, 'is_array' ) ), 0, self::MOST_FORMS ) as $form ) {
			$name = self::words( $form['name'] ?? '', self::LABEL );
			if ( '' === $name ) {
				$name = __( 'Contact us', 'evo-support' );
			}

			$key = substr( sanitize_key( (string) ( $form['key'] ?? '' ) ), 0, 40 );
			if ( '' === $key || self::BEFORE === $key ) {
				$key = substr( sanitize_title( $name ), 0, 40 );
			}
			$key = '' === $key ? 'form' : $key;
			$base = $key;
			for ( $i = 2; isset( $seen[ $key ] ); $i++ ) {
				$key = substr( $base, 0, 36 ) . '-' . $i;
			}
			$seen[ $key ] = true;

			$assigned = absint( $form['assigned'] ?? 0 );
			if ( $assigned > 0 && ! Evo_Support_Team::is_member( $assigned ) ) {
				$assigned = 0;
			}
			$department = absint( $form['department'] ?? 0 );
			if ( $department > 0 && ( ! class_exists( 'Evo_Support_Departments' ) || null === Evo_Support_Departments::get( $department ) ) ) {
				$department = 0;
			}

			$out[] = array(
				'key'       => $key,
				'name'      => $name,
				'fields'    => self::check_fields( (array) ( $form['fields'] ?? array() ), $kinds ),
				'opens'     => in_array( $form['opens'] ?? '', self::OPENS, true ) ? (string) $form['opens'] : 'ticket',
				'subject'   => in_array( $form['subject'] ?? '', self::SUBJECTS, true ) ? (string) $form['subject'] : 'choice',
				'priority'  => in_array( $form['priority'] ?? '', Evo_Support_Tickets::PRIORITIES, true ) ? (string) $form['priority'] : 'normal',
				'assigned'  => $assigned,
				'department' => $department,
				'thanks'    => mb_substr( sanitize_textarea_field( (string) ( $form['thanks'] ?? '' ) ), 0, self::THANKS ),
				'copy'      => ! empty( $form['copy'] ),
				'captcha'   => array_key_exists( 'captcha', $form ) ? ! empty( $form['captcha'] ) : ! empty( $form['turnstile'] ),
			);
		}

		return $out;
	}

	private static function check_fields( array $fields, array $kinds ): array {
		$always = array();
		$rest   = array();
		$ids    = array();
		$labels = array(
			'name'  => __( 'Your name', 'evo-support' ),
			'email' => __( 'Your email', 'evo-support' ),
		);

		foreach ( $fields as $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}

			$kind = sanitize_key( (string) ( $field['kind'] ?? '' ) );
			if ( ! isset( $kinds[ $kind ] ) || ( in_array( $kind, self::ALWAYS, true ) && isset( $always[ $kind ] ) ) ) {
				continue;
			}

			$id = substr( sanitize_key( (string) ( $field['id'] ?? '' ) ), 0, 40 );
			if ( in_array( $kind, self::ALWAYS, true ) ) {
				$id = $kind;
			} elseif ( '' === $id || isset( $ids[ $id ] ) || in_array( $id, self::ALWAYS, true ) ) {
				$id = 'f' . strtolower( wp_generate_password( 6, false ) );
			}
			$ids[ $id ] = true;

			$label = self::words( $field['label'] ?? '', self::LABEL );
			$kept  = array(
				'id'       => $id,
				'kind'     => $kind,
				'label'    => '' !== $label ? $label : ( $labels[ $kind ] ?? __( 'New question', 'evo-support' ) ),
				'help'     => self::words( $field['help'] ?? '', self::HELP ),
				'required' => in_array( $kind, self::ALWAYS, true ) || ! empty( $field['required'] ),
				'options'  => in_array( $kind, array( 'choice', 'checkboxes' ), true ) ? self::options( $field['options'] ?? array() ) : array(),
				'when'     => $field['when'] ?? null,
				'text'     => 'consent' === $kind ? mb_substr( sanitize_textarea_field( (string) ( $field['text'] ?? '' ) ), 0, self::WORDS ) : '',
				'most'     => 'files' === $kind ? max( 1, min( self::MOST_FILES, (int) ( $field['most'] ?? 5 ) ) ) : 0,
			);

			if ( in_array( $kind, self::ALWAYS, true ) ) {
				$kept['when']    = null;
				$always[ $kind ] = $kept;
			} else {
				$rest[] = $kept;
			}
		}

		foreach ( self::ALWAYS as $kind ) {
			if ( ! isset( $always[ $kind ] ) ) {
				$always[ $kind ] = self::field( $kind, $kind, $labels[ $kind ] );
			}
		}

		$fields = array_merge( array( $always['name'], $always['email'] ), array_slice( $rest, 0, self::MOST_FIELDS - 2 ) );

		$choices = array();
		foreach ( $fields as $index => $field ) {
			$when = is_array( $field['when'] ) ? $field['when'] : null;
			$from = $when ? sanitize_key( (string) ( $when['field'] ?? '' ) ) : '';
			$is   = $when ? trim( sanitize_text_field( (string) ( $when['is'] ?? '' ) ) ) : '';

			$fields[ $index ]['when'] = isset( $choices[ $from ] ) && in_array( $is, $choices[ $from ], true ) ? array(
				'field' => $from,
				'is'    => $is,
			) : null;

			if ( 'choice' === $field['kind'] ) {
				$choices[ $field['id'] ] = $field['options'];
			}
		}

		return $fields;
	}

	private static function options( $options ): array {
		$list = is_array( $options ) ? $options : preg_split( '/\r\n|\r|\n/', (string) $options );
		$out  = array();

		foreach ( (array) $list as $option ) {
			$option = self::words( is_scalar( $option ) ? $option : '', self::LABEL );
			if ( '' !== $option && ! in_array( $option, $out, true ) ) {
				$out[] = $option;
			}
		}

		return array_slice( $out, 0, self::MOST_OPTIONS );
	}

	private static function words( $value, int $length ): string {
		return trim( mb_substr( sanitize_text_field( is_scalar( $value ) ? (string) $value : '' ), 0, $length ) );
	}

	public static function before_defaults(): array {
		return array(
			'on'     => false,
			'fields' => array(
				self::field( 'name', 'name', __( 'Your name', 'evo-support' ) ),
				self::field( 'email', 'email', __( 'Your email', 'evo-support' ) ),
			),
		);
	}

	public static function before_form(): array {
		$kept = Evo_Support_Settings::get( 'beforeForm' );

		return is_array( $kept ) && isset( $kept['fields'] ) ? $kept + self::before_defaults() : self::before_defaults();
	}

	public static function check_before( array $value ): array {
		return array(
			'on'     => ! empty( $value['on'] ),
			'fields' => self::check_fields( (array) ( $value['fields'] ?? array() ), array_diff_key( self::kinds(), array_flip( self::NOT_BEFORE ) ) ),
		);
	}

	public static function before_more(): array {
		return self::before_on() ? self::before_fields() : array();
	}

	public static function before_fields(): array {
		$form = self::before();
		if ( ! $form ) {
			return array();
		}

		$out = array();
		foreach ( (array) $form['fields'] as $field ) {
			if ( ! in_array( $field['kind'], array( 'name', 'email', 'files', 'page' ), true ) && Evo_Support_Form_Send::can_show( $field ) ) {
				$out[] = $field;
			}
		}

		return $out;
	}

	const PANEL_KINDS = array(
		'paragraph'  => 'paragraph',
		'one'        => 'choice',
		'dropdown'   => 'choice',
		'checkboxes' => 'checkboxes',
		'many'       => 'checkboxes',
		'number'     => 'number',
		'date'       => 'date',
		'consent'    => 'consent',
	);

	public static function before_for_panel(): array {
		$fields  = array();
		$choices = array();
		$more    = self::before_more();
		if ( ! empty( $more ) && self::translating() ) {
			$more = (array) self::shown(
				array(
					'key'    => self::BEFORE,
					'fields' => $more,
				),
				self::visitor_language()
			)['fields'];
		}
		foreach ( $more as $field ) {
			if ( in_array( $field['kind'], array( 'heading', 'textblock', 'divider', 'hidden' ), true ) ) {
				continue;
			}
			$kind    = self::PANEL_KINDS[ $field['kind'] ] ?? 'line';
			$options = array();
			$labels  = array();
			foreach ( (array) ( $field['options'] ?? array() ) as $option ) {
				$label                       = '' !== (string) $option['label'] ? (string) $option['label'] : (string) $option['value'];
				$options[]                   = $label;
				$labels[ $option['value'] ] = $label;
			}
			if ( 'choice' === $kind ) {
				$choices[ $field['id'] ] = $labels;
			}

			$when  = null;
			$tests = is_array( $field['show'] ) && class_exists( 'WordPlus_SDK_Forms_Rules' ) ? WordPlus_SDK_Forms_Rules::tests_of( $field['show'] ) : array();
			if ( 1 === count( $tests ) && 'is' === $tests[0]['test'] && isset( $choices[ $tests[0]['field'] ][ $tests[0]['value'] ] ) ) {
				$when = array(
					'field' => (string) $tests[0]['field'],
					'is'    => $choices[ $tests[0]['field'] ][ $tests[0]['value'] ],
				);
			}

			$fields[] = array(
				'id'       => (string) $field['id'],
				'kind'     => $kind,
				'label'    => (string) $field['label'],
				'help'     => (string) $field['help'],
				'required' => (bool) $field['required'],
				'options'  => $options,
				'when'     => $when,
				'text'     => 'consent' === $kind ? str_replace( '{site}', Evo_Support_Mail::site_name(), '' !== trim( (string) ( $field['text'] ?? '' ) ) ? (string) $field['text'] : self::default_consent() ) : '',
			);
		}

		$out = array(
			'fields'  => $fields,
			'privacy' => empty( $more ) ? '' : (string) get_privacy_policy_url(),
		);

		if ( Evo_Support_Panel_Forms::needs_chunk( $more ) ) {
			$before      = self::before();
			$out['form'] = Evo_Support_Panel_Forms::for_panel( $before ? self::shown( $before, self::visitor_language() ) : array( 'key' => self::BEFORE, 'name' => '' ), $more );
		}

		return $out;
	}

	public static function before_as_form(): array {
		$form = self::before();

		return array(
			'key'    => self::BEFORE,
			'owner'  => Evo_Support_Forms_Part::OWNER,
			'name'   => $form && '' !== $form['name'] ? (string) $form['name'] : __( 'Before a chat', 'evo-support' ),
			'fields' => self::before_more(),
		) + ( $form ? $form : array() );
	}

	public static function pending_before( int $visitor, ?array $answers ): void {
		if ( null === $answers ) {
			delete_transient( self::PENDING . $visitor );
			return;
		}

		set_transient( self::PENDING . $visitor, $answers, self::PENDING_KEEP );
	}

	public static function before_start( array $visitor, array $start ): array {
		if ( ! empty( $start['department'] ) || ! empty( $start['invite'] ) || ! empty( $start['invite_token'] ) ) {
			return $start;
		}

		$answers    = get_transient( self::PENDING . (int) $visitor['id'] );
		$department = is_array( $answers ) ? (int) ( $answers['route']['department'] ?? 0 ) : 0;
		if ( $department <= 0 ) {
			return $start;
		}

		unset( $start['rule'] );

		return array( 'form_department' => $department ) + $start;
	}

	public static function opened_before( array $conversation, array $visitor ): void {
		$answers = get_transient( self::PENDING . (int) $visitor['id'] );
		if ( ! is_array( $answers ) || empty( $answers['meta']['form'] ) ) {
			return;
		}
		self::pending_before( (int) $visitor['id'], null );

		if ( ! empty( $answers['route'] ) ) {
			Evo_Support_Forms_Part::routed( (int) $conversation['id'], (array) $answers['route'] );
		}
		if ( empty( $answers['meta']['form']['fields'] ) ) {
			return;
		}

		Evo_Support_Messages::add(
			(int) $conversation['id'],
			array(
				'author_type' => 'visitor',
				'author'      => (int) $visitor['id'],
				'kind'        => 'form',
				'text'        => (string) ( $answers['text'] ?? '' ),
				'meta'        => (array) $answers['meta'],
			)
		);
	}

	public static function default_thanks(): string {
		return __( 'Thanks, {first name}. Your request {number} is with the team. We answer by email at {email}.', 'evo-support' );
	}

	public static function default_consent(): string {
		return __( '{site} may keep what I send to answer me, as the {privacy policy} says.', 'evo-support' );
	}

	public static function files_help( int $most ): string {
		$kinds = (array) Evo_Support_Settings::get( 'kinds' );
		$size  = max( 1, min( Evo_Support_Files::MAX_MB, (int) Evo_Support_Settings::get( 'maxSize' ) ) );
		$pics  = in_array( 'pictures', $kinds, true );
		$docs  = in_array( 'documents', $kinds, true );

		if ( 1 === $most ) {
			if ( $pics && $docs ) {
				/* translators: %d: the largest a file may be, in MB */
				return sprintf( __( 'A picture or a document, up to %d MB.', 'evo-support' ), $size );
			}
			if ( $pics || $docs ) {
				/* translators: %d: the largest a file may be, in MB */
				return sprintf( $pics ? __( 'A picture, up to %d MB.', 'evo-support' ) : __( 'A document, up to %d MB.', 'evo-support' ), $size );
			}

			/* translators: %d: the largest a file may be, in MB */
			return sprintf( __( 'A file, up to %d MB.', 'evo-support' ), $size );
		}

		if ( $pics && $docs ) {
			/* translators: 1: how many files, 2: the largest one may be, in MB */
			return sprintf( __( 'Pictures and documents, up to %1$d, %2$d MB each.', 'evo-support' ), $most, $size );
		}
		if ( $pics ) {
			/* translators: 1: how many files, 2: the largest one may be, in MB */
			return sprintf( __( 'Pictures, up to %1$d, %2$d MB each.', 'evo-support' ), $most, $size );
		}
		if ( $docs ) {
			/* translators: 1: how many files, 2: the largest one may be, in MB */
			return sprintf( __( 'Documents, up to %1$d, %2$d MB each.', 'evo-support' ), $most, $size );
		}

		/* translators: 1: how many files, 2: the largest one may be, in MB */
		return sprintf( __( 'Files, up to %1$d, %2$d MB each.', 'evo-support' ), $most, $size );
	}

	public static function in_content( string $content ): array {
		$keys = array();

		if ( false !== strpos( $content, 'evo-support/form' ) && function_exists( 'parse_blocks' ) ) {
			$walk = static function ( array $blocks ) use ( &$walk, &$keys ) {
				foreach ( $blocks as $block ) {
					if ( Evo_Support_Form_Page::BLOCK === ( $block['blockName'] ?? '' ) ) {
						$keys[] = sanitize_key( (string) ( $block['attrs']['form'] ?? '' ) );
					}
					if ( ! empty( $block['innerBlocks'] ) ) {
						$walk( (array) $block['innerBlocks'] );
					}
				}
			};
			$walk( parse_blocks( $content ) );
		}

		if ( false !== strpos( $content, '[' . Evo_Support_Form_Page::SHORTCODE ) && preg_match_all( '/' . get_shortcode_regex( array( Evo_Support_Form_Page::SHORTCODE ) ) . '/', $content, $found, PREG_SET_ORDER ) ) {
			foreach ( $found as $match ) {
				$atts   = shortcode_parse_atts( $match[3] );
				$keys[] = sanitize_key( (string) ( is_array( $atts ) ? ( $atts['id'] ?? '' ) : '' ) );
			}
		}

		return array_values( array_unique( array_filter( $keys ) ) );
	}

	public static function post_saved( $id, $post = null ): void {
		$post = $post instanceof WP_Post ? $post : get_post( (int) $id );
		if ( ! $post || wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
			return;
		}

		$here   = 'publish' === $post->post_status ? self::in_content( (string) $post->post_content ) : array();
		$places = self::places();
		$id     = (int) $post->ID;
		$before = $places;

		foreach ( $places as $key => $list ) {
			if ( ! in_array( $key, $here, true ) ) {
				unset( $places[ $key ][ $id ] );
				if ( empty( $places[ $key ] ) ) {
					unset( $places[ $key ] );
				}
			}
		}
		foreach ( $here as $key ) {
			if ( ! isset( $places[ $key ][ $id ] ) ) {
				$places[ $key ][ $id ] = time();
			}
		}

		if ( $places !== $before ) {
			update_option( self::PLACES, $places, false );
		}
	}

	public static function post_gone( $id ): void {
		$places = self::places();
		$before = $places;

		foreach ( $places as $key => $list ) {
			unset( $places[ $key ][ (int) $id ] );
			if ( empty( $places[ $key ] ) ) {
				unset( $places[ $key ] );
			}
		}

		if ( $places !== $before ) {
			update_option( self::PLACES, $places, false );
		}
	}

	public static function places(): array {
		$places = get_option( self::PLACES, array() );

		return is_array( $places ) ? $places : array();
	}

	public static function pages_of( string $key ): array {
		$list = (array) ( self::places()[ $key ] ?? array() );
		asort( $list );
		$out = array();

		foreach ( $list as $id => $since ) {
			$post = get_post( (int) $id );
			if ( ! $post || 'publish' !== $post->post_status ) {
				continue;
			}
			$out[] = array(
				'title' => html_entity_decode( get_the_title( $post ), ENT_QUOTES ),
				'url'   => (string) get_permalink( $post ),
				'since' => (int) $since * 1000,
			);
		}

		return $out;
	}

	public static function counts(): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT source_key, COUNT(*) AS sent FROM %i WHERE source = 'form' AND source_key <> '' AND status <> 'held' AND created_at >= %s GROUP BY source_key", $table, Evo_Support_Time::mysql( time() - 30 * DAY_IN_SECONDS ) ), ARRAY_A );
		$out  = array();

		foreach ( (array) $rows as $row ) {
			$out[ (string) $row['source_key'] ] = (int) $row['sent'];
		}

		return $out;
	}

	public static function ticket_fields( $fields, $args ): array {
		$fields = (array) $fields;
		$args   = (array) $args;
		if ( 'form' !== ( $args['source'] ?? '' ) ) {
			return $fields;
		}

		$department = ! empty( $args['department'] ) ? absint( $args['department'] ) : self::department_of( (string) ( $args['source_key'] ?? '' ) );

		return $department > 0 ? array( 'department' => $department ) + $fields : $fields;
	}

	public static function department_of( string $key ): int {
		$form       = self::get( $key );
		$department = (int) ( $form['becomes']['department'] ?? 0 );

		return $department > 0 && class_exists( 'Evo_Support_Departments' ) && null !== Evo_Support_Departments::get( $department ) ? $department : 0;
	}

	public static function ways( $ways ): array {
		$ways   = (array) $ways;
		$places = self::places();
		$names  = array();

		foreach ( self::all() as $form ) {
			if ( ! empty( $places[ $form['key'] ] ) ) {
				$names[] = (string) $form['name'];
			}
		}

		$ways['forms'] = array(
			'names' => $names,
			'url'   => Evo_Support_Mail::settings_url( 'forms' ),
		);

		return $ways;
	}

	public static function admin_data( $data, $screen ): array {
		$data = (array) $data;

		if ( 'settings' !== $screen ) {
			return $data;
		}

		$places = array();
		foreach ( array_merge( self::legacy(), self::all() ) as $form ) {
			$places[ $form['key'] ] = self::pages_of( (string) $form['key'] );
		}

		$kinds = array();
		foreach ( Evo_Support_Integrations::fields() as $kind => $field ) {
			$kinds[] = array(
				'kind'   => $kind,
				'label'  => (string) $field['label'],
				'badge'  => (string) $field['badge'],
				'detail' => (string) $field['detail'],
			);
		}

		$data['forms'] = array(
			'kinds'     => $kinds,
			'counts'    => (object) self::counts(),
			'places'    => (object) $places,
			'privacy'   => (string) get_privacy_policy_url(),
			'filesHelp' => self::files_help( 5 ),
			'filesOn'   => (bool) Evo_Support_Settings::get( 'filesOn' ),
			'thanks'    => self::default_thanks(),
			'consent'   => self::default_consent(),
			'captcha'   => Evo_Support_Form_Send::captcha_state(),
			'before'    => self::before_form(),
		);

		return $data;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Forms', 'init' ) );
