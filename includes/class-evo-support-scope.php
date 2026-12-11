<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Scope {

	const DEPARTMENT = array(
		'hoursOn'     => array( 'hours', 'on' ),
		'hours'       => array( 'hours', 'week' ),
		'hoursLine'   => array( 'hoursLine' ),
		'hoursOnline' => array( 'hoursOnline' ),
		'away'        => array( 'away' ),
		'dueOn'       => array( 'due', 'on' ),
		'dueNormal'   => array( 'due', 'normal' ),
		'dueHigh'     => array( 'due', 'high' ),
		'dueUrgent'   => array( 'due', 'urgent' ),
		'dueHours'    => array( 'due', 'hours' ),
	);

	const WEBSITE = array( 'color', 'icon', 'corner', 'welcome', 'teaserOn', 'scheme', 'font' );

	const SCHEMES = array( 'light', 'dark' );

	const FONTS = array(
		'page'      => '',
		'system'    => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
		'humanist'  => 'Seravek, "Gill Sans Nova", Ubuntu, Calibri, "DejaVu Sans", source-sans-pro, sans-serif',
		'geometric' => 'Avenir, Montserrat, Corbel, "URW Gothic", source-sans-pro, sans-serif',
		'rounded'   => 'ui-rounded, "Hiragino Maru Gothic ProN", Quicksand, Comfortaa, Manjari, "Arial Rounded MT", "Arial Rounded MT Bold", Calibri, source-sans-pro, sans-serif',
		'serif'     => 'Charter, "Bitstream Charter", "Sitka Text", Cambria, serif',
		'oldstyle'  => '"Iowan Old Style", "Palatino Linotype", "URW Palladio L", P052, serif',
		'mono'      => 'ui-monospace, "Cascadia Code", "Source Code Pro", Menlo, Consolas, "DejaVu Sans Mono", monospace',
	);

	const MAX_LINE = 500;

	public static function get( string $key, int $department = 0, string $website = '' ) {
		if ( 'welcome' === $key && $department > 0 ) {
			$found = Evo_Support_Departments::get( $department );
			if ( $found && '' !== trim( (string) $found['welcome'] ) ) {
				return (string) $found['welcome'];
			}
		}

		if ( $department > 0 && isset( self::DEPARTMENT[ $key ] ) ) {
			$own  = self::own_of_department( $department );
			$path = self::DEPARTMENT[ $key ];
			if ( isset( $own[ $path[0] ] ) ) {
				$value = $own[ $path[0] ];
				if ( ! isset( $path[1] ) ) {
					return $value;
				}
				if ( is_array( $value ) && array_key_exists( $path[1], $value ) ) {
					return $value[ $path[1] ];
				}
			}
		}

		if ( '' !== $website && Evo_Support_Websites::THIS_SITE !== $website && in_array( $key, self::WEBSITE, true ) ) {
			$found = class_exists( 'Evo_Support_Websites' ) ? Evo_Support_Websites::known( $website ) : null;
			if ( $found && isset( $found['own'][ $key ] ) ) {
				return $found['own'][ $key ];
			}
		}

		return Evo_Support_Settings::get( $key );
	}

	public static function own_of_department( int $department ): array {
		$found = Evo_Support_Departments::get( $department );

		return $found && is_array( $found['own'] ?? null ) ? $found['own'] : array();
	}

	public static function department_sets( int $department, string $key ): bool {
		$top = isset( self::DEPARTMENT[ $key ] ) ? self::DEPARTMENT[ $key ][0] : $key;

		return array_key_exists( $top, self::own_of_department( $department ) );
	}

	public static function site_due(): array {
		return array(
			'on'     => (bool) Evo_Support_Settings::get( 'dueOn' ),
			'normal' => (string) Evo_Support_Settings::get( 'dueNormal' ),
			'high'   => (string) Evo_Support_Settings::get( 'dueHigh' ),
			'urgent' => (string) Evo_Support_Settings::get( 'dueUrgent' ),
			'hours'  => (bool) Evo_Support_Settings::get( 'dueHours' ),
		);
	}

	public static function check_department( array $given ): array {
		$own = array();

		if ( isset( $given['hours'] ) && is_array( $given['hours'] ) ) {
			$hours        = $given['hours'];
			$on           = ! array_key_exists( 'on', $hours ) || (bool) $hours['on'];
			$own['hours'] = array(
				'on'   => $on,
				'week' => is_array( $hours['week'] ?? null ) && ! empty( $hours['week'] ) ? Evo_Support_Settings::check_hours( $hours['week'] ) : (array) Evo_Support_Settings::get( 'hours' ),
			);
		}
		if ( array_key_exists( 'hoursLine', $given ) && is_scalar( $given['hoursLine'] ) ) {
			$own['hoursLine'] = mb_substr( trim( sanitize_textarea_field( (string) $given['hoursLine'] ) ), 0, self::MAX_LINE );
		}
		if ( array_key_exists( 'hoursOnline', $given ) ) {
			$own['hoursOnline'] = (bool) $given['hoursOnline'];
		}
		if ( isset( $given['away'] ) && in_array( (string) $given['away'], Evo_Support_Settings::CHOICES['away'], true ) ) {
			$own['away'] = (string) $given['away'];
		}
		if ( isset( $given['due'] ) && is_array( $given['due'] ) ) {
			$due  = $given['due'];
			$site = self::site_due();
			$pick = static function ( string $field, string $key ) use ( $due, $site ): string {
				$value = (string) ( $due[ $field ] ?? '' );
				return in_array( $value, Evo_Support_Settings::CHOICES[ $key ], true ) ? $value : $site[ $field ];
			};

			$own['due'] = array(
				'on'     => array_key_exists( 'on', $due ) ? (bool) $due['on'] : $site['on'],
				'normal' => $pick( 'normal', 'dueNormal' ),
				'high'   => $pick( 'high', 'dueHigh' ),
				'urgent' => $pick( 'urgent', 'dueUrgent' ),
				'hours'  => array_key_exists( 'hours', $due ) ? (bool) $due['hours'] : $site['hours'],
			);
		}

		return $own;
	}

	public static function check_website( array $given ): array {
		$own = array();

		if ( isset( $given['color'] ) && preg_match( '/^#[0-9a-fA-F]{6}$/D', trim( (string) $given['color'] ) ) ) {
			$own['color'] = strtoupper( trim( (string) $given['color'] ) );
		}
		if ( isset( $given['icon'] ) && Evo_Support_Icons::has( $given['icon'] ) ) {
			$own['icon'] = (string) $given['icon'];
		}
		if ( isset( $given['corner'] ) && in_array( (string) $given['corner'], Evo_Support_Settings::CHOICES['corner'], true ) ) {
			$own['corner'] = (string) $given['corner'];
		}
		if ( isset( $given['welcome'] ) && is_scalar( $given['welcome'] ) ) {
			$welcome = mb_substr( trim( sanitize_text_field( (string) $given['welcome'] ) ), 0, 200 );
			if ( '' !== $welcome ) {
				$own['welcome'] = $welcome;
			}
		}
		if ( array_key_exists( 'teaserOn', $given ) && is_scalar( $given['teaserOn'] ) ) {
			$own['teaserOn'] = (bool) $given['teaserOn'];
		}
		if ( isset( $given['scheme'] ) && in_array( (string) $given['scheme'], self::SCHEMES, true ) ) {
			$own['scheme'] = (string) $given['scheme'];
		} elseif ( isset( $given['scheme'] ) && 'auto' === $given['scheme'] ) {
			$own['scheme'] = 'light';
		}
		if ( isset( $given['font'] ) && is_string( $given['font'] ) && array_key_exists( $given['font'], self::FONTS ) ) {
			$own['font'] = $given['font'];
		}

		return $own;
	}

	public static function font_stack( string $font ): string {
		return self::FONTS[ $font ] ?? '';
	}

	public static function overriders( string $key ): array {
		$found = array();
		$top   = isset( self::DEPARTMENT[ $key ] ) ? self::DEPARTMENT[ $key ][0] : $key;

		if ( isset( self::DEPARTMENT[ $key ] ) || in_array( $key, array( 'hours', 'due', 'welcome' ), true ) ) {
			foreach ( Evo_Support_Departments::all() as $department ) {
				$sets = 'welcome' === $key ? '' !== trim( (string) $department['welcome'] ) : array_key_exists( $top, (array) ( $department['own'] ?? array() ) );
				if ( $sets ) {
					$found[] = array(
						'kind'  => 'department',
						'id'    => (int) $department['id'],
						'name'  => (string) $department['name'],
						'color' => (string) $department['color'],
					);
				}
			}
		}

		if ( in_array( $key, self::WEBSITE, true ) && class_exists( 'Evo_Support_Websites' ) && Evo_Support_Websites::allowed() ) {
			foreach ( Evo_Support_Websites::all() as $website ) {
				if ( array_key_exists( $key, (array) $website['own'] ) ) {
					$found[] = array(
						'kind'  => 'website',
						'id'    => (string) $website['id'],
						'name'  => (string) $website['name'],
						'color' => Evo_Support_Websites::color( $website ),
					);
				}
			}
		}

		return $found;
	}
}
