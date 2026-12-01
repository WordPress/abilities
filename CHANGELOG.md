# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.0] - 2026-11-10

First tagged release. Includes everything listed under [Unreleased] —
the initial snapshot of the prototype.

### Changed

- Media and terms abilities set `meta.mcp.public` directly instead of
  falling back to `meta.public`.

## [Unreleased]

### Changed

- Relaxed the version-sync manifest rule (`bin/verify-manifest.php` and
  `ManifestTest`) so `Manifest::VERSION` may run ahead of the newest git
  tag: a release branch can bump the version before its tag is cut. The
  rule now fails only when the manifest claims a version older than the
  newest tag, or older than the `0.1.0` seed when no tags exist
  ([issue #46](https://github.com/WordPress/abilities/issues/46)).

- **Breaking (experimental):** Renamed every experimental-tier ability from the
  `wp/` namespace to `core-experimental/` so the name itself tells consumers
  the ability is still in development
  ([issue #18](https://github.com/WordPress/abilities/issues/18)). Every
  `wp/<name>` became `core-experimental/<name>` — the twelve experimental
  abilities: `media-query`, `media-upload`, `media-update`, `media-delete`,
  `settings-update`, `user-create`, `user-update`, `user-delete`,
  `terms-query`, `term-create`, `term-update`, `term-delete`. Per the rename
  protocol (NAME-LIFECYCLE.md) the manifest entries record the old name under
  `renamed_from` (stamped into each ability's `meta.renamed_from`), the old
  names stop working with the release carrying this change, and no alias
  period is offered. Tier values and promise levels are unchanged:
  `core-experimental/` abilities keep the no-promises experimental tier;
  `core/` and `wordpress/` semantics are untouched.

- **Breaking:** Moved the `core/content-*` write trio back from tier `stable`
  to the experimental tier: `core/content-create`, `core/content-update`, and
  `core/content-delete` became `core-experimental/content-create`,
  `core-experimental/content-update`, and `core-experimental/content-delete`
  ([issue #17](https://github.com/WordPress/abilities/issues/17); staging
  decision per [PR #33](https://github.com/WordPress/abilities/pull/33)). The
  core proposal ([Trac #66706](https://core.trac.wordpress.org/ticket/66706),
  WordPress/wordpress-develop PR #16028) is still in review with the shape
  still moving, so the trio incubates until it lands in core — when the
  canonical `core/` versions sync back, superseding the experimental copies.
  Per the rename protocol (NAME-LIFECYCLE.md) the manifest entries record the
  previous `core/` names under `renamed_from` (stamped into each ability's
  `meta.renamed_from`); the `core/` names shipped by the 0.1.0 release stop
  working with the release carrying this change, and no alias period is
  offered.

### Added

- Backport the three info abilities introduced in WordPress 6.9. Sites that already register them keep their native implementation.

- Repository scaffold and tooling: Composer contract for `wordpress/abilities`
  (type `library`, zero runtime dependencies, PSR-4 `WordPress\Abilities\` →
  `src/`), WPCS and PHPStan lint configs (`composer run lint:phpcs`,
  `composer run lint:phpstan`), real manifest rule enforcement —
  `bin/verify-manifest.php` (`composer run verify:manifest`), a CLI mirror
  of `ManifestTest` applying the §8.3 rules (tier/prefix rules, name
  uniqueness, rename-lineage collisions, class existence and inheritance,
  category single-sourcing, version sync) — the coreify round-trip gate as
  `composer run verify:coreify`, and a CI workflow wired for phpcs,
  phpstan, the manifest rule gate, the coreify round-trip check, and the
  dual wp-env PHPUnit matrix.
- Engine components under `src/`:
  - `Manifest` — the static inventory of shipped abilities (name, class,
    category, tier, version floors, required core features, rename lineage,
    proposal paper trail). What exists; when it's on is consumer policy.
  - `Registrar` — opt-in, idempotent, timing-aware registration through the
    Abilities API (`register_all()` / `register()`), with version gating,
    skipping of abilities core already provides (the skip precedes consumer
    selection, so a `filter` or `public_only` can never veto a core-provided
    name), consumer-side selection args, and provenance meta stamping
    (`source`, `package_version`, `stability`). The package never registers itself.
  - `Abstract_Core_Ability` — the core-landing-ready base class all
    abilities extend (self-contained, closures, core coding style, text
    domain `default`).
- Ability category ownership and opt-out: the Registrar derives the ability
  categories the manifest declares (the `category` field of every entry) and
  registers them itself, hooked at priority 20 on
  `wp_abilities_api_categories_init` from both `register_all()` and
  `register()`, so a pre-7.2 WordPress (whose only ability categories are
  `site` and `user`) accepts the package's registrations without the
  consumer backfilling categories. The definitions are single-sourced in
  `WordPress\Abilities\Categories` (shipped by composer autoload), replacing
  the test-fixture constant previously used as the only definition source.
  The declaration is a guarded no-op (`wp_has_ability_category()`) wherever
  the host already provides the category — a 7.2+ core, a trunk-snapshot
  consumer API, or a consumer registering its own — and consumers can
  decline the package's declarations entirely with the
  `wordpress_abilities_declare_categories` filter (return false to own every
  category registration yourself).
- Loud missing-category rejection: when `wp_register_ability()` returns null
  for an ability whose manifest-declared category is not registered — e.g. after
  opting out of the package's declarations, or when
  `wp_abilities_api_categories_init` has already fired without declaring the
  category — the Registrar now fires `_doing_it_wrong()` naming the missing
  category, instead of returning silently. All other Gate-8 rejections stay
  silent (core logs its own reason).
- Initial abilities:
  - `core/content-query` — tier `core`: backport of the readonly content
    query ability as landed in WordPress core 7.2 (`core_since: 7.2`). Served
    by the package under the same name on older WordPress, skipped by the
    Registrar wherever core provides it; satisfies the `show_in_abilities`
    support feature via a polyfill where core lacks it.
- Write content abilities `core/content-create`, `core/content-update`,
  and `core/content-delete` — tier `stable` (core-destined, proposal
  filed): faithful ports of the create,
  update, and trash-or-delete content abilities from
  [WordPress/ai PR #1025](https://github.com/WordPress/ai/pull/1025) by
  @jorgefilipecosta, on this package's dotted field paths
  (`title.raw`, `content.raw`, `excerpt.raw`, `author.slug`, `date.local`,
  `date.gmt`); the shared write logic lives in
  `WordPress\Abilities\Content\Abstract_Content_Write`.
- Test infrastructure: PHPUnit suites (`ManifestTest`, `RegistrarTest`,
  per-ability tests with permission negative/positive coverage on every gate
  path), and a dual wp-env matrix — WordPress trunk and latest stable —
  running against the core-provided Abilities API on both (WordPress 6.9+
  ships it in core; a hard bootstrap guard enforces that premise).
- `wp/media-query` — tier `experimental` (incubating under the `wp/` prefix:
  no name or schema promises until it files a core proposal): faithful port
  of the read-only media query ability from
  [WordPress/ai PR #1098](https://github.com/WordPress/ai/pull/1098) by
  @jorgefilipecosta. Reads media library items: a single item by ID, or a
  paginated collection (`media`/`total`/`total_pages`) filtered by search
  (titles, captions, descriptions, and file names), media type, MIME type,
  parent, author, include/exclude, and status; `fields` selects the returned
  subset (always with the ID) with a lean default set, and raw fields require
  edit access. Keeps the PR's documented attachments-endpoint quirks: totals
  count items withheld from the caller; `exclude` is ignored when `include`
  is given; MIME types the site does not allow are ignored; a queryable but
  forbidden status reports `media_invalid_param`; a missing item is denied
  like an unreadable one; and the generated caption of a password-protected
  item stays gated while its rendered description is not. Ships with the
  package-authored `media` ability category (core trunk has no media category
  to copy).
- `wp/settings-update` (WordPress/ai PR #764): tier `experimental` — writes
  the settings `core/settings-get` reads (except the read-only `url` and
  `email`) from a map of setting name to new value; `null` resets a setting
  with a registered default to that default; all-or-nothing validation runs
  sanitize → privacy → stored-value checks before any write, so an error
  leaves every setting unchanged (**intentionally stricter than the settings
  endpoint**, which writes what it can); the answer holds only the updated
  settings, as `core/settings-get` reads them. Requires `manage_options`; the
  privacy policy page additionally requires `manage_privacy_options`. Not
  registered when every exposed setting is read-only. Extends the PR #2
  `Settings_Get` port's shared exposed-settings snapshot (the upstream keeps
  both abilities in one class); its companion `core/settings-get` changes
  (endpoint names, stored-value sanitizing/omission) were already in the PR #2
  backport.
- `wp/media-upload` / `wp/media-update` / `wp/media-delete` — tier
  `experimental` (incubating under the `wp/` prefix, no name or schema
  promises until they file a core proposal): faithful ports of the media
  write abilities from [WordPress/ai PR #1104](https://github.com/WordPress/ai/pull/1104)
  by @jorgefilipecosta, building on the `wp/media-query` field projection —
  written attachments are answered through the same contract, in the edit
  context. Upload takes a file as base64 `data` with a `filename` (plus
  title, caption, description, alt text, parent post, author, status, slug,
  and date) or the `url` of a publicly reachable image (parent post only,
  `open_world: true`, download capped at the site's upload size); update
  takes an `id` and the same fields (the status is validated against the
  attachment, so `inherit` can be kept); delete trashes an `id` — an error
  unless the site enables media trash (`MEDIA_TRASH`) — or deletes it and
  its files permanently with `force`, returning the item under `previous`.
  Every write re-checks its capability inside the execute callback so the
  error can name the refused field, and the delete capability is re-checked
  right before removal. Ships with the package-authored `media` ability
  category (core trunk has no media category to copy).
- `wp/terms-query` — tier `experimental` (incubating under the `wp/` prefix,
  no name or schema promises until it files a core proposal): faithful port
  of the read-only terms query ability from
  [WordPress/ai PR #1099](https://github.com/WordPress/ai/pull/1099) by
  @jorgefilipecosta. Reads the terms of taxonomies exposed to abilities — a
  single term by ID (optionally guarded by `taxonomy`) or by `taxonomy` +
  `slug`, or a paginated collection (`terms`/`total`/`total_pages`) filtered
  by search, include, exclude, hierarchical parent, post, and emptiness;
  `fields` selects the returned subset (always with the ID) with a lean
  default set that omits the description and link, and `parent` only for
  hierarchical taxonomies. Keeps the PR's documented term-endpoint quirks: a
  missing, hidden, or taxonomy-mismatched term is denied like an unreadable
  one (so terms cannot be probed), and the `post` filter's specific errors
  come from the execute callback while the permission callback stays generic.
  The taxonomies are exposed through the `show_in_abilities` opt-in — the
  new `taxonomy_show_in_abilities` support feature (native detection, with a
  polyfill marking the built-in `category` and `post_tag` on the cores that
  lack the flag — verified: all currently supported ones, 7.1 stable and
  7.2-beta3 included), served through the content category.
- `wp/term-create` / `wp/term-update` / `wp/term-delete` — tier `experimental`
  (incubating under the `wp/` prefix, no name or schema promises until they
  file a core proposal): faithful ports of the term write abilities from
  [WordPress/ai PR #1103](https://github.com/WordPress/ai/pull/1103) by
  @jorgefilipecosta, building on the `wp/terms-query` field projection —
  written terms are answered through the same contract, limited by `fields`
  with the ID always included (and `parent` only for hierarchical
  taxonomies). Create takes a taxonomy and a name, plus optional slug,
  description, and parent (hierarchical only); update takes an id and the
  values to change; delete takes an id and `force`, which must be true
  because terms cannot be trashed, and returns `{ deleted, previous }`.
  On update and delete, `taxonomy` is an optional guard, and a term outside
  it is denied like a missing one. The floors mirror the term endpoints:
  creating needs `edit_terms` in a hierarchical taxonomy or `assign_terms`
  in a flat one (so a contributor can create tags but not categories),
  updating needs `edit_term`, deleting needs `delete_term`; the default
  category cannot be deleted (core's capability mapping denies the cap, and
  `wp_delete_term()` refuses the term). Rides the same
  `taxonomy_show_in_abilities` opt-in and content category as the query.
- `show_in_rest` exposure flag on the three tier-core backports
  (`core/content-query`, `core/settings-get`, `core/users-query`): their
  `ability_meta()` now sets the flag explicitly under a `// Package:` marker,
  so the abilities stay exposed over core's REST abilities routes on every
  supported WordPress (6.9+) — core's own registration omits the flag and
  relies on `meta.public` seeding it, which WordPress 7.1+ only does. The same
  accommodation the AI plugin's synced copies carry with their `// Plugin:`
  marker, made once in the package; the coreify round-trip gate tolerates
  exactly this marked line and nothing more (a `PKG_META_ACCOMMODATIONS` map:
  `--reverse` re-injects the flag into regenerated backports, forward drops it
  behind `// Package:`-verified markers), and the trio tests pin
  `meta.show_in_rest === true` with the high-level `public` meta unchanged.
### Changed

- `core/users-query` (**breaking**, core trunk r65002): the flat `registered_date`
  output field became a `registered` object with dotted sub-fields —
  `registered.site` (the site's timezone) and `registered.gmt` (UTC), both
  null-on-unusable-stored-date ISO 8601 strings — and the `fields` input now
  accepts dotted paths via `get_field_paths()`/`is_field_requested()`
  (`rest_is_field_included()`): requesting `registered` returns both sub-fields,
  a sub-field path returns only that one, and the `fields` input `enum` lists
  the dotted paths. Synced with the AI plugin's 1.5.0 copies; the fixture and
  the backport are regenerated through `tools/coreify.php --reverse`.
- `core/content-query` (core trunk r65075-era): the author-visibility rework —
  `get_visible_author()` resolves an author through one memoized rule per query
  (`$visible_authors`), with an `edit_user` capability branch and the posts
  count restricted to publicly viewable post types exposed through
  `show_in_abilities`; the `author` field nulls `name`/`slug` when the current
  user may not see the author. The `where.author_slug` string filter became a
  `where.author` object with `id`/`slug` (error paths `where[author]`,
  `where[author][id]`, `where[author][slug]`); a slug that names no user, a user
  the current user may not see, or an `id`/`slug` pair naming different users
  match no post (an empty page, not an error). The `date.local` output path
  became `date.site`, and the class ships trunk's `array_all()`/`array_any()`
  calls (runtime-safe: core's own compat polyfills cover PHP < 8.4 — the plugin
  copies swap in loops only against its static-analysis stubs).
- Trunk fixture snapshots: content and users refreshed from today's
  wordpress-develop trunk (the r65075-/r65002-era classes; settings was already
  current) with refreshed provenance headers, regenerating both backports
  through `coreify --reverse` — the §7.0 `show_in_rest` `// Package:` meta
  accommodation survives regeneration by design.

### Removed

- `wp/post-create` — the self-authored experimental write-ability prototype
  was dropped before any publish: the initial manifest carries only faithful
  ports of existing abilities. Went away together with review finding S2
  (an unchecked null `post_status` reaching `wp_insert_post`), which is
  removed with the file rather than fixed.
- The Abilities API fixture shim (the `tests/Fixtures/abilities-api/`
  shim classes and the mu-plugin loader), resolving KNOWN-ISSUES §3:
  the Abilities API ships in WordPress core since 6.9, so the tests assume
  the core-provided API — enforced by a hard bootstrap guard — instead of
  provisioning one. The tracked trunk snapshots under
  `tests/Fixtures/abilities-api/abilities/` remain as the coreify
  round-trip reference.
