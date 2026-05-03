<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StockAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $lowStockItems;
    public string $outletName;

    public function __construct(array $lowStockItems, string $outletName = 'Mikha Roastery')
    {
        $this->lowStockItems = $lowStockItems;
        $this->outletName = $outletName;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '⚠️ Alert Stok Menipis - ' . $this->outletName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.stock-alert',
        );
    }
}
