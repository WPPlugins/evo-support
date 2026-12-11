<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_MCP_Server_Endpoint' ) ) {
    final class WordPlus_SDK_MCP_Server_Endpoint
    {
        const PROTOCOLS = array( '2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05' );

        const PARSE_ERROR      = -32700;
        const INVALID_REQUEST  = -32600;
        const METHOD_NOT_FOUND = -32601;
        const INVALID_PARAMS   = -32602;

        private $part;

        private $id;

        private $args;

        public function __construct( WordPlus_SDK_MCP_Server $part, $id, array $args )
        {
            $this->part = $part;
            $this->id   = (string) $id;
            $this->args = array_merge( array(
                'namespace'      => '',
                'route'          => '/mcp',
                'name'           => $this->id,
                'title'          => $this->id,
                'version'        => '1.0.0',
                'icon'           => '',
                'capability'     => 'manage_options',
                'scopes'         => array(),
                'default_scopes' => array(),
                'key_prefix'     => 'wpk_',
                'key_header'     => '',
                'tools'          => null,
                'abilities'      => array(),
                'instructions'   => null,
                'settings'       => '',
                'codes'          => 'wordplus_mcp',
                'words'          => array(),
            ), $args );
        }

        public function id()
        {
            return $this->id;
        }

        public function title()
        {
            return (string) $this->args['title'];
        }

        public function icon()
        {
            return (string) $this->args['icon'];
        }

        public function capability()
        {
            return (string) $this->args['capability'];
        }

        public function key_prefix()
        {
            return (string) $this->args['key_prefix'];
        }

        public function key_header()
        {
            return (string) $this->args['key_header'];
        }

        public function settings()
        {
            return (string) $this->args['settings'];
        }

        public function address()
        {
            return rest_url( trim( (string) $this->args['namespace'], '/' ) . '/' . ltrim( (string) $this->args['route'], '/' ) );
        }

        public function metadata_url()
        {
            return rest_url( WordPlus_SDK_MCP_Server::REST_NAMESPACE . '/oauth/resource/' . $this->id );
        }

        public function scopes()
        {
            $scopes = array();
            foreach ( (array) $this->args['scopes'] as $id => $scope ) {
                $id = (string) $id;
                if ( preg_match( '/^[a-z0-9_.:-]{1,40}$/', $id ) ) {
                    $scopes[ $id ] = array(
                        'label'      => (string) ( is_array( $scope ) && isset( $scope['label'] ) ? $scope['label'] : $id ),
                        'words'      => (string) ( is_array( $scope ) && isset( $scope['words'] ) ? $scope['words'] : $id ),
                        'capability' => (string) ( is_array( $scope ) && isset( $scope['capability'] ) ? $scope['capability'] : '' ),
                    );
                }
            }

            return $scopes;
        }

        public function scopes_for( $user_id )
        {
            $scopes = array();
            foreach ( $this->scopes() as $id => $scope ) {
                if ( '' === $scope['capability'] || ( (int) $user_id > 0 && user_can( (int) $user_id, $scope['capability'] ) ) ) {
                    $scopes[ $id ] = $scope;
                }
            }

            return $scopes;
        }

        public function clean_scopes_for( array $scopes, $user_id )
        {
            return array_values( array_intersect( $this->clean_scopes( $scopes ), array_keys( $this->scopes_for( $user_id ) ) ) );
        }

        public function may( $scope )
        {
            $scopes = $this->scopes();
            if ( ! isset( $scopes[ (string) $scope ] ) || ! $this->part->may( (string) $scope ) ) {
                return false;
            }

            return '' === $scopes[ (string) $scope ]['capability'] || current_user_can( $scopes[ (string) $scope ]['capability'] );
        }

        public function default_scopes()
        {
            $given = $this->clean_scopes( (array) $this->args['default_scopes'] );

            return empty( $given ) ? array_keys( $this->scopes() ) : $given;
        }

        public function clean_scopes( array $scopes )
        {
            $given = array_map( 'strval', array_filter( $scopes, 'is_scalar' ) );

            return array_values( array_intersect( array_keys( $this->scopes() ), $given ) );
        }

        private function word( $key, $default )
        {
            return isset( $this->args['words'][ $key ] ) && '' !== (string) $this->args['words'][ $key ] ? (string) $this->args['words'][ $key ] : $default;
        }

        private function code( $name )
        {
            return (string) $this->args['codes'] . '_' . $name;
        }

        public function routes()
        {
            if ( '' === trim( (string) $this->args['namespace'], '/' ) ) {
                return;
            }

            register_rest_route( trim( (string) $this->args['namespace'], '/' ), '/' . ltrim( (string) $this->args['route'], '/' ), array(
                'methods'             => array( 'GET', 'POST', 'DELETE' ),
                'callback'            => array( $this, 'handle' ),
                'permission_callback' => array( $this, 'authenticate' ),
            ) );
        }

        public function is_mine( WP_REST_Request $request )
        {
            return '/' . trim( (string) $this->args['namespace'], '/' ) . '/' . ltrim( (string) $this->args['route'], '/' ) === untrailingslashit( (string) $request->get_route() );
        }

        public function authenticate( WP_REST_Request $request )
        {
            $header = trim( (string) $request->get_header( 'authorization' ) );
            $bearer = preg_match( '/^Bearer\s+(\S+)$/i', $header, $m ) ? $m[1] : '';
            $own    = '' !== $this->key_header() ? trim( (string) $request->get_header( strtolower( str_replace( '-', '_', $this->key_header() ) ) ) ) : '';

            if ( '' === $bearer && '' === $own ) {
                return new WP_Error( $this->code( 'no_key' ), $this->word( 'no_key', _x( 'Sign in: send a key as Authorization: Bearer and the key, or connect with OAuth.', 'MCP server', 'wordplus-sdk' ) ), array( 'status' => 401 ) );
            }

            if ( '' !== $bearer && 0 === strpos( $bearer, WordPlus_SDK_MCP_Server_OAuth::ACCESS_PREFIX ) ) {
                $connection = $this->part->oauth()->access( $bearer, $this );
                if ( ! $connection ) {
                    return new WP_Error( $this->code( 'bad_token' ), $this->word( 'bad_token', _x( 'This sign-in has ended or is not for this server. Sign in again.', 'MCP server', 'wordplus-sdk' ) ), array( 'status' => 401 ) );
                }
            } else {
                $connection = $this->from_key( '' !== $bearer ? $bearer : $own );
                if ( ! $connection ) {
                    return new WP_Error( $this->code( 'bad_key' ), $this->word( 'bad_key', _x( 'This key does not work. Connect again.', 'MCP server', 'wordplus-sdk' ) ), array( 'status' => 401 ) );
                }
            }

            if ( ! user_can( (int) $connection['user_id'], $this->capability() ) ) {
                return new WP_Error( $this->code( 'not_member' ), $this->word( 'not_allowed', _x( 'The person this connection signs in as may no longer use this server.', 'MCP server', 'wordplus-sdk' ) ), array( 'status' => 403 ) );
            }

            $this->part->sign_in( $connection );

            return true;
        }

        public function from_key( $key )
        {
            if ( '' === $this->key_prefix() || ! preg_match( '/^' . preg_quote( $this->key_prefix(), '/' ) . '(\d+)_([A-Za-z0-9]{' . WordPlus_SDK_MCP_Server::SECRET_LENGTH . '})$/', trim( (string) $key ), $m ) ) {
                return null;
            }

            $row = $this->part->store()->find( 'connections', array(
                'server' => $this->id,
                'kind'   => 'key',
                'secret' => WordPlus_SDK_MCP_Server::hash( $m[2] ),
            ) );

            if ( ! $row || ( (int) $m[1] !== (int) $row['id'] && 'key:' . (int) $m[1] !== (string) $row['client_id'] ) ) {
                return null;
            }

            return $this->part->connection( (int) $row['id'] );
        }

        public function handle( WP_REST_Request $request )
        {
            try {
                if ( 'POST' !== $request->get_method() ) {
                    $response = new WP_REST_Response( null, 405 );
                    $response->header( 'Allow', 'POST' );

                    return $response;
                }

                $version = $request->get_header( 'mcp_protocol_version' );
                if ( null !== $version && '' !== $version && ! in_array( $version, self::PROTOCOLS, true ) ) {
                    /* translators: %s: the versions of MCP the site speaks */
                    return new WP_REST_Response( self::error( null, self::INVALID_REQUEST, sprintf( _x( 'This version of MCP is not one the site speaks: %s.', 'MCP server', 'wordplus-sdk' ), implode( ', ', self::PROTOCOLS ) ) ), 400 );
                }

                $body = json_decode( (string) $request->get_body(), true );
                if ( ! is_array( $body ) ) {
                    return new WP_REST_Response( self::error( null, self::PARSE_ERROR, _x( 'The request is not JSON.', 'MCP server', 'wordplus-sdk' ) ), 400 );
                }

                if ( array() !== $body && array_keys( $body ) === range( 0, count( $body ) - 1 ) ) {
                    $answers = array_values( array_filter( array_map( array( $this, 'message' ), $body ) ) );

                    return empty( $answers ) ? new WP_REST_Response( null, 202 ) : self::response( $answers );
                }

                $answer = $this->message( $body );

                return null === $answer ? new WP_REST_Response( null, 202 ) : self::response( $answer );
            } finally {
                $this->part->sign_out();
            }
        }

        public function message( $message )
        {
            if ( ! is_array( $message ) || '2.0' !== ( isset( $message['jsonrpc'] ) ? $message['jsonrpc'] : '' ) ) {
                return self::error( null, self::INVALID_REQUEST, _x( 'Not a message of JSON-RPC 2.0.', 'MCP server', 'wordplus-sdk' ) );
            }

            $id = isset( $message['id'] ) ? $message['id'] : null;
            if ( null !== $id && ! is_string( $id ) && ! is_int( $id ) ) {
                return self::error( null, self::INVALID_REQUEST, _x( 'The id of a request is a string or a number.', 'MCP server', 'wordplus-sdk' ) );
            }

            if ( ! isset( $message['method'] ) ) {
                return array_key_exists( 'result', $message ) || array_key_exists( 'error', $message ) ? null : self::error( $id, self::INVALID_REQUEST, _x( 'The message has no method.', 'MCP server', 'wordplus-sdk' ) );
            }

            $method = (string) $message['method'];
            $params = isset( $message['params'] ) && is_array( $message['params'] ) ? $message['params'] : array();

            if ( ! array_key_exists( 'id', $message ) ) {
                return null;
            }

            switch ( $method ) {
                case 'initialize':
                    return self::result( $id, $this->initialize( $params ) );
                case 'ping':
                    return self::result( $id, new stdClass() );
                case 'tools/list':
                    return self::result( $id, array( 'tools' => $this->listed() ) );
                case 'tools/call':
                    return $this->call( $id, $params );
                default:
                    /* translators: %s: a method of MCP, as resources/list */
                    return self::error( $id, self::METHOD_NOT_FOUND, sprintf( _x( 'The site does not offer %s.', 'MCP server', 'wordplus-sdk' ), $method ) );
            }
        }

        private function initialize( array $params )
        {
            $asked      = (string) ( isset( $params['protocolVersion'] ) ? $params['protocolVersion'] : '' );
            $connection = $this->part->current();

            if ( $connection && isset( $params['clientInfo'] ) && is_array( $params['clientInfo'] ) ) {
                $this->part->name_from_client( (int) $connection['id'], $params['clientInfo'] );
            }

            $answer = array(
                'protocolVersion' => in_array( $asked, self::PROTOCOLS, true ) ? $asked : self::PROTOCOLS[0],
                'capabilities'    => array( 'tools' => array( 'listChanged' => false ) ),
                'serverInfo'      => array(
                    'name'    => (string) $this->args['name'],
                    'title'   => $this->title(),
                    'version' => (string) $this->args['version'],
                ),
            );

            if ( is_callable( $this->args['instructions'] ) ) {
                $answer['instructions'] = (string) call_user_func( $this->args['instructions'], $this->part->current() );
            }

            return $answer;
        }

        public function tools()
        {
            $tools = array();
            $own   = is_callable( $this->args['tools'] ) ? (array) call_user_func( $this->args['tools'] ) : array();
            foreach ( $own as $tool ) {
                if ( is_array( $tool ) && isset( $tool['name'], $tool['execute'] ) && is_callable( $tool['execute'] ) && preg_match( '/^[A-Za-z0-9_.-]{1,128}$/', (string) $tool['name'] ) ) {
                    $tools[ (string) $tool['name'] ] = $tool;
                }
            }

            $abilities = is_callable( $this->args['abilities'] ) ? (array) call_user_func( $this->args['abilities'] ) : (array) $this->args['abilities'];
            foreach ( $abilities as $name => $scopes ) {
                $ability = function_exists( 'wp_get_ability' ) ? wp_get_ability( (string) $name ) : null;
                if ( $ability ) {
                    $tool                    = $this->from_ability( $ability, (array) $scopes );
                    $tools[ $tool['name'] ] = $tool;
                }
            }

            return $tools;
        }

        public static function tool_name( $ability )
        {
            return str_replace( '/', '-', (string) $ability );
        }

        private function from_ability( $ability, array $scopes )
        {
            $meta = (array) $ability->get_meta();

            return array(
                'name'          => self::tool_name( $ability->get_name() ),
                'title'         => (string) $ability->get_label(),
                'description'   => (string) $ability->get_description(),
                'input_schema'  => (array) $ability->get_input_schema(),
                'output_schema' => (array) $ability->get_output_schema(),
                'annotations'   => isset( $meta['annotations'] ) ? (array) $meta['annotations'] : array(),
                'scopes'        => $this->clean_scopes( $scopes ),
                'permission'    => function ( $arguments ) use ( $ability ) {
                    return $ability->check_permissions( $arguments );
                },
                'execute'       => function ( $arguments ) use ( $ability ) {
                    return $ability->execute( $arguments );
                },
            );
        }

        public function allowed( array $tool )
        {
            $scopes = isset( $tool['scopes'] ) ? (array) $tool['scopes'] : array();
            if ( empty( $scopes ) ) {
                return true;
            }

            foreach ( $scopes as $scope ) {
                if ( $this->may( (string) $scope ) ) {
                    return true;
                }
            }

            return false;
        }

        public function listed()
        {
            $listed = array();
            foreach ( $this->tools() as $tool ) {
                if ( $this->allowed( $tool ) ) {
                    $listed[] = $this->describe( $tool );
                }
            }

            return $listed;
        }

        private function describe( array $tool )
        {
            $title       = (string) ( isset( $tool['title'] ) ? $tool['title'] : $tool['name'] );
            $annotations = isset( $tool['annotations'] ) ? (array) $tool['annotations'] : array();
            $described   = array(
                'name'        => (string) $tool['name'],
                'title'       => $title,
                'description' => (string) ( isset( $tool['description'] ) ? $tool['description'] : '' ),
                'inputSchema' => self::json_schema( isset( $tool['input_schema'] ) && ! empty( $tool['input_schema'] ) ? (array) $tool['input_schema'] : array( 'type' => 'object' ) ),
                'annotations' => array( 'title' => $title ),
            );

            if ( ! empty( $tool['output_schema'] ) ) {
                $described['outputSchema'] = self::json_schema( (array) $tool['output_schema'] );
            }

            foreach ( array(
                'readonly'    => 'readOnlyHint',
                'destructive' => 'destructiveHint',
                'idempotent'  => 'idempotentHint',
            ) as $from => $to ) {
                if ( isset( $annotations[ $from ] ) && is_bool( $annotations[ $from ] ) ) {
                    $described['annotations'][ $to ] = $annotations[ $from ];
                }
            }
            $described['annotations']['openWorldHint'] = ! empty( $annotations['open_world'] );

            $schemes = array();
            foreach ( isset( $tool['scopes'] ) ? (array) $tool['scopes'] : array() as $scope ) {
                $schemes[] = array( 'type' => 'oauth2', 'scopes' => array( (string) $scope ) );
            }
            if ( ! empty( $schemes ) ) {
                $described['securitySchemes'] = $schemes;
                $described['_meta']           = array( 'securitySchemes' => $schemes );
            }

            return $described;
        }

        private function call( $id, array $params )
        {
            $name  = (string) ( isset( $params['name'] ) ? $params['name'] : '' );
            $tools = $this->tools();

            if ( ! isset( $tools[ $name ] ) ) {
                /* translators: %s: the name of a tool */
                return self::error( $id, self::INVALID_PARAMS, sprintf( _x( 'There is no tool named %s.', 'MCP server', 'wordplus-sdk' ), $name ) );
            }

            $tool      = $tools[ $name ];
            $arguments = isset( $params['arguments'] ) ? $params['arguments'] : array();
            if ( ! is_array( $arguments ) ) {
                return self::error( $id, self::INVALID_PARAMS, _x( 'The arguments of a tool are an object.', 'MCP server', 'wordplus-sdk' ) );
            }

            if ( ! $this->allowed( $tool ) ) {
                $scopes = $this->scopes();
                $first  = isset( $tool['scopes'][0] ) ? (string) $tool['scopes'][0] : '';
                /* translators: %s: what a connection may be allowed to do, as Reply */
                $word = $this->word( 'nothing_allowed', _x( 'This connection is not allowed to do this. Connect it again with %s allowed.', 'MCP server', 'wordplus-sdk' ) );

                return self::result( $id, self::failed( sprintf( $word, isset( $scopes[ $first ] ) ? $scopes[ $first ]['label'] : $first ) ) );
            }

            $allowed = isset( $tool['permission'] ) && is_callable( $tool['permission'] ) ? call_user_func( $tool['permission'], $arguments ) : true;
            if ( true !== $allowed ) {
                return self::result( $id, self::failed( is_wp_error( $allowed ) ? $allowed->get_error_message() : _x( 'This connection is not allowed to do this.', 'MCP server', 'wordplus-sdk' ) ) );
            }

            $output = call_user_func( $tool['execute'], $arguments );
            if ( is_wp_error( $output ) ) {
                return self::result( $id, self::failed( $output->get_error_message() ) );
            }

            $output = is_array( $output ) ? $output : array( 'result' => $output );

            return self::result( $id, array(
                'content'           => array(
                    array(
                        'type' => 'text',
                        'text' => (string) wp_json_encode( $output ),
                    ),
                ),
                'structuredContent' => (object) $output,
                'isError'           => false,
            ) );
        }

        private static function failed( $reason )
        {
            return array(
                'content' => array(
                    array(
                        'type' => 'text',
                        'text' => (string) $reason,
                    ),
                ),
                'isError' => true,
            );
        }

        public static function json_schema( array $schema )
        {
            foreach ( $schema as $key => $value ) {
                if ( 'default' === $key && array() === $value && 'object' === ( isset( $schema['type'] ) ? $schema['type'] : '' ) ) {
                    $schema[ $key ] = new stdClass();
                } elseif ( 'properties' === $key && is_array( $value ) ) {
                    $properties = array();
                    foreach ( $value as $name => $property ) {
                        $properties[ $name ] = is_array( $property ) ? self::json_schema( $property ) : $property;
                    }
                    $schema[ $key ] = empty( $properties ) ? new stdClass() : $properties;
                } elseif ( 'items' === $key && is_array( $value ) ) {
                    $schema[ $key ] = self::json_schema( $value );
                }
            }

            return $schema;
        }

        private static function result( $id, $result )
        {
            return array(
                'jsonrpc' => '2.0',
                'id'      => $id,
                'result'  => $result,
            );
        }

        private static function error( $id, $code, $message )
        {
            return array(
                'jsonrpc' => '2.0',
                'id'      => $id,
                'error'   => array(
                    'code'    => (int) $code,
                    'message' => (string) $message,
                ),
            );
        }

        private static function response( array $data )
        {
            $response = new WP_REST_Response( $data, 200 );
            $response->header( 'Cache-Control', 'no-store, private' );

            return $response;
        }

        public function challenge( $error = '' )
        {
            $parts = array(
                'realm="' . str_replace( '"', '', $this->title() ) . '"',
                'resource_metadata="' . $this->metadata_url() . '"',
                'scope="' . implode( ' ', $this->default_scopes() ) . '"',
            );

            if ( '' !== $error ) {
                $parts[] = 'error="' . $error . '"';
            }

            return 'Bearer ' . implode( ', ', $parts );
        }

        public function headers( $response )
        {
            if ( 401 === $response->get_status() ) {
                $data    = $response->get_data();
                $refused = is_array( $data ) && isset( $data['code'] ) && in_array( $data['code'], array( $this->code( 'bad_key' ), $this->code( 'bad_token' ) ), true );
                $response->header( 'WWW-Authenticate', $this->challenge( $refused ? 'invalid_token' : '' ) );
            } elseif ( 405 === $response->get_status() ) {
                $response->header( 'Allow', 'POST' );
            }

            return $response;
        }

        public function resource_metadata()
        {
            return array(
                'resource'                 => $this->address(),
                'authorization_servers'    => array( $this->part->oauth()->issuer() ),
                'scopes_supported'         => array_keys( $this->scopes() ),
                'bearer_methods_supported' => array( 'header' ),
                'resource_name'            => $this->title(),
            );
        }
    }
}
