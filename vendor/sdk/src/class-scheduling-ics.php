<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Scheduling_Ics' ) ) {
    final class WordPlus_SDK_Scheduling_Ics
    {
        const EVENTS = 20000;

        const DATES = 400;

        public static function busy( $text, $from, $to, DateTimeZone $floating, $most = 1000 )
        {
            $text = (string) $text;

            if ( "\xEF\xBB\xBF" === substr( $text, 0, 3 ) ) {
                $text = substr( $text, 3 );
            }

            $text  = preg_replace( "/\r\n?|\n/", "\n", $text );
            $text  = preg_replace( "/\n[ \t]/", '', ltrim( (string) $text ) );
            $lines = explode( "\n", (string) $text );

            if ( ! $lines || 0 !== strcasecmp( trim( $lines[0] ), 'BEGIN:VCALENDAR' ) ) {
                return null;
            }

            $read = self::components( $lines );

            if ( isset( $read['calendar']['X-WR-TIMEZONE'] ) ) {
                $named = WordPlus_SDK_Calendar_Time::zone( $read['calendar']['X-WR-TIMEZONE'][0]['value'] );
                $floating = $named ? $named : $floating;
            }

            $context = array(
                'from'      => (int) $from,
                'to'        => (int) $to,
                'floating'  => $floating,
                'timezones' => $read['timezones'],
                'zones'     => array(),
            );

            $replaced = array();

            foreach ( $read['events'] as $event ) {
                if ( isset( $event['RECURRENCE-ID'], $event['UID'] ) ) {
                    $at = self::point( $event['RECURRENCE-ID'][0], $context );

                    if ( is_array( $at ) ) {
                        $replaced[ $event['UID'][0]['value'] ][] = $at;
                    }
                }
            }

            $spans   = array();
            $events  = 0;
            $skipped = 0;

            foreach ( $read['events'] as $event ) {
                $events++;

                $own = self::event( $event, $context, isset( $event['UID'] ) && ! isset( $event['RECURRENCE-ID'] ) && isset( $replaced[ $event['UID'][0]['value'] ] ) ? $replaced[ $event['UID'][0]['value'] ] : array() );

                if ( null === $own ) {
                    $skipped++;
                    continue;
                }

                foreach ( $own as $span ) {
                    $start = max( (int) $from, $span[0] );
                    $end   = min( (int) $to, $span[1] );

                    if ( $end > $start ) {
                        $spans[] = array( $start, $end );
                    }
                }
            }

            $spans = self::merge( $spans );

            return array(
                'spans'   => array_slice( $spans, 0, max( 0, (int) $most ) ),
                'events'  => $events,
                'skipped' => $skipped,
                'more'    => count( $spans ) > $most,
            );
        }

        private static function components( array $lines )
        {
            $events    = array();
            $timezones = array();
            $calendar  = array();
            $stack     = array();
            $current   = null;
            $zone      = null;
            $part      = null;

            foreach ( $lines as $raw ) {
                $line = self::line( $raw );

                if ( null === $line ) {
                    continue;
                }

                list( $name, $params, $value ) = $line;

                if ( 'BEGIN' === $name ) {
                    $what    = strtoupper( trim( $value ) );
                    $stack[] = $what;

                    if ( 'VEVENT' === $what && count( $stack ) === 2 && count( $events ) < self::EVENTS ) {
                        $current = array();
                    } elseif ( 'VTIMEZONE' === $what && count( $stack ) === 2 ) {
                        $zone = array( 'parts' => array() );
                    } elseif ( null !== $zone && in_array( $what, array( 'STANDARD', 'DAYLIGHT' ), true ) && count( $stack ) === 3 ) {
                        $part = array();
                    }

                    continue;
                }

                if ( 'END' === $name ) {
                    $what = array_pop( $stack );

                    if ( 'VEVENT' === $what && null !== $current && count( $stack ) === 1 ) {
                        $events[] = $current;
                        $current  = null;
                    } elseif ( in_array( $what, array( 'STANDARD', 'DAYLIGHT' ), true ) && null !== $part && null !== $zone ) {
                        $zone['parts'][] = $part;
                        $part            = null;
                    } elseif ( 'VTIMEZONE' === $what && null !== $zone ) {
                        if ( isset( $zone['TZID'] ) ) {
                            $timezones[ $zone['TZID'] ] = $zone['parts'];
                        }

                        $zone = null;
                    }

                    continue;
                }

                $depth = count( $stack );

                if ( null !== $current && 2 === $depth ) {
                    $current[ $name ][] = array( 'params' => $params, 'value' => $value );
                } elseif ( null !== $part && 3 === $depth ) {
                    $part[ $name ][] = array( 'params' => $params, 'value' => $value );
                } elseif ( null !== $zone && 2 === $depth && 'TZID' === $name ) {
                    $zone['TZID'] = trim( $value );
                } elseif ( 1 === $depth ) {
                    $calendar[ $name ][] = array( 'params' => $params, 'value' => $value );
                }
            }

            return array( 'events' => $events, 'timezones' => $timezones, 'calendar' => $calendar );
        }

        private static function line( $raw )
        {
            if ( ! preg_match( '/^([A-Za-z0-9-]+)((?:;[A-Za-z0-9-]+=(?:"[^"]*"|[^";:,]*)(?:,(?:"[^"]*"|[^";:,]*))*)*):(.*)$/s', rtrim( (string) $raw, "\n" ), $m ) ) {
                return null;
            }

            $params = array();

            if ( '' !== $m[2] && preg_match_all( '/;([A-Za-z0-9-]+)=((?:"[^"]*"|[^";:,]*)(?:,(?:"[^"]*"|[^";:,]*))*)/', $m[2], $found, PREG_SET_ORDER ) ) {
                foreach ( $found as $param ) {
                    $params[ strtoupper( $param[1] ) ] = trim( $param[2], '"' );
                }
            }

            return array( strtoupper( $m[1] ), $params, $m[3] );
        }

        private static function event( array $event, array &$context, array $replaced )
        {
            $status = isset( $event['STATUS'] ) ? strtoupper( trim( $event['STATUS'][0]['value'] ) ) : '';
            $transp = isset( $event['TRANSP'] ) ? strtoupper( trim( $event['TRANSP'][0]['value'] ) ) : '';
            $busy   = isset( $event['X-MICROSOFT-CDO-BUSYSTATUS'] ) ? strtoupper( trim( $event['X-MICROSOFT-CDO-BUSYSTATUS'][0]['value'] ) ) : '';

            if ( 'CANCELLED' === $status || 'TRANSPARENT' === $transp || 'FREE' === $busy || ! isset( $event['DTSTART'] ) ) {
                return isset( $event['DTSTART'] ) || 'CANCELLED' === $status ? array() : null;
            }

            $start = self::point( $event['DTSTART'][0], $context );

            if ( ! is_array( $start ) ) {
                return null;
            }

            $length = self::length( $event, $start, $context );

            if ( null === $length ) {
                return null;
            }

            if ( $length <= 0 ) {
                return array();
            }

            if ( ! isset( $event['RRULE'] ) ) {
                return array( self::span( $start, $start['at'], $length, $context ) );
            }

            $dates = self::dates( $event, $start, $length, $context, $replaced );

            if ( null === $dates ) {
                return null;
            }

            $spans = array();

            foreach ( $dates as $date ) {
                $spans[] = self::span( $start, $date, $length, $context );
            }

            return $spans;
        }

        private static function length( array $event, array $start, array &$context )
        {
            if ( isset( $event['DTEND'] ) ) {
                $end = self::point( $event['DTEND'][0], $context );

                if ( ! is_array( $end ) ) {
                    return null;
                }

                if ( $start['all_day'] ) {
                    return $end['all_day'] ? (int) round( ( $end['at'] - $start['at'] ) / DAY_IN_SECONDS ) : 1;
                }

                return $end['all_day'] ? null : $end['at'] - $start['at'];
            }

            if ( isset( $event['DURATION'] ) ) {
                $seconds = self::duration( $event['DURATION'][0]['value'] );

                if ( null === $seconds ) {
                    return null;
                }

                return $start['all_day'] ? max( 1, (int) ceil( $seconds / DAY_IN_SECONDS ) ) : $seconds;
            }

            return $start['all_day'] ? 1 : 0;
        }

        private static function dates( array $event, array $start, $length, array &$context, array $replaced )
        {
            $rule  = trim( $event['RRULE'][0]['value'] );
            $parts = array();

            foreach ( explode( ';', rtrim( $rule, ';' ) ) as $pair ) {
                $at = strpos( $pair, '=' );

                if ( false !== $at ) {
                    $parts[ strtoupper( trim( substr( $pair, 0, $at ) ) ) ] = trim( substr( $pair, $at + 1 ) );
                }
            }

            $zone  = $start['all_day'] ? new DateTimeZone( 'UTC' ) : $start['zone'];
            $local = WordPlus_SDK_Calendar_Time::local( $start['at'], $zone );
            $freq  = isset( $parts['FREQ'] ) ? strtoupper( $parts['FREQ'] ) : '';

            if ( 'MONTHLY' === $freq && isset( $parts['BYMONTHDAY'] ) && (string) $local[2] === ltrim( $parts['BYMONTHDAY'], '+0' ) ) {
                unset( $parts['BYMONTHDAY'] );
            }

            $skip = array();

            foreach ( isset( $event['EXDATE'] ) ? $event['EXDATE'] : array() as $line ) {
                foreach ( explode( ',', $line['value'] ) as $value ) {
                    $one = self::point( array( 'params' => $line['params'], 'value' => $value ), $context );

                    if ( is_array( $one ) ) {
                        $skip[] = $one['at'];
                    }
                }
            }

            foreach ( $replaced as $one ) {
                $skip[] = $one['at'];
            }

            $calendar = function_exists( 'wordplus_calendar' ) ? wordplus_calendar() : null;
            $window   = $start['all_day'] ? $length * DAY_IN_SECONDS : $length;
            $after    = $context['from'] - $window;
            $until    = $context['to'];

            if ( 'YEARLY' === $freq ) {
                $dates = self::yearly( $parts, $start, $local, $after, $until );
            } elseif ( $calendar ) {
                $text  = implode( ';', array_map( function ( $name, $value ) {
                    return $name . '=' . $value;
                }, array_keys( $parts ), $parts ) );
                $dates = $calendar->expand( $text, $start['all_day'] ? gmdate( 'Y-m-d', $start['at'] ) : $start['at'], $start['all_day'] ? gmdate( 'Y-m-d', $until + DAY_IN_SECONDS ) : $until, self::DATES, array(
                    'zone'    => $zone->getName(),
                    'all_day' => $start['all_day'],
                    'after'   => $start['all_day'] ? gmdate( 'Y-m-d', $after - DAY_IN_SECONDS ) : max( $start['at'], $after ),
                ) );
            } else {
                return null;
            }

            if ( is_wp_error( $dates ) ) {
                return null;
            }

            $out = array();

            foreach ( $dates as $date ) {
                $at = $start['all_day'] ? (int) WordPlus_SDK_Calendar_Time::instant( $date ) : (int) $date;

                if ( ! in_array( $at, $skip, true ) ) {
                    $out[] = $at;
                }
            }

            foreach ( isset( $event['RDATE'] ) ? $event['RDATE'] : array() as $line ) {
                foreach ( explode( ',', $line['value'] ) as $value ) {
                    $one = self::point( array( 'params' => $line['params'], 'value' => $value ), $context );

                    if ( is_array( $one ) && $one['all_day'] === $start['all_day'] && $one['at'] >= $after - DAY_IN_SECONDS && $one['at'] <= $until && ! in_array( $one['at'], $skip, true ) && ! in_array( $one['at'], $out, true ) ) {
                        $out[] = $one['at'];
                    }
                }
            }

            return $out;
        }

        private static function yearly( array $parts, array $start, array $local, $after, $until )
        {
            $unknown = array_diff( array_keys( $parts ), array( 'FREQ', 'INTERVAL', 'COUNT', 'UNTIL', 'BYMONTH', 'BYMONTHDAY', 'WKST' ) );

            if ( $unknown ||( isset( $parts['BYMONTH'] ) && (string) $local[1] !== ltrim( $parts['BYMONTH'], '0' ) ) || ( isset( $parts['BYMONTHDAY'] ) && (string) $local[2] !== ltrim( $parts['BYMONTHDAY'], '+0' ) ) ) {
                return new WP_Error( 'calendar_rule', 'yearly' );
            }

            $every = isset( $parts['INTERVAL'] ) ? max( 1, (int) $parts['INTERVAL'] ) : 1;
            $count = isset( $parts['COUNT'] ) ? max( 0, (int) $parts['COUNT'] ) : 0;
            $last  = isset( $parts['UNTIL'] ) && preg_match( '/^(\d{4})(\d{2})(\d{2})/', $parts['UNTIL'], $m ) ? gmmktime( 23, 59, 59, (int) $m[2], (int) $m[3], (int) $m[1] ) : PHP_INT_MAX;
            $zone  = $start['all_day'] ? new DateTimeZone( 'UTC' ) : $start['zone'];
            $dates = array();
            $made  = 0;

            for ( $year = $local[0]; $year <= (int) gmdate( 'Y', $until ) + 1 && count( $dates ) < self::DATES; $year += $every ) {
                if ( ! checkdate( $local[1], $local[2], $year ) ) {
                    continue;
                }

                $made++;

                if ( $count && $made > $count ) {
                    break;
                }

                $at = $start['all_day'] ? gmmktime( 0, 0, 0, $local[1], $local[2], $year ) : WordPlus_SDK_Calendar_Time::wall( $year, $local[1], $local[2], $local[3], $local[4], $local[5], $zone );

                if ( $at > $last || $at > $until ) {
                    break;
                }

                if ( $at >= $after - DAY_IN_SECONDS ) {
                    $dates[] = $start['all_day'] ? gmdate( 'Y-m-d', $at ) : $at;
                }
            }

            return $dates;
        }

        private static function span( array $start, $at, $length, array $context )
        {
            if ( ! $start['all_day'] ) {
                return array( (int) $at, (int) $at + (int) $length );
            }

            $zone = $context['floating'];
            $last = (int) $at + (int) $length * DAY_IN_SECONDS;

            return array(
                WordPlus_SDK_Calendar_Time::wall( (int) gmdate( 'Y', $at ), (int) gmdate( 'n', $at ), (int) gmdate( 'j', $at ), 0, 0, 0, $zone ),
                WordPlus_SDK_Calendar_Time::wall( (int) gmdate( 'Y', $last ), (int) gmdate( 'n', $last ), (int) gmdate( 'j', $last ), 0, 0, 0, $zone ),
            );
        }

        private static function point( array $property, array &$context )
        {
            $value = trim( (string) $property['value'] );

            if ( preg_match( '/^(\d{4})(\d{2})(\d{2})$/', $value, $m ) ) {
                return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? array( 'all_day' => true, 'at' => gmmktime( 0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1] ), 'zone' => null ) : null;
            }

            if ( ! preg_match( '/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})(Z?)$/i', $value, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) || (int) $m[4] > 23 || (int) $m[5] > 59 || (int) $m[6] > 60 ) {
                return null;
            }

            $clock = array( (int) $m[1], (int) $m[2], (int) $m[3], (int) $m[4], (int) $m[5], min( 59, (int) $m[6] ) );

            if ( '' !== $m[7] ) {
                return array( 'all_day' => false, 'at' => gmmktime( $clock[3], $clock[4], $clock[5], $clock[1], $clock[2], $clock[0] ), 'zone' => new DateTimeZone( 'UTC' ) );
            }

            $zone = isset( $property['params']['TZID'] ) ? self::zone( $property['params']['TZID'], $context ) : $context['floating'];

            if ( ! $zone ) {
                return null;
            }

            return array( 'all_day' => false, 'at' => WordPlus_SDK_Calendar_Time::wall( $clock[0], $clock[1], $clock[2], $clock[3], $clock[4], $clock[5], $zone ), 'zone' => $zone );
        }

        private static function zone( $tzid, array &$context )
        {
            $tzid = trim( (string) $tzid );

            if ( array_key_exists( $tzid, $context['zones'] ) ) {
                return $context['zones'][ $tzid ];
            }

            $zone = WordPlus_SDK_Calendar_Time::zone( $tzid );

            if ( ! $zone && false !== strpos( $tzid, '/' ) ) {
                $path = array_values( array_filter( explode( '/', $tzid ), 'strlen' ) );

                for ( $take = min( 3, count( $path ) ); ! $zone && $take >= 2; $take-- ) {
                    $zone = WordPlus_SDK_Calendar_Time::zone( implode( '/', array_slice( $path, -$take ) ) );
                }
            }

            if ( ! $zone && isset( $context['timezones'][ $tzid ] ) ) {
                $zone = self::matched( $context['timezones'][ $tzid ], $context['from'], $context['to'] );
            }

            $context['zones'][ $tzid ] = $zone ? $zone : null;

            return $context['zones'][ $tzid ];
        }

        private static function matched( array $parts, $from, $to )
        {
            $changes = array();

            foreach ( $parts as $part ) {
                $to_offset   = isset( $part['TZOFFSETTO'] ) ? self::offset( $part['TZOFFSETTO'][0]['value'] ) : null;
                $from_offset = isset( $part['TZOFFSETFROM'] ) ? self::offset( $part['TZOFFSETFROM'][0]['value'] ) : $to_offset;

                if ( null === $to_offset || null === $from_offset || ! isset( $part['DTSTART'] ) || ! preg_match( '/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})$/', trim( $part['DTSTART'][0]['value'] ), $m ) ) {
                    return null;
                }

                $clock = array( (int) $m[1], (int) $m[2], (int) $m[3], (int) $m[4], (int) $m[5], (int) $m[6] );
                $first = max( $clock[0], (int) gmdate( 'Y', $from ) - 1 );
                $years = $first <= (int) gmdate( 'Y', $to ) + 1 ? range( $first, (int) gmdate( 'Y', $to ) + 1 ) : array();
                $rule  = array();

                foreach ( isset( $part['RRULE'] ) ? explode( ';', $part['RRULE'][0]['value'] ) : array() as $pair ) {
                    $at = strpos( $pair, '=' );

                    if ( false !== $at ) {
                        $rule[ strtoupper( substr( $pair, 0, $at ) ) ] = strtoupper( substr( $pair, $at + 1 ) );
                    }
                }

                if ( $rule ) {
                    if ( 'YEARLY' !== ( isset( $rule['FREQ'] ) ? $rule['FREQ'] : '' ) ) {
                        return null;
                    }

                    $month = isset( $rule['BYMONTH'] ) ? (int) $rule['BYMONTH'] : $clock[1];

                    foreach ( $years as $year ) {
                        $day = self::rule_day( $rule, $year, $month, $clock[2] );

                        if ( null === $day ) {
                            return null;
                        }

                        $changes[] = array( gmmktime( $clock[3], $clock[4], $clock[5], $month, $day, $year ) - $from_offset, $to_offset );
                    }
                } else {
                    $changes[] = array( gmmktime( $clock[3], $clock[4], $clock[5], $clock[1], $clock[2], $clock[0] ) - $from_offset, $to_offset );
                }

                foreach ( isset( $part['RDATE'] ) ? $part['RDATE'] : array() as $line ) {
                    foreach ( explode( ',', $line['value'] ) as $value ) {
                        if ( preg_match( '/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})$/', trim( $value ), $r ) ) {
                            $changes[] = array( gmmktime( (int) $r[4], (int) $r[5], (int) $r[6], (int) $r[2], (int) $r[3], (int) $r[1] ) - $from_offset, $to_offset );
                        }
                    }
                }
            }

            if ( ! $changes ) {
                return null;
            }

            usort( $changes, function ( $a, $b ) {
                return $a[0] - $b[0];
            } );

            $at_time = function ( $at ) use ( $changes ) {
                $found = null;

                foreach ( $changes as $change ) {
                    if ( $change[0] <= $at ) {
                        $found = $change[1];
                    }
                }

                return null === $found ? $changes[0][1] : $found;
            };

            $samples = array();

            for ( $day = (int) ( floor( $from / DAY_IN_SECONDS ) * DAY_IN_SECONDS ) + 12 * HOUR_IN_SECONDS; $day <= $to + DAY_IN_SECONDS; $day += DAY_IN_SECONDS ) {
                $samples[] = $day;
            }

            foreach ( $changes as $change ) {
                if ( $change[0] >= $from - DAY_IN_SECONDS && $change[0] <= $to + DAY_IN_SECONDS ) {
                    $samples[] = $change[0] - HOUR_IN_SECONDS;
                    $samples[] = $change[0] + HOUR_IN_SECONDS;
                }
            }

            $want = array_map( $at_time, $samples );

            foreach ( timezone_identifiers_list() as $id ) {
                $zone = new DateTimeZone( $id );

                if ( WordPlus_SDK_Calendar_Time::offset( $zone, $samples[0] ) !== $want[0] ) {
                    continue;
                }

                foreach ( $samples as $index => $at ) {
                    if ( WordPlus_SDK_Calendar_Time::offset( $zone, $at ) !== $want[ $index ] ) {
                        continue 2;
                    }
                }

                return $zone;
            }

            return null;
        }

        private static function rule_day( array $rule, $year, $month, $default )
        {
            if ( isset( $rule['BYMONTHDAY'] ) ) {
                return (int) $rule['BYMONTHDAY'];
            }

            if ( ! isset( $rule['BYDAY'] ) ) {
                return checkdate( $month, $default, $year ) ? $default : null;
            }

            if ( ! preg_match( '/^([+-]?\d)?(MO|TU|WE|TH|FR|SA|SU)$/', $rule['BYDAY'], $m ) ) {
                return null;
            }

            $weekday = array_search( $m[2], array( 1 => 'MO', 2 => 'TU', 3 => 'WE', 4 => 'TH', 5 => 'FR', 6 => 'SA', 7 => 'SU' ), true );
            $nth     = '' === $m[1] ? 1 : (int) $m[1];
            $days    = WordPlus_SDK_Calendar_Time::month_days( $year, $month );
            $first   = (int) gmdate( 'N', gmmktime( 0, 0, 0, $month, 1, $year ) );

            if ( $nth > 0 ) {
                $day = 1 + ( $weekday - $first + 7 ) % 7 + ( $nth - 1 ) * 7;
            } else {
                $last = (int) gmdate( 'N', gmmktime( 0, 0, 0, $month, $days, $year ) );
                $day  = $days - ( $last - $weekday + 7 ) % 7 + ( $nth + 1 ) * 7;
            }

            return $day >= 1 && $day <= $days ? $day : null;
        }

        private static function offset( $value )
        {
            if ( ! preg_match( '/^([+-])(\d{2})(\d{2})(\d{2})?$/', trim( (string) $value ), $m ) ) {
                return null;
            }

            $seconds = (int) $m[2] * 3600 + (int) $m[3] * 60 + ( isset( $m[4] ) ? (int) $m[4] : 0 );

            return '-' === $m[1] ? -$seconds : $seconds;
        }

        private static function duration( $value )
        {
            if ( ! preg_match( '/^\+?P(?:(\d+)W)?(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/', trim( (string) $value ), $m ) || 'P' === trim( (string) $value, '+' ) ) {
                return null;
            }

            $m = array_pad( $m, 6, '' );

            return (int) $m[1] * WEEK_IN_SECONDS + (int) $m[2] * DAY_IN_SECONDS + (int) $m[3] * HOUR_IN_SECONDS + (int) $m[4] * MINUTE_IN_SECONDS + (int) $m[5];
        }

        private static function merge( array $spans )
        {
            usort( $spans, function ( $a, $b ) {
                return $a[0] === $b[0] ? $a[1] - $b[1] : $a[0] - $b[0];
            } );

            $out = array();

            foreach ( $spans as $span ) {
                $last = count( $out ) - 1;

                if ( $last >= 0 && $span[0] <= $out[ $last ][1] ) {
                    $out[ $last ][1] = max( $out[ $last ][1], $span[1] );
                } else {
                    $out[] = $span;
                }
            }

            return $out;
        }
    }
}
