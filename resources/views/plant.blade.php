<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{$area}} | Satyam Metals</title>
<style>{!! file_get_contents(public_path('plant.css')) !!}@if($area==='Overview') {!! file_get_contents(public_path('overview.css')) !!} @elseif($mode!=='profile') {!! file_get_contents(public_path('modules.css')) !!} @endif</style></head>
<body>
@php
$base='/?area='.urlencode($area);
$team=$area==='Team';
$editing=$mode==='edit';
$link=$base.'&id='.($record->id??'');
$home=$area==='Overview';
$groups=[
'Workspace'=>['Overview'],
'Master data'=>['Customers','Products','Suppliers'],
'Commercial'=>['Orders','Invoices','Purchases','Receipts'],
'Inventory'=>['Stock In','Stock Out'],
'Production'=>['Production Plans','Foundry','Machining','Quality','Maintenance'],
'Fulfilment'=>['Dispatch','Returns','Complaints'],
'Administration'=>['Accounts','Leave','Team']];
@endphp
<aside id="rail">
<a class="brand" href="/"><div>@include('satyam')</div><span>Satyam Metals<small>Plant ERP</small></span></a>
<button class="close-nav" aria-label="Close navigation" onclick="menu(false)">&times;</button><label class="finder">@include('plant-icon',['icon'=>'search'])<input id="module-filter" type="search" placeholder="Find module" aria-label="Find module" autocomplete="off"><kbd>/</kbd></label>
<nav aria-label="Modules"><p id="no-modules" hidden>No matching modules</p>
@include('partials.sidebar')
</nav>
</aside>
<button id="shade" aria-label="Close navigation" tabindex="-1"></button>
<main>
<header>
<button id="toggle" aria-controls="rail" aria-label="Toggle navigation" aria-expanded="false">@include('plant-icon',['icon'=>'menu'])</button>
<div class="crumb"><a href="/">Plant ERP</a> <span>/</span> {{$area}}</div>
<time>@include('plant-icon',['icon'=>'Leave']){{now()->format('D, d M Y')}}</time>
@include('workspace-tools')
@php
$hasPhoto=Illuminate\Support\Facades\Storage::disk('local')->exists($u->photoPath());
@endphp
<a href="{{route('profile.edit')}}" class="profile" title="Edit Profile" aria-label="Edit Profile">
<b>@if($hasPhoto)<img src="{{route('profile.photo')}}" alt="">@else{{mb_strtoupper(mb_substr($u->name,0,1))}}@endif</b>
<div>{{$u->name}}<small>{{$u->role}}</small></div>
@include('plant-icon',['icon'=>'Edit'])
</a>
<form action="/exit" method="post">@csrf<button title="Sign out" aria-label="Sign out" class="outline">@include('plant-icon',['icon'=>'exit'])<span>Sign out</span></button></form>
</header>
<div class="workspace">
@if($errors->any() || session('ok'))
<div class="feedback {{ $errors->any() ? 'failed' : '' }}" role="{{ $errors->any() ? 'alert' : 'status' }}">
    <b aria-hidden="true">{{ $errors->any() ? '!' : '' }}@unless($errors->any())&#10003;@endunless</b>
    <span>{{ $errors->first() ?: session('ok') }}</span>
    <button type="button" aria-label="Dismiss message">&times;</button>
</div>
<script>
{
    const message = document.currentScript.previousElementSibling;
    const dismiss = () => message.remove();
    message.querySelector('button').addEventListener('click', dismiss);
    if (message.getAttribute('role') === 'status') {
        let timer;
        const schedule = () => {
            clearTimeout(timer);
            if (!message.matches(':hover, :focus-within')) timer = setTimeout(dismiss, 5000);
        };
        message.addEventListener('mouseenter', () => clearTimeout(timer));
        message.addEventListener('focusin', () => clearTimeout(timer));
        message.addEventListener('mouseleave', schedule);
        message.addEventListener('focusout', () => setTimeout(schedule));
        schedule();
    }
    window.addEventListener('pagehide', dismiss, {once:true});
}
</script>
@endif
@if($mode==='profile')
@include('profile')
@else
@if(!$home)
@php

