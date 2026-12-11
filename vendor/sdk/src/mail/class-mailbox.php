<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Mailbox' ) ) {
    final class WordPlus_SDK_Mail_Mailbox {

        const EVERY = 60;

        const FOLDER = 'INBOX';

        const BATCH = 100;

        const MAX_BYTES = 26214400;

        const PART_BYTES = 1048576;

        const FIRST_DAYS = 7;

        const HOOK = 'wordplus_mail_check';

        const SCHEDULE = 'wordplus_mail_minute';

        const SPAWN = 'wordplus_mail_spawn';

        private $account;

        private $id;

        public function __construct( $account, string $id = WordPlus_SDK_Mail_Account::MAIN ) {
            $this->account = $account;
            $this->id      = '' === $id ? WordPlus_SDK_Mail_Account::MAIN : $id;
        }

        public function id(): string {
            return $this->id;
        }

        private function settings(): array {
            if ( WordPlus_SDK_Mail_Account::MAIN === $this->id ) {
                return $this->account->settings();
            }

            $entry = $this->account->entry( $this->id );

            return $entry ? $entry : array(
                'address'  => '',
                'via'      => '',
                'host'     => '',
                'port'     => 993,
                'provider' => 'mailgun',
                'folder'   => '',
                'user'     => '',
            );
        }

        public function user(): string {
            $settings = $this->settings();
            $user     = trim( (string) ( $settings['user'] ?? '' ) );

            return '' !== $user ? $user : (string) $settings['address'];
        }

        public function ready(): bool {
            $settings = $this->settings();

            return 'mailbox' === $settings['via'] && '' !== $settings['address'] && '' !== $settings['host'] && $this->has_password();
        }

        public function has_password(): bool {
            if ( '' === $this->account->secret( WordPlus_SDK_Mail_Account::secret_name( $this->id ) ) ) {
                return false;
            }

            $for = $this->saved()['for'] ?? '';

            return '' === $for || hash_equals( (string) $for, $this->place() );
        }

        public function pin( ?array $given = null ): void {
            $state        = $this->saved();
            $state['for'] = $this->place( $given );
            update_option( $this->account->option_of( 'mailbox', $this->id ), $state, false );
        }

        private function place( ?array $given = null ): string {
            $settings = $this->settings();
            if ( null !== $given ) {
                $settings = array(
                    'host'    => trim( (string) ( $given['host'] ?? '' ) ),
                    'port'    => (int) ( $given['port'] ?? 993 ),
                    'address' => strtolower( trim( (string) ( $given['address'] ?? '' ) ) ),
                    'user'    => trim( (string) ( $given['user'] ?? '' ) ),
                );
            }

            $user = trim( (string) ( $settings['user'] ?? '' ) );

            return hash( 'sha256', strtolower( $settings['host'] ) . '|' . (int) $settings['port'] . '|' . $settings['address'] . ( '' !== $user ? '|' . strtolower( $user ) : '' ) );
        }

        public function due( int $every = 0 ): bool {
            $every = $every > 0 ? $every : self::EVERY;

            return $this->ready() && time() - (int) ( $this->saved()['checked'] ?? 0 ) >= $every - 5;
        }

        public function schedule(): void {
            if ( ! $this->account->arg( 'cron' ) ) {
                return;
            }

            $args = array( $this->account->plugin() );
            $next = wp_next_scheduled( self::HOOK, $args );
            $need = $this->account->any_ready();

            if ( $need && ! $next ) {
                wp_schedule_event( time() + self::EVERY, self::SCHEDULE, self::HOOK, $args );
            } elseif ( ! $need && $next ) {
                wp_clear_scheduled_hook( self::HOOK, $args );
            }
        }

        public function unschedule(): void {
            wp_clear_scheduled_hook( self::HOOK, array( $this->account->plugin() ) );
        }

        public function soon( int $every = 0, $after = null ): bool {
            if ( ! $this->due( $every ) ) {
                return false;
            }

            if ( self::can_finish_early() ) {
                $mailbox = $this;
                add_action(
                    'shutdown',
                    static function () use ( $mailbox, $every, $after ) {
                        self::finish_request();
                        if ( $mailbox->due( $every ) ) {
                            $mailbox->check();
                        }
                        if ( is_callable( $after ) ) {
                            call_user_func( $after );
                        }
                    }
                );

                return true;
            }

            return $this->spawn();
        }

        public function spawn(): bool {
            $name = $this->spawn_name();
            if ( false !== get_transient( $name ) ) {
                return false;
            }

            $key = wp_generate_password( 32, false, false );
            set_transient( $name, wp_hash( $key ), self::EVERY );

            $url  = admin_url( 'admin-post.php' );
            $args = array(
                'timeout'   => 0.01,
                'blocking'  => false,
                'sslverify' => (bool) apply_filters( 'https_local_ssl_verify', false ),
                'body'      => array(
                    'action'  => self::SPAWN,
                    'plugin'  => $this->account->plugin(),
                    'mailbox' => $this->id,
                    'key'     => $key,
                ),
            );

            $args = (array) apply_filters( 'wordplus_sdk_self_request', $args, $url, 'mailbox' );

            $response = wp_remote_post( $url, $args );

            return ! is_wp_error( $response );
        }

        public function spawned( string $key ): bool {
            $name = $this->spawn_name();
            $kept = get_transient( $name );

            if ( ! is_string( $kept ) || '' === $key || ! hash_equals( $kept, wp_hash( $key ) ) ) {
                return false;
            }

            set_transient( $name, 'used', self::EVERY );
            $this->check();

            return true;
        }

        private function spawn_name(): string {
            return 'wordplus_mail_spawn_' . md5( $this->account->plugin() ) . ( WordPlus_SDK_Mail_Account::MAIN === $this->id ? '' : '_' . $this->id );
        }

        public static function can_finish_early(): bool {
            return function_exists( 'fastcgi_finish_request' ) || function_exists( 'litespeed_finish_request' );
        }

        public static function finish_request(): void {
            if ( function_exists( 'fastcgi_finish_request' ) ) {
                fastcgi_finish_request();
            } elseif ( function_exists( 'litespeed_finish_request' ) ) {
                litespeed_finish_request();
            }
        }

        public function check(): array {
            if ( $this->ready() && empty( $this->saved()['for'] ) ) {
                $this->pin();
            }
            $state = $this->saved();

            if ( ! $this->ready() ) {
                return $this->status();
            }

            if ( ! $this->lock() ) {
                return $this->status();
            }

            $settings = $this->settings();
            $client   = null;
            $began   = gmdate( 'Y-m-d H:i:s' );
            $per_run = max( 1, (int) $this->account->arg( 'per_run' ) );
            try {
                $client = WordPlus_SDK_Mail_Imap::connect( $settings['host'], $settings['port'] );
                $client->login( $this->user(), $this->account->secret( WordPlus_SDK_Mail_Account::secret_name( $this->id ) ) );
                $box = $client->select( self::FOLDER );

                $fresh = (int) ( $state['uidvalidity'] ?? 0 ) !== $box['uidvalidity'] || empty( $state['last'] );
                $last  = $fresh ? 0 : (int) $state['last'];
                $uids  = $this->uids( $client, $fresh, $last );

                $state['uidvalidity'] = $box['uidvalidity'];
                $state['last']        = $last;
                $state['exists'] = (int) $box['exists'];

                $news = $this->take( $client, $uids, $state['last'], 0, $per_run, false );

                if ( $this->account->arg( 'junk' ) ) {
                    $this->read_junk( $client, $state, $news, $per_run );
                } else {
                    unset( $state['junk'] );
                }

                $client->logout();
                $client = null;

                $state['state']   = 'ok';
                $state['kind']    = '';
                $state['error']   = '';
                $state['since']   = 0;
                $state['checked'] = time();
            } catch ( WordPlus_SDK_Mail_Imap_Error $error ) {
                if ( $client ) {
                    $client->logout();
                }
                $state['state']   = 'failed';
                $state['kind']    = $error->kind;
                $state['error']   = $error->words();
                $state['since']   = ! empty( $state['since'] ) ? (int) $state['since'] : time();
                $state['checked'] = time();
            } finally {
                update_option( $this->account->option_of( 'mailbox', $this->id ), $state, false );
                $this->unlock();
            }

            $this->account->call( 'checked', array( $state, $began, $this->id ) );

            return $this->status();
        }

        public static function describe( array $head ): array {
            $email           = WordPlus_SDK_Mail_Mime::describe( WordPlus_SDK_Mail_Mime::headers( (string) $head['header'] ) );
            $email['report'] = null;
            $email['text']   = '';

            return $email;
        }

        private function uids( WordPlus_SDK_Mail_Imap $client, bool $fresh, int $last ): array {
            $uids = $fresh
                ? $client->search( 'SINCE ' . gmdate( 'j-M-Y', time() - self::FIRST_DAYS * DAY_IN_SECONDS ) )
                : array_values(
                    array_filter(
                        $client->search( 'UID ' . ( $last + 1 ) . ':*' ),
                        static function ( $uid ) use ( $last ) {
                            return $uid > $last;
                        }
                    )
                );

            return array_slice( $uids, 0, self::BATCH );
        }

        private function take( WordPlus_SDK_Mail_Imap $client, array $uids, &$last, int $news, int $per_run, bool $junk ): int {
            foreach ( array_chunk( $uids, 50 ) as $chunk ) {
                $headers = $client->headers( $chunk );
                foreach ( $chunk as $uid ) {
                    if ( isset( $headers[ $uid ] ) ) {
                        $head      = $headers[ $uid ];
                        $described = self::describe( $head );
                        if ( $junk ) {
                            $described['junk'] = true;
                        }
                        $wants = $this->account->wants( $described, (int) ( $head['arrived'] ?? 0 ), $this->id );
                        if ( $news >= $per_run && 'new' === $wants ) {
                            return $news;
                        }
                        try {
                            if ( '' !== $wants ) {
                                $this->read( $client, $uid, $head, $junk );
                                $news += 'new' === $wants ? 1 : 0;
                            }
                        } catch ( WordPlus_SDK_Mail_Imap_Error $error ) {
                            throw $error;
                        } catch ( Throwable $error ) {
                            do_action( 'wordplus_mail_failed', $error, $uid, $this->account->plugin() );
                        }
                    }
                    $last = max( (int) $last, $uid );
                }
            }

            return $news;
        }

        private function read_junk( WordPlus_SDK_Mail_Imap $client, array &$state, int $news, int $per_run ): void {
            $folder = $client->junk_folder();
            if ( '' === $folder ) {
                unset( $state['junk'] );
                return;
            }
            try {
                $box = $client->select( $folder );
            } catch ( WordPlus_SDK_Mail_Imap_Error $error ) {
                if ( 'folder' !== $error->kind ) {
                    throw $error;
                }
                return;
            }

            $junk  = (array) ( $state['junk'] ?? array() );
            $fresh = (string) ( $junk['folder'] ?? '' ) !== $folder || (int) ( $junk['uidvalidity'] ?? 0 ) !== $box['uidvalidity'] || empty( $junk['last'] );
            $last  = $fresh ? 0 : (int) $junk['last'];
            $uids  = $this->uids( $client, $fresh, $last );

            $state['junk'] = array(
                'folder'      => $folder,
                'uidvalidity' => $box['uidvalidity'],
                'last'        => $last,
            );
            $this->take( $client, $uids, $state['junk']['last'], $news, $per_run, true );
        }

        private function read( WordPlus_SDK_Mail_Imap $client, int $uid, array $head, bool $junk = false ): void {
            $large = (int) $head['size'] > self::MAX_BYTES;
            $raw   = $client->message( $uid, $large ? self::PART_BYTES : 0 );
            if ( '' === $raw ) {
                return;
            }

            $email = WordPlus_SDK_Mail_Mime::parse( $raw, $large );
            if ( $junk ) {
                $email['junk'] = true;
            }

            $result = $this->account->receive( $email, $this->id );
            if ( in_array( $result, (array) $this->account->arg( 'taken' ), true ) ) {
                $client->seen( $uid );

                $folder = $this->settings()['folder'];
                if ( '' !== $folder && ! $junk ) {
                    $client->move( $uid, $folder );
                }
            }
        }

        public function status(): array {
            $state = $this->saved();
            $today = gmdate( 'Y-m-d H:i:s', ( new DateTimeImmutable( 'now', wp_timezone() ) )->setTime( 0, 0 )->getTimestamp() );
            $kinds = (array) $this->account->arg( 'kinds' );
            $log   = $this->account->log();
            $via   = $this->settings()['via'];

            return array(
                'password' => '' !== $this->account->secret( WordPlus_SDK_Mail_Account::secret_name( $this->id ) ),
                'status'   => in_array( $state['state'] ?? '', array( 'ok', 'failed' ), true ) ? $state['state'] : 'never',
                'checked'  => (int) ( $state['checked'] ?? 0 ) * 1000,
                'today'    => $log->taken_since( $today, (array) ( $kinds['replies'] ?? array( 'reply' ) ) ),
                'news'     => empty( $kinds['news'] ) ? 0 : $log->taken_since( $today, (array) $kinds['news'] ),
                'exists'   => isset( $state['exists'] ) ? (int) $state['exists'] : -1,
                'kind'     => 'failed' === ( $state['state'] ?? '' ) ? (string) ( $state['kind'] ?? 'protocol' ) : '',
                'error'    => 'failed' === ( $state['state'] ?? '' ) ? $this->error_words( $state ) : ( $this->ready() || 'mailbox' !== $via ? '' : $this->waits_for() ),
            );
        }

        private function waits_for(): string {
            if ( '' !== $this->account->secret( WordPlus_SDK_Mail_Account::secret_name( $this->id ) ) && ! $this->has_password() ) {
                return __( 'The mail server, its port or the address changed since the password was saved. Enter the password again.', 'wordplus-sdk' );
            }

            return $this->account->word( 'missing', self::missing() );
        }

        private function error_words( array $state ): string {
            switch ( $state['kind'] ?? '' ) {
                case 'auth':
                    return __( 'The mailbox refused the password.', 'wordplus-sdk' );
                case 'folder':
                    return __( 'The mailbox has no inbox to read.', 'wordplus-sdk' );
                case 'connect':
                    /* translators: %s: the mail server */
                    return sprintf( __( 'The mail server %s could not be reached.', 'wordplus-sdk' ), $this->settings()['host'] );
                default:
                    return __( 'The mail server answered in a way this site could not follow.', 'wordplus-sdk' );
            }
        }

        public static function missing(): string {
            return __( 'Fill in the address, the mail server and the password to check the mailbox.', 'wordplus-sdk' );
        }

        public function reset(): void {
            $state = $this->saved();
            unset( $state['uidvalidity'], $state['last'] );
            $state['state'] = '';
            update_option( $this->account->option_of( 'mailbox', $this->id ), $state, false );
        }

        public function saved(): array {
            $state = get_option( $this->account->option_of( 'mailbox', $this->id ), array() );

            return is_array( $state ) ? $state : array();
        }

        private function lock(): bool {
            global $wpdb;

            return 1 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, 0 )', $this->lock_name() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        private function unlock(): void {
            global $wpdb;

            $wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $this->lock_name() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        public function lock_name(): string {
            global $wpdb;

            $prefix = (string) $this->account->arg( 'lock' );

            $name = ( '' !== $prefix ? $prefix : 'wpmail_' . substr( md5( $this->account->plugin() ), 0, 8 ) . '_' ) . md5( DB_NAME . '|' . $wpdb->prefix );

            return WordPlus_SDK_Mail_Account::MAIN === $this->id ? $name : substr( $name, 0, 50 ) . '_' . substr( $this->id, 0, 12 );
        }

        public function uninstall(): void {
            delete_option( $this->account->option_of( 'mailbox', $this->id ) );
            delete_option( $this->account->option_of( 'mailbox', $this->id ) . '_key' );
            $this->unschedule();
        }
    }
}
