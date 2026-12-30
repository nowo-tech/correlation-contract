<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract\Tests\Unit;

use Nowo\CorrelationContract\CorrelationId;
use Nowo\CorrelationContract\Tests\Fixtures\RequestCorrelationIdProvider;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

use function count;
use function dirname;
use function explode;
use function file_get_contents;
use function trim;

/**
 * Runs the provider that docs/USAGE.md tells hosts to start from, on one instance that is never reset (a worker that
 * keeps its kernel).
 */
#[CoversNothing]
final class DocumentedProviderTest extends TestCase
{
    public function testTheClassInTheDocumentationIsTheOneTestedHere(): void
    {
        $root  = dirname(__DIR__, 2);
        $class = explode("namespace Nowo\\CorrelationContract\\Tests\\Fixtures;\n", (string) file_get_contents($root . '/tests/Fixtures/RequestCorrelationIdProvider.php'));

        self::assertCount(2, $class);
        self::assertStringContainsString("```php\n" . trim($class[1]) . "\n```\n", (string) file_get_contents($root . '/docs/USAGE.md'));
    }

    public function testOneRequestAfterAnother(): void
    {
        $provider = new RequestCorrelationIdProvider();

        foreach (['r1', 'r2'] as $id) {
            $unit = $provider->beginMain(CorrelationId::fromString($id));
            self::assertSame($id, $provider->current()?->toString());
            self::assertSame($id, $provider->currentOrGenerate()->toString());
            $provider->end($unit);
            self::assertNull($provider->current());
        }
    }

    public function testARequestThatNeverEndedLeavesNothingBehindTheNextOne(): void
    {
        $provider = new RequestCorrelationIdProvider();
        for ($i = 0; $i < 1000; ++$i) {
            $provider->beginMain(CorrelationId::fromString('lost-' . $i));
            $provider->beginNested(CorrelationId::fromString('lost-message-' . $i));
        }

        $unit = $provider->beginMain(CorrelationId::fromString('r2'));
        self::assertSame('r2', $provider->current()?->toString());
        self::assertSame(1, $this->openUnits($provider));

        $provider->end($unit);
        self::assertNull($provider->current());
        self::assertSame(0, $this->openUnits($provider));
    }

    public function testEndingANestedUnitTwiceKeepsTheOuterId(): void
    {
        $provider = new RequestCorrelationIdProvider();
        $request  = $provider->beginMain(CorrelationId::fromString('request'));
        $message  = $provider->beginNested(CorrelationId::fromString('message'));

        $provider->end($message);
        self::assertSame('request', $provider->current()?->toString());

        $provider->end($message);
        self::assertSame('request', $provider->current()?->toString());

        $provider->end($request);
        self::assertNull($provider->current());
    }

    public function testEndingAUnitClosesTheNestedOnesThatNeverEnded(): void
    {
        $provider = new RequestCorrelationIdProvider();
        $request  = $provider->beginMain(CorrelationId::fromString('request'));
        $message  = $provider->beginNested(CorrelationId::fromString('message'));
        $provider->beginNested(CorrelationId::fromString('lost'));

        $provider->end($message);
        self::assertSame('request', $provider->current()?->toString());

        $provider->beginNested(CorrelationId::fromString('lost-too'));
        $provider->end($request);
        self::assertNull($provider->current());
    }

    /**
     * Why the end belongs to terminate and not to the exception event: the error response is still to be built.
     */
    public function testAnEarlyEndTakesTheIdAwayFromTheRestOfTheRequest(): void
    {
        $provider = new RequestCorrelationIdProvider();
        $early    = $provider->beginMain(CorrelationId::fromString('r1'));

        $provider->end($early);
        self::assertNull($provider->current(), 'a response listener finds no id');

        $provider->end($early);
        $next = $provider->beginMain(CorrelationId::fromString('r2'));
        $provider->end($early);
        self::assertSame('r2', $provider->current()?->toString(), 'a late end of an old request does not touch the next one');

        $provider->end($next);
        self::assertNull($provider->current());
    }

    public function testTheDepthIsLimitedAndTheOldestUnitGoesFirst(): void
    {
        $provider = new RequestCorrelationIdProvider();
        $request  = $provider->beginMain(CorrelationId::fromString('request'));
        $units    = [];
        for ($i = 1; $i <= 100; ++$i) {
            $units[] = $provider->beginNested(CorrelationId::fromString('message-' . $i));
            self::assertSame('message-' . $i, $provider->current()?->toString());
        }
        self::assertSame(32, $this->openUnits($provider));

        // The dropped request is closed already; the innermost units still end one by one.
        $provider->end($request);
        self::assertSame('message-100', $provider->current()?->toString());
        $provider->end($units[count($units) - 1]);
        self::assertSame('message-99', $provider->current()?->toString());
    }

    public function testAnIdGeneratedOutsideAUnitIsNotStored(): void
    {
        $provider = new RequestCorrelationIdProvider();

        self::assertFalse($provider->currentOrGenerate()->equals($provider->currentOrGenerate()));
        self::assertNull($provider->current());
    }

    public function testResetDropsEveryUnit(): void
    {
        $provider = new RequestCorrelationIdProvider();
        $provider->beginMain(CorrelationId::fromString('r1'));

        $provider->reset();

        self::assertNull($provider->current());
    }

    private function openUnits(RequestCorrelationIdProvider $provider): int
    {
        return count(((array) $provider)["\0" . RequestCorrelationIdProvider::class . "\0units"]);
    }
}
