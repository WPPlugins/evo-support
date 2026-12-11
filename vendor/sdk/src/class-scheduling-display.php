<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Scheduling_Display' ) ) {
    final class WordPlus_SDK_Scheduling_Display
    {
        public static function minute( $minute, $hours = 24 )
        {
            $minute = max( 0, (int) $minute );

            if ( 1440 === $minute && 12 !== (int) $hours ) {
                return '24:00';
            }

            $minute %= 1440;
            $hour    = intdiv( $minute, 60 );

            if ( 12 === (int) $hours ) {
                return ( $hour % 12 ? $hour % 12 : 12 ) . ':' . sprintf( '%02d', $minute % 60 ) . ' ' . ( $hour < 12 ? 'AM' : 'PM' );
            }

            return sprintf( '%02d:%02d', $hour, $minute % 60 );
        }

        public static function span( array $span, $hours = 24 )
        {
            $start = (int) $span[0];
            $end   = (int) $span[1];
            /* translators: 1: when a span of hours starts, 2: when it ends */
            $text  = sprintf( _x( '%1$s – %2$s', 'a span of hours', 'wordplus-sdk' ), self::minute( $start, $hours ), self::minute( $end > 1440 ? $end - 1440 : $end, $hours ) );

            /* translators: %s: a span of hours that ends the next morning, such as 22:00 – 02:00 */
            return $end > 1440 ? sprintf( _x( '%s the next day', 'a span of hours', 'wordplus-sdk' ), $text ) : $text;
        }

        public static function spans( array $spans, $hours = 24 )
        {
            if ( ! $spans ) {
                return __( 'Not available', 'wordplus-sdk' );
            }

            return implode( ', ', array_map( function ( $span ) use ( $hours ) {
                return self::span( $span, $hours );
            }, $spans ) );
        }

        public static function local( $at, $zone )
        {
            $zone = WordPlus_SDK_Calendar_Time::zone( $zone );
            $at   = WordPlus_SDK_Calendar_Time::instant( $at );

            if ( ! $zone || null === $at ) {
                return null;
            }

            $clock  = WordPlus_SDK_Calendar_Time::local( $at, $zone );
            $minute = $clock[3] * 60 + $clock[4];
            $date   = sprintf( '%04d-%02d-%02d', $clock[0], $clock[1], $clock[2] );

            return array(
                'date'    => $date,
                'weekday' => (int) gmdate( 'N', gmmktime( 0, 0, 0, $clock[1], $clock[2], $clock[0] ) ),
                'minute'  => $minute,
                '24'      => self::minute( $minute, 24 ),
                '12'      => self::minute( $minute, 12 ),
            );
        }

        public static function shift( $date, $viewer, $schedule )
        {
            $viewer   = WordPlus_SDK_Calendar_Time::zone( $viewer );
            $schedule = WordPlus_SDK_Calendar_Time::zone( $schedule );

            if ( ! $viewer || ! $schedule || ! WordPlus_SDK_Calendar_Time::is_day( $date ) ) {
                return null;
            }

            $day   = (int) WordPlus_SDK_Calendar_Time::instant( $date );
            $first = WordPlus_SDK_Calendar_Time::wall( (int) gmdate( 'Y', $day ), (int) gmdate( 'n', $day ), (int) gmdate( 'j', $day ), 0, 0, 0, $viewer );
            $next  = $day + DAY_IN_SECONDS;
            $last  = WordPlus_SDK_Calendar_Time::wall( (int) gmdate( 'Y', $next ), (int) gmdate( 'n', $next ), (int) gmdate( 'j', $next ), 0, 0, 0, $viewer ) - 1;
            $mine  = array( WordPlus_SDK_Calendar_Time::offset( $viewer, $first ), WordPlus_SDK_Calendar_Time::offset( $viewer, $last ) );
            $their = array( WordPlus_SDK_Calendar_Time::offset( $schedule, $first ), WordPlus_SDK_Calendar_Time::offset( $schedule, $last ) );
            $moved = intdiv( ( $mine[1] - $their[1] ) - ( $mine[0] - $their[0] ), 60 );

            if ( 0 === $moved ) {
                return array( 'minutes' => 0, 'who' => '' );
            }

            $who = $mine[0] !== $mine[1] ? ( $their[0] !== $their[1] ? 'both' : 'viewer' ) : 'schedule';

            return array( 'minutes' => $moved, 'who' => $who );
        }
    }
}
