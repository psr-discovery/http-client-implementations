<?php

declare(strict_types=1);

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Exceptions\SupportPackageNotFoundException;
use PsrDiscovery\Implementations\Psr18\Clients;

beforeEach(function (): void {
    // Reset state before each test.
    Clients::use(null);

    // Use reflection to set private static properties.
    $reflection = new ReflectionClass(Clients::class);

    // Use a package name that is installed to satisfy Composer's package check.
    $mockPackageName = 'psr/http-client';
    $mockPackageVersion = '^1.0';

    // Set 'candidates' and 'extendedCandidates' to a custom collection with safe candidates.
    $customCandidates = CandidatesCollection::create([
        $mockPackageName => CandidateEntity::create(
            package: $mockPackageName,
            version: $mockPackageVersion,
            builder: static fn () => new class() implements ClientInterface {
                public function sendRequest(RequestInterface $request): ResponseInterface
                {
                    // Return a mock response.
                    return new class() implements ResponseInterface {
                        // Implement ResponseInterface methods.
                        public function getProtocolVersion()
                        {
                            return '1.1';
                        }

                        public function withProtocolVersion($version)
                        {
                            return $this;
                        }

                        public function getHeaders()
                        {
                            return [];
                        }

                        public function hasHeader($name)
                        {
                            return false;
                        }

                        public function getHeader($name)
                        {
                            return [];
                        }

                        public function getHeaderLine($name)
                        {
                            return '';
                        }

                        public function withHeader($name, $value)
                        {
                            return $this;
                        }

                        public function withAddedHeader($name, $value)
                        {
                            return $this;
                        }

                        public function withoutHeader($name)
                        {
                            return $this;
                        }

                        public function getBody()
                        {
                            return new class() implements Psr\Http\Message\StreamInterface {
                                public function __toString()
                                {
                                    return '';
                                }

                                public function close(): void
                                {
                                }

                                public function detach(): void
                                {
                                }

                                public function getSize()
                                {
                                    return null;
                                }

                                public function tell()
                                {
                                    return 0;
                                }

                                public function eof()
                                {
                                    return true;
                                }

                                public function isSeekable()
                                {
                                    return false;
                                }

                                public function seek($offset, $whence = SEEK_SET): void
                                {
                                }

                                public function rewind(): void
                                {
                                }

                                public function isWritable()
                                {
                                    return false;
                                }

                                public function write($string)
                                {
                                    return 0;
                                }

                                public function isReadable()
                                {
                                    return false;
                                }

                                public function read($length)
                                {
                                    return '';
                                }

                                public function getContents()
                                {
                                    return '';
                                }

                                public function getMetadata($key = null)
                                {
                                    return null;
                                }
                            };
                        }

                        public function withBody(Psr\Http\Message\StreamInterface $body)
                        {
                            return $this;
                        }

                        public function getStatusCode()
                        {
                            return 200;
                        }

                        public function withStatus($code, $reasonPhrase = '')
                        {
                            return $this;
                        }

                        public function getReasonPhrase()
                        {
                            return 'OK';
                        }
                    };
                }
            },
        ),
    ]);

    // Set 'candidates' and 'extendedCandidates' to the custom collection.
    foreach (['candidates', 'extendedCandidates'] as $property) {
        $prop = $reflection->getProperty($property);
        $prop->setAccessible(true);
        $prop->setValue(null, $customCandidates);
    }

    // Reset 'using' to null.
    foreach (['using'] as $property) {
        $prop = $reflection->getProperty($property);
        $prop->setAccessible(true);
        $prop->setValue(null, null);
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons', 'snapshots'] as $property) {
        $discover->getProperty($property)->setValue(null, []);
    }
});

it('discovers a client implementation from custom candidates', function (): void {
    // Call the discover method.
    $client = Clients::discover();

    // Assert that the client is our mock client.
    expect($client)->toBeInstanceOf(ClientInterface::class);
});

it('retrieves all discovered client implementations', function (): void {
    $candidates = Clients::discoveries();

    expect($candidates)->toBeArray();
    expect(\count($candidates))->toBeGreaterThan(0);

    // Build each candidate to get the client instance.
    foreach ($candidates as $candidate) {
        $client = $candidate->build();
        expect($client)->toBeInstanceOf(ClientInterface::class);
    }
});

it('returns the singleton client or discovered one if none is set', function (): void {
    // Case 1: No client set, expect singleton() to return the discovered client.
    $client = Clients::singleton();
    expect($client)->toBeInstanceOf(ClientInterface::class);

    // Case 2: Set a mock client and verify it's returned.
    /** @var ClientInterface $mockClient */
    $mockClient = mock(ClientInterface::class);
    Clients::use($mockClient);

    expect(Clients::singleton())->toBe($mockClient);
});

