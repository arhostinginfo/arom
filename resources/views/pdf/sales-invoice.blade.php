{{--
  Tax invoice / credit note / debit note PDF, standard GST layout on A4 portrait (02/11/2026; 11/11/2026: header on every
  page, totals at the bottom of the last page; 29/11/2026 and 02/12/2026: client layout changes).
  - Copies (02/12/2026): $copies is the list of copies ticked on the invoice page (Original, Duplicate, Triplicate,
    Acknowledgement, Extra Copy). Each copy is a full set of pages (Bill to / Ship to, items, totals) starting on a new
    page. The copy name at the top right corner, the page numbers per copy and the footer line of each copy's last page
    are drawn by SalesInvoiceController::invoicePdf(), which finds each copy's first page by its #pdf-copy-N marker.
  - #pdf-header is position:fixed inside the top @page margin, so dompdf repeats it on every page: the logo (top left),
    the title box with the seller's details under it (centre: Admin > Masters > Company, "Bill from" fields first) and
    the invoice no / date / PO row (03/12/2026: the place of supply / supply / unit row is removed).
  - Bill to (recipient) / Ship to (consignee) / the sample QR code (03/12/2026) / Transport (with Reverse charge) print
    once per copy, on its first page.
  - The item table's head repeats on each page (thead); a row never splits across pages. Rows show the rate and the line
    total only (and the IGST amount on an inter-state invoice): taxable value and GST rates are in the HSN summary.
  - The totals block (HSN summary, amount in words, bank, payment terms, declaration, totals, signatory) is on each copy's
    last page, at its bottom: an invisible copy (#pdf-totals-space) in the flow after the last item keeps its room, or
    moves to a new page when it does not fit, and the visible copy (#pdf-totals, absolute, bottom:0) is drawn at the
    bottom of that page.
  Only JPG logos are drawn where PHP's GD extension is off ($logo is null otherwise, and the PDF prints without it).
--}}
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $inv->invoice_no }}</title>
@php
  $copies = $copies ?? ['Original'];
  $df = config('nursery.date_format');
  $m = fn ($v) => \App\Support\Money::indian($v, 2);
  $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
  $cur = $inv->currency && $inv->currency->code !== 'INR' ? $inv->currency->code : null;
  $intra = $inv->supply_type === \App\Support\Gst::INTRA;
  $inter = $inv->supply_type === \App\Support\Gst::INTER;
  $export = $inv->supply_type === \App\Support\Gst::EXPORT;
  $title = strtoupper($inv->title());
  $so = $inv->salesOrder;
  $poDate = $so ? (rescue(fn () => $so->customerPo?->po_date, null, false) ?? $so->start_date) : null;
  $partyState = \App\Support\Gst::stateLabel($inv->party?->stateCode());
  // Sample QR (03/12/2026), in the header at the right, beside the seller's details: the e-invoice summary fields (App\Support\InvoiceQr). Null without GD.
  // 03/12/2026: only when the "QR code" box is ticked on the invoice page ($withQr); otherwise Bill to and Ship to take the
  // full width.
  $qr = ($withQr ?? false) ? \App\Support\InvoiceQr::dataUri($inv, $company->billFrom()['gstin'] ?? null) : null;
  // HSN-wise summary of taxable value and GST, as a tax invoice shows it. (03/11/2026) One row per HSN and rate: parts of
  // one HSN can carry different GST rates (the rate comes from the part), so grouping by HSN alone printed a wrong rate.
  $hsn = $inv->lines->groupBy(fn ($l) => $l->hsn_code.'|'.(float) $l->cgst_rate.'|'.(float) $l->sgst_rate.'|'.(float) $l->igst_rate)->values()->map(fn ($g) => [
      'code' => $g->first()->hsn_code,
      'taxable' => $g->sum('taxable_value'), 'cgst' => $g->sum('cgst_amount'), 'sgst' => $g->sum('sgst_amount'), 'igst' => $g->sum('igst_amount'),
      'cr' => (float) $g->first()->cgst_rate, 'sr' => (float) $g->first()->sgst_rate, 'ir' => (float) $g->first()->igst_rate]);
  $lineTax = $inv->lines->sum(fn ($l) => (float) $l->cgst_amount + (float) $l->sgst_amount + (float) $l->igst_amount);
  $gstTotal = (float) $inv->cgst_amount + (float) $inv->sgst_amount + (float) $inv->igst_amount;
  $pfTax = $gstTotal - $lineTax;
  // PDF config (Admin > Page setup > PDF, 03/12/2026): decimals of the Rate / IGST / Total columns, and the grand total
  // rounded to the rupee like Tally (Normal / Upward / Downward). Printed only; the saved amounts do not change.
  $dec = \App\Support\PdfFormat::decimals();
  $md = fn ($v) => \App\Support\Money::indian($v, $dec);
  $grand = \App\Support\PdfFormat::grandTotal((float) $inv->grand_total);
  $roundOff = round($grand - (float) $inv->taxable_value - $gstTotal, 2);
  $bank = array_filter(['Bank' => $company->getAttribute('bank_name'), 'A/c no' => $company->getAttribute('bank_account_no'),
      'IFSC' => $company->getAttribute('bank_ifsc'), 'Branch' => $company->getAttribute('bank_branch')]);
  // The seller (02/12/2026: under the title, in the header): Admin > Masters > Company, its "Bill from" fields first
  // (each blank one prints the company's own), plus the company's PAN, phone and email.
  $from = $company->billFrom();
  $fromAddress = $from['address'] ? preg_replace('/\s*\n\s*/', ', ', trim($from['address'])) : null;
  $fromTax = trim(($from['gstin'] ? 'GSTIN '.$from['gstin'] : '').($from['state'] ? ' · State '.$from['state'] : ''), ' ·');
  $contact = implode(' · ', array_filter([$company->pan ? 'PAN '.$company->pan : null, $company->phone ? 'Ph '.$company->phone : null, $company->email]));
  // Logo: top left, at most 140pt wide (the left column) and its height to match.
  $logoW = $logo ? min($logo['width'], 140) : 0;
  $logoH = $logo ? round($logo['height'] * $logoW / $logo['width'], 1) : 0;
  // Header height: worked out from what it prints, so there is no gap above Bill to (29/11/2026). The centre column is
  // 239pt: about 46 characters a line at 7.6pt (kept low so words that wrap early still fit), 30 for the name at 11pt.
  // Title box 30pt (+14 when cancelled); the meta row (03/12/2026: the place of supply / supply / unit row is gone).
  $lines = fn (?string $s, int $per) => $s ? (int) ceil(mb_strlen($s) / $per) : 0;
  // 03/12/2026: the title box on its own row at the top (outside the seller's box), then one box (outer border only) with
  // the logo at the left, the seller's details in the centre and the QR (70px = 52.5pt, with its caption about 62pt) at
  // the right; 8pt of padding inside the box.
  $ttlH = 30 + ($inv->isCancelled() ? 14 : 0) + 4;
  // Measured in the PDF (03/12/2026): the name 17pt a line, each other line 12.7pt.
  $sellerH = 17 * max(1, $lines($from['name'], 30)) + 12.7 * ($lines($fromAddress, 46) + $lines($fromTax, 46) + $lines($contact, 46));
  // The logo's width / height attributes are px: 0.75pt each. The meta row (invoice no, date, PO) about 36pt with its gap.
  $headerH = (int) ceil($ttlH + max($sellerH, $logoH * 0.75, $qr ? 62 : 0) + 8 + 36 + 4);
