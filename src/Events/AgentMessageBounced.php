<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Events;

/**
 * A message an agent mailbox sent bounced (`agent.message.bounced`).
 */
final class AgentMessageBounced extends WebhookEvent
{
}
