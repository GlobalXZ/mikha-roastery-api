<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailySummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $summary;
    public string $outletName;
    public string $date;

    public function __construct(array $summary, string $outletName = 'Mikha Roastery', string $date = '')
    {
        $this->summary = $summary;
        $this->outletName = $outletName;
        $this->date = $date ?: now()->format('d F Y');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '📊 Ringkasan Penjualan Harian - ' . $this->outletName . ' - ' . $this->date,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.daily-summary',
        );
    }
}
