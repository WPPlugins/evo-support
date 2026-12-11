<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Events' ) ) {
    final class WordPlus_SDK_Mail_Events {

        const POSTMARK_HARD = array( 'HardBounce', 'BadEmailAddress', 'ManuallyDeactivated', 'SpamNotification', 'Blocked' );

        private $account;

        public function __construct( $account ) {
            $this->account = $account;
        }

        public static function is_event( string $kind, $json ): bool {
            if ( ! is_array( $json ) || empty( $json ) ) {
                return false;
            }

            switch ( $kind ) {
                case 'mailgun':
                    return isset( $json['event-data'] ) && is_array( $json['event-data'] );
                case 'postmark':
                    return isset( $json['RecordType'] ) && 'Inbound' !== $json['RecordType'];
                case 'sendgrid':
                    $first = $json[0] ?? null;
                    return is_array( $first ) && isset( $first['event'] );
                case 'sparkpost':
                    $first = $json[0] ?? null;
                    $msys  = is_array( $first ) && is_array( $first['msys'] ?? null ) ? $first['msys'] : array();
                    return isset( $msys['message_event'] ) || isset( $msys['track_event'] );
            }

            return false;
        }

        public function take( string $kind, array $json ): string {
            switch ( $kind ) {
                case 'mailgun':
                    $events = array( self::mailgun( (array) $json['event-data'] ) );
                    break;
                case 'postmark':
                    $events = array( self::postmark( $json ) );
                    break;
                case 'sendgrid':
                    $events = array_map( array( __CLASS__, 'sendgrid' ), array_values( array_filter( $json, 'is_array' ) ) );
                    break;
                case 'sparkpost':
                    $events = array_map( array( __CLASS__, 'sparkpost' ), array_values( array_filter( $json, 'is_array' ) ) );
                    break;
                default:
                    $events = array();
            }

            $found = '';
            foreach ( $events as $event ) {
                if ( null !== $event && $this->apply( $event ) ) {
                    $found = 'bounce' === $found || self::is_bounce( $event ) ? 'bounce' : 'event';
                }
            }

            return '' !== $found ? $found : 'other';
        }

        public function take_ses( array $notice, string $id ): string {
            $event = self::ses( $notice, $id );
            if ( null === $event ) {
                return '';
            }

            if ( ! $this->apply( $event ) ) {
                return 'other';
            }

            return self::is_bounce( $event ) ? 'bounce' : 'event';
        }

        private static function is_bounce( array $event ): bool {
            return 'bounced' === $event['status'] || ( '' === $event['status'] && '' !== $event['mid'] );
        }

        public static function event( string $status, array $ids, array $remote, string $recipient = '', string $error = '', string $code = '', string $mid = '', array $tags = array() ): array {
            $brackets = static function ( $id ) {
                $id = trim( (string) $id );
                return '' === $id || '<' === $id[0] ? $id : '<' . $id . '>';
            };

            return array(
                'status'    => $status,
                'ids'       => array_values( array_filter( array_map( $brackets, $ids ) ) ),
                'remote'    => array_values( array_filter( array_map( 'strval', $remote ) ) ),
                'recipient' => strtolower( trim( $recipient ) ),
                'error'     => trim( $error ),
                'code'      => $code,
                'mid'       => $mid,
                'tags'      => array_values( array_filter( array_map( 'strtolower', array_map( 'strval', $tags ) ) ) ),
            );
        }

        public static function mailgun( array $data ): ?array {
            $headers = (array) ( $data['message']['headers'] ?? array() );
            $words   = trim( (string) ( $data['delivery-status']['message'] ?? '' ) . ' ' . (string) ( $data['delivery-status']['description'] ?? '' ) );
            $ids     = array( (string) ( $headers['message-id'] ?? '' ) );
            $mid     = '<' . preg_replace( '/[^A-Za-z0-9.-]/', '', (string) ( $data['id'] ?? wp_generate_password( 16, false ) ) ) . '@mailgun.event>';
            $who     = (string) ( $data['recipient'] ?? '' );

            switch ( (string) ( $data['event'] ?? '' ) ) {
                case 'delivered':
                    return self::event( 'delivered', $ids, $ids, $who );
                case 'opened':
                    return self::event( 'opened', $ids, $ids, $who );
                case 'complained':
                    return self::event( 'complained', $ids, $ids, $who );
                case 'failed':
                    if ( 'permanent' !== ( $data['severity'] ?? '' ) ) {
                        return self::event( '', $ids, $ids, $who, $words, '4.0.0', $mid );
                    }
                    $code = preg_match( '/\b5\.\d{1,3}\.\d{1,3}\b/', $words, $m ) ? $m[0] : '5.0.0';
                    return self::event( 'bounced', $ids, $ids, $who, $words, $code, $mid );
            }

            return null;
        }

        public static function postmark( array $json ): ?array {
            $remote = array( (string) ( $json['MessageID'] ?? '' ) );
            $who    = (string) ( $json['Recipient'] ?? $json['Email'] ?? '' );

            switch ( (string) ( $json['RecordType'] ?? '' ) ) {
                case 'Delivery':
                    return self::event( 'delivered', array(), $remote, $who );
                case 'Open':
                    return self::event( 'opened', array(), $remote, $who );
                case 'SpamComplaint':
                    return self::event( 'complained', array(), $remote, $who );
                case 'Bounce':
                    $words = trim( (string) ( $json['Description'] ?? '' ) . ' ' . (string) ( $json['Details'] ?? '' ) );
                    $mid   = '<' . preg_replace( '/[^A-Za-z0-9.-]/', '', (string) ( $json['ID'] ?? $json['MessageID'] ?? '' ) ) . '@postmark.bounce>';
                    if ( ! in_array( (string) ( $json['Type'] ?? '' ), self::POSTMARK_HARD, true ) ) {
                        return self::event( '', array(), $remote, $who, $words, '4.0.0', $mid );
                    }
                    return self::event( 'bounced', array(), $remote, $who, $words, '5.0.0', $mid );
            }

            return null;
        }

        public static function sendgrid( array $item ): ?array {
            $sg     = (string) ( $item['sg_message_id'] ?? '' );
            $dot    = strpos( $sg, '.' );
            $remote = array( $sg, false === $dot ? '' : substr( $sg, 0, $dot ) );
            $ids    = array( (string) ( $item['smtp-id'] ?? '' ) );
            $who    = (string) ( $item['email'] ?? '' );
            $words  = trim( (string) ( $item['reason'] ?? '' ) . ' ' . (string) ( $item['response'] ?? '' ) );
            $mid    = '<' . preg_replace( '/[^A-Za-z0-9.-]/', '', (string) ( $item['sg_event_id'] ?? $sg ) ) . '@sendgrid.event>';

            switch ( (string) ( $item['event'] ?? '' ) ) {
                case 'delivered':
                    return self::event( 'delivered', $ids, $remote, $who );
                case 'open':
                    return self::event( 'opened', $ids, $remote, $who );
                case 'spamreport':
                    return self::event( 'complained', $ids, $remote, $who );
                case 'dropped':
                    return self::event( 'failed', $ids, $remote, $who, $words );
                case 'bounce':
                    $code = preg_match( '/\b5\.\d{1,3}\.\d{1,3}\b/', (string) ( $item['status'] ?? '' ) . ' ' . $words, $m ) ? $m[0] : '5.0.0';
                    return self::event( 'bounced', $ids, $remote, $who, $words, $code, $mid );
            }

            return null;
        }

        public static function sparkpost( array $item ): ?array {
            $msys  = (array) ( $item['msys'] ?? array() );
            $event = (array) ( $msys['message_event'] ?? $msys['track_event'] ?? array() );
            if ( empty( $event ) ) {
                return null;
            }

            $remote = array( (string) ( $event['message_id'] ?? '' ) );
            $who    = (string) ( $event['rcpt_to'] ?? '' );
            $words  = (string) ( $event['raw_reason'] ?? $event['reason'] ?? '' );
            $mid    = '<' . preg_replace( '/[^A-Za-z0-9.-]/', '', (string) ( $event['event_id'] ?? '' ) ) . '@sparkpost.event>';

            switch ( (string) ( $event['type'] ?? '' ) ) {
                case 'delivery':
                    return self::event( 'delivered', array(), $remote, $who );
                case 'open':
                case 'initial_open':
                    return self::event( 'opened', array(), $remote, $who );
                case 'spam_complaint':
                    return self::event( 'complained', array(), $remote, $who );
                case 'policy_rejection':
                case 'generation_rejection':
                    return self::event( 'failed', array(), $remote, $who, $words );
                case 'bounce':
                case 'out_of_band':
                    $code = preg_match( '/\b5\.\d{1,3}\.\d{1,3}\b/', $words, $m ) ? $m[0] : '5.0.0';
                    return self::event( 'bounced', array(), $remote, $who, $words, $code, $mid );
            }

            return null;
        }

        public static function ses( array $notice, string $id ): ?array {
            $kind = (string) ( $notice['notificationType'] ?? $notice['eventType'] ?? '' );
            if ( ! in_array( $kind, array( 'Delivery', 'Bounce', 'Complaint', 'Open', 'Reject', 'Send', 'DeliveryDelay' ), true ) ) {
                return null;
            }

            $mail   = (array) ( $notice['mail'] ?? array() );
            $remote = array( (string) ( $mail['messageId'] ?? '' ) );
            $ids    = WordPlus_SDK_Mail_Mime::ids( (string) ( $mail['commonHeaders']['messageId'] ?? '' ) );
            $tags   = array();
            foreach ( (array) ( $mail['headers'] ?? array() ) as $header ) {
                $name = strtolower( (string) ( $header['name'] ?? '' ) );
                if ( 'message-id' === $name ) {
                    $ids = array_merge( $ids, WordPlus_SDK_Mail_Mime::ids( (string) ( $header['value'] ?? '' ) ) );
                } elseif ( 0 === strpos( $name, 'x-wordplus-' ) ) {
                    $tags[] = trim( (string) ( $header['value'] ?? '' ) );
                }
            }
            $who = (string) ( ( (array) ( $mail['destination'] ?? array() ) )[0] ?? '' );
            $mid = '<' . preg_replace( '/[^A-Za-z0-9.-]/', '', $id ) . '@ses.event>';

            switch ( $kind ) {
                case 'Delivery':
                    return self::event( 'delivered', $ids, $remote, $who, '', '', '', $tags );
                case 'Open':
                    return self::event( 'opened', $ids, $remote, $who, '', '', '', $tags );
                case 'Complaint':
                    $first = (array) ( $notice['complaint']['complainedRecipients'][0] ?? array() );
                    return self::event( 'complained', $ids, $remote, (string) ( $first['emailAddress'] ?? $who ), '', '', '', $tags );
                case 'Reject':
                    return self::event( 'failed', $ids, $remote, $who, (string) ( $notice['reject']['reason'] ?? '' ), '', '', $tags );
                case 'Bounce':
                    $bounce    = (array) ( $notice['bounce'] ?? array() );
                    $recipient = (array) ( $bounce['bouncedRecipients'][0] ?? array() );
                    $permanent = 'Permanent' === ( $bounce['bounceType'] ?? '' );
                    return self::event(
                        $permanent ? 'bounced' : '',
                        $ids,
                        $remote,
                        (string) ( $recipient['emailAddress'] ?? $who ),
                        (string) ( $recipient['diagnosticCode'] ?? '' ),
                        (string) ( $recipient['status'] ?? ( $permanent ? '5.0.0' : '4.0.0' ) ),
                        $mid,
                        $tags
                    );
            }

            return self::event( '', $ids, $remote, $who, '', '', '', $tags );
        }

        public function find( array $event ): ?array {
            $log = $this->account->log();
            $row = empty( $event['ids'] ) ? null : $log->find( $event['ids'], 'out' );
            if ( ! $row && ! empty( $event['remote'] ) && method_exists( $log, 'by_remote' ) ) {
                $row = $log->by_remote( array_values( array_filter( array_map( array( 'WordPlus_SDK_Mail_Log', 'remote_key' ), $event['remote'] ) ) ) );
            }
            if ( ! $row && ! empty( $event['tags'] ) ) {
                $row = $log->by_keys( $event['tags'], 'out' );
            }

            return $row;
        }

        public function apply( array $event ): bool {
            $row = $this->find( $event );
            if ( ! $row ) {
                return false;
            }

            $log = $this->account->log();
            switch ( $event['status'] ) {
                case 'opened':
                    $log->opened( (int) $row['id'] );
                    break;
                case 'bounced':
                    if ( '' === $event['mid'] || ! $log->find( array( $event['mid'] ), 'in' ) ) {
                        $this->account->bounces()->returned( array( (string) $row['message_id'] ), $event['recipient'], '' !== $event['code'] ? $event['code'] : '5.0.0', $event['error'], 'failed', '' !== $event['mid'] ? $event['mid'] : '<' . sha1( (string) wp_json_encode( $event ) ) . '@event>' );
                    }
                    $log->update(
                        (int) $row['id'],
                        array(
                            'status' => 'bounced',
                            'error'  => $event['error'],
                            'detail' => array( 'recipient' => $event['recipient'] ),
                        )
                    );
                    break;
                case 'delivered':
                case 'complained':
                case 'failed':
                    $log->update(
                        (int) $row['id'],
                        array(
                            'status' => $event['status'],
                            'error'  => $event['error'],
                            'detail' => array( 'recipient' => $event['recipient'] ),
                        )
                    );
                    break;
                default:
                    if ( '' !== $event['mid'] && ! $log->find( array( $event['mid'] ), 'in' ) ) {
                        $this->account->bounces()->returned( array( (string) $row['message_id'] ), $event['recipient'], '4.0.0', $event['error'], 'delayed', $event['mid'] );
                    }
            }

            return true;
        }
    }
}
