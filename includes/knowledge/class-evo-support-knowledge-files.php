<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Knowledge_Files {

	const FOLDER = 'wordplus-support/knowledge';

	const KINDS = array( 'pdf', 'docx', 'odt', 'txt', 'md', 'csv' );

	const MAX = 20971520;

	const MOST = 400000;

	const TYPES = array(
		'pdf'  => 'application/pdf',
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'odt'  => 'application/vnd.oasis.opendocument.text',
		'txt'  => 'text/plain',
		'md'   => 'text/plain',
		'csv'  => 'text/csv',
	);

	public static function store( array $upload ) {
		return Evo_Support_Knowledge_Part::files()->store( $upload );
	}

	public static function delete( string $relative ): void {
		Evo_Support_Knowledge_Part::files()->delete( $relative );
	}

	public static function text( string $relative, string $mime ) {
		return Evo_Support_Knowledge_Part::files()->text( $relative, $mime );
	}

	public static function pdf( string $data ) {
		return Evo_Support_Knowledge_Part::files()->pdf( $data );
	}

	public static function uninstall(): void {
		Evo_Support_Knowledge_Part::files()->uninstall();
	}
}
