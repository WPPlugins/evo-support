<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_AI_Part {

	const OWNER = 'wordplus-support';

	private static $registered = 0;

	public static function get() {
		$part = function_exists( 'wordplus_assistants' ) ? wordplus_assistants() : null;

		if ( $part && ( get_current_blog_id() !== self::$registered || null === $part->owner( self::OWNER ) ) ) {
			self::$registered = get_current_blog_id();
			self::register( $part );
		}

		return $part;
	}

	public static function carried(): bool {
		return class_exists( 'WordPlus_SDK' ) && method_exists( 'WordPlus_SDK', 'has_part' ) && '' !== (string) WordPlus_SDK::instance()->path() && WordPlus_SDK::instance()->has_part( 'assistants' );
	}

	public static function register( $part ): void {
		$part->register(
			self::OWNER,
			array(
				'post_type'     => Evo_Support_Assistants::POST_TYPE,
				'meta_key'      => Evo_Support_Assistants::META,
				'post_labels'   => array(
					'name'          => __( 'AI assistants', 'evo-support' ),
					'singular_name' => __( 'AI assistant', 'evo-support' ),
				),
				'fields'        => Evo_Support_Assistants::defaults(),
				'check'         => array( 'Evo_Support_Assistants', 'check_own' ),
				'providers'     => Evo_Support_AI::offered(),
				'key_owner'     => Evo_Support_Assistants::OWNER,
				'main_owner'    => Evo_Support_AI::OWNER,
				'usage_table'   => Evo_Support_Schema::table( 'ai' ),
				'usage_columns' => array(
					'department' => 'bigint(20) unsigned NOT NULL DEFAULT 0',
					'moved_from' => 'bigint(20) unsigned NOT NULL DEFAULT 0',
					'used'       => 'tinyint(3) unsigned NOT NULL DEFAULT 0',
				),
				'calls_table'   => Evo_Support_Schema::table( 'tool_calls' ),
				'seal'          => array( 'Evo_Support_Stored', 'store' ),
				'open'          => static function ( $value, $context, $fallback = '' ) {
					return (string) Evo_Support_Stored::read( $value, $context, (string) $fallback );
				},
				'context'       => static function ( $conversation, $field ) {
					return Evo_Support_Tool_Calls::context( (int) $conversation, (string) $field );
				},
				'wanted'        => array( 'Evo_Support_Stored', 'wanted' ),
				'is_sealed'     => array( 'Evo_Support_Stored', 'is_kept' ),
				'opens'         => array( 'Evo_Support_Stored', 'read_or_null' ),
				'unreadable'    => Evo_Support_Stored::unreadable(),
				'meta_strings'  => array( 'Evo_Support_Tool_Calls', 'meta_strings' ),
				'with_strings'  => array( 'Evo_Support_Tool_Calls', 'with_strings' ),
				'now'           => array( 'Evo_Support_Time', 'now' ),
			)
		);

		if ( class_exists( 'Evo_Support_Knowledge' ) && method_exists( 'Evo_Support_Knowledge', 'search' ) ) {
			$part->knowledge()->register(
				'knowledge',
				array(
					'label'  => __( 'Knowledge base', 'evo-support' ),
					'search' => static function ( $query, $limit, $context ) {
						return Evo_Support_Knowledge::search( (string) $query, (int) $limit, false, $context['bases'] ?? null );
					},
				)
			);
		}
	}

	public static function records() {
		$part = self::get();

		return $part ? $part->records( self::OWNER ) : null;
	}

	public static function usage() {
		$part = self::get();

		return $part ? $part->usage( self::OWNER ) : null;
	}

	public static function calls() {
		$part = self::get();

		return $part ? $part->calls( self::OWNER ) : null;
	}
}
