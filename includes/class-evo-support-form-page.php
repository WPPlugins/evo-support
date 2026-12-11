<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Form_Page {

	const BLOCK = 'evo-support/form';

	const SHORTCODE = 'evo_support_form';

	const HANDLE = 'evo-support-form';
	const EDITOR = 'evo-support-form-block';

	const STYLE = 'evo-support-form-style';

	const POST_ARG = 'evo-support-form';

	private static $posted = array();

	private static $drawn = 0;

	private static $drawing = array();

	private static $inside = false;

	private static $elsewhere = '';

	public static function render_elsewhere( string $key, string $website ): string {
		$was             = self::$elsewhere;
		self::$elsewhere = $website;
		try {
			return self::render( $key, false );
		} finally {
			self::$elsewhere = $was;
		}
	}

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_post' ), 1 );
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_assets' ) );
	}

	public static function register_block(): void {
		register_block_type(
			EVO_SUPPORT_DIR . 'blocks/form',
			array(
				'title'           => __( 'Evo Support form', 'evo-support' ),
				'description'     => __( 'A form of Settings, Forms: each sending opens a ticket or a chat.', 'evo-support' ),
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	public static function render_block( $attributes ): string {
		$attributes = (array) $attributes;
		$classes    = '';
		if ( function_exists( 'get_block_wrapper_attributes' ) && class_exists( 'WP_Block_Supports' ) && ! empty( WP_Block_Supports::$block_to_render ) ) {
			$wrapper = get_block_wrapper_attributes();
			$classes = preg_match( '/class="([^"]*)"/', $wrapper, $m ) ? trim( str_replace( 'wp-block-evo-support-form', '', $m[1] ) ) : '';
		}

		return self::render( sanitize_key( (string) ( $attributes['form'] ?? '' ) ), ! array_key_exists( 'side', $attributes ) || ! empty( $attributes['side'] ), $classes );
	}

	public static function shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'   => '',
				'side' => 'yes',
			),
			(array) $atts,
			self::SHORTCODE
		);

		return self::render( sanitize_key( (string) $atts['id'] ), ! in_array( strtolower( (string) $atts['side'] ), array( 'no', 'false', '0', 'off' ), true ) );
	}

	public static function editor_assets(): void {
		$script = Evo_Support_Admin::asset( 'form-block.js' );
		if ( ! is_file( EVO_SUPPORT_DIR . $script ) ) {
			return;
		}

		wp_register_script( self::EDITOR, EVO_SUPPORT_URL . $script, array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-components', 'wp-block-editor' ), Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $script ), true );
		$forms = array();
		foreach ( Evo_Support_Forms::all() as $form ) {
			$forms[] = array(
				'key'    => (string) $form['key'],
				'name'   => (string) $form['name'],
				'fields' => array_values(
					array_map(
						static function ( $field ) {
							$kinds = array(
								'one'        => 'choice',
								'dropdown'   => 'choice',
								'many'       => 'checkboxes',
								'checkboxes' => 'checkboxes',
								'paragraph'  => 'paragraph',
								'files'      => 'files',
								'consent'    => 'consent',
								'name'       => 'name',
								'email'      => 'email',
							);
							return array(
								'kind'     => $kinds[ $field['kind'] ] ?? 'line',
								'label'    => 'consent' === $field['kind'] ? self::consent_text( $field, false ) : (string) $field['label'],
								'required' => (bool) $field['required'],
								'options'  => array_map(
									static function ( $option ) {
										return '' !== (string) $option['label'] ? (string) $option['label'] : (string) $option['value'];
									},
									(array) ( $field['options'] ?? array() )
								),
								'when'     => null,
							);
						},
						array_filter(
							(array) $form['fields'],
							static function ( $field ) {
								return ! in_array( $field['kind'], array( 'heading', 'textblock', 'divider', 'page', 'hidden' ), true );
							}
						)
					)
				),
			);
		}
		wp_add_inline_script(
			self::EDITOR,
			'window.evoSupportForms = ' . wp_json_encode(
				array(
					'forms'    => $forms,
					'color'    => (string) Evo_Support_Settings::get( 'color' ),
					'settings' => Evo_Support_Mail::settings_url( 'forms' ),
				)
			) . ';',
			'before'
		);
		wp_enqueue_script( self::EDITOR );
	}

	public static function render( string $key, bool $side = true, string $classes = '' ): string {
		$form = '' !== $key ? Evo_Support_Forms::get( $key ) : null;
		if ( ! $form ) {
			return current_user_can( Evo_Support_Team::MANAGE ) ? '<p>' . esc_html__( 'This Evo Support form does not exist any more. Pick another in the block, or make one in Evo Support, Settings, Forms.', 'evo-support' ) . '</p>' : '';
		}
		$form = Evo_Support_Forms::shown( $form );

		self::enqueue( $form );

		$n      = ++self::$drawn;
		$prefix = 'lsf' . $n;
		$posted = self::$posted[ $key ] ?? null;
		$page   = (int) get_queried_object_id();
		$side   = $side ? self::side() : '';

		$look   = (array) ( $form['look'] ?? array() );
		$own    = 'own' === (string) ( $look['follow'] ?? '' );
		$dark   = $own && 'dark' === (string) ( $look['mode'] ?? '' );
		$accent = $own ? (string) sanitize_hex_color( (string) ( $look['accent'] ?? '' ) ) : '';
		$accent = '' !== $accent ? $accent : self::color( $key );
		$font   = $own ? trim( (string) preg_replace( '/[^\p{L}\p{N} -]+/u', '', (string) ( $look['font'] ?? '' ) ) ) : '';
		$style  = '--bspf-accent:' . $accent . ( '' !== $font ? ';font-family:"' . $font . '",system-ui,sans-serif' : '' );
		$lsf    = 'lsf' . ( '' !== $side ? ' has-side' : '' ) . ( $own ? ' is-own is-' . ( $dark ? 'dark' : 'light' ) : '' );

		$html  = '<div id="' . esc_attr( 'evo-support-form-' . $key . ( $n > 1 ? '-' . $n : '' ) ) . '" class="' . esc_attr( trim( 'evo-support-form ' . $classes ) ) . '" data-scheme="' . ( $dark ? 'dark' : 'light' ) . '" data-evo-support-form="' . esc_attr( (string) wp_json_encode( array( 'prefix' => $prefix ) + self::config( $form ) ) ) . '">';
		$html .= '<template shadowrootmode="open" shadowroot="open">';
		$html .= self::stylesheet();
		$form_html  = '<div class="' . esc_attr( $lsf ) . '" style="' . esc_attr( $style ) . '">';
		$form_html .= '<div class="bspf-main">';
		$form_html .= $posted && ! empty( $posted['ok'] ) ? self::thanks_markup( $posted ) : self::form_markup( $form, $prefix, $page, $posted );
		$form_html .= '</div>' . $side . '</div>';
		$html      .= wp_kses( $form_html, self::allowed_html() ) . '</template></div>';

		return $html;
	}

	public static function allowed_html(): array {
		$common = array(
			'id'                    => true,
			'class'                 => true,
			'style'                 => true,
			'role'                  => true,
			'hidden'                => true,
			'tabindex'              => true,
			'title'                 => true,
			'data-*'                => true,
			'aria-label'            => true,
			'aria-labelledby'       => true,
			'aria-describedby'      => true,
			'aria-hidden'           => true,
			'aria-invalid'          => true,
			'aria-live'             => true,
			'aria-controls'         => true,
			'aria-expanded'         => true,
			'aria-current'          => true,
			'aria-selected'         => true,
			'aria-autocomplete'     => true,
			'aria-activedescendant' => true,
		);
		$field  = $common + array(
			'name'         => true,
			'value'        => true,
			'type'         => true,
			'placeholder'  => true,
			'required'     => true,
			'disabled'     => true,
			'readonly'     => true,
			'checked'      => true,
			'selected'     => true,
			'multiple'     => true,
			'accept'       => true,
			'autocomplete' => true,
			'inputmode'    => true,
			'list'         => true,
			'min'          => true,
			'max'          => true,
			'step'         => true,
			'maxlength'    => true,
			'minlength'    => true,
			'pattern'      => true,
			'rows'         => true,
			'cols'         => true,
			'for'          => true,
			'form'         => true,
			'label'        => true,
			'spellcheck'   => true,
			'aria-autocomplete' => true,
		);
		$svg    = array(
			'width'           => true,
			'height'          => true,
			'viewbox'         => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'focusable'       => true,
			'xmlns'           => true,
			'd'               => true,
			'cx'              => true,
			'cy'              => true,
			'r'               => true,
			'x'               => true,
			'y'               => true,
			'rx'              => true,
			'ry'              => true,
			'points'          => true,
		) + $common;

		$allowed = wp_kses_allowed_html( 'post' );
		foreach ( array( 'form', 'input', 'select', 'option', 'optgroup', 'textarea', 'button', 'label', 'fieldset', 'legend', 'datalist', 'output' ) as $tag ) {
			$allowed[ $tag ] = array_merge( $allowed[ $tag ] ?? array(), $field, 'form' === $tag ? array( 'action' => true, 'method' => true, 'enctype' => true, 'novalidate' => true ) : array() );
		}
		foreach ( array( 'svg', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'g' ) as $tag ) {
			$allowed[ $tag ] = $svg;
		}
		foreach ( array( 'div', 'span', 'p', 'a', 'section', 'aside', 'main', 'header', 'nav', 'article', 'figure', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'strong', 'hr', 'img' ) as $tag ) {
			$allowed[ $tag ] = array_merge( $allowed[ $tag ] ?? array(), $common );
		}
		$allowed['img'] = array_merge(
			$allowed['img'],
			array(
				'decoding'      => true,
				'srcset'        => true,
				'sizes'         => true,
				'fetchpriority' => true,
			)
		);
		$allowed['iframe'] = array_merge(
			$common,
			array(
				'src'             => true,
				'width'           => true,
				'height'          => true,
				'frameborder'     => true,
				'allow'           => true,
				'allowfullscreen' => true,
				'loading'         => true,
				'referrerpolicy'  => true,
				'sandbox'         => true,
			)
		);
		foreach ( array( 'video', 'audio' ) as $tag ) {
			$allowed[ $tag ] = array_merge( $allowed[ $tag ] ?? array(), $common, array( 'src' => true, 'controls' => true, 'poster' => true, 'preload' => true, 'playsinline' => true, 'muted' => true, 'loop' => true, 'autoplay' => true, 'width' => true, 'height' => true ) );
		}
		$allowed['source'] = array( 'src' => true, 'type' => true, 'srcset' => true, 'sizes' => true, 'media' => true );

		return $allowed;
	}

	private static function color( string $key = '' ): string {
		if ( '' !== self::$elsewhere ) {
			$color = sanitize_hex_color( (string) Evo_Support_Scope::get( 'color', 0, self::$elsewhere ) );

			return $color ? $color : '#2563EB';
		}
		$department = '' !== $key ? Evo_Support_Forms::department_of( $key ) : 0;
		$color      = sanitize_hex_color( $department > 0 ? Evo_Support_Websites::color_for( array( $department ) ) : (string) Evo_Support_Settings::get( 'color' ) );

		return $color ? $color : '#2563EB';
	}

	private static function config( array $form ): array {
		$user = wp_get_current_user();
		$registry = '' === self::$elsewhere && function_exists( 'wordplus_visitors' ) ? wordplus_visitors() : null;
		$sdk      = class_exists( 'WordPlus_SDK' ) ? WordPlus_SDK::instance() : null;
		$exts     = array_keys( Evo_Support_Files::extensions( false ) );
		$chunk = '';
		foreach ( $form['fields'] as $field ) {
			if ( 'files' === $field['kind'] && Evo_Support_Form_Send::can_show( $field ) ) {
				$asset = Evo_Support_Admin::asset( 'form-files.js' );
				$chunk = add_query_arg( 'ver', rawurlencode( (string) Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $asset ) ), EVO_SUPPORT_URL . $asset );
				break;
			}
		}

		return array(
			'key'       => (string) $form['key'],
			'form'      => self::for_script( $form ),
			'address'   => self::address_config( $form ),
			'messages'  => (object) Evo_Support_Form_Answers::messages( $form ),
			'summary'   => array(
				/* translators: %d: how many answers need a look */
				'one'  => _n( '%d answer needs a look before sending', '%d answers need a look before sending', 1, 'evo-support' ),
				/* translators: %d: how many answers need a look */
				'many' => _n( '%d answer needs a look before sending', '%d answers need a look before sending', 2, 'evo-support' ),
			),
			'rest'      => esc_url_raw( rest_url( Evo_Support_Rest::NS . '/forms/' . $form['key'] ) ),
			'nonce'     => $user->exists() && '' === self::$elsewhere ? wp_create_nonce( 'wp_rest' ) : '',
			'nonceUrl'  => admin_url( 'admin-ajax.php?action=rest-nonce' ),
			'visitor'   => $registry && $sdk ? array(
				'script'   => (string) $sdk->url( 'visitors/visitor.min.js' ) . '?wplusv=' . rawurlencode( (string) $sdk->asset_version( 'visitors/visitor.min.js' ) ),
				'endpoint' => esc_url_raw( rest_url( 'wordplus/v1/visitors' ) ),
			) : null,
			'drawn'     => time(),
			'fastest'   => Evo_Support_Form_Send::FASTEST,
			'longest'   => Evo_Support_Form_Send::LONGEST,
			'files'     => array(
				'exts'    => $exts,
				'maxSize' => max( 1, min( Evo_Support_Files::MAX_MB, (int) Evo_Support_Settings::get( 'maxSize' ) ) ) * MB_IN_BYTES,
			),
			'filesScript' => esc_url_raw( $chunk ),
			'captcha'   => Evo_Support_Form_Send::captcha( $form ),
			'chat'      => '' === self::$elsewhere && Evo_Support_Widget::shows(),
			'words'     => array(
				'sending'   => __( 'Sending', 'evo-support' ),
				'send'      => self::send_words( $form ),
				'see'       => __( 'See your request', 'evo-support' ),
				'openChat'  => __( 'Open the chat', 'evo-support' ),
				'another'   => __( 'Send another', 'evo-support' ),
				'removeFile'   => __( 'Remove file', 'evo-support' ),
				'ready'        => __( 'Ready', 'evo-support' ),
				/* translators: %s: how far a file went up, a percentage without its sign */
				'uploading'    => __( 'Uploading… %s%%', 'evo-support' ),
				'uploadFailed' => __( 'Upload failed', 'evo-support' ),
				'drop'         => __( 'Drop your files here', 'evo-support' ),
				'shape'     => __( 'This does not look like an email address.', 'evo-support' ),
				/* translators: %s: the email address as it was likely meant */
				'meant'     => __( 'Did you mean %s?', 'evo-support' ),
				'checkMail' => __( 'Check your email address, so the answer reaches you.', 'evo-support' ),
				'keepMail'  => __( 'Check your email address, so the answer reaches you. Send again to keep it as it is.', 'evo-support' ),
				'message'   => __( 'Write your message, so the team knows how to help.', 'evo-support' ),
				'consent'   => __( 'Tick the box about the privacy policy to send.', 'evo-support' ),
				/* translators: %s: the field's label */
				'needed'    => __( '%s is needed to send.', 'evo-support' ),
				/* translators: %s: the field's label */
				'number'    => __( '%s takes a number.', 'evo-support' ),
				/* translators: %d: how many files the field takes */
				'most'      => _n( 'Add up to %d file.', 'Add up to %d files.', 2, 'evo-support' ),
				/* translators: %d: how many files the field takes */
				'mostOne'   => _n( 'Add up to %d file.', 'Add up to %d files.', 1, 'evo-support' ),
				/* translators: %s: the file's name */
				'kind'      => __( '%s cannot be sent.', 'evo-support' ),
				/* translators: 1: the file's name, 2: the largest a file may be, in MB */
				'size'      => __( '%1$s is too large. Files up to %2$d MB can be sent.', 'evo-support' ),
				'offline'   => __( 'It could not be sent. Check your connection and try again.', 'evo-support' ),
				'failed'    => __( 'It could not be sent. Try again.', 'evo-support' ),
				'person'    => __( 'Wait for the check that you are a person, then send.', 'evo-support' ),
				'checking'  => __( 'Checking that a person is sending', 'evo-support' ),
				'checked'   => __( 'Checked that a person is sending', 'evo-support' ),
				'notChecked' => __( 'The check could not be done.', 'evo-support' ),
				'checkAgain' => __( 'Try again', 'evo-support' ),
				'next'       => '' !== (string) ( $form['words']['next'] ?? '' ) ? (string) $form['words']['next'] : _x( 'Next', 'Form: the button to the next page', 'evo-support' ),
				'back'       => '' !== (string) ( $form['words']['back'] ?? '' ) ? (string) $form['words']['back'] : _x( 'Back', 'Form: the button to the page before', 'evo-support' ),
				/* translators: 1: the step, 2: how many steps */
				'step'       => _x( 'Step %1$d of %2$d', 'Form steps', 'evo-support' ),
				/* translators: %s: the name of the next page */
				'nextName'   => _x( 'Next: %s', 'Form steps: the name of the next page', 'evo-support' ),
				'lastStep'   => _x( 'Last step', 'Form steps', 'evo-support' ),
				'agreement'  => _x( 'Agreement', 'Form errors: a box to agree to, in the summary', 'evo-support' ),
				/* translators: %d: how many answers are ticked */
				'chosen'     => _nx( '%d chosen', '%d chosen', 2, 'Form field of many answers: how many are ticked', 'evo-support' ),
				'noMatch'    => _x( 'No answers match', 'Form field of many answers: the search found none', 'evo-support' ),
			),
		);
	}

	public static function for_script( array $form ): array {
		$keep   = array( 'id', 'kind', 'label', 'required', 'checks', 'show', 'options', 'other', 'shown', 'parts', 'most', 'from', 'to', 'name', 'next', 'width' );
		$fields = array();
		foreach ( (array) $form['fields'] as $field ) {
			if ( ! Evo_Support_Form_Send::can_show( $field ) ) {
				continue;
			}
			$one = array_intersect_key( $field, array_flip( $keep ) );
			if ( '' !== (string) ( $field['default']['from'] ?? '' ) ) {
				$one['default'] = array( 'from' => (string) $field['default']['from'] );
			}
			$fields[] = $one;
		}

		return array(
			'key'     => (string) $form['key'],
			'owner'   => (string) ( $form['owner'] ?? Evo_Support_Forms_Part::OWNER ),
			'version' => (int) ( $form['version'] ?? 0 ),
			'fields'  => $fields,
			'steps'   => (array) ( $form['steps'] ?? array() ),
		);
	}

	public static function send_words( array $form ): string {
		$own = trim( (string) ( $form['words']['send'] ?? '' ) );

		return '' !== $own ? $own : __( 'Send', 'evo-support' );
	}

	public static function form_classes( array $form ): string {
		$steps    = (array) ( $form['steps'] ?? array() );
		$progress = (string) ( $steps['progress'] ?? 'steps' );
		$classes  = array( 'wps-form', 'bspf-form' );
		if ( 'bar' === $progress ) {
			$classes[] = 'wps-form--bar';
		}
		if ( 'none' === $progress ) {
			$classes[] = 'wps-form--no-steps';
		}
		if ( array_key_exists( 'names', $steps ) && empty( $steps['names'] ) ) {
			$classes[] = 'wps-form--no-names';
		}
		if ( array_key_exists( 'back', $steps ) && empty( $steps['back'] ) ) {
			$classes[] = 'wps-form--no-back';
		}
		if ( 'inside' === (string) ( $form['look']['labels'] ?? 'above' ) ) {
			$classes[] = 'wps-form--inside';
		}

		return implode( ' ', $classes );
	}

	private static function address_config( array $form ): ?array {
		if ( ! in_array( 'address', wp_list_pluck( (array) $form['fields'], 'kind' ), true ) ) {
			return null;
		}

		$layouts = array( '*' => Evo_Support_Form_Answers::layout( '' ) );
		foreach ( array_merge( array_keys( Evo_Support_Form_Answers::LAYOUTS ), Evo_Support_Form_Answers::POSTCODE_FIRST ) as $code ) {
			$layouts[ $code ] = Evo_Support_Form_Answers::layout( $code );
		}

		return array(
			'layouts' => $layouts,
			'words'   => array(
				'zip'      => _x( 'ZIP code', 'Form field of an address', 'evo-support' ),
				'postal'   => _x( 'Postal code', 'Form field of an address', 'evo-support' ),
				'postcode' => _x( 'Postcode', 'Form field of an address', 'evo-support' ),
				'state'    => _x( 'State', 'Form field of an address', 'evo-support' ),
				'province' => _x( 'Province', 'Form field of an address', 'evo-support' ),
				'county'   => _x( 'County', 'Form field of an address', 'evo-support' ),
				'region'   => _x( 'Region', 'Form field of an address', 'evo-support' ),
			),
		);
	}

	private static function stylesheet(): string {
		$styles = wp_styles();
		if ( ! isset( $styles->registered[ self::STYLE ] ) ) {
			$file = Evo_Support_Admin::asset( 'form.css' );
			wp_register_style( self::STYLE, EVO_SUPPORT_URL . $file, array(), Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $file ) );
		}

		$concat            = $styles->do_concat;
		$styles->do_concat = false;
		ob_start();
		$styles->do_item( self::STYLE );
		$styles->do_concat = $concat;

		return trim( (string) ob_get_clean() );
	}

	private static function enqueue( array $form ): void {
		if ( null !== Evo_Support_Form_Send::captcha( $form, true ) ) {
			wp_enqueue_script( wordplus_captcha()->script() );
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) && ! empty( self::$posted ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		}

		if ( wp_script_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}

		$script = Evo_Support_Admin::asset( 'form.js' );
		if ( ! is_file( EVO_SUPPORT_DIR . $script ) ) {
			return;
		}

		wp_enqueue_script(
			self::HANDLE,
			EVO_SUPPORT_URL . $script,
			array(),
			Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $script ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	private static function form_markup( array $form, string $prefix, int $page, ?array $posted ): string {
		$errors = (array) ( $posted['fields'] ?? array() );
		$error  = (string) ( $posted['error'] ?? '' );
		$user   = wp_get_current_user();
		$action = add_query_arg( self::POST_ARG, $form['key'], self::here() ) . '#evo-support-form-' . $form['key'];
		$query = isset( $posted['query'] ) ? (array) $posted['query'] : self::query( $form );
		$values = is_array( $posted['values'] ?? null ) ? (array) $posted['values'] : Evo_Support_Form_Answers::defaults( $form, Evo_Support_Form_Answers::context( $query, $page ) );

		self::$drawing = is_array( $posted ) ? $posted : array();
		self::$inside  = 'inside' === (string) ( $form['look']['labels'] ?? 'above' );

		$html  = '<form class="' . esc_attr( self::form_classes( $form ) ) . '" method="post" action="' . esc_url( $action ) . '" enctype="multipart/form-data" novalidate aria-label="' . esc_attr( (string) $form['name'] ) . '" data-form="' . esc_attr( (string) $form['key'] ) . '">';
		if ( ! empty( $query ) ) {
			$html .= '<input type="hidden" name="' . Evo_Support_Form_Send::QUERY . '" value="' . esc_attr( (string) wp_json_encode( $query ) ) . '">';
		}
		$html .= '<input type="hidden" name="' . Evo_Support_Form_Send::TOKEN . '" value="' . esc_attr( (string) ( $posted['token'] ?? Evo_Support_Form_Send::token( (string) $form['key'] ) ) ) . '">';
		$html .= '<input type="hidden" name="' . Evo_Support_Form_Send::PAGE . '" value="' . esc_attr( (string) $page ) . '">';
		$follows = Evo_Support_Form_Send::follows_key( (string) ( $posted['follows'] ?? ( isset( $_GET['conversation'] ) ? sanitize_text_field( wp_unslash( $_GET['conversation'] ) ) : '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $follows ) {
			$html .= '<input type="hidden" name="' . Evo_Support_Form_Send::FOLLOWS . '" value="' . esc_attr( $follows ) . '">';
		}
		if ( $user->exists() ) {
			$html .= '<input type="hidden" name="' . Evo_Support_Form_Send::NONCE . '" value="' . esc_attr( wp_create_nonce( 'evo_support_form_' . $form['key'] ) ) . '">';
		}
		if ( ! empty( $posted['suggest'] ) ) {
			$html .= '<input type="hidden" name="' . Evo_Support_Form_Send::KEEP . '" value="' . esc_attr( (string) ( $values['email'] ?? '' ) ) . '">';
		}
		$html .= '<div class="bspf-trap" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'evo-support' ) . ' <input type="text" name="' . Evo_Support_Form_Send::TRAP . '" value="" tabindex="-1" autocomplete="off"></label></div>';

		$html .= self::summary_markup( $form, $prefix, $error, $errors );

		$pages = class_exists( 'WordPlus_SDK_Forms_Rules' ) ? WordPlus_SDK_Forms_Rules::pages_of( $form ) : array();
		foreach ( $pages as $one ) {
			$html .= '<section class="bspf-page" data-page="' . esc_attr( (string) $one['id'] ) . '">';
			if ( '' !== (string) $one['name'] ) {
				$html .= '<h2 class="wps-form-heading bspf-page__name">' . esc_html( (string) $one['name'] ) . '</h2>';
			}
			$html .= '<div class="wps-form__grid">';
			foreach ( $one['fields'] as $field ) {
				$html .= self::cell_markup( $field, $prefix, $values, $errors );
			}
			$html .= '</div></section>';
		}

		if ( null !== Evo_Support_Form_Send::captcha( $form, true ) ) {
			$html .= '<div class="bspf-captcha"></div><input type="hidden" name="' . Evo_Support_Form_Send::ANSWER . '" value="">';
		}

		self::$drawing = array();
		self::$inside  = false;

		$html .= '<div class="wps-form__send"><button type="submit" class="wps-form__button">' . esc_html( self::send_words( $form ) ) . '</button>';
		$html .= '<span class="wps-form__note">' . esc_html( Evo_Support_Widget::shows() ? __( 'The answer comes by email, and in the chat on this site.', 'evo-support' ) : __( 'The answer comes by email.', 'evo-support' ) ) . '</span></div>';

		return $html . '</form>';
	}

	private static function query( array $form ): array {
		$names = array();
		foreach ( (array) ( $form['fields'] ?? array() ) as $field ) {
			$name = 'query' === (string) ( $field['default']['from'] ?? '' ) ? sanitize_key( (string) ( $field['default']['value'] ?? '' ) ) : '';
			if ( '' !== $name && self::POST_ARG !== $name && 'conversation' !== $name ) {
				$names[ $name ] = $name;
			}
		}

		$query = array_map( static fn ( $name ) => isset( $_GET[ $name ] ) && is_scalar( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( (string) $_GET[ $name ] ) ) : null, $names ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return array_filter( $query, 'is_string' );
	}

	private static function summary_markup( array $form, string $prefix, string $error, array $errors ): string {
		if ( '' === $error && empty( $errors ) ) {
			return '<div class="wps-form-errors" role="alert" tabindex="-1" hidden></div>';
		}

		$html = '<div class="wps-form-errors" role="alert" tabindex="-1"><strong class="wps-form-errors__title">' . esc_html( $error ) . '</strong>';
		if ( ! empty( $errors ) ) {
			$html .= '<ul class="wps-form-errors__list">';
			foreach ( (array) $form['fields'] as $field ) {
				$id = (string) $field['id'];
				if ( ! isset( $errors[ $id ] ) ) {
					continue;
				}
				$label = '' !== (string) $field['label'] ? (string) $field['label'] : ( 'consent' === $field['kind'] ? _x( 'Agreement', 'Form errors: a box to agree to, in the summary', 'evo-support' ) : '' );
				$html .= '<li><a href="#' . esc_attr( self::control_id( $field, $prefix . '-' . $id ) ) . '">' . esc_html( '' !== $label ? $label . ': ' . $errors[ $id ] : (string) $errors[ $id ] ) . '</a></li>';
			}
			$html .= '</ul>';
		}

		return $html . '</div>';
	}

	public static function control_id( array $field, string $base ): string {
		switch ( $field['kind'] ) {
			case 'name':
				return 2 === (int) ( $field['parts'] ?? 1 ) ? $base . '-first' : $base;
			case 'address':
				return $base . '-line';
			case 'one':
				return 'dropdown' === ( $field['shown'] ?? '' ) ? $base : $base . '-0';
			case 'checkboxes':
				return $base . '-0';
			case 'many':
				return count( (array) ( $field['options'] ?? array() ) ) >= 8 ? $base . '-search' : $base . '-0';
			case 'rating':
				return $base . '-1';
			case 'scale':
				return $base . '-' . (int) ( $field['from'] ?? 0 );
		}

		return $base;
	}

	private static function cell_markup( array $field, string $prefix, array $values, array $errors ): string {
		$markup = self::field_markup( $field, $prefix, $values, $errors );
		if ( '' === $markup || 'hidden' === $field['kind'] ) {
			return $markup;
		}

		$width = in_array( $field['kind'], Evo_Support_Form_Answers::LAYOUT, true ) ? 'full' : (string) ( $field['width'] ?? 'full' );
		$class = array(
			'full'  => 'wps-form__cell is-full',
			'half'  => 'wps-form__cell is-half',
			'third' => 'wps-form__cell is-third',
		);

		return '<div class="' . ( $class[ $width ] ?? $class['full'] ) . '" data-cell="' . esc_attr( (string) $field['id'] ) . '">' . $markup . '</div>';
	}

	public static function field_markup( array $field, string $prefix, array $values, array $errors ): string {
		if ( ! Evo_Support_Form_Send::can_show( $field ) ) {
			return '';
		}

		$id       = (string) $field['id'];
		$kind     = (string) $field['kind'];
		$input    = $prefix . '-' . $id;
		$name     = Evo_Support_Form_Send::ANSWERS . '[' . $id . ']';
		$value    = $values[ $id ] ?? '';
		$text     = is_scalar( $value ) ? (string) $value : '';
		$required = ! empty( $field['required'] );
		$help     = (string) ( $field['help'] ?? '' );
		if ( 'files' === $kind && '' === $help ) {
			$help = Evo_Support_Forms::files_help( max( 1, (int) ( $field['checks']['most'] ?? 5 ) ) );
		}
		$box  = array(
			'class'   => (string) ( $field['css'] ?? '' ),
			'data'    => array( 'field' => $id ),
			'invalid' => false,
			'error'   => (string) ( $errors[ $id ] ?? '' ),
			'help'    => $help,
			'id'      => $input,
		);
		$aria = self::kit_aria( $box );
		$req  = $required ? ' required=""' : '';
		$label = esc_html( (string) $field['label'] ) . ( $required ? '' : '<span class="wps-form-field__optional"> ' . esc_html_x( '(optional)', 'Form field', 'evo-support' ) . '</span>' );
		$place = '' !== (string) ( $field['placeholder'] ?? '' ) ? ' placeholder="' . esc_attr( (string) $field['placeholder'] ) . '"' : ( self::$inside ? ' placeholder=" "' : '' );
		$max   = isset( $field['checks']['max'] ) && is_numeric( $field['checks']['max'] ) ? (int) $field['checks']['max'] : 0;

		switch ( $kind ) {
			case 'hidden':
				return '<input type="hidden" id="' . esc_attr( $input ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $text ) . '" data-kind="hidden">';

			case 'heading':
				$level = 3 === (int) ( $field['level'] ?? 2 ) ? 3 : 2;
				return '<h' . $level . ' id="' . esc_attr( $input ) . '" class="' . esc_attr( trim( 'wps-form-heading ' . $box['class'] ) ) . '">' . esc_html( '' !== (string) ( $field['text'] ?? '' ) ? (string) $field['text'] : (string) $field['label'] ) . '</h' . $level . '>';

			case 'textblock':
				$html = '<div id="' . esc_attr( $input ) . '" class="' . esc_attr( trim( 'wps-form-text ' . $box['class'] ) ) . '">';
				foreach ( array_filter( array_map( 'trim', preg_split( '/\n\s*\n/', (string) ( $field['text'] ?? '' ) ) ) ) as $paragraph ) {
					$html .= '<p>' . esc_html( $paragraph ) . '</p>';
				}
				return $html . '</div>';

			case 'divider':
				return '<hr class="' . esc_attr( trim( 'wps-form-divider ' . $box['class'] ) ) . '">';

			case 'paragraph':
				return self::kit_box( 'div', 'paragraph', $box )
					. '<label class="wps-form-field__label" for="' . esc_attr( $input ) . '">' . $label . '</label>'
					. '<textarea id="' . esc_attr( $input ) . '" class="wps-form-field__control wps-form-field__area" name="' . esc_attr( $name ) . '" rows="5"' . ( $max > 0 ? ' maxlength="' . $max . '"' : '' ) . $place . $req . $aria . '>' . esc_textarea( $text ) . '</textarea>'
					. self::kit_hint( $box ) . '</div>';

			case 'dropdown':
			case 'country':
				return self::select_markup( $field, $kind, $box, $label, $name, $text );

			case 'one':
				$other   = ! empty( $field['other'] );
				$options = array_values( (array) $field['options'] );
				$typed   = $other ? self::other_words( $field, $id, $text ) : '';
				if ( $other && ( '' !== $typed || Evo_Support_Form_Answers::OTHER === $text ) ) {
					$text = Evo_Support_Form_Answers::OTHER;
				}
				if ( $other ) {
					$options[] = array(
						'value' => Evo_Support_Form_Answers::OTHER,
						'label' => self::other_label(),
					);
				}
				if ( 'dropdown' === ( $field['shown'] ?? '' ) ) {
					return self::select_markup( array( 'options' => $options ) + $field, 'one', $box, $label, $name, $text, $other ? self::other_line( $input, $id, $typed ) : '' );
				}
				$rows = 'list' === ( $field['shown'] ?? '' );
				$html = self::kit_box( 'fieldset', 'one', $box, self::kit_described( $box ) )
					. '<legend class="wps-form-field__label" id="' . esc_attr( $input . '-label' ) . '">' . $label . '</legend>'
					. '<div class="wps-form-field__options" data-look="' . ( $rows ? 'rows' : 'pills' ) . '">';
				foreach ( $options as $index => $option ) {
					$on    = (string) $option['value'] === $text ? ' checked=""' : '';
					$words = esc_html( '' !== (string) $option['label'] ? (string) $option['label'] : (string) $option['value'] );
					$html .= '<label class="wps-form-field__option"><input type="radio" class="wps-form-field__input" id="' . esc_attr( $input . '-' . $index ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $option['value'] ) . '"' . $on . $req . self::invalid( $box ) . '>'
						. ( $rows ? '<span class="wps-form-field__ring" aria-hidden="true"></span>' : '' )
						. '<span class="wps-form-field__option-text">' . ( $rows ? '<strong>' . $words . '</strong>' : $words ) . '</span></label>';
				}
				return $html . '</div>' . ( $other ? self::other_line( $input, $id, $typed ) : '' ) . self::kit_hint( $box ) . '</fieldset>';

			case 'checkboxes':
			case 'many':
				$picked  = array_map( 'strval', is_array( $value ) ? $value : ( '' === $text ? array() : array( $text ) ) );
				$many    = 'many' === $kind;
				$other   = 'checkboxes' === $kind && ! empty( $field['other'] );
				$options = array_values( (array) $field['options'] );
				$typed   = '';
				if ( $other ) {
					$known = array_map( 'strval', array_column( $options, 'value' ) );
					$typed = self::other_words( $field, $id, '' );
					foreach ( $picked as $one ) {
						if ( '' === $typed && Evo_Support_Form_Answers::OTHER !== $one && ! in_array( $one, $known, true ) ) {
							$typed = $one;
						}
					}
					if ( '' !== $typed ) {
						$picked[] = Evo_Support_Form_Answers::OTHER;
					}
					$options[] = array(
						'value' => Evo_Support_Form_Answers::OTHER,
						'label' => self::other_label(),
					);
				}
				$search = $many && count( (array) $field['options'] ) >= 8;
				$html   = self::kit_box( 'fieldset', $kind, $box, $many ? ' aria-describedby="' . esc_attr( trim( ( '' !== $box['help'] || '' !== $box['error'] ? $input . '-hint ' : '' ) . $input . '-count' ) ) . '"' : self::kit_described( $box ) )
					. '<legend class="wps-form-field__label"' . ( $many ? '' : ' id="' . esc_attr( $input . '-label' ) . '"' ) . '>' . $label . '</legend>';
				if ( $search ) {
					$find  = esc_attr_x( 'Search the answers', 'Form field of many answers', 'evo-support' );
					$html .= '<input type="search" id="' . esc_attr( $input . '-search' ) . '" class="wps-form-field__control wps-form-field__search" value="" placeholder="' . $find . '" aria-label="' . $find . '" aria-controls="' . esc_attr( $input . '-list' ) . '">';
				}
				$html .= $many ? '<div class="wps-form-field__checks wps-form-field__many" id="' . esc_attr( $input . '-list' ) . '">' : '<div class="wps-form-field__checks">';
				$tick = $many ? '<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"></path></svg>' : self::kit_icon( 'check', 12, 3.5 );
				foreach ( $options as $index => $option ) {
					$on    = in_array( (string) $option['value'], $picked, true ) ? ' checked=""' : '';
					$html .= '<label class="wps-form-field__check"><input type="checkbox" class="wps-form-field__input" id="' . esc_attr( $input . '-' . $index ) . '" name="' . esc_attr( $name . '[]' ) . '" value="' . esc_attr( (string) $option['value'] ) . '"' . $on . self::invalid( $box ) . '>'
						. '<span class="wps-form-field__box" aria-hidden="true">' . $tick . '</span><span class="wps-form-field__check-text">' . esc_html( '' !== (string) $option['label'] ? (string) $option['label'] : (string) $option['value'] ) . '</span></label>';
				}
				$html .= '</div>';
				if ( $other ) {
					$html .= self::other_line( $input, $id, $typed );
				}
				if ( $many ) {
					/* translators: %d: how many answers are ticked */
					$html .= '<span class="wps-form-field__count" id="' . esc_attr( $input . '-count' ) . '" aria-live="polite">' . esc_html( sprintf( _nx( '%d chosen', '%d chosen', count( $picked ), 'Form field of many answers: how many are ticked', 'evo-support' ), count( $picked ) ) ) . '</span>';
				}
				return $html . self::kit_hint( $box ) . '</fieldset>';

			case 'name':
				if ( 2 === (int) ( $field['parts'] ?? 1 ) ) {
					$both = is_array( $value ) ? $value : array( 'first' => $text );
					$part = static function ( string $key, string $words, string $auto ) use ( $input, $name, $both, $req, $aria ): string {
						return '<label class="wps-form-field__sub" for="' . esc_attr( $input . '-' . $key ) . '"><span class="wps-form-field__sub-label">' . esc_html( $words ) . '</span>'
							. '<input id="' . esc_attr( $input . '-' . $key ) . '" class="wps-form-field__control" name="' . esc_attr( $name . '[' . $key . ']' ) . '" autocomplete="' . $auto . '" value="' . esc_attr( (string) ( $both[ $key ] ?? '' ) ) . '"' . $req . $aria . '></label>';
					};
					return self::kit_box( 'fieldset', 'name', $box )
						. '<legend class="wps-form-field__label">' . $label . '</legend><div class="wps-form-field__row">'
						. $part( 'first', _x( 'First name', 'Form field of a name', 'evo-support' ), 'given-name' )
						. $part( 'last', _x( 'Last name', 'Form field of a name', 'evo-support' ), 'family-name' )
						. '</div>' . self::kit_hint( $box ) . '</fieldset>';
				}
				$text = is_array( $value ) ? trim( (string) ( $value['first'] ?? '' ) . ' ' . (string) ( $value['last'] ?? '' ) ) : $text;
				return self::line_markup( $box, $label, 'name', 'text', $name, $text, ' autocomplete="name"' . $place . $req . $aria );

			case 'address':
				return self::address_markup( $field, $box, $label, $name, is_array( $value ) ? $value : array() );

			case 'rating':
				$most = max( 1, min( 10, (int) ( $field['most'] ?? 5 ) ) );
				$html = self::kit_box( 'fieldset', 'rating', $box, self::kit_described( $box ) ) . '<legend class="wps-form-field__label">' . $label . '</legend><div class="wps-form-field__stars">';
				for ( $n = 1; $n <= $most; $n++ ) {
					/* translators: 1: a number of stars, 2: of how many */
					$said  = sprintf( _nx( '%1$d star of %2$d', '%1$d stars of %2$d', $n, 'Form field of a rating', 'evo-support' ), $n, $most );
					$html .= '<label class="wps-form-field__star' . ( (int) $text >= $n ? ' is-on' : '' ) . '"><input type="radio" class="wps-form-field__input" id="' . esc_attr( $input . '-' . $n ) . '" name="' . esc_attr( $name ) . '" value="' . $n . '"' . ( (int) $text === $n ? ' checked=""' : '' ) . $req . self::invalid( $box ) . ' aria-label="' . esc_attr( $said ) . '">'
						. '<svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path d="m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path></svg></label>';
				}
				return $html . '</div>' . self::kit_hint( $box ) . '</fieldset>';

			case 'scale':
				$from = (int) ( $field['from'] ?? 0 );
				$to   = max( $from + 1, (int) ( $field['to'] ?? 10 ) );
				$ends = array_values( (array) ( $field['ends'] ?? array() ) );
				$low  = (string) ( $ends[0] ?? '' );
				$high = (string) ( $ends[1] ?? '' );
				$last = min( $to, $from + 20 );
				$html = self::kit_box( 'fieldset', 'scale', $box, self::kit_described( $box ) ) . '<legend class="wps-form-field__label">' . $label . '</legend>'
					. '<div class="wps-form-field__scale" style="--wps-form-scale-count:' . ( $last - $from + 1 ) . '">';
				for ( $n = $from; $n <= $last; $n++ ) {
					$end   = $n === $from && '' !== $low ? $low : ( $n === $last && '' !== $high ? $high : '' );
					$html .= '<label class="wps-form-field__step"><input type="radio" class="wps-form-field__input" id="' . esc_attr( $input . '-' . $n ) . '" name="' . esc_attr( $name ) . '" value="' . $n . '"' . ( '' !== $text && (int) $text === $n ? ' checked=""' : '' ) . $req . self::invalid( $box ) . ( '' !== $end ? ' aria-label="' . esc_attr( $n . ', ' . $end ) . '"' : '' ) . '>'
						. '<span class="wps-form-field__step-text"' . ( '' !== $end ? ' aria-hidden="true"' : '' ) . '>' . $n . '</span></label>';
				}
				$html .= '</div>';
				if ( '' !== $low || '' !== $high ) {
					$html .= '<div class="wps-form-field__ends" aria-hidden="true"><span>' . esc_html( $low ) . '</span><span>' . esc_html( $high ) . '</span></div>';
				}
				return $html . self::kit_hint( $box ) . '</fieldset>';

			case 'files':
				$types  = (array) ( $field['checks']['types'] ?? array() );
				$exts   = array_keys( Evo_Support_Files::extensions( false ) );
				$accept = implode(
					',',
					array_map(
						static function ( $ext ) {
							return '.' . ltrim( (string) $ext, '.' );
						},
						empty( $types ) || array_intersect( $types, array( 'pictures', 'documents' ) ) ? $exts : $types
					)
				);
				$single = 1 === (int) ( $field['checks']['most'] ?? 5 );
				return self::kit_box( 'div', 'files', $box )
					. '<span class="wps-form-field__label" id="' . esc_attr( $input . '-label' ) . '">' . $label . '</span>'
					. '<div class="wps-form-field__drop">' . self::kit_icon( 'upload', 22, null, 'wps-form-field__drop-icon' )
					. '<span class="wps-form-field__drop-text"><span><label class="wps-form-field__choose" for="' . esc_attr( $input ) . '">' . esc_html__( 'Choose files', 'evo-support' ) . '</label> ' . esc_html__( 'or drop them here', 'evo-support' ) . '</span>' . self::kit_hint( $box ) . '</span>'
					. '<input type="file" id="' . esc_attr( $input ) . '" class="wps-attachments-input wps-form-field__file" name="' . esc_attr( Evo_Support_Form_Send::FILES . $id . '[]' ) . '"' . ( $single ? '' : ' multiple=""' ) . ' accept="' . esc_attr( $accept ) . '" aria-labelledby="' . esc_attr( $input . '-label' ) . '"' . $req . $aria . '>'
					. '</div></div>';

			case 'consent':
				return self::kit_box( 'div', 'consent', $box )
					. '<label class="wps-form-field__check wps-form-field__consent"><input type="checkbox" class="wps-form-field__input" id="' . esc_attr( $input ) . '" name="' . esc_attr( $name ) . '" value="1"' . ( ! empty( $value ) ? ' checked=""' : '' ) . $req . $aria . '>'
					. '<span class="wps-form-field__box" aria-hidden="true">' . self::kit_icon( 'check', 12, 3.5 ) . '</span><span class="wps-form-field__check-text">' . self::consent_text( $field, true ) . '</span></label>'
					. self::kit_hint( $box ) . '</div>';
		}

		$own = Evo_Support_Integrations::fields()[ $kind ]['mine'] ?? null;
		$own = '' === self::$elsewhere && is_callable( $own ) ? array_slice( array_values( array_filter( (array) call_user_func( $own ), 'is_array' ) ), 0, 10 ) : array();
		if ( ! empty( $own ) ) {
			$typed = self::other_words( array( 'options' => $own ) + $field, $id, $text );
			if ( '' !== $typed || Evo_Support_Form_Answers::OTHER === $text ) {
				$text = Evo_Support_Form_Answers::OTHER;
			}
			if ( '' === $box['help'] ) {
				$box['help'] = __( 'Your orders of the last 90 days, as you are signed in.', 'evo-support' );
			}
			$own[] = array(
				'value' => Evo_Support_Form_Answers::OTHER,
				'label' => _x( 'Another order, I will type its number', 'Form field of an order: the answer that opens a line for its number', 'evo-support' ),
			);
			$html = self::kit_box( 'fieldset', $kind, $box, self::kit_described( $box ) )
				. '<legend class="wps-form-field__label" id="' . esc_attr( $input . '-label' ) . '">' . $label . '</legend>'
				. '<div class="wps-form-field__options" data-look="rows">';
			foreach ( $own as $index => $option ) {
				$value = (string) ( $option['value'] ?? '' );
				$on    = $value === $text ? ' checked=""' : '';
				$hint  = (string) ( $option['hint'] ?? '' );
				$end   = (string) ( $option['end'] ?? '' );
				$html .= '<label class="wps-form-field__option"><input type="radio" class="wps-form-field__input" id="' . esc_attr( $input . '-' . $index ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . $on . $req . self::invalid( $box ) . '>'
					. '<span class="wps-form-field__ring" aria-hidden="true"></span>'
					. '<span class="wps-form-field__option-text"><strong>' . esc_html( (string) ( $option['label'] ?? $value ) ) . '</strong>'
					. ( '' !== $hint ? '<span class="wps-form-field__option-hint">' . esc_html( $hint ) . '</span>' : '' ) . '</span>'
					. ( '' !== $end ? '<span class="bspf-option-end">' . esc_html( $end ) . '</span>' : '' ) . '</label>';
			}

			return $html . '</div>' . self::other_line( $input, $id, $typed, _x( 'The order number, as in its email', 'Form field of an order: the line for another order', 'evo-support' ) ) . self::kit_hint( $box ) . '</fieldset>';
		}

		$lines = array(
			'email'   => array( 'email', ' autocomplete="email" inputmode="email"' ),
			'phone'   => array( 'tel', ' autocomplete="tel" inputmode="tel"' ),
			'website' => array( 'url', ' autocomplete="url" inputmode="url"' ),
			'number'  => array( 'number', ' inputmode="decimal" step="any"' ),
			'date'    => array( 'date', '' ),
			'time'    => array( 'time', '' ),
		);
		$type  = $lines[ $kind ][0] ?? 'text';
		$attrs = ( $lines[ $kind ][1] ?? '' ) . $place;
		if ( 'number' === $kind ) {
			$attrs .= isset( $field['checks']['min'] ) && is_numeric( $field['checks']['min'] ) ? ' min="' . esc_attr( (string) $field['checks']['min'] ) . '"' : '';
			$attrs .= $max > 0 || ( isset( $field['checks']['max'] ) && is_numeric( $field['checks']['max'] ) ) ? ' max="' . esc_attr( (string) $field['checks']['max'] ) . '"' : '';
		} elseif ( 'text' === $kind && $max > 0 ) {
			$attrs .= ' maxlength="' . $max . '"';
		}

		$list   = '';
		$fields = Evo_Support_Integrations::fields();
		if ( isset( $fields[ $kind ] ) && is_callable( $fields[ $kind ]['choices'] ?? null ) ) {
			$choices = array_slice( array_filter( array_map( 'strval', (array) call_user_func( $fields[ $kind ]['choices'] ) ) ), 0, 200 );
			if ( ! empty( $choices ) ) {
				$attrs .= ' list="' . esc_attr( $input . '-list' ) . '"';
				$list   = '<datalist id="' . esc_attr( $input . '-list' ) . '">' . implode(
					'',
					array_map(
						static function ( $choice ) {
							return '<option value="' . esc_attr( $choice ) . '"></option>';
						},
						$choices
					)
				) . '</datalist>';
			}
		}

		return self::line_markup( $box, $label, in_array( $kind, array( 'email', 'phone', 'website', 'number', 'date', 'time', 'text' ), true ) || isset( $fields[ $kind ] ) ? $kind : 'text', $type, $name, $text, $attrs . $req . $aria, $list );
	}

	private static function line_markup( array $box, string $label, string $kind, string $type, string $name, string $value, string $attrs, string $after = '' ): string {
		return self::kit_box( 'div', $kind, $box )
			. '<label class="wps-form-field__label" for="' . esc_attr( $box['id'] ) . '">' . $label . '</label>'
			. '<input id="' . esc_attr( $box['id'] ) . '" class="wps-form-field__control" type="' . $type . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . $attrs . '>' . $after
			. self::kit_hint( $box ) . '</div>';
	}

	private static function select_markup( array $field, string $kind, array $box, string $label, string $name, string $value, string $after = '' ): string {
		$country = 'country' === $kind;
		$first   = $country ? _x( 'Choose a country', 'Form field of a country', 'evo-support' ) : ( '' !== (string) ( $field['placeholder'] ?? '' ) ? (string) $field['placeholder'] : _x( 'Choose one', 'Form field: the first line of a dropdown', 'evo-support' ) );
		$options = array();
		if ( $country ) {
			foreach ( Evo_Support_Form_Answers::countries() as $code => $words ) {
				$options[ $code ] = $words;
			}
		} else {
			foreach ( (array) $field['options'] as $option ) {
				$options[ (string) $option['value'] ] = '' !== (string) $option['label'] ? (string) $option['label'] : (string) $option['value'];
			}
		}

		return self::kit_box( 'div', $kind, $box )
			. '<label class="wps-form-field__label" for="' . esc_attr( $box['id'] ) . '">' . $label . '</label>'
			. '<select id="' . esc_attr( $box['id'] ) . '" class="wps-form-field__control wps-form-field__select" name="' . esc_attr( $name ) . '"' . ( $country ? ' autocomplete="country"' : '' ) . ( ! empty( $field['required'] ) ? ' required=""' : '' ) . self::kit_aria( $box ) . '>'
			. self::options_markup( $first, $options, $value )
			. '</select>' . $after . self::kit_hint( $box ) . '</div>';
	}

	private static function other_label(): string {
		return _x( 'Other', 'Form field: the answer Other of a choice, with a line to type', 'evo-support' );
	}

	private static function other_words( array $field, string $id, string $text ): string {
		$posted = self::$drawing[ Evo_Support_Form_Answers::OTHER_POSTED ][ $id ] ?? '';
		if ( is_scalar( $posted ) && '' !== trim( (string) $posted ) ) {
			return trim( (string) $posted );
		}

		$known = array_map( 'strval', array_column( (array) $field['options'], 'value' ) );

		return '' !== $text && Evo_Support_Form_Answers::OTHER !== $text && ! in_array( $text, $known, true ) ? $text : '';
	}

	private static function other_line( string $input, string $id, string $words, string $label = '' ): string {
		return '<input type="text" id="' . esc_attr( $input . '-other' ) . '" class="wps-form-field__control wps-form-field__other" name="' . esc_attr( Evo_Support_Form_Answers::OTHER_POSTED . '[' . $id . ']' ) . '" value="' . esc_attr( $words ) . '" maxlength="' . Evo_Support_Form_Answers::OTHER_LONGEST . '"'
			. ' aria-label="' . esc_attr( '' !== $label ? $label : _x( 'Other, in your words', 'Form field: the line of the answer Other', 'evo-support' ) ) . '"'
			. ' placeholder="' . esc_attr( '' !== $label ? $label : _x( 'Your answer', 'Form field: the line of the answer Other, before anything is typed', 'evo-support' ) ) . '">';
	}

	private static function options_markup( string $first, array $options, string $value ): string {
		$html = '<option value=""' . ( '' === $value ? ' selected=""' : '' ) . '>' . esc_html( $first ) . '</option>';
		foreach ( $options as $one => $words ) {
			$html .= '<option value="' . esc_attr( (string) $one ) . '"' . ( (string) $one === $value ? ' selected=""' : '' ) . '>' . esc_html( (string) $words ) . '</option>';
		}

		return $html;
	}

	private static function address_markup( array $field, array $box, string $label, string $name, array $value ): string {
		$country = strtoupper( (string) ( $value['country'] ?? '' ) );
		if ( '' === $country ) {
			$country = strtoupper( Evo_Support_Client::country() );
		}
		$layout = Evo_Support_Form_Answers::layout( $country );
		$words  = array(
			'line'     => _x( 'Street and number', 'Form field of an address', 'evo-support' ),
			'city'     => _x( 'City', 'Form field of an address', 'evo-support' ),
			'postcode' => 'zip' === $layout['postcode'] ? _x( 'ZIP code', 'Form field of an address', 'evo-support' ) : ( 'postal' === $layout['postcode'] ? _x( 'Postal code', 'Form field of an address', 'evo-support' ) : _x( 'Postcode', 'Form field of an address', 'evo-support' ) ),
			'region'   => 'state' === $layout['region'] ? _x( 'State', 'Form field of an address', 'evo-support' ) : ( 'province' === $layout['region'] ? _x( 'Province', 'Form field of an address', 'evo-support' ) : ( 'county' === $layout['region'] ? _x( 'County', 'Form field of an address', 'evo-support' ) : _x( 'Region', 'Form field of an address', 'evo-support' ) ) ),
		);
		$auto   = array(
			'line'     => 'street-address',
			'city'     => 'address-level2',
			'postcode' => 'postal-code',
			'region'   => 'address-level1',
		);
		$aria   = self::kit_aria( $box );
		$id     = (string) $box['id'];
		$html   = self::kit_box( 'fieldset', 'address', $box ) . '<legend class="wps-form-field__label">' . $label . '</legend>';

		foreach ( $layout['rows'] as $row ) {
			$html .= '<div class="wps-form-field__row" data-parts="' . count( $row ) . '">';
			foreach ( $row as $part ) {
				$needed = ! empty( $field['required'] ) && in_array( $part, array( 'line', 'city' ), true );
				$html  .= '<label class="wps-form-field__sub" for="' . esc_attr( $id . '-' . $part ) . '" data-part="' . $part . '"><span class="wps-form-field__sub-label">' . esc_html( $words[ $part ] ) . '</span>'
					. '<input id="' . esc_attr( $id . '-' . $part ) . '" class="wps-form-field__control" name="' . esc_attr( $name . '[' . $part . ']' ) . '" autocomplete="' . $auto[ $part ] . '" value="' . esc_attr( (string) ( $value[ $part ] ?? '' ) ) . '"' . ( $needed ? ' required=""' : '' ) . $aria . '></label>';
			}
			$html .= '</div>';
		}

		$html .= '<label class="wps-form-field__sub" for="' . esc_attr( $id . '-country' ) . '" data-part="country"><span class="wps-form-field__sub-label">' . esc_html_x( 'Country', 'Form field of an address', 'evo-support' ) . '</span>'
			. '<select id="' . esc_attr( $id . '-country' ) . '" class="wps-form-field__control wps-form-field__select" name="' . esc_attr( $name . '[country]' ) . '" autocomplete="country"' . ( ! empty( $field['required'] ) ? ' required=""' : '' ) . $aria . '>'
			. self::options_markup( _x( 'Choose a country', 'Form field of a country', 'evo-support' ), Evo_Support_Form_Answers::countries(), $country )
			. '</select></label>';

		return $html . self::kit_hint( $box ) . '</fieldset>';
	}

	private static function invalid( array $box ): string {
		return $box['invalid'] || '' !== $box['error'] ? ' aria-invalid="true"' : '';
	}

	private static function kit_box( string $tag, string $kind, array $box, string $extra = '' ): string {
		$html = '<' . $tag . ' class="' . esc_attr( trim( 'wps-form-field' . ( $box['invalid'] || '' !== $box['error'] ? ' is-invalid' : '' ) . ' ' . $box['class'] ) ) . '" data-kind="' . esc_attr( $kind ) . '"';
		foreach ( $box['data'] as $name => $value ) {
			$html .= ' data-' . $name . '="' . esc_attr( (string) $value ) . '"';
		}

		return $html . $extra . '>';
	}

	private static function kit_hint( array $box ): string {
		$shown = '' !== $box['error'] ? $box['error'] : $box['help'];
		if ( '' === $shown ) {
			return '';
		}

		return '<span id="' . esc_attr( $box['id'] . '-hint' ) . '" class="wps-form-field__hint' . ( '' !== $box['error'] ? ' is-error' : '' ) . '">' . esc_html( $shown ) . '</span>';
	}

	private static function kit_described( array $box ): string {
		return '' !== $box['help'] || '' !== $box['error'] ? ' aria-describedby="' . esc_attr( $box['id'] . '-hint' ) . '"' : '';
	}

	private static function kit_aria( array $box ): string {
		return self::kit_described( $box ) . ( $box['invalid'] || '' !== $box['error'] ? ' aria-invalid="true"' : '' );
	}

	private static function kit_icon( string $name, int $size, ?float $stroke = null, string $class = '' ): string {
		$paths  = array(
			'check'  => array( 'M20 6 9 17l-5-5' ),
			'upload' => array( 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4', 'm17 8-5-5-5 5', 'M12 3v12' ),
		);
		$stroke = $stroke ?? max( 1.6, min( 2.9, ( 1.15 * 24 ) / $size ) );
		$html   = '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '"' . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . ' fill="none" stroke="currentColor" stroke-width="' . esc_attr( (string) $stroke ) . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
		foreach ( $paths[ $name ] ?? array() as $d ) {
			$html .= '<path d="' . esc_attr( $d ) . '"></path>';
		}

		return $html . '</svg>';
	}

	public static function consent_text( array $field, bool $html ): string {
		$words  = '' !== trim( (string) $field['text'] ) ? (string) $field['text'] : Evo_Support_Forms::default_consent();
		$site   = Evo_Support_Mail::site_name();
		$policy = __( 'privacy policy', 'evo-support' );
		$url    = (string) get_privacy_policy_url();

		if ( ! $html ) {
			return str_replace( array( '{site}', '{privacy policy}' ), array( $site, $policy ), $words );
		}

		$link = '' !== $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $policy ) . '</a>' : esc_html( $policy );

		return str_replace( array( '{site}', '{privacy policy}' ), array( esc_html( $site ), $link ), esc_html( $words ) );
	}

	private static function thanks_markup( array $posted ): string {
		$html  = '<div class="bspf-thanks" role="status" tabindex="-1">';
		$html .= '<span class="bspf-thanks__mark" aria-hidden="true">' . self::icon( 'check' ) . '</span>';
		$html .= '<span class="bspf-thanks__title">' . esc_html( (string) $posted['heading'] ) . '</span>';
		if ( '' !== (string) $posted['text'] ) {
			$html .= '<span class="bspf-thanks__text">' . esc_html( (string) $posted['text'] ) . '</span>';
		}
		$html .= '<span class="bspf-thanks__actions">';
		if ( '' !== (string) $posted['url'] ) {
			$html .= '<a class="bspf-button" href="' . esc_url( (string) $posted['url'] ) . '">' . esc_html( ! empty( $posted['chat'] ) ? __( 'Open the chat', 'evo-support' ) : __( 'See your request', 'evo-support' ) ) . '</a>';
		}
		$html .= '<a class="bspf-button is-plain" href="' . esc_url( remove_query_arg( self::POST_ARG, self::here() ) ) . '">' . esc_html__( 'Send another', 'evo-support' ) . '</a>';

		return $html . '</span></div>';
	}

	public static function thanks_words( array $form, string $first, int $number, string $email, bool $copied, bool $chat ): array {
		if ( $chat ) {
			return array(
				/* translators: %s: the visitor's first name */
				'heading' => '' !== trim( $first ) ? sprintf( __( 'Thanks, %s. The chat is open on this page.', 'evo-support' ), $first ) : __( 'Thanks. The chat is open on this page.', 'evo-support' ),
				/* translators: %s: an email address */
				'text'    => sprintf( __( 'The team answers there in a moment, and by email at %s if you leave.', 'evo-support' ), $email ),
			);
		}

		$thanks = (string) ( $form['after']['thanks'] ?? '' );
		$words  = '' !== trim( $thanks ) ? $thanks : Evo_Support_Forms::default_thanks();
		$sentences = preg_split( '/(?<=[.!?])\s+/u', trim( $words ) );
		$cut       = 0;
		foreach ( $sentences as $index => $sentence ) {
			if ( false !== strpos( $sentence, '{number}' ) ) {
				$cut = $index;
				break;
			}
		}
		$fill    = static function ( string $text ) use ( $first, $number, $email ): string {
			if ( '' === trim( $first ) ) {
				$text = (string) preg_replace( '/\s*,?\s*\{first name\}\s*(?=[.!?,])|\s*,\s*\{first name\}|\{first name\}\s*,?\s*/u', '', $text );
			}
			return str_replace( array( '{first name}', '{number}', '{email}' ), array( $first, (string) $number, $email ), $text );
		};
		$heading = $fill( implode( ' ', array_slice( $sentences, 0, $cut + 1 ) ) );
		$text    = $fill( implode( ' ', array_slice( $sentences, $cut + 1 ) ) );
		if ( $copied ) {
			$text = trim( $text . ' ' . __( 'A copy of what you sent is on its way to you.', 'evo-support' ) );
		}

		return array(
			'heading' => $heading,
			'text'    => $text,
		);
	}

	private static function side(): string {
		$ways = array();

		if ( Evo_Support_Widget::shows() ) {
			$ways[] = array( 'chat', '<button type="button" class="bspf-way__title bspf-link" data-lsf-chat>' . esc_html__( 'Chat with us', 'evo-support' ) . '</button>', '<span class="bspf-hint" data-lsf-online>' . esc_html( self::online_line() ) . '</span>' );
		}

		$tickets = Evo_Support_Tickets::ways();
		$address = (string) ( $tickets['email']['address'] ?? '' );
		if ( ! empty( $tickets['email']['on'] ) && is_email( $address ) ) {
			$ways[] = array( 'mail', '<a class="bspf-way__title bspf-link" href="' . esc_url( 'mailto:' . $address ) . '">' . esc_html( $address ) . '</a>', '<span class="bspf-hint">' . esc_html__( 'Emails reach the same team, as requests.', 'evo-support' ) . '</span>' );
		}

		if ( class_exists( 'Evo_Support_Knowledge' ) && Evo_Support_Knowledge::help_on() ) {
			$url = get_post_type_archive_link( Evo_Support_Knowledge::POST_TYPE );
			if ( $url ) {
				$ways[] = array( 'book', '<a class="bspf-way__title bspf-link" href="' . esc_url( $url ) . '">' . esc_html__( 'Help center', 'evo-support' ) . '</a>', '<span class="bspf-hint">' . esc_html( self::topics_line() ) . '</span>' );
			}
		}

		$hours = self::hours_lines();
		if ( ! empty( $hours ) ) {
			$ways[] = array( 'clock', '<strong class="bspf-way__title">' . esc_html( $hours[0] ) . '</strong>', '<span class="bspf-hint">' . esc_html( $hours[1] ) . '</span>' );
		}

		if ( empty( $ways ) ) {
			return '';
		}

		$html = '<aside class="bspf-side" aria-label="' . esc_attr__( 'Other ways to reach us', 'evo-support' ) . '">';
		foreach ( $ways as $way ) {
			$html .= '<div class="bspf-way"><span class="bspf-way__icon" aria-hidden="true">' . self::icon( $way[0] ) . '</span><span class="bspf-way__text">' . $way[1] . $way[2] . '</span></div>';
		}

		return $html . '</aside>';
	}

	public static function online_line(): string {
		$names = array();
		foreach ( Evo_Support_Identities::distinct( Evo_Support_Rest::team_for_visitors() ) as $member ) {
			if ( ! empty( $member['online'] ) ) {
				$names[] = (int) ( $member['as'] ?? 0 ) > 0 ? Evo_Support_Identities::called( $member ) : Evo_Support_Form_Send::first_name( (string) $member['name'] );
			}
		}

		switch ( count( $names ) ) {
			case 0:
				return __( 'Nobody is online now. Write to us and we answer by email.', 'evo-support' );
			case 1:
				/* translators: %s: a team member's first name */
				return sprintf( __( '%s is online now.', 'evo-support' ), $names[0] );
			case 2:
				/* translators: 1, 2: team members' first names */
				return sprintf( __( '%1$s and %2$s are online now.', 'evo-support' ), $names[0], $names[1] );
		}

		/* translators: 1, 2: team members' first names, 3: how many more are online */
		return sprintf( _n( '%1$s, %2$s and %3$d more are online now.', '%1$s, %2$s and %3$d more are online now.', count( $names ) - 2, 'evo-support' ), $names[0], $names[1], count( $names ) - 2 );
	}

	private static function topics_line(): string {
		$terms = get_terms(
			array(
				'taxonomy'   => Evo_Support_Knowledge::TAXONOMY,
				'hide_empty' => true,
				'number'     => 3,
				'orderby'    => 'count',
				'order'      => 'DESC',
			)
		);
		$names = is_array( $terms ) ? array_map( static function ( $term ) { return html_entity_decode( $term->name, ENT_QUOTES ); }, $terms ) : array();

		return empty( $names ) ? __( 'Answers to what is asked most.', 'evo-support' ) : implode( ', ', $names ) . '.';
	}

	public static function hours_lines(): array {
		global $wp_locale;

		if ( ! Evo_Support_Hours::on() ) {
			return array();
		}

		$order  = array( 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6, 'sun' => 0 );
		$groups = array();
		foreach ( (array) Evo_Support_Settings::get( 'hours' ) as $day ) {
			if ( empty( $day['open'] ) || ! isset( $order[ $day['key'] ] ) ) {
				$groups[] = null;
				continue;
			}
			$span = $day['from'] . '|' . $day['to'];
			$last = count( $groups ) - 1;
			if ( $last >= 0 && null !== $groups[ $last ] && $groups[ $last ]['span'] === $span ) {
				$groups[ $last ]['to'] = $day['key'];
				continue;
			}
			$groups[] = array(
				'span' => $span,
				'from' => $day['key'],
				'to'   => $day['key'],
				'open' => $day['from'],
				'shut' => $day['to'],
			);
		}

		$lines = array();
		$time  = static function ( string $at ): string {
			list( $h, $m ) = array_map( 'intval', explode( ':', $at ) );
			return wp_date( (string) get_option( 'time_format' ), mktime( $h, $m, 0, 1, 1, 2026 ), new DateTimeZone( 'UTC' ) );
		};
		foreach ( array_filter( $groups ) as $group ) {
			$first = $wp_locale->get_weekday( $order[ $group['from'] ] );
			$days  = $group['from'] === $group['to']
				? $first
				/* translators: 1: the first day, 2: the last day, of days with the same hours */
				: sprintf( __( '%1$s to %2$s', 'evo-support' ), $first, $wp_locale->get_weekday( $order[ $group['to'] ] ) );
			/* translators: 1: days, 2: when the team starts, 3: when it stops */
			$lines[] = sprintf( __( '%1$s %2$s to %3$s', 'evo-support' ), $days, $time( $group['open'] ), $time( $group['shut'] ) );
		}

		if ( empty( $lines ) ) {
			return array();
		}

		$zone  = wp_timezone_string();
		$place = false !== strpos( $zone, '/' ) ? str_replace( '_', ' ', substr( $zone, strrpos( $zone, '/' ) + 1 ) ) : 'UTC' . ( '+00:00' === $zone ? '' : $zone );
		/* translators: %s: a city, the site's time zone, such as Berlin */
		$where = sprintf( __( '%s time', 'evo-support' ), $place );
		$rest  = array_slice( $lines, 1 );

		return array( $lines[0], empty( $rest ) ? $where . '.' : implode( ', ', $rest ) . ', ' . $where . '.' );
	}

	private static function icon( string $name ): string {
		$paths = array(
			'check'  => '<path d="M20 6 9 17l-5-5"/>',
			'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
			'chat'   => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
			'mail'   => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-10 6L2 7"/>',
			'book'   => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
			'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		);

		return '<svg class="bspf-icon bspf-icon--' . $name . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">' . ( $paths[ $name ] ?? '' ) . '</svg>';
	}

	private static function here(): string {
		$id = (int) get_queried_object_id();
		if ( $id > 0 && is_singular() ) {
			return (string) get_permalink( $id );
		}

		$uri  = (string) add_query_arg( array() );
		$base = rtrim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( '' !== $base && 0 === strpos( $uri, $base . '/' ) ) {
			$uri = substr( $uri, strlen( $base ) );
		}

		return home_url( $uri );
	}

	public static function handle_post(): void {
		$key = isset( $_GET[ self::POST_ARG ] ) ? sanitize_key( wp_unslash( (string) $_GET[ self::POST_ARG ] ) ) : '';
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( (string) $_SERVER['REQUEST_METHOD'] ) ) ) : '';
		if ( '' === $key || 'POST' !== $method ) {
			return;
		}

		$form = Evo_Support_Forms::get( $key );
		if ( ! $form ) {
			return;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		}
		nocache_headers();

		$nonced = isset( $_POST[ Evo_Support_Form_Send::NONCE ] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ Evo_Support_Form_Send::NONCE ] ) ), 'evo_support_form_' . $key );

		$post = array();
		foreach ( array( Evo_Support_Form_Send::TOKEN, Evo_Support_Form_Send::TRAP, Evo_Support_Form_Send::NONCE, Evo_Support_Form_Send::ANSWER, Evo_Support_Form_Send::KEEP, Evo_Support_Form_Send::QUERY, Evo_Support_Form_Send::FOLLOWS, Evo_Support_Form_Send::PICK, Evo_Support_Form_Send::PANEL, Evo_Support_Form_Send::CAN_CAPTCHA ) as $name ) {
			if ( isset( $_POST[ $name ] ) && is_scalar( $_POST[ $name ] ) ) {
				$post[ $name ] = sanitize_text_field( wp_unslash( (string) $_POST[ $name ] ) );
			}
		}
		if ( isset( $_POST[ Evo_Support_Form_Send::PAGE ] ) && is_scalar( $_POST[ Evo_Support_Form_Send::PAGE ] ) ) {
			$post[ Evo_Support_Form_Send::PAGE ] = absint( wp_unslash( $_POST[ Evo_Support_Form_Send::PAGE ] ) );
		}
		foreach ( array( Evo_Support_Form_Send::ANSWERS, Evo_Support_Form_Answers::OTHER_POSTED ) as $name ) {
			if ( isset( $_POST[ $name ] ) && is_array( $_POST[ $name ] ) ) {
				$post[ $name ] = map_deep( wp_unslash( $_POST[ $name ] ), 'sanitize_textarea_field' );
			}
		}
		$files = array();
		foreach ( (array) ( $form['fields'] ?? array() ) as $field ) {
			$name = Evo_Support_Form_Send::FILES . (string) ( $field['id'] ?? '' );
			if ( 'files' !== (string) ( $field['kind'] ?? '' ) ) {
				continue;
			}
			if ( isset( $_POST[ $name ] ) && is_array( $_POST[ $name ] ) ) {
				$post[ $name ] = array_values( array_filter( array_map( 'absint', wp_unslash( $_POST[ $name ] ) ) ) );
			}
			if ( isset( $_FILES[ $name ]['name'], $_FILES[ $name ]['tmp_name'] ) ) {
				$files[ $name ] = array(
					'name'     => map_deep( $_FILES[ $name ]['name'], 'sanitize_file_name' ),
					'type'     => map_deep( $_FILES[ $name ]['type'] ?? '', 'sanitize_mime_type' ),
					'tmp_name' => map_deep( $_FILES[ $name ]['tmp_name'], 'sanitize_text_field' ),
					'error'    => map_deep( $_FILES[ $name ]['error'] ?? 0, 'absint' ),
					'size'     => map_deep( $_FILES[ $name ]['size'] ?? 0, 'absint' ),
				);
			}
		}

		if ( empty( $post ) ) {
			self::$posted[ $key ] = array(
				'ok'     => false,
				'error'  => __( 'The files are too large to send together. Send fewer or smaller ones.', 'evo-support' ),
				'fields' => array(),
				'values' => array(),
			);
			return;
		}

		if ( is_user_logged_in() && ! $nonced ) {
			self::$posted[ $key ] = array(
				'ok'     => false,
				'error'  => __( 'This page was open for a long time. Check what you wrote and send again.', 'evo-support' ),
				'fields' => array(),
				'values' => map_deep( (array) ( $post[ Evo_Support_Form_Send::ANSWERS ] ?? array() ), 'sanitize_textarea_field' ),
			);
			return;
		}

		self::$posted[ $key ] = Evo_Support_Form_Send::send( $form, $post, $files, false );
		$query                = json_decode( sanitize_text_field( (string) ( is_scalar( $post[ Evo_Support_Form_Send::QUERY ] ?? '' ) ? $post[ Evo_Support_Form_Send::QUERY ] ?? '' : '' ) ), true );
		self::$posted[ $key ]['query'] = is_array( $query ) ? map_deep( $query, 'sanitize_text_field' ) : array();
		self::$posted[ $key ][ Evo_Support_Form_Answers::OTHER_POSTED ] = isset( $post[ Evo_Support_Form_Answers::OTHER_POSTED ] ) && is_array( $post[ Evo_Support_Form_Answers::OTHER_POSTED ] ) ? array_map( 'sanitize_text_field', array_filter( $post[ Evo_Support_Form_Answers::OTHER_POSTED ], 'is_scalar' ) ) : array();

		$redirect = (string) ( self::$posted[ $key ]['redirect'] ?? '' );
		if ( ! empty( self::$posted[ $key ]['ok'] ) && '' !== $redirect ) {
			$host  = (string) wp_parse_url( $redirect, PHP_URL_HOST );
			$allow = static function ( $hosts ) use ( $host ) {
				return '' === $host ? (array) $hosts : array_merge( (array) $hosts, array( $host ) );
			};
			add_filter( 'allowed_redirect_hosts', $allow );
			$sent = wp_safe_redirect( $redirect, 303 );
			remove_filter( 'allowed_redirect_hosts', $allow );
			if ( $sent ) {
				exit;
			}
		}

		$token = sanitize_text_field( (string) ( is_scalar( $post[ Evo_Support_Form_Send::TOKEN ] ?? '' ) ? $post[ Evo_Support_Form_Send::TOKEN ] ?? '' : '' ) );
		$age   = Evo_Support_Form_Send::token_age( $key, $token );
		if ( empty( self::$posted[ $key ]['ok'] ) && null !== $age && $age >= Evo_Support_Form_Send::FASTEST && $age < Evo_Support_Form_Send::LONGEST - HOUR_IN_SECONDS ) {
			self::$posted[ $key ]['token'] = $token;
		}
	}

	public static function posted( string $key ): ?array {
		return self::$posted[ $key ] ?? null;
	}

	public static function reset(): void {
		self::$posted = array();
		self::$drawn  = 0;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Form_Page', 'init' ) );
