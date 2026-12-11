<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Events;

/**
 * A recipient complained about a message an agent mailbox sent (`agent.message.complaint`).
 */
final class AgentMessageComplaint extends WebhookEvent
{
}
