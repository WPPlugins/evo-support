<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Assistants_Citations' ) ) {
    final class WordPlus_SDK_Assistants_Citations
    {
        private $pending = '';

        private $numbers = array();

        public function feed( $piece )
        {
            $this->pending .= (string) $piece;
            $out            = '';

            while ( '' !== $this->pending ) {
                $open = strpos( $this->pending, '[' );

                if ( false === $open ) {
                    if ( preg_match( '/\s+$/', $this->pending, $m ) ) {
                        $out          .= substr( $this->pending, 0, -strlen( $m[0] ) );
                        $this->pending = $m[0];
                    } else {
                        $out          .= $this->pending;
                        $this->pending = '';
                    }
                    break;
                }

                $before = substr( $this->pending, 0, $open );
                $space  = preg_match( '/\s+$/', $before, $m ) ? $m[0] : '';
                $out   .= substr( $before, 0, strlen( $before ) - strlen( $space ) );
                $rest   = (string) substr( $this->pending, $open );

                if ( preg_match( '/^\[(\d{1,3}(?:\s*,\s*\d{1,3})*)\]/', $rest, $m ) ) {
                    foreach ( preg_split( '/\s*,\s*/', $m[1] ) as $number ) {
                        if ( ! in_array( (int) $number, $this->numbers, true ) ) {
                            $this->numbers[] = (int) $number;
                        }
                    }
                    $after         = (string) substr( $rest, strlen( $m[0] ) );
                    $this->pending = '' !== $space && '' !== $after && ! preg_match( '/^[\s.,;:!?)]/', $after ) ? $space . $after : $after;
                    continue;
                }

                if ( strlen( $rest ) < 16 && preg_match( '/^\[(\d{0,3}(\s*,\s*\d{0,3})*)?$/', $rest ) ) {
                    $this->pending = $space . $rest;
                    break;
                }

                $out          .= $space . '[';
                $this->pending = (string) substr( $rest, 1 );
            }

            return $out;
        }

        public function finish()
        {
            $rest          = $this->pending;
            $this->pending = '';

            return rtrim( $rest );
        }

        public function numbers()
        {
            return $this->numbers;
        }
    }
}
