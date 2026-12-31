<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Satyam Metals') | Satyam Metals</title>
<style>{!! file_get_contents(public_path('plant.css')) !!} {!! file_get_contents(public_path('modules.css')) !!}</style>
</head>
<body>
@php $u = auth()->user(); @endphp
<aside id="rail">
<a class="brand" href="/"><div>@include('satyam')</div><span>Satyam Metals<small>Plant ERP</small></span></a>
<button class="close-nav" aria-label="Close navigation" onclick="menu(false)">&times;</button>
<label class="finder">@include('plant-icon',['icon'=>'search'])<input id="module-filter" type="search" placeholder="Find module" aria-label="Find module" autocomplete="off"><kbd>/</kbd></label>
<nav aria-label="Modules">
<p id="no-modules" hidden>No matching modules</p>
@include('partials.sidebar')
</nav>
</aside>
<button id="shade" aria-label="Close navigation" tabindex="-1"></button>
<main>
<header>
<button id="toggle" aria-controls="rail" aria-label="Toggle navigation" aria-expanded="false">@include('plant-icon',['icon'=>'menu'])</button>
<div class="crumb"><a href="/">Plant ERP</a> <span>/</span> @yield('breadcrumb', 'ERP')</div>
<time>@include('plant-icon',['icon'=>'Leave']){{ now()->format('D, d M Y') }}</time>
@php $hasPhoto = Illuminate\Support\Facades\Storage::disk('local')->exists($u->photoPath()); @endphp
<a href="{{ route('profile.edit') }}" class="profile" title="Edit Profile" aria-label="Edit Profile">
<b>@if($hasPhoto)<img src="{{ route('profile.photo') }}" alt="">@else{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}@endif</b>
<div>{{ $u->name }}<small>{{ $u->role }}</small></div>
@include('plant-icon',['icon'=>'Edit'])
</a>
<form action="/exit" method="post">@csrf<button title="Sign out" aria-label="Sign out" class="outline">@include('plant-icon',['icon'=>'exit'])<span>Sign out</span></button></form>
</header>
<div class="workspace">
@if($errors->any() || session('ok'))
<div class="feedback {{ $errors->any() ? 'failed' : '' }}" role="{{ $errors->any() ? 'alert' : 'status' }}">
    <b aria-hidden="true">{{ $errors->any() ? '!' : '' }}@unless($errors->any())&#10003;@endunless</b>
    <span>{{ $errors->first() ?: session('ok') }}</span>
    <button type="button" aria-label="Dismiss message" onclick="this.parentElement.remove()">&times;</button>
</div>
@endif
<div class="module" style="--accent:#5bc4ff">
@yield('content')
</div>
</div>
</main>
<script>
const toggle=document.querySelector('#toggle'), rail=document.querySelector('#rail');
const mobile=matchMedia('(max-width:1060px)');
const finder=document.querySelector('#module-filter');
const links=[...rail.querySelectorAll('nav a')];
function filterModules(){
    const query=finder.value.trim().toLowerCase();
    links.forEach(link=>link.hidden=!link.textContent.toLowerCase().includes(query));
    rail.querySelectorAll('nav h3').forEach(title=>title.hidden=!!query);
    document.querySelector('#no-modules').hidden=links.some(link=>!link.hidden);
}
finder.addEventListener('input',filterModules);
finder.addEventListener('keydown',event=>{ if(event.key==='Enter') links.find(link=>!link.hidden)?.click(); });
function menu(open){
    document.body.classList.toggle('show',open);
    toggle.setAttribute('aria-expanded',String(open));
    document.querySelector('main').inert=open;
    if(open) rail.querySelector('.close-nav').focus(); else toggle.focus();
}
function compact(value){
    document.body.classList.toggle('compact',value);
    toggle.setAttribute('aria-expanded',String(!value));
    finder.value='';
    filterModules();
}
function syncNav(){
    document.body.classList.remove('show','compact');
    document.querySelector('main').inert=false;
    toggle.setAttribute('aria-expanded','false');
    if(!mobile.matches) compact(localStorage.getItem('plant.nav')==='compact');
}
mobile.addEventListener('change',syncNav);
syncNav();
toggle.onclick=()=>{
    if(mobile.matches) return menu(true);
    const value=!document.body.classList.contains('compact');
    compact(value);
    localStorage.setItem('plant.nav',value?'compact':'full');
};
document.querySelector('#shade').onclick=()=>menu(false);
document.addEventListener('keydown',event=>{
    if(event.key==='Escape'){
        finder.value='';
        filterModules();
        if(document.body.classList.contains('show')) menu(false);
        else if(document.activeElement===finder) toggle.focus();
    }
    if(event.key==='/'&&!event.ctrlKey&&!event.metaKey&&!event.altKey&&!event.target.closest('input,textarea,select,[contenteditable]')){
        event.preventDefault();
        if(mobile.matches) menu(true); else compact(false);
        finder.focus();
    }
});
rail.querySelector('[aria-current]')?.scrollIntoView({block:'nearest'});
</script>
{{-- @include('partials.voice-input') --}}
</body></html>
