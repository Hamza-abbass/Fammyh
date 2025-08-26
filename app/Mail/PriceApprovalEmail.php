<?php

namespace App\Mail;

use App\Models\PriceApproval;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PriceApprovalEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $priceApproval;

    /**
     * Create a new message instance.
     */
    public function __construct(PriceApproval $priceApproval)
    {
        $this->priceApproval = $priceApproval;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Price Approval Required - Checkin #' . $this->priceApproval->checkin->reference,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.price-approval',
            with: [
                'priceApproval' => $this->priceApproval,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
