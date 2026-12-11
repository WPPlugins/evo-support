<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Account' ) ) {
    final class WordPlus_SDK_Mail_Account {

        private $plugin;

        private $args;

        private $parts = array();

        public function __construct( string $plugin, array $args ) {
            $this->plugin = $plugin;
            $this->args   = $args;
        }

        public function plugin(): string {
            return $this->plugin;
        }

        public function arg( string $key ) {
            return $this->args[ $key ] ?? null;
        }

        public function word( string $key, string $none ): string {
            $words = (array) $this->arg( 'words' );

            return isset( $words[ $key ] ) && is_string( $words[ $key ] ) && '' !== $words[ $key ] ? $words[ $key ] : $none;
        }

        public function option( string $name ): string {
            $options = (array) $this->arg( 'options' );

            return (string) ( $options[ $name ] ?? '' );
        }

        public function call( string $name, array $args = array(), $none = null ) {
            $callback = $this->arg( $name );

            return is_callable( $callback ) ? call_user_func_array( $callback, $args ) : $none;
        }

        public function settings(): array {
            $given = (array) $this->call( 'settings', array(), array() );

            return array(
                'address'  => strtolower( trim( (string) ( $given['address'] ?? '' ) ) ),
                'via'      => (string) ( $given['via'] ?? '' ),
                'host'     => trim( (string) ( $given['host'] ?? '' ) ),
                'port'     => (int) ( $given['port'] ?? 993 ),
                'provider' => in_array( $given['provider'] ?? '', WordPlus_SDK_Mail_Webhook::PROVIDERS, true ) ? (string) $given['provider'] : 'mailgun',
                'folder'   => (string) ( $given['folder'] ?? '' ),
            ) + self::halves( $given );
        }

        public static function halves( array $given ): array {
            $send = is_array( $given['send'] ?? null ) ? $given['send'] : array();
            $recv = is_array( $given['receive'] ?? null ) ? $given['receive'] : array();
            $via  = (string) ( $send['via'] ?? 'site' );
            $via  = in_array( $via, array( 'site', 'mailbox', 'smtp', 'service' ), true ) ? $via : 'site';

            return array(
                'user'    => trim( (string) ( $given['user'] ?? '' ) ),
                'receive' => array(
                    'service' => sanitize_key( (string) ( $recv['service'] ?? '' ) ),
                ),
                'send'    => array(
                    'via'     => $via,
                    'service' => in_array( $via, array( 'smtp', 'service' ), true ) ? sanitize_key( (string) ( $send['service'] ?? '' ) ) : '',
                    'host'    => 'mailbox' === $via ? strtolower( trim( (string) ( $send['host'] ?? '' ) ) ) : '',
                    'port'    => 'mailbox' === $via ? (int) ( $send['port'] ?? 0 ) : 0,
                ),
            );
        }

        const MAIN = 'main';

        public function several(): bool {
            return is_callable( $this->arg( 'mailboxes' ) );
        }

        public function mailboxes(): array {
            $main = array( self::MAIN => array( 'id' => self::MAIN ) + $this->settings() );
            $list = $main;

            foreach ( $this->several() ? (array) $this->call( 'mailboxes', array(), array() ) : array() as $given ) {
                $id = is_array( $given ) ? sanitize_key( (string) ( $given['id'] ?? '' ) ) : '';
                if ( '' === $id || self::MAIN === $id || isset( $list[ $id ] ) ) {
                    continue;
                }
                $via         = (string) ( $given['via'] ?? '' );
                $list[ $id ] = array(
                    'id'       => $id,
                    'address'  => strtolower( trim( (string) ( $given['address'] ?? '' ) ) ),
                    'via'      => in_array( $via, array( 'mailbox', 'provider', 'forward' ), true ) ? $via : '',
                    'host'     => trim( (string) ( $given['host'] ?? '' ) ),
                    'port'     => (int) ( $given['port'] ?? 993 ),
                    'provider' => $main[ self::MAIN ]['provider'],
                    'folder'   => (string) ( $given['folder'] ?? '' ),
                    'into'     => sanitize_key( (string) ( $given['into'] ?? '' ) ),
                ) + self::halves( $given );
            }

            foreach ( $list as $id => $entry ) {
                $into                   = (string) ( $entry['into'] ?? '' );
                $list[ $id ]['into']    = 'forward' === $entry['via'] && '' !== $into && isset( $list[ $into ] ) && 'mailbox' === $list[ $into ]['via'] ? $into : '';
                $list[ $id ]['aliases'] = array();
            }
            foreach ( $list as $id => $entry ) {
                if ( '' !== $entry['into'] && '' !== $entry['address'] ) {
                    $list[ $entry['into'] ]['aliases'][] = $entry['address'];
                }
            }

            return $list;
        }

        public function entry( string $id ): ?array {
            if ( self::MAIN === $id || '' === $id ) {
                return array( 'id' => self::MAIN ) + $this->settings() + array(
                    'into'    => '',
                    'aliases' => array(),
                );
            }

            $list = $this->mailboxes();

            return $list[ $id ] ?? null;
        }

        public static function secret_name( string $id ): string {
            return self::MAIN === $id || '' === $id ? 'mailbox' : 'mailbox.' . $id;
        }

        public function option_of( string $name, string $id ): string {
            return self::MAIN === $id || '' === $id ? $this->option( $name ) : $this->option( $name ) . '_' . $id;
        }

        public function id_of( string $address ): string {
            $address = strtolower( trim( $address ) );
            if ( '' === $address ) {
                return '';
            }

            foreach ( $this->mailboxes() as $id => $entry ) {
                if ( '' !== $entry['address'] && self::same_address( $entry['address'], $address ) ) {
                    return (string) $id;
                }
            }

            return '';
        }

        public static function same_address( string $address, string $other ): bool {
            $address = strtolower( trim( $address ) );
            $other   = strtolower( trim( $other ) );
            $at      = strrpos( $address, '@' );

            if ( '' === $address || false === $at ) {
                return false;
            }
            if ( $address === $other ) {
                return true;
            }

            return 1 === preg_match( '/^' . preg_quote( substr( $address, 0, $at ), '/' ) . '\+[^@]*' . preg_quote( substr( $address, $at ), '/' ) . '$/', $other );
        }

        public function secret( string $name ): string {
            return (string) $this->call( 'secret', array( $name ), '' );
        }

        public function save_secret( string $name, string $value ): void {
            $this->call( 'save_secret', array( $name, $value ) );
        }

        public function error( string $code, string $message, int $status ): WP_Error {
            return new WP_Error( $this->arg( 'errors' ) . '_' . $code, $message, array( 'status' => $status ) );
        }

        public function log(): WordPlus_SDK_Mail_Log {
            return $this->part( 'log', 'WordPlus_SDK_Mail_Log' );
        }

        public function mailbox( string $id = self::MAIN ): WordPlus_SDK_Mail_Mailbox {
            $id = '' === $id ? self::MAIN : $id;
            if ( self::MAIN === $id ) {
                return $this->part( 'mailbox', 'WordPlus_SDK_Mail_Mailbox' );
            }
            if ( ! isset( $this->parts[ 'mailbox:' . $id ] ) ) {
                $this->parts[ 'mailbox:' . $id ] = new WordPlus_SDK_Mail_Mailbox( $this, $id );
            }

            return $this->parts[ 'mailbox:' . $id ];
        }

        public function own_mailboxes(): array {
            $out = array();
            foreach ( $this->mailboxes() as $id => $entry ) {
                if ( self::MAIN === $id || 'mailbox' === $entry['via'] ) {
                    $out[ (string) $id ] = $this->mailbox( (string) $id );
                }
            }

            return $out;
        }

        public function webhook(): WordPlus_SDK_Mail_Webhook {
            return $this->part( 'webhook', 'WordPlus_SDK_Mail_Webhook' );
        }

        public function bounces(): WordPlus_SDK_Mail_Bounces {
            return $this->part( 'bounces', 'WordPlus_SDK_Mail_Bounces' );
        }

        public function test( string $id = self::MAIN ): WordPlus_SDK_Mail_Test {
            $id = '' === $id ? self::MAIN : $id;
            if ( self::MAIN === $id ) {
                return $this->part( 'test', 'WordPlus_SDK_Mail_Test' );
            }
            if ( ! isset( $this->parts[ 'test:' . $id ] ) ) {
                $this->parts[ 'test:' . $id ] = new WordPlus_SDK_Mail_Test( $this, $id );
            }

            return $this->parts[ 'test:' . $id ];
        }

        public function rest(): WordPlus_SDK_Mail_Rest {
            return $this->part( 'rest', 'WordPlus_SDK_Mail_Rest' );
        }

        public function services(): WordPlus_SDK_Mail_Services {
            return $this->part( 'services', 'WordPlus_SDK_Mail_Services' );
        }

        public function queue(): WordPlus_SDK_Mail_Queue {
            return $this->part( 'queue', 'WordPlus_SDK_Mail_Queue' );
        }

        public function events(): WordPlus_SDK_Mail_Events {
            return $this->part( 'events', 'WordPlus_SDK_Mail_Events' );
        }

        public function setup(): WordPlus_SDK_Mail_Setup {
            return $this->part( 'setup', 'WordPlus_SDK_Mail_Setup' );
        }

        private function part( string $key, string $class ) {
            if ( ! isset( $this->parts[ $key ] ) ) {
                $this->parts[ $key ] = new $class( $this );
            }

            return $this->parts[ $key ];
        }

        public function header(): string {
            return (string) $this->arg( 'header' );
        }

        public static function host(): string {
            return (string) wp_parse_url( home_url(), PHP_URL_HOST );
        }

        public static function new_id( int $conversation = 0 ): string {
            $host = strtolower( (string) preg_replace( '/[^a-z0-9.-]/i', '', self::host() ) );
            if ( strlen( $host ) > 24 ) {
                $host = implode( '.', array_slice( explode( '.', $host ), -2 ) );
            }

            return '<' . strtolower( wp_generate_password( 10, false, false ) ) . '.' . base_convert( (string) $conversation, 10, 36 ) . '@' . ( '' !== $host ? substr( $host, -24 ) : 'localhost' ) . '>';
        }

        public function reply_to( string $key, string $address = '' ): string {
            $address = '' !== trim( $address ) ? strtolower( trim( $address ) ) : $this->settings()['address'];
            $at      = strrpos( $address, '@' );

            if ( '' === $address || false === $at || '' === $key || ! preg_match( '/^[A-Za-z0-9._=-]{1,64}$/', $key ) ) {
                return '' === $key && false !== $at ? $address : '';
            }

            return substr( $address, 0, $at ) . '+' . $key . substr( $address, $at );
        }

        public static function keys_in( array $addresses ): array {
            $keys = array();

            foreach ( $addresses as $address ) {
                if ( preg_match( '/\+([A-Za-z0-9._=-]{1,64})@/', (string) $address, $m ) ) {
                    $keys[] = $m[1];
                }
            }

            return array_values( array_unique( $keys ) );
        }

        const SENDERS = array(
            'site'     => 'WordPlus_SDK_Mail_Sender_Site',
            'smtp'     => 'WordPlus_SDK_Mail_Sender_Smtp',
            'ses'      => 'WordPlus_SDK_Mail_Sender_Ses',
            'mailgun'  => 'WordPlus_SDK_Mail_Sender_Mailgun',
            'postmark' => 'WordPlus_SDK_Mail_Sender_Postmark',
            'sendgrid' => 'WordPlus_SDK_Mail_Sender_Sendgrid',
        );

        public function send( array $args ): array {
            $id                 = (string) ( $args['message_id'] ?? '' );
            $args['message_id'] = '' !== $id ? $id : self::new_id();
            $box                = $this->sending_box( $args );
            $args['mailbox']    = $box;
            $entry              = '' !== $box ? $this->entry( $box ) : null;

            if ( $entry && 'site' !== $entry['send']['via'] && '' === trim( (string) ( $args['from'] ?? '' ) ) ) {
                $args['from'] = (string) $entry['address'];
            }
            if ( ! empty( $args['track_opens'] ) && $this->call( 'track_opens', array( $args ), false ) ) {
                $args['html'] = self::with_pixel( (string) ( $args['html'] ?? '' ), $this->webhook()->pixel_url( WordPlus_SDK_Mail_Log::key( $args['message_id'] ) ) );
            }

            $result = $this->deliver( $args );
            $logged = is_array( $args['log'] ?? null ) ? $args['log'] : null;
            $row    = 0;
            $queued = false;

            if ( ! $result['ok'] && 'site' !== $result['via'] && in_array( $result['kind'], WordPlus_SDK_Mail_Queue::WAITS, true ) ) {
                $queued = true;
            }
            $failed = ! $result['ok'] && ! $queued && 'site' !== $result['via'];
            if ( null !== $logged && ( $result['ok'] || $queued || $failed ) ) {
                $to  = (string) ( $logged['to'] ?? ( is_array( $args['to'] ) ? reset( $args['to'] ) : $args['to'] ) );
                $row = $this->log()->add(
                    'out',
                    (string) ( $logged['kind'] ?? 'email' ),
                    $args['message_id'],
                    (int) ( $logged['conversation'] ?? 0 ),
                    (int) ( $logged['message'] ?? 0 ),
                    $to,
                    array(
                        'mailbox'   => $box,
                        'via'       => $result['via'],
                        'service'   => $result['service'],
                        'remote_id' => $result['remote_id'],
                        'status'    => $result['ok'] ? 'sent' : ( $queued ? 'waiting' : 'failed' ),
                        'error'     => $result['ok'] ? '' : $result['error'],
                    )
                );
            }
            if ( $queued ) {
                unset( $args['track_opens'] );
                $this->queue()->add( $args, $box, $row, $result['kind'], $result['error'] );
            }

            return array(
                'sent'       => $result['ok'],
                'message_id' => $args['message_id'],
                'error'      => $result['error'],
                'queued'     => $queued,
                'kind'       => $result['kind'],
                'via'        => $result['via'],
                'service'    => $result['service'],
                'remote_id'  => $result['remote_id'],
                'log'        => $row,
            );
        }

        private function sending_box( array $args ): string {
            $box = sanitize_key( (string) ( $args['mailbox'] ?? '' ) );
            if ( '' !== $box && null !== $this->entry( $box ) && ( self::MAIN !== $box || '' !== $this->settings()['address'] ) ) {
                return $box;
            }

            return $this->id_of( (string) ( $args['from'] ?? '' ) );
        }

        public static function with_pixel( string $html, string $url ): string {
            if ( '' === $url || '' === $html ) {
                return $html;
            }
            $img = '<img src="' . esc_url( $url ) . '" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0;opacity:0" />';
            $end = stripos( $html, '</body>' );

            return false === $end ? $html . $img : substr( $html, 0, $end ) . $img . substr( $html, $end );
        }

        public function sender_for( ?array $entry, string $force = '' ): array {
            $site = array(
                'sender'  => class_exists( self::SENDERS['site'] ) ? new WordPlus_SDK_Mail_Sender_Site( $this ) : null,
                'via'     => 'site',
                'service' => '',
                'missing' => '',
            );
            if ( 'site' === $force || null === $entry ) {
                return $site;
            }

            $send = (array) ( $entry['send'] ?? array() );
            $via  = (string) ( $send['via'] ?? 'site' );

            if ( 'mailbox' === $via ) {
                $box  = 'forward' === $entry['via'] && '' !== (string) $entry['into'] ? (array) $this->entry( (string) $entry['into'] ) : $entry;
                $id   = (string) ( $box['id'] ?? self::MAIN );
                $host = (string) $send['host'];
                $port = (int) $send['port'] > 0 ? (int) $send['port'] : 465;
                $pass = $this->secret( self::secret_name( $id ) );
                if ( '' === $host || '' === $pass || ! class_exists( self::SENDERS['smtp'] ) ) {
                    return array(
                        'sender'  => null,
                        'via'     => 'smtp',
                        'service' => '',
                        'missing' => '' === $pass ? 'secret' : 'server',
                    );
                }

                return array(
                    'sender'  => new WordPlus_SDK_Mail_Sender_Smtp(
                        $this,
                        array(
                            'host'   => $host,
                            'port'   => $port,
                            'secure' => 587 === $port ? 'tls' : 'ssl',
                            'user'   => '' !== (string) ( $box['user'] ?? '' ) ? (string) $box['user'] : (string) ( $box['address'] ?? '' ),
                        ),
                        $pass
                    ),
                    'via'     => 'mailbox',
                    'service' => '',
                    'missing' => '',
                );
            }

            if ( in_array( $via, array( 'smtp', 'service' ), true ) ) {
                $record = $this->services()->get( (string) $send['service'] );
                $class  = $record ? ( self::SENDERS[ $record['kind'] ] ?? '' ) : '';
                $secret = $record ? $this->services()->secret( $record['id'] ) : '';
                if ( ! $record || '' === $class || ! class_exists( $class ) || '' === $secret ) {
                    return array(
                        'sender'  => null,
                        'via'     => $record ? $record['kind'] : $via,
                        'service' => $record ? $record['id'] : '',
                        'missing' => ! $record ? 'service' : 'secret',
                    );
                }

                return array(
                    'sender'  => new $class( $this, $record, $secret ),
                    'via'     => $record['kind'],
                    'service' => $record['id'],
                    'missing' => '',
                );
            }

            return $site;
        }

        public function deliver( array $args, string $force = '' ): array {
            $box   = (string) ( $args['mailbox'] ?? '' );
            $entry = '' !== $box ? $this->entry( $box ) : null;
            $way   = $this->sender_for( $entry, $force );

            if ( null === $way['sender'] ) {
                if ( 'site' === $way['via'] ) {
                    $sent = $this->send_by_site( $args );

                    return array(
                        'ok'        => $sent['sent'],
                        'remote_id' => '',
                        'error'     => $sent['error'],
                        'kind'      => '',
                        'via'       => 'site',
                        'service'   => '',
                    );
                }

                return array(
                    'ok'        => false,
                    'remote_id' => '',
                    'error'     => 'secret' === $way['missing'] ? __( 'The password or key of this way out is not set.', 'wordplus-sdk' ) : __( 'The account this address sends through is not on this site any more.', 'wordplus-sdk' ),
                    'kind'      => 'auth',
                    'via'       => $way['via'],
                    'service'   => $way['service'],
                );
            }

            $result = $way['sender']->send( $this->message( $args ) );
            self::noted( (string) $way['via'], $result );

            return array(
                'ok'        => (bool) $result['ok'],
                'remote_id' => (string) ( $result['remote_id'] ?? '' ),
                'error'     => (string) ( $result['error'] ?? '' ),
                'kind'      => $result['ok'] ? '' : (string) ( $result['kind'] ?? 'refused' ),
                'via'       => $way['via'],
                'service'   => $way['service'],
            );
        }

        private static function noted( string $via, array $result ) {
            if ( 'site' === $via || ! method_exists( 'WordPlus_SDK', 'service_log' ) ) {
                return;
            }

            $log = WordPlus_SDK::service_log( 'wordplus_mail_log' );

            if ( ! empty( $result['ok'] ) ) {
                $log->ok( $via );
                return;
            }

            $kinds = array( 'auth' => 'keys', 'domain' => 'setup', 'quota' => 'limit', 'connect' => 'unreachable' );
            $kind  = (string) ( $result['kind'] ?? '' );

            if ( isset( $kinds[ $kind ] ) ) {
                $log->failed( 'mail_' . $kind, (string) ( $result['error'] ?? '' ), array( 'provider' => $via, 'kind' => $kinds[ $kind ] ) );
            }
        }

        public function message( array $args ): array {
            $id      = (string) $args['message_id'];
            $headers = array(
                'Message-ID'               => $id,
                $this->header()            => WordPlus_SDK_Mail_Log::key( $id ),
                'X-Auto-Response-Suppress' => 'OOF, AutoReply',
            );
            if ( ! empty( $args['in_reply_to'] ) ) {
                $headers['In-Reply-To'] = (string) $args['in_reply_to'];
            }
            if ( ! empty( $args['references'] ) ) {
                $headers['References'] = implode( ' ', (array) $args['references'] );
            }
            if ( ! empty( $args['automatic'] ) ) {
                $headers['Auto-Submitted'] = 'auto-generated';
            }

            return array(
                'from'       => (string) ( $args['from'] ?? '' ),
                'from_name'  => (string) ( $args['from_name'] ?? '' ),
                'to'         => array_values( array_filter( array_map( 'strval', (array) $args['to'] ) ) ),
                'cc'         => array_values( array_filter( array_map( 'strval', (array) ( $args['cc'] ?? array() ) ), 'is_email' ) ),
                'bcc'        => self::plain( $args['bcc'] ?? array() ),
                'reply_to'   => (string) ( $args['reply_to'] ?? '' ),
                'subject'    => (string) ( $args['subject'] ?? '' ),
                'html'       => (string) ( $args['html'] ?? '' ),
                'text'       => (string) ( $args['text'] ?? '' ),
                'sender'     => (string) ( $args['sender'] ?? '' ),
                'headers'    => $headers,
                'message_id' => $id,
            );
        }

        private static function plain( $list ): array {
            $out = array();
            foreach ( (array) $list as $one ) {
                $one = trim( (string) $one );
                if ( preg_match( '/<([^<>]+)>\s*$/', $one, $m ) ) {
                    $one = $m[1];
                }
                $one = strtolower( trim( $one ) );
                if ( is_email( $one ) ) {
                    $out[] = $one;
                }
            }

            return array_values( array_unique( $out ) );
        }

        private function send_by_site( array $args ): array {
            $id      = (string) $args['message_id'];
            $text    = (string) ( $args['text'] ?? '' );
            $sender  = (string) ( $args['sender'] ?? '' );
            $headers = array(
                'Content-Type: text/html; charset=UTF-8',
                'Message-ID: ' . $id,
                $this->header() . ': ' . WordPlus_SDK_Mail_Log::key( $id ),
                'X-Auto-Response-Suppress: OOF, AutoReply',
            );

            $cc = array_values( array_filter( array_map( 'strval', (array) ( $args['cc'] ?? array() ) ), 'is_email' ) );
            if ( ! empty( $cc ) ) {
                $headers[] = 'Cc: ' . implode( ', ', $cc );
            }
            $bcc = self::plain( $args['bcc'] ?? array() );
            if ( ! empty( $bcc ) ) {
                $headers[] = 'Bcc: ' . implode( ', ', $bcc );
            }
            if ( ! empty( $args['reply_to'] ) ) {
                $headers[] = 'Reply-To: ' . $args['reply_to'];
            }
            if ( ! empty( $args['in_reply_to'] ) ) {
                $headers[] = 'In-Reply-To: ' . $args['in_reply_to'];
            }
            if ( ! empty( $args['references'] ) ) {
                $headers[] = 'References: ' . implode( ' ', (array) $args['references'] );
            }
            if ( ! empty( $args['automatic'] ) ) {
                $headers[] = 'Auto-Submitted: auto-generated';
            }

            $from_name = (string) ( $args['from_name'] ?? '' );
            $name      = static function ( $current ) use ( $from_name ) {
                return '' !== $from_name ? $from_name : $current;
            };
            $from      = (string) ( $args['from'] ?? '' );
            $address   = static function ( $current ) use ( $from ) {
                return '' !== $from && is_email( $from ) ? $from : $current;
            };

            $before = null;
            $init   = static function ( $phpmailer ) use ( $id, $text, $sender, &$before ) {
                $before               = array(
                    'mailer'     => $phpmailer,
                    'message_id' => $phpmailer->MessageID,
                    'sender'     => $phpmailer->Sender,
                );
                $phpmailer->MessageID = $id;
                $custom               = $phpmailer->getCustomHeaders();
                $phpmailer->clearCustomHeaders();
                foreach ( $custom as $header ) {
                    if ( 0 !== strcasecmp( trim( (string) $header[0] ), 'Message-ID' ) ) {
                        $phpmailer->addCustomHeader( $header[0], $header[1] );
                    }
                }
                if ( '' !== $text ) {
                    $phpmailer->AltBody = $text;
                }
                if ( '' !== $sender && is_email( $sender ) ) {
                    $phpmailer->Sender = $sender;
                }
            };

            $error  = '';
            $failed = static function ( $wp_error ) use ( &$error ) {
                $error = is_wp_error( $wp_error ) ? $wp_error->get_error_message() : 'wp_mail failed';
            };

            add_filter( 'wp_mail_from_name', $name, PHP_INT_MAX );
            add_filter( 'wp_mail_from', $address, PHP_INT_MAX );
            add_action( 'phpmailer_init', $init, PHP_INT_MAX );
            add_action( 'wp_mail_failed', $failed );

            $sent = wp_mail( $args['to'], (string) $args['subject'], (string) $args['html'], $headers );

            remove_filter( 'wp_mail_from_name', $name, PHP_INT_MAX );
            remove_filter( 'wp_mail_from', $address, PHP_INT_MAX );
            remove_action( 'phpmailer_init', $init, PHP_INT_MAX );
            remove_action( 'wp_mail_failed', $failed );

            if ( is_array( $before ) ) {
                $before['mailer']->MessageID = $before['message_id'];
                $before['mailer']->Sender    = $before['sender'];
            }

            return array(
                'sent'       => (bool) $sent,
                'message_id' => $id,
                'error'      => $error,
            );
        }

        public function thread_of( array $email ): int {
            $ids = array_merge( (array) ( $email['in_reply_to'] ?? array() ), array_reverse( (array) ( $email['references'] ?? array() ) ) );
            $log = $this->log();

            foreach ( $ids as $id ) {
                $sent = $log->find( array( $id ), 'out' );
                if ( ! $sent ) {
                    $sent = $log->find( array( $id ), 'in' );
                }
                if ( $sent && $sent['conversation'] > 0 && $this->call( 'thread_exists', array( (int) $sent['conversation'] ), true ) ) {
                    return (int) $sent['conversation'];
                }
            }

            foreach ( self::keys_in( (array) ( $email['recipients'] ?? array() ) ) as $key ) {
                $thread = (int) $this->call( 'thread_for_key', array( $key ), 0 );
                if ( $thread > 0 ) {
                    return $thread;
                }
            }

            return 0;
        }

        public static function mid( array $email ): string {
            $mid = (string) ( $email['message_id'] ?? '' );

            return '' !== $mid ? $mid : '<' . sha1( (string) wp_json_encode( array( $email['headers'] ?? array(), $email['text'] ?? '' ) ) ) . '@no-message-id>';
        }

        public function receive( array $email, string $via = '' ): string {
            $mid = self::mid( $email );
            $log = $this->log();
            $via = '' === $via ? self::MAIN : $via;

            if ( $log->find( array( $mid ), 'in' ) ) {
                return 'duplicate';
            }
            foreach ( $this->several() ? array_keys( $this->mailboxes() ) : array( self::MAIN ) as $id ) {
                if ( $this->test( (string) $id )->came_back( $email, $mid, $this->several() ) ) {
                    return 'test';
                }
            }
            if ( $this->test()->is_test( $email ) ) {
                $log->add( 'in', 'test', $mid, 0, 0, (string) ( $email['from']['email'] ?? '' ) );
                return 'test';
            }
            if ( $log->find( array( $mid ), 'out' ) ) {
                return 'own';
            }

            if ( WordPlus_SDK_Mail_Bounces::looks_like( $email ) ) {
                return $this->bounces()->take( $email, $mid ) ? 'bounce' : 'other';
            }

            $thread = $this->thread_of( $email );
            $posted = 'provider' === $via;
            $box    = $posted ? null : $this->entry( $via );

            return (string) $this->call(
                'receive',
                array(
                    $email,
                    array(
                        'mid'        => $mid,
                        'thread'     => $thread,
                        'automatic'  => WordPlus_SDK_Mail_Bounces::automatic( $email ),
                        'mailbox'    => $posted ? 'provider' : ( $box ? (string) $box['id'] : self::MAIN ),
                        'recipients' => WordPlus_SDK_Mail_Mime::recipients_in_order( (array) ( $email['headers'] ?? array() ), $posted, $box ? (string) $box['address'] : '' ),
                        'service'    => $posted ? sanitize_key( (string) ( $email['via_service'] ?? '' ) ) : '',
                    ),
                ),
                'other'
            );
        }

        public function wants( array $email, int $arrived, string $mailbox = self::MAIN ): string {
            if ( $this->thread_of( $email ) > 0 || WordPlus_SDK_Mail_Bounces::looks_like( $email ) || $this->test()->is_test( $email ) ) {
                return 'ours';
            }

            $args = array( $email, $arrived );
            if ( $this->several() ) {
                $entry  = $this->entry( $mailbox );
                $args[] = array(
                    'mailbox'    => $entry ? (string) $entry['id'] : self::MAIN,
                    'recipients' => WordPlus_SDK_Mail_Mime::recipients_in_order( (array) ( $email['headers'] ?? array() ), false, $entry ? (string) $entry['address'] : '' ),
                );
            }

            return $this->call( 'wanted', $args, false ) ? 'new' : '';
        }

        public function any_ready(): bool {
            foreach ( $this->own_mailboxes() as $mailbox ) {
                if ( $mailbox->ready() ) {
                    return true;
                }
            }

            return false;
        }

        public function check_due( int $seconds = 40, int $every = 0 ): array {
            $started = microtime( true );
            $due     = array();
            foreach ( $this->own_mailboxes() as $id => $mailbox ) {
                if ( $mailbox->due( $every ) ) {
                    $due[ (string) $id ] = (int) ( $mailbox->saved()['checked'] ?? 0 );
                }
            }
            asort( $due );

            $checked = array();
            foreach ( array_keys( $due ) as $id ) {
                if ( ! empty( $checked ) && microtime( true ) - $started >= $seconds ) {
                    break;
                }
                $this->mailbox( (string) $id )->check();
                $checked[] = (string) $id;
            }

            return $checked;
        }
    }
}
