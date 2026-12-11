<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Setup' ) ) {
    final class WordPlus_SDK_Mail_Setup {

        private $account;

        public function __construct( $account ) {
            $this->account = $account;
        }

        private function path( string $name ): string {
            $routes = (array) $this->account->arg( 'routes' );

            return (string) ( $routes[ $name ] ?? '' );
        }

        public function routes(): void {
            $ns = (string) $this->account->arg( 'namespace' );
            if ( '' === $ns ) {
                return;
            }

            $services = $this->path( 'services' );
            if ( '' !== $services ) {
                register_rest_route(
                    $ns,
                    $services,
                    array(
                        array(
                            'methods'             => 'GET',
                            'callback'            => array( $this, 'rest_services' ),
                            'permission_callback' => array( $this->account->rest(), 'can_manage' ),
                        ),
                        array(
                            'methods'             => 'POST',
                            'callback'            => array( $this, 'rest_save' ),
                            'permission_callback' => array( $this->account->rest(), 'can_manage' ),
                        ),
                    )
                );
                register_rest_route(
                    $ns,
                    $services . '/test',
                    array(
                        'methods'             => 'POST',
                        'callback'            => array( $this, 'rest_test' ),
                        'permission_callback' => array( $this->account->rest(), 'can_manage' ),
                    )
                );
                register_rest_route(
                    $ns,
                    $services . '/(?P<id>[a-z0-9_-]+)',
                    array(
                        'methods'             => 'DELETE',
                        'callback'            => array( $this, 'rest_remove' ),
                        'permission_callback' => array( $this->account->rest(), 'can_manage' ),
                    )
                );
                foreach ( array( 'check', 'copy', 'key' ) as $action ) {
                    register_rest_route(
                        $ns,
                        $services . '/(?P<id>[a-z0-9_-]+)/' . $action,
                        array(
                            'methods'             => 'POST',
                            'callback'            => array( $this, 'rest_' . $action ),
                            'permission_callback' => array( $this->account->rest(), 'can_manage' ),
                        )
                    );
                }
            }

            $setup = $this->path( 'setup' );
            if ( '' !== $setup ) {
                register_rest_route(
                    $ns,
                    $setup,
                    array(
                        'methods'             => 'GET',
                        'callback'            => array( $this, 'rest_found' ),
                        'permission_callback' => array( $this->account->rest(), 'can_manage' ),
                    )
                );
                register_rest_route(
                    $ns,
                    $setup . '/status',
                    array(
                        'methods'             => 'GET',
                        'callback'            => array( $this, 'rest_status' ),
                        'permission_callback' => array( $this->account->rest(), 'can_manage' ),
                    )
                );
                register_rest_route(
                    $ns,
                    $setup . '/check',
                    array(
                        'methods'             => 'POST',
                        'callback'            => array( $this, 'rest_check_send' ),
                        'permission_callback' => array( $this->account->rest(), 'can_manage' ),
                    )
                );
                register_rest_route(
                    $ns,
                    $setup . '/try',
                    array(
                        'methods'             => 'POST',
                        'callback'            => array( $this, 'rest_try' ),
                        'permission_callback' => array( $this->account->rest(), 'can_manage' ),
                    )
                );
            }

            $queue = $this->path( 'queue' );
            if ( '' !== $queue ) {
                register_rest_route(
                    $ns,
                    $queue,
                    array(
                        'methods'             => 'GET',
                        'callback'            => array( $this, 'rest_queue' ),
                        'permission_callback' => array( $this->account->rest(), 'can_manage' ),
                    )
                );
                foreach ( array( 'site', 'release' ) as $action ) {
                    register_rest_route(
                        $ns,
                        $queue . '/' . $action,
                        array(
                            'methods'             => 'POST',
                            'callback'            => array( $this, 'rest_queue_' . $action ),
                            'permission_callback' => array( $this->account->rest(), 'can_manage' ),
                        )
                    );
                }
            }

            $log = $this->path( 'log' );
            if ( '' !== $log ) {
                register_rest_route(
                    $ns,
                    $log,
                    array(
                        'methods'             => 'GET',
                        'callback'            => array( $this, 'rest_log' ),
                        'permission_callback' => array( $this->account->rest(), 'can_manage' ),
                    )
                );
            }
        }

        public function rest_services(): WP_REST_Response {
            return WordPlus_SDK_Mail_Rest::response( $this->services_data() );
        }

        public function services_data(): array {
            $services = $this->account->services();

            return array(
                'services' => array_values( array_map( array( $services, 'shown' ), $services->all() ) ),
                'kinds'    => WordPlus_SDK_Mail_Services::KINDS,
                'presets'  => defined( 'WordPlus_SDK_Mail_Servers::SMTP' ) ? WordPlus_SDK_Mail_Servers::SMTP : array(),
                'regions'  => class_exists( 'WordPlus_SDK_Mail_Aws' ) && defined( 'WordPlus_SDK_Mail_Aws::REGIONS' ) ? WordPlus_SDK_Mail_Aws::REGIONS : array(),
            );
        }

        public function rest_save( WP_REST_Request $request ) {
            $given = array();
            foreach ( array( 'id', 'kind', 'name', 'region', 'host', 'port', 'secure', 'user', 'domain', 'stream', 'bucket', 'preset', 'shared', 'owner' ) as $key ) {
                $value = $request->get_param( $key );
                if ( null !== $value && ( is_scalar( $value ) ) ) {
                    $given[ $key ] = 'shared' === $key ? filter_var( $value, FILTER_VALIDATE_BOOLEAN ) : $value;
                }
            }
            $secret  = $request->get_param( 'secret' );
            $inbound = $request->get_param( 'inbound' );

            $record = $this->account->services()->save(
                $given,
                null === $secret ? null : WordPlus_SDK_Mail_Rest::secret( $secret ),
                null === $inbound ? null : WordPlus_SDK_Mail_Rest::secret( $inbound )
            );
            if ( is_wp_error( $record ) ) {
                return $record;
            }

            $checked = null;
            if ( filter_var( $request->get_param( 'check' ), FILTER_VALIDATE_BOOLEAN ) && ! empty( WordPlus_SDK_Mail_Services::KINDS[ $record['kind'] ]['send'] ) ) {
                $checked = $this->check_service( $record['id'], (string) $request->get_param( 'from' ) );
            }

            return WordPlus_SDK_Mail_Rest::response(
                array(
                    'service' => $this->account->services()->shown( (array) $this->account->services()->get( $record['id'] ) ),
                    'check'   => $checked,
                )
            );
        }

        public function rest_test( WP_REST_Request $request ) {
            $given = array();
            foreach ( array( 'kind', 'name', 'region', 'host', 'port', 'secure', 'user', 'domain', 'stream', 'bucket', 'preset' ) as $key ) {
                $value = $request->get_param( $key );
                if ( null !== $value && is_scalar( $value ) ) {
                    $given[ $key ] = $value;
                }
            }
            $services = $this->account->services();
            $id       = sanitize_key( (string) $request->get_param( 'id' ) );
            $was      = '' !== $id ? $services->get( $id ) : null;
            $record   = WordPlus_SDK_Mail_Services::normalize( array_merge( $was ? $was : array(), $given, array( 'id' => $was ? $id : 'test' ) ) );
            if ( ! $record ) {
                return $this->account->error( 'services_kind', __( 'Choose a mail service.', 'wordplus-sdk' ), 400 );
            }

            $given_secret = $request->get_param( 'secret' );
            $secret       = null !== $given_secret && '' !== (string) $given_secret ? WordPlus_SDK_Mail_Rest::secret( $given_secret ) : ( $was ? $services->secret( $id ) : '' );
            $class        = WordPlus_SDK_Mail_Account::SENDERS[ $record['kind'] ] ?? '';

            if ( empty( WordPlus_SDK_Mail_Services::KINDS[ $record['kind'] ]['send'] ) || '' === $class || ! class_exists( $class ) ) {
                $state = WordPlus_SDK_Mail_Sender::result( false, __( 'This way out cannot be checked on this site.', 'wordplus-sdk' ), 'refused' ) + array( 'facts' => array() );
            } elseif ( '' === $secret ) {
                $state = WordPlus_SDK_Mail_Sender::result( false, __( 'Fill in the password or key to test it.', 'wordplus-sdk' ), 'auth' ) + array( 'facts' => array() );
            } else {
                $sender = new $class( $this->account, $record + array( 'from' => sanitize_email( (string) $request->get_param( 'from' ) ) ), $secret );
                $state  = $sender->check();
            }

            return WordPlus_SDK_Mail_Rest::response(
                array(
                    'check' => array(
                        'ok'    => (bool) $state['ok'],
                        'kind'  => (string) ( $state['kind'] ?? '' ),
                        'error' => (string) ( $state['error'] ?? '' ),
                        'facts' => is_array( $state['facts'] ?? null ) ? $state['facts'] : array(),
                    ),
                )
            );
        }

        public function rest_try( WP_REST_Request $request ) {
            $address = sanitize_email( trim( (string) $request->get_param( 'address' ) ) );
            if ( ! is_email( $address ) ) {
                return $this->account->error( 'email', __( 'Check the email address.', 'wordplus-sdk' ), 400 );
            }
            $host     = self::host_given( $request->get_param( 'host' ) );
            $user     = trim( is_scalar( $request->get_param( 'user' ) ) ? (string) $request->get_param( 'user' ) : '' );
            $user     = '' !== $user ? $user : $address;
            $password = WordPlus_SDK_Mail_Rest::secret( $request->get_param( 'password' ) );
            $smtp     = self::host_given( $request->get_param( 'smtpHost' ) );
            $port     = (int) $request->get_param( 'smtpPort' );
            $port     = $port > 0 && $port < 65536 ? $port : 465;

            if ( '' === $password ) {
                $receive = array(
                    'ok'    => false,
                    'kind'  => 'auth',
                    'error' => __( 'Fill in the password or key to test it.', 'wordplus-sdk' ),
                );
            } elseif ( '' === $host ) {
                $receive = array(
                    'ok'    => false,
                    'kind'  => 'connect',
                    'error' => __( 'The mail server is not set.', 'wordplus-sdk' ),
                );
            } else {
                $receive = self::try_imap( $host, $user, $password );
            }

            $send = null;
            if ( '' !== $smtp && '' !== $password ) {
                $sender = new WordPlus_SDK_Mail_Sender_Smtp(
                    $this->account,
                    array(
                        'host'   => $smtp,
                        'port'   => $port,
                        'secure' => 587 === $port ? 'tls' : 'ssl',
                        'user'   => $user,
                        'from'   => $address,
                    ),
                    $password
                );
                $state  = $sender->check();
                $send   = array(
                    'ok'    => (bool) $state['ok'],
                    'kind'  => (string) ( $state['kind'] ?? '' ),
                    'error' => (string) ( $state['error'] ?? '' ),
                    'host'  => $smtp,
                    'port'  => $port,
                );
            }

            return WordPlus_SDK_Mail_Rest::response(
                array(
                    'receive' => $receive + array( 'host' => $host ),
                    'send'    => $send,
                )
            );
        }

        private static function try_imap( string $host, string $user, string $password ): array {
            $client = null;
            try {
                $client = WordPlus_SDK_Mail_Imap::connect( $host, 993 );
                $client->login( $user, $password );
                $client->select( WordPlus_SDK_Mail_Mailbox::FOLDER );
                $client->logout();

                return array(
                    'ok'    => true,
                    'kind'  => '',
                    'error' => '',
                );
            } catch ( WordPlus_SDK_Mail_Imap_Error $error ) {
                if ( $client ) {
                    $client->logout();
                }

                return array(
                    'ok'    => false,
                    'kind'  => $error->kind,
                    'error' => $error->words(),
                );
            }
        }

        private static function host_given( $value ): string {
            $host = strtolower( trim( is_scalar( $value ) ? (string) $value : '' ) );

            return preg_match( '/^[a-z0-9.\-]{1,253}$/', $host ) ? $host : '';
        }

        public function rest_check( WP_REST_Request $request ) {
            $id = sanitize_key( (string) $request['id'] );
            if ( ! $this->account->services()->get( $id ) ) {
                return $this->account->error( 'services_none', __( 'This account is not on this site any more.', 'wordplus-sdk' ), 404 );
            }

            return WordPlus_SDK_Mail_Rest::response(
                array(
                    'check'   => $this->check_service( $id, (string) $request->get_param( 'from' ) ),
                    'service' => $this->account->services()->shown( (array) $this->account->services()->get( $id ) ),
                )
            );
        }

        public function check_service( string $id, string $from = '' ): array {
            $services = $this->account->services();
            $record   = $services->get( $id );
            $class    = $record ? ( WordPlus_SDK_Mail_Account::SENDERS[ $record['kind'] ] ?? '' ) : '';
            $secret   = $record ? $services->secret( $id ) : '';

            if ( ! $record || '' === $class || ! class_exists( $class ) ) {
                $state = WordPlus_SDK_Mail_Sender::result( false, __( 'This way out cannot be checked on this site.', 'wordplus-sdk' ), 'refused' ) + array( 'facts' => array() );
            } elseif ( '' === $secret ) {
                $state = WordPlus_SDK_Mail_Sender::result( false, __( 'The password or key of this account is not set.', 'wordplus-sdk' ), 'auth' ) + array( 'facts' => array() );
            } else {
                $sender = new $class( $this->account, $record + array( 'from' => sanitize_email( $from ) ), $secret );
                $state  = $sender->check();
            }

            $state = array(
                'ok'    => (bool) $state['ok'],
                'kind'  => (string) ( $state['kind'] ?? '' ),
                'error' => (string) ( $state['error'] ?? '' ),
                'facts' => is_array( $state['facts'] ?? null ) ? $state['facts'] : array(),
            );
            $services->set_state( $id, $state );
            if ( $state['ok'] ) {
                $this->account->queue()->release( '', $id );
            }

            return $state;
        }

        public function rest_copy( WP_REST_Request $request ) {
            $copy = $this->account->services()->copy_for( sanitize_key( (string) $request['id'] ), sanitize_key( (string) $request->get_param( 'address' ) ) );

            return is_wp_error( $copy ) ? $copy : WordPlus_SDK_Mail_Rest::response( array( 'service' => $this->account->services()->shown( $copy ) ) );
        }

        public function rest_key( WP_REST_Request $request ) {
            $id     = sanitize_key( (string) $request['id'] );
            $record = $this->account->services()->get( $id );
            if ( ! $record ) {
                return $this->account->error( 'services_none', __( 'This account is not on this site any more.', 'wordplus-sdk' ), 404 );
            }
            $made = $this->account->webhook()->make_service_key( $id );
            if ( is_wp_error( $made ) ) {
                return $made;
            }

            return WordPlus_SDK_Mail_Rest::response(
                array(
                    'made'    => array(
                        'key'    => (string) $made['key'],
                        'url'    => (string) $made['url'],
                        'worker' => (string) ( $made['worker'] ?? '' ),
                    ),
                    'service' => $this->account->services()->shown( $record ),
                )
            );
        }

        public function rest_remove( WP_REST_Request $request ) {
            $done = $this->account->services()->remove( sanitize_key( (string) $request['id'] ) );

            return is_wp_error( $done ) ? $done : WordPlus_SDK_Mail_Rest::response( array( 'removed' => true ) );
        }

        public function rest_found( WP_REST_Request $request ) {
            $address = sanitize_email( trim( (string) $request->get_param( 'address' ) ) );
            if ( ! is_email( $address ) ) {
                return $this->account->error( 'email', __( 'Check the email address.', 'wordplus-sdk' ), 400 );
            }
            $box      = sanitize_key( (string) $request->get_param( 'mailbox' ) );
            $services = $this->account->services();

            return WordPlus_SDK_Mail_Rest::response(
                array(
                    'server'  => WordPlus_SDK_Mail_Servers::find( $address ),
                    'offered' => array(
                        'receive' => array_values( array_map( array( $services, 'shown' ), $services->offered( 'receive', $box ) ) ),
                        'send'    => array_values( array_map( array( $services, 'shown' ), $services->offered( 'send', $box ) ) ),
                    ),
                    'site'    => $this->site_mail(),
                )
            );
        }

        public function site_mail(): string {
            if ( ! class_exists( 'WordPlus_SDK_Mail_Sender_Site' ) ) {
                return '';
            }
            $check = ( new WordPlus_SDK_Mail_Sender_Site( $this->account ) )->check();

            return (string) ( $check['facts']['plugin'] ?? '' );
        }

        public function rest_status( WP_REST_Request $request ): WP_REST_Response {
            return WordPlus_SDK_Mail_Rest::response( array( 'status' => $this->status( $this->account->rest()->box( $request ) ) ) );
        }

        public function status( string $id ): array {
            $entry    = (array) $this->account->entry( $id );
            $services = $this->account->services();
            $read     = 'forward' === ( $entry['via'] ?? '' ) && '' !== ( $entry['into'] ?? '' ) ? (string) $entry['into'] : $id;
            $mailbox  = in_array( $entry['via'] ?? '', array( 'mailbox', 'forward' ), true ) ? $this->account->mailbox( $read )->status() : null;
            $recv     = (string) ( $entry['receive']['service'] ?? '' );
            $recv_rec = '' !== $recv ? $services->get( $recv ) : null;
            $send     = (array) ( $entry['send'] ?? array() );
            $send_rec = in_array( $send['via'] ?? '', array( 'smtp', 'service' ), true ) ? $services->get( (string) $send['service'] ) : null;
            $queue    = $this->account->queue()->summary();
            $waiting  = $queue[ $id ] ?? null;
            $sending  = $this->account->log()->sending( $id );
            $checked  = $this->send_state( $id );
            $test     = $this->account->test( $id )->status();

            if ( null !== $mailbox ) {
                $in = 'ok' === ( $mailbox['status'] ?? '' ) ? 'ok' : ( in_array( $mailbox['status'] ?? '', array( 'error', 'failed' ), true ) ? 'attention' : 'none' );
            } elseif ( 'provider' === ( $entry['via'] ?? '' ) ) {
                $in = $recv_rec || '' !== $this->account->secret( 'inbound' ) ? 'ok' : 'none';
            } else {
                $in = 'none';
            }

            $via = (string) ( $send['via'] ?? 'site' );
            if ( $waiting && $waiting['held'] > 0 ) {
                $out = 'attention';
            } elseif ( $send_rec && false === $send_rec['state']['ok'] ) {
                $out = 'attention';
            } elseif ( 'mailbox' === $via && false === $checked['ok'] ) {
                $out = 'attention';
            } elseif ( is_array( $test['verdicts'] ) && $test['current'] && in_array( 'fail', array( $test['verdicts']['spf'], $test['verdicts']['dkim'], $test['verdicts']['dmarc'] ), true ) ) {
                $out = 'warn';
            } else {
                $out = 'ok';
            }

            return array(
                'id'      => $id,
                'address' => (string) ( $entry['address'] ?? '' ),
                'receive' => array(
                    'via'     => (string) ( $entry['via'] ?? '' ),
                    'into'    => (string) ( $entry['into'] ?? '' ),
                    'mailbox' => $mailbox,
                    'service' => $recv_rec ? $services->shown( $recv_rec ) : null,
                    'provider' => 'provider' === ( $entry['via'] ?? '' ) && ! $recv_rec ? (string) $this->account->settings()['provider'] : '',
                    'state'   => $in,
                ),
                'send'    => array(
                    'via'     => $via,
                    'host'    => (string) ( $send['host'] ?? '' ),
                    'service' => $send_rec ? $services->shown( $send_rec ) : null,
                    'checked' => $checked,
                    'sending' => array(
                        'last'    => $sending['last'] * 1000,
                        'today'   => $sending['today'],
                        'bounced' => $sending['bounced'],
                    ),
                    'waiting' => $waiting,
                    'state'   => $out,
                ),
                'test'    => $test,
            );
        }

        public function send_state( string $id ): array {
            $saved = get_option( $this->account->option_of( 'mailbox', $id ) . '_send', array() );
            $saved = is_array( $saved ) ? $saved : array();

            return array(
                'ok'    => isset( $saved['ok'] ) ? (bool) $saved['ok'] : null,
                'kind'  => (string) ( $saved['kind'] ?? '' ),
                'error' => (string) ( $saved['error'] ?? '' ),
                'at'    => (int) ( $saved['at'] ?? 0 ) * 1000,
                'facts' => is_array( $saved['facts'] ?? null ) ? $saved['facts'] : array(),
            );
        }

        public function rest_check_send( WP_REST_Request $request ): WP_REST_Response {
            $id = $this->account->rest()->box( $request );

            return WordPlus_SDK_Mail_Rest::response(
                array(
                    'check'  => $this->check_send( $id ),
                    'status' => $this->status( $id ),
                )
            );
        }

        public function check_send( string $id ): array {
            $entry = $this->account->entry( $id );
            $send  = (array) ( $entry['send'] ?? array() );
            if ( in_array( $send['via'] ?? '', array( 'smtp', 'service' ), true ) && '' !== (string) $send['service'] ) {
                $state = $this->check_service( (string) $send['service'], (string) ( $entry['address'] ?? '' ) );
            } else {
                $way   = $this->account->sender_for( $entry );
                $state = null === $way['sender']
                    ? WordPlus_SDK_Mail_Sender::result( false, __( 'The password or the server of this way out is not set.', 'wordplus-sdk' ), 'auth' ) + array( 'facts' => array() )
                    : $way['sender']->check();
                if ( $state['ok'] ) {
                    $this->account->queue()->release( $id );
                }
            }

            update_option(
                $this->account->option_of( 'mailbox', $id ) . '_send',
                array(
                    'ok'    => (bool) $state['ok'],
                    'kind'  => (string) ( $state['kind'] ?? '' ),
                    'error' => (string) ( $state['error'] ?? '' ),
                    'at'    => time(),
                    'facts' => is_array( $state['facts'] ?? null ) ? $state['facts'] : array(),
                ),
                false
            );

            return $state;
        }

        public function rest_queue(): WP_REST_Response {
            return WordPlus_SDK_Mail_Rest::response( array( 'queue' => $this->account->queue()->summary() ) );
        }

        public function rest_queue_site( WP_REST_Request $request ): WP_REST_Response {
            $ids = array_values( array_filter( array_map( 'intval', (array) $request->get_param( 'log' ) ) ) );
            $box = empty( $ids ) ? $this->account->rest()->box( $request ) : '';
            $did = $this->account->queue()->site( $box, $ids, 'log' );

            return WordPlus_SDK_Mail_Rest::response( $did + array( 'queue' => $this->account->queue()->summary() ) );
        }

        public function rest_queue_release( WP_REST_Request $request ): WP_REST_Response {
            $did = $this->account->queue()->release( $this->account->rest()->box( $request ) );

            return WordPlus_SDK_Mail_Rest::response( $did + array( 'queue' => $this->account->queue()->summary() ) );
        }

        public function rest_log( WP_REST_Request $request ): WP_REST_Response {
            $box  = sanitize_key( (string) $request->get_param( 'mailbox' ) );
            $page = $this->account->log()->sent(
                array(
                    'mailbox'  => '' !== $box && null !== $this->account->entry( $box ) ? $box : '',
                    'status'   => sanitize_key( (string) $request->get_param( 'status' ) ),
                    'page'     => (int) $request->get_param( 'page' ),
                    'per_page' => (int) ( $request->get_param( 'per_page' ) ?? 25 ),
                    'kinds'    => array_filter( array_map( 'sanitize_key', explode( ',', (string) $request->get_param( 'kinds' ) ) ) ),
                )
            );

            return WordPlus_SDK_Mail_Rest::response(
                array(
                    'items' => array_map( array( $this, 'shown_row' ), $page['items'] ),
                    'total' => $page['total'],
                )
            );
        }

        public function shown_row( array $row ): array {
            $ms = static function ( $value ) {
                return empty( $value ) ? 0 : (int) strtotime( (string) $value . ' UTC' ) * 1000;
            };

            return array(
                'id'           => (int) $row['id'],
                'kind'         => (string) $row['kind'],
                'conversation' => (int) $row['conversation'],
                'message'      => (int) $row['message'],
                'to'           => (string) ( $row['address'] ?? '' ),
                'mailbox'      => (string) ( $row['mailbox'] ?? '' ),
                'via'          => (string) ( $row['via'] ?? '' ),
                'service'      => (string) ( $row['service'] ?? '' ),
                'status'       => (string) ( $row['status'] ?? '' ),
                'statusAt'     => $ms( $row['status_at'] ?? null ),
                'openedAt'     => $ms( $row['opened_at'] ?? null ),
                'opens'        => (int) ( $row['opens'] ?? 0 ),
                'error'        => (string) ( $row['error'] ?? '' ),
                'at'           => $ms( $row['created_at'] ?? null ),
                'waiting'      => 'waiting' === ( $row['status'] ?? '' ) ? $this->account->queue()->of_log( (int) $row['id'] ) : null,
            );
        }
    }
}