it('sets and clears the singleton client using use()', function (): void {
    /** @var ClientInterface $mockClient */
    $mockClient = mock(ClientInterface::class);

    // Set a specific client.
    Clients::use($mockClient);
    expect(Clients::singleton())->toBe($mockClient);

    // Clear the current client.
    Clients::use(null);
    // After clearing, singleton should return the discovered client.
    $singletonClient = Clients::singleton();
    expect($singletonClient)->toBeInstanceOf(ClientInterface::class);
    expect($singletonClient)->not->toBe($mockClient);
});

it('adds and clears candidates', function (): void {
    $collection = CandidatesCollection::create();
    $candidate = CandidateEntity::create(
        package: 'psr/http-client',
        version: '^1.0',
        builder: static fn () => mock(ClientInterface::class),
    );

    Clients::set($collection);
    expect(Clients::candidates()->all())->toBeEmpty();

    Clients::add($candidate);
    expect(Clients::candidates()->all())->toHaveKey('psr/http-client');
});

it('prioritizes a preferred candidate', function (): void {
    $candidate1 = CandidateEntity::create(
        package: 'package/one',
        version: '^1.0',
        builder: static fn () => mock(ClientInterface::class),
    );

    $candidate2 = CandidateEntity::create(
        package: 'package/two',
        version: '^1.0',
        builder: static fn () => mock(ClientInterface::class),
    );

    $collection = CandidatesCollection::create([
        'package/one' => $candidate1,
        'package/two' => $candidate2,
    ]);

    // Use reflection to set 'candidates' and 'extendedCandidates' to our custom collection.
    $reflection = new ReflectionClass(Clients::class);

    foreach (['candidates', 'extendedCandidates'] as $property) {
        $prop = $reflection->getProperty($property);
        $prop->setAccessible(true);
        $prop->setValue(null, $collection);
    }

    Clients::prefer('package/two');

    $candidates = array_keys(Clients::candidates()->all());
    expect($candidates[0])->toBe('package/two');
});

it('uses a custom CandidatesCollection for allCandidates', function (): void {
    // Create a custom collection.
    $customCollection = CandidatesCollection::create([
        'psr/http-client' => CandidateEntity::create(
            package: 'psr/http-client',
            version: '^1.0',
            builder: static fn () => mock(ClientInterface::class),
        ),
    ]);

    // Use reflection to set both 'candidates' and 'extendedCandidates' to the custom collection.
    $reflection = new ReflectionClass(Clients::class);

    foreach (['candidates', 'extendedCandidates'] as $property) {
        $prop = $reflection->getProperty($property);
        $prop->setAccessible(true);
        $prop->setValue(null, $customCollection);
    }

    // Verify allCandidates returns the custom collection.
    $allCandidates = Clients::allCandidates();
    expect($allCandidates->all())->toHaveKey('psr/http-client');
    expect($allCandidates->get('psr/http-client'))->toBeInstanceOf(CandidateEntity::class);
});

it('returns a CandidatesCollection instance from candidates()', function (): void {
    $candidates = Clients::candidates();
    expect($candidates)->toBeInstanceOf(CandidatesCollection::class);
});

it('returns the same CandidatesCollection instance upon multiple calls', function (): void {
    $firstCall = Clients::candidates();
    $secondCall = Clients::candidates();
    expect($firstCall)->toBe($secondCall);
});

it('initializes default candidates in candidates()', function (): void {
    // Reset the candidates to ensure fresh initialization.
    $reflection = new ReflectionClass(Clients::class);
    $prop = $reflection->getProperty('candidates');
    $prop->setAccessible(true);
    $prop->setValue(null, null);

    $candidates = Clients::candidates();
    expect($candidates)->toBeInstanceOf(CandidatesCollection::class);
    expect($candidates->all())->not->toBeEmpty();
});

it('returns a CandidatesCollection instance from allCandidates()', function (): void {
    $allCandidates = Clients::allCandidates();
    expect($allCandidates)->toBeInstanceOf(CandidatesCollection::class);
});

it('returns the same CandidatesCollection instance upon multiple calls to allCandidates()', function (): void {
    $firstCall = Clients::allCandidates();
    $secondCall = Clients::allCandidates();
    expect($firstCall)->toBe($secondCall);
});

it('initializes extended candidates in allCandidates()', function (): void {
    // Reset the extendedCandidates to ensure fresh initialization.
    $reflection = new ReflectionClass(Clients::class);
    $prop = $reflection->getProperty('extendedCandidates');
    $prop->setAccessible(true);
    $prop->setValue(null, null);

    $allCandidates = Clients::allCandidates();
    expect($allCandidates)->toBeInstanceOf(CandidatesCollection::class);
    expect($allCandidates->all())->not->toBeEmpty();
});

