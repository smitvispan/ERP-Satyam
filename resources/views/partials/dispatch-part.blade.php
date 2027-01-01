<label hidden id="sku-wrap">Part number
<select id="dispatch-sku"><option value="">Choose SKU</option>
@foreach($dispatchParts->sortBy('part.sku',SORT_NATURAL) as $p)
<option value="{{$p['id']}}">{{$p['part']['sku']}} &middot; {{$p['title']}}</option>
@endforeach
</select></label>
<label hidden id="name-wrap">Part name
<select id="dispatch-name" name="product_id" disabled><option value="">Manual entry</option>
@foreach($dispatchParts as $p)
<option value="{{$p['id']}}" @selected(old('product_id',$details['product_id']??null)==$p['id'])>{{$p['title']}} &middot; {{$p['part']['sku']}}</option>
@endforeach
</select></label>
<label id="manual-part">Part name<input name="title" required maxlength="140" value="{{old('title',$record->title??'')}}"></label>
<output id="dispatch-spec" class="wide estimate" aria-live="polite" hidden></output>
<div class="wide" id="stock-notice" role="status" hidden style="background:#fff4e5;color:#763409;padding:14px;border:1px solid #e8a75c;border-radius:10px;line-height:1.7">
<strong id="stock-gap"></strong>
<div>Only record finished goods actually received. After Stock In, return here and save to recheck availability.</div>
@if(!$editing && $u->permits('Stock In','add'))
<a id="receive-part" target="_blank" rel="noopener" style="font-weight:700;color:#743100;text-decoration:underline">Open Stock In &nearr;</a>
@endif
</div>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const parts=new Map({{ Illuminate\Support\Js::from($dispatchParts) }}.map(p=>[String(p.id),p]));
 const orders={{ Illuminate\Support\Js::from($dispatchOrders) }};
 const stock={{ Illuminate\Support\Js::from($dispatchStock) }};
 const sku=document.querySelector('#dispatch-sku'),name=document.querySelector('#dispatch-name'),out=document.querySelector('#dispatch-spec');
 const form=name.form,manual=document.querySelector('#manual-part'),title=form.elements.namedItem('title'),qty=form.elements.namedItem('qty'),order=form.querySelector('#flow-source');
 const customer=form.elements.namedItem('customer');
 const fixed={{ Illuminate\Support\Js::from((bool)($record->source_id??false)) }};
 const selected=()=>orders[order?.value]||parts.get(name.value);
 function show(){
    const item=selected(),part=item?.part;
    out.hidden=!item;out.replaceChildren();
    const notice=document.getElementById('stock-notice'),receive=document.getElementById('receive-part');
    notice.hidden=true;
    if(!item)return;
    if(!fixed && order?.value && stock!==null && part.sku){
        const available=Number(stock[part.sku]??0),gap=Number(qty.value)-available;
        if(gap>0){
            document.getElementById('stock-gap').textContent='SKU '+part.sku+' | Available: '+available+' | Shortfall: '+gap+' '+(part.unit||'units');
            if(receive)receive.href='/stock-in?mode=new&sku='+encodeURIComponent(part.sku);
            notice.hidden=false;
        }
    }
    const price=orders[order?.value]?.price??part.unit_price;
    const fields={'Part number':part.sku,'Unit':part.unit,'Drawing':part.drawing_number,'Revision':part.revision,'Material grade':part.material_grade,'Unit price':price};
    if(stock!==null && part.sku)fields['On hand']=stock[part.sku]??0;
    if(price!=null && price!=='' && qty.value)fields['Line value (INR)']=(Number(price)*Number(qty.value)).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
    for(const [label,value] of Object.entries(fields)){
        const span=document.createElement('span'),b=document.createElement('b');
        b.textContent=value??'-';span.append(label,b);out.append(span);
    }
 }
 function update(id,reset=false){
    const linked=orders[order?.value],item=linked||parts.get(id);
    sku.value=name.value=String(item?.id??'');
    if(name.value==='')sku.value='';
    manual.hidden=!!item && !!name.value;
    manual.style.display=manual.hidden?'none':'';
    title.readOnly=!!item;
    if(item)title.value=item.title;
    else if(reset)title.value='';
    if(order){
        for(const option of order.options){
            option.hidden=!!(option.value && !linked && item && String(orders[option.value]?.id)!==name.value);
        }
    }
    show();
 }
 if(parts.size){
    document.querySelector('#sku-wrap').hidden=document.querySelector('#name-wrap').hidden=false;
    name.disabled=false;
 }
 if(fixed && order){
    for(const opt of order.options)opt.disabled=!opt.selected;
    sku.disabled=name.disabled=true;
 }
 function changePart(event){
    if(order?.value && !fixed && String(orders[order.value]?.id)!==event.target.value){
        order.value='';if(customer)customer.value='';
    }
    update(event.target.value,true);
 }
 sku.onchange=name.onchange=changePart;
 order?.addEventListener('change',()=>{
    if(customer)customer.value=order.selectedOptions[0]?.dataset.customer||'';
    update(order.value?String(orders[order.value]?.id??''):name.value);
 });
 qty.addEventListener('input',show);
 update(name.value);
});
</script>