@extends('layouts.erp')
@section('title', 'Roles & Permissions')
@section('breadcrumb', 'Roles & Permissions')

@section('content')
<div class="heading">
    <h1>@include('plant-icon',['icon'=>'Team'])<span><small>Administration</small>Roles &amp; Permissions<strong>Fine-grained module and action access matrix</strong></span></h1>
    <div class="actions">
        <a class="primary" href="{{ route('erp.settings.index') }}">System Settings &rarr;</a>
        <a class="outline" href="{{ route('erp.dashboard') }}">Overview</a>
    </div>
</div>

<section class="box record-panel" style="margin-bottom:18px">
    <h2>@include('plant-icon',['icon'=>'Edit'])Create Custom Role</h2>
    <form method="post" action="{{ route('erp.roles.store') }}" class="sheet">
        @csrf
        <label>Role Name *<input name="name" required maxlength="100" placeholder="QC Inspector"></label>
        <label>Description<input name="description" maxlength="255" placeholder="First piece, in-process &amp; PDI"></label>
        <div class="wide actions"><button type="submit">Create Role</button></div>
    </form>
</section>

@foreach($roles as $role)
<section class="box record-panel" style="margin-bottom:18px">
    <div class="bar" style="padding:0 0 14px">
        <h2>@include('plant-icon',['icon'=>'Team']) {{ $role->name }} <small style="font-weight:500;color:#66788a;margin-left:8px">{{ $role->description }}</small></h2>
        @if($role->is_system)<mark class="Open">System Role</mark>@endif
    </div>
    <form method="post" action="{{ route('erp.roles.permissions', $role) }}" class="sheet">
        @csrf @method('PUT')
        @foreach($permissions as $module => $perms)
        <div class="wide" style="border-bottom:1px solid #e6ecf2;padding-bottom:10px">
            <strong style="display:block;margin-bottom:8px;color:#0f2537">{{ $module }}</strong>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:8px">
                @foreach($perms as $perm)
                <label style="flex-direction:row;align-items:center;gap:8px;font-weight:500">
                    <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" style="width:auto;min-height:auto" @checked($role->permissions->contains('id', $perm->id))>
                    <span>{{ $perm->label }} <small style="color:#6d7f91">({{ $perm->key }})</small></span>
                </label>
                @endforeach
            </div>
        </div>
        @endforeach
        <div class="wide actions"><button type="submit">Save Permissions</button></div>
    </form>
</section>
@endforeach
@endsection
