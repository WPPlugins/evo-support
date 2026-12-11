<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Queue' ) ) {
    final class WordPlus_SDK_Mail_Queue {

        const SCHEMA = 1;

        const TRIES = array( 5, 10, 15 );

        const PER_RUN = 25;

        const RUN_FOR = 40;

        const WAITS = array( 'auth', 'domain', 'quota', 'connect' );

        const HOOK = 'wordplus_mail_queue';

        private $account;

        public function __construct( $account ) {
            $this->account = $account;
        }

        public function table(): string {
            return $this->account->log()->table() . '_queue';
        }

        private function option(): string {
            return $this->account->log()->option() . '_queue';
        }

        public function maybe_install(): void {
            if ( (int) get_option( $this->option(), 0 ) < self::SCHEMA ) {
                $this->install();
            }
        }

        public function install(): void {
            global $wpdb;

            require_once ABSPATH . 'wp-admin/includes/upgrade.php';

            $table   = $this->table();
            $charset = $wpdb->get_charset_collate();

            dbDelta(
                "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  log bigint(20) unsigned NOT NULL DEFAULT 0,
  mailbox varchar(32) NOT NULL DEFAULT '',
  payload longtext NOT NULL,
  tries tinyint(3) unsigned NOT NULL DEFAULT 0,
  next_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  kind varchar(12) NOT NULL DEFAULT '',
  error varchar(255) NOT NULL DEFAULT '',
  state varchar(10) NOT NULL DEFAULT 'waiting',
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY due (state,next_at),
  KEY mailbox (mailbox,id),
  KEY log (log)
) {$charset};"
            );

            update_option( $this->option(), self::SCHEMA, false );
        }

        public function uninstall(): void {
            global $wpdb;

            $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $this->table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
            delete_option( $this->option() );
            wp_clear_scheduled_hook( self::HOOK, array( $this->account->plugin() ) );
        }

        public static function next_try( string $kind, int $tries, int $now ): ?int {
            if ( in_array( $kind, array( 'auth', 'domain' ), true ) || ! in_array( $kind, self::WAITS, true ) ) {
                return null;
            }
            if ( 'quota' === $kind ) {
                return ( (int) floor( $now / HOUR_IN_SECONDS ) + 1 ) * HOUR_IN_SECONDS;
            }
            $more = $tries - 1;

            return $more < count( self::TRIES ) ? $now + 60 * ( self::TRIES[ $more ] - ( $more > 0 ? self::TRIES[ $more - 1 ] : 0 ) ) : null;
        }

        public function add( array $args, string $mailbox, int $log, string $kind, string $error ): int {
            global $wpdb;

            $this->maybe_install();

            $now  = time();
            $next = self::next_try( $kind, 1, $now );
            $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
                $this->table(),
                array(
                    'log'        => $log,
                    'mailbox'    => sanitize_key( $mailbox ),
                    'payload'    => $this->seal( $args ),
                    'tries'      => 1,
                    'next_at'    => gmdate( 'Y-m-d H:i:s', null === $next ? $now : $next ),
                    'kind'       => sanitize_key( $kind ),
                    'error'      => substr( sanitize_text_field( $error ), 0, 255 ),
                    'state'      => null === $next ? 'held' : 'waiting',
                    'created_at' => gmdate( 'Y-m-d H:i:s', $now ),
                )
            );
            $this->schedule();

            return (int) $wpdb->insert_id;
        }

        private function seal( array $args ): string {
            $json   = (string) wp_json_encode( $args );
            $sealed = $this->account->call( 'seal_payload', array( $json ), null );

            return is_string( $sealed ) && '' !== $sealed ? $sealed : $json;
        }

        private function open( string $payload ): ?array {
            $json = $this->account->call( 'open_payload', array( $payload ), null );
            $args = json_decode( is_string( $json ) && '' !== $json ? $json : $payload, true );

            return is_array( $args ) ? $args : null;
        }

        public function schedule(): void {
            if ( false === $this->account->arg( 'cron' ) ) {
                return;
            }
            $args = array( $this->account->plugin() );
            if ( ! wp_next_scheduled( self::HOOK, $args ) ) {
                wp_schedule_single_event( time() + 60, self::HOOK, $args );
            }
        }

        public function run(): array {
            global $wpdb;

            $out = array(
                'sent'    => 0,
                'waiting' => 0,
                'held'    => 0,
            );
            if ( (int) get_option( $this->option(), 0 ) < self::SCHEMA ) {
                return $out;
            }

            $table = $this->table();
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $due = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE state IN ('waiting','sending') AND next_at <= %s ORDER BY id ASC LIMIT %d", $table, gmdate( 'Y-m-d H:i:s' ), self::PER_RUN ), ARRAY_A );

            $started = microtime( true );
            foreach ( $due as $row ) {
                if ( microtime( true ) - $started >= self::RUN_FOR ) {
                    break;
                }
                $state         = $this->retry( $row );
                $out[ $state ] = ( $out[ $state ] ?? 0 ) + 1;
            }

            if ( $this->count( '', 'waiting' ) > 0 ) {
                $this->schedule();
            }

            return $out;
        }

        private function retry( array $row, bool $by_site = false ): string {
            global $wpdb;

            $table   = $this->table();
            $claimed = (int) $wpdb->query( $wpdb->prepare( "UPDATE %i SET state = 'sending', next_at = %s WHERE id = %d AND ( state IN ('waiting','held') OR ( state = 'sending' AND next_at <= %s ) )", $table, gmdate( 'Y-m-d H:i:s', time() + 5 * MINUTE_IN_SECONDS ), (int) $row['id'], gmdate( 'Y-m-d H:i:s' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            if ( 1 !== $claimed ) {
                return 'waiting';
            }

            $args = $this->open( (string) $row['payload'] );
            if ( null === $args ) {
                $this->drop( (int) $row['id'] );
                $this->account->log()->update(
                    (int) $row['log'],
                    array(
                        'status' => 'failed',
                        'error'  => __( 'The email could not be read again to send it.', 'wordplus-sdk' ),
                    )
                );
                return 'held';
            }

            $args['mailbox'] = (string) $row['mailbox'];
            $result          = $this->account->deliver( $args, $by_site ? 'site' : '' );

            if ( $result['ok'] ) {
                $this->drop( (int) $row['id'] );
                $this->account->log()->update(
                    (int) $row['log'],
                    array(
                        'status'    => 'sent',
                        'via'       => $result['via'],
                        'service'   => $result['service'],
                        'remote_id' => $result['remote_id'],
                        'error'     => '',
                    )
                );

                return 'sent';
            }

            if ( ! $by_site && ! in_array( (string) $result['kind'], self::WAITS, true ) ) {
                $this->drop( (int) $row['id'] );
                $this->account->log()->update(
                    (int) $row['log'],
                    array(
                        'status' => 'failed',
                        'error'  => (string) $result['error'],
                    )
                );

                return 'held';
            }

            $tries = (int) $row['tries'] + 1;
            $next  = $by_site ? null : self::next_try( (string) $result['kind'], $tries, time() );
            $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $this->table(),
                array(
                    'tries'   => min( 255, $tries ),
                    'next_at' => gmdate( 'Y-m-d H:i:s', null === $next ? time() : $next ),
                    'kind'    => sanitize_key( (string) $result['kind'] ),
                    'error'   => substr( sanitize_text_field( (string) $result['error'] ), 0, 255 ),
                    'state'   => null === $next ? 'held' : 'waiting',
                ),
                array( 'id' => (int) $row['id'] )
            );
            $this->account->log()->update( (int) $row['log'], array( 'error' => (string) $result['error'] ) );

            return null === $next ? 'held' : 'waiting';
        }

        private function drop( int $id ): void {
            global $wpdb;

            $wpdb->delete( $this->table(), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function site( string $mailbox, array $ids = array(), string $by = 'queue' ): array {
            $sent = 0;
            $left = 0;
            foreach ( $this->rows( $mailbox, $ids, $by ) as $row ) {
                if ( 'sent' === $this->retry( $row, true ) ) {
                    ++$sent;
                } else {
                    ++$left;
                }
            }

            return array(
                'sent' => $sent,
                'left' => $left,
            );
        }

        public function release( string $mailbox, string $service = '' ): array {
            $boxes = '' !== $mailbox ? array( $mailbox ) : array_keys( $this->account->services()->used_by( $service ) );
            $out   = array(
                'sent'    => 0,
                'waiting' => 0,
                'held'    => 0,
            );
            foreach ( $boxes as $box ) {
                foreach ( $this->rows( (string) $box ) as $row ) {
                    $row['tries'] = 0;
                    $state        = $this->retry( $row );
                    ++$out[ $state ];
                }
            }

            return $out;
        }

        private function rows( string $mailbox, array $ids = array(), string $by = 'queue' ): array {
            global $wpdb;

            if ( (int) get_option( $this->option(), 0 ) < self::SCHEMA ) {
                return array();
            }

            $mailbox = '' === $mailbox ? '' : sanitize_key( $mailbox );
            $ids     = array_values( array_filter( array_map( 'intval', $ids ) ) );
            if ( empty( $ids ) && '' === $mailbox ) {
                return array();
            }

            $list = empty( $ids ) ? array( 0 ) : $ids;
            $args = array_merge( array( $this->table(), $mailbox, $mailbox, empty( $ids ) ? 0 : 1 ), $list );

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            if ( 'log' === $by ) {
                $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE ( %s = '' OR mailbox = %s ) AND ( %d = 0 OR log IN (" . implode( ',', array_fill( 0, count( $list ), '%d' ) ) . ') ) ORDER BY id ASC LIMIT 200', $args ), ARRAY_A );
            } else {
                $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE ( %s = '' OR mailbox = %s ) AND ( %d = 0 OR id IN (" . implode( ',', array_fill( 0, count( $list ), '%d' ) ) . ') ) ORDER BY id ASC LIMIT 200', $args ), ARRAY_A );
            }
            // phpcs:enable

            return (array) $rows;
        }

        public function count( string $mailbox = '', string $state = '' ): int {
            global $wpdb;

            if ( (int) get_option( $this->option(), 0 ) < self::SCHEMA ) {
                return 0;
            }

            $mailbox = '' === $mailbox ? '' : sanitize_key( $mailbox );

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE ( %s = '' OR mailbox = %s ) AND ( %s = '' OR state = %s )", $this->table(), $mailbox, $mailbox, $state, $state ) );
        }

        public function summary(): array {
            global $wpdb;

            if ( (int) get_option( $this->option(), 0 ) < self::SCHEMA ) {
                return array();
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT mailbox, state, kind, error, next_at, created_at FROM %i ORDER BY id ASC LIMIT 1000', $this->table() ), ARRAY_A );

            $out = array();
            foreach ( $rows as $row ) {
                $box = (string) $row['mailbox'];
                if ( ! isset( $out[ $box ] ) ) {
                    $out[ $box ] = array(
                        'count' => 0,
                        'held'  => 0,
                        'kind'  => '',
                        'error' => '',
                        'since' => (int) strtotime( $row['created_at'] . ' UTC' ) * 1000,
                        'at'    => 0,
                        'next'  => 0,
                    );
                }
                ++$out[ $box ]['count'];
                if ( 'held' === $row['state'] ) {
                    ++$out[ $box ]['held'];
                }
                $out[ $box ]['kind']  = (string) $row['kind'];
                $out[ $box ]['error'] = (string) $row['error'];
                $out[ $box ]['at']    = max( $out[ $box ]['at'], (int) strtotime( $row['created_at'] . ' UTC' ) * 1000 );
                if ( 'waiting' === $row['state'] ) {
                    $next                 = (int) strtotime( $row['next_at'] . ' UTC' ) * 1000;
                    $out[ $box ]['next']  = 0 === $out[ $box ]['next'] ? $next : min( $out[ $box ]['next'], $next );
                }
            }

            return $out;
        }

        public function of_log( int $log ): ?array {
            global $wpdb;

            if ( $log <= 0 || (int) get_option( $this->option(), 0 ) < self::SCHEMA ) {
                return null;
            }

            $table = $this->table();
            $row   = $wpdb->get_row( $wpdb->prepare( 'SELECT state, kind, error, tries, next_at FROM %i WHERE log = %d ORDER BY id DESC LIMIT 1', $table, $log ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return $row ? array(
                'state' => (string) $row['state'],
                'kind'  => (string) $row['kind'],
                'error' => (string) $row['error'],
                'tries' => (int) $row['tries'],
                'next'  => (int) strtotime( $row['next_at'] . ' UTC' ) * 1000,
            ) : null;
        }
    }
}
