<?php
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/mcp-server/class-mcp-server-store.php';
require_once __DIR__ . '/mcp-server/class-mcp-server-endpoint.php';
require_once __DIR__ . '/mcp-server/class-mcp-server-clients.php';
require_once __DIR__ . '/mcp-server/class-mcp-server-oauth.php';
require_once __DIR__ . '/mcp-server/class-mcp-server-consent.php';

if ( ! class_exists( 'WordPlus_SDK_MCP_Server' ) ) {
    final class WordPlus_SDK_MCP_Server
    {
        const INIT = 'wordplus_mcp_server_init';

        const PRUNE = 'wordplus_mcp_server_prune';

        const REST_NAMESPACE = 'wordplus/v1';

        const SECRET_LENGTH = 40;

        const USED_EVERY = 60;

        private $sdk;

        private $servers = array();

        private $asked = false;

        private $store = null;

        private $oauth = null;

        private $consent = null;

        private $current = null;

        private $previous_user = 0;

        public function __construct( WordPlus_SDK $sdk )
        {
            $this->sdk = $sdk;
        }

        public function sdk()
        {
            return $this->sdk;
        }

        public function register( $id, array $args )
        {
            $id = sanitize_key( (string) $id );

            $this->servers[ $id ] = new WordPlus_SDK_MCP_Server_Endpoint( $this, $id, $args );

            return $this->servers[ $id ];
        }

        private function ask()
        {
            if ( ! $this->asked ) {
                $this->asked = true;

                do_action( self::INIT, $this );
            }
        }

        public function server( $id )
        {
            $this->ask();

            return isset( $this->servers[ (string) $id ] ) ? $this->servers[ (string) $id ] : null;
        }

        public function servers()
        {
            $this->ask();

            return $this->servers;
        }

        public function server_for( $resource )
        {
            $wanted = self::canonical( $resource );

            foreach ( $this->servers() as $server ) {
                if ( '' !== $wanted && self::canonical( $server->address() ) === $wanted ) {
                    return $server;
                }
            }

            return null;
        }

        public static function canonical( $url )
        {
            $url   = trim( (string) $url );
            $parts = '' === $url || false !== strpos( $url, '#' ) ? false : wp_parse_url( $url );

            if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
                return '';
            }

            $scheme = strtolower( (string) $parts['scheme'] );
            $port   = isset( $parts['port'] ) ? (int) $parts['port'] : 0;
            $port   = ( 'https' === $scheme && 443 === $port ) || ( 'http' === $scheme && 80 === $port ) ? 0 : $port;
            $path   = isset( $parts['path'] ) ? rtrim( (string) $parts['path'], '/' ) : '';

            return $scheme . '://' . strtolower( (string) $parts['host'] ) . ( $port ? ':' . $port : '' ) . $path . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' );
        }

        public function store()
        {
            if ( null === $this->store ) {
                $this->store = new WordPlus_SDK_MCP_Server_Table();
            }

            return $this->store;
        }

        public function use_store( WordPlus_SDK_MCP_Server_Store $store )
        {
            $this->store = $store;
        }

        public function oauth()
        {
            if ( null === $this->oauth ) {
                $this->oauth = new WordPlus_SDK_MCP_Server_OAuth( $this );
            }

            return $this->oauth;
        }

        public function consent()
        {
            if ( null === $this->consent ) {
                $this->consent = new WordPlus_SDK_MCP_Server_Consent( $this );
            }

            return $this->consent;
        }

        public static function secret( $length )
        {
            return wp_generate_password( (int) $length, false, false );
        }

        public static function hash( $secret )
        {
            return hash( 'sha256', (string) $secret );
        }

        private function typed( array $row )
        {
            $server        = $this->server( (string) $row['server'] );
            $row['id']     = (int) $row['id'];
            $row['scopes'] = $server ? $server->clean_scopes( explode( ',', (string) $row['scopes'] ) ) : array_values( array_filter( explode( ',', (string) $row['scopes'] ) ) );

            return $row;
        }

        public function connection( $id )
        {
            $row = (int) $id > 0 ? $this->store()->find( 'connections', array( 'id' => (int) $id ) ) : null;

            return $row ? $this->typed( $row ) : null;
        }

        public function connections( $server, $user_id = 0 )
        {
            $where = array( 'server' => (string) $server );
            if ( (int) $user_id > 0 ) {
                $where['user_id'] = (int) $user_id;
            }

            return array_map( array( $this, 'typed' ), $this->store()->select( 'connections', $where ) );
        }

        public function create_key( $server, $user_id, array $scopes, $by )
        {
            $endpoint = $this->server( $server );

            if ( ! $endpoint ) {
                return new WP_Error( 'wordplus_mcp_no_server', _x( 'There is no such MCP server on this site.', 'MCP server', 'wordplus-sdk' ), array( 'status' => 404 ) );
            }

            if ( (int) $user_id <= 0 || ! user_can( (int) $user_id, $endpoint->capability() ) ) {
                return new WP_Error( 'wordplus_mcp_not_allowed', _x( 'A connection signs in as someone who may use this server. Choose one.', 'MCP server', 'wordplus-sdk' ), array( 'status' => 400 ) );
            }

            $secret = self::secret( self::SECRET_LENGTH );
            $id     = $this->store()->insert( 'connections', array(
                'server'     => $endpoint->id(),
                'kind'       => 'key',
                'user_id'    => (int) $user_id,
                'name'       => '',
                'client'     => '',
                'client_id'  => '',
                'scopes'     => implode( ',', $endpoint->clean_scopes_for( $scopes, (int) $user_id ) ),
                'secret'     => self::hash( $secret ),
                'created_by' => (int) $by,
                'created_at' => time(),
                'used_at'    => 0,
            ) );

            $connection = $this->connection( $id );
            if ( ! $connection ) {
                return new WP_Error( 'wordplus_mcp_not_saved', _x( 'The connection could not be made. Try again.', 'MCP server', 'wordplus-sdk' ), array( 'status' => 500 ) );
            }

            return array(
                'connection' => $connection,
                'key'        => $endpoint->key_prefix() . $id . '_' . $secret,
            );
        }

        public function import_keys( $server, array $rows )
        {
            $endpoint = $this->server( $server );
            $taken    = 0;

            foreach ( $rows as $row ) {
                $secret = isset( $row['secret'] ) ? strtolower( (string) $row['secret'] ) : '';
                if ( ! $endpoint || ! preg_match( '/^[0-9a-f]{64}$/', $secret ) || $this->store()->find( 'connections', array( 'server' => $endpoint->id(), 'secret' => $secret ) ) ) {
                    continue;
                }

                $taken += $this->store()->insert( 'connections', array(
                    'server'     => $endpoint->id(),
                    'kind'       => 'key',
                    'user_id'    => (int) ( isset( $row['user_id'] ) ? $row['user_id'] : 0 ),
                    'name'       => mb_substr( (string) ( isset( $row['name'] ) ? $row['name'] : '' ), 0, 100 ),
                    'client'     => mb_substr( (string) ( isset( $row['client'] ) ? $row['client'] : '' ), 0, 190 ),
                    'client_id'  => 'key:' . (int) ( isset( $row['id'] ) ? $row['id'] : 0 ),
                    'scopes'     => implode( ',', $endpoint->clean_scopes( (array) ( isset( $row['scopes'] ) ? $row['scopes'] : array() ) ) ),
                    'secret'     => $secret,
                    'created_by' => (int) ( isset( $row['created_by'] ) ? $row['created_by'] : 0 ),
                    'created_at' => (int) ( isset( $row['created_at'] ) ? $row['created_at'] : time() ),
                    'used_at'    => (int) ( isset( $row['used_at'] ) ? $row['used_at'] : 0 ),
                ) ) > 0 ? 1 : 0;
            }

            return $taken;
        }

        public function connect_app( WordPlus_SDK_MCP_Server_Endpoint $server, $user_id, $client_id, $name, array $scopes )
        {
            $where = array(
                'server'    => $server->id(),
                'kind'      => 'app',
                'user_id'   => (int) $user_id,
                'client_id' => (string) $client_id,
            );
            $set   = array(
                'name'       => mb_substr( (string) $name, 0, 100 ),
                'scopes'     => implode( ',', $server->clean_scopes_for( $scopes, (int) $user_id ) ),
                'created_by' => (int) $user_id,
                'created_at' => time(),
            );

            $row = $this->store()->find( 'connections', $where );
            if ( $row ) {
                $this->store()->update( 'connections', array( 'id' => (int) $row['id'] ), $set );
                $connection = $this->connection( (int) $row['id'] );
            } else {
                $connection = $this->connection( $this->store()->insert( 'connections', $where + $set + array( 'client' => '', 'secret' => '', 'used_at' => 0 ) ) );
            }

            if ( $connection ) {
                do_action( 'wordplus_mcp_server_connected', $connection, $server );
            }

            return $connection;
        }

        public function disconnect( $id )
        {
            $connection = $this->connection( $id );
            if ( ! $connection ) {
                return false;
            }

            $this->store()->delete( 'tokens', array( 'connection' => (int) $id ) );
            if ( 'app' === $connection['kind'] ) {
                $this->store()->delete( 'tokens', array( 'kind' => 'code', 'user_id' => (int) $connection['user_id'], 'client_id' => (string) $connection['client_id'] ) );
            }

            return $this->store()->delete( 'connections', array( 'id' => (int) $id ) ) > 0;
        }

        public function forget( $server, $user_id = 0 )
        {
            $count = 0;
            foreach ( $this->connections( $server, $user_id ) as $connection ) {
                $count += $this->disconnect( (int) $connection['id'] ) ? 1 : 0;
            }

            if ( (int) $user_id <= 0 ) {
                $this->store()->delete( 'tokens', array( 'server' => (string) $server ) );
            }

            return $count;
        }

        public function deleted_user( $user_id )
        {
            if ( (int) get_option( WordPlus_SDK_MCP_Server_Table::SCHEMA_OPTION, 0 ) <= 0 && $this->store() instanceof WordPlus_SDK_MCP_Server_Table ) {
                return;
            }

            foreach ( $this->store()->select( 'connections', array( 'user_id' => (int) $user_id ) ) as $row ) {
                $this->disconnect( (int) $row['id'] );
            }
            $this->store()->delete( 'tokens', array( 'user_id' => (int) $user_id ) );
        }

        public function name_from_client( $id, array $client )
        {
            $connection = $this->connection( $id );
            $name       = self::client_name( $client );

            if ( ! $connection || '' === $name ) {
                return $connection ? (string) $connection['name'] : '';
            }

            if ( isset( $connection['kind'] ) && 'app' === $connection['kind'] ) {
                $name = (string) $connection['name'];
            }

            $raw = mb_substr( sanitize_text_field( trim( (string) ( isset( $client['name'] ) ? $client['name'] : '' ) . ' ' . (string) ( isset( $client['version'] ) ? $client['version'] : '' ) ) ), 0, 190 );
            if ( $connection['name'] !== $name || $connection['client'] !== $raw ) {
                $this->store()->update( 'connections', array( 'id' => (int) $id ), array( 'name' => $name, 'client' => $raw ) );

                if ( null !== $this->current && (int) $this->current['id'] === (int) $id ) {
                    $this->current['name']   = $name;
                    $this->current['client'] = $raw;
                }
            }

            return $name;
        }

        public static function client_name( array $client )
        {
            $name  = trim( (string) ( isset( $client['name'] ) ? $client['name'] : '' ) );
            $title = trim( (string) ( isset( $client['title'] ) ? $client['title'] : '' ) );
            $key   = strtolower( (string) preg_replace( '/[^A-Za-z0-9]+/', '-', $name . ' ' . $title ) );

            $known = array(
                'claude-code'        => 'Claude Code',
                'claude'             => 'Claude',
                'openai'             => 'ChatGPT',
                'chatgpt'            => 'ChatGPT',
                'codex'              => 'Codex',
                'cursor'             => 'Cursor',
                'windsurf'           => 'Windsurf',
                'visual-studio-code' => 'VS Code',
                'vscode'             => 'VS Code',
                'copilot'            => 'Copilot',
                'gemini'             => 'Gemini',
            );
            foreach ( $known as $part => $product ) {
                if ( false !== strpos( $key, $part ) ) {
                    return $product;
                }
            }

            $given = sanitize_text_field( '' !== $title ? $title : (string) preg_replace( '/[-_]+/', ' ', $name ) );

            return mb_substr( '' !== $title ? $given : ucfirst( $given ), 0, 60 );
        }

        public function sign_in( array $connection )
        {
            if ( null === $this->current ) {
                $this->previous_user = get_current_user_id();
            }

            $this->current = $connection;
            wp_set_current_user( (int) $connection['user_id'] );

            if ( time() - (int) $connection['used_at'] >= self::USED_EVERY ) {
                $this->store()->update( 'connections', array( 'id' => (int) $connection['id'] ), array( 'used_at' => time() ) );
            }
        }

        public function sign_out()
        {
            if ( null === $this->current ) {
                return;
            }

            $this->current = null;
            wp_set_current_user( $this->previous_user );
            $this->previous_user = 0;
        }

        public function current()
        {
            return $this->current;
        }

        public function may( $scope )
        {
            return null === $this->current || in_array( (string) $scope, (array) $this->current['scopes'], true );
        }

        public function ip()
        {
            if ( ! class_exists( 'WordPlus_SDK_Client' ) && class_exists( 'WordPlus_SDK' ) && is_readable( WordPlus_SDK::instance()->path( 'src/class-client.php' ) ) ) {
                require_once WordPlus_SDK::instance()->path( 'src/class-client.php' );
            }

            $ip = class_exists( 'WordPlus_SDK_Client' ) ? (string) WordPlus_SDK_Client::ip() : '';

            if ( '' === $ip ) {
                $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) filter_var( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ), FILTER_VALIDATE_IP ) : '';
            }

            return (string) apply_filters( 'wordplus_mcp_server_ip', $ip );
        }

        public function limit( $what, $most, $window )
        {
            $most = (int) apply_filters( 'wordplus_mcp_server_limit', (int) $most, (string) $what, (int) $window );
            if ( $most <= 0 ) {
                return true;
            }

            $name  = 'wordplus_mcp_' . substr( self::hash( $what . '|' . $this->ip() . '|' . wp_salt( 'nonce' ) ), 0, 32 );
            $count = get_transient( $name );
            $count = is_array( $count ) && (int) $count['ends'] > time() ? $count : array( 'hits' => 0, 'ends' => time() + (int) $window );
            $count['hits']++;
            set_transient( $name, $count, max( 1, (int) $count['ends'] - time() ) );

            return $count['hits'] > $most ? max( 1, (int) $count['ends'] - time() ) : true;
        }

        public function routes()
        {
            $servers = $this->servers();
            if ( empty( $servers ) ) {
                return;
            }

            foreach ( $servers as $server ) {
                $server->routes();
            }

            $this->oauth()->routes();

            add_filter( 'rest_post_dispatch', array( $this, 'post_dispatch' ), 20, 3 );
            add_filter( 'rest_pre_serve_request', array( $this, 'serve_empty' ), 10, 4 );
            add_filter( 'rest_allowed_cors_headers', array( $this, 'cors_headers' ) );
        }

        public function post_dispatch( $response, $server, $request )
        {
            if ( ! $response instanceof WP_HTTP_Response || ! $request instanceof WP_REST_Request ) {
                return $response;
            }

            foreach ( $this->servers() as $endpoint ) {
                if ( $endpoint->is_mine( $request ) ) {
                    return $endpoint->headers( $response );
                }
            }

            return $response;
        }

        public function serve_empty( $served, $result, $request, $server )
        {
            if ( ! $served && $result instanceof WP_HTTP_Response && $request instanceof WP_REST_Request && null === $result->get_data() && in_array( $result->get_status(), array( 202, 405 ), true ) ) {
                foreach ( $this->servers() as $endpoint ) {
                    if ( $endpoint->is_mine( $request ) ) {
                        return true;
                    }
                }
            }

            return (bool) $served;
        }

        public function cors_headers( $headers )
        {
            $extra = array( 'MCP-Protocol-Version', 'Mcp-Session-Id', 'Last-Event-ID' );
            foreach ( $this->servers() as $endpoint ) {
                if ( '' !== $endpoint->key_header() ) {
                    $extra[] = $endpoint->key_header();
                }
            }

            return array_values( array_unique( array_merge( (array) $headers, $extra ) ) );
        }

        public function discovery( $path, array $query = array() )
        {
            if ( empty( $this->servers() ) ) {
                return null;
            }

            return $this->oauth()->well_known( (string) $path, $query );
        }

        public function prune()
        {
            $this->store()->expire( time() - DAY_IN_SECONDS );
            $this->oauth()->clients()->prune();
        }

        public function schedule()
        {
            if ( function_exists( 'wp_next_scheduled' ) && ! wp_next_scheduled( self::PRUNE ) ) {
                wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::PRUNE );
            }
        }
    }
}
