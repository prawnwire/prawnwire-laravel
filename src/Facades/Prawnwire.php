<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Prawnwire\Client;
use Prawnwire\Resources\AgentMailboxes;
use Prawnwire\Resources\AgentWebhooks;
use Prawnwire\Resources\Contacts;
use Prawnwire\Resources\Domains;
use Prawnwire\Resources\Emails;
use Prawnwire\Resources\Fields;
use Prawnwire\Resources\Hooks;
use Prawnwire\Resources\Lists;
use Prawnwire\Resources\Members;
use Prawnwire\Resources\Plans;
use Prawnwire\Resources\Suppressions;
use Prawnwire\Resources\Tags;

/**
 * The Prawnwire client, configured from `config/prawnwire.php`.
 *
 * ```php
 * Prawnwire::emails()->send(['from' => 'ada@example.com', 'to' => 'grace@example.org', 'text' => 'Hi']);
 * Prawnwire::agentMailboxes()->messages->list('walk-3@example.com');
 * ```
 *
 * @method static array<string, mixed> me()
 *
 * @see Client
 */
final class Prawnwire extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Client::class;
    }

    /** The client behind the facade. */
    public static function client(): Client
    {
        $client = static::getFacadeRoot();
        if (!$client instanceof Client) {
            throw new \LogicException('The Prawnwire facade root is not a Prawnwire client.');
        }

        return $client;
    }

    public static function emails(): Emails
    {
        return self::client()->emails;
    }

    public static function suppressions(): Suppressions
    {
        return self::client()->suppressions;
    }

    public static function domains(): Domains
    {
        return self::client()->domains;
    }

    public static function members(): Members
    {
        return self::client()->members;
    }

    public static function plans(): Plans
    {
        return self::client()->plans;
    }

    public static function contacts(): Contacts
    {
        return self::client()->contacts;
    }

    public static function lists(): Lists
    {
        return self::client()->lists;
    }

    public static function fields(): Fields
    {
        return self::client()->fields;
    }

    public static function tags(): Tags
    {
        return self::client()->tags;
    }

    public static function hooks(): Hooks
    {
        return self::client()->hooks;
    }

    public static function agentMailboxes(): AgentMailboxes
    {
        return self::client()->agentMailboxes;
    }

    public static function agentWebhooks(): AgentWebhooks
    {
        return self::client()->agentWebhooks;
    }
}
