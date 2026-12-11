<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Sender_Mailgun' ) ) {
    final class WordPlus_SDK_Mail_Sender_Mailgun extends WordPlus_SDK_Mail_Sender {

        public function via(): string {
            return 'mailgun';
        }

        public function host(): string {
            return 'eu' === ( $this->service['region'] ?? '' ) ? 'api.eu.mailgun.net' : 'api.mailgun.net';
        }

        private function auth(): array {
            return array( 'Authorization' => 'Basic ' . base64_encode( 'api:' . $this->secret ) );
        }

        public function send( array $message ): array {
            $domain = (string) ( $this->service['domain'] ?? '' );
            if ( '' === $domain ) {
                return self::result( false, __( 'The sending domain of Mailgun is not set.', 'wordplus-sdk' ), 'domain' );
            }

            try {
                $email = new WordPlus_SDK_Mail_Message( $message );
                $mime  = $email->mime();
            } catch ( Throwable $error ) {
                return self::result( false, $error->getMessage(), 'refused' );
            }

            $boundary = 'wplus' . md5( $mime . microtime() );
            $body     = '';
            foreach ( $email->recipients() as $to ) {
                $body .= '--' . $boundary . "\r\nContent-Disposition: form-data; name=\"to\"\r\n\r\n" . $to . "\r\n";
            }
            $body .= '--' . $boundary . "\r\nContent-Disposition: form-data; name=\"message\"; filename=\"message.mime\"\r\nContent-Type: message/rfc822\r\n\r\n" . $mime . "\r\n";
            $body .= '--' . $boundary . "--\r\n";

            $response = wp_remote_post(
                'https://' . $this->host() . '/v3/' . rawurlencode( $domain ) . '/messages.mime',
                array(
                    'headers' => $this->auth() + array( 'Content-Type' => 'multipart/form-data; boundary=' . $boundary ),
                    'body'    => $body,
                    'timeout' => self::TIMEOUT,
                )
            );
            if ( is_wp_error( $response ) ) {
                return self::result( false, __( 'This site could not reach Mailgun.', 'wordplus-sdk' ), 'connect' );
            }

            $status = (int) wp_remote_retrieve_response_code( $response );
            $json   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
            $json   = is_array( $json ) ? $json : array();
            if ( 200 === $status ) {
                return self::result( true, '', '', (string) ( $json['id'] ?? '' ) );
            }

            $kind = self::kind( $status, (string) ( $json['message'] ?? '' ) );

            return self::result( false, self::words( $kind, (string) ( $json['message'] ?? '' ) ), $kind );
        }

        public static function kind( int $status, string $said ): string {
            if ( 401 === $status ) {
                return 'auth';
            }
            if ( 403 === $status || 404 === $status || preg_match( '/domain|not allowed|unverified|sandbox|authorized recipients/i', $said ) ) {
                return 'domain';
            }
            if ( 429 === $status ) {
                return 'quota';
            }
            if ( $status >= 500 || 0 === $status ) {
                return 'connect';
            }

            return 'refused';
        }

        private static function words( string $kind, string $said ): string {
            switch ( $kind ) {
                case 'auth':
                    $words = __( 'Mailgun refused the API key.', 'wordplus-sdk' );
                    break;
                case 'domain':
                    $words = __( 'Mailgun does not let this address send. Check the sending domain in Mailgun.', 'wordplus-sdk' );
                    break;
                case 'quota':
                    $words = __( 'Mailgun says the sending limit of this account is reached for now.', 'wordplus-sdk' );
                    break;
                case 'connect':
                    $words = __( 'This site could not reach Mailgun.', 'wordplus-sdk' );
                    break;
                default:
                    $words = __( 'Mailgun refused the email.', 'wordplus-sdk' );
            }
            $said = substr( sanitize_text_field( $said ), 0, 200 );

            return '' !== $said ? $words . ' ' . $said : $words;
        }

        public function check(): array {
            $domain   = (string) ( $this->service['domain'] ?? '' );
            $response = wp_remote_get(
                'https://' . $this->host() . '/v4/domains/' . rawurlencode( $domain ),
                array(
                    'headers' => $this->auth(),
                    'timeout' => self::TIMEOUT,
                )
            );
            if ( is_wp_error( $response ) ) {
                return array(
                    'ok'    => false,
                    'kind'  => 'connect',
                    'error' => self::words( 'connect', '' ),
                    'facts' => array(),
                );
            }

            $status = (int) wp_remote_retrieve_response_code( $response );
            $json   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
            $json   = is_array( $json ) ? $json : array();
            if ( 200 !== $status ) {
                $kind = 404 === $status ? 'domain' : self::kind( $status, (string) ( $json['message'] ?? '' ) );

                return array(
                    'ok'    => false,
                    'kind'  => $kind,
                    'error' => self::words( $kind, (string) ( $json['message'] ?? '' ) ),
                    'facts' => array(),
                );
            }

            $dkim = null;
            foreach ( (array) ( $json['sending_dns_records'] ?? array() ) as $record ) {
                if ( false !== stripos( (string) ( $record['name'] ?? '' ), '_domainkey' ) ) {
                    $dkim = 'valid' === ( $record['valid'] ?? '' );
                }
            }

            return array(
                'ok'    => true,
                'kind'  => '',
                'error' => '',
                'facts' => array(
                    'domains' => array(
                        array(
                            'name'     => strtolower( $domain ),
                            'verified' => 'active' === ( $json['domain']['state'] ?? '' ),
                            'dkim'     => $dkim,
                        ),
                    ),
                ),
            );
        }
    }
}
