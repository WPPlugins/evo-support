<?php
defined( 'ABSPATH' ) || exit;

if ( ! interface_exists( 'WordPlus_SDK_Assistants_Sink' ) ) {
    interface WordPlus_SDK_Assistants_Sink
    {
        public function create( $text, array $meta );

        public function update( array $message, $text, array $meta, $tell );

        public function send( array $message, $text );

        public function live();

        public function clean( $text );

        public function flush();
    }
}

if ( ! class_exists( 'WordPlus_SDK_Assistants_Writer' ) ) {
    final class WordPlus_SDK_Assistants_Writer
    {
        const WORDS = 7;

        const SAVE_EVERY = 0.9;

        private $sink;

        private $gap = 0.06;

        private $rule = null;

        private $meta = array();

        private $message = null;

        private $text = '';

        private $saved_words = 0;

        private $saved_at = 0.0;

        private $sent = '';

        private $sent_at = 0.0;

        private $live;

        public function __construct( WordPlus_SDK_Assistants_Sink $sink )
        {
            $this->sink = $sink;
            $this->live = (bool) $sink->live();
        }

        public function start_with( array $meta )
        {
            $this->meta = $meta;

            return $this;
        }

        public function gap( $seconds )
        {
            $this->gap = max( 0.0, (float) $seconds );

            return $this;
        }

        public function shown( $rule )
        {
            $this->rule = $rule;

            return $this;
        }

        public function as_shown( $text )
        {
            $clean = (string) $this->sink->clean( (string) $text );

            return null === $this->rule ? $clean : (string) call_user_func( $this->rule, $clean );
        }

        public function message()
        {
            return $this->message;
        }

        public function text()
        {
            return $this->text;
        }

        public function write( $piece )
        {
            $piece = (string) $piece;
            if ( '' === $piece ) {
                return;
            }

            $this->text .= $piece;

            if ( null === $this->message ) {
                if ( '' === trim( $this->text ) ) {
                    return;
                }

                $saved = $this->sink->create( $this->as_shown( $this->text ), array_merge( $this->meta, array( 'streaming' => true ) ) );

                if ( is_array( $saved ) ) {
                    $this->message     = $saved;
                    $this->saved_words = self::words( $this->text );
                    $this->saved_at    = microtime( true );
                    $this->sent        = $this->text;
                    $this->sent_at     = $this->saved_at;
                    $this->sink->flush();
                }

                return;
            }

            $now = microtime( true );

            if ( $this->live && $now - $this->sent_at >= $this->gap ) {
                $words = preg_match( '/^(.*\S)\s/su', $this->text, $m ) ? $m[1] : '';
                if ( strlen( $words ) > strlen( $this->sent ) ) {
                    $this->sent    = $words;
                    $this->sent_at = $now;
                    $this->sink->send( $this->message, $this->as_shown( $words ) );
                }
            }

            $count = self::words( $this->text );
            if ( $count > $this->saved_words && ( $count - $this->saved_words >= self::WORDS || $now - $this->saved_at >= self::SAVE_EVERY ) ) {
                $this->saved_words = $count;
                $this->saved_at    = $now;
                $this->save( $this->text, array_merge( (array) $this->message['meta'], array( 'streaming' => true ) ), ! $this->live );
            }
        }

        public function finish( $text, array $meta )
        {
            $text = (string) $text;

            if ( null === $this->message ) {
                if ( '' === trim( $text ) ) {
                    return null;
                }
                $this->write( $text );
                if ( null === $this->message ) {
                    return null;
                }
            }

            $this->text = $text;
            $this->save( $text, array_merge( (array) $this->message['meta'], $meta, array( 'streaming' => false ) ), true );
            $this->sink->flush();

            return $this->message;
        }

        private function save( $text, array $meta, $tell )
        {
            $shown = $this->as_shown( $text );
            if ( '' === $shown ) {
                return;
            }

            $this->message = (array) $this->sink->update( $this->message, $shown, $meta, (bool) $tell );
        }

        private static function words( $text )
        {
            return (int) preg_match_all( '/\S+/u', (string) $text );
        }
    }
}
