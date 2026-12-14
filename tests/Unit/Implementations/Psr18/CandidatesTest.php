<?php

declare(strict_types=1);

use Composer\Semver\Constraint\ConstraintInterface;
use Composer\Semver\{Semver, VersionParser};
use Psr\Http\Client\ClientInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Psr18\Clients;

require_once __DIR__ . '/../../../Fixtures/cakephp.php';

beforeEach(function (): void {
    $reflection = new ReflectionClass(Clients::class);

    foreach (['candidates', 'extendedCandidates', 'using'] as $property) {
        $reflection->getProperty($property)->setValue(null, null);
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons', 'snapshots'] as $property) {
        $discover->getProperty($property)->setValue(null, []);
    }
});

dataset('installed implementations', [
    'psr-mock/http-client-implementation',
    'php-http/mock-client',
    'guzzlehttp/guzzle',
    'symfony/http-client',
    'php-http/guzzle7-adapter',
    'php-http/curl-client',
    'kriswallsmith/buzz',
    'php-http/socket-client',
    'voku/httpful',
    'joomla/http',
    'nimbly/shuttle',
    'art4/requests-psr18-adapter',
]);

it('lists its candidates in priority order', function (): void {
    expect(array_keys(Clients::candidates()->all()))->toBe([
        'psr-mock/http-client-implementation',
        'php-http/mock-client',
        'guzzlehttp/guzzle',
        'symfony/http-client',
        'php-http/guzzle7-adapter',
        'php-http/curl-client',
        'kriswallsmith/buzz',
        'php-http/socket-client',
        'voku/httpful',
        'joomla/http',
        'nimbly/shuttle',
        'art4/requests-psr18-adapter',
        'cakephp/http',
    ]);
});

it('appends the candidates that need configuration in allCandidates()', function (): void {
    expect(array_keys(Clients::allCandidates()->all()))->toBe([
        ...array_keys(Clients::candidates()->all()),
        'tempest/http-client',
        'tempest/framework',
    ]);
});

it('lists tempest/framework at the releases of tempest/http-client, which it replaces', function (): void {
    $version = Clients::allCandidates()->get('tempest/http-client')?->getVersion() ?? '';

    expect(Clients::allCandidates()->get('tempest/framework')?->getVersion())->toBe($version)
        ->and(Semver::satisfies('1.0.0', $version))->toBeTrue()
        ->and(Semver::satisfies('3.21.0', $version))->toBeTrue()
        ->and(Semver::satisfies('0.0.7', $version))->toBeFalse();
});

it('does not build tempest/http-client, whose driver wraps the client that is discovered', function (): void {
    expect(Clients::candidates()->has('tempest/http-client'))->toBeFalse()
        ->and(Clients::candidates()->has('tempest/framework'))->toBeFalse();
});

it('gives every candidate a version constraint Composer can parse', function (): void {
    $parser = new VersionParser();

    foreach (Clients::allCandidates()->all() as $candidate) {
        expect($parser->parseConstraints($candidate->getVersion()))->toBeInstanceOf(ConstraintInterface::class);
    }
});

it('discovers and builds each implementation installed for development', function (string $package): void {
    $candidate = Clients::candidates()->get($package);

    expect($candidate)->toBeInstanceOf(CandidateEntity::class);

    $built = $candidate->build();
    Clients::prefer($package);

    expect($built)->toBeInstanceOf(ClientInterface::class)
        ->and(Discover::httpClient())->toBeInstanceOf($built::class);
})->with('installed implementations');

it('offers art4/requests-psr18-adapter from 1.0.1, which keeps out the psr/http-message 2 it cannot load', function (): void {
    $version = Clients::candidates()->get('art4/requests-psr18-adapter')?->getVersion() ?? '';

    expect(Semver::satisfies('1.0.1', $version))->toBeTrue()
        ->and(Semver::satisfies('1.5.0', $version))->toBeTrue()
        ->and(Semver::satisfies('1.0.0', $version))->toBeFalse()
        ->and(Semver::satisfies('2.0.0', $version))->toBeFalse();
});

it('offers joomla/http only at the releases that install on PHP 8.2', function (): void {
    $version = Clients::candidates()->get('joomla/http')?->getVersion() ?? '';

    expect(Semver::satisfies('4.0.2', $version))->toBeTrue()
        ->and(Semver::satisfies('3.1.4', $version))->toBeTrue()
        ->and(Semver::satisfies('2.0.4', $version))->toBeFalse();
});

it('builds the CakePHP client', function (): void {
    expect(Clients::candidates()->get('cakephp/http')?->build())->toBeInstanceOf(ClientInterface::class);
});
