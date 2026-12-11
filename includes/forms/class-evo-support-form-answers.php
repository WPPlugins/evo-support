<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Form_Answers {

	const LAYOUT = array( 'heading', 'textblock', 'divider', 'page' );
	const LINES  = array( 'text', 'email', 'phone', 'website', 'date', 'time', 'dropdown', 'one', 'country', 'hidden' );

	const CHOICE = array( 'dropdown', 'one' );
	const LISTS  = array( 'checkboxes', 'many' );

	const LONGEST = 20000;

	const OTHER         = '__other';
	const OTHER_LONGEST = 200;
	const OTHER_POSTED  = 'lsf_other';

	const LAYOUTS = array(
		'US' => array( array( array( 'line' ), array( 'city', 'region', 'postcode' ) ), 'state', 'zip' ),
		'CA' => array( array( array( 'line' ), array( 'city', 'region', 'postcode' ) ), 'province', 'postal' ),
		'AU' => array( array( array( 'line' ), array( 'city', 'region', 'postcode' ) ), 'state', 'postcode' ),
		'GB' => array( array( array( 'line' ), array( 'city' ), array( 'postcode' ) ), '', 'postcode' ),
		'IE' => array( array( array( 'line' ), array( 'city', 'region' ), array( 'postcode' ) ), 'county', 'postcode' ),
		'IT' => array( array( array( 'line' ), array( 'postcode', 'city', 'region' ) ), 'province', 'postcode' ),
		'ES' => array( array( array( 'line' ), array( 'postcode', 'city' ), array( 'region' ) ), 'province', 'postcode' ),
	);

	const POSTCODE_FIRST = array( 'DE', 'AT', 'CH', 'FR', 'BE', 'NL', 'PL', 'PT', 'HR', 'DK', 'SE', 'NO', 'FI', 'CZ', 'IL' );

	const COUNTRIES = 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS XK YE YT ZA ZM ZW';

	private static $names = null;

	public static function parse( array $form, array $given, array $other = array() ): array {
		$out = array();

		foreach ( (array) $form['fields'] as $field ) {
			$id   = (string) $field['id'];
			$kind = (string) $field['kind'];
			if ( in_array( $kind, self::LAYOUT, true ) || 'files' === $kind || ! array_key_exists( $id, $given ) ) {
				continue;
			}

			$value = self::read( $field, $given[ $id ] );
			if ( ( ! empty( $field['other'] ) && in_array( $kind, array( 'one', 'checkboxes' ), true ) ) || self::OTHER === $value ) {
				$value = self::fold_other( $value, $other[ $id ] ?? '' );
			}
			if ( null !== $value ) {
				$out[ $id ] = $value;
			}
		}

		return $out;
	}

	public static function fold_other( $value, $words ) {
		$words = is_scalar( $words ) ? trim( mb_substr( sanitize_text_field( (string) $words ), 0, self::OTHER_LONGEST ) ) : '';

		if ( is_array( $value ) ) {
			$list = array();
			foreach ( $value as $one ) {
				$one = self::OTHER === $one ? $words : $one;
				if ( '' !== $one && ! in_array( $one, $list, true ) ) {
					$list[] = $one;
				}
			}
			return empty( $list ) ? null : $list;
		}

		if ( self::OTHER === $value ) {
			return '' === $words ? null : $words;
		}

		return $value;
	}

	public static function read( array $field, $raw ) {
		$kind = (string) $field['kind'];
		$line = static function ( $value, bool $lines = false ): string {
			$value = is_scalar( $value ) ? (string) $value : '';
			$value = $lines ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );

			return trim( mb_substr( $value, 0, self::LONGEST ) );
		};

		switch ( $kind ) {
			case 'paragraph':
				$value = $line( $raw, true );
				return '' === $value ? null : $value;

			case 'number':
				$value = $line( $raw );
				return '' === $value ? null : ( is_numeric( $value ) ? 0 + $value : $value );

			case 'rating':
			case 'scale':
				$value = $line( $raw );
				return '' === $value ? null : ( is_numeric( $value ) ? 0 + $value : $value );

			case 'checkboxes':
			case 'many':
				$list = array();
				foreach ( is_array( $raw ) ? $raw : ( '' === $line( $raw ) ? array() : array( $raw ) ) as $one ) {
					$one = self::option_value( $field, $line( $one ) );
					if ( '' !== $one && ! in_array( $one, $list, true ) ) {
						$list[] = $one;
					}
				}
				return empty( $list ) ? null : $list;

			case 'name':
				if ( 2 === (int) ( $field['parts'] ?? 1 ) ) {
					$parts = is_array( $raw ) ? $raw : array( 'first' => $raw );
					$value = array(
						'first' => mb_substr( $line( $parts['first'] ?? '' ), 0, 100 ),
						'last'  => mb_substr( $line( $parts['last'] ?? '' ), 0, 100 ),
					);
					return '' === $value['first'] && '' === $value['last'] ? null : $value;
				}
				$value = is_array( $raw ) ? trim( $line( $raw['first'] ?? '' ) . ' ' . $line( $raw['last'] ?? '' ) ) : $line( $raw );
				return '' === $value ? null : mb_substr( $value, 0, 200 );

			case 'address':
				$parts = is_array( $raw ) ? $raw : array();
				$value = array();
				foreach ( array( 'line', 'city', 'postcode', 'region', 'country' ) as $part ) {
					$value[ $part ] = mb_substr( $line( $parts[ $part ] ?? '' ), 0, 200 );
				}
				$value['country'] = strtoupper( $value['country'] );
				return '' === implode( '', array_diff_key( $value, array( 'country' => true ) ) ) ? null : $value;

			case 'consent':
				return empty( $raw ) || ( is_array( $raw ) && empty( $raw['agreed'] ) ) ? null : true;

			case 'country':
				$value = strtoupper( $line( $raw ) );
				return '' === $value ? null : $value;

			case 'dropdown':
			case 'one':
				$value = self::option_value( $field, $line( $raw ) );
				return '' === $value ? null : $value;
		}

		$value = $line( $raw );

		return '' === $value ? null : $value;
	}

	private static function option_value( array $field, string $given ): string {
		$by_label = '';
		foreach ( (array) ( $field['options'] ?? array() ) as $option ) {
			if ( (string) $option['value'] === $given ) {
				return $given;
			}
			if ( '' === $by_label && (string) $option['label'] === $given ) {
				$by_label = (string) $option['value'];
			}
		}

		return '' !== $by_label ? $by_label : $given;
	}

	public static function context( array $query, int $page ): array {
		$clean = array();
		foreach ( array_slice( $query, 0, 50, true ) as $key => $value ) {
			if ( is_scalar( $value ) ) {
				$clean[ sanitize_key( (string) $key ) ] = mb_substr( sanitize_text_field( (string) $value ), 0, 255 );
			}
		}

		return array(
			'query' => $clean,
			'page'  => $page,
		);
	}

	public static function defaults( array $form, array $context, array $from = array() ): array {
		$out = array();

		foreach ( (array) $form['fields'] as $field ) {
			$source = (string) ( $field['default']['from'] ?? '' );
			if ( '' === $source || ( ! empty( $from ) && ! in_array( $source, $from, true ) ) ) {
				continue;
			}

			$value = self::default_of( $field, $context );
			if ( '' !== $value ) {
				$out[ (string) $field['id'] ] = 2 === (int) ( $field['parts'] ?? 1 ) && 'name' === $field['kind'] ? self::split_name( $value ) : $value;
			}
		}

		return $out;
	}

	public static function default_of( array $field, array $context ): string {
		$value = self::source_of( $field, $context );
		if ( '' !== $value || in_array( (string) ( $field['default']['from'] ?? '' ), array( '', 'fixed' ), true ) ) {
			return $value;
		}

		return (string) ( $field['default']['none'] ?? '' );
	}

	private static function source_of( array $field, array $context ): string {
		$source = (string) ( $field['default']['from'] ?? '' );
		$key    = (string) ( $field['default']['value'] ?? '' );

		switch ( $source ) {
			case 'fixed':
				return $key;

			case 'query':
				return (string) ( $context['query'][ sanitize_key( $key ) ] ?? '' );

			case 'user':
				return self::user_value( $key );

			case 'visitor':
				return self::visitor_value( $key );

			case 'page':
				$post = (int) ( $context['page'] ?? 0 ) > 0 ? get_post( (int) $context['page'] ) : null;
				if ( ! $post || 'publish' !== $post->post_status || '' !== (string) $post->post_password || ! is_post_type_viewable( $post->post_type ) ) {
					return '';
				}
				return 'title' === $key ? html_entity_decode( get_the_title( $post ), ENT_QUOTES ) : (string) get_permalink( $post );
		}

		return '';
	}

	private static function user_value( string $key ): string {
		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			return '';
		}

		switch ( $key ) {
			case 'email':
				return (string) $user->user_email;
			case 'first':
				return (string) $user->first_name;
			case 'last':
				return (string) $user->last_name;
			case 'login':
				return (string) $user->user_login;
			case 'id':
				return (string) $user->ID;
		}

		return (string) $user->display_name;
	}

	private static function visitor_value( string $key ): string {
		if ( in_array( $key, array( 'name', 'email' ), true ) ) {
			if ( is_user_logged_in() ) {
				return self::user_value( $key );
			}
			$guest   = Evo_Support_Visitors::guest_id();
			$account = $guest < 0 ? Evo_Support_Visitors::account( $guest ) : null;

			return $account ? (string) ( $account[ $key ] ?? '' ) : '';
		}

		if ( 'country' === $key || 'city' === $key ) {
			return (string) Evo_Support_Client::location()[ $key ];
		}

		if ( 'language' === $key ) {
			$header = isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) : '';

			return (string) preg_replace( '/[,;].*$/', '', $header );
		}

		if ( 'browser' === $key ) {
			return self::browser( isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_USER_AGENT'] ) ) : '' );
		}

		return '';
	}

	public static function browser( string $agent ): string {
		$name = '';
		foreach ( array( 'Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Version' => 'Safari' ) as $mark => $browser ) {
			if ( preg_match( '#' . $mark . '/(\d+)#', $agent, $m ) ) {
				$name = $browser . ' ' . $m[1];
				break;
			}
		}
		$system = '';
		foreach ( array( 'iPhone' => 'iOS', 'iPad' => 'iPadOS', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS X' => 'macOS', 'Linux' => 'Linux' ) as $mark => $os ) {
			if ( false !== strpos( $agent, $mark ) ) {
				$system = $os;
				break;
			}
		}

		if ( '' === $name ) {
			return $system;
		}

		/* translators: 1: a browser and its version, as Firefox 140, 2: a system, as Windows */
		return '' === $system ? $name : sprintf( __( '%1$s on %2$s', 'evo-support' ), $name, $system );
	}

	private static function split_name( string $name ): array {
		$parts = preg_split( '/\s+/u', trim( $name ), 2 );

		return array(
			'first' => (string) ( $parts[0] ?? '' ),
			'last'  => (string) ( $parts[1] ?? '' ),
		);
	}

	public static function words( array $field, string $code ): string {
		$own = trim( (string) ( $field['checks']['message'] ?? '' ) );
		if ( '' !== $own && 'required' !== $code ) {
			return $own;
		}

		$min  = (int) ( $field['checks']['min'] ?? 0 );
		$max  = (int) ( $field['checks']['max'] ?? 0 );
		$kind = (string) $field['kind'];

		switch ( $code ) {
			case 'required':
				if ( 'consent' === $kind ) {
					return _x( 'Agree to send', 'Form error: a box to agree to, not ticked', 'evo-support' );
				}
				if ( 'files' === $kind ) {
					return _x( 'Add a file', 'Form error: a field of files, none added', 'evo-support' );
				}
				if ( in_array( $kind, array( 'one', 'dropdown', 'checkboxes', 'many', 'rating', 'scale', 'country' ), true ) ) {
					return _x( 'Choose an answer', 'Form error: a choice, none picked', 'evo-support' );
				}
				if ( 'email' === $kind ) {
					return _x( 'Write your email address, so the answer reaches you', 'Form error: an email left empty', 'evo-support' );
				}
				return _x( 'Fill this in', 'Form error: a field left empty', 'evo-support' );
			case 'too_short':
				/* translators: %d: how many characters at least */
				return sprintf( _nx( 'Write at least %d character', 'Write at least %d characters', $min, 'Form error', 'evo-support' ), $min );
			case 'too_long':
				$max = $max > 0 ? $max : ( 'paragraph' === $kind ? 10000 : 1000 );
				/* translators: %d: how many characters at most */
				return sprintf( _nx( 'Write at most %d character', 'Write at most %d characters', $max, 'Form error', 'evo-support' ), $max );
			case 'too_low':
				/* translators: %s: the lowest number */
				return sprintf( _x( 'The lowest is %s', 'Form error: a number under the lowest', 'evo-support' ), (string) ( $field['checks']['min'] ?? 0 ) );
			case 'too_high':
				/* translators: %s: the highest number */
				return sprintf( _x( 'The highest is %s', 'Form error: a number over the highest', 'evo-support' ), (string) ( $field['checks']['max'] ?? 0 ) );
			case 'too_few':
				/* translators: %d: how many answers at least */
				return sprintf( _nx( 'Choose at least %d answer', 'Choose at least %d answers', $min, 'Form error', 'evo-support' ), $min );
			case 'too_many':
				/* translators: %d: how many answers at most */
				return sprintf( _nx( 'Choose at most %d answer', 'Choose at most %d answers', $max, 'Form error', 'evo-support' ), $max );
			case 'letters':
				return _x( 'Use letters only', 'Form error', 'evo-support' );
			case 'digits':
				return _x( 'Use numbers only', 'Form error', 'evo-support' );
			case 'postcode':
				return _x( 'Check the postcode', 'Form error', 'evo-support' );
			case 'pattern':
				return _x( 'Check how this is written', 'Form error: an answer not in the shape asked', 'evo-support' );
			case 'email':
				return _x( 'Check the address, it does not look like an email', 'Form error', 'evo-support' );
			case 'phone':
				return _x( 'Check the number, with its country code if it is not local', 'Form error', 'evo-support' );
			case 'website':
				return _x( 'Check the address of the website', 'Form error', 'evo-support' );
			case 'number':
				return _x( 'Write a number', 'Form error', 'evo-support' );
			case 'date':
				return _x( 'Choose a day', 'Form error', 'evo-support' );
			case 'time':
				return _x( 'Choose a time', 'Form error', 'evo-support' );
			case 'option':
				return _x( 'Choose one of the answers', 'Form error', 'evo-support' );
			case 'country':
				return _x( 'Choose a country', 'Form field of a country', 'evo-support' );
			case 'rating':
				return _x( 'Choose a rating', 'Form error', 'evo-support' );
			case 'scale':
				return _x( 'Choose a number on the scale', 'Form error', 'evo-support' );
			case 'files':
				return _x( 'A file did not go up, add it again', 'Form error', 'evo-support' );
			case 'files_most':
				$most = (int) ( $field['checks']['most'] ?? 5 );
				/* translators: %d: how many files at most */
				return sprintf( _nx( 'Add at most %d file', 'Add at most %d files', $most, 'Form error', 'evo-support' ), $most );
		}

		return _x( 'Check this answer', 'Form error: any other', 'evo-support' );
	}

	public static function messages( array $form ): array {
		$by_kind = array(
			'text'       => array( 'too_short', 'too_long', 'letters', 'digits', 'postcode', 'pattern' ),
			'paragraph'  => array( 'too_short', 'too_long', 'letters', 'digits', 'postcode', 'pattern' ),
			'email'      => array( 'email' ),
			'phone'      => array( 'phone' ),
			'website'    => array( 'website' ),
			'number'     => array( 'number', 'too_low', 'too_high' ),
			'date'       => array( 'date' ),
			'time'       => array( 'time' ),
			'dropdown'   => array( 'option' ),
			'one'        => array( 'option' ),
			'checkboxes' => array( 'option', 'too_few', 'too_many' ),
			'many'       => array( 'option', 'too_few', 'too_many' ),
			'name'       => array( 'too_long' ),
			'address'    => array( 'too_long', 'country' ),
			'country'    => array( 'country' ),
			'rating'     => array( 'rating' ),
			'scale'      => array( 'scale' ),
			'files'      => array( 'files', 'files_most' ),
		);
		$out     = array();

		foreach ( (array) $form['fields'] as $field ) {
			$kind = (string) $field['kind'];
			if ( in_array( $kind, self::LAYOUT, true ) || 'hidden' === $kind ) {
				continue;
			}
			$words = array( 'required' => self::words( $field, 'required' ) );
			foreach ( $by_kind[ $kind ] ?? array() as $code ) {
				$words[ $code ] = self::words( $field, $code );
			}
			$out[ (string) $field['id'] ] = $words;
		}

		return $out;
	}

	public static function display( array $field, $value ): string {
		$kind  = (string) $field['kind'];
		$label = static function ( $one ) use ( $field ): string {
			foreach ( (array) ( $field['options'] ?? array() ) as $option ) {
				if ( (string) $option['value'] === (string) $one ) {
					return '' !== (string) $option['label'] ? (string) $option['label'] : (string) $option['value'];
				}
			}
			return (string) $one;
		};

		switch ( $kind ) {
			case 'dropdown':
			case 'one':
				return $label( is_scalar( $value ) ? $value : '' );
			case 'checkboxes':
			case 'many':
				return implode( ', ', array_map( $label, (array) $value ) );
			case 'name':
				return is_array( $value ) ? trim( (string) ( $value['first'] ?? '' ) . ' ' . (string) ( $value['last'] ?? '' ) ) : (string) $value;
			case 'address':
				$value = (array) $value;
				if ( '' !== (string) ( $value['country'] ?? '' ) ) {
					$value['country'] = self::country_name( (string) $value['country'] );
				}
				return implode( ', ', array_filter( array_map( 'strval', array( $value['line'] ?? '', trim( ( $value['postcode'] ?? '' ) . ' ' . ( $value['city'] ?? '' ) ), $value['region'] ?? '', $value['country'] ?? '' ) ) ) );
			case 'country':
				return self::country_name( (string) $value );
			case 'rating':
				$most = (int) ( $field['most'] ?? 5 );
				/* translators: 1: the stars given, 2: of how many */
				return sprintf( _n( '%1$d star of %2$d', '%1$d stars of %2$d', (int) $value, 'evo-support' ), (int) $value, $most );
			case 'consent':
				return __( 'Agreed', 'evo-support' );
		}

		return is_scalar( $value ) ? (string) $value : '';
	}

	public static function countries(): array {
		if ( null !== self::$names ) {
			return self::$names;
		}

		$codes  = explode( ' ', self::COUNTRIES );
		$locale = determine_locale();
		$store  = function_exists( 'WC' ) && WC()->countries ? (array) WC()->countries->get_countries() : array();
		$names  = array();
		foreach ( $codes as $code ) {
			$name = class_exists( 'Locale' ) ? (string) Locale::getDisplayRegion( '-' . $code, $locale ) : '';
			if ( '' === $name || $name === $code ) {
				$name = isset( $store[ $code ] ) ? html_entity_decode( wp_strip_all_tags( (string) $store[ $code ] ), ENT_QUOTES ) : $code;
			}
			$names[ $code ] = $name;
		}

		if ( class_exists( 'Collator' ) ) {
			$collator = new Collator( $locale );
			uasort(
				$names,
				static function ( $a, $b ) use ( $collator ) {
					return (int) $collator->compare( $a, $b );
				}
			);
		} else {
			asort( $names, SORT_STRING | SORT_FLAG_CASE );
		}

		self::$names = $names;

		return $names;
	}

	public static function country_name( string $code ): string {
		$code = strtoupper( $code );

		return self::countries()[ $code ] ?? $code;
	}

	public static function layout( string $country ): array {
		if ( isset( self::LAYOUTS[ $country ] ) ) {
			list( $rows, $region, $postcode ) = self::LAYOUTS[ $country ];
		} elseif ( in_array( $country, self::POSTCODE_FIRST, true ) ) {
			list( $rows, $region, $postcode ) = array( array( array( 'line' ), array( 'postcode', 'city' ) ), '', 'postcode' );
		} else {
			list( $rows, $region, $postcode ) = array( array( array( 'line' ), array( 'city', 'region' ), array( 'postcode' ) ), 'region', 'postcode' );
		}

		return array(
			'rows'     => $rows,
			'region'   => $region,
			'postcode' => $postcode,
		);
	}
}
