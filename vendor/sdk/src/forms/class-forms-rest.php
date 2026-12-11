<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Forms_Rest' ) ) {
    final class WordPlus_SDK_Forms_Rest
    {
        const NS = 'wordplus/v1';

        const RESERVED = array( 'entries', 'import', 'templates', 'check' );

        private $forms;

        public function __construct( $forms )
        {
            $this->forms = $forms;
        }

        public function register()
        {
            $owner = '(?P<owner>[a-z0-9_\-]+)';
            $key   = '(?P<key>[a-z0-9\-]+)';

            register_rest_route( self::NS, '/forms/' . $owner, array(
                array( 'methods' => 'GET', 'callback' => array( $this, 'list_forms' ), 'permission_callback' => array( $this, 'team' ) ),
                array( 'methods' => 'POST', 'callback' => array( $this, 'save' ), 'permission_callback' => array( $this, 'team' ) ),
            ) );
            register_rest_route( self::NS, '/forms/' . $owner . '/check', array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'check' ),
                'permission_callback' => array( $this, 'team' ),
            ) );
            register_rest_route( self::NS, '/forms/' . $owner . '/templates', array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'templates' ),
                'permission_callback' => array( $this, 'team' ),
            ) );
            register_rest_route( self::NS, '/forms/' . $owner . '/import', array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'import' ),
                'permission_callback' => array( $this, 'team' ),
            ) );
            register_rest_route( self::NS, '/forms/' . $owner . '/entries', array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'entries' ),
                'permission_callback' => array( $this, 'team' ),
            ) );
            register_rest_route( self::NS, '/forms/' . $owner . '/entries/csv', array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'csv' ),
                'permission_callback' => array( $this, 'team' ),
            ) );
            register_rest_route( self::NS, '/forms/' . $owner . '/entries/(?P<id>\d+)', array(
                array( 'methods' => 'GET', 'callback' => array( $this, 'entry' ), 'permission_callback' => array( $this, 'team' ) ),
                array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_entry' ), 'permission_callback' => array( $this, 'team' ) ),
            ) );
            register_rest_route( self::NS, '/forms/' . $owner . '/entries/(?P<id>\d+)/release', array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'release' ),
                'permission_callback' => array( $this, 'team' ),
            ) );
            register_rest_route( self::NS, '/forms/' . $owner . '/' . $key, array(
                array( 'methods' => 'GET', 'callback' => array( $this, 'get' ), 'permission_callback' => array( $this, 'team' ) ),
                array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete' ), 'permission_callback' => array( $this, 'team' ) ),
            ) );
            register_rest_route( self::NS, '/forms/' . $owner . '/' . $key . '/export', array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'export' ),
                'permission_callback' => array( $this, 'team' ),
            ) );
            register_rest_route( self::NS, '/forms/' . $owner . '/' . $key . '/words', array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'words' ),
                'permission_callback' => array( $this, 'team' ),
            ) );
            register_rest_route( self::NS, '/forms/' . $owner . '/' . $key . '/versions', array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'versions' ),
                'permission_callback' => array( $this, 'team' ),
            ) );
            register_rest_route( self::NS, '/forms/' . $owner . '/' . $key . '/versions/(?P<version>\d+)', array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'restore' ),
                'permission_callback' => array( $this, 'team' ),
            ) );
        }

        public function team( WP_REST_Request $request )
        {
            return $this->forms->can( (string) $request['owner'] );
        }

        private static function body( WP_REST_Request $request )
        {
            $body = $request->get_json_params();

            return is_array( $body ) ? $body : $request->get_body_params();
        }

        public function list_forms( WP_REST_Request $request )
        {
            $owner  = (string) $request['owner'];
            $month  = strtotime( gmdate( 'Y-m-01 00:00:00' ) );
            $counts = $this->forms->entries()->counts( $owner, $month );
            $out    = array();

            foreach ( $this->forms->all( $owner ) as $form ) {
                $form['counts'] = isset( $counts[ $form['key'] ] ) ? $counts[ $form['key'] ] : array( 'sent' => 0, 'month' => 0, 'held' => 0 );
                $out[]          = $form;
            }

            return rest_ensure_response( array( 'forms' => $out ) );
        }

        public function save( WP_REST_Request $request )
        {
            $body = self::body( $request );
            $form = isset( $body['form'] ) && is_array( $body['form'] ) ? $body['form'] : $body;

            if ( isset( $form['key'] ) && in_array( $form['key'], self::RESERVED, true ) ) {
                $form['key'] = $form['key'] . '-form';
            }

            return rest_ensure_response( $this->forms->save( (string) $request['owner'], $form, get_current_user_id() ) );
        }

        public function check( WP_REST_Request $request )
        {
            $body    = self::body( $request );
            $checked = $this->forms->check( isset( $body['form'] ) ? $body['form'] : $body, (string) $request['owner'] );

            return rest_ensure_response( array(
                'errors'   => $checked['errors'],
                'warnings' => $checked['warnings'],
            ) );
        }

        public function templates( WP_REST_Request $request )
        {
            return rest_ensure_response( array( 'templates' => $this->forms->templates( (string) $request['owner'] ) ) );
        }

        public function import( WP_REST_Request $request )
        {
            $body = self::body( $request );
            $file = isset( $body['file'] ) ? $body['file'] : $body;

            return rest_ensure_response( $this->forms->import( (string) $request['owner'], $file, get_current_user_id() ) );
        }

        public function get( WP_REST_Request $request )
        {
            $form = $this->forms->get( (string) $request['owner'], (string) $request['key'] );

            return $form ? rest_ensure_response( $form ) : self::no_form();
        }

        public function delete( WP_REST_Request $request )
        {
            return $this->forms->delete( (string) $request['owner'], (string) $request['key'] ) ? rest_ensure_response( array( 'deleted' => true ) ) : self::no_form();
        }

        public function export( WP_REST_Request $request )
        {
            $file = $this->forms->export( (string) $request['owner'], (string) $request['key'] );

            return $file ? rest_ensure_response( $file ) : self::no_form();
        }

        public function words( WP_REST_Request $request )
        {
            $form = $this->forms->get( (string) $request['owner'], (string) $request['key'] );

            return $form ? rest_ensure_response( $this->forms->translations()->languages( $form, (string) $request['owner'] ) ) : self::no_form();
        }

        public function versions( WP_REST_Request $request )
        {
            return rest_ensure_response( array( 'versions' => $this->forms->versions()->list_of( (string) $request['owner'], (string) $request['key'] ) ) );
        }

        public function restore( WP_REST_Request $request )
        {
            return rest_ensure_response( $this->forms->restore( (string) $request['owner'], (string) $request['key'], (int) $request['version'], get_current_user_id() ) );
        }

        private function search_args( WP_REST_Request $request )
        {
            $this->forms->entries();

            return array(
                'owner'    => (string) $request['owner'],
                'form'     => WordPlus_SDK_Forms::key( (string) $request->get_param( 'form' ) ),
                'state'    => sanitize_key( (string) $request->get_param( 'state' ) ),
                'from'     => absint( $request->get_param( 'from' ) ),
                'to'       => absint( $request->get_param( 'to' ) ),
                'search'   => sanitize_text_field( (string) $request->get_param( 'search' ) ),
                'page'     => max( 1, absint( $request->get_param( 'page' ) ) ),
                'per_page' => min( WordPlus_SDK_Forms_Entries::PAGE, max( 1, absint( $request->get_param( 'per_page' ) ? $request->get_param( 'per_page' ) : 25 ) ) ),
            );
        }

        public function entries( WP_REST_Request $request )
        {
            return rest_ensure_response( $this->forms->entries()->search( $this->search_args( $request ) ) );
        }

        public function entry( WP_REST_Request $request )
        {
            $entry = $this->forms->entries()->get( (int) $request['id'] );

            if ( ! $entry || $entry['owner'] !== (string) $request['owner'] ) {
                return new WP_Error( 'wordplus_form_entry', __( 'That entry is not here', 'wordplus-sdk' ), array( 'status' => 404 ) );
            }

            return rest_ensure_response( $entry );
        }

        public function release( WP_REST_Request $request )
        {
            $entry = $this->forms->release( (string) $request['owner'], (int) $request['id'] );

            return is_wp_error( $entry ) ? $entry : rest_ensure_response( $entry );
        }

        public function delete_entry( WP_REST_Request $request )
        {
            $entry = $this->forms->entries()->get( (int) $request['id'] );

            if ( ! $entry || $entry['owner'] !== (string) $request['owner'] ) {
                return new WP_Error( 'wordplus_form_entry', __( 'That entry is not here', 'wordplus-sdk' ), array( 'status' => 404 ) );
            }

            do_action( 'wordplus_forms_erase', $entry );
            $this->forms->entries()->delete( array( $entry['id'] ) );

            return rest_ensure_response( array( 'deleted' => true ) );
        }

        public function csv( WP_REST_Request $request )
        {
            $args = $this->search_args( $request );
            $form = '' !== $args['form'] ? $this->forms->get( $args['owner'], $args['form'] ) : null;

            if ( ! $form ) {
                return self::no_form();
            }

            $response = rest_ensure_response(
                array(
                    'name' => sanitize_file_name( $form['key'] . '-' . gmdate( 'Y-m-d' ) . '.csv' ),
                    'csv'  => "\xEF\xBB\xBF" . $this->forms->entries()->csv( $form, $args ),
                )
            );
            $response->header( 'Cache-Control', 'private, no-store' );

            return $response;
        }

        private static function no_form()
        {
            return new WP_Error( 'wordplus_form_none', __( 'That form is not here', 'wordplus-sdk' ), array( 'status' => 404 ) );
        }
    }
}
