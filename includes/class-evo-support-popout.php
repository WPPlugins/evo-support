<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Popout {

	const QUERY = 'evo-support-window';

	public static function init(): void {
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 0 );
	}

	public static function query_vars( $vars ): array {
		$vars   = (array) $vars;
		$vars[] = self::QUERY;

		return $vars;
	}

	public static function url(): string {
		return add_query_arg( self::QUERY, '1', home_url( '/' ) );
	}

	public static function asked(): bool {
		return '' !== (string) get_query_var( self::QUERY ) && ! is_admin();
	}

	public static function config( array $config ): array {
		$config['window']  = true;
		$config['popout']  = '';
		$config['visit']   = null;
		unset( $config['tab'], $config['cobrowse'] );

		return $config;
	}

	public static function serve(): void {
		if ( ! self::asked() || ! Evo_Support_Settings::get( 'popoutOn' ) ) {
			return;
		}

		add_filter( 'evo_support_widget_config', array( __CLASS__, 'config' ), PHP_INT_MAX );
		if ( ! Evo_Support_Widget::register() ) {
			remove_filter( 'evo_support_widget_config', array( __CLASS__, 'config' ), PHP_INT_MAX );
			return;
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		self::print_page();
		exit;
	}

	public static function print_page(): void {
		$dark = 'dark' === (string) Evo_Support_Settings::get( 'scheme' );
		/* translators: %s: the name of the site */
		$title = sprintf( __( 'Chat with %s', 'evo-support' ), html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) );

		echo '<!DOCTYPE html><html ';
		language_attributes();
		echo '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '">';
		echo '<meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">';
		echo '<title>' . esc_html( $title ) . '</title>';
		Evo_Support_Admin::print_inline_style( 'evo-support-popout', 'html,body{margin:0;height:100%;background:' . ( $dark ? '#111827' : '#FFFFFF' ) . '}' );
		echo '</head><body>';
		wp_print_scripts( Evo_Support_Widget::HANDLE );
		echo '</body></html>';
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Popout', 'init' ) );
