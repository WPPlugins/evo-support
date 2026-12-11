<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Scheduling_Line' ) ) {
    final class WordPlus_SDK_Scheduling_Line
    {
        private $taken = array();

        private $sessions = array();

        public function __construct( array $rows, $plugin = '', $group = '' )
        {
            $taken = array();
            $seats = array();

            foreach ( $rows as $row ) {
                $start = (int) $row['starts_at'];
                $end   = (int) $row['ends_at'];

                if ( $end <= $start ) {
                    continue;
                }

                if ( '' !== (string) $group && (string) $plugin === (string) $row['plugin'] && (string) $group === (string) $row['grp'] ) {
                    $key           = $start . ':' . $end;
                    $seats[ $key ] = array( $start, $end, ( isset( $seats[ $key ] ) ? $seats[ $key ][2] : 0 ) + max( 1, (int) $row['seats'] ) );
                } else {
                    $taken[] = array( $start, $end );
                }
            }

            $this->taken = self::merge( $taken );

            usort( $seats, function ( $a, $b ) {
                return $a[0] === $b[0] ? $a[1] - $b[1] : $a[0] - $b[0];
            } );

            foreach ( $seats as $session ) {
                $last = count( $this->sessions ) - 1;

                if ( $last >= 0 && $session[0] < $this->sessions[ $last ][1] ) {
                    $this->sessions[ $last ][1] = max( $this->sessions[ $last ][1], $session[1] );
                    $this->sessions[ $last ][2] = null;
                } else {
                    $this->sessions[] = $session;
                }
            }
        }

        public function left( $start, $end, $capacity )
        {
            if ( null !== self::overlapping( $this->taken, $start, $end ) ) {
                return 0;
            }

            $at = self::overlapping( $this->sessions, $start, $end );

            if ( null === $at ) {
                return $capacity;
            }

            $session = $this->sessions[ $at ];

            if ( null === $session[2] || $session[0] !== $start || $session[1] !== $end ) {
                return 0;
            }

            return max( 0, $capacity - $session[2] );
        }

        public static function merge( array $spans )
        {
            usort( $spans, function ( $a, $b ) {
                return $a[0] - $b[0];
            } );

            $merged = array();

            foreach ( $spans as $span ) {
                $last = count( $merged ) - 1;

                if ( $last >= 0 && $span[0] <= $merged[ $last ][1] ) {
                    $merged[ $last ][1] = max( $merged[ $last ][1], $span[1] );
                } else {
                    $merged[] = array( (int) $span[0], (int) $span[1] );
                }
            }

            return $merged;
        }

        public static function overlapping( array $spans, $start, $end )
        {
            $low  = 0;
            $high = count( $spans );

            while ( $low < $high ) {
                $middle = ( $low + $high ) >> 1;

                if ( $spans[ $middle ][1] > $start ) {
                    $high = $middle;
                } else {
                    $low = $middle + 1;
                }
            }

            return $low < count( $spans ) && $spans[ $low ][0] < $end ? $low : null;
        }
    }
}

