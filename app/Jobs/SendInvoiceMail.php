<?php

namespace App\Jobs;

use App\Mail\InvoiceMail;
use App\Models\SalesInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/**
 * Emails a tax invoice / credit note / debit note PDF with the ticked copies (02/12/2026). Runs on the queue like the
 * quotation email, because making the PDF and talking to the mail server is slow work that should not hold up the page.
 */
class SendInvoiceMail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $invoiceId, public string $to, public array $copies, public int $senderId, public bool $qr = false)
    {
    }

    public function handle(): void
    {
        $invoice = SalesInvoice::with(['party', 'unit'])->find($this->invoiceId);
        if (! $invoice) {
            return;
        }
        Mail::to($this->to)->send(new InvoiceMail($invoice, $this->copies, $this->qr));
    }
}
