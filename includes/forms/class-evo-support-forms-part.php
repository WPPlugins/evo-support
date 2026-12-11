<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Forms_Part {

	const OWNER = 'wordplus-support';

	const COPY_JOB  = 'evo_support_forms_copy';
	const COPY_FROM = 'evo_support_forms_copied';
	const BATCH     = 200;

	const SEAL = 'form_entry';

	const ORPHANS = 'evo_support_form_orphans';

	const KINDS = array(
		'line'   => 'text',
		'choice' => 'one',
	);

	public static function init(): void {
		add_filter( 'wordplus_forms_owners', array( __CLASS__, 'owner' ) );
		add_filter( 'wordplus_forms_templates', array( __CLASS__, 'without_copy' ), 10, 2 );
		add_action( self::COPY_JOB, array( __CLASS__, 'copy_old' ) );
		add_action( 'admin_init', array( __CLASS__, 'resume_copy' ) );
		add_action( 'wordplus_forms_released', array( __CLASS__, 'released' ), 10, 3 );
		add_action( 'wordplus_forms_erase', array( __CLASS__, 'erased' ) );
		add_action( 'evo_support_conversation_erased', array( __CLASS__, 'erase_conversation' ) );
		add_action( 'evo_support_daily', array( __CLASS__, 'forget_orphans' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	public static function erase_conversation( $id ): void {
		$part = self::part();
		if ( ! $part || (int) $id <= 0 || ! $part->entries()->exists() ) {
			return;
		}

		do {
			$entries = (array) ( $part->entries()->search(
				array(
					'owner'       => self::OWNER,
					'state'       => 'any',
					'object_type' => 'ticket',
					'object_id'   => (int) $id,
					'per_page'    => self::BATCH,
				)
			)['entries'] ?? array() );
			foreach ( $entries as $entry ) {
				do_action( 'wordplus_forms_erase', $entry );
			}
			$gone = $entries ? (int) $part->entries()->delete( array_column( $entries, 'id' ) ) : 0;
		} while ( self::BATCH === count( $entries ) && $gone > 0 );
	}

	public static function forget_orphans( $for = null ): void {
		global $wpdb;

		$part = self::part();
		if ( get_option( self::ORPHANS ) || ! $part || ! $part->entries()->exists() || (int) get_option( Evo_Support_Install::OPTION, 0 ) < 1 ) {
			return;
		}

		$conversations = Evo_Support_Schema::table( 'conversations' );
		$last          = false;
		Evo_Support_Schema::in_slices(
			static function ( int $slice ) use ( $wpdb, $part, $conversations, &$last ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT e.id FROM %i e LEFT JOIN %i c ON c.id = e.object_id WHERE e.owner = %s AND e.object_type = 'ticket' AND e.object_id > 0 AND c.id IS NULL ORDER BY e.id LIMIT %d", $wpdb->wordplus_form_entries, $conversations, self::OWNER, $slice ) ) );
				$last = '' === $wpdb->last_error && count( $ids ) < $slice;

				return $ids ? (int) $part->entries()->delete( $ids ) : 0;
			},
			is_numeric( $for ) ? (float) $for : null
		);

		if ( $last ) {
			update_option( self::ORPHANS, time(), false );
		}
	}

	public static function without_copy( $templates, $owner ): array {
		$templates = is_array( $templates ) ? $templates : array();
		if ( self::OWNER !== (string) $owner ) {
			return $templates;
		}

		foreach ( $templates as $i => $template ) {
			if ( is_array( $template ) && is_array( $template['form'] ?? null ) ) {
				$emails = is_array( $template['form']['emails'] ?? null ) ? $template['form']['emails'] : array();
				$copy   = is_array( $emails['copy'] ?? null ) ? $emails['copy'] : array();

				$templates[ $i ]['form']['emails'] = array( 'copy' => array( 'on' => false ) + $copy ) + $emails;
			}
		}

		return $templates;
	}

	public static function copies_off( $part = null ): int {
		$part = is_object( $part ) ? $part : self::part();
		if ( ! $part ) {
			return 0;
		}

		$off = 0;
		foreach ( (array) $part->all( self::OWNER ) as $form ) {
			if ( is_array( $form ) && ! empty( $form['emails']['copy']['on'] ) ) {
				$form['emails']['copy']['on'] = false;
				if ( $part->put( self::OWNER, $form ) ) {
					++$off;
				}
			}
		}

		return $off;
	}

	public static function erased( $entry ): void {
		if ( is_array( $entry ) && self::OWNER === (string) ( $entry['owner'] ?? '' ) && (int) ( $entry['id'] ?? 0 ) > 0 ) {
			Evo_Support_Files::forget_entry( (int) $entry['id'] );
		}
	}

	public static function uninstall( $part = null ): void {
		wp_clear_scheduled_hook( self::COPY_JOB );
		delete_option( self::COPY_FROM );
		delete_option( self::ORPHANS );

		$part = is_object( $part ) ? $part : self::part();
		if ( ! $part ) {
			$part = self::own_part();
		}

		if ( $part && method_exists( $part, 'forget_owner' ) ) {
			$part->forget_owner( self::OWNER );
		}
	}

	public static function own_part() {
		if ( ! is_readable( EVO_SUPPORT_DIR . 'vendor/sdk/src/class-forms.php' ) ) {
			return null;
		}

		require_once EVO_SUPPORT_DIR . 'vendor/sdk/src/class-sdk.php';
		require_once EVO_SUPPORT_DIR . 'vendor/sdk/src/class-forms.php';

		return class_exists( 'WordPlus_SDK_Forms' ) ? new WordPlus_SDK_Forms() : null;
	}

	public static function released( $entry, $form, $answers ): void {
		$part = self::part();
		if ( ! $part || ! is_array( $entry ) || self::OWNER !== (string) ( $entry['owner'] ?? '' ) ) {
			return;
		}

		$conversation = (int) ( $entry['object_id'] ?? 0 );
		if ( $conversation > 0 ) {
			$row = Evo_Support_Conversations::find( $conversation );
			if ( $row && 'held' === (string) $row['status'] ) {
				Evo_Support_Conversations::release( $row );
			}
			return;
		}

		$form   = Evo_Support_Forms::get( (string) ( $entry['form'] ?? '' ) );
		$opened = ! $form ? 0 : Evo_Support_Form_Send::open_released(
			$form,
			is_array( $answers ) ? $answers : array(),
			(int) ( $entry['visitor_id'] ?? 0 ),
			array(
				'url'   => (string) ( $entry['page_url'] ?? '' ),
				'title' => (string) ( $entry['page_title'] ?? '' ),
			),
			(int) $entry['id']
		);
		if ( $opened > 0 ) {
			$part->entries()->link( (int) $entry['id'], 'ticket', $opened );
			return;
		}

		$part->entries()->update(
			(int) $entry['id'],
			array(
				'state'      => 'held',
				'expires_at' => time() + 30 * DAY_IN_SECONDS,
			)
		);
	}

	public static function resume_copy(): void {
		if ( false !== get_option( self::COPY_FROM, false ) && ! wp_next_scheduled( self::COPY_JOB ) ) {
			wp_schedule_single_event( time() + 60, self::COPY_JOB );
		}
	}

	public static function part() {
		return function_exists( 'wordplus_forms' ) ? wordplus_forms() : null;
	}

	public static function owner( $owners ): array {
		$owners = is_array( $owners ) ? $owners : array();

		$owners[ self::OWNER ] = array(
			'name'   => __( 'Evo Support', 'evo-support' ),
			'can'    => static function (): bool {
				return current_user_can( Evo_Support_Team::MANAGE );
			},
			'seal'   => array( __CLASS__, 'seal' ),
			'open'   => array( __CLASS__, 'open' ),
			'tokens' => array( __CLASS__, 'tokens' ),
			'kinds'     => array_keys( array_diff_key( Evo_Support_Forms::kinds(), array_flip( Evo_Support_Forms::KINDS ) ) ),
			'templates' => self::templates(),
		);

		return $owners;
	}

	public static function templates(): array {
		if ( ! array_key_exists( 'order', Evo_Support_Integrations::fields() ) ) {
			return array();
		}

		$what = array(
			'damaged' => __( 'Arrived damaged', 'evo-support' ),
			'missing' => __( 'Something is missing', 'evo-support' ),
			'wrong'   => __( 'Wrong item', 'evo-support' ),
			'late'    => __( 'It is late', 'evo-support' ),
			'other'   => __( 'Something else', 'evo-support' ),
		);
		$options = static function ( array $labels ): array {
			$out = array();
			foreach ( $labels as $value => $label ) {
				$out[] = array(
					'value' => $value,
					'label' => $label,
				);
			}
			return $out;
		};
		$is      = static function ( string $field, string $value ): array {
			return array(
				'all' => array(
					array(
						'field' => $field,
						'test'  => 'is',
						'value' => $value,
					),
				),
			);
		};

		return array(
			array(
				'key'   => 'order-problem',
				'name'  => __( 'Order problem', 'evo-support' ),
				'hint'  => __( 'The order from WooCommerce, what went wrong, photos, refund or replacement', 'evo-support' ),
				'needs' => 'woocommerce',
				'form'  => array(
					'name'    => __( 'Order problem', 'evo-support' ),
					'fields'  => array(
						array(
							'id'   => 'your-order',
							'kind' => 'page',
							'name' => __( 'Your order', 'evo-support' ),
						),
						array(
							'id'   => 'intro',
							'kind' => 'textblock',
							'text' => __( 'Tell us what happened and we sort it out, usually the same day.', 'evo-support' ),
						),
						array(
							'id'       => 'name',
							'kind'     => 'name',
							'label'    => __( 'Your name', 'evo-support' ),
							'required' => true,
							'parts'    => 2,
							'default'  => array(
								'from'  => 'user',
								'value' => 'name',
							),
						),
						array(
							'id'       => 'email',
							'kind'     => 'email',
							'label'    => __( 'Your email', 'evo-support' ),
							'required' => true,
							'help'     => __( 'Where the answer goes.', 'evo-support' ),
							'default'  => array(
								'from'  => 'user',
								'value' => 'email',
							),
						),
						array(
							'id'       => 'what',
							'kind'     => 'one',
							'label'    => __( 'What went wrong', 'evo-support' ),
							'required' => true,
							'shown'    => 'buttons',
							'options'  => $options( $what ),
							'side'     => true,
						),
						array(
							'id'       => 'order',
							'kind'     => 'order',
							'label'    => __( 'Which order', 'evo-support' ),
							'required' => true,
						),
						array(
							'id'   => 'happened',
							'kind' => 'page',
							'name' => __( 'What happened', 'evo-support' ),
							'next' => array(
								array(
									'when' => $is( 'what', 'late' ),
									'to'   => 'reach-you',
								),
							),
						),
						array(
							'id'       => 'story',
							'kind'     => 'paragraph',
							'label'    => __( 'Tell us about it', 'evo-support' ),
							'required' => true,
						),
						array(
							'id'     => 'photos',
							'kind'   => 'files',
							'label'  => __( 'Photos of the damage', 'evo-support' ),
							'checks' => array(
								'most'  => 5,
								'types' => array( 'pictures' ),
							),
							'show'   => $is( 'what', 'damaged' ),
						),
						array(
							'id'      => 'wish',
							'kind'    => 'one',
							'label'   => __( 'What would you like', 'evo-support' ),
							'shown'   => 'list',
							'options' => $options(
								array(
									'replacement' => __( 'A replacement', 'evo-support' ),
									'refund'      => __( 'A refund to my card', 'evo-support' ),
								)
							),
							'side'    => true,
						),
						array(
							'id'   => 'reach-you',
							'kind' => 'page',
							'name' => __( 'How to reach you', 'evo-support' ),
						),
						array(
							'id'    => 'phone',
							'kind'  => 'phone',
							'label' => __( 'A phone number', 'evo-support' ),
							'help'  => __( 'Only if you would like a call', 'evo-support' ),
						),
						array(
							'id'       => 'consent',
							'kind'     => 'consent',
							'label'    => __( 'Privacy', 'evo-support' ),
							'required' => true,
							'text'     => Evo_Support_Forms::default_consent(),
						),
					),
					'becomes' => array(
						'as'      => 'ticket',
						'subject' => 'choice',
						'tags'    => array( __( 'Order', 'evo-support' ) ),
					),
					'rules'   => array(
						array(
							'id'   => 'damaged-dear',
							'when' => array(
								'all' => array(
									array(
										'field' => 'what',
										'test'  => 'is',
										'value' => 'damaged',
									),
									array(
										'field' => 'order.total',
										'test'  => 'over',
										'value' => '50',
									),
								),
							),
							'set'  => array( 'priority' => 'urgent' ),
						),
						array(
							'id'   => 'refund',
							'when' => $is( 'wish', 'refund' ),
							'set'  => array( 'tags' => array( __( 'Refund', 'evo-support' ) ) ),
						),
						array(
							'id'   => 'late',
							'when' => $is( 'what', 'late' ),
							'set'  => array(
								'priority' => 'high',
								'tags'     => array( __( 'Late', 'evo-support' ) ),
							),
						),
					),
				),
			),
		);
	}

	public static function seal( string $json ): string {
		return Evo_Support_Stored::store( $json, Evo_Support_Stored::context( self::SEAL ) );
	}

	public static function open( string $stored ): ?string {
		$opened = Evo_Support_Stored::read_or_null( $stored, Evo_Support_Stored::context( self::SEAL ) );

		return is_string( $opened ) ? $opened : null;
	}

	public static function tokens( array $words ): array {
		$out = array();

		foreach ( array_slice( $words, 0, 500 ) as $word ) {
			$token = Evo_Support_Stored::lookup( 'entry', (string) $word );
			if ( '' !== $token ) {
				$out[] = substr( $token, 0, 16 );
			}
		}

		return $out;
	}

	public static function to_part( array $form ): array {
		$fields = array();

		foreach ( (array) ( $form['fields'] ?? array() ) as $field ) {
			$kind = (string) ( $field['kind'] ?? 'line' );
			$out  = array(
				'id'       => (string) ( $field['id'] ?? '' ),
				'kind'     => self::KINDS[ $kind ] ?? $kind,
				'label'    => (string) ( $field['label'] ?? '' ),
				'help'     => (string) ( $field['help'] ?? '' ),
				'required' => ! empty( $field['required'] ),
			);

			if ( ! empty( $field['options'] ) ) {
				$out['options'] = array_map(
					static function ( $option ): array {
						return array(
							'value' => (string) $option,
							'label' => (string) $option,
						);
					},
					(array) $field['options']
				);
			}
			if ( 'choice' === $kind ) {
				$out['shown'] = 'buttons';
			}
			if ( 'consent' === $kind ) {
				$out['text'] = (string) ( $field['text'] ?? '' );
			}
			if ( 'files' === $kind ) {
				$out['checks'] = array( 'most' => max( 1, (int) ( $field['most'] ?? 5 ) ) );
			}
			if ( 'name' === $kind || 'email' === $kind ) {
				$out['width']   = 'half';
				$out['default'] = array(
					'from'  => 'visitor',
					'value' => $kind,
				);
			}
			if ( is_array( $field['when'] ?? null ) && ! empty( $field['when']['field'] ) ) {
				$out['show'] = array(
					'all' => array(
						array(
							'field' => (string) $field['when']['field'],
							'test'  => 'is',
							'value' => (string) ( $field['when']['is'] ?? '' ),
						),
					),
				);
			}

			$fields[] = $out;
		}

		$becomes = 'before' === ( $form['opens'] ?? '' ) ? 'chat' : ( 'chat' === ( $form['opens'] ?? '' ) ? 'chat' : 'ticket' );

		return array(
			'key'     => (string) $form['key'],
			'name'    => (string) ( $form['name'] ?? '' ),
			'fields'  => $fields,
			'after'   => array(
				'shows'  => 'thanks',
				'thanks' => (string) ( $form['thanks'] ?? '' ),
			),
			'becomes' => array(
				'as'         => $becomes,
				'department' => (int) ( $form['department'] ?? 0 ),
				'priority'   => (string) ( $form['priority'] ?? 'normal' ),
				'assignee'   => (int) ( $form['assigned'] ?? 0 ),
				'subject'    => (string) ( $form['subject'] ?? 'choice' ),
			),
			'emails'  => array(
				'copy' => array( 'on' => ! empty( $form['copy'] ) ),
			),
			'spam'    => array(
				'captcha' => ! array_key_exists( 'captcha', $form ) || ! empty( $form['captcha'] ) ? 'site' : 'never',
			),
			'extras'  => (object) ( isset( $form['asked'] ) ? array( self::OWNER => array( 'asked' => (string) $form['asked'] ) ) : array() ),
		);
	}

	public static function before_to_part( array $before ): array {
		return self::to_part(
			array(
				'key'     => Evo_Support_Forms::BEFORE,
				'name'    => __( 'Before a chat', 'evo-support' ),
				'fields'  => (array) ( $before['fields'] ?? array() ),
				'opens'   => 'before',
				'copy'    => false,
				'captcha' => false,
				'asked'   => ! empty( $before['on'] ) ? 'always' : 'never',
			)
		);
	}

	public static function install(): void {
		$part = self::part();
		if ( $part ) {
			$part->entries()->install();
			$part->versions()->install();
		}
	}

	public static function move( bool $had_tables ): void {
		$part = self::part();
		if ( ! $part ) {
			return;
		}

		$part->reset();
		self::install();
		$forms   = Evo_Support_Forms::legacy();
		$forms[] = array( 'before' => true ) + Evo_Support_Forms::before_form();

		foreach ( $forms as $form ) {
			$shape = ! empty( $form['before'] ) ? self::before_to_part( $form ) : self::to_part( $form );
			if ( null === $part->get( self::OWNER, $shape['key'] ) ) {
				$part->put( self::OWNER, $shape );
			}
		}
		delete_option( Evo_Support_Forms::ASKED );

		if ( $had_tables && ! wp_next_scheduled( self::COPY_JOB ) ) {
			update_option( self::COPY_FROM, 0, false );
			wp_schedule_single_event( time() + 60, self::COPY_JOB );
		}
	}

	public static function copy_old(): int {
		global $wpdb;

		$part = self::part();
		if ( ! $part ) {
			return 0;
		}

		$messages      = Evo_Support_Schema::table( 'messages' );
		$conversations = Evo_Support_Schema::table( 'conversations' );
		$from          = (int) get_option( self::COPY_FROM, 0 );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT m.id, m.conversation, m.meta, m.created_at, c.source_key, c.visitor, c.status, c.page_url, c.page_title FROM %i m JOIN %i c ON c.id = m.conversation WHERE m.kind = 'form' AND m.id > %d ORDER BY m.id ASC LIMIT %d", $messages, $conversations, $from, self::BATCH ), ARRAY_A );
		$made = 0;
		$last = $from;

		foreach ( $rows as $row ) {
			$last = (int) $row['id'];
			$meta = Evo_Support_Stored::read_meta( 'form', (string) $row['meta'], (int) $row['conversation'] );
			$form = is_array( $meta['form'] ?? null ) ? $meta['form'] : null;
			$key  = (string) ( $form['key'] ?? $row['source_key'] );

			if ( ! $form || '' === $key || 0 < $part->entries()->search(
				array(
					'owner'       => self::OWNER,
					'state'       => 'any',
					'object_type' => 'ticket',
					'object_id'   => (int) $row['conversation'],
				)
			)['total'] ) {
				continue;
			}

			$defined = $part->get( self::OWNER, $key );
			$answers = self::answers_of_labels( $defined, (array) ( $form['fields'] ?? array() ) );
			if ( ! empty( $form['consent'] ) ) {
				$answers['consent'] = array(
					'agreed' => true,
					'words'  => (string) ( $form['consent']['text'] ?? '' ),
					'at'     => (int) floor( (int) ( $form['consent']['at'] ?? 0 ) / 1000 ),
				);
			}
			$visitor = (int) $row['visitor'] > 0 ? Evo_Support_Visitors::find( (int) $row['visitor'] ) : null;
			$entry   = $part->entries()->add(
				array(
					'owner'      => self::OWNER,
					'form'       => $defined ? $defined : array(
						'key'     => $key,
						'version' => 0,
						'fields'  => array(),
					),
					'answers'    => $answers,
					'state'      => 'held' === $row['status'] ? 'held' : 'sent',
					'email'      => $visitor ? (string) $visitor['email'] : '',
					'visitor_id' => (int) $row['visitor'],
					'page_url'   => (string) $row['page_url'],
					'page_title' => (string) ( $form['page'] ?? $row['page_title'] ),
					'created_at' => (int) strtotime( (string) $row['created_at'] . ' UTC' ),
					'expires_at' => 0,
				)
			);

			if ( $entry > 0 ) {
				$part->entries()->link( $entry, 'ticket', (int) $row['conversation'] );
				++$made;
			}
		}

		if ( count( $rows ) === self::BATCH ) {
			update_option( self::COPY_FROM, $last, false );
			wp_schedule_single_event( time() + 30, self::COPY_JOB );
		} else {
			delete_option( self::COPY_FROM );
		}

		return $made;
	}

	public static function answers_of_labels( ?array $form, array $shown ): array {
		$ids = array();
		foreach ( $form ? $form['fields'] : array() as $field ) {
			$ids[ strtolower( (string) $field['label'] ) ] = (string) $field['id'];
		}

		$out = array();
		foreach ( $shown as $answer ) {
			$label = (string) ( $answer['label'] ?? '' );
			$id    = $ids[ strtolower( $label ) ] ?? sanitize_key( str_replace( ' ', '-', $label ) );
			if ( '' !== $id ) {
				$out[ $id ] = (string) ( $answer['value'] ?? '' );
			}
		}

		return $out;
	}

	public static function follow_spam_days( int $days ): void {
		$part = self::part();
		if ( ! $part || $days <= 0 ) {
			return;
		}

		for ( $page = 1; $page <= 20; $page++ ) {
			$found = (array) ( $part->entries()->search(
				array(
					'owner'    => self::OWNER,
					'state'    => 'held',
					'per_page' => 500,
					'page'     => $page,
				)
			)['entries'] ?? array() );
			foreach ( $found as $entry ) {
				$until = (int) $entry['created_at'] + $days * DAY_IN_SECONDS;
				if ( (int) $entry['expires_at'] > 0 && (int) $entry['expires_at'] !== $until ) {
					$part->entries()->update( (int) $entry['id'], array( 'expires_at' => $until ) );
				}
			}
			if ( count( $found ) < 500 ) {
				return;
			}
		}
	}

	public static function record( array $form, array $checked, int $conversation, int $visitor, array $page, bool $held = false ): int {
		$part = self::part();
		if ( ! $part ) {
			return 0;
		}

		$answers = self::answers_of( $checked );
		$entry   = array(
			'owner'      => self::OWNER,
			'form'       => $form,
			'answers'    => $answers,
			'state'      => $held ? 'held' : 'sent',
			'email'      => (string) ( $checked['email'] ?? '' ),
			'user_id'    => get_current_user_id(),
			'visitor_id' => $visitor,
			'page_url'   => (string) ( $page['url'] ?? '' ),
			'page_title' => (string) ( $page['title'] ?? '' ),
		);
		if ( ! $held || $conversation > 0 ) {
			$entry['expires_at'] = 0;
		} else {
			$entry['expires_at'] = time() + Evo_Support_Held_Mail::days() * DAY_IN_SECONDS;
		}
		$entry = $part->entries()->add( $entry );

		if ( $entry > 0 && $conversation > 0 ) {
			$part->entries()->link( $entry, 'ticket', $conversation );
		}

		do_action( 'evo_support_form_entry', $entry, $conversation, $form );

		return $entry;
	}

	public static function route( array $form, array $checked ): array {
		$defined = $form;
		$becomes = (array) ( $defined['becomes'] ?? array() );
		$route   = array(
			'as'         => (string) ( $becomes['as'] ?? 'ticket' ),
			'department' => (int) ( $becomes['department'] ?? 0 ),
			'priority'   => (string) ( $becomes['priority'] ?? 'normal' ),
			'assignee'   => (int) ( $becomes['assignee'] ?? 0 ),
			'tags'       => Evo_Support_Tags::clean( (array) ( $becomes['tags'] ?? array() ) ),
			'rules'      => array(),
		);

		if ( ! class_exists( 'WordPlus_SDK_Forms_Rules' ) ) {
			return $route;
		}

		$answers = self::answers_of( $checked );
		foreach ( array_values( (array) ( $defined['rules'] ?? array() ) ) as $place => $rule ) {
			$when = (array) ( $rule['when'] ?? array() );
			$set  = (array) ( $rule['set'] ?? array() );
			if ( empty( $set ) || empty( WordPlus_SDK_Forms_Rules::tests_of( $when ) ) || ! WordPlus_SDK_Forms_Rules::evaluate( $when, $answers, $defined ) ) {
				continue;
			}

			foreach ( array( 'department', 'assignee' ) as $key ) {
				if ( isset( $set[ $key ] ) ) {
					$route[ $key ] = (int) $set[ $key ];
				}
			}
			if ( isset( $set['priority'] ) && in_array( $set['priority'], Evo_Support_Tickets::PRIORITIES, true ) ) {
				$route['priority'] = (string) $set['priority'];
			}
			if ( isset( $set['as'] ) && in_array( $set['as'], array( 'ticket', 'chat', 'note' ), true ) ) {
				$route['as'] = (string) $set['as'];
			}
			if ( ! empty( $set['tags'] ) ) {
				$route['tags'] = Evo_Support_Tags::clean( array_merge( $route['tags'], (array) $set['tags'] ) );
			}
			$route['rules'][] = array(
				'id'    => (string) ( $rule['id'] ?? '' ),
				'place' => $place + 1,
				'set'   => $set,
			);
		}

		if ( $route['department'] > 0 && ( ! class_exists( 'Evo_Support_Departments' ) || null === Evo_Support_Departments::get( $route['department'] ) ) ) {
			$route['department'] = 0;
		}
		if ( $route['assignee'] > 0 && ! Evo_Support_Team::is_member( $route['assignee'] ) ) {
			$route['assignee'] = 0;
		}

		return $route;
	}

	public static function routed( int $conversation, array $route ): void {
		if ( $conversation <= 0 ) {
			return;
		}

		if ( ! empty( $route['tags'] ) ) {
			Evo_Support_Tags::add( $conversation, $route['tags'] );
		}

		foreach ( (array) ( $route['rules'] ?? array() ) as $rule ) {
			Evo_Support_Messages::event(
				$conversation,
				'form_rule',
				array(
					'rule'  => (string) $rule['id'],
					'place' => (int) ( $rule['place'] ?? 0 ),
					'set'   => (array) $rule['set'],
				)
			);
		}
	}

	public static function tell( array $form, array $checked, array $conversation, array $shown ): int {
		$defined = $form;
		if ( empty( $defined['emails']['team'] ) || ! class_exists( 'WordPlus_SDK_Forms_Rules' ) ) {
			return 0;
		}

		$answers = self::answers_of( $checked );
		$sent    = 0;
		$site    = Evo_Support_Mail::site_name();
		$name    = (string) $defined['name'];
		$number  = (int) ( $conversation['number'] ?? 0 );
		/* translators: 1: the form's name, 2: the subject of the request */
		$subject = sprintf( _x( 'New from the form %1$s: %2$s', 'The subject of an email to an address a form tells', 'evo-support' ), $name, (string) ( $conversation['subject'] ?? '' ) );
		$seen    = array();

		foreach ( (array) $defined['emails']['team'] as $to ) {
			$address = sanitize_email( (string) ( $to['to'] ?? '' ) );
			$when    = $to['when'] ?? null;
			if ( ! is_email( $address ) || isset( $seen[ strtolower( $address ) ] ) || ( is_array( $when ) && ! empty( WordPlus_SDK_Forms_Rules::tests_of( $when ) ) && ! WordPlus_SDK_Forms_Rules::evaluate( $when, $answers, $defined ) ) ) {
				continue;
			}
			$seen[ strtolower( $address ) ] = true;

			$layout = Evo_Support_Email::render(
				array(
					array(
						'type' => 'brand',
						'site' => $site,
					),
					array(
						'type' => 'heading',
						'text' => $number > 0
							/* translators: 1: the request's number, 2: the form's name */
							? sprintf( __( 'Request %1$d came from the form %2$s', 'evo-support' ), $number, $name )
							/* translators: %s: the form's name */
							: sprintf( __( 'A sending of the form %s', 'evo-support' ), $name ),
					),
					array(
						'type'  => 'answers',
						'label' => __( 'What was sent', 'evo-support' ),
						'rows'  => $shown,
					),
					array(
						'type'  => 'button',
						'label' => __( 'Open it in the inbox', 'evo-support' ),
						'url'   => Evo_Support_Mail::inbox_url( (int) ( $conversation['id'] ?? 0 ) ),
						'color' => (string) Evo_Support_Settings::get( 'color' ),
					),
					array(
						'type' => 'footer',
						/* translators: 1: the site's name, 2: the form's name */
						'text' => sprintf( __( '%1$s. Sent to this address as the form %2$s asks, for each sending it fits.', 'evo-support' ), $site, $name ),
					),
				),
				$subject
			);
			$mail   = Evo_Support_Mail::send(
				array(
					'to'        => $address,
					'subject'   => $subject,
					'html'      => $layout['html'],
					'text'      => $layout['text'],
					'from_name' => $site,
					'automatic' => true,
				)
			);
			if ( $mail['sent'] ) {
				Evo_Support_Mail_Log::add( 'out', 'form', $mail['message_id'], (int) ( $conversation['id'] ?? 0 ), 0, $address );
				++$sent;
			}
		}

		return $sent;
	}

	public static function answers_of( array $checked ): array {
		if ( isset( $checked['sent'] ) && is_array( $checked['sent'] ) ) {
			$answers = $checked['sent'];
			foreach ( (array) ( $checked['answers'] ?? array() ) as $id => $answer ) {
				if ( 'files' === ( $answer['kind'] ?? '' ) ) {
					$answers[ $id ] = array_values( (array) ( $answer['names'] ?? array() ) );
				}
			}
			return $answers;
		}

		$answers = array();
		foreach ( (array) ( $checked['answers'] ?? array() ) as $id => $answer ) {
			switch ( $answer['kind'] ?? '' ) {
				case 'checkboxes':
					$answers[ $id ] = '' === (string) $answer['value'] ? array() : array_map( 'trim', explode( ',', (string) $answer['value'] ) );
					break;
				case 'files':
					$answers[ $id ] = array_values( (array) ( $answer['names'] ?? array() ) );
					break;
				case 'consent':
					$answers[ $id ] = array(
						'agreed' => '' !== (string) $answer['value'],
						'words'  => (string) ( $checked['consent']['text'] ?? '' ),
						'at'     => (int) floor( (int) ( $checked['consent']['at'] ?? time() * 1000 ) / 1000 ),
					);
					break;
				default:
					$answers[ $id ] = (string) $answer['value'];
			}
		}

		return $answers;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Forms_Part', 'init' ) );
