<?php

declare(strict_types=1);

namespace Tests\Feature\Enums;

use App\Enums\EventStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EventStatusTest extends TestCase
{
    use DatabaseTransactions;

    public function test_to_array_lists_the_statuses_in_the_order_an_event_goes_through_them(): void
    {
        $this->assertSame([
            'draft' => 'Draft',
            'open' => 'Open',
            'manualselection' => 'Manual Selection',
            'locked' => 'Sign Up Locked',
            'closed' => 'Closed',
            'cancelled' => 'Cancelled',
        ], EventStatus::toArray());
    }

    public function test_to_validator_covers_all_cases(): void
    {
        $this->assertSame(
            'in:cancelled,closed,draft,manualselection,open,locked',
            EventStatus::toValidator(),
        );
    }
}
