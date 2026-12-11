<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Ticket_Mail {

	public static function init(): void {
		add_action( 'evo_support_ticket_opened', array( __CLASS__, 'opened' ), 10, 2 );
		add_action( 'evo_support_conversation_moved', array( __CLASS__, 'moved' ), 30 );
	}

	public static function subject( array $conversation ): string {
		/* translators: %s: the subject of a request */
		return sprintf( _x( 'Re: %s', 'The subject of an email about a request', 'evo-support' ), (string) $conversation['subject'] );
	}

	private static function to_visitor( array $conversation, array $visitor, string $kind, callable $build ): bool {
		if ( '' === (string) $visitor['email'] || 'bounced' === $visitor['email_state'] || ! Evo_Support_Settings::get( 'emailVisitors' ) ) {
			return false;
		}

		$sent = Evo_Support_Mail::with_locale(
			Evo_Support_Mail::visitor_locale( $visitor ),
			static function () use ( $conversation, $visitor, $build, $kind ) {
				$email  = $build();
				$reply  = Evo_Support_Mail::reply_to( $conversation );
				$parent = Evo_Support_Mail_Log::parent( (int) $conversation['id'] );
				$layout = Evo_Support_Email::render( $email['blocks'], $email['subject'], true );

				return Evo_Support_Mail::send(
					array(
						'to'          => $visitor['email'],
						'subject'     => $email['subject'],
						'html'        => $layout['html'],
						'text'        => $layout['text'],
						'message_id'  => Evo_Support_Mail::new_id( (int) $conversation['id'] ),
						'from_name'   => (string) $email['from_name'],
						'from'        => Evo_Support_Mail_Test::from_address( $conversation ),
						'reply_to'    => $reply,
						'in_reply_to' => $parent,
						'references'  => $parent,
						'sender'      => Evo_Support_Mail::envelope( $reply ),
						'automatic'   => true,
						'conversation' => $conversation,
						'log'          => Evo_Support_Mail::log_as( $kind, (int) $conversation['id'], 0, (string) $visitor['email'] ),
					)
				);
			}
		);

		Evo_Support_Mail::logged( $sent, $kind, (int) $conversation['id'], 0, (string) $visitor['email'] );

		return $sent['sent'];
	}

	private static function from_name( array $conversation ): string {
		$site = Evo_Support_Mail::site_of( $conversation );
		if ( (int) $conversation['assigned'] <= 0 ) {
			return $site;
		}

		$member = Evo_Support_Mail::member_name( (int) $conversation['assigned'], $conversation );

		return Evo_Support_Mail::sender( $member, $site );
	}

	private static function member_of( array $conversation ): string {
		return (int) $conversation['assigned'] > 0 ? Evo_Support_Mail::member_name( (int) $conversation['assigned'], $conversation ) : '';
	}

	public static function told( array $conversation, array $visitor ): bool {
		if ( ! Evo_Support_Settings::get( 'emailTold' ) ) {
			return false;
		}

		return self::to_visitor(
			$conversation,
			$visitor,
			'told',
			static function () use ( $conversation, $visitor ) {
				$member = self::member_of( $conversation );
				$blocks = array(
					array(
						'type' => 'text',
						'text' => Evo_Support_Mail::greeting( $visitor ),
					),
					array(
						'type' => 'text',
						/* translators: %d: the request's number */
						'text' => sprintf( __( 'Your question is now request %d, so it is not lost when you leave the site. We email you here when there is news.', 'evo-support' ), (int) $conversation['number'] ),
					),
					Evo_Support_Letter::signature( $conversation, $member ),
					Evo_Support_Letter::line( $conversation, $member ),
				);
				$quote  = Evo_Support_Letter::quote( self::last_of( (int) $conversation['id'], 'visitor' ), $visitor, $conversation );
				if ( $quote ) {
					$blocks[] = $quote;
				}
				$blocks[] = Evo_Support_Letter::footer( $conversation );

				return array(
					'subject'   => Evo_Support_Letter::subject( $conversation ),
					'from_name' => self::from_name( $conversation ),
					'blocks'    => $blocks,
				);
			}
		);
	}

	public static function reminder( array $conversation, int $solves ): bool {
		$visitor = Evo_Support_Visitors::find( (int) $conversation['visitor'] );
		if ( ! $visitor ) {
			return false;
		}

		return self::to_visitor(
			$conversation,
			$visitor,
			'reminder',
			static function () use ( $conversation, $visitor, $solves ) {
				$number = (int) $conversation['number'];
				$member = self::member_of( $conversation );
				$words  = '' !== $member ? __( 'Just checking in on my question below.', 'evo-support' ) : __( 'Just checking in on our question below.', 'evo-support' );
				if ( $solves > 0 ) {
					$words .= ' ' . sprintf(
						/* translators: 1: a date, 2: the request's number */
						__( 'If we do not hear from you by %1$s, we mark request %2$d solved. Writing to us after that opens it again.', 'evo-support' ),
						(string) wp_date( 'l j F', $solves ),
						$number
					);
				}

				$blocks = array(
					array(
						'type' => 'text',
						'text' => Evo_Support_Mail::greeting( $visitor ),
					),
					array(
						'type' => 'text',
						'text' => $words,
					),
					Evo_Support_Letter::signature( $conversation, $member ),
					Evo_Support_Letter::line( $conversation, $member ),
				);
				$quote  = Evo_Support_Letter::quote( self::last_of( (int) $conversation['id'], 'team' ), $visitor, $conversation );
				if ( $quote ) {
					$blocks[] = $quote;
				}
				$blocks[] = Evo_Support_Letter::footer( $conversation );

				return array(
					'subject'   => Evo_Support_Letter::subject( $conversation ),
					'from_name' => self::from_name( $conversation ),
					'blocks'    => $blocks,
				);
			}
		);
	}

	public static function form_copy( array $conversation, array $form ): bool {
		$visitor = Evo_Support_Visitors::find( (int) $conversation['visitor'] );
		if ( ! $visitor ) {
			return false;
		}

		return self::to_visitor(
			$conversation,
			$visitor,
			'formcopy',
			static function () use ( $conversation, $visitor, $form ) {
				$number  = (int) $conversation['number'];
				$name    = (string) ( $form['name'] ?? '' );
				$first   = '' !== $visitor['name'] ? (string) preg_split( '/\s+/', trim( (string) $visitor['name'] ) )[0] : '';
				$subject = Evo_Support_Letter::subject( $conversation );
				$fill = static function ( string $text ) use ( $number, $first ): string {
					return str_replace( array( '{number}', '{first name}' ), array( (string) $number, $first ), $text );
				};
				if ( '' !== trim( (string) ( $form['subject'] ?? '' ) ) ) {
					$subject = $fill( (string) $form['subject'] );
				}
				$answers = array(
					'type'   => 'answers',
					'quoted' => true,
					/* translators: %s: the form's name */
					'label'  => sprintf( __( 'You sent the form %s:', 'evo-support' ), $name ),
					'rows'   => (array) ( $form['fields'] ?? array() ),
				);
				$words   = array(
					array(
						'type' => 'text',
						'text' => Evo_Support_Mail::greeting( $visitor ),
					),
					array(
						'type' => 'text',
						/* translators: 1: the request's number, 2: when the answer comes, as "We answer within a working day, by email and in the chat on our site." */
						'text' => sprintf( __( 'Thanks, your request %1$d is with the team. %2$s', 'evo-support' ), $number, self::answer_line( (int) $conversation['priority'], (int) ( $conversation['department'] ?? 0 ) ) ),
					),
				);
				$placed  = false;
				if ( '' !== trim( (string) ( $form['text'] ?? '' ) ) ) {
					$parts = explode( '{all answers}', $fill( (string) $form['text'] ), 2 );
					$words = array();
					if ( '' !== trim( $parts[0] ) ) {
						$words[] = array(
							'type' => 'text',
							'text' => trim( $parts[0] ),
						);
					}
					if ( isset( $parts[1] ) ) {
						$words[] = $answers;
						$placed  = true;
						if ( '' !== trim( $parts[1] ) ) {
							$words[] = array(
								'type' => 'text',
								'text' => trim( $parts[1] ),
							);
						}
					}
				}

				$blocks = array_merge(
					$words,
					array(
						Evo_Support_Letter::signature( $conversation ),
						Evo_Support_Letter::line( $conversation, '', __( 'Reply to this email to add something', 'evo-support' ) ),
					)
				);
				if ( ! $placed ) {
					$blocks[] = $answers;
				}
				$blocks[] = array(
					'type' => 'footer',
					/* translators: 1: the site's name, 2: its address without https://, 3: the form's name */
					'text' => sprintf( _x( '%1$s · %2$s. You get this email once, because you sent the form %3$s. It is not a newsletter.', 'The footer of an email to a visitor', 'evo-support' ), Evo_Support_Mail::site_of( $conversation ), Evo_Support_Mail::host(), $name ),
				);

				return array(
					'subject'   => $subject,
					'from_name' => Evo_Support_Mail::site_of( $conversation ),
					'blocks'    => $blocks,
				);
			}
		);
	}

	public static function requests_link( string $email, string $url ): bool {
		$site  = Evo_Support_Mail::site_name();
		$color = (string) Evo_Support_Settings::get( 'color' );
		/* translators: %s: the site's name */
		$subject = sprintf( _x( 'Your requests at %s', 'The subject of an email to a visitor', 'evo-support' ), $site );
		$layout  = Evo_Support_Email::render(
			array(
				array(
					'type' => 'text',
					'text' => _x( 'Hi,', 'The greeting of an email to a visitor who gave no name', 'evo-support' ),
				),
				array(
					'type' => 'text',
					'text' => __( 'Here is the link that opens all your requests. It works for one hour, on this device or any other.', 'evo-support' ),
				),
				array(
					'type'  => 'button',
					'label' => __( 'See your requests', 'evo-support' ),
					'url'   => $url,
					'color' => $color,
				),
				array(
					'type'  => 'signature',
					'lines' => array( $site ),
				),
				array(
					'type' => 'footer',
					/* translators: 1: the site's name, 2: its address without https:// */
					'text' => sprintf( _x( '%1$s · %2$s. You get this email because someone asked for this link with your address. If it was not you, nothing happens.', 'The footer of an email to a visitor', 'evo-support' ), $site, Evo_Support_Mail::host() ),
				),
			),
			$subject,
			true
		);

		$sent = Evo_Support_Mail::send(
			array(
				'to'        => $email,
				'subject'   => $subject,
				'html'      => $layout['html'],
				'text'      => $layout['text'],
				'from_name' => $site,
				'automatic' => true,
			)
		);

		if ( $sent['sent'] ) {
			Evo_Support_Mail_Log::add( 'out', 'link', $sent['message_id'], 0, 0, $email );
		}

		return $sent['sent'];
	}

	public static function answer_line( int $priority, int $department = 0 ): string {
		if ( Evo_Support_Scope::get( 'dueOn', $department ) ) {
			$within = self::within( $priority, $department );
			if ( '' !== $within ) {
				/* translators: %s: a time, such as a working day */
				return sprintf( __( 'We answer within %s, by email and in the chat on our site.', 'evo-support' ), $within );
			}
		}

		return __( 'We answer by email and in the chat on our site.', 'evo-support' );
	}

	public static function within( int $priority, int $department = 0 ): string {
		$keys = array( 'dueNormal', 'dueHigh', 'dueUrgent' );
		$time = (string) Evo_Support_Scope::get( $keys[ $priority ] ?? 'dueNormal', $department );
		if ( ! preg_match( '/^(\d+)([dh])$/', $time, $m ) ) {
			return '';
		}

		$amount = (int) $m[1];

		return 'd' === $m[2]
			/* translators: %d: a number of working days */
			? ( 1 === $amount ? __( 'a working day', 'evo-support' ) : sprintf( _n( '%d working day', '%d working days', $amount, 'evo-support' ), $amount ) )
			/* translators: %d: a number of hours */
			: sprintf( _n( '%d hour', '%d hours', $amount, 'evo-support' ), $amount );
	}

	public static function got_email( array $conversation, array $visitor, callable $words ): bool {
		return self::to_visitor(
			$conversation,
			$visitor,
			'ack',
			static function () use ( $conversation, $visitor, $words ) {
				$blocks = array(
					array(
						'type' => 'text',
						'text' => (string) $words(),
					),
					Evo_Support_Letter::signature( $conversation ),
					Evo_Support_Letter::line( $conversation ),
				);
				$quote  = Evo_Support_Letter::quote( self::last_of( (int) $conversation['id'], 'visitor' ), $visitor, $conversation );
				if ( $quote ) {
					$blocks[] = $quote;
				}
				$blocks[] = Evo_Support_Letter::footer( $conversation );

				return array(
					'subject'   => self::subject( $conversation ),
					'from_name' => Evo_Support_Mail::site_of( $conversation ),
					'blocks'    => $blocks,
				);
			}
		);
	}

	public static function disclosure_words(): string {
		/* translators: keep {assistant} and {website} as they are: the site fills them in */
		return __( 'This reply was written by {assistant}, the AI assistant of {website}, from our help articles. Reply to this email and a person from the team answers.', 'evo-support' );
	}

	public static function fast_reply( array $conversation, array $visitor, array $bot, string $text, array $sources, array $links ): bool {
		return self::to_visitor(
			$conversation,
			$visitor,
			'ai',
			static function () use ( $conversation, $visitor, $bot, $text, $sources, $links ) {
				$number   = (int) $conversation['number'];
				$color    = Evo_Support_Mail::color_of( $conversation );
				$disclose = (array) ( $bot['disclose'] ?? array() );
				$words    = '' !== trim( (string) ( $disclose['words'] ?? '' ) ) ? (string) $disclose['words'] : self::disclosure_words();
				$line     = array(
					'type'  => 'note',
					'label' => _x( 'AI', 'The mark of a reply written by an AI assistant', 'evo-support' ),
					'text'  => strtr(
						$words,
						array(
							'{assistant}' => (string) ( $bot['name'] ?? '' ),
							'{website}'   => Evo_Support_Mail::site_of( $conversation ),
						)
					),
				);
				$on       = ! array_key_exists( 'on', $disclose ) || ! empty( $disclose['on'] );
				$top      = 'bottom' !== (string) ( $disclose['place'] ?? 'top' );

				$blocks = array();
				if ( $on && $top ) {
					$blocks[] = $line;
				}
				$blocks[] = array(
					'type' => 'text',
					'text' => Evo_Support_Mail::greeting( $visitor ),
				);
				$blocks[] = array(
					'type' => 'text',
					'text' => $text,
				);

				$from = array();
				foreach ( $sources as $source ) {
					$label = trim( (string) ( $source['label'] ?? '' ) );
					if ( '' === $label ) {
						continue;
					}
					$url    = (string) ( $source['url'] ?? '' );
					$from[] = '' !== $url ? $label . ' (' . esc_url_raw( $url ) . ')' : $label;
				}
				if ( ! empty( $from ) ) {
					$blocks[] = array(
						'type'  => 'sent',
						'label' => _x( 'From', 'Above the sources of a reply written by an AI assistant', 'evo-support' ),
						'text'  => implode( "\n", $from ),
					);
				}

				$blocks[] = array(
					'type'  => 'choices',
					'items' => array(
						array(
							'label' => __( 'This answered my question', 'evo-support' ),
							'url'   => (string) ( $links['helped'] ?? '' ),
						),
						array(
							'label' => __( 'I need a person', 'evo-support' ),
							'url'   => (string) ( $links['person'] ?? '' ),
						),
					),
					'color' => $color,
				);
				$blocks[] = Evo_Support_Letter::signature( $conversation );

				$within   = Evo_Support_Settings::get( 'dueOn' ) ? self::within( (int) $conversation['priority'] ) : '';
				$blocks[] = array(
					'type'  => 'quiet',
					'text'  => '' !== $within
						/* translators: 1: the request's number, 2: a time, such as 4 hours */
						? sprintf( __( 'Request %1$d. If it did not answer your question, reply to this email and the team answers within %2$s.', 'evo-support' ), $number, $within )
						/* translators: %d: the request's number */
						: sprintf( __( 'Request %d. If it did not answer your question, reply to this email and the team answers.', 'evo-support' ), $number ),
					'label' => '',
					'url'   => '',
				);
				if ( $on && ! $top ) {
					$blocks[] = $line;
				}

				$form = 'form' === (string) $conversation['source'] && is_array( $links['form'] ?? null ) ? $links['form'] : null;
				if ( $form ) {
					$blocks[] = array(
						'type'   => 'answers',
						'quoted' => true,
						/* translators: %s: the form's name */
						'label'  => sprintf( __( 'You sent the form %s:', 'evo-support' ), (string) ( $form['name'] ?? '' ) ),
						'rows'   => (array) ( $form['fields'] ?? array() ),
					);
				} else {
					$quote = Evo_Support_Letter::quote( self::last_of( (int) $conversation['id'], 'visitor' ), $visitor, $conversation );
					if ( $quote ) {
						$blocks[] = $quote;
					}
				}
				$blocks[] = Evo_Support_Letter::footer( $conversation );

				return array(
					'subject'   => self::subject( $conversation ),
					'from_name' => Evo_Support_Mail::site_of( $conversation ),
					'blocks'    => $blocks,
				);
			}
		);
	}

	public static function opened( $row, $by ): void {
		$by       = (int) $by;
		$assigned = (int) $row['assigned'];

		if ( $by > 0 && ( 'team' !== $row['source'] || 0 === $assigned || $assigned === $by ) ) {
			return;
		}

		if ( $assigned > 0 ) {
			self::team_email( $row, 'new', self::members( array( $assigned ), 'ticketsMine', false ) );
			return;
		}

		$department = (int) ( $row['department'] ?? 0 );
		if ( Evo_Support_Settings::get( 'emailTeamOn' ) && 0 === count( Evo_Support_Departments::online( $department ) ) ) {
			self::team_email( $row, 'new', self::members( Evo_Support_Departments::members( $department ), 'ticketsNew', true ) );
		}
	}

	public static function moved( $id ): void {
		$row = Evo_Support_Conversations::find( (int) $id );
		if ( $row && Evo_Support_Tickets::is_ticket( $row ) && 'open' === $row['status'] ) {
			self::opened( $row, 0 );
		}
	}

	public static function given( int $id, int $user ): void {
		$row = Evo_Support_Conversations::find( $id );
		if ( $row ) {
			self::team_email( $row, 'given', self::members( array( $user ), 'ticketsMine', false ) );
			do_action( 'evo_support_ticket_told', $row, 'given', self::switched_on( array( $user ), 'ticketsMine' ) );
		}
	}

	public static function overdue( ?array $row ): bool {
		if ( ! $row ) {
			return false;
		}

		$assigned = (int) $row['assigned'];
		$who      = $assigned > 0 ? array( $assigned ) : array_map( 'intval', Evo_Support_Departments::members( (int) ( $row['department'] ?? 0 ) ) );

		do_action( 'evo_support_ticket_told', $row, 'overdue', self::switched_on( $who, 'ticketsOverdue' ) );

		return self::team_email( $row, 'overdue', self::members( $who, 'ticketsOverdue', 0 === $assigned ) );
	}

	private static function switched_on( array $members, string $switch ): array {
		return array_values(
			array_filter(
				$members,
				static function ( $member ) use ( $switch ) {
					return ! empty( Evo_Support_Team::profile( (int) $member )['notifications'][ $switch ] );
				}
			)
		);
	}

	private static function members( array $members, string $switch, bool $team ): array {
		$out = array();

		if ( $team ) {
			foreach ( explode( ',', (string) Evo_Support_Settings::get( 'teamAddress' ) ) as $address ) {
				$address = sanitize_email( trim( $address ) );
				if ( is_email( $address ) ) {
					$out[ strtolower( $address ) ] = $address;
				}
			}
		}

		foreach ( $members as $member ) {
			$profile = Evo_Support_Team::profile( (int) $member );
			$user    = get_userdata( (int) $member );
			if ( $user && ! empty( $profile['notifications'][ $switch ] ) && is_email( $user->user_email ) ) {
				$out[ strtolower( (string) $user->user_email ) ] = (string) $user->user_email;
			}
		}

		return array_values( $out );
	}

	private static function team_email( array $row, string $why, array $to ): bool {
		if ( empty( $to ) ) {
			return false;
		}

		$id       = (int) $row['id'];
		$number   = (int) $row['number'];
		$subject  = (string) $row['subject'];
		$site     = Evo_Support_Mail::site_name();
		$priority = (int) $row['priority'];
		$level    = array( '', __( 'High', 'evo-support' ), __( 'Urgent', 'evo-support' ) )[ $priority ] ?? '';
		$visitor  = Evo_Support_Visitors::find( (int) $row['visitor'] );
		$who      = $visitor ? Evo_Support_Visitors::name( $visitor ) : '';
		$last     = self::last_of( $id, 'visitor' );
		$due      = Evo_Support_Time::ms( $row['due_at'] ?? null );
		$form     = is_array( $last['meta']['form'] ?? null ) ? $last['meta']['form'] : array();

		if ( 'overdue' === $why ) {
			/* translators: 1: the ticket's number, 2: its subject */
			$title = sprintf( _x( 'Ticket %1$d is overdue: %2$s', 'The subject of an email to the team', 'evo-support' ), $number, $subject );
			/* translators: %d: the ticket's number */
			$heading = sprintf( __( 'Ticket %d is overdue', 'evo-support' ), $number );
		} elseif ( 'given' === $why ) {
			/* translators: 1: the ticket's number, 2: its subject */
			$title = sprintf( _x( 'Ticket %1$d was given to you: %2$s', 'The subject of an email to the team', 'evo-support' ), $number, $subject );
			/* translators: %d: the ticket's number */
			$heading = sprintf( __( 'Ticket %d was given to you', 'evo-support' ), $number );
		} else {
			$title = '' !== $level
				/* translators: 1: the ticket's number, 2: its priority, 3: its subject */
				? sprintf( _x( 'New ticket %1$d, %2$s: %3$s', 'The subject of an email to the team', 'evo-support' ), $number, $level, $subject )
				/* translators: 1: the ticket's number, 2: its subject */
				: sprintf( _x( 'New ticket %1$d: %2$s', 'The subject of an email to the team', 'evo-support' ), $number, $subject );
			$heading = self::new_heading( $row, $form );
		}

		$badges = array(
			array(
				/* translators: %d: the ticket's number */
				'text' => sprintf( _x( 'Ticket %d', 'A badge in an email to the team', 'evo-support' ), $number ),
			),
		);
		$badges = array_merge( $badges, Evo_Support_Mail::team_badges( $row, false ) );
		$came_to = Evo_Support_Addresses::for_team( $row );
		if ( $came_to && '' !== $came_to['to'] ) {
			$badges[] = array(
				/* translators: %s: the support address an email came to, its part before the @ for the site's own domain */
				'text' => sprintf( _x( 'To %s', 'A badge in an email to the team', 'evo-support' ), $came_to['toShort'] ),
			);
		}
		if ( '' !== $level ) {
			$badges[] = array(
				'text' => $level,
				'tone' => 'high',
			);
		}
		if ( $due > 0 ) {
			$badges[] = array(
				/* translators: %s: a time */
				'text' => sprintf( _x( 'Answer by %s', 'A badge in an email to the team', 'evo-support' ), Evo_Support_Mail::time( (string) $row['due_at'] ) ),
			);
		}
		if ( 1 === count( $to ) && (int) $row['assigned'] > 0 ) {
			$badges[] = array(
				'text' => _x( 'Given to you', 'A badge in an email to the team', 'evo-support' ),
			);
		}

		$blocks = array(
			array(
				'type'    => 'brand',
				'site'    => $site,
				'product' => true,
			),
			array(
				'type' => 'heading',
				'text' => $heading,
			),
			array(
				'type'  => 'badges',
				'items' => $badges,
			),
		);

		if ( $last ) {
			$page  = (string) ( $row['page_title'] ?? '' );
			$time  = Evo_Support_Mail::time( (string) $last['created_at'] );
			$label = '' !== $page
				/* translators: 1: the visitor's name, 2: a time, 3: the page they were on */
				? sprintf( _x( '%1$s wrote at %2$s, on %3$s', 'Above a message in the email to the team', 'evo-support' ), $who, $time, $page )
				/* translators: 1: the visitor's name, 2: a time */
				: sprintf( _x( '%1$s wrote at %2$s', 'Above a message in the email to the team', 'evo-support' ), $who, $time );

			if ( ! empty( $form['fields'] ) ) {
				$blocks[] = array(
					'type'  => 'answers',
					'label' => $label,
					'rows'  => (array) $form['fields'],
				);
			} elseif ( '' !== (string) $last['text'] ) {
				$blocks[] = array(
					'type'  => 'quote',
					'label' => $label,
					'text'  => (string) $last['text'],
				);
			}
		}

		$blocks[] = array(
			'type'  => 'button',
			'label' => __( 'Answer in the inbox', 'evo-support' ),
			'url'   => Evo_Support_Mail::inbox_url( $id ),
			'color' => Evo_Support_Email::ADMIN_ACCENT,
		);
		$blocks[] = array(
			'type' => 'footer',
			'text' => __( 'Which emails about tickets you get is yours to set in Evo Support, Your profile: new tickets, tickets given to you, and overdue ones.', 'evo-support' ),
		);

		$layout = Evo_Support_Email::render( $blocks, $title );
		$sent   = Evo_Support_Mail::send(
			array(
				'to'         => $to,
				'subject'    => $title,
				'html'       => $layout['html'],
				'text'       => $layout['text'],
				'message_id' => Evo_Support_Mail::new_id( $id ),
				'from_name'  => $site,
				'automatic'  => true,
			)
		);

		if ( $sent['sent'] ) {
			Evo_Support_Mail_Log::add( 'out', 'overdue' === $why ? 'overdue' : 'ticket', $sent['message_id'], $id, 0, implode( ',', $to ) );
		}

		return $sent['sent'];
	}

	private static function new_heading( array $row, array $form ): string {
		switch ( $row['source'] ) {
			case 'form':
				/* translators: %s: the form's name */
				return sprintf( __( 'A new ticket from the form %s', 'evo-support' ), (string) ( $form['name'] ?? '' ) );
			case 'email':
				return __( 'A new ticket from an email', 'evo-support' );
			case 'chat':
				return __( 'A new ticket from a chat nobody answered', 'evo-support' );
			default:
				return __( 'A new ticket', 'evo-support' );
		}
	}

	private static function last_of( int $id, string $side ): ?array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'messages' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$message = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE conversation = %d AND author_type = %s AND kind IN ('text','email','form') ORDER BY id DESC LIMIT 1", $table, $id, $side ) );

		return $message > 0 ? Evo_Support_Messages::find( $message ) : null;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Ticket_Mail', 'init' ) );
