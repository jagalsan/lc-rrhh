<?php

declare(strict_types=1);

namespace LaCochera\Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class LayerDependencyTest extends TestCase
{
    private const SRC = __DIR__ . '/../../src';

    public function testDomainOnlyDependsOnDomain(): void
    {
        self::assertSame([], $this->violations('Domain', ['Domain']));
    }

    public function testApplicationOnlyDependsOnDomainAndApplication(): void
    {
        self::assertSame([], $this->violations('Application', ['Domain', 'Application']));
    }

    /**
     * @param list<string> $allowedLayers
     *
     * @return list<string>
     */
    private function violations(string $layer, array $allowedLayers): array
    {
        $violations = [];
        foreach ($this->filesInLayer($layer) as $file) {
            foreach ($this->importedClasses($file) as $import) {
                if (!$this->isAllowed($import, $allowedLayers)) {
                    $violations[] = basename($file) . " imports {$import}";
                }
            }
        }

        return $violations;
    }

    /** @param list<string> $allowedLayers */
    private function isAllowed(string $import, array $allowedLayers): bool
    {
        if (!str_contains($import, '\\')) {
            return true;
        }
        if (!str_starts_with($import, 'LaCochera\\')) {
            return false;
        }
        $segments = explode('\\', $import);

        return in_array($segments[2] ?? '', $allowedLayers, true);
    }

    /** @return list<string> */
    private function filesInLayer(string $layer): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::SRC, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            $path = $file->getPathname();
            if (str_ends_with($path, '.php') && str_contains($path, DIRECTORY_SEPARATOR . $layer . DIRECTORY_SEPARATOR)) {
                $files[] = $path;
            }
        }

        return $files;
    }

    /** @return list<string> */
    private function importedClasses(string $file): array
    {
        preg_match_all('/^use\s+([^;\s]+)/m', (string) file_get_contents($file), $matches);

        return array_values(array_filter($matches[1], static fn (string $name): bool => !str_starts_with($name, 'function ')));
    }
}
