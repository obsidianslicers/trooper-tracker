<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Requests\Admin\Faq\Commands;

use App\Http\Requests\Admin\Faq\Commands\StoreFaqSectionRequest;
use App\Models\FaqSection;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreFaqSectionRequestTest extends TestCase
{
    use RefreshDatabase;

    private Trooper $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Trooper::factory()->asSystemOwner()->create();
        $this->actingAs($this->admin);
    }

    public function test_authorize_returns_true_for_admin(): void
    {
        $subject = new StoreFaqSectionRequest;
        $subject->setUserResolver(fn () => $this->admin);

        $this->assertTrue($subject->authorize());
    }

    public function test_authorize_returns_false_for_non_admin(): void
    {
        $member = Trooper::factory()->asMember()->create();
        $subject = new StoreFaqSectionRequest;
        $subject->setUserResolver(fn () => $member);

        $this->assertFalse($subject->authorize());
    }

    public function test_rules_require_label(): void
    {
        $subject = new StoreFaqSectionRequest;
        $rules = $subject->rules();

        $this->assertArrayHasKey(FaqSection::LABEL, $rules);
        $this->assertContains('required', $rules[FaqSection::LABEL]);
    }

    public function test_rules_require_icon(): void
    {
        $subject = new StoreFaqSectionRequest;
        $rules = $subject->rules();

        $this->assertArrayHasKey(FaqSection::ICON, $rules);
        $this->assertContains('required', $rules[FaqSection::ICON]);
    }

    public function test_rules_validate_icon_max_length(): void
    {
        $subject = new StoreFaqSectionRequest;

        $validator = Validator::make(
            [
                FaqSection::LABEL => 'General',
                FaqSection::ICON => str_repeat('a', 65),
            ],
            $subject->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(FaqSection::ICON, $validator->errors()->toArray());
    }

    public function test_rules_accept_valid_section_data(): void
    {
        $subject = new StoreFaqSectionRequest;

        $validator = Validator::make(
            [
                FaqSection::LABEL => 'General',
                FaqSection::ICON => 'question-circle',
            ],
            $subject->rules()
        );

        $this->assertFalse($validator->fails());
    }
}
