<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Imap' ) ) {
    final class WordPlus_SDK_Mail_Imap {

        const TIMEOUT = 20;

        const JUNK_NAMES = array( 'junk', 'spam', 'junk e-mail', 'junk email', 'junk mail', 'bulk mail' );

        private $io;

        private $tag = 0;

        public $capabilities = array();

        public function __construct( $io ) {
            $this->io = $io;
        }

        public static function connect( string $host, int $port ): self {
            $io = apply_filters( 'wordplus_mail_imap_transport', null, $host, $port );
            if ( ! is_object( $io ) ) {
                $io = new WordPlus_SDK_Mail_Imap_Socket( $host, $port, self::TIMEOUT );
            }

            $client = new self( $io );
            $client->greeting();

            return $client;
        }

        public function greeting(): void {
            $line = rtrim( $this->io->line(), "\r\n" );

            if ( ! preg_match( '/^\* (OK|PREAUTH)\b/i', $line ) ) {
                throw new WordPlus_SDK_Mail_Imap_Error( 'connect', esc_html( wp_check_invalid_utf8( '' !== $line ? $line : 'The server did not greet.', true ) ) );
            }

            $this->read_capabilities( $line );
        }

        public function login( string $user, string $password ): void {
            if ( empty( $this->capabilities ) ) {
                $this->read_capabilities( '', $this->command( array( 'CAPABILITY' ) ) );
            }

            if ( in_array( 'LOGINDISABLED', $this->capabilities, true ) && in_array( 'AUTH=PLAIN', $this->capabilities, true ) ) {
                $answer = $this->command( array( 'AUTHENTICATE PLAIN ', self::quote( base64_encode( "\0" . $user . "\0" . $password ) ) ) );
            } else {
                $answer = $this->command( array( 'LOGIN ', self::quote( $user ), ' ', self::quote( $password ) ) );
            }

            if ( 'OK' !== $answer['status'] ) {
                throw new WordPlus_SDK_Mail_Imap_Error( 'auth', esc_html( wp_check_invalid_utf8( $answer['text'], true ) ) );
            }

            $this->read_capabilities( $answer['text'], $answer );
        }

        public function select( string $folder ): array {
            $answer = $this->command( array( 'SELECT ', self::quote( self::folder_name( $folder ) ) ) );

            if ( 'OK' !== $answer['status'] ) {
                throw new WordPlus_SDK_Mail_Imap_Error( 'folder', esc_html( wp_check_invalid_utf8( $answer['text'], true ) ) );
            }

            $out = array(
                'exists'      => 0,
                'uidvalidity' => 0,
                'uidnext'     => 0,
            );
            foreach ( $answer['untagged'] as $response ) {
                $text = implode( ' ', $response['text'] );
                if ( preg_match( '/^\* (\d+) EXISTS/i', $text, $m ) ) {
                    $out['exists'] = (int) $m[1];
                }
                if ( preg_match( '/\[UIDVALIDITY (\d+)\]/i', $text, $m ) ) {
                    $out['uidvalidity'] = (int) $m[1];
                }
                if ( preg_match( '/\[UIDNEXT (\d+)\]/i', $text, $m ) ) {
                    $out['uidnext'] = (int) $m[1];
                }
            }

            return $out;
        }

        public function search( string $criteria ): array {
            $answer = $this->expect_ok( $this->command( array( 'UID SEARCH ' . $criteria ) ) );
            $uids   = array();

            foreach ( $answer['untagged'] as $response ) {
                $text = implode( ' ', $response['text'] );
                if ( preg_match( '/^\* SEARCH\b(.*)$/i', $text, $m ) ) {
                    foreach ( preg_split( '/\s+/', trim( $m[1] ) ) as $uid ) {
                        if ( ctype_digit( $uid ) ) {
                            $uids[] = (int) $uid;
                        }
                    }
                }
            }

            sort( $uids );

            return array_values( array_unique( $uids ) );
        }

        public function headers( array $uids ): array {
            $uids = array_values( array_filter( array_map( 'intval', $uids ) ) );
            if ( empty( $uids ) ) {
                return array();
            }

            $answer = $this->expect_ok( $this->command( array( 'UID FETCH ' . implode( ',', $uids ) . ' (UID RFC822.SIZE INTERNALDATE BODY.PEEK[HEADER])' ) ) );
            $out    = array();

            foreach ( $answer['untagged'] as $response ) {
                $fetch = self::fetched( $response );
                if ( $fetch['uid'] > 0 ) {
                    $out[ $fetch['uid'] ] = array(
                        'header'  => $fetch['body'],
                        'size'    => $fetch['size'],
                        'arrived' => $fetch['arrived'],
                    );
                }
            }

            return $out;
        }

        public function message( int $uid, int $max = 0 ): string {
            $item   = $max > 0 ? 'BODY.PEEK[]<0.' . $max . '>' : 'BODY.PEEK[]';
            $answer = $this->expect_ok( $this->command( array( 'UID FETCH ' . $uid . ' (UID ' . $item . ')' ) ) );

            foreach ( $answer['untagged'] as $response ) {
                $fetch = self::fetched( $response );
                if ( $fetch['uid'] === $uid ) {
                    return $fetch['body'];
                }
            }

            return '';
        }

        public function seen( int $uid ): void {
            $this->expect_ok( $this->command( array( 'UID STORE ' . $uid . ' +FLAGS.SILENT (\\Seen)' ) ) );
        }

        public function junk_folder(): string {
            $answer = $this->command( array( 'LIST "" "*"' ) );
            if ( 'OK' !== $answer['status'] ) {
                return '';
            }

            $named = '';
            foreach ( $answer['untagged'] as $response ) {
                $listed = self::listed( $response );
                if ( null === $listed || '' === $listed['name'] || 'INBOX' === strtoupper( $listed['name'] ) || array_intersect( array( '\\NOSELECT', '\\NONEXISTENT' ), $listed['flags'] ) ) {
                    continue;
                }
                if ( in_array( '\\JUNK', $listed['flags'], true ) ) {
                    return $listed['name'];
                }
                $leaf = '' === $listed['delimiter'] ? $listed['name'] : (string) substr( (string) strrchr( $listed['delimiter'] . $listed['name'], $listed['delimiter'] ), 1 );
                if ( '' === $named && in_array( strtolower( $leaf ), self::JUNK_NAMES, true ) ) {
                    $named = $listed['name'];
                }
            }

            return $named;
        }

        public function move( int $uid, string $folder ): bool {
            $move = in_array( 'MOVE', $this->capabilities, true );
            if ( ! $move && ! in_array( 'UIDPLUS', $this->capabilities, true ) ) {
                return false;
            }

            $name   = self::quote( self::folder_name( $folder ) );
            $verb   = $move ? 'UID MOVE ' : 'UID COPY ';
            $answer = $this->command( array( $verb . $uid . ' ', $name ) );

            if ( 'OK' !== $answer['status'] && false !== stripos( $answer['text'], 'TRYCREATE' ) ) {
                $this->command( array( 'CREATE ', $name ) );
                $answer = $this->command( array( $verb . $uid . ' ', $name ) );
            }
            if ( 'OK' !== $answer['status'] ) {
                return false;
            }

            if ( ! $move ) {
                $this->expect_ok( $this->command( array( 'UID STORE ' . $uid . ' +FLAGS.SILENT (\\Deleted)' ) ) );
                $this->expect_ok( $this->command( array( 'UID EXPUNGE ' . $uid ) ) );
            }

            return true;
        }

        public function logout(): void {
            try {
                $this->command( array( 'LOGOUT' ) );
            } catch ( WordPlus_SDK_Mail_Imap_Error $error ) {
            }

            $this->io->close();
        }

        private function command( array $parts ): array {
            $tag    = 'L' . str_pad( (string) ++$this->tag, 4, '0', STR_PAD_LEFT );
            $out    = $tag . ' ';
            $logout = array( 'LOGOUT' ) === $parts;

            foreach ( $parts as $part ) {
                if ( is_array( $part ) ) {
                    $this->io->write( $out . '{' . strlen( $part['literal'] ) . "}\r\n" );
                    $this->continuation();
                    $out = $part['literal'];
                    continue;
                }
                $out .= $part;
            }
            $this->io->write( $out . "\r\n" );

            $untagged = array();
            while ( true ) {
                $response = $this->response();
                $first    = $response['text'][0];

                if ( 0 === strpos( $first, $tag . ' ' ) ) {
                    $rest = substr( $first, strlen( $tag ) + 1 );
                    list( $status, $text ) = array_pad( explode( ' ', $rest, 2 ), 2, '' );

                    return array(
                        'status'   => strtoupper( $status ),
                        'text'     => trim( $text ),
                        'untagged' => $untagged,
                    );
                }

                if ( preg_match( '/^\* BYE\b/i', $first ) && ! $logout ) {
                    throw new WordPlus_SDK_Mail_Imap_Error( 'connect', esc_html( wp_check_invalid_utf8( trim( substr( $first, 5 ) ), true ) ) );
                }

                $untagged[] = $response;
            }
        }

        private function continuation(): void {
            $line = rtrim( $this->io->line(), "\r\n" );

            if ( 0 !== strpos( $line, '+' ) ) {
                $words = explode( ' ', $line, 3 );
                throw new WordPlus_SDK_Mail_Imap_Error( 'protocol', esc_html( wp_check_invalid_utf8( $words[2] ?? $line, true ) ) );
            }
        }

        private function response(): array {
            $text     = array();
            $literals = array();

            while ( true ) {
                $line = rtrim( $this->io->line(), "\r\n" );

                if ( preg_match( '/\{(\d+)\+?\}$/', $line, $m ) ) {
                    $text[]     = substr( $line, 0, -strlen( $m[0] ) );
                    $literals[] = $this->io->read( (int) $m[1] );
                    continue;
                }

                $text[] = $line;

                return array(
                    'text'     => $text,
                    'literals' => $literals,
                );
            }
        }

        private function expect_ok( array $answer ): array {
            if ( 'OK' !== $answer['status'] ) {
                throw new WordPlus_SDK_Mail_Imap_Error( 'protocol', esc_html( wp_check_invalid_utf8( $answer['text'], true ) ) );
            }

            return $answer;
        }

        private static function fetched( array $response ): array {
            $all     = implode( ' ', $response['text'] );
            $arrived = preg_match( '/\bINTERNALDATE "([^"]+)"/i', $all, $m ) ? strtotime( trim( $m[1] ) ) : false;
            $out     = array(
                'uid'     => preg_match( '/\bUID (\d+)/i', $all, $m ) ? (int) $m[1] : 0,
                'size'    => preg_match( '/\bRFC822\.SIZE (\d+)/i', $all, $m ) ? (int) $m[1] : 0,
                'arrived' => false === $arrived ? 0 : (int) $arrived,
                'body'    => '',
            );

            if ( ! preg_match( '/^\* \d+ FETCH/i', $response['text'][0] ) ) {
                $out['uid'] = 0;
                return $out;
            }

            foreach ( $response['literals'] as $index => $literal ) {
                if ( preg_match( '/BODY\[[^\]]*\](<\d+>)?\s*$/i', $response['text'][ $index ] ) ) {
                    $out['body'] = $literal;
                    return $out;
                }
            }

            if ( preg_match( '/BODY\[[^\]]*\](?:<\d+>)? "((?:[^"\\\\]|\\\\.)*)"/i', $all, $m ) ) {
                $out['body'] = stripcslashes( $m[1] );
            }

            return $out;
        }

        private function read_capabilities( string $line, ?array $answer = null ): void {
            $found = '';

            if ( preg_match( '/\[CAPABILITY ([^\]]+)\]/i', $line, $m ) ) {
                $found = $m[1];
            }
            foreach ( $answer['untagged'] ?? array() as $response ) {
                if ( preg_match( '/^\* CAPABILITY (.+)$/i', $response['text'][0], $m ) ) {
                    $found = $m[1];
                }
            }

            if ( '' !== $found ) {
                $this->capabilities = array_map( 'strtoupper', preg_split( '/\s+/', trim( $found ) ) );
            }
        }

        public static function quote( string $value ) {
            if ( preg_match( '/[\x00\r\n\x80-\xFF]/', $value ) ) {
                return array( 'literal' => $value );
            }

            return '"' . str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), $value ) . '"';
        }

        public static function folder_name( string $folder ): string {
            return preg_match( '/[^\x20-\x7E]|&/', $folder ) && function_exists( 'mb_convert_encoding' ) ? (string) mb_convert_encoding( $folder, 'UTF7-IMAP', 'UTF-8' ) : $folder;
        }

        private static function listed( array $response ): ?array {
            if ( ! preg_match( '/^\* LIST \(([^)]*)\) (NIL|"(?:[^"\\\\]|\\\\.)*") ?(.*)$/i', (string) $response['text'][0], $m ) ) {
                return null;
            }

            $delimiter = 'NIL' === strtoupper( $m[2] ) ? '' : stripcslashes( substr( $m[2], 1, -1 ) );
            $rest      = trim( $m[3] );
            if ( '' === $rest && isset( $response['literals'][0] ) ) {
                $name = (string) $response['literals'][0];
            } elseif ( preg_match( '/^"((?:[^"\\\\]|\\\\.)*)"/', $rest, $quoted ) ) {
                $name = stripcslashes( $quoted[1] );
            } else {
                $name = (string) strtok( $rest, ' ' );
            }

            if ( false !== strpos( $name, '&' ) && function_exists( 'mb_convert_encoding' ) ) {
                $decoded = mb_convert_encoding( $name, 'UTF-8', 'UTF7-IMAP' );
                $name    = is_string( $decoded ) && '' !== $decoded ? $decoded : $name;
            }

            return array(
                'flags'     => array_map( 'strtoupper', preg_split( '/\s+/', trim( $m[1] ), -1, PREG_SPLIT_NO_EMPTY ) ),
                'delimiter' => $delimiter,
                'name'      => $name,
            );
        }
    }
}
