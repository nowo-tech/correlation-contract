<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract;

use InvalidArgumentException;
use Stringable;

use function bin2hex;
use function is_string;
use function preg_match;
use function random_bytes;
use function sprintf;
use function str_repeat;
use function strlen;
use function trim;

/**
 * One correlation id: the identifier shared by every log line, audit entry, task and message that belongs to the same
 * request, message or command.
 *
 * Format: 1 to 64 characters out of `A-Z a-z 0-9 . _ : -` (see {@see self::PATTERN}). A W3C trace id (32 lowercase
 * hex), a UUID (36 characters) and a ULID (26 characters) all fit. The value is kept exactly as given: ids are
 * compared case-sensitively and never normalised. The format is made for headers and log lines: `.`, `..`, `-rf` and
 * `123` are valid ids, so never use one as a file name, a path segment, a command argument or an array key.
 *
 * Immutable and stateless: safe to keep in a long-running worker.
 */
final readonly class CorrelationId implements Stringable
{
    /** Accepted format of a correlation id. */
    public const PATTERN = '/^[A-Za-z0-9._:-]{1,64}$/D';

    /** Maximum length in characters. */
    public const MAX_LENGTH = 64;

    /** Matches a W3C traceparent header (any version; the version-00 length is checked separately). */
    private const TRACEPARENT_PATTERN = '/^([0-9a-f]{2})-([0-9a-f]{32})-([0-9a-f]{16})-([0-9a-f]{2})(-.*)?$/D';

    /**
     * @param string $value the id, validated against {@see self::PATTERN}
     *
     * @throws InvalidArgumentException when the value does not match the format
     */
    public function __construct(public string $value)
    {
        self::assertFormat($value);
    }

    /**
     * Unserialization keeps the format too: the serialized form is unchanged and the value is checked like the
     * constructor's.
     *
     * @param array<array-key, mixed> $data
     *
     * @throws InvalidArgumentException when the value is missing or does not match the format
     */
    public function __unserialize(array $data): void
    {
        $value = $data['value'] ?? null;
        if (!is_string($value)) {
            throw new InvalidArgumentException('A serialized correlation id must hold a string value.');
        }

        self::assertFormat($value);
        $this->value = $value;
    }

    /**
     * @throws InvalidArgumentException when the value does not match the format
     */
    public static function fromString(string $value): self
    {
        return new self($value);
    }

    /**
     * Use for untrusted input (an incoming header): returns null instead of throwing.
     */
    public static function tryFromString(?string $value): ?self
    {
        if ($value === null || preg_match(self::PATTERN, $value) !== 1) {
            return null;
        }

        return new self($value);
    }

    /**
     * A new random id: 32 lowercase hex characters (128 bits from random_bytes()), the shape of a W3C trace id.
     */
    public static function generate(): self
    {
        return new self(bin2hex(random_bytes(16)));
    }

    /**
     * The trace-id of a W3C traceparent header (https://www.w3.org/TR/trace-context/#traceparent-header) as a
     * correlation id, or null when the header is not a valid traceparent.
     *
     * Rejected: version `ff`, a version-00 header with extra fields, an all-zero trace-id or parent-id, uppercase hex.
     * Surrounding spaces and tabs are ignored. Higher versions are accepted with trailing fields, as the specification
     * asks.
     */
    public static function tryFromTraceparent(?string $header): ?self
    {
        if ($header === null || preg_match(self::TRACEPARENT_PATTERN, trim($header, " \t"), $m) !== 1) {
            return null;
        }

        [, $version, $traceId, $parentId] = $m;
        if ($version === 'ff' || ($version === '00' && isset($m[5]))) {
            return null;
        }

        if ($traceId === str_repeat('0', 32) || $parentId === str_repeat('0', 16)) {
            return null;
        }

        return new self($traceId);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * @throws InvalidArgumentException when the value does not match the format
     */
    private static function assertFormat(string $value): void
    {
        if (preg_match(self::PATTERN, $value) !== 1) {
            throw new InvalidArgumentException(sprintf('A correlation id is 1 to %d characters out of [A-Za-z0-9._:-]; got a %d-character string that does not match.', self::MAX_LENGTH, strlen($value)));
        }
    }
}
