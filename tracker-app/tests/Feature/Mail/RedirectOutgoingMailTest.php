<?php

declare(strict_types=1);

namespace Tests\Feature\Mail;

use App\Mail\OutgoingMailBudget;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class RedirectOutgoingMailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'array', 'cache.default' => 'array']);
    }

    public function test_without_a_redirect_mail_goes_to_its_recipients(): void
    {
        config(['mail.redirect_to' => null]);

        $this->sendToThree();

        $email = $this->lastSent();
        $this->assertSame(['one@example.com'], $this->addresses($email->getTo()));
        $this->assertSame(['two@example.com'], $this->addresses($email->getCc()));
        $this->assertNull($email->getHeaders()->get('X-Original-To'));
    }

    public function test_every_recipient_is_replaced_by_the_redirect_address(): void
    {
        config(['mail.redirect_to' => 'rehearsal@example.com']);

        $this->sendToThree();

        $email = $this->lastSent();
        $this->assertSame(['rehearsal@example.com'], $this->addresses($email->getTo()));
        $this->assertSame([], $email->getCc());
        $this->assertSame([], $email->getBcc());
        $this->assertSame(
            'one@example.com, two@example.com, three@example.com',
            $email->getHeaders()->get('X-Original-To')?->getBodyAsString()
        );
    }

    public function test_a_redirected_message_counts_one_recipient_against_the_budget(): void
    {
        config(['mail.redirect_to' => 'rehearsal@example.com', 'mail.recipients_per_hour' => 2]);

        $this->sendToThree();

        $budget = new OutgoingMailBudget;
        $this->assertSame(0, $budget->secondsUntilAvailable(1));
        $this->assertSame(3600, $budget->secondsUntilAvailable(2));
    }

    private function sendToThree(): void
    {
        Mail::raw('Hello', fn ($message) => $message
            ->to('one@example.com')
            ->cc('two@example.com')
            ->bcc('three@example.com'));
    }

    private function lastSent(): Email
    {
        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);

        return $sent->first()->getOriginalMessage();
    }

    /**
     * @param  array<Address>  $addresses
     * @return array<string>
     */
    private function addresses(array $addresses): array
    {
        return array_map(fn (Address $address): string => $address->getAddress(), $addresses);
    }
}
