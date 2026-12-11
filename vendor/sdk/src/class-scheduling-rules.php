<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Scheduling_Rules' ) ) {
    final class WordPlus_SDK_Scheduling_Rules
    {
        const DAYS = array( 1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu', 5 => 'fri', 6 => 'sat', 7 => 'sun' );

        const SPANS = 12;

        const DATES = 366;

        const BYTES = 100000;

        public static function none()
        {
            return array( 'week' => array_fill_keys( array_values( self::DAYS ), array() ), 'overrides' => array() );
        }

        public static function clean( $rules, $since = '' )
        {
            if ( is_string( $rules ) ) {
                $rules = strlen( $rules ) <= self::BYTES ? json_decode( $rules, true, 6 ) : null;
            }

            if ( is_object( $rules ) ) {
                $rules = json_decode( (string) wp_json_encode( $rules ), true, 6 );
            }

            if ( ! is_array( $rules ) ) {
                return self::error( 'bad_rules', __( 'The hours couldn’t be read. Set them again.', 'wordplus-sdk' ) );
            }

            $kept = self::none();
            $week = isset( $rules['week'] ) ? $rules['week'] : array();

            if ( ! is_array( $week ) || count( $week ) > 7 ) {
                return self::error( 'bad_day', __( 'Hours can only be set for the days of the week.', 'wordplus-sdk' ) );
            }

            foreach ( $week as $day => $spans ) {
                if ( ! is_string( $day ) || ! in_array( $day, self::DAYS, true ) ) {
                    return self::error( 'bad_day', __( 'Hours can only be set for the days of the week.', 'wordplus-sdk' ), array( 'day' => is_scalar( $day ) ? (string) $day : '' ) );
                }

                $spans = self::spans( $spans, array( 'day' => $day ) );

                if ( is_wp_error( $spans ) ) {
                    return $spans;
                }

                $kept['week'][ $day ] = $spans;
            }

            $dates = isset( $rules['overrides'] ) ? $rules['overrides'] : array();

            if ( ! is_array( $dates ) || count( $dates ) > 4 * self::DATES ) {
                return self::too_many_dates( is_array( $dates ) );
            }

            foreach ( $dates as $date => $spans ) {
                if ( ! is_string( $date ) || ! self::is_date( $date ) ) {
                    return self::error( 'bad_date', __( 'A date with hours of its own must be a real date.', 'wordplus-sdk' ), array( 'date' => is_scalar( $date ) ? (string) $date : '' ) );
                }

                $spans = self::spans( $spans, array( 'date' => $date ) );

                if ( is_wp_error( $spans ) ) {
                    return $spans;
                }

                if ( '' === (string) $since || strcmp( $date, (string) $since ) >= 0 ) {
                    $kept['overrides'][ $date ] = $spans;
                }
            }

            if ( count( $kept['overrides'] ) > self::DATES ) {
                return self::too_many_dates( true );
            }

            ksort( $kept['overrides'], SORT_STRING );

            return $kept;
        }

        public static function is_date( $date )
        {
            return is_string( $date ) && preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
        }

        private static function spans( $spans, array $where )
        {
            if ( ! is_array( $spans ) || ( $spans && array_keys( $spans ) !== range( 0, count( $spans ) - 1 ) ) ) {
                return self::bad_span( $where, 0 );
            }

            if ( count( $spans ) > self::SPANS ) {
                /* translators: %d: how many spans of hours a day can have */
                return self::error( 'too_many_spans', sprintf( __( 'A day can have at most %d spans of hours.', 'wordplus-sdk' ), self::SPANS ), $where );
            }

            $kept = array();
            $last = -1;

            foreach ( $spans as $index => $span ) {
                if ( ! is_array( $span ) || array( 0, 1 ) !== array_keys( $span ) ) {
                    return self::bad_span( $where, $index );
                }

                $start = self::minute( $span[0] );
                $end   = self::minute( $span[1] );

                if ( null === $start || null === $end || $start >= 1440 || $end <= $start || $end > $start + 1440 ) {
                    return self::bad_span( $where, $index );
                }

                if ( $start < $last ) {
                    return self::error( 'overlap', __( 'The spans of a day must be in order and can’t overlap.', 'wordplus-sdk' ), $where + array( 'span' => $index ) );
                }

                $kept[] = array( $start, $end );
                $last   = $end;
            }

            return $kept;
        }

        private static function minute( $value )
        {
            if ( is_int( $value ) ) {
                return $value >= 0 ? $value : null;
            }

            return is_string( $value ) && preg_match( '/^\d{1,4}$/', $value ) ? (int) $value : null;
        }

        private static function bad_span( array $where, $index )
        {
            return self::error( 'bad_span', __( 'Each span of hours needs a start and an end after it, within a day.', 'wordplus-sdk' ), $where + array( 'span' => (int) $index ) );
        }

        private static function too_many_dates( $is_list )
        {
            if ( ! $is_list ) {
                return self::error( 'bad_date', __( 'A date with hours of its own must be a real date.', 'wordplus-sdk' ) );
            }

            /* translators: %d: how many dates can have hours of their own */
            return self::error( 'too_many_dates', sprintf( __( 'At most %d dates can have hours of their own.', 'wordplus-sdk' ), self::DATES ) );
        }

        private static function error( $code, $message, array $data = array() )
        {
            return new WP_Error( 'wordplus_scheduling_' . $code, $message, array( 'status' => 400 ) + $data );
        }
    }
}
