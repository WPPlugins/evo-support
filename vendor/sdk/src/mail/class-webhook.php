<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Mail_Webhook' ) ) {
    final class WordPlus_SDK_Mail_Webhook {

        const PROVIDERS = array( 'mailgun', 'postmark', 'sendgrid', 'ses' );

        const MIN_KEY = 32;

        const SNS_HOST = '/^sns\.[a-z0-9-]+\.amazonaws\.com(\.cn)?$/';

        const SNS_MAX = 1048576;

        const PAYLOAD_MAX = 33554432;

        private $account;

        public function __construct( $account ) {
            $this->account = $account;
        }

        public function routes(): void {
            $route = $this->route();
            $ns    = (string) $this->account->arg( 'namespace' );
            if ( '' !== $route ) {
                register_rest_route(
                    $ns,
                    $route,
                    array(
                        'methods'             => 'POST',
                        'callback'            => array( $this, 'receive' ),
                        'permission_callback' => array( $this, 'is_provider' ),
                    )
                );

                register_rest_route(
                    $ns,
                    $route . '/(?P<service>[a-z0-9-]+)',
                    array(
                        'methods'             => 'POST',
                        'callback'            => array( $this, 'receive_service' ),
                        'permission_callback' => array( $this, 'is_service' ),
                    )
                );
            }

            $open = $this->open_route();
            if ( '' !== $open ) {
                register_rest_route(
                    $ns,
                    $open . '/(?P<key>[a-f0-9]{40})/(?P<sig>[a-f0-9]{16})',
                    array(
                        'methods'             => 'GET',
                        'callback'            => array( $this, 'pixel' ),
                        'permission_callback' => array( $this, 'is_pixel' ),
                    )
                );
            }
        }

        const SPARKPOST_MAX = 29360128;

        const CLOUDFLARE_MAX = 26214400;

        const CLOUDFLARE_FRESH = 300;

        const SNS_EMAIL_MAX = 153600;

        private function service_of( WP_REST_Request $request ): ?array {
            $id = sanitize_key( (string) $request->get_param( 'service' ) );
            if ( '' === $id || ! class_exists( 'WordPlus_SDK_Mail_Services' ) ) {
                return null;
            }
            $record = $this->account->services()->get( $id );

            return $record && ! empty( WordPlus_SDK_Mail_Services::KINDS[ $record['kind'] ]['receive'] ) ? $record : null;
        }

        public function is_service( WP_REST_Request $request ) {
            $service = $this->service_of( $request );
            if ( ! $service ) {
                return $this->account->error( 'inbound_off', __( 'Replies from a mail provider are not set up on this site.', 'wordplus-sdk' ), 403 );
            }
            $key = $this->account->services()->secret( $service['id'], 'inbound' );
            if ( '' === $key ) {
                return $this->account->error( 'inbound_off', __( 'Replies from a mail provider are not set up on this site.', 'wordplus-sdk' ), 403 );
            }

            $max = array(
                'ses'        => self::SNS_MAX,
                'sparkpost'  => self::SPARKPOST_MAX,
                'cloudflare' => self::CLOUDFLARE_MAX,
            );
            if ( self::size( $request ) > ( $max[ $service['kind'] ] ?? self::PAYLOAD_MAX ) ) {
                return $this->account->error( 'inbound_size', __( 'This request is larger than a mail provider sends.', 'wordplus-sdk' ), 413 );
            }

            return $this->proven( $service['kind'], $request, $key ) ? true : $this->account->error( 'inbound_signature', __( 'This request was not signed by the mail provider of this site.', 'wordplus-sdk' ), 401 );
        }

        private function proven( string $kind, WP_REST_Request $request, string $key ): bool {
            switch ( $kind ) {
                case 'mailgun':
                    return self::mailgun_signed( $request, $key );
                case 'ses':
                    $message = self::sns( $request );
                    return null !== $message && self::topic_of( $key, (string) ( $message['TopicArn'] ?? '' ) ) && self::sns_signed( $message );
                case 'sparkpost':
                    $given = (string) $request->get_header( 'x_messagesystems_webhook_token' );
                    return '' !== $given && strlen( $key ) >= self::MIN_KEY && hash_equals( $key, $given );
                case 'cloudflare':
                    return self::cloudflare_signed( $request, $key );
                case 'postmark':
                case 'sendgrid':
                    return self::key_given( $request, $key );
            }

            return false;
        }

        private static function topic_of( string $kept, string $topic ): bool {
            if ( '' === $topic ) {
                return false;
            }
            foreach ( preg_split( '/[\s,]+/', trim( $kept ) ) ?: array() as $arn ) {
                if ( '' !== $arn && hash_equals( $arn, $topic ) ) {
                    return true;
                }
            }

            return false;
        }

        private static function cloudflare_signed( WP_REST_Request $request, string $key ): bool {
            $time      = (string) $request->get_header( 'x_wordplus_timestamp' );
            $signature = strtolower( (string) $request->get_header( 'x_wordplus_signature' ) );

            if ( strlen( $key ) < self::MIN_KEY || '' === $signature || ! ctype_digit( $time ) || abs( time() - (int) $time ) > self::CLOUDFLARE_FRESH ) {
                return false;
            }
            if ( ! hash_equals( hash_hmac( 'sha256', $time . '.' . (string) $request->get_body(), $key ), $signature ) ) {
                return false;
            }

            return false === get_transient( 'wordplus_mail_cf_' . sha1( $signature ) );
        }

        public function receive_service( WP_REST_Request $request ) {
            $service = $this->service_of( $request );
            if ( ! $service ) {
                return $this->account->error( 'inbound_off', __( 'Replies from a mail provider are not set up on this site.', 'wordplus-sdk' ), 403 );
            }

            $answer = $this->take_service( $service, $request );

            if ( $answer instanceof WP_REST_Response && 200 === $answer->get_status() ) {
                if ( 'mailgun' === $service['kind'] ) {
                    self::mailgun_spend( $request );
                } elseif ( 'cloudflare' === $service['kind'] ) {
                    set_transient( 'wordplus_mail_cf_' . sha1( strtolower( (string) $request->get_header( 'x_wordplus_signature' ) ) ), 1, 2 * self::CLOUDFLARE_FRESH );
                }
            }

            return $answer;
        }

        private function take_service( array $service, WP_REST_Request $request ) {
            $kind = $service['kind'];

            if ( 'ses' === $kind ) {
                return $this->receive_sns( (array) self::sns( $request ), $service );
            }

            $json = in_array( $kind, array( 'mailgun', 'postmark', 'sendgrid', 'sparkpost' ), true ) ? self::json( $request ) : null;
            if ( WordPlus_SDK_Mail_Events::is_event( $kind, $json ) ) {
                return self::answer( $this->account->events()->take( $kind, (array) $json ) );
            }

            switch ( $kind ) {
                case 'mailgun':
                    $emails = array( self::mailgun_email( $request ) );
                    break;
                case 'postmark':
                    $emails = array( self::postmark_email( $request ) );
                    break;
                case 'sendgrid':
                    $emails = array( self::sendgrid_email( $request ) );
                    break;
                case 'sparkpost':
                    $emails = self::sparkpost_emails( is_array( $json ) ? $json : array() );
                    break;
                case 'cloudflare':
                    $emails = array( self::cloudflare_email( $request ) );
                    break;
                default:
                    $emails = array();
            }

            $emails = array_values( array_filter( $emails ) );
            if ( empty( $emails ) ) {
                return $this->account->error( 'inbound_empty', __( 'No email came with this request.', 'wordplus-sdk' ), 400 );
            }

            $results = array();
            foreach ( $emails as $email ) {
                $results[] = $this->account->receive( self::from_service( $email, $service ), 'provider' );
            }

            return self::answer( implode( ',', $results ) );
        }

        private static function from_service( array $email, array $service ): array {
            $email['via_service'] = (string) $service['id'];

            return $email;
        }

        private static function json( WP_REST_Request $request ) {
            $json = $request->get_json_params();
            if ( is_array( $json ) && ! empty( $json ) ) {
                return $json;
            }
            $body = (string) $request->get_body();
            if ( '' === $body || ( '[' !== $body[0] && '{' !== $body[0] ) ) {
                return null;
            }
            $json = json_decode( $body, true );

            return is_array( $json ) ? $json : null;
        }

        private static function sparkpost_emails( array $json ): array {
            $out = array();
            foreach ( $json as $item ) {
                $relay = is_array( $item ) ? (array) ( $item['msys']['relay_message'] ?? array() ) : array();
                $raw   = (string) ( $relay['content']['email_rfc822'] ?? '' );
                if ( '' === $raw ) {
                    continue;
                }
                if ( ! empty( $relay['content']['email_rfc822_is_base64'] ) ) {
                    $raw = (string) base64_decode( $raw );
                }
                $out[] = self::with_recipient( self::parse( $raw ), (string) ( $relay['rcpt_to'] ?? '' ) );
            }

            return $out;
        }

        private static function cloudflare_email( WP_REST_Request $request ): ?array {
            $raw = (string) $request->get_body();
            if ( '' === trim( $raw ) ) {
                return null;
            }

            return self::with_recipient( self::parse( $raw ), (string) $request->get_header( 'x_wordplus_to' ) );
        }

        private static function with_recipient( array $email, string $recipient ): array {
            $taken = WordPlus_SDK_Mail_Mime::addresses( $recipient );
            if ( ! empty( $taken ) ) {
                $email['headers']['x-original-to'] = array_merge( array( $recipient ), (array) ( $email['headers']['x-original-to'] ?? array() ) );
                $email['recipients']               = array_values( array_unique( array_merge( (array) ( $email['recipients'] ?? array() ), $taken ) ) );
            }

            return $email;
        }

        public function make_service_key( string $service ) {
            $record = $this->account->services()->get( $service );
            if ( ! $record || ! in_array( $record['kind'], array( 'postmark', 'sendgrid', 'sparkpost', 'cloudflare' ), true ) ) {
                return $this->account->error( 'key_make', __( 'Only the key of Postmark, SendGrid, SparkPost or Cloudflare is made here. Give the signing key of your provider.', 'wordplus-sdk' ), 400 );
            }

            $key = wp_generate_password( 48, false );
            $this->account->save_secret( WordPlus_SDK_Mail_Services::secret_name( $record['id'], 'inbound' ), $key );
            $url = $this->service_url( $record['id'] );

            return array(
                'key'    => $key,
                'url'    => in_array( $record['kind'], array( 'postmark', 'sendgrid' ), true ) ? $this->service_address_with( $record['kind'], $record['id'], $key ) : $url,
                'worker' => 'cloudflare' === $record['kind'] ? self::cloudflare_worker( $url ) : '',
            );
        }

        public function service_address_with( string $kind, string $service, string $key ): string {
            $url = $this->service_url( $service );
            if ( '' === $url ) {
                return '';
            }

            return 'postmark' === $kind
                ? (string) preg_replace( '#^(https?://)#', '$1inbound:' . rawurlencode( $key ) . '@', $url )
                : add_query_arg( 'key', rawurlencode( $key ), $url );
        }

        public static function cloudflare_worker( string $url ): string {
            $url = wp_json_encode( esc_url_raw( $url ) );

            return implode(
                "\n",
                array(
                    '// WordPlus: brings each email of this address to your site, signed with WORDPLUS_KEY.',
                    'export default {',
                    '  async email(message, env, ctx) {',
                    '    const raw = new Uint8Array(await new Response(message.raw).arrayBuffer());',
                    '    const time = String(Math.floor(Date.now() / 1000));',
                    "    const key = await crypto.subtle.importKey('raw', new TextEncoder().encode(env.WORDPLUS_KEY), { name: 'HMAC', hash: 'SHA-256' }, false, ['sign']);",
                    "    const head = new TextEncoder().encode(time + '.');",
                    '    const signed = new Uint8Array(head.length + raw.length);',
                    '    signed.set(head, 0);',
                    '    signed.set(raw, head.length);',
                    "    const signature = [...new Uint8Array(await crypto.subtle.sign('HMAC', key, signed))].map((b) => b.toString(16).padStart(2, '0')).join('');",
                    '    const answer = await fetch(' . $url . ', {',
                    "      method: 'POST',",
                    "      headers: { 'Content-Type': 'message/rfc822', 'X-WordPlus-Timestamp': time, 'X-WordPlus-Signature': signature, 'X-WordPlus-To': message.to },",
                    '      body: raw,',
                    '    });',
                    '    if (!answer.ok) {',
                    "      message.setReject('This address could not take the email now');",
                    '    }',
                    '  },',
                    '};',
                    '',
                )
            );
        }

        public static function service_hint( string $kind ): string {
            switch ( $kind ) {
                case 'mailgun':
                    return __( 'Paste this address into a route of Mailgun that forwards to it, and into its webhooks of delivered, failed, complained and opened emails. Each post is checked with the HTTP webhook signing key of the account.', 'wordplus-sdk' );
                case 'postmark':
                    return __( 'Paste this address, with the key in it, into the inbound webhook of your Postmark server, and into its webhooks of delivery, bounce, spam complaint and open.', 'wordplus-sdk' );
                case 'sendgrid':
                    return __( 'Paste this address, with the key at its end, into the Inbound Parse of SendGrid with Send raw on, and into its Event Webhook.', 'wordplus-sdk' );
                case 'ses':
                    return __( 'Subscribe this address to the Amazon SNS topic of your receipt rule, and to the topic of the notices of your identity. Through SNS an email over 150 KB bounces, so let the rule save emails to S3 and notify the topic: this site reads them from S3 with the key of the account.', 'wordplus-sdk' );
                case 'sparkpost':
                    return __( 'Paste this address into a relay webhook of SparkPost, with the key as its authentication token, and into its webhooks of delivery, bounce, spam complaint and open with the same token.', 'wordplus-sdk' );
                case 'cloudflare':
                    return __( 'In Cloudflare, make a Worker with the script below and the key as its variable WORDPLUS_KEY, then route the address to the Worker in Email Routing.', 'wordplus-sdk' );
            }

            return '';
        }

        const OPEN_EVERY = 60;

        private function open_route(): string {
            $routes = (array) $this->account->arg( 'routes' );

            return '' === (string) $this->account->arg( 'namespace' ) ? '' : (string) ( $routes['open'] ?? '' );
        }

        private function pixel_signature( string $key ): string {
            return substr( hash_hmac( 'sha256', strtolower( $key ), wp_salt( 'auth' ) . '|' . $this->account->plugin() ), 0, 16 );
        }

        public function pixel_url( string $key ): string {
            $route = $this->open_route();
            $key   = strtolower( $key );
            if ( '' === $route || ! preg_match( '/^[a-f0-9]{40}$/', $key ) ) {
                return '';
            }

            return esc_url_raw( rest_url( $this->account->arg( 'namespace' ) . $route . '/' . $key . '/' . $this->pixel_signature( $key ) ) );
        }

        public function is_pixel( WP_REST_Request $request ) {
            $key = strtolower( (string) $request->get_param( 'key' ) );
            $sig = strtolower( (string) $request->get_param( 'sig' ) );

            return preg_match( '/^[a-f0-9]{40}$/', $key ) && hash_equals( $this->pixel_signature( $key ), $sig )
                ? true
                : $this->account->error( 'pixel', __( 'This address was not made by this site.', 'wordplus-sdk' ), 404 );
        }

        public function pixel( WP_REST_Request $request ): WP_REST_Response {
            $key  = strtolower( (string) $request->get_param( 'key' ) );
            $seen = 'wordplus_mail_px_' . substr( sha1( $this->account->plugin() . $key ), 0, 24 );

            if ( false === get_transient( $seen ) ) {
                set_transient( $seen, 1, self::OPEN_EVERY );
                $row = $this->account->log()->by_keys( array( $key ), 'out' );
                if ( $row ) {
                    $this->account->log()->opened( (int) $row['id'] );
                }
            }

            $response = new WP_REST_Response( null, 302 );
            $response->header( 'Location', includes_url( 'images/blank.gif' ) );
            $response->header( 'Cache-Control', 'no-store, private' );

            return $response;
        }

        private function route(): string {
            $routes = (array) $this->account->arg( 'routes' );

            return '' === (string) $this->account->arg( 'namespace' ) ? '' : (string) ( $routes['inbound'] ?? '' );
        }

        public function url(): string {
            $route = $this->route();

            return '' === $route ? '' : esc_url_raw( rest_url( $this->account->arg( 'namespace' ) . $route ) );
        }

        public function service_url( string $service ): string {
            $route = $this->route();

            return '' === $route || '' === sanitize_key( $service ) ? '' : esc_url_raw( rest_url( $this->account->arg( 'namespace' ) . $route . '/' . sanitize_key( $service ) ) );
        }

        public function hint( string $provider = '' ): string {
            $provider = in_array( $provider, self::PROVIDERS, true ) ? $provider : $this->account->settings()['provider'];

            switch ( $provider ) {
                case 'postmark':
                    /* translators: %s: the address with the key as its password */
                    return sprintf( __( 'Postmark signs nothing it posts, and takes a user name and password in the address of a webhook (HTTP Basic). Make a key here and give Postmark the address it shows, with the key as its password: %s', 'wordplus-sdk' ), $this->address_with( 'postmark', 'your-key' ) );
                case 'sendgrid':
                    /* translators: %s: the address with the key at its end */
                    return sprintf( __( 'SendGrid signs the raw body of a post, which this site cannot read whole, and its documents show no password in the address. Make a key here and give SendGrid the address it shows, with the key at its end: %s', 'wordplus-sdk' ), $this->address_with( 'sendgrid', 'your-key' ) );
                case 'ses':
                    return __( 'The ARN of the Amazon SNS topic your receipt rule posts to. Each post is checked by the certificate of Amazon SNS.', 'wordplus-sdk' );
                default:
                    return __( 'The HTTP webhook signing key of your Mailgun account. Each post is checked by its signature.', 'wordplus-sdk' );
            }
        }

        public function address_with( string $provider, string $key ): string {
            $url = $this->url();
            if ( '' === $url ) {
                return '';
            }

            return 'postmark' === $provider
                ? (string) preg_replace( '#^(https?://)#', '$1inbound:' . rawurlencode( $key ) . '@', $url )
                : add_query_arg( 'key', rawurlencode( $key ), $url );
        }

        public function is_provider( WP_REST_Request $request ) {
            $key = $this->account->secret( 'inbound' );
            if ( '' === $key ) {
                return $this->account->error( 'inbound_off', __( 'Replies from a mail provider are not set up on this site.', 'wordplus-sdk' ), 403 );
            }

            $provider = $this->provider();

            if ( self::size( $request ) > ( 'ses' === $provider ? self::SNS_MAX : self::PAYLOAD_MAX ) ) {
                return $this->account->error( 'inbound_size', __( 'This request is larger than a mail provider sends.', 'wordplus-sdk' ), 413 );
            }

            switch ( $provider ) {
                case 'mailgun':
                    $signed = self::mailgun_signed( $request, $key );
                    break;
                case 'ses':
                    $message = self::sns( $request );
                    $signed  = null !== $message && hash_equals( $key, (string) ( $message['TopicArn'] ?? '' ) ) && self::sns_signed( $message );
                    break;
                default:
                    $signed = self::key_given( $request, $key );
            }

            return $signed ? true : $this->account->error( 'inbound_signature', __( 'This request was not signed by the mail provider of this site.', 'wordplus-sdk' ), 401 );
        }

        public function receive( WP_REST_Request $request ) {
            $answer = $this->take( $request );

            if ( 'mailgun' === $this->provider() && $answer instanceof WP_REST_Response && 200 === $answer->get_status() ) {
                self::mailgun_spend( $request );
            }

            return $answer;
        }

        private function take( WP_REST_Request $request ) {
            $provider = $this->provider();

            if ( 'ses' === $provider ) {
                return $this->receive_sns( (array) self::sns( $request ) );
            }

            $json = in_array( $provider, array( 'mailgun', 'postmark', 'sendgrid' ), true ) ? self::json( $request ) : null;
            if ( WordPlus_SDK_Mail_Events::is_event( $provider, $json ) ) {
                return self::answer( $this->account->events()->take( $provider, (array) $json ) );
            }

            switch ( $provider ) {
                case 'mailgun':
                    $email = self::mailgun_email( $request );
                    break;
                case 'postmark':
                    $email = self::postmark_email( $request );
                    break;
                default:
                    $email = self::sendgrid_email( $request );
            }

            if ( null === $email ) {
                return $this->account->error( 'inbound_empty', __( 'No email came with this request.', 'wordplus-sdk' ), 400 );
            }

            return self::answer( $this->account->receive( $email, 'provider' ) );
        }

        private static function size( WP_REST_Request $request ): int {
            return max( strlen( (string) $request->get_body() ), (int) $request->get_header( 'content_length' ) );
        }

        private static function parse( string $raw ): array {
            $large = strlen( $raw ) > WordPlus_SDK_Mail_Mailbox::MAX_BYTES;

            return WordPlus_SDK_Mail_Mime::parse( $large ? substr( $raw, 0, WordPlus_SDK_Mail_Mailbox::PART_BYTES ) : $raw, $large );
        }

        private function provider(): string {
            return $this->account->settings()['provider'];
        }

        private static function answer( string $result ): WP_REST_Response {
            return new WP_REST_Response( array( 'result' => $result ) );
        }

        private static function mailgun_signed( WP_REST_Request $request, string $key ): bool {
            $json = $request->get_json_params();
            $sign = is_array( $json ) && isset( $json['signature'] ) && is_array( $json['signature'] ) ? $json['signature'] : array(
                'timestamp' => $request->get_param( 'timestamp' ),
                'token'     => $request->get_param( 'token' ),
                'signature' => $request->get_param( 'signature' ),
            );

            $timestamp = (string) ( $sign['timestamp'] ?? '' );
            $token     = (string) ( $sign['token'] ?? '' );
            $signature = strtolower( (string) ( $sign['signature'] ?? '' ) );

            if ( '' === $timestamp || '' === $token || '' === $signature || ! ctype_digit( $timestamp ) ) {
                return false;
            }

            if ( ! hash_equals( hash_hmac( 'sha256', $timestamp . $token, $key ), $signature ) ) {
                return false;
            }

            if ( abs( time() - (int) $timestamp ) > self::MAILGUN_FRESH ) {
                return false;
            }

            $seen  = get_transient( self::mailgun_seen( $token ) );
            $print = self::mailgun_print( $request );

            if ( false === $seen ) {
                set_transient( self::mailgun_seen( $token ), $print, 2 * self::MAILGUN_FRESH );

                return true;
            }

            return is_string( $seen ) && hash_equals( $seen, $print );
        }

        private static function mailgun_print( WP_REST_Request $request ): string {
            $files = array();
            foreach ( (array) $request->get_file_params() as $field => $file ) {
                $files[ $field ] = is_array( $file ) ? array( $file['name'] ?? '', $file['type'] ?? '', $file['size'] ?? '' ) : '';
            }

            return hash( 'sha256', (string) $request->get_body() . "\n" . http_build_query( (array) $request->get_body_params() ) . "\n" . http_build_query( $files ) );
        }

        const MAILGUN_FRESH = 32400;

        private static function mailgun_seen( string $token ): string {
            return 'wordplus_mail_mg_' . sha1( $token );
        }

        private static function mailgun_spend( WP_REST_Request $request ): void {
            $json  = $request->get_json_params();
            $sign  = is_array( $json ) && isset( $json['signature'] ) && is_array( $json['signature'] ) ? $json['signature'] : array( 'token' => $request->get_param( 'token' ) );
            $token = (string) ( $sign['token'] ?? '' );

            if ( '' !== $token ) {
                set_transient( self::mailgun_seen( $token ), 1, 2 * self::MAILGUN_FRESH );
            }
        }

        private static function key_given( WP_REST_Request $request, string $key ): bool {
            $given = '';
            $auth  = (string) $request->get_header( 'authorization' );

            if ( 0 === stripos( $auth, 'basic ' ) ) {
                $pair  = (string) base64_decode( trim( substr( $auth, 6 ) ) );
                $colon = strpos( $pair, ':' );
                $given = false === $colon ? '' : substr( $pair, $colon + 1 );
            }
            if ( '' === $given ) {
                $query = $request->get_query_params();
                $given = isset( $query['key'] ) && is_string( $query['key'] ) ? $query['key'] : '';
            }

            return '' !== $given && strlen( $key ) >= self::MIN_KEY && hash_equals( $key, $given );
        }

        private static function sns( WP_REST_Request $request ): ?array {
            $message = json_decode( (string) $request->get_body(), true );

            return is_array( $message ) && isset( $message['Type'] ) ? $message : null;
        }

        public static function sns_signed( array $message ): bool {
            $type      = (string) ( $message['Type'] ?? '' );
            $fields    = 'Notification' === $type
                ? array( 'Message', 'MessageId', 'Subject', 'Timestamp', 'TopicArn', 'Type' )
                : ( in_array( $type, array( 'SubscriptionConfirmation', 'UnsubscribeConfirmation' ), true ) ? array( 'Message', 'MessageId', 'SubscribeURL', 'Timestamp', 'Token', 'TopicArn', 'Type' ) : null );
            $version   = (string) ( $message['SignatureVersion'] ?? '' );
            $algorithm = '1' === $version ? OPENSSL_ALGO_SHA1 : ( '2' === $version ? OPENSSL_ALGO_SHA256 : null );
            $signature = base64_decode( (string) ( $message['Signature'] ?? '' ), true );

            if ( null === $fields || null === $algorithm || false === $signature || '' === $signature ) {
                return false;
            }

            $text = '';
            foreach ( $fields as $field ) {
                if ( 'Subject' === $field && ! isset( $message['Subject'] ) ) {
                    continue;
                }
                if ( ! isset( $message[ $field ] ) || ! is_string( $message[ $field ] ) ) {
                    return false;
                }
                $text .= $field . "\n" . $message[ $field ] . "\n";
            }

            $certificate = self::sns_certificate( (string) ( $message['SigningCertURL'] ?? '' ) );

            return null !== $certificate && 1 === openssl_verify( $text, $signature, $certificate, $algorithm );
        }

        public static function is_sns_url( string $url ): bool {
            $parts = wp_parse_url( $url );

            return is_array( $parts ) && 'https' === ( $parts['scheme'] ?? '' ) && ! isset( $parts['port'] ) && ! isset( $parts['user'] )
                && 1 === preg_match( self::SNS_HOST, strtolower( (string) ( $parts['host'] ?? '' ) ) );
        }

        private static function sns_certificate( string $url ): ?string {
            if ( ! self::is_sns_url( $url ) || '.pem' !== substr( (string) wp_parse_url( $url, PHP_URL_PATH ), -4 ) ) {
                return null;
            }

            $cache = 'wordplus_mail_sns_' . md5( $url );
            $pem   = get_transient( $cache );

            if ( ! is_string( $pem ) || '' === $pem ) {
                $response = wp_remote_get( $url, array( 'timeout' => 10 ) );
                if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
                    return null;
                }
                $pem = (string) wp_remote_retrieve_body( $response );
                if ( false === strpos( $pem, '-----BEGIN CERTIFICATE-----' ) ) {
                    return null;
                }
                set_transient( $cache, $pem, DAY_IN_SECONDS );
            }

            return $pem;
        }

        private function receive_sns( array $message, ?array $service = null ) {
            $type = (string) ( $message['Type'] ?? '' );

            if ( 'SubscriptionConfirmation' === $type ) {
                $url = (string) ( $message['SubscribeURL'] ?? '' );
                if ( ! self::is_sns_url( $url ) ) {
                    return $this->account->error( 'inbound_sns', __( 'This subscription is not from Amazon SNS.', 'wordplus-sdk' ), 400 );
                }
                $response = wp_remote_get( $url, array( 'timeout' => 10 ) );
                return self::answer( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ? 'subscribed' : 'not_subscribed' );
            }

            if ( 'Notification' !== $type ) {
                return self::answer( 'other' );
            }

            $notice = json_decode( (string) ( $message['Message'] ?? '' ), true );
            if ( ! is_array( $notice ) ) {
                return self::answer( 'other' );
            }

            $kind = (string) ( $notice['notificationType'] ?? $notice['eventType'] ?? '' );

            if ( 'Received' !== $kind ) {
                $result = $this->account->events()->take_ses( $notice, (string) ( $message['MessageId'] ?? '' ) );
                return self::answer( '' !== $result ? $result : 'other' );
            }

            $action = (array) ( $notice['receipt']['action'] ?? array() );
            if ( isset( $notice['content'] ) ) {
                $encoding = strtoupper( (string) ( $action['encoding'] ?? 'UTF8' ) );
                $raw      = 'BASE64' === $encoding ? (string) base64_decode( (string) $notice['content'] ) : (string) $notice['content'];
            } elseif ( 'S3' === ( $action['type'] ?? '' ) && null !== $service ) {
                $raw = $this->s3_email( $service, (string) ( $action['bucketName'] ?? '' ), (string) ( $action['objectKey'] ?? '' ) );
                if ( is_wp_error( $raw ) ) {
                    return $raw;
                }
            } else {
                return self::answer( 'other' );
            }

            $email = self::parse( $raw );
            $taken = array_values( array_filter( array_map( 'strval', (array) ( $notice['receipt']['recipients'] ?? array() ) ), 'is_email' ) );
            if ( ! empty( $taken ) ) {
                $email['headers']['x-original-to'] = array_merge( $taken, (array) ( $email['headers']['x-original-to'] ?? array() ) );
                $email['recipients']               = array_values( array_unique( array_merge( (array) $email['recipients'], array_map( 'strtolower', $taken ) ) ) );
            }

            return self::answer( $this->account->receive( null !== $service ? self::from_service( $email, $service ) : $email, 'provider' ) );
        }

        private function s3_email( array $service, string $bucket, string $key ) {
            if ( '' === $bucket || '' === $key || ! class_exists( 'WordPlus_SDK_Mail_Aws' ) || ! method_exists( 'WordPlus_SDK_Mail_Aws', 's3_object' ) ) {
                return $this->account->error( 'inbound_s3', __( 'This site could not read the email Amazon SES saved to S3.', 'wordplus-sdk' ), 502 );
            }

            $raw = WordPlus_SDK_Mail_Aws::s3_object( $service, $this->account->services()->secret( $service['id'] ), $bucket, $key );
            if ( is_wp_error( $raw ) || ! is_string( $raw ) || '' === $raw ) {
                return $this->account->error( 'inbound_s3', __( 'This site could not read the email Amazon SES saved to S3.', 'wordplus-sdk' ), 502 );
            }

            return $raw;
        }


        private static function mailgun_email( WP_REST_Request $request ): ?array {
            $mime = $request->get_param( 'body-mime' );
            if ( is_string( $mime ) && '' !== $mime ) {
                return self::parse( $mime );
            }

            $headers = array();
            $list    = json_decode( (string) $request->get_param( 'message-headers' ), true );
            foreach ( is_array( $list ) ? $list : array() as $pair ) {
                if ( is_array( $pair ) && 2 === count( $pair ) ) {
                    $headers[ strtolower( (string) $pair[0] ) ][] = (string) $pair[1];
                }
            }
            if ( empty( $headers ) ) {
                foreach ( array( 'From' => 'from', 'To' => 'to', 'Subject' => 'subject', 'Message-Id' => 'message-id', 'In-Reply-To' => 'in-reply-to', 'References' => 'references', 'Date' => 'date' ) as $field => $name ) {
                    $value = $request->get_param( $field );
                    if ( is_string( $value ) && '' !== $value ) {
                        $headers[ $name ][] = $value;
                    }
                }
            }
            $recipient = $request->get_param( 'recipient' );
            if ( is_string( $recipient ) && '' !== $recipient ) {
                $headers['x-original-to'][] = $recipient;
            }

            $text = (string) $request->get_param( 'body-plain' );
            $html = (string) $request->get_param( 'body-html' );
            if ( empty( $headers ) && '' === $text && '' === $html ) {
                return null;
            }

            return self::from_parts( $headers, $text, $html, self::uploaded( $request, array() ) );
        }

        private static function postmark_email( WP_REST_Request $request ): ?array {
            $json = $request->get_json_params();
            if ( ! is_array( $json ) || empty( $json ) ) {
                return null;
            }

            if ( ! empty( $json['RawEmail'] ) && is_string( $json['RawEmail'] ) ) {
                $email = self::parse( $json['RawEmail'] );
                if ( ! empty( $json['OriginalRecipient'] ) && is_string( $json['OriginalRecipient'] ) ) {
                    $email['headers']['x-original-to'] = array_merge( array( $json['OriginalRecipient'] ), (array) ( $email['headers']['x-original-to'] ?? array() ) );
                    $email['recipients']               = array_values( array_unique( array_merge( (array) $email['recipients'], WordPlus_SDK_Mail_Mime::addresses( $json['OriginalRecipient'] ) ) ) );
                }

                return $email;
            }

            $headers = array();
            foreach ( (array) ( $json['Headers'] ?? array() ) as $header ) {
                if ( is_array( $header ) && isset( $header['Name'], $header['Value'] ) ) {
                    $headers[ strtolower( (string) $header['Name'] ) ][] = (string) $header['Value'];
                }
            }

            $from = (array) ( $json['FromFull'] ?? array() );

            $headers['from']    =array( isset( $from['Email'] ) ? trim( (string) ( $from['Name'] ?? '' ) . ' <' . $from['Email'] . '>' ) : (string) ( $json['From'] ?? '' ) );
            $headers['to']      = array( (string) ( $json['To'] ?? '' ) );
            $headers['subject'] = array( (string) ( $json['Subject'] ?? '' ) );
            if ( ! empty( $json['Cc'] ) ) {
                $headers['cc'] = array( (string) $json['Cc'] );
            }
            if ( ! empty( $json['OriginalRecipient'] ) ) {
                $headers['x-original-to'] = array( (string) $json['OriginalRecipient'] );
            }
            if ( empty( $headers['date'] ) && ! empty( $json['Date'] ) ) {
                $headers['date'] = array( (string) $json['Date'] );
            }
            if ( empty( $headers['message-id'] ) && ! empty( $json['MessageID'] ) ) {
                $headers['message-id'] = array( '<' . preg_replace( '/[^A-Za-z0-9.-]/', '', (string) $json['MessageID'] ) . '@postmark.inbound>' );
            }

            $files = array();
            foreach ( (array) ( $json['Attachments'] ?? array() ) as $file ) {
                if ( is_array( $file ) && isset( $file['Content'] ) ) {
                    $files[] = array(
                        'name'   => (string) ( $file['Name'] ?? 'file' ),
                        'mime'   => strtolower( (string) ( $file['ContentType'] ?? 'application/octet-stream' ) ),
                        'data'   => (string) base64_decode( (string) $file['Content'] ),
                        'id'     => trim( (string) ( $file['ContentID'] ?? '' ), '<>' ),
                        'inline' => false,
                    );
                }
            }

            return self::from_parts( $headers, (string) ( $json['TextBody'] ?? '' ), (string) ( $json['HtmlBody'] ?? '' ), $files );
        }

        private static function sendgrid_email( WP_REST_Request $request ): ?array {
            $raw = $request->get_param( 'email' );
            if ( is_string( $raw ) && '' !== $raw ) {
                return self::parse( $raw );
            }

            $headers = WordPlus_SDK_Mail_Mime::headers( (string) $request->get_param( 'headers' ) );
            $charset = json_decode( (string) $request->get_param( 'charsets' ), true );
            $charset = is_array( $charset ) ? $charset : array();
            $text    = WordPlus_SDK_Mail_Mime::to_utf8( (string) $request->get_param( 'text' ), (string) ( $charset['text'] ?? 'utf-8' ) );
            $html    = WordPlus_SDK_Mail_Mime::to_utf8( (string) $request->get_param( 'html' ), (string) ( $charset['html'] ?? 'utf-8' ) );

            $envelope = json_decode( (string) $request->get_param( 'envelope' ), true );
            foreach ( is_array( $envelope ) ? (array) ( $envelope['to'] ?? array() ) : array() as $to ) {
                $headers['x-original-to'][] = (string) $to;
            }

            if ( empty( $headers ) && '' === $text && '' === $html ) {
                return null;
            }

            $info = json_decode( (string) $request->get_param( 'attachment-info' ), true );

            return self::from_parts( $headers, $text, $html, self::uploaded( $request, is_array( $info ) ? $info : array() ) );
        }

        private static function from_parts( array $headers, string $text, string $html, array $files ): array {
            $text = '' !== trim( $text ) ? $text : ( '' !== $html ? WordPlus_SDK_Mail_Mime::html_to_text( $html ) : '' );

            if ( '' !== $html ) {
                $files = array_values(
                    array_filter(
                        $files,
                        static function ( $file ) use ( $html ) {
                            return '' === $file['id'] || false === stripos( $html, 'cid:' . $file['id'] );
                        }
                    )
                );
            }

            return WordPlus_SDK_Mail_Mime::describe( $headers ) + array(
                'text'        => WordPlus_SDK_Mail_Mime::tidy( WordPlus_SDK_Mail_Mime::to_utf8( $text, 'utf-8' ) ),
                'html'        => $html,
                'attachments' => $files,
                'report'      => null,
                'returned'    => array(),
                'skipped'     => array(),
            );
        }

        private static function uploaded( WP_REST_Request $request, array $info ): array {
            $files = array();

            foreach ( $request->get_file_params() as $field => $file ) {
                if ( ! is_array( $file ) || ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_readable( (string) $file['tmp_name'] ) ) {
                    continue;
                }
                if ( ! is_uploaded_file( (string) $file['tmp_name'] ) && empty( $file['local'] ) ) {
                    continue;
                }
                $about   = (array) ( $info[ $field ] ?? array() );
                $files[] = array(
                    'name'   => (string) ( $about['filename'] ?? $file['name'] ?? 'file' ),
                    'mime'   => strtolower( (string) ( $about['type'] ?? $file['type'] ?? 'application/octet-stream' ) ),
                    'data'   => (string) file_get_contents( (string) $file['tmp_name'] ),
                    'id'     => trim( (string) ( $about['content-id'] ?? '' ), '<>' ),
                    'inline' => false,
                );
            }

            return $files;
        }
    }
}
