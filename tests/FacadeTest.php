<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Tests;

use Prawnwire\Client;
use Prawnwire\Laravel\Facades\Prawnwire;

final class FacadeTest extends TestCase
{
    public function testTheFacadeSendsThroughTheConfiguredClient(): void
    {
        $result = Prawnwire::emails()->send(['from' => 'ada@example.com', 'to' => 'grace@example.org', 'text' => 'Hi']);

        self::assertSame('9d1f7c3a-6e42-4b8d-a1c5-2f0e8b7a4d36', $result['messageId']);
        $request = $this->transport->last();
        self::assertSame('POST', $request->method);
        self::assertSame('https://api.prawnwire.com/v1/email', $request->url);
        self::assertSame('Bearer ' . self::KEY, $request->headers['Authorization']);
        self::assertSame(['From' => 'ada@example.com', 'To' => 'grace@example.org', 'TextBody' => 'Hi'], $this->transport->lastBody());
    }

    public function testTheFacadeSendsWithATemplate(): void
    {
        $result = Prawnwire::emails()->sendWithTemplate([
            'from' => 'ada@example.com',
            'to' => 'grace@example.org',
            'templateAlias' => 'receipt',
            'templateModel' => ['name' => 'Grace', 'receipt_id' => 'R-7'],
        ]);

        self::assertSame('9d1f7c3a-6e42-4b8d-a1c5-2f0e8b7a4d36', $result['messageId']);
        $request = $this->transport->last();
        self::assertSame('POST', $request->method);
        self::assertSame('https://api.prawnwire.com/v1/email/withTemplate', $request->url);
        self::assertSame(
            ['From' => 'ada@example.com', 'To' => 'grace@example.org', 'TemplateModel' => ['name' => 'Grace', 'receipt_id' => 'R-7'], 'TemplateAlias' => 'receipt'],
            $this->transport->lastBody(),
        );
    }

    public function testClientMethodsAreForwarded(): void
    {
        $this->transport->body = '{"org":{"id":"o","name":"Example Co","slug":"example-co"},"key":{"allowed_ips":[]}}';

        $me = Prawnwire::me();

        self::assertSame('Example Co', $me['org']['name'] ?? null);
        self::assertSame('GET', $this->transport->last()->method);
        self::assertSame('https://api.prawnwire.com/v1/me', $this->transport->last()->url);
    }

    public function testTheFacadeRootIsTheContainerClient(): void
    {
        self::assertSame($this->app->make(Client::class), Prawnwire::client());
    }

    public function testEveryResourceHasAnAccessor(): void
    {
        $client = Prawnwire::client();
        $resources = [
            'emails', 'suppressions', 'domains', 'members', 'plans', 'contacts', 'lists', 'fields', 'tags', 'hooks',
            'agentMailboxes', 'agentWebhooks', 'templates', 'events', 'segments', 'forms', 'goals', 'folders', 'campaigns', 'flows',
            'newsletters', 'themes', 'components', 'footers', 'assets', 'sendingAddresses',
        ];

        foreach ($resources as $resource) {
            self::assertSame($client->{$resource}, Prawnwire::{$resource}(), $resource);
        }
    }
}
