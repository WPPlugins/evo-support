<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Translations {

	const DOMAIN = 'evo-support';

	const SCRIPTS = array(
		'evo-support-admin'          => 'admin',
		'evo-support-articles'       => 'admin',
		'evo-support-editor'         => 'admin',
		Evo_Support_Requests::EDITOR => 'admin',
	);

	const FOLDER = 'wordplus-support/i18n';

	public static function init(): void {
		self::words();
	}

	private static function words(): WordPlus_SDK_Script_Words {
		static $words = null;

		if ( null === $words ) {
			$args  = array(
				'maps'      => EVO_SUPPORT_DIR . 'includes/translations',
				'function'  => 'evo_support_translations_',
				'scripts'   => self::SCRIPTS,
				'folder'    => self::FOLDER,
				'version'   => EVO_SUPPORT_VERSION,
				'languages' => dirname( plugin_basename( EVO_SUPPORT_FILE ) ) . '/languages',
			);
			$words = function_exists( 'wordplus_script_words' ) ? wordplus_script_words( self::DOMAIN, $args ) : null;

			if ( ! $words ) {
				if ( ! class_exists( 'WordPlus_SDK_Script_Words' ) ) {
					require_once EVO_SUPPORT_DIR . 'vendor/sdk/src/class-script-words.php';
				}
				$words = new WordPlus_SDK_Script_Words( array( 'domain' => self::DOMAIN ) + $args );
				$words->hook();
			}
		}

		return $words;
	}

	public static function with_words( $tag, $handle ) {
		return self::words()->with_words( $tag, $handle );
	}

	public static function words_url( string $script, string $global ): string {
		return (string) self::words()->words_url( $script, $global );
	}

	public static function locale_data( string $script ): ?array {
		return self::words()->locale_data( $script );
	}

	public static function plural_samples( $plural_forms ): array {
		self::words();

		return WordPlus_SDK_Script_Words::plural_samples( $plural_forms );
	}

	public static function forget(): void {
		self::words()->forget();
	}
}
