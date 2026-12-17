<?php
/**
 * Canonical WordPress abilities: `core-experimental/application-password-introspect` ability.
 *
 * @package WordPress\Abilities
 */
declare( strict_types = 1 );

namespace WordPress\Abilities\Users;

use WP_Application_Passwords;
use WP_Error;
use WordPress\Abilities\Abstract_Core_Ability;

/**
 * Registers the `core-experimental/application-password-introspect` ability.
 *
 * Returns metadata for the Application Password used to authenticate the current
 * request, mirroring core's `/wp/v2/users/me/application-passwords/introspect`
 * endpoint ({@see \WP_REST_Application_Passwords_Controller::get_current_item()}).
 *
 * @since n.e.x.t
 *
 * @access private
 */
final class Application_Password_Introspect extends Abstract_Core_Ability {

	/**
	 * The ability category used for user abilities.
	 *
	 * @since n.e.x.t
	 * @var string
	 */
	private const CATEGORY = 'user';

	/**
	 * The canonical ability name, under the experimental tier prefix.
	 *
	 * @return string The ability name.
	 */
	protected function ability_name(): string {
		return 'core-experimental/application-password-introspect';
	}

	/**
	 * The human-readable ability label.
	 *
	 * @return string The ability label.
	 */
	protected function label(): string {
		return __( 'Introspect Application Password' );
	}

	/**
	 * The ability description.
	 *
	 * @return string The ability description.
	 */
	protected function description(): string {
		return __( 'Returns metadata for the application password used to authenticate the current request (UUID, app ID, name, creation timestamp, last-used timestamp, and last IP address). Only inspects the calling credential for the current user and never returns the password secret. Note that WordPress updates `last_used` at most once every 24 hours. Requires an authenticated application password.' );
	}

	/**
	 * The ability category slug.
	 *
	 * @return string The category slug.
	 */
	protected function category_slug(): string {
		return self::CATEGORY;
	}

	/**
	 * The input JSON Schema.
	 *
	 * Input-less ability: always inspects the calling credential for the
	 * current authenticated user and rejects unexpected input.
	 *
	 * @return array<string, mixed> Empty array for an input-less ability.
	 */
	protected function input_schema(): array {
		return array();
	}

	/**
	 * The output JSON Schema.
	 *
	 * Mirrors core's {@see \WP_REST_Application_Passwords_Controller::get_item_schema()}
	 * without the creation-only `password` field.
	 *
	 * @return array<string, mixed> The output JSON Schema.
	 */
	protected function output_schema(): array {
		return array(
			'type'                 => 'object',
			'required'             => array(
				'uuid',
				'app_id',
				'name',
				'created',
				'last_used',
				'last_ip',
			),
			'properties'           => array(
				'uuid'      => array(
					'description' => __( 'The unique identifier for the application password.' ),
					'type'        => 'string',
					'format'      => 'uuid',
				),
				'app_id'    => array(
					'description' => __( 'An identifier provided by the application to uniquely identify it (typically a UUID), or an empty string if none was provided.' ),
					'type'        => 'string',
				),
				'name'      => array(
					'description' => __( 'The name of the application password.' ),
					'type'        => 'string',
				),
				'created'   => array(
					'description' => __( 'The date the application password was created, in ISO 8601 format as GMT.' ),
					'type'        => 'string',
					'format'      => 'date-time',
				),
				'last_used' => array(
					'description' => __( 'The date the application password was last used, in ISO 8601 format as GMT, or null if never used or when the stored date is not valid. WordPress updates this timestamp at most once every 24 hours.' ),
					'type'        => array( 'string', 'null' ),
					'format'      => 'date-time',
				),
				'last_ip'   => array(
					'description' => __( 'The IP address the application password was last used by, or null if never used or when the stored value is not a valid IP address.' ),
					'type'        => array( 'string', 'null' ),
					'format'      => 'ip',
				),
			),
			'additionalProperties' => false,
		);
	}

	/**
	 * The execute callback.
	 *
	 * @return callable(mixed): (array<string, mixed>|WP_Error) The execute callback.
	 */
	protected function make_execute_callback(): callable {
		return function () {
			return $this->execute_introspect();
		};
	}

	/**
	 * The permission callback.
	 *
	 * @return callable(mixed): bool The permission callback.
	 */
	protected function make_permission_callback(): callable {
		return function (): bool {
			return $this->check_permission();
		};
	}

	/**
	 * The authored ability meta.
	 *
	 * @return array<string, mixed> The ability meta.
	 */
	protected function ability_meta(): array {
		return array(
			'annotations'  => array(
				'readonly'    => true,
				'destructive' => false,
				'idempotent'  => true,
				'open_world'  => false,
			),
			'public'       => true,
			'show_in_rest' => true,
		);
	}

	/**
	 * No static capability floor beyond the permission callback's checks.
	 *
	 * Any authenticated application password — including one belonging to a
	 * low-privilege user or a future scoped credential — may introspect itself.
	 *
	 * @return list<string> The empty capability floor.
	 */
	protected function required_capabilities(): array {
		return array();
	}

	/**
	 * Checks whether the current user may introspect their authenticated application password.
	 *
	 * Mirrors {@see \WP_REST_Application_Passwords_Controller::get_current_item_permissions_check()}
	 * and {@see \WP_REST_Application_Passwords_Controller::get_user()} for the current user.
	 *
	 * @return bool True if the request may proceed, false otherwise.
	 */
	private function check_permission(): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user = wp_get_current_user();

		if ( ! $user->exists() ) {
			return false;
		}

		if ( is_multisite() && ! user_can( $user->ID, 'manage_sites' ) && ! is_user_member_of_blog( $user->ID ) ) {
			return false;
		}

		if ( ! wp_is_application_passwords_available() ) {
			return false;
		}

		if ( ! wp_is_application_passwords_available_for_user( $user ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Executes the `core-experimental/application-password-introspect` ability.
	 *
	 * @return array<string, mixed>|WP_Error The authenticated application password metadata, or an error.
	 */
	private function execute_introspect() {
		$uuid = rest_get_authenticated_app_password();

		if ( ! is_string( $uuid ) || '' === $uuid ) {
			return new WP_Error(
				'application_password_not_authenticated',
				__( 'Cannot introspect application password.' ),
				array( 'status' => 404 )
			);
		}

		$password = WP_Application_Passwords::get_user_application_password( get_current_user_id(), $uuid );

		if ( ! is_array( $password ) ) {
			return new WP_Error(
				'application_password_not_found',
				__( 'Application password not found.' ),
				array( 'status' => 500 )
			);
		}

		$last_used = null;
		if ( ! empty( $password['last_used'] ) ) {
			$formatted_last_used = gmdate( 'c', (int) $password['last_used'] );
			$last_used           = false !== rest_parse_date( $formatted_last_used ) ? $formatted_last_used : null;
		}

		$last_ip = ! empty( $password['last_ip'] ) && false !== rest_is_ip_address( $password['last_ip'] )
			? $password['last_ip']
			: null;

		return array(
			'uuid'      => (string) $password['uuid'],
			'app_id'    => empty( $password['app_id'] ) ? '' : (string) $password['app_id'],
			'name'      => (string) $password['name'],
			'created'   => gmdate( 'c', (int) $password['created'] ),
			'last_used' => $last_used,
			'last_ip'   => $last_ip,
		);
	}
}
