<?php

declare(strict_types=1);

namespace CobreBase\Tests;

use CobreBase\Webhook;
use CobreBase\WebhookSignatureError;
use PHPUnit\Framework\TestCase;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_testsecret';

    private const PAYLOAD = '{"id":"evt_1","object":"event","type":"invoice.paid","created":1727182860,"livemode":false,"data":{"object":{"id":"inv_1","object":"invoice"}}}';

    private const TIMESTAMP = 1727182860;

    private const HEX = 'c149f03114b38c7fce750a8e4ef7699f546c527c4c351339514cff1d64ce4e03';

    public function testSharedVector(): void
    {
        $header = Webhook::sign(self::PAYLOAD, self::SECRET, self::TIMESTAMP);
        $this->assertSame('t='.self::TIMESTAMP.',v1='.self::HEX, $header);
        $this->assertTrue(Webhook::verify(self::PAYLOAD, $header, self::SECRET, 300, self::TIMESTAMP));

        $event = Webhook::constructEvent(self::PAYLOAD, $header, self::SECRET, 300, self::TIMESTAMP);
        $this->assertSame('invoice.paid', $event['type']);
        $this->assertSame('inv_1', $event['data']['object']['id']);
    }

    public function testToleranceBoundary(): void
    {
        $header = Webhook::sign(self::PAYLOAD, self::SECRET, self::TIMESTAMP);
        $this->assertTrue(Webhook::verify(self::PAYLOAD, $header, self::SECRET, 300, self::TIMESTAMP + 300));
        $this->assertFalse(Webhook::verify(self::PAYLOAD, $header, self::SECRET, 300, self::TIMESTAMP + 301));
    }

    public function testAcceptsAnySignatureWhileTheSecretRotates(): void
    {
        $current = Webhook::sign(self::PAYLOAD, 'whsec_novo', self::TIMESTAMP);
        $previous = 'v1='.self::HEX;
        $verify = static fn (string $header, string $secret): bool => Webhook::verify(self::PAYLOAD, $header, $secret, 300, self::TIMESTAMP);

        $this->assertTrue($verify($current.','.$previous, 'whsec_novo'));
        $this->assertTrue($verify($current.','.$previous, self::SECRET));
        $this->assertTrue($verify('t='.self::TIMESTAMP.', v2=ff, '.$previous, self::SECRET));
        $this->assertFalse($verify($current.','.$previous, 'whsec_outro'));
        $this->assertFalse($verify('t='.self::TIMESTAMP, self::SECRET));
        $this->assertFalse($verify($previous, self::SECRET));
    }

    /** A referência vive no repositório do Cobre Base. Fora dele não há com o que comparar. */
    public function testListsEveryDocumentedEventType(): void
    {
        $spec = __DIR__.'/../../mcp/spec/openapi-webhooks.json';
        if (! is_file($spec)) {
            $this->markTestSkipped('referência dos webhooks ausente');
        }
        $paths = array_keys(json_decode((string) file_get_contents($spec), true)['paths']);
        $documented = array_map(static fn (string $path): string => basename($path), preg_grep('~/webhooks/outbound/[a-z]~', $paths));

        $this->assertEqualsCanonicalizing($documented, Webhook::EVENT_TYPES);
    }

    public function testRejectsTamperedBodyMissingHeaderAndStaleTimestamp(): void
    {
        $header = Webhook::sign(self::PAYLOAD, self::SECRET, 1000);
        $this->assertFalse(Webhook::verify(self::PAYLOAD.' ', $header, self::SECRET, 10_000_000, 1000));
        $this->assertFalse(Webhook::verify(self::PAYLOAD, null, self::SECRET, 300, self::TIMESTAMP));
        $this->assertFalse(Webhook::verify(self::PAYLOAD, $header, self::SECRET, 10, self::TIMESTAMP));
        $this->expectException(WebhookSignatureError::class);
        Webhook::constructEvent(self::PAYLOAD, 't=1,v1=abcd', self::SECRET, 300, 1);
    }
}
