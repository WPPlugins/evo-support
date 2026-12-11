<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Sender_Postmark' ) ) {
    final class WordPlus_SDK_Mail_Sender_Postmark extends WordPlus_SDK_Mail_Sender {

        const HOST = 'https://api.postmarkapp.com';

        public function via(): string {
            return 'postmark';
        }

        private function headers(): array {
            return array(
                'Accept'                  => 'application/json',
                'Content-Type'            => 'application/json',
                'X-Postmark-Server-Token' => $this->secret,
            );
        }

        public function send( array $message ): array {
            $email   = new WordPlus_SDK_Mail_Message( $message );
            $fields  = $email->fields();
            $from    = WordPlus_SDK_Mail_Message::address( $fields['from'] );
            $headers = array();
            foreach ( $email->headers() as $name => $value ) {
                $headers[] = array(
                    'Name'  => $name,
                    'Value' => $value,
                );
            }

            $body = array(
                'From'          => '' !== $fields['from_name'] ? self::named( $fields['from_name'], $from ) : $from,
                'To'            => implode( ', ', $fields['to'] ),
                'Subject'       => $fields['subject'],
                'Headers'       => $headers,
                'MessageStream' => '' !== (string) ( $this->service['stream'] ?? '' ) ? (string) $this->service['stream'] : 'outbound',
            );
            if ( ! empty( $fields['cc'] ) ) {
                $body['Cc'] = implode( ', ', $fields['cc'] );
            }
            if ( ! empty( $fields['bcc'] ) ) {
                $body['Bcc'] = implode( ', ', $fields['bcc'] );
            }
            if ( '' !== $fields['reply_to'] ) {
                $body['ReplyTo'] = $fields['reply_to'];
            }
            if ( '' !== $fields['html'] ) {
                $body['HtmlBody'] = $fields['html'];
            }
            if ( '' !== $fields['text'] ) {
                $body['TextBody'] = $fields['text'];
            }

            $response = wp_remote_post(
                self::HOST . '/email',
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
            $json   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
            $json   = is_array( $json ) ? $json : array();
            if ( 200 === $status && 0 === (int) ( $json['ErrorCode'] ?? 0 ) ) {
                return self::result( true, '', '', (string) ( $json['MessageID'] ?? '' ) );
            }

            $kind = self::kind( $status, (int) ( $json['ErrorCode'] ?? 0 ) );

            return self::result( false, self::words( $kind, (string) ( $json['Message'] ?? '' ) ), $kind );
        }

        private static function named( string $name, string $address ): string {
            $name = str_replace( array( '"', '\\' ), '', $name );

            return preg_match( '/[(),.:;<>@\[\]]/', $name ) ? '"' . $name . '" <' . $address . '>' : $name . ' <' . $address . '>';
        }

        public static function kind( int $status, int $code ): string {
            if ( 10 === $code || 401 === $status ) {
                return 'auth';
            }
            if ( in_array( $code, array( 400, 401, 412, 1100 ), true ) ) {
                return 'domain';
            }
            if ( in_array( $code, array( 405, 429 ), true ) || 429 === $status ) {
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
                    $words = __( 'Postmark refused the server token.', 'wordplus-sdk' );
                    break;
                case 'domain':
                    $words = __( 'Postmark does not let this address send. Confirm its sender signature or domain in Postmark.', 'wordplus-sdk' );
                    break;
                case 'quota':
                    $words = __( 'Postmark says a limit of sending is reached for now.', 'wordplus-sdk' );
                    break;
                case 'connect':
                    $words = __( 'This site could not reach Postmark.', 'wordplus-sdk' );
                    break;
                default:
                    $words = __( 'Postmark refused the email.', 'wordplus-sdk' );
            }
            $said = substr( sanitize_text_field( $said ), 0, 200 );

            return '' !== $said ? $words . ' ' . $said : $words;
        }

        public function check(): array {
            $response = wp_remote_get(
                self::HOST . '/server',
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
            $json   = is_array( $json ) ? $json : array();
            if ( 200 !== $status ) {
                $kind = self::kind( $status, (int) ( $json['ErrorCode'] ?? 0 ) );

                return array(
                    'ok'    => false,
                    'kind'  => $kind,
                    'error' => self::words( $kind, (string) ( $json['Message'] ?? '' ) ),
                    'facts' => array(),
                );
            }

            $facts = array(
                'server'  => sanitize_text_field( (string) ( $json['Name'] ?? '' ) ),
                'domains' => array(),
            );

            $signatures = wp_remote_get(
                self::HOST . '/senders?count=100&offset=0',
                array(
                    'headers' => $this->headers(),
                    'timeout' => self::TIMEOUT,
                )
            );
            if ( ! is_wp_error( $signatures ) && 200 === (int) wp_remote_retrieve_response_code( $signatures ) ) {
                $list = json_decode( (string) wp_remote_retrieve_body( $signatures ), true );
                foreach ( is_array( $list ) ? (array) ( $list['SenderSignatures'] ?? array() ) : array() as $one ) {
                    $facts['domains'][] = array(
                        'name'     => strtolower( (string) ( $one['Domain'] ?? '' ) ),
                        'verified' => ! empty( $one['Confirmed'] ),
                        'dkim'     => ! empty( $one['DKIMVerified'] ),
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
