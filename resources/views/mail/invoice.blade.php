{{-- Plain-text email (02/12/2026), so values are printed as typed: there is no HTML to protect. --}}
Dear {!! $invoice->party?->name !!},

Please find attached our {!! strtolower($invoice->title()) !!} {!! $invoice->invoice_no !!} ({!! implode(', ', $copies) !!}).

{!! $invoice->title() !!} no: {!! $invoice->invoice_no !!}
Date: {!! $invoice->invoice_date?->format(config('nursery.date_format')) !!}
Total: {!! $invoice->currency?->code ?? 'INR' !!} {!! \App\Support\Money::indian($invoice->grand_total, 2) !!}

Regards,
{!! $seller !!}
{!! $invoice->unit?->name !!}
