<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Services' ) ) {
    final class WordPlus_SDK_Mail_Services {

        const KINDS = array(
            'smtp'       => array(
                'send'    => true,
                'receive' => false,
            ),
            'ses'        => array(
                'send'    => true,
                'receive' => true,
            ),
            'mailgun'    => array(
                'send'    => true,
                'receive' => true,
            ),
            'postmark'   => array(
                'send'    => true,
                'receive' => true,
            ),
            'sendgrid'   => array(
                'send'    => true,
                'receive' => true,
            ),
            'sparkpost'  => array(
                'send'    => false,
                'receive' => true,
            ),
            'cloudflare' => array(
                'send'    => false,
                'receive' => true,
            ),
        );

        const MOST = 200;

        const PINNED = array( 'kind', 'host', 'port', 'region', 'user', 'domain' );

        private $account;

        public function __construct( $account ) {
            $this->account = $account;
        }

        public function option(): string {
            $name = $this->account->option( 'services' );

            return '' !== $name ? $name : 'wordplus_mail_' . str_replace( '-', '_', sanitize_key( $this->account->plugin() ) ) . '_services';
        }

        public function all(): array {
            $saved = get_option( $this->option(), array() );
            $out   = array();

            foreach ( is_array( $saved ) ? $saved : array() as $id => $record ) {
                $record = is_array( $record ) ? self::normalize( $record + array( 'id' => (string) $id ) ) : null;
                if ( $record ) {
                    $out[ $record['id'] ] = $record;
                }
            }

            return $out;
        }

        public function get( string $id ): ?array {
            $all = $this->all();

            return $all[ sanitize_key( $id ) ] ?? null;
        }

        public function offered( string $half, string $address = '', string $kind = '' ): array {
            $out = array();
            foreach ( $this->all() as $record ) {
                if ( empty( self::KINDS[ $record['kind'] ][ $half ] ) || ( '' !== $kind && $kind !== $record['kind'] ) ) {
                    continue;
                }
                if ( $record['shared'] || ( '' !== $address && $address === $record['owner'] ) ) {
                    $out[] = $record;
                }
            }

            return $out;
        }

        public static function normalize( array $record ): ?array {
            $id   = sanitize_key( (string) ( $record['id'] ?? '' ) );
            $kind = (string) ( $record['kind'] ?? '' );
            if ( '' === $id || ! isset( self::KINDS[ $kind ] ) ) {
                return null;
            }

            $state = is_array( $record['state'] ?? null ) ? $record['state'] : array();
            $port  = (int) ( $record['port'] ?? 0 );

            return array(
                'id'      => $id,
                'kind'    => $kind,
                'name'    => self::text( $record['name'] ?? '', 120 ),
                'region'  => strtolower( (string) preg_replace( '/[^a-z0-9-]/i', '', (string) ( $record['region'] ?? '' ) ) ),
                'host'    => strtolower( (string) preg_replace( '/[^a-z0-9.-]/i', '', (string) ( $record['host'] ?? '' ) ) ),
                'port'    => $port > 0 && $port < 65536 ? $port : 0,
                'secure'  => 'ssl' === ( $record['secure'] ?? '' ) ? 'ssl' : 'tls',
                'user'    => self::text( $record['user'] ?? '', 190 ),
                'domain'  => strtolower( (string) preg_replace( '/[^a-z0-9.-]/i', '', (string) ( $record['domain'] ?? '' ) ) ),
                'stream'  => sanitize_key( (string) ( $record['stream'] ?? '' ) ),
                'bucket'  => strtolower( (string) preg_replace( '/[^a-z0-9.-]/i', '', (string) ( $record['bucket'] ?? '' ) ) ),
                'preset'  => sanitize_key( (string) ( $record['preset'] ?? '' ) ),
                'shared'  => ! empty( $record['shared'] ),
                'owner'   => sanitize_key( (string) ( $record['owner'] ?? '' ) ),
                'created' => max( 0, (int) ( $record['created'] ?? 0 ) ),
                'state'   => array(
                    'ok'    => isset( $state['ok'] ) ? (bool) $state['ok'] : null,
                    'kind'  => sanitize_key( (string) ( $state['kind'] ?? '' ) ),
                    'error' => self::text( $state['error'] ?? '', 500 ),
                    'at'    => max( 0, (int) ( $state['at'] ?? 0 ) ),
                    'facts' => is_array( $state['facts'] ?? null ) ? $state['facts'] : array(),
                ),
            );
        }

        private static function text( $value, int $max ): string {
            $value = sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );

            return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
        }

        public function save( array $given, ?string $secret = null, ?string $inbound = null ) {
            $all = get_option( $this->option(), array() );
            $all = is_array( $all ) ? $all : array();
            $id  = sanitize_key( (string) ( $given['id'] ?? '' ) );
            $was = '' !== $id && isset( $all[ $id ] ) && is_array( $all[ $id ] ) ? self::normalize( $all[ $id ] + array( 'id' => $id ) ) : null;

            if ( ! $was ) {
                if ( count( $all ) >= self::MOST ) {
                    return $this->account->error( 'services_most', __( 'This site keeps no more accounts. Remove one first.', 'wordplus-sdk' ), 400 );
                }
                $id = $this->new_id( (string) ( $given['kind'] ?? '' ), $all );
            }

            $record = self::normalize(
                array_merge(
                    $was ? $was : array( 'created' => time() ),
                    array_intersect_key( $given, array_flip( array( 'kind', 'name', 'region', 'host', 'port', 'secure', 'user', 'domain', 'stream', 'bucket', 'preset', 'shared', 'owner' ) ) ),
                    array( 'id' => $id )
                )
            );
            if ( ! $record ) {
                return $this->account->error( 'services_kind', __( 'Choose a mail service.', 'wordplus-sdk' ), 400 );
            }
            if ( $was ) {
                foreach ( self::PINNED as $field ) {
                    if ( $was[ $field ] !== $record[ $field ] ) {
                        $record['state'] = array(
                            'ok'    => null,
                            'kind'  => '',
                            'error' => '',
                            'at'    => 0,
                            'facts' => array(),
                        );
                        if ( null === $secret ) {
                            $secret = '';
                        }
                        break;
                    }
                }
            }

            $all[ $id ] = $record;
            update_option( $this->option(), $all, false );

            if ( null !== $secret ) {
                $this->account->save_secret( self::secret_name( $id ), $secret );
            }
            if ( null !== $inbound ) {
                $this->account->save_secret( self::secret_name( $id, 'inbound' ), $inbound );
            }

            return $record;
        }

        private function new_id( string $kind, array $all ): string {
            $kind = isset( self::KINDS[ $kind ] ) ? $kind : 'mail';
            do {
                $id = $kind . '-' . strtolower( wp_generate_password( 6, false, false ) );
            } while ( isset( $all[ $id ] ) );

            return $id;
        }

        public function set_state( string $id, array $state ): void {
            $all = get_option( $this->option(), array() );
            $id  = sanitize_key( $id );
            if ( ! is_array( $all ) || ! isset( $all[ $id ] ) || ! is_array( $all[ $id ] ) ) {
                return;
            }

            $all[ $id ]['state'] = array(
                'ok'    => (bool) ( $state['ok'] ?? false ),
                'kind'  => (string) ( $state['kind'] ?? '' ),
                'error' => (string) ( $state['error'] ?? '' ),
                'at'    => time(),
                'facts' => is_array( $state['facts'] ?? null ) ? $state['facts'] : array(),
            );
            update_option( $this->option(), $all, false );
        }

        public function used_by( string $id ): array {
            $id  = sanitize_key( $id );
            $out = array();

            foreach ( $this->account->mailboxes() as $address => $entry ) {
                if ( $id === (string) ( $entry['receive']['service'] ?? '' ) && 'provider' === ( $entry['via'] ?? '' ) ) {
                    $out[ (string) $address ][] = 'receive';
                }
                if ( $id === (string) ( $entry['send']['service'] ?? '' ) && in_array( $entry['send']['via'] ?? '', array( 'smtp', 'service' ), true ) ) {
                    $out[ (string) $address ][] = 'send';
                }
            }

            return $out;
        }

        public function remove( string $id ) {
            $id = sanitize_key( $id );
            if ( ! empty( $this->used_by( $id ) ) ) {
                return $this->account->error( 'services_used', __( 'Addresses still use this account. Give them another way first.', 'wordplus-sdk' ), 409 );
            }

            $all = get_option( $this->option(), array() );
            if ( is_array( $all ) && isset( $all[ $id ] ) ) {
                unset( $all[ $id ] );
                update_option( $this->option(), $all, false );
            }
            $this->account->save_secret( self::secret_name( $id ), '' );
            $this->account->save_secret( self::secret_name( $id, 'inbound' ), '' );

            return true;
        }

        public function copy_for( string $id, string $address ) {
            $record = $this->get( $id );
            if ( ! $record ) {
                return $this->account->error( 'services_none', __( 'This account is not on this site any more.', 'wordplus-sdk' ), 404 );
            }

            $copy = $this->save(
                array_merge(
                    $record,
                    array(
                        'id'     => '',
                        'shared' => false,
                        'owner'  => sanitize_key( $address ),
                    )
                ),
                $this->secret( $id ),
                $this->secret( $id, 'inbound' )
            );
            if ( ! is_wp_error( $copy ) ) {
                $this->set_state( $copy['id'], $record['state'] );
                $copy = (array) $this->get( $copy['id'] );
            }

            return $copy;
        }

        public static function secret_name( string $id, string $which = '' ): string {
            return 'service.' . sanitize_key( $id ) . ( '' === $which ? '' : '.' . sanitize_key( $which ) );
        }

        public function secret( string $id, string $which = '' ): string {
            return $this->account->secret( self::secret_name( $id, $which ) );
        }

        public function shown( array $record ): array {
            $key     = $this->secret( $record['id'] );
            $inbound = $this->secret( $record['id'], 'inbound' );
            $user    = (string) $record['user'];

            return array_merge(
                $record,
                array(
                    'user'    => 'ses' === $record['kind'] && strlen( $user ) > 8 ? substr( $user, 0, 4 ) . ' •••• •••• ' . substr( $user, -4 ) : $user,
                    'secret'  => array(
                        'set' => '' !== $key,
                        'end' => '' !== $key ? substr( $key, -4 ) : '',
                    ),
                    'inbound' => array(
                        'set' => '' !== $inbound,
                        'end' => '' !== $inbound ? substr( $inbound, -4 ) : '',
                    ),
                    'usedBy'  => $this->used_by( $record['id'] ),
                    'address' => $this->account->webhook()->service_url( $record['id'] ),
                )
            );
        }
    }
}
