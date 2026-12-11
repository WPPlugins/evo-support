<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Sender_Smtp' ) ) {
    final class WordPlus_SDK_Mail_Sender_Smtp extends WordPlus_SDK_Mail_Sender {

        private $refusal = '';

        public function via(): string {
            return 'smtp';
        }

        private function mailer( WordPlus_SDK_Mail_Message $message ) {
            $mail = $message->mailer();
            $this->connect_on( $mail, (string) $message->envelope_sender() );
            foreach ( $message->blind() as $one ) {
                $mail->addBCC( $one );
            }

            if ( false !== strpos( (string) ( $this->service['host'] ?? '' ), 'postmarkapp.com' ) ) {
                $mail->addCustomHeader( 'X-PM-KeepID', 'true' );
            }

            return $mail;
        }

        private function connect_on( $mail, string $from ): void {
            $host   = (string) ( $this->service['host'] ?? '' );
            $port   = (int) ( $this->service['port'] ?? 0 );
            $secure = 'ssl' === ( $this->service['secure'] ?? '' ) ? 'ssl' : 'tls';
            $user   = (string) ( $this->service['user'] ?? '' );

            $mail->isSMTP();
            $mail->Host          = $host;
            $mail->Port          = $port > 0 ? $port : ( 'ssl' === $secure ? 465 : 587 );
            $mail->SMTPAuth      = true;
            $mail->Username      = '' !== $user ? $user : $from;
            $mail->Password      = $this->secret;
            $mail->Timeout       = self::TIMEOUT;
            $mail->SMTPKeepAlive = false;
            $mail->SMTPSecure    = $secure;
            $mail->SMTPAutoTLS   = true;
            $mail->Hostname      = WordPlus_SDK_Mail_Account::host();

            $this->refusal = '';
            $refusal       = &$this->refusal;
            $mail->SMTPDebug   = 2;
            $mail->Debugoutput = static function ( $line ) use ( &$refusal ) {
                $line = trim( (string) $line );
                if ( preg_match( '/^SERVER -> CLIENT: ([45]\d\d[ -].*)$/', $line, $m ) ) {
                    $refusal = $m[1];
                }
            };

            $bundle = defined( 'ABSPATH' ) && defined( 'WPINC' ) ? ABSPATH . WPINC . '/certificates/ca-bundle.crt' : '';
            $mail->SMTPOptions = array(
                'ssl' => array_filter(
                    array(
                        'verify_peer'       => true,
                        'verify_peer_name'  => true,
                        'allow_self_signed' => false,
                        'cafile'            => '' !== $bundle && is_readable( $bundle ) ? $bundle : null,
                    ),
                    static function ( $value ) {
                        return null !== $value;
                    }
                ),
            );

            if ( in_array( $host, array( '127.0.0.1', 'localhost' ), true ) && apply_filters( 'wordplus_mail_smtp_plain', false, $host ) ) {
                $mail->SMTPSecure  = '';
                $mail->SMTPAutoTLS = false;
            }
        }

        public function send( array $message ): array {
            if ( '' === (string) ( $this->service['host'] ?? '' ) ) {
                return self::result( false, __( 'The SMTP server is not set.', 'wordplus-sdk' ), 'connect' );
            }

            try {
                $email = new WordPlus_SDK_Mail_Message( $message );
                $mail  = $this->mailer( $email );
                $mail->send();
                $id = $mail->getSMTPInstance()->getLastTransactionID();

                return self::result( true, '', '', is_string( $id ) ? self::id_of( $id ) : '' );
            } catch ( Throwable $error ) {
                $smtp = isset( $mail ) ? $mail->getSMTPInstance()->getError() : array();

                return $this->failure( $error->getMessage(), $smtp, isset( $mail ) ? (string) $mail->ErrorInfo : '' );
            }
        }

        private static function id_of( string $id ): string {
            $id = trim( $id );

            return '' === $id ? '' : substr( $id, 0, 250 );
        }

        public function check(): array {
            if ( '' === (string) ( $this->service['host'] ?? '' ) ) {
                return array(
                    'ok'    => false,
                    'kind'  => 'connect',
                    'error' => __( 'The SMTP server is not set.', 'wordplus-sdk' ),
                    'facts' => array(),
                );
            }

            try {
                if ( ! WordPlus_SDK_Mail_Message::load() ) {
                    throw new RuntimeException( 'PHPMailer is not there' );
                }
                $mail = new \PHPMailer\PHPMailer\PHPMailer( true );
                $this->connect_on( $mail, (string) ( $this->service['from'] ?? '' ) );
                $mail->smtpConnect();
                $mail->smtpClose();

                return array(
                    'ok'    => true,
                    'kind'  => '',
                    'error' => '',
                    'facts' => array(
                        'host'   => $mail->Host,
                        'port'   => (int) $mail->Port,
                        'secure' => (string) $mail->SMTPSecure,
                    ),
                );
            } catch ( Throwable $error ) {
                $failed = $this->failure( $error->getMessage(), isset( $mail ) ? $mail->getSMTPInstance()->getError() : array(), isset( $mail ) ? (string) $mail->ErrorInfo : '' );

                return array(
                    'ok'    => false,
                    'kind'  => $failed['kind'],
                    'error' => $failed['error'],
                    'facts' => array(),
                );
            }
        }

        private function failure( string $message, array $smtp, string $info ): array {
            $code   = (int) ( $smtp['smtp_code'] ?? 0 );
            $code = $code >= 200 && $code < 600 ? $code : 0;
            $ex     = (string) ( $smtp['smtp_code_ex'] ?? '' );
            $detail = trim( (string) ( $smtp['detail'] ?? '' ) );
            if ( '' !== $this->refusal && preg_match( '/^([45]\d\d)[ -](?:([245]\.\d{1,3}\.\d{1,3})\s*)?(.*)$/', $this->refusal, $m ) ) {
                $code   = (int) $m[1];
                $ex     = (string) $m[2];
                $detail = trim( (string) $m[3] );
            }
            $words = $message . ' ' . $info . ' ' . $detail;

            $host = (string) ( $this->service['host'] ?? '' );
            $kind = self::kind( $code, $ex, $words );

            switch ( $kind ) {
                case 'auth':
                    /* translators: %s: the server */
                    $error = sprintf( __( '%s refused the user name or the password.', 'wordplus-sdk' ), $host );
                    break;
                case 'domain':
                    /* translators: %s: the server */
                    $error = sprintf( __( '%s does not let this address send. Verify its domain there.', 'wordplus-sdk' ), $host );
                    break;
                case 'quota':
                    /* translators: %s: the server */
                    $error = sprintf( __( '%s says a limit of sending is reached for now.', 'wordplus-sdk' ), $host );
                    break;
                case 'connect':
                    /* translators: %s: the server */
                    $error = sprintf( __( 'This site could not reach %s.', 'wordplus-sdk' ), $host );
                    break;
                default:
                    /* translators: %s: the server */
                    $error = sprintf( __( '%s refused the email.', 'wordplus-sdk' ), $host );
            }
            if ( '' !== $detail ) {
                $error .= ' ' . substr( sanitize_text_field( $detail ), 0, 200 );
            }

            return self::result( false, $error, $kind );
        }

        public static function kind( int $code, string $ex, string $words ): string {
            if ( in_array( $code, array( 530, 534, 535, 538 ), true ) || 0 === strpos( $ex, '5.7.8' ) || ( 0 === $code && false !== stripos( $words, 'authenticate' ) ) ) {
                return 'auth';
            }
            if ( 0 === $code ) {
                return preg_match( '/invalid address|you must provide at least one recipient/i', $words ) ? 'refused' : 'connect';
            }
            if ( 554 === $code || ( 550 === $code && 0 === strpos( $ex, '5.7' ) ) || 553 === $code ) {
                return 'domain';
            }
            if ( in_array( $code, array( 452, 451, 454 ), true ) && preg_match( '/limit|quota|rate|too many|throttl/i', $words ) ) {
                return 'quota';
            }
            if ( 421 === $code || ( $code >= 400 && $code < 500 ) ) {
                return preg_match( '/limit|quota|rate|too many|throttl/i', $words ) ? 'quota' : 'connect';
            }

            return 'refused';
        }
    }
}
