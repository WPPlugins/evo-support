<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Bounces' ) ) {
    final class WordPlus_SDK_Mail_Bounces {

        const SENDERS = '/^(mailer-daemon|postmaster|mail-daemon|mailerdaemon|bounces?|mdaemon)$/i';

        const SUBJECTS = '/(undeliver|undelivered|delivery (status|failure|has failed|incomplete)|failure notice|returned mail|mail delivery (failed|subsystem)|could not be delivered|unzustellbar|nicht zugestellt|unzustellbare|non remis|non distribuable|no entregado|no se pudo entregar|niet afgeleverd|onbestelbaar|non recapitato|nie dostarczono|olevererbart|не доставлено)/iu';

        private $account;

        public function __construct( $account ) {
            $this->account = $account;
        }

        public static function looks_like( array $email ): bool {
            if ( ! empty( $email['report'] ) ) {
                return true;
            }

            $type = WordPlus_SDK_Mail_Mime::params( WordPlus_SDK_Mail_Mime::first( (array) ( $email['headers'] ?? array() ), 'content-type' ) );
            if ( 'multipart/report' === $type['value'] ) {
                return true;
            }

            $from  = (string) ( $email['from']['email'] ?? '' );
            $local = false !== strpos( $from, '@' ) ? substr( $from, 0, (int) strpos( $from, '@' ) ) : $from;
            if ( preg_match( self::SENDERS, $local ) ) {
                return true;
            }

            return empty( $email['in_reply_to'] ) && 1 === preg_match( self::SUBJECTS, (string) ( $email['subject'] ?? '' ) );
        }

        public function take( array $email, string $mid ): bool {
            $report = is_array( $email['report'] ?? null ) ? $email['report'] : array();

            return $this->returned(
                self::ids( $email ),
                (string) ( $report['recipient'] ?? '' ),
                (string) ( $report['status'] ?? '' ),
                (string) ( $report['diagnostic'] ?? '' ),
                (string) ( $report['action'] ?? '' ),
                $mid
            );
        }

        public function returned( array $ids, string $recipient, string $status, string $diagnostic, string $action, string $mid ): bool {
            $tags  = array();
            $plain = array();

            foreach ( $ids as $id ) {
                if ( 0 === strpos( (string) $id, 'tag:' ) ) {
                    $tags[] = strtolower( substr( (string) $id, 4 ) );
                } else {
                    $plain[] = (string) $id;
                }
            }

            $log  = $this->account->log();
            $sent = $log->find( $plain, 'out' );
            if ( ! $sent && ! empty( $tags ) ) {
                $sent = $log->by_keys( $tags, 'out' );
            }
            if ( ! $sent ) {
                return false;
            }

            $log->add( 'in', 'bounce', $mid, (int) $sent['conversation'], (int) $sent['message'], $recipient );

            $delayed = 'delayed' === strtolower( $action ) || 0 === strpos( $status, '4.' );

            if ( ! $delayed && method_exists( $log, 'update' ) ) {
                $log->update(
                    (int) $sent['id'],
                    array(
                        'status' => 'bounced',
                        'error'  => '' !== $diagnostic ? $diagnostic : $status,
                        'detail' => array( 'recipient' => $recipient ),
                    )
                );
            }

            $this->account->call(
                'bounced',
                array(
                    $sent,
                    array(
                        'recipient'  => $recipient,
                        'status'     => $status,
                        'diagnostic' => $diagnostic,
                        'delayed'    => $delayed,
                        'reason'     => $delayed ? '' : self::reason( $status, $diagnostic ),
                    ),
                )
            );

            return true;
        }

        public static function ids( array $email ): array {
            $ids  = (array) ( $email['returned'] ?? array() );
            $text = (string) ( $email['text'] ?? '' );

            foreach ( (array) ( $email['attachments'] ?? array() ) as $file ) {
                if ( 0 === strpos( (string) $file['mime'], 'message/' ) || 0 === strpos( (string) $file['mime'], 'text/' ) ) {
                    $text .= "\n" . (string) $file['data'];
                }
            }

            if ( preg_match_all( '/^[ \t>]*Message-ID:\s*(<[^<>\s]+>)/mi', $text, $m ) ) {
                $ids = array_merge( $ids, $m[1] );
            }
            if ( preg_match_all( '/^[ \t>]*X-WordPlus-[A-Za-z0-9-]+:\s*([0-9a-f]{40})/mi', $text, $m ) ) {
                foreach ( $m[1] as $tag ) {
                    $ids[] = 'tag:' . strtolower( $tag );
                }
            }

            return array_values( array_unique( $ids ) );
        }

        public static function reason( string $status, string $diagnostic ): string {
            $words = strtolower( $diagnostic );

            if ( in_array( $status, array( '5.1.1', '5.1.0', '5.1.3', '5.1.6' ), true ) || preg_match( '/(user|mailbox|recipient|address)( is)? (unknown|not found|does not exist|doesn.t exist|unavailable|invalid)|no such (user|mailbox)|unknown (user|recipient)/', $words ) ) {
                return __( 'the address does not exist', 'wordplus-sdk' );
            }
            if ( in_array( $status, array( '5.1.2', '5.4.4', '5.4.6' ), true ) || preg_match( '/(host|domain) (not found|unknown|does not exist)|no mx/', $words ) ) {
                return __( 'the domain of the address does not exist', 'wordplus-sdk' );
            }
            if ( in_array( $status, array( '5.2.2', '5.2.3' ), true ) || preg_match( '/(mailbox|quota|storage).{0,20}(full|exceeded)|over quota/', $words ) ) {
                return __( 'the mailbox is full', 'wordplus-sdk' );
            }
            if ( in_array( $status, array( '5.2.1', '5.2.0' ), true ) || preg_match( '/(disabled|inactive|suspended|deactivated)/', $words ) ) {
                return __( 'the mailbox is closed', 'wordplus-sdk' );
            }
            if ( 0 === strpos( $status, '5.7.' ) || preg_match( '/(spam|blocked|blacklist|rejected|refused|policy|not allowed)/', $words ) ) {
                return __( 'the mail server of the address refused it', 'wordplus-sdk' );
            }

            return __( 'it could not be delivered', 'wordplus-sdk' );
        }

        public static function automatic( array $email ): bool {
            $headers = (array) ( $email['headers'] ?? array() );
            $header  = static function ( $name ) use ( $headers ) {
                return strtolower( WordPlus_SDK_Mail_Mime::first( $headers, $name ) );
            };

            $auto = $header( 'auto-submitted' );
            if ( '' !== $auto && 'no' !== $auto ) {
                return true;
            }
            if ( '' !== $header( 'x-autoreply' ) || '' !== $header( 'x-autorespond' ) || '' !== $header( 'x-autoresponder' ) ) {
                return true;
            }
            if ( in_array( $header( 'x-auto-response-suppress' ), array( 'all', 'oof', 'autoreply' ), true ) && '' !== $header( 'x-ms-exchange-inbox-rules-loop' ) ) {
                return true;
            }
            if ( in_array( $header( 'precedence' ), array( 'auto_reply', 'bulk', 'junk' ), true ) ) {
                return true;
            }

            return 1 === preg_match( '/^(auto(matic)?[ -]?(reply|response|antwort)|out of (the )?office|abwesenheitsnotiz|réponse automatique|respuesta automática|automatisch antwoord|risposta automatica|autosvar|odpowiedź automatyczna|автоответ)\b/iu', trim( (string) ( $email['subject'] ?? '' ) ) );
        }
    }
}
