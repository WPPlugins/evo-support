<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_MCP_Server_Clients' ) ) {
    final class WordPlus_SDK_MCP_Server_Clients
    {
        const ID_PREFIX     = 'wpc_';
        const SECRET_PREFIX = 'wpcs_';

        const METHODS = array( 'none', 'client_secret_post', 'client_secret_basic' );

        const GRANTS = array( 'authorization_code', 'refresh_token' );

        const MOST_REDIRECTS = 10;

        const MOST_UNUSED = 1000;

        const DOCUMENT_BYTES = 5120;

        private $part;

        public function __construct( WordPlus_SDK_MCP_Server $part )
        {
            $this->part = $part;
        }

        public static function failure( $status, $error, $description, array $headers = array() )
        {
            return array(
                'status'  => (int) $status,
                'body'    => array(
                    'error'             => (string) $error,
                    'error_description' => (string) $description,
                ),
                'headers' => $headers,
            );
        }

        public static function loopback( $host )
        {
            return in_array( strtolower( trim( (string) $host, '[]' ) ), array( 'localhost', '127.0.0.1', '::1' ), true );
        }

        public static function valid_redirect( $uri )
        {
            if ( ! is_string( $uri ) || '' === $uri || strlen( $uri ) > 500 || false !== strpos( $uri, '#' ) || preg_match( '/[\s\x00-\x1f\x7f]/', $uri ) ) {
                return false;
            }

            $parts = wp_parse_url( $uri );
            if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
                return false;
            }

            $scheme = strtolower( (string) $parts['scheme'] );
            if ( 'https' !== $scheme && ! ( 'http' === $scheme && self::loopback( $parts['host'] ) ) ) {
                return false;
            }

            return esc_url_raw( $uri, array( 'http', 'https' ) ) === $uri;
        }

        public static function redirect_matches( array $registered, $given )
        {
            $given = (string) $given;
            if ( ! self::valid_redirect( $given ) ) {
                return false;
            }

            foreach ( $registered as $uri ) {
                if ( is_string( $uri ) && hash_equals( $uri, $given ) ) {
                    return true;
                }
            }

            $asked = wp_parse_url( $given );
            if ( 'http' !== strtolower( (string) $asked['scheme'] ) || ! self::loopback( $asked['host'] ) ) {
                return false;
            }

            foreach ( $registered as $uri ) {
                $one = is_string( $uri ) ? wp_parse_url( $uri ) : false;
                if ( is_array( $one ) && 'http' === strtolower( (string) $one['scheme'] ) && self::loopback( $one['host'] )
                    && strtolower( (string) $one['host'] ) === strtolower( (string) $asked['host'] )
                    && ( isset( $one['path'] ) ? $one['path'] : '' ) === ( isset( $asked['path'] ) ? $asked['path'] : '' )
                    && ( isset( $one['query'] ) ? $one['query'] : '' ) === ( isset( $asked['query'] ) ? $asked['query'] : '' ) ) {
                    return true;
                }
            }

            return false;
        }

        private function typed( array $row )
        {
            $row['redirect_uris'] = array_values( array_filter( (array) json_decode( (string) $row['redirect_uris'], true ), 'is_string' ) );
            $row['grant_types']   = array_values( array_filter( explode( ',', (string) $row['grant_types'] ) ) );

            return $row;
        }

        public function get( $client_id, $read = false )
        {
            $client_id = (string) $client_id;
            if ( '' === $client_id || strlen( $client_id ) > 191 ) {
                return null;
            }

            $row = $this->part->store()->find( 'clients', array( 'client_id' => $client_id ) );

            if ( 0 === strpos( $client_id, 'https://' ) ) {
                if ( $read && ( ! $row || (int) $row['fresh_until'] < time() ) ) {
                    $read_now = $this->document( $client_id );
                    if ( is_wp_error( $read_now ) && ! ( $row && 'unreachable' === $read_now->get_error_code() ) ) {
                        return $read_now;
                    }

                    $row = $this->part->store()->find( 'clients', array( 'client_id' => $client_id ) );
                }

                return $row && 'cimd' === $row['kind'] ? $this->typed( $row ) : null;
            }

            return $row && 'dcr' === $row['kind'] ? $this->typed( $row ) : null;
        }

        public function register( $metadata )
        {
            $wait = $this->part->limit( 'register', 10, HOUR_IN_SECONDS );
            if ( true !== $wait ) {
                return self::failure( 429, 'temporarily_unavailable', _x( 'Many apps registered from here lately. Try again later.', 'MCP server', 'wordplus-sdk' ), array( 'Retry-After' => (string) $wait ) );
            }

            if ( count( $this->part->store()->select( 'clients', array( 'kind' => 'dcr', 'used_at' => 0 ) ) ) >= self::MOST_UNUSED ) {
                return self::failure( 503, 'temporarily_unavailable', _x( 'The site takes no new apps right now. Try again tomorrow.', 'MCP server', 'wordplus-sdk' ), array( 'Retry-After' => (string) DAY_IN_SECONDS ) );
            }

            if ( ! is_array( $metadata ) || ( array() !== $metadata && array_keys( $metadata ) === range( 0, count( $metadata ) - 1 ) ) ) {
                return self::failure( 400, 'invalid_client_metadata', _x( 'Send the metadata of the app as a JSON object.', 'MCP server', 'wordplus-sdk' ) );
            }

            $redirects = isset( $metadata['redirect_uris'] ) ? $metadata['redirect_uris'] : null;
            if ( ! is_array( $redirects ) || empty( $redirects ) || count( $redirects ) > self::MOST_REDIRECTS ) {
                return self::failure( 400, 'invalid_redirect_uri', _x( 'Give between one and ten redirect addresses.', 'MCP server', 'wordplus-sdk' ) );
            }
            foreach ( $redirects as $uri ) {
                if ( ! self::valid_redirect( $uri ) ) {
                    return self::failure( 400, 'invalid_redirect_uri', _x( 'A redirect address is https, or http on the computer itself, with no part after a hash.', 'MCP server', 'wordplus-sdk' ) );
                }
            }

            $method = isset( $metadata['token_endpoint_auth_method'] ) ? (string) $metadata['token_endpoint_auth_method'] : 'client_secret_basic';
            if ( ! in_array( $method, self::METHODS, true ) ) {
                return self::failure( 400, 'invalid_client_metadata', _x( 'The app signs in at the token endpoint with none, client_secret_post or client_secret_basic.', 'MCP server', 'wordplus-sdk' ) );
            }

            $grants = isset( $metadata['grant_types'] ) && is_array( $metadata['grant_types'] ) ? array_values( array_intersect( self::GRANTS, array_map( 'strval', $metadata['grant_types'] ) ) ) : array( 'authorization_code' );
            if ( ! in_array( 'authorization_code', $grants, true ) ) {
                return self::failure( 400, 'invalid_client_metadata', _x( 'The app must use the authorization code.', 'MCP server', 'wordplus-sdk' ) );
            }
            if ( isset( $metadata['response_types'] ) && ( ! is_array( $metadata['response_types'] ) || ! in_array( 'code', $metadata['response_types'], true ) ) ) {
                return self::failure( 400, 'invalid_client_metadata', _x( 'The app must use the response type code.', 'MCP server', 'wordplus-sdk' ) );
            }

            $name      = isset( $metadata['client_name'] ) && is_string( $metadata['client_name'] ) ? mb_substr( sanitize_text_field( $metadata['client_name'] ), 0, 100 ) : '';
            $client_id = self::ID_PREFIX . WordPlus_SDK_MCP_Server::secret( 32 );
            $secret    = 'none' === $method ? '' : self::SECRET_PREFIX . WordPlus_SDK_MCP_Server::secret( 48 );
            $now       = time();

            $this->part->store()->insert( 'clients', array(
                'client_id'     => $client_id,
                'kind'          => 'dcr',
                'name'          => $name,
                'redirect_uris' => (string) wp_json_encode( array_values( $redirects ) ),
                'auth_method'   => $method,
                'secret'        => '' === $secret ? '' : WordPlus_SDK_MCP_Server::hash( $secret ),
                'grant_types'   => implode( ',', $grants ),
                'fresh_until'   => 0,
                'created_at'    => $now,
                'used_at'       => 0,
            ) );

            $body = array(
                'client_id'                  => $client_id,
                'client_id_issued_at'        => $now,
                'client_name'                => $name,
                'redirect_uris'              => array_values( $redirects ),
                'grant_types'                => $grants,
                'response_types'             => array( 'code' ),
                'token_endpoint_auth_method' => $method,
            );
            if ( '' !== $secret ) {
                $body['client_secret']            = $secret;
                $body['client_secret_expires_at'] = 0;
            }

            return array(
                'status'  => 201,
                'body'    => $body,
                'headers' => array(),
            );
        }

        public function document( $url )
        {
            $parts = wp_parse_url( $url );
            $path  = is_array( $parts ) && isset( $parts['path'] ) ? (string) $parts['path'] : '';

            if ( ! is_array( $parts ) || 'https' !== strtolower( (string) ( isset( $parts['scheme'] ) ? $parts['scheme'] : '' ) ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) || '' === $path || '/' === $path || preg_match( '#(^|/)\.\.?(/|$)#', $path ) ) {
                return self::refused( 'invalid', _x( 'The address of this app is not one the site reads.', 'MCP server', 'wordplus-sdk' ) );
            }

            $own = rtrim( strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ), '.' );
            if ( '.' === substr( (string) $parts['host'], -1 ) ) {
                return self::refused( 'invalid', _x( 'The address of this app is not one the site reads.', 'MCP server', 'wordplus-sdk' ) );
            }
            if ( strtolower( (string) $parts['host'] ) === $own || WordPlus_SDK_MCP_Server::canonical( $url ) === WordPlus_SDK_MCP_Server::canonical( $this->part->oauth()->issuer() ) ) {
                return self::refused( 'invalid', _x( 'An app cannot name itself by an address of this site.', 'MCP server', 'wordplus-sdk' ) );
            }

            $pin = $this->guard( $url );
            if ( is_wp_error( $pin ) ) {
                return $pin;
            }

            $pinned = function ( $handle ) use ( $pin ) {
                if ( ! empty( $pin ) && defined( 'CURLOPT_RESOLVE' ) ) {
                    curl_setopt( $handle, CURLOPT_RESOLVE, $pin ); // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt
                }
            };
            add_action( 'http_api_curl', $pinned, 10, 1 );
            $response = wp_safe_remote_get( $url, array(
                'timeout'             => 5,
                'redirection'         => 0,
                'limit_response_size' => self::DOCUMENT_BYTES + 1,
                'headers'             => array( 'Accept' => 'application/json' ),
            ) );
            remove_filter( 'http_api_curl', $pinned, 10 );

            if ( is_wp_error( $response ) ) {
                return self::refused( 'unreachable', _x( 'The site of this app did not answer. Try again in a moment.', 'MCP server', 'wordplus-sdk' ) );
            }

            $status = (int) wp_remote_retrieve_response_code( $response );
            if ( $status >= 500 ) {
                return self::refused( 'unreachable', _x( 'The site of this app did not answer. Try again in a moment.', 'MCP server', 'wordplus-sdk' ) );
            }

            $body = (string) wp_remote_retrieve_body( $response );
            $doc  = 200 === $status && strlen( $body ) <= self::DOCUMENT_BYTES ? json_decode( $body, true ) : null;

            if ( ! is_array( $doc ) || ! isset( $doc['client_id'] ) || ! is_string( $doc['client_id'] ) || ! hash_equals( $url, $doc['client_id'] ) ) {
                return self::refused( 'invalid', _x( 'The app does not describe itself as the site expects.', 'MCP server', 'wordplus-sdk' ) );
            }

            $redirects = isset( $doc['redirect_uris'] ) && is_array( $doc['redirect_uris'] ) ? array_values( $doc['redirect_uris'] ) : array();
            $valid     = array_values( array_filter( $redirects, array( __CLASS__, 'valid_redirect' ) ) );
            $method    = isset( $doc['token_endpoint_auth_method'] ) ? (string) $doc['token_endpoint_auth_method'] : 'none';
            $grants    = isset( $doc['grant_types'] ) && is_array( $doc['grant_types'] ) ? array_values( array_intersect( self::GRANTS, array_map( 'strval', $doc['grant_types'] ) ) ) : array( 'authorization_code' );

            if ( empty( $valid ) || count( $valid ) !== count( $redirects ) || count( $valid ) > self::MOST_REDIRECTS || isset( $doc['client_secret'] ) || isset( $doc['client_secret_expires_at'] ) || 'none' !== $method || ! in_array( 'authorization_code', $grants, true ) ) {
                return self::refused( 'invalid', _x( 'The app does not describe itself as the site expects.', 'MCP server', 'wordplus-sdk' ) );
            }

            $fresh = $this->fresh_for( (string) wp_remote_retrieve_header( $response, 'cache-control' ) );
            $row   = array(
                'kind'          => 'cimd',
                'name'          => isset( $doc['client_name'] ) && is_string( $doc['client_name'] ) ? mb_substr( sanitize_text_field( $doc['client_name'] ), 0, 100 ) : '',
                'redirect_uris' => (string) wp_json_encode( $valid ),
                'auth_method'   => 'none',
                'secret'        => '',
                'grant_types'   => implode( ',', $grants ),
                'fresh_until'   => time() + $fresh,
            );

            if ( $this->part->store()->find( 'clients', array( 'client_id' => $url ) ) ) {
                $this->part->store()->update( 'clients', array( 'client_id' => $url ), $row );
            } else {
                $this->part->store()->insert( 'clients', $row + array( 'client_id' => $url, 'created_at' => time(), 'used_at' => 0 ) );
            }

            return true;
        }

        private function fresh_for( $cache_control )
        {
            if ( preg_match( '/no-store|no-cache/i', $cache_control ) ) {
                return 5 * MINUTE_IN_SECONDS;
            }

            return preg_match( '/max-age\s*=\s*(\d+)/i', $cache_control, $m ) ? min( DAY_IN_SECONDS, max( 5 * MINUTE_IN_SECONDS, (int) $m[1] ) ) : HOUR_IN_SECONDS;
        }

        private function guard( $url )
        {
            $sdk = $this->part->sdk();
            if ( ! class_exists( 'WordPlus_SDK_AI_MCP_Address' ) && method_exists( $sdk, 'has_part' ) && $sdk->has_part( 'ai' ) && is_readable( $sdk->path( 'src/ai/class-mcp-address.php' ) ) ) {
                require_once $sdk->path( 'src/ai/class-mcp-address.php' );
            }

            if ( ! class_exists( 'WordPlus_SDK_AI_MCP_Address' ) ) {
                return array();
            }

            $where = WordPlus_SDK_AI_MCP_Address::read( $url, WordPlus_SDK_AI_MCP_Address::PUBLIC );
            if ( is_wp_error( $where ) ) {
                $data = $where->get_error_data();
                if ( is_array( $data ) && isset( $data['why'] ) && 'unpinned' === $data['why'] ) {
                    return self::refused( 'unpinned', $where->get_error_message() );
                }

                return self::refused( 'invalid', _x( 'The address of this app is not on the internet, so the site does not read it.', 'MCP server', 'wordplus-sdk' ) );
            }

            $pin = isset( $where['pin'] ) ? (array) $where['pin'] : array();

            if ( ! empty( $pin ) && ! method_exists( 'WordPlus_SDK_AI_MCP_Address', 'can_pin' ) && ! ( function_exists( 'curl_exec' ) && defined( 'CURLOPT_RESOLVE' ) && defined( 'CURL_VERSION_SSL' ) && function_exists( 'curl_version' ) && ( (int) ( curl_version()['features'] ?? 0 ) & CURL_VERSION_SSL ) ) ) {
                return self::refused( 'unpinned', _x( 'This server cannot hold a request to the address it checked, as PHP here has no cURL with TLS, so the address is not called. Ask your host to turn on cURL for PHP.', 'MCP', 'wordplus-sdk' ) );
            }

            return $pin;
        }

        private static function refused( $why, $message )
        {
            return new WP_Error( (string) $why, (string) $message, array( 'status' => 400 ) );
        }

        public function authenticate( array $client, $secret )
        {
            if ( 'none' === $client['auth_method'] ) {
                return true;
            }

            return '' !== (string) $secret && '' !== (string) $client['secret'] && hash_equals( (string) $client['secret'], WordPlus_SDK_MCP_Server::hash( $secret ) );
        }

        public function used( $client_id )
        {
            $this->part->store()->update( 'clients', array( 'client_id' => (string) $client_id, 'used_at' => 0 ), array( 'used_at' => time() ) );
        }

        public function host( array $client )
        {
            if ( 'cimd' === $client['kind'] ) {
                return strtolower( (string) wp_parse_url( (string) $client['client_id'], PHP_URL_HOST ) );
            }

            $first = isset( $client['redirect_uris'][0] ) ? (string) $client['redirect_uris'][0] : '';

            return strtolower( (string) wp_parse_url( $first, PHP_URL_HOST ) );
        }

        const KNOWN = array(
            'Claude'  => array( 'claude.ai' ),
            'ChatGPT' => array( 'chatgpt.com' ),
        );

        public function name( array $client )
        {
            $hosts = array();
            if ( 'cimd' === $client['kind'] ) {
                $hosts[] = $this->host( $client );
            } else {
                foreach ( (array) $client['redirect_uris'] as $uri ) {
                    $parts   = wp_parse_url( (string) $uri );
                    $hosts[] = is_array( $parts ) && isset( $parts['scheme'], $parts['host'] ) && 'https' === strtolower( (string) $parts['scheme'] ) ? strtolower( (string) $parts['host'] ) : '';
                }
            }
            $hosts = array_values( array_unique( $hosts ) );

            if ( 1 === count( $hosts ) && '' !== $hosts[0] ) {
                foreach ( self::KNOWN as $known => $proven ) {
                    if ( in_array( $hosts[0], $proven, true ) ) {
                        return array( 'name' => $known, 'known' => true, 'given' => '' );
                    }
                }
            }

            $given = trim( mb_substr( sanitize_text_field( (string) $client['name'] ), 0, 60 ) );

            return array( 'name' => '' !== $given ? $given : $this->host( $client ), 'known' => false, 'given' => $given );
        }

        public function shown( array $client )
        {
            $named = $this->name( $client );

            return $named['known'] || '' === $named['given'] ? $named['name'] : '“' . $named['given'] . '”';
        }

        public function local( array $client )
        {
            foreach ( (array) $client['redirect_uris'] as $uri ) {
                if ( ! self::loopback( wp_parse_url( (string) $uri, PHP_URL_HOST ) ) ) {
                    return false;
                }
            }

            return ! empty( $client['redirect_uris'] );
        }

        public function prune()
        {
            $store = $this->part->store();
            foreach ( $store->select( 'clients', array() ) as $row ) {
                $unused = 'dcr' === $row['kind'] && 0 === (int) $row['used_at'] && (int) $row['created_at'] < time() - DAY_IN_SECONDS;
                $stale  = 'cimd' === $row['kind'] && (int) $row['fresh_until'] < time() - 30 * DAY_IN_SECONDS && ! $store->find( 'connections', array( 'client_id' => (string) $row['client_id'] ) );

                if ( $unused || $stale ) {
                    $store->delete( 'clients', array( 'id' => (int) $row['id'] ) );
                }
            }
        }
    }
}
