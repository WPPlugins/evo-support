<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Assistants_Calls' ) ) {
    final class WordPlus_SDK_Assistants_Calls
    {
        const STATUSES = array( 'ran', 'failed', 'waiting', 'running', 'approved', 'declined', 'expired', 'cancelled' );

        const SEALED = array( 'input', 'result', 'note' );

        const MAX_RESULT = 8000;

        private $owner;

        public function __construct( WordPlus_SDK_Assistants_Owner $owner )
        {
            $this->owner = $owner;
        }

        public function table()
        {
            return (string) $this->owner->arg( 'calls_table' );
        }

        public function schema()
        {
            global $wpdb;

            $table   = $this->table();
            $charset = $wpdb->get_charset_collate();

            return "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  conversation_id bigint(20) unsigned NOT NULL DEFAULT 0,
  message_id bigint(20) unsigned NOT NULL DEFAULT 0,
  assistant_id bigint(20) unsigned NOT NULL DEFAULT 0,
  server_id bigint(20) unsigned NOT NULL DEFAULT 0,
  tool varchar(128) NOT NULL DEFAULT '',
  input longtext NOT NULL,
  result longtext NOT NULL,
  status varchar(10) NOT NULL DEFAULT 'ran',
  error varchar(255) NOT NULL DEFAULT '',
  ms int(10) unsigned NOT NULL DEFAULT 0,
  decided_by bigint(20) unsigned NOT NULL DEFAULT 0,
  decided_at datetime DEFAULT NULL,
  note text NOT NULL,
  meta longtext NOT NULL,
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY conversation (conversation_id,id),
  KEY server_time (server_id,created_at),
  KEY status (status,created_at)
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

        public function find( $id )
        {
            global $wpdb;

            $table = $this->table();
            $row   = (int) $id > 0 ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, (int) $id ), ARRAY_A ) : null; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return $row ? $this->typed( $row ) : null;
        }

        public function typed( array $row )
        {
            foreach ( array( 'id', 'conversation_id', 'message_id', 'assistant_id', 'server_id', 'ms', 'decided_by' ) as $key ) {
                $row[ $key ] = (int) ( isset( $row[ $key ] ) ? $row[ $key ] : 0 );
            }

            foreach ( self::SEALED as $field ) {
                $row[ $field ] = $this->owner->open( isset( $row[ $field ] ) ? (string) $row[ $field ] : '', $row['conversation_id'], $field );
            }

            $input = json_decode( (string) $row['input'], true );
            $meta  = json_decode( (string) ( isset( $row['meta'] ) ? $row['meta'] : '' ), true );

            $row['input'] = is_array( $input ) ? $input : array();
            $row['meta']  = is_array( $meta ) ? $this->meta_turned( $row['conversation_id'], $meta, false ) : array();

            return $row;
        }

        private function meta_turned( $conversation, array $meta, $seal )
        {
            $strings = $this->owner->meta_strings( $meta );

            foreach ( $strings as $key => $value ) {
                if ( $seal ) {
                    $strings[ $key ] = $this->owner->is_sealed( $value ) ? $value : $this->owner->seal( $value, $conversation, 'meta' );
                } else {
                    $strings[ $key ] = $this->owner->open( $value, $conversation, 'meta', $this->owner->unreadable() );
                }
            }

            return $this->owner->with_strings( $meta, $strings );
        }

        private function kept_sealed( $conversation, $stored, array $meta )
        {
            $before = json_decode( (string) $stored, true );
            if ( ! is_array( $before ) ) {
                return $meta;
            }

            $now  = $this->owner->meta_strings( $meta );
            $kept = array();
            foreach ( $this->owner->meta_strings( $before ) as $key => $value ) {
                if ( $this->owner->stuck( $value, $conversation, 'meta' ) && in_array( isset( $now[ $key ] ) ? $now[ $key ] : '', array( '', $this->owner->unreadable() ), true ) ) {
                    $kept[ $key ] = $value;
                }
            }

            return $this->owner->with_strings( $meta, $kept );
        }

        private function sealed( $conversation, array $fields )
        {
            foreach ( self::SEALED as $field ) {
                if ( isset( $fields[ $field ] ) && is_string( $fields[ $field ] ) ) {
                    $fields[ $field ] = $this->owner->seal( $fields[ $field ], (int) $conversation, $field );
                }
            }

            return $fields;
        }

        public function add( array $call )
        {
            global $wpdb;

            $conversation = (int) ( isset( $call['conversation_id'] ) ? $call['conversation_id'] : 0 );
            $sealed       = $this->sealed(
                $conversation,
                array(
                    'input'  => (string) wp_json_encode( (object) ( isset( $call['input'] ) ? $call['input'] : array() ) ),
                    'result' => mb_substr( (string) ( isset( $call['result'] ) ? $call['result'] : '' ), 0, self::MAX_RESULT ),
                )
            );
            $status       = isset( $call['status'] ) && in_array( $call['status'], self::STATUSES, true ) ? (string) $call['status'] : 'ran';

            $ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
                $this->table(),
                array(
                    'conversation_id' => $conversation,
                    'message_id'      => (int) ( isset( $call['message_id'] ) ? $call['message_id'] : 0 ),
                    'assistant_id'    => (int) ( isset( $call['assistant_id'] ) ? $call['assistant_id'] : 0 ),
                    'server_id'       => (int) ( isset( $call['server_id'] ) ? $call['server_id'] : 0 ),
                    'tool'            => mb_substr( (string) ( isset( $call['tool'] ) ? $call['tool'] : '' ), 0, 128 ),
                    'input'           => $sealed['input'],
                    'result'          => $sealed['result'],
                    'status'          => $status,
                    'error'           => mb_substr( (string) ( isset( $call['error'] ) ? $call['error'] : '' ), 0, 255 ),
                    'ms'              => max( 0, (int) ( isset( $call['ms'] ) ? $call['ms'] : 0 ) ),
                    'note'            => '',
                    'meta'            => (string) wp_json_encode( (object) $this->meta_turned( $conversation, (array) ( isset( $call['meta'] ) ? $call['meta'] : array() ), true ) ),
                    'created_at'      => $this->owner->now(),
                ),
                array( '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
            );

            return $ok ? (int) $wpdb->insert_id : 0;
        }

        public function update( $id, array $fields )
        {
            global $wpdb;

            $conversation = 0;
            $sealing      = $this->owner->wanted() && array_intersect_key( $fields, array_flip( self::SEALED ) );
            if ( $sealing || ( isset( $fields['meta'] ) && is_array( $fields['meta'] ) ) ) {
                $table        = $this->table();
                $row          = (array) $wpdb->get_row( $wpdb->prepare( 'SELECT conversation_id, meta FROM %i WHERE id = %d', $table, (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $conversation = (int) ( isset( $row['conversation_id'] ) ? $row['conversation_id'] : 0 );
                if ( isset( $fields['meta'] ) && is_array( $fields['meta'] ) ) {
                    $fields['meta'] = $this->kept_sealed( $conversation, (string) ( isset( $row['meta'] ) ? $row['meta'] : '' ), $fields['meta'] );
                    if ( $this->owner->wanted() ) {
                        $fields['meta'] = $this->meta_turned( $conversation, $fields['meta'], true );
                    }
                }
            }

            foreach ( array( 'meta', 'input' ) as $json ) {
                if ( array_key_exists( $json, $fields ) ) {
                    $fields[ $json ] = (string) wp_json_encode( (object) $fields[ $json ] );
                }
            }
            if ( isset( $fields['result'] ) ) {
                $fields['result'] = mb_substr( (string) $fields['result'], 0, self::MAX_RESULT );
            }

            if ( $sealing ) {
                $fields = $this->sealed( $conversation, $fields );
            }

            $wpdb->update( $this->table(), $fields, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function waiting( $server )
        {
            global $wpdb;

            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE server_id = %d AND status = 'waiting' ORDER BY id ASC", $this->table(), (int) $server ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return array_map( array( $this, 'typed' ), (array) $rows );
        }

        public function where( $where, $order = 'id ASC', $limit = 0 )
        {
            return array();
        }

        public function of_conversation( $conversation )
        {
            global $wpdb;

            $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE conversation_id = %d ORDER BY id ASC', $this->table(), (int) $conversation ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return array_map( array( $this, 'typed' ), (array) $rows );
        }

        public function waiting_in( $conversation )
        {
            global $wpdb;

            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE conversation_id = %d AND status = 'waiting' ORDER BY id ASC", $this->table(), (int) $conversation ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return array_map( array( $this, 'typed' ), (array) $rows );
        }

        public function waiting_in_many( array $conversations )
        {
            global $wpdb;

            $conversations = array_values( array_unique( array_filter( array_map( 'intval', $conversations ) ) ) );
            $found         = array_fill_keys( $conversations, array() );

            if ( empty( $conversations ) ) {
                return $found;
            }

            $rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE status = 'waiting' AND conversation_id IN (" . implode( ',', array_fill( 0, count( $conversations ), '%d' ) ) . ')', array_merge( array( $this->table() ), $conversations ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            usort( $rows, function ( $a, $b ) {
                return (int) $a['id'] - (int) $b['id'];
            } );

            foreach ( $rows as $row ) {
                $id = (int) $row['conversation_id'];

                if ( array_key_exists( $id, $found ) ) {
                    $found[ $id ][] = $this->typed( $row );
                }
            }

            return $found;
        }

        public function count_in( $conversation, $server )
        {
            global $wpdb;

            $table = $this->table();

            return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE conversation_id = %d AND server_id = %d', $table, (int) $conversation, (int) $server ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function requests_in( $conversation, $server )
        {
            global $wpdb;

            $table = $this->table();

            return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE conversation_id = %d AND server_id = %d AND meta LIKE %s', $table, (int) $conversation, (int) $server, '%"request":true%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function untold( $conversation )
        {
            return array_values(
                array_filter(
                    $this->of_conversation( $conversation ),
                    static function ( $call ) {
                        return ! empty( $call['meta']['request'] ) && empty( $call['meta']['told'] ) && ! in_array( $call['status'], array( 'waiting', 'running' ), true );
                    }
                )
            );
        }

        public function told( array $calls )
        {
            foreach ( $calls as $call ) {
                $now = $this->find( (int) $call['id'] );
                $now = $now ? $now : $call;
                $this->update( (int) $call['id'], array( 'meta' => array_merge( (array) $now['meta'], array( 'told' => true ) ) ) );
            }
        }

        public function claim( $id, $from, $to )
        {
            global $wpdb;

            if ( ! in_array( $to, self::STATUSES, true ) ) {
                return false;
            }

            $table = $this->table();

            return 1 === (int) $wpdb->query( $wpdb->prepare( 'UPDATE %i SET status = %s WHERE id = %d AND status = %s', $table, $to, (int) $id, $from ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function approve( array $call, $user, $input, array $schema, $run, $clean = null )
        {
            $values = (array) $call['input'];
            $fills  = (array) ( isset( $call['meta']['fills'] ) ? $call['meta']['fills'] : array() );
            $change = array();

            if ( null !== $input ) {
                foreach ( (array) $input as $name => $value ) {
                    if ( isset( $fills[ $name ] ) || ( array_key_exists( $name, $values ) && $values[ $name ] === $value ) ) {
                        continue;
                    }
                    $values[ $name ] = $value;
                    $change[]        = (string) $name;
                }

                $bad = self::check_values( $schema, $values );
                if ( '' !== $bad ) {
                    return new WP_Error( 'wordplus_assistants_values', $bad, array( 'status' => 400 ) );
                }
            }

            if ( ! $this->claim( (int) $call['id'], 'waiting', 'running' ) ) {
                return self::decided_already();
            }

            $meta = array_merge(
                (array) $call['meta'],
                array(
                    'changed'   => $change,
                    'changedBy' => empty( $change ) ? 0 : (int) $user,
                )
            );

            $done = call_user_func( $run, $values );

            if ( is_wp_error( $done ) ) {
                $data = (array) $done->get_error_data();
                $this->update(
                    (int) $call['id'],
                    array(
                        'input'      => $values,
                        'status'     => 'failed',
                        'error'      => mb_substr( $done->get_error_message(), 0, 255 ),
                        'ms'         => (int) ( isset( $data['ms'] ) ? $data['ms'] : 0 ),
                        'decided_by' => (int) $user,
                        'decided_at' => $this->owner->now(),
                        'meta'       => array_merge( $meta, array( 'failures' => (array) ( isset( $data['failures'] ) ? $data['failures'] : array() ) ) ),
                    )
                );
            } else {
                $text = (string) ( isset( $done['text'] ) ? $done['text'] : '' );
                $this->update(
                    (int) $call['id'],
                    array(
                        'input'      => $values,
                        'status'     => 'approved',
                        'result'     => is_callable( $clean ) ? (string) call_user_func( $clean, $text ) : $text,
                        'ms'         => (int) ( isset( $done['ms'] ) ? $done['ms'] : 0 ),
                        'decided_by' => (int) $user,
                        'decided_at' => $this->owner->now(),
                        'meta'       => array_merge( $meta, array( 'sources' => (array) ( isset( $done['sources'] ) ? $done['sources'] : array() ) ) ),
                    )
                );
            }

            return (array) $this->find( (int) $call['id'] );
        }

        public function decline( array $call, $user, $note )
        {
            if ( ! $this->claim( (int) $call['id'], 'waiting', 'declined' ) ) {
                return self::decided_already();
            }

            $this->update(
                (int) $call['id'],
                array(
                    'decided_by' => (int) $user,
                    'decided_at' => $this->owner->now(),
                    'note'       => mb_substr( trim( sanitize_textarea_field( (string) $note ) ), 0, 1000 ),
                )
            );

            return (array) $this->find( (int) $call['id'] );
        }

        public function end( array $call, $to, $error = '' )
        {
            if ( ! in_array( $to, array( 'cancelled', 'expired' ), true ) || ! $this->claim( (int) $call['id'], 'waiting', $to ) ) {
                return self::decided_already();
            }

            $fields = array( 'decided_at' => $this->owner->now() );
            if ( '' !== (string) $error ) {
                $fields['error'] = mb_substr( (string) $error, 0, 255 );
            }
            $this->update( (int) $call['id'], $fields );

            return (array) $this->find( (int) $call['id'] );
        }

        public function due( $now )
        {
            global $wpdb;

            $waiting = array_map( array( $this, 'typed' ), (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE status = 'waiting' ORDER BY id ASC LIMIT 200", $this->table() ), ARRAY_A ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

            return array_values(
                array_filter(
                    $waiting,
                    static function ( $call ) use ( $now ) {
                        return (int) ( isset( $call['meta']['until'] ) ? $call['meta']['until'] : 0 ) <= (int) $now;
                    }
                )
            );
        }

        public function erase_conversation( $conversation )
        {
            global $wpdb;

            $wpdb->delete( $this->table(), array( 'conversation_id' => (int) $conversation ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public static function decided_already()
        {
            return new WP_Error( 'wordplus_assistants_decided', _x( 'This request was decided already.', 'AI assistants', 'wordplus-sdk' ), array( 'status' => 409 ) );
        }

        public static function may_run_alone( array $tool, array $typed )
        {
            if ( ! empty( $tool['request'] ) ) {
                return false;
            }

            foreach ( (array) ( isset( $tool['fills'] ) ? $tool['fills'] : array() ) as $by ) {
                if ( in_array( (string) $by, $typed, true ) ) {
                    return false;
                }
            }

            return true;
        }

        public static function check_values( array $schema, array $values )
        {
            $properties = (array) ( isset( $schema['properties'] ) ? $schema['properties'] : array() );

            foreach ( (array) ( isset( $schema['required'] ) ? $schema['required'] : array() ) as $name ) {
                if ( ! array_key_exists( $name, $values ) || '' === $values[ $name ] || null === $values[ $name ] ) {
                    /* translators: %s: the name of a value */
                    return sprintf( _x( 'Give a value for %s.', 'AI assistants', 'wordplus-sdk' ), (string) $name );
                }
            }

            foreach ( $values as $name => $value ) {
                if ( ! isset( $properties[ $name ] ) ) {
                    if ( isset( $schema['additionalProperties'] ) && false === $schema['additionalProperties'] ) {
                        /* translators: %s: the name of a value */
                        return sprintf( _x( 'This tool takes no value named %s.', 'AI assistants', 'wordplus-sdk' ), (string) $name );
                    }
                    continue;
                }

                $rule = (array) $properties[ $name ];
                $type = isset( $rule['type'] ) ? $rule['type'] : '';
                $ok   = true;

                foreach ( is_array( $type ) ? $type : array( $type ) as $one ) {
                    $ok = self::of_type( $value, (string) $one );
                    if ( $ok ) {
                        break;
                    }
                }

                if ( ! $ok ) {
                    /* translators: 1: the name of a value, 2: its kind, such as integer */
                    return sprintf( _x( '%1$s must be of the kind %2$s.', 'AI assistants', 'wordplus-sdk' ), (string) $name, is_array( $type ) ? implode( ', ', $type ) : (string) $type );
                }

                if ( isset( $rule['enum'] ) && is_array( $rule['enum'] ) && ! in_array( $value, $rule['enum'], true ) ) {
                    /* translators: %s: the name of a value */
                    return sprintf( _x( '%s must be one of the values of this tool.', 'AI assistants', 'wordplus-sdk' ), (string) $name );
                }

                if ( is_numeric( $value ) && ( ( isset( $rule['minimum'] ) && $value < $rule['minimum'] ) || ( isset( $rule['maximum'] ) && $value > $rule['maximum'] ) ) ) {
                    /* translators: 1: the name of a value, 2: the lowest it may be, 3: the highest */
                    return sprintf( _x( '%1$s must be from %2$s to %3$s.', 'AI assistants', 'wordplus-sdk' ), (string) $name, (string) ( isset( $rule['minimum'] ) ? $rule['minimum'] : '' ), (string) ( isset( $rule['maximum'] ) ? $rule['maximum'] : '' ) );
                }

                if ( is_string( $value ) && ( ( isset( $rule['minLength'] ) && mb_strlen( $value ) < (int) $rule['minLength'] ) || ( isset( $rule['maxLength'] ) && mb_strlen( $value ) > (int) $rule['maxLength'] ) ) ) {
                    /* translators: %s: the name of a value */
                    return sprintf( _x( '%s is not of a length this tool takes.', 'AI assistants', 'wordplus-sdk' ), (string) $name );
                }
            }

            return '';
        }

        private static function of_type( $value, $type )
        {
            switch ( $type ) {
                case 'string':
                    return is_string( $value );
                case 'integer':
                    return is_int( $value ) || ( is_float( $value ) && floor( $value ) === $value );
                case 'number':
                    return is_int( $value ) || is_float( $value );
                case 'boolean':
                    return is_bool( $value );
                case 'array':
                    return is_array( $value ) && array_keys( $value ) === range( 0, count( $value ) - 1 );
                case 'object':
                    return is_array( $value );
                case 'null':
                    return null === $value;
            }

            return true;
        }
    }
}
