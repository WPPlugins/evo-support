<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Forms_Versions' ) ) {
    final class WordPlus_SDK_Forms_Versions
    {
        const SCHEMA = 1;

        const SCHEMA_OPTION = 'wordplus_form_versions_db';

        public function __construct()
        {
            global $wpdb;

            WordPlus_SDK::name_table( 'wordplus_form_versions', $wpdb->prefix . 'wordplus_form_versions' );
        }

        public function install()
        {
            global $wpdb;

            if ( (int) get_option( self::SCHEMA_OPTION, 0 ) >= self::SCHEMA ) {
                return true;
            }

            require_once ABSPATH . 'wp-admin/includes/upgrade.php';

            $table   = $wpdb->wordplus_form_versions;
            $collate = $wpdb->get_charset_collate();

            dbDelta( "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  owner varchar(64) NOT NULL,
  form_key varchar(64) NOT NULL,
  version int(10) unsigned NOT NULL DEFAULT 0,
  definition longtext NOT NULL,
  saved_by bigint(20) unsigned NOT NULL DEFAULT 0,
  saved_at bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY form (owner,form_key,id)
) {$collate};" );

            update_option( self::SCHEMA_OPTION, self::SCHEMA, false );

            return true;
        }

        public function uninstall()
        {
            global $wpdb;

            $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->wordplus_form_versions}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
            delete_option( self::SCHEMA_OPTION );
        }

        public function keep( $owner, array $was, $user_id, $now )
        {
            global $wpdb;

            if ( ! $this->install() ) {
                return false;
            }

            $wpdb->insert( $wpdb->wordplus_form_versions, array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
                'owner'      => (string) $owner,
                'form_key'   => (string) $was['key'],
                'version'    => (int) $was['version'],
                'definition' => wp_json_encode( $was ),
                'saved_by'   => (int) $user_id,
                'saved_at'   => (int) $now,
            ) );

            $ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->wordplus_form_versions} WHERE owner = %s AND form_key = %s ORDER BY id DESC LIMIT 1000 OFFSET %d", $owner, $was['key'], WordPlus_SDK_Forms::VERSIONS ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            if ( ! empty( $ids ) ) {
                $ids = array_map( 'absint', $ids );
                $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->wordplus_form_versions} WHERE id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', ...$ids ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            }

            return true;
        }

        public function list_of( $owner, $key )
        {
            global $wpdb;

            if ( (int) get_option( self::SCHEMA_OPTION, 0 ) < 1 ) {
                return array();
            }

            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, version, definition, saved_by, saved_at FROM {$wpdb->wordplus_form_versions} WHERE owner = %s AND form_key = %s ORDER BY id DESC LIMIT %d", $owner, $key, WordPlus_SDK_Forms::VERSIONS ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $out  = array();

            foreach ( (array) $rows as $row ) {
                $form  = json_decode( (string) $row['definition'], true );
                $out[] = array(
                    'id'       => (int) $row['id'],
                    'version'  => (int) $row['version'],
                    'saved_by' => (int) $row['saved_by'],
                    'saved_at' => (int) $row['saved_at'],
                    'name'     => is_array( $form ) && isset( $form['name'] ) ? (string) $form['name'] : '',
                    'fields'   => is_array( $form ) && isset( $form['fields'] ) ? count( (array) $form['fields'] ) : 0,
                );
            }

            return $out;
        }

        public function get( $owner, $key, $id )
        {
            global $wpdb;

            if ( (int) get_option( self::SCHEMA_OPTION, 0 ) < 1 ) {
                return null;
            }

            $json = $wpdb->get_var( $wpdb->prepare( "SELECT definition FROM {$wpdb->wordplus_form_versions} WHERE id = %d AND owner = %s AND form_key = %s", $id, $owner, $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $form = is_string( $json ) ? json_decode( $json, true ) : null;

            return is_array( $form ) ? $form : null;
        }

        public function forget( $owner, $key )
        {
            global $wpdb;

            if ( (int) get_option( self::SCHEMA_OPTION, 0 ) < 1 ) {
                return;
            }

            $wpdb->delete( $wpdb->wordplus_form_versions, array( 'owner' => (string) $owner, 'form_key' => (string) $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }
    }
}
