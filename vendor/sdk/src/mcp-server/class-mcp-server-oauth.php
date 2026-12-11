<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_MCP_Server_OAuth' ) ) {
    final class WordPlus_SDK_MCP_Server_OAuth
    {
        const ACCESS_PREFIX  = 'wpat_';
        const REFRESH_PREFIX = 'wprt_';

        const CODE_TTL    = 60;
        const ACCESS_TTL  = 3600;
        const REFRESH_TTL = 5184000;

        const BASE = '/oauth';

        private $part;

        private $clients = null;

        public function __construct( WordPlus_SDK_MCP_Server $part )
        {
            $this->part = $part;
        }

        public function clients()
        {
            if ( null === $this->clients ) {
                $this->clients = new WordPlus_SDK_MCP_Server_Clients( $this->part );
            }

            return $this->clients;
        }

        public function url( $route )
        {
            return rest_url( WordPlus_SDK_MCP_Server::REST_NAMESPACE . self::BASE . '/' . ltrim( (string) $route, '/' ) );
        }

        public function issuer()
        {
            $url = rest_url( WordPlus_SDK_MCP_Server::REST_NAMESPACE . self::BASE );
            if ( false === strpos( $url, '?' ) ) {
                return untrailingslashit( $url );
            }

            return home_url( '/index.php/' . rest_get_url_prefix() . '/' . WordPlus_SDK_MCP_Server::REST_NAMESPACE . self::BASE );
        }

        public function metadata( $openid = false )
        {
            $scopes = array();
            foreach ( $this->part->servers() as $server ) {
                $scopes = array_merge( $scopes, array_keys( $server->scopes() ) );
            }

            $methods  = WordPlus_SDK_MCP_Server_Clients::METHODS;
            $metadata = array(
                'issuer'                                         => $this->issuer(),
                'authorization_endpoint'                         => $this->url( 'authorize' ),
                'token_endpoint'                                 => $this->url( 'token' ),
                'registration_endpoint'                          => $this->url( 'register' ),
                'revocation_endpoint'                            => $this->url( 'revoke' ),
                'scopes_supported'                               => array_values( array_unique( $scopes ) ),
                'response_types_supported'                       => array( 'code' ),
                'response_modes_supported'                       => array( 'query' ),
                'grant_types_supported'                          => WordPlus_SDK_MCP_Server_Clients::GRANTS,
                'token_endpoint_auth_methods_supported'          => $methods,
                'revocation_endpoint_auth_methods_supported'     => $methods,
                'code_challenge_methods_supported'               => array( 'S256' ),
                'client_id_metadata_document_supported'          => true,
                'authorization_response_iss_parameter_supported' => true,
            );

            if ( $openid ) {
                $metadata['jwks_uri']                              = $this->url( 'jwks' );
                $metadata['subject_types_supported']               = array( 'public' );
                $metadata['id_token_signing_alg_values_supported'] = array( 'RS256' );
            }

            return $metadata;
        }

        public function well_known( $path, array $query = array() )
        {
            $path = '/' . trim( (string) $path, '/' );
            if ( false === strpos( $path, '/.well-known/' ) ) {
                return null;
            }

            $issuer = '/' . trim( (string) wp_parse_url( $this->issuer(), PHP_URL_PATH ), '/' );
            $docs   = array(
                '/.well-known/oauth-authorization-server' . $issuer => false,
                '/.well-known/openid-configuration' . $issuer       => true,
                $issuer . '/.well-known/openid-configuration'       => true,
                $issuer . '/.well-known/oauth-authorization-server' => false,
            );
            if ( isset( $docs[ $path ] ) ) {
                return array( 'status' => 200, 'body' => $this->metadata( $docs[ $path ] ) );
            }

            foreach ( $this->part->servers() as $server ) {
                $address = wp_parse_url( $server->address() );
                $within  = '/' . trim( (string) ( isset( $address['path'] ) ? $address['path'] : '' ), '/' );
                $place   = rtrim( '/.well-known/oauth-protected-resource' . ( '/' === $within ? '' : $within ), '/' );
                $asked   = array();
                parse_str( isset( $address['query'] ) ? (string) $address['query'] : '', $asked );

                if ( $place === $path && array_intersect_assoc( $asked, $query ) === $asked ) {
                    return array( 'status' => 200, 'body' => $server->resource_metadata() );
                }
            }

            return null;
        }

        public function routes()
        {
            $ns = WordPlus_SDK_MCP_Server::REST_NAMESPACE;

            register_rest_route( $ns, self::BASE . '/resource/(?P<server>[a-z0-9_-]+)', array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'rest_resource' ),
                'permission_callback' => '__return_true',
            ) );
            register_rest_route( $ns, self::BASE . '/\.well-known/(?P<document>oauth-authorization-server|openid-configuration)', array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'rest_metadata' ),
                'permission_callback' => '__return_true',
            ) );
            register_rest_route( $ns, self::BASE . '/authorize', array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'rest_authorize' ),
                'permission_callback' => '__return_true',
            ) );
            register_rest_route( $ns, self::BASE . '/token', array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'rest_token' ),
                'permission_callback' => '__return_true',
            ) );
            register_rest_route( $ns, self::BASE . '/register', array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'rest_register' ),
                'permission_callback' => '__return_true',
            ) );
            register_rest_route( $ns, self::BASE . '/revoke', array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'rest_revoke' ),
                'permission_callback' => '__return_true',
            ) );
            register_rest_route( $ns, self::BASE . '/jwks', array(
                'methods'             => 'GET',
                'callback'            => function () {
                    return self::json( array( 'status' => 200, 'body' => array( 'keys' => array() ) ), 'public, max-age=3600' );
                },
                'permission_callback' => '__return_true',
            ) );
        }

        private static function json( array $answer, $cache = 'no-store' )
        {
            $response = new WP_REST_Response( empty( $answer['body'] ) && 200 === $answer['status'] ? new stdClass() : $answer['body'], (int) $answer['status'] );
            $response->header( 'Cache-Control', $cache );
            $response->header( 'Pragma', 'no-cache' );
            foreach ( isset( $answer['headers'] ) ? (array) $answer['headers'] : array() as $name => $value ) {
                $response->header( (string) $name, (string) $value );
            }

            return $response;
        }

        public function rest_resource( WP_REST_Request $request )
        {
            $server = $this->part->server( (string) $request->get_param( 'server' ) );

            return $server ? self::json( array( 'status' => 200, 'body' => $server->resource_metadata() ), 'public, max-age=3600' ) : self::json( WordPlus_SDK_MCP_Server_Clients::failure( 404, 'not_found', _x( 'There is no such MCP server on this site.', 'MCP server', 'wordplus-sdk' ) ) );
        }

        public function rest_metadata( WP_REST_Request $request )
        {
            return self::json( array( 'status' => 200, 'body' => $this->metadata( 'openid-configuration' === $request->get_param( 'document' ) ) ), 'public, max-age=3600' );
        }

        const ASKED = array( 'response_type', 'client_id', 'redirect_uri', 'scope', 'state', 'code_challenge', 'code_challenge_method', 'resource' );

        public static function asked( array $params )
        {
            $asked = array();
            foreach ( self::ASKED as $name ) {
                if ( isset( $params[ $name ] ) && is_string( $params[ $name ] ) && strlen( $params[ $name ] ) <= 2000 ) {
                    $asked[ $name ] = $params[ $name ];
                }
            }

            return $asked;
        }

        public function rest_authorize( WP_REST_Request $request )
        {
            $response = new WP_REST_Response( null, 302 );
            $response->header( 'Location', $this->part->consent()->url( self::asked( (array) $request->get_query_params() ) ) );
            $response->header( 'Cache-Control', 'no-store' );
            $response->header( 'Referrer-Policy', 'no-referrer' );

            return $response;
        }

        private static function posted( WP_REST_Request $request )
        {
            $body = (array) $request->get_body_params();
            if ( empty( $body ) ) {
                $json = $request->get_json_params();
                $body = is_array( $json ) ? $json : array();
            }

            return $body;
        }

        private static function basic( WP_REST_Request $request )
        {
            $header = trim( (string) $request->get_header( 'authorization' ) );
            if ( ! preg_match( '/^Basic\s+([A-Za-z0-9+\/=]+)$/i', $header, $m ) ) {
                return array( '', '' );
            }

            $pair = explode( ':', (string) base64_decode( $m[1], true ), 2 );

            return 2 === count( $pair ) ? array( urldecode( $pair[0] ), urldecode( $pair[1] ) ) : array( '', '' );
        }

        public function rest_token( WP_REST_Request $request )
        {
            return self::json( $this->token( self::posted( $request ), self::basic( $request ) ) );
        }

        public function rest_register( WP_REST_Request $request )
        {
            return self::json( $this->clients()->register( $request->get_json_params() ) );
        }

        public function rest_revoke( WP_REST_Request $request )
        {
            return self::json( $this->revoke( self::posted( $request ), self::basic( $request ) ) );
        }

        public function may_allow( array $params, $user_id )
        {
            $params  = self::asked( $params );
            $servers = $this->part->servers();
            $server  = isset( $params['resource'] ) ? $this->part->server_for( $params['resource'] ) : ( 1 === count( $servers ) ? reset( $servers ) : null );

            if ( ! $server ) {
                foreach ( $servers as $one ) {
                    if ( user_can( (int) $user_id, $one->capability() ) ) {
                        return true;
                    }
                }

                return false;
            }

            return (int) $user_id > 0 && user_can( (int) $user_id, $server->capability() );
        }

        public function check( array $params )
        {
            $params    = self::asked( $params );
            $client_id = isset( $params['client_id'] ) ? $params['client_id'] : '';
            $client    = '' === $client_id ? null : $this->clients()->get( $client_id, true );

            if ( is_wp_error( $client ) ) {
                return array( 'ok' => false, 'message' => $client->get_error_message() );
            }
            if ( ! $client ) {
                return array( 'ok' => false, 'message' => _x( 'This app is not known to the site. Start again from the app.', 'MCP server', 'wordplus-sdk' ) );
            }

            $redirect = isset( $params['redirect_uri'] ) ? $params['redirect_uri'] : '';
            if ( ! WordPlus_SDK_MCP_Server_Clients::redirect_matches( $client['redirect_uris'], $redirect ) ) {
                return array( 'ok' => false, 'message' => _x( 'This app asked to send you back to an address it did not give the site, so it was stopped. Start again from the app.', 'MCP server', 'wordplus-sdk' ) );
            }

            $state = isset( $params['state'] ) ? $params['state'] : '';
            $back  = function ( $error, $description ) use ( $redirect, $state ) {
                return array( 'ok' => false, 'redirect' => $this->answer( $redirect, array( 'error' => $error, 'error_description' => $description ), $state ) );
            };

            if ( 'code' !== ( isset( $params['response_type'] ) ? $params['response_type'] : '' ) ) {
                return $back( 'unsupported_response_type', 'Only response_type code.' );
            }

            $challenge = isset( $params['code_challenge'] ) ? $params['code_challenge'] : '';
            if ( ! preg_match( '/^[A-Za-z0-9\-._~]{43,128}$/', $challenge ) || 'S256' !== ( isset( $params['code_challenge_method'] ) ? $params['code_challenge_method'] : '' ) ) {
                return $back( 'invalid_request', 'PKCE with code_challenge_method S256 is required.' );
            }

            $servers = $this->part->servers();
            if ( isset( $params['resource'] ) ) {
                $server = $this->part->server_for( $params['resource'] );
            } else {
                $server = 1 === count( $servers ) ? reset( $servers ) : null;
            }
            if ( ! $server ) {
                return $back( 'invalid_target', 'The resource is not an MCP server of this site.' );
            }

            if ( ! in_array( 'authorization_code', $client['grant_types'], true ) ) {
                return $back( 'unauthorized_client', 'This client may not use the authorization code.' );
            }

            $asked  = isset( $params['scope'] ) ? preg_split( '/\s+/', trim( $params['scope'] ) ) : array();
            $scopes = $server->clean_scopes( (array) $asked );

            return array(
                'ok'           => true,
                'client'       => $client,
                'server'       => $server,
                'redirect_uri' => $redirect,
                'state'        => $state,
                'challenge'    => $challenge,
                'scopes'       => empty( $scopes ) ? $server->default_scopes() : $scopes,
            );
        }

        private function answer( $redirect, array $add, $state )
        {
            if ( '' !== (string) $state ) {
                $add['state'] = (string) $state;
            }
            $add['iss'] = $this->issuer();

            return $redirect . ( false === strpos( $redirect, '?' ) ? '?' : '&' ) . http_build_query( $add, '', '&', PHP_QUERY_RFC3986 );
        }

        public function decide( array $params, $user_id, $allow, array $ticked )
        {
            if ( ! $this->may_allow( $params, $user_id ) ) {
                return array( 'ok' => false, 'message' => _x( 'Your account may not connect apps to this site.', 'MCP server', 'wordplus-sdk' ) );
            }

            $check = $this->check( $params );
            if ( ! $check['ok'] ) {
                return $check;
            }

            $server = $check['server'];
            if ( (int) $user_id <= 0 || ! user_can( (int) $user_id, $server->capability() ) ) {
                return array( 'ok' => false, 'message' => _x( 'Your account may not connect apps to this site.', 'MCP server', 'wordplus-sdk' ) );
            }

            $scopes = $server->clean_scopes_for( $ticked, (int) $user_id );
            if ( ! $allow || empty( $scopes ) ) {
                return array( 'ok' => false, 'redirect' => $this->answer( $check['redirect_uri'], array( 'error' => 'access_denied', 'error_description' => 'The person did not allow it.' ), $check['state'] ) );
            }

            $code = WordPlus_SDK_MCP_Server::secret( 48 );
            $this->part->store()->insert( 'tokens', array(
                'hash'         => WordPlus_SDK_MCP_Server::hash( $code ),
                'kind'         => 'code',
                'server'       => $server->id(),
                'client_id'    => (string) $check['client']['client_id'],
                'user_id'      => (int) $user_id,
                'connection'   => 0,
                'family'       => substr( WordPlus_SDK_MCP_Server::hash( WordPlus_SDK_MCP_Server::secret( 32 ) ), 0, 32 ),
                'scopes'       => implode( ',', $scopes ),
                'resource'     => WordPlus_SDK_MCP_Server::canonical( $server->address() ),
                'redirect_uri' => $check['redirect_uri'],
                'challenge'    => $check['challenge'],
                'expires_at'   => time() + self::CODE_TTL,
                'used_at'      => 0,
                'created_at'   => time(),
            ) );
            $this->part->schedule();

            return array( 'ok' => true, 'redirect' => $this->answer( $check['redirect_uri'], array( 'code' => $code ), $check['state'] ) );
        }

        private function client_of( array $params, array $basic )
        {
            $id     = isset( $params['client_id'] ) && is_string( $params['client_id'] ) ? $params['client_id'] : '';
            $secret = isset( $params['client_secret'] ) && is_string( $params['client_secret'] ) ? $params['client_secret'] : '';
            $header = '' !== $basic[0] ? array( 'WWW-Authenticate' => 'Basic realm="OAuth"' ) : array();

            if ( '' !== $basic[0] ) {
                if ( ( '' !== $id && ! hash_equals( $id, $basic[0] ) ) || '' !== $secret ) {
                    return WordPlus_SDK_MCP_Server_Clients::failure( 400, 'invalid_request', 'Send the client in one way only.' );
                }
                $id     = $basic[0];
                $secret = $basic[1];
            }

            $client = '' === $id ? null : $this->clients()->get( $id, false );
            if ( ! $client || is_wp_error( $client ) || ! $this->clients()->authenticate( $client, $secret ) ) {
                return WordPlus_SDK_MCP_Server_Clients::failure( 401, 'invalid_client', 'The client is not known or did not sign in.', $header );
            }

            return $client;
        }

        public function token( array $params, array $basic = array( '', '' ) )
        {
            $wait = $this->part->limit( 'token', 120, 10 * MINUTE_IN_SECONDS );
            if ( true !== $wait ) {
                return WordPlus_SDK_MCP_Server_Clients::failure( 429, 'temporarily_unavailable', 'Too many requests. Try again later.', array( 'Retry-After' => (string) $wait ) );
            }

            $client = $this->client_of( $params, $basic );
            if ( isset( $client['status'] ) ) {
                return $client;
            }

            $grant = isset( $params['grant_type'] ) ? (string) $params['grant_type'] : '';
            if ( 'authorization_code' === $grant ) {
                return $this->exchange( $client, $params );
            }
            if ( 'refresh_token' === $grant && in_array( 'refresh_token', $client['grant_types'], true ) ) {
                return $this->refresh( $client, $params );
            }

            return WordPlus_SDK_MCP_Server_Clients::failure( 400, 'unsupported_grant_type', 'Only authorization_code and refresh_token.' );
        }

        private static function invalid_grant( $why )
        {
            return WordPlus_SDK_MCP_Server_Clients::failure( 400, 'invalid_grant', (string) $why );
        }

        private function end_family( $family )
        {
            if ( '' !== (string) $family ) {
                $this->part->store()->delete( 'tokens', array( 'family' => (string) $family ) );
            }
        }

        private function exchange( array $client, array $params )
        {
            $code = isset( $params['code'] ) && is_string( $params['code'] ) ? $params['code'] : '';
            $row  = '' === $code ? null : $this->part->store()->find( 'tokens', array( 'hash' => WordPlus_SDK_MCP_Server::hash( $code ), 'kind' => 'code' ) );

            if ( ! $row ) {
                return self::invalid_grant( 'The code does not work.' );
            }

            if ( 1 !== $this->part->store()->update( 'tokens', array( 'id' => (int) $row['id'], 'used_at' => 0 ), array( 'used_at' => time() ) ) ) {
                $this->end_family( $row['family'] );

                return self::invalid_grant( 'The code was used already.' );
            }

            $verifier = isset( $params['code_verifier'] ) && is_string( $params['code_verifier'] ) ? $params['code_verifier'] : '';
            $redirect = isset( $params['redirect_uri'] ) && is_string( $params['redirect_uri'] ) ? $params['redirect_uri'] : '';
            $computed = rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' );

            if ( (int) $row['expires_at'] < time() ) {
                return self::invalid_grant( 'The code has ended.' );
            }
            if ( ! hash_equals( (string) $row['client_id'], (string) $client['client_id'] ) || ! hash_equals( (string) $row['redirect_uri'], $redirect ) ) {
                return self::invalid_grant( 'The code is not for this client or this redirect address.' );
            }
            if ( ! preg_match( '/^[A-Za-z0-9\-._~]{43,128}$/', $verifier ) || ! hash_equals( (string) $row['challenge'], $computed ) ) {
                return self::invalid_grant( 'The code verifier does not match.' );
            }
            if ( isset( $params['resource'] ) && WordPlus_SDK_MCP_Server::canonical( (string) $params['resource'] ) !== (string) $row['resource'] ) {
                return WordPlus_SDK_MCP_Server_Clients::failure( 400, 'invalid_target', 'The resource is not the one allowed.' );
            }

            $server = $this->part->server( (string) $row['server'] );
            if ( ! $server || ! user_can( (int) $row['user_id'], $server->capability() ) ) {
                return self::invalid_grant( 'The person who allowed it may no longer use this server.' );
            }

            $connection = $this->part->connect_app( $server, (int) $row['user_id'], (string) $client['client_id'], $this->clients()->shown( $client ), explode( ',', (string) $row['scopes'] ) );
            if ( ! $connection ) {
                return WordPlus_SDK_MCP_Server_Clients::failure( 500, 'server_error', 'The connection could not be kept.' );
            }

            $this->clients()->used( (string) $client['client_id'] );

            return $this->issue( $client, $connection, (string) $row['family'], (string) $row['resource'] );
        }

        private function refresh( array $client, array $params )
        {
            $token = isset( $params['refresh_token'] ) && is_string( $params['refresh_token'] ) ? $params['refresh_token'] : '';
            $row   = 0 === strpos( $token, self::REFRESH_PREFIX ) ? $this->part->store()->find( 'tokens', array( 'hash' => WordPlus_SDK_MCP_Server::hash( $token ), 'kind' => 'refresh' ) ) : null;

            if ( ! $row ) {
                return self::invalid_grant( 'The refresh token does not work.' );
            }

            if ( ! hash_equals( (string) $row['client_id'], (string) $client['client_id'] ) ) {
                $this->end_family( $row['family'] );

                return self::invalid_grant( 'The refresh token is not for this client.' );
            }

            if ( 1 !== $this->part->store()->update( 'tokens', array( 'id' => (int) $row['id'], 'used_at' => 0 ), array( 'used_at' => time() ) ) ) {
                $this->end_family( $row['family'] );

                return self::invalid_grant( 'The refresh token was used already.' );
            }

            if ( (int) $row['expires_at'] < time() ) {
                return self::invalid_grant( 'The refresh token has ended.' );
            }
            if ( isset( $params['resource'] ) && WordPlus_SDK_MCP_Server::canonical( (string) $params['resource'] ) !== (string) $row['resource'] ) {
                return WordPlus_SDK_MCP_Server_Clients::failure( 400, 'invalid_target', 'The resource is not the one allowed.' );
            }

            $connection = $this->part->connection( (int) $row['connection'] );
            $server     = $connection ? $this->part->server( (string) $connection['server'] ) : null;
            if ( ! $connection || 'app' !== $connection['kind'] || ! $server || ! user_can( (int) $connection['user_id'], $server->capability() ) ) {
                $this->end_family( $row['family'] );

                return self::invalid_grant( 'The app was disconnected.' );
            }

            return $this->issue( $client, $connection, (string) $row['family'], (string) $row['resource'] );
        }

        private function issue( array $client, array $connection, $family, $resource )
        {
            $now    = time();
            $access = self::ACCESS_PREFIX . WordPlus_SDK_MCP_Server::secret( 48 );
            $base   = array(
                'server'       => (string) $connection['server'],
                'client_id'    => (string) $client['client_id'],
                'user_id'      => (int) $connection['user_id'],
                'connection'   => (int) $connection['id'],
                'family'       => (string) $family,
                'scopes'       => implode( ',', $connection['scopes'] ),
                'resource'     => (string) $resource,
                'redirect_uri' => '',
                'challenge'    => '',
                'used_at'      => 0,
                'created_at'   => $now,
            );

            $this->part->store()->insert( 'tokens', $base + array( 'hash' => WordPlus_SDK_MCP_Server::hash( $access ), 'kind' => 'access', 'expires_at' => $now + self::ACCESS_TTL ) );

            $body = array(
                'access_token' => $access,
                'token_type'   => 'Bearer',
                'expires_in'   => self::ACCESS_TTL,
                'scope'        => implode( ' ', $connection['scopes'] ),
            );

            if ( in_array( 'refresh_token', $client['grant_types'], true ) ) {
                $refresh = self::REFRESH_PREFIX . WordPlus_SDK_MCP_Server::secret( 48 );
                $this->part->store()->insert( 'tokens', $base + array( 'hash' => WordPlus_SDK_MCP_Server::hash( $refresh ), 'kind' => 'refresh', 'expires_at' => $now + self::REFRESH_TTL ) );
                $body['refresh_token'] = $refresh;
            }

            $this->part->schedule();

            return array(
                'status'  => 200,
                'body'    => $body,
                'headers' => array(),
            );
        }

        public function access( $token, WordPlus_SDK_MCP_Server_Endpoint $server )
        {
            $row = $this->part->store()->find( 'tokens', array( 'hash' => WordPlus_SDK_MCP_Server::hash( (string) $token ), 'kind' => 'access' ) );

            if ( ! $row || (int) $row['expires_at'] <= time() || $row['server'] !== $server->id() || ! hash_equals( (string) $row['resource'], WordPlus_SDK_MCP_Server::canonical( $server->address() ) ) ) {
                return null;
            }

            $connection = $this->part->connection( (int) $row['connection'] );

            return $connection && 'app' === $connection['kind'] && $connection['server'] === $server->id() && $connection['client_id'] === $row['client_id'] ? $connection : null;
        }

        public function revoke( array $params, array $basic = array( '', '' ) )
        {
            $wait = $this->part->limit( 'revoke', 60, 10 * MINUTE_IN_SECONDS );
            if ( true !== $wait ) {
                return WordPlus_SDK_MCP_Server_Clients::failure( 429, 'temporarily_unavailable', 'Too many requests. Try again later.', array( 'Retry-After' => (string) $wait ) );
            }

            $client = $this->client_of( $params, $basic );
            if ( isset( $client['status'] ) ) {
                return $client;
            }

            $token = isset( $params['token'] ) && is_string( $params['token'] ) ? $params['token'] : '';
            $row   = '' === $token ? null : $this->part->store()->find( 'tokens', array( 'hash' => WordPlus_SDK_MCP_Server::hash( $token ) ) );

            if ( $row && in_array( $row['kind'], array( 'access', 'refresh' ), true ) && hash_equals( (string) $row['client_id'], (string) $client['client_id'] ) ) {
                if ( 'access' === $row['kind'] ) {
                    $this->part->store()->delete( 'tokens', array( 'id' => (int) $row['id'] ) );
                } else {
                    $this->end_family( $row['family'] );

                    $left = array_filter( $this->part->store()->select( 'tokens', array( 'connection' => (int) $row['connection'], 'kind' => 'refresh', 'used_at' => 0 ) ), function ( $one ) {
                        return (int) $one['expires_at'] > time();
                    } );
                    if ( empty( $left ) ) {
                        $this->part->disconnect( (int) $row['connection'] );
                    }
                }
            }

            return array(
                'status'  => 200,
                'body'    => array(),
                'headers' => array(),
            );
        }
    }
}
