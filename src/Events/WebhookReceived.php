<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Events;

/**
 * Fired for every verified delivery, whatever its type. A delivery of a known type also fires its own event.
 */
final class WebhookReceived extends WebhookEvent
{
}
