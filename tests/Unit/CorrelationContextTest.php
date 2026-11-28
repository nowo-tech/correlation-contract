<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract\Tests\Unit;

use Nowo\CorrelationContract\CorrelationContext;
use Nowo\CorrelationContract\CorrelationId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CorrelationContext::class)]
final class CorrelationContextTest extends TestCase
{
    public function testCausedByIsOptional(): void
    {
        $id      = CorrelationId::fromString('req-1');
        $context = new CorrelationContext($id);

        self::assertSame($id, $context->correlationId);
        self::assertNull($context->causedBy);
    }

    public function testWithCausedByKeepsTheCorrelationIdAndReturnsANewInstance(): void
    {
        $id      = CorrelationId::fromString('req-1');
        $parent  = CorrelationId::fromString('msg-7');
        $context = new CorrelationContext($id);

        $child = $context->withCausedBy($parent);

        self::assertNotSame($context, $child);
        self::assertNull($context->causedBy);
        self::assertSame($id, $child->correlationId);
        self::assertSame($parent, $child->causedBy);
        self::assertNull($child->withCausedBy(null)->causedBy);
    }
}
