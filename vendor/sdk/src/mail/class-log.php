<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Log' ) ) {
    final class WordPlus_SDK_Mail_Log {

        const SCHEMA = 3;

        const STATUSES = array( 'waiting', 'sent', 'delivered', 'bounced', 'complained', 'failed' );

        const RANK = array(
            'waiting'    => 0,
            'sent'       => 1,
            'delivered'  => 2,
            'failed'     => 3,
            'bounced'    => 3,
            'complained' => 4,
        );

        const ROOMY = 2;

        private $account;

        public function __construct( $account ) {
            $this->account = $account;
        }

        public function table(): string {
            global $wpdb;

            return $wpdb->prefix . $this->account->arg( 'table' );
        }

        public function option(): string {
            return (string) $this->account->option( 'log' );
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
  direction varchar(3) NOT NULL DEFAULT 'out',
  kind varchar(12) NOT NULL DEFAULT '',
  mid char(40) NOT NULL DEFAULT '',
  message_id varchar(255) NOT NULL DEFAULT '',
  conversation bigint(20) unsigned NOT NULL DEFAULT 0,
  message bigint(20) unsigned NOT NULL DEFAULT 0,
  address varchar(512) NOT NULL DEFAULT '',
  address_hash char(32) NOT NULL DEFAULT '',
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  mailbox varchar(32) NOT NULL DEFAULT '',
  via varchar(12) NOT NULL DEFAULT '',
  service varchar(40) NOT NULL DEFAULT '',
  remote_id varchar(255) NOT NULL DEFAULT '',
  remote_key char(40) NOT NULL DEFAULT '',
  status varchar(12) NOT NULL DEFAULT '',
  status_at datetime DEFAULT NULL,
  opened_at datetime DEFAULT NULL,
  opens int(10) unsigned NOT NULL DEFAULT 0,
  error varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY mid (mid),
  KEY conversation (conversation,id),
  KEY message (message),
  KEY direction_created (direction,created_at),
  KEY address_hash (address_hash),
  KEY remote_key (remote_key),
  KEY mailbox_sent (direction,mailbox,id)
) {$charset};"
            );

            update_option( $this->option(), self::SCHEMA, true );
        }

        public function uninstall(): void {
            global $wpdb;

            $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $this->table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
            delete_option( $this->option() );
        }

        public static function key( string $message_id ): string {
            return sha1( strtolower( trim( $message_id ) ) );
        }

        public function add( string $direction, string $kind, string $message_id, int $conversation = 0, int $message = 0, string $address = '', array $more = array() ): int {
            global $wpdb;

            $mid = self::key( $message_id );
            $row = array(
                'direction'    => 'in' === $direction ? 'in' : 'out',
                'kind'         => substr( sanitize_key( $kind ), 0, 12 ),
                'mid'          => $mid,
                'message_id'   => substr( $message_id, 0, 255 ),
                'conversation' => $conversation,
                'message'      => $message,
                'created_at'   => gmdate( 'Y-m-d H:i:s' ),
            ) + $this->stored_address( substr( strtolower( $address ), 0, 190 ), $mid );

            if ( ! empty( $more ) && $this->tracks() ) {
                $row += self::more( $more );
            }

            $wpdb->insert( $this->table(), $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

            return (int) $wpdb->insert_id;
        }

        private static function more( array $more ): array {
            $out = array();
            if ( isset( $more['mailbox'] ) ) {
                $out['mailbox'] = substr( sanitize_key( (string) $more['mailbox'] ), 0, 32 );
            }
            if ( isset( $more['via'] ) ) {
                $out['via'] = substr( sanitize_key( (string) $more['via'] ), 0, 12 );
            }
            if ( isset( $more['service'] ) ) {
                $out['service'] = substr( sanitize_key( (string) $more['service'] ), 0, 40 );
            }
            if ( isset( $more['remote_id'] ) && '' !== (string) $more['remote_id'] ) {
                $out['remote_id']  = substr( trim( (string) $more['remote_id'] ), 0, 255 );
                $out['remote_key'] = self::remote_key( (string) $more['remote_id'] );
            }
            if ( isset( $more['status'] ) && in_array( $more['status'], self::STATUSES, true ) ) {
                $out['status']    = (string) $more['status'];
                $out['status_at'] = gmdate( 'Y-m-d H:i:s' );
            }
            if ( isset( $more['error'] ) ) {
                $out['error'] = substr( sanitize_text_field( (string) $more['error'] ), 0, 255 );
            }

            return $out;
        }

        public static function remote_key( string $id ): string {
            $id = strtolower( trim( $id, " \t<>" ) );
            $at = strpos( $id, '@' );
            $id = false === $at ? $id : substr( $id, 0, $at );

            return '' === $id ? '' : sha1( $id );
        }

        public function tracks(): bool {
            static $made = array();

            $version = (int) get_option( $this->option(), 0 );
            if ( $version > 0 && $version < self::SCHEMA && empty( $made[ $this->table() ] ) ) {
                $made[ $this->table() ] = true;
                $this->install();
                $version = (int) get_option( $this->option(), 0 );
            }

            return $version >= self::SCHEMA;
        }

        public function row( int $id ): ?array {
            global $wpdb;

            $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $this->table(), $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return $row ? $this->typed( $row ) : null;
        }

        public function update( int $id, array $more ): bool {
            global $wpdb;

            if ( $id <= 0 || ! $this->tracks() ) {
                return false;
            }
            $row = $this->row( $id );
            if ( ! $row ) {
                return false;
            }

            $set     = self::more( $more );
            $changed = false;
            if ( isset( $set['status'] ) ) {
                $now  = (string) $row['status'];
                $rank = self::RANK[ $set['status'] ];
                if ( $set['status'] === $now || ( '' !== $now && isset( self::RANK[ $now ] ) && self::RANK[ $now ] > $rank && ! in_array( $now, array( 'failed', 'waiting' ), true ) ) ) {
                    unset( $set['status'], $set['status_at'] );
                } else {
                    $changed = true;
                }
            }
            if ( empty( $set ) ) {
                return false;
            }

            $wpdb->update( $this->table(), $set, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            if ( $changed ) {
                $this->account->call( 'status_changed', array( (array) $this->row( $id ), $set['status'], (array) ( $more['detail'] ?? array() ) ) );
            }

            return $changed;
        }

        public function opened( int $id ): bool {
            global $wpdb;

            if ( $id <= 0 || ! $this->tracks() ) {
                return false;
            }
            $table = $this->table();
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $first = (int) $wpdb->query( $wpdb->prepare( "UPDATE %i SET opened_at = %s, opens = opens + 1 WHERE id = %d AND direction = 'out' AND opened_at IS NULL", $table, gmdate( 'Y-m-d H:i:s' ), $id ) );
            if ( 0 === $first ) {
                $wpdb->query( $wpdb->prepare( "UPDATE %i SET opens = opens + 1 WHERE id = %d AND direction = 'out'", $table, $id ) );
            }
            // phpcs:enable

            if ( $first > 0 ) {
                $this->account->call( 'status_changed', array( (array) $this->row( $id ), 'opened', array() ) );
            }

            return $first > 0;
        }

        public function sent( array $filters ): array {
            global $wpdb;

            if ( ! $this->tracks() ) {
                return array(
                    'items' => array(),
                    'total' => 0,
                );
            }

            $box    = sanitize_key( (string) ( $filters['mailbox'] ?? '' ) );
            $status = (string) ( $filters['status'] ?? '' );
            $kinds  = array_values( array_filter( array_map( 'sanitize_key', (array) ( $filters['kinds'] ?? array() ) ) ) );
            $listed = empty( $kinds ) ? array( '' ) : $kinds;
            $per    = max( 1, min( 100, (int) ( $filters['per_page'] ?? 25 ) ) );
            $page   = max( 1, (int) ( $filters['page'] ?? 1 ) );

            $args = array_merge(
                array(
                    $this->table(),
                    '' !== $box ? 1 : 0,
                    $box,
                    'opened' === $status ? 1 : 0,
                    in_array( $status, self::STATUSES, true ) ? 1 : 0,
                    $status,
                    empty( $kinds ) ? 0 : 1,
                ),
                $listed
            );

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE direction = 'out' AND kind <> 'test' AND ( %d = 0 OR mailbox = %s ) AND ( %d = 0 OR opened_at IS NOT NULL ) AND ( %d = 0 OR status = %s ) AND ( %d = 0 OR kind IN (" . implode( ',', array_fill( 0, count( $listed ), '%s' ) ) . ') )', $args ) );
            $rows  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE direction = 'out' AND kind <> 'test' AND ( %d = 0 OR mailbox = %s ) AND ( %d = 0 OR opened_at IS NOT NULL ) AND ( %d = 0 OR status = %s ) AND ( %d = 0 OR kind IN (" . implode( ',', array_fill( 0, count( $listed ), '%s' ) ) . ') ) ORDER BY id DESC LIMIT %d OFFSET %d', array_merge( $args, array( $per, ( $page - 1 ) * $per ) ) ), ARRAY_A );
            // phpcs:enable

            return array(
                'items' => array_map( array( $this, 'typed' ), $rows ),
                'total' => $total,
            );
        }

        public function sending( string $mailbox ): array {
            global $wpdb;

            $none = array(
                'last'    => 0,
                'today'   => 0,
                'bounced' => 0,
                'error'   => '',
                'at'      => 0,
            );
            if ( ! $this->tracks() ) {
                return $none;
            }

            $table = $this->table();
            $box   = sanitize_key( $mailbox );
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $last  = (string) $wpdb->get_var( $wpdb->prepare( "SELECT created_at FROM %i WHERE direction = 'out' AND mailbox = %s AND kind <> 'test' AND status IN ('sent','delivered','bounced','complained') ORDER BY id DESC LIMIT 1", $table, $box ) );
            $today = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE direction = 'out' AND mailbox = %s AND kind <> 'test' AND status IN ('sent','delivered','bounced','complained') AND created_at >= %s", $table, $box, gmdate( 'Y-m-d 00:00:00' ) ) );
            $week  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE direction = 'out' AND mailbox = %s AND status = 'bounced' AND created_at >= %s", $table, $box, gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS ) ) );
            $fail  = $wpdb->get_row( $wpdb->prepare( "SELECT error, status_at FROM %i WHERE direction = 'out' AND mailbox = %s AND status IN ('failed','waiting') AND error <> '' ORDER BY id DESC LIMIT 1", $table, $box ), ARRAY_A );
            // phpcs:enable

            return array(
                'last'    => '' !== $last ? (int) strtotime( $last . ' UTC' ) : 0,
                'today'   => $today,
                'bounced' => $week,
                'error'   => is_array( $fail ) ? (string) $fail['error'] : '',
                'at'      => is_array( $fail ) && ! empty( $fail['status_at'] ) ? (int) strtotime( $fail['status_at'] . ' UTC' ) : 0,
            );
        }

        public function roomy(): bool {
            return (int) get_option( $this->option(), 0 ) >= self::ROOMY;
        }

        private function stored_address( string $address, string $mid ): array {
            $store = $this->account->arg( 'store_address' );
            if ( '' === $address || ! is_callable( $store ) || ! $this->roomy() ) {
                return array( 'address' => $address );
            }

            $columns = (array) call_user_func( $store, $address, $mid );
            $stored  = array( 'address' => substr( (string) ( $columns['address'] ?? $address ), 0, 512 ) );
            $hash    = substr( (string) ( $columns['address_hash'] ?? '' ), 0, 32 );

            return '' === $hash ? $stored : $stored + array( 'address_hash' => $hash );
        }

        private function address_match( string $address ): array {
            $address = strtolower( $address );
            $match   = $this->account->arg( 'address_match' );
            $found   = is_callable( $match ) ? (array) call_user_func( $match, $address ) : array();
            $hashes  = $this->roomy() && isset( $found[1] ) && is_array( $found[1] ) ? array_values( array_filter( array_map( 'strval', $found[1] ), 'strlen' ) ) : array();

            return array( isset( $found[0] ) && is_string( $found[0] ) ? $found[0] : $address, $hashes );
        }

        public function find( array $message_ids, string $direction = 'out' ): ?array {
            $ids  = array_filter( array_map( 'strval', $message_ids ) );
            $keys = array_values( array_unique( array_map( array( __CLASS__, 'key' ), $ids ) ) );
            $row  = $this->by_keys( $keys, $direction );

            if ( null === $row && 'in' !== $direction && ! empty( $ids ) && $this->tracks() ) {
                $row = $this->by_remote( array_values( array_unique( array_filter( array_map( array( __CLASS__, 'remote_key' ), $ids ) ) ) ) );
            }

            return $row;
        }

        public function by_remote( array $keys ): ?array {
            global $wpdb;

            $keys = array_values(
                array_filter(
                    array_map( 'strval', $keys ),
                    static function ( $key ) {
                        return 1 === preg_match( '/^[0-9a-f]{40}$/', $key );
                    }
                )
            );
            if ( empty( $keys ) ) {
                return null;
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE remote_key IN (' . implode( ',', array_fill( 0, count( $keys ), '%s' ) ) . ") AND direction = 'out' ORDER BY id DESC LIMIT 1", array_merge( array( $this->table() ), $keys ) ), ARRAY_A );

            return $row ? $this->typed( $row ) : null;
        }

        public function by_keys( array $keys, string $direction = 'out' ): ?array {
            global $wpdb;

            $keys = array_values(
                array_filter(
                    array_map( 'strtolower', array_map( 'strval', $keys ) ),
                    static function ( $key ) {
                        return 1 === preg_match( '/^[0-9a-f]{40}$/', $key );
                    }
                )
            );
            if ( empty( $keys ) ) {
                return null;
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE mid IN (' . implode( ',', array_fill( 0, count( $keys ), '%s' ) ) . ") AND ( %s = '' OR direction = %s ) ORDER BY id DESC LIMIT 1", array_merge( array( $this->table() ), $keys, array( $direction, $direction ) ) ), ARRAY_A );

            return $row ? $this->typed( $row ) : null;
        }

        public function for_message( int $message ): ?array {
            global $wpdb;

            $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE message = %d AND direction = 'out' ORDER BY id DESC LIMIT 1", $this->table(), $message ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return $row ? $this->typed( $row ) : null;
        }

        public function thread( int $conversation, int $limit = 20 ): array {
            global $wpdb;

            $kinds = (array) $this->account->arg( 'thread_kinds' );
            $out   = array_values( array_filter( array_map( 'sanitize_key', (array) ( $kinds['out'] ?? array() ) ) ) );
            $in    = array_values( array_filter( array_map( 'sanitize_key', (array) ( $kinds['in'] ?? array() ) ) ) );
            if ( empty( $out ) && empty( $in ) ) {
                return array();
            }

            $outs = empty( $out ) ? array( '' ) : $out;
            $ins  = empty( $in ) ? array( '' ) : $in;
            $args = array_merge( array( $this->table(), $conversation, empty( $out ) ? 0 : 1 ), $outs, array( empty( $in ) ? 0 : 1 ), $ins, array( $limit ) );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $ids = $wpdb->get_col( $wpdb->prepare( "SELECT message_id FROM %i WHERE conversation = %d AND ( ( %d = 1 AND direction = 'out' AND kind IN (" . implode( ',', array_fill( 0, count( $outs ), '%s' ) ) . ") ) OR ( %d = 1 AND direction = 'in' AND kind IN (" . implode( ',', array_fill( 0, count( $ins ), '%s' ) ) . ") ) ) AND message_id <> '' ORDER BY id DESC LIMIT %d", $args ) );

            return array_values( array_unique( array_reverse( array_map( 'strval', (array) $ids ) ) ) );
        }

        public function parent( int $conversation ): string {
            $thread = $this->thread( $conversation, 1 );

            return empty( $thread ) ? '' : (string) end( $thread );
        }

        public function taken_since( string $since, array $kinds = array( 'reply' ), string $address = '' ): int {
            global $wpdb;

            $table = $this->table();
            $kinds = array_values( array_filter( array_map( 'sanitize_key', $kinds ) ) );
            if ( empty( $kinds ) ) {
                return 0;
            }

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            if ( '' === $address ) {
                return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE direction = 'in' AND kind IN (" . implode( ',', array_fill( 0, count( $kinds ), '%s' ) ) . ') AND created_at >= %s', array_merge( array( $table ), $kinds, array( $since ) ) ) );
            }

            list( $value, $hashes ) = $this->address_match( $address );
            if ( empty( $hashes ) ) {
                return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE direction = 'in' AND kind IN (" . implode( ',', array_fill( 0, count( $kinds ), '%s' ) ) . ') AND created_at >= %s AND address = %s', array_merge( array( $table ), $kinds, array( $since, $value ) ) ) );
            }

            return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE direction = 'in' AND kind IN (" . implode( ',', array_fill( 0, count( $kinds ), '%s' ) ) . ') AND created_at >= %s AND ( address = %s OR address_hash IN (' . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ') )', array_merge( array( $table ), $kinds, array( $since, $value ), $hashes ) ) );
            // phpcs:enable
        }

        public function sent_to_since( string $kind, string $address, string $since ): bool {
            global $wpdb;

            list( $value, $hashes ) = $this->address_match( $address );

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            if ( empty( $hashes ) ) {
                return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM %i WHERE direction = 'out' AND kind = %s AND created_at >= %s AND address = %s LIMIT 1", $this->table(), $kind, $since, $value ) );
            }

            return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM %i WHERE direction = 'out' AND kind = %s AND created_at >= %s AND ( address = %s OR address_hash IN (" . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ') ) LIMIT 1', array_merge( array( $this->table(), $kind, $since, $value ), $hashes ) ) );
            // phpcs:enable
        }

        public function sent_about( int $conversation, string $kind ): bool {
            global $wpdb;

            return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM %i WHERE direction = 'out' AND kind = %s AND conversation = %d LIMIT 1", $this->table(), $kind, $conversation ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        private function typed( array $row ): array {
            foreach ( array( 'id', 'conversation', 'message', 'opens' ) as $key ) {
                if ( array_key_exists( $key, $row ) ) {
                    $row[ $key ] = (int) $row[ $key ];
                }
            }

            $read = $this->account->arg( 'read_address' );
            if ( is_callable( $read ) && '' !== (string) ( $row['address'] ?? '' ) ) {
                $row['address'] = (string) call_user_func( $read, (string) $row['address'], (string) ( $row['mid'] ?? '' ) );
            }
            unset( $row['address_hash'] );

            return $row;
        }
    }
}
