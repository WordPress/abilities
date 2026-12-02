# Changelog

All notable changes to this project will be documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased] - TBD

## [0.2.0] - 2026-12-02

### Added

- Backport the three info abilities introduced in WordPress 6.9. Sites that already register them keep their native implementation.

### Changed

- Relaxed the version-sync manifest rule (`bin/verify-manifest.php` and `ManifestTest`) so `Manifest::VERSION` may run ahead of the newest git tag: a release branch can bump the version before its tag is cut. The rule now fails only when the manifest claims a version older than the newest tag, or older than the `0.1.0` seed when no tags exist ([issue #46](https://github.com/WordPress/abilities/issues/46)).
- **Breaking (experimental):** Renamed every experimental-tier ability from the `wp/` namespace to `core-experimental/` so the name itself tells consumers the ability is still in development ([issue #18](https://github.com/WordPress/abilities/issues/18)). Every `wp/<name>` became `core-experimental/<name>` — the twelve experimental abilities: `media-query`, `media-upload`, `media-update`, `media-delete`, `settings-update`, `user-create`, `user-update`, `user-delete`, `terms-query`, `term-create`, `term-update`, `term-delete`. Per the rename protocol (NAME-LIFECYCLE.md) the manifest entries record the old name under `renamed_from` (stamped into each ability's `meta.renamed_from`), the old names stop working with the release carrying this change, and no alias period is offered. Tier values and promise levels are unchanged: `core-experimental/` abilities keep the no-promises experimental tier; `core/` and `wordpress/` semantics are untouched.
- **Breaking:** Moved the `core/content-*` write trio back from tier `stable` to the experimental tier: `core/content-create`, `core/content-update`, and `core/content-delete` became `core-experimental/content-create`, `core-experimental/content-update`, and `core-experimental/content-delete` ([issue #17](https://github.com/WordPress/abilities/issues/17); staging decision per [PR #33](https://github.com/WordPress/abilities/pull/33)). The core proposal ([Trac #66706](https://core.trac.wordpress.org/ticket/66706), WordPress/wordpress-develop PR #16028) is still in review with the shape still moving, so the trio incubates until it lands in core — when the canonical `core/` versions sync back, superseding the experimental copies. Per the rename protocol (NAME-LIFECYCLE.md) the manifest entries record the previous `core/` names under `renamed_from` (stamped into each ability's `meta.renamed_from`); the `core/` names shipped by the 0.1.0 release stop working with the release carrying this change, and no alias period is offered.

## [0.1.0] - 2026-11-10

First tagged release — the initial snapshot of the prototype. The prototype-era entries as they stood at this tag remain in the [CHANGELOG.md at the `v0.1.0` tag](https://github.com/WordPress/abilities/blob/v0.1.0/CHANGELOG.md), the record Packagist serves for this release.

### Changed

- Media and terms abilities set `meta.mcp.public` directly instead of falling back to `meta.public`.

[Unreleased]: https://github.com/WordPress/abilities/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/WordPress/abilities/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/WordPress/abilities/tree/v0.1.0
