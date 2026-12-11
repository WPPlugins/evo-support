<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Imap_Socket' ) ) {
    final class WordPlus_SDK_Mail_Imap_Socket {

        private $stream;

        public function __construct( string $host, int $port, int $timeout ) {
            $ssl = array(
                'verify_peer'         => true,
                'verify_peer_name'    => true,
                'peer_name'           => $host,
                'SNI_enabled'         => true,
                'crypto_method'       => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | ( defined( 'STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT' ) ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0 ),
                'disable_compression' => true,
            );

            $locations = function_exists( 'openssl_get_cert_locations' ) ? openssl_get_cert_locations() : array();
            if ( empty( $locations['default_cert_file'] ) || ! is_readable( (string) $locations['default_cert_file'] ) ) {
                $bundle = ABSPATH . WPINC . '/certificates/ca-bundle.crt';
                if ( is_readable( $bundle ) && ! ini_get( 'openssl.cafile' ) ) {
                    $ssl['cafile'] = $bundle;
                }
            }

            $ssl = (array) apply_filters( 'wordplus_mail_imap_ssl', $ssl, $host );

            $errno  = 0;
            $errstr = '';
            $stream = @stream_socket_client( 'ssl://' . $host . ':' . $port, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, stream_context_create( array( 'ssl' => $ssl ) ) );

            if ( ! $stream ) {
                throw new WordPlus_SDK_Mail_Imap_Error( 'connect', esc_html( wp_check_invalid_utf8( '' !== $errstr ? $errstr : 'The connection failed.', true ) ) );
            }

            stream_set_timeout( $stream, $timeout );
            $this->stream = $stream;
        }

        public function write( string $data ): void {
            while ( '' !== $data ) {
                $written = fwrite( $this->stream, $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
                if ( false === $written || 0 === $written ) {
                    throw new WordPlus_SDK_Mail_Imap_Error( 'connect', 'The connection dropped.' );
                }
                $data = (string) substr( $data, $written );
            }
        }

        public function line(): string {
            $line = fgets( $this->stream );

            if ( false === $line ) {
                $meta = stream_get_meta_data( $this->stream );
                throw new WordPlus_SDK_Mail_Imap_Error( 'connect', ! empty( $meta['timed_out'] ) ? 'The server did not answer in time.' : 'The connection dropped.' );
            }

            return $line;
        }

        public function read( int $length ): string {
            $data = '';

            while ( strlen( $data ) < $length ) {
                $chunk = fread( $this->stream, min( 65536, $length - strlen( $data ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
                if ( false === $chunk || ( '' === $chunk && feof( $this->stream ) ) ) {
                    throw new WordPlus_SDK_Mail_Imap_Error( 'connect', 'The connection dropped.' );
                }
                if ( '' === $chunk ) {
                    $meta = stream_get_meta_data( $this->stream );
                    if ( ! empty( $meta['timed_out'] ) ) {
                        throw new WordPlus_SDK_Mail_Imap_Error( 'connect', 'The server did not answer in time.' );
                    }
                }
                $data .= $chunk;
            }

            return $data;
        }

        public function close(): void {
            if ( is_resource( $this->stream ) ) {
                fclose( $this->stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
            }
        }
    }
}
