<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract\Messenger;

use Nowo\CorrelationContract\CorrelationContext;
use Nowo\CorrelationContract\CorrelationId;
use Symfony\Component\Messenger\Stamp\StampInterface;

/**
 * Carries the correlation id (and the cause) of a Symfony Messenger envelope across buses and transports.
 *
 * Only usable when symfony/messenger is installed: this package does not require it (see composer.json `suggest`);
 * loading this class without it fails. The rest of the package never references this class.
 *
 * The host's integration adds the stamp when it dispatches (from the current id) and, when the message is received,
 * makes the stamp's id the current one for the duration of the handler. Survives the default PHP serializer of
 * Messenger transports.
 */
final readonly class CorrelationIdStamp implements StampInterface
{
    public function __construct(
        public CorrelationId $correlationId,
        public ?CorrelationId $causedBy = null,
    ) {
    }

    public static function fromContext(CorrelationContext $context): self
    {
        return new self($context->correlationId, $context->causedBy);
    }

    public function toContext(): CorrelationContext
    {
        return new CorrelationContext($this->correlationId, $this->causedBy);
    }
}
