<?php
/**
 * Tests: `core-experimental/application-password-introspect`.
 *
 * Runs under both wp-env matrix environments: trunk (7.2+/7.3-dev) and stable
 * (6.9/7.1). The `core-experimental/` name is never core-provided, so the
 * package copy registers and executes identically on both.
 *
 * @package WordPress\Abilities
 */

declare( strict_types = 1 );

namespace WordPress\Abilities\Tests;

use WP_Abilities_Registry;
use WP_Ability;
use WP_Application_Passwords;
use WP_Error;
use WP_User;
use WordPress\Abilities\Manifest;
use WordPress\Abilities\Registrar;
use WordPress\Abilities\Users\Application_Password_Introspect;
use Yoast\PHPUnitPolyfills\TestCases\TestCase;

/**
 * Per-ability contract tests for `core-experimental/application-password-introspect`.
 */
final class ApplicationPasswordIntrospectTest extends TestCase {

	/**
	 * The canonical ability name under test.
	 */
	private const ABILITY_NAME = 'core-experimental/application-password-introspect';

	/**
	 * Cached IDs of created test users, keyed by role.
	 *
	 * @var array<string, int>
	 */
	private array $user_ids = array();

	/**
	 * Settles the registry as the other ability suites do.
	 */
	public static function set_up_before_class(): void {
		Registrar::register_all();

		if ( 0 === did_action( 'wp_abilities_api_init' ) ) {
			WP_Abilities_Registry::get_instance();
		}
	}

	/**
	 * Enables Application Passwords in plain-HTTP test environments, mirroring
	 * core's REST Application Passwords test suite.
	 */
	public function set_up(): void {
		parent::set_up();

		add_filter( 'wp_is_application_passwords_available', '__return_true' );
	}

	/**
	 * Restores global auth state, filters, and created users after each test.
	 */
	public function tear_down(): void {
		remove_filter( 'wp_is_application_passwords_available', '__return_true' );
		unset(
			$GLOBALS['wp_rest_application_password_status'],
			$GLOBALS['wp_rest_application_password_uuid']
		);

		if ( ! empty( $this->user_ids ) && ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}

		foreach ( $this->user_ids as $id ) {
			if ( $id > 1 ) {
				WP_Application_Passwords::delete_all_application_passwords( $id );
				wp_delete_user( $id );
			}
		}

		$this->user_ids = array();
		wp_set_current_user( 0 );

		parent::tear_down();
	}

	/**
	 * Returns the registered ability instance wired through the Registrar.
	 */
	private function get_registered(): WP_Ability {
		$ability = WP_Abilities_Registry::get_instance()->get_registered( self::ABILITY_NAME );
		self::assertNotNull( $ability, 'The ability should be registered through the Registrar.' );

		return $ability;
	}

	/**
	 * Creates and logs in a test user for the given role.
	 *
	 * @param string $role The role to assign.
	 * @return WP_User The logged-in user.
	 */
	private function log_in_as( string $role ): WP_User {
		if ( ! isset( $this->user_ids[ $role ] ) ) {
			$user_id = wp_insert_user(
				array(
					'user_login' => 'api_introspect_' . $role . '_' . substr( wp_generate_uuid4(), 0, 8 ),
					'user_pass'  => wp_generate_password(),
					'role'       => $role,
				)
			);
			self::assertIsInt( $user_id );
			$this->user_ids[ $role ] = $user_id;
		}

		return wp_set_current_user( $this->user_ids[ $role ] );
	}

	/**
	 * Creates an Application Password for a user and simulates authentication via core's hook.
	 *
	 * @param WP_User              $user         The user receiving the application password.
	 * @param array<string, mixed> $args         Arguments for WP_Application_Passwords::create_new_application_password().
	 * @param bool                 $authenticate Whether to fire `application_password_did_authenticate`.
	 * @return array<string, mixed> The created application password record.
	 */
	private function create_app_password( WP_User $user, array $args = array(), bool $authenticate = true ): array {
		$args = array_merge(
			array(
				'name' => 'Test Client',
			),
			$args
		);

		$created = WP_Application_Passwords::create_new_application_password( $user->ID, $args );
		self::assertIsArray( $created, 'Creating an application password should succeed.' );

		$item = $created[1];

		if ( $authenticate ) {
			do_action( 'application_password_did_authenticate', $user, $item );
		}

		return $item;
	}

