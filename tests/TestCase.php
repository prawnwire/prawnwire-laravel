<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Tests;

use Illuminate\Contracts\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;
use Prawnwire\Http\Transport;
use Prawnwire\Laravel\Facades\Prawnwire;
use Prawnwire\Laravel\PrawnwireServiceProvider;
use Prawnwire\Laravel\Tests\Support\FakeTransport;

abstract class TestCase extends Orchestra
{
    public const KEY = 'pw_live_abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQ';
    public const SECRET = 'whsec_conformance_test_secret_0123456789abcdef';

    protected FakeTransport $transport;

    /**
     * @param Application $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [PrawnwireServiceProvider::class];
    }

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        $this->transport = new FakeTransport();
        $app->instance(Transport::class, $this->transport);

        $config = $app['config'];
        $config->set('prawnwire.key', self::KEY);
        $config->set('prawnwire.webhook.secret', self::SECRET);
        $config->set('mail.default', 'prawnwire');
        $config->set('mail.mailers.prawnwire', ['transport' => 'prawnwire']);
        $config->set('mail.from', ['address' => 'ada@example.com', 'name' => 'Ada Example']);
    }

    protected function setUp(): void
    {
        putenv('PRAWNWIRE_API_KEY');
        parent::setUp();
    }

    protected function tearDown(): void
    {
        Prawnwire::clearResolvedInstances();
        parent::tearDown();
    }
}
