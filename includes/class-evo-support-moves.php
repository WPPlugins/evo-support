<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Moves {

	const OPTION = 'evo_support_moved';

	const STEPS = array( 'secrets', 'captcha', 'forms', 'geo' );

	const GEO   = 'evo_support_geo_move';
	const TRIES = 5;

	const OLD_OPTION = 'evo_support_geo';
	const OLD_LOCK   = 'evo_support_geo_updating';
	const OLD_HOOK   = 'evo_support_geo_update';
	const OLD_FILES  = array( 'country-v4.bin', 'country-v6.bin', 'country-v4.tmp', 'country-v6.tmp', '.htaccess', 'index.php' );

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'maybe_run' ), 1 );
		add_action( self::GEO, array( __CLASS__, 'geo_download' ) );
		add_action( 'evo_support_daily', array( __CLASS__, 'geo_daily' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	public static function done(): array {
		$done = get_option( self::OPTION, array() );

		return is_array( $done ) ? $done : array();
	}

	public static function maybe_run(): void {
		if ( count( array_intersect_key( self::done(), array_flip( self::STEPS ) ) ) === count( self::STEPS ) ) {
			return;
		}

		if ( (int) get_option( Evo_Support_Install::OPTION, 0 ) < 1 ) {
			return;
		}

		self::run();
	}

	public static function run(): array {
		$done = self::done();

		foreach ( self::STEPS as $step ) {
			if ( empty( $done[ $step ] ) && call_user_func( array( __CLASS__, 'move_' . $step ) ) ) {
				$done[ $step ] = time();
			}
		}

		update_option( self::OPTION, $done, true );

		return $done;
	}

	private static function move_secrets(): bool {
		return Evo_Support_Secrets::move();
	}

	private static function move_captcha(): bool {
		$captcha = function_exists( 'wordplus_captcha' ) ? wordplus_captcha() : null;

		if ( ! $captcha || ! Evo_Support_Secrets::move() ) {
			return false;
		}

		$captcha->import_live_support();

		Evo_Support_Secrets::set( 'turnstile', '' );
		if ( '' !== (string) Evo_Support_Settings::get( 'turnstileSite' ) ) {
			Evo_Support_Settings::save( array( 'turnstileSite' => '' ) );
		}

		return true;
	}

	private static function move_forms(): bool {
		$forms = Evo_Support_Settings::get( 'forms' );

		if ( is_array( $forms ) ) {
			Evo_Support_Settings::save( array( 'forms' => Evo_Support_Forms::check( $forms ) ) );
		}

		return true;
	}

	private static function move_geo(): bool {
		$geo = function_exists( 'wordplus_geo' ) ? wordplus_geo() : null;

		if ( ! $geo ) {
			return false;
		}

		$geo->settle(
			array(
				'keep' => true,
				'days' => Evo_Support_Client::DAYS,
			)
		);

		if ( ! self::had_database() ) {
			self::forget_old();

			return true;
		}

		$geo->import_live_support();

		if ( $geo->downloaded() ) {
			self::forget_old();
		} elseif ( ! wp_next_scheduled( self::GEO ) ) {
			wp_schedule_single_event( time(), self::GEO );
		}

		return true;
	}

	public static function had_database(): bool {
		return (bool) Evo_Support_Settings::get( 'geoDatabase' ) || is_readable( self::old_dir() . 'country-v4.bin' );
	}

	public static function geo_download(): void {
		$geo = function_exists( 'wordplus_geo' ) ? wordplus_geo() : null;

		if ( ! $geo || ! self::had_database() ) {
			return;
		}

		$tries = (int) ( self::done()['geoTries'] ?? 0 );
		$done  = self::done();

		$done['geoTries'] = $tries + 1;
		update_option( self::OPTION, $done, true );

		if ( $geo->downloaded() || true === $geo->download() ) {
			self::forget_old();
		}
	}

	public static function geo_daily(): void {
		$geo = function_exists( 'wordplus_geo' ) ? wordplus_geo() : null;

		if ( ! $geo || ! self::had_database() || empty( self::done()['geo'] ) ) {
			return;
		}

		if ( $geo->downloaded() ) {
			self::forget_old();
		} elseif ( (int) ( self::done()['geoTries'] ?? 0 ) < self::TRIES ) {
			self::geo_download();
		} else {
			self::forget_old();
		}
	}

	public static function old_dir(): string {
		$uploads = wp_upload_dir( null, false );

		return trailingslashit( (string) $uploads['basedir'] ) . 'wordplus-support/geo/';
	}

	public static function forget_old(): void {
		$dir = self::old_dir();

		foreach ( self::OLD_FILES as $name ) {
			if ( file_exists( $dir . $name ) ) {
				wp_delete_file( $dir . $name );
			}
		}
		if ( is_dir( $dir ) ) {
			Evo_Support_Files::filesystem()->rmdir( $dir );
			Evo_Support_Files::filesystem()->rmdir( dirname( $dir ) );
		}

		delete_option( self::OLD_OPTION );
		delete_transient( self::OLD_LOCK );
		wp_unschedule_hook( self::OLD_HOOK );
		wp_unschedule_hook( self::GEO );

		if ( Evo_Support_Settings::get( 'geoDatabase' ) ) {
			Evo_Support_Settings::save( array( 'geoDatabase' => false ) );
		}
	}

	public static function uninstall(): void {
		self::forget_old();
		delete_option( self::OPTION );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Moves', 'init' ) );
