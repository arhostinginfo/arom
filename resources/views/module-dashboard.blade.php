{{-- Sales and Purchase dashboards (29/12/2026), in the layout of the CRM dashboard (dashboard.blade.php). Data: App\Services\SalesDashboard
     and PurchaseDashboard. A link shows only to a user who may open the page it leads to. --}}
@php
  $num = fn ($v, $dec = 0) => \App\Support\Money::indian($v, $dec);
  $url = fn (array $link) => auth()->user()->canAny($link[0]) ? route($link[1], $link[2]) : null;
@endphp
@extends('layouts.app', ['title' => $module.' dashboard'])

@section('content')
<div class="pagehd">
  <h1>{{ $module }} dashboard</h1>
  <span class="sp"></span>
  @if ($d)<span class="cap muted">{{ $module }} · FY {{ $year }} · {{ $unit->name }}</span>@endif
</div>

@if (! $d)
  <div class="alert info"><svg class="ico"><use href="#i-info"/></svg><span>No unit is allowed for your user.</span></div>
@else
  <div class="kpis dashkpis">
    @foreach ($d['tiles'] as $t)
      @php($href = $url($t['link']))
      <{{ $href ? 'a' : 'div' }} class="card kpi {{ $t['alert'] ? 'kpidue' : '' }}" @if ($href) href="{{ $href }}" @endif data-tile="{{ $t['key'] }}"><span class="ovl">{{ $t['label'] }}</span><span class="v">@if ($t['alert'])<svg class="ico" aria-hidden="true"><use href="#i-alert"/></svg>@endif{{ $t['value'] }}</span><span class="d">{{ $t['hint'] }}</span></{{ $href ? 'a' : 'div' }}>
    @endforeach
  </div>

  <div class="grid2">
    <div class="sectcard chartwide">
      <div class="sh"><h2>{{ $d['monthlyTitle'] }}</h2><span class="sp"></span><span class="cap muted">{{ $d['monthly']['unit'] }}</span></div>
      <div class="sb">
        @include('partials.chart-bars', ['c' => $d['monthly']['chart'], 'label' => $d['monthlyTitle'].', '.$d['monthly']['unit']])
        <details class="chartdata"><summary>Show the numbers</summary>
          <table class="atable"><thead><tr><th>Month</th>@foreach ($d['monthly']['series'] as $s)<th class="r">{{ $s }} (₹)</th>@endforeach</tr></thead>
            <tbody>@foreach ($d['monthly']['table'] as $r)<tr><td>{{ $r['month'] }}</td>@foreach ($r['values'] as $v)<td class="r num">{{ $num($v, 2) }}</td>@endforeach</tr>@endforeach</tbody></table>
        </details>
        @if ($d['foreign'])<div class="cap muted">{{ $d['foreign'] }}</div>@endif
      </div>
    </div>
    <div class="sectcard">
      <div class="sh"><h2>{{ $d['topTitle'] }}</h2></div>
      <div class="sb">
        @if (! $d['top'])
          <div class="empty">Nothing here now.</div>
        @else
          <div class="hbars">
            @foreach ($d['top'] as $p)
              <div class="hbar" style="grid-template-columns:minmax(90px,1.3fr) 1fr auto"><span class="hl">{{ $p['name'] }}</span><span class="ht"><span class="hf" style="width:{{ $p['percent'] }}%"></span></span><span class="hn num">₹{{ $num($p['value']) }}</span></div>
            @endforeach
          </div>
        @endif
        <div class="cap muted">{{ $d['topHint'] }}</div>
      </div>
    </div>
    <div class="sectcard">
      <div class="sh"><h2>{{ $d['pieTitle'] }}</h2></div>
      <div class="sb">@include('partials.chart-pie', ['c' => $d['pie'], 'label' => $d['pieTitle'], 'empty' => $d['pieEmpty']])</div>
    </div>
  </div>

  <div class="grid2" style="margin-top:16px">
    @foreach ($d['lists'] as $list)
      <div class="sectcard">
        <div class="sh"><h2>{{ $list['title'] }}</h2><span class="sp"></span>@if ($all = $url($list['link']))<a class="btn gh sm" href="{{ $all }}">View all</a>@endif</div>
        <div class="sb" style="padding-top:6px">
          @if (! $list['rows'])
            <div class="empty">Nothing here now.</div>
          @else
            <div class="tablecard"><table class="atable rtable">
              <thead><tr>@foreach ($list['head'] as $h)<th @class(['r' => $loop->last])>{{ $h }}</th>@endforeach</tr></thead>
              <tbody>
              @foreach ($list['rows'] as $r)
                @php($href = $url($r['link']))
                <tr @if ($href) class="clk" onclick="location.href='{{ $href }}'" @endif>
                  @foreach ($r['cells'] as $c)
                    <td data-label="{{ $list['head'][$loop->index] }}" @class(['wide' => $loop->first, 'num' => $loop->iteration > 2, 'r' => $loop->last])>@if ($loop->first && $href)<a class="rowlink" href="{{ $href }}"><b>{{ $c }}</b></a>@else{{ $c }}@endif</td>
                  @endforeach
                </tr>
              @endforeach
              </tbody>
            </table></div>
          @endif
        </div>
      </div>
    @endforeach
  </div>
  <div class="ruleh" style="margin-top:12px"><svg class="ico"><use href="#i-info"/></svg><span>Figures are for the unit on the top bar and FY {{ $year }}, from the {{ $module }} module only. Cancelled documents are not counted in the amounts.</span></div>
@endif
@endsection
