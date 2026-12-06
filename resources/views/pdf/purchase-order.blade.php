<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $po->po_no }}</title>
{{--
  Purchase order PDF, laid out like the customer's sample PO (06/12/2026). Everything printed comes from the PO and the
  masters (Admin > Masters > Company, the supplier, the items) and from Admin > Page setup > PDF (decimals of Rate and
  Total, grand total rounding), as on the tax invoice:
  - #pdf-header is fixed in the top margin, so every page repeats the logo, the company, the title and the PO details (PO no, dates, supply type, currency, unit, payment terms, transporter); the item table's
    head repeats too. "PO no · Page X of Y" is drawn at the bottom right by PurchaseOrderController::poPdf().
  - Item rows show the rate and the line value before GST; the GST amounts are in the totals box.
  - The signatures (Prepared by / Approved by / Authorised signatory) are at the bottom of the last page.
--}}
@php
  $df = config('nursery.date_format');
  $dec = \App\Support\PdfFormat::decimals();
  $m = fn ($v) => \App\Support\Money::indian($v, 2);
  $md = fn ($v) => \App\Support\Money::indian($v, $dec);
  $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.').'%';
  $cur = $po->currencyCode() !== 'INR' ? $po->currencyCode() : null;
  $sym = $cur ? $cur.' ' : '₹';
  $intra = $po->supply_type === \App\Support\Gst::INTRA;
  $inter = $po->supply_type === \App\Support\Gst::INTER;
  $disc = $po->lines->contains(fn ($l) => (float) $l->discount_percent > 0);
  $draft = ! in_array($po->status, [\App\Models\PurchaseOrder::APPROVED, \App\Models\PurchaseOrder::PARTLY_RECEIVED, \App\Models\PurchaseOrder::RECEIVED, \App\Models\PurchaseOrder::CLOSED], true);
  $gstTotal = (float) $po->cgst_amount + (float) $po->sgst_amount + (float) $po->igst_amount;
  // grand total rounding of Page setup (INR only; a foreign-currency PO prints as saved)
  $grand = $cur ? (float) $po->grand_total : \App\Support\PdfFormat::grandTotal((float) $po->grand_total);
  $roundOff = round($grand - (float) $po->grand_total, 2);
  $logo = rescue(fn () => $company->pdfLogo(), null, false);
  $state = fn (?string $gstin) => $gstin ? \App\Support\Gst::stateLabel(substr($gstin, 0, 2)) : null;
  $party = $po->party;
  $billTo = $po->billing_address ?: $company->address;
  $shipTo = $po->shipping_address ?: $company->address;
  $cols = 9 + ($disc ? 1 : 0) + ($intra ? 2 : ($inter ? 1 : 0));
