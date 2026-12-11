<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Browsing' ) ) {
    final class WordPlus_SDK_Browsing
    {
        const SCHEMA = 4;

        const SCHEMA_OPTION = 'wordplus_browsing_db';

        const INTERVAL = 20;

        const ONLINE_FOR = 50;

        const NEW_VISIT_AFTER = 1800;

        const SOON = 10;

        const PAGES = 30;

        const KEEP_DAYS = 30;

        const CLEAN_SLICE = 5000;
        const CLEAN_FOR   = 5;

        const SEARCH = array(
            'google.'       => 'Google',
            'bing.'         => 'Bing',
            'duckduckgo.'   => 'DuckDuckGo',
            'yahoo.'        => 'Yahoo',
            'yandex.'       => 'Yandex',
            'baidu.'        => 'Baidu',
            'ecosia.'       => 'Ecosia',
            'search.brave.' => 'Brave',
            'qwant.'        => 'Qwant',
        );

        const SOCIAL = array(
            'facebook.'  => 'Facebook',
            'instagram.' => 'Instagram',
            't.co'       => 'X',
            'twitter.'   => 'X',
            'x.com'      => 'X',
            'linkedin.'  => 'LinkedIn',
            'pinterest.' => 'Pinterest',
            'reddit.'    => 'Reddit',
            'youtube.'   => 'YouTube',
            'tiktok.'    => 'TikTok',
            'threads.'   => 'Threads',
            'bsky.'      => 'Bluesky',
        );

        private $sdk;

        private $ready = false;

        public function __construct( $sdk = null )
        {
            $this->sdk = $sdk;
        }

        public function api()
        {
            return 1;
        }

        public function table()
        {
            global $wpdb;

            return $wpdb->prefix . 'wordplus_visits';
        }

        public function exists()
        {
            return (int) get_option( self::SCHEMA_OPTION, 0 ) >= 1;
        }

        public function install()
        {
            global $wpdb;

            if ( $this->ready || (int) get_option( self::SCHEMA_OPTION, 0 ) >= self::SCHEMA ) {
                $this->ready = true;

                return true;
            }

            require_once ABSPATH . 'wp-admin/includes/upgrade.php';

            $table   = $this->table();
            $collate = $wpdb->get_charset_collate();

            dbDelta( "CREATE TABLE {$wpdb->prefix}wordplus_visits (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  person bigint(20) NOT NULL DEFAULT 0,
  url varchar(500) NOT NULL DEFAULT '',
  title varchar(255) NOT NULL DEFAULT '',
  kind varchar(20) NOT NULL DEFAULT '',
  pages longtext NOT NULL,
  count int(10) unsigned NOT NULL DEFAULT 0,
  source varchar(20) NOT NULL DEFAULT '',
  referrer varchar(190) NOT NULL DEFAULT '',
  referrer_url varchar(500) NOT NULL DEFAULT '',
  started_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  page_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  last_seen datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  ended_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  entry_url varchar(500) NOT NULL DEFAULT '',
  entry_title varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY person (person,id),
  KEY last_seen (last_seen)
) {$collate};" );

            if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
                return false;
            }

            update_option( self::SCHEMA_OPTION, self::SCHEMA, false );
            $this->ready = true;

            return true;
        }

        public function uninstall()
        {
            global $wpdb;

            $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wordplus_visits" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
            delete_option( self::SCHEMA_OPTION );
            $this->ready = false;
        }

        public function person()
        {
            $user = get_current_user_id();

            if ( $user > 0 ) {
                return (int) $user;
            }

            $registry = function_exists( 'wordplus_visitors' ) ? wordplus_visitors() : null;
            $visitor  = $registry ? (int) $registry->current() : 0;

            return $visitor < 0 ? $visitor : 0;
        }

        private static function typed( $row )
        {
            if ( ! is_array( $row ) ) {
                return null;
            }

            $pages = json_decode( (string) $row['pages'], true );

            $row['id']     = (int) $row['id'];
            $row['person'] = (int) $row['person'];
            $row['count']  = (int) $row['count'];
            $row['pages']  = is_array( $pages ) ? $pages : array();

            return $row;
        }

        public function find( $id )
        {
            global $wpdb;

            if ( (int) $id <= 0 || ! $this->exists() ) {
                return null;
            }

            $table = $this->table();

            return self::typed( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wordplus_visits WHERE id = %d", (int) $id ), ARRAY_A ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function latest( $person )
        {
            global $wpdb;

            if ( 0 === (int) $person || ! $this->exists() ) {
                return null;
            }

            $table = $this->table();

            return self::typed( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wordplus_visits WHERE person = %d ORDER BY id DESC LIMIT 1", (int) $person ), ARRAY_A ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function latest_many( array $people )
        {
            global $wpdb;

            $people = array_values( array_unique( array_filter( array_map( 'intval', $people ) ) ) );
            $found  = array_fill_keys( $people, null );

            if ( empty( $people ) || ! $this->exists() ) {
                return $found;
            }

            $table = $this->table();
            $rows  = $wpdb->get_results( $wpdb->prepare( "SELECT v.* FROM {$wpdb->prefix}wordplus_visits v JOIN ( SELECT MAX(id) AS id FROM {$wpdb->prefix}wordplus_visits WHERE person IN (" . implode( ',', array_fill( 0, count( $people ), '%d' ) ) . ') GROUP BY person ) l ON l.id = v.id', ...$people ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            foreach ( (array) $rows as $row ) {
                $visit = self::typed( $row );

                if ( $visit && array_key_exists( $visit['person'], $found ) ) {
                    $found[ $visit['person'] ] = $visit;
                }
            }

            return $found;
        }

        public function of_person( $person, $limit = 500 )
        {
            global $wpdb;

            if ( 0 === (int) $person || ! $this->exists() ) {
                return array();
            }

            $table = $this->table();
            $rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wordplus_visits WHERE person = %d ORDER BY id ASC LIMIT %d", (int) $person, max( 1, (int) $limit ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return array_map( array( __CLASS__, 'typed' ), (array) $rows );
        }

        public function now( $limit = 200, $now = null )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return array();
            }

            $table = $this->table();
            $since = gmdate( 'Y-m-d H:i:s', ( null === $now ? time() : (int) $now ) - self::ONLINE_FOR );
            $rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wordplus_visits WHERE last_seen >= %s ORDER BY page_at DESC LIMIT %d", $since, max( 1, (int) $limit ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return array_map( array( __CLASS__, 'typed' ), (array) $rows );
        }

        public function latest_each( $limit = 50, $before_seen = 0, $before_id = 0 )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return array();
            }

            $after = (int) $before_seen > 0 ? 1 : 0;
            $seen  = gmdate( 'Y-m-d H:i:s', max( 0, (int) $before_seen ) );

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            if ( (int) get_option( self::SCHEMA_OPTION, 0 ) >= 3 ) {
                $rows = $wpdb->get_results( $wpdb->prepare( "SELECT v.* FROM {$wpdb->prefix}wordplus_visits v JOIN ( SELECT MAX(id) AS id FROM {$wpdb->prefix}wordplus_visits WHERE person <> 0 GROUP BY person ) l ON l.id = v.id WHERE ( %d = 0 OR GREATEST( v.last_seen, v.ended_at ) < %s OR ( GREATEST( v.last_seen, v.ended_at ) = %s AND v.id < %d ) ) ORDER BY GREATEST( v.last_seen, v.ended_at ) DESC, v.id DESC LIMIT %d", $after, $seen, $seen, (int) $before_id, max( 1, (int) $limit ) ), ARRAY_A );
            } else {
                $rows = $wpdb->get_results( $wpdb->prepare( "SELECT v.* FROM {$wpdb->prefix}wordplus_visits v JOIN ( SELECT MAX(id) AS id FROM {$wpdb->prefix}wordplus_visits WHERE person <> 0 GROUP BY person ) l ON l.id = v.id WHERE ( %d = 0 OR v.last_seen < %s OR ( v.last_seen = %s AND v.id < %d ) ) ORDER BY v.last_seen DESC, v.id DESC LIMIT %d", $after, $seen, $seen, (int) $before_id, max( 1, (int) $limit ) ), ARRAY_A );
            }
            // phpcs:enable

            return array_map( array( __CLASS__, 'typed' ), (array) $rows );
        }

        public function end( $person, $now = null )
        {
            global $wpdb;

            if ( 0 === (int) $person || ! $this->exists() || ! $this->install() ) {
                return false;
            }

            $table = $this->table();
            $at    = gmdate( 'Y-m-d H:i:s', null === $now ? time() : (int) $now );

            return (bool) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}wordplus_visits SET ended_at = %s WHERE id = ( SELECT id FROM ( SELECT MAX(id) AS id FROM {$wpdb->prefix}wordplus_visits WHERE person = %d ) m )", $at, (int) $person ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public static function seen( array $visit )
        {
            return max( self::seconds( $visit['last_seen'] ), isset( $visit['ended_at'] ) ? self::seconds( $visit['ended_at'] ) : 0 );
        }

        public function before_latest( $person, $limit = 10 )
        {
            global $wpdb;

            if ( 0 === (int) $person || ! $this->exists() ) {
                return array();
            }

            $table = $this->table();
            $rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wordplus_visits WHERE person = %d ORDER BY id DESC LIMIT 1, %d", (int) $person, max( 1, (int) $limit ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return array_map( array( __CLASS__, 'typed' ), (array) $rows );
        }

        public function is_now( array $visit, $now = null )
        {
            return ( null === $now ? time() : (int) $now ) - self::seconds( $visit['last_seen'] ) <= self::ONLINE_FOR;
        }

        public function going_on( $person, $online = false, $now = null )
        {
            return $this->going_on_from( $this->latest( $person ), $online, $now );
        }

        public function going_on_from( $visit, $online = false, $now = null )
        {
            $now = null === $now ? time() : (int) $now;

            if ( ! is_array( $visit ) || $this->is_now( $visit, $now ) ) {
                return is_array( $visit ) ? $visit : null;
            }

            return $online && $now - self::seconds( $visit['last_seen'] ) <= self::NEW_VISIT_AFTER ? $visit : null;
        }

        public function check_in( $person, array $page, $now = null )
        {
            global $wpdb;

            $person = (int) $person;

            if ( 0 === $person || ! $this->install() ) {
                return null;
            }

            $table = $this->table();
            $now   = null === $now ? time() : (int) $now;
            $at    = gmdate( 'Y-m-d H:i:s', $now );
            $url   = mb_substr( esc_url_raw( (string) ( isset( $page['url'] ) ? $page['url'] : '' ) ), 0, 500 );
            $title = mb_substr( sanitize_text_field( (string) ( isset( $page['title'] ) ? $page['title'] : '' ) ), 0, 255 );
            $kind  = mb_substr( sanitize_key( (string) ( isset( $page['kind'] ) ? $page['kind'] : '' ) ), 0, 20 );
            $visit = $this->latest( $person );

            if ( $visit && $now - self::seconds( $visit['last_seen'] ) <= self::NEW_VISIT_AFTER ) {
                $moved = '' !== $url && $url !== $visit['url'];

                if ( ! $moved && $now - self::seconds( $visit['last_seen'] ) < self::SOON ) {
                    return array( 'visit' => $visit, 'started' => false, 'moved' => false, 'kept' => false );
                }

                $data = array( 'last_seen' => $at );

                if ( $moved ) {
                    $pages = $visit['pages'];
                    array_unshift( $pages, array(
                        'url'   => $visit['url'],
                        'title' => $visit['title'],
                        'at'    => self::seconds( $visit['page_at'] ) * 1000,
                        'left'  => $now * 1000,
                    ) );
                    $data += array(
                        'url'     => $url,
                        'title'   => $title,
                        'kind'    => $kind,
                        'page_at' => $at,
                        'count'   => $visit['count'] + 1,
                        'pages'   => wp_json_encode( array_slice( $pages, 0, self::PAGES - 1 ) ),
                    );
                }

                $wpdb->update( $table, $data, array( 'id' => $visit['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

                $saved          = array_merge( $visit, $data );
                $saved['pages'] = $moved ? json_decode( $data['pages'], true ) : $visit['pages'];
                $saved['count'] = (int) $saved['count'];

                if ( $moved ) {
                    do_action( 'wordplus_browsing_visit', $saved, false, true );
                }

                return array( 'visit' => $saved, 'started' => false, 'moved' => $moved, 'kept' => true );
            }

            $source = self::source( (string) ( isset( $page['referrer'] ) ? $page['referrer'] : '' ), (array) ( isset( $page['utm'] ) ? $page['utm'] : array() ), $url );
            $row    = array(
                'person'     => $person,
                'url'        => $url,
                'title'      => $title,
                'kind'       => $kind,
                'pages'      => '[]',
                'count'      => 1,
                'source'     => $source['kind'],
                'referrer'   => $source['name'],
                'referrer_url' => self::referrer_page( (string) ( isset( $page['referrer'] ) ? $page['referrer'] : '' ), $source['kind'], $url ),
                'started_at' => $at,
                'page_at'    => $at,
                'last_seen'  => $at,
            );
            if ( (int) get_option( self::SCHEMA_OPTION, 0 ) >= 4 ) {
                $row['entry_url']   = $url;
                $row['entry_title'] = $title;
            }

            if ( ! $wpdb->insert( $table, $row ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
                return null;
            }

            $saved = self::typed( array( 'id' => (int) $wpdb->insert_id ) + $row );

            do_action( 'wordplus_browsing_visit', $saved, true, false );

            return array( 'visit' => $saved, 'started' => true, 'moved' => false, 'kept' => true );
        }

        public function returning( array $visit )
        {
            global $wpdb;

            $table = $this->table();

            return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->prefix}wordplus_visits WHERE person = %d AND id < %d LIMIT 1", (int) $visit['person'], (int) $visit['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public static function source( $referrer, array $utm = array(), $page = '' )
        {
            $medium = strtolower( sanitize_text_field( (string) ( isset( $utm['medium'] ) ? $utm['medium'] : '' ) ) );
            $from   = sanitize_text_field( (string) ( isset( $utm['source'] ) ? $utm['source'] : '' ) );

            if ( 'email' === $medium || 'newsletter' === $medium ) {
                return array( 'kind' => 'email', 'name' => mb_substr( $from, 0, 190 ) );
            }

            $host = strtolower( (string) wp_parse_url( (string) $referrer, PHP_URL_HOST ) );

            foreach ( array( 'search' => self::SEARCH, 'social' => self::SOCIAL ) as $kind => $names ) {
                foreach ( $names as $part => $name ) {
                    if ( '' !== $host && ( 0 === strpos( $host, $part ) || false !== strpos( $host, '.' . $part ) || $host === $part ) ) {
                        return array( 'kind' => $kind, 'name' => $name );
                    }
                }
            }

            $campaign = sanitize_text_field( (string) ( isset( $utm['campaign'] ) ? $utm['campaign'] : '' ) );

            if ( '' !== $from || '' !== $campaign ) {
                return array( 'kind' => 'campaign', 'name' => mb_substr( '' !== $from ? $from : $campaign, 0, 190 ) );
            }

            if ( '' === $host || self::is_own( $host, $page ) ) {
                return array( 'kind' => 'direct', 'name' => '' );
            }

            return array( 'kind' => 'other', 'name' => mb_substr( (string) preg_replace( '/^www\./', '', $host ), 0, 190 ) );
        }

        private static function is_own( $host, $page )
        {
            $own = strtolower( (string) wp_parse_url( (string) $page, PHP_URL_HOST ) );
            if ( '' === $own ) {
                $own = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
            }

            return preg_replace( '/^www\./', '', strtolower( (string) $host ) ) === preg_replace( '/^www\./', '', $own );
        }

        public static function referrer_page( $referrer, $kind, $page = '' )
        {
            if ( 'search' === $kind || 'direct' === $kind || '' === (string) $referrer ) {
                return '';
            }

            $parts = wp_parse_url( (string) $referrer );
            if ( ! is_array( $parts ) || empty( $parts['host'] ) || ! in_array( strtolower( isset( $parts['scheme'] ) ? $parts['scheme'] : '' ), array( 'http', 'https' ), true ) ) {
                return '';
            }

            $host = strtolower( $parts['host'] );
            if ( self::is_own( $host, $page ) ) {
                return '';
            }

            $path = isset( $parts['path'] ) ? (string) $parts['path'] : '';
            if ( '' === $path || '/' === $path ) {
                return '';
            }

            $port = isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '';
            $url  = esc_url_raw( strtolower( $parts['scheme'] ) . '://' . $host . $port . $path );

            return strlen( $url ) > 500 ? '' : $url;
        }

        public function present( array $visit, $now = null )
        {
            $pages = array( array(
                'url'   => (string) $visit['url'],
                'title' => (string) $visit['title'],
                'at'    => self::seconds( $visit['page_at'] ) * 1000,
                'now'   => $this->is_now( $visit, $now ),
            ) );

            foreach ( (array) $visit['pages'] as $page ) {
                $pages[] = array(
                    'url'   => (string) ( isset( $page['url'] ) ? $page['url'] : '' ),
                    'title' => (string) ( isset( $page['title'] ) ? $page['title'] : '' ),
                    'at'    => (int) ( isset( $page['at'] ) ? $page['at'] : ( isset( $page['left'] ) ? $page['left'] : 0 ) ),
                    'now'   => false,
                );
            }
            $entry = self::entry( $visit );

            return array(
                'id'        => (int) $visit['id'],
                'person'    => (int) $visit['person'],
                'url'       => (string) $visit['url'],
                'title'     => (string) $visit['title'],
                'kind'      => (string) $visit['kind'],
                'pageAt'    => self::seconds( $visit['page_at'] ) * 1000,
                'startedAt' => self::seconds( $visit['started_at'] ) * 1000,
                'lastSeen'  => self::seen( $visit ) * 1000,
                'online'    => $this->is_now( $visit, $now ),
                'count'     => (int) $visit['count'],
                'source'    => (string) $visit['source'],
                'referrer'  => (string) $visit['referrer'],
                'referrerUrl' => (string) ( isset( $visit['referrer_url'] ) ? $visit['referrer_url'] : '' ),
                'entryUrl'    => $entry['url'],
                'entryTitle'  => $entry['title'],
                'pages'     => $pages,
            );
        }

        public static function entry( array $visit )
        {
            if ( ! empty( $visit['entry_url'] ) ) {
                return array(
                    'url'   => (string) $visit['entry_url'],
                    'title' => (string) ( isset( $visit['entry_title'] ) ? $visit['entry_title'] : '' ),
                );
            }

            $pages = array_values( (array) ( isset( $visit['pages'] ) ? $visit['pages'] : array() ) );
            if ( empty( $pages ) ) {
                return array( 'url' => (string) ( isset( $visit['url'] ) ? $visit['url'] : '' ), 'title' => (string) ( isset( $visit['title'] ) ? $visit['title'] : '' ) );
            }
            if ( (int) ( isset( $visit['count'] ) ? $visit['count'] : 0 ) > count( $pages ) + 1 ) {
                return array( 'url' => '', 'title' => '' );
            }

            $first = (array) end( $pages );

            return array(
                'url'   => (string) ( isset( $first['url'] ) ? $first['url'] : '' ),
                'title' => (string) ( isset( $first['title'] ) ? $first['title'] : '' ),
            );
        }

        public function clean( $days = self::KEEP_DAYS )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return 0;
            }

            $table  = $this->table();
            $before = gmdate( 'Y-m-d H:i:s', time() - max( 1, (int) $days ) * DAY_IN_SECONDS );
            $until  = microtime( true ) + self::CLEAN_FOR;
            $gone   = 0;

            do {
                $done  = $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wordplus_visits WHERE last_seen < %s ORDER BY last_seen LIMIT %d", $before, self::CLEAN_SLICE ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $gone += max( 0, (int) $done );
            } while ( self::CLEAN_SLICE === (int) $done && microtime( true ) < $until );

            return $gone;
        }

        public function erase( $people )
        {
            global $wpdb;

            $ids = array_values( array_filter( array_map( 'intval', (array) $people ) ) );

            if ( empty( $ids ) || ! $this->exists() ) {
                return false;
            }

            $table = $this->table();

            return (bool) $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wordplus_visits WHERE person IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', ...$ids ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function move( $from, $to )
        {
            global $wpdb;

            if ( 0 === (int) $from || 0 === (int) $to || (int) $from === (int) $to || ! $this->exists() ) {
                return;
            }

            $wpdb->update( $this->table(), array( 'person' => (int) $to ), array( 'person' => (int) $from ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function moved( $visitor_id, $user_id )
        {
            $this->move( (int) $visitor_id, (int) $user_id );
        }

        public function forgotten( $visitor_id )
        {
            $this->erase( array( (int) $visitor_id ) );
        }

        public function adopt( array $rows )
        {
            global $wpdb;

            if ( ! $this->install() ) {
                return array();
            }

            $table   = $this->table();
            $changed = array();
            $columns = array( 'url', 'title', 'kind', 'pages', 'count', 'source', 'referrer', 'referrer_url', 'started_at', 'page_at', 'last_seen' );

            foreach ( $rows as $row ) {
                if ( ! is_array( $row ) || empty( $row['id'] ) || 0 === (int) ( isset( $row['person'] ) ? $row['person'] : 0 ) ) {
                    continue;
                }

                $data = array( 'person' => (int) $row['person'] );
                foreach ( $columns as $column ) {
                    $data[ $column ] = isset( $row[ $column ] ) ? $row[ $column ] : ( 'pages' === $column ? '[]' : ( 'count' === $column ? 0 : '' ) );
                }
                if ( is_array( $data['pages'] ) ) {
                    $data['pages'] = wp_json_encode( $data['pages'] );
                }

                $taken = $wpdb->get_row( $wpdb->prepare( "SELECT person, started_at FROM {$wpdb->prefix}wordplus_visits WHERE id = %d", (int) $row['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

                if ( $taken && (int) $taken['person'] === $data['person'] && (string) $taken['started_at'] === (string) $data['started_at'] ) {
                    continue;
                }

                if ( ! $taken ) {
                    $wpdb->insert( $table, array( 'id' => (int) $row['id'] ) + $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
                } elseif ( $wpdb->insert( $table, $data ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
                    $changed[ (int) $row['id'] ] = (int) $wpdb->insert_id;
                }
            }

            return $changed;
        }

        public function routes()
        {
            register_rest_route( 'wordplus/v1', '/browsing', array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'rest_check_in' ),
                'permission_callback' => array( $this, 'can_check_in' ),
            ) );
        }

        public function can_check_in()
        {
            return 0 !== $this->person() ? true : new WP_Error( 'wordplus_browsing_nobody', __( 'Who is checking in is not known.', 'wordplus-sdk' ), array( 'status' => 401 ) );
        }

        public function rest_check_in( $request )
        {
            $person = $this->person();
            $none   = array( 'visit' => null, 'follow' => false, 'every' => self::INTERVAL );

            if ( 0 === $person || ( class_exists( 'WordPlus_SDK_Client' ) && WordPlus_SDK_Client::crawler() ) ) {
                return new WP_REST_Response( $none );
            }

            if ( ! apply_filters( 'wordplus_browsing_allowed', false, $person, $request ) ) {
                return new WP_REST_Response( $none );
            }

            $saved = $this->check_in( $person, self::page_of( $request ) );

            if ( ! $saved ) {
                return new WP_REST_Response( $none );
            }

            return new WP_REST_Response( $this->answer( $saved, $person, $request ) );
        }

        public function answer( array $saved, $person, $request = null )
        {
            $visit = $saved['visit'];

            $extra = (array) apply_filters( 'wordplus_browsing_answer', array(), $visit, $person, $request, $saved );

            return array(
                'visit'  => array(
                    'id'        => (int) $visit['id'],
                    'count'     => (int) $visit['count'],
                    'startedAt' => self::seconds( $visit['started_at'] ) * 1000,
                    'source'    => (string) $visit['source'],
                ),
                'follow' => (bool) apply_filters( 'wordplus_browsing_follow', false, $visit, $person ),
                'every'  => self::INTERVAL,
            ) + $extra;
        }

        public static function page_of( $request )
        {
            $utm = $request->get_param( 'utm' );

            return array(
                'url'      => (string) $request->get_param( 'url' ),
                'title'    => (string) $request->get_param( 'title' ),
                'kind'     => (string) $request->get_param( 'kind' ),
                'referrer' => (string) $request->get_param( 'referrer' ),
                'utm'      => is_array( $utm ) ? $utm : array(),
            );
        }

        public static function seconds( $time )
        {
            $time = (string) $time;

            if ( '' === $time || 0 === strpos( $time, '0000-00-00' ) ) {
                return 0;
            }

            $at = strtotime( $time . ' UTC' );

            return false === $at ? 0 : (int) $at;
        }
    }
}
