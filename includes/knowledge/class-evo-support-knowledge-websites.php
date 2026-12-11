<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Knowledge_Websites {

	const KIND = 'website';

	const STATE = 'evo_support_kb_website_';

	const BUCKETS = 64;

	const MAX_PAGES = 5000;

	const DETECT_SECONDS = 15;

	const PER_RUN = 10;

	const SECONDS = 20;

	const PAGE_BYTES = 2097152;

	const LIST_BYTES = 5242880;

	const SITEMAPS = 20;

	const AGAIN = 72000;

	const READ_WITH = 3;

	public static function init(): void {
		add_action( Evo_Support_Install::DAILY, array( __CLASS__, 'daily' ) );
		add_filter( 'evo_support_link_hosts', array( __CLASS__, 'link_hosts' ) );
	}

	public static function sources(): array {
		return Evo_Support_Knowledge_Part::websites()->sources();
	}

	public static function settings( array $args ) {
		return Evo_Support_Knowledge_Part::websites()->settings( $args );
	}

	public static function max_pages(): int {
		return Evo_Support_Knowledge_Part::websites()->max_pages();
	}

	public static function paths( $paths ): array {
		return Evo_Support_Knowledge_Part::websites()->paths( $paths );
	}

	public static function source( array $settings, int $number, ?array $before = null ): array {
		return Evo_Support_Knowledge_Part::websites()->source( $settings, $number, $before );
	}

	public static function start( int $number ): void {
		Evo_Support_Knowledge_Part::websites()->start( $number );
	}

	public static function refresh( string $id ) {
		return Evo_Support_Knowledge_Part::websites()->refresh( $id );
	}

	public static function forget( int $number ): void {
		Evo_Support_Knowledge_Part::websites()->forget( $number );
	}

	public static function state( int $number ): array {
		return Evo_Support_Knowledge_Part::websites()->state( $number );
	}

	public static function daily(): void {
		Evo_Support_Knowledge_Part::websites()->daily();
	}

	public static function link_hosts( $hosts ): array {
		return Evo_Support_Knowledge_Part::websites()->link_hosts( $hosts );
	}

	public static function uninstall(): void {
		Evo_Support_Knowledge_Part::websites()->uninstall();
	}

	public static function read( int $most = self::PER_RUN, int $seconds = self::SECONDS ): bool {
		return Evo_Support_Knowledge_Part::websites()->read( $most, $seconds );
	}

	public static function kept_to( array $source, array $pages ): array {
		return Evo_Support_Knowledge_Part::websites()->kept_to( $source, $pages );
	}

	public static function key( string $url ): string {
		return Evo_Support_Knowledge_Part::websites()->key( $url );
	}

	public static function short( string $url ): string {
		return Evo_Support_Knowledge_Part::websites()->short( $url );
	}

	public static function detect( array $args ) {
		return Evo_Support_Knowledge_Part::websites()->detect( $args );
	}

	public static function present( array $source ): array {
		return Evo_Support_Knowledge_Part::websites()->present( $source );
	}
}
