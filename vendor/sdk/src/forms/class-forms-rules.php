<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Forms_Rules' ) ) {
    final class WordPlus_SDK_Forms_Rules
    {

        const LIMITS = array(
            'forms'          => 50,
            'fields'         => 100,
            'options'        => 50,
            'key'            => 64,
            'pattern'        => 200,
            'patternInput'   => 1000,
            'text'           => 1000,
            'paragraph'      => 10000,
            'email'          => 254,
            'stars'          => 10,
            'conditionDepth' => 8,
            'other'          => 200,
        );

        const OTHER = '__other';

        const KINDS = array( 'text', 'paragraph', 'email', 'phone', 'number', 'website', 'dropdown', 'one', 'checkboxes', 'many', 'date', 'time', 'name', 'address', 'country', 'rating', 'scale', 'files', 'consent', 'heading', 'textblock', 'divider', 'page', 'hidden' );

        const LAYOUT_KINDS = array( 'heading', 'textblock', 'divider', 'page' );

        const CHOICE_KINDS = array( 'dropdown', 'one' );

        const LIST_KINDS = array( 'checkboxes', 'many' );

        const TESTS = array( 'is', 'not', 'in', 'contains', 'empty', 'filled', 'over', 'under', 'before', 'after' );

        const ANSWER_ERRORS = array( 'required', 'too_short', 'too_long', 'too_low', 'too_high', 'too_few', 'too_many', 'letters', 'digits', 'postcode', 'pattern', 'email', 'phone', 'website', 'number', 'date', 'time', 'option', 'country', 'rating', 'scale', 'files', 'files_most', 'invalid' );

        const DEFINITION_ERRORS = array( 'form_key', 'fields_most', 'field_id', 'field_twice', 'condition_field', 'condition_loop', 'no_email', 'page_empty', 'jump_missing', 'options_none', 'options_most', 'option_twice', 'pattern', 'range' );

        const DEFINITION_WARNINGS = array( 'kind', 'no_label', 'jump_back', 'condition_test' );

        const FIELD_DEFAULTS = array(
            'label'       => '',
            'placeholder' => '',
            'help'        => '',
            'required'    => false,
            'default'     => array( 'from' => '', 'value' => '', 'none' => '' ),
            'checks'      => array( 'min' => null, 'max' => null, 'shape' => '', 'pattern' => '', 'message' => '', 'types' => array(), 'most' => 5, 'size' => 10 ),
            'width'       => 'full',
            'css'         => '',
            'side'        => false,
            'private'     => false,
            'show'        => null,
            'options'     => array(),
            'other'       => false,
            'shown'       => 'buttons',
            'parts'       => 1,
            'most'        => 5,
            'from'        => 0,
            'to'          => 10,
            'ends'        => array( '', '' ),
            'text'        => '',
            'level'       => 2,
            'name'        => '',
            'next'        => array(),
        );

        private const SPACE = '\x{9}-\x{d}\x{20}\x{a0}\x{1680}\x{2000}-\x{200a}\x{2028}\x{2029}\x{202f}\x{205f}\x{3000}\x{feff}';

        public static function with_defaults( $field )
        {
            $field  = self::plain( $field );
            $field  = is_array( $field ) ? $field : array();
            $out    = array_merge( self::FIELD_DEFAULTS, $field );
            $checks = isset( $field['checks'] ) && is_array( $field['checks'] ) ? $field['checks'] : array();
            $given  = isset( $field['default'] ) && is_array( $field['default'] ) ? $field['default'] : array();

            $out['checks']  = array_merge( self::FIELD_DEFAULTS['checks'], $checks );
            $out['default'] = array_merge( self::FIELD_DEFAULTS['default'], $given );

            return $out;
        }

        public static function length_of( $text )
        {
            $text  = (string) $text;
            $count = preg_match_all( '/./us', $text );

            return false === $count ? strlen( $text ) : $count;
        }

        public static function is_empty( $value )
        {
            $value = self::plain( $value );

            if ( null === $value ) {
                return true;
            }

            if ( is_string( $value ) ) {
                return '' === self::trim( $value );
            }

            if ( is_int( $value ) ) {
                return false;
            }

            if ( is_float( $value ) ) {
                return ! is_finite( $value );
            }

            if ( is_bool( $value ) ) {
                return ! $value;
            }

            if ( is_array( $value ) ) {
                if ( ! self::is_list( $value ) && array_key_exists( 'agreed', $value ) ) {
                    return true !== $value['agreed'];
                }

                foreach ( $value as $part ) {
                    if ( ! self::is_empty( $part ) ) {
                        return false;
                    }
                }

                return true;
            }

            return true;
        }

        public static function number_of( $value )
        {
            if ( is_int( $value ) ) {
                return $value;
            }

            if ( is_float( $value ) ) {
                return is_finite( $value ) ? $value : null;
            }

            if ( is_string( $value ) && 1 === preg_match( '/^[' . self::SPACE . ']*-?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)[' . self::SPACE . ']*$/uD', $value ) ) {
                return (float) self::trim( $value );
            }

            return null;
        }

        public static function scalar( $value )
        {
            if ( is_bool( $value ) ) {
                return $value ? '1' : '';
            }

            if ( is_scalar( $value ) ) {
                return (string) $value;
            }

            if ( is_array( $value ) && isset( $value['agreed'] ) ) {
                return ! empty( $value['agreed'] ) ? '1' : '';
            }

            return '';
        }

        public static function valid_date( $text )
        {
            if ( ! is_string( $text ) || ! preg_match( '/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $text, $m ) ) {
                return false;
            }

            $y  = (int) $m[1];
            $mo = (int) $m[2];
            $d  = (int) $m[3];

            if ( $mo < 1 || $mo > 12 || $d < 1 ) {
                return false;
            }

            $leap = ( 0 === $y % 4 && 0 !== $y % 100 ) || 0 === $y % 400;
            $days = array( 31, $leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31 );

            return $d <= $days[ $mo - 1 ];
        }

        private static function text_of( $value )
        {
            if ( is_string( $value ) ) {
                return self::trim( $value );
            }

            if ( is_int( $value ) || is_float( $value ) ) {
                return is_finite( (float) $value ) ? self::js_string( $value ) : '';
            }

            return true === $value ? '1' : '';
        }

        private static function same( $a, $b )
        {
            $na = self::number_of( $a );
            $nb = self::number_of( $b );

            if ( null !== $na && null !== $nb ) {
                return (float) $na === (float) $nb;
            }

            return self::lower( self::text_of( $a ) ) === self::lower( self::text_of( $b ) );
        }

        private static function moment_of( $value )
        {
            $s = is_string( $value ) ? self::trim( $value ) : '';

            if ( preg_match( '/^([0-9]{4}-[0-9]{2}-[0-9]{2})$/D', $s, $m ) ) {
                return array( 'date', $m[1] );
            }

            if ( preg_match( '/^([0-9]{2}):([0-9]{2})(?::([0-9]{2}))?$/D', $s, $m ) ) {
                return array( 'time', $m[1] . ':' . $m[2] . ':' . ( isset( $m[3] ) && '' !== $m[3] ? $m[3] : '00' ) );
            }

            if ( preg_match( '/^([0-9]{4}-[0-9]{2}-[0-9]{2})[T ]([0-9]{2}):([0-9]{2})(?::([0-9]{2}))?$/D', $s, $m ) ) {
                return array( 'datetime', $m[1] . 'T' . $m[2] . ':' . $m[3] . ':' . ( isset( $m[4] ) && '' !== $m[4] ? $m[4] : '00' ) );
            }

            return null;
        }

        private static function run_test( $test, $answer, $value )
        {
            $list = self::is_list( $answer ) ? $answer : null;

            switch ( $test ) {
                case 'empty':
                    return self::is_empty( $answer );
                case 'filled':
                    return ! self::is_empty( $answer );
                case 'is':
                    if ( null !== $list ) {
                        foreach ( $list as $item ) {
                            if ( self::same( $item, $value ) ) {
                                return true;
                            }
                        }
                        return false;
                    }
                    if ( self::is_object( $answer ) ) {
                        return false;
                    }
                    return self::same( $answer, $value );
                case 'not':
                    return ! self::run_test( 'is', $answer, $value );
                case 'in':
                    $values = self::is_list( $value ) ? $value : array( $value );
                    if ( self::is_object( $answer ) ) {
                        return false;
                    }
                    foreach ( null !== $list ? $list : array( $answer ) as $item ) {
                        foreach ( $values as $one ) {
                            if ( self::same( $item, $one ) ) {
                                return true;
                            }
                        }
                    }
                    return false;
                case 'contains':
                    if ( null !== $list ) {
                        return self::run_test( 'is', $answer, $value );
                    }
                    if ( self::is_object( $answer ) ) {
                        return false;
                    }
                    $needle = self::lower( self::text_of( $value ) );
                    return '' === $needle || false !== strpos( self::lower( self::text_of( $answer ) ), $needle );
                case 'over':
                case 'under':
                    if ( null !== $list ) {
                        $a = 0;
                        foreach ( $list as $item ) {
                            $a += self::is_empty( $item ) ? 0 : 1;
                        }
                    } else {
                        $a = self::number_of( $answer );
                    }
                    $b = self::number_of( $value );
                    if ( null === $a || null === $b ) {
                        return false;
                    }
                    return 'over' === $test ? $a > $b : $a < $b;
                case 'before':
                case 'after':
                    $a = self::moment_of( $answer );
                    $b = self::moment_of( $value );
                    if ( ! $a || ! $b || $a[0] !== $b[0] ) {
                        return false;
                    }
                    return 'before' === $test ? strcmp( $a[1], $b[1] ) < 0 : strcmp( $a[1], $b[1] ) > 0;
            }

            return false;
        }

        private static function layout_of( $form )
        {
            $pages   = array();
            $by_id   = array();
            $page_of = array();
            $section = array();
            $now     = null;
            $fields  = is_array( $form ) && isset( $form['fields'] ) && self::is_list( $form['fields'] ) ? $form['fields'] : array();

            foreach ( $fields as $field ) {
                if ( ! is_array( $field ) || ! isset( $field['id'] ) || ! is_string( $field['id'] ) ) {
                    continue;
                }

                $id   = $field['id'];
                $kind = isset( $field['kind'] ) ? $field['kind'] : null;

                if ( ! array_key_exists( $id, $by_id ) ) {
                    $by_id[ $id ] = $field;
                }

                if ( 'page' === $kind ) {
                    $pages[] = array(
                        'id'     => $id,
                        'name'   => isset( $field['name'] ) ? $field['name'] : '',
                        'field'  => $field,
                        'fields' => array(),
                    );
                    $now     = null;
                    continue;
                }

                if ( empty( $pages ) ) {
                    $pages[] = array(
                        'id'     => '',
                        'name'   => '',
                        'field'  => null,
                        'fields' => array(),
                    );
                }

                $last                       = count( $pages ) - 1;
                $pages[ $last ]['fields'][] = $field;

                if ( 'heading' === $kind ) {
                    $now = $id;
                }

                if ( ! array_key_exists( $id, $page_of ) ) {
                    $page_of[ $id ] = $pages[ $last ]['id'];
                    $section[ $id ] = 'heading' === $kind ? null : $now;
                }
            }

            return array(
                'pages'   => $pages,
                'by_id'   => $by_id,
                'page_of' => $page_of,
                'section' => $section,
            );
        }

        public static function pages_of( $form )
        {
            $layout = self::layout_of( self::plain( $form ) );

            return $layout['pages'];
        }

        public static function field_of( $form, $id )
        {
            $layout = self::layout_of( self::plain( $form ) );

            return is_string( $id ) && array_key_exists( $id, $layout['by_id'] ) ? $layout['by_id'][ $id ] : null;
        }

        public static function page_of_field( $form, $id )
        {
            $layout = self::layout_of( self::plain( $form ) );

            if ( ! is_string( $id ) || ! array_key_exists( $id, $layout['by_id'] ) ) {
                return null;
            }

            $field = $layout['by_id'][ $id ];

            if ( isset( $field['kind'] ) && 'page' === $field['kind'] ) {
                return $id;
            }

            return array_key_exists( $id, $layout['page_of'] ) ? $layout['page_of'][ $id ] : null;
        }

        private static function reader( $form, $answers )
        {
            $form    = self::plain( $form );
            $answers = self::plain( $answers );

            return array(
                'form'    => $form,
                'answers' => is_array( $answers ) ? $answers : array(),
                'layout'  => self::layout_of( $form ),
                'memo'    => array(),
            );
        }

        private static function shown( array &$reader, $id )
        {
            if ( array_key_exists( $id, $reader['memo'] ) ) {
                return $reader['memo'][ $id ];
            }

            if ( ! array_key_exists( $id, $reader['layout']['by_id'] ) ) {
                return false;
            }

            $field = $reader['layout']['by_id'][ $id ];

            $reader['memo'][ $id ] = false;
            $shown                 = true;

            if ( ! isset( $field['kind'] ) || 'page' !== $field['kind'] ) {
                $page = array_key_exists( $id, $reader['layout']['page_of'] ) ? $reader['layout']['page_of'][ $id ] : null;
                if ( null !== $page && '' !== $page ) {
                    $shown = self::shown( $reader, $page );
                }

                $section = array_key_exists( $id, $reader['layout']['section'] ) ? $reader['layout']['section'][ $id ] : null;
                if ( $shown && null !== $section && '' !== $section ) {
                    $shown = self::shown( $reader, $section );
                }
            }

            if ( $shown ) {
                $shown = self::holds( $reader, isset( $field['show'] ) ? $field['show'] : null, 0 );
            }

            $reader['memo'][ $id ] = $shown;

            return $shown;
        }

        private static function read( array &$reader, $path )
        {
            $dot  = strpos( $path, '.' );
            $base = false === $dot ? $path : substr( $path, 0, $dot );

            if ( ! array_key_exists( $base, $reader['layout']['by_id'] ) || ! self::shown( $reader, $base ) || ! array_key_exists( $base, $reader['answers'] ) ) {
                return null;
            }

            $value = $reader['answers'][ $base ];

            if ( false === $dot ) {
                return $value;
            }

            $part = (string) substr( $path, $dot + 1 );

            return self::is_object( $value ) && array_key_exists( $part, $value ) ? $value[ $part ] : null;
        }

        private static function holds( array &$reader, $condition, $depth )
        {
            if ( ! self::is_object( $condition ) ) {
                return true;
            }

            if ( $depth > self::LIMITS['conditionDepth'] ) {
                return false;
            }

            if ( isset( $condition['all'] ) && self::is_list( $condition['all'] ) ) {
                foreach ( $condition['all'] as $item ) {
                    if ( ! self::one( $reader, $item, $depth ) ) {
                        return false;
                    }
                }

                return true;
            }

            if ( isset( $condition['any'] ) && self::is_list( $condition['any'] ) ) {
                if ( empty( $condition['any'] ) ) {
                    return true;
                }

                foreach ( $condition['any'] as $item ) {
                    if ( self::one( $reader, $item, $depth ) ) {
                        return true;
                    }
                }

                return false;
            }

            return true;
        }

        private static function one( array &$reader, $item, $depth )
        {
            if ( ! self::is_object( $item ) ) {
                return false;
            }

            if ( array_key_exists( 'all', $item ) || array_key_exists( 'any', $item ) ) {
                return self::holds( $reader, $item, $depth + 1 );
            }

            if ( ! isset( $item['field'] ) || ! is_string( $item['field'] ) || ! isset( $item['test'] ) || ! is_string( $item['test'] ) ) {
                return false;
            }

            return self::run_test( $item['test'], self::read( $reader, $item['field'] ), array_key_exists( 'value', $item ) ? $item['value'] : null );
        }

        public static function evaluate( $condition, $answers, $form )
        {
            $reader = self::reader( $form, $answers );

            return self::holds( $reader, self::plain( $condition ), 0 );
        }

        public static function next_page( $form, $page_id, $answers )
        {
            $reader = self::reader( $form, $answers );

            return self::next_of( $reader, $page_id );
        }

        private static function next_of( array &$reader, $page_id )
        {
            $pages = $reader['layout']['pages'];
            $at    = self::page_index( $pages, $page_id );

            if ( $at < 0 ) {
                return null;
            }

            $field = $pages[ $at ]['field'];
            $rules = null !== $field && isset( $field['next'] ) && self::is_list( $field['next'] ) ? $field['next'] : array();

            foreach ( $rules as $rule ) {
                if ( ! self::is_object( $rule ) || ! isset( $rule['to'] ) || ! is_string( $rule['to'] ) ) {
                    continue;
                }

                $to = self::page_index( $pages, $rule['to'] );

                if ( $to <= $at || ! self::page_shows( $reader, $to ) ) {
                    continue;
                }

                if ( self::holds( $reader, isset( $rule['when'] ) ? $rule['when'] : null, 0 ) ) {
                    return $pages[ $to ]['id'];
                }
            }

            for ( $i = $at + 1, $n = count( $pages ); $i < $n; $i++ ) {
                if ( self::page_shows( $reader, $i ) ) {
                    return $pages[ $i ]['id'];
                }
            }

            return null;
        }

        private static function page_index( array $pages, $id )
        {
            foreach ( $pages as $i => $page ) {
                if ( $page['id'] === $id ) {
                    return $i;
                }
            }

            return -1;
        }

        private static function page_shows( array &$reader, $index )
        {
            $page = $reader['layout']['pages'][ $index ];

            return null !== $page['field'] ? self::shown( $reader, $page['id'] ) : true;
        }

        public static function visible( $form, $answers )
        {
            $reader = self::reader( $form, $answers );

            return self::visible_of( $reader );
        }

        private static function visible_of( array &$reader )
        {
            $pages = $reader['layout']['pages'];
            $at    = null;

            foreach ( $pages as $i => $page ) {
                if ( null === $page['field'] || self::shown( $reader, $page['id'] ) ) {
                    $at = $page['id'];
                    break;
                }
            }

            $path = array();

            while ( null !== $at && ! in_array( $at, $path, true ) && count( $path ) < count( $pages ) ) {
                $path[] = $at;
                $at     = self::next_of( $reader, $at );
            }

            $fields = array();

            foreach ( $pages as $page ) {
                if ( ! in_array( $page['id'], $path, true ) ) {
                    continue;
                }

                foreach ( $page['fields'] as $field ) {
                    if ( self::shown( $reader, $field['id'] ) && ! in_array( $field['id'], $fields, true ) ) {
                        $fields[] = $field['id'];
                    }
                }
            }

            return array(
                'pages'  => $path,
                'fields' => $fields,
            );
        }

        private static function slow_pattern( $pattern )
        {
            $opens = array();
            $marks = array();
            $n     = strlen( $pattern );

            for ( $i = 0; $i < $n; $i++ ) {
                $c = $pattern[ $i ];

                if ( '\\' === $c ) {
                    $i++;
                    continue;
                }

                if ( '[' === $c ) {
                    for ( $i++; $i < $n && ']' !== $pattern[ $i ]; $i++ ) {
                        if ( '\\' === $pattern[ $i ] ) {
                            $i++;
                        }
                    }
                    continue;
                }

                if ( '(' === $c ) {
                    $opens[] = $i;
                    continue;
                }

                if ( '+' === $c || '*' === $c || '{' === $c || '|' === $c ) {
                    $marks[] = $i;
                    continue;
                }

                if ( ')' === $c ) {
                    $open = array_pop( $opens );
                    $next = $i + 1 < $n ? $pattern[ $i + 1 ] : '';

                    if ( null !== $open && ( '+' === $next || '*' === $next || '{' === $next ) ) {
                        foreach ( $marks as $at ) {
                            if ( $at > $open && $at < $i ) {
                                return true;
                            }
                        }
                    }
                }
            }

            return false;
        }

        public static function pattern_of( $pattern )
        {
            if ( ! is_string( $pattern ) || '' === $pattern || self::length_of( $pattern ) > self::LIMITS['pattern'] ) {
                return null;
            }

            foreach ( array( '/\(\?<[=!]/', '/\(\?<[a-z]/i', '/\(\?P/', '/\\\\k</', '/\\\\[1-9]/' ) as $unsafe ) {
                if ( preg_match( $unsafe, $pattern ) ) {
                    return null;
                }
            }

            if ( self::slow_pattern( $pattern ) ) {
                return null;
            }

            $pcre = self::js_regex( '^(?:' . $pattern . ')$' );

            if ( null === $pcre || false === @preg_match( $pcre, '' ) ) {
                return null;
            }

            return $pcre;
        }

        private static function check_text( array $field, $value )
        {
            if ( ! is_string( $value ) && ! is_int( $value ) && ! is_float( $value ) ) {
                return 'invalid';
            }

            $text   = self::trim( self::js_string( $value ) );
            $length = self::length_of( $text );
            $min    = self::number_of( self::check_of( $field, 'min' ) );
            $max    = self::number_of( self::check_of( $field, 'max' ) );
            $most   = isset( $field['kind'] ) && 'paragraph' === $field['kind'] ? self::LIMITS['paragraph'] : self::LIMITS['text'];

            if ( null !== $min && $length < $min ) {
                return 'too_short';
            }

            if ( $length > ( null !== $max ? min( $max, $most ) : $most ) ) {
                return 'too_long';
            }

            $shape = self::check_of( $field, 'shape' );
            $shape = null === $shape ? '' : $shape;

            if ( 'custom' === $shape ) {
                $pattern = self::pattern_of( self::check_of( $field, 'pattern' ) );
                if ( null !== $pattern && ( $length > self::LIMITS['patternInput'] || 1 !== preg_match( $pattern, $text ) ) ) {
                    return 'pattern';
                }
            } elseif ( is_string( $shape ) && isset( self::shapes()[ $shape ] ) && 1 !== preg_match( self::shapes()[ $shape ], $text ) ) {
                return $shape;
            }

            return null;
        }

        private static function shapes()
        {
            return array(
                'letters'  => '/^[\p{L}\p{M}' . self::SPACE . '\'\x{2019}.\-]+$/uD',
                'digits'   => '/^[0-9]+$/D',
                'postcode' => '/^[A-Za-z0-9](?:[A-Za-z0-9 \-]{0,8}[A-Za-z0-9])?$/D',
            );
        }

        public static function check_answer( $field, $value )
        {
            $field    = self::plain( $field );
            $field    = is_array( $field ) ? $field : array();
            $value    = self::plain( $value );
            $kind     = isset( $field['kind'] ) ? $field['kind'] : null;
            $required = self::truthy( isset( $field['required'] ) ? $field['required'] : null );

            if ( in_array( $kind, self::LAYOUT_KINDS, true ) || 'hidden' === $kind ) {
                return null;
            }

            if ( 'name' === $kind && isset( $field['parts'] ) && self::is_number( $field['parts'] ) && 2 == $field['parts'] && $required ) {
                $empty = ! self::is_object( $value ) || self::is_empty( self::get( $value, 'first' ) ) || self::is_empty( self::get( $value, 'last' ) );
            } elseif ( 'address' === $kind && $required ) {
                $empty = ! self::is_object( $value ) || self::is_empty( self::get( $value, 'line' ) ) || self::is_empty( self::get( $value, 'city' ) ) || self::is_empty( self::get( $value, 'country' ) );
            } else {
                $empty = self::is_empty( $value );
            }

            if ( $empty ) {
                return $required ? 'required' : null;
            }

            if ( ! in_array( $kind, self::KINDS, true ) ) {
                return null;
            }

            switch ( $kind ) {
                case 'text':
                case 'paragraph':
                    return self::check_text( $field, $value );
                case 'email':
                    if ( ! is_string( $value ) ) {
                        return 'invalid';
                    }
                    $text = self::trim( $value );
                    $mail = '/^[^' . self::SPACE . '@]+@[^' . self::SPACE . '@.]+(?:\.[^' . self::SPACE . '@.]+)+$/uD';
                    return self::length_of( $text ) > self::LIMITS['email'] || 1 !== preg_match( $mail, $text ) ? 'email' : null;
                case 'phone':
                    if ( ! is_string( $value ) ) {
                        return 'invalid';
                    }
                    $text   = self::trim( $value );
                    $digits = strlen( (string) preg_replace( '/[^0-9]/', '', $text ) );
                    return 1 !== preg_match( '/^\+?[0-9 ().\-]+$/D', $text ) || $digits < 6 || $digits > 15 ? 'phone' : null;
                case 'website':
                    if ( ! is_string( $value ) ) {
                        return 'invalid';
                    }
                    $text = self::trim( $value );
                    $site = '/^(?:https?:\/\/)?[\p{L}\p{N}\-]+(?:\.[\p{L}\p{N}\-]+)+(?::[0-9]{1,5})?(?:[\/?#][^' . self::SPACE . ']*)?$/uD';
                    return self::utf16_length( $text ) > 2000 || 1 !== preg_match( $site, $text ) ? 'website' : null;
                case 'number':
                    $n = self::number_of( $value );
                    if ( null === $n ) {
                        return 'number';
                    }
                    $min = self::number_of( self::check_of( $field, 'min' ) );
                    $max = self::number_of( self::check_of( $field, 'max' ) );
                    if ( null !== $min && $n < $min ) {
                        return 'too_low';
                    }
                    if ( null !== $max && $n > $max ) {
                        return 'too_high';
                    }
                    return null;
                case 'date':
                    return is_string( $value ) && self::valid_date( self::trim( $value ) ) ? null : 'date';
                case 'time':
                    return is_string( $value ) && 1 === preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/D', self::trim( $value ) ) ? null : 'time';
                case 'dropdown':
                case 'one':
                    if ( ! is_string( $value ) && ! self::is_number( $value ) ) {
                        return 'invalid';
                    }
                    $options = isset( $field['options'] ) && self::is_list( $field['options'] ) ? $field['options'] : array();
                    if ( 0 === count( $options ) || self::has_option( $options, self::js_string( $value ) ) ) {
                        return null;
                    }
                    if ( ! self::other_taken( $field ) ) {
                        return 'option';
                    }
                    return self::length_of( self::trim( self::js_string( $value ) ) ) > self::LIMITS['other'] ? 'too_long' : null;
                case 'checkboxes':
                case 'many':
                    if ( ! self::is_list( $value ) ) {
                        return 'invalid';
                    }
                    $picked = array();
                    foreach ( $value as $item ) {
                        if ( ! self::is_empty( $item ) ) {
                            $picked[] = $item;
                        }
                    }
                    $options = isset( $field['options'] ) && self::is_list( $field['options'] ) ? $field['options'] : array();
                    $others = array();
                    foreach ( $picked as $item ) {
                        if ( ! is_string( $item ) && ! self::is_number( $item ) ) {
                            return 'option';
                        }
                        if ( count( $options ) > 0 && ! self::has_option( $options, self::js_string( $item ) ) ) {
                            $others[] = $item;
                        }
                    }
                    if ( count( $others ) > ( self::other_taken( $field ) ? 1 : 0 ) ) {
                        return 'option';
                    }
                    foreach ( $others as $item ) {
                        if ( self::length_of( self::trim( self::js_string( $item ) ) ) > self::LIMITS['other'] ) {
                            return 'too_long';
                        }
                    }
                    $min = self::number_of( self::check_of( $field, 'min' ) );
                    $max = self::number_of( self::check_of( $field, 'max' ) );
                    if ( null !== $min && count( $picked ) < $min ) {
                        return 'too_few';
                    }
                    if ( null !== $max && count( $picked ) > $max ) {
                        return 'too_many';
                    }
                    return null;
                case 'name':
                    if ( is_string( $value ) ) {
                        return self::length_of( self::trim( $value ) ) > 200 ? 'too_long' : null;
                    }
                    if ( ! self::is_object( $value ) ) {
                        return 'invalid';
                    }
                    foreach ( array( 'first', 'last' ) as $key ) {
                        $part = self::get( $value, $key );
                        if ( null !== $part && ! is_string( $part ) ) {
                            return 'invalid';
                        }
                        if ( is_string( $part ) && self::length_of( self::trim( $part ) ) > 100 ) {
                            return 'too_long';
                        }
                    }
                    return null;
                case 'address':
                    if ( ! self::is_object( $value ) ) {
                        return 'invalid';
                    }
                    foreach ( array( 'line', 'city', 'postcode', 'region', 'country' ) as $key ) {
                        $part = self::get( $value, $key );
                        if ( null !== $part && ! is_string( $part ) ) {
                            return 'invalid';
                        }
                        if ( is_string( $part ) && self::length_of( self::trim( $part ) ) > 200 ) {
                            return 'too_long';
                        }
                    }
                    $country = is_string( self::get( $value, 'country' ) ) ? self::trim( $value['country'] ) : '';
                    return '' !== $country && 1 !== preg_match( '/^[A-Z]{2}$/D', $country ) ? 'country' : null;
                case 'country':
                    return is_string( $value ) && 1 === preg_match( '/^[A-Z]{2}$/D', self::trim( $value ) ) ? null : 'country';
                case 'rating':
                    $most = self::js_number( isset( $field['most'] ) ? $field['most'] : 5 );
                    $most = is_nan( $most ) ? NAN : max( 1, min( self::LIMITS['stars'], $most ) );
                    return self::whole_in( self::number_of( $value ), 1, $most ) ? null : 'rating';
                case 'scale':
                    $from = self::js_number( isset( $field['from'] ) ? $field['from'] : 0 );
                    $to   = self::js_number( isset( $field['to'] ) ? $field['to'] : 10 );
                    return self::whole_in( self::number_of( $value ), $from, $to ) ? null : 'scale';
                case 'files':
                    if ( ! self::is_list( $value ) ) {
                        return 'invalid';
                    }
                    foreach ( $value as $id ) {
                        $ok = ( self::is_number( $id ) && self::is_whole( $id ) && $id > 0 ) || ( is_string( $id ) && 1 === preg_match( '/^[A-Za-z0-9_\-]{1,64}$/D', $id ) );
                        if ( ! $ok ) {
                            return 'files';
                        }
                    }
                    $most = self::check_of( $field, 'most' );
                    return count( $value ) > self::js_number( null === $most ? 5 : $most ) ? 'files_most' : null;
                case 'consent':
                    return true === $value || ( self::is_object( $value ) && true === self::get( $value, 'agreed' ) ) ? null : 'invalid';
            }

            return null;
        }

        private static function other_taken( $field )
        {
            return isset( $field['other'], $field['kind'] ) && true === $field['other'] && ( 'one' === $field['kind'] || 'checkboxes' === $field['kind'] );
        }

        private static function has_option( array $options, $value )
        {
            foreach ( $options as $option ) {
                if ( self::is_object( $option ) && self::get( $option, 'value' ) === $value ) {
                    return true;
                }
            }

            return false;
        }

        private static function check_of( array $field, $key )
        {
            return isset( $field['checks'] ) && is_array( $field['checks'] ) && isset( $field['checks'][ $key ] ) ? $field['checks'][ $key ] : null;
        }

        private static function whole_in( $n, $from, $to )
        {
            return null !== $n && self::is_whole( $n ) && $n >= $from && $n <= $to;
        }

        public static function check_answers( $form, $answers, $page_id = null )
        {
            $reader = self::reader( $form, $answers );
            $errors = array();
            $shown  = self::visible_of( $reader );

            foreach ( $shown['fields'] as $id ) {
                $page = array_key_exists( $id, $reader['layout']['page_of'] ) ? $reader['layout']['page_of'][ $id ] : null;

                if ( null !== $page_id && $page !== $page_id ) {
                    continue;
                }

                $error = self::check_answer( $reader['layout']['by_id'][ $id ], array_key_exists( $id, $reader['answers'] ) ? $reader['answers'][ $id ] : null );

                if ( null !== $error ) {
                    $errors[ $id ] = $error;
                }
            }

            return $errors;
        }

        public static function sent_answers( $form, $answers )
        {
            $reader = self::reader( $form, $answers );
            $out    = array();
            $shown  = self::visible_of( $reader );

            foreach ( $shown['fields'] as $id ) {
                $field = $reader['layout']['by_id'][ $id ];

                if ( in_array( isset( $field['kind'] ) ? $field['kind'] : null, self::LAYOUT_KINDS, true ) ) {
                    continue;
                }

                if ( array_key_exists( $id, $reader['answers'] ) ) {
                    $out[ $id ] = $reader['answers'][ $id ];
                }
            }

            return $out;
        }

        public static function tests_of( $condition, $depth = 0 )
        {
            $condition = self::plain( $condition );

            if ( ! self::is_object( $condition ) || $depth > self::LIMITS['conditionDepth'] ) {
                return array();
            }

            if ( isset( $condition['all'] ) && self::is_list( $condition['all'] ) ) {
                $items = $condition['all'];
            } elseif ( isset( $condition['any'] ) && self::is_list( $condition['any'] ) ) {
                $items = $condition['any'];
            } else {
                $items = array();
            }

            $out = array();

            foreach ( $items as $item ) {
                if ( self::is_object( $item ) && ( array_key_exists( 'all', $item ) || array_key_exists( 'any', $item ) ) ) {
                    $out = array_merge( $out, self::tests_of( $item, $depth + 1 ) );
                } elseif ( self::is_object( $item ) ) {
                    $out[] = $item;
                }
            }

            return $out;
        }

        public static function check_definition( $form, $kinds = array() )
        {
            $form     = self::plain( $form );
            $form     = is_array( $form ) ? $form : array();
            $errors   = array();
            $warnings = array();
            $fields   = isset( $form['fields'] ) && self::is_list( $form['fields'] ) ? $form['fields'] : array();
            $layout   = self::layout_of( $form );
            $known    = array_merge( self::KINDS, is_array( $kinds ) ? array_values( $kinds ) : array() );

            if ( isset( $form['key'] ) && is_string( $form['key'] ) && 1 !== preg_match( '/^[a-z0-9\-]{1,64}$/D', $form['key'] ) ) {
                $errors[] = array( 'code' => 'form_key' );
            }

            if ( count( $fields ) > self::LIMITS['fields'] ) {
                $errors[] = array( 'code' => 'fields_most' );
            }

            $condition_of = function ( $condition, array $where, $self = null ) use ( $layout, &$errors, &$warnings ) {
                foreach ( self::tests_of( $condition ) as $test ) {
                    $read = isset( $test['field'] ) ? $test['field'] : null;
                    $base = is_string( $read ) ? explode( '.', $read )[0] : null;

                    if ( ! is_string( $read ) || ! array_key_exists( $base, $layout['by_id'] ) ) {
                        $errors[] = array_merge( array( 'code' => 'condition_field' ), $where, array( 'reads' => self::js_string( null === $read ? '' : $read ) ) );
                    } elseif ( null !== $self && $base === $self ) {
                        $errors[] = array_merge( array( 'code' => 'condition_loop' ), $where, array( 'reads' => $read ) );
                    }

                    if ( ! in_array( isset( $test['test'] ) ? $test['test'] : null, self::TESTS, true ) ) {
                        $warnings[] = array_merge( array( 'code' => 'condition_test' ), $where, array( 'reads' => self::js_string( null === $read ? '' : $read ) ) );
                    }
                }
            };

            $page_ids = array();
            foreach ( $layout['pages'] as $page ) {
                $page_ids[] = $page['id'];
            }

            $seen = array();

            foreach ( $fields as $field ) {
                $id = is_array( $field ) && isset( $field['id'] ) ? $field['id'] : null;

                if ( ! is_string( $id ) || 1 !== preg_match( '/^[a-z0-9_\-]{1,64}$/D', $id ) ) {
                    $errors[] = array(
                        'code'  => 'field_id',
                        'field' => self::js_string( null === $id ? '' : $id ),
                    );
                    continue;
                }

                if ( in_array( $id, $seen, true ) ) {
                    $errors[] = array(
                        'code'  => 'field_twice',
                        'field' => $id,
                        'reads' => $id,
                    );
                }
                $seen[] = $id;

                $kind = isset( $field['kind'] ) ? $field['kind'] : null;

                if ( ! in_array( $kind, $known, true ) ) {
                    $warnings[] = array(
                        'code'  => 'kind',
                        'field' => $id,
                    );
                }

                $label = isset( $field['label'] ) ? $field['label'] : '';
                if ( ! in_array( $kind, self::LAYOUT_KINDS, true ) && 'hidden' !== $kind && 'consent' !== $kind && '' === self::trim( self::js_string( $label ) ) ) {
                    $warnings[] = array(
                        'code'  => 'no_label',
                        'field' => $id,
                    );
                }

                $condition_of( isset( $field['show'] ) ? $field['show'] : null, array( 'field' => $id ), $id );

                if ( in_array( $kind, array_merge( self::CHOICE_KINDS, self::LIST_KINDS ), true ) ) {
                    $options = isset( $field['options'] ) && self::is_list( $field['options'] ) ? $field['options'] : array();

                    if ( 0 === count( $options ) ) {
                        $errors[] = array(
                            'code'  => 'options_none',
                            'field' => $id,
                        );
                    }

                    if ( count( $options ) > self::LIMITS['options'] ) {
                        $errors[] = array(
                            'code'  => 'options_most',
                            'field' => $id,
                        );
                    }

                    $values = array();
                    foreach ( $options as $option ) {
                        $value = is_array( $option ) ? self::get( $option, 'value' ) : null;

                        if ( self::among( $value, $values ) ) {
                            $errors[] = array(
                                'code'  => 'option_twice',
                                'field' => $id,
                                'reads' => $value,
                            );
                        }
                        $values[] = $value;
                    }
                }

                if ( 'custom' === self::check_of( $field, 'shape' ) && null === self::pattern_of( self::check_of( $field, 'pattern' ) ) ) {
                    $errors[] = array(
                        'code'  => 'pattern',
                        'field' => $id,
                    );
                }

                $min = self::number_of( self::check_of( $field, 'min' ) );
                $max = self::number_of( self::check_of( $field, 'max' ) );
                if ( null !== $min && null !== $max && $min > $max ) {
                    $errors[] = array(
                        'code'  => 'range',
                        'field' => $id,
                    );
                }

                if ( 'scale' === $kind && self::js_at_least( isset( $field['from'] ) ? $field['from'] : 0, isset( $field['to'] ) ? $field['to'] : 10 ) ) {
                    $errors[] = array(
                        'code'  => 'range',
                        'field' => $id,
                    );
                }

                if ( 'page' === $kind ) {
                    $jumps = isset( $field['next'] ) && self::is_list( $field['next'] ) ? $field['next'] : array();

                    foreach ( $jumps as $rule ) {
                        $to_id = is_array( $rule ) ? self::get( $rule, 'to' ) : null;
                        $to    = array_search( $to_id, $page_ids, true );

                        if ( false === $to ) {
                            $errors[] = array(
                                'code'  => 'jump_missing',
                                'field' => $id,
                                'reads' => self::js_string( null === $to_id ? '' : $to_id ),
                            );
                        } elseif ( $to <= array_search( $id, $page_ids, true ) ) {
                            $warnings[] = array(
                                'code'  => 'jump_back',
                                'field' => $id,
                                'reads' => $to_id,
                            );
                        }

                        $condition_of( is_array( $rule ) ? self::get( $rule, 'when' ) : null, array( 'field' => $id ) );
                    }
                }
            }

            foreach ( $layout['pages'] as $page ) {
                if ( null === $page['field'] && empty( $page['fields'] ) ) {
                    continue;
                }

                $answered = false;
                foreach ( $page['fields'] as $field ) {
                    if ( ! in_array( isset( $field['kind'] ) ? $field['kind'] : null, self::LAYOUT_KINDS, true ) ) {
                        $answered = true;
                        break;
                    }
                }

                if ( ! $answered ) {
                    $errors[] = array(
                        'code'  => 'page_empty',
                        'field' => $page['id'],
                    );
                }
            }

            $becomes = isset( $form['becomes'] ) && is_array( $form['becomes'] ) && isset( $form['becomes']['as'] ) ? $form['becomes']['as'] : 'ticket';

            if ( 'ticket' === $becomes ) {
                $email = false;
                foreach ( $fields as $field ) {
                    if ( is_array( $field ) && isset( $field['kind'] ) && 'email' === $field['kind'] ) {
                        $email = true;
                        break;
                    }
                }

                if ( ! $email ) {
                    $errors[] = array( 'code' => 'no_email' );
                }
            }

            foreach ( isset( $form['rules'] ) && self::is_list( $form['rules'] ) ? $form['rules'] : array() as $rule ) {
                $rule_id = is_array( $rule ) ? self::get( $rule, 'id' ) : null;
                $condition_of( is_array( $rule ) ? self::get( $rule, 'when' ) : null, array( 'rule' => self::js_string( null === $rule_id ? '' : $rule_id ) ) );
            }

            $emails = isset( $form['emails'] ) && is_array( $form['emails'] ) && isset( $form['emails']['team'] ) && self::is_list( $form['emails']['team'] ) ? $form['emails']['team'] : array();

            foreach ( $emails as $index => $team ) {
                $condition_of( is_array( $team ) ? self::get( $team, 'when' ) : null, array( 'rule' => 'email-' . $index ) );
            }

            return array(
                'errors'   => $errors,
                'warnings' => $warnings,
            );
        }

        private static function is_list( $value )
        {
            if ( ! is_array( $value ) ) {
                return false;
            }

            $i = 0;
            foreach ( $value as $key => $unused ) {
                if ( $key !== $i ) {
                    return false;
                }
                $i++;
            }

            return true;
        }

        private static function is_object( $value )
        {
            return is_array( $value ) && ! self::is_list( $value );
        }

        private static function get( $value, $key )
        {
            return is_array( $value ) && array_key_exists( $key, $value ) ? $value[ $key ] : null;
        }

        private static function is_number( $value )
        {
            return is_int( $value ) || is_float( $value );
        }

        private static function is_whole( $n )
        {
            return is_int( $n ) || ( is_float( $n ) && is_finite( $n ) && floor( $n ) === $n );
        }

        private static function plain( $value )
        {
            if ( $value instanceof stdClass ) {
                $value = get_object_vars( $value );
            }

            if ( is_array( $value ) ) {
                foreach ( $value as $key => $item ) {
                    if ( is_array( $item ) || $item instanceof stdClass ) {
                        $value[ $key ] = self::plain( $item );
                    }
                }
            }

            return $value;
        }

        private static function trim( $text )
        {
            $out = preg_replace( '/^[' . self::SPACE . ']+|[' . self::SPACE . ']+$/uD', '', (string) $text );

            return null === $out ? trim( (string) $text ) : $out;
        }

        private static function lower( $text )
        {
            return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
        }

        private static function utf16_length( $text )
        {
            $points = preg_match_all( '/./us', $text );
            $astral = preg_match_all( '/[\x{10000}-\x{10ffff}]/u', $text );

            return false === $points ? strlen( $text ) : $points + (int) $astral;
        }

        private static function truthy( $value )
        {
            if ( is_array( $value ) || is_object( $value ) ) {
                return true;
            }

            if ( is_float( $value ) ) {
                return ! is_nan( $value ) && 0.0 !== $value;
            }

            return null !== $value && false !== $value && 0 !== $value && '' !== $value;
        }

        private static function among( $value, array $values )
        {
            foreach ( $values as $one ) {
                if ( self::is_number( $value ) && self::is_number( $one ) ? (float) $value === (float) $one : $value === $one ) {
                    return true;
                }
            }

            return false;
        }

        private static function js_at_least( $a, $b )
        {
            if ( is_string( $a ) && is_string( $b ) ) {
                return strcmp( $a, $b ) >= 0;
            }

            return self::js_number( $a ) >= self::js_number( $b );
        }

        private static function js_number( $value )
        {
            if ( is_int( $value ) || is_float( $value ) ) {
                return $value;
            }

            if ( null === $value || false === $value ) {
                return 0;
            }

            if ( true === $value ) {
                return 1;
            }

            if ( is_string( $value ) ) {
                $text = self::trim( $value );

                if ( '' === $text ) {
                    return 0;
                }

                if ( preg_match( '/^[+\-]?(?:[0-9]+\.?[0-9]*|\.[0-9]+)(?:[eE][+\-]?[0-9]+)?$/D', $text ) ) {
                    return (float) $text;
                }

                if ( preg_match( '/^0[xX]([0-9a-fA-F]+)$/D', $text, $m ) ) {
                    return hexdec( $m[1] );
                }

                if ( preg_match( '/^0[oO]([0-7]+)$/D', $text, $m ) ) {
                    return octdec( $m[1] );
                }

                if ( preg_match( '/^0[bB]([01]+)$/D', $text, $m ) ) {
                    return bindec( $m[1] );
                }

                if ( preg_match( '/^([+\-]?)Infinity$/D', $text, $m ) ) {
                    return '-' === $m[1] ? -INF : INF;
                }

                return NAN;
            }

            if ( self::is_list( $value ) ) {
                if ( 0 === count( $value ) ) {
                    return 0;
                }

                return 1 === count( $value ) ? self::js_number( self::js_string( $value[0] ) ) : NAN;
            }

            return NAN;
        }

        private static function js_string( $value )
        {
            if ( is_string( $value ) ) {
                return $value;
            }

            if ( null === $value ) {
                return 'null';
            }

            if ( is_bool( $value ) ) {
                return $value ? 'true' : 'false';
            }

            if ( is_int( $value ) ) {
                return (string) $value;
            }

            if ( is_float( $value ) ) {
                return self::js_float( $value );
            }

            if ( self::is_list( $value ) ) {
                $parts = array();
                foreach ( $value as $item ) {
                    $parts[] = null === $item ? '' : self::js_string( $item );
                }

                return implode( ',', $parts );
            }

            return '[object Object]';
        }

        private static function js_float( $n )
        {
            if ( is_nan( $n ) ) {
                return 'NaN';
            }

            if ( is_infinite( $n ) ) {
                return $n > 0 ? 'Infinity' : '-Infinity';
            }

            if ( 0.0 === $n ) {
                return '0';
            }

            $sign = $n < 0 ? '-' : '';
            $n    = abs( $n );

            for ( $p = 1; $p <= 17; $p++ ) {
                $e = sprintf( '%.' . ( $p - 1 ) . 'e', $n );
                if ( (float) $e === $n ) {
                    break;
                }
            }

            list( $mantissa, $exponent ) = explode( 'e', $e );
            $digits                      = rtrim( str_replace( '.', '', $mantissa ), '0' );
            $digits                      = '' === $digits ? '0' : $digits;
            $k                           = strlen( $digits );
            $point                       = (int) $exponent + 1;

            if ( $k <= $point && $point <= 21 ) {
                return $sign . $digits . str_repeat( '0', $point - $k );
            }

            if ( 0 < $point && $point <= 21 ) {
                return $sign . substr( $digits, 0, $point ) . '.' . substr( $digits, $point );
            }

            if ( -6 < $point && $point <= 0 ) {
                return $sign . '0.' . str_repeat( '0', -$point ) . $digits;
            }

            $power = $point - 1;

            return $sign . $digits[0] . ( $k > 1 ? '.' . substr( $digits, 1 ) : '' ) . 'e' . ( $power < 0 ? '-' : '+' ) . abs( $power );
        }

        private const CATEGORIES = array(
            'L' => 'L', 'Letter' => 'L', 'LC' => 'L&', 'Cased_Letter' => 'L&', 'Lu' => 'Lu', 'Uppercase_Letter' => 'Lu',
            'Ll' => 'Ll', 'Lowercase_Letter' => 'Ll', 'Lt' => 'Lt', 'Titlecase_Letter' => 'Lt', 'Lm' => 'Lm',
            'Modifier_Letter' => 'Lm', 'Lo' => 'Lo', 'Other_Letter' => 'Lo', 'M' => 'M', 'Mark' => 'M',
            'Combining_Mark' => 'M', 'Mn' => 'Mn', 'Nonspacing_Mark' => 'Mn', 'Mc' => 'Mc', 'Spacing_Mark' => 'Mc',
            'Me' => 'Me', 'Enclosing_Mark' => 'Me', 'N' => 'N', 'Number' => 'N', 'Nd' => 'Nd', 'Decimal_Number' => 'Nd',
            'digit' => 'Nd', 'Nl' => 'Nl', 'Letter_Number' => 'Nl', 'No' => 'No', 'Other_Number' => 'No', 'P' => 'P',
            'Punctuation' => 'P', 'punct' => 'P', 'Pc' => 'Pc', 'Connector_Punctuation' => 'Pc', 'Pd' => 'Pd',
            'Dash_Punctuation' => 'Pd', 'Ps' => 'Ps', 'Open_Punctuation' => 'Ps', 'Pe' => 'Pe', 'Close_Punctuation' => 'Pe',
            'Pi' => 'Pi', 'Initial_Punctuation' => 'Pi', 'Pf' => 'Pf', 'Final_Punctuation' => 'Pf', 'Po' => 'Po',
            'Other_Punctuation' => 'Po', 'S' => 'S', 'Symbol' => 'S', 'Sm' => 'Sm', 'Math_Symbol' => 'Sm', 'Sc' => 'Sc',
            'Currency_Symbol' => 'Sc', 'Sk' => 'Sk', 'Modifier_Symbol' => 'Sk', 'So' => 'So', 'Other_Symbol' => 'So',
            'Z' => 'Z', 'Separator' => 'Z', 'Zs' => 'Zs', 'Space_Separator' => 'Zs', 'Zl' => 'Zl', 'Line_Separator' => 'Zl',
            'Zp' => 'Zp', 'Paragraph_Separator' => 'Zp', 'C' => 'C', 'Other' => 'C', 'Cc' => 'Cc', 'Control' => 'Cc',
            'cntrl' => 'Cc', 'Cf' => 'Cf', 'Format' => 'Cf', 'Cs' => 'Cs', 'Surrogate' => 'Cs', 'Co' => 'Co',
            'Private_Use' => 'Co', 'Cn' => 'Cn', 'Unassigned' => 'Cn',
        );

        private const BINARY = array( 'ASCII_Hex_Digit', 'AHex', 'Alphabetic', 'Alpha', 'Bidi_Control', 'Bidi_C', 'Bidi_Mirrored', 'Bidi_M', 'Case_Ignorable', 'CI', 'Cased', 'Changes_When_Casefolded', 'CWCF', 'Changes_When_Casemapped', 'CWCM', 'Changes_When_Lowercased', 'CWL', 'Changes_When_NFKC_Casefolded', 'CWKCF', 'Changes_When_Titlecased', 'CWT', 'Changes_When_Uppercased', 'CWU', 'Dash', 'Default_Ignorable_Code_Point', 'DI', 'Deprecated', 'Dep', 'Diacritic', 'Dia', 'Emoji', 'Emoji_Component', 'EComp', 'Emoji_Modifier', 'EMod', 'Emoji_Modifier_Base', 'EBase', 'Emoji_Presentation', 'EPres', 'Extended_Pictographic', 'ExtPict', 'Extender', 'Ext', 'Grapheme_Base', 'Gr_Base', 'Grapheme_Extend', 'Gr_Ext', 'Hex_Digit', 'Hex', 'IDS_Binary_Operator', 'IDSB', 'IDS_Trinary_Operator', 'IDST', 'ID_Continue', 'IDC', 'ID_Start', 'IDS', 'Ideographic', 'Ideo', 'Join_Control', 'Join_C', 'Logical_Order_Exception', 'LOE', 'Lowercase', 'Lower', 'Math', 'Noncharacter_Code_Point', 'NChar', 'Pattern_Syntax', 'Pat_Syn', 'Pattern_White_Space', 'Pat_WS', 'Quotation_Mark', 'QMark', 'Radical', 'Regional_Indicator', 'RI', 'Sentence_Terminal', 'STerm', 'Soft_Dotted', 'SD', 'Terminal_Punctuation', 'Term', 'Unified_Ideograph', 'UIdeo', 'Uppercase', 'Upper', 'Variation_Selector', 'VS', 'White_Space', 'space', 'XID_Continue', 'XIDC', 'XID_Start', 'XIDS' );

        private static function js_regex( $source )
        {
            if ( 1 !== preg_match( '//u', $source ) ) {
                return null;
            }

            $c      = preg_split( '//u', $source, -1, PREG_SPLIT_NO_EMPTY );
            $n      = count( $c );
            $out    = '';
            $groups = array();
            $last   = 'none';

            for ( $i = 0; $i < $n; ) {
                $ch = $c[ $i ];

                if ( '\\' === $ch ) {
                    $token = self::js_escape( $c, $i );
                    if ( null === $token ) {
                        return null;
                    }
                    if ( 'char' === $token[0] ) {
                        $out .= sprintf( '\x{%x}', $token[1] );
                        $last = 'atom';
                    } elseif ( 'set' === $token[0] ) {
                        $out .= $token[3] ? ( null !== $token[2] ? $token[2] : '[^' . $token[1] . ']' ) : '[' . $token[1] . ']';
                        $last = 'atom';
                    } else {
                        $out .= $token[1];
                        $last = 'assert';
                    }
                    continue;
                }

                if ( '[' === $ch ) {
                    $class = self::js_class( $c, $i );
                    if ( null === $class ) {
                        return null;
                    }
                    $out .= $class;
                    $last = 'atom';
                    continue;
                }

                if ( '(' === $ch ) {
                    if ( isset( $c[ $i + 1 ] ) && '?' === $c[ $i + 1 ] ) {
                        $next = isset( $c[ $i + 2 ] ) ? $c[ $i + 2 ] : '';
                        if ( ':' === $next ) {
                            $groups[] = 'group';
                        } elseif ( '=' === $next || '!' === $next ) {
                            $groups[] = 'look';
                        } else {
                            return null;
                        }
                        $out .= '(?' . $next;
                        $i   += 3;
                    } else {
                        $groups[] = 'group';
                        $out     .= '(';
                        $i++;
                    }
                    $last = 'none';
                    continue;
                }

                if ( ')' === $ch ) {
                    if ( empty( $groups ) ) {
                        return null;
                    }
                    $last = 'look' === array_pop( $groups ) ? 'assert' : 'atom';
                    $out .= ')';
                    $i++;
                    continue;
                }

                if ( '|' === $ch ) {
                    $out .= '|';
                    $last = 'none';
                    $i++;
                    continue;
                }

                if ( '^' === $ch || '$' === $ch ) {
                    $out .= $ch;
                    $last = 'assert';
                    $i++;
                    continue;
                }

                if ( '.' === $ch ) {
                    $out .= '[^\x{a}\x{d}\x{2028}\x{2029}]';
                    $last = 'atom';
                    $i++;
                    continue;
                }

                if ( '*' === $ch || '+' === $ch || '?' === $ch || '{' === $ch ) {
                    if ( '{' === $ch ) {
                        if ( ! preg_match( '/^\{([0-9]+)(,([0-9]*))?\}/', implode( '', array_slice( $c, $i, 40 ) ), $m ) ) {
                            return null;
                        }
                        if ( isset( $m[3] ) && '' !== $m[3] && (float) $m[1] > (float) $m[3] ) {
                            return null;
                        }
                        $quantifier = $m[0];
                    } else {
                        $quantifier = $ch;
                    }
                    if ( 'atom' !== $last ) {
                        return null;
                    }
                    $out .= $quantifier;
                    $i   += strlen( $quantifier );
                    if ( isset( $c[ $i ] ) && '?' === $c[ $i ] ) {
                        $out .= '?';
                        $i++;
                    }
                    $last = 'quantifier';
                    continue;
                }

                if ( '}' === $ch || ']' === $ch ) {
                    return null;
                }

                $out .= sprintf( '\x{%x}', self::code_point( $ch ) );
                $last = 'atom';
                $i++;
            }

            if ( ! empty( $groups ) ) {
                return null;
            }

            return '/' . $out . '/uD';
        }

        private static function js_escape( array $c, &$i, $in_class = false )
        {
            $next = isset( $c[ $i + 1 ] ) ? $c[ $i + 1 ] : null;

            if ( null === $next ) {
                return null;
            }

            $i += 2;

            switch ( $next ) {
                case 'd':
                    return array( 'set', '0-9', '\D', false );
                case 'D':
                    return array( 'set', '0-9', '\D', true );
                case 'w':
                    return array( 'set', 'A-Za-z0-9_', '\W', false );
                case 'W':
                    return array( 'set', 'A-Za-z0-9_', '\W', true );
                case 's':
                    return array( 'set', self::SPACE, null, false );
                case 'S':
                    return array( 'set', self::SPACE, null, true );
                case 'b':
                    return $in_class ? array( 'char', 8 ) : array( 'assert', '\b' );
                case 'B':
                    return $in_class ? null : array( 'assert', '\B' );
                case 't':
                    return array( 'char', 9 );
                case 'n':
                    return array( 'char', 10 );
                case 'v':
                    return array( 'char', 11 );
                case 'f':
                    return array( 'char', 12 );
                case 'r':
                    return array( 'char', 13 );
                case '0':
                    return isset( $c[ $i ] ) && ctype_digit( $c[ $i ] ) ? null : array( 'char', 0 );
                case 'c':
                    if ( ! isset( $c[ $i ] ) || ! preg_match( '/^[A-Za-z]$/D', $c[ $i ] ) ) {
                        return null;
                    }
                    $i++;
                    return array( 'char', ord( $c[ $i - 1 ] ) % 32 );
                case 'x':
                    $hex = implode( '', array_slice( $c, $i, 2 ) );
                    if ( ! preg_match( '/^[0-9a-fA-F]{2}$/D', $hex ) ) {
                        return null;
                    }
                    $i += 2;
                    return array( 'char', hexdec( $hex ) );
                case 'u':
                    $point = self::unicode_escape( $c, $i );
                    if ( null === $point ) {
                        return null;
                    }
                    if ( $point >= 0xD800 && $point <= 0xDBFF && isset( $c[ $i ], $c[ $i + 1 ] ) && '\\' === $c[ $i ] && 'u' === $c[ $i + 1 ] && ( ! isset( $c[ $i + 2 ] ) || '{' !== $c[ $i + 2 ] ) ) {
                        $at  = $i + 2;
                        $low = self::unicode_escape( $c, $at );
                        if ( null !== $low && $low >= 0xDC00 && $low <= 0xDFFF ) {
                            $i     = $at;
                            $point = 0x10000 + ( ( $point - 0xD800 ) << 10 ) + ( $low - 0xDC00 );
                        }
                    }
                    return $point >= 0xD800 && $point <= 0xDFFF ? null : array( 'char', $point );
                case 'p':
                case 'P':
                    $close = array_search( '}', array_slice( $c, $i, 80, true ), true );
                    if ( ! isset( $c[ $i ] ) || '{' !== $c[ $i ] || false === $close ) {
                        return null;
                    }
                    $name = implode( '', array_slice( $c, $i + 1, $close - $i - 1 ) );
                    $i    = $close + 1;
                    $set  = self::property( $name );
                    if ( null === $set ) {
                        return null;
                    }
                    if ( 'P' === $next ) {
                        return array( 'set', $set[0], $set[1], true );
                    }
                    return array( 'set', $set[0], $set[2], false );
            }

            if ( false !== strpos( '^$\\.*+?()[]{}|/', $next ) || ( $in_class && '-' === $next ) ) {
                return array( 'char', ord( $next ) );
            }

            return null;
        }

        private static function unicode_escape( array $c, &$i )
        {
            if ( isset( $c[ $i ] ) && '{' === $c[ $i ] ) {
                $text = implode( '', array_slice( $c, $i, 12 ) );
                if ( ! preg_match( '/^\{([0-9a-fA-F]+)\}/', $text, $m ) || hexdec( $m[1] ) > 0x10FFFF ) {
                    return null;
                }
                $i += strlen( $m[0] );
                return (int) hexdec( $m[1] );
            }

            $hex = implode( '', array_slice( $c, $i, 4 ) );

            if ( ! preg_match( '/^[0-9a-fA-F]{4}$/D', $hex ) ) {
                return null;
            }

            $i += 4;

            return (int) hexdec( $hex );
        }

        private static function property( $name )
        {
            if ( 'Any' === $name ) {
                return array( '\x{0}-\x{10ffff}', null, '\x{0}-\x{10ffff}' );
            }

            if ( 'ASCII' === $name ) {
                return array( '\x{0}-\x{7f}', null, '\x{0}-\x{7f}' );
            }

            if ( 'Assigned' === $name ) {
                return array( '\P{Cn}', '\p{Cn}', '\P{Cn}' );
            }

            $pcre = null;

            if ( preg_match( '/^(?:General_Category|gc)=(.+)$/D', $name, $m ) ) {
                $pcre = isset( self::CATEGORIES[ $m[1] ] ) ? self::CATEGORIES[ $m[1] ] : null;
            } elseif ( isset( self::CATEGORIES[ $name ] ) ) {
                $pcre = self::CATEGORIES[ $name ];
            } elseif ( preg_match( '/^(?:Script|sc)=([A-Z][A-Za-z_]*)$/D', $name, $m ) ) {
                $pcre = $m[1];
            } elseif ( preg_match( '/^(?:Script_Extensions|scx)=([A-Z][A-Za-z_]*)$/D', $name, $m ) ) {
                $pcre = 'scx:' . $m[1];
            } elseif ( in_array( $name, self::BINARY, true ) ) {
                $pcre = $name;
            }

            if ( null === $pcre || false === @preg_match( '/\p{' . $pcre . '}/u', '' ) ) {
                return null;
            }

            return array( '\p{' . $pcre . '}', '\P{' . $pcre . '}', '\p{' . $pcre . '}' );
        }

        private static function js_class( array $c, &$i )
        {
            $n      = count( $c );
            $negate = false;
            $inside = '';
            $outer  = array();

            $i++;

            if ( isset( $c[ $i ] ) && '^' === $c[ $i ] ) {
                $negate = true;
                $i++;
            }

            while ( true ) {
                if ( $i >= $n ) {
                    return null;
                }

                if ( ']' === $c[ $i ] ) {
                    $i++;
                    break;
                }

                $atom = self::class_atom( $c, $i );

                if ( null === $atom ) {
                    return null;
                }

                if ( isset( $c[ $i ], $c[ $i + 1 ] ) && '-' === $c[ $i ] && ']' !== $c[ $i + 1 ] ) {
                    $i++;
                    $to = self::class_atom( $c, $i );

                    if ( null === $to || 'char' !== $atom[0] || 'char' !== $to[0] || $atom[1] > $to[1] ) {
                        return null;
                    }

                    $inside .= sprintf( '\x{%x}-\x{%x}', $atom[1], $to[1] );
                    continue;
                }

                if ( 'char' === $atom[0] ) {
                    $inside .= sprintf( '\x{%x}', $atom[1] );
                } elseif ( ! $atom[3] ) {
                    $inside .= $atom[1];
                } elseif ( null !== $atom[2] ) {
                    $inside .= $atom[2];
                } else {
                    $outer[] = $atom[1];
                }
            }

            if ( empty( $outer ) ) {
                if ( '' === $inside ) {
                    return $negate ? '[\x{0}-\x{10ffff}]' : '(?!)';
                }

                return '[' . ( $negate ? '^' : '' ) . $inside . ']';
            }

            if ( ! $negate ) {
                $parts = '' === $inside ? array() : array( '[' . $inside . ']' );
                foreach ( $outer as $set ) {
                    $parts[] = '[^' . $set . ']';
                }

                return '(?:' . implode( '|', $parts ) . ')';
            }

            $last = array_pop( $outer );
            $out  = '' === $inside ? '' : '(?![' . $inside . '])';

            foreach ( $outer as $set ) {
                $out .= '(?=[' . $set . '])';
            }

            return '(?:' . $out . '[' . $last . '])';
        }

        private static function class_atom( array $c, &$i )
        {
            if ( '\\' === $c[ $i ] ) {
                $atom = self::js_escape( $c, $i, true );

                return null === $atom || 'assert' === $atom[0] ? null : $atom;
            }

            $i++;

            return array( 'char', self::code_point( $c[ $i - 1 ] ) );
        }

        private static function code_point( $ch )
        {
            if ( function_exists( 'mb_ord' ) ) {
                return (int) mb_ord( $ch, 'UTF-8' );
            }

            $bytes = array_values( unpack( 'C*', $ch ) );
            $count = count( $bytes );

            if ( 1 === $count ) {
                return $bytes[0];
            }

            $point = $bytes[0] & ( 0xFF >> ( $count + 1 ) );

            for ( $k = 1; $k < $count; $k++ ) {
                $point = ( $point << 6 ) | ( $bytes[ $k ] & 0x3F );
            }

            return $point;
        }
    }
}
