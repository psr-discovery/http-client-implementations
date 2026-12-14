# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.10.0] - 2026-12-13

### Added

-   Support for `art4/requests-psr18-adapter` 1.0.1 to 1.2: the range is `^1.0.1` instead of `^1.3`. Those releases ship the same `Art4\Requests\Psr\HttpClient`. 1.0.0 stays out: it installs next to `psr/http-message` 2, where its stream class cannot be loaded.

### Removed

-   The candidate for `php-http/guzzle6-adapter`. The package is abandoned and its repository is archived, its last release is from March 2021, and it needs Guzzle 6, which no longer gets fixes. An application that still has it gets no client from `Discover::httpClient()` unless another one is installed.

## [1.9.0] - 2026-12-13

### Added

-   `Discover::httpClients()` lists [`tempest/http-client`](https://github.com/tempestphp/tempest-http-client) `^1.0 | ^2.0 | ^3.0`, the HTTP client of Tempest, and `tempest/framework`, which replaces it. `Tempest\HttpClient\Driver\Psr18Driver` wraps another PSR-18 client and three PSR-17 factories, which Tempest takes from `Discover`, so it is not instantiated.

## [1.8.0] - 2026-12-09

### Added

-   Support for [`cakephp/http`](https://github.com/cakephp/http) `^4.0 | ^5.0`, the HTTP client of CakePHP.

### Changed

-   `joomla/http` is supported at `^3.0 | ^4.0` instead of `^2.0 | ^3.0 | ^4.0`. Release 2 cannot be installed on PHP 8.2, which this package requires.

## [1.7.0] - 2026-12-08

### Added

-   Support for [`art4/requests-psr18-adapter`](https://github.com/Art4/WP-Requests-PSR18-Adapter) `^1.3` — [\@GautamMKGarg](https://github.com/GautamMKGarg) ([\#9](https://github.com/psr-discovery/http-client-implementations/pull/9))

## [1.6.0] - 2026-12-08

### Added

-   `Clients::using()` returns the instance set with `use()`, and `Discover::httpClient()` now returns that instance instead of ignoring it.
-   Support for `joomla/http` 4 and `nimbly/shuttle` 2.

### Changed

-   Require `psr-discovery/discovery` `^1.3`, which is what makes `Discover` honour `use()`.
-   Require `psr-discovery/http-factory-implementations` `^1.1`. Five of the client builders pass PSR-17 factories obtained from `Discover`; without that package those clients were skipped without an error.
-   `Clients::singleton()` and `Discover::httpClient(singleton: true)` now return the same instance. Each used to keep its own.
-   `add()`, `prefer()` and `set()` no longer clear an instance set with `use()`. It stays in use until `use(null)`.
-   Removed `php-http/guzzle5-adapter`. It is abandoned and no release of it can be installed on PHP 8.2, which this package requires.

### Fixed

-   `Clients::prefer()` no longer discards the default candidates when it is the first call made to the registry.
-   The README's "Using a Specific Implementation" example passed a package name to `use()`, which accepts an instance.
-   `Clients::allCandidates()` and `Discover::httpClients()` now reflect `add()`, `prefer()` and `set()` calls made after the list was first read.
-   `php-http/socket-client` 2 was built with a `responseFactory` argument its constructor does not have, so it was always skipped. It is now built without arguments.

## [1.5.0] - 2026-03-09

### Added

-   Expand [`symfony/http-client`](https://github.com/symfony/http-client) support to also include `^8.0` — [\@plandolt](https://github.com/plandolt) ([\#8](https://github.com/psr-discovery/http-client-implementations/pull/8))

## [1.4.0] - 2024-12-05

### Added

-   Expand [`voku/httpful`](https://github.com/voku/httpful) support to also include `^3.0`

## [1.3.0] - 2024-12-04

### Added

-   Expand [`guzzlehttp/guzzle`](https://github.com/guzzle/guzzle) support to also include `^8.0` — [\@aidan-casey](https://github.com/aidan-casey) ([\#6](https://github.com/psr-discovery/http-client-implementations/pull/6))
-   Add [`nimbly/shuttle`](https://github.com/nimbly/Shuttle) discovery — [\@evansims](https://github.com/evansims) ([\#7](https://github.com/psr-discovery/http-client-implementations/pull/7))

### Changed

-   Bump minimum supported PHP version to 8.2

## [1.2.0] - 2024-03-16

### Added

-   Add [`joomla/http`](https://github.com/joomla-framework/http) discovery — [\@kernusr](https://github.com/kernusr) ([\#5](https://github.com/psr-discovery/http-client-implementations/pull/5))

## [1.1.1] - 2024-03-04

### Changed

-   Bump minimum supported PHP version to 8.1

## [1.1.0] - 2024-03-04

### Added

-   Expand [`symfony/http-client`](https://github.com/symfony/http-client) support to also include `^7.0` — [\@JanMikes](https://github.com/JanMikes) ([\#4](https://github.com/psr-discovery/http-client-implementations/pull/4))

## [1.0.0] - 2023-03-27

### Added

-   First release.
