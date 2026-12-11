<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Tests\Support;

use Prawnwire\Http\Request;
use Prawnwire\Http\Response;
use Prawnwire\Http\Transport;

/**
 * Answers every request with the same response and remembers the requests it was given. It replaces the cURL
 * transport of the client, which the package uses when one is bound in the container.
 */
final class FakeTransport implements Transport
{
    public const SENT = '{"To":"grace@example.org","SubmittedAt":"2026-12-10T09:30:00.123Z","MessageID":"9d1f7c3a-6e42-4b8d-a1c5-2f0e8b7a4d36","ErrorCode":0,"Message":"OK"}';

    /** @var list<Request> */
    public array $requests = [];

    public int $status = 200;

    public string $body = self::SENT;

    public function send(Request $request): Response
    {
        $this->requests[] = $request;

        return new Response($this->status, [], $this->body);
    }

    public function last(): Request
    {
        $request = $this->requests[array_key_last($this->requests)] ?? null;
        if ($request === null) {
            throw new \LogicException('No request was sent.');
        }

        return $request;
    }

    /**
     * The JSON body of the last request.
     *
     * @return array<string, mixed>
     */
    public function lastBody(): array
    {
        $decoded = json_decode((string) $this->last()->body, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new \LogicException('The last request body is not a JSON object.');
        }
        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
