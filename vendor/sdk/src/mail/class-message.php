<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Message' ) ) {
    final class WordPlus_SDK_Mail_Message {

        const BCC = true;

        private $message;

        private $mailer = null;

        private $mime = null;

        public function __construct( array $message ) {
            $this->message = self::normalize( $message );
        }

        public static function normalize( array $message ): array {
            $list = static function ( $value ): array {
                $out = array();
                foreach ( is_array( $value ) ? $value : ( '' === (string) $value ? array() : explode( ',', (string) $value ) ) as $one ) {
                    $one = trim( (string) $one );
                    if ( '' !== $one ) {
                        $out[] = $one;
                    }
                }

                return $out;
            };
            $headers = array();
            foreach ( (array) ( $message['headers'] ?? array() ) as $name => $value ) {
                $name = trim( (string) $name );
                if ( '' !== $name && preg_match( '/^[A-Za-z0-9-]+$/', $name ) ) {
                    $headers[ $name ] = trim( str_replace( array( "\r", "\n" ), ' ', (string) $value ) );
                }
            }
            $id = trim( (string) ( $message['message_id'] ?? '' ) );
            if ( '' === $id ) {
                foreach ( $headers as $name => $value ) {
                    if ( 0 === strcasecmp( $name, 'Message-ID' ) ) {
                        $id = $value;
                    }
                }
            }

            $seen  = array();
            $once  = static function ( array $list ) use ( &$seen ): array {
                $out = array();
                foreach ( $list as $one ) {
                    $address = self::address( $one );
                    $key     = '' !== $address ? $address : strtolower( $one );
                    if ( ! isset( $seen[ $key ] ) ) {
                        $seen[ $key ] = true;
                        $out[]        = $one;
                    }
                }

                return $out;
            };
            $to  = $once( $list( $message['to'] ?? array() ) );
            $cc  = $once( $list( $message['cc'] ?? array() ) );
            $bcc = $once(
                array_values(
                    array_filter(
                        $list( $message['bcc'] ?? array() ),
                        static function ( string $one ): bool {
                            return '' !== self::address( $one );
                        }
                    )
                )
            );

            return array(
                'from'       => trim( (string) ( $message['from'] ?? '' ) ),
                'from_name'  => trim( str_replace( array( "\r", "\n" ), ' ', (string) ( $message['from_name'] ?? '' ) ) ),
                'to'         => $to,
                'cc'         => $cc,
                'bcc'        => $bcc,
                'reply_to'   => trim( (string) ( $message['reply_to'] ?? '' ) ),
                'subject'    => str_replace( array( "\r", "\n" ), ' ', (string) ( $message['subject'] ?? '' ) ),
                'html'       => (string) ( $message['html'] ?? '' ),
                'text'       => (string) ( $message['text'] ?? '' ),
                'sender'     => trim( (string) ( $message['sender'] ?? '' ) ),
                'headers'    => $headers,
                'message_id' => $id,
            );
        }

        public function get( string $key ) {
            return $this->message[ $key ] ?? null;
        }

        public function fields(): array {
            return $this->message;
        }

        public function headers(): array {
            $out = $this->message['headers'];
            if ( '' !== $this->message['message_id'] ) {
                foreach ( array_keys( $out ) as $name ) {
                    if ( 0 === strcasecmp( $name, 'Message-ID' ) ) {
                        unset( $out[ $name ] );
                    }
                }
                $out = array( 'Message-ID' => $this->message['message_id'] ) + $out;
            }

            return $out;
        }

        public function recipients(): array {
            $out = array();
            foreach ( array_merge( $this->message['to'], $this->message['cc'], $this->message['bcc'] ) as $one ) {
                $address = self::address( $one );
                if ( '' !== $address ) {
                    $out[] = $address;
                }
            }

            return array_values( array_unique( $out ) );
        }

        public function blind(): array {
            $out = array();
            foreach ( $this->message['bcc'] as $one ) {
                $address = self::address( $one );
                if ( '' !== $address ) {
                    $out[] = $address;
                }
            }

            return array_values( array_unique( $out ) );
        }

        public static function address( string $one ): string {
            if ( preg_match( '/<([^<>]+)>\s*$/', $one, $m ) ) {
                $one = $m[1];
            }
            $one = strtolower( trim( $one ) );

            return is_email( $one ) ? $one : '';
        }

        public static function name( string $one ): string {
            return preg_match( '/^\s*"?([^"<]*?)"?\s*<[^<>]+>\s*$/', $one, $m ) ? trim( $m[1] ) : '';
        }

        public function envelope_sender(): string {
            $sender = self::address( $this->message['sender'] );

            return '' !== $sender ? $sender : self::address( $this->message['from'] );
        }

        public static function load(): bool {
            if ( ! class_exists( '\PHPMailer\PHPMailer\PHPMailer' ) && defined( 'ABSPATH' ) && defined( 'WPINC' ) ) {
                $dir = ABSPATH . WPINC . '/PHPMailer/';
                if ( is_readable( $dir . 'PHPMailer.php' ) ) {
                    require_once $dir . 'PHPMailer.php';
                    require_once $dir . 'SMTP.php';
                    require_once $dir . 'Exception.php';
                }
            }

            return class_exists( '\PHPMailer\PHPMailer\PHPMailer' );
        }

        public function mailer() {
            if ( null !== $this->mailer ) {
                return $this->mailer;
            }
            if ( ! self::load() ) {
                throw new RuntimeException( 'PHPMailer is not there' );
            }

            $mail             = new \PHPMailer\PHPMailer\PHPMailer( true );
            $mail->CharSet    = 'UTF-8';
            $mail->XMailer    = ' ';
            $mail->Encoding   = '8bit';
            $mail->Subject    = $this->message['subject'];
            $mail->MessageID  = $this->message['message_id'];
            $mail->isHTML( '' !== $this->message['html'] );
            $mail->Body       = '' !== $this->message['html'] ? $this->message['html'] : $this->message['text'];
            if ( '' !== $this->message['html'] && '' !== $this->message['text'] ) {
                $mail->AltBody = $this->message['text'];
            }

            $from = self::address( $this->message['from'] );
            $mail->setFrom( $from, $this->message['from_name'], false );
            $sender = $this->envelope_sender();
            if ( '' !== $sender ) {
                $mail->Sender = $sender;
            }
            foreach ( $this->message['to'] as $one ) {
                $mail->addAddress( self::address( $one ), self::name( $one ) );
            }
            foreach ( $this->message['cc'] as $one ) {
                $mail->addCC( self::address( $one ), self::name( $one ) );
            }
            if ( '' !== $this->message['reply_to'] ) {
                $mail->addReplyTo( self::address( $this->message['reply_to'] ), self::name( $this->message['reply_to'] ) );
            }
            foreach ( $this->message['headers'] as $name => $value ) {
                if ( 0 === strcasecmp( $name, 'Message-ID' ) ) {
                    continue;
                }
                $mail->addCustomHeader( $name, $value );
            }

            $this->mailer = $mail;

            return $mail;
        }

        public function mime(): string {
            if ( null === $this->mime ) {
                $mail = $this->mailer();
                $mail->preSend();
                $this->mime = (string) $mail->getSentMIMEMessage();
            }

            return $this->mime;
        }
    }
}
