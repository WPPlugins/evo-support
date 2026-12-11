<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Test' ) ) {
    final class WordPlus_SDK_Mail_Test {

        const WAIT = 180;

        const EVERY = 10;

        private $account;

        private $id;

        public function __construct( $account, string $id = WordPlus_SDK_Mail_Account::MAIN ) {
            $this->account = $account;
            $this->id      = '' === $id ? WordPlus_SDK_Mail_Account::MAIN : $id;
        }

        public function address(): string {
            $entry = $this->account->entry( $this->id );

            return $entry ? (string) $entry['address'] : '';
        }

        private function sent_to( string $address ): string {
            if ( ! $this->account->several() ) {
                return $address;
            }

            $to = $this->account->reply_to( 'test' . strtolower( wp_generate_password( 8, false, false ) ), $address );

            return '' !== $to ? strtolower( $to ) : $address;
        }

        public static function site_sender(): string {
            $host = strtolower( (string) wp_parse_url( network_home_url(), PHP_URL_HOST ) );
            if ( 0 === strpos( $host, 'www.' ) ) {
                $host = substr( $host, 4 );
            }

            $from = (string) apply_filters( 'wp_mail_from', 'wordpress@' . $host );

            return is_email( $from ) ? strtolower( $from ) : 'wordpress@' . $host;
        }

        public function passed(): bool {
            $test    = $this->saved();
            $address = $this->address();

            return 'passed' === ( $test['state'] ?? '' ) && '' !== $address && $address === ( $test['address'] ?? '' );
        }

        public function send() {
            $address = $this->address();
            if ( ! is_email( $address ) ) {
                return $this->account->error( 'email', $this->account->word( 'no_address', __( 'Fill in the address first.', 'wordplus-sdk' ) ), 400 );
            }

            $test = $this->saved();
            if ( 'sent' === ( $test['state'] ?? '' ) && time() - (int) ( $test['sent'] ?? 0 ) < self::EVERY ) {
                return $this->status();
            }

            $site  = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
            $email = (array) $this->account->call( 'test_email', array( $site ), array() );
            if ( empty( $email['html'] ) ) {
                $email = self::layout( $site );
            }

            $to   = $this->sent_to( $address );
            $id   = WordPlus_SDK_Mail_Account::new_id();
            $sent = $this->account->deliver(
                array(
                    'to'         => $to,
                    'subject'    => (string) $email['subject'],
                    'html'       => (string) $email['html'],
                    'text'       => (string) ( $email['text'] ?? '' ),
                    'from_name'  => $site,
                    'from'       => $address,
                    'automatic'  => true,
                    'mailbox'    => $this->id,
                    'message_id' => $id,
                )
            );

            if ( ! $sent['ok'] ) {
                update_option(
                    $this->account->option_of( 'test', $this->id ),
                    array(
                        'state'   => 'unsent',
                        'address' => $address,
                        'sent'    => time(),
                        'error'   => sanitize_text_field( (string) $sent['error'] ),
                        'kind'    => (string) $sent['kind'],
                        'via'     => (string) $sent['via'],
                        'service' => (string) $sent['service'],
                    ),
                    false
                );

                return $this->status();
            }

            $this->account->log()->add(
                'out',
                'test',
                $id,
                0,
                0,
                $address,
                array(
                    'mailbox'   => $this->id,
                    'via'       => $sent['via'],
                    'service'   => $sent['service'],
                    'remote_id' => $sent['remote_id'],
                    'status'    => 'sent',
                )
            );
            update_option(
                $this->account->option_of( 'test', $this->id ),
                array(
                    'state'   => 'sent',
                    'address' => $address,
                    'to'      => $to,
                    'sent'    => time(),
                    'id'      => $id,
                    'remote'  => (string) $sent['remote_id'],
                    'via'     => (string) $sent['via'],
                    'service' => (string) $sent['service'],
                ),
                false
            );

            return $this->status();
        }

        public function is_this( array $email, string $mid, array $test ): bool {
            $ours = (string) ( $test['id'] ?? '' );
            if ( '' === $ours ) {
                return false;
            }
            if ( strtolower( $ours ) === strtolower( $mid ) ) {
                return true;
            }
            $remote = (string) ( $test['remote'] ?? '' );
            if ( '' !== $remote && WordPlus_SDK_Mail_Log::remote_key( $remote ) === WordPlus_SDK_Mail_Log::remote_key( $mid ) ) {
                return true;
            }

            return WordPlus_SDK_Mail_Log::key( $ours ) === $this->tag_of( $email );
        }

        private function tag_of( array $email ): string {
            $tag = strtolower( trim( WordPlus_SDK_Mail_Mime::first( (array) ( $email['headers'] ?? array() ), strtolower( $this->account->header() ) ) ) );

            return 1 === preg_match( '/^[0-9a-f]{40}$/', $tag ) ? $tag : '';
        }

        public static function layout( string $site ): array {
            /* translators: %s: the site's name */
            $subject = sprintf( __( 'A test email of %s', 'wordplus-sdk' ), $site );
            $text    = __( 'This email checks that emails can come from this address. It comes back to this mailbox, where the site takes it away by itself.', 'wordplus-sdk' );
            $layout  = function_exists( 'wordplus_email' ) && wordplus_email() ? wordplus_email()->render(
                array(
                    'title'  => $subject,
                    'brand'  => array(
                        'name' => $site,
                        'url'  => home_url( '/' ),
                    ),
                    'blocks' => array(
                        array(
                            'type' => 'text',
                            'text' => $text,
                        ),
                    ),
                )
            ) : array(
                'html' => '<p>' . esc_html( $text ) . '</p>',
                'text' => $text,
            );

            return array(
                'subject' => $subject,
                'html'    => (string) $layout['html'],
                'text'    => (string) $layout['text'],
            );
        }

        public function is_test( array $email ): bool {
            $row = $this->account->log()->find( array( (string) ( $email['message_id'] ?? '' ) ), 'out' );
            if ( ! $row && '' !== $this->tag_of( $email ) ) {
                $row = $this->account->log()->by_keys( array( $this->tag_of( $email ) ), 'out' );
            }

            return $row && 'test' === $row['kind'];
        }

        public function came_back( array $email, string $mid, bool $own = false ): bool {
            if ( ! $this->is_test( $email ) ) {
                return false;
            }

            $test = $this->saved();
            $last = $this->is_this( $email, $mid, $test );
            if ( $own && ! $last ) {
                return false;
            }

            $this->account->log()->add( 'in', 'test', $mid, 0, 0, (string) ( $email['from']['email'] ?? '' ) );

            if ( ! $last ) {
                return true;
            }

            $from    = strtolower( (string) ( $email['from']['email'] ?? '' ) );
            $checks  = self::checks( $email );
            $address = (string) $test['address'];

            $test['back']     = time();
            $test['from']     = $from;
            $test['checks']   = $checks;
            $test['verdicts'] = self::verdicts( $email );
            $test['state'] = $from === $address && ( 'fail' !== $checks || 'site' !== (string) ( $test['via'] ?? 'site' ) ) ? 'passed' : 'failed';
            update_option( $this->account->option_of( 'test', $this->id ), $test, false );

            return true;
        }

        public static function checks( array $email ): string {
            $results = strtolower( WordPlus_SDK_Mail_Mime::first( (array) ( $email['headers'] ?? array() ), 'authentication-results' ) );
            if ( '' === $results ) {
                return 'none';
            }

            $verdict = static function ( string $method ) use ( $results ): string {
                return preg_match( '/\b' . $method . '\s*=\s*([a-z]+)/', $results, $m ) ? $m[1] : '';
            };

            $dmarc = $verdict( 'dmarc' );
            $spf   = $verdict( 'spf' );
            $dkim  = $verdict( 'dkim' );

            if ( 'fail' === $dmarc ) {
                return 'fail';
            }
            if ( 'pass' === $dmarc ) {
                return 'pass';
            }
            if ( in_array( $spf, array( 'fail', 'softfail' ), true ) && 'pass' !== $dkim ) {
                return 'fail';
            }

            return 'pass' === $spf || 'pass' === $dkim ? 'pass' : 'none';
        }

        public static function verdicts( array $email ): array {
            $results = strtolower( WordPlus_SDK_Mail_Mime::first( (array) ( $email['headers'] ?? array() ), 'authentication-results' ) );
            $verdict = static function ( string $method ) use ( $results ): string {
                if ( ! preg_match( '/\b' . $method . '\s*=\s*([a-z]+)/', $results, $m ) ) {
                    return 'none';
                }

                return in_array( $m[1], array( 'fail', 'softfail', 'permerror', 'hardfail' ), true ) ? 'fail' : ( 'pass' === $m[1] ? 'pass' : 'none' );
            };

            return array(
                'spf'         => $verdict( 'spf' ),
                'dkim'        => $verdict( 'dkim' ),
                'dmarc'       => $verdict( 'dmarc' ),
                'dkim_domain' => preg_match( '/\bdkim\s*=\s*pass[^;]*header\.(?:d|i)\s*=\s*@?([a-z0-9.-]+)/', $results, $m ) ? $m[1] : '',
                'policy'      => preg_match( '/\bdmarc\s*=\s*[a-z]+[^;]*\b(?:p|policy|policy\.published-domain-policy)\s*=\s*(reject|quarantine|none)/', $results, $m ) ? $m[1] : '',
            );
        }

        public function status(): array {
            $test  = $this->saved();
            $state = in_array( $test['state'] ?? '', array( 'sent', 'passed', 'failed', 'unsent' ), true ) ? (string) $test['state'] : 'never';
            if ( 'sent' === $state && time() - (int) ( $test['sent'] ?? 0 ) > self::WAIT ) {
                $state = 'lost';
            }
            $to   = (string) ( $test['to'] ?? '' );
            $plus = null;
            if ( false !== strpos( $to, '+' ) ) {
                $plus = in_array( $state, array( 'passed', 'failed' ), true ) ? true : ( 'lost' === $state ? false : null );
            }

            return array(
                'to'      => $to,
                'plus'    => $plus,
                'state'   => $state,
                'seconds' => isset( $test['back'] ) ? max( 1, (int) $test['back'] - (int) $test['sent'] ) : 0,
                'checks'  => (string) ( $test['checks'] ?? 'none' ),
                'from'    => (string) ( $test['from'] ?? '' ),
                'address' => (string) ( $test['address'] ?? '' ),
                'current' => $this->address() === ( $test['address'] ?? '' ),
                'at'      => (int) ( $test['back'] ?? $test['sent'] ?? 0 ) * 1000,
                'verdicts' => is_array( $test['verdicts'] ?? null ) ? $test['verdicts'] : null,
                'via'      => (string) ( $test['via'] ?? '' ),
                'service'  => (string) ( $test['service'] ?? '' ),
                'kind'     => (string) ( $test['kind'] ?? '' ),
                'error'    => (string) ( $test['error'] ?? '' ),
            );
        }

        public function refresh(): array {
            $mailbox = $this->comes_back_in();
            if ( 'sent' === $this->status()['state'] && $mailbox && $mailbox->ready() ) {
                $mailbox->check();
            }

            return $this->status();
        }

        public function comes_back_in(): ?WordPlus_SDK_Mail_Mailbox {
            if ( WordPlus_SDK_Mail_Account::MAIN === $this->id ) {
                return $this->account->mailbox();
            }

            $entry = $this->account->entry( $this->id );
            if ( ! $entry ) {
                return null;
            }
            if ( 'mailbox' === $entry['via'] ) {
                return $this->account->mailbox( $this->id );
            }

            return 'forward' === $entry['via'] && '' !== $entry['into'] ? $this->account->mailbox( (string) $entry['into'] ) : null;
        }

        public function saved(): array {
            $test = get_option( $this->account->option_of( 'test', $this->id ), array() );

            return is_array( $test ) ? $test : array();
        }

        public function uninstall(): void {
            delete_option( $this->account->option_of( 'test', $this->id ) );
        }
    }
}
