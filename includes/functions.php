<?php

defined( 'ABSPATH' ) || exit;

function evo_support_release_version( string $version = EVO_SUPPORT_VERSION ): string {
	return preg_match( '/^\d+\.\d+\.\d+(?:-[A-Za-z]+(?:\.\d+)?)?/', $version, $match ) ? $match[0] : $version;
}

function evo_support_sdk_config( bool $paid ): array {
	$config = array(
		'slug'             => EVO_SUPPORT_PRODUCT,
		'file'             => EVO_SUPPORT_FILE,
		'version'          => evo_support_release_version(),
		'name'             => 'Evo Support',
		'icon'             => EVO_SUPPORT_URL . Evo_Support_Admin::ICON,
		'licensing'        => false,
		'paid_build'       => $paid,
		'paid_folder'      => '',
		'activate_in_free' => false,
		'menu'             => array(
			'parent' => Evo_Support_Admin::MENU,
			'pages'  => array(
				'account' => '',
				'pricing' => Evo_Support_Admin::UPGRADE_PAGE,
				'contact' => '',
			),
		),
		'rest'             => array(
			'namespace' => 'wordplus/v1',
			'base'      => EVO_SUPPORT_PRODUCT,
		),
		'tracking'         => true,
		'optin_redirect'   => true,
		'usage'            => 'evo_support_usage_data',
		'visitors'         => true,
		'support'          => array( EVO_SUPPORT_PRODUCT => 'Evo Support' ),
	);

	return $config;
}

function evo_support_usage_data(): array {
	return Evo_Support_Setup::usage();
}



function evo_support_activate( $network_wide = false ): void {
	if ( ! Evo_Support_Install::sdk() ) {
		return;
	}

	if ( ! did_action( 'evo_support_boot' ) ) {
		evo_support_boot();
	}

	Evo_Support_Install::activate( (bool) $network_wide );
}



function evo_support_deactivate( $network_wide = false ): void {
	Evo_Support_Install::deactivate( (bool) $network_wide );
}



function evo_support_boot(): void {
	Evo_Support_Install::init();
	Evo_Support_Schema::init();
	Evo_Support_Team::init();
	Evo_Support_Visitors::init();
	Evo_Support_Rest::init();
	Evo_Support_Files::init();
	Evo_Support_Widget::init();
	Evo_Support_Admin::init();
	Evo_Support_Translations::init();

	do_action( 'evo_support_boot' );
}

function evo_support_chat_shows(): bool {
	return Evo_Support_Widget::chat_shows();
}

function evo_support_launcher(): bool {
	return Evo_Support_Widget::launcher();
}
