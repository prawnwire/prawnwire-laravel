# prawnwire-laravel

The official [Prawnwire](https://prawnwire.com) package for Laravel 11 and 12 (PHP 8.2 and newer). It adds:

- a `prawnwire` **mail transport**, so `Mail::send()` and your Mailables go out through the Prawnwire send API,
- the `Prawnwire` **facade** for the whole API (built on [prawnwire-php](https://github.com/prawnwire/prawnwire-php#readme)),
- a signed **webhook route** with a signature middleware and Laravel events.

```sh
composer require prawnwire/prawnwire-laravel
```

The service provider and the facade alias are found by package discovery. Publish the config file if you want to edit
it:

```sh
php artisan vendor:publish --tag=prawnwire-config
```

## Send mail

Create an API key in the Prawnwire console with the `email:send` scope, and send from an address on one of your
verified domains.

```env
MAIL_MAILER=prawnwire
MAIL_FROM_ADDRESS=ada@example.com
MAIL_FROM_NAME="Ada Example"
PRAWNWIRE_API_KEY=pw_live_...
```

Add the mailer to `config/mail.php`:

```php
'mailers' => [
    'prawnwire' => [
        'transport' => 'prawnwire',
    ],
],
```

Everything Laravel mail can do then works as usual:

```php
Mail::to('grace@example.org')->send(new WelcomeMail());
```

The transport maps To, Cc, Bcc and Reply-To, the HTML and text bodies, attachments, inline images (their Content-ID),
and custom headers. To set a tag and metadata, add the Symfony headers in the `Mailable`'s `using` callback or on the
message:

```php
use Symfony\Component\Mailer\Header\MetadataHeader;
use Symfony\Component\Mailer\Header\TagHeader;

public function build(): static
{
    return $this->view('emails.welcome')
        ->withSymfonyMessage(function ($message) {
            $message->getHeaders()->add(new TagHeader('welcome'));
            $message->getHeaders()->add(new MetadataHeader('plan', 'pro'));
        });
}
```

The id the API returns is the message id of the sent message (`$sent->getSymfonySentMessage()->getMessageId()`). A
message needs at least one To recipient. An API refusal (an unverified domain, a suppressed recipient) is thrown as a
`Symfony\Component\Mailer\Exception\TransportException` whose `getPrevious()` is the
`Prawnwire\Exceptions\PrawnwireException`, with its `status`, `errorCode` and `retryAfter`. Nothing is retried: a send
has no idempotency key, so a retry after a timeout could send the mail twice. Queue the mail with Laravel's queue and
its own retry rules if you want retries.

To use a different key for one mailer, put `'key' => env('OTHER_PRAWNWIRE_KEY')` in its `config/mail.php` entry.

## Use the API

```php
use Prawnwire\Laravel\Facades\Prawnwire;

$sent = Prawnwire::emails()->send([
    'from' => 'Ada <ada@example.com>',
    'to' => 'grace@example.org',
    'subject' => 'Welcome',
    'text' => 'Hi Grace, welcome aboard.',
]);

$page = Prawnwire::agentMailboxes()->messages->list('walk-3@example.com');
```

`Prawnwire::me()` and the resources (`emails()`, `suppressions()`, `domains()`, `members()`, `plans()`, `contacts()`,
`lists()`, `fields()`, `tags()`, `hooks()`, `agentMailboxes()`, `agentWebhooks()`, and the Templates and Newsletters resources
`templates()`, `events()`, `segments()`, `forms()`, `goals()`, `folders()`, `campaigns()`, `flows()`, `newsletters()`, `themes()`,
`components()`, `footers()`, `assets()`, `sendingAddresses()`) are the same as in prawnwire-php;
its README lists every method, the shape of the results, and the errors. You can also inject `Prawnwire\Client`.

### Send with a template

Write a template once, then send it with the values for each message. A Laravel `Mailable` has no template of its own, so send these
through the facade:

```php
Prawnwire::emails()->sendWithTemplate([
    'from' => 'Northwind <billing@example.com>',
    'to' => 'ada@example.com',
    'templateAlias' => 'receipt', // or 'templateId' => 7
    'templateModel' => ['name' => 'Ada', 'receipt_id' => 'R-7'],
]);
```

The keys of `templateModel` are yours and are never renamed. `Prawnwire::templates()` has `list`, `get`, `edit`, `delete`, `stats` and `validate`.

### Agent mailboxes

Give an AI agent or a test runner a mailbox of its own. Create a key with the `agent_mailboxes` scope in the Prawnwire
console, then:

```php
$mailbox = Prawnwire::agentMailboxes()->create([
    'localPart' => 'walk-3', 'domain' => 'example.com', 'name' => 'Sign-up walk 3', 'kind' => 'throwaway', 'expiresIn' => 3600,
]);

// ...trigger the email to $mailbox['address'], then read what arrived:
$page = Prawnwire::agentMailboxes()->messages->list($mailbox['address']);
$mail = Prawnwire::agentMailboxes()->messages->get($mailbox['address'], $page['messages'][0]['id']);
```

## Webhooks

Create an endpoint for agent mailbox events and keep its secret (it is shown once):

```php
$endpoint = Prawnwire::agentWebhooks()->create([
    'url' => 'https://example.com/prawnwire/webhook',
    'events' => ['agent.message.received', 'agent.message.bounced'],
]);
// $endpoint['secret'] starts with whsec_
```

```env
PRAWNWIRE_WEBHOOK_SECRET=whsec_...
```

The package registers `POST /prawnwire/webhook` (named `prawnwire.webhook`; change the path with
`PRAWNWIRE_WEBHOOK_PATH`). It checks the `Prawnwire-Signature` header against the raw request body and the secret,
answers 403 to anything else (a wrong signature, an old one, none), and for a genuine delivery fires events and
answers 204. The route sits outside the `web` middleware group, so it needs no CSRF exemption.

Listen for the events in your app:

```php
use Prawnwire\Laravel\Events\AgentMessageReceived;
use Prawnwire\Laravel\Events\WebhookReceived;

Event::listen(AgentMessageReceived::class, function (AgentMessageReceived $event) {
    $detail = $event->data()['detail']; // mailbox, messageId, folder, from, subject
    // $event->id() is stable across retries: use it to skip a delivery you already handled.
});

Event::listen(WebhookReceived::class, fn (WebhookReceived $event) => logger($event->type()));
```

| Event | Fired for |
|---|---|
| `WebhookReceived` | Every verified delivery, whatever its type |
| `AgentMessageReceived` | `agent.message.received` |
| `AgentMessageDelivered` | `agent.message.delivered` |
| `AgentMessageBounced` | `agent.message.bounced` |
| `AgentMessageComplaint` | `agent.message.complaint` |
| `WebhookTested` | `webhook.test`, the test delivery from `agentWebhooks()->test($id)` |

Each event carries `payload` (the event as Prawnwire sent it), `deliveryId` (the `Prawnwire-Delivery` header), and the
helpers `id()`, `type()` and `data()`. Answer fast: Prawnwire waits 10 seconds for a 2xx, so queue slow work from your
listener.

To protect a route of your own instead, set `prawnwire.webhook.enabled` to `false` and use the middleware alias:

```php
Route::post('/hooks/prawnwire', MyController::class)->middleware('prawnwire.signature');
```

`prawnwire.webhook.tolerance` (default 300) is how many seconds the signed time may differ from now, and
`prawnwire.webhook.middleware` adds middleware, such as a throttle, before the signature check.

## Configuration

`config/prawnwire.php`:

| Key | Env | Default |
|---|---|---|
| `key` | `PRAWNWIRE_API_KEY` | none (the client also reads the environment variable itself) |
| `base_url` | `PRAWNWIRE_BASE_URL` | `https://api.prawnwire.com/v1` |
| `timeout` | `PRAWNWIRE_TIMEOUT` | `30` seconds for the whole exchange; `0` turns it off |
| `webhook.enabled` | | `true` |
| `webhook.path` | `PRAWNWIRE_WEBHOOK_PATH` | `prawnwire/webhook` |
| `webhook.secret` | `PRAWNWIRE_WEBHOOK_SECRET` | none; the route fails with a 500 until it is set |
| `webhook.tolerance` | | `300` |
| `webhook.middleware` | | `[]` |

To send the package's requests somewhere else (a test double, a proxy), bind a `Prawnwire\Http\Transport` in the
container; the client uses it when one is bound.

## Development

This package depends on `prawnwire/prawnwire-php` through a path repository (`../prawnwire-php`), so both folders sit
side by side while you work on them. Once prawnwire-php is on Packagist, the path repository is ignored for everyone
who installs this package.

```sh
composer install
vendor/bin/phpunit
```

## Releasing (maintainers)

Packagist builds releases from git tags. Release prawnwire-php first (tag `v<version>`), then update the
`prawnwire/prawnwire-php` constraint here if needed, update `CHANGELOG.md`, merge to `main`, tag the merge commit
`v<version>` and push the tag. The `composer.json` carries no `version` field on purpose: the tag is the version.

## License

MIT
