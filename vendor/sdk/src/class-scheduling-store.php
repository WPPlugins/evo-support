<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Scheduling_Store' ) ) {
    final class WordPlus_SDK_Scheduling_Store
    {
        const SCHEMA = 3;

        const SCHEMA_OPTION = 'wordplus_scheduling_db';

        const TABLES = array( 'schedules', 'busy', 'feeds' );

        const BOOKED = 1;
        const HELD   = 2;
        const BLOCKED = 3;
        const FEED   = 4;

        private $ready = null;

        public function table( $name )
        {
            global $wpdb;

            return $wpdb->prefix . 'wordplus_sched_' . $name;
        }

        public function exists()
        {
            if ( null === $this->ready ) {
                $this->ready = (int) get_option( self::SCHEMA_OPTION, 0 ) >= 1;
            }

            return $this->ready;
        }

        public static function what( array $row )
        {
            $kind = (int) $row['kind'];

            return array(
                'people'    => (int) $row['user_id'] > 0 ? array( (int) $row['user_id'] ) : array(),
                'resources' => '' !== (string) $row['resource_ref'] ? array( (string) $row['resource_ref'] ) : array(),
                'group'     => (string) $row['grp'],
                'starts_at' => (int) $row['starts_at'],
                'ends_at'   => (int) $row['ends_at'],
                'state'     => self::BOOKED === $kind ? 'booked' : ( self::HELD === $kind ? 'held' : 'blocked' ),
            );
        }

        public static function origin()
        {
            return method_exists( 'WordPlus_SDK', 'site_state' ) ? (string) WordPlus_SDK::site_state()['origin'] : '';
        }

        public function schema()
        {
            global $wpdb;

            $collate   = $wpdb->get_charset_collate();
            $schedules = $this->table( 'schedules' );
            $busy      = $this->table( 'busy' );
            $feeds     = $this->table( 'feeds' );

            return array(
                "CREATE TABLE {$schedules} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  plugin varchar(64) NOT NULL DEFAULT '',
  owner_ref varchar(64) NOT NULL DEFAULT '',
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  tz varchar(64) NOT NULL DEFAULT 'UTC',
  rules longtext NULL,
  created_at bigint(20) NOT NULL DEFAULT 0,
  updated_at bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY owner (plugin,owner_ref),
  KEY person (user_id)
) {$collate};",
                "CREATE TABLE {$busy} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  resource_ref varchar(64) NOT NULL DEFAULT '',
  plugin varchar(64) NOT NULL DEFAULT '',
  ref varchar(64) NOT NULL DEFAULT '',
  grp varchar(64) NOT NULL DEFAULT '',
  kind tinyint(3) unsigned NOT NULL DEFAULT 1,
  starts_at bigint(20) NOT NULL DEFAULT 0,
  ends_at bigint(20) NOT NULL DEFAULT 0,
  seats smallint(5) unsigned NOT NULL DEFAULT 1,
  capacity smallint(5) unsigned NOT NULL DEFAULT 1,
  expires_at bigint(20) NOT NULL DEFAULT 0,
  holder bigint(20) unsigned NOT NULL DEFAULT 0,
  told tinyint(1) unsigned NOT NULL DEFAULT 0,
  feed_id bigint(20) unsigned NOT NULL DEFAULT 0,
  note varchar(255) NOT NULL DEFAULT '',
  origin varchar(191) NOT NULL DEFAULT '',
  created_at bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY ref (plugin,ref),
  KEY person (user_id,ends_at),
  KEY resource (resource_ref,ends_at),
  KEY holds (kind,expires_at),
  KEY holder (holder,kind,expires_at),
  KEY feed (feed_id)
) {$collate};",
                "CREATE TABLE {$feeds} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  url_sealed text NULL,
  url_hash char(64) NOT NULL DEFAULT '',
  label varchar(100) NOT NULL DEFAULT '',
  host varchar(64) NOT NULL DEFAULT '',
  etag varchar(255) NOT NULL DEFAULT '',
  modified varchar(64) NOT NULL DEFAULT '',
  fetched_at bigint(20) NOT NULL DEFAULT 0,
  ok_at bigint(20) NOT NULL DEFAULT 0,
  read_at bigint(20) NOT NULL DEFAULT 0,
  due_at bigint(20) NOT NULL DEFAULT 0,
  fails smallint(5) unsigned NOT NULL DEFAULT 0,
  stopped_at bigint(20) NOT NULL DEFAULT 0,
  events int(10) unsigned NOT NULL DEFAULT 0,
  skipped int(10) unsigned NOT NULL DEFAULT 0,
  error varchar(255) NOT NULL DEFAULT '',
  origin varchar(191) NOT NULL DEFAULT '',
  created_at bigint(20) NOT NULL DEFAULT 0,
  updated_at bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY address (user_id,url_hash),
  KEY due (fetched_at),
  KEY next (stopped_at,due_at)
) {$collate};",
            );
        }

        public function install()
        {
            global $wpdb;

            if ( (int) get_option( self::SCHEMA_OPTION, 0 ) >= self::SCHEMA ) {
                $this->ready = true;

                return true;
            }

            if ( ! function_exists( 'dbDelta' ) ) {
                require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            }

            dbDelta( $this->schema() );

            foreach ( self::TABLES as $name ) {
                if ( $this->table( $name ) !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $this->table( $name ) ) ) ) ) {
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

            foreach ( self::TABLES as $name ) {
                $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $this->table( $name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
            }

            delete_option( self::SCHEMA_OPTION );
            $this->ready = false;
        }

        public function schedules( array $ids )
        {
            global $wpdb;

            $ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );

            if ( ! $ids || ! $this->exists() ) {
                return array();
            }

            return $this->read( fn () => $wpdb->query( $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}wordplus_sched_schedules WHERE id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') ORDER BY id',
                $ids
            ) ) );
        }

        public function owned( $plugin, array $refs )
        {
            global $wpdb;

            $refs = array_values( array_unique( array_map( 'strval', $refs ) ) );

            if ( ! $refs || ! $this->exists() ) {
                return array();
            }

            return $this->read( fn () => $wpdb->query( $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}wordplus_sched_schedules WHERE plugin = %s AND owner_ref IN (" . implode( ',', array_fill( 0, count( $refs ), '%s' ) ) . ') ORDER BY id',
                array_merge( array( (string) $plugin ), $refs )
            ) ) );
        }

        public function of_person( $user_id, $plugin = '' )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return array();
            }

            if ( '' === (string) $plugin ) {
                return $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wordplus_sched_schedules WHERE user_id = %d ORDER BY id", (int) $user_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            }

            return $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wordplus_sched_schedules WHERE user_id = %d AND plugin = %s ORDER BY id", (int) $user_id, (string) $plugin ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function insert_schedule( array $fields )
        {
            global $wpdb;

            $quiet = $wpdb->suppress_errors( true );
            $done  = $wpdb->insert( $this->table( 'schedules' ), $fields );
            $wpdb->suppress_errors( $quiet );

            return false === $done ? 0 : (int) $wpdb->insert_id;
        }

        public function update_schedule( $id, array $fields )
        {
            global $wpdb;

            return false !== $wpdb->update( $this->table( 'schedules' ), $fields, array( 'id' => (int) $id ), self::formats( $fields ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        private static function formats( array $fields )
        {
            return array_map( static function ( $value ) {
                return is_int( $value ) ? '%d' : '%s';
            }, array_values( $fields ) );
        }

        public function delete_schedule( $id )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return 0;
            }

            $done = $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wordplus_sched_schedules WHERE id = %d", (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return false === $done ? false : (int) $done;
        }

        public function busy( array $users, array $resources, $from, $to, $now, $limit )
        {
            global $wpdb;

            $users     = array_values( array_unique( array_filter( array_map( 'intval', $users ) ) ) );
            $resources = array_values( array_unique( array_filter( array_map( 'strval', $resources ), 'strlen' ) ) );

            if ( ( ! $users && ! $resources ) || ! $this->exists() ) {
                return array();
            }

            $who   = $users ? $users : array( 0 );
            $which = $resources ? $resources : array( '' );
            $tail  = array( (int) $from, (int) $to, self::origin(), self::HELD, (int) $now );
            $args  = array_merge( array( $users ? 1 : 0 ), $who, $tail, array( $resources ? 1 : 0 ), $which, $tail, array( (int) $limit ) );

            return $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, resource_ref, plugin, grp, kind, starts_at, ends_at, seats FROM {$wpdb->prefix}wordplus_sched_busy WHERE %d = 1 AND user_id IN (" . implode( ',', array_fill( 0, count( $who ), '%d' ) ) . ") AND ends_at > %d AND starts_at < %d AND origin IN ('', %s) AND ( kind <> %d OR expires_at > %d ) UNION SELECT id, user_id, resource_ref, plugin, grp, kind, starts_at, ends_at, seats FROM {$wpdb->prefix}wordplus_sched_busy WHERE %d = 1 AND resource_ref IN (" . implode( ',', array_fill( 0, count( $which ), '%s' ) ) . ") AND ends_at > %d AND starts_at < %d AND origin IN ('', %s) AND ( kind <> %d OR expires_at > %d ) ORDER BY starts_at, id LIMIT %d", $args ) ) );
        }

        const ROW = 'id, user_id, resource_ref, plugin, ref, grp, kind, starts_at, ends_at, seats, capacity, expires_at, holder, told, note, origin, created_at';

        public function row( $plugin, $ref, $lock = false )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return null;
            }

            if ( $lock ) {
                $rows = $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, resource_ref, plugin, ref, grp, kind, starts_at, ends_at, seats, capacity, expires_at, holder, told, note, origin, created_at FROM {$wpdb->prefix}wordplus_sched_busy WHERE plugin = %s AND ref = %s FOR UPDATE", (string) $plugin, (string) $ref ) ) );
            } else {
                $rows = $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, resource_ref, plugin, ref, grp, kind, starts_at, ends_at, seats, capacity, expires_at, holder, told, note, origin, created_at FROM {$wpdb->prefix}wordplus_sched_busy WHERE plugin = %s AND ref = %s", (string) $plugin, (string) $ref ) ) );
            }

            return is_wp_error( $rows ) ? $rows : ( $rows ? $rows[0] : null );
        }

        public function row_by_id( $id, $lock = false )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return null;
            }

            if ( $lock ) {
                $rows = $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, resource_ref, plugin, ref, grp, kind, starts_at, ends_at, seats, capacity, expires_at, holder, told, note, origin, created_at FROM {$wpdb->prefix}wordplus_sched_busy WHERE id = %d FOR UPDATE", (int) $id ) ) );
            } else {
                $rows = $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, resource_ref, plugin, ref, grp, kind, starts_at, ends_at, seats, capacity, expires_at, holder, told, note, origin, created_at FROM {$wpdb->prefix}wordplus_sched_busy WHERE id = %d", (int) $id ) ) );
            }

            return is_wp_error( $rows ) ? $rows : ( $rows ? $rows[0] : null );
        }

        public function timeline( array $users, array $resources, $from, $to, $now, $except = 0 )
        {
            global $wpdb;

            $users     = array_values( array_unique( array_filter( array_map( 'intval', $users ) ) ) );
            $resources = array_values( array_unique( array_filter( array_map( 'strval', $resources ), 'strlen' ) ) );
            $tail      = array( (int) $from, (int) $to, self::origin(), self::HELD, (int) $now, (int) $except );
            $found     = array();
            $asks      = array();

            if ( $users ) {
                $asks[] = fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, resource_ref, plugin, ref, grp, kind, starts_at, ends_at, seats, capacity, expires_at, holder, told, note, origin, created_at FROM {$wpdb->prefix}wordplus_sched_busy WHERE user_id IN (" . implode( ',', array_fill( 0, count( $users ), '%d' ) ) . ") AND ends_at > %d AND starts_at < %d AND origin IN ('', %s) AND ( kind <> %d OR expires_at > %d ) AND id <> %d ORDER BY starts_at, id", array_merge( $users, $tail ) ) );
            }

            if ( $resources ) {
                $asks[] = fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, resource_ref, plugin, ref, grp, kind, starts_at, ends_at, seats, capacity, expires_at, holder, told, note, origin, created_at FROM {$wpdb->prefix}wordplus_sched_busy WHERE resource_ref IN (" . implode( ',', array_fill( 0, count( $resources ), '%s' ) ) . ") AND ends_at > %d AND starts_at < %d AND origin IN ('', %s) AND ( kind <> %d OR expires_at > %d ) AND id <> %d ORDER BY starts_at, id", array_merge( $resources, $tail ) ) );
            }

            foreach ( $asks as $ask ) {
                $rows = $this->read( $ask );

                if ( is_wp_error( $rows ) ) {
                    return $rows;
                }

                foreach ( $rows as $row ) {
                    $found[ (int) $row['id'] ] = $row;
                }
            }

            return array_values( $found );
        }

        public function open_holds( $holder, $plugin, $now )
        {
            global $wpdb;

            $rows = $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT COUNT(*) AS n FROM {$wpdb->prefix}wordplus_sched_busy WHERE holder = %d AND kind = %d AND expires_at > %d AND plugin = %s AND origin = %s", (int) $holder, self::HELD, (int) $now, (string) $plugin, self::origin() ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return is_wp_error( $rows ) ? $rows : (int) $rows[0]['n'];
        }

        public function last_made( array $users, $plugin, $since )
        {
            global $wpdb;

            $users = array_values( array_unique( array_filter( array_map( 'intval', $users ) ) ) );

            if ( ! $users ) {
                return array();
            }

            $rows = $this->read( fn () => $wpdb->query( $wpdb->prepare(
                "SELECT user_id, MAX(created_at) AS made FROM {$wpdb->prefix}wordplus_sched_busy WHERE user_id IN (" . implode( ',', array_fill( 0, count( $users ), '%d' ) ) . ") AND ends_at > %d AND plugin = %s AND kind IN (%d, %d) AND origin IN ('', %s) GROUP BY user_id",
                array_merge( $users, array( (int) $since, (string) $plugin, self::BOOKED, self::HELD, self::origin() ) )
            ) ) );

            if ( is_wp_error( $rows ) ) {
                return $rows;
            }

            $made = array();

            foreach ( $rows as $row ) {
                $made[ (int) $row['user_id'] ] = (int) $row['made'];
            }

            return $made;
        }

        public function insert_busy( array $fields )
        {
            global $wpdb;

            $quiet = $wpdb->suppress_errors( true );
            $done  = $wpdb->insert( $this->table( 'busy' ), $fields );
            $wpdb->suppress_errors( $quiet );

            if ( false === $done ) {
                $this->failed = (string) $wpdb->last_error;

                return preg_match( '/Duplicate entry|UNIQUE/i', $this->failed ) ? 0 : false;
            }

            return (int) $wpdb->insert_id;
        }

        public function update_busy( $id, array $fields, array $where = array() )
        {
            global $wpdb;

            $match = array_merge( array( 'id' => (int) $id ), $where );

            return $this->write( fn () => $wpdb->update( $this->table( 'busy' ), $fields, $match, self::formats( $fields ), self::formats( $match ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function delete_busy( $id )
        {
            global $wpdb;

            return $this->write( fn () => $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wordplus_sched_busy WHERE id = %d", (int) $id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function blocks( $user_id, $resource, $from, $to, $limit )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return array();
            }

            if ( $user_id > 0 ) {
                return $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, resource_ref, plugin, ref, grp, kind, starts_at, ends_at, seats, capacity, expires_at, holder, told, note, origin, created_at FROM {$wpdb->prefix}wordplus_sched_busy WHERE user_id = %d AND kind = %d AND ends_at > %d AND starts_at < %d AND origin IN ('', %s) ORDER BY starts_at, id LIMIT %d", (int) $user_id, self::BLOCKED, (int) $from, (int) $to, self::origin(), (int) $limit ) ) );
            }

            return $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, resource_ref, plugin, ref, grp, kind, starts_at, ends_at, seats, capacity, expires_at, holder, told, note, origin, created_at FROM {$wpdb->prefix}wordplus_sched_busy WHERE resource_ref = %s AND kind = %d AND ends_at > %d AND starts_at < %d AND origin IN ('', %s) ORDER BY starts_at, id LIMIT %d", (string) $resource, self::BLOCKED, (int) $from, (int) $to, self::origin(), (int) $limit ) ) );
        }

        private $failed = '';

        public function transaction( callable $run )
        {
            global $wpdb;

            if ( method_exists( 'WordPlus_SDK', 'transaction' ) ) {
                return WordPlus_SDK::transaction( function () use ( $run ) {
                    $this->failed = '';
                    $result       = $run();

                    return WordPlus_SDK::rolled_back( $this->failed ) ? new WP_Error( 'wordplus_scheduling_db', $this->failed ) : $result;
                }, 'wordplus_scheduling_db' );
            }

            for ( $try = 1; ; $try++ ) {
                $this->failed = '';

                if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
                    return new WP_Error( 'wordplus_read_failed', (string) $wpdb->last_error );
                }

                try {
                    $result = $run();
                } catch ( \Throwable $e ) {
                    $wpdb->query( 'ROLLBACK' );
                    throw $e;
                }

                if ( ! is_wp_error( $result ) ) {
                    if ( false !== $wpdb->query( 'COMMIT' ) ) {
                        return $result;
                    }

                    $this->failed = (string) $wpdb->last_error;
                    $result       = new WP_Error( 'wordplus_scheduling_db', $this->failed );
                }

                $again = $try < 3 && preg_match( '/Deadlock found|Lock wait timeout/i', $this->failed );
                $wpdb->query( 'ROLLBACK' );

                if ( ! $again ) {
                    return $result;
                }
            }
        }

        public static function lock_name( $key )
        {
            global $wpdb;

            return 'wplus_sched_' . md5( ( defined( 'DB_NAME' ) ? DB_NAME : '' ) . '|' . $wpdb->prefix . '|' . $key );
        }

        public function lock( array $keys, $wait )
        {
            global $wpdb;

            $names = array_values( array_unique( array_map( array( __CLASS__, 'lock_name' ), $keys ) ) );
            $held  = array();
            sort( $names );

            foreach ( $names as $name ) {
                $got = $this->read( fn () => $wpdb->query( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d) AS got', $name, (int) $wait ) ) );

                if ( is_wp_error( $got ) || ! $got || 1 !== (int) $got[0]['got'] ) {
                    $this->unlock( $held );

                    return is_wp_error( $got ) ? $got : new WP_Error( 'wordplus_scheduling_locked', $name );
                }

                $held[] = $name;
            }

            if ( count( $held ) > 1 ) {
                $first = $this->read( fn () => $wpdb->query( $wpdb->prepare( 'SELECT IS_USED_LOCK(%s) = CONNECTION_ID() AS got', $held[0] ) ) );

                if ( is_wp_error( $first ) || ! $first || 1 !== (int) $first[0]['got'] ) {
                    $this->unlock( $held );

                    return is_wp_error( $first ) ? $first : $this->lock( array( '*' ), $wait );
                }
            }

            return $held;
        }

        public function unlock( array $names )
        {
            global $wpdb;

            foreach ( array_reverse( $names ) as $name ) {
                $this->read( fn () => $wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s) AS got', $name ) ) );
            }
        }

        public function ran_out( $now, $limit )
        {
            global $wpdb;

            return $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, resource_ref, plugin, ref, grp, kind, starts_at, ends_at, seats, capacity, expires_at, holder, told, note, origin, created_at FROM {$wpdb->prefix}wordplus_sched_busy WHERE kind = %d AND expires_at <= %d AND told = 0 AND origin = %s ORDER BY expires_at, id LIMIT %d", self::HELD, (int) $now, self::origin(), (int) $limit ) ) );
        }

        public function tell( $id, $now )
        {
            global $wpdb;

            return 1 === $this->write( fn () => $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}wordplus_sched_busy SET told = 1 WHERE id = %d AND kind = %d AND expires_at <= %d AND told = 0", (int) $id, self::HELD, (int) $now ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function stale( $before, $limit )
        {
            global $wpdb;

            $rows = $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}wordplus_sched_busy WHERE kind = %d AND expires_at <= %d AND told = 1 AND origin = %s ORDER BY expires_at, id LIMIT %d", self::HELD, (int) $before, self::origin(), (int) $limit ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return is_wp_error( $rows ) ? $rows : array_map( 'intval', array_column( $rows, 'id' ) );
        }

        public function delete_stale( array $ids, $before )
        {
            global $wpdb;

            $ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );

            if ( ! $ids ) {
                return 0;
            }

            return $this->write( fn () => $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wordplus_sched_busy WHERE id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') AND kind = %d AND expires_at <= %d AND told = 1', array_merge( $ids, array( self::HELD, (int) $before ) ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function next_due( $grace )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return null;
            }

            $rows = $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT MIN( CASE WHEN told = 0 THEN expires_at ELSE expires_at + %d END ) AS due FROM {$wpdb->prefix}wordplus_sched_busy WHERE kind = %d AND origin = %s", (int) $grace, self::HELD, self::origin() ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return is_wp_error( $rows ) || ! $rows || null === $rows[0]['due'] ? null : (int) $rows[0]['due'];
        }

        public function person_busy( $user_id, $limit, $offset )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return array();
            }

            return $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wordplus_sched_busy WHERE user_id = %d UNION SELECT * FROM {$wpdb->prefix}wordplus_sched_busy WHERE holder = %d ORDER BY id LIMIT %d OFFSET %d", (int) $user_id, (int) $user_id, (int) $limit, (int) $offset ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function erasable( $user_id, $now )
        {
            global $wpdb;

            $found = array();

            $asks = array(
                fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, resource_ref, plugin, ref, grp, kind, starts_at, ends_at, seats, capacity, expires_at, holder, told, note, origin, created_at FROM {$wpdb->prefix}wordplus_sched_busy WHERE user_id = %d AND ends_at > %d AND kind IN (%d, %d) AND plugin <> '' AND origin = %s ORDER BY id", (int) $user_id, (int) $now, self::BOOKED, self::HELD, self::origin() ) ),
                fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, resource_ref, plugin, ref, grp, kind, starts_at, ends_at, seats, capacity, expires_at, holder, told, note, origin, created_at FROM {$wpdb->prefix}wordplus_sched_busy WHERE holder = %d AND ends_at > %d AND kind IN (%d, %d) AND plugin <> '' AND origin = %s ORDER BY id", (int) $user_id, (int) $now, self::BOOKED, self::HELD, self::origin() ) ),
            );

            foreach ( $asks as $ask ) {
                $rows = $this->read( $ask );

                if ( is_wp_error( $rows ) ) {
                    return $rows;
                }

                foreach ( $rows as $row ) {
                    $found[ (int) $row['id'] ] = $row;
                }
            }

            ksort( $found );

            return array_values( $found );
        }

        public function person_feeds( $user_id )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return array();
            }

            return $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT id, label, fetched_at, ok_at, error, origin, created_at FROM {$wpdb->prefix}wordplus_sched_feeds WHERE user_id = %d ORDER BY id", (int) $user_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        const FEED_ROW = 'id, user_id, label, host, fetched_at, ok_at, read_at, due_at, fails, stopped_at, events, skipped, error, origin, created_at, updated_at';

        public function feeds_of( $user_id )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return array();
            }

            return $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, label, host, fetched_at, ok_at, read_at, due_at, fails, stopped_at, events, skipped, error, origin, created_at, updated_at FROM {$wpdb->prefix}wordplus_sched_feeds WHERE user_id = %d AND origin IN ('', %s) ORDER BY id", (int) $user_id, self::origin() ) ) );
        }

        public function feed( $id )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return null;
            }

            $rows = $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, label, host, fetched_at, ok_at, read_at, due_at, fails, stopped_at, events, skipped, error, origin, created_at, updated_at, url_sealed, etag, modified FROM {$wpdb->prefix}wordplus_sched_feeds WHERE id = %d", (int) $id ) ) );

            return is_wp_error( $rows ) ? $rows : ( $rows ? $rows[0] : null );
        }

        public function insert_feed( array $fields )
        {
            global $wpdb;

            $quiet = $wpdb->suppress_errors( true );
            $done  = $wpdb->insert( $this->table( 'feeds' ), $fields );
            $wpdb->suppress_errors( $quiet );

            if ( false === $done ) {
                return preg_match( '/Duplicate entry|UNIQUE/i', (string) $wpdb->last_error ) ? 0 : false;
            }

            return (int) $wpdb->insert_id;
        }

        public function update_feed( $id, array $fields )
        {
            global $wpdb;

            return $this->write( fn () => $wpdb->update( $this->table( 'feeds' ), $fields, array( 'id' => (int) $id ), self::formats( $fields ), array( '%d' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function count_feeds( $user_id )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return 0;
            }

            $rows = $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT COUNT(*) AS n FROM {$wpdb->prefix}wordplus_sched_feeds WHERE user_id = %d AND origin = %s", (int) $user_id, self::origin() ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return is_wp_error( $rows ) ? $rows : (int) $rows[0]['n'];
        }

        public function due_feeds( $now, $limit )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return array();
            }

            return $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT id, user_id, label, host, fetched_at, ok_at, read_at, due_at, fails, stopped_at, events, skipped, error, origin, created_at, updated_at, url_sealed, etag, modified FROM {$wpdb->prefix}wordplus_sched_feeds WHERE stopped_at = 0 AND due_at <= %d AND origin = %s ORDER BY due_at, id LIMIT %d", (int) $now, self::origin(), (int) $limit ) ) );
        }

        public function next_feed()
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return null;
            }

            $rows = $this->read( fn () => $wpdb->query( $wpdb->prepare( "SELECT MIN(due_at) AS due FROM {$wpdb->prefix}wordplus_sched_feeds WHERE stopped_at = 0 AND origin = %s", self::origin() ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return is_wp_error( $rows ) || ! $rows || null === $rows[0]['due'] ? null : (int) $rows[0]['due'];
        }

        public function replace_feed( $feed_id, $user_id, array $spans, $now )
        {
            global $wpdb;

            $feed_id = (int) $feed_id;
            $origin  = self::origin();

            return $this->transaction( function () use ( $wpdb, $feed_id, $user_id, $spans, $now, $origin ) {
                if ( false === $this->write( fn () => $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wordplus_sched_busy WHERE feed_id = %d AND kind = %d", $feed_id, self::FEED ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    return new WP_Error( 'wordplus_scheduling_not_saved', $this->failed );
                }

                foreach ( array_values( $spans ) as $n => $span ) {
                    $row = array(
                        'user_id'      => (int) $user_id,
                        'resource_ref' => '',
                        'plugin'       => '',
                        'ref'          => 'feed:' . $feed_id . ':' . $n,
                        'grp'          => '',
                        'kind'         => self::FEED,
                        'starts_at'    => (int) $span[0],
                        'ends_at'      => (int) $span[1],
                        'seats'        => 1,
                        'capacity'     => 1,
                        'expires_at'   => 0,
                        'holder'       => 0,
                        'told'         => 0,
                        'feed_id'      => $feed_id,
                        'note'         => '',
                        'origin'       => $origin,
                        'created_at'   => (int) $now,
                    );

                    if ( false === $this->write( fn () => $wpdb->insert( $this->table( 'busy' ), $row, self::formats( $row ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
                        return new WP_Error( 'wordplus_scheduling_not_saved', $this->failed );
                    }
                }

                return true;
            } );
        }

        public function delete_feed( $feed_id )
        {
            global $wpdb;

            $feed_id = (int) $feed_id;

            return $this->transaction( function () use ( $wpdb, $feed_id ) {
                $rows = $this->write( fn () => $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wordplus_sched_busy WHERE feed_id = %d AND kind = %d", $feed_id, self::FEED ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $feed = false === $rows ? false : $this->write( fn () => $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wordplus_sched_feeds WHERE id = %d", $feed_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

                return false === $feed ? new WP_Error( 'wordplus_scheduling_not_saved', $this->failed ) : true;
            } );
        }

        public function erase_person( $user_id )
        {
            global $wpdb;

            $user_id = (int) $user_id;
            $origin  = self::origin();

            if ( $user_id <= 0 || ! $this->exists() ) {
                return array( 'removed' => 0, 'kept' => 0 );
            }

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $steps = array(
                fn () => $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wordplus_sched_schedules WHERE user_id = %d", $user_id ) ),
                fn () => $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wordplus_sched_busy WHERE user_id = %d AND resource_ref = '' AND origin = %s", $user_id, $origin ) ),
                fn () => $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}wordplus_sched_busy SET user_id = 0, note = '' WHERE user_id = %d AND resource_ref <> '' AND origin = %s", $user_id, $origin ) ),
                fn () => $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}wordplus_sched_busy SET holder = 0 WHERE holder = %d AND origin = %s", $user_id, $origin ) ),
                fn () => $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wordplus_sched_feeds WHERE user_id = %d AND origin = %s", $user_id, $origin ) ),
            );
            // phpcs:enable
            $removed = 0;

            foreach ( $steps as $step ) {
                $done = $step();

                if ( false === $done ) {
                    return new WP_Error( 'wordplus_scheduling_not_erased', (string) $wpdb->last_error );
                }

                $removed += (int) $done;
            }

            $kept = $this->read( fn () => $wpdb->query( $wpdb->prepare(
                "SELECT ( SELECT COUNT(*) FROM {$wpdb->prefix}wordplus_sched_busy WHERE user_id = %d OR holder = %d ) + ( SELECT COUNT(*) FROM {$wpdb->prefix}wordplus_sched_feeds WHERE user_id = %d ) AS n",
                $user_id,
                $user_id,
                $user_id
            ) ) );

            return array( 'removed' => $removed, 'kept' => is_wp_error( $kept ) || ! $kept ? 0 : (int) $kept[0]['n'] );
        }

        private function read( callable $query )
        {
            $rows = WordPlus_SDK::read( $query );

            if ( is_wp_error( $rows ) ) {
                $this->failed = $rows->get_error_message();

                return $rows;
            }

            return array_map( function ( $row ) {
                return (array) $row;
            }, $rows );
        }

        private function write( callable $statement )
        {
            global $wpdb;

            $quiet = $wpdb->suppress_errors( true );
            $done  = $statement();
            $wpdb->suppress_errors( $quiet );

            if ( false === $done ) {
                $this->failed = (string) $wpdb->last_error;
            }

            return false === $done ? false : (int) $done;
        }
    }
}
