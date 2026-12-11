<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Scheduling_Feeds' ) ) {
    final class WordPlus_SDK_Scheduling_Feeds
    {
        const EVENT = 'wordplus_scheduling_feeds';

        const SEAL = 'scheduling-feed';

        const EVERY = 900;

        const LONGEST = 21600;

        const DEAD = 604800;

        const AHEAD = 5184000;

        const BYTES   = 2097152;
        const SECONDS = 10;

        const ROWS = 1000;

        const MOST = 10;
        const RUN  = 20;

        private $scheduling;

        public function __construct( WordPlus_SDK_Scheduling $scheduling )
        {
            $this->scheduling = $scheduling;
        }

        public static function routes()
        {
            $call = function ( $method ) {
                return function ( $request ) use ( $method ) {
                    $scheduling = function_exists( 'wordplus_scheduling' ) ? wordplus_scheduling() : null;

                    if ( ! $scheduling || ! method_exists( $scheduling, 'feeds' ) ) {
                        return new WP_Error( 'wordplus_scheduling_unread', __( 'Calendars can’t be read on this site just now.', 'wordplus-sdk' ), array( 'status' => 503 ) );
                    }

                    return $scheduling->feeds()->$method( $request );
                };
            };

            register_rest_route( 'wordplus/v1', '/scheduling/feeds', array(
                array(
                    'methods'             => 'GET',
                    'callback'            => $call( 'rest_list' ),
                    'permission_callback' => array( __CLASS__, 'can' ),
                ),
                array(
                    'methods'             => 'POST',
                    'callback'            => $call( 'rest_add' ),
                    'permission_callback' => array( __CLASS__, 'can' ),
                    'args'                => array(
                        'url'   => array( 'required' => true, 'type' => 'string' ),
                        'label' => array( 'type' => 'string' ),
                    ),
                ),
            ) );

            register_rest_route( 'wordplus/v1', '/scheduling/feeds/(?P<id>\d+)', array(
                'methods'             => 'DELETE',
                'callback'            => $call( 'rest_remove' ),
                'permission_callback' => array( __CLASS__, 'can' ),
            ) );
        }

        public static function can()
        {
            $user = get_current_user_id();

            if ( $user <= 0 ) {
                return new WP_Error( 'rest_forbidden', __( 'Log in to see your calendars.', 'wordplus-sdk' ), array( 'status' => 401 ) );
            }

            return (bool) apply_filters( 'wordplus_scheduling_feeds_allowed', true, $user ) ? true : new WP_Error( 'rest_forbidden', __( 'Calendars aren’t for your account here.', 'wordplus-sdk' ), array( 'status' => 403 ) );
        }

        public function rest_list( $request )
        {
            $feeds = $this->of( get_current_user_id() );

            return is_wp_error( $feeds ) ? $feeds : rest_ensure_response( array( 'feeds' => $feeds, 'copy' => WordPlus_SDK::is_copy(), 'most' => self::MOST ) );
        }

        public function rest_add( $request )
        {
            $feed = $this->add( get_current_user_id(), (string) $request->get_param( 'url' ), (string) $request->get_param( 'label' ) );

            return is_wp_error( $feed ) ? $feed : new WP_REST_Response( $feed, 201 );
        }

        public function rest_remove( $request )
        {
            $done = $this->remove( get_current_user_id(), (int) $request->get_param( 'id' ) );

            return is_wp_error( $done ) ? $done : rest_ensure_response( array( 'removed' => true ) );
        }

        public function of( $user_id )
        {
            if ( $this->store()->exists() && ! $this->store()->install() ) {
                return self::unread();
            }

            $rows = $this->store()->feeds_of( (int) $user_id );

            if ( is_wp_error( $rows ) ) {
                return self::unread();
            }

            return array_map( array( $this, 'shown' ), $rows );
        }

        public function add( $user_id, $url, $label = '' )
        {
            $user_id = (int) $user_id;

            if ( $user_id <= 0 ) {
                return new WP_Error( 'wordplus_scheduling_bad_args', __( 'Log in to add a calendar.', 'wordplus-sdk' ), array( 'status' => 400, 'arg' => 'user' ) );
            }

            if ( WordPlus_SDK::is_copy() ) {
                return self::copy_refusal();
            }

            if ( ! $this->guard() ) {
                return new WP_Error( 'wordplus_scheduling_feed_unsupported', __( 'This site can’t read other calendars.', 'wordplus-sdk' ), array( 'status' => 501 ) );
            }

            $parts = self::address( $url );

            if ( is_wp_error( $parts ) ) {
                return $parts;
            }

            $label = trim( sanitize_text_field( (string) $label ) );
            $label = '' !== $label ? $label : self::service( $parts['host'] );
            $label = function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 100 ) : substr( $label, 0, 100 );

            if ( ! $this->store()->install() ) {
                return self::not_saved();
            }

            $count = $this->store()->count_feeds( $user_id );

            if ( is_wp_error( $count ) ) {
                return self::unread();
            }

            if ( $count >= self::MOST ) {
                /* translators: %d: how many calendars a member can add */
                return new WP_Error( 'wordplus_scheduling_feed_many', esc_html( sprintf( __( 'You can add up to %d calendars. Remove one to add another.', 'wordplus-sdk' ), self::MOST ) ), array( 'status' => 409 ) );
            }

            WordPlus_SDK::sealing();

            $sealed = WordPlus_SDK_Seal::seal( $parts['url'], self::SEAL );

            if ( '' === $sealed ) {
                return self::not_saved();
            }

            $now = $this->scheduling->now();
            $id  = $this->store()->insert_feed( array(
                'user_id'    => $user_id,
                'url_sealed' => $sealed,
                'url_hash'   => self::hash( $parts['url'] ),
                'label'      => $label,
                'host'       => self::host( $parts['host'] ),
                'due_at'     => $now,
                'origin'     => WordPlus_SDK_Scheduling_Store::origin(),
                'created_at' => $now,
                'updated_at' => $now,
            ) );

            if ( 0 === $id ) {
                return new WP_Error( 'wordplus_scheduling_feed_same', __( 'You’ve added this calendar already.', 'wordplus-sdk' ), array( 'status' => 409 ) );
            }

            if ( ! $id ) {
                return self::not_saved();
            }

            $this->keep_reading( $now );

            $feed = $this->store()->feed( $id );

            return is_array( $feed ) ? $this->shown( $feed ) : self::unread();
        }

        public function remove( $user_id, $id )
        {
            $feed = $this->store()->feed( (int) $id );

            if ( is_wp_error( $feed ) ) {
                return self::unread();
            }

            if ( ! $feed ) {
                return true;
            }

            if ( (int) $feed['user_id'] !== (int) $user_id ) {
                return new WP_Error( 'rest_forbidden', __( 'This isn’t one of your calendars.', 'wordplus-sdk' ), array( 'status' => 403 ) );
            }

            if ( (string) $feed['origin'] !== WordPlus_SDK_Scheduling_Store::origin() ) {
                return self::copy_refusal();
            }

            $done = $this->store()->delete_feed( (int) $id );

            if ( is_wp_error( $done ) ) {
                return self::not_saved();
            }

            do_action( 'wordplus_scheduling_feed_read', (int) $id, array( 'people' => array( (int) $feed['user_id'] ), 'state' => 'removed' ) );

            return true;
        }

        public function run( $limit = self::RUN, $budget = 20 )
        {
            $done  = array( 'read' => 0, 'failed' => 0, 'more' => false );
            $store = $this->store();

            if ( WordPlus_SDK::is_copy() || ! $store->exists() || ! $this->guard() ) {
                return $done;
            }

            $held = $store->lock( array( 'feeds' ), 0 );

            if ( is_wp_error( $held ) ) {
                return $done;
            }

            $began = microtime( true );

            try {
                $rows = $store->due_feeds( $this->scheduling->now(), $limit + 1 );
                $rows = is_wp_error( $rows ) ? array() : $rows;

                foreach ( array_slice( $rows, 0, $limit ) as $index => $row ) {
                    if ( $index > 0 && microtime( true ) - $began > $budget ) {
                        $done['more'] = true;
                        break;
                    }

                    $done[ true === $this->read( $row ) ? 'read' : 'failed' ]++;
                }

                $done['more'] = $done['more'] || count( $rows ) > $limit;
            } finally {
                $store->unlock( $held );
            }

            $this->keep_reading( $done['more'] ? $this->scheduling->now() : null );

            return $done;
        }

        public function read( array $feed )
        {
            $now = $this->scheduling->now();

            if ( WordPlus_SDK::is_copy() ) {
                return new WP_Error( 'wordplus_scheduling_feed_copy', self::words( 'copy' ) );
            }

            WordPlus_SDK::sealing();

            $url = WordPlus_SDK_Seal::open( (string) $feed['url_sealed'], self::SEAL );

            if ( '' === $url ) {
                return $this->failed( $feed, 'sealed', true );
            }

            $headers = array();

            if ( (int) $feed['read_at'] > $now - DAY_IN_SECONDS ) {
                $headers = array_filter( array( 'If-None-Match' => (string) $feed['etag'], 'If-Modified-Since' => (string) $feed['modified'] ) );
            }

            $answer = $this->fetcher()->fetch( $url, array(
                'cap'        => self::BYTES,
                'deadline'   => microtime( true ) + self::SECONDS,
                'accept'     => 'text/calendar, text/plain;q=0.8, */*;q=0.5',
                'user_agent' => 'WordPlusScheduling/1',
                'refuse'     => self::own_hosts(),
                'headers'    => $headers,
                'statuses'   => array( 304 ),
                'ask'        => array( 'part' => 'scheduling', 'service' => 'a-calendar', 'credentials' => 'live' ),
            ) );

            if ( is_wp_error( $answer ) ) {
                return $this->failed( $feed, self::reason( $answer ) );
            }

            if ( 304 === (int) $answer['status'] ) {
                $this->store()->update_feed( (int) $feed['id'], array( 'fetched_at' => $now, 'ok_at' => $now, 'due_at' => $now + self::EVERY, 'fails' => 0, 'error' => '', 'updated_at' => $now ) );

                return true;
            }

            if ( $answer['truncated'] ) {
                return $this->failed( $feed, 'too_big' );
            }

            require_once __DIR__ . '/class-scheduling-ics.php';

            $busy = WordPlus_SDK_Scheduling_Ics::busy( (string) $answer['body'], $now, $now + self::AHEAD, $this->zone_of( (int) $feed['user_id'] ), self::ROWS );

            if ( null === $busy ) {
                return $this->failed( $feed, 'not_calendar' );
            }

            $done = $this->store()->replace_feed( (int) $feed['id'], (int) $feed['user_id'], $busy['spans'], $now );

            if ( is_wp_error( $done ) ) {
                return $this->failed( $feed, 'not_saved' );
            }

            $this->store()->update_feed( (int) $feed['id'], array(
                'etag'       => substr( isset( $answer['headers']['etag'] ) ? (string) $answer['headers']['etag'] : '', 0, 255 ),
                'modified'   => substr( isset( $answer['headers']['last-modified'] ) ? (string) $answer['headers']['last-modified'] : '', 0, 64 ),
                'fetched_at' => $now,
                'ok_at'      => $now,
                'read_at'    => $now,
                'due_at'     => $now + self::EVERY,
                'fails'      => 0,
                'events'     => (int) $busy['events'],
                'skipped'    => (int) $busy['skipped'],
                'error'      => $busy['more'] ? 'more' : '',
                'updated_at' => $now,
            ) );

            do_action( 'wordplus_scheduling_feed_read', (int) $feed['id'], array( 'people' => array( (int) $feed['user_id'] ), 'state' => 'read', 'starts_at' => $now, 'ends_at' => $now + self::AHEAD ) );

            return true;
        }

        private function failed( array $feed, $reason, $now_dead = false )
        {
            $now   = $this->scheduling->now();
            $fails = min( 1000, (int) $feed['fails'] + 1 );
            $since = (int) $feed['ok_at'] ? (int) $feed['ok_at'] : (int) $feed['created_at'];
            $stop  = $now_dead || $now - $since >= self::DEAD;

            $this->store()->update_feed( (int) $feed['id'], array(
                'fetched_at' => $now,
                'fails'      => $fails,
                'error'      => (string) $reason,
                'due_at'     => $now + min( self::LONGEST, self::EVERY * ( 2 ** min( 10, $fails - 1 ) ) ),
                'stopped_at' => $stop ? $now : 0,
                'updated_at' => $now,
            ) );

            if ( $stop && ! (int) $feed['stopped_at'] ) {
                do_action( 'wordplus_scheduling_feed_stopped', (int) $feed['user_id'], (int) $feed['id'], array( 'label' => (string) $feed['label'], 'host' => (string) $feed['host'], 'problem' => self::words( (string) $reason ) ) );
            }

            return new WP_Error( 'wordplus_scheduling_feed_' . $reason, self::words( (string) $reason ) );
        }

        public function keep_reading( $due = null )
        {
            if ( WordPlus_SDK::is_copy() ) {
                return;
            }

            if ( null === $due ) {
                $due = $this->store()->next_feed();
            }

            if ( null === $due ) {
                wp_clear_scheduled_hook( self::EVENT );

                return;
            }

            $at   = time() + max( 0, (int) $due - $this->scheduling->now() );
            $next = wp_next_scheduled( self::EVENT );

            if ( $next && $next <= $at ) {
                return;
            }

            if ( $next ) {
                wp_clear_scheduled_hook( self::EVENT );
            }

            wp_schedule_single_event( $at, self::EVENT );
        }

        private function store()
        {
            return $this->scheduling->store();
        }

        private function guard()
        {
            $sdk = WordPlus_SDK::instance();

            return method_exists( $sdk, 'has_part' ) && $sdk->has_part( 'link-previews' );
        }

        private function fetcher()
        {
            $sdk = WordPlus_SDK::instance();

            foreach ( array( 'transport', 'address', 'sink', 'fetcher', 'http' ) as $file ) {
                require_once $sdk->path( 'src/link-previews/class-link-previews-' . $file . '.php' );
            }

            $transport = apply_filters( 'wordplus_scheduling_feeds_transport', null );

            if ( ! $transport instanceof WordPlus_SDK_Link_Previews_Transport ) {
                $transport = new WordPlus_SDK_Link_Previews_Http();
            }

            return new WordPlus_SDK_Link_Previews_Fetcher( $transport );
        }

        private static function address( $url )
        {
            $url = trim( (string) $url );
            $url = preg_replace( '#^webcals?://#i', 'https://', $url );

            if ( '' === $url || strlen( $url ) > 2048 ) {
                return new WP_Error( 'wordplus_scheduling_feed_address', __( 'Paste the calendar’s private address: it starts with https:// or webcal://.', 'wordplus-sdk' ), array( 'status' => 400 ) );
            }

            require_once WordPlus_SDK::instance()->path( 'src/link-previews/class-link-previews-address.php' );

            $parts = WordPlus_SDK_Link_Previews_Address::parse( $url );

            if ( is_wp_error( $parts ) ) {
                $local = in_array( $parts->get_error_code(), array( 'link_preview_local', 'link_preview_address' ), true );

                return new WP_Error( $local ? 'wordplus_scheduling_feed_private' : 'wordplus_scheduling_feed_address', $local ? self::words( 'private' ) : __( 'Paste the calendar’s private address: it starts with https:// or webcal://.', 'wordplus-sdk' ), array( 'status' => 400 ) );
            }

            if ( '' !== $parts['literal'] && ! WordPlus_SDK_Link_Previews_Address::is_public( $parts['literal'] ) ) {
                return new WP_Error( 'wordplus_scheduling_feed_private', self::words( 'private' ), array( 'status' => 400 ) );
            }

            if ( in_array( trim( $parts['host'], '[]' ), self::own_hosts(), true ) ) {
                return new WP_Error( 'wordplus_scheduling_feed_own', self::words( 'own' ), array( 'status' => 400 ) );
            }

            return $parts;
        }

        private static function own_hosts()
        {
            $hosts = array();

            foreach ( array( home_url(), site_url() ) as $address ) {
                $host = strtolower( (string) wp_parse_url( $address, PHP_URL_HOST ) );

                if ( '' !== $host ) {
                    $hosts[] = $host;
                    $hosts[] = 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : 'www.' . $host;
                }
            }

            return array_values( array_unique( $hosts ) );
        }

        private static function hash( $url )
        {
            return hash_hmac( 'sha256', (string) $url, wp_salt( 'auth' ) . '|' . self::SEAL );
        }

        private static function host( $host )
        {
            $labels = explode( '.', trim( (string) $host, '[].' ) );
            $take   = count( $labels ) >= 3 && strlen( $labels[ count( $labels ) - 2 ] ) <= 3 ? 3 : 2;

            return substr( implode( '.', array_slice( $labels, -$take ) ), 0, 64 );
        }

        private static function service( $host )
        {
            $host = strtolower( (string) $host );

            if ( preg_match( '/(^|\.)google\.com$/', $host ) ) {
                return __( 'Google Calendar', 'wordplus-sdk' );
            }

            if ( preg_match( '/(^|\.)(outlook\.(com|live\.com|office\.com|office365\.com)|live\.com|office365\.com|hotmail\.com)$/', $host ) ) {
                return __( 'Outlook', 'wordplus-sdk' );
            }

            if ( preg_match( '/(^|\.)(icloud\.com|me\.com)$/', $host ) ) {
                return __( 'Apple Calendar', 'wordplus-sdk' );
            }

            return self::host( $host );
        }

        private function zone_of( $user_id )
        {
            $schedules = $this->scheduling->schedules_of_person( $user_id );
            $zone      = ! is_wp_error( $schedules ) && $schedules ? WordPlus_SDK_Calendar_Time::zone( $schedules[0]['tz'] ) : null;
            $zone      = $zone ? $zone : WordPlus_SDK_Calendar_Time::zone( wp_timezone_string() );

            return $zone ? $zone : new DateTimeZone( 'UTC' );
        }

        private function shown( array $row )
        {
            $mine  = (string) $row['origin'] === WordPlus_SDK_Scheduling_Store::origin();
            $error = (string) $row['error'];
            $state = ! $mine || WordPlus_SDK::is_copy() ? 'copied' : ( (int) $row['stopped_at'] ? 'stopped' : ( '' !== $error && 'more' !== $error ? 'failing' : ( (int) $row['read_at'] ? 'ok' : 'waiting' ) ) );

            return array(
                'id'      => (int) $row['id'],
                'label'   => (string) $row['label'],
                'host'    => (string) $row['host'],
                'state'   => $state,
                'problem' => '' !== $error ? self::words( $error ) : '',
                'read_at' => (int) $row['read_at'],
                'ok_at'   => (int) $row['ok_at'],
                'events'  => (int) $row['events'],
                'skipped' => (int) $row['skipped'],
                'added'   => (int) $row['created_at'],
            );
        }

        private static function reason( WP_Error $error )
        {
            $code = (string) $error->get_error_code();

            if ( 'wordplus_staging_copy' === $code ) {
                return 'copy';
            }

            $reason = 0 === strpos( $code, 'link_preview_' ) ? substr( $code, 13 ) : 'unreachable';

            if ( 'status' === $reason ) {
                $data   = $error->get_error_data();
                $status = is_array( $data ) && isset( $data['answered'] ) ? (int) $data['answered'] : 0;

                return in_array( $status, array( 401, 403, 404, 410 ), true ) ? 'gone' : 'status';
            }

            return in_array( $reason, array( 'private', 'local', 'address', 'own', 'dns', 'slow', 'redirects', 'type', 'scheme', 'port', 'credentials', 'malformed', 'pin', 'refused' ), true ) ? $reason : 'unreachable';
        }

        public static function words( $reason )
        {
            switch ( $reason ) {
                case 'private':
                case 'local':
                case 'address':
                case 'pin':
                    return __( 'This address points inside a private network, which the site never reads.', 'wordplus-sdk' );
                case 'own':
                    return __( 'This is this site’s own address: its bookings count already.', 'wordplus-sdk' );
                case 'dns':
                    return __( 'The calendar’s server couldn’t be found.', 'wordplus-sdk' );
                case 'gone':
                    return __( 'The calendar isn’t shared at this address any more. Copy its private address again.', 'wordplus-sdk' );
                case 'status':
                case 'unreachable':
                case 'refused':
                    return __( 'The calendar’s server didn’t answer as it should.', 'wordplus-sdk' );
                case 'slow':
                    return __( 'The calendar took too long to answer.', 'wordplus-sdk' );
                case 'redirects':
                    return __( 'The address sends the site on too many times.', 'wordplus-sdk' );
                case 'too_big':
                    return __( 'The calendar is too big to read (over 2 MB).', 'wordplus-sdk' );
                case 'not_calendar':
                case 'type':
                    return __( 'This address doesn’t give a calendar.', 'wordplus-sdk' );
                case 'sealed':
                    return __( 'This calendar was added before the site moved. Add its address again.', 'wordplus-sdk' );
                case 'more':
                    return __( 'It has more events ahead than the site reads: the soonest count.', 'wordplus-sdk' );
                case 'copy':
                    return __( 'Calendars aren’t read on this staging copy.', 'wordplus-sdk' );
                case 'not_saved':
                    return __( 'Its busy times couldn’t be saved just now.', 'wordplus-sdk' );
                default:
                    return __( 'The calendar couldn’t be read.', 'wordplus-sdk' );
            }
        }

        private static function copy_refusal()
        {
            return new WP_Error( 'wordplus_scheduling_copied', __( 'Calendars aren’t read on this staging copy, so the live site’s members’ calendars stay private. Add calendars on the live site.', 'wordplus-sdk' ), array( 'status' => 409, 'copy' => true ) );
        }

        private static function unread()
        {
            return new WP_Error( 'wordplus_scheduling_unread', __( 'Your calendars couldn’t be read just now. Try again in a moment.', 'wordplus-sdk' ), array( 'status' => 503 ) );
        }

        private static function not_saved()
        {
            return new WP_Error( 'wordplus_scheduling_not_saved', __( 'The calendar couldn’t be saved just now. Try again in a moment.', 'wordplus-sdk' ), array( 'status' => 503 ) );
        }
    }
}
