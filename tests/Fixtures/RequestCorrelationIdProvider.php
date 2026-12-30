<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract\Tests\Fixtures;

use Nowo\CorrelationContract\CorrelationId;
use Nowo\CorrelationContract\CorrelationIdProviderInterface;

use function array_key_first;
use function array_key_last;
use function count;

final class RequestCorrelationIdProvider implements CorrelationIdProviderInterface
{
    /** Units of work open at the same time; past it the oldest one is dropped. */
    private const MAX_DEPTH = 32;

    /** @var array<int, CorrelationId> open units of work, the innermost last */
    private array $units = [];

    private int $lastUnit = 0;

    public function current(): ?CorrelationId
    {
        $unit = array_key_last($this->units);

        return $unit === null ? null : $this->units[$unit];
    }

    public function currentOrGenerate(): CorrelationId
    {
        return $this->current() ?? CorrelationId::generate(); // generated ids are not stored
    }

    /**
     * Start of a main request, of a message taken from a transport or of a command run from the shell. Nothing can be
     * open around it, so whatever is left belongs to a unit that never ended.
     *
     * @return int the unit, for {@see self::end()}
     */
    public function beginMain(CorrelationId $id): int
    {
        $this->units = [];

        return $this->beginNested($id);
    }

    /**
     * Start of a unit inside another one (a message handled synchronously during a request).
     *
     * @return int the unit, for {@see self::end()}
     */
    public function beginNested(CorrelationId $id): int
    {
        if (count($this->units) >= self::MAX_DEPTH) {
            unset($this->units[array_key_first($this->units)]);
        }

        $this->units[++$this->lastUnit] = $id;

        return $this->lastUnit;
    }

    /**
     * End of a unit, success or failure: closes it and every unit still open inside it. Without effect on a unit that
     * is already closed, so ending one twice never closes the one around it.
     */
    public function end(int $unit): void
    {
        if (!isset($this->units[$unit])) {
            return;
        }

        foreach ($this->units as $open => $id) {
            if ($open >= $unit) {
                unset($this->units[$open]);
            }
        }
    }

    /** Worker reset hook (e.g. kernel.reset), where the kernel is reset between requests. */
    public function reset(): void
    {
        $this->units = [];
    }
}
