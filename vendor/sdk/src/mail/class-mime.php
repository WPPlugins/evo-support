<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Mime' ) ) {
    final class WordPlus_SDK_Mail_Mime {

        const MAX_DEPTH = 10;

        const RECIPIENT_HEADERS = array( 'to', 'cc', 'delivered-to', 'x-original-to', 'envelope-to', 'x-forwarded-to', 'x-envelope-to' );

        public static function parse( string $raw, bool $truncated = false ): array {
            list( $head, $body ) = self::split( $raw );
            $headers             = self::headers( $head );

            $email = self::describe( $headers ) + array(
                'text'        => '',
                'html'        => '',
                'attachments' => array(),
                'report'      => null,
                'returned'    => array(),
                'skipped'     => array(),
            );

            self::walk( $headers, $body, 0, false, $email );

            if ( '' === $email['text'] && '' !== $email['html'] ) {
                $email['text'] = self::html_to_text( $email['html'] );
            }
            $email['text'] = self::tidy( $email['text'] );

            if ( '' !== $email['html'] ) {
                $email['attachments'] = array_values(
                    array_filter(
                        $email['attachments'],
                        static function ( $file ) use ( $email ) {
                            return '' === $file['id'] || false === stripos( $email['html'], 'cid:' . $file['id'] );
                        }
                    )
                );
            }

            if ( $truncated ) {
                foreach ( $email['attachments'] as $file ) {
                    $email['skipped'][] = $file['name'];
                }
                $email['attachments'] = array();
            }

            $email['returned'] = array_values( array_unique( $email['returned'] ) );

            return $email;
        }

        public static function describe( array $headers ): array {
            $recipients = array();
            foreach ( self::RECIPIENT_HEADERS as $name ) {
                foreach ( $headers[ $name ] ?? array() as $value ) {
                    $recipients = array_merge( $recipients, self::addresses( $value ) );
                }
            }

            $ids = self::ids( self::first( $headers, 'message-id' ) );
            $at  = self::first( $headers, 'date' );
            $at  = '' !== $at ? strtotime( preg_replace( '/\([^)]*\)/', '', $at ) ) : false;

            return array(
                'headers'     => $headers,
                'message_id'  => $ids[0] ?? '',
                'in_reply_to' => self::ids( self::first( $headers, 'in-reply-to' ) ),
                'references'  => self::ids( implode( ' ', $headers['references'] ?? array() ) ),
                'from'        => self::address( self::decode_words( self::first( $headers, 'from' ) ) ),
                'recipients'  => array_values( array_unique( array_map( 'strtolower', $recipients ) ) ),
                'subject'     => self::decode_words( self::first( $headers, 'subject' ) ),
                'date'        => false === $at ? 0 : (int) $at,
            );
        }

        public static function first( array $headers, string $name ): string {
            return isset( $headers[ $name ][0] ) ? (string) $headers[ $name ][0] : '';
        }

        private static function walk( array $headers, string $body, int $depth, bool $in_report, array &$email ): void {
            if ( $depth > self::MAX_DEPTH ) {
                return;
            }

            $type        = self::params( self::first( $headers, 'content-type' ) );
            $mime        = '' !== $type['value'] ? $type['value'] : 'text/plain';
            $disposition = self::params( self::first( $headers, 'content-disposition' ) );
            $name        = self::filename( $type, $disposition );

            if ( 0 === strpos( $mime, 'multipart/' ) && ! empty( $type['boundary'] ) ) {
                $report = $in_report || 'multipart/report' === $mime;
                foreach ( self::parts( $body, (string) $type['boundary'] ) as $part ) {
                    list( $head, $content ) = self::split( $part );
                    self::walk( self::headers( $head ), $content, $depth + 1, $report, $email );
                }
                return;
            }

            $data = self::decode_body( $body, self::first( $headers, 'content-transfer-encoding' ) );

            if ( 'message/delivery-status' === $mime || 'message/global-delivery-status' === $mime ) {
                $email['report'] = self::delivery_status( $data );
                return;
            }

            if ( $in_report && in_array( $mime, array( 'message/rfc822', 'text/rfc822-headers', 'message/rfc822-headers', 'message/global', 'message/global-headers' ), true ) ) {
                list( $head ) = self::split( $data );
                $returned     = self::headers( $head );
                $email['returned'] = array_merge( $email['returned'], self::ids( self::first( $returned, 'message-id' ) ) );
                foreach ( $returned as $header => $values ) {
                    if ( 0 === strpos( (string) $header, 'x-wordplus-' ) && '' !== trim( (string) $values[0] ) ) {
                        $email['returned'][] = 'tag:' . trim( (string) $values[0] );
                    }
                }
                return;
            }

            $attachment = 'attachment' === $disposition['value'] || ( '' !== $name && 0 !== strpos( $mime, 'text/' ) ) || ( '' !== $name && 'inline' !== $disposition['value'] && 'text/plain' !== $mime && 'text/html' !== $mime );

            if ( ! $attachment && 'text/plain' === $mime && '' === $email['text'] ) {
                $email['text'] = self::to_utf8( $data, (string) ( $type['charset'] ?? '' ) );
                return;
            }
            if ( ! $attachment && 'text/html' === $mime && '' === $email['html'] ) {
                $email['html'] = self::to_utf8( $data, (string) ( $type['charset'] ?? '' ) );
                return;
            }
            if ( ! $attachment && 0 === strpos( $mime, 'text/' ) && '' === $name ) {
                if ( 'text/plain' === $mime ) {
                    $email['text'] .= "\n" . self::to_utf8( $data, (string) ( $type['charset'] ?? '' ) );
                }
                return;
            }

            if ( 'message/rfc822' === $mime && '' === $name ) {
                $inner = self::describe( self::headers( self::split( $data )[0] ) );
                $name  = ( '' !== $inner['subject'] ? sanitize_file_name( $inner['subject'] ) : 'message' ) . '.eml';
            }

            $email['attachments'][] = array(
                'name'   => '' !== $name ? $name : 'file',
                'mime'   => $mime,
                'data'   => $data,
                'id'     => trim( self::first( $headers, 'content-id' ), " \t<>" ),
                'inline' => 'inline' === $disposition['value'],
            );
        }

        public static function split( string $raw ): array {
            if ( preg_match( '/^\r?\n/', $raw ) ) {
                return array( '', (string) preg_replace( '/^\r?\n/', '', $raw ) );
            }

            $pieces = preg_split( '/\r?\n\r?\n/', $raw, 2 );

            return array( (string) $pieces[0], (string) ( $pieces[1] ?? '' ) );
        }

        public static function headers( string $block ): array {
            $out   = array();
            $block = (string) preg_replace( '/\r?\n[ \t]+/', ' ', $block );

            foreach ( preg_split( '/\r?\n/', $block ) as $line ) {
                $colon = strpos( $line, ':' );
                if ( false === $colon || 0 === $colon ) {
                    continue;
                }
                $name = strtolower( trim( substr( $line, 0, $colon ) ) );
                if ( preg_match( '/[^a-z0-9_.-]/', $name ) ) {
                    continue;
                }
                $out[ $name ][] = trim( substr( $line, $colon + 1 ) );
            }

            return $out;
        }

        public static function parts( string $body, string $boundary ): array {
            $pattern = '/(?:^|\r?\n)--' . preg_quote( $boundary, '/' ) . '(--)?[ \t]*(?:\r?\n|$)/';
            if ( ! preg_match_all( $pattern, $body, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
                return array();
            }

            $parts = array();
            $count = count( $matches );
            for ( $i = 0; $i < $count; $i++ ) {
                if ( ! empty( $matches[ $i ][1][0] ) ) {
                    break;
                }
                $start = $matches[ $i ][0][1] + strlen( $matches[ $i ][0][0] );
                $end   = $i + 1 < $count ? $matches[ $i + 1 ][0][1] : strlen( $body );
                $parts[] = substr( $body, $start, $end - $start );
            }

            return $parts;
        }

        public static function decode_body( string $body, string $encoding ): string {
            switch ( strtolower( trim( $encoding ) ) ) {
                case 'base64':
                    return (string) base64_decode( (string) preg_replace( '/[^A-Za-z0-9+\/=]/', '', $body ) );
                case 'quoted-printable':
                    return quoted_printable_decode( (string) preg_replace( '/=\r?\n/', '', $body ) );
                default:
                    return $body;
            }
        }

        public static function params( string $header ): array {
            $pieces = array();
            $piece  = '';
            $quoted = false;
            $length = strlen( $header );

            for ( $i = 0; $i < $length; $i++ ) {
                $char = $header[ $i ];
                if ( '\\' === $char && $quoted && $i + 1 < $length ) {
                    $piece .= $header[ ++$i ];
                    continue;
                }
                if ( '"' === $char ) {
                    $quoted = ! $quoted;
                    continue;
                }
                if ( ';' === $char && ! $quoted ) {
                    $pieces[] = $piece;
                    $piece    = '';
                    continue;
                }
                $piece .= $char;
            }
            $pieces[] = $piece;

            $out      = array( 'value' => strtolower( trim( (string) array_shift( $pieces ) ) ) );
            $sections = array();

            foreach ( $pieces as $pair ) {
                $equals = strpos( $pair, '=' );
                if ( false === $equals ) {
                    continue;
                }
                $name  = strtolower( trim( substr( $pair, 0, $equals ) ) );
                $value = trim( substr( $pair, $equals + 1 ) );

                if ( preg_match( '/^([a-z0-9_.-]+)\*(\d+)?(\*)?$/', $name, $m ) ) {
                    $sections[ $m[1] ][ (int) ( $m[2] ?? 0 ) ] = array( $value, ! empty( $m[3] ) || '' === ( $m[2] ?? '' ) );
                    continue;
                }
                $out[ $name ] = $value;
            }

            foreach ( $sections as $name => $list ) {
                ksort( $list );
                $charset = '';
                $value   = '';
                foreach ( $list as $index => $section ) {
                    list( $text, $encoded ) = $section;
                    if ( $encoded && 0 === $index && preg_match( "/^([^']*)'[^']*'(.*)$/", $text, $m ) ) {
                        $charset = $m[1];
                        $text    = $m[2];
                    }
                    $value .= $encoded ? rawurldecode( $text ) : $text;
                }
                $out[ $name ] = '' !== $charset ? self::to_utf8( $value, $charset ) : $value;
            }

            return $out;
        }

        private static function filename( array $type, array $disposition ): string {
            $name = (string) ( $disposition['filename'] ?? $type['name'] ?? '' );

            return trim( self::decode_words( $name ) );
        }

        public static function decode_words( string $value ): string {
            $word  = '=\?[^?\s]+\?[bBqQ]\?[^?\s]*\?=';
            $value = (string) preg_replace( '/(' . $word . ')\s+(?=' . $word . ')/', '$1', $value );

            $decoded = preg_replace_callback(
                '/=\?([^?*\s]+)(?:\*[^?\s]*)?\?([bBqQ])\?([^?\s]*)\?=/',
                static function ( $m ) {
                    $data = 'b' === strtolower( $m[2] ) ? (string) base64_decode( $m[3] ) : quoted_printable_decode( str_replace( '_', ' ', $m[3] ) );
                    return self::to_utf8( $data, $m[1] );
                },
                $value
            );

            return self::to_utf8( (string) $decoded, 'utf-8' );
        }

        public static function to_utf8( string $text, string $charset ): string {
            $charset = strtolower( trim( $charset, " \t\"'" ) );
            $aliases = array(
                ''               => 'utf-8',
                'utf8'           => 'utf-8',
                'us-ascii'       => 'utf-8',
                'ascii'          => 'utf-8',
                'latin1'         => 'iso-8859-1',
                'ks_c_5601-1987' => 'cp949',
                'gb2312'         => 'gb18030',
                'gbk'            => 'gb18030',
                'x-gbk'          => 'gb18030',
                'x-sjis'         => 'sjis',
                'shift-jis'      => 'sjis',
                'iso-8859-8-i'   => 'iso-8859-8',
                'cp-850'         => 'cp850',
                'unknown-8bit'   => 'windows-1252',
                'x-unknown'      => 'windows-1252',
            );
            $charset = $aliases[ $charset ] ?? $charset;

            if ( 'utf-8' === $charset ) {
                if ( self::is_utf8( $text ) ) {
                    return $text;
                }
                $charset = 'windows-1252';
            }

            if ( self::mb_knows( $charset ) ) {
                try {
                    $converted = mb_convert_encoding( $text, 'UTF-8', $charset );
                    if ( is_string( $converted ) ) {
                        return $converted;
                    }
                } catch ( Throwable $error ) {
                }
            }

            if ( function_exists( 'iconv' ) ) {
                $converted = @iconv( $charset, 'UTF-8//IGNORE', $text );
                if ( is_string( $converted ) ) {
                    return $converted;
                }
            }

            return (string) wp_check_invalid_utf8( $text, true );
        }

        private static function is_utf8( string $text ): bool {
            return '' === $text || 1 === preg_match( '//u', $text );
        }

        private static function mb_knows( string $charset ): bool {
            static $known = null;

            if ( ! function_exists( 'mb_list_encodings' ) ) {
                return false;
            }

            if ( null === $known ) {
                $known = array();
                foreach ( mb_list_encodings() as $name ) {
                    if ( in_array( strtolower( $name ), array( 'base64', 'uuencode', 'html-entities', 'quoted-printable', '7bit', '8bit', 'pass', 'auto', 'wchar' ), true ) ) {
                        continue;
                    }
                    $known[ strtolower( $name ) ] = true;
                    foreach ( mb_encoding_aliases( $name ) as $alias ) {
                        $known[ strtolower( $alias ) ] = true;
                    }
                }
            }

            return isset( $known[ $charset ] );
        }

        public static function ids( string $value ): array {
            if ( ! preg_match_all( '/<([^<>\s]+)>/', $value, $m ) ) {
                $value = trim( $value );
                return '' !== $value && false !== strpos( $value, '@' ) && ! preg_match( '/\s/', $value ) ? array( '<' . $value . '>' ) : array();
            }

            return array_values(
                array_unique(
                    array_map(
                        static function ( $id ) {
                            return '<' . $id . '>';
                        },
                        $m[1]
                    )
                )
            );
        }

        public static function addresses( string $value ): array {
            preg_match_all( '/[^\s<>"(),;:\[\]]+@[^\s<>"(),;:\[\]]+\.[^\s<>"(),;:\[\]]+/', $value, $m );

            return array_map( 'strtolower', $m[0] );
        }

        public static function recipients_in_order( array $headers, bool $posted = false, string $mailbox = '' ): array {
            $read = static function ( string $name, bool $oldest_first ) use ( $headers ): array {
                $values = array_values( (array) ( $headers[ $name ] ?? array() ) );
                if ( $oldest_first ) {
                    $values = array_reverse( $values );
                }
                $out = array();
                foreach ( $values as $value ) {
                    $out = array_merge( $out, self::addresses( self::decode_words( (string) $value ) ) );
                }

                return $out;
            };

            $written = array_merge( $read( 'to', false ), $read( 'cc', false ) );
            $trace   = array();
            foreach ( array( 'x-original-to', 'x-forwarded-to', 'delivered-to', 'envelope-to', 'x-envelope-to' ) as $name ) {
                $trace = array_merge( $trace, $read( $name, true ) );
            }

            if ( $posted ) {
                $order = array_merge( $read( 'x-original-to', false ), $written, $trace );
            } else {
                $own   = strtolower( trim( $mailbox ) );
                $last  = '' !== $own && in_array( $own, $trace, true ) && ! in_array( $own, $written, true ) ? array( $own ) : array();
                $trace = array_values( array_diff( $trace, $last ) );
                $order = array_merge( $written, $trace, $last );
            }

            return array_values( array_unique( $order ) );
        }

        public static function address( string $value ): array {
            if ( preg_match( '/^(.*)<([^<>\s]+@[^<>\s]+)>/', $value, $m ) ) {
                return array(
                    'email' => strtolower( $m[2] ),
                    'name'  => trim( trim( $m[1] ), '"\' ' ),
                );
            }

            $list = self::addresses( $value );

            return array(
                'email' => $list[0] ?? '',
                'name'  => '',
            );
        }

        public static function delivery_status( string $text ): ?array {
            $blocks = preg_split( '/\r?\n\s*\r?\n/', trim( $text ) );
            $found  = null;

            foreach ( $blocks as $block ) {
                $fields = self::headers( $block );
                if ( ! isset( $fields['action'] ) && ! isset( $fields['status'] ) ) {
                    continue;
                }
                $recipient = self::first( $fields, 'final-recipient' );
                $recipient = '' !== $recipient ? $recipient : self::first( $fields, 'original-recipient' );
                $status    = array(
                    'recipient'  => self::addresses( $recipient )[0] ?? '',
                    'action'     => strtolower( self::first( $fields, 'action' ) ),
                    'status'     => preg_match( '/\d\.\d{1,3}\.\d{1,3}/', self::first( $fields, 'status' ), $m ) ? $m[0] : '',
                    'diagnostic' => trim( (string) preg_replace( '/^[a-z0-9-]+;\s*/i', '', self::first( $fields, 'diagnostic-code' ) ) ),
                );
                if ( null === $found || 'failed' === $status['action'] ) {
                    $found = $status;
                }
                if ( 'failed' === $status['action'] ) {
                    break;
                }
            }

            return $found;
        }

        public static function html_to_text( string $html ): string {
            if ( ! class_exists( 'DOMDocument' ) ) {
                $html = (string) preg_replace( '#<(head|style|script)\b.*?</\1>#is', '', $html );
                $html = (string) preg_replace( '#<br\s*/?>|</(p|div|tr|li|h[1-6]|table|blockquote)>#i', "\n", $html );
                return self::tidy( html_entity_decode( wp_strip_all_tags( $html, false ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
            }

            $dom  = self::html_dom( $html );
            $body = $dom->getElementsByTagName( 'body' )->item( 0 );
            $out  = '';
            if ( $body ) {
                self::node_text( $body, $out );
            }

            return self::tidy( $out );
        }

        public static function html_dom( string $html ): DOMDocument {
            $html     = (string) preg_replace( '/<meta\b[^>]*>/i', '', $html );
            $dom      = new DOMDocument();
            $previous = libxml_use_internal_errors( true );
            $dom->loadHTML( '<?xml encoding="UTF-8"?><html><body>' . $html . '</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
            libxml_clear_errors();
            libxml_use_internal_errors( $previous );

            return $dom;
        }

        private static function node_text( DOMNode $node, string &$out ): void {
            $blocks = array( 'p', 'div', 'tr', 'ul', 'ol', 'table', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'pre', 'hr', 'address', 'section', 'article', 'header', 'footer' );
            $line   = static function ( string &$out ) {
                if ( '' !== $out && "\n" !== substr( $out, -1 ) ) {
                    $out .= "\n";
                }
            };

            foreach ( $node->childNodes as $child ) {
                if ( XML_TEXT_NODE === $child->nodeType || XML_CDATA_SECTION_NODE === $child->nodeType ) {
                    $text = (string) preg_replace( '/[ \t\r\n]+/', ' ', str_replace( "\xC2\xA0", ' ', (string) $child->nodeValue ) );
                    $out .= '' === $out || "\n" === substr( $out, -1 ) ? ltrim( $text ) : $text;
                    continue;
                }
                if ( XML_ELEMENT_NODE !== $child->nodeType ) {
                    continue;
                }

                $tag = strtolower( $child->nodeName );
                if ( in_array( $tag, array( 'head', 'style', 'script', 'title', 'meta', 'link', 'img' ), true ) ) {
                    continue;
                }
                if ( 'br' === $tag ) {
                    $out .= "\n";
                    continue;
                }
                if ( 'blockquote' === $tag ) {
                    $inner = '';
                    self::node_text( $child, $inner );
                    $quoted = array_map(
                        static function ( $text ) {
                            return '' === $text ? '>' : '> ' . $text;
                        },
                        explode( "\n", self::tidy( $inner ) )
                    );
                    $line( $out );
                    $out .= "\n" . implode( "\n", $quoted ) . "\n\n";
                    continue;
                }
                if ( 'li' === $tag ) {
                    $line( $out );
                    $out .= '- ';
                    self::node_text( $child, $out );
                    $line( $out );
                    continue;
                }

                $block = in_array( $tag, $blocks, true );
                if ( $block ) {
                    $line( $out );
                }
                self::node_text( $child, $out );
                if ( $block ) {
                    $line( $out );
                }
            }
        }

        public static function tidy( string $text ): string {
            $text  = str_replace( array( "\r\n", "\r" ), "\n", $text );
            $lines = array_map(
                static function ( $line ) {
                    return rtrim( (string) preg_replace( '/^((?:>[ \t]?)*+)(?:[ \t]|\xC2\xA0)+/', '$1', $line ) );
                },
                explode( "\n", $text )
            );

            return trim( (string) preg_replace( "/\n{3,}/", "\n\n", implode( "\n", $lines ) ), "\n" );
        }
    }
}
