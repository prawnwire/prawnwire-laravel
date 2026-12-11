<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Tests;

use Illuminate\Support\ServiceProvider;
use Prawnwire\Client;
use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Laravel\PrawnwireServiceProvider;

final class ConfigTest extends TestCase
{
    public function testTheConfigDefaultsAreMerged(): void
    {
        self::assertSame(30.0, config('prawnwire.timeout'));
        self::assertSame('prawnwire/webhook', config('prawnwire.webhook.path'));
        self::assertSame(300, config('prawnwire.webhook.tolerance'));
        self::assertTrue(config('prawnwire.webhook.enabled'));
        self::assertNull(config('prawnwire.base_url'));
    }

    public function testTheConfigCanBePublished(): void
    {
        $paths = ServiceProvider::pathsToPublish(PrawnwireServiceProvider::class, 'prawnwire-config');

        self::assertCount(1, $paths);
        self::assertFileExists((string) array_key_first($paths));
    }

    public function testTheClientIsASingletonWithAnAlias(): void
    {
        self::assertSame($this->app->make(Client::class), $this->app->make(Client::class));
        self::assertSame($this->app->make(Client::class), $this->app->make('prawnwire'));
    }

    public function testTheConfigReachesTheRequest(): void
    {
        config()->set('prawnwire.base_url', 'https://api.prawnwire.dev/v1/');
        config()->set('prawnwire.timeout', 5);
        $this->transport->body = '{"data":[]}';

        $this->app->make(Client::class)->domains->list();

        $request = $this->transport->last();
        self::assertSame('https://api.prawnwire.dev/v1/domains', $request->url);
        self::assertSame('Bearer ' . self::KEY, $request->headers['Authorization']);
        self::assertSame(5000, $request->timeoutMs);
    }

    public function testAMissingKeyIsAPrawnwireException(): void
    {
        config()->set('prawnwire.key', null);

        try {
            $this->app->make(Client::class);
            self::fail('There is no key, so this should throw.');
        } catch (PrawnwireException $exception) {
            self::assertSame('missing_api_key', $exception->errorCode);
        }
    }
}
