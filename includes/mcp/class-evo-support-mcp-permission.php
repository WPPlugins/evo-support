<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_MCP_Permission {

	private $name;

	public function __construct( string $name ) {
		$this->name = $name;
	}

	public function permit() {
		return Evo_Support_MCP_Abilities::permit( $this->name );
	}

	public function name(): string {
		return $this->name;
	}
}
