<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail' ) ) {
    final class WordPlus_SDK_Mail {

        const API = 7;

        const FILES = array( 'services', 'sender', 'message', 'aws', 'sender-site', 'sender-smtp', 'sender-ses', 'sender-mailgun', 'sender-postmark', 'sender-sendgrid', 'queue', 'events', 'setup' );

        const ADMIN = 'wordplus-mail-admin';

        private $sdk;

        private $accounts = null;

        public function __construct( $sdk ) {
            $this->sdk = $sdk;

            foreach ( array( 'imap-error', 'imap-socket', 'imap', 'mime', 'reply-text', 'servers', 'log', 'bounces', 'account', 'mailbox', 'webhook', 'test', 'rest' ) as $file ) {
                require_once __DIR__ . '/mail/class-' . $file . '.php';
            }
            foreach ( self::FILES as $file ) {
                if ( is_readable( __DIR__ . '/mail/class-' . $file . '.php' ) ) {
                    require_once __DIR__ . '/mail/class-' . $file . '.php';
                }
            }
        }

        public function api() {
            return self::API;
        }

        public static function defaults( $plugin ) {
            $key  = sanitize_key( (string) $plugin );
            $tail = str_replace( ' ', '-', ucwords( str_replace( array( '-', '_' ), ' ', preg_replace( '/^wordplus[-_]/', '', $key ) ) ) );

            return array(
                'header'         => 'X-WordPlus-' . ( '' !== $tail ? $tail : 'Mail' ),
                'table'          => 'wordplus_mail_' . str_replace( '-', '_', $key ),
                'options'        => array(
                    'log'     => 'wordplus_mail_' . str_replace( '-', '_', $key ) . '_db',
                    'mailbox' => 'wordplus_mail_' . str_replace( '-', '_', $key ) . '_mailbox',
                    'test'    => 'wordplus_mail_' . str_replace( '-', '_', $key ) . '_test',
                    'services' => 'wordplus_mail_' . str_replace( '-', '_', $key ) . '_services',
                ),
                'lock'           => '',
                'namespace'      => '',
                'routes'         => array(
                    'inbound'  => '/inbound',
                    'check'    => '/settings/mailbox-check',
                    'password' => '/settings/mailbox-password',
                    'key'      => '/settings/inbound-key',
                    'test'     => '/settings/email-test',
                    'server'   => '/settings/mail-server',
                    'services' => '/settings/mail-services',
                    'setup'    => '/settings/mail-setup',
                    'queue'    => '/settings/mail-queue',
                    'log'      => '/settings/mail-log',
                    'open'     => '/mail/open',
                ),
                'errors'         => 'wordplus_mail',
                'words'          => array(),
                'can_manage'     => null,
                'settings'       => null,
                'secret'         => null,
                'save_secret'    => null,
                'thread_kinds'   => array(
                    'out' => array(),
                    'in'  => array( 'reply' ),
                ),
                'kinds'          => array(
                    'replies' => array( 'reply' ),
                    'news'    => array(),
                ),
                'thread_for_key' => null,
                'thread_exists'  => null,
                'receive'        => null,
                'wanted'         => null,
                'bounced'        => null,
                'checked'        => null,
                'password_saved' => null,
                'test_email'     => null,
                'store_address'  => null,
                'read_address'   => null,
                'address_match'  => null,
                'mailboxes'      => null,
                'status_changed' => null,
                'track_opens'    => null,
                'seal_payload'   => null,
                'open_payload'   => null,
                'taken'          => array( 'reply', 'bounce', 'test' ),
                'per_run'        => 20,
                'junk'           => false,
                'cron'           => true,
            );
        }

        public function accounts() {
            if ( null === $this->accounts ) {
                $this->accounts = array();

                foreach ( (array) apply_filters( 'wordplus_mail_accounts', array() ) as $plugin => $args ) {
                    $plugin = sanitize_key( (string) $plugin );
                    if ( '' === $plugin || ! is_array( $args ) ) {
                        continue;
                    }
                    $defaults            = self::defaults( $plugin );
                    $args                = array_merge( $defaults, $args );
                    $args['options']     = array_merge( $defaults['options'], (array) $args['options'] );
                    $args['routes']      = array_merge( $defaults['routes'], (array) $args['routes'] );
                    $this->accounts[ $plugin ] = new WordPlus_SDK_Mail_Account( $plugin, $args );
                }
            }

            return $this->accounts;
        }

        public function account( $plugin ) {
            $accounts = $this->accounts();
            $plugin   = sanitize_key( (string) $plugin );

            return isset( $accounts[ $plugin ] ) ? $accounts[ $plugin ] : null;
        }

        public function forget_accounts() {
            $this->accounts = null;
        }

        public function routes() {
            foreach ( $this->accounts() as $account ) {
                $account->webhook()->routes();
                $account->rest()->routes();
                $account->setup()->routes();
                if ( method_exists( $account->events(), 'routes' ) ) {
                    $account->events()->routes();
                }
            }
        }

        public function run_check( $plugin ) {
            $account = $this->account( $plugin );
            if ( ! $account ) {
                wp_clear_scheduled_hook( WordPlus_SDK_Mail_Mailbox::HOOK, array( (string) $plugin ) );
                return;
            }

            $mailbox = $account->mailbox();
            if ( ! $account->any_ready() ) {
                $mailbox->schedule();
                return;
            }
            if ( $account->several() ) {
                $account->check_due();
                return;
            }
            if ( $mailbox->due() ) {
                $mailbox->check();
            }
        }

        public function run_queue( $plugin ) {
            $account = $this->account( $plugin );
            if ( ! $account ) {
                wp_clear_scheduled_hook( WordPlus_SDK_Mail_Queue::HOOK, array( (string) $plugin ) );
                return array();
            }

            return $account->queue()->run();
        }

        public function schedule_all() {
            foreach ( $this->accounts() as $account ) {
                $account->mailbox()->schedule();
            }
        }

        public function run_spawned() {
            // phpcs:disable WordPress.Security.NonceVerification.Missing
            $plugin = isset( $_POST['plugin'] ) ? sanitize_key( wp_unslash( (string) $_POST['plugin'] ) ) : '';
            $key    = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['key'] ) ) : '';
            $box    = isset( $_POST['mailbox'] ) ? sanitize_key( wp_unslash( (string) $_POST['mailbox'] ) ) : '';
            // phpcs:enable

            $account = $this->account( $plugin );
            if ( $account ) {
                ignore_user_abort( true );
                $box = '' !== $box && null !== $account->entry( $box ) ? $box : WordPlus_SDK_Mail_Account::MAIN;
                $account->mailbox( $box )->spawned( $key );
            }
        }

        public function enqueue_admin( $plugin ) {
            $account = $this->account( $plugin );
            if ( ! $account || ! $account->rest()->can_manage() ) {
                return false;
            }

            require_once $this->sdk->path( 'src/class-ui.php' );
            WordPlus_SDK_UI::enqueue();

            if ( ! wp_script_is( self::ADMIN, 'registered' ) ) {
                wp_register_script( self::ADMIN, $this->sdk->url( 'mail/mail-admin.min.js' ), $this->sdk->i18n()->deps( self::ADMIN, array( WordPlus_SDK_UI::UI, 'wp-element', 'wp-i18n', 'wp-api-fetch' ) ), WordPlus_SDK_UI::asset_version( 'mail/mail-admin.min.js' ), true );
            }
            wp_enqueue_script( self::ADMIN );
            wp_add_inline_script(
                self::ADMIN,
                'window.wordplusMailData = window.wordplusMailData || {}; window.wordplusMailData[' . wp_json_encode( $account->plugin() ) . '] = ' . wp_json_encode(
                    array(
                        'rest' => (string) $account->arg( 'namespace' ),
                        'data' => $account->rest()->data(),
                    )
                ) . ';',
                'before'
            );

            return true;
        }

        public function parse( $raw, $truncated = false ) {
            return WordPlus_SDK_Mail_Mime::parse( (string) $raw, (bool) $truncated );
        }

        public function reply_text( $text, $hints = array() ) {
            return WordPlus_SDK_Mail_Reply_Text::trim( (string) $text, is_array( $hints ) ? $hints : array() );
        }

        public function servers( $address ) {
            return WordPlus_SDK_Mail_Servers::find( (string) $address );
        }
    }
}
