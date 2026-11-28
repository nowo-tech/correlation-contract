# Installation

```bash
composer require nowo-tech/correlation-contract
```

Requirements: PHP 8.2 – 8.5. No other dependency: no Symfony, no PSR package.

`Messenger\CorrelationIdStamp` additionally needs `symfony/messenger` ^7.4 || ^8.0, which this package only suggests:

```bash
composer require symfony/messenger
```

The package ships the contract only. The host application binds `CorrelationIdProviderInterface` to its own
implementation (its integration layer); packages that consume the port default to `NullCorrelationIdProvider` until
the host does.
