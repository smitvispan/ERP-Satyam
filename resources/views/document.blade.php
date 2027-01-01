<!doctype html><meta charset="utf-8">
<meta http-equiv="Content-Security-Policy" content="default-src 'none';style-src 'unsafe-inline'">
<style>
{!! file_get_contents(public_path('modules.css')) !!}
@page{size:A4;margin:10mm}
*{box-sizing:border-box}
body{margin:0;color:#102039;font:14px/1.6 Arial}
.paper-scroll{padding:0;background:white;overflow:visible}
.report{border:1px solid;padding:18px}
h1,h2{text-align:center;margin:0;border-bottom:1px solid;letter-spacing:3px}
dl{display:grid;grid-template-columns:30% 70%}
dt,dd{padding:10px;margin:0;border-bottom:1px solid #ccd2dd;white-space:pre-wrap;overflow-wrap:anywhere}
dt{font-weight:bold;background:#f2f4f7}
footer{margin-top:70px;display:flex;justify-content:space-between}
</style>
@if($record->area==='Invoices')
@include('invoice-paper')
@else
@php
$fields=config('registers')[$record->area];
@endphp
<section class="report">
<h1>SATYAM METALS</h1>
<h2>{{match($record->area){'Leave'=>'Leave Application','Complaints'=>'Corrective and Preventive Action Plan (CAPA)','Purchases'=>'Purchase Order','Quality'=>'Inspection Report','Dispatch'=>'Dispatch Note','Machining'=>'Machine Shop Report',default=>$record->area} }}</h2>
<dl>
<dt>Form code</dt><dd>{{\App\Services\RegisterExport::smrCode($record->area)}}</dd>
@if($record->area==='Leave')
<dt>Employee name</dt><dd>{{$employeeName}}</dd>
<dt>Decision by</dt><dd>{{$details['decision_by']??'-'}}</dd>
<dt>Decision date</dt><dd>{{$details['decision_at']??'-'}}</dd>
<dt>Decision remarks</dt><dd>{{$details['decision_note']??'-'}}</dd>
@endif
<dt>Reference</dt><dd>{{$record->ref}}</dd>
<dt>Date</dt><dd>{{$record->day}}</dd>
<dt>{{$fields[0]}}</dt><dd>{{$record->title}}</dd>
@if($record->until)<dt>Through</dt><dd>{{$record->until}}</dd>@endif
@if(!in_array($record->area,['Customers','Suppliers','Maintenance','Complaints']))
<dt>{{match($record->area){'Accounts'=>'Amount (INR)','Leave'=>'Days',default=>'Quantity'} }}</dt><dd>{{$record->qty}}</dd>
@endif
@foreach(array_slice($fields,1) as $label)
<dt>{{$label}}</dt><dd>{{$details[strtolower(str_replace(' ','_',$label))]??'-'}}</dd>
@endforeach
@if(isset($details['unit_price']) && in_array($record->area,['Orders','Purchases']))
<dt>Subtotal</dt><dd>{{number_format($details['unit_price']*$record->qty,2)}}</dd>
@endif
<dt>Status</dt><dd>{{$record->status}}</dd>
<dt>Notes</dt><dd>{{$record->notes}}</dd>
</dl>
<footer><span>{{$record->area==='Leave'?'Employee signature':'Prepared by'}}</span><span>{{$record->area==='Leave'?'H.O.D. signature':'Authorised signatory'}}</span></footer>
</section>
@endif