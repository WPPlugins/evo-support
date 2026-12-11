<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Time {

	public static function now(): string {
		return gmdate( 'Y-m-d H:i:s' );
	}

	public static function ms( ?string $datetime ): int {
		if ( null === $datetime || '' === $datetime || 0 === strpos( $datetime, '0000-00-00' ) ) {
			return 0;
		}

		$time = strtotime( $datetime . ' UTC' );

		return false === $time ? 0 : $time * 1000;
	}

	public static function mysql( int $time ): string {
		return gmdate( 'Y-m-d H:i:s', $time );
	}

	public static function hours12( ?string $format = null ): ?bool {
		$format = $format ?? (string) get_option( 'time_format' );
		$length = strlen( $format );

		for ( $i = 0; $i < $length; $i++ ) {
			$char = $format[ $i ];
			if ( '\\' === $char ) {
				++$i;
				continue;
			}
			if ( 'g' === $char || 'h' === $char ) {
				return true;
			}
			if ( 'G' === $char || 'H' === $char ) {
				return false;
			}
		}

		return null;
	}

	public static function stamp( int $time ): string {
		return (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time );
	}
}
