<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Servers' ) ) {
    final class WordPlus_SDK_Mail_Servers {

        const KNOWN = array(
            'gmail'    => array(
                'name'     => 'Gmail',
                'mark'     => 'G',
                'host'     => 'imap.gmail.com',
                'smtp'     => array(
                    'host'   => 'smtp.gmail.com',
                    'port'   => 465,
                    'secure' => 'ssl',
                ),
                'domains'  => array( 'gmail.com', 'googlemail.com' ),
                'mx'       => array( 'google.com', 'googlemail.com' ),
                'password' => 'app',
                'link'     => 'https://myaccount.google.com/apppasswords',
            ),
            'zoho'     => array(
                'name'     => 'Zoho',
                'mark'     => 'Z',
                'host'     => 'imap.zoho.com',
                'smtp'     => array(
                    'host'   => 'smtp.zoho.com',
                    'port'   => 465,
                    'secure' => 'ssl',
                ),
                'pro'      => true,
                'domains'  => array( 'zoho.com', 'zohomail.com' ),
                'mx'       => array( 'zoho.com', 'zoho.eu', 'zoho.in', 'zoho.com.au', 'zoho.jp' ),
                'password' => 'app',
                'link'     => 'https://accounts.zoho.com/home',
            ),
            'fastmail' => array(
                'name'     => 'Fastmail',
                'mark'     => 'FM',
                'host'     => 'imap.fastmail.com',
                'smtp'     => array(
                    'host'   => 'smtp.fastmail.com',
                    'port'   => 465,
                    'secure' => 'ssl',
                ),
                'domains'  => array( 'fastmail.com', 'fastmail.fm' ),
                'mx'       => array( 'messagingengine.com' ),
                'password' => 'app',
                'link'     => 'https://app.fastmail.com/settings/security',
            ),
            'icloud'   => array(
                'name'     => 'iCloud',
                'mark'     => 'iC',
                'host'     => 'imap.mail.me.com',
                'smtp'     => array(
                    'host'   => 'smtp.mail.me.com',
                    'port'   => 587,
                    'secure' => 'tls',
                ),
                'domains'  => array( 'icloud.com', 'me.com', 'mac.com' ),
                'mx'       => array( 'icloud.com' ),
                'password' => 'app',
                'link'     => 'https://account.apple.com',
            ),
            'yahoo'    => array(
                'name'     => 'Yahoo',
                'mark'     => 'Y',
                'host'     => 'imap.mail.yahoo.com',
                'smtp'     => array(
                    'host'   => 'smtp.mail.yahoo.com',
                    'port'   => 465,
                    'secure' => 'ssl',
                ),
                'domains'  => array( 'yahoo.com', 'ymail.com' ),
                'mx'       => array( 'yahoodns.net' ),
                'password' => 'app',
                'link'     => 'https://login.yahoo.com/account/security',
            ),
        );

        const SMTP = array(
            'ses'      => array(
                'name'    => 'Amazon SES',
                'mark'    => 'SES',
                'host'    => 'email-smtp.{region}.amazonaws.com',
                'port'    => 587,
                'secure'  => 'tls',
                'user'    => 'smtp',
                'regions' => 'aws',
            ),
            'brevo'    => array(
                'name'   => 'Brevo',
                'mark'   => 'BR',
                'host'   => 'smtp-relay.brevo.com',
                'port'   => 587,
                'secure' => 'tls',
                'user'   => 'login',
            ),
            'postmark' => array(
                'name'   => 'Postmark',
                'mark'   => 'PM',
                'host'   => 'smtp.postmarkapp.com',
                'port'   => 587,
                'secure' => 'tls',
                'user'   => 'token',
            ),
            'sendgrid' => array(
                'name'   => 'SendGrid',
                'mark'   => 'SG',
                'host'   => 'smtp.sendgrid.net',
                'port'   => 587,
                'secure' => 'tls',
                'user'   => 'apikey',
            ),
            'mailgun'  => array(
                'name'    => 'Mailgun',
                'mark'    => 'MG',
                'host'    => 'smtp.mailgun.org',
                'port'    => 587,
                'secure'  => 'tls',
                'user'    => 'login',
                'regions' => array(
                    'us' => 'smtp.mailgun.org',
                    'eu' => 'smtp.eu.mailgun.org',
                ),
            ),
            'smtp2go'  => array(
                'name'    => 'SMTP2GO',
                'mark'    => 'S2',
                'host'    => 'mail.smtp2go.com',
                'port'    => 587,
                'secure'  => 'tls',
                'user'    => 'login',
                'regions' => array(
                    'us' => 'mail-us.smtp2go.com',
                    'eu' => 'mail-eu.smtp2go.com',
                    'au' => 'mail-au.smtp2go.com',
                ),
            ),
            'zoho'     => array(
                'name'    => 'Zoho',
                'mark'    => 'Z',
                'host'    => 'smtp.zoho.com',
                'port'    => 465,
                'secure'  => 'ssl',
                'user'    => '',
                'regions' => array(
                    'personal' => 'smtp.zoho.com',
                    'domain'   => 'smtppro.zoho.com',
                ),
            ),
            'google'   => array(
                'name'   => 'Google',
                'mark'   => 'G',
                'host'   => 'smtp.gmail.com',
                'port'   => 465,
                'secure' => 'ssl',
                'user'   => '',
            ),
            'host'     => array(
                'name'   => '',
                'mark'   => '@',
                'host'   => '',
                'port'   => 587,
                'secure' => 'tls',
                'user'   => '',
            ),
        );

        const KEEP = HOUR_IN_SECONDS;

        public static function preset( string $preset, string $region = '' ): array {
            if ( ! isset( self::SMTP[ $preset ] ) ) {
                return array(
                    'host'   => '',
                    'port'   => 587,
                    'secure' => 'tls',
                );
            }
            $one  = self::SMTP[ $preset ];
            $host = (string) $one['host'];
            if ( 'aws' === ( $one['regions'] ?? '' ) ) {
                $host = str_replace( '{region}', class_exists( 'WordPlus_SDK_Mail_Aws' ) && WordPlus_SDK_Mail_Aws::is_region( $region ) ? $region : 'us-east-1', $host );
            } elseif ( is_array( $one['regions'] ?? null ) && isset( $one['regions'][ $region ] ) ) {
                $host = (string) $one['regions'][ $region ];
            }

            return array(
                'host'   => $host,
                'port'   => (int) $one['port'],
                'secure' => (string) $one['secure'],
            );
        }

        public static function find( string $address ): array {
            $domain = strtolower( substr( (string) strrchr( trim( $address ), '@' ), 1 ) );
            $none   = self::none( $domain );

            if ( ! preg_match( '/^(?=.{3,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $domain ) ) {
                return $none;
            }

            foreach ( self::KNOWN as $key => $service ) {
                if ( in_array( $domain, $service['domains'], true ) ) {
                    return self::service( (string) $key, $service, $domain );
                }
            }

            $cache = 'wordplus_mail_mx5_' . md5( $domain );
            $found = get_transient( $cache );
            if ( is_array( $found ) && isset( $found['host'], $found['smtp'] ) ) {
                return $found;
            }

            $found = self::from_records( $domain, self::records( $domain ) ) ?? $none;
            set_transient( $cache, $found, self::KEEP );

            return $found;
        }

        private static function none( string $domain ): array {
            return array(
                'host'     => '',
                'port'     => 993,
                'found'    => '',
                'service'  => '',
                'domain'   => $domain,
                'key'      => '',
                'mark'     => '',
                'smtp'     => array(
                    'host'   => '',
                    'port'   => 587,
                    'secure' => 'tls',
                ),
                'password' => 'own',
                'link'     => '',
            );
        }

        private static function from_records( string $domain, array $records ): ?array {
            $mx = self::lowest( (array) ( $records['mx'] ?? array() ) );

            if ( null !== $mx && ( 'outlook.com' === $mx['target'] || '.outlook.com' === substr( $mx['target'], -12 ) ) ) {
                return self::none( $domain );
            }

            if ( null !== $mx ) {
                foreach ( self::KNOWN as $key => $service ) {
                    foreach ( $service['mx'] as $end ) {
                        if ( $mx['target'] === $end || substr( $mx['target'], -strlen( $end ) - 1 ) === '.' . $end ) {
                            $found = self::service( (string) $key, $service, $domain );
                            if ( ! empty( $service['pro'] ) ) {
                                $found['host']         = 'imappro.' . $end;
                                $found['smtp']['host'] = 'smtppro.' . $end;
                            }
                            return $found;
                        }
                    }
                }
            }

            $none = self::none( $domain );
            $srv  = self::lowest( (array) ( $records['srv'] ?? array() ) );
            $sub  = self::lowest( (array) ( $records['submission'] ?? array() ) );
            $smtp = null !== $sub && '' !== $sub['target'] && '.' !== $sub['target']
                ? array(
                    'host'   => $sub['target'],
                    'port'   => $sub['port'] > 0 ? $sub['port'] : 587,
                    'secure' => 465 === $sub['port'] ? 'ssl' : 'tls',
                )
                : null;

            if ( null !== $srv && '' !== $srv['target'] && '.' !== $srv['target'] ) {
                return array_merge(
                    $none,
                    array(
                        'host'  => $srv['target'],
                        'port'  => $srv['port'] > 0 ? $srv['port'] : 993,
                        'found' => 'srv',
                        'smtp'  => $smtp ?? array(
                            'host'   => $srv['target'],
                            'port'   => 587,
                            'secure' => 'tls',
                        ),
                    )
                );
            }

            if ( null !== $mx ) {
                return array_merge(
                    $none,
                    array(
                        'host'  => $mx['target'],
                        'port'  => 993,
                        'found' => 'mx',
                        'smtp'  => $smtp ?? array(
                            'host'   => $mx['target'],
                            'port'   => 587,
                            'secure' => 'tls',
                        ),
                    )
                );
            }

            return null;
        }

        private static function service( string $key, array $service, string $domain ): array {
            return array(
                'host'     => (string) $service['host'],
                'port'     => 993,
                'found'    => 'service',
                'service'  => (string) $service['name'],
                'domain'   => $domain,
                'key'      => $key,
                'mark'     => (string) $service['mark'],
                'smtp'     => (array) $service['smtp'],
                'password' => (string) $service['password'],
                'link'     => (string) $service['link'],
            );
        }

        private static function lowest( array $records ): ?array {
            $best = null;

            foreach ( $records as $record ) {
                $target = strtolower( rtrim( (string) ( $record['target'] ?? '' ), '.' ) );
                if ( '' === $target || ! preg_match( '/^[a-z0-9.-]+$/', $target ) ) {
                    continue;
                }
                $pri = (int) ( $record['pri'] ?? 0 );
                if ( null === $best || $pri < $best['pri'] ) {
                    $best = array(
                        'target' => $target,
                        'pri'    => $pri,
                        'port'   => (int) ( $record['port'] ?? 0 ),
                    );
                }
            }

            return $best;
        }

        private static function records( string $domain ): array {
            $given = apply_filters( 'wordplus_mail_records', null, $domain );
            if ( is_array( $given ) ) {
                return $given;
            }

            if ( ! function_exists( 'dns_get_record' ) ) {
                return array();
            }

            $srv = @dns_get_record( '_imaps._tcp.' . $domain, DNS_SRV );
            $sub = @dns_get_record( '_submission._tcp.' . $domain, DNS_SRV );
            $mx  = @dns_get_record( $domain, DNS_MX );

            return array(
                'srv'        => is_array( $srv ) ? $srv : array(),
                'submission' => is_array( $sub ) ? $sub : array(),
                'mx'         => is_array( $mx ) ? $mx : array(),
            );
        }
    }
}