[$noun,$caption,$accent] = $design;
$quantityLabel = match($area){
    'Accounts'=>'INR','Leave'=>'Days','Customers','Suppliers','Complaints','Maintenance'=>null,default=>'Qty'
};
$columns = array_slice($design,3);
@endphp
<div class="module {{$mode==='list'?'product-catalog':''}}" style="--accent:{{$accent}}">
<div class="heading">
<h1>@include('plant-icon',['icon'=>$area])<span><small>{{collect($groups)->search(fn($list)=>in_array($area,$list,true))}} &middot; {{\App\Services\RegisterExport::smrCode($area)}}</small>{{$area}}<strong>{{$caption}}</strong></span></h1>
@if($mode!=='list')
<a class="outline" href="{{$base}}">&larr; Back to {{$area}}</a>
@else
<div class="actions">
@if($u->permits($area,'add'))
<a class="primary" href="{{$base}}&mode=new">+ {{$team?'Add user':($area==='Leave'?'Request leave':'New '.strtolower($noun))}}</a>
@endif
</div>
@endif
</div>
@endif
@if($mode==='list')
@if($home)
@if($u->role==='Employee')
<section class="press">
    <img src="/forge-floor.png" alt="Forging press">
    <div class="titleblock"><small>Satyam Metals</small><h1>My <em>workspace</em></h1>
    <p>{{count($menu)>1?'Your assigned modules':'No modules assigned. Contact your administrator.'}}</p></div>
</section>
@if(count($menu)>1)
@include('partials.shift-intel')
<section class="monitor quick" style="margin:16px 0">
    <h2>Quick access</h2>
    <div class="shortcuts">
    @foreach(array_slice($menu,1) as $assigned)
        <a href="/?area={{urlencode($assigned)}}">@include('plant-icon',['icon'=>$assigned]){{$assigned}}</a>
    @endforeach
    </div>
</section>
@endif
@else
@include('plant-overview')
@endif
@endif
@if($mode==='list')
@php
$catalog=!$home && !$team;
$papers=array_filter(config('paper'),fn($item)=>$item[0]===$area || ($home && $u->role==='Admin'));
@endphp
@if(!$home)
<section class="catalog-tools" aria-label="{{$area}} reports">
<strong>@include('plant-icon',['icon'=>'Receipts']) Reports</strong>
@endif
@if($u->role==='Admin')
@php
$books=match($area){
    'Customers','Orders'=>'601',
    'Suppliers','Purchases','Receipts'=>'594,602',
    'Stock In','Stock Out'=>'594,598,602',
    'Products','Foundry','Machining','Production Plans','Dispatch'=>'603,595',
    'Quality','Complaints','Returns'=>'595,604',
    'Maintenance'=>'596,605',
    'Leave','Team'=>'600',
    default=>'599',
};
@endphp
<a class="outline" href="{{route('sources.index',['books'=>$books])}}">{{$catalog?'Excel forms':'Source reports - Excel forms'}}</a>
@endif
@if($papers)
<form method="get" action="{{route('login',[],false)}}" target="_blank" style="display:flex;align-items:center;flex-wrap:wrap;gap:10px;margin:14px 0">
<input type="hidden" name="area" value="{{$area}}">
@foreach(['q','status'] as $filter)
@if(is_string(request($filter)) && request($filter)!=='')<input type="hidden" name="{{$filter}}" value="{{request($filter)}}">@endif
@endforeach
<label for="paper">{{$catalog?'Print format':'Hard copy reports'}}</label>
<select style="width:auto;max-width:100%;min-width:0" id="paper" name="paper" required>
@foreach($papers as $number=>$format)<option value="{{$number}}">{{$number}} - {{$format[1]}}</option>@endforeach
</select>
@if(!$home)<label><input style="width:auto;height:auto" type="checkbox" name="blank" value="1"> Blank form</label>@endif
<button type="submit">{{$home?'Open blank form':'Print / Save PDF'}}</button>
</form>
@endif
@if(!$home)
<a class="outline guide-download" href="/Satyam-ERP-Guide-Gujarati.pdf" download>Gujarati guide &darr;</a>
</section>
@endif
@endif
@if(!$home && !$team)
<div class="filters">
@foreach(array_merge(['All'], $area==='Leave'?['Pending','Approved','Rejected']:['Open','Closed']) as $state)
<a href="{{$base}}&status={{$state==='All'?'':$state}}&q={{urlencode((string)request('q'))}}#register" @if(($status??'All')===$state) aria-current="true" @endif>
<span>@if($catalog)@include('plant-icon',['icon'=>match($state){'All'=>$area,'Closed','Approved'=>'Closed','Pending'=>'Pending',default=>'Stock In'}])@endif{{$state}}</span><b>{{$state==='All'?$counts->sum():($counts[$state]??0)}}</b></a>
@endforeach
</div>
@endif
<section class="box register" id="register">
<div class="bar">
<h2>@if($home) @include('plant-icon',['icon'=>'menu']) @endif {{$home?'Recent activity':($team?'Team members':$noun.' register')}}</h2>
@if(!$catalog)
<a class="outline" href="{{request()->fullUrlWithQuery(['export'=>'csv'])}}">Export CSV</a>
@endif
@if(!$team)
<form class="search" action="/#register"><input type="hidden" name="area" value="{{$area}}">

