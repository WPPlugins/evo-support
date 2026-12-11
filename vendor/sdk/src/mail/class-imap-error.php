<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Imap_Error' ) ) {
    final class WordPlus_SDK_Mail_Imap_Error extends Exception {

        public $kind;

        public function __construct( string $kind, string $message ) {
            parent::__construct( $message );
            $this->kind = $kind;
        }

        public function words(): string {
            return wp_specialchars_decode( $this->getMessage(), ENT_QUOTES );
        }
    }
}
