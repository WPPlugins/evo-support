<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Scheduling_Elements' ) ) {
    final class WordPlus_SDK_Scheduling_Elements
    {
        const SLOTS        = 'wordplus-scheduling-slots';
        const AVAILABILITY = 'wordplus-scheduling-availability';

        const DEPS = array( 'wp-i18n' );

        const DAYS  = 42;
        const FIRST = 14;

        private $scheduling;

        private $sdk;

        private $registered = array();

        private $answers;

        public function __construct( WordPlus_SDK_Scheduling $scheduling, $sdk = null )
        {
            $this->scheduling = $scheduling;
            $this->sdk        = $sdk;
            $this->answers    = new SplObjectStorage();
        }

        public function script( $element = 'slots', $args = array() )
        {
            $element = 'availability' === $element ? 'availability' : 'slots';
            $handle  = 'availability' === $element ? self::AVAILABILITY : self::SLOTS;

            if ( isset( $this->registered[ $handle ] ) || ! $this->sdk ) {
                return $handle;
            }

            $this->registered[ $handle ] = true;
            $file                        = 'scheduling/scheduling-' . $element . '.min.js';

            $deps = 'availability' === $element ? $this->sdk->i18n()->deps( self::AVAILABILITY, self::DEPS ) : $this->sdk->i18n()->deps( self::SLOTS, self::DEPS );

            wp_register_script( $handle, $this->sdk->url( $file ), $deps, $this->sdk->asset_version( $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
            wp_add_inline_script( $handle, 'window.wordplusSchedulingConfig = Object.assign( window.wordplusSchedulingConfig || {}, ' . wp_json_encode( $this->config( is_array( $args ) ? $args : array(), $element ) ) . ' );', 'before' );

            if ( 'availability' === $element ) {
                $calendar = $this->sdk->calendar();

                wp_add_inline_script( $handle, 'window.wordplusSchedulingZones = ' . wp_json_encode( $calendar ? $calendar->zones() : array() ) . ';', 'before' );
            }

            return $handle;
        }

        public function enqueue( $element = 'slots', $args = array() )
        {
            wp_enqueue_script( $this->script( $element, $args ) );
        }

        public function config( array $args, $element = 'slots' )
        {
            $hours  = isset( $args['hours'] ) && in_array( (int) $args['hours'], array( 12, 24 ), true ) ? (int) $args['hours'] : ( preg_match( '/(?<!\\\\)[aAgh]/', (string) get_option( 'time_format', 'H:i' ) ) ? 12 : 24 );
            $viewer = WordPlus_SDK_Calendar_Time::zone( isset( $args['viewer'] ) ? $args['viewer'] : '' );
            $config = array(
                'hours'  => $hours,
                'week'   => max( 0, min( 6, (int) get_option( 'start_of_week', 1 ) ) ),
                'locale' => str_replace( '_', '-', (string) determine_locale() ),
                'site'   => wp_timezone_string(),
                'nonce'  => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
            );

            if ( $viewer ) {
                $config['viewer'] = $viewer->getName();
            }

            if ( 'availability' === $element ) {
                $config['feeds'] = is_user_logged_in() ? esc_url_raw( rest_url( 'wordplus/v1/scheduling/feeds' ) ) : '';
                $config['copy']  = WordPlus_SDK::is_copy() ? __( 'This is a staging copy: its hours and time off are its own to try, calendars aren’t read here, and the live site’s bookings still count.', 'wordplus-sdk' ) : '';
            }

            return $config;
        }

        public function availability_route( $namespace, $route, $owner, $args = array() )
        {
            register_rest_route( (string) $namespace, (string) $route, array(
                array(
                    'methods'             => 'GET',
                    'callback'            => function ( $request ) use ( $owner ) {
                        return $this->respond( $this->hours( $this->owner( $owner, $request ) ) );
                    },
                    'permission_callback' => array( $this, 'may_edit_route' ),
                    'wordplus_owner'      => $owner,
                ),
                array(
                    'methods'             => 'POST',
                    'callback'            => function ( $request ) use ( $owner ) {
                        return $this->respond( $this->save( $this->owner( $owner, $request ), self::body( $request ) ) );
                    },
                    'permission_callback' => array( $this, 'may_edit_route' ),
                    'wordplus_owner'      => $owner,
                ),
            ) );

            if ( empty( $args['blocks'] ) ) {
                return;
            }

            register_rest_route( (string) $namespace, rtrim( (string) $route, '/' ) . '/blocks', array(
                array(
                    'methods'             => 'GET',
                    'callback'            => function ( $request ) use ( $owner ) {
                        return $this->respond( $this->time_off( $this->owner( $owner, $request ), $request->get_param( 'from' ), $request->get_param( 'to' ) ) );
                    },
                    'permission_callback' => array( $this, 'may_edit_route' ),
                    'wordplus_owner'      => $owner,
                ),
                array(
                    'methods'             => 'POST',
                    'callback'            => function ( $request ) use ( $owner ) {
                        return $this->respond( $this->add_time_off( $this->owner( $owner, $request ), self::body( $request ) ) );
                    },
                    'permission_callback' => array( $this, 'may_edit_route' ),
                    'wordplus_owner'      => $owner,
                ),
                array(
                    'methods'             => 'DELETE',
                    'callback'            => function ( $request ) use ( $owner ) {
                        return $this->respond( $this->remove_time_off( $this->owner( $owner, $request ), $request->get_param( 'id' ) ) );
                    },
                    'permission_callback' => array( $this, 'may_edit_route' ),
                    'wordplus_owner'      => $owner,
                ),
            ) );
        }

        private function may_edit( $owner, $request )
        {
            $whose = $this->owner( $owner, $request );

            return is_wp_error( $whose ) ? $whose : true;
        }

        public function hours( $whose )
        {
            if ( is_wp_error( $whose ) ) {
                return $whose;
            }

            $schedule = $this->scheduling->schedule_of( $whose['plugin'], $whose['owner_ref'] );

            if ( is_wp_error( $schedule ) ) {
                return $schedule;
            }

            if ( ! $schedule ) {
                require_once __DIR__ . '/class-scheduling-rules.php';

                return array( 'zone' => $whose['tz'], 'rules' => self::shape( WordPlus_SDK_Scheduling_Rules::none() ), 'updated_at' => 0, 'saved' => false );
            }

            return array( 'zone' => $schedule['tz'], 'rules' => self::shape( $schedule['rules'] ), 'updated_at' => (int) $schedule['updated_at'], 'saved' => true );
        }

        public function save( $whose, array $body )
        {
            if ( is_wp_error( $whose ) ) {
                return $whose;
            }

            $current = $this->hours( $whose );

            if ( is_wp_error( $current ) ) {
                return $current;
            }

            if ( isset( $body['base'] ) && is_numeric( $body['base'] ) && $current['saved'] && $current['updated_at'] > (int) $body['base'] ) {
                return new WP_Error( 'wordplus_scheduling_changed', __( 'These hours were changed somewhere else since you opened them.', 'wordplus-sdk' ), array( 'status' => 409, 'current' => $current ) );
            }

            $zone  = isset( $body['zone'] ) && is_string( $body['zone'] ) ? $body['zone'] : $current['zone'];
            $rules = isset( $body['rules'] ) ? $body['rules'] : null;
            $saved = $this->scheduling->save_schedule( $whose['plugin'], $whose['owner_ref'], $whose['user_id'], $zone, $rules );

            return is_wp_error( $saved ) ? $saved : $this->hours( $whose );
        }

        public function time_off( $whose, $from = null, $to = null )
        {
            if ( is_wp_error( $whose ) ) {
                return $whose;
            }

            $today = gmdate( 'Y-m-d', $this->scheduling->now() );
            $from  = is_string( $from ) && WordPlus_SDK_Calendar_Time::is_day( $from ) ? $from : gmdate( 'Y-m-d', $this->scheduling->now() - DAY_IN_SECONDS );
            $to    = is_string( $to ) && WordPlus_SDK_Calendar_Time::is_day( $to ) ? $to : gmdate( 'Y-m-d', (int) WordPlus_SDK_Calendar_Time::instant( $today ) + 365 * DAY_IN_SECONDS );
            $found = $this->scheduling->blocks( self::who( $whose ), $from, $to );

            if ( is_wp_error( $found ) ) {
                return $found;
            }

            return array( 'blocks' => array_map( function ( $block ) {
                return array( 'id' => $block['id'], 'starts_at' => $block['starts_at'], 'ends_at' => $block['ends_at'], 'note' => $block['note'] );
            }, $found ) );
        }

        public function add_time_off( $whose, array $body )
        {
            if ( is_wp_error( $whose ) ) {
                return $whose;
            }

            $start = isset( $body['start'] ) ? $body['start'] : null;
            $end   = isset( $body['end'] ) ? $body['end'] : null;
            $note  = isset( $body['note'] ) && is_string( $body['note'] ) ? $body['note'] : '';
            $id    = $this->scheduling->block( self::who( $whose ), $start, $end, $note );

            if ( is_wp_error( $id ) ) {
                return $id;
            }

            $row = $this->scheduling->store()->row_by_id( $id );

            return is_array( $row ) ? array( 'id' => (int) $row['id'], 'starts_at' => (int) $row['starts_at'], 'ends_at' => (int) $row['ends_at'], 'note' => (string) $row['note'] ) : array( 'id' => (int) $id );
        }

        public function remove_time_off( $whose, $id )
        {
            if ( is_wp_error( $whose ) ) {
                return $whose;
            }

            if ( ! is_numeric( $id ) || (int) $id <= 0 ) {
                return new WP_Error( 'wordplus_scheduling_bad_args', __( 'This time off isn’t there.', 'wordplus-sdk' ), array( 'status' => 400, 'arg' => 'id' ) );
            }

            $row = $this->scheduling->store()->row_by_id( (int) $id );

            if ( is_wp_error( $row ) ) {
                return new WP_Error( 'wordplus_scheduling_unread', __( 'The times couldn’t be read just now. Try again in a moment.', 'wordplus-sdk' ), array( 'status' => 503 ) );
            }

            if ( ! $row ) {
                return array( 'removed' => true );
            }

            $who = self::who( $whose );

            if ( WordPlus_SDK_Scheduling_Store::BLOCKED !== (int) $row['kind'] || ( is_int( $who ) ? (int) $row['user_id'] !== $who : (string) $row['resource_ref'] !== $who ) ) {
                return new WP_Error( 'rest_forbidden', __( 'This time off isn’t yours.', 'wordplus-sdk' ), array( 'status' => 403 ) );
            }

            $done = $this->scheduling->unblock( (int) $id );

            return is_wp_error( $done ) ? $done : array( 'removed' => true );
        }

        public function slots_route( $namespace, $route, $ask )
        {
            register_rest_route( (string) $namespace, (string) $route, array(
                'methods'             => 'GET',
                'callback'            => function ( $request ) use ( $ask ) {
                    $asked = $this->asked( $ask, $request );

                    return $this->respond( is_wp_error( $asked ) ? $asked : $this->picker( $asked['schedules'], $request, $asked['args'] ) );
                },
                'permission_callback' => array( $this, 'may_ask_route' ),
                'wordplus_ask'        => $ask,
            ) );
        }

        public function may_edit_route( $request )
        {
            return $this->may_edit( $this->route_attribute( $request, 'wordplus_owner' ), $request );
        }

        public function may_ask_route( $request )
        {
            $asked = $this->asked( $this->route_attribute( $request, 'wordplus_ask' ), $request );

            return is_wp_error( $asked ) ? $asked : true;
        }

        private function route_attribute( $request, $name )
        {
            $attributes = is_object( $request ) && method_exists( $request, 'get_attributes' ) ? (array) $request->get_attributes() : array();

            return isset( $attributes[ $name ] ) ? $attributes[ $name ] : null;
        }

        public function picker( $schedule_ids, $query, $args = array() )
        {
            $read = function ( $key ) use ( $query ) {
                if ( is_object( $query ) && method_exists( $query, 'get_param' ) ) {
                    return $query->get_param( $key );
                }

                return is_array( $query ) && isset( $query[ $key ] ) ? $query[ $key ] : null;
            };

            $ids    = is_array( $schedule_ids ) ? array_values( $schedule_ids ) : array( $schedule_ids );
            $first  = $ids ? $this->scheduling->schedule( reset( $ids ) ) : null;
            $args   = is_array( $args ) ? $args : array();
            $viewer = WordPlus_SDK_Calendar_Time::zone( (string) $read( 'zone' ) );
            $zone   = $viewer ? $viewer : WordPlus_SDK_Calendar_Time::zone( isset( $args['zone'] ) ? $args['zone'] : ( is_array( $first ) ? $first['tz'] : 'UTC' ) );
            $zone   = $zone ? $zone : new DateTimeZone( 'UTC' );

            if ( is_wp_error( $first ) ) {
                return $first;
            }

            $local = WordPlus_SDK_Calendar_Time::local( $this->scheduling->now(), $zone );
            $today = gmmktime( 0, 0, 0, $local[1], $local[2], $local[0] );
            $from  = WordPlus_SDK_Calendar_Time::is_day( $read( 'from' ) ) ? (int) WordPlus_SDK_Calendar_Time::instant( trim( (string) $read( 'from' ) ) ) : $today;
            $from  = max( $today, $from );
            $to    = WordPlus_SDK_Calendar_Time::is_day( $read( 'to' ) ) ? (int) WordPlus_SDK_Calendar_Time::instant( trim( (string) $read( 'to' ) ) ) : $from + ( self::FIRST - 1 ) * DAY_IN_SECONDS;
            $to    = max( $from, min( $to, $from + ( self::DAYS - 1 ) * DAY_IN_SECONDS ) );

            $answer = $this->scheduling->slots( $ids, gmdate( 'Y-m-d', $from ), gmdate( 'Y-m-d', $to ), array_merge( $args, array( 'zone' => $zone->getName() ) ) );

            if ( is_wp_error( $answer ) ) {
                return $answer;
            }

            return array_merge( $answer, array(
                'schedule_zone' => is_array( $first ) ? $first['tz'] : $zone->getName(),
                'capacity'      => isset( $args['capacity'] ) ? max( 1, (int) $args['capacity'] ) : 1,
                'duration'      => isset( $args['duration'] ) ? (int) $args['duration'] : 60,
                'now'           => $this->scheduling->now(),
            ) );
        }

        private function owner( $owner, $request )
        {
            if ( isset( $this->answers[ $request ] ) ) {
                return $this->answers[ $request ];
            }

            $whose = is_callable( $owner ) ? call_user_func( $owner, $request ) : null;

            if ( ! is_wp_error( $whose ) ) {
                $whose = is_array( $whose ) && isset( $whose['plugin'], $whose['owner_ref'] ) ? $whose : new WP_Error( 'rest_forbidden', __( 'These hours aren’t yours to change.', 'wordplus-sdk' ), array( 'status' => 403 ) );
            }

            if ( ! is_wp_error( $whose ) ) {
                $tz    = WordPlus_SDK_Calendar_Time::zone( isset( $whose['tz'] ) ? $whose['tz'] : wp_timezone_string() );
                $whose = array(
                    'plugin'    => (string) $whose['plugin'],
                    'owner_ref' => (string) $whose['owner_ref'],
                    'user_id'   => isset( $whose['user_id'] ) ? max( 0, (int) $whose['user_id'] ) : 0,
                    'resource'  => isset( $whose['resource'] ) ? (string) $whose['resource'] : '',
                    'tz'        => $tz ? $tz->getName() : 'UTC',
                );
            }

            $this->answers[ $request ] = $whose;

            return $whose;
        }

        private function asked( $ask, $request )
        {
            if ( isset( $this->answers[ $request ] ) ) {
                return $this->answers[ $request ];
            }

            $asked = is_callable( $ask ) ? call_user_func( $ask, $request ) : null;

            if ( ! is_wp_error( $asked ) ) {
                $asked = is_array( $asked ) && ! empty( $asked['schedules'] ) ? array( 'schedules' => $asked['schedules'], 'args' => isset( $asked['args'] ) && is_array( $asked['args'] ) ? $asked['args'] : array() ) : new WP_Error( 'rest_forbidden', __( 'These times aren’t open to you.', 'wordplus-sdk' ), array( 'status' => 403 ) );
            }

            $this->answers[ $request ] = $asked;

            return $asked;
        }

        private static function who( array $whose )
        {
            return $whose['user_id'] > 0 || '' === $whose['resource'] ? (int) $whose['user_id'] : $whose['resource'];
        }

        private static function body( $request )
        {
            $body = method_exists( $request, 'get_json_params' ) ? $request->get_json_params() : null;

            return is_array( $body ) ? $body : array();
        }

        private static function shape( array $rules )
        {
            return array( 'week' => (object) $rules['week'], 'overrides' => (object) $rules['overrides'] );
        }

        private function respond( $answer )
        {
            return is_wp_error( $answer ) ? $answer : rest_ensure_response( $answer );
        }
    }
}
