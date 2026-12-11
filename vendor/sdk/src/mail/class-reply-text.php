<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Reply_Text' ) ) {
    final class WordPlus_SDK_Mail_Reply_Text {

        const ATTRIBUTIONS = array(
            '/^On\s.{1,300}\swrote:?$/iu',
            '/^Am\s.{1,300}\sschrieb.{0,300}:$/iu',
            '/^Le\s.{1,300}\sa\s[ée]crit\s?:$/iu',
            '/^El\s.{1,300}\sescribi[óo]:?$/iu',
            '/^Op\s.{1,300}\sschreef.{0,300}:$/iu',
            '/^Il\s.{1,300}\sha\sscritto:?$/iu',
            '/^W\sdniu\s.{1,300}\spisze:?$/iu',
            '/^Em\s.{1,300}\sescreveu:?$/iu',
            '/^Den\s.{1,300}\sskrev.{0,300}:$/iu',
            '/^(?=.*[\d@]).{1,300}\s(wrote|schrieb|a écrit|escribió|schreef|ha scritto|napisał\(a\)|napisał|escreveu|skrev|kirjoitti|написал\(а\)|написала|написал|писал\(а\)|писала|писал|пишет|написав\(ла\)|написала|написав|пише)(\s.{0,120})?:$/iu',
        );

        const SEPARATORS = '/^\s*(-{2,}\s*(Original Message|Ursprüngliche Nachricht|Message d.origine|Mensaje original|Oorspronkelijk bericht|Messaggio originale|Wiadomość oryginalna|Mensagem original|Ursprungligt meddelande|Forwarded message|Weitergeleitete Nachricht)\s*-{2,}|_{20,})\s*$/iu';

        const OUTLOOK_FROM = '/^\**(From|Von|De|Van|Da|Od|Från|Fra|Lähettäjä|От)\**\s*:\s*\S/iu';
        const OUTLOOK_NEXT = '/^\**(Sent|Date|Gesendet|Datum|Envoyé|Enviado|Fecha|Verzonden|Inviato|Data|Wysłano|Skickat|Sendt|Lähetetty|Отправлено|To|An|À|Para|Aan|A|Do|Till|Til|Kenelle|Кому|Subject|Betreff|Objet|Asunto|Onderwerp|Oggetto|Temat|Assunto|Ämne|Emne|Aihe|Тема)\**\s*:/iu';

        const ANY_HEADER = '/^\**[^\s:：]{1,24}(\s[^\s:：]{1,24})?\**\s*[:：]\s*\S/u';

        const SENT_FROM = '/^(Sent from (my )?.{1,60}|Sent with .{1,60}|Get Outlook for (iOS|Android).{0,40}|Von meinem .{1,60} gesendet|Gesendet (von|mit) .{1,60}|Envoyé de mon .{1,60}|Envoyé depuis .{1,60}|Enviado desde mi .{1,60}|Enviado do meu .{1,60}|Verzonden (vanaf|met) .{1,60}|Inviato da .{1,60}|Wysłane z .{1,60}|Skickat från .{1,60}|Отправлено с .{1,60})$/iu';

        const TRAILING_ATTRIBUTION = '/^(?=.*\d)(?=.*\S@\S).{8,400}[:：]$/u';

        const HTML_QUOTES = array(
            "//*[contains(concat(' ', normalize-space(@class), ' '), ' gmail_quote ')]",
            "//*[contains(concat(' ', normalize-space(@class), ' '), ' gmail_quote_container ')]",
            "//*[contains(concat(' ', normalize-space(@class), ' '), ' gmail_attr ')]",
            "//blockquote[translate(@type, 'CITE', 'cite')='cite']",
            "//*[contains(concat(' ', normalize-space(@class), ' '), ' moz-cite-prefix ')]",
            "//*[@id='divRplyFwdMsg']",
            "//*[@id='appendonsend']",
            "//*[contains(concat(' ', normalize-space(@class), ' '), ' OutlookMessageHeader ')]",
            "//*[contains(@class, 'yahoo_quoted')]",
            "//*[contains(concat(' ', normalize-space(@class), ' '), ' protonmail_quote ')]",
            "//*[contains(@class, 'zmail_extra')]",
            "//hr[@id='stopSpelling']",
        );

        public static function trim( string $text, array $hints = array() ): string {
            $text = str_replace( array( "\r\n", "\r" ), "\n", $text );
            $ours = self::ours_pattern( (array) ( $hints['ours'] ?? array() ) );
            $from = self::ours_pattern( (array) ( $hints['from'] ?? array() ) );
            $sent = array_values( array_filter( array_map( 'strval', (array) ( $hints['sent'] ?? array() ) ) ) );

            $source = $text;
            $html   = (string) ( $hints['html'] ?? '' );
            if ( '' !== $html ) {
                $before = self::html_before_quote( $html );
                if ( null !== $before ) {
                    $words = WordPlus_SDK_Mail_Mime::html_to_text( $before );
                    if ( '' !== trim( $words ) ) {
                        $source = str_replace( array( "\r\n", "\r" ), "\n", $words );
                    }
                }
            }

            $lines   = explode( "\n", $source );
            $cut     = self::quote_start( $lines, $ours, $from );
            $by_sent = false;
            if ( null === $cut && ! empty( $sent ) ) {
                $cut     = self::sent_start( $lines, $sent );
                $by_sent = null !== $cut;
            }
            $kept = null === $cut ? $lines : array_slice( $lines, 0, $cut );

            $kept = self::without_trailing_quotes( $kept, $ours, $by_sent );
            $kept = self::without_signature( $kept );

            $reply = WordPlus_SDK_Mail_Mime::tidy( implode( "\n", $kept ) );

            return '' !== $reply ? $reply : WordPlus_SDK_Mail_Mime::tidy( $text );
        }

        public static function html_before_quote( string $html ): ?string {
            if ( ! class_exists( 'DOMDocument' ) || ! class_exists( 'DOMXPath' ) ) {
                return null;
            }

            $dom  = WordPlus_SDK_Mail_Mime::html_dom( $html );
            $body = $dom->getElementsByTagName( 'body' )->item( 0 );
            if ( ! $body ) {
                return null;
            }

            $found = ( new DOMXPath( $dom ) )->query( implode( ' | ', self::HTML_QUOTES ) );
            $quote = $found && $found->length > 0 ? $found->item( 0 ) : null;
            if ( ! $quote ) {
                return null;
            }

            for ( $node = $quote; $node && ! $node->isSameNode( $body ); $node = $node->parentNode ) {
                while ( $node->nextSibling ) {
                    $node->parentNode->removeChild( $node->nextSibling );
                }
            }
            $quote->parentNode->removeChild( $quote );

            $out = '';
            foreach ( $body->childNodes as $child ) {
                $out .= (string) $dom->saveHTML( $child );
            }

            return $out;
        }

        private static function ours_pattern( array $addresses ): string {
            $parts = array();
            foreach ( $addresses as $address ) {
                $address = strtolower( trim( (string) $address ) );
                $at      = strrpos( $address, '@' );
                if ( false === $at || 0 === $at ) {
                    continue;
                }
                $local   = (string) strtok( substr( $address, 0, $at ), '+' );
                $parts[] = preg_quote( $local, '/' ) . '(\+[^\s@<>"]*)?@' . preg_quote( substr( $address, $at + 1 ), '/' );
            }

            return empty( $parts ) ? '' : '/(?<![\w.+-])(' . implode( '|', array_unique( $parts ) ) . ')(?![\w-])/iu';
        }

        private static function quote_start( array $lines, string $ours = '', string $from = '' ): ?int {
            $count = count( $lines );

            for ( $i = 0; $i < $count; $i++ ) {
                $line = trim( $lines[ $i ] );
                if ( '' === $line ) {
                    continue;
                }

                if ( preg_match( self::SEPARATORS, $line ) ) {
                    return $i;
                }

                $joined = $line;
                for ( $j = 0; $j < 3 && $i + $j < $count; $j++ ) {
                    if ( $j > 0 ) {
                        $next = trim( $lines[ $i + $j ] );
                        if ( '' === $next || preg_match( '/[.!?。！？]$/u', $joined ) ) {
                            break;
                        }
                        $joined .= ' ' . $next;
                    }
                    if ( mb_strlen( $joined ) > 400 ) {
                        break;
                    }
                    if ( ! self::quote_follows( $lines, $i + $j + 1 ) ) {
                        continue;
                    }
                    if ( '' !== $from && preg_match( $from, $joined ) ) {
                        break;
                    }
                    if ( '' !== $ours && preg_match( $ours, $joined ) && preg_match( '/[:：]$/u', $joined ) ) {
                        return $i;
                    }
                    if ( self::is_attribution( $joined ) ) {
                        return $i;
                    }
                }

                if ( '' !== $ours && preg_match( $ours, $line ) && preg_match( self::ANY_HEADER, $line ) && self::headers_follow( $lines, $i ) ) {
                    return $i;
                }

                if ( preg_match( self::OUTLOOK_FROM, $line ) ) {
                    $seen = 0;
                    for ( $j = $i + 1; $j < min( $count, $i + 6 ); $j++ ) {
                        if ( preg_match( self::OUTLOOK_NEXT, trim( $lines[ $j ] ) ) ) {
                            ++$seen;
                        }
                    }
                    if ( $seen >= 2 ) {
                        return $i;
                    }
                }

                if ( '>' === $line[0] && self::quoted_headers( $lines, $i ) ) {
                    return $i;
                }
            }

            return null;
        }

        private static function quoted_headers( array $lines, int $at ): bool {
            $header = static function ( string $line ): bool {
                $line = trim( (string) preg_replace( '/^[>\s]+/', '', $line ) );
                return (bool) ( preg_match( self::OUTLOOK_FROM, $line ) || preg_match( self::OUTLOOK_NEXT, $line ) );
            };
            if ( ! $header( $lines[ $at ] ) ) {
                return false;
            }

            for ( $j = $at + 1; $j < min( count( $lines ), $at + 5 ); $j++ ) {
                $next = ltrim( $lines[ $j ] );
                if ( '' === $next || '>' !== $next[0] ) {
                    return false;
                }
                if ( $header( $next ) ) {
                    return true;
                }
            }

            return false;
        }

        private static function headers_follow( array $lines, int $at ): bool {
            $seen = 0;
            for ( $j = $at + 1; $j < min( count( $lines ), $at + 6 ); $j++ ) {
                if ( preg_match( self::ANY_HEADER, trim( $lines[ $j ] ) ) ) {
                    ++$seen;
                }
            }

            return $seen >= 2;
        }

        private static function sent_start( array $lines, array $sent ): ?int {
            $best = null;
            foreach ( $sent as $text ) {
                $probes = array();
                foreach ( explode( "\n", str_replace( array( "\r\n", "\r" ), "\n", $text ) ) as $line ) {
                    $line = self::plain( $line );
                    if ( mb_strlen( $line ) >= 20 ) {
                        $probes[] = $line;
                    }
                    if ( count( $probes ) >= 4 ) {
                        break;
                    }
                }
                if ( empty( $probes ) ) {
                    continue;
                }

                $need  = min( 2, count( $probes ) );
                $first = null;
                $found = array();
                foreach ( $lines as $index => $line ) {
                    $line = self::plain( $line );
                    if ( mb_strlen( $line ) < 12 ) {
                        continue;
                    }
                    foreach ( $probes as $key => $probe ) {
                        if ( isset( $found[ $key ] ) ) {
                            continue;
                        }
                        if ( false !== mb_strpos( $probe, $line ) || false !== mb_strpos( $line, $probe ) ) {
                            $found[ $key ] = true;
                            $first         = $first ?? $index;
                            break;
                        }
                    }
                }
                if ( null !== $first && count( $found ) >= $need ) {
                    $known = array_flip( array_filter( array_map( array( __CLASS__, 'plain' ), explode( "\n", str_replace( array( "\r\n", "\r" ), "\n", $text ) ) ) ) );
                    for ( $up = $first - 1; $up >= 0; $up-- ) {
                        $line = self::plain( $lines[ $up ] );
                        if ( '' === $line ) {
                            continue;
                        }
                        if ( ! isset( $known[ $line ] ) ) {
                            break;
                        }
                        $first = $up;
                    }
                    $best = null === $best ? $first : min( $best, $first );
                }
            }

            return $best;
        }

        private static function plain( string $line ): string {
            $line = (string) preg_replace( '/^[\s>]+/u', '', $line );

            return mb_strtolower( trim( (string) preg_replace( '/\s+/u', ' ', str_replace( "\xC2\xA0", ' ', $line ) ) ) );
        }

        private static function quote_follows( array $lines, int $from ): bool {
            $count = count( $lines );

            for ( $i = $from; $i < $count; $i++ ) {
                if ( '' !== trim( $lines[ $i ] ) ) {
                    return true;
                }
            }

            return false;
        }

        private static function without_trailing_quotes( array $lines, string $ours = '', bool $cut = false ): array {
            $end = count( $lines );

            while ( $end > 0 && ( '' === trim( $lines[ $end - 1 ] ) || 0 === strpos( ltrim( $lines[ $end - 1 ] ), '>' ) ) ) {
                --$end;
            }

            $joined = '';
            for ( $start = $end - 1; $start >= 0 && $start >= $end - 3; $start-- ) {
                $line = trim( $lines[ $start ] );
                if ( '' === $line ) {
                    break;
                }
                $joined = '' === $joined ? $line : $line . ' ' . $joined;
                $colon  = (bool) preg_match( '/[:：]$/u', $joined );
                if (
                    preg_match( self::TRAILING_ATTRIBUTION, $joined )
                    || self::is_attribution( $joined )
                    || ( $colon && '' !== $ours && preg_match( $ours, $joined ) )
                    || ( $colon && $cut && $start === $end - 1 && mb_strlen( $joined ) <= 200 )
                ) {
                    return self::without_trailing_quotes( array_slice( $lines, 0, $start ), $ours );
                }
            }

            return array_slice( $lines, 0, $end );
        }

        private static function is_attribution( string $line ): bool {
            foreach ( self::ATTRIBUTIONS as $pattern ) {
                if ( preg_match( $pattern, $line ) ) {
                    return true;
                }
            }

            return false;
        }

        private static function without_signature( array $lines ): array {
            foreach ( $lines as $i => $line ) {
                if ( '--' === rtrim( $line ) || '-- ' === $line ) {
                    $lines = array_slice( $lines, 0, $i );
                    break;
                }
            }

            $end = count( $lines );
            while ( $end > 0 ) {
                $line = trim( $lines[ $end - 1 ] );
                if ( '' === $line || preg_match( self::SENT_FROM, $line ) ) {
                    --$end;
                    continue;
                }
                break;
            }

            return array_slice( $lines, 0, $end );
        }
    }
}
