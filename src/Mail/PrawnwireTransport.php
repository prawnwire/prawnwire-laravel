<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Mail;

use InvalidArgumentException;
use Prawnwire\Client;
use Prawnwire\Exceptions\PrawnwireException;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Header\MetadataHeader;
use Symfony\Component\Mailer\Header\TagHeader;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;
use Symfony\Component\Mime\Part\DataPart;

/**
 * Sends Laravel mail through the Prawnwire send API (`MAIL_MAILER=prawnwire`).
 *
 * It maps the addresses (To, Cc, Bcc, Reply-To), the HTML and text bodies, attachments, inline images (their
 * Content-ID), custom headers, and the Symfony `TagHeader` and `MetadataHeader` to the tag and the metadata of the
 * message. The id the API returns is the message id of the sent message.
 */
final class PrawnwireTransport extends AbstractTransport
{
    /** Headers the API sets or reads from its own fields: never forwarded as custom headers. */
    private const RESERVED_HEADERS = [
        'from', 'to', 'cc', 'bcc', 'reply-to', 'sender', 'return-path', 'subject', 'date', 'message-id', 'mime-version',
        'content-type', 'content-transfer-encoding',
    ];

    public function __construct(private readonly Client $client)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $original = $message->getOriginalMessage();
        $email = MessageConverter::toEmail($original);

        try {
            $result = $this->client->emails->send($this->payload($email, $message));
        } catch (PrawnwireException $exception) {
            throw new TransportException('Prawnwire: ' . $exception->getMessage(), $exception->status, $exception);
        } catch (InvalidArgumentException $exception) {
            throw new TransportException('Prawnwire: ' . $exception->getMessage(), 0, $exception);
        }

        if (is_string($result['messageId'] ?? null)) {
            $message->setMessageId($result['messageId']);
        }
    }

    public function __toString(): string
    {
        return 'prawnwire';
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Email $email, SentMessage $message): array
    {
        $to = $email->getTo();
        $cc = $email->getCc();
        if ($to === []) {
            throw new TransportException('Prawnwire: a message needs at least one To recipient.');
        }
        $from = $email->getFrom() !== [] ? $email->getFrom() : [$message->getEnvelope()->getSender()];

        $payload = [
            'from' => implode(', ', $this->addresses($from)),
            'to' => $this->addresses($to),
        ];
        if ($cc !== []) {
            $payload['cc'] = $this->addresses($cc);
        }
        // Laravel keeps Bcc out of the headers: the envelope is where the blind recipients are.
        $shown = array_map(static fn (Address $address): string => strtolower($address->getAddress()), [...$to, ...$cc]);
        $bcc = array_values(array_filter(
            $message->getEnvelope()->getRecipients(),
            static fn (Address $address): bool => !in_array(strtolower($address->getAddress()), $shown, true),
        ));
        if ($bcc !== []) {
            $payload['bcc'] = $this->addresses($bcc);
        }
        if ($email->getReplyTo() !== []) {
            $payload['replyTo'] = $this->addresses($email->getReplyTo());
        }
        if ($email->getSubject() !== null) {
            $payload['subject'] = $email->getSubject();
        }
        $html = $this->body($email->getHtmlBody());
        if ($html !== null) {
            $payload['html'] = $html;
        }
        $text = $this->body($email->getTextBody());
        if ($text !== null) {
            $payload['text'] = $text;
        }

        $headers = [];
        $metadata = [];
        foreach ($email->getHeaders()->all() as $header) {
            if ($header instanceof TagHeader) {
                $payload['tag'] ??= $header->getValue();
            } elseif ($header instanceof MetadataHeader) {
                $metadata[$header->getKey()] = $header->getValue();
            } elseif (!in_array(strtolower($header->getName()), self::RESERVED_HEADERS, true)) {
                $headers[] = ['name' => $header->getName(), 'value' => $header->getBodyAsString()];
            }
        }
        if ($headers !== []) {
            $payload['headers'] = $headers;
        }
        if ($metadata !== []) {
            $payload['metadata'] = $metadata;
        }

        $attachments = [];
        foreach ($email->getAttachments() as $attachment) {
            $partHeaders = $attachment->getPreparedHeaders();
            $filename = $partHeaders->getHeaderParameter('Content-Disposition', 'filename');
            $entry = [
                'filename' => $filename ?? 'attachment',
                'data' => $attachment->getBody(),
                'contentType' => $attachment->getMediaType() . '/' . $attachment->getMediaSubtype(),
            ];
            if ($partHeaders->getHeaderBody('Content-Disposition') === 'inline') {
                $entry['contentId'] = $this->contentId($attachment, $filename, $html);
            }
            $attachments[] = $entry;
        }
        if ($attachments !== []) {
            $payload['attachments'] = $attachments;
        }

        return $payload;
    }

    /**
     * The Content-ID the HTML points to. `embed()` returns `cid:<id>` with the id of the part, but in the Laravel 11
     * mail API `embedData()` returns `cid:<file name>`, and Symfony only maps that name to the part's id while it
     * builds the MIME message. The API gets the raw HTML, so use the name when that is what the HTML refers to.
     */
    private function contentId(DataPart $attachment, ?string $filename, ?string $html): string
    {
        $id = $attachment->getContentId();
        if ($filename !== null && $html !== null && !str_contains($html, 'cid:' . $id) && str_contains($html, 'cid:' . $filename)) {
            return $filename;
        }

        return $id;
    }

    /**
     * @param list<Address> $addresses
     * @return list<string>
     */
    private function addresses(array $addresses): array
    {
        return array_map(static fn (Address $address): string => $address->toString(), $addresses);
    }

    /**
     * @param resource|string|null $body
     */
    private function body(mixed $body): ?string
    {
        if (is_resource($body)) {
            $contents = stream_get_contents($body);

            return $contents === false ? null : $contents;
        }

        return is_string($body) ? $body : null;
    }
}
