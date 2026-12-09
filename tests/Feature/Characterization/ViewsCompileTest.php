<?php

namespace Tests\Feature\Characterization;

use Illuminate\Support\Facades\Blade;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Every Blade template must compile to valid PHP.
 *
 * Guards against framework upgrades that add directives (e.g. Laravel 11's
 * `@context` swallowed the JSON-LD key "@context" and broke every page).
 */
class ViewsCompileTest extends TestCase
{
    public function test_all_blade_templates_compile_to_valid_php(): void
    {
        $finder = (new Finder)->files()->name('*.blade.php')->in([resource_path('views'), base_path('modules')]);
        $tmp = tempnam(sys_get_temp_dir(), 'blade');
        $failures = [];

        foreach ($finder as $file) {
            file_put_contents($tmp, Blade::compileString($file->getContents()));
            $output = [];
            exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($tmp).' 2>&1', $output, $code);
            if ($code !== 0) {
                $failures[] = $file->getRelativePathname().': '.implode(' ', $output);
            }
        }
        @unlink($tmp);

        $this->assertSame([], $failures);
    }
}