if ( ! class_exists( 'WordPlus_SDK_Scheduling_Slots' ) ) {
    final class WordPlus_SDK_Scheduling_Slots
    {
        public static function open( array $schedules, array $ask, array $rows )
        {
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

            $lines = array( 'user' => array(), 'resource' => array() );

            foreach ( $by_user as $user => $theirs ) {
                $lines['user'][ $user ] = new WordPlus_SDK_Scheduling_Line( $theirs, $ask['plugin'], $ask['group'] );
            }

            foreach ( $ask['resources'] as $resource ) {
                $lines['resource'][ $resource ] = new WordPlus_SDK_Scheduling_Line( isset( $by_resource[ $resource ] ) ? $by_resource[ $resource ] : array(), $ask['plugin'], $ask['group'] );
            }

            $open = array();

            foreach ( $schedules as $schedule ) {
                $zone = WordPlus_SDK_Calendar_Time::zone( $schedule['tz'] );

                if ( ! $zone ) {
                    continue;
                }

                $people = $ask['people'] ? $ask['people'] : ( (int) $schedule['user_id'] > 0 ? array( (int) $schedule['user_id'] ) : array() );
                $first  = self::day_of( $ask['lo'], $zone ) - DAY_IN_SECONDS;
                $last   = self::day_of( $ask['hi'] - 1, $zone );
                $hours  = self::hours( $schedule['rules'], $zone, $first, self::day_of( $ask['hi'] + $ask['duration'] + $ask['after'], $zone ) );

                for ( $day = $first; $day <= $last; $day += DAY_IN_SECONDS ) {
                    foreach ( self::spans_of( $schedule['rules'], $day ) as $span ) {
                        foreach ( self::starts( $day, $span, $ask['step'], $zone ) as $start ) {
                            if ( $start < $ask['lo'] ) {
                                continue;
                            }

                            if ( $start >= $ask['hi'] ) {
                                break;
                            }

                            $end = $start + $ask['duration'];

                            if ( ! self::within( $hours, $start, $end ) ) {
                                continue;
                            }

                            $left = self::left( $start - $ask['before'], $end + $ask['after'], $people, $lines, $ask );

                            if ( $left >= $ask['seats'] && ( ! isset( $open[ $start ] ) || $open[ $start ] < $left ) ) {
                                $open[ $start ] = $left;
                            }
                        }
                    }
                }
            }

            ksort( $open );

            return $open;
        }

        public static function day_of( $at, DateTimeZone $zone )
        {
            $local = WordPlus_SDK_Calendar_Time::local( $at, $zone );

            return gmmktime( 0, 0, 0, $local[1], $local[2], $local[0] );
        }

        public static function at( $day, $minute, DateTimeZone $zone )
        {
            return WordPlus_SDK_Calendar_Time::wall( (int) gmdate( 'Y', $day ), (int) gmdate( 'n', $day ), (int) gmdate( 'j', $day ), 0, (int) $minute, 0, $zone );
        }

        private static function spans_of( array $rules, $day )
        {
            $date = gmdate( 'Y-m-d', $day );

            if ( isset( $rules['overrides'][ $date ] ) ) {
                return $rules['overrides'][ $date ];
            }

            $weekday = WordPlus_SDK_Scheduling_Rules::DAYS[ (int) gmdate( 'N', $day ) ];

            return isset( $rules['week'][ $weekday ] ) ? $rules['week'][ $weekday ] : array();
        }

        private static function hours( array $rules, DateTimeZone $zone, $first, $last )
        {
            $spans = array();

            for ( $day = $first; $day <= $last; $day += DAY_IN_SECONDS ) {
                foreach ( self::spans_of( $rules, $day ) as $span ) {
                    $start = self::at( $day, $span[0], $zone );
                    $end   = self::at( $day, $span[1], $zone );

                    if ( $end > $start ) {
                        $spans[] = array( $start, $end );
                    }
                }
            }

            return WordPlus_SDK_Scheduling_Line::merge( $spans );
        }

        private static function starts( $day, array $span, $step, DateTimeZone $zone )
        {
            $first = self::at( $day, $span[0], $zone );
            $end   = self::at( $day, $span[1], $zone );
            $out   = array();

            if ( 1 === count( (array) $zone->getTransitions( $first - HOUR_IN_SECONDS * 3, $end + HOUR_IN_SECONDS * 3 ) ) ) {
                for ( $minute = $span[0]; $minute < $span[1]; $minute += $step ) {
                    $out[] = $first + ( $minute - $span[0] ) * MINUTE_IN_SECONDS;
                }

                return $out;
            }

            for ( $minute = $span[0]; $minute < $span[1]; $minute += $step ) {
                $at    = self::at( $day, $minute, $zone );
                $clock = $day + $minute * MINUTE_IN_SECONDS;

                if ( $at + WordPlus_SDK_Calendar_Time::offset( $zone, $at ) === $clock ) {
                    $out[] = $at;
                }
            }

            return $out;
        }

        private static function within( array $hours, $start, $end )
        {
            $at = WordPlus_SDK_Scheduling_Line::overlapping( $hours, $start, $start + 1 );

            return null !== $at && $hours[ $at ][0] <= $start && $hours[ $at ][1] >= $end;
        }

        private static function left( $from, $to, array $people, array $lines, array $ask )
        {
            $capacity = $ask['capacity'];
            $left     = $people ? 0 : $capacity;

            foreach ( $people as $user ) {
                $theirs = isset( $lines['user'][ $user ] ) ? $lines['user'][ $user ]->left( $from, $to, $capacity ) : $capacity;
                $left   = max( $left, $theirs );

                if ( $left >= $capacity ) {
                    break;
                }
            }

            foreach ( $lines['resource'] as $line ) {
                if ( $left < $ask['seats'] ) {
                    break;
                }

                $left = min( $left, $line->left( $from, $to, $capacity ) );
            }

            return $left;
        }
    }
}
