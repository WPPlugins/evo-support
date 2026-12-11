<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Assistants_Usage' ) ) {
    final class WordPlus_SDK_Assistants_Usage
    {
        const KINDS = array( 'answer', 'failed', 'try', 'moved' );

        const PAGE = 50;

        private $owner;

        public function __construct( WordPlus_SDK_Assistants_Owner $owner )
        {
            $this->owner = $owner;
        }

        public function table()
        {
            return (string) $this->owner->arg( 'usage_table' );
        }

        private function extra()
        {
            $columns = array();

            foreach ( (array) $this->owner->arg( 'usage_columns' ) as $name => $sql ) {
                $name = sanitize_key( (string) $name );
                if ( '' !== $name && preg_match( '/^[a-z0-9(), _\'.-]+$/i', (string) $sql ) ) {
                    $columns[ $name ] = (string) $sql;
                }
            }

            return $columns;
        }

        public function schema()
        {
            global $wpdb;

            $table   = $this->table();
            $charset = $wpdb->get_charset_collate();
            $own     = '';
            foreach ( $this->extra() as $name => $sql ) {
                $own .= "  {$name} {$sql},\n";
            }

            return "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  conversation bigint(20) unsigned NOT NULL DEFAULT 0,
  message bigint(20) unsigned NOT NULL DEFAULT 0,
  assistant bigint(20) unsigned NOT NULL DEFAULT 0,
{$own}  user bigint(20) unsigned NOT NULL DEFAULT 0,
  kind varchar(10) NOT NULL DEFAULT 'answer',
  provider varchar(20) NOT NULL DEFAULT '',
  model varchar(100) NOT NULL DEFAULT '',
  input_tokens int(10) unsigned NOT NULL DEFAULT 0,
  output_tokens int(10) unsigned NOT NULL DEFAULT 0,
  cache_read int(10) unsigned NOT NULL DEFAULT 0,
  cache_write int(10) unsigned NOT NULL DEFAULT 0,
  cost decimal(12,6) NOT NULL DEFAULT 0,
  priced tinyint(1) unsigned NOT NULL DEFAULT 1,
  tool_calls smallint(5) unsigned NOT NULL DEFAULT 0,
  rounds tinyint(3) unsigned NOT NULL DEFAULT 1,
  tool_tokens int(10) unsigned NOT NULL DEFAULT 0,
  result_tokens int(10) unsigned NOT NULL DEFAULT 0,
  base_tokens int(10) unsigned NOT NULL DEFAULT 0,
  cost_without decimal(12,6) NOT NULL DEFAULT 0,
  error varchar(20) NOT NULL DEFAULT '',
  detail varchar(255) NOT NULL DEFAULT '',
  outcome varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY created_at (created_at),
  KEY conversation (conversation),
  KEY assistant (assistant,created_at)
) {$charset};";
        }

        public function install()
        {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            dbDelta( $this->schema() );
        }

        public function uninstall()
        {
            global $wpdb;

            $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $this->table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        }

        public function log( $kind, array $entry )
        {
            global $wpdb;

            $usage = (array) ( isset( $entry['usage'] ) ? $entry['usage'] : array() );
            $get   = static function ( array $from, $key, $default = 0 ) {
                return isset( $from[ $key ] ) ? $from[ $key ] : $default;
            };
            $tokens = (int) $get( $usage, 'input' ) + (int) $get( $usage, 'output' ) + (int) $get( $usage, 'cache_read' ) + (int) $get( $usage, 'cache_write' );
            $priced = array_key_exists( 'cost', $usage ) && null === $usage['cost'] && $tokens > 0 ? 0 : 1;
            $tools  = (array) $get( $entry, 'outside', array() );

            $row = array(
                'conversation' => (int) $get( $entry, 'conversation' ),
                'message'      => (int) $get( $entry, 'message' ),
                'assistant'    => max( 0, (int) $get( $entry, 'assistant' ) ),
            );
            $formats = array( '%d', '%d', '%d' );

            foreach ( array_keys( $this->extra() ) as $name ) {
                $row[ $name ] = max( 0, (int) $get( $entry, $name ) );
                $formats[]    = '%d';
            }

            $row += array(
                'user'          => max( 0, (int) $get( $entry, 'user' ) ),
                'kind'          => in_array( $kind, self::KINDS, true ) ? $kind : 'answer',
                'provider'      => substr( (string) $get( $entry, 'provider', '' ), 0, 20 ),
                'model'         => substr( (string) $get( $entry, 'model', '' ), 0, 100 ),
                'input_tokens'  => max( 0, (int) $get( $usage, 'input' ) ),
                'output_tokens' => max( 0, (int) $get( $usage, 'output' ) ),
                'cache_read'    => max( 0, (int) $get( $usage, 'cache_read' ) ),
                'cache_write'   => max( 0, (int) $get( $usage, 'cache_write' ) ),
                'cost'          => round( (float) $get( $usage, 'cost' ), 6 ),
                'priced'        => $priced,
                'tool_calls'    => max( 0, (int) $get( $tools, 'calls' ) ),
                'rounds'        => max( 1, (int) $get( $tools, 'rounds', 1 ) ),
                'tool_tokens'   => max( 0, (int) $get( $tools, 'tokens' ) ),
                'result_tokens' => max( 0, (int) $get( $tools, 'results' ) ),
                'base_tokens'   => max( 0, (int) $get( $tools, 'knowledge' ) ),
                'cost_without'  => round( (float) $get( $tools, 'without', $get( $usage, 'cost' ) ), 6 ),
                'error'         => substr( (string) $get( $entry, 'error', '' ), 0, 20 ),
                'detail'        => mb_substr( (string) $get( $entry, 'detail', '' ), 0, 255 ),
                'outcome'       => self::outcome_of( (array) $get( $entry, 'outcome', array() ) ),
                'created_at'    => $this->owner->now(),
            );
            $formats = array_merge( $formats, array( '%d', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%f', '%d', '%d', '%d', '%d', '%d', '%d', '%f', '%s', '%s', '%s', '%s' ) );

            return $wpdb->insert( $this->table(), $row, $formats ) ? (int) $wpdb->insert_id : 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        }

        public static function outcome_of( array $outcome )
        {
            $tries = max( 1, (int) ( isset( $outcome['tries'] ) ? $outcome['tries'] : 1 ) );
            $went  = array_slice( array_values( array_filter( array_map( 'intval', (array) ( isset( $outcome['went'] ) ? $outcome['went'] : array() ) ) ) ), 0, 12 );
            if ( 1 === $tries && empty( $went ) && ! isset( $outcome['online'] ) ) {
                return '';
            }

            $kept = array(
                'tries'   => $tries,
                'seconds' => max( 0, (int) ( isset( $outcome['seconds'] ) ? $outcome['seconds'] : 0 ) ),
            );
            if ( isset( $outcome['online'] ) ) {
                $kept['went']   = $went;
                $kept['online'] = (bool) $outcome['online'];
            }

            return substr( (string) wp_json_encode( $kept ), 0, 255 );
        }

        public static function outcome( array $row )
        {
            $kept = json_decode( (string) ( isset( $row['outcome'] ) ? $row['outcome'] : '' ), true );
            if ( ! is_array( $kept ) ) {
                return null;
            }

            $out = array(
                'tries'   => max( 1, (int) ( isset( $kept['tries'] ) ? $kept['tries'] : 1 ) ),
                'seconds' => max( 0, (int) ( isset( $kept['seconds'] ) ? $kept['seconds'] : 0 ) ),
            );
            if ( isset( $kept['online'] ) ) {
                $out['went']   = array_values( array_map( 'intval', (array) ( isset( $kept['went'] ) ? $kept['went'] : array() ) ) );
                $out['online'] = (bool) $kept['online'];
            }

            return $out;
        }

        public function totals( $since, $assistant = 0, $provider = '' )
        {
            global $wpdb;

            $table     = $this->table();
            $assistant = (int) $assistant;
            $provider  = (string) $provider;

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $row  = $wpdb->get_row( $wpdb->prepare( "SELECT SUM(kind = 'answer') AS answers, COUNT(DISTINCT CASE WHEN kind = 'answer' THEN conversation END) AS chats FROM %i WHERE created_at >= %s AND ( %d = 0 OR assistant = %d )", $table, $since, $assistant, $assistant ), ARRAY_A );
            $cost = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(cost) FROM %i WHERE created_at >= %s AND ( %s = '' OR provider = %s ) AND ( %d = 0 OR assistant = %d )", $table, $since, $provider, $provider, $assistant, $assistant ) );
            $paid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT conversation) FROM %i WHERE kind = 'answer' AND created_at >= %s AND ( %s = '' OR provider = %s ) AND ( %d = 0 OR assistant = %d )", $table, $since, $provider, $provider, $assistant, $assistant ) );
            // phpcs:enable

            return array(
                'answers' => (int) ( isset( $row['answers'] ) ? $row['answers'] : 0 ),
                'chats'   => (int) ( isset( $row['chats'] ) ? $row['chats'] : 0 ),
                'cost'    => round( $cost, 6 ),
                'perChat' => $paid > 0 ? round( $cost / $paid, 6 ) : 0.0,
            );
        }

        public function rows( $assistant, $page = 1, $present = null )
        {
            global $wpdb;

            $table = $this->table();
            $page  = max( 1, (int) $page );
            $total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE assistant = %d', $table, (int) $assistant ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE assistant = %d ORDER BY id DESC LIMIT %d OFFSET %d', $table, (int) $assistant, self::PAGE, ( $page - 1 ) * self::PAGE ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return array(
                'rows'  => array_map( is_callable( $present ) ? $present : array( $this, 'present' ), (array) $rows ),
                'total' => $total,
                'pages' => max( 1, (int) ceil( $total / self::PAGE ) ),
            );
        }

        public function errors( $assistant, $present = null )
        {
            global $wpdb;

            $table = $this->table();
            $rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE assistant = %d AND error <> '' ORDER BY id DESC LIMIT %d", $table, (int) $assistant, self::PAGE ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return array_map( is_callable( $present ) ? $present : array( $this, 'present' ), (array) $rows );
        }

        public function failed_in( $conversation )
        {
            global $wpdb;

            $table = $this->table();

            return (string) $wpdb->get_var( $wpdb->prepare( "SELECT error FROM %i WHERE conversation = %d AND kind = 'failed' ORDER BY id DESC LIMIT 1", $table, (int) $conversation ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function failed_in_many( array $conversations )
        {
            global $wpdb;

            $conversations = array_values( array_unique( array_filter( array_map( 'intval', $conversations ) ) ) );
            $found         = array_fill_keys( $conversations, '' );

            if ( empty( $conversations ) ) {
                return $found;
            }

            $table  = $this->table();
            $rows   = $wpdb->get_results( $wpdb->prepare( "SELECT id, conversation, error FROM %i WHERE kind = 'failed' AND conversation IN (" . implode( ',', array_fill( 0, count( $conversations ), '%d' ) ) . ')', array_merge( array( $table ), $conversations ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $newest = array();

            foreach ( (array) $rows as $row ) {
                $id = (int) $row['conversation'];

                if ( array_key_exists( $id, $found ) && ( ! isset( $newest[ $id ] ) || (int) $row['id'] > $newest[ $id ] ) ) {
                    $newest[ $id ] = (int) $row['id'];
                    $found[ $id ]  = (string) $row['error'];
                }
            }

            return $found;
        }

        public function present( array $row )
        {
            $at = strtotime( (string) $row['created_at'] . ' UTC' );

            return array(
                'id'           => (int) $row['id'],
                'at'           => false === $at ? 0 : $at * 1000,
                'kind'         => (string) $row['kind'],
                'conversation' => (int) $row['conversation'],
                'user'         => (int) $row['user'],
                'provider'     => (string) $row['provider'],
                'model'        => (string) $row['model'],
                'input'        => (int) $row['input_tokens'] + (int) $row['cache_read'] + (int) $row['cache_write'],
                'output'       => (int) $row['output_tokens'],
                'cost'         => empty( $row['priced'] ) ? null : round( (float) $row['cost'], 6 ),
                'error'        => (string) $row['error'],
                'detail'       => (string) $row['detail'],
                'requests'     => max( 1, (int) ( isset( $row['rounds'] ) ? $row['rounds'] : 1 ) ),
                'toolCalls'    => (int) ( isset( $row['tool_calls'] ) ? $row['tool_calls'] : 0 ),
                'outcome'      => self::outcome( $row ),
            );
        }

        public static function month_start( $now = null )
        {
            $local = ( new DateTimeImmutable( '@' . ( null === $now ? time() : (int) $now ) ) )->setTimezone( wp_timezone() );
            $start = $local->setDate( (int) $local->format( 'Y' ), (int) $local->format( 'n' ), 1 )->setTime( 0, 0 );

            return gmdate( 'Y-m-d H:i:s', $start->getTimestamp() );
        }

        const NEAR = 0.8;

        public function spent( $assistant = 0, $now = null )
        {
            $totals = $this->totals( self::month_start( $now ), (int) $assistant );

            return (float) $totals['cost'];
        }

        public function cap_state( $cap, $assistant = 0, $now = null )
        {
            $cap   = max( 0.0, (float) $cap );
            $spent = $this->spent( $assistant, $now );
            $month = ( new DateTimeImmutable( '@' . ( null === $now ? time() : (int) $now ) ) )->setTimezone( wp_timezone() )->format( 'Y-m' );

            return array(
                'cap'     => $cap,
                'spent'   => round( $spent, 6 ),
                'near'    => $cap > 0 && $spent >= $cap * self::NEAR,
                'reached' => $cap > 0 && $spent >= $cap,
                'month'   => $month,
            );
        }
    }
}
