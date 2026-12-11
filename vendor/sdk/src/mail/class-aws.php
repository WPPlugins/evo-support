<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Aws' ) ) {
    final class WordPlus_SDK_Mail_Aws {

        const REGIONS = array(
            'us-east-1'      => 'US East (N. Virginia)',
            'us-east-2'      => 'US East (Ohio)',
            'us-west-1'      => 'US West (N. California)',
            'us-west-2'      => 'US West (Oregon)',
            'af-south-1'     => 'Africa (Cape Town)',
            'ap-south-1'     => 'Asia Pacific (Mumbai)',
            'ap-south-2'     => 'Asia Pacific (Hyderabad)',
            'ap-southeast-1' => 'Asia Pacific (Singapore)',
            'ap-southeast-2' => 'Asia Pacific (Sydney)',
            'ap-southeast-3' => 'Asia Pacific (Jakarta)',
            'ap-southeast-5' => 'Asia Pacific (Malaysia)',
            'ap-northeast-1' => 'Asia Pacific (Tokyo)',
            'ap-northeast-2' => 'Asia Pacific (Seoul)',
            'ap-northeast-3' => 'Asia Pacific (Osaka)',
            'ca-central-1'   => 'Canada (Central)',
            'ca-west-1'      => 'Canada West (Calgary)',
            'eu-central-1'   => 'Europe (Frankfurt)',
            'eu-central-2'   => 'Europe (Zurich)',
            'eu-west-1'      => 'Europe (Ireland)',
            'eu-west-2'      => 'Europe (London)',
            'eu-west-3'      => 'Europe (Paris)',
            'eu-south-1'     => 'Europe (Milan)',
            'eu-south-2'     => 'Europe (Spain)',
            'eu-north-1'     => 'Europe (Stockholm)',
            'il-central-1'   => 'Israel (Tel Aviv)',
            'me-south-1'     => 'Middle East (Bahrain)',
            'me-central-1'   => 'Middle East (UAE)',
            'sa-east-1'      => 'South America (São Paulo)',
            'us-gov-east-1'  => 'AWS GovCloud (US-East)',
            'us-gov-west-1'  => 'AWS GovCloud (US-West)',
        );

        const ALGORITHM = 'AWS4-HMAC-SHA256';

        public static function is_region( string $region ): bool {
            return isset( self::REGIONS[ $region ] );
        }

        public static function ses_host( string $region ): string {
            return 'email.' . ( self::is_region( $region ) ? $region : 'us-east-1' ) . '.amazonaws.com';
        }

        public static function sign( string $method, string $url, array $headers, string $body, string $region, string $service, string $key_id, string $secret, ?int $time = null ): array {
            $time  = null === $time ? time() : $time;
            $date  = gmdate( 'Ymd\THis\Z', $time );
            $day   = gmdate( 'Ymd', $time );
            $parts = wp_parse_url( $url );
            $host  = strtolower( (string) ( $parts['host'] ?? '' ) );
            $path  = (string) ( $parts['path'] ?? '/' );
            $query = (string) ( $parts['query'] ?? '' );

            $has = array();
            foreach ( $headers as $name => $value ) {
                $has[ strtolower( (string) $name ) ] = true;
            }
            if ( ! isset( $has['host'] ) ) {
                $headers = array( 'Host' => $host ) + $headers;
            }
            if ( ! isset( $has['x-amz-date'] ) ) {
                $headers['X-Amz-Date'] = $date;
            }
            if ( 's3' === $service && ! isset( $has['x-amz-content-sha256'] ) ) {
                $headers['X-Amz-Content-Sha256'] = hash( 'sha256', $body );
            }

            $canonical = array();
            foreach ( $headers as $name => $value ) {
                $canonical[ strtolower( trim( (string) $name ) ) ] = trim( (string) preg_replace( '/\s+/', ' ', (string) $value ) );
            }
            ksort( $canonical, SORT_STRING );
            $lines = '';
            foreach ( $canonical as $name => $value ) {
                $lines .= $name . ':' . $value . "\n";
            }
            $signed = implode( ';', array_keys( $canonical ) );

            $request = implode(
                "\n",
                array(
                    strtoupper( $method ),
                    self::canonical_path( $path, 's3' !== $service ),
                    self::canonical_query( $query ),
                    $lines,
                    $signed,
                    hash( 'sha256', $body ),
                )
            );

            $scope  = $day . '/' . $region . '/' . $service . '/aws4_request';
            $string = self::ALGORITHM . "\n" . $date . "\n" . $scope . "\n" . hash( 'sha256', $request );

            $key = hash_hmac( 'sha256', $day, 'AWS4' . $secret, true );
            $key = hash_hmac( 'sha256', $region, $key, true );
            $key = hash_hmac( 'sha256', $service, $key, true );
            $key = hash_hmac( 'sha256', 'aws4_request', $key, true );

            $headers['Authorization'] = self::ALGORITHM . ' Credential=' . $key_id . '/' . $scope . ', SignedHeaders=' . $signed . ', Signature=' . hash_hmac( 'sha256', $string, $key );

            return $headers;
        }

        private static function canonical_path( string $path, bool $double ): string {
            if ( '' === $path ) {
                return '/';
            }
            $segments = array();
            foreach ( explode( '/', $path ) as $segment ) {
                $segment    = rawurlencode( rawurldecode( $segment ) );
                $segments[] = $double ? rawurlencode( $segment ) : $segment;
            }

            return implode( '/', $segments );
        }

        private static function canonical_query( string $query ): string {
            if ( '' === $query ) {
                return '';
            }
            $pairs = array();
            foreach ( explode( '&', $query ) as $pair ) {
                if ( '' === $pair ) {
                    continue;
                }
                $at      = strpos( $pair, '=' );
                $name    = false === $at ? $pair : substr( $pair, 0, $at );
                $value   = false === $at ? '' : substr( $pair, $at + 1 );
                $pairs[] = array( rawurlencode( rawurldecode( $name ) ), rawurlencode( rawurldecode( $value ) ) );
            }
            usort(
                $pairs,
                static function ( $a, $b ) {
                    return 0 !== strcmp( $a[0], $b[0] ) ? strcmp( $a[0], $b[0] ) : strcmp( $a[1], $b[1] );
                }
            );

            return implode(
                '&',
                array_map(
                    static function ( $pair ) {
                        return $pair[0] . '=' . $pair[1];
                    },
                    $pairs
                )
            );
        }

        public static function request( string $method, string $url, string $body, array $headers, string $region, string $service, string $key_id, string $secret ) {
            $signed = self::sign( $method, $url, $headers, $body, $region, $service, $key_id, $secret );
            unset( $signed['Host'] );

            $response = wp_remote_request(
                $url,
                array(
                    'method'  => strtoupper( $method ),
                    'headers' => $signed,
                    'body'    => $body,
                    'timeout' => WordPlus_SDK_Mail_Sender::TIMEOUT,
                )
            );
            if ( is_wp_error( $response ) ) {
                return $response;
            }

            $text = (string) wp_remote_retrieve_body( $response );
            $json = json_decode( $text, true );

            return array(
                'status'  => (int) wp_remote_retrieve_response_code( $response ),
                'body'    => $text,
                'json'    => is_array( $json ) ? $json : null,
                'headers' => wp_remote_retrieve_headers( $response ),
            );
        }

        public static function ses( array $service, string $secret, string $method, string $path, array $body = array() ) {
            $region = (string) ( $service['region'] ?? '' );
            $region = self::is_region( $region ) ? $region : 'us-east-1';
            $json   = 'GET' === strtoupper( $method ) ? '' : (string) wp_json_encode( (object) $body );
            $head   = '' === $json ? array() : array( 'Content-Type' => 'application/json' );

            return self::request( $method, 'https://' . self::ses_host( $region ) . $path, $json, $head, $region, 'ses', (string) ( $service['user'] ?? '' ), $secret );
        }

        public static function s3_object( array $service, string $secret, string $bucket, string $key ) {
            $bucket = strtolower( trim( $bucket ) );
            if ( ! preg_match( '/^[a-z0-9][a-z0-9.-]{1,61}[a-z0-9]$/', $bucket ) || '' === $key ) {
                return new WP_Error( 'wordplus_mail_s3', __( 'The bucket or the object of Amazon S3 is not one.', 'wordplus-sdk' ) );
            }
            $region = (string) ( $service['region'] ?? '' );
            $region = self::is_region( $region ) ? $region : 'us-east-1';
            $path   = implode( '/', array_map( 'rawurlencode', explode( '/', ltrim( $key, '/' ) ) ) );
            $url    = 'https://' . $bucket . '.s3.' . $region . '.amazonaws.com/' . $path;

            $answer = self::request( 'GET', $url, '', array(), $region, 's3', (string) ( $service['user'] ?? '' ), $secret );
            if ( is_wp_error( $answer ) ) {
                return $answer;
            }
            if ( 200 !== $answer['status'] ) {
                return new WP_Error(
                    'wordplus_mail_s3',
                    /* translators: %d: the HTTP status */
                    sprintf( __( 'Amazon S3 did not give the email (HTTP %d). The key needs s3:GetObject on the bucket.', 'wordplus-sdk' ), $answer['status'] ),
                    array( 'status' => $answer['status'] )
                );
            }

            return $answer['body'];
        }
    }
}
