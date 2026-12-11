<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Assistants_Owner' ) ) {
    final class WordPlus_SDK_Assistants_Owner
    {
        private $id;

        private $args;

        private $records = null;

        private $usage = null;

        private $calls = null;

        public function __construct( $id, array $args )
        {
            $this->id   = (string) $id;
            $this->args = array_merge( self::defaults( $this->id ), $args );
        }

        public static function defaults( $id )
        {
            global $wpdb;

            return array(
                'post_type'     => 'wordplus_assistant',
                'meta_key'      => '_wordplus_assistant',
                'post_labels'   => array(),
                'fields'        => array(),
                'check'         => null,
                'key_owner'     => $id . ':assistant:',
                'main_owner'    => '',
                'usage_table'   => $wpdb->prefix . 'wordplus_assistant_usage',
                'calls_table'   => $wpdb->prefix . 'wordplus_assistant_calls',
                'usage_columns' => array(),
                'seal'          => null,
                'open'          => null,
                'context'       => null,
                'wanted'        => null,
                'is_sealed'     => null,
                'opens'         => null,
                'unreadable'    => '',
                'meta_strings'  => null,
                'with_strings'  => null,
                'now'           => null,
            );
        }

        public function id()
        {
            return $this->id;
        }

        public function arg( $name )
        {
            return isset( $this->args[ $name ] ) ? $this->args[ $name ] : null;
        }

        public function now()
        {
            return is_callable( $this->args['now'] ) ? (string) call_user_func( $this->args['now'] ) : gmdate( 'Y-m-d H:i:s' );
        }

        public function seal( $value, $conversation, $field )
        {
            if ( ! is_callable( $this->args['seal'] ) ) {
                return (string) $value;
            }

            return (string) call_user_func( $this->args['seal'], (string) $value, $this->context( $conversation, $field ) );
        }

        public function open( $value, $conversation, $field, $fallback = '' )
        {
            if ( ! is_callable( $this->args['open'] ) ) {
                return (string) $value;
            }

            return (string) call_user_func( $this->args['open'], (string) $value, $this->context( $conversation, $field ), (string) $fallback );
        }

        public function wanted()
        {
            return is_callable( $this->args['wanted'] ) ? (bool) call_user_func( $this->args['wanted'] ) : is_callable( $this->args['seal'] );
        }

        public function stuck( $value, $conversation, $field )
        {
            if ( ! is_callable( $this->args['is_sealed'] ) || ! is_callable( $this->args['opens'] ) || ! call_user_func( $this->args['is_sealed'], $value ) ) {
                return false;
            }

            return null === call_user_func( $this->args['opens'], (string) $value, $this->context( $conversation, $field ) );
        }

        public function is_sealed( $value )
        {
            return is_callable( $this->args['is_sealed'] ) && (bool) call_user_func( $this->args['is_sealed'], $value );
        }

        public function unreadable()
        {
            return (string) $this->args['unreadable'];
        }

        public function meta_strings( array $meta )
        {
            return is_callable( $this->args['meta_strings'] ) ? (array) call_user_func( $this->args['meta_strings'], $meta ) : array();
        }

        public function with_strings( array $meta, array $strings )
        {
            return is_callable( $this->args['with_strings'] ) && ! empty( $strings ) ? (array) call_user_func( $this->args['with_strings'], $meta, $strings ) : $meta;
        }

        private function context( $conversation, $field )
        {
            return is_callable( $this->args['context'] )
                ? (string) call_user_func( $this->args['context'], (int) $conversation, (string) $field )
                : $this->id . ':tool:' . (int) $conversation . ':' . $field;
        }

        public function records( WordPlus_SDK_Assistants $part )
        {
            if ( null === $this->records ) {
                $this->records = new WordPlus_SDK_Assistants_Records( $this, $part );
            }

            return $this->records;
        }

        public function usage()
        {
            if ( null === $this->usage ) {
                $this->usage = new WordPlus_SDK_Assistants_Usage( $this );
            }

            return $this->usage;
        }

        public function calls()
        {
            if ( null === $this->calls ) {
                $this->calls = new WordPlus_SDK_Assistants_Calls( $this );
            }

            return $this->calls;
        }
    }
}
