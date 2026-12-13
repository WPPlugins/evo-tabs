<?php
namespace Evo\Tabs\Core;

defined( 'ABSPATH' ) || exit;

final class RequirementResult {
	private $errors;

	public function __construct( array $errors ) {
		$this->errors = $errors;
	}

	public function passes() {
		return empty( $this->errors );
	}

	public function errors() {
		return $this->errors;
	}
}
