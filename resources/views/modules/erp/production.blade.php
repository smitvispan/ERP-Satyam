@extends('layouts.erp')
@section('title', 'Foundry & Machining')
@section('breadcrumb', 'Production')

@section('content')
<div class="heading">
    <h1>@include('plant-icon',['icon'=>'Foundry'])<span><small>Phases 5–7 &middot; SMR/PROD/07 &amp; Machine Shop</small>Foundry Heats &amp; Machine Shop Job Cards<strong>Heat-to-job traceability across Induction, Cupola, VTL &amp; CNC</strong></span></h1>
    <div class="actions">
        <a class="primary" href="{{ route('erp.production.pdf') }}">Melting Log PDF (SMR/PROD/07)</a>
        <a class="outline" href="{{ route('erp.stock.index') }}">3-Stage Stock &rarr;</a>
    </div>
</div>

<section class="box record-panel" style="margin-bottom:18px">
    <h2>@include('plant-icon',['icon'=>'Foundry'])Log Foundry Heat (Auto-credits Foundry Stock)</h2>
    <form method="post" action="{{ route('erp.production.heats.store') }}" class="sheet">
        @csrf
        <label>Plant *<select name="plant_id" required>@foreach($plants as $p)<option value="{{ $p->id }}">{{ $p->code }} &mdash; {{ $p->name }}</option>@endforeach</select></label>
        <label>Item *<select name="item_id" id="heat-item" required>@foreach($items as $it)<option value="{{ $it->id }}" data-grade="{{ $it->material_grade }}">{{ $it->item_code }} &mdash; {{ $it->name }}</option>@endforeach</select></label>
        <label>Heat No *<input name="heat_no" required maxlength="60" placeholder="H-2026-001"></label>
        <label>Furnace *<select name="furnace" required><option>Induction</option><option>Cupola-Shapar</option><option>Cupola-Aji</option><option>NoBake</option><option>GSP</option></select></label>
        <label>Heat Date *<input type="date" name="heat_date" value="{{ now()->toDateString() }}" required></label>
        <label>Shift *<select name="shift" required><option>Day</option><option>Night</option><option>Shift A</option><option>Shift B</option></select></label>
        <label>Material Grade *
            <select name="material_grade" id="heat-grade" required>
                @foreach($grades as $g)<option value="{{ $g }}">{{ $g }}</option>@endforeach
            </select>
        </label>
        <label>Charge Wt (kg) *<input type="number" step="0.001" min="0" name="charge_weight_kg" required value="500"></label>
        <label>Tapping Temp (&deg;C)<input type="number" min="500" max="2000" name="tapping_temp" placeholder="1420"></label>
        <label>Lab Status *<select name="lab_status" required><option>Passed</option><option>Pending</option><option>Failed</option></select></label>
        <label>Poured Qty *<input type="number" min="0" name="poured_qty" required value="50"></label>
        <label>Good Qty *<input type="number" min="0" name="good_qty" required value="48"></label>
        <label>Rejected Qty *<input type="number" min="0" name="rejected_qty" required value="2"></label>
        <div class="wide actions"><button type="submit">Save Heat Record</button></div>
    </form>
    <script>
    {
        const itemSel = document.getElementById('heat-item');
        const gradeSel = document.getElementById('heat-grade');
        const syncGrade = () => {
            const g = itemSel?.selectedOptions[0]?.dataset?.grade;
            if (g && [...gradeSel.options].some(o => o.value === g)) gradeSel.value = g;
        };
        itemSel?.addEventListener('change', syncGrade);
        syncGrade();
    }
    </script>
</section>

