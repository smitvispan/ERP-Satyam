@extends('layouts.erp')
@section('title', 'Masters & Aliases')
@section('breadcrumb', 'Masters')

@section('content')
<div class="heading">
    <h1>@include('plant-icon',['icon'=>'Products'])<span><small>Phase 2 &middot; SMD/QC/01–06 &amp; SMD/MNT/01</small>Master Data<strong>Items, zero-padded customer aliases, machines, instruments &amp; defect codes</strong></span></h1>
    <div class="actions">
        <a class="primary" href="{{ route('erp.import.index') }}">Excel / CSV Import</a>
        <a class="outline" href="{{ route('erp.dashboard') }}">&larr; Dashboard</a>
    </div>
</div>

<div class="filters">
    <a href="{{ route('erp.masters.index', ['tab' => 'items']) }}" @if($tab==='items') aria-current="true" @endif><span>Items &amp; Aliases</span><b>{{ $items->total() }}</b></a>
    <a href="{{ route('erp.masters.index', ['tab' => 'machines']) }}" @if($tab==='machines') aria-current="true" @endif><span>Machines</span><b>{{ $machines->count() }}</b></a>
    <a href="{{ route('erp.masters.index', ['tab' => 'instruments']) }}" @if($tab==='instruments') aria-current="true" @endif><span>Instruments</span><b>{{ $instruments->count() }}</b></a>
    <a href="{{ route('erp.masters.index', ['tab' => 'defects']) }}" @if($tab==='defects') aria-current="true" @endif><span>Defect Codes</span><b>{{ $defects->count() }}</b></a>
</div>

@if($tab === 'items')
<section class="box record-panel" style="margin-bottom:18px">
    <h2>@include('plant-icon',['icon'=>'Edit'])Add Item / Part Master</h2>
    <form method="post" action="{{ route('erp.masters.items.store') }}" class="sheet">
        @csrf
        <label>Item Code *<input name="item_code" required maxlength="60" placeholder="90SB3"></label>
        <label>Item Name *<input name="name" required maxlength="140" placeholder="90 SB3 Stator Body"></label>
        <label>Frame Size
            <select name="frame_size">
                <option value="">-- Select Frame --</option>
                @foreach($frameSizes as $fs)<option value="{{ $fs }}">{{ $fs }}</option>@endforeach
            </select>
        </label>
        <label>Material Grade
            <select name="material_grade">
                <option value="">-- Select Grade --</option>
                @foreach($grades as $g)<option value="{{ $g }}">{{ $g }}</option>@endforeach
            </select>
        </label>
        <label>Casting Wt (kg)<input name="casting_weight_kg" type="number" step="0.001" min="0" value="0"></label>
        <label>Machining Wt (kg)<input name="machining_weight_kg" type="number" step="0.001" min="0" value="0"></label>
        <label>HSN Code
            <select name="hsn_code">
                @foreach($hsnCodes as $hsn)<option value="{{ $hsn }}" @selected($hsn==='7325')>{{ $hsn }}</option>@endforeach
            </select>
        </label>
        <label>Drawing No.<input name="drawing_no" maxlength="80"></label>
        <label>Revision<input name="revision_no" maxlength="20" value="00"></label>
        <div class="wide actions"><button type="submit">Save Item</button></div>
    </form>
</section>

<section class="box record-panel" style="margin-bottom:18px">
    <h2>@include('plant-icon',['icon'=>'Customers'])Link Customer Part Alias (Leading Zeros Preserved)</h2>
    <form method="post" action="{{ route('erp.masters.aliases.store') }}" class="sheet">
        @csrf
        <label>Internal Item *
            <select name="item_id" required>
                @foreach($allItems as $it)<option value="{{ $it->id }}">{{ $it->item_code }} &mdash; {{ $it->name }}</option>@endforeach
            </select>
        </label>
        <label>Customer Name *
            <select name="customer_name" required>
                <option value="">-- Select Customer --</option>
                @foreach($customers as $cust)<option value="{{ $cust }}">{{ $cust }}</option>@endforeach
            </select>
        </label>
        <label>Customer Part Code *<input name="customer_part_code" required maxlength="60" placeholder="1600605010"></label>
        <div class="wide actions"><button type="submit">Link Alias</button></div>
    </form>
</section>

<section class="box register">
    <div class="bar"><h2>@include('plant-icon',['icon'=>'Products']) Item Master</h2></div>
    <div class="row labels" style="grid-template-columns:1.4fr .8fr .8fr .8fr 1.2fr">
        <span>Item</span><span>Grade</span><span>Cast Wt</span><span>Drg / Rev</span><span>Customer Aliases</span>
    </div>
    @forelse($items as $it)
    <div class="row" style="grid-template-columns:1.4fr .8fr .8fr .8fr 1.2fr">
        <div class="row-title">@include('plant-icon',['icon'=>'Products'])<div class="identity"><span>{{ $it->name }}</span><small>{{ $it->item_code }} &middot; HSN {{ $it->hsn_code ?: '-' }}</small></div></div>
        <span>{{ $it->material_grade ?: '-' }}</span>
        <span>{{ $it->casting_weight_kg }} kg</span>
        <span>{{ $it->drawing_no ?: '-' }} (R{{ $it->revision_no }})</span>
        <small>{{ $it->aliases->map(fn($a) => $a->customer_name.': '.$a->customer_part_code)->implode(', ') ?: '-' }}</small>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Products'])No items yet.</p>
    @endforelse
