<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Rest' ) ) {
    final class WordPlus_SDK_Mail_Rest {

        const MAX_SECRET = 1024;

        private $account;

        public function __construct( $account ) {
            $this->account = $account;
        }

        public function routes(): void {
            $ns     = (string) $this->account->arg( 'namespace' );
            $routes = (array) $this->account->arg( 'routes' );
            if ( '' === $ns ) {
                return;
            }

            if ( ! empty( $routes['check'] ) ) {
                register_rest_route(
                    $ns,
                    (string) $routes['check'],
                    array(
                        'methods'             => 'POST',
                        'callback'            => array( $this, 'check' ),
                        'permission_callback' => array( $this, 'can_manage' ),
                    )
                );
            }
            if ( ! empty( $routes['password'] ) ) {
                register_rest_route(
                    $ns,
                    (string) $routes['password'],
                    array(
                        'methods'             => 'POST',
                        'callback'            => array( $this, 'password' ),
                        'permission_callback' => array( $this, 'can_manage' ),
                        'args'                => array(
                            'password' => array(
                                'type'     => 'string',
                                'required' => true,
                            ),
                        ),
                    )
                );
            }
            if ( ! empty( $routes['key'] ) ) {
                register_rest_route(
                    $ns,
                    (string) $routes['key'],
                    array(
                        'methods'             => 'POST',
                        'callback'            => array( $this, 'key' ),
                        'permission_callback' => array( $this, 'can_manage' ),
                        'args'                => array(
                            'key'      => array(
                                'type' => 'string',
                            ),
                            'make'     => array(
                                'type' => 'boolean',
                            ),
                            'provider' => array(
                                'type' => 'string',
                                'enum' => array( 'postmark', 'sendgrid' ),
                            ),
                        ),
                    )
                );
            }
            if ( ! empty( $routes['server'] ) ) {
                register_rest_route(
                    $ns,
                    (string) $routes['server'],
                    array(
                        'methods'             => 'GET',
                        'callback'            => array( $this, 'server' ),
                        'permission_callback' => array( $this, 'can_manage' ),
                        'args'                => array(
                            'address' => array(
                                'type'     => 'string',
                                'required' => true,
                            ),
                        ),
                    )
                );
            }
            if ( ! empty( $routes['test'] ) ) {
                register_rest_route(
                    $ns,
                    (string) $routes['test'],
                    array(
                        array(
                            'methods'             => 'POST',
                            'callback'            => array( $this, 'send_test' ),
                            'permission_callback' => array( $this, 'can_manage' ),
                        ),
                        array(
                            'methods'             => 'GET',
                            'callback'            => array( $this, 'test_status' ),
                            'permission_callback' => array( $this, 'can_manage' ),
                        ),
                    )
                );
            }
        }

        public function can_manage(): bool {
            return (bool) $this->account->call( 'can_manage', array(), current_user_can( 'manage_options' ) );
        }

        public function check( $request = null ): WP_REST_Response {
            return self::response( array( 'mailbox' => $this->account->mailbox( $this->box( $request ) )->check() ) );
        }

        public function box( $request ): string {
            $id = $request instanceof WP_REST_Request && is_scalar( $request->get_param( 'mailbox' ) ) ? sanitize_key( (string) $request->get_param( 'mailbox' ) ) : '';

            return '' !== $id && null !== $this->account->entry( $id ) ? $id : WordPlus_SDK_Mail_Account::MAIN;
        }

        public function password( WP_REST_Request $request ): WP_REST_Response {
            $id      = $this->box( $request );
            $mailbox = $this->account->mailbox( $id );

            $this->account->save_secret( WordPlus_SDK_Mail_Account::secret_name( $id ), self::secret( $request->get_param( 'password' ) ) );
            $mailbox->reset();
            $given = null;
            if ( null !== $request->get_param( 'host' ) || null !== $request->get_param( 'address' ) ) {
                $given = array(
                    'host'    => is_scalar( $request->get_param( 'host' ) ) ? (string) $request->get_param( 'host' ) : '',
                    'port'    => (int) ( $request->get_param( 'port' ) ?? 993 ),
                    'address' => is_scalar( $request->get_param( 'address' ) ) ? (string) $request->get_param( 'address' ) : '',
                );
            }
            $mailbox->pin( $given );
            $mailbox->schedule();
            $this->account->call( 'password_saved', array( $id ) );

            return self::response( array( 'mailbox' => $mailbox->check() ) );
        }

        public function key( WP_REST_Request $request ) {
            if ( filter_var( $request->get_param( 'make' ), FILTER_VALIDATE_BOOLEAN ) ) {
                $provider = (string) $request->get_param( 'provider' );
                $provider = in_array( $provider, array( 'postmark', 'sendgrid' ), true ) ? $provider : $this->account->settings()['provider'];
                if ( ! in_array( $provider, array( 'postmark', 'sendgrid' ), true ) ) {
                    return $this->account->error( 'key_make', __( 'Only the key of Postmark or SendGrid is made here. Give the signing key of your provider.', 'wordplus-sdk' ), 400 );
                }

                $made = wp_generate_password( 40, false );
                $this->account->save_secret( 'inbound', $made );
                $this->changed( $made );

                return self::response(
                    array(
                        'signingKey' => '' !== $this->account->secret( 'inbound' ),
                        'keyChanged' => $this->key_changed(),
                        'made'       => array(
                            'key' => $made,
                            'url' => $this->account->webhook()->address_with( $provider, $made ),
                        ),
                    )
                );
            }

            $key = trim( self::secret( $request->get_param( 'key' ) ) );

            if ( '' !== $key && strlen( $key ) < WordPlus_SDK_Mail_Webhook::MIN_KEY && in_array( $this->account->settings()['provider'], array( 'postmark', 'sendgrid' ), true ) ) {
                /* translators: %d: the least number of characters */
                return $this->account->error( 'key_short', sprintf( __( 'Make the key at least %d characters long.', 'wordplus-sdk' ), WordPlus_SDK_Mail_Webhook::MIN_KEY ), 400 );
            }

            $this->account->save_secret( 'inbound', $key );
            $this->changed( $key );

            return self::response(
                array(
                    'signingKey' => '' !== $this->account->secret( 'inbound' ),
                    'keyChanged' => $this->key_changed(),
                )
            );
        }

        public function key_changed(): int {
            return '' === $this->account->secret( 'inbound' ) ? 0 : 1000 * (int) get_option( $this->changed_option(), 0 );
        }

        private function changed( string $key ): void {
            if ( '' === $key ) {
                delete_option( $this->changed_option() );
                return;
            }

            update_option( $this->changed_option(), time(), false );
        }

        private function changed_option(): string {
            return $this->account->option( 'mailbox' ) . '_key';
        }

        public function server( WP_REST_Request $request ) {
            $address = sanitize_email( trim( (string) $request->get_param( 'address' ) ) );
            if ( ! is_email( $address ) ) {
                return $this->account->error( 'email', __( 'Check the email address.', 'wordplus-sdk' ), 400 );
            }

            return self::response( array( 'server' => WordPlus_SDK_Mail_Servers::find( $address ) ) );
        }

        public function send_test( $request = null ) {
            $test = $this->account->test( $this->box( $request ) )->send();

            return is_wp_error( $test ) ? $test : self::response( array( 'test' => $test ) );
        }

        public function test_status( $request = null ): WP_REST_Response {
            return self::response( array( 'test' => $this->account->test( $this->box( $request ) )->refresh() ) );
        }

        public static function secret( $value ): string {
            return substr( str_replace( array( "\r", "\n", "\0" ), '', is_scalar( $value ) ? (string) $value : '' ), 0, self::MAX_SECRET );
        }

        public function data( string $id = WordPlus_SDK_Mail_Account::MAIN ): array {
            $id    = null !== $this->account->entry( $id ) ? $id : WordPlus_SDK_Mail_Account::MAIN;
            $entry = (array) $this->account->entry( $id );
            $read  = 'forward' === ( $entry['via'] ?? '' ) && '' !== ( $entry['into'] ?? '' ) ? (string) $entry['into'] : $id;
            $webhook = $this->account->webhook();
            $hints   = array();
            foreach ( WordPlus_SDK_Mail_Webhook::PROVIDERS as $provider ) {
                $hints[ $provider ] = $webhook->hint( $provider );
            }

            return array(
                'mailbox'    => $this->account->mailbox( $read )->status(),
                'inbound'    => $webhook->url(),
                'signingKey' => '' !== $this->account->secret( 'inbound' ),
                'keyChanged' => $this->key_changed(),
                'hints'      => $hints,
                'test'       => $this->account->test( $id )->status(),
            );
        }

        public static function response( array $data ): WP_REST_Response {
            $response = new WP_REST_Response( $data );
            $response->header( 'Cache-Control', 'no-store, private' );

            return $response;
        }
    }
}
