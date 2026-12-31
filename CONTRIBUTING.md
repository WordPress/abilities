# Contributing

PR review enforces the rules in this document. They exist to keep abilities
**canonical** (one implementation per ability), **core-landing-ready** (no
consumer fingerprints in the code), and **safe to consume** (promises that
match the tier system in [NAME-LIFECYCLE.md](NAME-LIFECYCLE.md)).

## Review rules

### Coding standards

- Code follows the **WordPress core coding standards** (enforced by WPCS via
  `composer run lint:phpcs`).
- The text domain is **`default`** for every translatable string in an
  ability (labels, descriptions).
- Static analysis must pass `composer run lint:phpstan` (PHPStan +
  phpstan-wordpress).

### Abilities are written core-landing-ready

Abilities are self-contained classes with closures for callbacks, no plugin
helpers, no AI plumbing, no runtime dependencies — nothing that would need to
be unwound when the ability lands in core. Landing in core (and backporting
from it) should be a mechanical transform, not a port. A PR that bakes a
consumer's quirks into an ability's logic will not be merged; consumer
differences belong in the consumer.

### Canonical schema single-source

Consumers may never fork an ability's schema, and neither may this repo drift
for a consumer's sake: **a PR that changes a canonical ability's schema to
work around a consumer's (e.g. AI client model) incompatibility is rejected.**
Fix the AI client, or add a consumer-side adapter — never change the
canonical ability.

### Annotation semantics

`@since` has two meanings, split by file provenance:

- **Authored files** — everything outside the coreified backports: the
  engine (`Manifest`, `Registrar`, `Abstract_Core_Ability`), the
  experimental-tier abilities, and the Info backport wrappers. `@since`
  records the package version that introduced the symbol. While developing
  unreleased changes, write the placeholder `@since n.e.x.t`; the release
  sweep resolves it to the release version (see the Releasing checklist).
- **Coreified backport files** (class-based core backports generated via
  `tools/coreify.php` — e.g. `Content_Query`, `Settings_Get`, `Users_Query` —
  plus `Abstract_Content_Write`). `@since` mirrors upstream WordPress core
  provenance and never carries a package version. A placeholder there (`x.x.x`
  or `n.e.x.t`) means the upstream source was still pre-release; resolve it
  against the core fixture when upstream settles its version, not with the
  package version at release time.

The package vintage of ability *names* lives in the manifest (tier,
`min_wp_version`, `core_since`, `renamed_from`); docblocks do not duplicate
it.

### Every `core/` ability links a ticket

Ability names are adopted with a paper trail: a `core/`-prefix or `core`-tier
ability must link a core trac/GitHub ticket, recorded in its manifest entry's
`proposal` field. Experimental (`core-experimental/`) abilities don't need one yet; filing
it is part of promotion. Promotions and renames follow the promotion path and
rename protocol in [NAME-LIFECYCLE.md](NAME-LIFECYCLE.md).

### Per-ability test requirements

Every ability PR ships tests that:

- register through the `Registrar` and assert input/output schemas;
- cover **permission negative and positive on every gate path** — the
  request-level capability floor and any row/status-level checks — including
  fail-closed behavior on malformed or unknown input;
- test `execute` against WordPress in `wp-env` (using core test factories and
  real registry state).

Write abilities additionally document their annotations (`readonly`,
`idempotent`, `destructive`) and their `required_capabilities` floor.

### Renames: no aliases, reviewers reject alias PRs

Renames follow the rename protocol: the new name enters the manifest in the
same release the old name leaves it, the entry records `renamed_from`, and
the CHANGELOG notes the break. PRs that add an alias, shim, or parallel
registration under the old name are **rejected** — no exceptions, ever.

### Changelog

- Every PR with a notable change adds its entry to `[Unreleased]` in
  `CHANGELOG.md` at PR time, under a Keep a Changelog group (`Added`,
  `Changed`, `Removed`). Adding as you go keeps releases mechanical: a
  release retitles the section, it never reconstructs what landed.
- A release converts `[Unreleased]` to `## [X.Y.Z] - <date>` and leaves a
  fresh empty `[Unreleased]` above it.
- Released sections are never edited — the tag's own `CHANGELOG.md` is
  the permanent record for a version.

## What CI checks

- `php-lint` — PHP 7.4 syntax check (`php -l`) across shipped runtime files
  (`src/` and `wordpress-abilities-loader.php`).
- `phpcs` — WordPress-Core coding standards (text domain `default`) plus
  `PHPCompatibilityWP` (`7.4-`) on shipped runtime code.
- `phpstan` — PHPStan + `phpstan-wordpress` across both `phpstan.neon.dist`
  (full suite) and `phpstan-src.neon.dist` (PHP 7.4 floor on runtime code).
