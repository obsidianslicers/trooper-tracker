<?php

declare(strict_types=1);

namespace Tests\Feature\Enums;

use App\Enums\Emoji;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class EmojiTest extends TestCase
{
    public function test_every_emoji_is_drawn_as_an_svg_and_a_png(): void
    {
        foreach (Emoji::cases() as $emoji)
        {
            $this->assertFileExists(public_path("img/emoji/{$emoji->value}.svg"));
            $this->assertFileExists(public_path("img/emoji/{$emoji->value}.png"));
        }
    }

    public function test_urls_point_at_the_images(): void
    {
        $this->assertSame(asset('img/emoji/bolt-left.svg'), Emoji::BOLT_LEFT->url());
        $this->assertSame(asset('img/emoji/bolt-left.png'), Emoji::BOLT_LEFT->imageUrl());
    }

    public function test_svelte_knows_every_emoji(): void
    {
        $types = file_get_contents(resource_path('svelte/lib/domains/types.svelte.ts'));

        preg_match('/export type EmojiName =([^;]+);/', $types, $match);
        preg_match_all("/'([a-z-]+)'/", $match[1], $names);

        $values = array_map(fn (Emoji $emoji) => $emoji->value, Emoji::cases());
        $this->assertEqualsCanonicalizing($values, $names[1]);
    }

    public function test_component_shows_the_svg_inline_with_text(): void
    {
        $html = Blade::render('<x-emoji :name="$emoji" />', ['emoji' => Emoji::TROPHY]);

        $this->assertStringContainsString('src="'.Emoji::TROPHY->url().'"', $html);
        $this->assertStringContainsString('class="emoji"', $html);
    }

    public function test_component_with_a_size_shows_the_png_for_emails(): void
    {
        $html = Blade::render('<x-emoji :name="$emoji" :size="32" />', ['emoji' => Emoji::WARNING]);

        $this->assertStringContainsString('src="'.Emoji::WARNING->imageUrl().'"', $html);
        $this->assertStringContainsString('width="32" height="32"', $html);
    }
}
