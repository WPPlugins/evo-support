<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Upgrade' ) ) {
    final class WordPlus_SDK_Upgrade
    {
        const ROCKET = '&nbsp;<svg class="wordplus-sdk-rocket" width="11" height="11" viewBox="0 0 512 512" fill="currentColor" aria-hidden="true" focusable="false" style="vertical-align:-1px"><path d="M505.12019,19.09375c-1.18945-5.53125-6.65819-11-12.207-12.1875C460.716,0,435.507,0,410.40747,0,307.17523,0,245.26909,55.20312,199.05238,128H94.83772c-16.34763.01562-35.55658,11.875-42.88664,26.48438L2.51562,253.29688A28.4,28.4,0,0,0,0,264a24.00867,24.00867,0,0,0,24.00582,24H127.81618l-22.47457,22.46875c-11.36521,11.36133-12.99607,32.25781,0,45.25L156.24582,406.625c11.15623,11.1875,32.15619,13.15625,45.27726,0l22.47457-22.46875V488a24.00867,24.00867,0,0,0,24.00581,24,28.55934,28.55934,0,0,0,10.707-2.51562l98.72834-49.39063c14.62888-7.29687,26.50776-26.5,26.50776-42.85937V312.79688c72.59753-46.3125,128.03493-108.40626,128.03493-211.09376C512.07526,76.5,512.07526,51.29688,505.12019,19.09375ZM384.04033,168A40,40,0,1,1,424.05,128,40.02322,40.02322,0,0,1,384.04033,168Z"/></svg>';

        const KEEP = HOUR_IN_SECONDS;

        private $product;

        public function __construct( WordPlus_SDK_Product $product )
        {
            $this->product = $product;
        }

        public function admin_hooks()
        {
            $hook = $this->product->is_network_active() ? 'network_admin_menu' : 'admin_menu';

            add_action( $hook, array( $this, 'menu' ), 30 );
            add_action( $hook, array( $this, 'last' ), PHP_INT_MAX );
        }

        public function last()
        {
            $parent = (string) $this->product->get( 'menu.parent' );
            $slug   = $this->product->page( 'pricing' );
            $item   = '' === $parent || '' === $slug ? false : remove_submenu_page( $parent, $slug );

            if ( is_array( $item ) ) {
                add_submenu_page( $parent, (string) $item[3], (string) $item[0], (string) $item[1], $slug, array( $this, 'render' ) );
            }
        }

        public function menu()
        {
            $slug = $this->product->page( 'pricing' );
            if ( '' === $slug ) {
                return;
            }

            $licensed = null !== $this->site_licence();
            $label    = $licensed ? _x( 'Pricing', 'Admin menu', 'wordplus-sdk' ) : _x( 'Upgrade', 'Admin menu', 'wordplus-sdk' );
            $hook     = add_submenu_page( (string) $this->product->get( 'menu.parent' ), $label, $licensed ? $label : $label . self::ROCKET, 'manage_options', $slug, array( $this, 'render' ), 93 );

            if ( $hook ) {
                add_action( 'load-' . $hook, function () {
                    WordPlus_SDK_UI::enqueue_upgrade( $this->page_data(), $this->offers_trial() );
                } );
            }
        }

        public function site_licence()
        {
            $sdk = WordPlus_SDK::instance();

            if ( ! method_exists( $sdk, 'products_on' ) ) {
                return null;
            }

            foreach ( $sdk->products_on( WordPlus_SDK::CLOUD ) as $product ) {
                $licence = $product->licence();

                if ( ! is_object( $licence ) || ! method_exists( $licence, 'is_active' ) || ! $licence->is_active() ) {
                    return null;
                }

                return method_exists( $licence, 'refused' ) && null !== $licence->refused( $this->product->slug() ) ? null : $licence;
            }

            return null;
        }

        private function equivalent_plans()
        {
            $plans = (array) $this->product->get( 'equivalent_plans', array() );

            if ( method_exists( WordPlus_SDK::instance(), 'products_on' ) ) {
                foreach ( WordPlus_SDK::instance()->products_on( WordPlus_SDK::CLOUD ) as $product ) {
                    $plans += (array) $product->get( 'equivalent_plans', array() );
                }
            }

            return array_map( 'strval', $plans );
        }

        public function offers_trial()
        {
            return (bool) $this->product->get( 'upgrade.trial' ) && WordPlus_SDK::instance()->has_part( 'upgrade-trial' ) && null === $this->site_licence();
        }

        public function render()
        {
            echo '<div id="wordplus-sdk-upgrade" class="wplus-root"></div>';
        }

        public function routes()
        {
            register_rest_route( trim( (string) $this->product->get( 'rest.namespace' ), '/' ), '/' . trim( (string) $this->product->get( 'rest.base' ), '/' ) . '/pricing', array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'pricing' ),
                'permission_callback' => array( $this, 'can_see_pricing' ),
            ) );
        }

        public function can_see_pricing()
        {
            return current_user_can( 'manage_options' );
        }

        public function pricing()
        {
            $locale = (string) preg_replace( '/[^A-Za-z_]/', '', determine_locale() );
            $kept   = 'wordplus_sdk_pricing_' . str_replace( '-', '_', $this->product->slug() ) . ( 'en_US' === $locale ? '' : '_' . strtolower( $locale ) );
            $cached = get_site_transient( $kept );

            if ( is_array( $cached ) ) {
                return $cached;
            }

            $path     = 'api/v1/plugins/' . rawurlencode( $this->product->slug() ) . '/pricing?lang=' . rawurlencode( $locale );
            $response = WordPlus_SDK::remote( 'GET', WordPlus_SDK::instance()->server() . $path, array( 'timeout' => 15 ), array( 'service' => 'wordplus-cloud', 'credentials' => 'none', 'does' => 'read' ) );
            $data     = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );

            if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) || ! is_array( $data ) ) {
                return new WP_Error( 'unreachable', __( 'WordPlus Cloud could not be reached. Please try again in a minute.', 'wordplus-sdk' ), array( 'status' => 503 ) );
            }

            set_site_transient( $kept, $data, self::KEEP );

            return $data;
        }

        public function page_data()
        {
            $user    = wp_get_current_user();
            $licence = $this->site_licence();
            $stored  = null !== $licence ? (array) $licence->get() : array();

            return array(
                'page'     => 'pricing',
                'rest'     => array(
                    'root'  => '/' . trim( (string) $this->product->get( 'rest.namespace' ), '/' ) . '/' . trim( (string) $this->product->get( 'rest.base' ), '/' ),
                    'nonce' => wp_create_nonce( 'wp_rest' ),
                ),
                'product'  => array(
                    'slug'            => $this->product->slug(),
                    'name'            => $this->product->name(),
                    'icon'            => (string) $this->product->get( 'icon' ),
                    'version'         => $this->product->version(),
                    'paidBuild'       => false,
                    'upgrade'         => true,
                    'alone'           => true,
                    'canActivate'     => false,
                    'equivalentPlans' => (object) $this->equivalent_plans(),
                    'forceConstant'   => '',
                    'words'           => array_map( function ( $word ) {
                        return is_array( $word ) ? array_map( 'strval', $word ) : (string) $word;
                    }, $this->product->words() ),
                    'support'         => array(),
                ),
                'license'  => array(
                    'active'    => null !== $licence,
                    'plan'      => isset( $stored['plan'] ) ? (string) $stored['plan'] : '',
                    'expiresAt' => ! empty( $stored['expires_at'] ) ? (string) $stored['expires_at'] : null,
                    'trialUsed' => ! $this->offers_trial(),
                ),
                'urls'     => array(
                    'pricing'  => $this->product->page_url( 'pricing' ),
                    'contact'  => '',
                    'portal'   => (string) $this->product->get( 'account_url' ),
                    'checkout' => (string) $this->product->get( 'checkout_url' ),
                ),
                'checkout' => array(
                    'site'    => '',
                    'return'  => '',
                    'state'   => '',
                    'trial'   => $this->offers_trial(),
                    'install' => '',
                ),
                'install'  => null,
                'user'     => array(
                    'email' => $user ? $user->user_email : '',
                    'name'  => $user ? $user->display_name : '',
                ),
            );
        }
    }
}