<section class="box record-panel" style="margin-bottom:18px">
    <h2>@include('plant-icon',['icon'=>'Machining'])Log Machine Shop Job Card (VTL / CNC)</h2>
    <form method="post" action="{{ route('erp.production.jobs.store') }}" class="sheet">
        @csrf
        <label>Job Card No *<input name="job_no" required maxlength="60" placeholder="JOB-001"></label>
        <label>Heat Link<select name="heat_record_id"><option value="">Optional</option>@foreach($allHeats as $h)<option value="{{ $h->id }}">{{ $h->heat_no }} ({{ $h->material_grade }})</option>@endforeach</select></label>
        <label>Machine *<select name="machine_id" required>@foreach($machines as $m)<option value="{{ $m->id }}">{{ $m->code }} &mdash; {{ $m->name }}</option>@endforeach</select></label>
        <label>Item *<select name="item_id" id="heat-item" required>@foreach($items as $it)<option value="{{ $it->id }}" data-grade="{{ $it->material_grade }}">{{ $it->item_code }} &mdash; {{ $it->name }}</option>@endforeach</select></label>
        <label>Date *<input type="date" name="job_date" value="{{ now()->toDateString() }}" required></label>
        <label>Shift *<select name="shift" required><option>Day</option><option>Night</option></select></label>
        <label>Op Type *<select name="operation_type" required><option value="F">F (Finish)</option><option value="R">R (Rough)</option></select></label>
        <label>Cycle Time (min)<input type="number" step="0.01" min="0" name="cycle_time_min" value="18"></label>
        <label>Std Qty *<input type="number" min="0" name="std_qty" required value="33"></label>
        <label>Actual Qty *<input type="number" min="0" name="actual_qty" required value="30"></label>
        <label>CR Qty<input type="number" min="0" name="cr_qty" value="0"></label>
        <label>MR Qty<input type="number" min="0" name="mr_qty" value="0"></label>
        <label>Downtime (Hrs)<input type="number" step="0.01" min="0" name="downtime_hrs" value="0"></label>
        <label>Remarks<input name="remarks" maxlength="255" placeholder="POWER LOSS / CLEANING"></label>
        <div class="wide actions"><button type="submit">Save Job Card</button></div>
    </form>
</section>

<section class="box register" style="margin-bottom:18px">
    <div class="bar"><h2>@include('plant-icon',['icon'=>'Foundry']) Heat Register</h2></div>
    <div class="row labels" style="grid-template-columns:1.3fr 1fr .8fr .8fr .8fr"><span>Heat &amp; Item</span><span>Furnace / Grade</span><span>Poured</span><span>Good / Rej</span><span>Lab</span></div>
    @forelse($heats as $h)
    <div class="row" style="grid-template-columns:1.3fr 1fr .8fr .8fr .8fr">
        <div class="row-title">@include('plant-icon',['icon'=>'Foundry'])<div class="identity"><span>{{ $h->heat_no }}</span><small>{{ $h->item?->item_code }} &middot; {{ $h->heat_date?->format('d-m-Y') }}</small></div></div>
        <span>{{ $h->furnace }} &middot; {{ $h->material_grade }}</span>
        <span>{{ $h->poured_qty }}</span>
        <span>{{ $h->good_qty }} / {{ $h->rejected_qty }}</span>
        <mark class="{{ $h->lab_status==='Passed' ? 'Approved' : ($h->lab_status==='Failed' ? 'Rejected' : 'Pending') }}">{{ $h->lab_status }}</mark>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Foundry'])No heat records yet.</p>
    @endforelse
</section>

<section class="box register">
    <div class="bar"><h2>@include('plant-icon',['icon'=>'Machining']) Job Card Register</h2></div>
    <div class="row labels" style="grid-template-columns:1.3fr 1fr .8fr .8fr .8fr"><span>Job &amp; Item</span><span>Machine / Heat</span><span>Std / Act</span><span>CR / MR</span><span>Downtime</span></div>
    @forelse($jobs as $j)
    <div class="row" style="grid-template-columns:1.3fr 1fr .8fr .8fr .8fr">
        <div class="row-title">@include('plant-icon',['icon'=>'Machining'])<div class="identity"><span>{{ $j->job_no }}</span><small>{{ $j->item?->item_code }} &middot; {{ $j->operation_type }}</small></div></div>
        <span>{{ $j->machine?->code }} &middot; {{ $j->heat?->heat_no ?? '-' }}</span>
        <span>{{ $j->std_qty }} / {{ $j->actual_qty }}</span>
        <span>{{ $j->cr_qty }} / {{ $j->mr_qty }}</span>
        <span>{{ $j->downtime_hrs }} hrs</span>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Machining'])No job cards yet.</p>
    @endforelse
</section>
@endsection
