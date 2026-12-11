<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Sender_Sendgrid' ) ) {
    final class WordPlus_SDK_Mail_Sender_Sendgrid extends WordPlus_SDK_Mail_Sender {

        const RESERVED = array( 'x-sg-id', 'x-sg-eid', 'received', 'dkim-signature', 'content-type', 'content-transfer-encoding', 'to', 'from', 'subject', 'reply-to', 'cc', 'bcc' );

        public function via(): string {
            return 'sendgrid';
        }

        public function host(): string {
            return 'eu' === ( $this->service['region'] ?? '' ) ? 'api.eu.sendgrid.com' : 'api.sendgrid.com';
        }

        private function headers(): array {
            return array(
                'Authorization' => 'Bearer ' . $this->secret,
                'Content-Type'  => 'application/json',
            );
        }

        private static function party( string $one ): array {
            $party = array( 'email' => WordPlus_SDK_Mail_Message::address( $one ) );
            $name  = WordPlus_SDK_Mail_Message::name( $one );
            if ( '' !== $name ) {
                $party['name'] = $name;
            }

            return $party;
        }

        public function send( array $message ): array {
            $email  = new WordPlus_SDK_Mail_Message( $message );
            $fields = $email->fields();

            $personal = array( 'to' => array_map( array( __CLASS__, 'party' ), $fields['to'] ) );
            if ( ! empty( $fields['cc'] ) ) {
                $personal['cc'] = array_map( array( __CLASS__, 'party' ), $fields['cc'] );
            }
            if ( ! empty( $fields['bcc'] ) ) {
                $personal['bcc'] = array_map( array( __CLASS__, 'party' ), $fields['bcc'] );
            }

            $headers = array();
            foreach ( $email->headers() as $name => $value ) {
                if ( ! in_array( strtolower( $name ), self::RESERVED, true ) ) {
                    $headers[ $name ] = $value;
                }
            }

            $from = array( 'email' => WordPlus_SDK_Mail_Message::address( $fields['from'] ) );
            if ( '' !== $fields['from_name'] ) {
                $from['name'] = $fields['from_name'];
            }

            $content = array();
            if ( '' !== $fields['text'] ) {
                $content[] = array(
                    'type'  => 'text/plain',
                    'value' => $fields['text'],
                );
            }
            if ( '' !== $fields['html'] ) {
                $content[] = array(
                    'type'  => 'text/html',
                    'value' => $fields['html'],
                );
            }

            $body = array(
                'personalizations' => array( $personal ),
                'from'             => $from,
                'subject'          => $fields['subject'],
                'content'          => $content,
            );
            if ( ! empty( $headers ) ) {
                $body['headers'] = $headers;
            }
            if ( '' !== $fields['reply_to'] ) {
                $body['reply_to'] = self::party( $fields['reply_to'] );
            }

            $response = wp_remote_post(
                'https://' . $this->host() . '/v3/mail/send',
                array(
                    'headers' => $this->headers(),
                    'body'    => (string) wp_json_encode( $body ),
                    'timeout' => self::TIMEOUT,
                )
            );
            if ( is_wp_error( $response ) ) {
                return self::result( false, self::words( 'connect', '' ), 'connect' );
            }

            $status = (int) wp_remote_retrieve_response_code( $response );
            if ( $status >= 200 && $status < 300 ) {
                return self::result( true, '', '', (string) wp_remote_retrieve_header( $response, 'x-message-id' ) );
            }

            $json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
            $said = is_array( $json ) ? (string) ( $json['errors'][0]['message'] ?? '' ) : '';
            $kind = self::kind( $status, $said );

            return self::result( false, self::words( $kind, $said ), $kind );
        }

        public static function kind( int $status, string $said ): string {
            if ( 403 === $status && preg_match( '/sender|from address|verified|identity/i', $said ) ) {
                return 'domain';
            }
            if ( in_array( $status, array( 401, 403 ), true ) ) {
                return 'auth';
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
                    $words = __( 'SendGrid refused the API key, or it may not send mail.', 'wordplus-sdk' );
                    break;
                case 'domain':
                    $words = __( 'SendGrid does not let this address send. Verify its sender or domain in SendGrid.', 'wordplus-sdk' );
                    break;
                case 'quota':
                    $words = __( 'SendGrid says a limit of sending is reached for now.', 'wordplus-sdk' );
                    break;
                case 'connect':
                    $words = __( 'This site could not reach SendGrid.', 'wordplus-sdk' );
                    break;
                default:
                    $words = __( 'SendGrid refused the email.', 'wordplus-sdk' );
            }
            $said = substr( sanitize_text_field( $said ), 0, 200 );

            return '' !== $said ? $words . ' ' . $said : $words;
        }

        public function check(): array {
            $response = wp_remote_get(
                'https://' . $this->host() . '/v3/scopes',
                array(
                    'headers' => $this->headers(),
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
            $scopes = is_array( $json ) ? (array) ( $json['scopes'] ?? array() ) : array();
            if ( 200 !== $status || ! in_array( 'mail.send', $scopes, true ) ) {
                $kind = 200 === $status ? 'auth' : self::kind( $status, '' );

                return array(
                    'ok'    => false,
                    'kind'  => $kind,
                    'error' => self::words( $kind, '' ),
                    'facts' => array(),
                );
            }

            $facts   = array( 'domains' => array() );
            $domains = wp_remote_get(
                'https://' . $this->host() . '/v3/whitelabel/domains',
                array(
                    'headers' => $this->headers(),
                    'timeout' => self::TIMEOUT,
                )
            );
            if ( ! is_wp_error( $domains ) && 200 === (int) wp_remote_retrieve_response_code( $domains ) ) {
                $list = json_decode( (string) wp_remote_retrieve_body( $domains ), true );
                foreach ( is_array( $list ) ? $list : array() as $one ) {
                    $facts['domains'][] = array(
                        'name'     => strtolower( (string) ( $one['domain'] ?? '' ) ),
                        'verified' => ! empty( $one['valid'] ),
                        'dkim'     => ! empty( $one['valid'] ),
                    );
                }
            }

            return array(
                'ok'    => true,
                'kind'  => '',
                'error' => '',
                'facts' => $facts,
            );
        }
    }
}
