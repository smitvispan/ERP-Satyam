@if(isset($sources))
@if($area==='Dispatch' && !$editing)
<small class="wide">Selecting an order posts Stock Out automatically for its SKU. Stock Out add permission is required. Leave unlinked for manual stock posting.</small>
@endif
<label class="wide">Linked {{$sourceArea}}
<select name="source_id" id="flow-source">
<option value="">Select source</option>
@foreach($sources as $source)
@php
$sourceData=json_decode($source->details??'{}',true);
@endphp
<option value="{{$source->id}}" data-title="{{$source->title}}" data-ref="{{$source->ref}}" data-qty="{{$source->remaining??$source->qty}}" @disabled(isset($source->remaining) && $source->remaining===0 && ($record->source_id??null)!=$source->id) data-customer="{{$sourceData['customer']??''}}" data-supplier="{{$sourceData['supplier']??''}}" data-po="{{$sourceData['po_number']??''}}" data-grade="{{$sourceData['part']['material_grade']??''}}" @selected(old('source_id',$record->source_id??null)==$source->id)>{{$source->ref}} &middot; {{$source->title}} ({{isset($source->remaining) ? $source->remaining.' of '.$source->qty.' remaining' : $source->qty}})</option>
@endforeach
</select></label>
<script>
{
const source=document.querySelector('#flow-source'),area={{Illuminate\Support\Js::from($area)}};
source.onchange=()=>{
 if(!source.value)return;
 const data=source.selectedOptions[0].dataset;
 const fill=(key,value)=>{const control=source.form.elements.namedItem(key);if(control&&value)control.value=value};
 if(['Production Plans','Dispatch','Receipts','Returns'].includes(area))fill('title',data.title);
 if(!['Complaints','Purchases'].includes(area))fill('qty',data.qty);
 fill('customer',data.customer);
 fill('supplier',area==='Purchases'?data.title:data.supplier);
 fill('po_number',data.po);
 fill('receipt_number',data.ref);
 fill('material_grade',data.grade);
};
}
</script>
@endif
@if($area==='Orders')
<fieldset class="wide" style="min-width:0;border:1px solid #8999aa;border-radius:12px">
<legend>Delivery commitments (optional)</legend>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(140px,100%),1fr));gap:12px">
<label>Delivery month<input type="month" name="delivery_month" value="{{old('delivery_month',$details['delivery_month']??'')}}"></label>
@foreach(['1-8','9-16','17-24','25-end'] as $index=>$period)
<label>Days {{$period}}<input type="number" min="0" max="999999" name="week_{{$index+1}}" value="{{old('week_'.($index+1),$details['delivery_plan'][$index]??'')}}"></label>
@endforeach
</div></fieldset>
@endif
@if($area==='Orders' && !$editing && $u->permits('Products'))
<div class="wide" id="more-parts">
<template><div class="extra-part">
<label>Part<select required data-key="product_id"><option value="">Select part</option>
@foreach($products as $p)
<option value="{{$p->id}}" data-price="{{$p->details['unit_price']??''}}">{{$p->ref}} &middot; {{$p->title}}</option>
@endforeach
</select></label>
<label>Quantity<input type="number" min="1" max="999999" required data-key="qty"></label>
<label>Unit price<input type="number" min="0" step=".01" data-key="unit_price"></label>
<label>Due date<input type="date" data-key="due_date"></label>
<label>Delivery month<input type="month" data-key="delivery_month"></label>
@foreach(['1-8','9-16','17-24','25-end'] as $index=>$period)
<label>Days {{$period}}<input type="number" min="0" max="999999" data-key="week_{{$index+1}}"></label>
@endforeach
<button type="button" class="outline">Remove</button>
</div></template>
<button type="button" id="add-part" class="outline">+ Add part to this PO</button>
<small>Each part gets its own reference and delivery status.</small>
</div>
<script>
{
 const box=document.querySelector('#more-parts'),add=box.querySelector('#add-part');
 let i=0;
 function insert(data={}){
 const row=box.querySelector('template').content.firstElementChild.cloneNode(true);
 row.querySelectorAll('[data-key]').forEach(field=>{field.name='lines['+i+']['+field.dataset.key+']';field.value=data[field.dataset.key]??''});
 i++;
 row.querySelector('select').onchange=e=>row.querySelector('[data-key=unit_price]').value=e.target.selectedOptions[0].dataset.price||'';
 row.querySelector('button').onclick=()=>{row.remove();add.disabled=false};
 box.insertBefore(row,add);
 add.disabled=box.querySelectorAll('.extra-part').length>=49;
 }
 add.onclick=()=>insert();
 Object.values({{Illuminate\Support\Js::from(old('lines',[]))}}||{}).forEach(insert);
}
</script>
@endif