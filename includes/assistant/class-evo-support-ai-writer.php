<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_AI_Writer {

	const WORDS = 7;

	const SAVE_EVERY = 0.9;

	public static $cloud_gap = 0.06;

	private $writer = null;

	public function __construct( int $conversation, array $meta = array(), int $author = 0 ) {
		$part = Evo_Support_AI_Part::get();
		if ( null === $part ) {
			return;
		}

		require_once __DIR__ . '/parts/class-evo-support-ai-sink.php';

		$this->writer = $part->writer( new Evo_Support_AI_Sink( $conversation, $author ) )
			->start_with( $author > 0 ? array_merge( $meta, array( 'assistant' => Evo_Support_Assistants::signature( $author ) ) ) : $meta )
			->gap( self::$cloud_gap );
	}

	public function shown( callable $rule ): void {
		if ( $this->writer ) {
			$this->writer->shown( $rule );
		}
	}

	public function message(): ?array {
		return $this->writer ? $this->writer->message() : null;
	}

	public function text(): string {
		return $this->writer ? $this->writer->text() : '';
	}

	public function write( string $piece ): void {
		if ( $this->writer ) {
			$this->writer->write( $piece );
		}
	}

	public function finish( string $text, array $meta ): ?array {
		return $this->writer ? $this->writer->finish( $text, $meta ) : null;
	}

	public static function flush(): void {
		do_action( 'evo_support_cloud_flush' );
	}
}