it('does not alter candidates when prefer() is called with a non-existent package', function (): void {
    // Attempt to prefer a package not in the candidates list.
    Clients::prefer('non-existent/package');

    $candidates = Clients::candidates();
    expect($candidates->all())->not->toHaveKey('non-existent/package');
});

it('reorders candidates when prefer() is called with an existing package', function (): void {
    // Ensure the candidates are initialized.
    Clients::candidates();

    // Prefer an existing package.
    Clients::prefer('psr/http-client');

    $candidates = array_keys(Clients::candidates()->all());
    expect($candidates[0])->toBe('psr/http-client');
});

it('resets singleton and using clients when use() is called with null', function (): void {
    // Set up an initial singleton client.
    /** @var ClientInterface $initialClient */
    $initialClient = mock(ClientInterface::class);
    Clients::use($initialClient);
    expect(Clients::singleton())->toBe($initialClient);

    // Use null to reset the singleton and using clients.
    Clients::use(null);

    // Verify that the singleton client has been reset.
    $singletonClient = Clients::singleton();
    expect($singletonClient)->toBeInstanceOf(ClientInterface::class);
    expect($singletonClient)->not->toBe($initialClient);
});

it('returns the client set by use() when discover() is called', function (): void {
    /** @var ClientInterface $mockClient */
    $mockClient = mock(ClientInterface::class);
    Clients::use($mockClient);

    // Call discover and expect to get the client we set with use()
    $client = Clients::discover();
    expect($client)->toBe($mockClient);
});

it('keeps the default candidates when prefer() is the first call', function (): void {
    $reflection = new ReflectionClass(Clients::class);

    foreach (['candidates', 'extendedCandidates'] as $property) {
        $reflection->getProperty($property)->setValue(null, null);
    }

    Clients::prefer('guzzlehttp/guzzle');

    $packages = array_keys(Clients::candidates()->all());

    expect($packages[0] ?? null)->toBe('guzzlehttp/guzzle');
    expect($packages)->toContain('symfony/http-client');
});

it('reports the instance passed to use() through using()', function (): void {
    /** @var ClientInterface $client */
    $client = mock(ClientInterface::class);
    Clients::use($client);

    expect(Clients::using())->toBe($client);
});

it('makes Discover::httpClient() return the instance passed to use()', function (): void {
    /** @var ClientInterface $client */
    $client = mock(ClientInterface::class);
    Clients::use($client);

    expect(Discover::httpClient())->toBe($client);
});

it('adds to the list allCandidates() already returned', function (): void {
    $reflection = new ReflectionClass(Clients::class);

    foreach (['candidates', 'extendedCandidates'] as $property) {
        $reflection->getProperty($property)->setValue(null, null);
    }

    $all = Clients::allCandidates();

    Clients::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));

    expect($all->has('vendor/custom'))->toBeTrue();
});

it('replaces the list allCandidates() already returned when set() is called', function (): void {
    $reflection = new ReflectionClass(Clients::class);

    foreach (['candidates', 'extendedCandidates'] as $property) {
        $reflection->getProperty($property)->setValue(null, null);
    }

    $all = Clients::allCandidates();

    Clients::set(CandidatesCollection::create([
        'vendor/custom' => CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect($all->has('vendor/custom'))->toBeTrue();
    expect($all->has('symfony/http-client'))->toBeFalse();
});

it('reorders the list allCandidates() already returned when prefer() is called', function (): void {
    $reflection = new ReflectionClass(Clients::class);

    foreach (['candidates', 'extendedCandidates'] as $property) {
        $reflection->getProperty($property)->setValue(null, null);
    }

    $all = Clients::allCandidates();

    Clients::prefer('guzzlehttp/guzzle');

    expect(array_key_first($all->all()))->toBe('guzzlehttp/guzzle');
});

it('installs the PSR-17 registries its builders call', function (): void {
    expect(static fn () => Discover::httpResponseFactory())->not->toThrow(SupportPackageNotFoundException::class);
});

it('shares its singleton with Discover', function (): void {
    Clients::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(ClientInterface::class)),
    ]));

    expect(Clients::singleton())->toBe(Discover::httpClient(singleton: true));
});

it('keeps the instance passed to use() when its candidates change', function (): void {
    /** @var ClientInterface $instance */
    $instance = mock(ClientInterface::class);
    Clients::use($instance);

    Clients::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));
    Clients::prefer('vendor/custom');
    Clients::set(CandidatesCollection::create());

    expect(Clients::using())->toBe($instance);
});
