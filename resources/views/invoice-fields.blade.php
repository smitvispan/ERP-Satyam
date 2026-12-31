@if(isset($invoiceOrders))
<label>Copy from order
<select id="copy-order">
<option value="">Manual entry</option>
@foreach($invoiceOrders as $source)
<option value="{{$source->ref}}" data-customer="{{$source->details['customer']??''}}" data-title="{{$source->title}}" data-qty="{{$source->qty}}" data-price="{{$source->details['unit_price']??''}}">{{$source->ref}} &middot; {{$source->details['customer']??''}} &middot; {{$source->title}}</option>
@endforeach
</select>
</label>
@endif
<label>Order reference<input name="order_reference" maxlength="60" value="{{old('order_reference',$details['order_reference']??'')}}"></label>
<label>Customer<input required name="customer" list="invoice-customers-list" autocomplete="off" maxlength="140" value="{{old('customer',$details['customer']??'')}}"></label>
@if(isset($invoiceCustomers))
<datalist id="invoice-customers-list">
@foreach($invoiceCustomers as $ic)
<option value="{{$ic['name']}}" data-address="{{$ic['address']}}" data-phone="{{$ic['phone']}}" data-state="{{$ic['state']}}" data-gstin="{{$ic['gstin']}}" data-pan="{{$ic['pan']}}" data-terms="{{$ic['terms']}}"></option>
@endforeach
</datalist>
@endif
@if(isset($invoiceProducts))
<datalist id="invoice-products-list">
@foreach($invoiceProducts as $ip)
<option value="{{$ip['name']}}" data-hsn="{{$ip['hsn']}}" data-unit="{{$ip['unit']}}" data-price="{{$ip['price']}}"></option>
@endforeach
</datalist>
@endif
<label>Due date<input type="date" name="due_date" value="{{old('due_date',$details['due_date']??'')}}"></label>
<label>Delivery date<input type="date" name="delivery_date" value="{{old('delivery_date',$details['delivery_date']??'')}}"></label>
@php
$sellerDefaults = [
    'seller_gstin' => '24AAPFS0784G1ZY',
    'seller_pan' => 'AAPFS0784G',
    'contact' => 'Phone: 9824498204  Email: account@satyammetals.co.in',
    'seller_address' => 'PLOT NO.158,159,160,162,163, SIDC ROAD, Nr.JAYASHREE SCHOOL, VERAVAL(SHAPAR)-360024 Gujarat - 24',
];
@endphp
@foreach(['terms'=>'Payment terms','address'=>'Billing address','phone'=>'Phone','state'=>'State & code','gstin'=>'Customer GSTIN','pan'=>'Customer PAN','seller_gstin'=>'Company GSTIN','seller_pan'=>'Company PAN','contact'=>'Company phone / email','seller_address'=>'Company address'] as $key=>$label)
<label>{{$label}}<input name="{{$key}}" maxlength="250" value="{{old($key,$details[$key]??($sellerDefaults[$key]??''))}}"></label>
@endforeach
<label>Tax split<select name="tax_mode"><option value="split">SGST + CGST</option><option value="integrated" @selected(old('tax_mode',$details['tax_mode']??'')==='integrated')>IGST</option></select></label>
<div class="wide" id="bill-items">
@php
$more=old('extra',session()->hasOldInput()?[]:($details['extra']??[]));
$first=['title'=>$record->title??'','qty'=>$record->qty??1]+$details;
@endphp
@foreach([$first,...array_values(is_array($more)?$more:[])] as $item)
<div class="bill-item">
@foreach(['title'=>'Particulars','hsn'=>'HSN','qty'=>'Quantity','unit'=>'Unit','unit_price'=>'Rate (INR)','gst'=>'GST %'] as $key=>$caption)
<label>{{$caption}}
<input data-field="{{$key}}" @if($key==='title') list="invoice-products-list" autocomplete="off" @endif name="{{$loop->parent->first?$key:'extra['.($loop->parent->index-1).']['.$key.']'}}"
value="{{$loop->parent->first?old($key,$item[$key]??match($key){'unit'=>'pcs','gst'=>0,default=>''}):($item[$key]??'')}}"
@if(in_array($key,['qty','unit_price','gst'])) type="number" required step="{{$key==='qty'?1:'0.01'}}" min="{{match($key){'qty'=>1,'gst'=>0,default=>'0.01'} }}" max="{{match($key){'qty'=>999999,'gst'=>100,default=>9999999} }}" @else maxlength="{{match($key){'title'=>140,'unit'=>12,default=>16} }}" @required($key==='title') @endif>
</label>
@endforeach
<button type="button" class="outline remove-line" @if($loop->first) hidden @endif>Remove</button>
</div>
@endforeach
</div>
<button type="button" class="outline" id="add-line">+ Add item</button>
<output class="wide" id="invoice-total" aria-live="polite"></output>
<script>
{
 const form=document.currentScript.closest('form');
 const fields=form.elements;
 const lines=form.querySelector('#bill-items');
 const add=form.querySelector('#add-line');
 const copy=form.querySelector('#copy-order');
 const money=value=>(value/100).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 function calculate(){
    let subtotal=0,tax=0;
    [...lines.children].forEach((row,i)=>{
        const values={};
        row.querySelectorAll('input').forEach(input=>{
            const key=input.dataset.field;
            if(i) input.name='extra['+(i-1)+']['+key+']';
            values[key]=Number(input.value);
        });
        const base=Math.round(values.unit_price*100)*values.qty;
        subtotal+=base;
        tax+=Math.round(base*Math.round(values.gst*100)/10000);
    });
    add.disabled=lines.children.length>=50;
    form.querySelector('#invoice-total').textContent='Subtotal '+money(subtotal)+'   |   GST '+money(tax)+'   |   Grand total INR '+money(subtotal+tax);
 }
 add.onclick=()=>{
    const row=lines.firstElementChild.cloneNode(true);
    row.querySelectorAll('input').forEach(input=>input.value=({qty:1,unit:'pcs',gst:0})[input.dataset.field]??'');
    row.querySelector('button').hidden=false;
    lines.append(row);
    calculate();
    row.querySelector('input').focus();
 };
 lines.onclick=event=>{
    if(event.target.matches('.remove-line')){event.target.parentElement.remove();calculate()}
 };
 copy?.addEventListener('change',()=>{
    const option=copy.selectedOptions[0];
    fields.order_reference.value=option.value;
    if(option.value){
        for(const key of ['title','customer','qty']) fields.namedItem(key).value=option.dataset[key];
        fields.unit_price.value=option.dataset.price;
    }
    calculate();
 });
 lines.addEventListener('input', event => {
    if (event.target.dataset.field === 'title') {
        const opt = [...(document.getElementById('invoice-products-list')?.options || [])].find(o => o.value === event.target.value);
        if (opt) {
            const row = event.target.closest('.bill-item');
            const hsn = row.querySelector('[data-field="hsn"]');
            const unit = row.querySelector('[data-field="unit"]');
            const price = row.querySelector('[data-field="unit_price"]');
            const gst = row.querySelector('[data-field="gst"]');
            if (hsn && opt.dataset.hsn) hsn.value = opt.dataset.hsn;
            if (unit && opt.dataset.unit) unit.value = opt.dataset.unit;
            if (price && opt.dataset.price) price.value = opt.dataset.price;
            if (gst && (!gst.value || Number(gst.value) === 0)) gst.value = '18';
            calculate();
        }
    }
 });
 fields.customer?.addEventListener('input', () => {
    const opt = [...(document.getElementById('invoice-customers-list')?.options || [])].find(o => o.value === fields.customer.value);
    if (opt) {
        for (const k of ['address', 'phone', 'state', 'gstin', 'pan', 'terms']) {
            if (fields[k] && opt.dataset[k]) fields[k].value = opt.dataset[k];
        }
    }
 });
 form.addEventListener('input',calculate);
 calculate();
}
</script>