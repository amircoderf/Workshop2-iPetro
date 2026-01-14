<?php

namespace App\Mail;

use App\Models\Inspection;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;

class InspectionReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Inspection $inspection, public string $filePath) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Inspection Report: {$this->inspection->report_no}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.inspection_report', // You'll create this simple blade
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromPath($this->filePath)
                ->as("{$this->inspection->report_no}.docx")
                ->withMime('application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ];
    }
}