	/**
	 * Registers through the Registrar with expected metadata, provenance, and schemas.
	 */
	public function test_registration_metadata_and_schemas(): void {
		$ability = $this->get_registered();

		self::assertInstanceOf( Application_Password_Introspect::class, $ability );
		self::assertSame( self::ABILITY_NAME, $ability->get_name() );
		self::assertSame( 'user', $ability->get_category() );
		self::assertSame( array(), $ability->get_input_schema() );

		$output_schema = $ability->get_output_schema();
		self::assertSame( 'object', $output_schema['type'] );
		self::assertFalse( $output_schema['additionalProperties'] );
		self::assertSame(
			array( 'uuid', 'app_id', 'name', 'created', 'last_used', 'last_ip' ),
			$output_schema['required']
		);
		self::assertSame(
			array( 'uuid', 'app_id', 'name', 'created', 'last_used', 'last_ip' ),
			array_keys( $output_schema['properties'] )
		);
		self::assertArrayNotHasKey( 'password', $output_schema['properties'] );
		self::assertStringContainsString( '24 hours', $output_schema['properties']['last_used']['description'] );

		self::assertSame( 'wordpress/abilities', $ability->get_meta_item( 'source' ) );
		self::assertSame( Manifest::VERSION, $ability->get_meta_item( 'package_version' ) );
		self::assertSame( Manifest::TIER_EXPERIMENTAL, $ability->get_meta_item( 'stability' ) );
		self::assertTrue( $ability->get_meta_item( 'public' ) );
		self::assertTrue( $ability->get_meta_item( 'show_in_rest' ) );

		$annotations = $ability->get_meta_item( 'annotations' );
		self::assertIsArray( $annotations );
		self::assertTrue( $annotations['readonly'] );
		self::assertFalse( $annotations['destructive'] );
		self::assertTrue( $annotations['idempotent'] );
		self::assertFalse( $annotations['open_world'] );
	}

	/**
	 * Denies unauthenticated callers.
	 */
	public function test_unauthenticated_user_is_denied(): void {
		wp_set_current_user( 0 );
		$ability = $this->get_registered();

		self::assertFalse( $ability->check_permissions() );
		self::assertInstanceOf( WP_Error::class, $ability->execute() );
	}

	/**
	 * Denies execution when Application Passwords are disabled globally.
	 */
	public function test_globally_disabled_application_passwords_is_denied(): void {
		$user = $this->log_in_as( 'subscriber' );
		$this->create_app_password( $user );

		$ability = $this->get_registered();

		remove_filter( 'wp_is_application_passwords_available', '__return_true' );
		add_filter( 'wp_is_application_passwords_available', '__return_false' );
		try {
			self::assertFalse( $ability->check_permissions() );
			self::assertInstanceOf( WP_Error::class, $ability->execute() );
		} finally {
			remove_filter( 'wp_is_application_passwords_available', '__return_false' );
			add_filter( 'wp_is_application_passwords_available', '__return_true' );
		}
	}

	/**
	 * Denies execution when Application Passwords are disabled for the current user.
	 */
	public function test_user_disabled_application_passwords_is_denied(): void {
		$user = $this->log_in_as( 'subscriber' );
		$this->create_app_password( $user );

		$ability = $this->get_registered();

		add_filter( 'wp_is_application_passwords_available_for_user', '__return_false' );
		try {
			self::assertFalse( $ability->check_permissions() );
			self::assertInstanceOf( WP_Error::class, $ability->execute() );
		} finally {
			remove_filter( 'wp_is_application_passwords_available_for_user', '__return_false' );
		}
	}

	/**
	 * Returns a 404 error when the user is logged in without an Application Password.
	 */
	public function test_non_application_password_session_returns_error(): void {
		$user = $this->log_in_as( 'subscriber' );
		$this->create_app_password( $user, array( 'name' => 'Unused Credential' ), false );

		$ability = $this->get_registered();

		self::assertTrue( $ability->check_permissions() );

		$result = $ability->execute();
		self::assertInstanceOf( WP_Error::class, $result );
		self::assertSame( 'application_password_not_authenticated', $result->get_error_code() );
		self::assertSame( array( 'status' => 404 ), $result->get_error_data() );
	}

	/**
	 * Introspects the authenticated credential for a low-privilege subscriber with
	 * no prior usage and an empty `app_id`, without leaking the password hash.
	 */
	public function test_introspects_authenticated_application_password_without_usage(): void {
		$user = $this->log_in_as( 'subscriber' );
		$this->create_app_password(
			$user,
			array(
				'name' => 'Other Credential',
			),
			false
		);
		$item = $this->create_app_password(
			$user,
			array(
				'name' => 'CLI Assistant',
			)
		);

		$ability = $this->get_registered();
		self::assertTrue( $ability->check_permissions() );

		$result = $ability->execute();
		self::assertIsArray( $result );
		self::assertSame(
			array(
				'uuid'      => $item['uuid'],
				'app_id'    => '',
				'name'      => 'CLI Assistant',
				'created'   => gmdate( 'c', (int) $item['created'] ),
				'last_used' => null,
				'last_ip'   => null,
			),
			$result
		);
		self::assertArrayNotHasKey( 'password', $result );
	}

