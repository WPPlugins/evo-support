<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Setup {

	const OPTION = 'evo_support_get_started';

	const DISMISSED = 'evo_support_get_started_dismissed';

	const REQUIRED = array( 'chat' );

	const CARDS = array( 'team', 'hours', 'email', 'bubble', 'assistant', 'help', 'forms', 'agents', 'plugins', 'websites', 'notify', 'cloud' );

	const SHOW_ACTION = 'evo_support_show_bubble';

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );

		if ( is_admin() ) {
			add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
			add_action( 'admin_post_' . self::SHOW_ACTION, array( __CLASS__, 'show_everywhere' ) );
		}
	}

	public static function page() {
		if ( ! function_exists( 'wordplus_get_started' ) ) {
			return null;
		}

		return wordplus_get_started(
			array(
				'option'           => self::OPTION,
				'dismissed_option' => self::DISMISSED,
				'cards'            => self::CARDS,
				'required'         => self::REQUIRED,
				'done'             => array( __CLASS__, 'done' ),
				'capability'       => Evo_Support_Team::MANAGE,
			)
		);
	}

	public static function install(): void {
		add_option( self::OPTION, 'show', '', false );
	}

	public static function uninstall(): void {
		delete_option( self::OPTION );
		delete_option( self::DISMISSED );
	}

	public static function routes( string $ns ): void {
		$page = self::page();
		if ( $page ) {
			$page->routes( $ns, 'get-started' );
		}
	}

	public static function state(): string {
		$state = get_option( self::OPTION, '' );

		return in_array( $state, array( 'show', 'finished' ), true ) ? $state : '';
	}

	public static function finished(): bool {
		return 'finished' === self::state();
	}

	public static function bubble_shows(): bool {
		if ( 'some' !== (string) Evo_Support_Settings::get( 'shows' ) ) {
			return true;
		}

		foreach ( preg_split( '/[\r\n,]+/', (string) Evo_Support_Settings::get( 'showsPages' ) ) as $line ) {
			$path = trim( (string) wp_parse_url( trim( (string) $line ), PHP_URL_PATH ), '/' );
			if ( '*' === $path ) {
				return false;
			}
		}

		return true;
	}

	public static function chat_reachable(): bool {
		return self::bubble_shows() || ( class_exists( 'Evo_Support_Websites' ) && Evo_Support_Websites::many() );
	}

	public static function email_connected(): bool {
		$part = Evo_Support_Mail_Part::account();
		if ( ! $part || ! is_email( (string) Evo_Support_Settings::get( 'replyAddress' ) ) ) {
			return false;
		}
		if ( ! Evo_Support_Addresses::has_halves() ) {
			return 'ok' === ( $part->mailbox()->status()['status'] ?? '' ) || '' !== $part->secret( 'inbound' );
		}

		foreach ( Evo_Support_Addresses::all() as $entry ) {
			$status = $part->setup()->status( Evo_Support_Addresses::part_id( (int) $entry['id'] ) );
			if ( 'ok' === $status['receive']['state'] ) {
				return true;
			}
		}

		return false;
	}

	public static function look_changed(): bool {
		$defaults = Evo_Support_Settings::defaults();
		foreach ( array( 'color', 'icon', 'corner', 'welcome' ) as $key ) {
			if ( Evo_Support_Settings::get( $key ) !== ( $defaults[ $key ] ?? null ) ) {
				return true;
			}
		}

		return false;
	}

	public static function plugins_on(): bool {
		if ( ! class_exists( 'Evo_Support_Integrations' ) ) {
			return true;
		}

		foreach ( Evo_Support_Integrations::all() as $integration ) {
			foreach ( $integration['rows'] as $row ) {
				if ( ! Evo_Support_Integrations::setting( $row['key'], $row['default'] ?? true ) ) {
					return false;
				}
			}
		}

		return true;
	}

	public static function done(): array {
		return (array) apply_filters(
			'evo_support_setup_done',
			array(
				'chat'      => self::chat_reachable(),
				'team'      => count( Evo_Support_Team::members() ) > 1,
				'hours'     => (bool) Evo_Support_Settings::get( 'hoursOn' ),
				'email'     => self::email_connected(),
				'bubble'    => self::look_changed(),
				'assistant' => class_exists( 'Evo_Support_Assistant' ) && Evo_Support_Assistant::ready(),
				'help'      => self::articles() > 0,
				'forms'     => self::forms_saved(),
				'agents'    => self::agent_connected( get_current_user_id() ),
				'plugins'   => self::plugins_on(),
				'websites'  => class_exists( 'Evo_Support_Websites' ) && Evo_Support_Websites::many(),
				'notify'    => null,
				'cloud'     => Evo_Support_Cloud::active(),
			)
		);
	}

	public static function forms_saved(): bool {
		$part = Evo_Support_Forms_Part::part();
		foreach ( $part ? $part->all( Evo_Support_Forms_Part::OWNER ) : array() as $form ) {
			if ( (int) ( $form['version'] ?? 0 ) > 0 ) {
				return true;
			}
		}

		return null !== Evo_Support_Settings::get( 'beforeForm' ) || null !== Evo_Support_Settings::get( 'forms' );
	}

	public static function agent_connected( int $user ): bool {
		return $user > 0 && class_exists( 'Evo_Support_MCP_Agents' ) && Evo_Support_MCP_Agents::available() && ! empty( Evo_Support_MCP_Agents::all( $user ) );
	}

	public static function articles(): int {
		if ( ! class_exists( 'Evo_Support_Knowledge' ) ) {
			return 0;
		}

		$query = new WP_Query(
			array(
				'post_type'              => Evo_Support_Knowledge::POST_TYPE,
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array(
					'relation' => 'OR',
					array(
						'key'     => Evo_Support_Knowledge::AUDIENCE,
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'   => Evo_Support_Knowledge::AUDIENCE,
						'value' => 'public',
					),
				),
			)
		);

		return (int) $query->found_posts;
	}

	public static function steps( int $user ): ?array {
		if ( ! user_can( $user, Evo_Support_Team::MANAGE ) ) {
			return null;
		}

		$done     = self::done();
		$page     = self::page();
		$state    = self::state();
		$settings = admin_url( 'admin.php?page=evo-support-settings' );
		$help     = Evo_Support_Settings::get( 'helpSlug' );
		$defaults = Evo_Support_Settings::defaults();
		$names    = array_map(
			static function ( $id ) {
				return Evo_Support_Team::first_name( (int) $id );
			},
			array_slice( Evo_Support_Team::members(), 0, 4 )
		);

		$steps = array(
			'done'      => $done,
			'state'     => $state,
			'finished'  => 'finished' === $state,
			'dismissed' => $page ? $page->dismissed() : array(),
			'canFinish' => null !== $page,
			'assistant' => self::assistant(),
			'team'      => $names,
			'teamSize'  => count( Evo_Support_Team::members() ),
			'articles'  => self::articles(),
			'helpUrl'   => untrailingslashit( preg_replace( '#^https?://#', '', home_url( '/' . ( $help ? $help : 'help' ) . '/' ) ) ) . '/',
			'beforeAsked' => Evo_Support_Forms::asked(),
			'helpPath'  => trailingslashit( (string) wp_parse_url( home_url( '/' . ( $help ? $help : 'help' ) . '/' ), PHP_URL_PATH ) ),
			'look'      => array(
				'color'   => $defaults['color'],
				'icon'    => $defaults['icon'],
				'corner'  => $defaults['corner'],
				'welcome' => $defaults['welcome'],
			),
			'websites'  => class_exists( 'Evo_Support_Websites' ) && Evo_Support_Websites::allowed(),
			'links'     => array(
				'team'      => $settings . '#/team',
				'bubble'    => $settings . '#/websites/site',
				'site'      => home_url( '/' ),
				'assistant' => $settings . '#/bots',
				'knowledge' => $settings . '#/knowledge',
				'write'     => class_exists( 'Evo_Support_Knowledge' ) ? admin_url( 'post-new.php?post_type=' . Evo_Support_Knowledge::POST_TYPE ) : $settings . '#/knowledge',
				'articles'  => class_exists( 'Evo_Support_Knowledge' ) ? admin_url( 'edit.php?post_type=' . Evo_Support_Knowledge::POST_TYPE ) : $settings . '#/knowledge',
				'cloud'     => Evo_Support_Cloud::page_url(),
				'visitors'  => $settings . '#/visitors',
				'email'     => $settings . '#/email',
				'forms'     => $settings . '#/forms',
				'plugins'   => $settings . '#/integrations',
				'websites'  => $settings . '#/websites',
				'notify'    => $settings . '#/notify',
				'agents'    => $settings . '#/agents',
				'profile'   => admin_url( 'admin.php?page=evo-support-profile' ),
				'inbox'     => admin_url( 'admin.php?page=evo-support' ),
			),
		);

		return $steps;
	}

	public static function assistant(): array {
		$card     = class_exists( 'Evo_Support_Assistants' ) ? Evo_Support_Assistants::for_chat( null ) : null;
		if ( null === $card && class_exists( 'Evo_Support_Assistants' ) ) {
			$index = Evo_Support_Assistants::index();
			$first = array_key_first( $index );
			$card  = null === $first ? null : array_merge( $index[ $first ], array( 'id' => (int) $first ) );
		}
		$length   = class_exists( 'Evo_Support_AI_Usage' ) ? Evo_Support_AI_Usage::chat_length() : array(
			'input'  => 0,
			'output' => 0,
		);
		$per_chat = array();

		foreach ( array_keys( Evo_Support_AI::PROVIDERS ) as $provider ) {
			$fast                  = Evo_Support_AI::fast( $provider );
			$price                 = is_array( $fast ) ? $fast['price'] : null;
			$per_chat[ $provider ] = is_array( $price ) ? round( ( $length['input'] * $price['input'] + $length['output'] * $price['output'] ) / 1000000, 6 ) : null;
		}

		return array(
			'id'      => $card ? (int) $card['id'] : 0,
			'name'    => $card ? (string) $card['name'] : Evo_Support_Assistants::name_of( '' ),
			'perChat' => $per_chat,
		);
	}

	public static function pending( array $steps ): bool {
		return 'show' === ( $steps['state'] ?? '' );
	}

	public static function usage(): array {
		$page = self::page();

		return $page ? $page->usage() : array();
	}

	public static function admin_data( $data, $screen ) {
		if ( 'settings' === $screen ) {
			$data['steps'] = self::steps( get_current_user_id() );
		}

		if ( 'inbox' === $screen ) {
			$data['assistantOn'] = class_exists( 'Evo_Support_Assistant' ) && Evo_Support_Assistant::ready();
		}

		return $data;
	}

	public static function notice(): void {
		if ( ! current_user_can( Evo_Support_Team::MANAGE ) || self::chat_reachable() ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && false !== strpos( (string) $screen->id, 'evo-support-settings' ) ) {
			return;
		}

		$settings = admin_url( 'admin.php?page=evo-support-settings#/websites/site/focus=shows' );
		?>
		<div class="notice notice-warning evo-support-notice-chat">
			<p>
				<strong><?php esc_html_e( 'Evo Support shows its chat on no page of your site.', 'evo-support' ); ?></strong>
				<?php esc_html_e( 'Visitors cannot write to you until it shows somewhere.', 'evo-support' ); ?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<p class="wordplus-notice-actions">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::SHOW_ACTION ); ?>" />
					<?php wp_nonce_field( self::SHOW_ACTION ); ?>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Show it on every page', 'evo-support' ); ?></button>
					<a class="button" href="<?php echo esc_url( $settings ); ?>"><?php esc_html_e( 'Choose where it shows', 'evo-support' ); ?></a>
				</p>
			</form>
		</div>
		<?php
	}

	public static function show_everywhere(): void {
		if ( ! current_user_can( Evo_Support_Team::MANAGE ) ) {
			wp_die( esc_html__( 'You cannot change the settings of Evo Support.', 'evo-support' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( self::SHOW_ACTION );
		Evo_Support_Settings::save( array( 'shows' => 'all' ) );

		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url() );
		self::stop();
	}

	public static function stop(): void {
		if ( apply_filters( 'evo_support_setup_stop', true ) ) {
			exit;
		}
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Setup', 'init' ) );
