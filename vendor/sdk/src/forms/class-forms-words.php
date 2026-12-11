<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Forms_Words' ) ) {
    final class WordPlus_SDK_Forms_Words
    {
        private $forms;

        public function __construct( $forms )
        {
            $this->forms = $forms;
        }

        public static function plugin()
        {
            if ( has_filter( 'wpml_translate_single_string' ) ) {
                return 'wpml';
            }

            return function_exists( 'pll_register_string' ) && function_exists( 'pll__' ) ? 'polylang' : '';
        }

        public function context( $owner )
        {
            return (string) $owner;
        }

        public function group( $owner )
        {
            $args = $this->forms->owner( (string) $owner );

            return $args && '' !== (string) $args['name'] ? (string) $args['name'] : (string) $owner;
        }

        private static function codes( $plugin )
        {
            if ( 'wpml' === $plugin ) {
                $codes = array();

                foreach ( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) as $code => $language ) {
                    $language = (array) $language;
                    $codes[]  = isset( $language['code'] ) ? (string) $language['code'] : (string) $code;
                }

                return $codes;
            }

            return function_exists( 'pll_languages_list' ) ? array_map( 'strval', (array) pll_languages_list( array( 'fields' => 'slug' ) ) ) : array();
        }

        public static function language( $given = '' )
        {
            $plugin = self::plugin();

            if ( '' === $plugin ) {
                return null;
            }

            $cookie = 'wpml' === $plugin ? 'wp-wpml_current_language' : 'pll_language';
            $codes  = self::codes( $plugin );

            foreach ( array( (string) $given, isset( $_COOKIE[ $cookie ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ $cookie ] ) ) : '' ) as $code ) {
                if ( '' !== $code && in_array( $code, $codes, true ) ) {
                    return $code;
                }
            }

            return null;
        }

        public function strings( array $form )
        {
            $key = isset( $form['key'] ) ? (string) $form['key'] : '';
            $out = array();
            $add = function ( array $path, $name, $value, $lines = false ) use ( &$out, $key ) {
                if ( is_string( $value ) && '' !== trim( $value ) ) {
                    $out[] = array(
                        'path'  => $path,
                        'name'  => $key . ': ' . $name,
                        'value' => $value,
                        'lines' => (bool) $lines,
                    );
                }
            };

            $add( array( 'name' ), 'name', isset( $form['name'] ) ? $form['name'] : '' );

            foreach ( isset( $form['fields'] ) && is_array( $form['fields'] ) ? $form['fields'] : array() as $i => $field ) {
                if ( ! is_array( $field ) ) {
                    continue;
                }

                $id = isset( $field['id'] ) ? (string) $field['id'] : (string) $i;

                foreach ( array( 'label', 'placeholder', 'help', 'name' ) as $part ) {
                    $add( array( 'fields', $i, $part ), $id . ', ' . $part, isset( $field[ $part ] ) ? $field[ $part ] : '', 'help' === $part );
                }

                $add( array( 'fields', $i, 'text' ), $id . ', text', isset( $field['text'] ) ? $field['text'] : '', true );

                if ( isset( $field['checks'] ) && is_array( $field['checks'] ) ) {
                    $add( array( 'fields', $i, 'checks', 'message' ), $id . ', message', isset( $field['checks']['message'] ) ? $field['checks']['message'] : '' );
                }

                foreach ( isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array() as $o => $option ) {
                    if ( is_array( $option ) ) {
                        $value = isset( $option['value'] ) ? (string) $option['value'] : (string) $o;
                        $words = isset( $option['label'] ) && '' !== (string) $option['label'] ? (string) $option['label'] : $value;
                        $add( array( 'fields', $i, 'options', $o, 'label' ), $id . ', answer ' . $value, $words );
                    }
                }

                foreach ( isset( $field['ends'] ) && is_array( $field['ends'] ) ? $field['ends'] : array() as $e => $end ) {
                    $add( array( 'fields', $i, 'ends', $e ), $id . ', ' . ( 0 === $e ? 'lowest' : 'highest' ), $end );
                }
            }

            foreach ( array( 'send', 'next', 'back' ) as $word ) {
                $add( array( 'words', $word ), 'button ' . $word, isset( $form['words'][ $word ] ) ? $form['words'][ $word ] : '' );
            }

            $add( array( 'after', 'thanks' ), 'thanks', isset( $form['after']['thanks'] ) ? $form['after']['thanks'] : '', true );
            $add( array( 'emails', 'copy', 'subject' ), 'copy, subject', isset( $form['emails']['copy']['subject'] ) ? $form['emails']['copy']['subject'] : '' );
            $add( array( 'emails', 'copy', 'text' ), 'copy, words', isset( $form['emails']['copy']['text'] ) ? $form['emails']['copy']['text'] : '', true );

            return $out;
        }

        public function register( array $form, $owner )
        {
            $plugin = self::plugin();

            if ( '' === $plugin ) {
                return 0;
            }

            $group = $this->group( $owner );
            $count = 0;

            foreach ( $this->strings( $form ) as $string ) {
                if ( 'wpml' === $plugin ) {
                    do_action( 'wpml_register_single_string', $this->context( $owner ), $string['name'], $string['value'] );
                } else {
                    pll_register_string( $string['name'], $string['value'], $group, $string['lines'] );
                }
                ++$count;
            }

            return $count;
        }

        public function register_all()
        {
            $count = 0;

            foreach ( array_keys( $this->forms->owners() ) as $owner ) {
                foreach ( $this->forms->all( $owner ) as $form ) {
                    $count += $this->register( $form, $owner );
                }
            }

            return $count;
        }

        public static function on_strings_screen()
        {
            global $plugin_page;

            $page = (string) $plugin_page;

            return 'mlang_strings' === $page || false !== strpos( $page, 'wpml-string-translation' );
        }

        private function word( $plugin, $context, array $string, $lang )
        {
            if ( 'wpml' === $plugin ) {
                $translated = apply_filters( 'wpml_translate_single_string', $string['value'], $context, $string['name'], $lang );
            } elseif ( null !== $lang && function_exists( 'pll_translate_string' ) ) {
                $translated = pll_translate_string( $string['value'], $lang );
            } else {
                $translated = pll__( $string['value'] );
            }

            return is_string( $translated ) && '' !== $translated ? $translated : $string['value'];
        }

        public function translate( array $form, $owner, $lang = null )
        {
            $plugin = self::plugin();

            if ( '' === $plugin ) {
                return $form;
            }

            $context = $this->context( $owner );

            foreach ( $this->strings( $form ) as $string ) {
                $form = self::put( $form, $string['path'], $this->word( $plugin, $context, $string, $lang ) );
            }

            return $form;
        }

        public function languages( array $form, $owner )
        {
            $plugin  = self::plugin();
            $group   = $this->group( $owner );
            $strings = $this->strings( $form );
            $out     = array(
                'plugin'    => '',
                'group'     => $group,
                'link'      => '',
                'of'        => count( $strings ),
                'languages' => array(),
            );

            if ( '' === $plugin ) {
                return $out;
            }

            $languages = array();

            if ( 'wpml' === $plugin ) {
                $out['plugin'] = 'WPML';
                $out['link']   = admin_url( 'admin.php?page=wpml-string-translation/menu/string-translation.php&context=' . rawurlencode( $this->context( $owner ) ) );
                $first         = (string) apply_filters( 'wpml_default_language', null );

                foreach ( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) as $code => $language ) {
                    $language = (array) $language;
                    $code     = isset( $language['code'] ) ? (string) $language['code'] : (string) $code;
                    $name     = isset( $language['native_name'] ) ? (string) $language['native_name'] : ( isset( $language['translated_name'] ) ? (string) $language['translated_name'] : $code );

                    if ( $code !== $first ) {
                        $languages[ $code ] = $name;
                    }
                }
            } else {
                $out['plugin'] = 'Polylang';
                $out['link']   = admin_url( 'admin.php?page=mlang_strings&group=' . rawurlencode( $group ) );
                $first         = function_exists( 'pll_default_language' ) ? (string) pll_default_language() : '';
                $slugs         = function_exists( 'pll_languages_list' ) ? (array) pll_languages_list( array( 'fields' => 'slug' ) ) : array();
                $names         = function_exists( 'pll_languages_list' ) ? (array) pll_languages_list( array( 'fields' => 'name' ) ) : array();

                foreach ( array_values( $slugs ) as $i => $slug ) {
                    if ( (string) $slug !== $first ) {
                        $languages[ (string) $slug ] = isset( $names[ $i ] ) ? (string) $names[ $i ] : (string) $slug;
                    }
                }
            }

            foreach ( $languages as $code => $name ) {
                $done = 0;

                foreach ( $strings as $string ) {
                    if ( $this->word( $plugin, $this->context( $owner ), $string, $code ) !== $string['value'] ) {
                        ++$done;
                    }
                }

                $out['languages'][] = array(
                    'code' => (string) $code,
                    'name' => $name,
                    'done' => $done,
                );
            }

            return $out;
        }

        private static function put( array $form, array $path, $value )
        {
            $here = &$form;
            $last = array_pop( $path );

            foreach ( $path as $key ) {
                if ( ! is_array( $here ) || ! array_key_exists( $key, $here ) ) {
                    return $form;
                }
                $here = &$here[ $key ];
            }

            if ( ! is_array( $here ) ) {
                return $form;
            }

            $here[ $last ] = $value;
            unset( $here );

            return $form;
        }
    }
}
