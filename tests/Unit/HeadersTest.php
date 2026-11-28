<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract\Tests\Unit;

use Nowo\CorrelationContract\Headers;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class HeadersTest extends TestCase
{
    public function testHeaderNamesAreFrozen(): void
    {
        self::assertSame('X-Correlation-Id', Headers::CORRELATION_ID);
        self::assertSame('traceparent', Headers::TRACEPARENT);
    }
}