- `verify:manifest` (the `bin/verify-manifest.php` gate) + `ManifestTest` —
  the manifest rules from both runtimes: tier/prefix rules, name uniqueness,
  rename lineage (`renamed_from` collides with no live name and never renames
  to itself), class existence (`extends Abstract_Core_Ability`), category
  single-sourcing, and version sync (`Manifest::VERSION` is the single source
  of truth — `composer.json` deliberately carries no version field. It may run
  ahead of the newest git tag, so a release branch can bump it before the tag
  is cut, but must never be older than that tag, or than the `0.1.0` seed when
  no tags exist).
- `verify:coreify` — the coreify round-trip gate (`tools/coreify.php
  --check`), for every backport declared in `PROFILES` in `tools/coreify.php`:
  reverse of each core fixture followed by forward must reproduce the original
  core file, and the reverse output must match the package file modulo
  whitespace and comments. A new tier-core backport adds its profile to
  `PROFILES` in `tools/coreify.php`.
- PHPUnit across the configured `wp-env` matrix (see
  [`.github/workflows/ci.yml`](.github/workflows/ci.yml) — each `.wp-env.*.json`
  environment exercises the suite against a core-provided Abilities API).

## Local workflow

```bash
composer install
composer run lint:phpcs
composer run lint:phpstan
composer run verify:manifest
composer run verify:coreify
composer test                # requires WP_TESTS_DIR or WP_PHPUNIT__TESTS_DIR; see wp-env below
```

### Running the tests in wp-env

`composer test` runs `phpunit` directly on the host, which requires a local WordPress core test suite pointed to by `WP_TESTS_DIR` or `WP_PHPUNIT__TESTS_DIR` (see `tests/bootstrap.php`). Locally and in CI, PHPUnit runs inside `wp-env` (pinned in `package.json`) using `.wp-env.stable.json` (latest stable WordPress), `.wp-env.trunk.json` (WordPress trunk) and `.wp-env.6.9.json` (WordPress 6.9, the minimum supported version):

```bash
npm ci

# Latest stable WordPress:
npx wp-env start --config=.wp-env.stable.json --update
npx wp-env run tests-cli --config=.wp-env.stable.json bash -c "cd wp-content/plugins/wordpress-abilities && vendor/bin/phpunit"

# WordPress trunk:
npx wp-env start --config=.wp-env.trunk.json --update
npx wp-env run tests-cli --config=.wp-env.trunk.json bash -c "cd wp-content/plugins/wordpress-abilities && vendor/bin/phpunit"

# WordPress 6.9 (minimum supported version):
npx wp-env start --config=.wp-env.6.9.json --update
npx wp-env run tests-cli --config=.wp-env.6.9.json bash -c "cd wp-content/plugins/wordpress-abilities && vendor/bin/phpunit"
```

Pass the same `--config` flag to every `wp-env` call (`start`, `run`, `stop`, `destroy`), because the repository has no default `.wp-env.json` and `run` re-resolves the environment from `--config`. Test against every configured `.wp-env.*.json` environment before submitting a PR (`vendor/` comes from the host `composer install` mapped into `wp-content/plugins/wordpress-abilities`).

### Trying the abilities on a local site

This package is a Composer library (`"type": "library"`), not a WordPress plugin — cloning it directly into `wp-content/plugins/` will not register a plugin in WordPress. To try the manifest abilities on a local WordPress 6.9+ site (for example alongside an MCP or AI consumer plugin), symlink the test bridge plugin into your test site's plugins directory and activate **WordPress Abilities Bridge** in wp-admin → Plugins:

```bash
ln -s /path/to/wordpress-abilities/tools/wordpress-abilities-bridge \
      ~/LocalWP/YOUR-SITE/app/public/wp-content/plugins/wordpress-abilities-bridge
```

The bridge plugin is **for local testing only** — never ship or use it in production. See [`tools/wordpress-abilities-bridge/README.md`](tools/wordpress-abilities-bridge/README.md) for copy/zip instructions, path overrides (`WP_ABILITIES_PACKAGE_PATH` / `wp_abilities_bridge_package_path`), and verification details.

## Merging PRs

