<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_MCP_Server_Consent' ) ) {
    final class WordPlus_SDK_MCP_Server_Consent
    {
        const PAGE = 'wordplus-mcp-authorize';

        const HANDLE = 'wordplus-mcp-consent';

        const NONCE = 'wordplus_mcp_authorize';

        private $part;

        private $data = null;

        public function __construct( WordPlus_SDK_MCP_Server $part )
        {
            $this->part = $part;
        }

        public function url( array $params = array() )
        {
            $query = http_build_query( WordPlus_SDK_MCP_Server_OAuth::asked( $params ), '', '&', PHP_QUERY_RFC3986 );

            return admin_url( 'admin.php?page=' . self::PAGE . ( '' === $query ? '' : '&' . $query ) );
        }

        public function menu()
        {
            $hook = add_submenu_page( '', _x( 'Connect an app', 'Admin page title', 'wordplus-sdk' ), '', 'read', self::PAGE, array( $this, 'render' ) );

            if ( $hook ) {
                add_action( 'load-' . $hook, array( $this, 'load' ) );
            }

            return $hook;
        }

        private static function action( array $params )
        {
            return self::NONCE . '|' . md5( ( isset( $params['client_id'] ) ? $params['client_id'] : '' ) . '|' . ( isset( $params['redirect_uri'] ) ? $params['redirect_uri'] : '' ) . '|' . ( isset( $params['code_challenge'] ) ? $params['code_challenge'] : '' ) );
        }

        private static function named( array $input )
        {
            $named = array();

            foreach ( array_merge( WordPlus_SDK_MCP_Server_OAuth::ASKED, array( '_wpnonce', 'decision' ) ) as $name ) {
                if ( isset( $input[ $name ] ) && is_string( $input[ $name ] ) ) {
                    $named[ $name ] = sanitize_text_field( wp_unslash( $input[ $name ] ) );
                }
            }

            if ( isset( $input['scopes'] ) && is_array( $input['scopes'] ) ) {
                $named['scopes'] = array_values( array_map( 'sanitize_text_field', array_filter( wp_unslash( $input['scopes'] ), 'is_string' ) ) );
            }

            return $named;
        }

        public function load()
        {
            if ( ! headers_sent() ) {
                header( 'X-Frame-Options: DENY' );
                header( "Content-Security-Policy: frame-ancestors 'none'" );
                header( 'Referrer-Policy: no-referrer' );
                header( 'Cache-Control: no-store, private' );
            }

            $method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
            if ( 'POST' === $method ) {
                if ( ! wp_verify_nonce( isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '', self::action( WordPlus_SDK_MCP_Server_OAuth::asked( self::named( $_POST ) ) ) ) ) {
                    $chosen = self::expired();
                } else {
                    $chosen = $this->choose( self::named( $_POST ), get_current_user_id() );
                }
                if ( ! empty( $chosen['redirect'] ) ) {
                    wp_redirect( $chosen['redirect'], 302, 'WordPlus SDK' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
                    exit;
                }
                $this->data = $this->data( array(), get_current_user_id(), isset( $chosen['message'] ) ? (string) $chosen['message'] : '' );
            } else {
                $this->data = $this->data( self::named( $_GET ), get_current_user_id() );
                if ( ! empty( $this->data['back'] ) && ! empty( $this->data['auto'] ) ) {
                    wp_redirect( $this->data['back'], 302, 'WordPlus SDK' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
                    exit;
                }
            }

            $this->enqueue();
        }

        private static function expired()
        {
            return array( 'ok' => false, 'message' => _x( 'This page was open too long. Start again from the app.', 'MCP server', 'wordplus-sdk' ) );
        }

        public function choose( array $post, $user_id )
        {
            $params = WordPlus_SDK_MCP_Server_OAuth::asked( $post );
            $nonce  = isset( $post['_wpnonce'] ) ? (string) $post['_wpnonce'] : '';

            if ( ! wp_verify_nonce( $nonce, self::action( $params ) ) ) {
                return self::expired();
            }

            $ticked = isset( $post['scopes'] ) && is_array( $post['scopes'] ) ? array_map( 'strval', $post['scopes'] ) : array();

            return $this->part->oauth()->decide( $params, (int) $user_id, isset( $post['decision'] ) && 'allow' === $post['decision'], $ticked );
        }

        public function data( array $get, $user_id, $error = '' )
        {
            $site = array(
                'name' => wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ),
                'host' => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
            );

            if ( '' !== $error ) {
                return array( 'error' => $error, 'site' => $site );
            }

            if ( ! $this->part->oauth()->may_allow( $get, $user_id ) ) {
                return array( 'error' => _x( 'Your account may not connect apps to this site.', 'MCP server', 'wordplus-sdk' ), 'site' => $site );
            }

            $check = $this->part->oauth()->check( $get );
            if ( ! $check['ok'] && ! empty( $check['redirect'] ) ) {
                $asked  = WordPlus_SDK_MCP_Server_OAuth::asked( $get );
                $client = $this->part->oauth()->clients()->get( isset( $asked['client_id'] ) ? $asked['client_id'] : '' );
                $auto   = is_array( $client ) && 'cimd' === $client['kind']
                    && strtolower( (string) wp_parse_url( $check['redirect'], PHP_URL_HOST ) ) === $this->part->oauth()->clients()->host( $client );

                return array( 'error' => '', 'site' => $site, 'back' => $check['redirect'], 'auto' => $auto );
            }
            if ( ! $check['ok'] ) {
                return array( 'error' => (string) $check['message'], 'site' => $site );
            }

            $server = $check['server'];
            if ( ! user_can( (int) $user_id, $server->capability() ) ) {
                return array( 'error' => _x( 'Your account may not connect apps to this site.', 'MCP server', 'wordplus-sdk' ), 'site' => $site );
            }

            $client  = $check['client'];
            $clients = $this->part->oauth()->clients();
            $user    = get_userdata( (int) $user_id );
            $named   = $clients->name( $client );
            $name    = $clients->shown( $client );
            $params  = WordPlus_SDK_MCP_Server_OAuth::asked( $get );
            $scopes  = array();
            foreach ( $server->scopes_for( (int) $user_id ) as $id => $scope ) {
                $scopes[] = array( 'value' => $id, 'label' => $scope['label'] );
            }

            return array(
                'error'    => '',
                'site'     => $site,
                'app'      => array(
                    'name'  => $name,
                    'host'  => $clients->host( $client ),
                    'back'  => (string) wp_parse_url( $check['redirect_uri'], PHP_URL_HOST ),
                    'local' => $clients->local( $client ),
                    'named' => 'cimd' === $client['kind'] ? 'document' : 'registered',
                    'known' => $named['known'],
                ),
                'server'   => array(
                    'title' => $server->title(),
                    'icon'  => $server->icon(),
                ),
                'person'   => $user ? (string) $user->display_name : '',
                'scopes'   => $scopes,
                'ticked'   => $server->clean_scopes_for( (array) $check['scopes'], (int) $user_id ),
                'action'   => admin_url( 'admin.php?page=' . self::PAGE ),
                'fields'   => $params + array( '_wpnonce' => wp_create_nonce( self::action( $params ) ) ),
                'settings' => $server->settings(),
            );
        }

        private function enqueue()
        {
            $sdk = $this->part->sdk();

            require_once $sdk->path( 'src/class-ui.php' );
            WordPlus_SDK_UI::enqueue();

            wp_register_script( self::HANDLE, $sdk->url( 'mcp-server/mcp-server-consent.min.js' ), $sdk->i18n()->deps( self::HANDLE, array( WordPlus_SDK_UI::UI, 'wp-element', 'wp-i18n' ) ), WordPlus_SDK_UI::asset_version( 'mcp-server/mcp-server-consent.min.js' ), true );
            wp_enqueue_script( self::HANDLE );
            wp_add_inline_script( self::HANDLE, 'window.wordplusMcpConsent = ' . wp_json_encode( $this->data ) . ';', 'before' );
        }

        public function render()
        {
            if ( is_array( $this->data ) && ! empty( $this->data['back'] ) ) {
                echo '<div class="wrap"><p><a href="' . esc_url( $this->data['back'] ) . '">' . esc_html_x( 'Go back to the app', 'MCP server', 'wordplus-sdk' ) . '</a></p></div>';
                return;
            }

            echo '<div id="wordplus-mcp-consent"></div>';
        }
    }
}
