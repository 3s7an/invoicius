<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvoiceReportMail extends Mailable
{
    use Queueable;

    /**
     * @param array{user_id: int, user_email: string, period: array{from: string, to: string}, stats: array{total_invoiced: float, paid: float, awaiting: float, overdue: float, draft: float}, invoices: array<int, array<string, mixed>>} $data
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
            subject: __('automatization.mail.report.subject', [
                'from' => $this->data['period']['from'],
                'to' => $this->data['period']['to'],
            ]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.automatization.report',
        );
    }
}
