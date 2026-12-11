<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Assistants_Records' ) ) {
    final class WordPlus_SDK_Assistants_Records
    {
        const FIELDS = array(
            'instructions' => '',
            'provider'     => 'anthropic',
            'key'          => 'site',
            'model'        => '',
            'prices'       => array( 'input' => 0.0, 'output' => 0.0, 'cacheRead' => 0.0, 'cacheWrite' => 0.0 ),
            'lookup'       => array(),
            'tools'        => array(),
            'photos'       => false,
            'paused'       => false,
            'cap'          => 0.0,
        );

        const PRICES = array( 'input', 'output', 'cacheRead', 'cacheWrite' );

        const MAX_INSTRUCTIONS = 4000;

        private $owner;

        private $part;

        private $checking = 0;

        public function __construct( WordPlus_SDK_Assistants_Owner $owner, WordPlus_SDK_Assistants $part )
        {
            $this->owner = $owner;
            $this->part  = $part;
        }

        public function post_type()
        {
            return (string) $this->owner->arg( 'post_type' );
        }

        public function meta_key()
        {
            return (string) $this->owner->arg( 'meta_key' );
        }

        public function register()
        {
            if ( post_type_exists( $this->post_type() ) ) {
                return;
            }

            $labels = (array) $this->owner->arg( 'post_labels' );

            register_post_type(
                $this->post_type(),
                array(
                    'labels'           => array(
                        'name'          => isset( $labels['name'] ) ? (string) $labels['name'] : _x( 'AI assistants', 'AI assistants', 'wordplus-sdk' ),
                        'singular_name' => isset( $labels['singular_name'] ) ? (string) $labels['singular_name'] : _x( 'AI assistant', 'AI assistants', 'wordplus-sdk' ),
                    ),
                    'public'           => false,
                    'show_ui'          => false,
                    'show_in_rest'     => false,
                    'rewrite'          => false,
                    'query_var'        => false,
                    'can_export'       => true,
                    'delete_with_user' => false,
                    'supports'         => array( 'title', 'thumbnail' ),
                )
            );
        }

        public function defaults()
        {
            return (array) $this->owner->arg( 'fields' ) + self::FIELDS;
        }

        public function get( $id )
        {
            $post = (int) $id > 0 ? get_post( (int) $id ) : null;
            if ( ! $post instanceof WP_Post || $this->post_type() !== $post->post_type || 'publish' !== $post->post_status ) {
                return null;
            }

            $saved    = get_post_meta( $post->ID, $this->meta_key(), true );
            $defaults = $this->defaults();

            return array_merge(
                $defaults,
                is_array( $saved ) ? array_intersect_key( $saved, $defaults ) : array(),
                array(
                    'id'    => (int) $post->ID,
                    'name'  => self::name_of( $post->post_title ),
                    'photo' => (int) get_post_thumbnail_id( $post ),
                )
            );
        }

        public function all()
        {
            $ids = get_posts(
                array(
                    'post_type'        => $this->post_type(),
                    'post_status'      => 'publish',
                    'numberposts'      => -1,
                    'orderby'          => 'ID',
                    'order'            => 'ASC',
                    'fields'           => 'ids',
                    'suppress_filters' => true,
                )
            );

            return array_values( array_filter( array_map( array( $this, 'get' ), array_map( 'intval', (array) $ids ) ) ) );
        }

        public static function name_of( $name )
        {
            $name = trim( (string) $name );

            return '' !== $name ? $name : _x( 'Assistant', 'AI assistants', 'wordplus-sdk' );
        }

        public function key_owner( $id )
        {
            return (string) $this->owner->arg( 'key_owner' ) . (int) $id;
        }

        public static function photo_url( $attachment )
        {
            return (int) $attachment > 0 ? (string) wp_get_attachment_image_url( (int) $attachment, array( 96, 96 ) ) : '';
        }

        public static function has_prices( array $bot )
        {
            $prices = (array) ( isset( $bot['prices'] ) ? $bot['prices'] : array() );

            return (float) ( isset( $prices['input'] ) ? $prices['input'] : 0 ) > 0 || (float) ( isset( $prices['output'] ) ? $prices['output'] : 0 ) > 0;
        }

        public function insert( $name, array $settings )
        {
            $name = trim( sanitize_text_field( (string) $name ) );

            $this->register();

            $id = wp_insert_post(
                array(
                    'post_type'   => $this->post_type(),
                    'post_status' => 'publish',
                    'post_title'  => $name,
                ),
                true
            );

            if ( is_wp_error( $id ) ) {
                return $id;
            }

            update_post_meta( (int) $id, $this->meta_key(), $this->check( $settings, $this->defaults() ) );

            return (int) $id;
        }

        public function save( $id, array $fields )
        {
            $bot = $this->get( $id );
            if ( null === $bot ) {
                return self::gone();
            }

            if ( array_key_exists( 'name', $fields ) ) {
                $name = trim( sanitize_text_field( (string) $fields['name'] ) );
                if ( '' === $name ) {
                    return self::no_name();
                }
                wp_update_post(
                    array(
                        'ID'         => (int) $id,
                        'post_title' => $name,
                    )
                );
            }

            if ( array_key_exists( 'photo', $fields ) ) {
                $photo = (int) $fields['photo'];
                if ( $photo > 0 && wp_attachment_is_image( $photo ) ) {
                    set_post_thumbnail( (int) $id, $photo );
                } elseif ( 0 === $photo ) {
                    delete_post_thumbnail( (int) $id );
                }
            }

            $defaults = $this->defaults();
            $this->checking = (int) $id;
            $checked        = $this->check( array_intersect_key( $fields, $defaults ), array_intersect_key( $bot, $defaults ) );
            $this->checking = 0;
            update_post_meta( (int) $id, $this->meta_key(), $checked );

            return (array) $this->get( $id );
        }

        public function remove( $id )
        {
            if ( null === $this->get( $id ) ) {
                return false;
            }

            $ai = $this->part->ai();
            if ( $ai ) {
                $ai->keys()->forget_owner( $this->key_owner( $id ) );
                if ( method_exists( $ai, 'forget_owner' ) ) {
                    $ai->forget_owner( $this->key_owner( $id ) );
                }
            }
            wp_delete_post( (int) $id, true );

            return true;
        }

        public function check( array $given, array $current )
        {
            $defaults = $this->defaults();
            $current  = array_merge( $defaults, array_intersect_key( $current, $defaults ) );
            $out      = $current;

            if ( array_key_exists( 'instructions', $given ) ) {
                $out['instructions'] = mb_substr( trim( sanitize_textarea_field( (string) $given['instructions'] ) ), 0, self::MAX_INSTRUCTIONS );
            }
            if ( isset( $given['provider'] ) && in_array( (string) $given['provider'], $this->providers(), true ) ) {
                $out['provider'] = (string) $given['provider'];
            }
            if ( isset( $given['key'] ) && in_array( (string) $given['key'], array( 'site', 'own' ), true ) ) {
                $out['key'] = (string) $given['key'];
            }
            if ( array_key_exists( 'model', $given ) ) {
                $model        = trim( (string) $given['model'] );
                $out['model'] = preg_match( '/^[A-Za-z0-9._:\/-]{0,100}$/', $model ) ? $model : $current['model'];
            }
            if ( isset( $given['prices'] ) && is_array( $given['prices'] ) ) {
                foreach ( self::PRICES as $field ) {
                    $value                   = isset( $given['prices'][ $field ] ) ? $given['prices'][ $field ] : 0;
                    $out['prices'][ $field ] = is_numeric( $value ) ? round( max( 0.0, min( 10000.0, (float) $value ) ), 4 ) : 0.0;
                }
            }
            if ( isset( $given['lookup'] ) && is_array( $given['lookup'] ) ) {
                $out['lookup'] = array_values( array_unique( array_filter( array_map( 'sanitize_key', array_filter( $given['lookup'], 'is_scalar' ) ) ) ) );
            }
            if ( isset( $given['tools'] ) && is_array( $given['tools'] ) ) {
                $out['tools'] = array_values(
                    array_unique(
                        array_filter(
                            array_filter( $given['tools'], 'is_string' ),
                            static function ( $tool ) {
                                return 1 === preg_match( '/^\d+:[A-Za-z0-9_.\-\/]{1,128}$/', $tool );
                            }
                        )
                    )
                );
            }
            if ( array_key_exists( 'cap', $given ) ) {
                $out['cap'] = is_numeric( $given['cap'] ) ? round( max( 0.0, min( 100000.0, (float) $given['cap'] ) ), 2 ) : 0.0;
            }
            foreach ( array( 'photos', 'paused' ) as $flag ) {
                if ( array_key_exists( $flag, $given ) ) {
                    $out[ $flag ] = (bool) $given[ $flag ];
                }
            }

            if ( $out['provider'] !== $current['provider'] && ! array_key_exists( 'model', $given ) ) {
                $out['model'] = '';
            }

            $owner = $this->checking > 0 && 'own' === $out['key'] ? $this->key_owner( $this->checking ) : (string) $this->owner->arg( 'main_owner' );
            if ( ! self::usable( $out['provider'], $out['model'], $owner ) ) {
                $out['model'] = $out['provider'] === $current['provider'] && self::usable( $current['provider'], $current['model'], $owner ) ? $current['model'] : '';
            }

            $check = $this->owner->arg( 'check' );
            if ( is_callable( $check ) ) {
                $out = (array) call_user_func( $check, $given, $current, $out );
            }

            return array_intersect_key( $out, $defaults );
        }

        private function providers()
        {
            $ai   = function_exists( 'wordplus_ai' ) ? wordplus_ai() : null;
            $all  = $ai && method_exists( $ai, 'offered' ) ? (array) $ai->offered() : array_keys( WordPlus_SDK_AI::PROVIDERS );
            $only = $this->owner->arg( 'providers' );

            return is_array( $only ) ? array_values( array_intersect( $all, $only ) ) : $all;
        }

        public static function usable( $provider, $model, $owner = '' )
        {
            $ai = function_exists( 'wordplus_ai' ) ? wordplus_ai() : null;

            if ( '' === (string) $model || isset( WordPlus_SDK_AI::PROVIDERS[ (string) $provider ] ) || ! $ai || ! method_exists( $ai, 'endpoints' ) ) {
                return true;
            }

            $store = method_exists( $ai, 'endpoints_for' ) ? $ai->endpoints_for( (string) $provider, (string) $owner ) : $ai->endpoints();

            return ! in_array( (string) $provider, (array) $ai->offered(), true ) || true === $store->tools( (string) $provider, (string) $model );
        }

        public static function no_name()
        {
            return new WP_Error( 'wordplus_assistants_name', _x( 'Give the assistant a name.', 'AI assistants', 'wordplus-sdk' ), array( 'status' => 400 ) );
        }

        public static function gone()
        {
            return new WP_Error( 'wordplus_assistants_missing', _x( 'That assistant is gone.', 'AI assistants', 'wordplus-sdk' ), array( 'status' => 404 ) );
        }
    }
}