All members of the [abilities-maintainers team](https://github.com/orgs/WordPress/teams/abilities-maintainers) within the WordPress org on GitHub have the ability to review and merge PRs.  If you are not a maintainer but have reviewed a PR and are confident in the code, approve the PR and comment pinging @wordpress/abilities-maintainers or a specific maintainer who has been involved in the PR.  Once a maintainer confirms there are no objections, you are free to merge the PR into `main`.

Most PRs will be automatically assigned a release milestone, but please make sure your merged PR was assigned one.  Doing so creates the historical legacy of what code landed when, and makes it possible for all project contributors (even non-technical ones) to access this information.

## Joining the abilities-maintainers team

If you have 2-3 meaningful accepted contributions, ask in the [#core-ai Slack channel](https://wordpress.slack.com/archives/C08TJ8BPULS) to get added to a specific section of the CODEOWNERS file so you're auto-assigned for PR reviews.

If you have 3-5 meaningful PR reviews after being added to CODEOWNERS, ask in the [#core-ai Slack channel](https://wordpress.slack.com/archives/C08TJ8BPULS) to get added to the abilities-maintainers team.

## Closing PRs

Sometimes, a PR may not be mergeable, no matter how much additional effort is applied to it (e.g. out of scope).  In these cases, it’s best to communicate with the contributor graciously while describing why the PR was closed, this encourages productive future involvement.

Make sure to:

1. Thank the contributor for their time and effort.
2. Fully explain the reasoning behind the decision to close the PR.
3. Link to as much supporting documentation as possible.

If you’d like a template to follow:

> Thanks \_\_\_\_ for the time you’ve spent on this PR.
>
> I’m closing this PR because \_\_\_\_. To clarify further, \_\_\_\_.
>
> For more details, please see \_\_\_\_ and \_\_\_\_.

## Releasing

The following can be copied into a [new, blank GitHub issue](https://github.com/WordPress/abilities/issues) whose title is formatted as `Release version X.Y.Z`.  Once the issue is submitted, the checklist in the body of the issue should be followed to release a new version of the Abilities package.  All references to `X.Y.Z` below should be updated to the actual release version number.

```
This issue is for tracking changes for the X.Y.Z release.  Target release date: **DD Month YYYY.**

## Pre-release steps

- [ ] Review and merge #.

## [Release steps](https://github.com/WordPress/abilities/blob/main/CONTRIBUTING.md#releasing)

- [ ] Branch: Starting from `main`, cut a release branch named `release/X.Y.Z` for your changes.
- [ ] Version bump: Bump the version number in `tools/wordpress-abilities-bridge/wordpress-abilities-bridge.php` and `src/Manifest.php` if it does not already reflect the version being released.
- [ ] Update `@since`: Resolve authored-file `@since n.e.x.t` placeholders to the release version, and confirm no `n.e.x.t` or `x.x.x` placeholder remains anywhere in `src/`. Coreified backport annotations follow upstream core versions and never carry the package version — see "Annotation semantics" above.
- [ ] Changelog: Convert `[Unreleased]` in `CHANGELOG.md` to `## [X.Y.Z] - <today's date>`, leaving a fresh empty `[Unreleased]` section above it (see "Changelog" above).
- [ ] Readme updates: Make any other readme changes as necessary in `README.md`.
- [ ] Merge release PR: Make a non-fast-forward merge from your release branch to `main` (or merge the pull request).
- [ ] Test: Check the [CI checks](https://github.com/WordPress/abilities/actions/workflows/ci.yml) are passing.  Only proceed if everything tests successfully.
- [ ] Release: Create a [new release](https://github.com/WordPress/abilities/releases/new), naming the tag and the release `vX.Y.Z` (with the `v` prefix), and targeting the `main` branch.  Paste the changelog for the release from [`CHANGELOG.md`](https://github.com/WordPress/abilities/blob/main/CHANGELOG.md) into the body of the release and include a link to `[View all items closed in the milestone](https://github.com/WordPress/abilities/milestone/#?closed=1)`.  The release should now appear under [releases](https://github.com/WordPress/abilities/releases).

## Post-release steps

- [ ] Packagist: Verify [packagist.org/packages/wordpress/abilities](https://packagist.org/packages/wordpress/abilities) shows the new version. The listing auto-updates from the GitHub tag; if stale after a few minutes, click **Update** on the package page.
- [ ] Close milestone: Edit the [milestone](https://github.com/WordPress/abilities/milestone/#) with release date (in the `Due date (optional)` field) and link to GitHub release (in the `Description field`), then close the milestone.
- [ ] Punt incomplete items: If any open issues or PRs which were milestoned for `X.Y.Z` do not make it into the release, update their milestone to `X.Y.Z+1`, `X.Y+1.0`, `X+1.0.0` or `Future Release`.
- [ ] Announce: Publish release announcement post on Make/AI, cross-posting to Make/Core and Make/Test ([example](https://make.wordpress.org/ai/2025/11/27/announcing-the-ai-experiments-plugin-v0-1-0/)).
- [ ] Profile badges: Grant new contributors the `Core AI Contributor` [profile badge](https://make.wordpress.org/ai/wp-admin/tools.php?page=profile-badges).
- [ ] Update handbook: Update the [AI handbook](https://make.wordpress.org/ai/handbook/projects/) with the latest from the package, including the package overview, features, the upcoming version milestone links, and links to the new release and announcement post.
```
