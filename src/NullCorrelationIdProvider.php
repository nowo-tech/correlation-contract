<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract;

/**
 * The default for packages whose host binds no provider: there is never a current id.
 *
 * {@see self::currentOrGenerate()} returns a new random id on every call (nothing is stored, so two calls give two
 * different ids). Stateless: safe in long-running workers.
 */
final readonly class NullCorrelationIdProvider implements CorrelationIdProviderInterface
{
    public function current(): ?CorrelationId
    {
        return null;
    }

    public function currentOrGenerate(): CorrelationId
    {
        return CorrelationId::generate();
    }
}
