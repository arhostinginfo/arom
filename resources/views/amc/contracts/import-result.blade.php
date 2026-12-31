{{-- (29/12/2026) Result of an AMC Tracker import. $res: App\Services\Amc\AmcContractImport::run(). --}}
@php($nFail = count($res['failed']))
@php($nSkip = count($res['skipped']))
<div class="alert {{ $nFail ? 'err' : ($res['added'] ? 'ok' : 'info') }}" role="status" id="amcImportResult">
  <svg class="ico"><use href="#i-{{ $nFail ? 'alert' : 'info' }}"/></svg>
  <div style="min-width:0;flex:1">
    <b>Import finished: {{ $res['added'] }} imported, {{ $nFail }} failed, {{ $nSkip }} skipped (already there), of {{ $res['total'] }} row(s).</b>
    @if ($res['added']) <a href="{{ route('reports.amc.report', ['in' => 'amc']) }}">See the contracts in the AMC Report</a>@endif
    @if ($nFail)<div>Correct the rows below in your file and import it again; contracts already added are skipped.</div>@endif
  </div>
</div>
@if ($nFail || $nSkip)
<div class="tablecard" style="max-height:360px;overflow:auto;margin-bottom:12px">
  <table class="atable rtable">
    <thead><tr><th class="r">Row</th><th>Customer</th><th>Result</th><th>Reason</th></tr></thead>
    <tbody>
    @foreach ($res['failed'] as $f)
      <tr><td data-label="Row" class="r num"><b>{{ $f['row'] }}</b></td><td data-label="Customer">{{ $f['customer'] }}</td><td data-label="Result"><span class="badge b-err">Failed</span></td><td data-label="Reason">@foreach ($f['reasons'] as $m)<div>{{ $m }}</div>@endforeach</td></tr>
    @endforeach
    @foreach ($res['skipped'] as $s)
      <tr><td data-label="Row" class="r num"><b>{{ $s['row'] }}</b></td><td data-label="Customer">{{ $s['customer'] }}</td><td data-label="Result"><span class="badge b-warn">Skipped</span></td><td data-label="Reason">{{ $s['reason'] }}</td></tr>
    @endforeach
    </tbody>
  </table>
</div>
@endif
