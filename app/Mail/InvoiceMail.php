<?php

namespace App\Mail;

use App\Http\Controllers\Sales\SalesInvoiceController;
use App\Models\Company;
use App\Models\SalesInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The invoice email (02/12/2026): a short note and the invoice PDF with the copies ticked on the invoice page. */
class InvoiceMail extends Mailable
{
    use Queueable;

    public function __construct(public SalesInvoice $invoice, public array $copies, public bool $qr = false)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->invoice->title().' '.$this->invoice->invoice_no.' from '.Company::current()->billFrom()['name']);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.invoice', with: ['seller' => Company::current()->billFrom()['name']]);
    }

    public function attachments(): array
    {
        $pdf = SalesInvoiceController::invoicePdf($this->invoice, $this->copies, $this->qr)->output();

        return [Attachment::fromData(fn () => $pdf, SalesInvoiceController::pdfName($this->invoice, $this->copies))->withMime('application/pdf')];
    }
}
