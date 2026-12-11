<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Forms' ) ) {
    final class WordPlus_SDK_Forms
    {
        const OPTION = 'wordplus_forms';

        const PRUNE = 'wordplus_forms_prune';

        const ADMIN = 'wordplus-forms-admin';

        const MOST_FORMS = 50;

        const MOST_FIELDS = 100;

        const MOST_OPTIONS = 50;

        const MOST_RULES = 30;

        const MOST_TESTS = 20;

        const VERSIONS = 10;

        const LABEL = 200;

        const HELP = 400;

        const TEXT = 4000;

        const KEY = 64;

        const KINDS = array( 'text', 'paragraph', 'email', 'phone', 'number', 'website', 'dropdown', 'one', 'checkboxes', 'many', 'date', 'time', 'name', 'address', 'country', 'rating', 'scale', 'files', 'consent', 'heading', 'textblock', 'divider', 'page', 'hidden' );

        const LAYOUT = array( 'heading', 'textblock', 'divider', 'page' );

        const CHOICES = array( 'dropdown', 'one', 'checkboxes', 'many' );

        const TESTS = array( 'is', 'not', 'in', 'contains', 'empty', 'filled', 'over', 'under', 'before', 'after' );

        private $sdk;

        private $owners = null;

        private $stored = null;

        private $entries = null;

        private $versions = null;

        private $translations = null;

        public function __construct( $sdk = null )
        {
            $this->sdk = $sdk;

            require_once __DIR__ . '/forms/class-forms-rules.php';
        }

        public function owners()
        {
            if ( null === $this->owners ) {
                $this->owners = array();

                foreach ( (array) apply_filters( 'wordplus_forms_owners', array() ) as $slug => $args ) {
                    $slug = sanitize_key( (string) $slug );

                    if ( '' === $slug || ! is_array( $args ) ) {
                        continue;
                    }

                    $this->owners[ $slug ] = array_merge(
                        array(
                            'name'      => $slug,
                            'can'       => null,
                            'seal'      => null,
                            'open'      => null,
                            'tokens'    => null,
                            'kinds'     => array(),
                            'templates' => array(),
                        ),
                        $args
                    );
                }
            }

            return $this->owners;
        }

        public function owner( $slug )
        {
            $owners = $this->owners();

            return isset( $owners[ $slug ] ) ? $owners[ $slug ] : null;
        }

        public function reset()
        {
            $this->owners = null;
            $this->stored = null;
        }

        public function can( $owner )
        {
            $args = $this->owner( $owner );

            if ( ! $args ) {
                return false;
            }

            if ( is_callable( $args['can'] ) ) {
                return (bool) call_user_func( $args['can'] );
            }

            return current_user_can( 'manage_options' );
        }

        public function kinds( $owner )
        {
            $args  = $this->owner( $owner );
            $own   = $args ? array_values( array_filter( array_map( 'sanitize_key', (array) $args['kinds'] ) ) ) : array();
            $kinds = (array) apply_filters( 'wordplus_forms_kinds', array_merge( self::KINDS, $own ), $owner );

            return array_values( array_unique( array_filter( array_map( 'sanitize_key', $kinds ) ) ) );
        }

        private function stored()
        {
            if ( null === $this->stored ) {
                $value        = get_option( self::OPTION, array() );
                $this->stored = is_array( $value ) ? $value : array();
            }

            return $this->stored;
        }

        private function store( array $stored )
        {
            $this->stored = $stored;

            if ( false === get_option( self::OPTION, false ) ) {
                return add_option( self::OPTION, $stored, '', 'no' );
            }

            update_option( self::OPTION, $stored, false );

            return true;
        }

        public function all( $owner )
        {
            $stored = $this->stored();
            $forms  = isset( $stored[ $owner ] ) && is_array( $stored[ $owner ] ) ? $stored[ $owner ] : array();
            $all    = array();

            foreach ( $forms as $key => $form ) {
                if ( is_array( $form ) ) {
                    $all[] = $this->normalize( array_merge( $form, array( 'key' => (string) $key ) ), $owner );
                }
            }

            return $all;
        }

        public function get( $owner, $key )
        {
            $stored = $this->stored();

            if ( ! isset( $stored[ $owner ][ $key ] ) || ! is_array( $stored[ $owner ][ $key ] ) ) {
                return null;
            }

            return $this->normalize( array_merge( $stored[ $owner ][ $key ], array( 'key' => (string) $key ) ), $owner );
        }

        public function check( $form, $owner )
        {
            $form  = $this->normalize( is_array( $form ) ? $form : array(), $owner );
            $rules = $form;

            if ( '' === $rules['key'] ) {
                unset( $rules['key'] );
            }

            $result = WordPlus_SDK_Forms_Rules::check_definition( $rules, $this->kinds( $owner ) );
            $result = apply_filters( 'wordplus_forms_check', $result, $form, $owner );

            return array(
                'form'     => $form,
                'errors'   => isset( $result['errors'] ) ? array_values( (array) $result['errors'] ) : array(),
                'warnings' => isset( $result['warnings'] ) ? array_values( (array) $result['warnings'] ) : array(),
            );
        }

        public function save( $owner, $form, $user_id = 0, $now = null )
        {
            if ( ! $this->owner( $owner ) ) {
                return new WP_Error( 'wordplus_form_owner', __( 'No plugin keeps these forms', 'wordplus-sdk' ), array( 'status' => 404 ) );
            }

            $form   = is_array( $form ) ? $form : array();
            $stored = $this->stored();
            $mine   = isset( $stored[ $owner ] ) && is_array( $stored[ $owner ] ) ? $stored[ $owner ] : array();

            if ( empty( $form['key'] ) ) {
                $form['key'] = $this->new_key( isset( $form['name'] ) ? (string) $form['name'] : '', array_keys( $mine ) );
            }

            $checked = $this->check( $form, $owner );

            if ( ! empty( $checked['errors'] ) ) {
                return new WP_Error( 'wordplus_form_invalid', __( 'The form has something to fix before it is saved', 'wordplus-sdk' ), array(
                    'status'   => 400,
                    'errors'   => $checked['errors'],
                    'warnings' => $checked['warnings'],
                ) );
            }

            $form = $checked['form'];
            $key  = $form['key'];
            $was  = isset( $mine[ $key ] ) && is_array( $mine[ $key ] ) ? $this->normalize( array_merge( $mine[ $key ], array( 'key' => $key ) ), $owner ) : null;

            if ( ! $was && count( $mine ) >= self::MOST_FORMS ) {
                return new WP_Error( 'wordplus_form_most', __( 'A site keeps at most 50 forms', 'wordplus-sdk' ), array( 'status' => 400 ) );
            }

            $form['version'] = ( $was ? (int) $was['version'] : 0 ) + 1;
            $form['updated'] = null === $now ? time() : (int) $now;

            if ( $was ) {
                $this->versions()->keep( $owner, $was, (int) $user_id, $form['updated'] );
            }

            $mine[ $key ]     = $form;
            $stored[ $owner ] = $mine;
            $this->store( $stored );
            $this->register_words( $form, $owner );

            do_action( 'wordplus_forms_saved', $form, $was, $owner );

            return array_merge( $form, array( 'warnings' => $checked['warnings'] ) );
        }

        public function put( $owner, array $form )
        {
            $form = $this->normalize( $form, $owner );

            if ( '' === $form['key'] ) {
                return false;
            }

            $stored                           = $this->stored();
            $stored[ $owner ]                 = isset( $stored[ $owner ] ) && is_array( $stored[ $owner ] ) ? $stored[ $owner ] : array();
            $stored[ $owner ][ $form['key'] ] = $form;
            $this->register_words( $form, $owner );

            return $this->store( $stored );
        }

        public function delete( $owner, $key )
        {
            $stored = $this->stored();

            if ( ! isset( $stored[ $owner ][ $key ] ) ) {
                return false;
            }

            unset( $stored[ $owner ][ $key ] );
            $this->store( $stored );
            $this->versions()->forget( $owner, $key );

            return true;
        }

        public function release( $owner, $id )
        {
            $entries = $this->entries();
            $entry   = $entries->get( (int) $id );

            if ( ! $entry || $entry['owner'] !== (string) $owner ) {
                return new WP_Error( 'wordplus_form_entry', __( 'That entry is not here', 'wordplus-sdk' ), array( 'status' => 404 ) );
            }

            if ( 'held' === $entry['state'] && $entries->release( (int) $id ) ) {
                $form = $this->get( $owner, $entry['form'] );
                $form = $form ? $form : array( 'key' => $entry['form'], 'owner' => $owner, 'fields' => array() );

                do_action( 'wordplus_forms_released', array_merge( $entry, array( 'state' => 'sent', 'expires_at' => 0 ) ), $form, is_array( $entry['answers'] ) ? $entry['answers'] : array() );
            }

            return $entries->get( (int) $id );
        }

        public function forget_owner( $owner )
        {
            $owner  = (string) $owner;
            $stored = $this->stored();

            foreach ( array_keys( isset( $stored[ $owner ] ) && is_array( $stored[ $owner ] ) ? $stored[ $owner ] : array() ) as $key ) {
                $this->versions()->forget( $owner, (string) $key );
            }

            unset( $stored[ $owner ] );
            $this->store( $stored );
            $this->entries()->delete_owner( $owner );

            $left = array_filter( $stored, function ( $forms ) { return is_array( $forms ) && ! empty( $forms ); } );

            if ( ! empty( $left ) || ! empty( $this->entries()->owners() ) ) {
                return false;
            }

            $this->entries()->uninstall();
            if ( method_exists( $this->versions(), 'uninstall' ) ) {
                $this->versions()->uninstall();
            }
            delete_option( self::OPTION );
            $this->stored = null;

            return true;
        }

        public function new_key( $name, array $taken )
        {
            $base = substr( trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( remove_accents( (string) $name ) ) ), '-' ), 0, self::KEY - 4 );
            $base = '' === $base ? 'form' : $base;
            $key  = $base;

            for ( $n = 2; in_array( $key, $taken, true ); $n++ ) {
                $key = $base . '-' . $n;
            }

            return $key;
        }

        public function versions()
        {
            if ( null === $this->versions ) {
                require_once __DIR__ . '/forms/class-forms-versions.php';
                $this->versions = new WordPlus_SDK_Forms_Versions();
            }

            return $this->versions;
        }

        public function use_versions( $versions )
        {
            $this->versions = $versions;
        }

        public function restore( $owner, $key, $version_id, $user_id = 0 )
        {
            $old = $this->versions()->get( $owner, $key, $version_id );

            if ( ! $old ) {
                return new WP_Error( 'wordplus_form_version', __( 'That version is not kept any more', 'wordplus-sdk' ), array( 'status' => 404 ) );
            }

            return $this->save( $owner, array_merge( $old, array( 'key' => $key ) ), $user_id );
        }

        public function entries()
        {
            if ( null === $this->entries ) {
                require_once __DIR__ . '/forms/class-forms-entries.php';
                $this->entries = new WordPlus_SDK_Forms_Entries( $this );
            }

            return $this->entries;
        }

        public function translations()
        {
            if ( null === $this->translations ) {
                require_once __DIR__ . '/forms/class-forms-words.php';
                $this->translations = new WordPlus_SDK_Forms_Words( $this );
            }

            return $this->translations;
        }

        public function translated( $owner, array $form, $lang = null )
        {
            if ( ! has_filter( 'wpml_translate_single_string' ) && ! function_exists( 'pll__' ) ) {
                return $form;
            }

            return $this->translations()->translate( $form, (string) $owner, $lang );
        }

        public function visitor_language( $given = '' )
        {
            if ( ! has_filter( 'wpml_translate_single_string' ) && ! function_exists( 'pll__' ) ) {
                return null;
            }

            require_once __DIR__ . '/forms/class-forms-words.php';

            return WordPlus_SDK_Forms_Words::language( $given );
        }

        private function register_words( array $form, $owner )
        {
            if ( has_filter( 'wpml_translate_single_string' ) || function_exists( 'pll_register_string' ) ) {
                $this->translations()->register( $form, (string) $owner );
            }
        }

        public function words_screen()
        {
            if ( ( has_filter( 'wpml_translate_single_string' ) || function_exists( 'pll_register_string' ) ) && is_admin() ) {
                require_once __DIR__ . '/forms/class-forms-words.php';

                if ( WordPlus_SDK_Forms_Words::on_strings_screen() ) {
                    $this->translations()->register_all();
                }
            }
        }

        public function export( $owner, $key )
        {
            $form = $this->get( $owner, $key );

            if ( ! $form ) {
                return null;
            }

            unset( $form['version'], $form['updated'], $form['owner'] );
            $form['becomes']['department'] = 0;
            $form['becomes']['assignee']   = 0;
            $form['after']['page']         = 0;
            $form['where']                 = array( 'websites' => array(), 'departments' => array() );

            foreach ( $form['rules'] as $i => $rule ) {
                $set = (array) $rule['set'];
                unset( $set['department'], $set['assignee'] );
                $form['rules'][ $i ]['set'] = (object) $set;
            }

            return array(
                'wordplus_form' => 1,
                'form'          => $form,
            );
        }

        public function import( $owner, $file, $user_id = 0 )
        {
            $data = is_string( $file ) ? json_decode( $file, true ) : $file;

            if ( ! is_array( $data ) || empty( $data['wordplus_form'] ) || ! isset( $data['form'] ) || ! is_array( $data['form'] ) ) {
                return new WP_Error( 'wordplus_form_file', __( 'This is not a file of a form', 'wordplus-sdk' ), array( 'status' => 400 ) );
            }

            $form   = $data['form'];
            $stored = $this->stored();
            $taken  = isset( $stored[ $owner ] ) ? array_keys( (array) $stored[ $owner ] ) : array();
            $key    = isset( $form['key'] ) ? sanitize_title( (string) $form['key'] ) : '';

            $form['key'] = '' === $key || in_array( $key, $taken, true ) ? $this->new_key( isset( $form['name'] ) ? (string) $form['name'] : $key, $taken ) : $key;

            return $this->save( $owner, $form, $user_id );
        }

        public function templates( $owner )
        {
            require_once __DIR__ . '/forms/class-forms-templates.php';

            $args  = $this->owner( $owner );
            $own   = $args ? (array) $args['templates'] : array();
            $built = WordPlus_SDK_Forms_Templates::all();
            $at    = array();

            foreach ( $built as $i => $template ) {
                $at[ $template['key'] ] = $i;
            }

            foreach ( $own as $template ) {
                $key = is_array( $template ) && isset( $template['key'] ) ? sanitize_key( (string) $template['key'] ) : '';

                if ( '' !== $key && isset( $at[ $key ] ) ) {
                    $built[ $at[ $key ] ] = $template;
                } else {
                    $built[] = $template;
                }
            }

            $templates = (array) apply_filters( 'wordplus_forms_templates', $built, $owner );
            $out       = array();

            foreach ( $templates as $template ) {
                if ( is_array( $template ) && ! empty( $template['key'] ) && isset( $template['form'] ) && is_array( $template['form'] ) ) {
                    $out[] = array(
                        'key'   => sanitize_key( (string) $template['key'] ),
                        'name'  => (string) ( isset( $template['name'] ) ? $template['name'] : $template['key'] ),
                        'hint'  => (string) ( isset( $template['hint'] ) ? $template['hint'] : '' ),
                        'needs' => (string) ( isset( $template['needs'] ) ? $template['needs'] : '' ),
                        'form'  => $this->normalize( array_merge( $template['form'], array( 'template' => (string) $template['key'] ) ), $owner ),
                    );
                }
            }

            return $out;
        }

        public function normalize( array $form, $owner = '' )
        {
            $kinds   = '' === $owner ? self::KINDS : $this->kinds( $owner );
            $after   = isset( $form['after'] ) && is_array( $form['after'] ) ? $form['after'] : array();
            $becomes = isset( $form['becomes'] ) && is_array( $form['becomes'] ) ? $form['becomes'] : array();
            $emails  = isset( $form['emails'] ) && is_array( $form['emails'] ) ? $form['emails'] : array();
            $spam    = isset( $form['spam'] ) && is_array( $form['spam'] ) ? $form['spam'] : array();
            $look    = isset( $form['look'] ) && is_array( $form['look'] ) ? $form['look'] : array();
            $where   = isset( $form['where'] ) && is_array( $form['where'] ) ? $form['where'] : array();
            $copy    = isset( $emails['copy'] ) && is_array( $emails['copy'] ) ? $emails['copy'] : array();
            $steps   = isset( $form['steps'] ) && is_array( $form['steps'] ) ? $form['steps'] : array();
            $words   = isset( $form['words'] ) && is_array( $form['words'] ) ? $form['words'] : array();
            $fields  = array();

            foreach ( array_slice( isset( $form['fields'] ) && is_array( $form['fields'] ) ? array_values( $form['fields'] ) : array(), 0, self::MOST_FIELDS ) as $field ) {
                if ( is_array( $field ) ) {
                    $fields[] = $this->field( $field, $kinds );
                }
            }

            $rules = array();
            foreach ( array_slice( isset( $form['rules'] ) && is_array( $form['rules'] ) ? array_values( $form['rules'] ) : array(), 0, self::MOST_RULES ) as $i => $rule ) {
                if ( ! is_array( $rule ) ) {
                    continue;
                }

                $set = isset( $rule['set'] ) && ( is_array( $rule['set'] ) || is_object( $rule['set'] ) ) ? (array) $rule['set'] : array();
                $out = array();

                if ( isset( $set['department'] ) ) {
                    $out['department'] = absint( $set['department'] );
                }
                if ( isset( $set['priority'] ) ) {
                    $out['priority'] = sanitize_key( (string) $set['priority'] );
                }
                if ( isset( $set['assignee'] ) ) {
                    $out['assignee'] = absint( $set['assignee'] );
                }
                if ( isset( $set['tags'] ) ) {
                    $out['tags'] = self::tags( $set['tags'] );
                }
                if ( isset( $set['as'] ) && in_array( $set['as'], array( 'ticket', 'chat', 'note' ), true ) ) {
                    $out['as'] = $set['as'];
                }

                $rules[] = array(
                    'id'   => self::id( isset( $rule['id'] ) ? $rule['id'] : '', 'r' . ( $i + 1 ) ),
                    'when' => self::condition( isset( $rule['when'] ) ? $rule['when'] : null ),
                    'set'  => (object) $out,
                );
            }

            $team = array();
            foreach ( array_slice( isset( $emails['team'] ) && is_array( $emails['team'] ) ? array_values( $emails['team'] ) : array(), 0, 5 ) as $to ) {
                if ( is_array( $to ) ) {
                    $team[] = array(
                        'to'   => sanitize_email( (string) ( isset( $to['to'] ) ? $to['to'] : '' ) ),
                        'when' => isset( $to['when'] ) && is_array( $to['when'] ) ? self::condition( $to['when'] ) : null,
                    );
                }
            }

            $extras = isset( $form['extras'] ) && ( is_array( $form['extras'] ) || is_object( $form['extras'] ) ) ? json_decode( wp_json_encode( $form['extras'] ), true ) : array();
            $extras = is_array( $extras ) ? $extras : array();
            $extras = (array) apply_filters( 'wordplus_forms_check_extras', $extras, $form, $owner );

            return array(
                'key'      => self::key( isset( $form['key'] ) ? $form['key'] : '' ),
                'owner'    => (string) $owner,
                'name'     => self::words( isset( $form['name'] ) ? $form['name'] : '', self::LABEL ),
                'version'  => isset( $form['version'] ) ? absint( $form['version'] ) : 0,
                'updated'  => isset( $form['updated'] ) ? absint( $form['updated'] ) : 0,
                'template' => sanitize_key( (string) ( isset( $form['template'] ) ? $form['template'] : '' ) ),
                'fields'   => $fields,
                'after'    => array(
                    'shows'   => self::one_of( isset( $after['shows'] ) ? $after['shows'] : '', array( 'thanks', 'page', 'address' ) ),
                    'thanks'  => self::words( isset( $after['thanks'] ) ? $after['thanks'] : '', self::TEXT, true ),
                    'page'    => isset( $after['page'] ) ? absint( $after['page'] ) : 0,
                    'address' => self::address( isset( $after['address'] ) ? $after['address'] : '' ),
                ),
                'becomes'  => array(
                    'as'         => self::one_of( isset( $becomes['as'] ) ? $becomes['as'] : '', array( 'ticket', 'chat', 'note' ) ),
                    'department' => isset( $becomes['department'] ) ? absint( $becomes['department'] ) : 0,
                    'priority'   => sanitize_key( (string) ( isset( $becomes['priority'] ) && '' !== $becomes['priority'] ? $becomes['priority'] : 'normal' ) ),
                    'assignee'   => isset( $becomes['assignee'] ) ? absint( $becomes['assignee'] ) : 0,
                    'tags'       => self::tags( isset( $becomes['tags'] ) ? $becomes['tags'] : array() ),
                    'subject'    => self::one_of( isset( $becomes['subject'] ) ? $becomes['subject'] : '', array( 'choice', 'text', 'name', 'words' ) ),
                    'words'      => self::words( isset( $becomes['words'] ) ? $becomes['words'] : '', self::LABEL ),
                ),
                'rules'    => $rules,
                'emails'   => array(
                    'copy' => array(
                        'on'      => ! isset( $copy['on'] ) || (bool) $copy['on'],
                        'subject' => self::words( isset( $copy['subject'] ) ? $copy['subject'] : '', self::LABEL ),
                        'text'    => self::words( isset( $copy['text'] ) ? $copy['text'] : '', self::TEXT, true ),
                        'files'   => self::one_of( isset( $copy['files'] ) ? $copy['files'] : '', array( 'links', 'out' ) ),
                    ),
                    'team' => $team,
                ),
                'spam'     => array(
                    'captcha' => self::one_of( isset( $spam['captcha'] ) ? $spam['captcha'] : '', array( 'site', 'odd', 'never' ) ),
                    'signed'  => self::one_of( isset( $spam['signed'] ) ? $spam['signed'] : '', array( 'skip', 'ask' ) ),
                    'links'   => isset( $spam['links'] ) ? min( 20, absint( $spam['links'] ) ) : 2,
                    'words'   => ! isset( $spam['words'] ) || (bool) $spam['words'],
                ),
                'look'     => array(
                    'follow' => self::one_of( isset( $look['follow'] ) ? $look['follow'] : '', array( 'website', 'own' ) ),
                    'accent' => (string) sanitize_hex_color( (string) ( isset( $look['accent'] ) ? $look['accent'] : '' ) ),
                    'font'   => self::words( isset( $look['font'] ) ? $look['font'] : '', 80 ),
                    'mode'   => self::one_of( isset( $look['mode'] ) ? $look['mode'] : '', array( 'light', 'dark' ) ),
                    'labels'  => self::one_of( isset( $look['labels'] ) ? $look['labels'] : '', array( 'above', 'inside' ) ),
                    'choices' => self::one_of( isset( $look['choices'] ) ? $look['choices'] : '', array( 'buttons', 'list' ) ),
                ),
                'steps'    => array(
                    'progress' => self::one_of( isset( $steps['progress'] ) ? $steps['progress'] : '', array( 'steps', 'bar', 'none' ) ),
                    'names'    => ! isset( $steps['names'] ) || (bool) $steps['names'],
                    'back'     => ! isset( $steps['back'] ) || (bool) $steps['back'],
                    'keep'     => ! isset( $steps['keep'] ) || (bool) $steps['keep'],
                ),
                'words'    => array(
                    'send' => self::words( isset( $words['send'] ) ? $words['send'] : '', 40 ),
                    'next' => self::words( isset( $words['next'] ) ? $words['next'] : '', 40 ),
                    'back' => self::words( isset( $words['back'] ) ? $words['back'] : '', 40 ),
                ),
                'where'    => array(
                    'websites'    => self::site_ids( isset( $where['websites'] ) ? $where['websites'] : array() ),
                    'departments' => self::ids( isset( $where['departments'] ) ? $where['departments'] : array() ),
                ),
                'extras'   => (object) $extras,
            );
        }

        public function field( array $field, array $kinds )
        {
            $kind = sanitize_key( (string) ( isset( $field['kind'] ) ? $field['kind'] : 'text' ) );
            $kind = in_array( $kind, $kinds, true ) ? $kind : 'text';

            $default = isset( $field['default'] ) && is_array( $field['default'] ) ? $field['default'] : array();
            $checks  = isset( $field['checks'] ) && is_array( $field['checks'] ) ? $field['checks'] : array();

            $out = array(
                'id'          => self::id( isset( $field['id'] ) ? $field['id'] : '', $kind ),
                'kind'        => $kind,
                'label'       => self::words( isset( $field['label'] ) ? $field['label'] : '', self::LABEL ),
                'placeholder' => self::words( isset( $field['placeholder'] ) ? $field['placeholder'] : '', self::LABEL ),
                'help'        => self::words( isset( $field['help'] ) ? $field['help'] : '', self::HELP ),
                'required'    => ! empty( $field['required'] ),
                'default'     => array(
                    'from'  => self::one_of( isset( $default['from'] ) ? $default['from'] : '', array( '', 'fixed', 'query', 'visitor', 'page', 'user' ) ),
                    'value' => self::words( isset( $default['value'] ) ? $default['value'] : '', self::LABEL ),
                    'none'  => self::words( isset( $default['none'] ) ? $default['none'] : '', self::LABEL ),
                ),
                'checks'      => array(
                    'min'     => isset( $checks['min'] ) && is_numeric( $checks['min'] ) ? 0 + $checks['min'] : null,
                    'max'     => isset( $checks['max'] ) && is_numeric( $checks['max'] ) ? 0 + $checks['max'] : null,
                    'shape'   => self::one_of( isset( $checks['shape'] ) ? $checks['shape'] : '', array( '', 'letters', 'digits', 'postcode', 'custom' ) ),
                    'pattern' => substr( (string) ( isset( $checks['pattern'] ) ? $checks['pattern'] : '' ), 0, 200 ),
                    'message' => self::words( isset( $checks['message'] ) ? $checks['message'] : '', self::LABEL ),
                    'types'   => array_values( array_slice( array_filter( array_map( 'sanitize_key', isset( $checks['types'] ) ? (array) $checks['types'] : array() ) ), 0, 30 ) ),
                    'most'    => isset( $checks['most'] ) ? max( 1, min( 20, absint( $checks['most'] ) ) ) : 5,
                    'size'    => isset( $checks['size'] ) ? max( 1, min( 100, absint( $checks['size'] ) ) ) : 10,
                ),
                'width'       => self::one_of( isset( $field['width'] ) ? $field['width'] : '', array( 'full', 'half', 'third' ) ),
                'css'         => implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) ( isset( $field['css'] ) ? $field['css'] : '' ) ) ) ) ),
                'side'        => ! empty( $field['side'] ),
                'private'     => ! empty( $field['private'] ),
                'show'        => isset( $field['show'] ) && is_array( $field['show'] ) ? self::condition( $field['show'] ) : null,
            );

            if ( in_array( $kind, self::CHOICES, true ) ) {
                $out['options'] = self::options( isset( $field['options'] ) ? $field['options'] : array() );
            }
            if ( 'one' === $kind || 'checkboxes' === $kind ) {
                $out['other'] = ! empty( $field['other'] );
            }
            if ( 'one' === $kind ) {
                $out['shown'] = self::one_of( isset( $field['shown'] ) ? $field['shown'] : '', array( 'buttons', 'list', 'dropdown' ) );
            }
            if ( 'name' === $kind ) {
                $out['parts'] = isset( $field['parts'] ) && 2 === (int) $field['parts'] ? 2 : 1;
            }
            if ( 'rating' === $kind ) {
                $out['most'] = isset( $field['most'] ) ? max( 3, min( 10, absint( $field['most'] ) ) ) : 5;
            }
            if ( 'scale' === $kind ) {
                $from        = isset( $field['from'] ) ? max( 0, min( 1, absint( $field['from'] ) ) ) : 0;
                $out['from'] = $from;
                $out['to']   = isset( $field['to'] ) ? max( $from + 2, min( 10, absint( $field['to'] ) ) ) : 10;
                $ends        = isset( $field['ends'] ) && is_array( $field['ends'] ) ? array_values( $field['ends'] ) : array();
                $out['ends'] = array( self::words( isset( $ends[0] ) ? $ends[0] : '', 60 ), self::words( isset( $ends[1] ) ? $ends[1] : '', 60 ) );
            }
            if ( in_array( $kind, array( 'heading', 'textblock', 'consent' ), true ) ) {
                $out['text'] = self::words( isset( $field['text'] ) ? $field['text'] : '', self::TEXT, true );
            }
            if ( 'heading' === $kind ) {
                $out['level'] = isset( $field['level'] ) && 3 === (int) $field['level'] ? 3 : 2;
            }
            if ( 'page' === $kind ) {
                $out['name'] = self::words( isset( $field['name'] ) ? $field['name'] : '', self::LABEL );
                $out['next'] = array();
                foreach ( array_slice( isset( $field['next'] ) && is_array( $field['next'] ) ? array_values( $field['next'] ) : array(), 0, 10 ) as $jump ) {
                    if ( is_array( $jump ) ) {
                        $out['next'][] = array(
                            'when' => self::condition( isset( $jump['when'] ) ? $jump['when'] : null ),
                            'to'   => self::id( isset( $jump['to'] ) ? $jump['to'] : '', '' ),
                        );
                    }
                }
            }
            return (array) apply_filters( 'wordplus_forms_field', $out, $field, $kind );
        }

        public static function condition( $value, $depth = 0 )
        {
            if ( ! is_array( $value ) ) {
                return array( 'all' => array() );
            }

            $join  = isset( $value['any'] ) && is_array( $value['any'] ) ? 'any' : 'all';
            $items = isset( $value[ $join ] ) && is_array( $value[ $join ] ) ? array_values( $value[ $join ] ) : array();
            $out   = array();

            foreach ( array_slice( $items, 0, self::MOST_TESTS ) as $item ) {
                if ( ! is_array( $item ) ) {
                    continue;
                }

                if ( 0 === $depth && ( isset( $item['all'] ) || isset( $item['any'] ) ) ) {
                    $out[] = self::condition( $item, 1 );
                    continue;
                }

                if ( ! isset( $item['field'] ) ) {
                    continue;
                }

                $test  = self::one_of( isset( $item['test'] ) ? $item['test'] : '', self::TESTS );
                $given = isset( $item['value'] ) ? $item['value'] : '';
                $given = 'in' === $test ? array_values( array_map( 'strval', (array) $given ) ) : ( is_scalar( $given ) ? (string) $given : '' );

                $out[] = array(
                    'field' => substr( preg_replace( '/[^a-z0-9_.\-]/', '', strtolower( (string) $item['field'] ) ), 0, 140 ),
                    'test'  => $test,
                    'value' => $given,
                );
            }

            return array( $join => $out );
        }

        private static function options( $options )
        {
            $out  = array();
            $seen = array();

            foreach ( array_slice( is_array( $options ) ? array_values( $options ) : array(), 0, self::MOST_OPTIONS ) as $option ) {
                $label = is_array( $option ) ? ( isset( $option['label'] ) ? $option['label'] : '' ) : $option;
                $label = self::words( $label, self::LABEL );
                $value = is_array( $option ) && isset( $option['value'] ) && '' !== (string) $option['value'] ? (string) $option['value'] : $label;
                $value = substr( sanitize_text_field( $value ), 0, self::LABEL );

                if ( '' === $label || isset( $seen[ $value ] ) ) {
                    continue;
                }

                $seen[ $value ] = true;
                $out[]          = array(
                    'value' => $value,
                    'label' => $label,
                );
            }

            return $out;
        }

        private static function tags( $tags )
        {
            $out = array();

            foreach ( array_slice( (array) $tags, 0, 20 ) as $tag ) {
                $tag = self::words( $tag, 40 );

                if ( '' !== $tag && ! in_array( $tag, $out, true ) ) {
                    $out[] = $tag;
                }
            }

            return $out;
        }

        public static function address( $address )
        {
            $address = trim( is_scalar( $address ) ? (string) $address : '' );

            if ( '' === $address ) {
                return '';
            }

            $marks  = array();
            $marked = preg_replace_callback(
                '/\{([a-z0-9_.\-]{1,64})\}/i',
                static function ( $match ) use ( &$marks ) {
                    $mark           = 'wplusmark' . count( $marks ) . 'x';
                    $marks[ $mark ] = '{' . strtolower( $match[1] ) . '}';

                    return $mark;
                },
                $address
            );

            return strtr( esc_url_raw( $marked ), $marks );
        }

        public static function fill_address( $address, array $values )
        {
            return (string) preg_replace_callback(
                '/\{([a-z0-9_.\-]{1,64})\}/',
                static function ( $match ) use ( $values ) {
                    return isset( $values[ $match[1] ] ) && is_scalar( $values[ $match[1] ] ) ? rawurlencode( (string) $values[ $match[1] ] ) : '';
                },
                (string) $address
            );
        }

        private static function site_ids( $ids )
        {
            $out = array();

            foreach ( array_slice( (array) $ids, 0, 100 ) as $id ) {
                if ( is_int( $id ) || ( is_string( $id ) && ctype_digit( $id ) ) ) {
                    $id = absint( $id );
                } elseif ( is_string( $id ) ) {
                    $id = substr( sanitize_key( $id ), 0, 64 );
                } else {
                    continue;
                }

                if ( ( 0 !== $id && '' !== $id ) && ! in_array( $id, $out, true ) ) {
                    $out[] = $id;
                }
            }

            return $out;
        }

        private static function ids( $ids )
        {
            return array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
        }

        public static function key( $key )
        {
            return substr( trim( preg_replace( '/[^a-z0-9\-]+/', '-', strtolower( (string) $key ) ), '-' ), 0, self::KEY );
        }

        private static function id( $id, $fallback )
        {
            $id = substr( preg_replace( '/[^a-z0-9_\-]+/', '', strtolower( (string) $id ) ), 0, 64 );

            return '' === $id ? (string) $fallback : $id;
        }

        private static function one_of( $value, array $allowed )
        {
            return in_array( $value, $allowed, true ) ? $value : $allowed[0];
        }

        public static function words( $value, $length, $lines = false )
        {
            if ( ! is_scalar( $value ) ) {
                return '';
            }

            $value = $lines ? sanitize_textarea_field( (string) $value ) : sanitize_text_field( (string) $value );

            return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $length ) : substr( $value, 0, $length );
        }

        public function prune()
        {
            return $this->entries()->prune();
        }

        public function enqueue_admin()
        {
            $sdk = $this->sdk ? $this->sdk : WordPlus_SDK::instance();

            if ( ! file_exists( $sdk->path( 'forms/forms-admin.min.js' ) ) ) {
                return false;
            }

            require_once $sdk->path( 'src/class-ui.php' );
            WordPlus_SDK_UI::enqueue();

            if ( ! wp_script_is( self::ADMIN, 'registered' ) ) {
                wp_register_script( self::ADMIN, $sdk->url( 'forms/forms-admin.min.js' ), $sdk->i18n()->deps( self::ADMIN, array( WordPlus_SDK_UI::UI, 'wp-element', 'wp-i18n' ) ), $sdk->asset_version( 'forms/forms-admin.min.js' ), true );
                wp_register_style( self::ADMIN, $sdk->url( 'forms/forms-admin.min.css' ), array( WordPlus_SDK_UI::UI ), $sdk->asset_version( 'forms/forms-admin.min.css' ) );
            }

            wp_enqueue_script( self::ADMIN );
            wp_enqueue_style( self::ADMIN );

            return true;
        }

        public function routes()
        {
            require_once __DIR__ . '/forms/class-forms-rest.php';

            ( new WordPlus_SDK_Forms_Rest( $this ) )->register();
        }

        public function privacy()
        {
            require_once __DIR__ . '/forms/class-forms-privacy.php';

            ( new WordPlus_SDK_Forms_Privacy( $this ) )->register();
        }
    }
}
