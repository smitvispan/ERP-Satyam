@extends('layouts.erp')
@section('title', 'Live Analytics')
@section('breadcrumb', 'Analytics')

@section('content')
<div class="heading">
    <h1>@include('plant-icon',['icon'=>'Overview'])<span><small>Phase 13 &middot; Real Database KPIs</small>Management Analytics<strong>Live production yield, 3-stage stock, rejection %, calibration &amp; complaints</strong></span></h1>
    <div class="actions">
        <a class="primary" href="/export?area=Overview&format=excel">Export Excel</a>
        <a class="outline" href="/export?area=Overview&format=pdf">Export PDF</a>
        <a class="outline" href="/export?area=Overview&format=zip">Export All (ZIP)</a>
    </div>
</div>

<div class="filters">
    <a href="/?area=Orders"><span>Open Orders</span><b>{{ number_format($kpis['open_orders']) }}</b></a>
    <a href="{{ route('erp.production.index') }}"><span>Foundry Yield</span><b>{{ $kpis['foundry_yield_pct'] }}%</b></a>
    <a href="{{ route('erp.stock.index') }}"><span>3-Stage Stock</span><b>{{ number_format($kpis['stock_total']) }}</b></a>
    <a href="{{ route('erp.quality.index') }}"><span>Rejection %</span><b>{{ $kpis['rejection_pct'] }}%</b></a>
    <a href="/?area=Complaints"><span>Open Complaints</span><b>{{ number_format($kpis['open_complaints']) }}</b></a>
    <a href="{{ route('erp.masters.index', ['tab' => 'instruments']) }}"><span>Cal. Due (30d)</span><b>{{ number_format($kpis['calibration_due']) }}</b></a>
</div>

<section class="box register">
    <div class="bar"><h2>@include('plant-icon',['icon'=>'Quality']) Top Rejection Defects (SMR/QC/09)</h2></div>
    <div class="row labels" style="grid-template-columns:1fr 1.5fr .8fr .8fr">
        <span>Code</span><span>Defect</span><span>Rejected Qty</span><span>Rejected Wt</span>
    </div>
    @forelse($topDefects as $d)
    <div class="row" style="grid-template-columns:1fr 1.5fr .8fr .8fr">
        <span class="fw-bold">{{ $d->code }}</span>
        <span>{{ $d->name }}</span>
        <span>{{ number_format((int)$d->total_rej) }}</span>
        <span>{{ number_format((float)$d->total_wt, 2) }} kg</span>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Quality'])No rejection data recorded yet.</p>
    @endforelse
</section>
@endsection
