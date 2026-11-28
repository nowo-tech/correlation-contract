<?php

declare(strict_types=1);

namespace Nowo\CorrelationContract\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

use function dirname;
use function file_get_contents;
use function glob;
use function preg_match_all;

#[CoversNothing]
final class FrameworkFreeTest extends TestCase
{
    /**
     * Everything outside src/Messenger imports nothing but PHP and this package, so the contract works without
     * Symfony; only the optional Messenger stamp names symfony/messenger.
     */
    public function testCoreSourcesImportOnlyPhpAndThisPackage(): void
    {
        $files = glob(dirname(__DIR__, 2) . '/src/*.php');
        self::assertNotFalse($files);
        self::assertCount(5, $files);

        foreach ($files as $file) {
            $source = file_get_contents($file);
            self::assertIsString($source);
            preg_match_all('/^use\s+([^;]+);/m', $source, $imports);
            foreach ($imports[1] as $import) {
                self::assertMatchesRegularExpression('/^(Nowo\\\\CorrelationContract\\\\|function [a-z_0-9]+$|[A-Z][A-Za-z]+$)/', $import, $file);
            }
            self::assertStringNotContainsString('Symfony\\', $source, $file);
            self::assertStringNotContainsString('Messenger\\', $source, $file);
        }
    }
}
