<?php
namespace Evo\Tabs\Core;

defined( 'ABSPATH' ) || exit;

use Evo\Tabs\Admin\Menu;
use Evo\Tabs\Admin\Shell;
use Evo\Tabs\Api\AdminBootstrapController;
use Evo\Tabs\Api\ConfigSchemaController;
use Evo\Tabs\Capabilities\FreeCapabilities;
use Evo\Tabs\Config\PropertyRegistry;
use Evo\Tabs\Config\CanonicalConfiguration;
use Evo\Tabs\Config\Sanitizer;
use Evo\Tabs\Config\Validator;
use Evo\Tabs\Preview\PreviewController;
use Evo\Tabs\Preview\PreviewModelController;
use Evo\Tabs\Preview\PreviewModelFactory;
use Evo\Tabs\Preview\PreviewRequestGuard;
use Evo\Tabs\Preview\PreviewSessionRepository;
use Evo\Tabs\Runtime\AfterProductHeroPlacement;
use Evo\Tabs\Runtime\PlacementAdapter;
use Evo\Tabs\Runtime\RuntimeCoordinator;
use Throwable;

final class Plugin {
	private static $booted = false;
	private static $container;
	private static $requirements;

	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$requirements = ( new Requirements() )->evaluate();
		if ( ! self::$requirements->passes() ) {
			add_action( 'admin_notices', array( __CLASS__, 'requirements_notice' ) );
			return;
		}
		try {
			self::register();
			self::$booted = true;
			delete_transient( 'evo_tabs_boot_error' );
			do_action( 'evo_tabs_loaded', self::$container );
		} catch ( Throwable $error ) {
			set_transient( 'evo_tabs_boot_error', $error->getMessage(), HOUR_IN_SECONDS );
			add_action( 'admin_notices', array( __CLASS__, 'boot_error_notice' ) );
		}
	}

	public static function register() {
		self::$container = new Container();
		self::$container->set( 'capabilities', function () { return new FreeCapabilities(); } );
		self::$container->set( 'assets', function () { return new Assets(); } );
		self::$container->set( 'admin_bootstrap', function () { return new AdminBootstrapController(); } );
		self::$container->set( 'property_registry', function () { return PropertyRegistry::v1(); } );
		self::$container->set( 'property_sanitizer', function () { return new Sanitizer(); } );
		self::$container->set( 'property_validator', function () { return new Validator( self::$container->get( 'property_registry' ), self::$container->get( 'property_sanitizer' ) ); } );
		self::$container->set( 'canonical_configuration', function () { return new CanonicalConfiguration(); } );
		self::$container->set( 'config_schema', function () { return new ConfigSchemaController(); } );
		self::$container->set( 'preview_model_factory', function () { return new PreviewModelFactory(); } );
		self::$container->set( 'preview_model_controller', function () { return new PreviewModelController( self::$container->get( 'preview_model_factory' ) ); } );
		self::$container->set( 'preview_repository', function () { return new PreviewSessionRepository(); } );
		self::$container->set( 'preview_guard', function () { return new PreviewRequestGuard( self::$container->get( 'preview_repository' ) ); } );
		self::$container->set( 'preview_controller', function () { return new PreviewController( self::$container->get( 'preview_repository' ), self::$container->get( 'preview_guard' ) ); } );
		self::$container->set( 'runtime_placement', function () {
			$default   = new AfterProductHeroPlacement();
			$placement = apply_filters( 'evo_tabs_runtime_placement', $default );
			return $placement instanceof PlacementAdapter ? $placement : $default;
		} );
		self::$container->set( 'runtime_coordinator', function () { return new RuntimeCoordinator( self::$container->get( 'runtime_placement' ) ); } );
		self::$container->set( 'menu', function () { return new Menu(); } );
		self::$container->set( 'shell', function () { return new Shell(); } );
		add_action( 'admin_menu', array( self::$container->get( 'menu' ), 'register' ) );
		self::$container->get( 'assets' )->register();
		self::$container->get( 'admin_bootstrap' )->register();
		self::$container->get( 'config_schema' )->register();
		self::$container->get( 'preview_model_controller' )->register();
		self::$container->get( 'preview_controller' )->register();
		self::$container->get( 'shell' )->register();
		self::$container->get( 'runtime_coordinator' )->register();
		self::register_legacy_runtime();
	}

	private static function register_legacy_runtime() {
		$files = array( 'class-asset-manager.php', 'class-section-discovery.php', 'class-navigation-renderer.php' );
		foreach ( $files as $file ) {
			require_once EVO_TABS_DIR . 'includes/' . $file;
		}
		\Evo\Tabs\LegacyRuntime\AssetManager::init();
	}

	public static function isBooted() {
		return self::$booted;
	}

	public static function container() {
		return self::$container;
	}

	public static function requirements_notice() {
		if ( ! current_user_can( 'activate_plugins' ) || ! self::$requirements ) {
			return;
		}
		echo '<div class="notice notice-error is-dismissible"><p><strong>' . esc_html__( 'EVO Tabs:', 'evo-tabs' ) . '</strong> ' . esc_html( implode( ' ', self::$requirements->errors() ) ) . '</p></div>';
	}

	public static function boot_error_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$message = get_transient( 'evo_tabs_boot_error' );
		if ( ! is_string( $message ) || '' === $message ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'EVO Tabs:', 'evo-tabs' ) . '</strong> ' . esc_html__( 'The application could not finish loading.', 'evo-tabs' ) . ' <code>' . esc_html( $message ) . '</code></p></div>';
	}
}
