<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Cloud {

	const EVENT = 'ls';

	const OLD_PRODUCTS = array( 'support', 'live-support' );


	const VISIT_WAIT = 10;


	public static function page(): ?array {
		return apply_filters( 'evo_support_cloud_realtime_page', null );
	}


	public static function product() {
		return function_exists( 'wordplus_sdk' ) ? wordplus_sdk( EVO_SUPPORT_PRODUCT ) : null;
	}

	public static function features(): array {
		return array_values( array_map( 'strval', (array) apply_filters( 'evo_support_cloud_features', array() ) ) );
	}

	public static function page_url(): string {
		return (string) apply_filters( 'evo_support_cloud_page', admin_url( 'admin.php?page=' . Evo_Support_Admin::UPGRADE_PAGE ) );
	}

	public static function grant( array $rooms ): ?array {
		return apply_filters( 'evo_support_cloud_grant', null, $rooms );
	}

	public static function active(): bool {
		$forced = apply_filters( 'evo_support_cloud', null );
		if ( null !== $forced ) {
			return (bool) $forced;
		}

		if ( ! function_exists( 'wordplus_realtime' ) || ! in_array( 'realtime', self::features(), true ) ) {
			return false;
		}

		$realtime = wordplus_realtime();

		return $realtime && method_exists( $realtime, 'available' ) && $realtime->available();
	}

	public static function calls(): bool {
		$forced = apply_filters( 'evo_support_cloud_calls', null );
		if ( null !== $forced ) {
			return (bool) $forced;
		}

		return self::active() && in_array( 'calls', self::features(), true );
	}

	public static function push(): bool {
		$forced = apply_filters( 'evo_support_cloud_push', null );
		if ( null !== $forced ) {
			return (bool) $forced;
		}

		return function_exists( 'wordplus_push' ) && wordplus_push() && in_array( 'push', self::features(), true );
	}

	public static function emit( string $room, string $event, array $data ): bool {
		return (bool) apply_filters( 'evo_support_cloud_send', false, $room, $event, $data );
	}

	public static function room( string $room ): string {
		return 'team' === $room ? 'evo-support-team' : 'evo-support:' . $room;
	}

	public static function calls_config( string $screen = 'call.js' ): ?array {
		return apply_filters( 'evo_support_cloud_calls_config', null, $screen );
	}

	public static function adopt_product_id(): void {
		do_action( 'evo_support_adopt_product_id' );
	}

}
