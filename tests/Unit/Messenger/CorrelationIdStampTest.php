<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract\Tests\Unit\Messenger;

use Nowo\CorrelationContract\CorrelationContext;
use Nowo\CorrelationContract\CorrelationId;
use Nowo\CorrelationContract\Messenger\CorrelationIdStamp;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\StampInterface;
use Symfony\Component\Messenger\Transport\Serialization\PhpSerializer;

#[CoversClass(CorrelationIdStamp::class)]
final class CorrelationIdStampTest extends TestCase
{
    public function testIsAMessengerStamp(): void
    {
        $stamp = new CorrelationIdStamp(CorrelationId::fromString('req-1'));

        self::assertInstanceOf(StampInterface::class, $stamp);
        self::assertSame('req-1', $stamp->correlationId->toString());
        self::assertNull($stamp->causedBy);
    }

    public function testConvertsFromAndToAContext(): void
    {
        $context = new CorrelationContext(CorrelationId::fromString('req-1'), CorrelationId::fromString('msg-7'));

        $stamp = CorrelationIdStamp::fromContext($context);
        $back  = $stamp->toContext();

        self::assertSame($context->correlationId, $stamp->correlationId);
        self::assertSame($context->causedBy, $stamp->causedBy);
        self::assertSame($context->correlationId, $back->correlationId);
        self::assertSame($context->causedBy, $back->causedBy);
    }

    public function testSurvivesTheDefaultTransportSerializer(): void
    {
        $serializer = new PhpSerializer();
        $envelope   = new Envelope(new stdClass(), [
            new CorrelationIdStamp(CorrelationId::fromString('req-1'), CorrelationId::fromString('msg-7')),
        ]);

        $stamp = $serializer->decode($serializer->encode($envelope))->last(CorrelationIdStamp::class);

        self::assertInstanceOf(CorrelationIdStamp::class, $stamp);
        self::assertSame('req-1', $stamp->correlationId->toString());
        self::assertSame('msg-7', $stamp->causedBy?->toString());
    }
}
