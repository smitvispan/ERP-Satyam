@php
$bill=\App\Services\InvoiceSummary::make($record->title,$record->qty,$details);
$money=fn(int $amount):string=>\App\Services\InvoiceSummary::money($amount);
$words=fn(int $amount):string=>\App\Services\InvoiceSummary::words($amount);
$units=collect($bill['lines'])->groupBy('unit');
@endphp
<div class="paper-scroll">
<article class="bill">
<div class="bill-brand">SATYAM METALS</div>
<div class="bill-center">{{$details['seller_address']??'PLOT NO.158,159,160,162,163, SIDC ROAD, Nr.JAYASHREE SCHOOL, VERAVAL(SHAPAR)-360024 Gujarat - 24'}}<br>{{$details['contact']??'Phone: 9824498204  Email: account@satyammetals.co.in'}}</div>
<div class="bill-band">SALES INVOICE <span>ORIGINAL FOR RECIPIENT</span></div>
<div class="bill-pair">
<div><b>To, {{strtoupper($details['customer']??'')}}</b>
<div class="bill-note">{{$details['address']??''}}</div>
State &amp; code &nbsp; {{$details['state']??'-'}}<br>
Phone &nbsp; {{$details['phone']??'-'}}<br>
GSTIN &nbsp; {{$details['gstin']??'-'}}<br>
PAN &nbsp; {{$details['pan']??'-'}}</div>
<div><b>Invoice No. &nbsp; {{$record->ref}}</b><br>
Date &nbsp; {{date('d/m/Y',strtotime($record->day))}}<br>
Order No. &nbsp; {{$details['order_reference']??'-'}}<br>
Payment terms &nbsp; {{$details['terms']??'-'}}<br>
Due date &nbsp; {{$details['due_date']??'-'}}<br>
Delivery date &nbsp; {{$details['delivery_date']??'-'}}</div>
</div>
<table class="bill-lines">
<thead><tr><th style="width:6%">No.</th><th style="width:32%">Particulars</th><th>HSN No.</th><th style="width:14%">Quantity</th><th>Rate</th><th style="width:8%">GST%</th><th style="width:18%">Amount</th></tr></thead>
<tbody>
@foreach($bill['lines'] as $line)
<tr><td>{{$loop->iteration}}</td><td><b>{{$line['title']}}</b></td><td>{{$line['hsn']}}</td><td>{{$line['qty']}} {{$line['unit']}}</td><td>{{number_format($line['price'],2)}}</td><td>{{$line['rate']}}</td><td>{{$money($line['amount'])}}</td></tr>
@endforeach
@if(count($bill['lines'])<11)
<tr style="height:{{(11-count($bill['lines']))*7}}mm" aria-hidden="true">@for($i=0;$i<7;$i++)<td></td>@endfor</tr>
@endif
<tr class="bill-sum"><td colspan="3">Total quantity</td><td>@foreach($units as $unit=>$group){{$group->sum('qty')}} {{$unit}}<br>@endforeach</td><td colspan="2">Sub total</td><td>{{$money($bill['base'])}}</td></tr>
</tbody></table>
<div class="bill-pair bill-bottom">
<div><div class="bill-note"><b>Note</b> {{$record->notes}}</div>
<table><thead><tr><th>GST %</th><th>Taxable</th>@if($bill['split'])<th>SGST</th><th>CGST</th>@else<th>IGST</th>@endif<th>Total GST</th></tr></thead>
<tbody>
@foreach($bill['groups'] as $rate=>$group)
<tr><td>{{$rate/100}}%</td><td>{{$money($group['base'])}}</td>
@if($bill['split'])
<td>{{$rate/200}}%<br>{{$money(intdiv($group['tax'],2))}}</td>
<td>{{$rate/200}}%<br>{{$money($group['tax']-intdiv($group['tax'],2))}}</td>
@else
<td>{{$money($group['tax'])}}</td>
@endif
<td>{{$money($group['tax'])}}</td></tr>
@endforeach
</tbody></table></div>
<div><div>Sub total <b>{{$money($bill['base'])}}</b></div>
<div>Total GST <b>{{$money($bill['tax'])}}</b></div>
<div class="bill-grand">Grand total <b>{{$money($bill['total'])}}</b></div></div>
</div>
<div class="bill-words">INR {{ucfirst($words(intdiv($bill['total'],100)))}} rupees @if($bill['total']%100) and {{$words($bill['total']%100)}} paise @endif only</div>
<div class="bill-pair bill-footer">
<div>Company's GSTIN No: &nbsp; {{$details['seller_gstin']??'24AAPFS0784G1ZY'}}<br>Company's PAN No: &nbsp; {{$details['seller_pan']??'AAPFS0784G'}}<br><br>Subject to RAJKOT Jurisdiction. &nbsp; E. &amp; O. E.</div>
<div><b>FOR, SATYAM METALS</b><br><br><br>Authorised Signatory</div>
</div>
</article>
</div>