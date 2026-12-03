@php($canSave = auth()->user()->can('page-setup.edit'))
@extends('layouts.app', ['title' => 'Page setup', 'crumbs' => [['Admin', route('admin.users.index')], ['Page setup', null]]])

@section('content')
<div class="pagehd"><h1>Page setup</h1></div>

@if ($errors->any())
  <div class="alert err" role="alert"><svg class="ico"><use href="#i-alert"/></svg><div><b>Nothing was saved.</b><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

{{-- Optional parts of the CRM flow, for the whole installation. --}}
<form method="POST" action="{{ route('admin.page-setup.modules') }}" id="modulesForm" data-dirty-guard data-saving>
  @csrf @method('PUT')
  <div class="sectcard">
    <div class="sh"><h2 id="partsHd">Optional parts</h2></div>
    <div class="sb" style="padding-top:6px">
      <div class="tablecard">
        <table class="atable rtable" aria-labelledby="partsHd">
          <thead><tr><th class="c" style="width:64px">On</th><th>Part and what it covers</th></tr></thead>
          <tbody>
          @foreach (config('nursery.modules') as $key => $m)
            <tr>
              <td data-label="On" class="c">
                {{-- Cost details also needs Approval · Edit; without it the tick is locked and its value is sent unchanged. --}}
                @php($locked = ! $canSave || ($key === 'costing' && ! auth()->user()->can('approval.edit')))
                <input type="hidden" name="modules[{{ $key }}]" value="{{ $locked && $modules[$key] ? 1 : 0 }}">
                <input type="checkbox" id="mod_{{ $key }}" name="modules[{{ $key }}]" value="1" @checked($modules[$key]) @disabled($locked) aria-describedby="mod_{{ $key }}_h"
                  data-was="{{ $modules[$key] ? 1 : 0 }}" data-label="{{ $m['label'] }}" data-off="{{ $m['off'] }}">
              </td>
              <td data-label="Part" class="wide" style="white-space:normal">
                <label for="mod_{{ $key }}"><b>{{ $m['label'] }}</b></label>
                <div class="cap muted" id="mod_{{ $key }}_h">{{ $m['hint'] }}<br>When off: {{ $m['off'] }}</div>
              </td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
      <div class="ruleh" style="margin-top:10px"><svg class="ico"><use href="#i-info"/></svg><span>A part that is off is left out of the menu, Access rights, the enquiry workflow, the quotation page, alerts and reports, and its pages cannot be opened. Entries already saved are kept and show again when the part is switched back on.</span></div>
      @if ($canSave)
        <div class="formfoot" style="margin-top:10px"><span class="sp"></span><button class="btn pri" type="submit"><svg class="ico"><use href="#i-check"/></svg>Save optional parts</button></div>
      @endif
    </div>
  </div>
</form>

