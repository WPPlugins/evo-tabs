<?php
namespace Evo\Tabs\Config;

defined( 'ABSPATH' ) || exit;

final class ValidationResult {
	private $values;
	private $errors;
	public function __construct( array $values, array $errors ) { $this->values = $values; $this->errors = $errors; }
	public function passes() { return empty( $this->errors ); }
	public function values() { return $this->values; }
	public function errors() { return $this->errors; }
}
