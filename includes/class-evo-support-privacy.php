<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Privacy {

	const ID = 'evo-support';

	const PER_PAGE = 20;

	public static function init(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
		add_action( 'evo_support_conversation_erased', array( 'Evo_Support_Conversations', 'unstar_everywhere' ) );
	}

	public static function admin_data( $data, $screen ): array {
		$data = (array) $data;
		if ( 'inbox' === $screen ) {
			$data['mayDelete'] = self::may_delete( get_current_user_id() );
		}

		return $data;
	}

	public static function exporters( $exporters ): array {
		$exporters                = (array) $exporters;
		$exporters[ self::ID ] = array(
			'exporter_friendly_name' => __( 'Evo Support', 'evo-support' ),
			'callback'               => array( __CLASS__, 'export' ),
		);

		return $exporters;
	}

	public static function erasers( $erasers ): array {
		$erasers                = (array) $erasers;
		$erasers[ self::ID ] = array(
			'eraser_friendly_name' => __( 'Evo Support', 'evo-support' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);

		return $erasers;
	}

	private static function visitors( string $email ): array {
		global $wpdb;

		$email = sanitize_email( trim( $email ) );
		if ( ! is_email( $email ) ) {
			return array();
		}

		$user  = get_user_by( 'email', $email );
		$table = Evo_Support_Schema::table( 'visitors' );
		$hashes = Evo_Support_Stored::hashes( 'email', $email );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT id FROM %i WHERE ( email = %s' . ' OR email_hash IN (' . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ')' . ' ) OR ( user_id > 0 AND user_id = %d ) ORDER BY id ASC',
				array_merge( array( $table, strtolower( trim( $email ) ) ), $hashes, array( $user ? (int) $user->ID : 0 ) )
			)
		);

		return array_values( array_filter( array_map( array( 'Evo_Support_Visitors', 'find' ), array_map( 'intval', (array) $ids ) ) ) );
	}

	private static function conversations( array $visitors, int $limit = 0, int $offset = 0 ): array {
		global $wpdb;

		if ( empty( $visitors ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'conversations' );
		$ids   = array_map( 'intval', $visitors );

		if ( $limit > 0 ) {
			return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE visitor IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') ORDER BY id ASC LIMIT %d OFFSET %d', array_merge( array( $table ), $ids, array( $limit, $offset ) ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE visitor IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') ORDER BY id ASC', array_merge( array( $table ), $ids ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	private static function feedback_keys( array $rows, string $email ): array {
		$keys = array();
		$user = get_user_by( 'email', $email );
		if ( $user ) {
			$keys[] = Evo_Support_Knowledge_Feedback::who_for( (int) $user->ID, 0 );
		}
		foreach ( $rows as $row ) {
			if ( (int) $row['user_id'] > 0 ) {
				$keys[] = Evo_Support_Knowledge_Feedback::who_for( (int) $row['user_id'], 0 );
			}
			if ( (int) $row['visitor_id'] < 0 ) {
				$keys[] = Evo_Support_Knowledge_Feedback::who_for( 0, (int) $row['visitor_id'] );
			}
		}

		return array_values( array_unique( $keys ) );
	}

	public static function export( $email, $page = 1 ): array {
		$email = (string) $email;
		$page  = max( 1, (int) $page );
		$rows  = self::visitors( $email );
		$data  = array();
		$held = 1 === $page && is_email( $email ) ? Evo_Support_Held_Mail::of_person( $email ) : array();

		if ( empty( $rows ) && ! get_user_by( 'email', $email ) && empty( $held ) ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}

		foreach ( $held as $row ) {
			$data[] = self::held_item( $row );
		}

		if ( 1 === $page ) {
			$user   = get_user_by( 'email', $email );
			$member = $user ? self::member_item( (int) $user->ID ) : null;
			if ( null !== $member ) {
				$data[] = $member;
			}
			foreach ( $rows as $row ) {
				$data[] = self::visitor_item( $row );
				$cart   = self::cart_item( $row );
				if ( null !== $cart ) {
					$data[] = $cart;
				}
				foreach ( self::visit_items( (int) $row['id'] ) as $item ) {
					$data[] = $item;
				}
				$before = self::before_item( (int) $row['id'] );
				if ( null !== $before ) {
					$data[] = $before;
				}
			}
			foreach ( self::feedback_items( self::feedback_keys( $rows, $email ) ) as $item ) {
				$data[] = $item;
			}
			foreach ( Evo_Support_Blocks::of_person( array_map( 'intval', array_column( $rows, 'id' ) ), $email ) as $block ) {
				$data[] = self::block_item( $block );
			}
		}

		$ids = self::conversations( array_column( $rows, 'id' ), self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE );
		foreach ( $ids as $id ) {
			$item = self::chat_item( $id );
			if ( null !== $item ) {
				$data[] = $item;
			}
		}

		return array(
			'data' => $data,
			'done' => count( $ids ) < self::PER_PAGE,
		);
	}

	public static function export_guest( $items, $visitor_id, $email = '' ): array {
		$items = (array) $items;
		$rows  = array_values( array_filter( array_map( array( 'Evo_Support_Visitors', 'find' ), Evo_Support_Visitors::rows_of_guests( array( (int) $visitor_id ) ) ) ) );
		unset( $email );

		if ( empty( $rows ) ) {
			return $items;
		}

		foreach ( $rows as $row ) {
			$items[] = self::visitor_item( array_merge( $row, array( 'name' => '', 'email' => '' ) ) );
			$cart    = self::cart_item( $row );
			if ( null !== $cart ) {
				$items[] = $cart;
			}
			foreach ( self::visit_items( (int) $row['id'] ) as $item ) {
				$items[] = $item;
			}
			$before = self::before_item( (int) $row['id'] );
			if ( null !== $before ) {
				$items[] = $before;
			}
		}

		$ids = array_map( 'intval', array_column( $rows, 'id' ) );
		foreach ( self::feedback_items( array( Evo_Support_Knowledge_Feedback::who_for( 0, (int) $visitor_id ) ) ) as $item ) {
			$items[] = $item;
		}
		foreach ( Evo_Support_Blocks::of_person( $ids, '' ) as $block ) {
			$items[] = self::block_item( $block );
		}
		foreach ( self::conversations( $ids ) as $id ) {
			$item = self::chat_item( $id );
			if ( null !== $item ) {
				$items[] = $item;
			}
		}

		return $items;
	}

	public static function erase_guest( $removed, $visitor_id, $email = '' ): bool {
		global $wpdb;

		$removed = (bool) $removed;
		$ids     = Evo_Support_Visitors::rows_of_guests( array( (int) $visitor_id ) );
		unset( $email );

		if ( empty( $ids ) ) {
			return $removed;
		}

		foreach ( self::conversations( $ids ) as $id ) {
			self::erase_conversation( $id );
			$removed = true;
		}

		$key = Evo_Support_Knowledge_Feedback::who_for( 0, (int) $visitor_id );
		foreach ( array( 'feedback', 'help_log' ) as $name ) {
			$table = Evo_Support_Schema::table( $name );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$removed = (bool) $wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE who = %s", $table, $key ) ) || $removed;
		}

		$removed = Evo_Support_Blocks::erase_person( $ids, '' ) || $removed;

		foreach ( $ids as $id ) {
			$removed = false !== get_transient( Evo_Support_Forms::PENDING . $id ) || $removed;
			Evo_Support_Forms::pending_before( (int) $id, null );
		}

		$rows    = array_values( array_filter( array_map( array( 'Evo_Support_Visitors', 'find' ), $ids ) ) );
		$removed = Evo_Support_Limits::forget( $rows ) || $removed;

		Evo_Support_Stored::unindex_visitors( $ids );

		$ids = array_map( 'intval', $ids );
		foreach ( array( 'visits' => 'visitor', 'carts' => 'visitor', 'visitors' => 'id' ) as $table => $column ) {
			$removed = (bool) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE %i IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( Evo_Support_Schema::table( $table ), $column ), $ids ) ) ) || $removed; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		return $removed;
	}

	private static function before_item( int $visitor ): ?array {
		$pending = get_transient( Evo_Support_Forms::PENDING . $visitor );
		$fields  = is_array( $pending ) ? (array) ( $pending['meta']['form']['fields'] ?? array() ) : array();
		if ( empty( $fields ) ) {
			return null;
		}

		$values = array();
		foreach ( $fields as $field ) {
			$values[ (string) ( $field['label'] ?? '' ) ] = (string) ( $field['value'] ?? '' );
		}

		return self::item( 'evo-support-before', __( 'Evo Support, before a chat', 'evo-support' ), 'evo-support-before-' . $visitor, $values );
	}

	private static function block_item( array $block ): array {
		return self::item(
			'evo-support-blocks',
			__( 'Evo Support blocks', 'evo-support' ),
			'evo-support-block-' . (int) $block['id'],
			array(
				__( 'Blocked', 'evo-support' )       => self::when( (string) $block['created_at'] ),
				__( 'Reason', 'evo-support' )        => (string) $block['reason'],
				__( 'Email', 'evo-support' )         => (string) $block['email'],
				__( 'IP address', 'evo-support' )    => (string) $block['ip'],
				__( 'Held until', 'evo-support' )    => empty( $block['ip_until'] ) ? '' : self::when( (string) $block['ip_until'] ),
			)
		);
	}

	private static function held_item( array $row ): array {
		$files = array();
		foreach ( (array) ( $row['meta']['files'] ?? array() ) as $id ) {
			$file = Evo_Support_Files::find( (int) $id );
			if ( $file ) {
				$files[] = Evo_Support_Files::present( $file )['url'];
			}
		}

		return self::item(
			'evo-support-held-mail',
			__( 'Evo Support emails held as spam', 'evo-support' ),
			'evo-support-held-' . (int) $row['id'],
			array(
				__( 'Received', 'evo-support' ) => self::when( (string) $row['created_at'] ),
				__( 'Held', 'evo-support' )     => Evo_Support_Held_Mail::present( $row )['words'],
				__( 'From', 'evo-support' )     => trim( (string) $row['name'] . ' <' . (string) $row['address'] . '>' ),
				__( 'Subject', 'evo-support' )  => (string) $row['subject'],
				__( 'Message', 'evo-support' )  => (string) $row['text'],
				__( 'Files', 'evo-support' )    => implode( "\n", $files ),
			)
		);
	}

	private static function item( string $group, string $label, string $item, array $values ): array {
		$data = array();
		foreach ( $values as $name => $value ) {
			if ( '' !== (string) $value ) {
				$data[] = array(
					'name'  => (string) $name,
					'value' => (string) $value,
				);
			}
		}

		return array(
			'group_id'    => $group,
			'group_label' => $label,
			'item_id'     => $item,
			'data'        => $data,
		);
	}

	private static function when( string $mysql ): string {
		$ms = Evo_Support_Time::ms( $mysql );

		return $ms > 0 ? Evo_Support_Time::stamp( (int) ( $ms / 1000 ) ) : '';
	}

	private static function visitor_item( array $row ): array {
		return self::item(
			'evo-support-visitor',
			__( 'Evo Support visitor', 'evo-support' ),
			'evo-support-visitor-' . (int) $row['id'],
			array(
				__( 'Name', 'evo-support' )       => $row['name'],
				__( 'Email', 'evo-support' )      => $row['email'],
				__( 'IP address', 'evo-support' ) => $row['ip'],
				__( 'Country', 'evo-support' )    => $row['country'],
				__( 'City', 'evo-support' )       => $row['city'],
				__( 'Device', 'evo-support' )     => $row['device'],
				__( 'Browser', 'evo-support' )    => $row['browser'],
				__( 'System', 'evo-support' )     => $row['os'],
				__( 'User agent', 'evo-support' ) => (string) ( $row['user_agent'] ?? '' ),
				__( 'Language', 'evo-support' )   => $row['language'],
				__( 'Time zone', 'evo-support' )  => $row['timezone'],
				__( 'Came from', 'evo-support' )  => $row['referrer'],
				__( 'Website', 'evo-support' )    => Evo_Support_Websites::name_of( Evo_Support_Visitors::website_of( $row ) ),
				__( 'Signed in there', 'evo-support' ) => 'signed' === (string) ( $row['identity'] ?? '' ) ? __( 'Yes', 'evo-support' ) : __( 'No', 'evo-support' ),
				__( 'Visits', 'evo-support' )     => (string) (int) $row['visits'],
				__( 'First seen', 'evo-support' ) => self::when( (string) $row['first_seen'] ),
				__( 'Last seen', 'evo-support' )  => self::when( (string) $row['last_seen'] ),
			)
		);
	}

	private static function member_item( int $user_id ): ?array {
		$saved   = get_user_meta( $user_id, Evo_Support_Team::PROFILE, true );
		$status  = (string) get_user_meta( $user_id, Evo_Support_Team::STATUS, true );
		$seen    = (int) get_user_meta( $user_id, Evo_Support_Team::SEEN, true );
		$devices = (array) apply_filters( 'evo_support_privacy_devices', array(), $user_id );
		$agents  = Evo_Support_MCP_Agents::all( $user_id );
		$names = array();
		foreach ( Evo_Support_Identities::all() as $identity ) {
			if ( (int) $identity['owner'] === $user_id ) {
				$names[] = trim( $identity['name'] . ', ' . $identity['title'], ', ' );
			}
		}

		if ( ! is_array( $saved ) && '' === $status && 0 === $seen && empty( $devices ) && empty( $agents ) && empty( $names ) && ! Evo_Support_Team::is_member( $user_id ) ) {
			return null;
		}

		$profile = Evo_Support_Team::profile( $user_id );
		$labels  = array(
			'sound'        => __( 'Sound', 'evo-support' ),
			'browserNotes' => __( 'Browser notifications', 'evo-support' ),
			'tabCount'     => __( 'Count in the tab title', 'evo-support' ),
			'emailTeam'    => __( 'Email me when a chat comes while nobody is online', 'evo-support' ),
			'emailReplies' => __( 'Email me when a chat assigned to me gets a reply by email', 'evo-support' ),
			'push'         => __( 'Push to your phone', 'evo-support' ),
		);
		$on      = array();
		foreach ( $labels as $key => $label ) {
			if ( ! empty( $profile['notifications'][ $key ] ) ) {
				$on[] = $label;
			}
		}

		$phones = array();
		foreach ( $devices as $device ) {
			$phones[] = trim( $device['name'] . ', ' . ( $device['added'] > 0 ? self::when( gmdate( 'Y-m-d H:i:s', (int) ( $device['added'] / 1000 ) ) ) : '' ), ', ' );
		}

		$photo = (int) $profile['photo'] > 0 ? (string) wp_get_attachment_url( (int) $profile['photo'] ) : '';

		$connected = array();
		foreach ( $agents as $agent ) {
			$shown       = Evo_Support_MCP_Agents::present( $agent );
			$connected[] = trim( $shown['name'] . ', ' . $shown['detail'] . ( '' !== $shown['from'] ? ', ' . $shown['from'] : '' ) . ', ' . Evo_Support_MCP_Agents::words( $agent['abilities'] ), ', ' );
		}

		return self::item(
			'evo-support-member',
			__( 'Evo Support team member', 'evo-support' ),
			'evo-support-member-' . $user_id,
			array(
				__( 'Name visitors see', 'evo-support' )      => (string) $profile['name'],
				__( 'Title', 'evo-support' )                  => (string) $profile['title'],
				__( 'Photo', 'evo-support' )                  => $photo,
				__( 'Starts online', 'evo-support' )          => $profile['startOnline'] ? __( 'Yes', 'evo-support' ) : __( 'No', 'evo-support' ),
				__( 'Notifications', 'evo-support' )          => implode( "\n", $on ),
				__( 'Online or away', 'evo-support' )         => '' === $status ? '' : ( 'away' === $status ? __( 'Away', 'evo-support' ) : __( 'Online', 'evo-support' ) ),
				__( 'Last seen in the inbox', 'evo-support' ) => $seen > 0 ? self::when( gmdate( 'Y-m-d H:i:s', $seen ) ) : '',
				__( 'Devices for push', 'evo-support' )       => implode( "\n", $phones ),
				__( 'AI agents and apps', 'evo-support' )     => implode( "\n", $connected ),
				__( 'Names you reply as', 'evo-support' )     => implode( "\n", $names ),
			)
		);
	}

	private static function cart_item( array $row ): ?array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'carts' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$kept = $wpdb->get_row( $wpdb->prepare( "SELECT cart, updated_at FROM %i WHERE visitor = %d", $table, (int) $row['id'] ), ARRAY_A );
		$cart = $kept ? json_decode( (string) Evo_Support_Stored::read( $kept['cart'], Evo_Support_Stored::context( 'cart' ) ), true ) : null;
		if ( ! is_array( $cart ) ) {
			return null;
		}

		$items = array();
		foreach ( (array) ( $cart['items'] ?? array() ) as $line ) {
			$items[] = is_array( $line ) ? trim( (string) ( $line['name'] ?? '' ) . ( isset( $line['quantity'] ) ? ' × ' . (int) $line['quantity'] : '' ) ) : (string) $line;
		}

		return self::item(
			'evo-support-carts',
			__( 'Evo Support cart', 'evo-support' ),
			'evo-support-cart-' . (int) $row['id'],
			array(
				__( 'Items', 'evo-support' ) => implode( "\n", array_filter( $items ) ),
				__( 'Total', 'evo-support' ) => (string) ( $cart['total'] ?? '' ),
				__( 'Seen', 'evo-support' )  => self::when( (string) $kept['updated_at'] ),
			)
		);
	}

	private static function visit_items( int $visitor ): array {
		$row   = Evo_Support_Visitors::find( $visitor );
		$ids   = $row ? array_column( Evo_Support_Browsing::sdk()->of_person( Evo_Support_Browsing::person_of( $row ) ), 'id' ) : array();
		$items = array();

		foreach ( array_map( 'intval', $ids ) as $id ) {
			$visit = Evo_Support_Browsing::find( $id );
			if ( ! $visit ) {
				continue;
			}

			$pages = array( trim( $visit['title'] . ' ' . $visit['url'] ) );
			foreach ( $visit['pages'] as $page ) {
				$pages[] = trim( (string) ( $page['title'] ?? '' ) . ' ' . (string) ( $page['url'] ?? '' ) );
			}

			$items[] = self::item(
				'evo-support-visits',
				__( 'Evo Support visits', 'evo-support' ),
				'evo-support-visit-' . $id,
				array(
					__( 'Started', 'evo-support' )    => self::when( (string) $visit['started_at'] ),
					__( 'Came from', 'evo-support' )  => trim( $visit['source'] . ' ' . $visit['referrer'] ),
					__( 'Pages', 'evo-support' )      => implode( "\n", array_filter( $pages ) ),
					__( 'Invitation', 'evo-support' ) => (string) ( $visit['invite']['text'] ?? '' ),
				)
			);
		}

		return $items;
	}

	private static function feedback_items( array $keys ): array {
		global $wpdb;

		if ( empty( $keys ) ) {
			return array();
		}

		$feedback = Evo_Support_Schema::table( 'feedback' );
		$log      = Evo_Support_Schema::table( 'help_log' );
		$items    = array();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$answers = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, article, kind, vote, text, created_at FROM %i WHERE who IN (' . implode( ',', array_fill( 0, count( $keys ), '%s' ) ) . ') ORDER BY id ASC', array_merge( array( $feedback ), $keys ) ), ARRAY_A );
		foreach ( $answers as $answer ) {
			$vote    = 'vote' === $answer['kind'] ? ( 'no' === $answer['vote'] ? __( 'Not helpful', 'evo-support' ) : __( 'Helpful', 'evo-support' ) ) : '';
			$items[] = self::item(
				'evo-support-help',
				__( 'Evo Support help center', 'evo-support' ),
				'evo-support-feedback-' . (int) $answer['id'],
				array(
					__( 'Article', 'evo-support' )          => get_the_title( (int) $answer['article'] ),
					__( 'Answer', 'evo-support' )           => $vote,
					__( 'What was missing', 'evo-support' ) => 'missing' === $answer['kind'] ? Evo_Support_Knowledge_Feedback::text( $answer ) : '',
					__( 'Date', 'evo-support' )             => self::when( (string) $answer['created_at'] ),
				)
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$searches = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, query, created_at FROM %i WHERE kind = 'search' AND who IN (" . implode( ',', array_fill( 0, count( $keys ), '%s' ) ) . ') ORDER BY id ASC', array_merge( array( $log ), $keys ) ), ARRAY_A );
		foreach ( $searches as $search ) {
			$items[] = self::item(
				'evo-support-help',
				__( 'Evo Support help center', 'evo-support' ),
				'evo-support-search-' . (int) $search['id'],
				array(
					__( 'Searched for', 'evo-support' ) => Evo_Support_Knowledge_Feedback::query_of( (string) $search['query'] ),
					__( 'Date', 'evo-support' )         => self::when( (string) $search['created_at'] ),
				)
			);
		}

		return $items;
	}

	private static function chat_item( int $id ): ?array {
		global $wpdb;

		$row = Evo_Support_Conversations::find( $id );
		if ( ! $row ) {
			return null;
		}

		$notes    = (bool) apply_filters( 'evo_support_privacy_export_notes', false, $id );
		$messages = Evo_Support_Schema::table( 'messages' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids   = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE conversation = %d AND ( kind IN ('text','email','form','held') OR ( %d = 1 AND kind = 'note' ) ) AND deleted_at IS NULL ORDER BY id ASC", $messages, $id, (int) $notes ) ) );
		$lines = array();
		$forms = array();
		foreach ( $ids as $message ) {
			$found = Evo_Support_Messages::find( $message );
			foreach ( (array) ( $found['meta']['form']['fields'] ?? array() ) as $field ) {
				/* translators: 1: a question of a form, 2: the answer */
				$forms[] = sprintf( __( '%1$s: %2$s', 'evo-support' ), (string) ( $field['label'] ?? '' ), (string) ( $field['value'] ?? '' ) );
			}
			if ( ! $found || '' === trim( (string) $found['text'] ) ) {
				continue;
			}
			$shown   = Evo_Support_Messages::present( $found, 'note' === $found['kind'] );
			$lines[] = 'note' === $found['kind']
				/* translators: 1: a date and time, 2: the member of the team who wrote it, 3: what they wrote */
				? sprintf( __( '%1$s, a note of the team by %2$s: %3$s', 'evo-support' ), self::when( (string) $found['created_at'] ), (string) $shown['author']['name'], (string) $found['text'] )
				/* translators: 1: a date and time, 2: who wrote, 3: what they wrote */
				: sprintf( __( '%1$s, %2$s: %3$s', 'evo-support' ), self::when( (string) $found['created_at'] ), (string) $shown['author']['name'], (string) $found['text'] );
		}

		$files = Evo_Support_Schema::table( 'files' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$file_ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE conversation = %d ORDER BY id ASC", $files, $id ) ) );
		$names    = array();
		foreach ( Evo_Support_Files::present_many( $file_ids ) as $file ) {
			$names[] = $file['name'] . ' ' . $file['url'];
		}

		$rating = '';
		if ( '' !== $row['rating'] ) {
			$rating = 'bad' === $row['rating'] ? __( 'Not good', 'evo-support' ) : __( 'Good', 'evo-support' );
			if ( '' !== (string) $row['rating_text'] ) {
				/* translators: 1: the rating, Good or Not good, 2: the words given with it */
				$rating = sprintf( __( '%1$s: %2$s', 'evo-support' ), $rating, (string) $row['rating_text'] );
			}
		}

		return self::item(
			'evo-support-chats',
			__( 'Evo Support chats', 'evo-support' ),
			'evo-support-chat-' . $id,
			array(
				__( 'Started', 'evo-support' )     => self::when( (string) $row['created_at'] ),
				__( 'Subject', 'evo-support' )     => (string) $row['subject'],
				__( 'Department', 'evo-support' )  => Evo_Support_Departments::one() ? '' : Evo_Support_Departments::label( (int) $row['department'] )['name'],
				__( 'Request', 'evo-support' )     => Evo_Support_Tickets::is_ticket( $row ) ? (string) $row['number'] : '',
				__( 'State', 'evo-support' )       => Evo_Support_Tickets::is_ticket( $row ) ? self::request_word( $row ) : '',
				__( 'Page', 'evo-support' )        => trim( $row['page_title'] . ' ' . $row['page_url'] ),
				__( 'Form answers', 'evo-support' ) => implode( "\n", $forms ),
				__( 'Messages', 'evo-support' )    => implode( "\n", $lines ),
				__( 'Files', 'evo-support' )       => implode( "\n", $names ),
				__( 'Rating', 'evo-support' )      => $rating,
				__( 'Tools', 'evo-support' )       => Evo_Support_Tool_Calls::export_chat( $id ),
			)
		);
	}

	private static function request_word( array $row ): string {
		switch ( Evo_Support_Tickets::request_state( $row ) ) {
			case 'you':
				return __( 'Waiting on you', 'evo-support' );
			case 'solved':
				return __( 'Solved', 'evo-support' );
			default:
				return __( 'With the team', 'evo-support' );
		}
	}

	public static function erase( $email, $page = 1 ): array {
		global $wpdb;

		unset( $page );
		$email   = (string) $email;
		$rows    = self::visitors( $email );
		$ids     = array_map( 'intval', array_column( $rows, 'id' ) );
		$removed = false;

		foreach ( self::conversations( $ids, self::PER_PAGE ) as $id ) {
			self::erase_conversation( $id );
			$removed = true;
		}

		$done = empty( self::conversations( $ids, 1 ) );
		if ( $done ) {
			$keys = self::feedback_keys( $rows, $email );
			if ( ! empty( $keys ) ) {
				foreach ( array( 'feedback', 'help_log' ) as $table ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$removed = (bool) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE who IN (' . implode( ',', array_fill( 0, count( $keys ), '%s' ) ) . ')', array_merge( array( Evo_Support_Schema::table( $table ) ), $keys ) ) ) || $removed;
				}
			}

			$removed = Evo_Support_Blocks::erase_person( $ids, $email ) || $removed;

			foreach ( $ids as $id ) {
				$removed = false !== get_transient( Evo_Support_Forms::PENDING . $id ) || $removed;
				Evo_Support_Forms::pending_before( $id, null );
			}

			$person  = get_user_by( 'email', $email );
			$people  = $person ? array_merge( $rows, array( array( 'user_id' => (int) $person->ID ) ) ) : $rows;
			$removed = Evo_Support_Limits::forget( $people ) || $removed;

			if ( ! empty( $ids ) ) {
				$removed = Evo_Support_Browsing::sdk()->erase( array_map( array( 'Evo_Support_Browsing', 'person_of' ), $rows ) ) || $removed;

				Evo_Support_Stored::unindex_visitors( $ids );

				foreach ( array( 'visits' => 'visitor', 'carts' => 'visitor', 'visitors' => 'id' ) as $table => $column ) {
					$removed = (bool) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE %i IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( Evo_Support_Schema::table( $table ), $column ), $ids ) ) ) || $removed; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				}
			}

			$registry = function_exists( 'wordplus_visitors' ) ? wordplus_visitors() : null;
			foreach ( $rows as $row ) {
				if ( $registry && method_exists( $registry, 'erase' ) && (int) $row['visitor_id'] < 0 && (int) $row['user_id'] <= 0 ) {
					$removed = $registry->erase( (int) $row['visitor_id'], $email ) || $removed;
				}
			}

			$user = get_user_by( 'email', $email );
			if ( $user ) {
				$removed = self::erase_member( (int) $user->ID ) || $removed;
			}

			$address = strtolower( sanitize_email( trim( $email ) ) );
			if ( '' !== $address ) {
				$mail       = Evo_Support_Schema::table( Evo_Support_Mail_Log::TABLE );
				list( $value, $hashes ) = Evo_Support_Mail_Log::address_match( $address );
				$queue  = $mail . '_queue';
				$queued = $queue === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $queue ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				if ( null === $hashes ) {
					$removed = (bool) $wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE kind = 'link' AND address = %s", $mail, $value ) ) || $removed;
					if ( $queued ) {
						$removed = (bool) $wpdb->query( $wpdb->prepare( 'DELETE q FROM %i q JOIN %i m ON m.id = q.log WHERE m.address = %s', $queue, $mail, $value ) ) || $removed;
					}
				} else {
					$removed = (bool) $wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE kind = 'link' AND ( address = %s OR address_hash IN (" . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ') )', array_merge( array( $mail, $value ), $hashes ) ) ) || $removed;
					if ( $queued ) {
						$removed = (bool) $wpdb->query( $wpdb->prepare( 'DELETE q FROM %i q JOIN %i m ON m.id = q.log WHERE ( m.address = %s OR m.address_hash IN (' . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ') )', array_merge( array( $queue, $mail, $value ), $hashes ) ) ) || $removed;
					}
				}
				// phpcs:enable
				Evo_Support_Requests::forget_links( $address );

				$removed = Evo_Support_Held_Mail::erase_person( $address ) || $removed;
			}
		}

		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => $done,
		);
	}

	private static function erase_member( int $user_id ): bool {
		global $wpdb;

		$removed = Evo_Support_Team::forget_meta( $user_id );

		$app = function_exists( 'wordplus_app' ) ? wordplus_app() : null;
		if ( $app && ! empty( $app->member_devices( $user_id ) ) ) {
			$app->sign_out_user( $user_id, 'user' );
			$removed = true;
		}

		if ( ! empty( apply_filters( 'evo_support_privacy_devices', array(), $user_id ) ) && function_exists( 'wordplus_push' ) ) {
			wordplus_push()->store()->remove_user( $user_id );
			$removed = true;
		}

		$removed = Evo_Support_MCP_Agents::forget_user( $user_id ) > 0 || $removed;

		$removed = Evo_Support_Drafts::forget_user( $user_id ) > 0 || $removed;

		foreach ( Evo_Support_Identities::all() as $identity ) {
			if ( (int) $identity['owner'] === $user_id ) {
				$removed = Evo_Support_Identities::remove( (int) $identity['id'] ) || $removed;
			}
		}

		return $removed;
	}

	public static function may_delete( int $user_id ): bool {
		return $user_id > 0 && Evo_Support_Team::is_member( $user_id ) && user_can( $user_id, Evo_Support_Team::MANAGE );
	}

	public static function delete_conversation( int $id ): void {
		global $wpdb;

		$mail = Evo_Support_Schema::table( Evo_Support_Mail_Log::TABLE );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET kind = 'deleted', conversation = 0, message = 0, message_id = '', address = '', address_hash = '' WHERE conversation = %d AND direction = 'in'", $mail, $id ) );

		self::erase_conversation( $id );
		Evo_Support_Conversations::announce_to_team( $id, 'deleted' );
	}

	private static function erase_conversation( int $id ): void {
		global $wpdb;

		$files = Evo_Support_Schema::table( 'files' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE conversation = %d", $files, $id ) ) ) as $file ) {
			Evo_Support_Files::delete( $file );
		}

		$messages      = Evo_Support_Schema::table( 'messages' );
		$reactions     = Evo_Support_Schema::table( 'reactions' );
		$reads         = Evo_Support_Schema::table( 'reads' );
		$events        = Evo_Support_Schema::table( 'events' );
		$mail          = Evo_Support_Schema::table( Evo_Support_Mail_Log::TABLE );
		$conversations = Evo_Support_Schema::table( 'conversations' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "DELETE r FROM %i r JOIN %i m ON m.id = r.message WHERE m.conversation = %d", $reactions, $messages, $id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE conversation = %d", $messages, $id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE conversation = %d", $reads, $id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE room = %s", $events, Evo_Support_Events::room( $id ) ) );
		$queue = $mail . '_queue';
		if ( $queue === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $queue ) ) ) ) {
			$wpdb->query( $wpdb->prepare( "DELETE q FROM %i q JOIN %i m ON m.id = q.log WHERE m.conversation = %d", $queue, $mail, $id ) );
		}
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE conversation = %d", $mail, $id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE id = %d", $conversations, $id ) );
		// phpcs:enable
		Evo_Support_Stored::unindex_conversation( $id );

		do_action( 'evo_support_conversation_erased', $id );
	}

	public static function policy(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		wp_add_privacy_policy_content( __( 'Evo Support', 'evo-support' ), wp_kses_post( self::policy_text() ) );
	}

	public static function storage_text(): string {
		return 'consent' === Evo_Support_Settings::get( 'consent' )
			? __( 'The chat sets no cookie, and your browser keeps nothing of it until you open the chat, fill in one of our forms or agree in our cookie banner. Once you open it, your browser keeps a key in its storage, which brings you back to your chat, and the department you chose last, which is picked for you the next time.', 'evo-support' )
			: __( 'The chat sets no cookie. Your browser keeps a key in its storage from your first page, which shows the team the pages you see, brings you back to your chat, and keeps the department you chose last, which is picked for you the next time.', 'evo-support' );
	}

	public static function policy_text(): string {
		$days      = Evo_Support_Client::address_days();
		$addresses = Evo_Support_Client::keeps_addresses() && 'none' !== Evo_Support_Settings::get( 'ipMode' )
			? __( 'To help the team answer, this site keeps what your browser tells it when you chat, and while you browse where we show the team who is on the site: your IP address, the country and city it is in, your device, browser and system, your language and time zone, the page you came from, and the pages you see here. Your country and city are found on this site, never asked of another service.', 'evo-support' )
				/* translators: %d: how many days IP addresses are kept */
				. ' ' . sprintf( _n( 'IP addresses are kept for %d day and then removed, while the country and city stay.', 'IP addresses are kept for %d days and then removed, while the country and city stay.', $days, 'evo-support' ), $days )
			: __( 'To help the team answer, this site keeps what your browser tells it when you chat, and while you browse where we show the team who is on the site: the country and city your IP address is in, your device, browser and system, your language and time zone, the page you came from, and the pages you see here. Your country and city are found on this site, never asked of another service, and your IP address is not kept.', 'evo-support' );
		$visits     = Evo_Support_Browsing::keep_days();
		$addresses .= ' ' . ( $visits > 0
			/* translators: %d: how many days visits are kept */
			? sprintf( _n( 'The pages you see and where you came from are kept for %d day and then removed.', 'The pages you see and where you came from are kept for %d days and then removed.', $visits, 'evo-support' ), $visits )
			: __( 'The pages you see and where you came from are kept until we remove them, or until you ask us to.', 'evo-support' ) );

		$paragraphs = array(
			__( 'When you chat with us, this site keeps the conversation: your messages, the files and pictures you send, our replies, and the rating you give. It keeps the name and email address you give, so that the team can answer you by email after you leave the site.', 'evo-support' ),
			__( 'If you are not signed in, the name and email address you give are kept once for every WordPlus plugin on this site, your email address encrypted, so another of them, such as a messenger or a booking form, knows you by them and does not ask you again. A request for your data or to erase it covers them in every plugin at once.', 'evo-support' ),
			$addresses . ' ' . __( 'Where we ask for it in our cookie banner, nothing of your browsing is kept until you agree.', 'evo-support' ),
			__( 'If you shop with us, the team sees your cart and your orders beside the chat.', 'evo-support' ) . ' ' . self::storage_text(),
			sprintf(
				/* translators: 1, 2, 3: links to the privacy policies of OpenAI, Anthropic and Google */
				__( 'When our assistant answers, your messages and what this site knows that helps answer them, such as our articles and your order when you ask about it, are sent to the AI provider we chose, %1$s, %2$s or %3$s, which writes the answer. Its own privacy policy applies.', 'evo-support' ),
				'<a href="https://openai.com/policies/privacy-policy">OpenAI</a>',
				'<a href="https://www.anthropic.com/legal/privacy">Anthropic</a>',
				'<a href="https://policies.google.com/privacy">Google</a>'
			),
			Evo_Support_AI_Endpoints::privacy(),
			__( 'When you write to one of our support addresses, or send one of our forms, our assistant may answer first by email. What you wrote is then sent to the same AI provider, which writes the reply. A person from our team reads every such request and answers anything more.', 'evo-support' ),
			__( 'MCP servers you add. An administrator may connect the AI assistants to MCP servers, services of their choice such as a booking system. When an assistant calls a tool of such a server, the plugin sends that server what the tool needs: the values the assistant chose from the chat, which may hold what a visitor wrote, and any value an administrator set the site to fill, such as the email of a signed-in visitor. Nothing is sent to a server that no administrator added. Each server is a service of its own operator, under its own terms and privacy policy.', 'evo-support' ),
			...( Evo_Support_Cloud::active() ? array( __( 'Where we use WordPlus Cloud, it carries the chat, calls and screen sharing between you and the team live, sealed so that it cannot read them, and keeps none of it. The pages you see, your IP address and emails never go through it.', 'evo-support' ) ) : array() ),
			...( Evo_Support_Cloud::push() ? array( __( 'To tell our team of a chat while they are away from it, your name and your first words go through WordPlus Cloud to the push service of their browser or phone (Apple, Google or their browser maker), which shows them on their device and keeps nothing once delivered.', 'evo-support' ) ) : array() ),
			__( 'A member of our team may connect an AI agent or app, such as Claude or ChatGPT, which then reads and answers chats as that member and does only what they allowed. What it reads goes to the provider of that app, under its own privacy policy.', 'evo-support' ),
			__( 'Our chat also shows on other websites of ours. There it is this site that keeps the chat: what you write and send there, and what your browser tells it there, come to this site and its team as they do here, and that website itself keeps none of it. Your browser keeps the key of your chat in the storage of that website. Where you are signed in on that website, its page may tell the chat your name and email address, signed by that website, so that the team knows it is you.', 'evo-support' ),
			__( 'Emails between you and the team are sent and received by this site, through our own mail.', 'evo-support' ),
			sprintf(
				/* translators: %d: how many days an email held as spam is kept */
				_n( 'When you email our support address, this site reads it from our own mailbox and keeps it as a request: your address and name, the subject, your words and the files you attach, and the addresses you also sent it to, who get our answers too. An email held as spam is kept for %d day for our team to look at, then removed. Nothing of it is sent to another service to check it.', 'When you email our support address, this site reads it from our own mailbox and keeps it as a request: your address and name, the subject, your words and the files you attach, and the addresses you also sent it to, who get our answers too. An email held as spam is kept for %d days for our team to look at, then removed. Nothing of it is sent to another service to check it.', Evo_Support_Held_Mail::days(), 'evo-support' ),
				Evo_Support_Held_Mail::days()
			),
			__( 'When your question needs more time it becomes a request, with a number, kept with its whole conversation. We email you when there is news, and may remind you once if we wait for your answer and tell you when it is solved. On our site you can see your requests when signed in, or with a link we send to your email address, which works for one hour.', 'evo-support' ),
			sprintf(
				/* translators: %d: how many days a form sending held as spam is kept */
				_n( 'When you send one of our forms, this site keeps your answers, the files you add and when you agreed to its words, with the request it opens, and emails you a copy where the form says so. It counts the sendings from your IP address for an hour, to stop spam, and keeps nothing else of it. A sending that looks like spam opens no request: it is kept with its files for %d day for our team to look at, then removed.', 'When you send one of our forms, this site keeps your answers, the files you add and when you agreed to its words, with the request it opens, and emails you a copy where the form says so. It counts the sendings from your IP address for an hour, to stop spam, and keeps nothing else of it. A sending that looks like spam opens no request: it is kept with its files for %d days for our team to look at, then removed.', Evo_Support_Held_Mail::days(), 'evo-support' ),
				Evo_Support_Held_Mail::days()
			),
		);

		$paragraphs = array_merge( $paragraphs, Evo_Support_Mail_Status::privacy() );

		if ( class_exists( 'Evo_Support_Knowledge_Search' ) && ! empty( Evo_Support_Knowledge_Search::sources() ) ) {
			$paragraphs[] = __( 'Our assistant may search other websites we chose, such as our documentation, when it answers you. It sends them a few words it chose from your question, never your name, your email address or the conversation, and nothing of what they answer is kept but with the answer it gave you. Where we let you search such a website in the Help tab of the chat, the words you type there are sent to it. Each website is run by its own operator, under its own terms and privacy policy.', 'evo-support' );
		}

		if ( ! empty( Evo_Support_Forms::before_more() ) ) {
			$paragraphs[] = __( 'What you answer before a chat starts is kept with the chat, and for a day at most until you write in it.', 'evo-support' );
		}

		$service = class_exists( 'Evo_Support_Form_Send' ) ? Evo_Support_Form_Send::captcha_service() : null;
		if ( $service ) {
			$paragraphs[] = sprintf(
				/* translators: 1: a captcha provider, such as Cloudflare Turnstile, 2: a link to its privacy policy */
				__( 'Before a form of ours is sent, %1$s checks that a person sends it, with what your browser tells it and your IP address. Its own %2$s applies.', 'evo-support' ),
				esc_html( $service['name'] ),
				'<a href="' . esc_url( $service['url'] ) . '">' . esc_html__( 'privacy policy', 'evo-support' ) . '</a>'
			);
		}

		$avatars = (string) wp_parse_url( Evo_Support_Websites_Rest::avatar_origin(), PHP_URL_HOST );
		if ( '' !== $avatars ) {
			$paragraphs[] = sprintf(
				/* translators: %s: the host the photos load from, such as the one of Gravatar */
				__( 'The photos of the team that are not kept on this site load from %s, which sees your IP address as your browser loads them.', 'evo-support' ),
				esc_html( $avatars )
			);
		}

		array_push(
			$paragraphs,
			__( 'If our team blocks a visitor for abuse, this site keeps what the block goes by (their browser, their account, and when the team chose it their email address, and their IP address for 7 days) with the reason, and keeps what they send for a limited time so that an administrator can read it, then removes it.', 'evo-support' ),
			__( 'To stop spam, this site counts for a short time how many chats, messages and forms come from each visitor, IP address and email address, under a code made from them and never the address itself. When someone goes over these limits or is blocked, it notes that under their visitor number or account, with no words and no address, for 30 days.', 'evo-support' ),
			__( 'You can ask us for a copy of what we keep about you, which we export for you, or to erase it. We find it by your email address, and by your account when you have one.', 'evo-support' ),
		);

		$html  = '<p class="privacy-policy-tutorial">' . esc_html__( 'Evo Support keeps the chats of your visitors on this site. Change this text to say what your site does: which of its settings are on, how long you keep chats and their files, and which AI provider and services you use.', 'evo-support' ) . '</p>';
		$html .= '<strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'evo-support' ) . '</strong> ';
		foreach ( array_filter( $paragraphs, 'strlen' ) as $paragraph ) {
			$html .= '<p>' . $paragraph . '</p>';
		}

		return $html;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Privacy', 'init' ) );
