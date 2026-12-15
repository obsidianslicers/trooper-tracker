<?php

declare(strict_types=1);

namespace Tests\Unit\Models\Filters;

use App\Models\Costume;
use App\Models\Filters\CostumeFilter;
use Illuminate\Http\Request;
use Tests\TestCase;

class CostumeFilterTest extends TestCase
{
    public function test_apply_keeps_one_face_character(): void
    {
        $subject = new CostumeFilter(Request::create('/', 'GET', ['face_character' => 'Darth Vader']));

        $query = $subject->apply(Costume::query());

        $this->assertStringContainsString('"face_character" = ?', $this->sql($query));
        $this->assertSame(['Darth Vader'], $query->getBindings());
    }

    public function test_apply_keeps_every_face_character(): void
    {
        $subject = new CostumeFilter(Request::create('/', 'GET', [
            'face_character' => CostumeFilter::ANY_FACE_CHARACTER,
        ]));

        $query = $subject->apply(Costume::query());

        $this->assertStringContainsString('"face_character" is not null', $this->sql($query));
        $this->assertSame([], $query->getBindings());
    }

    public function test_apply_ignores_a_face_character_that_is_not_text(): void
    {
        $subject = new CostumeFilter(Request::create('/', 'GET', ['face_character' => ['Darth Vader']]));

        $query = $subject->apply(Costume::query());

        $this->assertStringNotContainsString('face_character', $this->sql($query));
    }
}