@if(!$home && $status)<input type="hidden" name="status" value="{{$status}}">@endif
<input type="search" name="q" aria-label="Search records" value="{{request('q')}}" placeholder="{{$area==='Products'?'Search part, reference or drawing':'Reference, name or item'}}">
@if($home)
<select aria-label="Module" name="module" onchange="this.form.requestSubmit()">
<option value="">All modules</option>
@foreach(array_diff($menu,['Overview','Team']) as $option)
<option @selected($module===$option)>{{$option}}</option>
@endforeach
</select>
<select aria-label="Status" name="status" onchange="this.form.requestSubmit()">
<option value="">All statuses</option>
@foreach($u->role==='Employee' ? $counts->keys() : ['Open','Closed','Pending','Approved','Rejected'] as $option)
<option @selected($status===$option)>{{$option}}</option>
@endforeach
</select>
@endif
<button aria-label="Search records">@include('plant-icon',['icon'=>'search'])</button>
@php
$exportParams = http_build_query(array_filter([
    'area' => $area,
    'status' => $status ?? null,
    'module' => $module ?? null,
    'q' => request('q'),
], fn ($v) => $v !== null && $v !== ''));
@endphp
@if($catalog)
<div class="catalog-export" role="group" aria-label="Export {{$area}} register">
<span>Export</span>
<a class="outline" href="{{request()->fullUrlWithQuery(['export'=>'csv'])}}" aria-label="Export CSV">CSV</a>
<a class="outline" href="/export?{{$exportParams}}&format=excel" aria-label="Export Excel">Excel</a>
<a class="outline" href="/export?{{$exportParams}}&format=pdf" aria-label="Export PDF">PDF</a>
</div>
@else
<a class="outline" href="/export?{{$exportParams}}&format=excel" title="Export Excel">Export Excel</a>
<a class="outline" href="/export?{{$exportParams}}&format=pdf" title="Export PDF">Export PDF</a>
@endif
@if($home)
<a class="outline" href="/export?area=Overview&format=zip" title="Export all permitted data as ZIP">Export All (ZIP)</a>
<a class="outline" href="/export?area=Overview&format=pdf">All registers PDF</a>
<a class="outline" href="/Satyam-ERP-Guide-Gujarati.pdf" download>Gujarati guide</a>
@endif
</form>
@endif
</div>
@if($module||$status||request('q'))<a class="clear" href="{{$base}}#register">Clear filters &middot; {{$module}} {{$status}} {{request('q')}} &times;</a>@endif
@php
$secondaryName = match($area){
    'Products'=>'Unit','Customers','Suppliers'=>'Contact person','Orders','Dispatch','Complaints','Returns'=>'Customer',
    'Purchases','Receipts'=>'Supplier','Stock In','Stock Out'=>'Location','Foundry'=>'Grade','Machining'=>'Machine',
    'Maintenance'=>'Technician','Quality'=>'Inspector','Accounts'=>'Ledger','Leave'=>'Through',default=>'Module'
};
@endphp
<div class="row labels">@if(!$home && !$team)
<span>{{config('registers')[$area][0]}}</span>
@foreach($columns as $column)<span>{{$column}}</span>@endforeach
<span>{{$quantityLabel??'Created'}}</span>
@else
<span>{{$team?'User':'Record'}}</span><span>{{$team?'Work email':$secondaryName}}</span><span>Created</span>@endif<span>{{$team?'Role':'Status'}}</span><span>Actions</span></div>
@forelse($team?App\Models\User::orderBy('name')->get():$rows as $e)
@php
$url='/?area='.urlencode($team?'Team':$e->area).'&id='.$e->id;

