<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Plugins\OpcodeCache;
use PHPUnit\Framework\TestCase;

class OpcodeCacheTest extends TestCase
{
    public function test_forget_does_nothing_harmful_for_missing_or_uncached_files(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'tt-opcache');
        file_put_contents($file, '<?php return [];');

        $subject = new OpcodeCache;
        $subject->forget($file, $file.'-missing');

        $this->assertSame([], require $file);

        unlink($file);
    }
}
