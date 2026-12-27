<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Prawnwire\Client;
use Prawnwire\Resources\AgentMailboxes;
use Prawnwire\Resources\AgentWebhooks;
use Prawnwire\Resources\Assets;
use Prawnwire\Resources\Campaigns;
use Prawnwire\Resources\Components;
use Prawnwire\Resources\Contacts;
use Prawnwire\Resources\Domains;
use Prawnwire\Resources\Emails;
use Prawnwire\Resources\Events;
use Prawnwire\Resources\Fields;
use Prawnwire\Resources\Flows;
use Prawnwire\Resources\Folders;
use Prawnwire\Resources\Footers;
use Prawnwire\Resources\Forms;
use Prawnwire\Resources\Goals;
use Prawnwire\Resources\Hooks;
use Prawnwire\Resources\Lists;
use Prawnwire\Resources\Members;
use Prawnwire\Resources\Newsletters;
use Prawnwire\Resources\Plans;
use Prawnwire\Resources\Segments;
use Prawnwire\Resources\SendingAddresses;
use Prawnwire\Resources\Suppressions;
use Prawnwire\Resources\Tags;
use Prawnwire\Resources\Templates;
use Prawnwire\Resources\Themes;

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

    public static function templates(): Templates
    {
        return self::client()->templates;
    }

    public static function events(): Events
    {
        return self::client()->events;
    }

    public static function segments(): Segments
    {
        return self::client()->segments;
    }

    public static function forms(): Forms
    {
        return self::client()->forms;
    }

    public static function goals(): Goals
    {
        return self::client()->goals;
    }

    public static function folders(): Folders
    {
        return self::client()->folders;
    }

    public static function campaigns(): Campaigns
    {
        return self::client()->campaigns;
    }

    public static function flows(): Flows
    {
        return self::client()->flows;
    }

    public static function newsletters(): Newsletters
    {
        return self::client()->newsletters;
    }

    public static function themes(): Themes
    {
        return self::client()->themes;
    }

    public static function components(): Components
    {
        return self::client()->components;
    }

    public static function footers(): Footers
    {
        return self::client()->footers;
    }

    public static function assets(): Assets
    {
        return self::client()->assets;
    }

    public static function sendingAddresses(): SendingAddresses
    {
        return self::client()->sendingAddresses;
    }
}
