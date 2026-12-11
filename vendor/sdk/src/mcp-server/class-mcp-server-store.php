<?php
defined( 'ABSPATH' ) || exit;

if ( ! interface_exists( 'WordPlus_SDK_MCP_Server_Store' ) ) {
    interface WordPlus_SDK_MCP_Server_Store
    {
        public function insert( $kind, array $row );

        public function find( $kind, array $where );

        public function select( $kind, array $where );

        public function update( $kind, array $where, array $set );

        public function delete( $kind, array $where );

        public function expire( $before );

        public function install();

        public function uninstall();
    }
}

if ( ! class_exists( 'WordPlus_SDK_MCP_Server_Table' ) ) {
    final class WordPlus_SDK_MCP_Server_Table implements WordPlus_SDK_MCP_Server_Store
    {
        const SCHEMA = 1;

        const SCHEMA_OPTION = 'wordplus_mcp_server_db';

        const COLUMNS = array(
            'connections' => array(
                'id'         => '%d',
                'server'     => '%s',
                'kind'       => '%s',
                'user_id'    => '%d',
                'name'       => '%s',
                'client'     => '%s',
                'client_id'  => '%s',
                'scopes'     => '%s',
                'secret'     => '%s',
                'created_by' => '%d',
                'created_at' => '%d',
                'used_at'    => '%d',
            ),
            'clients'     => array(
                'id'            => '%d',
                'client_id'     => '%s',
                'kind'          => '%s',
                'name'          => '%s',
                'redirect_uris' => '%s',
                'auth_method'   => '%s',
                'secret'        => '%s',
                'grant_types'   => '%s',
                'fresh_until'   => '%d',
                'created_at'    => '%d',
                'used_at'       => '%d',
            ),
            'tokens'      => array(
                'id'           => '%d',
                'hash'         => '%s',
                'kind'         => '%s',
                'server'       => '%s',
                'client_id'    => '%s',
                'user_id'      => '%d',
                'connection'   => '%d',
                'family'       => '%s',
                'scopes'       => '%s',
                'resource'     => '%s',
                'redirect_uri' => '%s',
                'challenge'    => '%s',
                'expires_at'   => '%d',
                'used_at'      => '%d',
                'created_at'   => '%d',
            ),
        );

        private $ready = false;

        private function table( $kind )
        {
            global $wpdb;

            return $wpdb->prefix . 'wordplus_mcp_' . $kind;
        }

        public function install()
        {
            global $wpdb;

            if ( $this->ready || (int) get_option( self::SCHEMA_OPTION, 0 ) >= self::SCHEMA ) {
                $this->ready = true;

                return true;
            }

            require_once ABSPATH . 'wp-admin/includes/upgrade.php';

            $collate = $wpdb->get_charset_collate();

            dbDelta( "CREATE TABLE {$this->table( 'connections' )} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  server varchar(64) NOT NULL DEFAULT '',
  kind varchar(8) NOT NULL DEFAULT 'key',
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  name varchar(100) NOT NULL DEFAULT '',
  client varchar(190) NOT NULL DEFAULT '',
  client_id varchar(191) NOT NULL DEFAULT '',
  scopes varchar(255) NOT NULL DEFAULT '',
  secret char(64) NOT NULL DEFAULT '',
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at bigint(20) unsigned NOT NULL DEFAULT 0,
  used_at bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY server_user (server,user_id),
  KEY secret (secret),
  KEY client (client_id(100),user_id)
) {$collate};
CREATE TABLE {$this->table( 'clients' )} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id varchar(191) NOT NULL DEFAULT '',
  kind varchar(8) NOT NULL DEFAULT 'dcr',
  name varchar(190) NOT NULL DEFAULT '',
  redirect_uris text NOT NULL,
  auth_method varchar(30) NOT NULL DEFAULT 'none',
  secret char(64) NOT NULL DEFAULT '',
  grant_types varchar(100) NOT NULL DEFAULT '',
  fresh_until bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at bigint(20) unsigned NOT NULL DEFAULT 0,
  used_at bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY client_id (client_id),
  KEY created_at (created_at)
) {$collate};
CREATE TABLE {$this->table( 'tokens' )} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  hash char(64) NOT NULL DEFAULT '',
  kind varchar(8) NOT NULL DEFAULT '',
  server varchar(64) NOT NULL DEFAULT '',
  client_id varchar(191) NOT NULL DEFAULT '',
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  connection bigint(20) unsigned NOT NULL DEFAULT 0,
  family char(32) NOT NULL DEFAULT '',
  scopes varchar(255) NOT NULL DEFAULT '',
  resource varchar(500) NOT NULL DEFAULT '',
  redirect_uri varchar(500) NOT NULL DEFAULT '',
  challenge varchar(128) NOT NULL DEFAULT '',
  expires_at bigint(20) unsigned NOT NULL DEFAULT 0,
  used_at bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY hash (hash),
  KEY connection (connection),
  KEY family (family),
  KEY user_client (user_id,client_id(100)),
  KEY expires_at (expires_at)
) {$collate};" );

            foreach ( array_keys( self::COLUMNS ) as $kind ) {
                if ( $this->table( $kind ) !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $this->table( $kind ) ) ) ) ) {
                    return false;
                }
            }

            update_option( self::SCHEMA_OPTION, self::SCHEMA, false );
            $this->ready = true;

            return true;
        }

        public function uninstall()
        {
            global $wpdb;

            foreach ( array_keys( self::COLUMNS ) as $kind ) {
                $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $this->table( $kind ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
            }

            delete_option( self::SCHEMA_OPTION );
            $this->ready = false;
        }

        private static function known( $kind, array $columns )
        {
            return isset( self::COLUMNS[ $kind ] ) && array() === array_diff_key( $columns, self::COLUMNS[ $kind ] );
        }

        private static function formats( $kind, array $columns )
        {
            $formats = array();
            foreach ( array_keys( $columns ) as $column ) {
                $formats[] = self::COLUMNS[ $kind ][ $column ];
            }

            return $formats;
        }

        private static function checks( $kind, array $where )
        {
            $args = array();
            foreach ( self::COLUMNS[ $kind ] as $column => $type ) {
                $on     = array_key_exists( $column, $where );
                $args[] = $on ? 1 : 0;
                $args[] = '%d' === $type ? (int) ( $on ? $where[ $column ] : 0 ) : (string) ( $on ? $where[ $column ] : '' );
            }

            return $args;
        }

        private function typed( $kind, array $row )
        {
            foreach ( self::COLUMNS[ $kind ] as $column => $type ) {
                if ( array_key_exists( $column, $row ) ) {
                    $row[ $column ] = '%d' === $type ? (int) $row[ $column ] : (string) $row[ $column ];
                }
            }

            return $row;
        }

        public function insert( $kind, array $row )
        {
            global $wpdb;

            if ( ! $this->install() || ! isset( self::COLUMNS[ $kind ] ) ) {
                return 0;
            }

            $row = array_intersect_key( $row, self::COLUMNS[ $kind ] );

            return $wpdb->insert( $this->table( $kind ), $row, self::formats( $kind, $row ) ) ? (int) $wpdb->insert_id : 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        }

        public function find( $kind, array $where )
        {
            $rows = $this->rows( $kind, $where, 1 );

            return empty( $rows ) ? null : $rows[0];
        }

        public function select( $kind, array $where )
        {
            return $this->rows( $kind, $where, 0 );
        }

        private function rows( $kind, array $where, $limit )
        {
            global $wpdb;

            if ( ! self::known( $kind, $where ) || ! $this->install() ) {
                return array();
            }

            $c     = self::checks( $kind, $where );
            $limit = $limit > 0 ? (int) $limit : PHP_INT_MAX;

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            if ( 'connections' === $kind ) {
                $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wordplus_mcp_connections WHERE ( %d = 0 OR `id` = %d ) AND ( %d = 0 OR `server` = %s ) AND ( %d = 0 OR `kind` = %s ) AND ( %d = 0 OR `user_id` = %d ) AND ( %d = 0 OR `name` = %s ) AND ( %d = 0 OR `client` = %s ) AND ( %d = 0 OR `client_id` = %s ) AND ( %d = 0 OR `scopes` = %s ) AND ( %d = 0 OR `secret` = %s ) AND ( %d = 0 OR `created_by` = %d ) AND ( %d = 0 OR `created_at` = %d ) AND ( %d = 0 OR `used_at` = %d ) ORDER BY id ASC LIMIT %d", $c[0], $c[1], $c[2], $c[3], $c[4], $c[5], $c[6], $c[7], $c[8], $c[9], $c[10], $c[11], $c[12], $c[13], $c[14], $c[15], $c[16], $c[17], $c[18], $c[19], $c[20], $c[21], $c[22], $c[23], $limit ), ARRAY_A );
            } elseif ( 'clients' === $kind ) {
                $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wordplus_mcp_clients WHERE ( %d = 0 OR `id` = %d ) AND ( %d = 0 OR `client_id` = %s ) AND ( %d = 0 OR `kind` = %s ) AND ( %d = 0 OR `name` = %s ) AND ( %d = 0 OR `redirect_uris` = %s ) AND ( %d = 0 OR `auth_method` = %s ) AND ( %d = 0 OR `secret` = %s ) AND ( %d = 0 OR `grant_types` = %s ) AND ( %d = 0 OR `fresh_until` = %d ) AND ( %d = 0 OR `created_at` = %d ) AND ( %d = 0 OR `used_at` = %d ) ORDER BY id ASC LIMIT %d", $c[0], $c[1], $c[2], $c[3], $c[4], $c[5], $c[6], $c[7], $c[8], $c[9], $c[10], $c[11], $c[12], $c[13], $c[14], $c[15], $c[16], $c[17], $c[18], $c[19], $c[20], $c[21], $limit ), ARRAY_A );
            } else {
                $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wordplus_mcp_tokens WHERE ( %d = 0 OR `id` = %d ) AND ( %d = 0 OR `hash` = %s ) AND ( %d = 0 OR `kind` = %s ) AND ( %d = 0 OR `server` = %s ) AND ( %d = 0 OR `client_id` = %s ) AND ( %d = 0 OR `user_id` = %d ) AND ( %d = 0 OR `connection` = %d ) AND ( %d = 0 OR `family` = %s ) AND ( %d = 0 OR `scopes` = %s ) AND ( %d = 0 OR `resource` = %s ) AND ( %d = 0 OR `redirect_uri` = %s ) AND ( %d = 0 OR `challenge` = %s ) AND ( %d = 0 OR `expires_at` = %d ) AND ( %d = 0 OR `used_at` = %d ) AND ( %d = 0 OR `created_at` = %d ) ORDER BY id ASC LIMIT %d", $c[0], $c[1], $c[2], $c[3], $c[4], $c[5], $c[6], $c[7], $c[8], $c[9], $c[10], $c[11], $c[12], $c[13], $c[14], $c[15], $c[16], $c[17], $c[18], $c[19], $c[20], $c[21], $c[22], $c[23], $c[24], $c[25], $c[26], $c[27], $c[28], $c[29], $limit ), ARRAY_A );
            }
            // phpcs:enable

            $typed = array();
            foreach ( (array) $rows as $row ) {
                $typed[] = $this->typed( $kind, (array) $row );
            }

            return $typed;
        }

        public function update( $kind, array $where, array $set )
        {
            global $wpdb;

            $set = isset( self::COLUMNS[ $kind ] ) ? array_intersect_key( $set, self::COLUMNS[ $kind ] ) : array();
            if ( empty( $where ) || empty( $set ) || ! self::known( $kind, $where ) || ! $this->install() ) {
                return 0;
            }

            return (int) $wpdb->update( $this->table( $kind ), $set, $where, self::formats( $kind, $set ), self::formats( $kind, $where ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function delete( $kind, array $where )
        {
            global $wpdb;

            if ( empty( $where ) || ! self::known( $kind, $where ) || ! $this->install() ) {
                return 0;
            }

            return (int) $wpdb->delete( $this->table( $kind ), $where, self::formats( $kind, $where ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function expire( $before )
        {
            global $wpdb;

            if ( (int) get_option( self::SCHEMA_OPTION, 0 ) < self::SCHEMA ) {
                return 0;
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wordplus_mcp_tokens WHERE expires_at < %d", (int) $before ) );
        }
    }
}
