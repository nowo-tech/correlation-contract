<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract;

/**
 * A correlation id plus, optionally, the id of the event, message or command that caused the current one (causation).
 *
 * The correlation id stays the same along a whole chain (request, then the messages it dispatches, then the messages
 * those dispatch); causedBy points one step back. A consumer that records both can rebuild the tree of a chain.
 * Immutable.
 */
final readonly class CorrelationContext
{
    public function __construct(
        public CorrelationId $correlationId,
        public ?CorrelationId $causedBy = null,
    ) {
    }

    /**
     * The same correlation id with another cause (null: none).
     */
    public function withCausedBy(?CorrelationId $causedBy): self
    {
        return new self($this->correlationId, $causedBy);
    }
}
