<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Sender_Ses' ) ) {
    final class WordPlus_SDK_Mail_Sender_Ses extends WordPlus_SDK_Mail_Sender {

        public function via(): string {
            return 'ses';
        }

        public function send( array $message ): array {
            try {
                $email = new WordPlus_SDK_Mail_Message( $message );
                $mime  = $email->mime();
            } catch ( Throwable $error ) {
                return self::result( false, $error->getMessage(), 'refused' );
            }

            $body = array(
                'FromEmailAddress' => WordPlus_SDK_Mail_Message::address( (string) $email->get( 'from' ) ),
                'Destination'      => array( 'ToAddresses' => $email->recipients() ),
                'Content'          => array( 'Raw' => array( 'Data' => base64_encode( $mime ) ) ),
            );
            $sender = $email->envelope_sender();
            if ( '' !== $sender && $sender !== $body['FromEmailAddress'] ) {
                $body['FeedbackForwardingEmailAddress'] = $sender;
            }

            $answer = WordPlus_SDK_Mail_Aws::ses( $this->service, $this->secret, 'POST', '/v2/email/outbound-emails', $body );
            if ( is_wp_error( $answer ) ) {
                return self::result( false, $this->words( 'connect', $answer->get_error_message() ), 'connect' );
            }
            if ( 200 === $answer['status'] && ! empty( $answer['json']['MessageId'] ) ) {
                return self::result( true, '', '', (string) $answer['json']['MessageId'] );
            }

            $kind = self::kind( $answer );

            return self::result( false, $this->words( $kind, self::said( $answer ) ), $kind );
        }

        private static function said( array $answer ): string {
            $json = (array) $answer['json'];

            return substr( sanitize_text_field( (string) ( $json['message'] ?? $json['Message'] ?? '' ) ), 0, 200 );
        }

        public static function code( array $answer ): string {
            $headers = (array) $answer['headers'];
            $code    = '';
            foreach ( $headers as $name => $value ) {
                if ( 'x-amzn-errortype' === strtolower( (string) $name ) ) {
                    $code = (string) ( is_array( $value ) ? reset( $value ) : $value );
                }
            }
            if ( '' === $code ) {
                $json = (array) $answer['json'];
                $code = (string) ( $json['__type'] ?? $json['code'] ?? $json['Code'] ?? '' );
            }
            $code = (string) preg_replace( '/[:#].*$/', '', (string) preg_replace( '/^.*#/', '', $code ) );

            return trim( $code );
        }

        public static function kind( array $answer ): string {
            $code   = self::code( $answer );
            $status = (int) $answer['status'];

            if ( in_array( $code, array( 'InvalidClientTokenId', 'SignatureDoesNotMatch', 'AccessDeniedException', 'AccessDenied', 'UnrecognizedClientException', 'ExpiredTokenException', 'IncompleteSignature', 'MissingAuthenticationToken' ), true ) || in_array( $status, array( 401, 403 ), true ) ) {
                return 'auth';
            }
            if ( in_array( $code, array( 'MessageRejected', 'MailFromDomainNotVerifiedException', 'NotFoundException', 'AccountSuspendedException' ), true ) ) {
                return 'domain';
            }
            if ( in_array( $code, array( 'Throttling', 'ThrottlingException', 'TooManyRequestsException', 'LimitExceededException', 'LimitExceeded', 'SendingPausedException', 'SendingPaused' ), true ) || 429 === $status ) {
                return 'quota';
            }
            if ( $status >= 500 || 0 === $status ) {
                return 'connect';
            }

            return 'refused';
        }

        private function words( string $kind, string $said ): string {
            switch ( $kind ) {
                case 'auth':
                    $words = __( 'Amazon SES refused the key. It may have been removed in AWS, or lacks the permission to send.', 'wordplus-sdk' );
                    break;
                case 'domain':
                    $words = __( 'Amazon SES does not let this address send. Verify its domain or address in this account and region.', 'wordplus-sdk' );
                    break;
                case 'quota':
                    $words = __( 'Amazon SES says the sending limit of this account is reached for now.', 'wordplus-sdk' );
                    break;
                case 'connect':
                    $words = __( 'This site could not reach Amazon SES.', 'wordplus-sdk' );
                    break;
                default:
                    $words = __( 'Amazon SES refused the email.', 'wordplus-sdk' );
            }

            return '' !== $said ? $words . ' ' . $said : $words;
        }

        public function check(): array {
            $account = WordPlus_SDK_Mail_Aws::ses( $this->service, $this->secret, 'GET', '/v2/email/account' );
            if ( is_wp_error( $account ) || 200 !== $account['status'] ) {
                $kind = is_wp_error( $account ) ? 'connect' : self::kind( $account );

                return array(
                    'ok'    => false,
                    'kind'  => $kind,
                    'error' => $this->words( $kind, is_wp_error( $account ) ? $account->get_error_message() : self::said( $account ) ),
                    'facts' => array(),
                );
            }

            $json  = (array) $account['json'];
            $facts = array(
                'region'  => (string) ( $this->service['region'] ?? '' ),
                'sandbox' => empty( $json['ProductionAccessEnabled'] ),
                'max24'   => (int) ( $json['SendQuota']['Max24HourSend'] ?? 0 ),
                'paused'  => isset( $json['SendingEnabled'] ) && ! $json['SendingEnabled'],
                'domains' => array(),
            );

            $list = WordPlus_SDK_Mail_Aws::ses( $this->service, $this->secret, 'GET', '/v2/email/identities?PageSize=100' );
            $want = strtolower( (string) substr( (string) strrchr( (string) ( $this->service['from'] ?? '' ), '@' ), 1 ) );
            if ( ! is_wp_error( $list ) && 200 === $list['status'] ) {
                foreach ( (array) ( $list['json']['EmailIdentities'] ?? array() ) as $identity ) {
                    if ( 'DOMAIN' !== ( $identity['IdentityType'] ?? '' ) ) {
                        continue;
                    }
                    $facts['domains'][] = array(
                        'name'     => strtolower( (string) ( $identity['IdentityName'] ?? '' ) ),
                        'verified' => ! empty( $identity['SendingEnabled'] ) && 'SUCCESS' === ( $identity['VerificationStatus'] ?? 'SUCCESS' ),
                        'dkim'     => null,
                    );
                }
            }

            if ( '' !== $want ) {
                $one = WordPlus_SDK_Mail_Aws::ses( $this->service, $this->secret, 'GET', '/v2/email/identities/' . rawurlencode( $want ) );
                if ( ! is_wp_error( $one ) && 200 === $one['status'] ) {
                    $found = array(
                        'name'     => $want,
                        'verified' => ! empty( $one['json']['VerifiedForSendingStatus'] ),
                        'dkim'     => 'SUCCESS' === ( $one['json']['DkimAttributes']['Status'] ?? '' ),
                    );
                    $facts['domains'] = array_values(
                        array_filter(
                            $facts['domains'],
                            static function ( $domain ) use ( $want ) {
                                return $domain['name'] !== $want;
                            }
                        )
                    );
                    array_unshift( $facts['domains'], $found );
                } elseif ( ! is_wp_error( $one ) && 404 === $one['status'] ) {
                    array_unshift(
                        $facts['domains'],
                        array(
                            'name'     => $want,
                            'verified' => false,
                            'dkim'     => false,
                        )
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
