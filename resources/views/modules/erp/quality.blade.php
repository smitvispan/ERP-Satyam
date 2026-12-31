@extends('layouts.erp')
@section('title', 'Quality & Rejections')
@section('breadcrumb', 'Quality')

@section('content')
<div class="heading">
    <h1>@include('plant-icon',['icon'=>'Quality'])<span><small>Phases 8–10 &middot; SMR/QC/09 Rejection Sheet</small>Quality &amp; Rejections<strong>Auto-calculated Ok Qty, Rejection % and Rejection Weight</strong></span></h1>
    <div class="actions">
        <a class="primary" href="{{ route('erp.quality.pdf') }}">Rejection Report PDF (SMR/QC/09)</a>
        <a class="outline" href="{{ route('erp.analytics.index') }}">Live Analytics &rarr;</a>
    </div>
</div>

<section class="box record-panel" style="margin-bottom:18px">
    <h2>@include('plant-icon',['icon'=>'Edit'])Record Rejection (SMR/QC/09 Formula)</h2>
    <form method="post" action="{{ route('erp.quality.rejections.store') }}" class="sheet">
        @csrf
        <label>Item *<select name="item_id" required>@foreach($items as $it)<option value="{{ $it->id }}">{{ $it->item_code }} &mdash; {{ $it->name }} ({{ $it->casting_weight_kg }} kg)</option>@endforeach</select></label>
        <label>Heat Link<select name="heat_record_id"><option value="">Optional</option>@foreach($heats as $h)<option value="{{ $h->id }}">{{ $h->heat_no }}</option>@endforeach</select></label>
        <label>Defect Type *<select name="defect_type_id" required>@foreach($defects as $d)<option value="{{ $d->id }}">[{{ $d->stage }}] {{ $d->code }} &mdash; {{ $d->name }}</option>@endforeach</select></label>
        <label>Stage *<select name="stage" required><option>Foundry</option><option>Machining</option><option>Outsource</option><option>CustomerReturn</option></select></label>
        <label>Date *<input type="date" name="rejection_date" value="{{ now()->toDateString() }}" required></label>
        <label>Produced Qty *<input type="number" min="1" name="prod_qty" required value="100"></label>
        <label>Rejected Qty *<input type="number" min="1" name="rej_qty" required value="2"></label>
        <label>Remarks<input name="remarks" maxlength="255"></label>
        <div class="wide actions"><button type="submit">Save Rejection</button></div>
    </form>
</section>

<section class="box register">
    <div class="bar"><h2>@include('plant-icon',['icon'=>'Quality']) Rejection Register</h2></div>
    <div class="row labels" style="grid-template-columns:1.4fr 1fr .8fr .8fr .8fr">
        <span>Item &amp; Defect</span><span>Stage / Heat</span><span>Prod / Ok</span><span>Rej Qty / Wt</span><span>Rej %</span>
    </div>
    @forelse($rejections as $r)
    <div class="row" style="grid-template-columns:1.4fr 1fr .8fr .8fr .8fr">
        <div class="row-title">@include('plant-icon',['icon'=>'Quality'])<div class="identity"><span>{{ $r->item?->name }}</span><small>{{ $r->defect?->code }} &mdash; {{ $r->defect?->name }}</small></div></div>
        <span>{{ $r->stage }} &middot; {{ $r->heat?->heat_no ?? '-' }}</span>
        <span>{{ $r->prod_qty }} / {{ $r->ok_qty }}</span>
        <span>{{ $r->rej_qty }} ({{ $r->rej_weight_kg }} kg)</span>
        <mark class="Rejected">{{ $r->rej_pct }}%</mark>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Quality'])No rejections recorded yet.</p>
    @endforelse
</section>
@endsection