$name=$team?$e->name:$e->title;
@endphp
<div class="row">
<div class="row-title">@include('plant-icon',['icon'=>$team?'Team':$e->area])<div class="identity"><a href="{{$url}}&mode=view">{{$name}}</a>@if(!$team)<small>{{$e->ref}}</small>@if(!$home && $quantityLabel)<small>Created {{date('d M Y',strtotime($e->created_at))}}</small>@endif
@endif</div>
</div>
@if(!$home && !$team)
@php
$values=json_decode($e->details??'{}',true);
@endphp
@foreach($columns as $column)
<span data-label="{{$column}}">{{match($column){
    'Employee'=>$e->name,'Until'=>$e->until,
    default=>$values[str_replace(' ','_',strtolower($column))]??'-'
} }}</span>
@endforeach
<span data-label="{{$quantityLabel??'Created'}}">{{$quantityLabel?number_format($e->qty):date('d M Y',strtotime($e->created_at))}}
@foreach($progressTargets??[] as $targetArea)
@php
$actual=(int)(($progressRows[$e->id]??collect())->firstWhere('area',$targetArea)->completed??0);
@endphp
<small class="linked-amount">{{$targetArea}} {{number_format($actual)}}</small>
@if(in_array($targetArea,['Dispatch','Receipts','Foundry','Stock In','Stock Out'],true))
<progress class="linked-progress" aria-label="{{$targetArea}} quantity" value="{{min($actual,$e->qty)}}" max="{{max(1,$e->qty)}}"></progress>
<small class="linked-amount">Balance {{number_format($e->qty-$actual)}}</small>
@endif
@endforeach
</span>
@else
<span>{{$team?$e->email:match($secondaryName){'Module'=>$e->area,'Through'=>$e->until,default=>(json_decode($e->details??'{}',true)[strtolower(str_replace(' ','_',$secondaryName))]??'-')} }}</span>
<small>{{$e->created_at?date('d M Y',strtotime($e->created_at)):'-'}}</small>
@endif
<mark class="{{$team?'':$e->status}}">{{$team?$e->role.($e->is_active?'':' (Inactive)'):$e->status}}</mark>
<div class="actions">
@if(!$team && $e->area==='Invoices')
<a title="Download PDF" aria-label="Download PDF {{$name}}" class="View" href="/entry/{{$e->id}}/pdf">@include('plant-icon',['icon'=>'Invoices'])<span>PDF</span></a>
@endif
@foreach(['View','Edit','Delete'] as $action)
@if($action==='View'||($team ? ($action!=='Delete'||$e->id!==$u->id) : $u->canChangeEntry($e,strtolower($action))))
<a title="{{$action}}" aria-label="{{$action}} {{$name}}" class="{{$action}}" href="{{$url}}&mode={{strtolower($action)}}">@include('plant-icon',['icon'=>$action])<span>{{$action}}</span></a>
@endif
@endforeach
</div></div>
@empty<p class="empty">@include('plant-icon',['icon'=>$home?'Overview':$area]){{request('q')||$status?'No records match these filters.':'No entries yet.'}}</p>@endforelse
@if(!$team&&($rows->previousPageUrl()||$rows->nextPageUrl()))
<div class="bar">@if($rows->previousPageUrl())<a href="{{$rows->previousPageUrl()}}#register">&larr; Previous</a>@endif @if($rows->nextPageUrl())<a href="{{$rows->nextPageUrl()}}#register">Next &rarr;</a>@endif</div>
@endif
</section>
@if($home) @include('issue',['member'=>$u]) @endif
@else

