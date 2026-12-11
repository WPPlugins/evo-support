<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Forms_Privacy' ) ) {
    final class WordPlus_SDK_Forms_Privacy
    {
        const PER = 50;

        private $forms;

        public function __construct( $forms )
        {
            $this->forms = $forms;
        }

        public function register()
        {
            add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'exporters' ) );
            add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'erasers' ) );
        }

        public function exporters( $exporters )
        {
            $exporters['wordplus-form-entries'] = array(
                'exporter_friendly_name' => __( 'Form entries', 'wordplus-sdk' ),
                'callback'               => array( $this, 'export' ),
            );

            return $exporters;
        }

        public function erasers( $erasers )
        {
            $erasers['wordplus-form-entries'] = array(
                'eraser_friendly_name' => __( 'Form entries', 'wordplus-sdk' ),
                'callback'             => array( $this, 'erase' ),
            );

            return $erasers;
        }

        public function export( $email, $page = 1 )
        {
            $entries = $this->forms->entries()->of_email( $email, $page, self::PER );
            $items   = array();

            foreach ( $entries as $entry ) {
                $form = $this->forms->get( $entry['owner'], $entry['form'] );
                $data = array(
                    array( 'name' => __( 'Form', 'wordplus-sdk' ), 'value' => $form ? $form['name'] : $entry['form'] ),
                    array( 'name' => __( 'Sent', 'wordplus-sdk' ), 'value' => gmdate( 'Y-m-d H:i', $entry['created_at'] ) ),
                );

                $labels = array();
                foreach ( $form ? $form['fields'] : array() as $field ) {
                    $labels[ $field['id'] ] = '' !== $field['label'] ? $field['label'] : $field['id'];
                }

                foreach ( is_array( $entry['answers'] ) ? $entry['answers'] : array() as $id => $value ) {
                    $data[] = array(
                        'name'  => isset( $labels[ $id ] ) ? $labels[ $id ] : (string) $id,
                        'value' => WordPlus_SDK_Forms_Entries::text( $value ),
                    );
                }

                $items[] = array(
                    'group_id'    => 'wordplus-form-entries',
                    'group_label' => __( 'Form entries', 'wordplus-sdk' ),
                    'item_id'     => 'wordplus-form-entry-' . $entry['id'],
                    'data'        => $data,
                );
            }

            return array(
                'data' => $items,
                'done' => count( $entries ) < self::PER,
            );
        }

        public function erase( $email, $page = 1 )
        {
            $entries = $this->forms->entries()->of_email( $email, 1, self::PER );
            $ids     = array();

            foreach ( $entries as $entry ) {
                do_action( 'wordplus_forms_erase', $entry );
                $ids[] = $entry['id'];
            }

            $removed = $this->forms->entries()->delete( $ids );

            return array(
                'items_removed'  => $removed > 0,
                'items_retained' => false,
                'messages'       => array(),
                'done'           => count( $entries ) < self::PER,
            );
        }
    }
}
