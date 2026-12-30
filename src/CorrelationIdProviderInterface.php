<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract;

/**
 * Port: the correlation id of the unit of work being handled right now.
 *
 * Implemented once, by the host's integration layer (it reads or creates the id at the HTTP edge, when a message is
 * received and when a console command starts). Consumed by packages that log, audit, trace or store work: they
 * type-hint this interface through an optional port and default to {@see NullCorrelationIdProvider}.
 *
 * Long-running workers (FrankenPHP worker mode, RoadRunner, Messenger consumers, kernel kept alive between requests):
 *
 * - One instance serves many requests and messages. The id of one request, message or command must never be visible
 *   while handling the next one: an implementation that keeps the current id in a property sets it when the unit of
 *   work starts and clears it when it ends (for example in a terminate / message-handled / message-failed listener and
 *   in a reset hook such as Symfony's `kernel.reset`), including when the unit of work fails.
 * - An end can be lost (an aborted request) and the kernel may never be reset: the start of a main request, received
 *   message or command drops whatever is still open, and the number of nested units is limited.
 * - Each unit of work ends exactly once, at the very end (terminate, or a `finally`), not on the exception: the error
 *   response is still part of it.
 * - A nested unit of work (a message handled synchronously inside a request) restores the outer id when it ends.
 * - {@see self::currentOrGenerate()} outside any unit of work must not store the generated id, or it would leak into
 *   the next one.
 * - Consumers must not cache the returned id in their own properties: ask the provider every time.
 */
interface CorrelationIdProviderInterface
{
    /**
     * The id of the current request, message or command; null outside any (or when the host has no correlation
     * support).
     */
    public function current(): ?CorrelationId;

    /**
     * The current id; outside any unit of work, a newly generated one (see the worker-mode rules: not stored).
     */
    public function currentOrGenerate(): CorrelationId;
}
