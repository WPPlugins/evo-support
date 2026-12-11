<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Scheduling_Hours' ) ) {
    final class WordPlus_SDK_Scheduling_Hours
    {
        const AHEAD = 8;

        public function rules( $rules )
        {
            if ( is_array( $rules ) && isset( $rules[0] ) && is_array( $rules[0] ) && isset( $rules[0]['key'] ) ) {
                $rules = $this->from_days( $rules );
            }

            return WordPlus_SDK_Scheduling_Rules::clean( null === $rules ? WordPlus_SDK_Scheduling_Rules::none() : $rules );
        }

        public function from_days( array $days, array $dates = array() )
        {
            $rules = WordPlus_SDK_Scheduling_Rules::none();

            foreach ( $days as $day ) {
                if ( is_array( $day ) && isset( $day['key'] ) && array_key_exists( (string) $day['key'], $rules['week'] ) ) {
                    $rules['week'][ (string) $day['key'] ] = self::day_spans( $day );
                }
            }

            foreach ( $dates as $date => $day ) {
                if ( WordPlus_SDK_Scheduling_Rules::is_date( (string) $date ) && is_array( $day ) ) {
                    $rules['overrides'][ (string) $date ] = self::day_spans( $day );
                }
            }

            ksort( $rules['overrides'], SORT_STRING );

            return $rules;
        }

        public function to_days( array $rules )
        {
            $days = array();

            foreach ( WordPlus_SDK_Scheduling_Rules::DAYS as $key ) {
                $spans  = isset( $rules['week'][ $key ] ) ? (array) $rules['week'][ $key ] : array();
                $first  = isset( $spans[0] ) && is_array( $spans[0] ) ? $spans[0] : null;
                $days[] = array(
                    'key'  => $key,
                    'open' => null !== $first,
                    'from' => $first ? self::clock( (int) $first[0] ) : '09:00',
                    'to'   => $first ? self::clock( (int) $first[1] % 1440 ) : '17:00',
                );
            }

            return $days;
        }

        public function is_open( array $rules, $tz, $now = null )
        {
            $now = null === $now ? time() : (int) $now;

            foreach ( $this->spans( $rules, $tz, $now - DAY_IN_SECONDS, 2 ) as $span ) {
                if ( $span['from'] <= $now && $now < $span['to'] ) {
                    return true;
                }
            }

            return false;
        }

        public function next_open( array $rules, $tz, $now = null, $days = self::AHEAD )
        {
            $now = null === $now ? time() : (int) $now;

            foreach ( $this->spans( $rules, $tz, $now, $days ) as $span ) {
                if ( $span['from'] > $now ) {
                    return $span['from'];
                }
            }

            return 0;
        }

        public function closes_at( array $rules, $tz, $now = null )
        {
            $now = null === $now ? time() : (int) $now;
            $end = 0;

            foreach ( $this->spans( $rules, $tz, $now - DAY_IN_SECONDS, 3 ) as $span ) {
                if ( ( $span['from'] <= $now && $now < $span['to'] ) || ( $end > 0 && $span['from'] <= $end ) ) {
                    $end = max( $end, $span['to'] );
                }
            }

            return $end;
        }

        public function spans( array $rules, $tz, $from = null, $days = self::AHEAD )
        {
            $zone  = self::zone( $tz );
            $base  = ( new DateTimeImmutable( '@' . ( null === $from ? time() : (int) $from ) ) )->setTimezone( $zone )->setTime( 0, 0 );
            $spans = array();

            for ( $i = 0; $i < max( 1, (int) $days ); $i++ ) {
                $day   = $base->modify( '+' . $i . ' days' );
                $date  = $day->format( 'Y-m-d' );
                $key   = WordPlus_SDK_Scheduling_Rules::DAYS[ (int) $day->format( 'N' ) ];
                $hours = isset( $rules['overrides'] ) && is_array( $rules['overrides'] ) && array_key_exists( $date, $rules['overrides'] )
                    ? (array) $rules['overrides'][ $date ]
                    : ( isset( $rules['week'][ $key ] ) ? (array) $rules['week'][ $key ] : array() );

                foreach ( $hours as $span ) {
                    if ( ! is_array( $span ) || ! isset( $span[0], $span[1] ) || (int) $span[1] <= (int) $span[0] ) {
                        continue;
                    }

                    $spans[] = array(
                        'from' => self::at( $day, (int) $span[0] ),
                        'to'   => self::at( $day, (int) $span[1] ),
                        'date' => $date,
                    );
                }
            }

            usort( $spans, static function ( $a, $b ) {
                return $a['from'] - $b['from'];
            } );

            return $spans;
        }

        private static function day_spans( array $day )
        {
            if ( empty( $day['open'] ) ) {
                return array();
            }

            $from = self::minutes( isset( $day['from'] ) ? (string) $day['from'] : '' );
            $to   = self::minutes( isset( $day['to'] ) ? (string) $day['to'] : '' );

            if ( null === $from || null === $to || $from === $to ) {
                return array();
            }

            return array( array( $from, $to < $from ? $to + 1440 : $to ) );
        }

        private static function minutes( $time )
        {
            if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', trim( $time ), $m ) || (int) $m[1] > 23 || (int) $m[2] > 59 ) {
                return null;
            }

            return (int) $m[1] * 60 + (int) $m[2];
        }

        private static function clock( $minutes )
        {
            return sprintf( '%02d:%02d', intdiv( $minutes, 60 ) % 24, $minutes % 60 );
        }

        private static function at( DateTimeImmutable $day, $minutes )
        {
            $date = $day->modify( '+' . intdiv( $minutes, 1440 ) . ' days' );
            $rest = $minutes % 1440;

            return $date->setTime( intdiv( $rest, 60 ), $rest % 60 )->getTimestamp();
        }

        private static function zone( $tz )
        {
            if ( $tz instanceof DateTimeZone ) {
                return $tz;
            }

            try {
                return new DateTimeZone( (string) $tz );
            } catch ( Exception $e ) {
                return function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
            }
        }
    }
}
