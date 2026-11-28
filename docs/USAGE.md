# Usage

## Table of contents

- [Consuming the port](#consuming-the-port)
- [Implementing the provider](#implementing-the-provider)
- [Messenger](#messenger)
- [Tests every implementation should have](#tests-every-implementation-should-have)

## Consuming the port

```php
use Nowo\CorrelationContract\CorrelationIdProviderInterface;
use Nowo\CorrelationContract\NullCorrelationIdProvider;

final readonly class RequestLogWriter
{
    public function __construct(
        private LogStore $store,
        private CorrelationIdProviderInterface $correlation = new NullCorrelationIdProvider(),
    ) {
    }

    public function write(LogEntry $entry): void
    {
        $this->store->save($entry, $this->correlation->current()?->toString());
    }
}
```

Use `current()` to record what is there (null is fine) and `currentOrGenerate()` only when you need an id anyway, for
example to hand one to an external system.

## Implementing the provider

A sketch of a host implementation (Symfony listeners named for illustration; the contract does not require Symfony):

```php
use Nowo\CorrelationContract\CorrelationId;
use Nowo\CorrelationContract\CorrelationIdProviderInterface;
use Nowo\CorrelationContract\Headers;

final class RequestCorrelationIdProvider implements CorrelationIdProviderInterface
{
    /** @var list<CorrelationId> */
    private array $stack = [];

    public function current(): ?CorrelationId
    {
        return $this->stack === [] ? null : $this->stack[\count($this->stack) - 1];
    }

    public function currentOrGenerate(): CorrelationId
    {
        return $this->current() ?? CorrelationId::generate(); // generated ids are not stored
    }

    /** Request / message / command start. */
    public function begin(?string $header, ?string $traceparent): CorrelationId
    {
        $id = CorrelationId::tryFromString($header)
            ?? CorrelationId::tryFromTraceparent($traceparent)
            ?? CorrelationId::generate();
        $this->stack[] = $id;

        return $id;
    }

    /** Request / message / command end, success or failure. */
    public function end(): void
    {
        array_pop($this->stack);
    }

    /** Worker reset hook (e.g. kernel.reset): nothing survives into the next request. */
    public function reset(): void
    {
        $this->stack = [];
    }
}
```

At the HTTP edge call `begin($request->headers->get(Headers::CORRELATION_ID), $request->headers->get(Headers::TRACEPARENT))`,
add `Headers::CORRELATION_ID` to the response and call `end()` on terminate (and on exceptions).

## Messenger

When dispatching, add `new CorrelationIdStamp($provider->currentOrGenerate(), $causedBy)`. On the receiving side a
middleware reads `$envelope->last(CorrelationIdStamp::class)`, makes `$stamp->correlationId` current for the handler
and ends it afterwards, also when the handler throws. The stamp survives Messenger's default PHP serializer.

## Tests every implementation should have

- Two requests (or messages) handled one after the other by the same provider instance: the second never sees the
  first one's id, also when the first failed.
- A message handled synchronously during a request: the request's id is current again afterwards.
- `currentOrGenerate()` outside any unit of work, then `current()`: still null.
- An invalid `X-Correlation-Id` (too long, spaces, CR/LF) is replaced, never echoed.
