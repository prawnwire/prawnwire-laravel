<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Http\Controllers;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Prawnwire\Laravel\Events\AgentMessageBounced;
use Prawnwire\Laravel\Events\AgentMessageComplaint;
use Prawnwire\Laravel\Events\AgentMessageDelivered;
use Prawnwire\Laravel\Events\AgentMessageReceived;
use Prawnwire\Laravel\Events\WebhookEvent;
use Prawnwire\Laravel\Events\WebhookReceived;
use Prawnwire\Laravel\Events\WebhookTested;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Turns a verified delivery into Laravel events and answers 204. The signature is checked by the middleware before
 * this runs.
 */
final class WebhookController
{
    /** @var array<string, class-string<WebhookEvent>> */
    private const EVENTS = [
        'agent.message.received' => AgentMessageReceived::class,
        'agent.message.delivered' => AgentMessageDelivered::class,
        'agent.message.bounced' => AgentMessageBounced::class,
        'agent.message.complaint' => AgentMessageComplaint::class,
        'webhook.test' => WebhookTested::class,
    ];

    public function __invoke(Request $request, Dispatcher $events): Response
    {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload) || !is_string($payload['type'] ?? null)) {
            throw new BadRequestHttpException('The body is not a Prawnwire event.');
        }
        /** @var array<string, mixed> $payload */
        $delivery = $request->header('Prawnwire-Delivery');
        $deliveryId = is_string($delivery) ? $delivery : null;

        $events->dispatch(new WebhookReceived($payload, $deliveryId));
        $specific = self::EVENTS[$payload['type']] ?? null;
        if ($specific !== null) {
            $events->dispatch(new $specific($payload, $deliveryId));
        }

        return new Response('', 204);
    }
}
