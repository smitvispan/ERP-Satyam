@extends('layouts.erp')
@section('title', 'Departments')
@section('breadcrumb', 'Departments')

@section('content')
<div class="heading">
    <h1>@include('plant-icon',['icon'=>'Machining'])<span><small>Administration</small>Departments<strong>Foundry, Machine Shop, QC, Planning, Stores, Maintenance &amp; HR</strong></span></h1>
    <div class="actions">
        <a class="outline" href="{{ route('erp.plants.index') }}">&larr; Plants</a>
    </div>
</div>

<section class="box record-panel" style="margin-bottom:18px">
    <h2>@include('plant-icon',['icon'=>'Edit'])Add Department</h2>
    <form method="post" action="{{ route('erp.departments.store') }}" class="sheet">
        @csrf
        <label>Plant *
            <select name="plant_id" required>
                @foreach($plants as $p)
                    <option value="{{ $p->id }}">{{ $p->code }} &mdash; {{ $p->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Department Code *<input name="code" required maxlength="30" placeholder="FDY"></label>
        <label>Department Name *<input name="name" required maxlength="120" placeholder="Foundry"></label>
        <div class="wide actions"><button type="submit">Save Department</button></div>
    </form>
</section>

<section class="box register">
    <div class="bar">
        <h2>@include('plant-icon',['icon'=>'Machining']) Department Register</h2>
        <form class="search" method="get">
            <select name="plant_id" onchange="this.form.submit()">
                <option value="">All Plants</option>
                @foreach($plants as $p)
                    <option value="{{ $p->id }}" @selected($plantId === $p->id)>{{ $p->code }} &mdash; {{ $p->name }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="row labels" style="grid-template-columns:1.4fr 1.4fr .8fr">
        <span>Department</span><span>Plant</span><span>Status</span>
    </div>
    @forelse($departments as $dept)
    <div class="row" style="grid-template-columns:1.4fr 1.4fr .8fr">
        <div class="row-title">@include('plant-icon',['icon'=>'Machining'])<div class="identity"><span>{{ $dept->name }}</span><small>{{ $dept->code }}</small></div></div>
        <span>{{ $dept->plant?->code }} &mdash; {{ $dept->plant?->name }}</span>
        <mark class="{{ $dept->is_active ? 'Approved' : 'Rejected' }}">{{ $dept->is_active ? 'Active' : 'Inactive' }}</mark>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Machining'])No departments found.</p>
    @endforelse
</section>
@endsection
