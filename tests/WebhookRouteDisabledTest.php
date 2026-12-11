<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Tests;

use Illuminate\Contracts\Foundation\Application;

final class WebhookRouteDisabledTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('prawnwire.webhook.enabled', false);
    }

    public function testNoRouteIsRegisteredWhenTheWebhookIsDisabled(): void
    {
        $this->post('/prawnwire/webhook', [])->assertNotFound();
    }
}