</section>
@elseif($tab === 'machines')
<section class="box record-panel" style="margin-bottom:18px">
    <h2>@include('plant-icon',['icon'=>'Edit'])Add Machine (SMD/MNT/01)</h2>
    <form method="post" action="{{ route('erp.masters.machines.store') }}" class="sheet">
        @csrf
        <label>Plant *<select name="plant_id" required>@foreach($plants as $p)<option value="{{ $p->id }}">{{ $p->code }} &mdash; {{ $p->name }}</option>@endforeach</select></label>
        <label>Machine Code *<input name="code" required maxlength="40" placeholder="VTL-05"></label>
        <label>Machine Name *<input name="name" required maxlength="120" placeholder="VTL 05"></label>
        <label>Type *<input name="machine_type" required maxlength="60" placeholder="VTL / CNC / Induction"></label>
        <label>Capacity<input name="capacity" maxlength="60"></label>
        <div class="wide actions"><button type="submit">Save Machine</button></div>
    </form>
</section>
<section class="box register">
    <div class="bar"><h2>@include('plant-icon',['icon'=>'Machining']) Machine Master</h2></div>
    <div class="row labels" style="grid-template-columns:1.4fr 1fr .8fr .8fr"><span>Machine</span><span>Plant</span><span>Type</span><span>Status</span></div>
    @forelse($machines as $m)
    <div class="row" style="grid-template-columns:1.4fr 1fr .8fr .8fr">
        <div class="row-title">@include('plant-icon',['icon'=>'Machining'])<div class="identity"><span>{{ $m->name }}</span><small>{{ $m->code }}</small></div></div>
        <span>{{ $m->plant?->code }}</span>
        <span>{{ $m->machine_type }}</span>
        <mark class="Approved">{{ $m->status }}</mark>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Machining'])No machines yet.</p>
    @endforelse
</section>
@elseif($tab === 'instruments')
<section class="box record-panel" style="margin-bottom:18px">
    <h2>@include('plant-icon',['icon'=>'Edit'])Add Instrument (SMD/QC/02)</h2>
    <form method="post" action="{{ route('erp.masters.instruments.store') }}" class="sheet">
        @csrf
        <label>Plant *<select name="plant_id" required>@foreach($plants as $p)<option value="{{ $p->id }}">{{ $p->code }} &mdash; {{ $p->name }}</option>@endforeach</select></label>
        <label>Unique No *<input name="unique_no" required maxlength="60" placeholder="SM-QC-001"></label>
        <label>Instrument Name *<input name="name" required maxlength="140" placeholder="Digital Vernier Caliper"></label>
        <label>Range<input name="range_spec" maxlength="80" placeholder="0-300 mm"></label>
        <label>Least Count<input name="least_count" maxlength="40" placeholder="0.01 mm"></label>
        <label>Cal. Frequency (Days) *<input name="calibration_freq_days" type="number" min="1" value="365" required></label>
        <label>Last Calibration Date *<input name="last_cal_date" type="date" value="{{ now()->toDateString() }}" required></label>
        <div class="wide actions"><button type="submit">Save Instrument</button></div>
    </form>
</section>
<section class="box register">
    <div class="bar"><h2>@include('plant-icon',['icon'=>'Quality']) Instrument Calibration Master</h2></div>
    <div class="row labels" style="grid-template-columns:1.4fr 1fr 1fr .8fr"><span>Instrument</span><span>Range / LC</span><span>Next Due</span><span>Status</span></div>
    @forelse($instruments as $inst)
    <div class="row" style="grid-template-columns:1.4fr 1fr 1fr .8fr">
        <div class="row-title">@include('plant-icon',['icon'=>'Quality'])<div class="identity"><span>{{ $inst->name }}</span><small>{{ $inst->unique_no }} &middot; {{ $inst->plant?->code }}</small></div></div>
        <span>{{ $inst->range_spec ?: '-' }} / {{ $inst->least_count ?: '-' }}</span>
        <span>{{ $inst->next_due_date?->format('d-m-Y') }}</span>
        <mark class="{{ $inst->next_due_date && $inst->next_due_date->isPast() ? 'Rejected' : 'Approved' }}">{{ $inst->next_due_date && $inst->next_due_date->isPast() ? 'Overdue' : $inst->status }}</mark>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Quality'])No instruments yet.</p>
    @endforelse
</section>
@else
<section class="box register">
    <div class="bar"><h2>@include('plant-icon',['icon'=>'Quality']) SMR/QC/09 Defect Types</h2></div>
    <div class="row labels" style="grid-template-columns:1fr 1.5fr 1fr"><span>Code</span><span>Defect Name</span><span>Stage</span></div>
    @foreach($defects as $d)
    <div class="row" style="grid-template-columns:1fr 1.5fr 1fr">
        <span class="fw-bold">{{ $d->code }}</span>
        <span>{{ $d->name }}</span>
        <mark class="Open">{{ $d->stage }}</mark>
    </div>
    @endforeach
</section>
@endif
@endsection
