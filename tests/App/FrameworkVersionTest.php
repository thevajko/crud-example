<?php

namespace Tests\App;

use Framework\Core\App;
use PHPUnit\Framework\TestCase;

/**
 * The README names the version of the framework the example is built on. If the framework in the directory Framework
 * is updated, the README (and the comparison with the documentation of that version) must be updated too.
 */
class FrameworkVersionTest extends TestCase
{
    public function testReadmeNamesVersionOfFramework(): void
    {
        $readme = file_get_contents(__DIR__ . '/../../README.md');
        $this->assertStringContainsString(
            '**' . App::VERSION . '**',
            $readme,
            'README.md must name the version of the framework in the directory Framework (' . App::VERSION . ').'
        );
    }
}
