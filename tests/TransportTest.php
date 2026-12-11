<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Tests;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Laravel\Mail\PrawnwireTransport;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Header\MetadataHeader;
use Symfony\Component\Mailer\Header\TagHeader;

final class TransportTest extends TestCase
{
    public function testTheMailerIsThePrawnwireTransport(): void
    {
        self::assertInstanceOf(PrawnwireTransport::class, Mail::mailer()->getSymfonyTransport());
        self::assertSame('prawnwire', (string) Mail::mailer()->getSymfonyTransport());
    }

    public function testAMessageIsMappedToTheSendApi(): void
    {
        $contentId = '';
        $html = '';
        $sent = Mail::html('<p>placeholder</p>', function (Message $message) use (&$contentId, &$html): void {
            $message->from('ada@example.com', 'Ada Example')
                ->to('grace@example.org', 'Grace Example')
                ->cc('team@example.com')
                ->bcc('audit@example.com')
                ->replyTo('support@example.com')
                ->subject('Welcome');
            $message->getSymfonyMessage()->text('Hello in text');
            $message->attachData('Hello, Ada.', 'hello.txt', ['mime' => 'text/plain']);
            $contentId = substr($message->embedData("\x89PNG\r\n", 'logo.png', 'image/png'), 4);
            $html = '<p>Hello <img src="cid:' . $contentId . '"></p>';
            $message->getSymfonyMessage()->html($html);
            $message->getSymfonyMessage()->getHeaders()
                ->addTextHeader('X-Campaign', 'onboarding')
                ->add(new TagHeader('welcome'))
                ->add(new MetadataHeader('plan', 'pro'));
        });

        $request = $this->transport->last();
        self::assertSame('POST', $request->method);
        self::assertSame('https://api.prawnwire.com/v1/email', $request->url);
        self::assertSame('Bearer ' . self::KEY, $request->headers['Authorization']);

        $body = $this->transport->lastBody();
        self::assertSame('"Ada Example" <ada@example.com>', $body['From']);
        self::assertSame('"Grace Example" <grace@example.org>', $body['To']);
        self::assertSame('team@example.com', $body['Cc']);
        self::assertSame('audit@example.com', $body['Bcc']);
        self::assertSame('support@example.com', $body['ReplyTo']);
        self::assertSame('Welcome', $body['Subject']);
        self::assertSame($html, $body['HtmlBody']);
        self::assertSame('Hello in text', $body['TextBody']);
        self::assertSame('welcome', $body['Tag']);
        self::assertSame(['plan' => 'pro'], $body['Metadata']);
        self::assertSame([['Name' => 'X-Campaign', 'Value' => 'onboarding']], $body['Headers']);

        self::assertCount(2, $body['Attachments']);
        self::assertSame(
            ['Name' => 'hello.txt', 'Content' => base64_encode('Hello, Ada.'), 'ContentType' => 'text/plain'],
            $body['Attachments'][0],
        );
        self::assertSame(
            ['Name' => 'logo.png', 'Content' => base64_encode("\x89PNG\r\n"), 'ContentType' => 'image/png', 'ContentID' => $contentId],
            $body['Attachments'][1],
        );

        self::assertNotNull($sent);
        self::assertSame('9d1f7c3a-6e42-4b8d-a1c5-2f0e8b7a4d36', $sent->getSymfonySentMessage()->getMessageId());
    }

    public function testAnInlineImageThatTheHtmlNamesByItsFileKeepsThatName(): void
    {
        Mail::html('<p><img src="cid:logo.png"></p>', function (Message $message): void {
            $message->from('ada@example.com')->to('grace@example.org')->subject('x');
            $message->embedData('PNG', 'logo.png', 'image/png');
        });

        $body = $this->transport->lastBody();
        self::assertSame('logo.png', $body['Attachments'][0]['ContentID']);
    }

    public function testBccOnlyShowsUpAsBccNotAsAnotherRecipient(): void
    {
        Mail::html('<p>Hi</p>', function (Message $message): void {
            $message->from('ada@example.com')->to('grace@example.org')->cc('team@example.com')->bcc(['audit@example.com', 'grace@example.org'])->subject('x');
        });

        $body = $this->transport->lastBody();
        self::assertSame('grace@example.org', $body['To']);
        self::assertSame('team@example.com', $body['Cc']);
        self::assertSame('audit@example.com', $body['Bcc']);
    }

    public function testTheDefaultFromOfTheAppIsUsed(): void
    {
        Mail::raw('Plain text', function (Message $message): void {
            $message->to('grace@example.org')->subject('Hi');
        });

        $body = $this->transport->lastBody();
        self::assertSame('"Ada Example" <ada@example.com>', $body['From']);
        self::assertSame('Plain text', $body['TextBody']);
        self::assertArrayNotHasKey('HtmlBody', $body);
        self::assertArrayNotHasKey('Attachments', $body);
        self::assertArrayNotHasKey('Headers', $body);
    }

    public function testAnApiRefusalIsATransportExceptionThatKeepsTheCause(): void
    {
        $this->transport->status = 422;
        $this->transport->body = '{"ErrorCode":406,"Message":"Every recipient is on the suppression list."}';

        try {
            Mail::raw('Hi', fn (Message $message) => $message->to('grace@example.org')->subject('Hi'));
            self::fail('The API refused the message, so this should throw.');
        } catch (TransportException $exception) {
            self::assertStringContainsString('Every recipient is on the suppression list.', $exception->getMessage());
            $cause = $exception->getPrevious();
            self::assertInstanceOf(PrawnwireException::class, $cause);
            self::assertSame(406, $cause->errorCode);
            self::assertSame(422, $cause->status);
        }
        self::assertCount(1, $this->transport->requests);
    }

    public function testAMessageWithoutAToRecipientIsRefusedBeforeAnyRequest(): void
    {
        $this->expectException(TransportException::class);
        try {
            Mail::raw('Hi', fn (Message $message) => $message->bcc('audit@example.com')->subject('Hi'));
        } finally {
            self::assertSame([], $this->transport->requests);
        }
    }

    public function testAMailerCanCarryItsOwnKey(): void
    {
        $other = 'pw_live_ZYXWVUTSRQPONMLKJIHGFEDCBAzyxwvutsrqponmlkj';
        config()->set('mail.mailers.prawnwire', ['transport' => 'prawnwire', 'key' => $other]);
        Mail::purge('prawnwire');

        Mail::raw('Hi', fn (Message $message) => $message->to('grace@example.org')->subject('Hi'));

        self::assertSame('Bearer ' . $other, $this->transport->last()->headers['Authorization']);
    }
}
