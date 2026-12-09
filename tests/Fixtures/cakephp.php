<?php

declare(strict_types=1);

namespace Cake\Http;

use LogicException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};

final class Client implements ClientInterface
{
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        throw new LogicException('Not implemented by this stub.');
    }
}
