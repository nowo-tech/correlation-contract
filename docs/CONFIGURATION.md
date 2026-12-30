# Configuration

This package has **no configuration**: it holds a value object, an interface, a null implementation, a context value
object, header names and an optional Messenger stamp. Where the id comes from (which header wins, whether a
traceparent is honoured, how ids propagate to messages and commands) is decided by the host's implementation of
`CorrelationIdProviderInterface`; see the README for the recommended order, the trust rules and the worker-mode rules.
