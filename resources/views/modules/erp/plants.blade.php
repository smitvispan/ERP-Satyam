@extends('layouts.erp')
@section('title', 'Plants')
@section('breadcrumb', 'Plants')

@section('content')
<div class="heading">
    <h1>@include('plant-icon',['icon'=>'Foundry'])<span><small>Administration</small>Plants &amp; Departments<strong>Shapar (Unit-1), Aji (Unit-2), FCI &amp; external jobwork units</strong></span></h1>
    <div class="actions">
        <a class="primary" href="{{ route('erp.departments.index') }}">Departments &rarr;</a>
        <a class="outline" href="{{ route('erp.dashboard') }}">Overview</a>
    </div>
</div>

<section class="box record-panel" style="margin-bottom:18px">
    <h2>@include('plant-icon',['icon'=>'Edit'])Add Plant / Unit</h2>
    <form method="post" action="{{ route('erp.plants.store') }}" class="sheet">
        @csrf
        <label>Plant Code *<input name="code" required maxlength="30" placeholder="SM-U1"></label>
        <label>Plant Name *<input name="name" required maxlength="120" placeholder="Satyam Metals Unit-1"></label>
        <label>Location<input name="location" maxlength="120" placeholder="Veraval - Shapar, Rajkot"></label>
        <label>GSTIN<input name="gstin" maxlength="30"></label>
        <label>PAN<input name="pan" maxlength="20"></label>
        <label>Ownership<select name="is_external_jobworker"><option value="0">Own Unit</option><option value="1">External Jobworker / Vendor</option></select></label>
        <label class="wide">Address<textarea name="address" rows="2" maxlength="255"></textarea></label>
        <div class="wide actions"><button type="submit">Save Plant</button></div>
    </form>
</section>

<section class="box register">
    <div class="bar">
        <h2>@include('plant-icon',['icon'=>'Foundry']) Plant Master</h2>
        <form class="search" method="get">
            <input type="search" name="q" value="{{ $q }}" placeholder="Code or plant name">
            <button aria-label="Search plants">@include('plant-icon',['icon'=>'search'])</button>
        </form>
    </div>
    <div class="row labels" style="grid-template-columns:1.5fr 1fr .8fr .7fr 130px">
        <span>Plant</span><span>Location</span><span>Depts</span><span>Status</span><span>Actions</span>
    </div>
    @forelse($plants as $plant)
    <div class="row" style="grid-template-columns:1.5fr 1fr .8fr .7fr 130px">
        <div class="row-title">@include('plant-icon',['icon'=>'Foundry'])<div class="identity"><span>{{ $plant->name }}</span><small>{{ $plant->code }} &middot; {{ $plant->is_external_jobworker ? 'External' : 'Own Unit' }}</small></div></div>
        <span>{{ $plant->location ?: '-' }}</span>
        <span>{{ $plant->departments_count }}</span>
        <mark class="{{ $plant->is_active ? 'Approved' : 'Rejected' }}">{{ $plant->is_active ? 'Active' : 'Inactive' }}</mark>
        <div class="actions">
            <form method="post" action="{{ route('erp.plants.toggle', $plant) }}">@csrf @method('PATCH')
                <button class="outline" type="submit">{{ $plant->is_active ? 'Deactivate' : 'Activate' }}</button>
            </form>
        </div>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Foundry'])No plants found.</p>
    @endforelse
</section>
@endsection
