@extends('layouts.erp')
@section('title', '3-Stage Stock Ledger')
@section('breadcrumb', '3-Stage Stock')

@section('content')
<div class="heading">
    <h1>@include('plant-icon',['icon'=>'Stock In'])<span><small>Phase 4 &middot; STOCK SHEET.xlsx</small>3-Stage Stock Ledger<strong>Immutable Foundry, Machine Shop &amp; Ready-For-Dispatch (RFD) balances</strong></span></h1>
    <div class="actions">
        <a class="primary" href="{{ route('erp.stock.pdf') }}">Stock Sheet PDF (SMR/PROD/02)</a>
        <a class="outline" href="{{ route('erp.dashboard') }}">&larr; Dashboard</a>
    </div>
</div>

<section class="box record-panel" style="margin-bottom:18px">
    <h2>@include('plant-icon',['icon'=>'Edit'])Post Stock Movement (Negative Stock Blocked)</h2>
    <form method="post" action="{{ route('erp.stock.store') }}" class="sheet">
        @csrf
        <label>Plant *<select name="plant_id" required>@foreach($plants as $p)<option value="{{ $p->id }}">{{ $p->code }} &mdash; {{ $p->name }}</option>@endforeach</select></label>
        <label>Item *<select name="item_id" required>@foreach($items as $it)<option value="{{ $it->id }}">{{ $it->item_code }} &mdash; {{ $it->name }}</option>@endforeach</select></label>
        <label>Stage *<select name="location_stage" required><option value="Foundry">Foundry (Stock at Satyam)</option><option value="MachineShop">Machine Shop</option><option value="RFD">RFD (Ready for Dispatch)</option><option value="InTransit">In Transit</option><option value="QCHold">QC Hold</option><option value="Scrap">Scrap</option></select></label>
        <label>Direction *<select name="direction" required><option value="IN">IN (+)</option><option value="OUT">OUT (-)</option><option value="TRANSFER">Transfer between stages</option></select></label>
<label id="destination-stage" style="display:none">Destination stage<select name="to_stage" disabled><option value="">Choose destination</option>
@foreach(['Foundry','MachineShop','RFD','QCHold','InTransit','Scrap'] as $stage)
<option>{{$stage}}</option>
@endforeach
</select></label>
<script>
{
const field=document.getElementById('destination-stage'), controls=field.closest('form').elements;
function stageOptions(){
const enabled=controls.direction.value==='TRANSFER';
field.style.display=enabled?'grid':'none';
controls.to_stage.disabled=!enabled;
controls.to_stage.required=enabled;
for(const option of controls.to_stage.options)option.disabled=option.value===controls.location_stage.value;
if(controls.to_stage.value===controls.location_stage.value)controls.to_stage.value='';
}
controls.direction.onchange=controls.location_stage.onchange=stageOptions;
stageOptions();
}
</script>
        <label>Quantity *<input type="number" name="qty" min="1" required value="1"></label>
        <label>Reference / Challan / Heat<input name="reference_no" maxlength="60"></label>
        <label>Remarks<input name="remarks" maxlength="255"></label>
        <div class="wide actions"><button type="submit">Post Movement</button></div>
    </form>
</section>

<section class="box register" style="margin-bottom:18px">
    <div class="bar"><h2>@include('plant-icon',['icon'=>'Stock In']) Live 3-Stage Item Balances</h2></div>
    <div class="row labels" style="grid-template-columns:1.5fr .7fr .7fr .7fr .7fr .7fr">
        <span>Item</span><span>Foundry</span><span>M/c Shop</span><span>RFD</span><span>QC Hold</span><span>Total</span>
    </div>
    @forelse($balances as $b)
    @php $tot = (int)$b->foundry_qty + (int)$b->machining_qty + (int)$b->rfd_qty; @endphp
    <div class="row" style="grid-template-columns:1.5fr .7fr .7fr .7fr .7fr .7fr">
        <div class="row-title">@include('plant-icon',['icon'=>'Products'])<div class="identity"><span>{{ $b->name }}</span><small>{{ $b->item_code }}</small></div></div>
        <span>{{ number_format((int)$b->foundry_qty) }}</span>
        <span>{{ number_format((int)$b->machining_qty) }}</span>
        <span>{{ number_format((int)$b->rfd_qty) }}</span>
        <span>{{ number_format((int)$b->hold_qty) }}</span>
        <mark class="Approved">{{ number_format($tot) }}</mark>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Stock In'])No stock movements recorded yet.</p>
    @endforelse
</section>

<section class="box register">
    <div class="bar"><h2>@include('plant-icon',['icon'=>'Stock Out']) Recent Ledger Movements</h2></div>
    <div class="row labels" style="grid-template-columns:1.4fr .8fr .6fr .8fr 1fr">
        <span>Item</span><span>Stage</span><span>Qty</span><span>Ref</span><span>Date</span>
    </div>
    @forelse($movements as $m)
    <div class="row" style="grid-template-columns:1.4fr .8fr .6fr .8fr 1fr">
        <div class="row-title">@include('plant-icon',['icon'=>'Stock In'])<div class="identity"><span>{{ $m->item?->name }}</span><small>{{ $m->plant?->code }} &middot; {{ $m->source_type ?: 'Manual' }}</small></div></div>
        <span>{{ $m->location_stage }}</span>
        <mark class="{{ $m->direction==='IN' ? 'Approved' : 'Rejected' }}">{{ $m->direction==='IN' ? '+' : '-' }}{{ $m->qty }}</mark>
        <span>{{ $m->reference_no ?: '-' }}</span>
        <small>{{ $m->created_at?->format('d-m-Y H:i') }}</small>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Stock Out'])No movements yet.</p>
    @endforelse
</section>
@endsection
