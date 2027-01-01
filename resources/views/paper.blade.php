<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $caption }} · Satyam Metals</title>
<style>
@page{size:A4 {{ $wide ? 'landscape':'portrait' }};margin:10mm}
*{box-sizing:border-box}body{margin:0;background:#e9edf2;color:#10182b;font:12px Arial}
nav{padding:16px;background:#101e32;color:white;display:flex;align-items:center;gap:14px;flex-wrap:wrap}
button{padding:12px;background:#ff932d;border:0;border-radius:6px;cursor:pointer}main{overflow:auto}
article{margin:18px auto;padding:9mm;background:white;width:{{$wide?277:190}}mm}
table{border-collapse:collapse;width:100%;table-layout:fixed;font-size:{{$wide?10:11}}px}
td,th{border:1px solid;padding:5px;overflow-wrap:anywhere;white-space:pre-wrap;height:8mm}
tr,footer,header{break-inside:avoid}th:first-child{width:9mm}td:first-child{text-align:center}
header,footer,.meta{display:flex;justify-content:space-between;align-items:center;gap:8px;border:1px solid;padding:10px}
header b{font-size:16px}h1{font-size:16px;text-align:center;margin:0}small{line-height:1.6}
.meta{flex-wrap:wrap;border-block:0}.meta span{min-width:25%;overflow-wrap:anywhere}
footer{padding-top:16mm;border-top:none}p{padding:8px;min-height:15mm;border:1px solid;margin:0;border-top:none;overflow-wrap:anywhere}
[contenteditable]:focus{outline:2px solid #e27519} @media print{nav{display:none}body{background:white}main{overflow:visible}article{margin:0;padding:0;width:auto;break-after:page}article:last-child{break-after:auto}}
</style></head><body>
<nav><button onclick="window.print()">Print / Save PDF</button><button onclick="document.querySelectorAll('tbody').forEach(t=>{let r=t.insertRow();for(let i=0;i<t.rows[0].cells.length;i++){let c=r.insertCell();if(i)c.contentEditable=true;else c.textContent=t.rows.length}})">Add row to each sheet</button>
Reference page {{$page}} · Edit cells before printing. Changes are not saved.</nav>
<main>
@foreach($sheets as $items)
@php
$first=$items[0]??null;
$info=json_decode($first->details??'{}',true);
@endphp
<article>
<header><b>SATYAM METALS</b><h1>{{ $caption }}</h1><small contenteditable="plaintext-only">Doc No. __________<br>Rev. No. &amp; Date __________</small></header>
<div class="meta">
@if($first && $single)
<span contenteditable="plaintext-only">Ref. {{ $first->ref }}</span><span contenteditable="plaintext-only">Date {{ $first->day }}</span>
@if($page===45)
<span contenteditable="plaintext-only">To, {{ $info['supplier']??'' }}</span><span contenteditable="plaintext-only">Order No. {{ $info['po_number']??$first->ref }}</span>
<span contenteditable="plaintext-only">Delivery {{ $info['due_date']??'' }}</span><span contenteditable="plaintext-only">Payment terms __________</span>
@else
<span contenteditable="plaintext-only">{{config('registers')[$area][0]}} · {{$first->title}}</span>
@foreach(array_slice(config('registers')[$area],1) as $field)
@php
$key=strtolower(str_replace(' ','_',$field));
@endphp
@if(isset($info[$key]) && !in_array($key,array_column($columns,1),true))
<span contenteditable="plaintext-only">{{$field}} · {{$info[$key]}}</span>
@endif
@endforeach
@endif
@else
<span contenteditable="plaintext-only">Period / Date __________</span><span contenteditable="plaintext-only">Department __________</span>
@endif
</div>
<table><thead><tr><th>No.</th>@foreach($columns as $col)<th>{{$col[0]}}</th>@endforeach</tr></thead><tbody>
@for($index=0;$index<max(count($items),$minimum);$index++)
@php
$row=$items[$index]??null;
$data=json_decode($row->details??'{}',true);
$values=['title'=>$row->title??'', 'day'=>$row->day??'', 'ref'=>$row->ref??'', 'qty'=>$row->qty??'', 'notes'=>$row->notes??'', 'status'=>$row->status??'']+$data;
if($page===45 && $row && is_numeric($data['unit_price']??null)){
    $values['amount']=number_format($row->qty*$data['unit_price'],2,'.','');
}
@endphp
<tr><td>{{$index+1}}</td>@foreach($columns as $col)<td contenteditable="plaintext-only">{{$values[$col[1]??'']??($loop->first?($labels[$index]??''):'')}}</td>@endforeach</tr>
@endfor
</tbody></table>
@if($page===45)
<p >Subtotal · <b id="sub"></b> &nbsp; GST · <b id="tax"></b> &nbsp; Grand total · <b id="grand"></b></p>
@endif
<p contenteditable="plaintext-only">Remarks · {{ $single ? ($first->notes??'') : '' }}</p>
<footer contenteditable="plaintext-only"><b>Prepared by</b><b>Checked by</b><b>For Satyam Metals · Authorised signatory</b></footer>
</article>
@endforeach
</main>
@if($page===45)
<script>
function calculate(){
let total=0,tax=0;
for(const row of document.querySelectorAll('tbody tr')){
const cells=row.cells, val=i=>Number(cells[i].innerText.trim().replaceAll(',',''));
const amount=Math.round(val(3)*val(4)*100);
cells[6].textContent=amount?(amount/100).toFixed(2):'';
total+=amount;tax+=Math.round(amount*val(5)/100);
}
for(const [id,n] of Object.entries({sub:total,tax,grand:total+tax}))document.getElementById(id).textContent=Number.isFinite(n)?(n/100).toFixed(2):'Check values';
}
document.querySelector('tbody').addEventListener('input',calculate);calculate();
</script>
@endif
</body></html>