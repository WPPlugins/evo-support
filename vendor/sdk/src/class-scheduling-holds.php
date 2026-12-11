<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Scheduling_Holds' ) ) {
    final class WordPlus_SDK_Scheduling_Holds
    {
        const WAIT = 10;

        const TTL = 1440;

        const LIFE = 86400;

        const GRACE = 86400;

        const MOST     = 5;
        const MOST_MAX = 100;

        const PICKS = array( 'first', 'least_booked', 'round_robin' );

        const ROTATION = 2592000;

        const BLOCK_DAYS = 366;

        const BATCH = 500;

        const OWN = array( 'force', 'pick', 'holder', 'most', 'duration', 'plugin' );

        private $scheduling;

        public function __construct( WordPlus_SDK_Scheduling $scheduling )
        {
            $this->scheduling = $scheduling;

            require_once __DIR__ . '/class-scheduling-slots.php';
        }

        private function store()
        {
            return $this->scheduling->store();
        }

        public function hold( $who, $start, $end, $ttl, $plugin, $ref, $args )
        {
            $refused = self::named( $plugin, $ref );

            if ( $refused ) {
                return $refused;
            }

            $span = self::span( $start, $end, 5 * MINUTE_IN_SECONDS, DAY_IN_SECONDS );

            if ( is_wp_error( $span ) ) {
                return $span;
            }

            if ( ! self::whole( $ttl, 1, self::TTL ) ) {
                return self::bad_args( 'ttl' );
            }

            $asked = $this->asked( $who, $span, $plugin, is_array( $args ) ? $args : array(), true );

            if ( is_wp_error( $asked ) ) {
                return $asked;
            }

            $store = $this->store();

            if ( ! $store->install() ) {
                return self::not_saved();
            }

            $own = $store->row( $plugin, $ref );

            if ( is_wp_error( $own ) ) {
                return self::unread( $own );
            }

            $known = $own ? $this->known( $own, $asked['busy'], $this->scheduling->now() ) : null;

            if ( null !== $known ) {
                return $known;
            }

            $offered = $this->offered( $asked, $span );

            if ( is_wp_error( $offered ) ) {
                return $offered;
            }

            $ttl  = (int) $ttl * MINUTE_IN_SECONDS;
            $keys = array_merge( self::keys( $offered['people'], $asked['ask']['resources'], $asked['holder'] ), $own ? self::row_keys( $own ) : array() );
            $done = $this->locked( $keys, function ( $now ) use ( $store, $plugin, $ref, $asked, $offered, $ttl ) {
                $own = $store->row( $plugin, $ref );

                if ( is_wp_error( $own ) ) {
                    return $own;
                }

                $known = $own ? $this->known( $own, $asked['busy'], $now ) : null;

                if ( null !== $known ) {
                    return is_wp_error( $known ) ? $known : array( 'answer' => $known );
                }

                if ( $asked['holder'] > 0 ) {
                    $open = $store->open_holds( $asked['holder'], $plugin, $now );

                    if ( is_wp_error( $open ) ) {
                        return $open;
                    }

                    if ( $open >= $asked['most'] ) {
                        return self::refusal( 'too_many_holds', __( 'You have too many times waiting to be booked. Finish booking one, or let one go, first.', 'wordplus-sdk' ), 429 );
                    }
                }

                $user = $this->choose( $offered, $asked, $now, 0, $own ? (int) $own['id'] : 0 );

                if ( is_wp_error( $user ) ) {
                    return $user;
                }

                $fields = array_merge( self::placed( $user, $asked ), array(
                    'kind'       => WordPlus_SDK_Scheduling_Store::HELD,
                    'expires_at' => $now + $ttl,
                    'holder'     => $asked['holder'],
                    'told'       => 0,
                    'note'       => '',
                    'created_at' => $now,
                ) );

                if ( $own ) {
                    if ( 1 !== $store->update_busy( (int) $own['id'], $fields, array( 'kind' => WordPlus_SDK_Scheduling_Store::HELD, 'expires_at' => (int) $own['expires_at'] ) ) ) {
                        return self::not_saved();
                    }

                    $id = (int) $own['id'];
                } else {
                    $id = $store->insert_busy( array_merge( $fields, array( 'plugin' => $plugin, 'ref' => $ref, 'origin' => WordPlus_SDK_Scheduling_Store::origin() ) ) );

                    if ( false === $id ) {
                        return self::not_saved();
                    }

                    if ( 0 === $id ) {
                        return self::ref_used();
                    }
                }

                $row = $store->row_by_id( $id );

                return is_wp_error( $row ) || ! $row ? self::not_saved() : array( 'row' => $row, 'act' => 'held' );
            } );

            return $this->after( $done );
        }

        public function confirm( $plugin, $ref )
        {
            $refused = self::named( $plugin, $ref );

            if ( $refused ) {
                return $refused;
            }

            return $this->after( $this->on_row( $plugin, $ref, function ( array $own, $now ) {
                $kind = (int) $own['kind'];

                if ( WordPlus_SDK_Scheduling_Store::BOOKED === $kind ) {
                    return array( 'row' => $own );
                }

                if ( WordPlus_SDK_Scheduling_Store::HELD !== $kind ) {
                    return self::not_held();
                }

                if ( (int) $own['expires_at'] <= $now ) {
                    if ( (int) $own['expires_at'] + self::GRACE <= $now ) {
                        return self::not_held();
                    }

                    $free = $this->still_free( $own, $now );

                    if ( is_wp_error( $free ) ) {
                        return $free;
                    }
                }

                $fields = array( 'kind' => WordPlus_SDK_Scheduling_Store::BOOKED, 'expires_at' => 0, 'told' => 0 );

                if ( 1 !== $this->store()->update_busy( (int) $own['id'], $fields ) ) {
                    return self::not_saved();
                }

                return array( 'row' => array_merge( $own, $fields ), 'act' => 'confirmed' );
            } ) );
        }

        public function release( $plugin, $ref )
        {
            $refused = self::named( $plugin, $ref );

            if ( $refused ) {
                return $refused;
            }

            $store = $this->store();
            $row   = $store->row( $plugin, $ref );

            if ( is_wp_error( $row ) ) {
                return self::unread( $row );
            }

            if ( ! $row ) {
                return true;
            }

            if ( (string) $row['origin'] !== WordPlus_SDK_Scheduling_Store::origin() ) {
                return self::copied();
            }

            $done = $store->transaction( function () use ( $store, $plugin, $ref ) {
                $own = $store->row( $plugin, $ref, true );

                if ( is_wp_error( $own ) ) {
                    return $own;
                }

                if ( ! $own ) {
                    return array();
                }

                if ( (string) $own['origin'] !== WordPlus_SDK_Scheduling_Store::origin() ) {
                    return self::copied();
                }

                return 1 === $store->delete_busy( (int) $own['id'] ) ? array( 'row' => $own, 'act' => 'released' ) : self::not_saved();
            } );

            $done = $this->after( $done );

            return is_wp_error( $done ) ? $done : true;
        }

        public function move( $plugin, $ref, $start, $end, $who, $args )
        {
            $refused = self::named( $plugin, $ref );

            if ( $refused ) {
                return $refused;
            }

            $span = self::span( $start, $end, 5 * MINUTE_IN_SECONDS, DAY_IN_SECONDS );

            if ( is_wp_error( $span ) ) {
                return $span;
            }

            $asked = $this->asked( $who, $span, $plugin, is_array( $args ) ? $args : array(), false );

            if ( is_wp_error( $asked ) ) {
                return $asked;
            }

            $row = $this->store()->row( $plugin, $ref );

            if ( is_wp_error( $row ) ) {
                return self::unread( $row );
            }

            $state = $row ? self::movable( $row, $this->scheduling->now() ) : self::not_held();

            if ( is_wp_error( $state ) ) {
                return $state;
            }

            $offered = $this->offered( $asked, $span );

            if ( is_wp_error( $offered ) ) {
                return $offered;
            }

            $keys = self::keys( $offered['people'], $asked['ask']['resources'], 0 );

            return $this->after( $this->on_row( $plugin, $ref, function ( array $own, $now ) use ( $asked, $offered ) {
                $state = self::movable( $own, $now );

                if ( is_wp_error( $state ) ) {
                    return $state;
                }

                $user = $this->choose( $offered, $asked, $now, (int) $own['user_id'], (int) $own['id'] );

                if ( is_wp_error( $user ) ) {
                    return $user;
                }

                $fields = self::placed( $user, $asked );
                $same   = true;

                foreach ( $fields as $column => $value ) {
                    $same = $same && (string) $own[ $column ] === (string) $value;
                }

                if ( $same ) {
                    return array( 'row' => $own );
                }

                if ( 1 !== $this->store()->update_busy( (int) $own['id'], $fields ) ) {
                    return self::not_saved();
                }

                return array( 'row' => array_merge( $own, $fields ), 'act' => 'moved', 'from' => $own );
            }, $keys ) );
        }

        public function extend( $plugin, $ref, $ttl )
        {
            $refused = self::named( $plugin, $ref );

            if ( $refused ) {
                return $refused;
            }

            if ( ! self::whole( $ttl, 1, self::TTL ) ) {
                return self::bad_args( 'ttl' );
            }

            $ttl = (int) $ttl * MINUTE_IN_SECONDS;

            return $this->after( $this->on_row( $plugin, $ref, function ( array $own, $now ) use ( $ttl ) {
                $kind = (int) $own['kind'];

                if ( WordPlus_SDK_Scheduling_Store::BOOKED === $kind ) {
                    return array( 'row' => $own );
                }

                if ( WordPlus_SDK_Scheduling_Store::HELD !== $kind ) {
                    return self::not_held();
                }

                $until = min( $now + $ttl, (int) $own['created_at'] + self::LIFE );
                $live  = (int) $own['expires_at'] > $now;

                if ( $live && $until <= (int) $own['expires_at'] ) {
                    return array( 'row' => $own );
                }

                if ( ! $live ) {
                    if ( $until <= $now ) {
                        return self::refusal( 'expired', __( 'This time was held too long. Pick it again.', 'wordplus-sdk' ), 410 );
                    }

                    $free = $this->still_free( $own, $now );

                    if ( is_wp_error( $free ) ) {
                        return $free;
                    }
                }

                $fields = array( 'expires_at' => $until, 'told' => 0 );

                if ( 1 !== $this->store()->update_busy( (int) $own['id'], $fields ) ) {
                    return self::not_saved();
                }

                return array( 'row' => array_merge( $own, $fields ), 'act' => $live ? null : 'held' );
            } ) );
        }

        public function block( $who, $start, $end, $note )
        {
            $line = self::timeline_of( $who );

            if ( null === $line ) {
                return self::bad_args( 'who' );
            }

            if ( ! is_string( $note ) ) {
                return self::bad_args( 'note' );
            }

            $span = self::span( $start, $end, MINUTE_IN_SECONDS, self::BLOCK_DAYS * DAY_IN_SECONDS );

            if ( is_wp_error( $span ) ) {
                return $span;
            }

            $store = $this->store();

            if ( ! $store->install() ) {
                return self::not_saved();
            }

            $note   = sanitize_text_field( $note );
            $fields = array(
                'user_id'      => $line[0],
                'resource_ref' => $line[1],
                'plugin'       => '',
                'ref'          => 'block:' . bin2hex( random_bytes( 12 ) ),
                'grp'          => '',
                'kind'         => WordPlus_SDK_Scheduling_Store::BLOCKED,
                'starts_at'    => $span[0],
                'ends_at'      => $span[1],
                'seats'        => 1,
                'capacity'     => 1,
                'expires_at'   => 0,
                'holder'       => 0,
                'told'         => 0,
                'note'         => function_exists( 'mb_substr' ) ? mb_substr( $note, 0, 255 ) : substr( $note, 0, 255 ),
                'origin'       => WordPlus_SDK_Scheduling_Store::origin(),
                'created_at'   => $this->scheduling->now(),
            );
            $id     = $store->insert_busy( $fields );

            if ( ! $id ) {
                return self::not_saved();
            }

            do_action( 'wordplus_scheduling_blocked', $id, WordPlus_SDK_Scheduling_Store::what( $fields ) );

            return $id;
        }

        public function unblock( $id )
        {
            if ( ! self::whole( $id, 1, PHP_INT_MAX ) ) {
                return self::bad_args( 'id' );
            }

            $store = $this->store();
            $row   = $store->row_by_id( (int) $id );

            if ( is_wp_error( $row ) ) {
                return self::unread( $row );
            }

            if ( ! $row ) {
                return true;
            }

            if ( WordPlus_SDK_Scheduling_Store::BLOCKED !== (int) $row['kind'] ) {
                return self::bad_args( 'id' );
            }

            if ( (string) $row['origin'] !== WordPlus_SDK_Scheduling_Store::origin() ) {
                return self::copied();
            }

            $done = $store->delete_busy( (int) $id );

            if ( false === $done ) {
                return self::not_saved();
            }

            if ( 1 === $done ) {
                do_action( 'wordplus_scheduling_unblocked', (int) $id, WordPlus_SDK_Scheduling_Store::what( $row ) );
            }

            return true;
        }

        public function blocks( $who, $from, $to )
        {
            $line = self::timeline_of( $who );

            if ( null === $line ) {
                return self::bad_args( 'who' );
            }

            $from = WordPlus_SDK_Calendar_Time::is_day( $from ) ? WordPlus_SDK_Calendar_Time::instant( trim( $from ) ) : self::instant_of( $from );
            $to   = WordPlus_SDK_Calendar_Time::is_day( $to ) ? WordPlus_SDK_Calendar_Time::instant( trim( $to ) ) + DAY_IN_SECONDS : self::instant_of( $to );

            if ( null === $from || null === $to || $to <= $from || $to - $from > ( self::BLOCK_DAYS + 1 ) * DAY_IN_SECONDS ) {
                return new WP_Error( 'wordplus_scheduling_bad_range', __( 'These dates can’t be read.', 'wordplus-sdk' ), array( 'status' => 400 ) );
            }

            $rows = $this->store()->blocks( $line[0], $line[1], $from, $to, WordPlus_SDK_Scheduling::BUSY );

            if ( is_wp_error( $rows ) ) {
                return self::unread( $rows );
            }

            return array_map( function ( $row ) {
                return array(
                    'id'        => (int) $row['id'],
                    'user_id'   => (int) $row['user_id'],
                    'resource'  => (string) $row['resource_ref'],
                    'starts_at' => (int) $row['starts_at'],
                    'ends_at'   => (int) $row['ends_at'],
                    'note'      => (string) $row['note'],
                );
            }, $rows );
        }

        public function expire_holds( $limit = self::BATCH )
        {
            $done  = array( 'told' => 0, 'deleted' => 0, 'more' => false );
            $store = $this->store();

            if ( ! $store->exists() ) {
                return $done;
            }

            $limit = max( 1, min( 5000, (int) $limit ) );
            $held  = $store->lock( array( 'run' ), 0 );

            if ( is_wp_error( $held ) ) {
                return $done;
            }

            try {
                $now  = $this->scheduling->now();
                $rows = $store->ran_out( $now, $limit + 1 );
                $rows = is_wp_error( $rows ) ? array() : $rows;

                foreach ( array_slice( $rows, 0, $limit ) as $row ) {
                    if ( $store->tell( (int) $row['id'], $now ) ) {
                        $done['told']++;
                        do_action( 'wordplus_scheduling_hold_expired', (string) $row['plugin'], (string) $row['ref'], WordPlus_SDK_Scheduling_Store::what( $row ) );
                    }
                }

                $done['more'] = count( $rows ) > $limit;
                $left         = $limit - min( $limit, count( $rows ) );

                if ( $left > 0 ) {
                    $ids = $store->stale( $now - self::GRACE, $left + 1 );

                    if ( ! is_wp_error( $ids ) && $ids ) {
                        $done['deleted'] = (int) $store->delete_stale( array_slice( $ids, 0, $left ), $now - self::GRACE );
                        $done['more']    = $done['more'] || count( $ids ) > $left;
                    }
                }
            } finally {
                $store->unlock( $held );
            }

            $this->keep_running( $done['more'] ? $this->scheduling->now() : null, true );

            return $done;
        }

        private function keep_running( $due, $exact = false )
        {
            if ( null === $due ) {
                $due = $this->store()->next_due( self::GRACE );
            }

            if ( null === $due ) {
                wp_clear_scheduled_hook( WordPlus_SDK_Scheduling::HOLDS_EVENT );

                return;
            }

            $at   = time() + max( 0, $due - $this->scheduling->now() ) + 1;
            $next = wp_next_scheduled( WordPlus_SDK_Scheduling::HOLDS_EVENT );

            if ( $next && ( $exact ? $next === $at : $next <= $at ) ) {
                return;
            }

            if ( $next ) {
                wp_clear_scheduled_hook( WordPlus_SDK_Scheduling::HOLDS_EVENT );
            }

            wp_schedule_single_event( $at, WordPlus_SDK_Scheduling::HOLDS_EVENT );
        }

        private function asked( $who, array $span, $plugin, array $args, $holding )
        {
            $force = isset( $args['force'] ) ? $args['force'] : false;
            $pick  = isset( $args['pick'] ) ? $args['pick'] : 'first';

            if ( ! is_bool( $force ) ) {
                return self::bad_args( 'force' );
            }

            if ( ! is_string( $pick ) || ! in_array( $pick, self::PICKS, true ) ) {
                return self::bad_args( 'pick' );
            }

            $holder = 0;
            $most   = self::MOST;

            if ( $holding && isset( $args['holder'] ) ) {
                if ( ! self::whole( $args['holder'], 0, PHP_INT_MAX ) ) {
                    return self::bad_args( 'holder' );
                }

                $holder = (int) $args['holder'];
            }

            if ( $holding && isset( $args['most'] ) ) {
                if ( ! self::whole( $args['most'], 1, self::MOST_MAX ) ) {
                    return self::bad_args( 'most' );
                }

                $most = (int) $args['most'];
            }

            $ids = self::ids( $who );

            if ( null === $ids || ( ! $ids && ! $force ) || count( $ids ) > WordPlus_SDK_Scheduling::SCHEDULES ) {
                return self::bad_args( 'schedules' );
            }

            $schedules = array();

            if ( $ids ) {
                $found = $this->scheduling->schedules( $ids );

                if ( is_wp_error( $found ) ) {
                    return $found;
                }

                foreach ( $ids as $id ) {
                    if ( ! isset( $found[ $id ] ) ) {
                        return new WP_Error( 'wordplus_scheduling_not_found', __( 'This schedule isn’t there any more.', 'wordplus-sdk' ), array( 'status' => 404, 'id' => $id ) );
                    }

                    $schedules[] = $found[ $id ];
                }
            }

            $slots = array_merge( array_diff_key( $args, array_flip( self::OWN ) ), array(
                'duration' => intdiv( $span[1] - $span[0], MINUTE_IN_SECONDS ),
                'plugin'   => (string) $plugin,
            ) );
            $ask   = $this->scheduling->args( $slots, $schedules ? $schedules[0] : array( 'plugin' => (string) $plugin, 'tz' => 'UTC' ) );

            if ( is_wp_error( $ask ) ) {
                return $ask;
            }

            if ( count( $ask['resources'] ) > 1 ) {
                return self::bad_args( 'resources' );
            }

            return array(
                'ask'       => $ask,
                'schedules' => $schedules,
                'force'     => $force,
                'pick'      => $pick,
                'holder'    => $holder,
                'most'      => $most,
                'busy'      => array( $span[0] - $ask['before'], $span[1] + $ask['after'] ),
            );
        }

        private function offered( array $asked, array $span )
        {
            $ask    = $asked['ask'];
            $people = array();
            $nobody = false;
            $now    = $this->scheduling->now();

            if ( ! $asked['force'] && $span[0] < $now + $ask['notice'] ) {
                return self::refusal( 'too_soon', __( 'This time is too soon to book.', 'wordplus-sdk' ), 409 );
            }

            if ( ! $asked['force'] && $ask['ahead'] > 0 && $span[0] > $now + $ask['ahead'] ) {
                return self::refusal( 'too_far', __( 'This time is too far ahead to book.', 'wordplus-sdk' ), 409 );
            }

            $one = array_merge( $ask, array( 'lo' => $span[0], 'hi' => $span[0] + 1 ) );

            foreach ( $asked['schedules'] as $schedule ) {
                if ( ! $asked['force'] && ! isset( WordPlus_SDK_Scheduling_Slots::open( array( $schedule ), $one, array() )[ $span[0] ] ) ) {
                    continue;
                }

                $theirs = $ask['people'] ? $ask['people'] : ( (int) $schedule['user_id'] > 0 ? array( (int) $schedule['user_id'] ) : array() );
                $nobody = $nobody || ! $theirs;
                $people = array_values( array_unique( array_merge( $people, $theirs ) ) );
            }

            if ( $asked['force'] && ! $asked['schedules'] ) {
                $people = $ask['people'];
                $nobody = ! $people;
            }

            if ( ! $people && ! $nobody ) {
                return self::refusal( 'outside', __( 'This time isn’t one that can be booked.', 'wordplus-sdk' ), 409 );
            }

            if ( ! $people && ! $ask['resources'] ) {
                return self::bad_args( 'people' );
            }

            return array( 'people' => $people, 'nobody' => $nobody );
        }

        private function choose( array $offered, array $asked, $now, $prefer, $except )
        {
            $ask  = $asked['ask'];
            $busy = $asked['busy'];
            $from = $busy[0];
            $to   = $busy[1];
            $day  = null;

            if ( 'least_booked' === $asked['pick'] && count( $offered['people'] ) > 1 ) {
                $date = WordPlus_SDK_Scheduling_Slots::day_of( $busy[0] + $ask['before'], $ask['zone_object'] );
                $day  = array( WordPlus_SDK_Scheduling_Slots::at( $date, 0, $ask['zone_object'] ), WordPlus_SDK_Scheduling_Slots::at( $date + DAY_IN_SECONDS, 0, $ask['zone_object'] ) );
                $from = min( $from, $day[0] );
                $to   = max( $to, $day[1] );
            }

            $rows = $this->store()->timeline( $offered['people'], $ask['resources'], $from, $to, $now, $except );

            if ( is_wp_error( $rows ) ) {
                return $rows;
            }

            $by_user     = array();
            $by_resource = array();

            foreach ( $rows as $row ) {
                if ( (int) $row['user_id'] > 0 ) {
                    $by_user[ (int) $row['user_id'] ][] = $row;
                }

                if ( '' !== (string) $row['resource_ref'] ) {
                    $by_resource[ (string) $row['resource_ref'] ][] = $row;
                }
            }

            foreach ( $ask['resources'] as $resource ) {
                $line = new WordPlus_SDK_Scheduling_Line( isset( $by_resource[ $resource ] ) ? $by_resource[ $resource ] : array(), $ask['plugin'], $ask['group'] );

                if ( $line->left( $busy[0], $busy[1], $ask['capacity'] ) < $ask['seats'] ) {
                    return self::taken();
                }
            }

            $free = array();

            foreach ( $offered['people'] as $order => $user ) {
                $line = new WordPlus_SDK_Scheduling_Line( isset( $by_user[ $user ] ) ? $by_user[ $user ] : array(), $ask['plugin'], $ask['group'] );
                $left = $line->left( $busy[0], $busy[1], $ask['capacity'] );

                if ( $left >= $ask['seats'] ) {
                    $free[ $user ] = array( '' !== $ask['group'] && $left < $ask['capacity'] ? 0 : 1, $user === $prefer ? 0 : 1, 0, $order );
                }
            }

            if ( ! $free ) {
                return $offered['nobody'] && $ask['resources'] ? 0 : self::taken();
            }

            if ( $day ) {
                foreach ( array_keys( $free ) as $user ) {
                    $free[ $user ][2] = self::sessions( isset( $by_user[ $user ] ) ? $by_user[ $user ] : array(), $day );
                }
            }

            if ( 'round_robin' === $asked['pick'] && count( $free ) > 1 ) {
                $made = $this->store()->last_made( array_keys( $free ), $ask['plugin'], $now - self::ROTATION );

                if ( is_wp_error( $made ) ) {
                    return $made;
                }

                foreach ( array_keys( $free ) as $user ) {
                    $free[ $user ][2] = isset( $made[ $user ] ) ? $made[ $user ] : 0;
                }
            }

            asort( $free );

            return (int) key( $free );
        }

        private static function sessions( array $rows, array $day )
        {
            $seen = array();

            foreach ( $rows as $row ) {
                if ( ! in_array( (int) $row['kind'], array( WordPlus_SDK_Scheduling_Store::BOOKED, WordPlus_SDK_Scheduling_Store::HELD ), true ) || (int) $row['ends_at'] <= $day[0] || (int) $row['starts_at'] >= $day[1] ) {
                    continue;
                }

                $seen[ '' !== (string) $row['grp'] ? $row['plugin'] . '|' . $row['grp'] . '|' . $row['starts_at'] . '|' . $row['ends_at'] : 'row' . $row['id'] ] = true;
            }

            return count( $seen );
        }

        private function still_free( array $own, $now )
        {
            $users     = (int) $own['user_id'] > 0 ? array( (int) $own['user_id'] ) : array();
            $resources = '' !== (string) $own['resource_ref'] ? array( (string) $own['resource_ref'] ) : array();
            $rows      = $this->store()->timeline( $users, $resources, (int) $own['starts_at'], (int) $own['ends_at'], $now, (int) $own['id'] );

            if ( is_wp_error( $rows ) ) {
                return $rows;
            }

            $lines = array();

            foreach ( $users as $user ) {
                $lines[] = array_values( array_filter( $rows, function ( $row ) use ( $user ) {
                    return (int) $row['user_id'] === $user;
                } ) );
            }

            foreach ( $resources as $resource ) {
                $lines[] = array_values( array_filter( $rows, function ( $row ) use ( $resource ) {
                    return (string) $row['resource_ref'] === $resource;
                } ) );
            }

            foreach ( $lines as $theirs ) {
                $line = new WordPlus_SDK_Scheduling_Line( $theirs, (string) $own['plugin'], (string) $own['grp'] );

                if ( $line->left( (int) $own['starts_at'], (int) $own['ends_at'], max( 1, (int) $own['capacity'] ) ) < max( 1, (int) $own['seats'] ) ) {
                    return self::taken();
                }
            }

            return true;
        }

        private function on_row( $plugin, $ref, callable $run, array $keys = array() )
        {
            $store = $this->store();

            for ( $try = 0; $try < 3; $try++ ) {
                $row = $store->row( $plugin, $ref );

                if ( is_wp_error( $row ) ) {
                    return $row;
                }

                if ( ! $row ) {
                    return self::not_held();
                }

                if ( (string) $row['origin'] !== WordPlus_SDK_Scheduling_Store::origin() ) {
                    return self::copied();
                }

                $lines = self::row_keys( $row );
                $done  = $this->locked( array_merge( $lines, $keys ), function ( $now ) use ( $store, $plugin, $ref, $lines, $run ) {
                    $own = $store->row( $plugin, $ref, true );

                    if ( is_wp_error( $own ) ) {
                        return $own;
                    }

                    if ( ! $own ) {
                        return self::not_held();
                    }

                    return self::row_keys( $own ) === $lines ? $run( $own, $now ) : array( 'again' => true );
                } );

                if ( ! is_array( $done ) || empty( $done['again'] ) ) {
                    return $done;
                }
            }

            return self::locked_error();
        }

        private function locked( array $keys, callable $run )
        {
            $store = $this->store();
            $held  = $store->lock( $keys, self::WAIT );

            if ( is_wp_error( $held ) ) {
                return 'wordplus_scheduling_locked' === $held->get_error_code() ? self::locked_error() : $held;
            }

            try {
                $now = $this->scheduling->now();

                return $store->transaction( function () use ( $run, $now ) {
                    return $run( $now );
                } );
            } finally {
                $store->unlock( $held );
            }
        }

        private function after( $done )
        {
            if ( is_wp_error( $done ) ) {
                $code = $done->get_error_code();

                if ( 'wordplus_read_failed' === $code ) {
                    return self::unread( $done );
                }

                return 0 === strpos( $code, 'wordplus_scheduling_' ) && 'wordplus_scheduling_db' !== $code ? $done : self::not_saved();
            }

            if ( isset( $done['answer'] ) ) {
                return $done['answer'];
            }

            if ( empty( $done['row'] ) ) {
                return true;
            }

            $row = $done['row'];

            if ( ! empty( $done['act'] ) ) {
                $what = WordPlus_SDK_Scheduling_Store::what( $row );

                if ( isset( $done['from'] ) ) {
                    $what['from'] = array(
                        'user_id'   => (int) $done['from']['user_id'],
                        'resource'  => (string) $done['from']['resource_ref'],
                        'starts_at' => (int) $done['from']['starts_at'],
                        'ends_at'   => (int) $done['from']['ends_at'],
                    );
                }

                do_action( 'wordplus_scheduling_' . $done['act'], (string) $row['plugin'], (string) $row['ref'], $what );
            }

            if ( WordPlus_SDK_Scheduling_Store::HELD === (int) $row['kind'] && 'released' !== ( $done['act'] ?? '' ) ) {
                $this->keep_running( (int) $row['expires_at'] );
            }

            return self::answer( $row );
        }

        private function known( array $row, array $busy, $now )
        {
            if ( (string) $row['origin'] !== WordPlus_SDK_Scheduling_Store::origin() ) {
                return self::copied();
            }

            $kind = (int) $row['kind'];

            if ( WordPlus_SDK_Scheduling_Store::HELD === $kind && (int) $row['expires_at'] <= $now ) {
                return null;
            }

            if ( in_array( $kind, array( WordPlus_SDK_Scheduling_Store::BOOKED, WordPlus_SDK_Scheduling_Store::HELD ), true ) && (int) $row['starts_at'] === $busy[0] && (int) $row['ends_at'] === $busy[1] ) {
                return self::answer( $row );
            }

            return self::ref_used();
        }

        private static function movable( array $row, $now )
        {
            $kind = (int) $row['kind'];

            if ( WordPlus_SDK_Scheduling_Store::HELD === $kind && (int) $row['expires_at'] <= $now ) {
                return self::refusal( 'expired', __( 'This time was held too long. Pick it again.', 'wordplus-sdk' ), 410 );
            }

            return in_array( $kind, array( WordPlus_SDK_Scheduling_Store::BOOKED, WordPlus_SDK_Scheduling_Store::HELD ), true ) ? true : self::not_held();
        }

        private static function placed( $user, array $asked )
        {
            $ask = $asked['ask'];

            return array(
                'user_id'      => (int) $user,
                'resource_ref' => $ask['resources'] ? (string) $ask['resources'][0] : '',
                'grp'          => (string) $ask['group'],
                'starts_at'    => (int) $asked['busy'][0],
                'ends_at'      => (int) $asked['busy'][1],
                'seats'        => (int) $ask['seats'],
                'capacity'     => (int) $ask['capacity'],
            );
        }

        private static function answer( array $row )
        {
            $booked = WordPlus_SDK_Scheduling_Store::BOOKED === (int) $row['kind'];

            return array(
                'plugin'     => (string) $row['plugin'],
                'ref'        => (string) $row['ref'],
                'state'      => $booked ? 'booked' : 'held',
                'user_id'    => (int) $row['user_id'],
                'resource'   => (string) $row['resource_ref'],
                'group'      => (string) $row['grp'],
                'seats'      => (int) $row['seats'],
                'capacity'   => (int) $row['capacity'],
                'starts_at'  => (int) $row['starts_at'],
                'ends_at'    => (int) $row['ends_at'],
                'expires_at' => $booked ? 0 : (int) $row['expires_at'],
                'holder'     => (int) $row['holder'],
            );
        }

        private static function keys( array $people, array $resources, $holder )
        {
            $keys = array();

            foreach ( $people as $user ) {
                $keys[] = 'u' . (int) $user;
            }

            foreach ( $resources as $resource ) {
                $keys[] = 'r:' . $resource;
            }

            if ( $holder > 0 ) {
                $keys[] = 'h' . (int) $holder;
            }

            return $keys;
        }

        private static function row_keys( array $row )
        {
            return self::keys( (int) $row['user_id'] > 0 ? array( (int) $row['user_id'] ) : array(), '' !== (string) $row['resource_ref'] ? array( (string) $row['resource_ref'] ) : array(), 0 );
        }

        private static function named( $plugin, $ref )
        {
            if ( ! is_string( $plugin ) || '' === $plugin || strlen( $plugin ) > 64 || sanitize_key( $plugin ) !== $plugin || ! is_string( $ref ) || ! preg_match( WordPlus_SDK_Scheduling::REF, $ref ) ) {
                return self::refusal( 'bad_ref', __( 'This booking doesn’t say whose it is.', 'wordplus-sdk' ), 400 );
            }

            return null;
        }

        private static function span( $start, $end, $min, $max )
        {
            $start = self::instant_of( $start );
            $end   = self::instant_of( $end );

            if ( null === $start || null === $end || 0 !== $start % 60 || 0 !== $end % 60 || $end - $start < $min || $end - $start > $max ) {
                return self::refusal( 'bad_time', __( 'This time can’t be read.', 'wordplus-sdk' ), 400 );
            }

            return array( $start, $end );
        }

        private static function instant_of( $value )
        {
            if ( is_int( $value ) ) {
                return $value >= 0 ? $value : null;
            }

            if ( ! is_string( $value ) ) {
                return null;
            }

            $value = trim( $value );

            if ( ! preg_match( '/^\d{1,12}$/', $value ) && ! preg_match( '/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?(\.\d+)?\s*(Z|[+-]\d{2}:?\d{2})$/i', $value ) ) {
                return null;
            }

            return WordPlus_SDK_Calendar_Time::instant( $value );
        }

        private static function timeline_of( $who )
        {
            if ( self::whole( $who, 1, PHP_INT_MAX ) ) {
                return array( (int) $who, '' );
            }

            return is_string( $who ) && ! preg_match( '/^\d+$/', $who ) && preg_match( WordPlus_SDK_Scheduling::REF, $who ) ? array( 0, $who ) : null;
        }

        private static function ids( $who )
        {
            $who = is_array( $who ) ? array_values( $who ) : array( $who );

            foreach ( $who as $id ) {
                if ( ! self::whole( $id, 1, PHP_INT_MAX ) ) {
                    return null;
                }
            }

            return array_values( array_unique( array_map( 'intval', $who ) ) );
        }

        private static function whole( $value, $min, $max )
        {
            if ( ! is_int( $value ) && ! ( is_string( $value ) && preg_match( '/^\d{1,18}$/', $value ) ) ) {
                return false;
            }

            return (int) $value >= $min && (int) $value <= $max;
        }

        private static function refusal( $code, $words, $status, array $data = array() )
        {
            return new WP_Error( 'wordplus_scheduling_' . $code, $words, array( 'status' => $status ) + $data );
        }

        private static function bad_args( $arg )
        {
            return self::refusal( 'bad_args', __( 'These times can’t be asked for.', 'wordplus-sdk' ), 400, array( 'arg' => (string) $arg ) );
        }

        private static function taken()
        {
            return self::refusal( 'taken', __( 'Just taken: pick another time.', 'wordplus-sdk' ), 409 );
        }

        private static function ref_used()
        {
            return self::refusal( 'ref_used', __( 'This booking holds another time already.', 'wordplus-sdk' ), 409 );
        }

        private static function not_held()
        {
            return self::refusal( 'not_held', __( 'This time isn’t held any more.', 'wordplus-sdk' ), 404 );
        }

        private static function copied()
        {
            return self::refusal( 'copied', __( 'This booking was made on another copy of this site, so it stays as it is here.', 'wordplus-sdk' ), 409 );
        }

        private static function locked_error()
        {
            return self::refusal( 'locked', __( 'Many people are booking just now. Try again in a moment.', 'wordplus-sdk' ), 503 );
        }

        private static function unread( $error )
        {
            return self::refusal( 'unread', __( 'The times couldn’t be read just now. Try again in a moment.', 'wordplus-sdk' ), 503, array( 'reason' => $error instanceof WP_Error ? $error->get_error_message() : '' ) );
        }

        private static function not_saved()
        {
            return self::refusal( 'not_saved', __( 'This time couldn’t be held just now. Try again in a moment.', 'wordplus-sdk' ), 503 );
        }
    }
}
