<?php

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Evo_Support_Builds' ) ) {

	final class Evo_Support_Builds {

		const FREE_FOLDER = 'evo-support';

		const PAID_FOLDER = 'better-support-cloud';

		const MAIN = 'evo-support.php';

		const UPDATER = 'vendor/sdk/src/class-updater.php';

		public static function paid_copy( string $dir ): bool {
			return is_readable( trailingslashit( $dir ) . self::UPDATER );
		}

		public static function is_paid(): bool {
			return (bool) apply_filters( 'evo_support_paid_build', self::paid_copy( EVO_SUPPORT_DIR ) );
		}

		public static function basename( bool $paid ): string {
			return ( $paid ? self::PAID_FOLDER : self::FREE_FOLDER ) . '/' . self::MAIN;
		}

		public static function plugins_dir(): string {
			return untrailingslashit( (string) apply_filters( 'evo_support_plugins_dir', WP_PLUGIN_DIR ) );
		}

		public static function on( string $basename ): bool {
			if ( in_array( $basename, (array) get_option( 'active_plugins', array() ), true ) ) {
				return true;
			}

			return is_multisite() && isset( ( (array) get_site_option( 'active_sitewide_plugins', array() ) )[ $basename ] );
		}

		public static function steps_aside( string $file ): bool {
			$dir = dirname( $file );
			if ( self::paid_copy( $dir ) || ! self::on( self::basename( true ) ) ) {
				return false;
			}

			$paid = self::plugins_dir() . '/' . self::PAID_FOLDER;

			return is_readable( $paid . '/' . self::MAIN ) && realpath( $paid ) !== realpath( $dir );
		}

		public static function other_installed( string $dir ): bool {
			foreach ( array( self::FREE_FOLDER, self::PAID_FOLDER ) as $folder ) {
				$other = self::plugins_dir() . '/' . $folder;
				if ( is_readable( $other . '/' . self::MAIN ) && realpath( $other ) !== realpath( $dir ) ) {
					return true;
				}
			}

			return false;
		}
	}
}
