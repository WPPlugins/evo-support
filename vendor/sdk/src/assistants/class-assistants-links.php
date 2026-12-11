<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Assistants_Links' ) ) {
    final class WordPlus_SDK_Assistants_Links
    {
        private $hosts = array();

        public function __construct( array $hosts )
        {
            $this->allow( $hosts );
        }

        public function allow( array $hosts )
        {
            foreach ( $hosts as $host ) {
                $host = strtolower( trim( (string) $host ) );
                if ( '' !== $host && ! in_array( $host, $this->hosts, true ) ) {
                    $this->hosts[] = $host;
                }
            }

            return $this;
        }

        public function hosts()
        {
            return $this->hosts;
        }

        public function rule()
        {
            return array( $this, 'apply' );
        }

        public function apply( $text )
        {
            $hosts = $this->hosts;
            $text  = (string) $text;

            do {
                $before = $text;
                $text   = (string) preg_replace_callback(
                    '~https?://[^\s<]+~iu',
                    static function ( $found ) use ( $hosts ) {
                        return in_array( WordPlus_SDK_Assistants_Links::host( $found[0] ), $hosts, true ) ? $found[0] : (string) preg_replace( '~https?://~i', '', $found[0] );
                    },
                    $text
                );
            } while ( $text !== $before );

            return $text;
        }

        public static function host( $link )
        {
            $parts     = preg_split( '~[/\\\\?#]~', (string) preg_replace( '~^https?://~i', '', (string) $link ), 2 );
            $authority = (string) $parts[0];
            $at        = strrpos( $authority, '@' );
            $host      = false === $at ? $authority : substr( $authority, $at + 1 );

            return strtolower( (string) preg_replace( '~:\d*$~', '', $host ) );
        }
    }
}
