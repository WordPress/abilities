<?php
/**
 * Tests: manifest rules (HANDOFF §8.3) and version-sync.
 *
 * @package WordPress\Abilities
 */

declare( strict_types = 1 );

namespace WordPress\Abilities\Tests;

use WordPress\Abilities\Abstract_Core_Ability;
use WordPress\Abilities\Categories;
use WordPress\Abilities\Manifest;
use Yoast\PHPUnitPolyfills\TestCases\TestCase;

/**
 * Asserts the exact rule list from HANDOFF.md §8.3.
 */
final class ManifestTest extends TestCase {

	/**
	 * Names are unique and match the full manifest keys.
	 */
	public function test_names_unique_and_match_manifest(): void {
		$names = Manifest::names();
		self::assertTrue( count( $names ) > 0, 'The manifest must not be empty.' );
		self::assertSame( array_keys( Manifest::all() ), $names );
		self::assertSame( $names, array_values( array_unique( $names ) ), 'Ability names must be unique.' );
	}

	/**
	 * Experimental tier ⇒ core-experimental/ prefix, and neither core/ nor
	 * wordpress/ (a literal `wp/` name is likewise barred: the pre-issue-18
	 * experiment namespace migrated to core-experimental/).
	 */
	public function test_experimental_names_use_core_experimental_prefix(): void {
		$experimental = array();
		foreach ( Manifest::all() as $name => $entry ) {
			if ( Manifest::TIER_EXPERIMENTAL !== $entry['tier'] ) {
				continue;
			}
			$experimental[] = $name;
			self::assertTrue( str_starts_with( $name, 'core-experimental/' ), sprintf( 'Experimental %s must start with core-experimental/.', $name ) );
			self::assertFalse( str_starts_with( $name, 'core/' ) || str_starts_with( $name, 'wordpress/' ), sprintf( 'Experimental %s must not start with core/ or wordpress/.', $name ) );
		}

		/*
		 * The initial manifest ships no experimental entries, so the loop
		 * above can legitimately run nothing. Restate the rule as an
		 * aggregate assertion that holds in both cases, so the test never
		 * executes assertion-free while the manifest temporarily has no
		 * experimental-tier abilities.
		 */
		self::assertSame(
			array(),
			array_values(
				array_filter(
					$experimental,
					static function ( string $name ): bool {
						return ! str_starts_with( $name, 'core-experimental/' );
					}
				)
			),
			'Every experimental name must carry the core-experimental/ prefix.'
		);
	}

	/**
	 * Stable tier ⇒ core/ or wordpress/ prefix; core/ implies proposal set.
	 */
	public function test_stable_names_and_core_proposal_rules(): void {
		foreach ( Manifest::all() as $name => $entry ) {
			if ( Manifest::TIER_STABLE === $entry['tier'] || Manifest::TIER_CORE === $entry['tier'] ) {
				self::assertTrue(
					str_starts_with( $name, 'core/' ) || str_starts_with( $name, 'wordpress/' ),
					sprintf( '%s (tier %s) must start with core/ or wordpress/.', $name, $entry['tier'] )
				);
			}
			if ( str_starts_with( $name, 'core/' ) && Manifest::TIER_CORE === $entry['tier'] ) {
				self::assertNotNull( $entry['core_since'], sprintf( 'Core %s must set core_since.', $name ) );
				self::assertNotNull( $entry['proposal'], sprintf( 'Core %s must set proposal.', $name ) );
			}
			if ( str_starts_with( $name, 'core/' ) && Manifest::TIER_STABLE === $entry['tier'] ) {
				self::assertNotNull( $entry['proposal'], sprintf( 'Stable core/ %s must set proposal.', $name ) );
			}
			self::assertTrue( ! empty( $entry['min_wp_version'] ), sprintf( '%s must set min_wp_version.', $name ) );
		}
	}

	/**
	 * P8: every manifest-declared category is single-sourced in Categories.
	 *
	 * The Registrar derives the categories to declare from the manifest (the
	 * `category` field of every entry) and declares them from the
	 * Categories definition table. A manifest entry declaring a category
	 * without a shipped definition would fail closed at declaration time and
	 * then be rejected loudly per ability at Gate 8 — this test surfaces the
	 * mismatch at manifest-rule level instead.
	 */
	public function test_manifest_categories_are_single_sourced(): void {
		$required = Categories::required_slugs();
		self::assertNotEmpty( $required, 'The manifest must declare at least one category.' );
		self::assertSame( $required, array_values( array_unique( $required ) ), 'Derived category slugs must be unique.' );

		foreach ( $required as $slug ) {
			self::assertNotNull(
				Categories::definition( $slug ),
				sprintf( 'Manifest category %s has no single-sourced definition in Categories.', $slug )
			);
		}
	}

	/**
	 * renamed_from collides with no live name.
	 */
	public function test_renamed_from_collides_with_no_live_name(): void {
		$live    = Manifest::names();
		$renamed = array();
		foreach ( Manifest::all() as $name => $entry ) {
			if ( null !== $entry['renamed_from'] ) {
				$renamed[ $name ] = $entry['renamed_from'];
				self::assertNotSame( $name, $entry['renamed_from'], sprintf( '%s must not rename to itself.', $name ) );
			}
		}
		self::assertSame( array(), array_values( array_intersect( $renamed, $live ) ), 'No renamed_from value may collide with a live name.' );
	}

	/**
	 * Every manifest class exists and extends Abstract_Core_Ability.
	 *
	 * Until WP3/WP4 land the real classes, tests/bootstrap.php provides
	 * concrete fixture doubles under the exact FQCNs, so both assertions are
	 * genuinely enforced today.
	 */
	public function test_classes_exist_and_extend_abstract_core_ability(): void {
		foreach ( Manifest::all() as $name => $entry ) {
			self::assertTrue( class_exists( $entry['class'] ), sprintf( '%s: class %s must exist.', $name, $entry['class'] ) );
			self::assertTrue( is_subclass_of( $entry['class'], Abstract_Core_Ability::class ), sprintf( '%s: class %s must extend Abstract_Core_Ability.', $name, $entry['class'] ) );
		}
	}

	/**
	 * Version-sync check.
	 *
	 * composer.json intentionally carries no version field (WP0 finding);
	 * Manifest::VERSION is the single source of truth. It may run ahead of
	 * the newest git tag — a release branch bumps it before the tag is cut —
	 * but must never be older than that tag (CI-sync check), or than the
	 * seed 0.1.0 when no tags exist (as in a shallow, tag-less checkout).
	 */
	public function test_version_not_older_than_newest_git_tag_or_seed(): void {
		$raw     = shell_exec( 'git describe --tags --abbrev=0 2>/dev/null' );
		$tag     = is_string( $raw ) ? (string) preg_replace( '/^v(?=\d)/', '', trim( $raw ) ) : '';
		$floor   = '' === $tag ? '0.1.0' : $tag;
		$message = 'composer.json has no version field; Manifest::VERSION is the source of truth.';
		self::assertTrue(
			version_compare( Manifest::VERSION, $floor, '>=' ),
			sprintf(
				'Manifest::VERSION %1$s is older than %2$s: ',
				Manifest::VERSION,
				'' === $tag ? 'the 0.1.0 seed (no git tags exist)' : 'the newest git tag ' . $tag
			) . $message
		);
	}
}
