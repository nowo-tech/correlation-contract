<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract\Tests\Unit;

use InvalidArgumentException;
use Nowo\CorrelationContract\CorrelationId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function serialize;
use function sprintf;
use function str_repeat;
use function strlen;
use function unserialize;

#[CoversClass(CorrelationId::class)]
final class CorrelationIdTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function validIds(): iterable
    {
        yield 'one char' => ['a'];
        yield '64 chars' => [str_repeat('Z', 64)];
        yield 'W3C trace id' => ['4bf92f3577b34da6a3ce929d0e0e4736'];
        yield 'UUID' => ['0b9e5e4c-7d0a-4c2e-9f3b-2a1d6c8e9f10'];
        yield 'ULID' => ['01HZX3J9K6Q8R2T4V6W8Y0A2C4'];
        yield 'every allowed symbol' => ['req.42_a:b-C'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidIds(): iterable
    {
        yield 'empty' => [''];
        yield '65 chars' => [str_repeat('a', 65)];
        yield 'space' => ['a b'];
        yield 'trailing newline' => ["abc\n"];
        yield 'slash' => ['a/b'];
        yield 'non-ascii' => ['caf\u{e9}'];
        yield 'header injection' => ["abc\r\nX-Evil: 1"];
    }

    #[DataProvider('validIds')]
    public function testAcceptsTheFormat(string $value): void
    {
        $id = CorrelationId::fromString($value);

        self::assertSame($value, $id->value);
        self::assertSame($value, $id->toString());
        self::assertSame($value, (string) $id);
        self::assertSame($value, CorrelationId::tryFromString($value)?->toString());
        self::assertSame($value, (new CorrelationId($value))->value);
    }

    #[DataProvider('invalidIds')]
    public function testFromStringRejectsAnythingElse(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A correlation id is 1 to 64 characters');

        CorrelationId::fromString($value);
    }

    #[DataProvider('invalidIds')]
    public function testTryFromStringReturnsNullForAnythingElse(string $value): void
    {
        self::assertNull(CorrelationId::tryFromString($value));
    }

    public function testTryFromStringAcceptsNull(): void
    {
        self::assertNull(CorrelationId::tryFromString(null));
    }

    #[DataProvider('validIds')]
    public function testSurvivesSerialization(string $value): void
    {
        $id = CorrelationId::fromString($value);

        self::assertSame($this->payload(sprintf('s:5:"value";s:%d:"%s";', strlen($value), $value)), serialize($id), 'the serialized form of 0.1.0');
        self::assertEquals($id, unserialize(serialize($id)));
    }

    #[DataProvider('invalidIds')]
    public function testUnserializeRejectsAnythingElse(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A correlation id is 1 to 64 characters');

        unserialize($this->payload(sprintf('s:5:"value";s:%d:"%s";', strlen($value), $value)));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function payloadsWithoutAString(): iterable
    {
        yield 'no property' => [''];
        yield 'integer' => ['s:5:"value";i:123;'];
        yield 'null' => ['s:5:"value";N;'];
    }

    #[DataProvider('payloadsWithoutAString')]
    public function testUnserializeRejectsAPayloadWithoutAString(string $properties): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must hold a string value');

        unserialize($this->payload($properties));
    }

    public function testErrorMessageDoesNotEchoTheInput(): void
    {
        try {
            CorrelationId::fromString('<script>');
            self::fail('Expected an exception.');
        } catch (InvalidArgumentException $e) {
            self::assertStringNotContainsString('<script>', $e->getMessage());
            self::assertStringContainsString('8-character', $e->getMessage());
        }
    }

    public function testGenerateGives32LowercaseHexAndDifferentIds(): void
    {
        $a = CorrelationId::generate();
        $b = CorrelationId::generate();

        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/D', $a->toString());
        self::assertFalse($a->equals($b));
    }

    public function testEqualsComparesTheExactValue(): void
    {
        self::assertTrue(CorrelationId::fromString('abc')->equals(CorrelationId::fromString('abc')));
        self::assertFalse(CorrelationId::fromString('abc')->equals(CorrelationId::fromString('ABC')));
    }

    public function testTraceparentGivesTheTraceId(): void
    {
        $id = CorrelationId::tryFromTraceparent('00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01');

        self::assertSame('4bf92f3577b34da6a3ce929d0e0e4736', $id?->toString());
    }

    public function testTraceparentToleratesSurroundingWhitespaceAndFutureVersions(): void
    {
        self::assertSame(
            '4bf92f3577b34da6a3ce929d0e0e4736',
            CorrelationId::tryFromTraceparent(" \t00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-00 ")?->toString(),
        );
        self::assertSame(
            '4bf92f3577b34da6a3ce929d0e0e4736',
            CorrelationId::tryFromTraceparent('01-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01-future')?->toString(),
        );
    }

    /**
     * @return iterable<string, array{string|null}>
     */
    public static function invalidTraceparents(): iterable
    {
        yield 'null' => [null];
        yield 'empty' => [''];
        yield 'version ff' => ['ff-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01'];
        yield 'version 00 with extra field' => ['00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01-x'];
        yield 'zero trace id' => ['00-00000000000000000000000000000000-00f067aa0ba902b7-01'];
        yield 'zero parent id' => ['00-4bf92f3577b34da6a3ce929d0e0e4736-0000000000000000-01'];
        yield 'uppercase' => ['00-4BF92F3577B34DA6A3CE929D0E0E4736-00f067aa0ba902b7-01'];
        yield 'short trace id' => ['00-4bf92f3577b34da6a3ce929d0e0e473-00f067aa0ba902b7-01'];
        yield 'trailing newline' => ["00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01\n"];
        yield 'correlation id' => ['req-42'];
    }

    #[DataProvider('invalidTraceparents')]
    public function testTraceparentRejectsInvalidHeaders(?string $header): void
    {
        self::assertNull(CorrelationId::tryFromTraceparent($header));
    }

    private function payload(string $properties): string
    {
        return sprintf('O:%d:"%s":%d:{%s}', strlen(CorrelationId::class), CorrelationId::class, $properties === '' ? 0 : 1, $properties);
    }
}
