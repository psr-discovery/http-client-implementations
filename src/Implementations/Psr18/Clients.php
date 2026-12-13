<?php

declare(strict_types=1);

namespace PsrDiscovery\Implementations\Psr18;

use Override;
use Psr\Http\Client\ClientInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Contracts\Implementations\Psr18\ClientsContract;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Implementation;

final class Clients extends Implementation implements ClientsContract
{
    private static ?CandidatesCollection $candidates = null;

    private static ?CandidatesCollection $extendedCandidates = null;

    private static ?ClientInterface $using = null;

    #[Override]
    public static function add(CandidateEntity $candidate): void
    {
        parent::add($candidate);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function allCandidates(): CandidatesCollection
    {
        if (self::$extendedCandidates instanceof CandidatesCollection) {
            return self::$extendedCandidates;
        }

        $extendedCandidates = CandidatesCollection::create();
        self::$extendedCandidates = $extendedCandidates;
        self::refreshExtendedCandidates();

        return $extendedCandidates;
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function candidates(): CandidatesCollection
    {
        if (self::$candidates instanceof CandidatesCollection) {
            return self::$candidates;
        }

        self::$candidates = CandidatesCollection::create();

        self::$candidates->add(CandidateEntity::create(
            package: 'psr-mock/http-client-implementation',
            version: '^1.0',
            builder: static fn (string $class = '\PsrMock\Psr18\Client'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'php-http/mock-client',
            version: '^1.5',
            builder: static fn (string $class = '\Http\Mock\Client'): object => new $class(
                responseFactory: Discover::httpResponseFactory(),
            ),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'guzzlehttp/guzzle',
            version: '^7.0 | ^8.0',
            builder: static fn (string $class = '\GuzzleHttp\Client'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'symfony/http-client',
            version: '^4.3 | ^5.0 | ^6.0 | ^7.0 | ^8.0',
            builder: static fn (string $class = '\Symfony\Component\HttpClient\Psr18Client'): object => new $class(
                responseFactory: Discover::httpResponseFactory(),
                streamFactory: Discover::httpStreamFactory(),
            ),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'php-http/guzzle6-adapter',
            version: '^2.0',
            builder: static fn (string $class = '\Http\Adapter\Guzzle6\Client'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'php-http/guzzle7-adapter',
            version: '^0.1 | ^1.0',
            builder: static fn (string $class = '\Http\Adapter\Guzzle7\Client'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'php-http/curl-client',
            version: '^2.1',
            builder: static fn (string $class = '\Http\Client\Curl\Client'): object => new $class(
                responseFactory: Discover::httpResponseFactory(),
                streamFactory: Discover::httpStreamFactory(),
            ),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'kriswallsmith/buzz',
            version: '^1.0',
            builder: static fn (string $class = '\Buzz\Client\FileGetContents'): object => new $class(
                responseFactory: Discover::httpResponseFactory(),
            ),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'php-http/socket-client',
            version: '^2.0',
            builder: static fn (string $class = '\Http\Client\Socket\Client'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'voku/httpful',
            version: '^2.2 | ^3.0',
            builder: static fn (string $class = '\Httpful\Client'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'joomla/http',
            version: '^3.0 | ^4.0',
            builder: static fn (string $class = '\Joomla\Http\Http'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'nimbly/shuttle',
            version: '^1.0 | ^2.0',
            builder: static fn (string $class = '\Nimbly\Shuttle\Shuttle'): object => new $class(
                requestFactory: Discover::httpRequestFactory(),
                responseFactory: Discover::httpResponseFactory(),
                streamFactory: Discover::httpStreamFactory(),
                uriFactory: Discover::httpUriFactory(),
            ),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'art4/requests-psr18-adapter',
            version: '^1.3',
            builder: static fn (string $class = '\Art4\Requests\Psr\HttpClient'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'cakephp/http',
            version: '^4.0 | ^5.0',
            builder: static fn (string $class = '\Cake\Http\Client'): object => new $class(),
        ));

        return self::$candidates;
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function discover(): ?ClientInterface
    {
        if (self::$using instanceof ClientInterface) {
            return self::$using;
        }

        return Discover::httpClient();
    }

    #[Override]
    public static function discoveries(): array
    {
        return Discover::httpClients();
    }

    #[Override]
    public static function prefer(string $package): void
    {
        parent::prefer($package);
        self::refreshExtendedCandidates();
    }

    #[Override]
    public static function set(CandidatesCollection $candidates): void
    {
        self::$candidates ??= CandidatesCollection::create();
        parent::set($candidates);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function singleton(): ?ClientInterface
    {
        if (self::$using instanceof ClientInterface) {
            return self::$using;
        }

        return Discover::httpClient(singleton: true);
    }

    #[Override]
    public static function use(?ClientInterface $instance): void
    {
        self::$using = $instance;
    }

    #[Override]
    public static function using(): ?ClientInterface
    {
        return self::$using;
    }

    private static function refreshExtendedCandidates(): void
    {
        $extendedCandidates = self::$extendedCandidates;

        if (! $extendedCandidates instanceof CandidatesCollection) {
            return;
        }

        $extendedCandidates->set(self::candidates());

        $extendedCandidates->add(CandidateEntity::create(
            package: 'tempest/http-client',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'tempest/framework',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));
    }
}