@endphp
<style>
  @page{margin:170pt 28pt 46pt 28pt}
  body{font-family:"DejaVu Sans",sans-serif;font-size:7.6pt;color:#1f2937;line-height:1.3}
  table{width:100%;border-collapse:collapse}
  td,th{vertical-align:top}
  .r{text-align:right}
  .c{text-align:center}
  .muted{color:#6b7280}
  .teal{color:#0f766e}
  #pdf-header{position:fixed;top:-152pt;left:0;right:0;height:144pt}
  .brand td{vertical-align:middle}
  .logo{width:72pt;height:62pt;border:1.5px solid #0f766e;border-radius:8pt;text-align:center;vertical-align:middle}
  .cname{font-size:14pt;font-weight:bold;color:#1f2937}
  .ptitle{font-size:14pt;white-space:nowrap;font-weight:bold;color:#0f766e;text-align:right}
  .stamp{color:#991b1b;font-weight:bold;font-size:9pt;text-align:right}
  .meta td{border:1px solid #d1d5db;padding:3pt 5pt;width:25%}
  .meta .k{background:#f3f6f8;color:#6b7280;font-size:6.4pt;font-weight:bold;text-transform:uppercase}
  .parties{margin-top:0}
  .parties th{background:#e6f0f0;color:#0f766e;font-size:7pt;text-transform:uppercase;text-align:left;padding:4pt 5pt;border:1px solid #d1d5db}
  .parties td{border:1px solid #d1d5db;padding:4pt 5pt;width:33.3%}
  .sec{color:#0f766e;font-weight:bold;font-size:7.6pt;text-transform:uppercase;margin:8pt 0 3pt}
  .items thead{display:table-header-group}
  .items tr{page-break-inside:avoid}
  .items th{background:#0f766e;color:#fff;font-size:6.4pt;text-transform:uppercase;padding:3pt 2.5pt;border:1px solid #0f766e;text-align:center}
  .items td{padding:3pt 2.5pt;border:1px solid #d1d5db;text-align:center}
  .items td.desc{text-align:left;font-weight:bold}
  .items td.r{text-align:right}
  .bottom{margin-top:8pt;page-break-inside:avoid}
  .terms{border:1px solid #d1d5db;padding:5pt 7pt}
  .terms .h{color:#0f766e;font-weight:bold;text-transform:uppercase;margin:4pt 0 2pt}
  .tot td{border:1px solid #d1d5db;padding:4pt 6pt}
  .tot tr.grand td{background:#e6f0f0;font-weight:bold;font-size:9pt}
  .tot tr.grand td.r{color:#0f766e}
  #pdf-sign-space{margin-top:8pt;page-break-inside:avoid;visibility:hidden}
  #pdf-sign{position:absolute;left:0;right:0;bottom:0}
  .sign th{background:#f3f6f8;font-weight:normal;padding:4pt;border:1px solid #d1d5db;width:33.3%}
  .sign td{border:1px solid #d1d5db;height:58pt;padding:4pt;text-align:center;vertical-align:bottom}
</style>
</head>
<body>

{{-- ===== Header: every page ===== --}}
<div id="pdf-header">
  <table class="brand">
    <tr>
      <td class="logo">@if ($logo)<img src="{{ $logo['src'] }}" width="{{ min($logo['width'], 66) }}" height="{{ round($logo['height'] * min($logo['width'], 66) / $logo['width'], 1) }}" alt="">@else<b class="teal">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($company->name, 0, 1)) }}</b>@endif</td>
      <td style="padding-left:10pt">
        <div class="cname">{{ $company->name }}</div>
        @if ($company->address)<div class="muted">{{ preg_replace('/\s*\R\s*/', ', ', $company->address) }}</div>@endif
        <div class="muted">@if ($company->gstin)GSTIN {{ $company->gstin }}@endif @if ($company->pan) · PAN {{ $company->pan }}@endif @if ($company->phone) · Ph {{ $company->phone }}@endif @if ($company->email) · {{ $company->email }}@endif</div>
      </td>
      <td style="width:190pt">
        <div class="ptitle">PURCHASE ORDER</div>
        @if ($po->status === \App\Models\PurchaseOrder::CANCELLED)<div class="stamp">CANCELLED</div>@elseif ($draft)<div class="stamp">{{ strtoupper($po->status) }} · NOT APPROVED</div>@endif
      </td>
    </tr>
  </table>
  {{-- the PO details under the logo and company, on every page too (06/12/2026) --}}
<table class="meta" style="margin-top:6pt">
    <tr><td class="k">PO no</td><td class="k">PO date</td><td class="k">Supply type</td><td class="k">Currency</td></tr>
    <tr><td><b>{{ $po->po_no }}</b></td><td>{{ $po->po_date?->format($df) }}</td><td>{{ $po->supply_type }}</td><td>{{ $po->currencyCode() }}</td></tr>
    <tr><td class="k">Delivery date</td><td class="k">Unit</td><td class="k">Payment terms</td><td class="k">Transporter</td></tr>
    <tr><td>{{ $po->delivery_date?->format($df) ?: '--' }}</td><td>{{ $po->unit?->name ?: '--' }}</td><td>{{ $po->payment_terms ?: '--' }}</td><td>{{ $po->transporter?->name ?: '--' }}</td></tr>
  </table>
</div>


<table class="parties">
  <tr><th>Supplier / Vendor</th><th>Bill to</th><th>Ship to</th></tr>
  <tr>
    <td>
      <b>{{ $party?->name }}</b>@if ($party?->billing_address)<br>{!! nl2br(e($party->billing_address)) !!}@endif
      @if ($party?->gstin)<br>GSTIN: {{ $party->gstin }}<br>State: {{ $state($party->gstin) }}@endif
      @if ($party?->email)<br>Email: {{ $party->email }}@endif
    </td>
    <td>
      <b>{{ $company->name }}</b>@if ($billTo)<br>{!! nl2br(e($billTo)) !!}@endif
      @if ($company->gstin)<br>GSTIN: {{ $company->gstin }}<br>State: {{ $state($company->gstin) }}@endif
    </td>
    <td>
      <b>{{ $company->name }}</b>@if ($shipTo)<br>{!! nl2br(e($shipTo)) !!}@endif
      @if ($company->gstin)<br>GSTIN: {{ $company->gstin }}<br>State: {{ $state($company->gstin) }}@endif
    </td>
  </tr>
</table>

{{-- ===== Items ===== --}}
<div class="sec">Order details</div>
<table class="items">
  <thead><tr>
    <th style="width:18pt">Sr.</th><th>Part number</th><th>Description of goods</th><th>Delivery date</th><th>HSN/SAC</th>
    <th>Rate / unit</th><th>Qty</th><th>UOM</th>@if ($disc)<th>Disc %</th>@endif
    @if ($intra)<th>CGST %</th><th>SGST %</th>@elseif ($inter)<th>IGST %</th>@endif
    <th>Total ({{ trim($sym) }})</th>
  </tr></thead>
  <tbody>
  @foreach ($po->lines as $l)
    <tr>
      <td>{{ $l->line_no }}</td>
      <td><b>{{ $l->item?->item_no }}</b></td>
      <td class="desc">{{ $l->description ?: $l->item?->description }}</td>
      <td>{{ $l->delivery_date?->format($df) ?: '--' }}</td>
      <td>{{ $l->hsn_code }}</td>
      <td class="r">{{ $md($l->rate) }}</td>
      <td class="r">{{ \App\Support\Money::indian($l->quantity, 3) }}</td>
      <td>{{ $l->uom?->code }}</td>
      @if ($disc)<td>{{ (float) $l->discount_percent ? $pct($l->discount_percent) : '' }}</td>@endif
      @if ($intra)<td>{{ $pct($l->cgst_rate) }}</td><td>{{ $pct($l->sgst_rate) }}</td>@elseif ($inter)<td>{{ $pct($l->igst_rate) }}</td>@endif
      <td class="r">{{ $md($l->taxable_value) }}</td>
    </tr>
  @endforeach
  </tbody>
</table>

{{-- ===== Terms and totals ===== --}}
<table class="bottom">
  <tr>
    <td style="width:56%;padding-right:10pt">
      <div class="terms">
        <div class="h" style="margin-top:0">Payment &amp; delivery terms</div>
        <b>Payment terms:</b> {{ $po->payment_terms ?: '--' }}<br>
        <b>Delivery date:</b> {{ $po->delivery_date?->format($df) ?: '--' }}<br>
        <b>Transporter:</b> {{ $po->transporter?->name ?: '--' }}
        <div class="h">Notes</div>
        Please quote the PO no on your invoice and delivery challan.
        @if ($po->isImport())<br>Import: GST is not charged on this purchase order (customs duty and IGST are paid on the bill of entry).@endif
        <div class="h">Remarks</div>
        {{ $po->remarks ?: '--' }}
      </div>
    </td>
    <td>
      <table class="tot">
        <tr><td>Sub total</td><td class="r">{{ $m($po->taxable_value) }}</td></tr>
        @if ($intra)
          <tr><td>CGST amount</td><td class="r">{{ $m($po->cgst_amount) }}</td></tr>
          <tr><td>SGST amount</td><td class="r">{{ $m($po->sgst_amount) }}</td></tr>
        @elseif ($inter)
          <tr><td>IGST amount</td><td class="r">{{ $m($po->igst_amount) }}</td></tr>
        @endif
        @if (abs($roundOff) > 0.004)<tr><td>Round off</td><td class="r">{{ $m($roundOff) }}</td></tr>@endif
        <tr class="grand"><td>GRAND TOTAL</td><td class="r">{{ $sym }}{{ $m($grand) }}</td></tr>
      </table>
    </td>
  </tr>
</table>

<div style="margin-top:6pt"><b>Amount in words:</b> {{ $cur ? \App\Support\Money::words($grand, $cur, 'cents') : \App\Support\Money::words($grand) }}</div>

{{-- Signatures at the bottom of the last page (06/12/2026): the invisible copy keeps their room (or moves to a new page), the visible one is drawn at the page bottom. --}}
<div id="pdf-sign-space"><table class="sign">
  <tr><th>Prepared by</th><th>Approved by</th><th>Authorised signatory</th></tr>
  <tr>
    <td>{{ $po->creator?->name }}</td>
    <td>@if ($po->approved_at && ! $draft){{ $po->approver?->name }}<br><span class="muted">{{ $po->approved_at->format($df) }}</span>@endif</td>
    <td>For {{ $company->name }}</td>
  </tr>
</table></div>
<div id="pdf-sign"><table class="sign">
  <tr><th>Prepared by</th><th>Approved by</th><th>Authorised signatory</th></tr>
  <tr>
    <td>{{ $po->creator?->name }}</td>
    <td>@if ($po->approved_at && ! $draft){{ $po->approver?->name }}<br><span class="muted">{{ $po->approved_at->format($df) }}</span>@endif</td>
    <td>For {{ $company->name }}</td>
  </tr>
</table></div>

</body>
</html>
