@extends('layouts.erp')
@section('title', 'Settings')
@section('breadcrumb', 'Settings')

@section('content')
<div class="heading">
    <h1>@include('plant-icon',['icon'=>'Maintenance'])<span><small>Administration</small>Settings<strong>Company profile, planning multiplier, financial year &amp; HR cutoffs</strong></span></h1>
    <a class="outline" href="{{ route('erp.roles.index') }}">&larr; Roles &amp; Permissions</a>
</div>

<section class="box record-panel">
    <h2>@include('plant-icon',['icon'=>'Edit'])System Configuration</h2>
    <form method="post" action="{{ route('erp.settings.save') }}" class="sheet">
        @csrf
        @foreach($settings as $setting)
        <label>{{ $setting->key }} ({{ $setting->group }})
            <input name="settings[{{ $setting->key }}]" value="{{ $setting->value }}">
        </label>
        @endforeach
        <div class="wide actions"><button type="submit">Save Settings</button></div>
    </form>
</section>
@endsection
