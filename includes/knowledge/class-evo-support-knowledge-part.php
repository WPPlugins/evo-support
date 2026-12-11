<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Knowledge_Part {

	const OWNER = 'wordplus-support';

	private static $owners = array();

	private static $part = null;

	public static function get() {
		if ( null === self::$part ) {
			self::$part = function_exists( 'wordplus_knowledge' ) ? wordplus_knowledge() : null;

			if ( null === self::$part ) {
				require_once EVO_SUPPORT_DIR . 'vendor/sdk/src/class-knowledge.php';
				self::$part = new WordPlus_SDK_Knowledge( WordPlus_SDK::instance() );
			}
		}

		return self::$part;
	}

	public static function owner() {
		$site = get_current_blog_id();

		if ( ! isset( self::$owners[ $site ] ) ) {
			self::get();
			self::$owners[ $site ] = new WordPlus_SDK_Knowledge_Owner( self::OWNER, self::names() );
		}

		return self::$owners[ $site ];
	}

	public static function by_values(): bool {
		$part = self::get();

		return method_exists( $part, 'api' ) && (int) $part->api() >= 2;
	}

	public static function passages() {
		return self::owner()->passages();
	}

	public static function files() {
		return self::owner()->files();
	}

	public static function websites() {
		return self::owner()->websites();
	}

	private static function names(): array {
		return array(
			'table'             => Evo_Support_Schema::table( 'passages' ),
			'fulltext_option'   => Evo_Support_Knowledge_Index::FULLTEXT,
			'fulltext_filter'   => 'evo_support_knowledge_fulltext',
			'files_folder'      => Evo_Support_Knowledge_Files::FOLDER,
			'website_state'     => Evo_Support_Knowledge_Websites::STATE,
			'sources_option'    => Evo_Support_Knowledge_Sources::OPTION,
			'daily_hook'        => Evo_Support_Install::DAILY,
			'link_hosts_filter' => 'evo_support_link_hosts',
			'max_pages_filter'  => 'evo_support_website_max_pages',
			'error_prefix'      => 'evo_support',
			'now'               => array( 'Evo_Support_Time', 'now' ),
			'groups_of'         => array( 'Evo_Support_Knowledge_Index', 'bases_of' ),
			'sources'           => array( 'Evo_Support_Knowledge_Sources', 'stored' ),
			'find_source'       => array( 'Evo_Support_Knowledge_Sources', 'find' ),
			'present_source'    => array( 'Evo_Support_Knowledge_Sources', 'present' ),
			'schedule'          => array( 'Evo_Support_Knowledge_Index', 'schedule' ),
			'seal_context'      => static function ( $source, $source_id, $key ) {
				return Evo_Support_Stored::passage_context( (string) $source, (int) $source_id, (string) $key );
			},
			'seal_passage'      => array( 'Evo_Support_Stored', 'store_passage' ),
			'open_passage'      => array( 'Evo_Support_Stored', 'read_passage' ),
			'index_passages'    => array( 'Evo_Support_Stored', 'index_passages' ),
			'unindex_passages'  => array( 'Evo_Support_Stored', 'unindex_passages' ),
			'seal_engine'       => static function () {
				return (bool) Evo_Support_Stored::ready();
			},
			'seal_searching'    => array( 'Evo_Support_Stored', 'searching' ),
			'find_passages'     => array( 'Evo_Support_Stored', 'find_passages' ),
		);
	}
}
