# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the package follows
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.2.0] - 2026-12-27

Requires `prawnwire/prawnwire-php` 0.2.0 or newer.

### Added

- Facade accessors for the new resources: `templates()`, `events()`, `segments()`, `forms()`, `goals()`, `folders()`, `campaigns()`, `flows()`,
  `newsletters()`, `themes()`, `components()`, `footers()`, `assets()` and `sendingAddresses()`. `Prawnwire::emails()->sendWithTemplate()`
  and `sendBatchWithTemplates()` come with the client.

## [0.1.0] - 2026-12-11

### Added

- A service provider with package auto-discovery, a `config/prawnwire.php` file and the `Prawnwire` facade. Laravel 11
  and 12, PHP 8.2 and newer.
- The `prawnwire` mail transport (`MAIL_MAILER=prawnwire`): addresses (To, Cc, Bcc, Reply-To), HTML and text bodies,
  attachments, inline images, custom headers, and the Symfony `TagHeader` and `MetadataHeader` as the tag and the
  metadata of the message.
- A webhook route with a `prawnwire.signature` middleware, and the events `WebhookReceived`, `AgentMessageReceived`,
  `AgentMessageDelivered`, `AgentMessageBounced`, `AgentMessageComplaint` and `WebhookTested`.
