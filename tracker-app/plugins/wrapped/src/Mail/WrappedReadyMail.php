<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Mail;

use App\Mail\HasRetryPolicy;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WrappedReadyMail extends Mailable implements ShouldQueue
{
    use HasRetryPolicy;
    use Queueable, SerializesModels;

    public function __construct(
        private readonly int $year,
        private readonly int $troops,
    ) {}

    public function envelope(): Envelope
    {
        $subject = __('wrapped::emails.Your :year Wrapped is ready', ['year' => $this->year]);

        return new Envelope(subject: config('mail.prefix').' '.$subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'wrapped::emails.wrapped-ready',
            with: [
                'year' => $this->year,
                'troops' => $this->troops,
                'url' => route('plugins.wrapped.show', ['year' => $this->year]),
            ],
        );
    }

    /**
     * @return array<int, mixed>
     */
    public function attachments(): array
    {
        return [];
    }
}
