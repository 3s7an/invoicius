<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvoiceDueReminderMail extends Mailable
{
    use Queueable;

    /**
     * @param array{user_email: string, due_offset_days: int, target_date: string, invoices: array<int, array<string, mixed>>} $data
     */
    public function __construct(
        public readonly array $data,
    ) {
        // Queued inside the processor's transaction: a rollback must not send the e-mail.
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('automatization.mail.reminder.subject', [
                'count' => count($this->data['invoices']),
                'date' => $this->data['target_date'],
            ]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.automatization.reminder',
        );
    }
}
