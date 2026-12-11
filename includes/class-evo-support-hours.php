<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Hours {

	const DAYS = array(
		'mon' => 1,
		'tue' => 2,
		'wed' => 3,
		'thu' => 4,
		'fri' => 5,
		'sat' => 6,
		'sun' => 7,
	);

	const AHEAD = 8;

	public static function on( int $department = 0 ): bool {
		return (bool) Evo_Support_Scope::get( 'hoursOn', $department );
	}

	private static function sdk(): WordPlus_SDK_Scheduling_Hours {
		static $hours = null;

		if ( null === $hours ) {
			$hours = function_exists( 'wordplus_hours' ) ? wordplus_hours() : null;
			if ( ! $hours ) {
				foreach ( array( 'class-scheduling-rules.php', 'class-scheduling-hours.php' ) as $file ) {
					require_once EVO_SUPPORT_DIR . 'vendor/sdk/src/' . $file;
				}
				$hours = new WordPlus_SDK_Scheduling_Hours();
			}
		}

		return $hours;
	}

	private static function rules( int $department = 0 ): array {
		return self::sdk()->from_days( (array) Evo_Support_Scope::get( 'hours', $department ) );
	}

	public static function open( ?int $now = null, int $department = 0 ): bool {
		if ( ! self::on( $department ) ) {
			return true;
		}

		return self::sdk()->is_open( self::rules( $department ), wp_timezone(), $now ?? time() );
	}

	public static function next( ?int $now = null, int $department = 0 ): int {
		return (int) self::sdk()->next_open( self::rules( $department ), wp_timezone(), $now ?? time(), self::AHEAD );
	}

	public static function team_answers( int $department = 0 ): bool {
		if ( 0 === $department ) {
			foreach ( Evo_Support_Offers::get()['departments'] as $offered ) {
				if ( self::team_answers( (int) $offered ) ) {
					return true;
				}
			}

			return false;
		}

		if ( empty( Evo_Support_Departments::online( $department ) ) ) {
			return false;
		}

		return self::open( null, $department ) || (bool) Evo_Support_Scope::get( 'hoursOnline', $department );
	}

	public static function config( ?int $now = null, int $department = 0 ): ?array {
		if ( ! self::on( $department ) ) {
			return null;
		}

		return array(
			'on'   => true,
			'line' => self::line( $department ),
			'next' => self::next( $now, $department ) * 1000,
			'week' => self::week( $now, $department ),
		);
	}

	public static function line( int $department = 0 ): string {
		$line = trim( (string) Evo_Support_Scope::get( 'hoursLine', $department ) );

		return '' !== $line ? $line : __( 'We are back {time}. Write to us and we answer then, by email if you have left.', 'evo-support' );
	}

	public static function for_website( string $website = '', ?int $now = null ): ?array {
		if ( ! Evo_Support_Offers::asks( $website ) ) {
			return self::config( $now, Evo_Support_Offers::start( $website ) );
		}

		$spans = array();
		$next  = 0;
		foreach ( Evo_Support_Offers::get( $website )['departments'] as $department ) {
			$config = self::config( $now, (int) $department );
			if ( null === $config ) {
				return null;
			}
			$spans = array_merge( $spans, $config['week'] );
			if ( $config['next'] > 0 && ( 0 === $next || $config['next'] < $next ) ) {
				$next = $config['next'];
			}
		}

		return array(
			'on'   => true,
			'line' => self::line(),
			'next' => $next,
			'week' => self::joined( $spans ),
		);
	}

	public static function joined( array $spans ): array {
		usort(
			$spans,
			static function ( $a, $b ) {
				return $a['from'] <=> $b['from'];
			}
		);

		$out = array();
		foreach ( $spans as $span ) {
			$last = count( $out ) - 1;
			if ( $last >= 0 && $span['from'] <= $out[ $last ]['to'] ) {
				$out[ $last ]['to'] = max( $out[ $last ]['to'], $span['to'] );
				continue;
			}
			$out[] = array(
				'from' => $span['from'],
				'to'   => $span['to'],
			);
		}

		return $out;
	}

	public static function week( ?int $now = null, int $department = 0 ): array {
		$week = array();

		foreach ( self::sdk()->spans( self::rules( $department ), wp_timezone(), $now ?? time(), self::AHEAD ) as $span ) {
			$week[] = array(
				'from' => $span['from'] * 1000,
				'to'   => $span['to'] * 1000,
			);
		}

		return $week;
	}

	public static function span( DateTimeImmutable $date, int $department = 0 ): ?array {
		$spans = self::sdk()->spans( self::rules( $department ), $date->getTimezone(), $date->setTime( 12, 0 )->getTimestamp(), 1 );

		return empty( $spans ) ? null : array(
			'from' => $spans[0]['from'],
			'to'   => $spans[0]['to'],
		);
	}
}
