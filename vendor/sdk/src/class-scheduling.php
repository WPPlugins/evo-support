<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Scheduling' ) ) {
    final class WordPlus_SDK_Scheduling
    {
        const API = 3;

        const HOLDS_EVENT = 'wordplus_scheduling_holds';

        const FEEDS_EVENT = 'wordplus_scheduling_feeds';

        const DAYS = 42;

        const LIMIT = 2000;

        const BUSY = 5000;

        const SCHEDULES = 20;
        const PEOPLE    = 50;
        const RESOURCES = 10;

        const REF = '/^[A-Za-z0-9_.:\/-]{1,64}$/';

        private $sdk;

        private $store = null;

        private $privacy = null;

        private $holds = null;

        private $feeds = null;

        private $elements = null;

        public function __construct( $sdk = null )
        {
            $this->sdk = $sdk;

            require_once __DIR__ . '/class-scheduling-store.php';
            require_once __DIR__ . '/class-scheduling-rules.php';
        }

        public function api()
        {
            return self::API;
        }

        public function now()
        {
            $now = apply_filters( 'wordplus_scheduling_now', null );

            return is_numeric( $now ) ? (int) $now : time();
        }

        public function store()
        {
            if ( null === $this->store ) {
                $this->store = new WordPlus_SDK_Scheduling_Store();
            }

            return $this->store;
        }

        public function privacy()
        {
            if ( null === $this->privacy ) {
                require_once __DIR__ . '/class-scheduling-privacy.php';
                $this->privacy = new WordPlus_SDK_Scheduling_Privacy( $this );
            }

            return $this->privacy;
        }

        public function holds()
        {
            if ( null === $this->holds ) {
                require_once __DIR__ . '/class-scheduling-holds.php';
                $this->holds = new WordPlus_SDK_Scheduling_Holds( $this );
            }

            return $this->holds;
        }

        public function feeds()
        {
            if ( null === $this->feeds ) {
                require_once __DIR__ . '/class-scheduling-feeds.php';
                $this->feeds = new WordPlus_SDK_Scheduling_Feeds( $this );
            }

            return $this->feeds;
        }

        public function elements()
        {
            if ( null === $this->elements ) {
                require_once __DIR__ . '/class-scheduling-elements.php';
                $this->elements = new WordPlus_SDK_Scheduling_Elements( $this, $this->sdk );
            }

            return $this->elements;
        }

        public function install()
        {
            return $this->store()->install();
        }

        public function uninstall()
        {
            $this->store()->uninstall();
            wp_clear_scheduled_hook( self::FEEDS_EVENT );
        }

        public function script( $element = 'slots', $args = array() )
        {
            return $this->elements()->script( $element, $args );
        }

        public function enqueue( $element = 'slots', $args = array() )
        {
            $this->elements()->enqueue( $element, $args );
        }

        public function availability_route( $namespace, $route, $owner, $args = array() )
        {
            $this->elements()->availability_route( $namespace, $route, $owner, $args );
        }

        public function slots_route( $namespace, $route, $ask )
        {
            $this->elements()->slots_route( $namespace, $route, $ask );
        }

        public function picker( $schedule_ids, $query, $args = array() )
        {
            return $this->elements()->picker( $schedule_ids, $query, $args );
        }

        public function read_feeds()
        {
            return $this->feeds()->run();
        }

        public function schedule( $id )
        {
            $found = $this->schedules( array( (int) $id ) );

            return is_wp_error( $found ) ? $found : ( isset( $found[ (int) $id ] ) ? $found[ (int) $id ] : null );
        }

        public function schedules( $ids )
        {
            $rows = $this->store()->schedules( (array) $ids );

            return is_wp_error( $rows ) ? self::unread( $rows ) : $this->keyed( $rows, 'id' );
        }

        public function schedule_of( $plugin, $owner_ref )
        {
            $found = $this->schedules_of( $plugin, array( (string) $owner_ref ) );

            return is_wp_error( $found ) ? $found : ( isset( $found[ (string) $owner_ref ] ) ? $found[ (string) $owner_ref ] : null );
        }

        public function schedules_of( $plugin, array $owner_refs )
        {
            $rows = $this->store()->owned( (string) $plugin, $owner_refs );

            return is_wp_error( $rows ) ? self::unread( $rows ) : $this->keyed( $rows, 'owner_ref' );
        }

        public function schedules_of_person( $user_id, $plugin = '' )
        {
            $rows = $this->store()->of_person( max( 0, (int) $user_id ), (string) $plugin );

            return is_wp_error( $rows ) ? self::unread( $rows ) : array_values( $this->keyed( $rows, 'id' ) );
        }

        public function save_schedule( $plugin, $owner_ref, $user_id, $tz, $rules )
        {
            $plugin    = is_string( $plugin ) ? $plugin : '';
            $owner_ref = is_string( $owner_ref ) ? $owner_ref : '';

            if ( '' === $plugin || strlen( $plugin ) > 64 || sanitize_key( $plugin ) !== $plugin || ! preg_match( self::REF, $owner_ref ) ) {
                return new WP_Error( 'wordplus_scheduling_bad_owner', __( 'This schedule doesn’t say whose it is.', 'wordplus-sdk' ), array( 'status' => 400 ) );
            }

            if ( ! ( is_int( $user_id ) || ( is_string( $user_id ) && preg_match( '/^\d{1,20}$/', $user_id ) ) ) || (int) $user_id < 0 ) {
                return new WP_Error( 'wordplus_scheduling_bad_owner', __( 'This schedule doesn’t say whose it is.', 'wordplus-sdk' ), array( 'status' => 400 ) );
            }

            $zone = WordPlus_SDK_Calendar_Time::zone( $tz );

            if ( ! $zone ) {
                return new WP_Error( 'wordplus_scheduling_bad_zone', __( 'Pick a time zone from the list.', 'wordplus-sdk' ), array( 'status' => 400 ) );
            }

            $since = gmdate( 'Y-m-d', $this->day_of( $this->now(), $zone ) - DAY_IN_SECONDS );
            $rules = WordPlus_SDK_Scheduling_Rules::clean( $rules, $since );

            if ( is_wp_error( $rules ) ) {
                return $rules;
            }

            if ( ! $this->store()->install() ) {
                return self::not_saved();
            }

            $now    = $this->now();
            $fields = array(
                'user_id'    => (int) $user_id,
                'tz'         => $zone->getName(),
                'rules'      => (string) wp_json_encode( $rules ),
                'updated_at' => $now,
            );

            $existing = $this->store()->owned( $plugin, array( $owner_ref ) );

            if ( is_wp_error( $existing ) ) {
                return self::unread( $existing );
            }

            if ( ! $existing ) {
                $id = $this->store()->insert_schedule( array_merge( array( 'plugin' => $plugin, 'owner_ref' => $owner_ref, 'created_at' => $now ), $fields ) );

                if ( $id > 0 ) {
                    return $this->changed( $id );
                }

                $existing = $this->store()->owned( $plugin, array( $owner_ref ) );

                if ( is_wp_error( $existing ) ) {
                    return self::unread( $existing );
                }

                if ( ! $existing ) {
                    return self::not_saved();
                }
            }

            $id = (int) $existing[0]['id'];

            return $this->store()->update_schedule( $id, $fields ) ? $this->changed( $id ) : self::not_saved();
        }

        public function delete_schedule( $id )
        {
            $done = $this->store()->delete_schedule( (int) $id );

            if ( false === $done ) {
                return self::not_saved();
            }

            if ( $done ) {
                do_action( 'wordplus_scheduling_schedule_changed', (int) $id, null );
            }

            return true;
        }

        public function rules( $rules, $tz = 'UTC' )
        {
            $zone = WordPlus_SDK_Calendar_Time::zone( $tz );

            if ( ! $zone ) {
                return new WP_Error( 'wordplus_scheduling_bad_zone', __( 'Pick a time zone from the list.', 'wordplus-sdk' ), array( 'status' => 400 ) );
            }

            return WordPlus_SDK_Scheduling_Rules::clean( $rules, gmdate( 'Y-m-d', $this->day_of( $this->now(), $zone ) - DAY_IN_SECONDS ) );
        }

        public function slots( $schedule_ids, $from, $to, $args = array() )
        {
            $ids = is_array( $schedule_ids ) ? array_values( $schedule_ids ) : array( $schedule_ids );

            foreach ( $ids as $id ) {
                if ( ! ( is_int( $id ) || ( is_string( $id ) && preg_match( '/^\d{1,20}$/', $id ) ) ) ) {
                    return self::bad_args( 'schedules' );
                }
            }

            $ids = array_values( array_unique( array_map( 'intval', $ids ) ) );

            if ( ! $ids || count( $ids ) > self::SCHEDULES || min( $ids ) <= 0 ) {
                return self::bad_args( 'schedules' );
            }

            $found = $this->schedules( $ids );

            if ( is_wp_error( $found ) ) {
                return $found;
            }

            $schedules = array();

            foreach ( $ids as $id ) {
                if ( ! isset( $found[ $id ] ) ) {
                    return new WP_Error( 'wordplus_scheduling_not_found', __( 'This schedule isn’t there any more.', 'wordplus-sdk' ), array( 'status' => 404, 'id' => $id ) );
                }

                $schedules[] = $found[ $id ];
            }

            $ask = $this->ask( is_array( $args ) ? $args : array(), $schedules[0] );

            if ( is_wp_error( $ask ) ) {
                return $ask;
            }

            $range = $this->range( $from, $to, $ask['zone'] );

            if ( is_wp_error( $range ) ) {
                return $range;
            }

            list( $from, $to, $more ) = $range;

            $now = $this->now();
            $lo  = max( $from, $now + $ask['notice'] );
            $hi  = $ask['ahead'] > 0 ? min( $to, $now + $ask['ahead'] + 1 ) : $to;
            $ask = array_merge( $ask, array( 'lo' => $lo, 'hi' => $hi ) );
            $open = array();

            if ( $lo < $hi ) {
                $people = $ask['people'];

                if ( ! $people ) {
                    foreach ( $schedules as $schedule ) {
                        $people[] = (int) $schedule['user_id'];
                    }
                }

                $rows = $this->store()->busy( $people, $ask['resources'], $lo - $ask['before'], $hi + $ask['duration'] + $ask['after'], $now, self::BUSY + 1 );

                if ( is_wp_error( $rows ) ) {
                    return self::unread( $rows );
                }

                if ( count( $rows ) > self::BUSY ) {
                    $sure      = (int) $rows[ self::BUSY ]['starts_at'] - $ask['duration'] - $ask['after'] + 1;
                    $rows      = array_slice( $rows, 0, self::BUSY );
                    $day       = $this->day_start( max( $from, $sure ), $ask['zone_object'] );
                    $to        = $day > $from ? $day : max( $from + 1, $sure );
                    $ask['hi'] = min( $hi, $to );
                    $more      = true;
                }

                require_once __DIR__ . '/class-scheduling-slots.php';

                $open = WordPlus_SDK_Scheduling_Slots::open( $schedules, $ask, $rows );
            }

            return $this->answer( $open, $from, $to, $more, $ask );
        }

        public function busy( $user_id, $from, $to )
        {
            $range = $this->range( $from, $to, WordPlus_SDK_Calendar_Time::zone( 'UTC' ) );

            if ( is_wp_error( $range ) || (int) $user_id <= 0 ) {
                return is_wp_error( $range ) ? $range : array();
            }

            $rows = $this->store()->busy( array( (int) $user_id ), array(), $range[0], $range[1], $this->now(), self::BUSY );

            if ( is_wp_error( $rows ) ) {
                return self::unread( $rows );
            }

            require_once __DIR__ . '/class-scheduling-slots.php';

            $spans = array();

            foreach ( $rows as $row ) {
                $spans[] = array( max( $range[0], (int) $row['starts_at'] ), min( $range[1], (int) $row['ends_at'] ) );
            }

            return array_map( function ( $span ) {
                return array( 'start' => $span[0], 'end' => $span[1] );
            }, WordPlus_SDK_Scheduling_Line::merge( $spans ) );
        }

        public function hold( $who, $start, $end, $ttl, $plugin, $ref, $args = array() )
        {
            return $this->holds()->hold( $who, $start, $end, $ttl, $plugin, $ref, $args );
        }

        public function confirm( $plugin, $ref )
        {
            return $this->holds()->confirm( $plugin, $ref );
        }

        public function release( $plugin, $ref )
        {
            return $this->holds()->release( $plugin, $ref );
        }

        public function move( $plugin, $ref, $start, $end, $who, $args = array() )
        {
            return $this->holds()->move( $plugin, $ref, $start, $end, $who, $args );
        }

        public function extend( $plugin, $ref, $ttl )
        {
            return $this->holds()->extend( $plugin, $ref, $ttl );
        }

        public function block( $who, $start, $end, $note = '' )
        {
            return $this->holds()->block( $who, $start, $end, $note );
        }

        public function unblock( $id )
        {
            return $this->holds()->unblock( $id );
        }

        public function blocks( $who, $from, $to )
        {
            return $this->holds()->blocks( $who, $from, $to );
        }

        public function expire_holds( $limit = 500 )
        {
            return $this->holds()->expire_holds( $limit );
        }

        public function args( array $args, array $first )
        {
            return $this->ask( $args, $first );
        }

        private function ask( array $args, array $first )
        {
            $int = function ( $key, $default, $min, $max ) use ( $args ) {
                if ( ! isset( $args[ $key ] ) ) {
                    return $default;
                }

                $value = $args[ $key ];

                if ( ! is_int( $value ) && ! ( is_string( $value ) && preg_match( '/^\d{1,9}$/', $value ) ) ) {
                    return null;
                }

                return (int) $value >= $min && (int) $value <= $max ? (int) $value : null;
            };

            $duration = $int( 'duration', 60, 5, 1440 );
            $ask      = array(
                'duration' => $duration,
                'step'     => null === $duration ? null : $int( 'step', min( $duration, 60 ), 5, 1440 ),
                'before'   => $int( 'buffer_before', 0, 0, 1440 ),
                'after'    => $int( 'buffer_after', 0, 0, 1440 ),
                'notice'   => $int( 'min_notice', 0, 0, 525600 ),
                'ahead'    => $int( 'max_ahead', 0, 0, 1051200 ),
                'capacity' => $int( 'capacity', 1, 1, 10000 ),
                'limit'    => $int( 'limit', self::LIMIT, 1, self::LIMIT ),
            );
            $ask['seats'] = null === $ask['capacity'] ? null : $int( 'seats', 1, 1, $ask['capacity'] );
            $names        = array( 'before' => 'buffer_before', 'after' => 'buffer_after', 'notice' => 'min_notice', 'ahead' => 'max_ahead' );

            foreach ( $ask as $key => $value ) {
                if ( null === $value ) {
                    return self::bad_args( isset( $names[ $key ] ) ? $names[ $key ] : $key );
                }
            }

            foreach ( array( 'duration', 'before', 'after', 'notice', 'ahead' ) as $key ) {
                $ask[ $key ] *= MINUTE_IN_SECONDS;
            }

            $people = isset( $args['people'] ) ? $args['people'] : array();

            if ( ! is_array( $people ) || count( $people ) > self::PEOPLE ) {
                return self::bad_args( 'people' );
            }

            foreach ( $people as $user ) {
                if ( ! ( is_int( $user ) || ( is_string( $user ) && preg_match( '/^\d{1,20}$/', $user ) ) ) || (int) $user <= 0 ) {
                    return self::bad_args( 'people' );
                }
            }

            $resources = isset( $args['resources'] ) ? $args['resources'] : array();

            if ( ! is_array( $resources ) || count( $resources ) > self::RESOURCES ) {
                return self::bad_args( 'resources' );
            }

            foreach ( $resources as $resource ) {
                if ( ! is_string( $resource ) || ! preg_match( self::REF, $resource ) ) {
                    return self::bad_args( 'resources' );
                }
            }

            $group  = isset( $args['group'] ) ? $args['group'] : '';
            $plugin = isset( $args['plugin'] ) ? $args['plugin'] : $first['plugin'];

            if ( ! is_string( $group ) || ( '' !== $group && ! preg_match( self::REF, $group ) ) ) {
                return self::bad_args( 'group' );
            }

            if ( ! is_string( $plugin ) || sanitize_key( $plugin ) !== $plugin ) {
                return self::bad_args( 'plugin' );
            }

            $zone = WordPlus_SDK_Calendar_Time::zone( isset( $args['zone'] ) ? $args['zone'] : $first['tz'] );

            if ( ! $zone ) {
                return self::bad_args( 'zone' );
            }

            return array_merge( $ask, array(
                'people'      => array_values( array_unique( array_map( 'intval', $people ) ) ),
                'resources'   => array_values( array_unique( $resources ) ),
                'group'       => $group,
                'plugin'      => $plugin,
                'zone'        => $zone->getName(),
                'zone_object' => $zone,
            ) );
        }

        private function range( $from, $to, $zone )
        {
            $zone = $zone instanceof DateTimeZone ? $zone : WordPlus_SDK_Calendar_Time::zone( $zone );
            $from = $this->point( $from, $zone, false );
            $to   = $this->point( $to, $zone, true );

            if ( null === $from || null === $to || $to <= $from ) {
                return new WP_Error( 'wordplus_scheduling_bad_range', __( 'These dates can’t be read.', 'wordplus-sdk' ), array( 'status' => 400 ) );
            }

            $last = $this->day_of( $from, $zone ) + self::DAYS * DAY_IN_SECONDS;
            $most = $this->at( $last, $zone );

            return $to > $most ? array( $from, $most, true ) : array( $from, $to, false );
        }

        private function point( $value, DateTimeZone $zone, $end )
        {
            if ( WordPlus_SDK_Calendar_Time::is_day( $value ) ) {
                $day = WordPlus_SDK_Calendar_Time::instant( trim( $value ) );

                return $this->at( $day + ( $end ? DAY_IN_SECONDS : 0 ), $zone );
            }

            $at = WordPlus_SDK_Calendar_Time::instant( $value );

            return null === $at || $at < 0 || $at > 253370764799 ? null : $at;
        }

        private function answer( array $open, $from, $to, $more, array $ask )
        {
            $zone  = $ask['zone_object'];
            $days  = array();
            $first = $this->day_of( $from, $zone );
            $last  = $this->day_of( $to - 1, $zone );

            for ( $day = $first; $day <= $last; $day += DAY_IN_SECONDS ) {
                $days[ gmdate( 'Y-m-d', $day ) ] = array();
            }

            if ( count( $open ) > $ask['limit'] ) {
                $starts = array_keys( $open );
                $over   = $starts[ $ask['limit'] ];
                $cut    = $this->day_start( $over, $zone );

                $to   = $cut > $starts[0] ? $cut : $over;
                $more = true;

                foreach ( array_keys( $days ) as $date ) {
                    if ( $this->at( (int) WordPlus_SDK_Calendar_Time::instant( $date ), $zone ) >= $to ) {
                        unset( $days[ $date ] );
                    }
                }
            }

            foreach ( $open as $start => $seats ) {
                if ( $start >= $to ) {
                    break;
                }

                $date = gmdate( 'Y-m-d', $this->day_of( $start, $zone ) );

                if ( isset( $days[ $date ] ) ) {
                    $days[ $date ][] = array( 'start' => (int) $start, 'end' => (int) $start + $ask['duration'], 'seats' => (int) $seats );
                }
            }

            return array(
                'zone' => $ask['zone'],
                'from' => (int) $from,
                'to'   => (int) $to,
                'more' => (bool) $more,
                'days' => $days,
            );
        }

        private function day_of( $at, DateTimeZone $zone )
        {
            $local = WordPlus_SDK_Calendar_Time::local( $at, $zone );

            return gmmktime( 0, 0, 0, $local[1], $local[2], $local[0] );
        }

        private function at( $day, DateTimeZone $zone )
        {
            return WordPlus_SDK_Calendar_Time::wall( (int) gmdate( 'Y', $day ), (int) gmdate( 'n', $day ), (int) gmdate( 'j', $day ), 0, 0, 0, $zone );
        }

        private function day_start( $at, DateTimeZone $zone )
        {
            return $this->at( $this->day_of( $at, $zone ), $zone );
        }

        private function keyed( array $rows, $column )
        {
            $out = array();

            foreach ( $rows as $row ) {
                $schedule = self::schedule_from( $row );

                $out[ $schedule[ $column ] ] = $schedule;
            }

            return $out;
        }

        private static function schedule_from( array $row )
        {
            $rules = WordPlus_SDK_Scheduling_Rules::clean( (string) $row['rules'] );

            return array(
                'id'         => (int) $row['id'],
                'plugin'     => (string) $row['plugin'],
                'owner_ref'  => (string) $row['owner_ref'],
                'user_id'    => (int) $row['user_id'],
                'tz'         => (string) $row['tz'],
                'rules'      => is_wp_error( $rules ) ? WordPlus_SDK_Scheduling_Rules::none() : $rules,
                'created_at' => (int) $row['created_at'],
                'updated_at' => (int) $row['updated_at'],
            );
        }

        private function changed( $id )
        {
            $schedule = $this->schedule( $id );

            do_action( 'wordplus_scheduling_schedule_changed', (int) $id, is_array( $schedule ) ? $schedule : null );

            return (int) $id;
        }

        private static function bad_args( $arg )
        {
            return new WP_Error( 'wordplus_scheduling_bad_args', __( 'These times can’t be asked for.', 'wordplus-sdk' ), array( 'status' => 400, 'arg' => (string) $arg ) );
        }

        private static function unread( $error )
        {
            return new WP_Error( 'wordplus_scheduling_unread', __( 'The times couldn’t be read just now. Try again in a moment.', 'wordplus-sdk' ), array( 'status' => 503, 'reason' => $error instanceof WP_Error ? $error->get_error_message() : '' ) );
        }

        private static function not_saved()
        {
            return new WP_Error( 'wordplus_scheduling_not_saved', __( 'The hours couldn’t be saved just now. Try again in a moment.', 'wordplus-sdk' ), array( 'status' => 503 ) );
        }
    }
}
