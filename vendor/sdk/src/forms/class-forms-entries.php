<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Forms_Entries' ) ) {
    final class WordPlus_SDK_Forms_Entries
    {
        const SCHEMA = 1;

        const SCHEMA_OPTION = 'wordplus_form_entries_db';

        const STATES = array( 'sent', 'held' );

        const HELD_DAYS = 30;

        const PAGE = 100;

        const CSV_MOST = 5000;

        private $forms;

        public function __construct( $forms )
        {
            global $wpdb;

            $this->forms = $forms;
            WordPlus_SDK::name_table( 'wordplus_form_entries', $wpdb->prefix . 'wordplus_form_entries' );
        }

        public function exists()
        {
            return (int) get_option( self::SCHEMA_OPTION, 0 ) >= 1;
        }

        public function install()
        {
            global $wpdb;

            if ( (int) get_option( self::SCHEMA_OPTION, 0 ) >= self::SCHEMA ) {
                return true;
            }

            require_once ABSPATH . 'wp-admin/includes/upgrade.php';

            $table   = $wpdb->wordplus_form_entries;
            $collate = $wpdb->get_charset_collate();

            dbDelta( "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  owner varchar(64) NOT NULL,
  form_key varchar(64) NOT NULL,
  form_version int(10) unsigned NOT NULL DEFAULT 0,
  state varchar(16) NOT NULL DEFAULT 'sent',
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  visitor_id bigint(20) NOT NULL DEFAULT 0,
  email_key char(64) NOT NULL DEFAULT '',
  object_type varchar(32) NOT NULL DEFAULT '',
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  answers longtext NOT NULL,
  words longtext NOT NULL,
  page_url varchar(2048) NOT NULL DEFAULT '',
  page_title varchar(255) NOT NULL DEFAULT '',
  created_at bigint(20) unsigned NOT NULL DEFAULT 0,
  updated_at bigint(20) unsigned NOT NULL DEFAULT 0,
  expires_at bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY form (owner,form_key,state,created_at),
  KEY email (email_key),
  KEY object (object_type,object_id),
  KEY expires (expires_at)
) {$collate};" );

            update_option( self::SCHEMA_OPTION, self::SCHEMA, false );

            if ( ! wp_next_scheduled( WordPlus_SDK_Forms::PRUNE ) ) {
                wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', WordPlus_SDK_Forms::PRUNE );
            }

            return true;
        }

        public function uninstall()
        {
            global $wpdb;

            $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->wordplus_form_entries}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
            delete_option( self::SCHEMA_OPTION );
            wp_clear_scheduled_hook( WordPlus_SDK_Forms::PRUNE );
        }

        public static function email_key( $email )
        {
            $email = strtolower( trim( (string) $email ) );

            return '' === $email ? '' : hash_hmac( 'sha256', $email, wp_salt( 'auth' ) . 'wordplus_form_entries' );
        }

        public function add( array $entry, $now = null )
        {
            global $wpdb;

            if ( ! $this->install() ) {
                return 0;
            }

            $now   = null === $now ? time() : (int) $now;
            $owner = (string) $entry['owner'];
            $form  = (array) $entry['form'];
            $state = isset( $entry['state'] ) && in_array( $entry['state'], self::STATES, true ) ? $entry['state'] : 'sent';
            $keep  = $this->keep( $owner, $form, (array) $entry['answers'] );

            $row = array(
                'owner'        => $owner,
                'form_key'     => (string) $form['key'],
                'form_version' => isset( $form['version'] ) ? (int) $form['version'] : 0,
                'state'        => $state,
                'user_id'      => isset( $entry['user_id'] ) ? (int) $entry['user_id'] : 0,
                'visitor_id'   => isset( $entry['visitor_id'] ) ? (int) $entry['visitor_id'] : 0,
                'email_key'    => self::email_key( isset( $entry['email'] ) ? $entry['email'] : '' ),
                'answers'      => $keep['answers'],
                'words'        => $keep['words'],
                'page_url'     => substr( esc_url_raw( (string) ( isset( $entry['page_url'] ) ? $entry['page_url'] : '' ) ), 0, 2048 ),
                'page_title'   => substr( sanitize_text_field( (string) ( isset( $entry['page_title'] ) ? $entry['page_title'] : '' ) ), 0, 255 ),
                'created_at'   => isset( $entry['created_at'] ) ? (int) $entry['created_at'] : $now,
                'updated_at'   => $now,
                'expires_at'   => isset( $entry['expires_at'] ) ? (int) $entry['expires_at'] : ( 'held' === $state ? $now + self::HELD_DAYS * DAY_IN_SECONDS : 0 ),
            );

            $done = $wpdb->insert( $wpdb->wordplus_form_entries, $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

            return $done ? (int) $wpdb->insert_id : 0;
        }

        public function update( $id, array $fields, $now = null )
        {
            global $wpdb;

            $entry = $this->row( $id );

            if ( ! $entry ) {
                return false;
            }

            $row = array( 'updated_at' => null === $now ? time() : (int) $now );

            if ( isset( $fields['answers'] ) ) {
                $form           = isset( $fields['form'] ) ? (array) $fields['form'] : array( 'key' => $entry['form_key'], 'fields' => array() );
                $keep           = $this->keep( $entry['owner'], $form, (array) $fields['answers'] );
                $row['answers'] = $keep['answers'];
                $row['words']   = $keep['words'];

                if ( isset( $form['version'] ) ) {
                    $row['form_version'] = (int) $form['version'];
                }
            }

            foreach ( array( 'expires_at', 'object_id' ) as $column ) {
                if ( isset( $fields[ $column ] ) ) {
                    $row[ $column ] = (int) $fields[ $column ];
                }
            }

            if ( isset( $fields['state'] ) && in_array( $fields['state'], self::STATES, true ) ) {
                $row['state'] = $fields['state'];
            }

            if ( isset( $fields['email'] ) ) {
                $row['email_key'] = self::email_key( $fields['email'] );
            }

            if ( isset( $fields['object_type'] ) ) {
                $row['object_type'] = sanitize_key( (string) $fields['object_type'] );
            }

            return false !== $wpdb->update( $wpdb->wordplus_form_entries, $row, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function link( $id, $type, $object_id )
        {
            return $this->update( $id, array(
                'object_type' => $type,
                'object_id'   => (int) $object_id,
            ) );
        }

        public function release( $id, $now = null )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return false;
            }

            return 1 === (int) $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $wpdb->wordplus_form_entries,
                array(
                    'state'      => 'sent',
                    'expires_at' => 0,
                    'updated_at' => null === $now ? time() : (int) $now,
                ),
                array(
                    'id'    => (int) $id,
                    'state' => 'held',
                )
            );
        }

        public function owners()
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return array();
            }

            return array_map( 'strval', (array) $wpdb->get_col( "SELECT DISTINCT owner FROM {$wpdb->wordplus_form_entries}" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function delete_owner( $owner )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return 0;
            }

            return (int) $wpdb->delete( $wpdb->wordplus_form_entries, array( 'owner' => (string) $owner ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        private function keep( $owner, array $form, array $answers )
        {
            $args  = $this->forms->owner( $owner );
            $json  = (string) wp_json_encode( $answers );
            $text  = self::words_of( $form, $answers );
            $words = array_values( array_unique( array_filter( preg_split( '/[^\p{L}\p{N}@._\-]+/u', function_exists( 'mb_strtolower' ) ? mb_strtolower( $text ) : strtolower( $text ) ) ) ) );

            if ( $args && is_callable( $args['seal'] ) ) {
                $sealed = (string) call_user_func( $args['seal'], $json );

                if ( '' !== $sealed && $sealed !== $json ) {
                    $tokens = is_callable( $args['tokens'] ) ? (array) call_user_func( $args['tokens'], $words ) : array();

                    return array(
                        'answers' => $sealed,
                        'words'   => implode( ' ', array_map( 'strval', $tokens ) ),
                    );
                }
            }

            return array(
                'answers' => $json,
                'words'   => implode( ' ', array_slice( $words, 0, 2000 ) ),
            );
        }

        public static function words_of( array $form, array $answers )
        {
            $out = array();

            foreach ( $answers as $value ) {
                $out[] = self::text( $value );
            }

            return trim( implode( ' ', array_filter( $out ) ) );
        }

        public static function text( $value )
        {
            if ( is_bool( $value ) ) {
                return $value ? '1' : '';
            }

            if ( is_scalar( $value ) ) {
                return (string) $value;
            }

            if ( ! is_array( $value ) ) {
                return '';
            }

            if ( isset( $value['agreed'] ) ) {
                return ! empty( $value['agreed'] ) ? (string) ( isset( $value['words'] ) ? $value['words'] : '1' ) : '';
            }

            if ( isset( $value['value'] ) && is_scalar( $value['value'] ) ) {
                return (string) $value['value'];
            }

            $parts = array();

            foreach ( $value as $part ) {
                $parts[] = self::text( $part );
            }

            return implode( ', ', array_filter( $parts, 'strlen' ) );
        }

        private function row( $id )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return null;
            }

            $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->wordplus_form_entries} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return is_array( $row ) ? $row : null;
        }

        public function get( $id )
        {
            $row = $this->row( $id );

            return $row ? $this->entry( $row ) : null;
        }

        private function entry( array $row )
        {
            $args    = $this->forms->owner( $row['owner'] );
            $stored  = (string) $row['answers'];
            $answers = json_decode( $stored, true );

            if ( ! is_array( $answers ) && $args && is_callable( $args['open'] ) ) {
                $opened  = call_user_func( $args['open'], $stored );
                $answers = is_string( $opened ) ? json_decode( $opened, true ) : null;
            }

            return array(
                'id'           => (int) $row['id'],
                'owner'        => (string) $row['owner'],
                'form'         => (string) $row['form_key'],
                'form_version' => (int) $row['form_version'],
                'state'        => (string) $row['state'],
                'user_id'      => (int) $row['user_id'],
                'visitor_id'   => (int) $row['visitor_id'],
                'object_type'  => (string) $row['object_type'],
                'object_id'    => (int) $row['object_id'],
                'answers'      => is_array( $answers ) ? $answers : null,
                'page_url'     => (string) $row['page_url'],
                'page_title'   => (string) $row['page_title'],
                'created_at'   => (int) $row['created_at'],
                'updated_at'   => (int) $row['updated_at'],
                'expires_at'   => (int) $row['expires_at'],
            );
        }

        public function search( array $args )
        {
            global $wpdb;

            if ( ! $this->exists() || empty( $args['owner'] ) ) {
                return array( 'entries' => array(), 'total' => 0 );
            }

            $state = isset( $args['state'] ) && in_array( $args['state'], self::STATES, true ) ? $args['state'] : 'sent';

            $table     = $wpdb->wordplus_form_entries;
            $owner     = (string) $args['owner'];
            $by_form   = empty( $args['form'] ) ? 0 : 1;
            $form      = empty( $args['form'] ) ? '' : (string) $args['form'];
            $by_state  = 'any' === ( isset( $args['state'] ) ? $args['state'] : '' ) ? 0 : 1;
            $by_from   = empty( $args['from'] ) ? 0 : 1;
            $from      = empty( $args['from'] ) ? 0 : (int) $args['from'];
            $by_to     = empty( $args['to'] ) ? 0 : 1;
            $to        = empty( $args['to'] ) ? 0 : (int) $args['to'];
            $by_object = empty( $args['object_type'] ) ? 0 : 1;
            $type      = empty( $args['object_type'] ) ? '' : (string) $args['object_type'];
            $object    = (int) ( isset( $args['object_id'] ) ? $args['object_id'] : 0 );
            $w         = array();
            foreach ( array_pad( array_slice( $this->search_terms( $owner, isset( $args['search'] ) ? (string) $args['search'] : '' ), 0, 8 ), 8, null ) as $term ) {
                array_push( $w, null === $term ? 0 : 1, null === $term ? '' : '%' . $wpdb->esc_like( $term ) . '%' );
            }

            $per    = isset( $args['per_page'] ) ? max( 1, min( self::CSV_MOST, (int) $args['per_page'] ) ) : 25;
            $page   = isset( $args['page'] ) ? max( 1, (int) $args['page'] ) : 1;
            $offset = ( $page - 1 ) * $per;

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE owner = %s AND ( %d = 0 OR form_key = %s ) AND ( %d = 0 OR state = %s ) AND ( %d = 0 OR created_at >= %d ) AND ( %d = 0 OR created_at < %d ) AND ( %d = 0 OR ( object_type = %s AND object_id = %d ) ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s )', $table, $owner, $by_form, $form, $by_state, $state, $by_from, $from, $by_to, $to, $by_object, $type, $object, $w[0], $w[1], $w[2], $w[3], $w[4], $w[5], $w[6], $w[7], $w[8], $w[9], $w[10], $w[11], $w[12], $w[13], $w[14], $w[15] ) );
            $rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE owner = %s AND ( %d = 0 OR form_key = %s ) AND ( %d = 0 OR state = %s ) AND ( %d = 0 OR created_at >= %d ) AND ( %d = 0 OR created_at < %d ) AND ( %d = 0 OR ( object_type = %s AND object_id = %d ) ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s ) AND ( %d = 0 OR words LIKE %s ) ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d', $table, $owner, $by_form, $form, $by_state, $state, $by_from, $from, $by_to, $to, $by_object, $type, $object, $w[0], $w[1], $w[2], $w[3], $w[4], $w[5], $w[6], $w[7], $w[8], $w[9], $w[10], $w[11], $w[12], $w[13], $w[14], $w[15], $per, $offset ), ARRAY_A );
            // phpcs:enable

            return array(
                'entries' => array_map( array( $this, 'entry' ), (array) $rows ),
                'total'   => $total,
            );
        }

        private function search_terms( $owner, $search )
        {
            $search = trim( function_exists( 'mb_strtolower' ) ? mb_strtolower( $search ) : strtolower( $search ) );

            if ( '' === $search ) {
                return array();
            }

            $words = array_slice( array_values( array_filter( preg_split( '/[^\p{L}\p{N}@._\-]+/u', $search ) ) ), 0, 8 );
            $args  = $this->forms->owner( $owner );

            if ( $args && is_callable( $args['tokens'] ) && is_callable( $args['seal'] ) ) {
                $probe = (string) call_user_func( $args['seal'], '{}' );

                if ( '' !== $probe && '{}' !== $probe ) {
                    return array_values( array_map( 'strval', (array) call_user_func( $args['tokens'], $words ) ) );
                }
            }

            return $words;
        }

        public function counts( $owner, $month_from )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return array();
            }

            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT form_key, SUM(state = 'sent') AS sent, SUM(state = 'sent' AND created_at >= %d) AS month, SUM(state = 'held') AS held FROM {$wpdb->wordplus_form_entries} WHERE owner = %s GROUP BY form_key", $month_from, $owner ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $out  = array();

            foreach ( (array) $rows as $row ) {
                $out[ $row['form_key'] ] = array(
                    'sent'    => (int) $row['sent'],
                    'month'   => (int) $row['month'],
                    'held'    => (int) $row['held'],
                );
            }

            return $out;
        }

        public function csv( array $form, array $args )
        {
            $args['owner']    = $form['owner'];
            $args['form']     = $form['key'];
            $args['per_page'] = self::CSV_MOST;
            $found            = $this->search( $args );
            $columns          = self::columns( $form['fields'] );
            $head             = array_map( function ( $column ) {
                return $column['label'];
            }, $columns );
            $head[]           = __( 'Sent', 'wordplus-sdk' );
            $head[]           = __( 'Page', 'wordplus-sdk' );
            $lines            = array( self::csv_line( $head ) );

            foreach ( $found['entries'] as $entry ) {
                $cells = array();

                foreach ( $columns as $column ) {
                    $cells[] = self::cell_of( is_array( $entry['answers'] ) ? $entry['answers'] : array(), $column );
                }

                $cells[] = gmdate( 'Y-m-d H:i', $entry['created_at'] );
                $cells[] = $entry['page_url'];
                $lines[] = self::csv_line( $cells );
            }

            return implode( "\r\n", $lines ) . "\r\n";
        }

        public static function columns( array $fields )
        {
            $out = array();

            foreach ( $fields as $field ) {
                if ( in_array( $field['kind'], WordPlus_SDK_Forms::LAYOUT, true ) ) {
                    continue;
                }

                $label = '' !== $field['label'] ? $field['label'] : $field['id'];

                $parts = array();

                if ( 'name' === $field['kind'] && 2 === (int) $field['parts'] ) {
                    $parts = array(
                        'first' => __( 'First', 'wordplus-sdk' ),
                        'last'  => __( 'Last', 'wordplus-sdk' ),
                    );
                } elseif ( 'address' === $field['kind'] ) {
                    $parts = array(
                        'line'     => __( 'Street', 'wordplus-sdk' ),
                        'city'     => __( 'City', 'wordplus-sdk' ),
                        'postcode' => __( 'Postcode', 'wordplus-sdk' ),
                        'region'   => __( 'Region', 'wordplus-sdk' ),
                        'country'  => __( 'Country', 'wordplus-sdk' ),
                    );
                }

                foreach ( $parts as $part => $words ) {
                    $out[] = array( 'id' => $field['id'], 'part' => $part, 'label' => $label . ': ' . $words );
                }

                if ( empty( $parts ) ) {
                    $out[] = array( 'id' => $field['id'], 'part' => '', 'label' => $label );
                }
            }

            return $out;
        }

        private static function cell_of( array $answers, array $column )
        {
            $value = isset( $answers[ $column['id'] ] ) ? $answers[ $column['id'] ] : '';

            if ( '' !== $column['part'] ) {
                return is_array( $value ) && isset( $value[ $column['part'] ] ) ? self::text( $value[ $column['part'] ] ) : '';
            }

            return self::text( $value );
        }

        private static function csv_line( array $cells )
        {
            return implode( ',', array_map( array( __CLASS__, 'csv_cell' ), $cells ) );
        }

        public static function csv_cell( $cell )
        {
            $cell = (string) $cell;

            if ( '' !== $cell && false !== strpos( "=+-@\t\r", $cell[0] ) ) {
                $cell = "'" . $cell;
            }

            return '"' . str_replace( '"', '""', $cell ) . '"';
        }

        public function of_email( $email, $page = 1, $per = 50 )
        {
            global $wpdb;

            $key = self::email_key( $email );

            if ( ! $this->exists() || '' === $key ) {
                return array();
            }

            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->wordplus_form_entries} WHERE email_key = %s ORDER BY id LIMIT %d OFFSET %d", $key, $per, ( max( 1, (int) $page ) - 1 ) * $per ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return array_map( array( $this, 'entry' ), (array) $rows );
        }

        public function delete( array $ids )
        {
            global $wpdb;

            $ids = array_values( array_filter( array_map( 'absint', $ids ) ) );

            if ( ! $this->exists() || empty( $ids ) ) {
                return 0;
            }

            return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->wordplus_form_entries} WHERE id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', ...$ids ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function delete_of( $type, $object_id )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return 0;
            }

            return (int) $wpdb->delete( $wpdb->wordplus_form_entries, array( 'object_type' => (string) $type, 'object_id' => (int) $object_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function prune( $now = null )
        {
            global $wpdb;

            if ( ! $this->exists() ) {
                return 0;
            }

            $ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->wordplus_form_entries} WHERE expires_at > 0 AND expires_at < %d AND state = 'held' ORDER BY id ASC LIMIT 1000", null === $now ? time() : (int) $now ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            if ( empty( $ids ) ) {
                return 0;
            }

            if ( has_action( 'wordplus_forms_erase' ) ) {
                foreach ( $ids as $id ) {
                    $entry = $this->get( $id );

                    if ( $entry ) {
                        do_action( 'wordplus_forms_erase', $entry );
                    }
                }
            }

            return $this->delete( $ids );
        }
    }
}
