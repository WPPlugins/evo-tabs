<?php
namespace Evo\Tabs\Core;

defined( 'ABSPATH' ) || exit;

use InvalidArgumentException;
use RuntimeException;

final class Container {
	private $definitions = array();
	private $instances   = array();
	private $resolving   = array();

	public function set( $id, callable $factory ) {
		$this->definitions[ $id ] = $factory;
	}

	public function has( $id ) {
		return isset( $this->instances[ $id ] ) || isset( $this->definitions[ $id ] );
	}

	public function get( $id ) {
		if ( isset( $this->instances[ $id ] ) ) {
			return $this->instances[ $id ];
		}
		if ( ! isset( $this->definitions[ $id ] ) ) {
			throw new InvalidArgumentException( 'Unknown EVO Tabs service: ' . esc_html( $id ) );
		}
		if ( isset( $this->resolving[ $id ] ) ) {
			throw new RuntimeException( 'Circular EVO Tabs service: ' . esc_html( $id ) );
		}
		$this->resolving[ $id ] = true;
		try {
			$this->instances[ $id ] = call_user_func( $this->definitions[ $id ], $this );
		} finally {
			unset( $this->resolving[ $id ] );
		}
		return $this->instances[ $id ];
	}
}
