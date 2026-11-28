<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract;

/**
 * Transport header names.
 *
 * Incoming request: an implementation reads {@see self::CORRELATION_ID} first (validated with
 * {@see CorrelationId::tryFromString()}); when it is absent or invalid it may take the trace-id of a valid
 * {@see self::TRACEPARENT} header ({@see CorrelationId::tryFromTraceparent()}); otherwise it generates an id.
 * Outgoing response or request: it sends {@see self::CORRELATION_ID}. It never invents a traceparent from a
 * correlation id that is not a 32-hex trace id.
 *
 * HTTP header names are case-insensitive; the values here are the canonical spelling.
 */
final class Headers
{
    /** The correlation id header. */
    public const CORRELATION_ID = 'X-Correlation-Id';

    /** W3C Trace Context header (https://www.w3.org/TR/trace-context/), for interoperability with tracing systems. */
    public const TRACEPARENT = 'traceparent';
}
