# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

`psr-discovery/http-client-implementations` is the PSR-18 (HTTP Client) candidate registry of the [PSR Discovery](https://github.com/psr-discovery) suite: an ordered list of known `psr/http-client-implementation` packages, each with a version constraint and a closure that builds it. It holds no discovery logic. The engine (`PsrDiscovery\Discover`, `CandidatesCollection`, `CandidateEntity`, the abstract `Implementation`) lives in the separate `psr-discovery/discovery` repo, required here as `^1.3` and read from `vendor/psr-discovery/discovery`.

The other seven `*-implementations` repos share this layout, tooling and config file for file. `psr-discovery/all` is a metapackage that requires all eight.

## Commands

```bash
composer install
composer test            # pest, phpstan, psalm, rector (dry run), phpcs (dry run), in that order
composer pest            # tests only, random order
composer pest:coverage   # fails below 90% line coverage, writes coverage/clover.xml; needs pcov or xdebug
composer pest:mutate     # mutation testing, not part of composer test
vendor/bin/pest tests/Unit/Implementations/Psr18/ClientsTest.php
vendor/bin/pest --filter "prioritizes a preferred candidate"
composer phpstan         # level max + strict rules
composer psalm           # errorLevel 1
composer rector          # dry run; composer rector:fix applies
composer phpcs           # src and tests, dry run; composer phpcs:fix applies
```

- Tests are in two files under `tests/Unit/Implementations/Psr18/`. `ClientsTest.php` swaps the registry's candidates for one fake client in `beforeEach`, in a collection each for `candidates()` and `allCandidates()`, as the registry keeps them (one shared object would take the listed candidates into `candidates()`); `CandidatesTest.php` keeps the default candidates. The registry and `Discover` keep process-global static state and Pest runs in random order, so both files reset both by reflection. Keep that when adding tests. `tests/Fixtures/cakephp.php` declares a stand-in for CakePHP's client, so that builder can run without `cakephp/http` installed. It proves the class name and interface, not the constructor.
- The implementations the registry can build are dev dependencies, so the suite runs the real builders. For each package in the `installed implementations` dataset, a test builds the candidate, prefers it, and expects `Discover::httpClient()` to return the same class. That fails for a wrong class name, a wrong constructor call, and a version range that excludes the installed release. Not covered this way: `cakephp/http`, which the fixture stands in for because no stable release installs next to the others on PHP 8.2 (4 needs `laminas/laminas-httphandlerrunner` 1, which stops at PHP 8.1, and 5 needs `laminas/laminas-diactoros` 3 where `joomla/http` 3 needs 2); and the candidates that need configuration, which are never built.
- `require-dev` asks for `php-http/socket-client` `^2.1` although the registry accepts `^2.0`. Releases 2.0.0 and 2.0.1 declare `provide: psr/http-client`; an install that prefers the lowest versions or ignores PHP requirements can pick one of them and remove the real `psr/http-client`, after which `Clients` no longer loads. `nyholm/psr7` is there so the builders that ask `Discover` for PSR-17 factories get one.
- `require-dev` allows `guzzlehttp/guzzle` `^7.0 || ^8.0`, but every install here resolves Guzzle 7, because `php-http/guzzle7-adapter` requires it, and `psr/http-message` 1. The `^8.0` term of the Guzzle candidate is built only by the integration tests, in the cells that install Guzzle 8, and so only by the `Integration` job that `Required` does not wait for. Read that job on a pull request that touches the Guzzle builder.
- `composer.lock` is gitignored, so installs always resolve the newest versions the constraints allow.
- `mise.toml` pins PHP 8.2, the version CI lints and analyses on. Run `mise trust` once in this checkout.
- php-cs-fixer formats `src/` and `tests/`. Rector, PHPStan and Psalm only look at `src/`.
- `composer pest:coverage` fails below 90% line coverage and writes the Clover report CI reads, `coverage/clover.xml` (gitignored). The suite covers every line of `src/`; the minimum leaves a contribution some room and is not the target. `composer pest:mutate` runs Pest's mutation testing and is not part of `composer test` or CI.
- `phpunit.xml.dist` fails the run on a risky test and on a warning raised by this repo's own code. Pest 3 ignores PHPUnit's `failOnDeprecation`: a test that triggers a deprecation is counted as `deprecated` and the exit code stays 0. `vendor/bin/pest --display-deprecations` shows where each one comes from. On PHP 8.4 and newer, older releases of the implementations raise some.
- CI (`.github/workflows/ci.yml`) runs on pull requests and pushes to `1.x`: the tests on PHP 8.2, 8.3, 8.4, 8.5 and 8.6, each with the lowest and the highest versions the constraints allow; then on PHP 8.2 the coverage job, PHPStan, Psalm, Rector, php-cs-fixer, `composer validate --strict` and `composer-normalize --dry-run` (keep `composer.json` in normalized key order). That last command is the standalone `ergebnis/composer-normalize` tool, which `setup-php` installs in CI; it is not a dev dependency, so it is not in `vendor/bin`. A last job, `Required`, fails unless every other job succeeded. It is the only status check branch protection on `1.x` requires, so the job matrix can change without touching the protection rules. On pull requests one more job, `Integration`, calls the workflow of `psr-discovery/integration-tests` with the pull request's commit: it installs that commit into applications built on Laravel, Symfony, the Auth0 SDK and others, on each of those PHP versions, and checks what is discovered there. `Required` does not wait for it, so a failure there informs the review and does not block the merge. A second call of that workflow, the `Tempest` job, does block: it runs on pull requests and on pushes, only the `tempest*` scenarios and only on PHP 8.4, 8.5 and 8.6, and `Required` waits for it. Tempest is the one framework that requires this package: `tempest/http-client` has in every release since 1.0.0. It passes `Discover::httpClient()` and three of the factory methods to constructor parameters that do not accept `null`, so a change here that makes discovery return another client, or none, reaches every Tempest application on its next `composer update`. A change that is meant to alter what those scenarios expect turns the job red too, and the scenario can follow only after a release: an administrator merges that one past the check. The `Schedule` job of the called workflow is part of the call, so a disabled schedule in `integration-tests` fails it as well.
- The `Coverage` job runs `composer pest:coverage` and passes the Clover report to `evansims/coverlint`, which writes the job summary and fails the job below 90%. Its weights count lines only, so its score is the line coverage Pest prints. The step also runs after a failed test run, as long as a report was written. The action is pinned to the commit of a release, which pins the binary it downloads too; Dependabot moves the pin. On a push to `1.x` the `Coverage badge` job commits the badge coverlint drew as `coverage.svg` to the orphan `coverlint` branch, and the README shows that file. `Required` does not wait for that job.
- On PHP 8.4 and newer the CI test jobs install with `--ignore-platform-req=php+`, and a local install needs the same flag. Within their declared PHP ranges no releases of `joomla/http` and `voku/httpful` install together there: `joomla/http` 3 needs `laminas/laminas-diactoros` 2, which stops at PHP 8.3, and `joomla/http` 4 needs `psr/http-message` 2, which the resolver cannot combine with any `voku/httpful` release. The flag ignores only the upper bound of PHP requirements.
- `composer.json` ignores one security advisory, `GHSA-j3w3-jvjp-wgcf`, in `config.policy.advisories.ignore-id`. It covers every `laminas/laminas-diactoros` release below 3.9.1, so all of release 2, which `joomla/http` 3 requires and which gets no fix, and Composer does not install a release an advisory covers. Without the entry the dev dependencies resolve on no PHP version. Composer reads `config` from the root package only, so nothing changes for an application that requires this package. The entry names one advisory and not the package, on purpose: the next advisory against release 2 stops the install again and has to be looked at. Remove it when `joomla/http` 3 leaves `require-dev`.
- The dev tools are the newest majors that run on PHP 8.2: Pest 3 (PHPUnit 11), PHPStan 2, Psalm 7, Rector 2 and php-cs-fixer 3. Pest 4 needs PHP 8.3. Checked on PHP 8.6: pest, phpstan, psalm and rector work, and php-cs-fixer stops because it knows PHP syntax only up to 8.5 (`PHP_CS_FIXER_IGNORE_ENV=1` overrides that).

## Architecture

Two files hold everything: `src/Implementations/Psr18/Clients.php` (`final class Clients extends Implementation implements ClientsContract`) and its interface `src/Contracts/Implementations/Psr18/ClientsContract.php`. Keep them in sync.

`PsrDiscovery\` maps to `src/` here and in every other suite package, so these classes share one namespace with the core's. Everything is static and process-global.

Registry API (shown for `Clients`):

- `candidates()` lazily builds the ordered `CandidatesCollection` of implementations that can be constructed with no configuration. Order is priority: the first installed match wins. Mock libraries come first on purpose.
- `allCandidates()` is `candidates()` plus implementations that are recognised but need configuration to construct (their builder is `static fn (): null => null`). Here it adds two such entries: `tempest/http-client`, whose `Psr18Driver` wraps another PSR-18 client and three PSR-17 factories, and `tempest/framework`, which replaces it. Tempest builds that driver from `Discover::httpClient()` and three factory methods, so a builder for it here would call itself. `Discover` keeps the collection object it is first given, so `add()`, `prefer()` and `set()` rebuild that object in place through `refreshExtendedCandidates()`.
- `discover()`, `singleton()` and `discoveries()` delegate to `Discover::httpClient()`, `Discover::httpClient(singleton: true)` and `Discover::httpClients()` in the core, unless `use()` supplied an instance. The registry keeps no singleton of its own, so `Clients::singleton()` and `Discover::httpClient(singleton: true)` return the same object.
- `add()`, `prefer()` and `set()` change the candidates collection and rebuild the `allCandidates()` list. They leave an instance set with `use()` in place.
- `use(?ClientInterface $instance)` pins an instance and `using()` returns it. `Discover::httpClient()` asks `using()` before it looks at any candidate, so the pinned instance is returned there too, with or without `singleton: true`. `use(null)` returns to discovery.

What the core does with this class, and what follows from it:

- `Discover` builds the name of the registry class, `Implementations\Psr18\Clients` below its own namespace, and calls `using()`, `candidates()` and `allCandidates()` on it. The name is not a literal, so a build whose namespace a prefixing tool renamed still finds its registry. Renaming the class, its namespace or those methods makes discovery throw `SupportPackageNotFoundException` until `discovery` is changed and released too.
- A candidate matches when `Composer\InstalledVersions::satisfies()` accepts its package name and constraint. The implementation class itself is never checked, and builders name it as a string default (`string $class = '\Vendor\Client'`) so nothing needs it installed. The analysers cannot see a wrong class name or constructor argument in a builder. The `installed implementations` tests can, but only for packages in `require-dev`; for anything else, check the upstream source at the lowest and the highest version of the range.
- `CandidatesCollection` is keyed by package name. Adding a second entry for the same package replaces the first, so two version ranges of one package cannot map to different classes.
- `Discover` remembers the matched candidate per interface until the candidate list changes. A `prefer()`, `add()` or `set()` made after a discovery takes effect on the next `Discover::httpClient()` call and replaces its singleton.
- `Discover` also keeps the collection object it first received. A test that resets only the registry's private statics changes what `Clients::candidates()` returns but not what `Discover` iterates, and tests run in random order. That is why `beforeEach` resets `Discover`'s statics too.
- Several builders (`symfony/http-client`, `php-http/curl-client`, `nimbly/shuttle` and others) pass `Discover::httpResponseFactory()`, `httpStreamFactory()`, `httpRequestFactory()` or `httpUriFactory()` to the client's constructor. Those calls need the sibling `psr-discovery/http-factory-implementations` package at runtime, which is why `composer.json` requires it (`^1.1`, the first release with `UriFactories`).

## Changing the candidate list

This is what nearly every change to this repo is.

1. Add or edit a `CandidateEntity::create(package:, version:, builder:)` call in `candidates()` (constructible with no configuration) or `refreshExtendedCandidates()` (needs configuration, builder returns null; these are what `allCandidates()` adds to `candidates()`). Position sets priority. Constraints are written `'^5.0 | ^6.0 | ^7.0'`.
2. Builders follow `static fn (string $class = '\Vendor\Class'): object => new $class()`, passing constructor dependencies as named arguments when needed.
3. Update the "Implementations" lists in `README.md` and add a `CHANGELOG.md` entry.
4. Update the expected package lists in the "priority order" and `allCandidates()` tests. If the package can be installed next to the others, also add it to `require-dev` with the same range (written with `||`, as `composer-normalize` wants) and to the `installed implementations` dataset.

A candidate whose package Packagist marks as abandoned is removed. `php-http/guzzle6-adapter` went this way in December 2026: abandoned, its repository archived, and of use only with Guzzle 6. `bin/integrate outdated` of `integration-tests` reports an abandoned candidate, so the next one shows up there.

`art4/requests-psr18-adapter` starts at 1.0.1. Releases 1.0.1 to 1.2 ship the `HttpClient` that 1.3 does. 1.0.0 does not constrain `psr/http-message`, so it installs next to release 2, and there loading its stream class is a fatal error, which no builder can catch.

## Conventions

Enforced by php-cs-fixer (`src/` and `tests/`) and rector (`src/`), so run `composer phpcs:fix` instead of formatting by hand: `declare(strict_types=1)`, `final` classes, Yoda comparisons, `! $x` spacing, static closures, trailing commas in multiline lists, and class members sorted alphabetically within their visibility group (a new method goes in alphabetical position, not at the end). Static closures are not enforced in `tests/`, where Pest binds each test closure to the test case. Psalm reports a method that overrides or implements another without `#[Override]`.

Commit subjects in the history use `feat:`, `fix:`, `chore:`, `docs:` and `release: X.Y.Z`. `CHANGELOG.md` follows Keep a Changelog and credits the contributor and PR. Releases are tagged `X.Y.Z` on `1.x`; `v1.5.0` is the only tag with a `v` prefix.
