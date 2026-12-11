<?php

declare(strict_types=1);

namespace Prawnwire\Laravel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Mail\MailManager;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Prawnwire\Client;
use Prawnwire\Http\Transport;
use Prawnwire\Laravel\Http\Middleware\VerifyWebhookSignature;
use Prawnwire\Laravel\Mail\PrawnwireTransport;

/**
 * Registers the client, the `prawnwire` mail transport and the webhook route. Laravel finds it by package discovery.
 */
final class PrawnwireServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/prawnwire.php', 'prawnwire');

        $this->app->singleton(Client::class, static fn (Application $app): Client => self::client($app, []));
        $this->app->alias(Client::class, 'prawnwire');
    }

    public function boot(): void
    {
        $this->publishes([__DIR__ . '/../config/prawnwire.php' => $this->app->configPath('prawnwire.php')], 'prawnwire-config');

        $this->callAfterResolving('mail.manager', function (MailManager $manager): void {
            $manager->extend('prawnwire', function (array $config): PrawnwireTransport {
                /** @var array<string, mixed> $config */
                return new PrawnwireTransport(self::client($this->app, $config));
            });
        });

        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('prawnwire.signature', VerifyWebhookSignature::class);
        if ($this->app['config']->get('prawnwire.webhook.enabled', true)) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/webhook.php');
        }
    }

    /**
     * The client for the package config. A `key` in the config of a mailer wins over the package key, so one app can
     * send through several Prawnwire keys. A {@see Transport} bound in the container is used to send the requests.
     *
     * @param array<string, mixed> $mailer the config of one mailer, or an empty array
     */
    private static function client(Application $app, array $mailer): Client
    {
        $config = $app['config'];
        $key = $mailer['key'] ?? $config->get('prawnwire.key');
        $baseUrl = $mailer['base_url'] ?? $config->get('prawnwire.base_url');
        $timeout = $mailer['timeout'] ?? $config->get('prawnwire.timeout', 30);

        return new Client(
            is_string($key) && $key !== '' ? $key : null,
            is_string($baseUrl) && $baseUrl !== '' ? $baseUrl : null,
            is_numeric($timeout) ? (float) $timeout : 30.0,
            $app->bound(Transport::class) ? $app->make(Transport::class) : null,
        );
    }
}
