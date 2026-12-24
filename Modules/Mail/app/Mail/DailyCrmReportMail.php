<?php

namespace Modules\Mail\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailyCrmReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $report;

    public function __construct(array $report)
    {
        $this->report = $report;
    }

    public function envelope(): Envelope
    {
        $dateLabel = $this->report['date_label'] ?? now()->format('d M Y');
        $present = $this->report['attendance']['present'] ?? 0;
        $paid = $this->report['admissions']['payments_today_count'] ?? 0;

        return new Envelope(
            subject: "VFSTR CRM Daily Report — {$dateLabel} | Present: {$present}, Fee Paid: {$paid}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail::emails.daily_crm_report',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
