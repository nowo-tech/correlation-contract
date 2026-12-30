# Usage

## Table of contents

- [Consuming the port](#consuming-the-port)
- [Implementing the provider](#implementing-the-provider)
  - [Which id to begin with](#which-id-to-begin-with)
- [Storing the id](#storing-the-id)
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

A provider to start from. It needs no framework, and it keeps its promises on an instance that is never reset: a
request that never ended, a unit that is ended twice and an endless nesting are all harmless. The tests of this
package run this very class.

```php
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
```

Where to call it (Symfony events named for illustration; the contract does not require Symfony):

| Moment | Call |
|--------|------|
| `kernel.request`, **main request only**, with a high priority | `$unit = $provider->beginMain($id)`; keep `$unit` in the request's attributes |
| `kernel.response`, main request | send `$id->toString()` as `Headers::CORRELATION_ID` |
| `kernel.terminate` | `$provider->end($unit)`, if the request has a `$unit` |
| A message taken from a transport (its envelope has a `ConsumedByWorkerStamp`), a command run from the shell | `beginMain()`, then `end()` in a `finally` |
| A message handled synchronously, a command run by another one | `beginNested()`, then `end()` in a `finally` |
| `kernel.reset`, where the kernel is reset | `$provider->reset()` |

- **A main unit empties the stack before it begins.** Without a kernel reset nothing else removes the id of a request
  that was aborted before its end. Until the next main unit begins that id is still there, so work outside any unit
  must not read the provider: give such work its own unit.
- **Call `end()` exactly once per unit, at its very end**: at terminate, or in a `finally`. Do not call it on
  `kernel.exception`: the error response is still to be built, and its listeners would find no id.
- **Register the request listener with a high priority**, so that what other listeners record already has the id. An
  earlier listener can still answer or fail first, so check at terminate that `$unit` exists.
- **Recognise a message from a transport by `ConsumedByWorkerStamp`**, not by `ReceivedStamp`: the `sync://` transport
  adds `ReceivedStamp` too, and `beginMain()` there would drop the unit of the request around it.
- **`messenger:consume` is itself a command:** the first message it takes replaces the command's unit, and between two
  messages there is no current id.
- **Keep a depth limit.** It bounds the memory of a worker whatever goes wrong. Past 32 open units the outermost one is
  dropped first; the innermost, current one stays right.
- **One unit of work at a time per instance.** Nested is fine, interleaved is not: in a runtime that switches between
  requests inside one process (fibers, coroutines), one shared instance would mix their ids.

### Which id to begin with

At an edge that anyone can reach, generate it. Take an incoming id only from a proxy or service you trust:

```php
use Nowo\CorrelationContract\CorrelationId;
use Nowo\CorrelationContract\Headers;

$id = $cameFromATrustedProxyOrService
    ? CorrelationId::tryFromString($request->headers->get(Headers::CORRELATION_ID))
        ?? CorrelationId::tryFromTraceparent($request->headers->get(Headers::TRACEPARENT))
        ?? CorrelationId::generate()
    : CorrelationId::generate();
```

If the id an untrusted client sent is useful to you, store it in a column of its own and never as the correlation id.
The rules behind this are in [SECURITY.md](SECURITY.md#trust-rules).

## Storing the id

- **Column:** a nullable `VARCHAR(64)` with an ASCII binary collation, because ids are case-sensitive and the default
  collation of MySQL and MariaDB is not (`abc` would also find `ABC`):
  `correlation_id VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL`. PostgreSQL and SQLite compare
  case-sensitively by default.
- **Not unique:** many rows share one id, and two different requests may too. An index is fine, a unique constraint is
  not.
- **Tenant first:** filter a search by tenant (or by whatever separates your customers) and only then by id.
- **Not a name:** `.`, `..`, `-rf` and `123` are valid ids. Never use one as a file name, a path segment of a URL or a
  command argument, and not as a PHP array key either (`'123'` becomes the integer `123`).

## Messenger

When dispatching, add `new CorrelationIdStamp($provider->currentOrGenerate(), $causedBy)`. On the receiving side a
middleware reads `$envelope->last(CorrelationIdStamp::class)`, makes `$stamp->correlationId` current for the handler
and ends it afterwards, also when the handler throws. The stamp survives Messenger's default PHP serializer; an id
that does not match the format is refused when the message is decoded.

## Tests every implementation should have

- Two requests (or messages) handled one after the other by the same provider instance: the second never sees the
  first one's id, also when the first failed.
- A request that never ended, then another one on the same instance without a reset: only the second one's id is there,
  and nothing is left after it.
- A message handled synchronously during a request: the request's id is current again afterwards, also when the message
  is ended twice.
- A request that fails: its id is still current while the error response is built.
- `currentOrGenerate()` outside any unit of work, then `current()`: still null.
- An invalid `X-Correlation-Id` (too long, spaces, CR/LF) is replaced, never echoed.
- A valid `X-Correlation-Id` from an untrusted client does not become the current id.
