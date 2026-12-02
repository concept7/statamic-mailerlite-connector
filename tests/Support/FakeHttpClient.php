<?php

namespace Concept7\StatamicMailerLiteConnector\Tests\Support;

use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

class FakeHttpClient implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $requests = [];

    /** @var list<ResponseInterface> */
    private array $responses = [];

    /**
     * @param  array<string, mixed>|string  $body
     * @param  array<string, string>  $headers
     */
    public function push(int $status, array|string $body = [], array $headers = []): static
    {
        $this->responses[] = new Response(
            $status,
            [
                'Content-Type' => is_array($body) ? 'application/json' : 'text/html',
                ...$headers,
            ],
            is_array($body) ? json_encode($body, JSON_THROW_ON_ERROR) : $body,
        );

        return $this;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        return array_shift($this->responses) ?? new Response(200, ['Content-Type' => 'application/json'], '{"data":{}}');
    }

    /**
     * @return array<string, mixed>
     */
    public function lastJson(): array
    {
        $request = end($this->requests);

        return json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }
}
