<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Sender' ) ) {
    abstract class WordPlus_SDK_Mail_Sender {

        const KINDS = array( 'auth', 'domain', 'quota', 'connect', 'refused' );

        const TIMEOUT = 12;

        protected $account;

        protected $service;

        protected $secret;

        public function __construct( $account, array $service = array(), string $secret = '' ) {
            $this->account = $account;
            $this->service = $service;
            $this->secret  = $secret;
        }

        abstract public function via(): string;

        abstract public function send( array $message ): array;

        abstract public function check(): array;

        public static function result( bool $ok, string $error = '', string $kind = '', string $remote_id = '' ): array {
            return array(
                'ok'        => $ok,
                'remote_id' => $remote_id,
                'error'     => $ok ? '' : ( '' !== $error ? $error : __( 'The email could not be sent.', 'wordplus-sdk' ) ),
                'kind'      => $ok ? '' : ( in_array( $kind, self::KINDS, true ) ? $kind : 'refused' ),
            );
        }
    }
}
