@extends('layouts.erp')
@section('title', 'Excel & CSV Import')
@section('breadcrumb', 'Excel Import')

@section('content')
<div class="heading">
    <h1>@include('plant-icon',['icon'=>'Receipts'])<span><small>Phase 2 &middot; Controlled Migration</small>Excel &amp; CSV Import Engine<strong>Upload .xlsx or .csv with duplicate detection and batch audit history</strong></span></h1>
    <a class="outline" href="{{ route('erp.masters.index') }}">&larr; Back to Masters</a>
</div>

<section class="box record-panel" style="margin-bottom:18px">
    <h2>@include('plant-icon',['icon'=>'Edit'])Upload Workbook / CSV</h2>
    <form method="post" action="{{ route('erp.import.run') }}" enctype="multipart/form-data" class="sheet">
        @csrf
        <label>Target Master *
            <select name="module" required>
                <option value="items">Items Master (item_code, name, frame_size, material_grade, casting_weight_kg, hsn_code)</option>
                <option value="aliases">Customer Part Aliases (customer_name, customer_part_code, item_code)</option>
            </select>
        </label>
        <label>Excel (.xlsx) or CSV File *
            <input type="file" name="file" accept=".csv,.txt,.xlsx" required>
        </label>
        <div class="wide actions"><button type="submit">Run Import</button></div>
    </form>
</section>

<section class="box register">
    <div class="bar"><h2>@include('plant-icon',['icon'=>'Receipts']) Import Batch History</h2></div>
    <div class="row labels" style="grid-template-columns:1.4fr .8fr 1.2fr 1.2fr">
        <span>File &amp; Module</span><span>By</span><span>Counts (Imp / Skip / Fail)</span><span>Errors</span>
    </div>
    @forelse($batches as $b)
    <div class="row" style="grid-template-columns:1.4fr .8fr 1.2fr 1.2fr">
        <div class="row-title">@include('plant-icon',['icon'=>'Receipts'])<div class="identity"><span>{{ $b->file_name }}</span><small>{{ $b->module }} &middot; {{ $b->created_at?->format('d-m-Y H:i') }}</small></div></div>
        <span>{{ $b->user?->name ?? 'System' }}</span>
        <span>{{ $b->imported_rows }} / {{ $b->skipped_rows }} / {{ $b->failed_rows }} (of {{ $b->total_rows }})</span>
        <small>{{ $b->errors_json ? implode(' | ', array_slice($b->errors_json, 0, 3)) : 'None' }}</small>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Receipts'])No imports executed yet.</p>
    @endforelse
</section>
@endsection
