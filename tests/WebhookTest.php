<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Tests;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Prawnwire\Laravel\Events\AgentMessageBounced;
use Prawnwire\Laravel\Events\AgentMessageComplaint;
use Prawnwire\Laravel\Events\AgentMessageDelivered;
use Prawnwire\Laravel\Events\AgentMessageReceived;
use Prawnwire\Laravel\Events\WebhookReceived;
use Prawnwire\Laravel\Events\WebhookTested;

final class WebhookTest extends TestCase
{
    private const PAYLOAD = '{"id":"evt_1842","type":"agent.message.received","createdAt":"2026-12-10T09:31:04.000Z","orgId":"0b7f3c1e-5a2d-4c8e-9f10-6d3e2a1b4c5d","data":{"contactId":null,"ref":null,"approximate":false,"detail":{"mailbox":"walk-3@example.com","messageId":"aW5ib3g6MTc2NDQ5ODAwMDoxMjM","folder":"inbox","from":"no-reply@example.net","subject":"Confirm your email \u00e9"}}}';

    /** Fakes only this package's events: the framework fires its own around every request. */
    private function fakeWebhookEvents(): void
    {
        Event::fake([
            WebhookReceived::class, AgentMessageReceived::class, AgentMessageDelivered::class, AgentMessageBounced::class,
            AgentMessageComplaint::class, WebhookTested::class,
        ]);
    }

    private function signature(string $body, ?int $time = null, string $secret = self::SECRET): string
    {
        $time ??= time();

        return 't=' . $time . ',v1=' . hash_hmac('sha256', $time . '.' . $body, $secret);
    }

    private function deliver(string $body, ?string $signature, string $uri = '/prawnwire/webhook'): \Illuminate\Testing\TestResponse
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_PRAWNWIRE_DELIVERY' => 'dlv_1'];
        if ($signature !== null) {
            $server['HTTP_PRAWNWIRE_SIGNATURE'] = $signature;
        }

        return $this->call('POST', $uri, [], [], [], $server, $body);
    }

    public function testAGenuineDeliveryFiresTheGenericAndTheSpecificEvent(): void
    {
        $this->fakeWebhookEvents();

        $this->deliver(self::PAYLOAD, $this->signature(self::PAYLOAD))->assertNoContent();

        Event::assertDispatched(WebhookReceived::class, function (WebhookReceived $event): bool {
            return $event->id() === 'evt_1842'
                && $event->type() === 'agent.message.received'
                && $event->deliveryId === 'dlv_1'
                && ($event->data()['detail'] ?? null) !== null;
        });
        Event::assertDispatched(AgentMessageReceived::class, fn (AgentMessageReceived $event): bool => $event->id() === 'evt_1842');
        Event::assertNotDispatched(AgentMessageBounced::class);
        Event::assertDispatchedTimes(WebhookReceived::class, 1);
    }

    public function testEachKnownTypeFiresItsOwnEvent(): void
    {
        $types = [
            'agent.message.received' => AgentMessageReceived::class,
            'agent.message.delivered' => AgentMessageDelivered::class,
            'agent.message.bounced' => AgentMessageBounced::class,
            'agent.message.complaint' => AgentMessageComplaint::class,
            'webhook.test' => WebhookTested::class,
        ];
        foreach ($types as $type => $class) {
            $this->fakeWebhookEvents();
            $body = json_encode(['id' => 'evt_' . $type, 'type' => $type, 'createdAt' => '2026-12-10T09:31:04.000Z', 'orgId' => 'o', 'data' => new \stdClass()], JSON_THROW_ON_ERROR);

            $this->deliver($body, $this->signature($body))->assertNoContent();

            Event::assertDispatched($class);
            Event::assertDispatched(WebhookReceived::class);
        }
    }

    public function testAnUnknownTypeStillFiresTheGenericEvent(): void
    {
        $this->fakeWebhookEvents();
        $body = '{"id":"evt_9","type":"subscribed","createdAt":"2026-12-10T09:31:04.000Z","orgId":"o","data":{}}';

        $this->deliver($body, $this->signature($body))->assertNoContent();

        Event::assertDispatched(WebhookReceived::class, fn (WebhookReceived $event): bool => $event->type() === 'subscribed');
        Event::assertNotDispatched(AgentMessageReceived::class);
    }

    public function testATamperedBodyIsForbiddenAndFiresNothing(): void
    {
        $this->fakeWebhookEvents();

        $this->deliver(str_replace('Confirm', 'Confirn', self::PAYLOAD), $this->signature(self::PAYLOAD))->assertForbidden();

        Event::assertNothingDispatched();
    }

    public function testAnExpiredSignatureIsForbidden(): void
    {
        $this->fakeWebhookEvents();

        $this->deliver(self::PAYLOAD, $this->signature(self::PAYLOAD, time() - 301))->assertForbidden();

        Event::assertNothingDispatched();
    }

    public function testASignatureWithTheWrongSecretOrNoHeaderIsForbidden(): void
    {
        $this->fakeWebhookEvents();

        $this->deliver(self::PAYLOAD, $this->signature(self::PAYLOAD, null, 'whsec_other'))->assertForbidden();
        $this->deliver(self::PAYLOAD, null)->assertForbidden();
        $this->deliver(self::PAYLOAD, 'garbage')->assertForbidden();

        Event::assertNothingDispatched();
    }

    public function testTheToleranceComesFromTheConfig(): void
    {
        config()->set('prawnwire.webhook.tolerance', 1000);
        $this->fakeWebhookEvents();

        $this->deliver(self::PAYLOAD, $this->signature(self::PAYLOAD, time() - 900))->assertNoContent();

        Event::assertDispatched(WebhookReceived::class);
    }

    public function testASignedBodyThatIsNotAnEventIsABadRequest(): void
    {
        $this->fakeWebhookEvents();
        $body = '{"hello":"world"}';

        $this->deliver($body, $this->signature($body))->assertStatus(400);

        Event::assertNothingDispatched();
    }

    public function testWithoutASecretTheRouteFailsLoudlyInsteadOfAcceptingEverything(): void
    {
        config()->set('prawnwire.webhook.secret', null);
        $this->fakeWebhookEvents();
        $this->withoutExceptionHandling();

        $this->expectException(\RuntimeException::class);
        $this->deliver(self::PAYLOAD, $this->signature(self::PAYLOAD));
    }

    public function testTheMiddlewareAliasProtectsARouteOfYourOwn(): void
    {
        Route::post('/mine', fn (): string => 'ok')->middleware('prawnwire.signature');

        $this->deliver(self::PAYLOAD, $this->signature(self::PAYLOAD), '/mine')->assertOk();
        $this->deliver(self::PAYLOAD, 'nope', '/mine')->assertForbidden();
    }

    public function testTheRouteIsNamed(): void
    {
        self::assertSame('/prawnwire/webhook', route('prawnwire.webhook', [], false));
    }
}
