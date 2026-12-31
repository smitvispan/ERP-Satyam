@extends('layouts.erp')
@section('title', 'Audit Logs')
@section('breadcrumb', 'Audit Logs')

@section('content')
<div class="heading">
    <h1>@include('plant-icon',['icon'=>'Quality'])<span><small>Enterprise Setup</small>Audit Logs<strong>Immutable record of system and permission changes</strong></span></h1>
    <a class="outline" href="{{ route('erp.dashboard') }}">&larr; Back to Dashboard</a>
</div>

<section class="box register">
    <div class="bar">
        <h2>@include('plant-icon',['icon'=>'Quality']) Activity Log</h2>
        <form class="search" method="get">
            <select name="module" onchange="this.form.submit()">
                <option value="">All Modules</option>
                @foreach($modules as $m)
                    <option value="{{ $m }}" @selected($module === $m)>{{ $m }}</option>
                @endforeach
            </select>
            <input type="search" name="action" value="{{ $action }}" placeholder="Action...">
            <button aria-label="Filter logs">@include('plant-icon',['icon'=>'search'])</button>
        </form>
    </div>
    <div class="row labels" style="grid-template-columns:1fr 1fr 1fr 1.6fr .8fr">
        <span>Module</span><span>User</span><span>Time &amp; IP</span><span>Details</span><span>Action</span>
    </div>
    @forelse($logs as $log)
    <div class="row" style="grid-template-columns:1fr 1fr 1fr 1.6fr .8fr">
        <div class="row-title">@include('plant-icon',['icon'=>'Quality'])<div class="identity"><span>{{ $log->module }}</span><small>Record #{{ $log->record_id ?? '-' }}</small></div></div>
        <span>{{ $log->user?->name ?? 'System' }}</span>
        <small>{{ $log->created_at?->format('d-m-Y H:i:s') }}<br>{{ $log->ip_address }}</small>
        <small style="overflow-wrap:anywhere">{{ json_encode($log->new_values) }}</small>
        <mark class="Open">{{ $log->action }}</mark>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Quality'])No audit logs found.</p>
    @endforelse
    @if($logs->hasPages())
    <div class="bar">@if($logs->previousPageUrl())<a href="{{ $logs->previousPageUrl() }}">&larr; Previous</a>@endif @if($logs->nextPageUrl())<a href="{{ $logs->nextPageUrl() }}">Next &rarr;</a>@endif</div>
    @endif
</section>
@endsection