{{-- PDF config (03/12/2026): applied when an invoice PDF is made; the saved amounts do not change. --}}
<form method="POST" action="{{ route('admin.page-setup.pdf') }}" id="pdfConfigForm" data-dirty-guard data-saving style="margin-top:16px">
  @csrf @method('PUT')
  <div class="sectcard">
    <div class="sh"><h2 id="pdfHd">PDF</h2></div>
    <div class="sb" style="padding-top:6px">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px 20px">
        <div class="field">
          <label for="pdf_decimals">Decimals for Rate, IGST and Total<span class="req">*</span></label>
          <select class="inp @error('pdf_decimals') err @enderror" id="pdf_decimals" name="pdf_decimals" @disabled(! $canSave)>
            @foreach (\App\Support\PdfFormat::DECIMAL_CHOICES as $k => $l)<option value="{{ $k }}" @selected((int) old('pdf_decimals', $pdfDecimals) === $k)>{{ $l }}</option>@endforeach
          </select>
          <span class="hint txt">The item table's Rate, IGST and Total columns on the tax invoice PDF.</span>
          @include('partials.ferr', ['name' => 'pdf_decimals'])
        </div>
        <div class="field">
          <label for="pdf_grand_total_rounding">Grand total rounding<span class="req">*</span></label>
          <select class="inp @error('pdf_grand_total_rounding') err @enderror" id="pdf_grand_total_rounding" name="pdf_grand_total_rounding" @disabled(! $canSave)>
            @foreach (\App\Support\PdfFormat::ROUNDING_CHOICES as $k => $l)<option value="{{ $k }}" @selected(old('pdf_grand_total_rounding', $pdfRounding) === $k)>{{ $l }}</option>@endforeach
          </select>
          <span class="hint txt">As in Tally: the difference prints as a Round off line above the Grand total, and the amount in words follows.</span>
          @include('partials.ferr', ['name' => 'pdf_grand_total_rounding'])
        </div>
      </div>
      <div class="ruleh" style="margin-top:10px"><svg class="ico"><use href="#i-info"/></svg><span>Applied when a tax invoice, credit note or debit note PDF is made (Print, Download, Email). The amounts saved on the invoice, the invoice page, CSV and reports do not change.</span></div>
      @if ($canSave)
        <div class="formfoot" style="margin-top:10px"><span class="sp"></span><button class="btn pri" type="submit"><svg class="ico"><use href="#i-check"/></svg>Submit</button></div>
      @endif
    </div>
  </div>
</form>

@foreach ($groups as $group => $pages)
  <h2 class="sech" id="ps-{{ \Illuminate\Support\Str::slug($group) }}" style="margin:18px 0 8px;font-size:16px">{{ $group }}</h2>
  <div class="tablecard">
    <table class="atable rtable" aria-labelledby="ps-{{ \Illuminate\Support\Str::slug($group) }}">
      <thead><tr><th>Page</th><th>Fields shown</th><th>Mandatory</th><th><span class="sr">Actions</span></th></tr></thead>
      <tbody>
      @foreach ($pages as $key => $p)
        @if (isset($p['off']))
          <tr>
            <td data-label="Page" class="wide muted"><b>{{ $p['label'] }}</b></td>
            <td colspan="3" class="muted" style="white-space:normal">Switched off with {{ $p['off'] }} in Optional parts above</td>
          </tr>
          @continue
        @endif
        <tr>
          <td data-label="Page" class="wide"><b>{{ $p['label'] }}</b></td>
          <td data-label="Fields shown" class="num">{{ $p['shown'] }} of {{ $p['total'] }}</td>
          <td data-label="Mandatory" class="num">{{ $p['required'] }}</td>
          <td class="r"><a class="btn sec sm" href="{{ route('admin.page-setup.edit', $key) }}" aria-label="Configure {{ $p['label'] }}"><svg class="ico"><use href="#i-cog"/></svg>Configure</a></td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
@endforeach
<div class="ruleh" style="margin-top:10px"><svg class="ico"><use href="#i-info"/></svg><span>Configure sets which fields of a page show and which are mandatory. Sales, Purchase and Accounts pages are added here as those modules are built.</span></div>
@endsection

@push('scripts')
<script>
/* Switching a part off asks first, naming each part and what everyone loses (UX review M1). Runs on the form
   itself, before the page-wide save handlers, so Cancel leaves the page as it was. */
(function(){
  var f=document.getElementById('modulesForm');if(!f)return;
  f.addEventListener('submit',function(e){
    var off=[].filter.call(f.querySelectorAll('input[type=checkbox][data-was="1"]'),function(c){return !c.checked});
    if(!off.length)return;
    var msg='Switch off '+off.map(function(c){return c.dataset.label}).join(' and ')+'?\n\n'
      +off.map(function(c){return c.dataset.off}).join('\n')
      +'\n\nThis applies to every user until it is switched back on. Nothing is deleted.';
    if(!confirm(msg)){e.preventDefault();e.stopImmediatePropagation()}
  });
})();
</script>
@endpush
