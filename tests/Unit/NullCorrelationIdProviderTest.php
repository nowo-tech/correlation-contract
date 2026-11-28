<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract\Tests\Unit;

use Nowo\CorrelationContract\CorrelationIdProviderInterface;
use Nowo\CorrelationContract\NullCorrelationIdProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(NullCorrelationIdProvider::class)]
final class NullCorrelationIdProviderTest extends TestCase
{
    public function testThereIsNeverACurrentId(): void
    {
        $provider = new NullCorrelationIdProvider();

        self::assertInstanceOf(CorrelationIdProviderInterface::class, $provider);
        self::assertNull($provider->current());
    }

    public function testGeneratesWithoutStoring(): void
    {
        $provider = new NullCorrelationIdProvider();

        $first  = $provider->currentOrGenerate();
        $second = $provider->currentOrGenerate();

        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/D', $first->toString());
        self::assertFalse($first->equals($second));
        self::assertNull($provider->current());
    }
}
