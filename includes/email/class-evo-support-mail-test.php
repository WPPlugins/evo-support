<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Mail_Test {

	const OPTION = 'evo_support_mail_test';

	const WAIT = 180;

	const EVERY = 10;

	public static function init(): void {
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	private static function test(): ?WordPlus_SDK_Mail_Test {
		$account = Evo_Support_Mail_Part::account();

		return $account ? $account->test() : null;
	}

	public static function site_sender(): string {
		return self::test() ? WordPlus_SDK_Mail_Test::site_sender() : '';
	}

	public static function from_address( ?array $conversation = null ): string {
		if ( null !== $conversation && Evo_Support_Addresses::several() ) {
			return Evo_Support_Addresses::sender( Evo_Support_Addresses::of_conversation( $conversation ) );
		}

		$main = Evo_Support_Addresses::main();
		if ( '' !== $main['address'] && 'site' !== $main['send']['via'] && Evo_Support_Addresses::has_halves() ) {
			return $main['address'];
		}

		return 'support' === Evo_Support_Settings::get( 'mailFrom' ) && self::passed() ? strtolower( (string) Evo_Support_Settings::get( 'replyAddress' ) ) : '';
	}

	public static function passed(): bool {
		return self::test() && self::test()->passed();
	}

	public static function send() {
		return self::test() ? self::test()->send() : new WP_Error( 'evo_support_email', __( 'Fill in the support address first.', 'evo-support' ), array( 'status' => 400 ) );
	}

	public static function status(): array {
		return self::test() ? self::test()->status() : array(
			'state'   => 'never',
			'seconds' => 0,
			'checks'  => 'none',
			'from'    => '',
			'address' => '',
			'current' => false,
			'at'      => 0,
		);
	}

	public static function email( string $site ): array {
		/* translators: %s: the site's name */
		$subject = sprintf( __( 'A test email of %s', 'evo-support' ), $site );
		$layout  = Evo_Support_Email::render(
			array(
				array(
					'type' => 'plain',
					'text' => __( 'This email checks that answers to visitors can come from your support address. It comes back to this mailbox, where the site takes it away by itself.', 'evo-support' ),
				),
			),
			$subject,
			true
		);

		return array(
			'subject' => $subject,
			'html'    => $layout['html'],
			'text'    => $layout['text'],
		);
	}

	public static function uninstall(): void {
		delete_option( self::OPTION );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Mail_Test', 'init' ) );