@endphp
<style>
  /* The top margin keeps room for the header on every page; the bottom one for the footer line and the page number. */
  @page{margin:{{ $headerH + 28 }}pt 28pt 50pt 28pt}
  body{font-family:"DejaVu Sans",sans-serif;font-size:7.6pt;color:#1f2937;line-height:1.3}
  table{width:100%;border-collapse:collapse}
  td,th{vertical-align:top}
  .r{text-align:right}
  .c{text-align:center}
  .muted{color:#6b7280}
  #pdf-header{position:fixed;top:-{{ $headerH + 6 }}pt;left:0;right:0;height:{{ $headerH }}pt}
  .ttl{border:1px solid #065f46;text-align:center;padding:4pt 6pt;margin:0 auto 4pt auto;width:230pt}
  .ttl .t{font-size:12pt;font-weight:bold;color:#065f46;letter-spacing:.04em}
  .seller{text-align:center}
  /* 03/12/2026: the title box above; logo (left) | seller (centre) | QR (right) in one box, outer border only; the copy name is above the title */
  .brand{border:1px solid #9ca3af}
  .brand td{padding:4pt;vertical-align:middle}
  .brand td.side{width:150pt}
  .seller .name{font-size:11pt;font-weight:bold;color:#065f46}
  .meta{margin-top:5pt;border:1px solid #9ca3af}
  .meta td{padding:2.5pt 5pt;border:1px solid #d1d5db;width:25%}
  .meta b{color:#374151}
  .cancel{color:#991b1b;font-weight:bold;font-size:10pt}
  .box{border:1px solid #9ca3af;padding:4pt 6pt}
  .box .h{display:block;color:#065f46;font-size:6.8pt;font-weight:bold;text-transform:uppercase;letter-spacing:.03em;margin-bottom:2pt}
  .items{margin-top:6pt}
  .items thead{display:table-header-group}
  .items tr{page-break-inside:avoid}
  .items th{background:#ecfdf5;color:#065f46;font-size:6.6pt;text-transform:uppercase;padding:3pt 2.5pt;border:1px solid #9ca3af}
  .items td{padding:2.5pt;border:1px solid #d1d5db}
  /* 03/12/2026: the head and every cell centred, except the description (left) */
  .items th,.items td{text-align:center}
  .items td.desc{text-align:left}
  .sum th{background:#f3f4f6;font-size:6.6pt;padding:2.5pt;border:1px solid #9ca3af;text-transform:uppercase}
  .sum td{padding:2.5pt;border:1px solid #d1d5db}
  .tot td{padding:2.5pt 5pt;border-bottom:1px solid #e5e7eb}
  .tot tr.grand td{font-weight:bold;font-size:9.5pt;border-top:1.5px solid #065f46;border-bottom:1.5px solid #065f46;background:#ecfdf5}
  #pdf-totals-space{margin-top:8pt;page-break-inside:avoid;visibility:hidden}
  #pdf-totals{position:absolute;left:0;right:0;bottom:0}
  .newcopy{page-break-before:always}
  .sign{border:1px solid #9ca3af;padding:5pt 6pt;text-align:right;height:62pt}
</style>
</head>
<body>

{{-- ===== Header: every page (fixed in the top margin). The copy name (top right) is drawn by the controller. ===== --}}
<div id="pdf-header">
  <div class="ttl">
    <div class="t">{{ $title }}</div>
    @if ($inv->isCancelled())<div class="cancel">CANCELLED</div>@endif
  </div>
  <table class="brand">
    <tr>
      <td class="side">@if ($logo)<img src="{{ $logo['src'] }}" width="{{ $logoW }}" height="{{ $logoH }}" alt="">@endif</td>
      <td>
        <div class="seller">
          <div class="name">{{ $from['name'] }}</div>
          @if ($fromAddress)<div>{{ $fromAddress }}</div>@endif
          @if ($fromTax !== '')<div>{{ $fromTax }}</div>@endif
          @if ($contact)<div class="muted">{{ $contact }}</div>@endif
        </div>
      </td>
      <td class="side c">@if ($qr)<img src="{{ $qr }}" width="70" height="70" alt=""><br><span class="muted" style="font-size:6pt">Scan for invoice details</span>@endif</td>
    </tr>
  </table>
  <table class="meta">
    <tr>
      <td><b>{{ $inv->title() }} no</b><br>{{ $inv->invoice_no }}</td>
      <td><b>{{ $inv->title() }} date</b><br>{{ $inv->invoice_date?->format($df) }}</td>
      <td><b>PO no</b><br>{{ $so ? $so->po_number.' · '.$so->so_no : '-' }}</td>
      <td><b>PO date</b><br>{{ $poDate ? \Illuminate\Support\Carbon::parse($poDate)->format($df) : '-' }}</td>
    </tr>
  </table>
</div>

@php ob_start(); @endphp
{{-- ===== First page of each copy: Bill to and Ship to, then transport with reverse charge (02/12/2026) ===== --}}
<table>
  <tr>
    <td class="box" style="width:50%">
      <span class="h">Bill to (recipient)</span>
      <b>{{ $inv->party?->name }}</b>
      @if ($inv->party?->billing_address)<br>{!! nl2br(e($inv->party->billing_address)) !!}@endif
      <br><b>GSTIN</b> {{ $inv->party?->gstin ?: ($export ? 'Not applicable (export)' : 'Unregistered') }}
      @if ($partyState)<br><b>State</b> {{ $partyState }}@endif
    </td>
    <td class="box">
      <span class="h">Ship to (consignee)</span>
      <b>{{ $inv->party?->name }}</b>
      @if ($inv->shipping_address)<br>{!! nl2br(e($inv->shipping_address)) !!}@endif
      @if ($inv->party?->gstin)<br><b>GSTIN</b> {{ $inv->party->gstin }}@endif
      @if ($partyState)<br><b>State</b> {{ $partyState }}@endif
    </td>
  </tr>
  <tr>
    <td class="box" colspan="2">
      <span class="h">Transport</span>
      <b>Mode</b> {{ $inv->mode_of_transport ?: '-' }} &nbsp; · &nbsp; <b>Transporter</b> {{ $inv->transporter?->name ?: '-' }} &nbsp; · &nbsp;
      <b>Vehicle no</b> {{ $inv->vehicle_no ?: '-' }} &nbsp; · &nbsp; <b>Distance</b> {{ $inv->distance_km !== null ? rtrim(rtrim((string) $inv->distance_km, '0'), '.').' km' : '-' }}
      &nbsp; · &nbsp; <b>Reverse charge</b> No
    </td>
  </tr>
</table>

{{-- ===== Items: the head repeats on each page; rows do not split. Rate and line total only (02/12/2026); the IGST
     amount stays on an inter-state invoice. Taxable value and GST rates are in the HSN summary; nothing is worked out
     here, the saved line values are printed. ===== --}}
<table class="items" id="pdf-items">
  <thead>
    <tr>
      <th class="c" style="width:16pt">Sr</th>
      <th>Description of goods</th>
      <th style="width:40pt">HSN/SAC</th>
      <th class="r" style="width:44pt">Qty</th>
      <th style="width:28pt">UOM</th>
      <th class="r" style="width:48pt">Rate</th>
      @if ($inter)<th class="r" style="width:52pt">IGST</th>@endif
      <th class="r" style="width:60pt">Total</th>
    </tr>
  </thead>
  <tbody>
  @foreach ($inv->lines as $l)
    <tr class="ln">
      <td class="c">{{ $l->line_no }}</td>
      {{-- Description, with the part no on the line below (29/11/2026) --}}
      <td class="desc">@if ($l->item?->description){{ $l->item->description }}<br>@endif<span class="muted">Part no:</span> <b>{{ $l->item?->item_no }}</b></td>
      <td>{{ $l->hsn_code }}</td>
      <td class="r">{{ \App\Support\Money::indian($l->quantity, 3) }}</td>
      <td>{{ $l->item?->uom?->code }}</td>
      <td class="r">{{ $md($l->rate) }}</td>
      @if ($inter)<td class="r">{{ $md($l->igst_amount) }}</td>@endif
      <td class="r">{{ $md($l->total) }}</td>
    </tr>
  @endforeach
  </tbody>
</table>
@php $body = ob_get_clean(); @endphp

{{-- ===== Each copy's last page, at its bottom: totals, GST, amount in words, HSN summary, bank, declaration, signatory ===== --}}
@php ob_start(); @endphp
  <table>
    <tr>
      <td style="width:58%;padding-right:8pt">
        @if (! $export)
          <table class="sum">
            <thead><tr>
              <th>HSN/SAC</th><th class="r">Taxable value</th>
              @if ($intra)<th class="r">CGST %</th><th class="r">CGST</th><th class="r">SGST %</th><th class="r">SGST</th>@else<th class="r">IGST %</th><th class="r">IGST</th>@endif
              <th class="r">Total GST</th>
            </tr></thead>
            <tbody>
            @foreach ($hsn as $h)
              <tr>
                <td>{{ $h['code'] ?: '-' }}</td><td class="r">{{ $m($h['taxable']) }}</td>
                @if ($intra)<td class="r">{{ $pct($h['cr']) }}</td><td class="r">{{ $m($h['cgst']) }}</td><td class="r">{{ $pct($h['sr']) }}</td><td class="r">{{ $m($h['sgst']) }}</td>
                @else<td class="r">{{ $pct($h['ir']) }}</td><td class="r">{{ $m($h['igst']) }}</td>@endif
                <td class="r">{{ $m($h['cgst'] + $h['sgst'] + $h['igst']) }}</td>
              </tr>
            @endforeach
            </tbody>
          </table>
          @if ($pfTax > 0.004)<div class="muted" style="margin-top:2pt">P&amp;F charges of {{ $m($inv->pf_charges) }} are taxed at the highest rate: GST {{ $m($pfTax) }}, in the totals.</div>@endif
        @else
          <div class="box">Supply meant for export under LUT without payment of integrated tax.</div>
        @endif
        <div class="box" style="margin-top:5pt"><b>Amount in words:</b> {{ $cur ? \App\Support\Money::words($grand, $cur, 'cents') : \App\Support\Money::words($grand) }}</div>
        @if ($bank)
          <div class="box" style="margin-top:5pt"><span class="h">Bank details</span>@foreach ($bank as $k => $v)<b>{{ $k }}</b> {{ $v }}@if (! $loop->last) &nbsp;·&nbsp; @endif @endforeach</div>
        @endif
        @if ($inv->party?->payment_terms)<div class="box" style="margin-top:5pt"><b>Payment terms:</b> {{ $inv->party->payment_terms }}</div>@endif
        <div style="margin-top:5pt;font-size:6.8pt" class="muted"><b>Declaration:</b> We declare that this {{ strtolower($inv->title()) }} shows the actual price of the goods described and that all particulars are true and correct.</div>
      </td>
      <td>
        <table class="tot">
          <tr><td>Items</td><td class="r">{{ $m($inv->lines->sum('taxable_value')) }}</td></tr>
          @if ((float) $inv->pf_charges)<tr><td>P&amp;F charges</td><td class="r">{{ $m($inv->pf_charges) }}</td></tr>@endif
          <tr><td><b>Taxable value</b></td><td class="r"><b>{{ $m($inv->taxable_value) }}</b></td></tr>
          @if ($intra)
            <tr><td>CGST</td><td class="r">{{ $m($inv->cgst_amount) }}</td></tr>
            <tr><td>SGST</td><td class="r">{{ $m($inv->sgst_amount) }}</td></tr>
          @elseif ($inter)
            <tr><td>IGST</td><td class="r">{{ $m($inv->igst_amount) }}</td></tr>
          @else
            <tr><td>GST</td><td class="r">Nil (LUT)</td></tr>
          @endif
          @if (! $export)<tr><td>Total GST</td><td class="r">{{ $m($gstTotal) }}</td></tr>@endif
          @if (abs($roundOff) > 0.004)<tr><td>Round off</td><td class="r">{{ $m($roundOff) }}</td></tr>@endif
          <tr class="grand"><td>Grand total</td><td class="r">{{ $cur ? $cur.' ' : '₹' }}{{ $m($grand) }}</td></tr>
        </table>
        <div class="sign" style="margin-top:8pt">
          For <b>{{ $from['name'] }}</b>
          <div style="height:36pt"></div>
          Authorised signatory
        </div>
      </td>
    </tr>
  </table>
@php $totals = ob_get_clean(); @endphp

{{-- ===== One full set of pages per copy; #pdf-copy-N marks each copy's first page for the controller. The totals
     block twice: an invisible copy in the flow keeps its room after the last item (or moves to a new page when it
     does not fit), and the visible copy is placed at the bottom of that page. ===== --}}
@foreach ($copies as $i => $copy)
<div @if ($i > 0) class="newcopy" @endif>
<div id="pdf-copy-{{ $i }}" style="height:0"></div>
{!! $body !!}
<div id="pdf-totals-space">{!! $totals !!}</div>
<div id="pdf-totals">{!! $totals !!}</div>
</div>
@endforeach

{{-- ===== Footer line, copy name and page numbers: drawn by SalesInvoiceController::invoicePdf() ===== --}}
</body>
</html>
