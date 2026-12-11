<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Icons {

	const DEFAULT_ICON = 'chat';

	const ICONS = array(
		'chat'      => array(
			'group'  => 'chat',
			'shapes' => array(
				array( 'path', array( 'd' => 'M7.9 20A9 9 0 1 0 4 16.1L2 22Z' ) ),
			),
		),
		'message'   => array(
			'group'  => 'chat',
			'shapes' => array(
				array( 'path', array( 'd' => 'M22 17a2 2 0 0 1-2 2H6.828a2 2 0 0 0-1.414.586l-2.202 2.202A.71.71 0 0 1 2 21.286V5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2z' ) ),
			),
		),
		'messages'  => array(
			'group'  => 'chat',
			'shapes' => array(
				array( 'path', array( 'd' => 'M16 10a2 2 0 0 1-2 2H6.828a2 2 0 0 0-1.414.586l-2.202 2.202A.71.71 0 0 1 2 14.286V4a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z' ) ),
				array( 'path', array( 'd' => 'M20 9a2 2 0 0 1 2 2v10.286a.71.71 0 0 1-1.212.502l-2.202-2.202A2 2 0 0 0 17.172 19H10a2 2 0 0 1-2-2v-1' ) ),
			),
		),
		'typing'    => array(
			'group'  => 'chat',
			'shapes' => array(
				array( 'path', array( 'd' => 'M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719' ) ),
				array( 'path', array( 'd' => 'M8 12h.01' ) ),
				array( 'path', array( 'd' => 'M12 12h.01' ) ),
				array( 'path', array( 'd' => 'M16 12h.01' ) ),
			),
		),
		'text'      => array(
			'group'  => 'chat',
			'shapes' => array(
				array( 'path', array( 'd' => 'M22 17a2 2 0 0 1-2 2H6.828a2 2 0 0 0-1.414.586l-2.202 2.202A.71.71 0 0 1 2 21.286V5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2z' ) ),
				array( 'path', array( 'd' => 'M7 11h10' ) ),
				array( 'path', array( 'd' => 'M7 15h6' ) ),
				array( 'path', array( 'd' => 'M7 7h8' ) ),
			),
		),
		'question'  => array(
			'group'  => 'chat',
			'shapes' => array(
				array( 'path', array( 'd' => 'M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719' ) ),
				array( 'path', array( 'd' => 'M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3' ) ),
				array( 'path', array( 'd' => 'M12 17h.01' ) ),
			),
		),
		'kind'      => array(
			'group'  => 'chat',
			'shapes' => array(
				array( 'path', array( 'd' => 'M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719' ) ),
				array( 'path', array( 'd' => 'M7.828 13.07A3 3 0 0 1 12 8.764a3 3 0 0 1 5.004 2.224 3 3 0 0 1-.832 2.083l-3.447 3.62a1 1 0 0 1-1.45-.001z' ) ),
			),
		),
		'assistant' => array(
			'group'  => 'chat',
			'shapes' => array(
				array( 'path', array( 'd' => 'M12 6V2H8' ) ),
				array( 'path', array( 'd' => 'M15 11v2' ) ),
				array( 'path', array( 'd' => 'M2 12h2' ) ),
				array( 'path', array( 'd' => 'M20 12h2' ) ),
				array( 'path', array( 'd' => 'M20 16a2 2 0 0 1-2 2H8.828a2 2 0 0 0-1.414.586l-2.202 2.202A.71.71 0 0 1 4 20.286V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2z' ) ),
				array( 'path', array( 'd' => 'M9 11v2' ) ),
			),
		),
		'headset'   => array(
			'group'  => 'help',
			'shapes' => array(
				array( 'path', array( 'd' => 'M3 11h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5Zm0 0a9 9 0 1 1 18 0m0 0v5a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3Z' ) ),
				array( 'path', array( 'd' => 'M21 16v2a4 4 0 0 1-4 4h-5' ) ),
			),
		),
		'help'      => array(
			'group'  => 'help',
			'shapes' => array(
				array(
					'circle',
					array(
						'cx' => '12',
						'cy' => '12',
						'r'  => '10',
					),
				),
				array( 'path', array( 'd' => 'M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3' ) ),
				array( 'path', array( 'd' => 'M12 17h.01' ) ),
			),
		),
		'lifebuoy'  => array(
			'group'  => 'help',
			'shapes' => array(
				array(
					'circle',
					array(
						'cx' => '12',
						'cy' => '12',
						'r'  => '10',
					),
				),
				array( 'path', array( 'd' => 'm4.93 4.93 4.24 4.24' ) ),
				array( 'path', array( 'd' => 'm14.83 9.17 4.24-4.24' ) ),
				array( 'path', array( 'd' => 'm14.83 14.83 4.24 4.24' ) ),
				array( 'path', array( 'd' => 'm9.17 14.83-4.24 4.24' ) ),
				array(
					'circle',
					array(
						'cx' => '12',
						'cy' => '12',
						'r'  => '4',
					),
				),
			),
		),
		'info'      => array(
			'group'  => 'help',
			'shapes' => array(
				array(
					'circle',
					array(
						'cx' => '12',
						'cy' => '12',
						'r'  => '10',
					),
				),
				array( 'path', array( 'd' => 'M12 16v-4' ) ),
				array( 'path', array( 'd' => 'M12 8h.01' ) ),
			),
		),
		'guide'     => array(
			'group'  => 'help',
			'shapes' => array(
				array( 'path', array( 'd' => 'M12 5v16' ) ),
				array( 'path', array( 'd' => 'M20.001 19A2 2 0 0022 17V5a2 2 0 00-1.999-2L16 3.002A5 5 0 0012 5a5 5 0 00-4-2H4a2 2 0 00-2 2v12a2 2 0 001.999 2H8a5 5 0 014 2 5 5 0 014-2z' ) ),
			),
		),
		'hand'      => array(
			'group'  => 'help',
			'shapes' => array(
				array( 'path', array( 'd' => 'M11 12h2a2 2 0 1 0 0-4h-3c-.6 0-1.1.2-1.4.6L3 14' ) ),
				array( 'path', array( 'd' => 'm7 18 1.6-1.4c.3-.4.8-.6 1.4-.6h4c1.1 0 2.1-.4 2.8-1.2l4.6-4.4a2 2 0 0 0-2.75-2.91l-4.2 3.9' ) ),
				array( 'path', array( 'd' => 'm2 13 6 6' ) ),
			),
		),
		'mail'      => array(
			'group'  => 'contact',
			'shapes' => array(
				array( 'path', array( 'd' => 'm22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7' ) ),
				array(
					'rect',
					array(
						'x'      => '2',
						'y'      => '4',
						'width'  => '20',
						'height' => '16',
						'rx'     => '2',
					),
				),
			),
		),
		'send'      => array(
			'group'  => 'contact',
			'shapes' => array(
				array( 'path', array( 'd' => 'M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z' ) ),
				array( 'path', array( 'd' => 'm21.854 2.147-10.94 10.939' ) ),
			),
		),
		'phone'     => array(
			'group'  => 'contact',
			'shapes' => array(
				array( 'path', array( 'd' => 'M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384' ) ),
			),
		),
		'call'      => array(
			'group'  => 'contact',
			'shapes' => array(
				array( 'path', array( 'd' => 'M13 2a9 9 0 0 1 9 9' ) ),
				array( 'path', array( 'd' => 'M13 6a5 5 0 0 1 5 5' ) ),
				array( 'path', array( 'd' => 'M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384' ) ),
			),
		),
		'video'     => array(
			'group'  => 'contact',
			'shapes' => array(
				array( 'path', array( 'd' => 'm16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5' ) ),
				array(
					'rect',
					array(
						'x'      => '2',
						'y'      => '6',
						'width'  => '14',
						'height' => '12',
						'rx'     => '2',
					),
				),
			),
		),
		'person'    => array(
			'group'  => 'people',
			'shapes' => array(
				array( 'path', array( 'd' => 'M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2' ) ),
				array(
					'circle',
					array(
						'cx' => '12',
						'cy' => '7',
						'r'  => '4',
					),
				),
			),
		),
		'team'      => array(
			'group'  => 'people',
			'shapes' => array(
				array( 'path', array( 'd' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2' ) ),
				array( 'path', array( 'd' => 'M16 3.128a4 4 0 0 1 0 7.744' ) ),
				array( 'path', array( 'd' => 'M22 21v-2a4 4 0 0 0-3-3.87' ) ),
				array(
					'circle',
					array(
						'cx' => '9',
						'cy' => '7',
						'r'  => '4',
					),
				),
			),
		),
		'smile'     => array(
			'group'  => 'people',
			'shapes' => array(
				array( 'path', array( 'd' => 'M15 10V9' ) ),
				array( 'path', array( 'd' => 'M16.472 15a6 6 0 01-8.943 0' ) ),
				array( 'path', array( 'd' => 'M9 10V9' ) ),
				array(
					'circle',
					array(
						'cx' => '12',
						'cy' => '12',
						'r'  => '10',
					),
				),
			),
		),
		'wave'      => array(
			'group'  => 'people',
			'shapes' => array(
				array( 'path', array( 'd' => 'M18 11V6a2 2 0 0 0-2-2a2 2 0 0 0-2 2' ) ),
				array( 'path', array( 'd' => 'M14 10V4a2 2 0 0 0-2-2a2 2 0 0 0-2 2v2' ) ),
				array( 'path', array( 'd' => 'M10 10.5V6a2 2 0 0 0-2-2a2 2 0 0 0-2 2v8' ) ),
				array( 'path', array( 'd' => 'M18 8a2 2 0 1 1 4 0v6a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15' ) ),
			),
		),
		'handshake' => array(
			'group'  => 'people',
			'shapes' => array(
				array( 'path', array( 'd' => 'm11 17 2 2a1 1 0 1 0 3-3' ) ),
				array( 'path', array( 'd' => 'm14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4' ) ),
				array( 'path', array( 'd' => 'm21 3 1 11h-2' ) ),
				array( 'path', array( 'd' => 'M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3' ) ),
				array( 'path', array( 'd' => 'M3 4h8' ) ),
			),
		),
		'sparkles'  => array(
			'group'  => 'other',
			'shapes' => array(
				array( 'path', array( 'd' => 'M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z' ) ),
				array( 'path', array( 'd' => 'M20 2v4' ) ),
				array( 'path', array( 'd' => 'M22 4h-4' ) ),
				array(
					'circle',
					array(
						'cx' => '4',
						'cy' => '20',
						'r'  => '2',
					),
				),
			),
		),
		'heart'     => array(
			'group'  => 'other',
			'shapes' => array(
				array( 'path', array( 'd' => 'M2 9.5a5.5 5.5 0 0 1 9.591-3.676.56.56 0 0 0 .818 0A5.49 5.49 0 0 1 22 9.5c0 2.29-1.5 4-3 5.5l-5.492 5.313a2 2 0 0 1-3 .019L5 15c-1.5-1.5-3-3.2-3-5.5' ) ),
			),
		),
		'star'      => array(
			'group'  => 'other',
			'shapes' => array(
				array( 'path', array( 'd' => 'M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z' ) ),
			),
		),
		'bag'       => array(
			'group'  => 'other',
			'shapes' => array(
				array( 'path', array( 'd' => 'M16 10a4 4 0 0 1-8 0' ) ),
				array( 'path', array( 'd' => 'M3.103 6.034h17.794' ) ),
				array( 'path', array( 'd' => 'M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z' ) ),
			),
		),
		'gift'      => array(
			'group'  => 'other',
			'shapes' => array(
				array( 'path', array( 'd' => 'M12 7v14' ) ),
				array( 'path', array( 'd' => 'M20 11v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8' ) ),
				array( 'path', array( 'd' => 'M7.5 7a1 1 0 0 1 0-5A4.8 8 0 0 1 12 7a4.8 8 0 0 1 4.5-5 1 1 0 0 1 0 5' ) ),
				array(
					'rect',
					array(
						'x'      => '3',
						'y'      => '7',
						'width'  => '18',
						'height' => '4',
						'rx'     => '1',
					),
				),
			),
		),
	);

	public static function has( $id ): bool {
		return is_string( $id ) && isset( self::ICONS[ $id ] );
	}

	public static function svg( string $id, int $size = 26, float $stroke = 2 ): string {
		$shapes = '';

		foreach ( self::ICONS[ self::has( $id ) ? $id : self::DEFAULT_ICON ]['shapes'] as $shape ) {
			$attributes = '';
			foreach ( $shape[1] as $name => $value ) {
				$attributes .= ' ' . $name . '="' . esc_attr( $value ) . '"';
			}
			$shapes .= '<' . $shape[0] . $attributes . '/>';
		}

		return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $stroke . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $shapes . '</svg>';
	}

	public static function catalogue(): array {
		$groups = array(
			'chat'    => _x( 'Chat', 'A group of icons', 'evo-support' ),
			'help'    => _x( 'Help', 'A group of icons', 'evo-support' ),
			'contact' => _x( 'Contact', 'A group of icons', 'evo-support' ),
			'people'  => _x( 'People', 'A group of icons', 'evo-support' ),
			'other'   => _x( 'Other', 'A group of icons', 'evo-support' ),
		);
		$labels = self::labels();
		$out    = array();

		foreach ( $groups as $group => $name ) {
			$icons = array();
			foreach ( self::ICONS as $id => $icon ) {
				if ( $group === $icon['group'] ) {
					$icons[] = array(
						'name'   => $id,
						'label'  => $labels[ $id ],
						'shapes' => $icon['shapes'],
					);
				}
			}
			$out[] = array(
				'name'  => $name,
				'icons' => $icons,
			);
		}

		return $out;
	}

	private static function labels(): array {
		return array(
			'chat'      => _x( 'Chat', 'An icon', 'evo-support' ),
			'message'   => _x( 'Message', 'An icon', 'evo-support' ),
			'messages'  => _x( 'Conversation', 'An icon', 'evo-support' ),
			'typing'    => _x( 'Typing', 'An icon', 'evo-support' ),
			'text'      => _x( 'Text message', 'An icon', 'evo-support' ),
			'question'  => _x( 'Question', 'An icon', 'evo-support' ),
			'kind'      => _x( 'Kind words', 'An icon', 'evo-support' ),
			'assistant' => _x( 'Assistant', 'An icon', 'evo-support' ),
			'headset'   => _x( 'Headset', 'An icon', 'evo-support' ),
			'help'      => _x( 'Help', 'An icon', 'evo-support' ),
			'lifebuoy'  => _x( 'Lifebuoy', 'An icon', 'evo-support' ),
			'info'      => _x( 'Info', 'An icon', 'evo-support' ),
			'guide'     => _x( 'Guide', 'An icon', 'evo-support' ),
			'hand'      => _x( 'Helping hand', 'An icon', 'evo-support' ),
			'mail'      => _x( 'Mail', 'An icon', 'evo-support' ),
			'send'      => _x( 'Send', 'An icon', 'evo-support' ),
			'phone'     => _x( 'Phone', 'An icon', 'evo-support' ),
			'call'      => _x( 'Call', 'An icon', 'evo-support' ),
			'video'     => _x( 'Video', 'An icon', 'evo-support' ),
			'person'    => _x( 'Person', 'An icon', 'evo-support' ),
			'team'      => _x( 'Team', 'An icon', 'evo-support' ),
			'smile'     => _x( 'Smile', 'An icon', 'evo-support' ),
			'wave'      => _x( 'Wave', 'An icon', 'evo-support' ),
			'handshake' => _x( 'Handshake', 'An icon', 'evo-support' ),
			'sparkles'  => _x( 'Sparkles', 'An icon', 'evo-support' ),
			'heart'     => _x( 'Heart', 'An icon', 'evo-support' ),
			'star'      => _x( 'Star', 'An icon', 'evo-support' ),
			'bag'       => _x( 'Shopping bag', 'An icon', 'evo-support' ),
			'gift'      => _x( 'Gift', 'An icon', 'evo-support' ),
		);
	}
}
