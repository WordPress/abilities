# Changelog

All notable changes to this project will be documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased] - TBD

### Added

- A global selection filter, `wordpress_abilities_select`, consulted for every candidate ability at its registration moment, after the core stand-down: veto with `false`, pass through with the seeded `$keep`, and core-provided names are never consulted ([#54](https://github.com/WordPress/abilities/issues/54)).

### Removed

- **Breaking:** Dropped the `$args` selection policy from `Registrar::register_all()` and `Registrar::register()`, including `public_only`: selection now resolves wholly through the global `wordpress_abilities_select` filter, so repeated or competing registration calls produce an identical outcome regardless of which consumer calls first. Site-level exposure scoping moves to the consumer's transport layer ([#54](https://github.com/WordPress/abilities/issues/54)).

### Fixed

- Queue deferred `wp_abilities_api_init` ability registrations in `Registrar::register_all()` and `Registrar::register()` at priority `99` (instead of default `10`) so core, host, and plugin registrars claim manifest names first and Gate 2 yields without conflict ([issue #63](https://github.com/WordPress/abilities/issues/63)).

## [0.2.0] - 2026-12-02

### Added

- Backport the three info abilities introduced in WordPress 6.9. Sites that already register them keep their native implementation ([#36](https://github.com/WordPress/abilities/pull/36)).

### Changed

- **Breaking (experimental):** Renamed every experimental-tier ability from the `wp/` namespace to `core-experimental/`. Each ability's manifest entry records the old name under `meta.renamed_from` ([#33](https://github.com/WordPress/abilities/pull/33)).
- **Breaking:** Moved the three `core/content-*` write abilities back from tier `stable` to the experimental tier (`core-experimental/` namespace) ([#39](https://github.com/WordPress/abilities/pull/39)).
- Relaxed the version-sync manifest rule (`bin/verify-manifest.php` and `ManifestTest`) so it only fails when the manifest claims a version older than the newest tag ([#48](https://github.com/WordPress/abilities/pull/48)).

## [0.1.0] - 2026-11-10

First tagged release — the initial snapshot of the prototype. The prototype-era entries as they stood at this tag remain in the [CHANGELOG.md at the `v0.1.0` tag](https://github.com/WordPress/abilities/blob/v0.1.0/CHANGELOG.md).

### Changed

- Media and terms abilities set `meta.mcp.public` directly instead of falling back to `meta.public`.

[Unreleased]: https://github.com/WordPress/abilities/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/WordPress/abilities/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/WordPress/abilities/tree/v0.1.0
