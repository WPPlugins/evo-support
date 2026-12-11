<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Assistants_Sources' ) ) {
    final class WordPlus_SDK_Assistants_Sources
    {
        private $sources = array();

        public function number( array $source )
        {
            $label = mb_substr( trim( sanitize_text_field( (string) ( isset( $source['label'] ) ? $source['label'] : '' ) ) ), 0, 120 );
            $url   = esc_url_raw( (string) ( isset( $source['url'] ) ? $source['url'] : '' ) );
            if ( '' === $label ) {
                return 0;
            }

            foreach ( $this->sources as $number => $known ) {
                if ( $known['label'] === $label && $known['url'] === $url ) {
                    return (int) $number;
                }
            }

            $base                     = isset( $source['base'] ) && is_array( $source['base'] ) ? $source['base'] : array();
            $number                   = count( $this->sources ) + 1;
            $this->sources[ $number ] = array(
                'label'   => $label,
                'url'     => $url,
                'teamUrl' => esc_url_raw( (string) ( isset( $source['teamUrl'] ) ? $source['teamUrl'] : '' ) ),
                'article' => max( 0, (int) ( isset( $source['article'] ) ? $source['article'] : 0 ) ),
                'base'    => (string) ( isset( $base['name'] ) ? $base['name'] : '' ),
                'color'   => (string) ( isset( $base['color'] ) ? $base['color'] : '' ),
            );
            if ( isset( $source['item'] ) ) {
                $this->sources[ $number ]['item'] = $source['item'];
            }

            return $number;
        }

        public function get( $number )
        {
            return isset( $this->sources[ (int) $number ] ) ? $this->sources[ (int) $number ] : null;
        }

        public function cited( array $numbers )
        {
            $out = array();
            $had = array();

            foreach ( $numbers as $number ) {
                $source = $this->get( $number );
                if ( null === $source || isset( $had[ $source['label'] . '|' . $source['url'] ] ) ) {
                    continue;
                }
                $had[ $source['label'] . '|' . $source['url'] ] = true;

                $cited = array_filter(
                    array(
                        'label'   => $source['label'],
                        'url'     => $source['url'],
                        'teamUrl' => $source['teamUrl'],
                        'base'    => $source['base'],
                        'color'   => $source['color'],
                    ),
                    'strlen'
                );
                if ( ! empty( $source['article'] ) ) {
                    $cited['article'] = (int) $source['article'];
                }
                $out[] = $cited;
            }

            return $out;
        }

        public function passages( array $numbers )
        {
            $out = array();

            foreach ( $numbers as $number ) {
                $source = $this->get( $number );
                if ( isset( $source['item'] ) ) {
                    $out[] = $source['item'];
                }
            }

            return $out;
        }
    }
}

if ( ! class_exists( 'WordPlus_SDK_Assistants_Knowledge' ) ) {
    final class WordPlus_SDK_Assistants_Knowledge
    {
        const TOOL = 'search_knowledge_base';

        const RESULTS = 5;

        const PASSAGE = 1500;

        private $sources = array();

        public function register( $id, array $args )
        {
            $id = sanitize_key( (string) $id );
            if ( '' === $id || ! isset( $args['search'] ) || ! is_callable( $args['search'] ) ) {
                return false;
            }

            $this->sources[ $id ] = array(
                'id'     => $id,
                'label'  => (string) ( isset( $args['label'] ) ? $args['label'] : $id ),
                'search' => $args['search'],
            );

            return true;
        }

        public function sources()
        {
            return array_values(
                array_map(
                    static function ( $source ) {
                        return array(
                            'id'    => $source['id'],
                            'label' => $source['label'],
                        );
                    },
                    $this->sources
                )
            );
        }

        public function has( $id )
        {
            return isset( $this->sources[ sanitize_key( (string) $id ) ] );
        }

        public function search( $query, array $ids = array(), $limit = self::RESULTS, array $context = array() )
        {
            $query = trim( (string) $query );
            $found = array();
            if ( '' === $query ) {
                return $found;
            }

            foreach ( $this->sources as $id => $source ) {
                if ( ! empty( $ids ) && ! in_array( $id, $ids, true ) ) {
                    continue;
                }

                try {
                    $passages = call_user_func( $source['search'], $query, (int) $limit, $context );
                } catch ( Throwable $e ) {
                    $passages = array();
                }

                foreach ( is_array( $passages ) ? $passages : array() as $item ) {
                    $item = is_object( $item ) ? get_object_vars( $item ) : $item;
                    if ( is_array( $item ) ) {
                        $found[] = $item + array( 'from' => $id );
                    }
                }

                if ( count( $found ) >= $limit ) {
                    break;
                }
            }

            return array_slice( $found, 0, max( 0, (int) $limit ) );
        }

        public function tool( $description )
        {
            return array(
                'name'        => self::TOOL,
                'description' => (string) $description,
                'parameters'  => array(
                    'type'       => 'object',
                    'properties' => array(
                        'query' => array(
                            'type'        => 'string',
                            'description' => 'What to search for, in a few words.',
                        ),
                    ),
                    'required'   => array( 'query' ),
                ),
            );
        }

        public static function read( array $found, WordPlus_SDK_Assistants_Sources $sources, $source = null )
        {
            return implode( "\n\n", self::pieces( $found, $sources, $source ) );
        }

        public static function pieces( array $found, WordPlus_SDK_Assistants_Sources $sources, $source = null )
        {
            $parts = array();

            foreach ( $found as $item ) {
                $item = is_object( $item ) ? get_object_vars( $item ) : $item;
                if ( ! is_array( $item ) ) {
                    continue;
                }

                $text = (string) ( isset( $item['text'] ) ? $item['text'] : ( isset( $item['content'] ) ? $item['content'] : ( isset( $item['passage'] ) ? $item['passage'] : ( isset( $item['excerpt'] ) ? $item['excerpt'] : '' ) ) ) );
                $text = trim( wp_strip_all_tags( $text ) );
                if ( '' === $text ) {
                    continue;
                }

                if ( is_callable( $source ) ) {
                    $given = (array) call_user_func( $source, $item, $text );
                } else {
                    $label = trim( (string) ( isset( $item['title'] ) ? $item['title'] : ( isset( $item['label'] ) ? $item['label'] : '' ) ) );
                    $given = array(
                        'label' => '' !== $label ? $label : wp_trim_words( $text, 6, '…' ),
                        'url'   => (string) ( isset( $item['url'] ) ? $item['url'] : '' ),
                        'item'  => $item,
                    );
                }

                $number = $sources->number( $given );
                if ( $number <= 0 ) {
                    continue;
                }
                $known   = $sources->get( $number );
                $parts[] = '[' . $number . '] ' . $known['label'] . "\n" . mb_substr( $text, 0, self::PASSAGE );
            }

            return $parts;
        }
    }
}
