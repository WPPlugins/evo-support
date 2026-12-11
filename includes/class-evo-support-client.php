<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Client {

	const SERVER = array( 'REMOTE_ADDR', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CF_CONNECTING_IP', 'HTTP_CF_IPCOUNTRY', 'HTTP_CF_IPCITY', 'HTTP_CF_REGION', 'HTTP_USER_AGENT' );

	public static function server(): array {
		$server = array();
		foreach ( self::SERVER as $key ) {
			if ( isset( $_SERVER[ $key ] ) ) {
				$server[ $key ] = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
			}
		}

		return $server;
	}

	public static function ip( ?array $server = null ): string {
		$server = $server ?? self::server();
		$mode   = (string) Evo_Support_Settings::get( 'ipMode' );
		$ip     = self::raw_ip( $server );

		if ( '' === $ip || 'none' === $mode || ! self::keeps_addresses() ) {
			return '';
		}

		return 'mask' === $mode ? self::mask( $ip ) : $ip;
	}

	public static function raw_ip( array $server ): string {
		if ( self::resolver() ) {
			return (string) WordPlus_SDK_Client::ip( $server );
		}

		$remote = isset( $server['REMOTE_ADDR'] ) ? trim( (string) $server['REMOTE_ADDR'] ) : '';

		return filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '';
	}

	public static function from_cloudflare( array $server ): bool {
		if ( ! self::resolver() ) {
			return false;
		}

		$probe                           = '192.0.2.123';
		$server['HTTP_CF_CONNECTING_IP'] = $probe;

		return WordPlus_SDK_Client::ip( $server ) === $probe;
	}

	const MONITORS = '/pingdom|statuscake|site24x7|uptime|jetmon|monitor|synthetics|gtmetrix|ptst\/|pagespeed/i';

	public static function crawler( ?string $agent = null ): bool {
		if ( ! self::resolver() ) {
			return false;
		}

		if ( null === $agent ) {
			$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		}

		return (bool) WordPlus_SDK_Client::crawler( $agent ) || 1 === preg_match( self::MONITORS, $agent );
	}

	private static function resolver(): bool {
		if ( ! class_exists( 'WordPlus_SDK_Client', false ) && function_exists( 'wordplus_visitors' ) ) {
			wordplus_visitors();
		}

		return class_exists( 'WordPlus_SDK_Client', false );
	}

	public static function mask( string $ip ): string {
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			return (string) preg_replace( '/\.\d+$/', '.0', $ip );
		}

		$packed = @inet_pton( $ip );
		if ( false === $packed ) {
			return '';
		}

		return (string) inet_ntop( substr( $packed, 0, 6 ) . str_repeat( "\0", 10 ) );
	}

	public static function shown( string $ip ): string {
		if ( 'mask' !== (string) Evo_Support_Settings::get( 'ipMode' ) || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			return $ip;
		}

		return (string) preg_replace( '/\.0$/', '.xxx', $ip );
	}

	public static function location( ?array $server = null ): array {
		$geo = function_exists( 'wordplus_geo' ) ? wordplus_geo() : null;
		$ip  = self::raw_ip( $server ?? self::server() );

		if ( ! $geo || '' === $ip ) {
			return array(
				'country' => '',
				'city'    => '',
			);
		}

		$found = $geo->locate( $ip, $server );

		return array(
			'country' => (string) $found['country'],
			'city'    => (string) $found['city'],
		);
	}

	public static function country( ?array $server = null ): string {
		return self::location( $server )['country'];
	}

	public static function keeps_addresses(): bool {
		$geo = function_exists( 'wordplus_geo' ) ? wordplus_geo() : null;

		return ! $geo || (bool) $geo->keeps_addresses();
	}

	public static function address_days(): int {
		$geo = function_exists( 'wordplus_geo' ) ? wordplus_geo() : null;

		return $geo ? (int) $geo->days() : self::DAYS;
	}

	const DAYS = 30;

	public static function agent( string $agent ): array {
		$device = 'desktop';
		if ( preg_match( '/iPad|Tablet|PlayBook|Silk|Android(?!.*Mobile)/i', $agent ) ) {
			$device = 'tablet';
		} elseif ( preg_match( '/Mobi|iPhone|iPod|Android.*Mobile|Windows Phone/i', $agent ) ) {
			$device = 'phone';
		}

		$browsers = array(
			'Edge'             => '/Edg(?:e|A|iOS)?\/(\d+)/',
			'Opera'            => '/(?:OPR|Opera)\/(\d+)/',
			'Samsung Internet' => '/SamsungBrowser\/(\d+)/',
			'Firefox'          => '/(?:Firefox|FxiOS)\/(\d+)/',
			'Chrome'           => '/(?:Chrome|CriOS)\/(\d+)/',
			'Safari'           => '/Version\/(\d+)[\d.]* (?:Mobile\/\S+ )?Safari/',
		);
		$browser  = '';
		foreach ( $browsers as $name => $pattern ) {
			if ( preg_match( $pattern, $agent, $m ) ) {
				$browser = $name . ' ' . $m[1];
				break;
			}
		}

		$systems = array(
			'iOS'       => '/iPhone|iPad|iPod/',
			'Android'   => '/Android/',
			'Windows'   => '/Windows/',
			'macOS'     => '/Mac OS X|Macintosh/',
			'ChromeOS'  => '/CrOS/',
			'Linux'     => '/Linux/',
		);
		$os       = '';
		foreach ( $systems as $name => $pattern ) {
			if ( preg_match( $pattern, $agent ) ) {
				$os = $name;
				break;
			}
		}

		return array(
			'device'  => $device,
			'browser' => $browser,
			'os'      => $os,
		);
	}

	public static function details(): array {
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		return array_merge(
			array( 'ip' => self::ip() ),
			self::location(),
			self::agent( $agent ),
			array( 'user_agent' => $agent )
		);
	}
}
