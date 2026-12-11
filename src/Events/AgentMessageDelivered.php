<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Events;

/**
 * A message an agent mailbox sent was delivered (`agent.message.delivered`).
 */
final class AgentMessageDelivered extends WebhookEvent
{
}
