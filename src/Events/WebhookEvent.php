<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Events;

/**
 * A verified webhook delivery. `payload` is the event as Prawnwire sent it: `id` (stable across retries, so use it
 * to skip a delivery you already handled), `type`, `createdAt`, `orgId` and `data`.
 */
abstract class WebhookEvent
{
    /**
     * @param array<string, mixed> $payload
     * @param string|null $deliveryId the `Prawnwire-Delivery` header: one id per delivery attempt series
     */
    public function __construct(
        public readonly array $payload,
        public readonly ?string $deliveryId = null,
    ) {
    }

    /** The event id, stable across retries. */
    public function id(): ?string
    {
        return is_string($this->payload['id'] ?? null) ? $this->payload['id'] : null;
    }

    /** The event name, for example "agent.message.received". */
    public function type(): string
    {
        return is_string($this->payload['type'] ?? null) ? $this->payload['type'] : '';
    }

    /**
     * The `data` of the event: `contactId`, `ref`, `approximate` and `detail`; empty for `webhook.test`.
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $data = $this->payload['data'] ?? [];
        if (!is_array($data)) {
            return [];
        }
        /** @var array<string, mixed> $data */
        return $data;
    }
}
