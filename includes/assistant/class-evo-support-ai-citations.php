<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_AI_Citations {

	private $cites;

	public function __construct() {
		Evo_Support_AI_Part::get();
		$this->cites = new WordPlus_SDK_Assistants_Citations();
	}

	public function feed( string $piece ): string {
		return $this->cites->feed( $piece );
	}

	public function finish(): string {
		return $this->cites->finish();
	}

	public function numbers(): array {
		return $this->cites->numbers();
	}
}
