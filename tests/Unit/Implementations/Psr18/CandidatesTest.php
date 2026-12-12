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
        'php-http/guzzle6-adapter',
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

it('adds no candidates that need configuration in allCandidates()', function (): void {
    expect(array_keys(Clients::allCandidates()->all()))->toBe(array_keys(Clients::candidates()->all()));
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

it('offers joomla/http only at the releases that install on PHP 8.2', function (): void {
    $version = Clients::candidates()->get('joomla/http')?->getVersion() ?? '';

    expect(Semver::satisfies('4.0.2', $version))->toBeTrue()
        ->and(Semver::satisfies('3.1.4', $version))->toBeTrue()
        ->and(Semver::satisfies('2.0.4', $version))->toBeFalse();
});

it('builds the CakePHP client', function (): void {
    expect(Clients::candidates()->get('cakephp/http')?->build())->toBeInstanceOf(ClientInterface::class);
});
