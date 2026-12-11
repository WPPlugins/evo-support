<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Sender_Site' ) ) {
    final class WordPlus_SDK_Mail_Sender_Site extends WordPlus_SDK_Mail_Sender {

        const PLUGINS = array(
            'wp-mail-smtp/wp_mail_smtp.php'         => 'WP Mail SMTP',
            'wp-mail-smtp-pro/wp_mail_smtp.php'     => 'WP Mail SMTP',
            'fluent-smtp/fluent-smtp.php'           => 'FluentSMTP',
            'post-smtp/postman-smtp.php'            => 'Post SMTP',
            'easy-wp-smtp/easy-wp-smtp.php'         => 'Easy WP SMTP',
            'wp-ses/wp-ses.php'                     => 'WP Offload SES',
            'wp-offload-ses/wp-offload-ses.php'     => 'WP Offload SES',
        );

        public function via(): string {
            return 'site';
        }

        public function send( array $message ): array {
            $id      = (string) ( $message['message_id'] ?? '' );
            $text    = (string) ( $message['text'] ?? '' );
            $sender  = (string) ( $message['sender'] ?? '' );
            $headers = array( 'Content-Type: text/html; charset=UTF-8' );

            foreach ( (array) ( $message['headers'] ?? array() ) as $name => $value ) {
                $headers[] = $name . ': ' . $value;
            }
            if ( '' !== $id && ! self::has_header( (array) ( $message['headers'] ?? array() ), 'Message-ID' ) ) {
                array_splice( $headers, 1, 0, array( 'Message-ID: ' . $id ) );
            }

            $cc = array_values( array_filter( array_map( 'strval', (array) ( $message['cc'] ?? array() ) ), 'is_email' ) );
            if ( ! empty( $cc ) ) {
                $headers[] = 'Cc: ' . implode( ', ', $cc );
            }
            $bcc = ( new WordPlus_SDK_Mail_Message( $message ) )->blind();
            if ( ! empty( $bcc ) ) {
                $headers[] = 'Bcc: ' . implode( ', ', $bcc );
            }
            if ( ! empty( $message['reply_to'] ) ) {
                $headers[] = 'Reply-To: ' . $message['reply_to'];
            }

            $from_name = (string) ( $message['from_name'] ?? '' );
            $name      = static function ( $current ) use ( $from_name ) {
                return '' !== $from_name ? $from_name : $current;
            };
            $from      = (string) ( $message['from'] ?? '' );
            $address   = static function ( $current ) use ( $from ) {
                return '' !== $from && is_email( $from ) ? $from : $current;
            };

            $before = null;
            $init   = static function ( $phpmailer ) use ( $id, $text, $sender, &$before ) {
                $before               = array(
                    'mailer'     => $phpmailer,
                    'message_id' => $phpmailer->MessageID,
                    'sender'     => $phpmailer->Sender,
                );
                $phpmailer->MessageID = $id;
                $custom               = $phpmailer->getCustomHeaders();
                $phpmailer->clearCustomHeaders();
                foreach ( $custom as $header ) {
                    if ( 0 !== strcasecmp( trim( (string) $header[0] ), 'Message-ID' ) ) {
                        $phpmailer->addCustomHeader( $header[0], $header[1] );
                    }
                }
                if ( '' !== $text ) {
                    $phpmailer->AltBody = $text;
                }
                if ( '' !== $sender && is_email( $sender ) ) {
                    $phpmailer->Sender = $sender;
                }
            };

            $error  = '';
            $failed = static function ( $wp_error ) use ( &$error ) {
                $error = is_wp_error( $wp_error ) ? $wp_error->get_error_message() : 'wp_mail failed';
            };

            add_filter( 'wp_mail_from_name', $name, PHP_INT_MAX );
            add_filter( 'wp_mail_from', $address, PHP_INT_MAX );
            add_action( 'phpmailer_init', $init, PHP_INT_MAX );
            add_action( 'wp_mail_failed', $failed );

            $to   = (array) $message['to'];
            $sent = wp_mail( 1 === count( $to ) ? (string) reset( $to ) : $to, (string) ( $message['subject'] ?? '' ), (string) ( $message['html'] ?? '' ), $headers );

            remove_filter( 'wp_mail_from_name', $name, PHP_INT_MAX );
            remove_filter( 'wp_mail_from', $address, PHP_INT_MAX );
            remove_action( 'phpmailer_init', $init, PHP_INT_MAX );
            remove_action( 'wp_mail_failed', $failed );

            if ( is_array( $before ) ) {
                $before['mailer']->MessageID = $before['message_id'];
                $before['mailer']->Sender    = $before['sender'];
            }

            return self::result( (bool) $sent, '' !== $error ? $error : 'wp_mail failed', 'refused' );
        }

        private static function has_header( array $headers, string $name ): bool {
            foreach ( array_keys( $headers ) as $one ) {
                if ( 0 === strcasecmp( (string) $one, $name ) ) {
                    return true;
                }
            }

            return false;
        }

        public function check(): array {
            return array(
                'ok'    => true,
                'kind'  => '',
                'error' => '',
                'facts' => array( 'plugin' => self::plugin() ),
            );
        }

        public static function plugin(): string {
            if ( ! function_exists( 'is_plugin_active' ) && defined( 'ABSPATH' ) && is_readable( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            if ( ! function_exists( 'is_plugin_active' ) ) {
                return '';
            }
            foreach ( self::PLUGINS as $file => $name ) {
                if ( is_plugin_active( $file ) ) {
                    return $name;
                }
            }

            return '';
        }
    }
}
