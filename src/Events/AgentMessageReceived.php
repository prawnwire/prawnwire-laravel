<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Events;

/**
 * A message arrived in an agent mailbox (`agent.message.received`).
 */
final class AgentMessageReceived extends WebhookEvent
{
}
