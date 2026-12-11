<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Mail_Part {

	const PLUGIN = 'wordplus-support';

	public static function init(): void {
		add_filter( 'wordplus_mail_accounts', array( __CLASS__, 'register' ) );
		add_action( 'wordplus_mail_failed', array( __CLASS__, 'failed' ), 10, 3 );
	}

	public static function register( $accounts ): array {
		$accounts = (array) $accounts;

		$accounts[ self::PLUGIN ] = array(
			'header'         => 'X-WordPlus-Support',
			'table'          => 'evo_support_' . Evo_Support_Mail_Log::TABLE,
			'options'        => array(
				'log'     => Evo_Support_Mail_Log::OPTION,
				'mailbox' => Evo_Support_Mailbox::STATUS,
				'test'    => Evo_Support_Mail_Test::OPTION,
				'services' => Evo_Support_Mail_Status::SERVICES,
			),
			'lock'           => 'wpls_mailbox_',
			'namespace'      => Evo_Support_Rest::NS,
			'errors'         => 'evo_support',
			'words'          => array(
				'missing'    => __( 'Fill in the support address, the mail server and the password to check the mailbox.', 'evo-support' ),
				'no_address' => __( 'Fill in the support address first.', 'evo-support' ),
			),
			'can_manage'     => array( 'Evo_Support_Mail_Rest', 'can_manage' ),
			'settings'       => array( __CLASS__, 'settings' ),
			'secret'         => array( 'Evo_Support_Secrets', 'get' ),
			'save_secret'    => array( 'Evo_Support_Secrets', 'set' ),
			'thread_kinds'   => array(
				'out' => array( 'visitor', 'closing', 'told', 'reminder', 'formcopy', 'ai' ),
				'in'  => array( 'reply', 'new' ),
			),
			'kinds'          => array(
				'replies' => array( 'reply' ),
				'news'    => array( 'new', 'held' ),
			),
			'thread_for_key' => array( __CLASS__, 'thread_for_key' ),
			'thread_exists'  => array( __CLASS__, 'thread_exists' ),
			'store_address'  => array( 'Evo_Support_Mail_Log', 'store_address' ),
			'read_address'   => array( 'Evo_Support_Mail_Log', 'read_address' ),
			'address_match'  => array( 'Evo_Support_Mail_Log', 'address_match' ),
			'address_where'  => array( 'Evo_Support_Mail_Log', 'of_address' ),
			'receive'        => array( 'Evo_Support_Inbound', 'handle' ),
			'wanted'         => array( 'Evo_Support_Store_Mail', 'wanted' ),
			'bounced'        => array( 'Evo_Support_Bounces', 'bounced' ),
			'checked'        => array( 'Evo_Support_Mailbox', 'checked' ),
			'password_saved' => array( 'Evo_Support_Mailbox', 'schedule' ),
			'test_email'     => array( 'Evo_Support_Mail_Test', 'email' ),
			'taken'          => Evo_Support_Store_Mail::TAKEN,
			'per_run'        => Evo_Support_Mailbox::PER_RUN,
			'junk'           => (bool) Evo_Support_Settings::get( 'mailSpam' ),
			'cron'           => false,
			'status_changed' => array( 'Evo_Support_Mail_Status', 'changed' ),
			'track_opens'    => array( 'Evo_Support_Mail_Status', 'track_opens' ),
			'seal_payload'   => array( 'Evo_Support_Mail_Status', 'seal_payload' ),
			'open_payload'   => array( 'Evo_Support_Mail_Status', 'open_payload' ),
		);

		if ( Evo_Support_Addresses::several() ) {
			$accounts[ self::PLUGIN ]['mailboxes'] = array( 'Evo_Support_Addresses', 'for_part' );
		}

		return $accounts;
	}

	public static function account(): ?WordPlus_SDK_Mail_Account {
		$mail = function_exists( 'wordplus_mail' ) ? wordplus_mail() : null;

		return $mail ? $mail->account( self::PLUGIN ) : null;
	}

	public static function settings(): array {
		$folder = Evo_Support_Settings::get( 'mailTickets' ) && 'folder' === Evo_Support_Settings::get( 'mailTaken' ) ? (string) Evo_Support_Settings::get( 'mailFolder' ) : '';

		$main = Evo_Support_Addresses::main();

		return array(
			'user'     => $main['user'],
			'receive'  => $main['receive'],
			'send'     => $main['send'],
			'address'  => (string) Evo_Support_Settings::get( 'replyAddress' ),
			'via'      => 'mailbox' === Evo_Support_Settings::get( 'replyVia' ) ? 'mailbox' : 'provider',
			'host'     => (string) Evo_Support_Settings::get( 'imapHost' ),
			'port'     => (int) Evo_Support_Settings::get( 'imapPort' ),
			'provider' => (string) Evo_Support_Settings::get( 'inbound' ),
			'folder'   => $folder,
		);
	}

	public static function thread_for_key( string $key ): int {
		$row = Evo_Support_Mail::conversation_for_key( $key );

		return $row ? (int) $row['id'] : 0;
	}

	public static function thread_exists( int $id ): bool {
		return null !== Evo_Support_Conversations::find( $id );
	}

	public static function failed( $error, $uid, $plugin ): void {
		if ( self::PLUGIN === $plugin ) {
			do_action( 'evo_support_mail_failed', $error, $uid );
		}
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Mail_Part', 'init' ) );
