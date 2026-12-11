<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Events;

/**
 * The test delivery you queue with `agentWebhooks->test()` (`webhook.test`).
 */
final class WebhookTested extends WebhookEvent
{
}
