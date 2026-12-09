<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Module boundaries: core must never depend on a module's classes. Core
 * talks to modules only through the ExtensionRegistry, events and the
 * `module` middleware / @module Blade directive.
 */
class ArchitectureTest extends TestCase
{
    public function test_core_code_does_not_reference_module_classes(): void
    {
        $root = dirname(__DIR__, 2);
        $offenders = [];

        foreach (['app', 'routes', 'config', 'database', 'resources/views'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (! str_ends_with($file->getFilename(), '.php')) {
                    continue;
                }
                $code = file_get_contents($file->getPathname());
                // Strip comments so documentation examples don't count.
                $code = preg_replace('#/\*.*?\*/|//[^\n]*#s', '', $code);
                // "Modules\X" as a root namespace; App\Platform\Modules is core and allowed.
                if (preg_match('/(?:^|[^\w\\\\])\\\\?Modules\\\\[A-Z]/m', $code)) {
                    $offenders[] = substr($file->getPathname(), strlen($root) + 1);
                }
            }
        }

        $this->assertSame([], $offenders, 'Core files referencing module classes: ' . implode(', ', $offenders));
    }

    public function test_every_module_has_a_valid_manifest_and_namespaced_code(): void
    {
        $root = dirname(__DIR__, 2) . '/modules';
        foreach (glob($root . '/*', GLOB_ONLYDIR) as $moduleDir) {
            $manifest = json_decode((string) file_get_contents($moduleDir . '/module.json'), true);
            $this->assertIsArray($manifest, basename($moduleDir) . ' has no valid module.json');

            foreach ($manifest['providers'] ?? [] as $provider) {
                $relative = str_replace(['Modules\\', '\\'], ['', '/'], $provider) . '.php';
                $this->assertFileExists($root . '/' . $relative, "Provider {$provider} must follow PSR-4 under modules/");
            }
        }
    }
}