@php
$prefix=strtolower(str_replace(' ','-',$area));
$target=$team?'/team'.($record?'/'.$record->id:''):($record?route($prefix.'.change',$record->id):route($prefix.'.store'));
$fields=config('registers')[$area]??[];
$details=json_decode($record->details??'{}',true);
$leave=$area==='Leave';
@endphp
<section class="box record-panel">
@if($editing||$mode==='new')
<h2>@include('plant-icon',['icon'=>'Edit']){{$editing?'Edit':'New'}} {{strtolower($noun)}}</h2>
@php
$example=config('entry_examples')[$area]??null;
@endphp
@if($example)
<details class="entry-help">
<summary>Data entry example &middot; <span lang="gu">{{$example['name']}}</span></summary>
<p lang="gu">{{$example['help']}}</p>
<dl>@foreach($example['fields'] as $label=>$sample)<div><dt>{{$label}}</dt><dd>{{$sample}}</dd></div>@endforeach</dl>
<a href="/Satyam-ERP-Guide-Gujarati.pdf" download>Download all examples (Gujarati PDF)</a>
</details>
@endif
<form method="post" action="{{$target}}" class="sheet">@csrf
@if($editing) @method('PUT') @endif
@if($team)
<label>Full name<input name="name" required maxlength="80" value="{{old('name',$record->name??'')}}"></label>
<label>Work email<input type="email" name="email" required value="{{old('email',$record->email??'')}}"></label>
<label>Role<select name="role">@foreach(array_reverse($roles) as $role)<option @selected(old('role',$record->role??'')===$role)>{{$role}}</option>@endforeach</select></label>
<label>Password {{$editing?'(leave blank to keep current)':''}}<input type="password" autocomplete="new-password" name="password" minlength="10" maxlength="72" @required(!$editing)></label>
<label>Plant<select name="plant_id" id="team-plant"><option value="">Unassigned</option>
@foreach($plants as $plant)
<option value="{{$plant->id}}" @selected(old('plant_id',$record->plant_id??null)==$plant->id)>{{$plant->name}}</option>
@endforeach
</select></label>
<label>Department<select name="department_id" id="team-department"><option value="">Unassigned</option>
@foreach($departments as $department)
<option data-plant="{{$department->plant_id}}" value="{{$department->id}}" @selected(old('department_id',$record->department_id??null)==$department->id)>{{$department->name}}</option>
@endforeach
</select></label>
<label>Account status<select name="is_active" @disabled($record?->is($u))><option value="1">Active</option><option value="0" @selected(!old('is_active',$record->is_active??true))>Inactive</option></select></label>
<script>
{
 const plant=document.querySelector('#team-plant'),dept=document.querySelector('#team-department');
 function syncDepartment(){
 for(const item of dept.querySelectorAll('[data-plant]')){
 item.hidden=item.disabled=item.dataset.plant!==plant.value;
 if(item.disabled&&item.selected)dept.value='';
 }
 }
 plant.onchange=syncDepartment;
 syncDepartment();
}
</script>
@include('employee-rights')
@else
<input type="hidden" name="area" value="{{$area}}">
@if(!$leave)
<label>{{$noun}} reference
<input name="ref" autocomplete="off" @required($editing) maxlength="60" value="{{old('ref',$record->ref??$suggestedRef??'')}}">
@if(!$editing)
<small>Auto-numbered &middot; Type to override</small>
@endif
</label>
@if(!$editing)
<input type="hidden" name="suggested_ref" value="{{old('suggested_ref',$suggestedRef)}}">
@endif
@endif
<label>{{$leave?'From':'Date'}}<input type="date" required name="day" value="{{old('day',$record->day??now()->toDateString())}}"></label>
@if($area==='Invoices')
@include('invoice-fields')
@elseif($leave)
<label>Through<input type="date" required name="until" value="{{old('until',$record->until??'')}}"></label>
<label>Leave type<select name="title">@foreach(['Casual','Sick','Privilege','Unpaid'] as $type)<option @selected(old('title',$record->title??'')===$type)>{{$type}}</option>@endforeach</select></label>
@else
@if($area==='Orders')
@include('order-fields')
@else
@if(isset($dispatchParts))
@include('partials.dispatch-part')
@else
@if(isset($stockParts))
<datalist id="part-codes">@foreach($stockParts as $part)<option value="{{$part->ref}}">{{$part->title}}</option>@endforeach</datalist>
@endif
<label @if($area==='Customers') class="customer-name" @endif>{{$fields[0]}}<input @if(isset($stockParts)) list="part-codes" @endif name="title" placeholder="e.g. {{$example['fields'][$fields[0]]??''}}" maxlength="140" required value="{{old('title',$record->title??($area==='Stock In' && isset($stockParts) && $stockParts->pluck('ref')->containsStrict(request('sku')) ? request('sku') : ''))}}"></label>
@endif
@endif
@if($quantityLabel!==null)
<label>{{$area==='Accounts'?'Amount (whole INR)':'Quantity'}}<input type="number" min="1" name="qty" required value="{{old('qty',$record->qty??1)}}"></label>
@endif
@endif
@include('flow-fields')
@unless($area==='Invoices')
<h3 class="wide section-label">@include('plant-icon',['icon'=>$area]) {{$caption}}</h3>
@foreach(array_slice($fields,1) as $field)
@continue($area==='Orders' && $field==='Customer')
@php
$key=str_replace(' ','_',strtolower($field));
@endphp
@if($area==='Products' && $field==='Unit')
<label>Unit<input name="unit" list="product-units" value="{{old('unit',$details['unit']??'')}}" placeholder="PCS, KG, MT..." maxlength="255">
<datalist id="product-units">@foreach(['PCS'=>'Pieces','KG'=>'Kilograms','MT'=>'Metric tonnes','NOS'=>'Numbers','SET'=>'Sets','MTR'=>'Metres','LTR'=>'Litres'] as $unit=>$meaning)<option value="{{$unit}}">{{$meaning}}</option>@endforeach</datalist>
<small>PCS for parts &middot; KG for material sold by weight</small></label>
@elseif(in_array($area,['Customers','Suppliers']) && $field==='Address')
<label class="wide">Address<textarea rows="2" maxlength="255" name="address" autocomplete="street-address">{{old('address',$details['address']??'')}}</textarea></label>
@else
<label>{{$field}}<input name="{{$key}}" placeholder="e.g. {{$example['fields'][$field]??''}}" type="{{match($field){'Email'=>'email','Phone'=>'tel','Due date','Implementation date','Effective date','Expected return'=>'date','Unit price'=>'number',default=>'text'} }}" @if($field==='Unit price') min="0" step="any" @endif value="{{old($key,$details[$key]??$leaveDefaults[$key]??'')}}"></label>
@endif
@endforeach
@endunless
<label class="wide">Notes<textarea rows="4" name="notes" maxlength="1500">{{old('notes',$record->notes??'')}}</textarea></label>
@endif
<div class="wide actions"><button>{{$editing?'Save changes':'Save'}}</button><a href="{{$base}}">Cancel</a></div>
</form>
@else
<h2>@include('plant-icon',['icon'=>$mode==='delete'?'Delete':'View']){{$mode==='delete'?'Confirm deletion':$noun.' details'}}</h2>
@php
$info=$team?['Name'=>$record->name,'Email'=>$record->email,'Role'=>$record->role,'Plant'=>$record->plant?->name,'Department'=>$record->department?->name,'Account status'=>$record->is_active?'Active':'Inactive','Last login'=>$record->last_login_at?->format('d M Y H:i')]:['Reference'=>$record->ref,$fields[0]=>$record->title,'Date'=>$record->day,'Status'=>$record->status,'Created by'=>$record->name,($leave?'Calendar days':($area==='Accounts'?'Amount (INR)':'Quantity'))=>$record->qty];
if ($quantityLabel===null) { unset($info['Quantity']); }
if($leave){
$info['Through']=$record->until;
$info['Decision by']=$details['decision_by']??null;
$info['Decision date']=$details['decision_at']??null;
$info['Remarks']=$details['decision_note']??null;
}
foreach(array_slice($fields,1) as $field)$info[$field]=$details[str_replace(' ','_',strtolower($field))]??null;
if ($area==='Orders' || ($area==='Dispatch' && $u->permits('Products'))) {
    foreach ($details['part']??[] as $key=>$value) {
        $info['Part '.str_replace('_',' ',$key)]=$value;
    }
    if (isset($details['line_total'])) { $info['Order total']=number_format($details['line_total'],2); }
}
if(!$team){$info['Notes']=$record->notes;} elseif($record->role==='Employee'){ $info['Employee access']=collect($record->employeeRights())->map(fn($actions,$name)=>$name.' - '.implode(', ',$actions))->implode(PHP_EOL) ?: 'No modules assigned'; }
@endphp
@if($area==='Invoices')
@include('invoice-paper')
@else
<div class="sheet facts">@foreach($info as $key=>$value)<div><small>{{$key}}</small><p>{{$value??'-'}}</p></div>@endforeach</div>
@endif
@if(isset($related)&&$related->isNotEmpty())
<h3>Linked records</h3>
@foreach($related as $item)
<a class="outline" href="/?area={{urlencode($item->area)}}&mode=view&id={{$item->id}}">{{$item->area}} / {{$item->ref}} &middot; {{$item->title}} ({{$item->qty}})</a>
@endforeach
@if(in_array($area,['Orders','Purchases','Production Plans'],true))
@php
$stage=match($area){'Orders'=>'Dispatch','Purchases'=>'Receipts',default=>'Foundry'};
$done=$related->where('area',$stage)->where('source_id',$record->id)->sum('qty');
@endphp
@if($u->permits($stage))
<p>{{$stage}} quantity &middot; {{$done}} / {{$record->qty}} &nbsp; Balance &middot; {{$record->qty-$done}}</p>
@endif
@endif
@endif
@if($mode==='delete')
<p class="notice">{{$team?'This user will lose access.':'This record will be removed from the register. Its reference will remain reserved.'}}</p>
<form class="actions" method="post" action="{{$target}}">@csrf @method('DELETE')<button class="danger">Confirm delete</button><a href="{{$base}}">Cancel</a></form>
@else
<div class="actions">
@if($area==='Invoices')
<button type="button" onclick="window.print()">Print / Save PDF</button>
@endif
@if(!$team)
<a class="outline" href="/entry/{{$record->id}}/pdf">Download PDF</a>
@if($u->role==='Admin')
@foreach(\App\Services\RegisterWorkbook::FORMS[$area]??[] as $target=>$label)
<a class="outline" href="{{route('sources.sheet', ['id'=>explode('/',$target)[0],'tab'=>explode('/',$target)[1],'entry'=>$record->id])}}">Excel - {{$label}}</a>
@endforeach
@endif
@foreach(config('paper') as $number=>$format)
@if($format[0]===$area)
<a class="outline" target="_blank" href="{{route('login',['area'=>$area,'paper'=>$number,'source'=>$record->id],false)}}">Print {{$number}} - {{$format[1]}}</a>
@endif
@endforeach
@endif
@unless($team)
<a href="{{route('documents.pdf',$record->id)}}">Download A4 PDF</a>
@endunless
@if($team||$u->canChangeEntry($record,'edit'))
<a href="{{$link}}&mode=edit">Edit</a>
@endif
@if($team ? $record->id!==$u->id : $u->canChangeEntry($record,'delete'))<a class="danger" href="{{$link}}&mode=delete">Delete</a>@endif
@if(!$team)
@if($area==='Complaints' && $record->status==='Closed')
@php
$capaDecision=json_decode($record->details??'{}',true);
@endphp
<p>CAPA closed - {{$capaDecision['decision_by']??''}} {{$capaDecision['decision_at']??''}} {{$capaDecision['decision_note']??''}}</p>
@endif
<form method="post" action="/state/{{$record->id}}">@csrf
@if($record->status==='Pending'&&$record->owner!=$u->id&&$u->role==='Admin')<label>Decision remarks<input name="decision_note" maxlength="255"></label> <button name="action" value="Approved">Approve</button> <button name="action" value="Rejected">Reject</button>
@elseif($record->status==='Open' && !\App\Services\DispatchStock::generated($record) && $u->permits($area,'close'))@if($area==='Complaints')<label>CAPA decision remarks<input name="decision_note" maxlength="255"></label>@endif
<button name="action" value="Closed">{{$area==='Complaints'?'Approve and close CAPA':'Close entry'}}</button>@endif
</form>@endif</div>
@if($team) @include('issue',['member'=>$record]) @endif @if(!$team)<h3>History</h3>@foreach($log[$record->id]??[] as $h)<p class="event"><b>{{$h->action}}</b> {{$h->name}} <small>{{$h->created_at}}</small></p>@endforeach @endif
@endif
@endif
</section>
@endif
@endif
@if(!$home && $mode!=='profile')</div>@endif
</div></main>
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
finder.addEventListener('keydown',event=>{
    if(event.key==='Enter') links.find(link=>!link.hidden)?.click();
});
function menu(open){
    document.body.classList.toggle('show',open);
    toggle.setAttribute('aria-expanded',String(open));
    document.querySelector('main').inert=open;
    if(open) rail.querySelector('.close-nav').focus();
    else toggle.focus();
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
