<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class PackagePaymentConfirmationMail extends Mailable
{
    public function __construct(public array $receipt) {}
    public function envelope(): Envelope { return new Envelope(subject: '[QA] Konfirmasi pembayaran paket SIAPEGAWAI'); }
    public function content(): Content { return new Content(view:'emails.package-payment-confirmation', with:['receipt'=>$this->receipt]); }
    public function attachments(): array
    {
        return [Attachment::fromData(fn()=>\App\Support\PaymentConfirmationPdf::render($this->receipt), \App\Support\PaymentConfirmationPdf::filename($this->receipt))->withMime('application/pdf')];
    }
}
