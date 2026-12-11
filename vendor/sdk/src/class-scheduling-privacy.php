<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Scheduling_Privacy' ) ) {
    final class WordPlus_SDK_Scheduling_Privacy
    {
        const GROUP = 'wordplus-scheduling';

        const PAGE = 100;

        private $scheduling;

        public function __construct( WordPlus_SDK_Scheduling $scheduling )
        {
            $this->scheduling = $scheduling;
        }

        public function exporters( $exporters )
        {
            $exporters = (array) $exporters;

            $exporters[ self::GROUP ] = array(
                'exporter_friendly_name' => __( 'WordPlus scheduling', 'wordplus-sdk' ),
                'callback'               => array( $this, 'export' ),
            );

            return $exporters;
        }

        public function erasers( $erasers )
        {
            $erasers = (array) $erasers;

            $erasers[ self::GROUP ] = array(
                'eraser_friendly_name' => __( 'WordPlus scheduling', 'wordplus-sdk' ),
                'callback'             => array( $this, 'erase' ),
            );

            return $erasers;
        }

        public function export( $email, $page = 1 )
        {
            $page  = max( 1, (int) $page );
            $user  = is_email( (string) $email ) ? get_user_by( 'email', (string) $email ) : false;
            $store = $this->scheduling->store();

            if ( ! $user || ! $store->exists() ) {
                return array( 'data' => array(), 'done' => true );
            }

            $items = array();

            if ( 1 === $page ) {
                $schedules = $this->scheduling->schedules_of_person( (int) $user->ID );
                $feeds     = $store->person_feeds( (int) $user->ID );

                foreach ( is_wp_error( $schedules ) ? array() : $schedules as $schedule ) {
                    $items[] = array(
                        'group_id'    => self::GROUP . '-schedules',
                        'group_label' => __( 'Availability', 'wordplus-sdk' ),
                        'item_id'     => 'wordplus-schedule-' . $schedule['id'],
                        'data'        => $this->schedule_data( $schedule ),
                    );
                }

                foreach ( is_wp_error( $feeds ) ? array() : $feeds as $feed ) {
                    $items[] = array(
                        'group_id'    => self::GROUP . '-calendars',
                        'group_label' => __( 'Busy calendars', 'wordplus-sdk' ),
                        'item_id'     => 'wordplus-calendar-' . $feed['id'],
                        'data'        => array(
                            array( 'name' => __( 'Name', 'wordplus-sdk' ), 'value' => (string) $feed['label'] ),
                            array( 'name' => __( 'Added', 'wordplus-sdk' ), 'value' => gmdate( 'Y-m-d H:i', (int) $feed['created_at'] ) ),
                            array( 'name' => __( 'Last read', 'wordplus-sdk' ), 'value' => (int) $feed['ok_at'] ? gmdate( 'Y-m-d H:i', (int) $feed['ok_at'] ) : '' ),
                        ),
                    );
                }
            }

            $busy  = $store->person_busy( (int) $user->ID, self::PAGE, ( $page - 1 ) * self::PAGE );
            $busy  = is_wp_error( $busy ) ? array() : $busy;
            $kinds = array(
                WordPlus_SDK_Scheduling_Store::BOOKED  => __( 'Booked', 'wordplus-sdk' ),
                WordPlus_SDK_Scheduling_Store::HELD    => __( 'Held while booking', 'wordplus-sdk' ),
                WordPlus_SDK_Scheduling_Store::BLOCKED => __( 'Blocked', 'wordplus-sdk' ),
                WordPlus_SDK_Scheduling_Store::FEED    => __( 'From a calendar', 'wordplus-sdk' ),
            );

            foreach ( $busy as $row ) {
                $theirs  = (int) $row['user_id'] === (int) $user->ID;
                $items[] = array(
                    'group_id'    => self::GROUP . ( $theirs ? '-busy' : '-booked' ),
                    'group_label' => $theirs ? __( 'Busy times', 'wordplus-sdk' ) : __( 'Times you booked', 'wordplus-sdk' ),
                    'item_id'     => 'wordplus-busy-' . $row['id'],
                    'data'        => array_values( array_filter( array(
                        array( 'name' => __( 'From', 'wordplus-sdk' ), 'value' => gmdate( 'Y-m-d H:i', (int) $row['starts_at'] ) . ' UTC' ),
                        array( 'name' => __( 'Until', 'wordplus-sdk' ), 'value' => gmdate( 'Y-m-d H:i', (int) $row['ends_at'] ) . ' UTC' ),
                        array( 'name' => __( 'What', 'wordplus-sdk' ), 'value' => isset( $kinds[ (int) $row['kind'] ] ) ? $kinds[ (int) $row['kind'] ] : (string) $row['kind'] ),
                        '' !== (string) $row['plugin'] ? array( 'name' => __( 'Plugin', 'wordplus-sdk' ), 'value' => (string) $row['plugin'] ) : null,
                        $theirs && '' !== (string) $row['note'] ? array( 'name' => __( 'Note', 'wordplus-sdk' ), 'value' => (string) $row['note'] ) : null,
                    ) ) ),
                );
            }

            return array( 'data' => $items, 'done' => count( $busy ) < self::PAGE );
        }

        public function erase( $email, $page = 1 )
        {
            $done = array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true );
            $user = is_email( (string) $email ) ? get_user_by( 'email', (string) $email ) : false;

            if ( ! $user || ! $this->scheduling->store()->exists() ) {
                return $done;
            }

            $erased = $this->erase_user( (int) $user->ID );

            if ( is_wp_error( $erased ) ) {
                $done['items_retained'] = true;
                $done['messages'][]     = __( 'The busy times couldn’t be erased just now. Try again in a moment.', 'wordplus-sdk' );

                return $done;
            }

            $done['items_removed'] = $erased['removed'] > 0;

            if ( $erased['kept'] > 0 ) {
                $done['items_retained'] = true;
                $done['messages'][]     = __( 'Busy times the live site made are kept on this staging copy.', 'wordplus-sdk' );
            }

            return $done;
        }

        public function erase_user( $user_id )
        {
            $user_id = (int) $user_id;

            if ( $user_id <= 0 ) {
                return array( 'removed' => 0, 'kept' => 0 );
            }

            $store   = $this->scheduling->store();
            $reached = $store->exists() ? $store->erasable( $user_id, $this->scheduling->now() ) : array();

            if ( is_wp_error( $reached ) ) {
                return $reached;
            }

            $schedules = $this->scheduling->schedules_of_person( $user_id );
            $erased    = $store->erase_person( $user_id );

            if ( is_wp_error( $erased ) ) {
                return $erased;
            }

            foreach ( is_wp_error( $schedules ) ? array() : $schedules as $schedule ) {
                do_action( 'wordplus_scheduling_schedule_changed', $schedule['id'], null );
            }

            foreach ( $reached as $row ) {
                $gone = (int) $row['user_id'] === $user_id && '' === (string) $row['resource_ref'];

                do_action( 'wordplus_scheduling_erased', (string) $row['plugin'], (string) $row['ref'], WordPlus_SDK_Scheduling_Store::what( $row ) + array( 'gone' => $gone ) );
            }

            return $erased;
        }

        private function schedule_data( array $schedule )
        {
            $names = array(
                'mon' => __( 'Monday', 'wordplus-sdk' ),
                'tue' => __( 'Tuesday', 'wordplus-sdk' ),
                'wed' => __( 'Wednesday', 'wordplus-sdk' ),
                'thu' => __( 'Thursday', 'wordplus-sdk' ),
                'fri' => __( 'Friday', 'wordplus-sdk' ),
                'sat' => __( 'Saturday', 'wordplus-sdk' ),
                'sun' => __( 'Sunday', 'wordplus-sdk' ),
            );
            $data  = array(
                array( 'name' => __( 'Plugin', 'wordplus-sdk' ), 'value' => $schedule['plugin'] ),
                array( 'name' => __( 'Time zone', 'wordplus-sdk' ), 'value' => $schedule['tz'] ),
            );

            require_once __DIR__ . '/class-scheduling-display.php';

            foreach ( $names as $day => $name ) {
                $data[] = array( 'name' => $name, 'value' => WordPlus_SDK_Scheduling_Display::spans( $schedule['rules']['week'][ $day ] ) );
            }

            foreach ( $schedule['rules']['overrides'] as $date => $spans ) {
                $data[] = array( 'name' => $date, 'value' => WordPlus_SDK_Scheduling_Display::spans( $spans ) );
            }

            return $data;
        }
    }
}
