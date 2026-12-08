# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

`psr-discovery/http-client-implementations` is the PSR-18 (HTTP Client) candidate registry of the [PSR Discovery](https://github.com/psr-discovery) suite: an ordered list of known `psr/http-client-implementation` packages, each with a version constraint and a closure that builds it. It holds no discovery logic. The engine (`PsrDiscovery\Discover`, `CandidatesCollection`, `CandidateEntity`, the abstract `Implementation`) lives in the separate `psr-discovery/discovery` repo, required here as `^1.0` and read from `vendor/psr-discovery/discovery`.

The other five `*-implementations` repos share this layout, tooling and config file for file. `psr-discovery/all` is a metapackage that requires all six.

## Commands

```bash
composer install
composer test            # pest, phpstan, psalm, rector (dry run), phpcs (dry run), in that order
composer pest            # tests only, random order
composer pest:coverage   # needs pcov or xdebug
vendor/bin/pest tests/Unit/Implementations/Psr18/ClientsTest.php
vendor/bin/pest --filter "prioritizes a preferred candidate"
composer phpstan         # level max + strict rules
composer psalm           # errorLevel 1
composer rector          # dry run; composer rector:fix applies
composer phpcs           # dry run; composer phpcs:fix applies
```

- `tests/Unit/Implementations/Psr18/ClientsTest.php` is the only test file in the whole suite, so it is the model for tests in the sibling repos.
- `composer.lock` is gitignored, so installs always resolve the newest versions the constraints allow.
- php-cs-fixer, rector, phpstan and psalm only look at `src/`. Nothing lints or analyses `tests/`.
- `composer mutate` is defined but Infection is not a dev dependency, so it fails.
- CI (`.github/workflows/`) runs one workflow per tool on PRs and pushes to `1.x`, on PHP 8.2 only, plus `composer validate` and `composer normalize` (keep `composer.json` in normalized key order).
- The dev tools are old majors (Pest 2, PHPStan 1, Psalm 5, Rector 0.15). Psalm 5 caps PHP at 8.3, so on newer PHP `composer install` fails unless you add `--ignore-platform-req=php`. Seen on PHP 8.6: pest and phpstan work (Pest marks every test "deprecated" because of vendor deprecation notices, exit code 0), psalm and rector crash inside vendor code, and php-cs-fixer refuses to run without `PHP_CS_FIXER_IGNORE_ENV=1`. Treat CI as the reference for psalm and rector.

## Architecture

Two files hold everything: `src/Implementations/Psr18/Clients.php` (`final class Clients extends Implementation implements ClientsContract`) and its interface `src/Contracts/Implementations/Psr18/ClientsContract.php`. Keep them in sync.

`PsrDiscovery\` maps to `src/` here and in every other suite package, so these classes share one namespace with the core's. Everything is static and process-global.

Registry API (shown for `Clients`):

- `candidates()` lazily builds the ordered `CandidatesCollection` of implementations that can be constructed with no configuration. Order is priority: the first installed match wins. Mock libraries come first on purpose.
- `allCandidates()` is `candidates()` plus implementations that are recognised but need configuration to construct (their builder is `static fn () => null`). Here it adds nothing beyond `candidates()`. It copies `candidates()` on first call, so later `add()` calls do not reach it.
- `discover()`, `singleton()` and `discoveries()` delegate to `Discover::httpClient()` and `Discover::httpClients()` in the core, unless `use()` supplied an instance.
- `add()`, `prefer()` and `set()` change the candidates collection, then call `use(null)` to drop the cached instance.
- `use(?ClientInterface $instance)` pins an instance. Only the registry's own `discover()` and `singleton()` honour it; `Discover::httpClient()` never looks at it.

What the core does with this class, and what follows from it:

- `Discover` finds the registry through the hard-coded string `'\PsrDiscovery\Implementations\Psr18\Clients'` and calls `candidates()` / `allCandidates()` on it. Renaming the class, its namespace or those methods makes discovery throw `SupportPackageNotFoundException` until `discovery` is changed and released too.
- A candidate matches when `Composer\InstalledVersions::satisfies()` accepts its package name and constraint. The implementation class itself is never checked, and builders name it as a string default (`string $class = '\Vendor\Client'`) so nothing needs it installed. No test or analyser will catch a wrong class name or constructor argument in a builder: verify them against the upstream package.
- `CandidatesCollection` is keyed by package name. Adding a second entry for the same package replaces the first, so two version ranges of one package cannot map to different classes.
- `Discover` remembers the first matched candidate per interface for the rest of the process. `prefer()`, `add()` and `set()` only influence `Discover::httpClient()` when called before its first use.
- `Discover` also keeps the collection object it first received. A test that swaps the registry's private statics by reflection (as `ClientsTest` does) changes what `Clients::candidates()` returns but not what `Discover` iterates, and tests run in random order. Assert on the registry, not on which candidate `Discover` picked.
- Several builders (`symfony/http-client`, `php-http/curl-client`, `nimbly/shuttle` and others) pass `Discover::httpResponseFactory()`, `httpStreamFactory()`, `httpRequestFactory()` or `httpUriFactory()` to the client's constructor. Those calls need the sibling `psr-discovery/http-factory-implementations` package at runtime, which `composer.json` does not require. Without it the builder throws, `Discover` swallows the exception, and the next candidate is tried.

## Changing the candidate list

This is what nearly every change to this repo is.

1. Add or edit a `CandidateEntity::create(package:, version:, builder:)` call in `candidates()` (constructible with no configuration) or `allCandidates()` (needs configuration, builder returns null). Position sets priority. Constraints are written `'^5.0 | ^6.0 | ^7.0'`.
2. Builders follow `static fn (string $class = '\Vendor\Class'): object => new $class()`, passing constructor dependencies as named arguments when needed.
3. Update the "Implementations" lists in `README.md` and add a `CHANGELOG.md` entry.

## Conventions

Enforced on `src/` by php-cs-fixer and rector, so run `composer phpcs:fix` instead of formatting by hand: `declare(strict_types=1)`, `final` classes, Yoda comparisons, `! $x` spacing, static closures, trailing commas in multiline lists, and class members sorted alphabetically within their visibility group (a new method goes in alphabetical position, not at the end).

Commit subjects in the history use `feat:`, `fix:`, `chore:`, `docs:`, `change:` and `release: X.Y.Z`. `CHANGELOG.md` follows Keep a Changelog and credits the contributor and PR. Releases are tagged `X.Y.Z` on `1.x`.

## Known defects (confirmed 2026-12-08; delete entries as they are fixed)

- `prefer()` starts with `self::$candidates ??= CandidatesCollection::create()`. If it is the first call to touch the registry, the default list is never built and discovery returns `null`. The README's "Preferring an Implementation" example hits this.
- The README's "Using a Specific Implementation" section shows `Clients::use('vendor/package')`, but `use()` takes an instance, not a package name.
- The latest tag is `v1.5.0` (every other tag in the suite is unprefixed) and `CHANGELOG.md` has no 1.5.0 entry for the `symfony/http-client` `^8.0` change it contains.