	/**
	 * Introspects an authenticated credential with an explicit `app_id` and
	 * recorded `last_used` / `last_ip` metadata.
	 */
	public function test_introspects_authenticated_application_password_with_app_id_and_usage(): void {
		$user   = $this->log_in_as( 'subscriber' );
		$app_id = wp_generate_uuid4();
		$item   = $this->create_app_password(
			$user,
			array(
				'name'   => 'MCP Client',
				'app_id' => $app_id,
			)
		);

		$had_remote_addr        = array_key_exists( 'REMOTE_ADDR', $_SERVER );
		$previous_remote_addr   = $had_remote_addr ? $_SERVER['REMOTE_ADDR'] : null;
		$_SERVER['REMOTE_ADDR'] = '192.0.2.42';
		try {
			$recorded = WP_Application_Passwords::record_application_password_usage( $user->ID, $item['uuid'] );
			self::assertTrue( $recorded );
		} finally {
			if ( $had_remote_addr ) {
				$_SERVER['REMOTE_ADDR'] = $previous_remote_addr;
			} else {
				unset( $_SERVER['REMOTE_ADDR'] );
			}
		}

		$updated = WP_Application_Passwords::get_user_application_password( $user->ID, $item['uuid'] );
		self::assertIsArray( $updated );

		$result = $this->get_registered()->execute();
		self::assertIsArray( $result );
		self::assertSame( $item['uuid'], $result['uuid'] );
		self::assertSame( $app_id, $result['app_id'] );
		self::assertSame( 'MCP Client', $result['name'] );
		self::assertSame( gmdate( 'c', (int) $updated['created'] ), $result['created'] );
		self::assertSame( gmdate( 'c', (int) $updated['last_used'] ), $result['last_used'] );
		self::assertSame( '192.0.2.42', $result['last_ip'] );
		self::assertArrayNotHasKey( 'password', $result );
	}

	/**
	 * Preserves a non-UUID `app_id` and degrades a malformed stored `last_ip` to
	 * null so output validation still succeeds.
	 */
	public function test_non_uuid_app_id_and_malformed_last_ip_pass_output_validation(): void {
		$user = $this->log_in_as( 'subscriber' );
		$item = $this->create_app_password(
			$user,
			array(
				'name'   => 'WP-CLI Client',
				'app_id' => 'my-cli-client',
			)
		);

		$had_remote_addr        = array_key_exists( 'REMOTE_ADDR', $_SERVER );
		$previous_remote_addr   = $had_remote_addr ? $_SERVER['REMOTE_ADDR'] : null;
		$_SERVER['REMOTE_ADDR'] = 'not-an-ip';
		try {
			$recorded = WP_Application_Passwords::record_application_password_usage( $user->ID, $item['uuid'] );
			self::assertTrue( $recorded );
		} finally {
			if ( $had_remote_addr ) {
				$_SERVER['REMOTE_ADDR'] = $previous_remote_addr;
			} else {
				unset( $_SERVER['REMOTE_ADDR'] );
			}
		}

		$result = $this->get_registered()->execute();
		self::assertIsArray( $result );
		self::assertSame( 'my-cli-client', $result['app_id'] );
		self::assertNull( $result['last_ip'] );
		self::assertIsString( $result['last_used'] );
	}

	/**
	 * Returns an error when the authenticated UUID no longer exists on the user.
	 */
	public function test_deleted_authenticated_application_password_returns_error(): void {
		$user = $this->log_in_as( 'subscriber' );
		$item = $this->create_app_password( $user, array( 'name' => 'Revoked Client' ) );

		$deleted = WP_Application_Passwords::delete_application_password( $user->ID, $item['uuid'] );
		self::assertTrue( $deleted );

		$result = $this->get_registered()->execute();
		self::assertInstanceOf( WP_Error::class, $result );
		self::assertSame( 'application_password_not_found', $result->get_error_code() );
		self::assertSame( array( 'status' => 500 ), $result->get_error_data() );
	}

	/**
	 * Fails closed when unexpected or malformed input is provided.
	 */
	public function test_unexpected_input_fails_closed(): void {
		$user = $this->log_in_as( 'subscriber' );
		$this->create_app_password( $user );

		$ability = $this->get_registered();

		$with_user_id = $ability->execute( array( 'user_id' => $user->ID ) );
		self::assertInstanceOf( WP_Error::class, $with_user_id );
		self::assertSame( 'ability_missing_input_schema', $with_user_id->get_error_code() );

		$with_scalar = $ability->execute( 'unexpected' );
		self::assertInstanceOf( WP_Error::class, $with_scalar );
		self::assertSame( 'ability_missing_input_schema', $with_scalar->get_error_code() );
	}
}
