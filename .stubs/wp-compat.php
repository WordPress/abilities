<?php
/**
 * PHPStan stubs for PHP 8.x functions polyfilled by WordPress core.
 *
 * WordPress core polyfills these functions in `wp-includes/compat.php` well
 * below this package's WordPress 6.9 floor, but `php-stubs/wordpress-stubs`
 * omits native PHP polyfills (see php-stubs/wordpress-stubs#100). This file
 * is referenced via `scanFiles` in `phpstan-src.neon.dist` when analysing
 * runtime code against `phpVersion: 70400` so WP-polyfilled functions are
 * recognized while unpolyfilled PHP 8.x functions remain errors.
 *
 * Dev tooling only: never autoloaded, never shipped.
 *
 * @package WordPress\Abilities
 */

namespace {

	/**
	 * Polyfilled by WordPress core since 5.9.0.
	 *
	 * @param string $haystack The string to search in.
	 * @param string $needle   The substring to search for.
	 * @return bool
	 */
	function str_contains( string $haystack, string $needle ): bool {
		return false;
	}

	/**
	 * Polyfilled by WordPress core since 5.9.0.
	 *
	 * @param string $haystack The string to search in.
	 * @param string $needle   The substring to search for.
	 * @return bool
	 */
	function str_starts_with( string $haystack, string $needle ): bool {
		return false;
	}

	/**
	 * Polyfilled by WordPress core since 5.9.0.
	 *
	 * @param string $haystack The string to search in.
	 * @param string $needle   The substring to search for.
	 * @return bool
	 */
	function str_ends_with( string $haystack, string $needle ): bool {
		return false;
	}

	/**
	 * Polyfilled by WordPress core since 6.5.0.
	 *
	 * @param array<mixed> $arr The array being evaluated.
	 * @return bool
	 */
	function array_is_list( array $arr ): bool {
		return false;
	}

	/**
	 * Polyfilled by WordPress core since 6.8.0.
	 *
	 * @template TKey of array-key
	 * @template TValue
	 * @param array<TKey, TValue>            $arr      The array to search.
	 * @param callable(TValue, TKey=): mixed $callback The callback function to run for each element.
	 * @return TValue|null
	 */
	function array_find( array $arr, callable $callback ) {
		return null;
	}

	/**
	 * Polyfilled by WordPress core since 6.8.0.
	 *
	 * @template TKey of array-key
	 * @template TValue
	 * @param array<TKey, TValue>            $arr      The array to search.
	 * @param callable(TValue, TKey=): mixed $callback The callback function to run for each element.
	 * @return TKey|null
	 */
	function array_find_key( array $arr, callable $callback ) {
		return null;
	}

	/**
	 * Polyfilled by WordPress core since 6.8.0.
	 *
	 * @template TKey of array-key
	 * @template TValue
	 * @param array<TKey, TValue>            $arr      The array to check.
	 * @param callable(TValue, TKey=): mixed $callback The callback function to run for each element.
	 * @return bool
	 */
	function array_any( array $arr, callable $callback ): bool {
		return false;
	}

	/**
	 * Polyfilled by WordPress core since 6.8.0.
	 *
	 * @template TKey of array-key
	 * @template TValue
	 * @param array<TKey, TValue>            $arr      The array to check.
	 * @param callable(TValue, TKey=): mixed $callback The callback function to run for each element.
	 * @return bool
	 */
	function array_all( array $arr, callable $callback ): bool {
		return false;
	}
}
