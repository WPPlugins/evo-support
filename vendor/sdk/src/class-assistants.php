<?php
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/assistants/class-assistants-owner.php';
require_once __DIR__ . '/assistants/class-assistants-runner.php';
require_once __DIR__ . '/assistants/class-assistants-citations.php';
require_once __DIR__ . '/assistants/class-assistants-links.php';
require_once __DIR__ . '/assistants/class-assistants-writer.php';
require_once __DIR__ . '/assistants/class-assistants-records.php';
require_once __DIR__ . '/assistants/class-assistants-usage.php';
require_once __DIR__ . '/assistants/class-assistants-calls.php';
require_once __DIR__ . '/assistants/class-assistants-knowledge.php';

if ( ! class_exists( 'WordPlus_SDK_Assistants' ) ) {
    final class WordPlus_SDK_Assistants
    {
        const INIT = 'wordplus_assistants_init';

        private $sdk;

        private $owners = array();

        private $asked = false;

        private $knowledge = null;

        public function __construct( WordPlus_SDK $sdk )
        {
            $this->sdk = $sdk;
        }

        public function sdk()
        {
            return $this->sdk;
        }

        public function ai()
        {
            return $this->sdk->ai();
        }

        public function register( $id, array $args = array() )
        {
            $id = sanitize_key( (string) $id );
            $this->owners[ $id ] = new WordPlus_SDK_Assistants_Owner( $id, $args );

            return $this->owners[ $id ];
        }

        public function owner( $id )
        {
            $id = sanitize_key( (string) $id );

            if ( ! isset( $this->owners[ $id ] ) && ! $this->asked ) {
                $this->asked = true;
                do_action( self::INIT, $this );
            }

            return isset( $this->owners[ $id ] ) ? $this->owners[ $id ] : null;
        }

        public function owners()
        {
            if ( ! $this->asked ) {
                $this->asked = true;
                do_action( self::INIT, $this );
            }

            return $this->owners;
        }

        public function records( $owner )
        {
            $found = $this->owner( $owner );

            return $found ? $found->records( $this ) : null;
        }

        public function usage( $owner )
        {
            $found = $this->owner( $owner );

            return $found ? $found->usage() : null;
        }

        public function calls( $owner )
        {
            $found = $this->owner( $owner );

            return $found ? $found->calls() : null;
        }

        public function run( array $request, $on_text, $call_tool = null )
        {
            $runner = new WordPlus_SDK_Assistants_Runner( $this->ai() );

            return $runner->run( $request, $on_text, $call_tool );
        }

        public function writer( WordPlus_SDK_Assistants_Sink $sink )
        {
            return new WordPlus_SDK_Assistants_Writer( $sink );
        }

        public function citations()
        {
            return new WordPlus_SDK_Assistants_Citations();
        }

        public function links( array $hosts )
        {
            return new WordPlus_SDK_Assistants_Links( $hosts );
        }

        public function knowledge()
        {
            if ( null === $this->knowledge ) {
                $this->knowledge = new WordPlus_SDK_Assistants_Knowledge();
            }

            return $this->knowledge;
        }
    }
}
