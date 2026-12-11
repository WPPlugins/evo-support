<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Assistants_Runner' ) ) {
    final class WordPlus_SDK_Assistants_Runner
    {
        const KINDS = array( 'key', 'quota', 'rate', 'down', 'model', 'request', 'refused', 'empty' );

        const TIMEOUT = 60;

        const MAX_TOKENS = 2048;

        const RETRY_DELAYS = array( 1, 3 );

        const RETRY_AFTER_MAX = 20;

        private $ai;

        public function __construct( $ai )
        {
            $this->ai = $ai;
        }

        public function run( array $request, $on_text, $call_tool = null )
        {
            $provider = (string) ( isset( $request['provider'] ) ? $request['provider'] : '' );
            $model    = (string) ( isset( $request['model'] ) ? $request['model'] : '' );
            $own      = isset( $request['prices'] ) && is_array( $request['prices'] ) ? $request['prices'] : array();
            $priced   = (float) ( isset( $own['input'] ) ? $own['input'] : 0 ) > 0 || (float) ( isset( $own['output'] ) ? $own['output'] : 0 ) > 0 ? array( 'prices' => $own ) : array();
            if ( ! empty( $request['owner'] ) ) {
                $priced['owner'] = (string) $request['owner'];
            }
            $ai       = $this->ai;
            $instance = $ai ? $ai->provider( $provider, isset( $request['key'] ) ? $request['key'] : null, (string) ( isset( $request['owner'] ) ? $request['owner'] : '' ) ) : null;

            if ( null === $instance ) {
                return self::error( 'request', null === $ai ? _x( 'AI features are not part of this build of the plugin.', 'AI', 'wordplus-sdk' ) : _x( 'This AI provider is not available.', 'AI assistants', 'wordplus-sdk' ), array( 'usage' => self::no_usage() ) );
            }

            if ( null !== $call_tool && method_exists( $instance, 'tools_of' ) && false === $instance->tools_of( $model ) ) {
                return self::error( 'model', _x( 'This model does not call tools, so it cannot search the knowledge.', 'AI assistants', 'wordplus-sdk' ), array( 'usage' => self::no_usage(), 'why' => 'tools' ) );
            }

            $delays  = isset( $request['retry_delays'] ) && is_array( $request['retry_delays'] ) ? array_values( $request['retry_delays'] ) : self::RETRY_DELAYS;
            $delays  = method_exists( $instance, 'retry_delays' ) ? array_values( (array) $instance->retry_delays( $delays ) ) : $delays;
            $timeout = method_exists( $instance, 'timeout' ) ? (int) $instance->timeout( self::TIMEOUT ) : self::TIMEOUT;
            $started = microtime( true );
            $retried = array();
            $tried   = static function () use ( &$retried, $started ) {
                $waited = array_sum( array_column( $retried, 'delay' ) );

                return array(
                    'tries'   => count( $retried ) + 1,
                    'seconds' => (int) round( max( microtime( true ) - $started, $waited ) ),
                    'first'   => isset( $retried[0] ) ? $retried[0] : null,
                );
            };

            $text  = '';
            $after = false;
            $tools = null === $call_tool ? null : static function ( $name, $args ) use ( $call_tool, &$after ) {
                $after = true;

                return (string) call_user_func( $call_tool, (string) $name, is_array( $args ) ? $args : array() );
            };

            $answer = $instance->respond(
                array(
                    'model'           => $model,
                    'system'          => (string) ( isset( $request['system'] ) ? $request['system'] : '' ),
                    'messages'        => (array) ( isset( $request['messages'] ) ? $request['messages'] : array() ),
                    'tools'           => null === $tools ? array() : (array) ( isset( $request['tools'] ) ? $request['tools'] : array() ),
                    'call_tool'       => $tools,
                    'max_tokens'      => (int) ( isset( $request['max_tokens'] ) ? $request['max_tokens'] : self::MAX_TOKENS ),
                    'effort'          => (string) ( isset( $request['effort'] ) ? $request['effort'] : 'low' ),
                    'store'           => false,
                    'timeout'         => $timeout,
                    'retries'         => count( $delays ),
                    'retry_delays'    => $delays,
                    'retry_after_max' => self::RETRY_AFTER_MAX,
                    'wait'            => isset( $request['wait'] ) ? $request['wait'] : null,
                    'on_retry'        => static function ( $try, $kind, $message, $delay ) use ( &$retried ) {
                        $retried[] = array(
                            'kind'  => (string) $kind,
                            'said'  => WordPlus_SDK_Assistants_Runner::said( (string) $message ),
                            'delay' => max( 0, (int) $delay ),
                        );
                    },
                )
            );

            $meta = null;
            foreach ( $answer as $part ) {
                if ( is_string( $part ) ) {
                    if ( '' === $part ) {
                        continue;
                    }
                    if ( $after && '' !== $text && ! preg_match( '/\s$/', $text ) && ! preg_match( '/^\s/', $part ) ) {
                        $part = "\n\n" . $part;
                    }
                    $after = false;
                    $text .= $part;
                    call_user_func( $on_text, $part );
                    continue;
                }

                if ( ! is_array( $part ) || ! isset( $part[0] ) ) {
                    continue;
                }

                if ( 'error' === $part[0] ) {
                    $data  = isset( $part[3] ) && is_array( $part[3] ) ? $part[3] : array();
                    $spent = isset( $data['meta'] ) && is_array( $data['meta'] ) && ! empty( $data['meta']['usage'] )
                        ? self::usage( $ai->cost( array_merge( array( 'provider' => $provider, 'model' => $model ), $data['meta'] ), $priced ) )
                        : self::no_usage();
                    $how   = $tried();

                    return self::error(
                        (string) ( isset( $part[2] ) ? $part[2] : 'request' ),
                        self::said( (string) ( isset( $part[1] ) ? $part[1] : '' ) ),
                        array(
                            'usage'   => $spent,
                            'wrote'   => '' !== $text,
                            'status'  => (int) ( isset( $data['status'] ) ? $data['status'] : 0 ),
                            'tries'   => $how['tries'],
                            'seconds' => $how['seconds'],
                        )
                    );
                }

                if ( 'finish' === $part[0] ) {
                    $meta = isset( $part[1] ) && is_array( $part[1] ) ? $part[1] : array();
                    break;
                }
            }

            if ( null === $meta ) {
                return self::error(
                    'down',
                    _x( 'The answer stopped before it was complete.', 'AI assistants', 'wordplus-sdk' ),
                    array(
                        'usage' => self::no_usage(),
                        'wrote' => '' !== $text,
                    )
                );
            }

            $meta  = array_merge( array( 'provider' => $provider, 'model' => $model ), $meta );
            $usage = self::usage( $ai->cost( $meta, $priced ) );
            $stop  = (string) ( isset( $meta['stop_reason'] ) ? $meta['stop_reason'] : ( isset( $meta['incomplete'] ) ? $meta['incomplete'] : '' ) );

            if ( '' === trim( $text ) ) {
                return in_array( $stop, array( 'refusal', 'safety', 'content_filter' ), true )
                    ? self::error( 'refused', _x( 'The model declined to answer.', 'AI assistants', 'wordplus-sdk' ), array( 'usage' => $usage ) )
                    : self::error( 'empty', _x( 'The model gave no answer.', 'AI assistants', 'wordplus-sdk' ), array( 'usage' => $usage ) );
            }

            $how = $tried();

            return array(
                'text'     => $text,
                'usage'    => $usage,
                'rounds'   => max( 1, (int) ( isset( $meta['rounds'] ) ? $meta['rounds'] : 1 ) ),
                'stop'     => $stop,
                'provider' => $provider,
                'model'    => $model,
                'first'    => empty( $meta['each_round'][0] ) ? $usage : self::usage( $ai->cost( array_merge( $meta, array( 'usage' => $meta['each_round'][0] ) ), $priced ) ),
                'tries'    => $how['tries'],
                'seconds'  => $how['seconds'],
                'retried'  => $how['first'],
            );
        }

        public static function usage( array $cost )
        {
            $read  = max( 0, (int) ( isset( $cost['cacheReadTokens'] ) ? $cost['cacheReadTokens'] : 0 ) );
            $write = max( 0, (int) ( isset( $cost['cacheWriteTokens'] ) ? $cost['cacheWriteTokens'] : 0 ) );

            return array(
                'input'       => max( 0, (int) ( isset( $cost['promptTokens'] ) ? $cost['promptTokens'] : 0 ) - $read - $write ),
                'output'      => max( 0, (int) ( isset( $cost['outputTokens'] ) ? $cost['outputTokens'] : 0 ) ),
                'cache_read'  => $read,
                'cache_write' => $write,
                'cost'        => isset( $cost['totalCost'] ) ? (float) $cost['totalCost'] : null,
            );
        }

        public static function no_usage()
        {
            return array(
                'input'       => 0,
                'output'      => 0,
                'cache_read'  => 0,
                'cache_write' => 0,
                'cost'        => 0.0,
            );
        }

        public static function error( $kind, $message, array $data = array() )
        {
            $kind = in_array( $kind, self::KINDS, true ) ? $kind : 'request';

            return new WP_Error( 'wordplus_ai_' . $kind, (string) $message, array_merge( array( 'kind' => $kind ), $data ) );
        }

        public static function kind( WP_Error $error )
        {
            $code = (string) $error->get_error_code();
            $kind = (string) substr( $code, (int) strrpos( $code, '_' ) + 1 );

            return in_array( $kind, self::KINDS, true ) ? $kind : 'request';
        }

        public static function said( $message )
        {
            $message = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $message ) ) );
            $message = (string) preg_replace( '/\b(sk-[A-Za-z0-9_*-]{6,}|AIza[A-Za-z0-9_-]{10,}|gsk_[A-Za-z0-9]{6,}|xai-[A-Za-z0-9]{6,}|hf_[A-Za-z0-9]{6,}|csk-[A-Za-z0-9]{6,}|fw_[A-Za-z0-9]{6,})/', '••••', $message );

            return '' === $message ? _x( 'The provider gave no reason.', 'AI assistants', 'wordplus-sdk' ) : mb_substr( $message, 0, 300 );
        }
    }
}
