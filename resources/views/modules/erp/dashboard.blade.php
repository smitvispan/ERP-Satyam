@extends('layouts.erp')
@section('title', 'Enterprise Foundation')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="heading">
    <h1>@include('plant-icon',['icon'=>'Overview'])<span><small>Administration &middot; Phase 1</small>Enterprise Foundation<strong>Multi-plant structure, departments, RBAC roles &amp; audit trail</strong></span></h1>
    <div class="actions">
        <a class="primary" href="{{ route('erp.plants.index') }}">Manage Plants</a>
        <a class="outline" href="/export?area=Overview&format=zip">Export All (ZIP)</a>
    </div>
</div>

<div class="filters">
    <a href="{{ route('erp.plants.index') }}"><span>Active Plants</span><b>{{ number_format($stats['plants']) }}</b></a>
    <a href="{{ route('erp.departments.index') }}"><span>Departments</span><b>{{ number_format($stats['departments']) }}</b></a>
    <a href="/?area=Team"><span>Active Users</span><b>{{ number_format($stats['users']) }}</b></a>
    <a href="{{ route('erp.roles.index') }}"><span>ERP Roles</span><b>{{ number_format($stats['roles']) }}</b></a>
    <a href="{{ route('erp.audit.index') }}"><span>Audit Events</span><b>{{ number_format($stats['audit_logs']) }}</b></a>
</div>

<section class="box register" style="margin-bottom:18px">
    <div class="bar">
        <h2>@include('plant-icon',['icon'=>'Foundry']) Configured Plants</h2>
        <a class="outline" href="{{ route('erp.plants.index') }}">Open Plant Master &rarr;</a>
    </div>
    <div class="row labels" style="grid-template-columns:1.4fr 1fr .8fr .7fr .8fr">
        <span>Plant</span><span>Location</span><span>Ownership</span><span>Depts</span><span>Status</span>
    </div>
    @forelse($plants as $plant)
    <div class="row" style="grid-template-columns:1.4fr 1fr .8fr .7fr .8fr">
        <div class="row-title">@include('plant-icon',['icon'=>'Foundry'])<div class="identity"><a href="{{ route('erp.plants.index') }}">{{ $plant->name }}</a><small>{{ $plant->code }}</small></div></div>
        <span>{{ $plant->location ?: '-' }}</span>
        <span>{{ $plant->is_external_jobworker ? 'External Jobworker' : 'Own Unit' }}</span>
        <span>{{ $plant->departments_count }}</span>
        <mark class="{{ $plant->is_active ? 'Approved' : 'Rejected' }}">{{ $plant->is_active ? 'Active' : 'Inactive' }}</mark>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Foundry'])No plants configured yet.</p>
    @endforelse
</section>

<section class="box register">
    <div class="bar">
        <h2>@include('plant-icon',['icon'=>'Quality']) Recent Audit Trail</h2>
        <a class="outline" href="{{ route('erp.audit.index') }}">Full Audit Log &rarr;</a>
    </div>
    <div class="row labels" style="grid-template-columns:1.2fr 1fr 1fr 1fr">
        <span>Module</span><span>User</span><span>Time</span><span>Action</span>
    </div>
    @forelse($recentLogs as $log)
    <div class="row" style="grid-template-columns:1.2fr 1fr 1fr 1fr">
        <div class="row-title">@include('plant-icon',['icon'=>'Quality'])<div class="identity"><span>{{ $log->module }}</span><small>Record #{{ $log->record_id ?? '-' }}</small></div></div>
        <span>{{ $log->user?->name ?? 'System' }}</span>
        <small>{{ $log->created_at?->format('d M Y H:i') }}</small>
        <mark class="Open">{{ $log->action }}</mark>
    </div>
    @empty
    <p class="empty">@include('plant-icon',['icon'=>'Quality'])No audit events recorded yet.</p>
    @endforelse
</section>
@endsection
