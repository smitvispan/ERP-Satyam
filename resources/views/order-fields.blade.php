<input type="hidden" name="linked_order" value="1">
@if($u->permits('Customers'))
<label>Customer
<select required name="customer_id">
<option value="">Select customer</option>
@foreach($customers as $customer)
<option value="{{$customer->id}}" @selected(old('customer_id',$details['customer_id']??null)==$customer->id)>{{$customer->title}} &middot; {{$customer->ref}}</option>
@endforeach
</select>
@if($customers->isEmpty()) Add a customer first. @endif
</label>
@else
<label>Customer<input name="customer" value="{{old('customer',$details['customer']??'')}}" @readonly(isset($details['customer_id']))></label>
@endif
@if($u->permits('Products'))
<label>Part
<select required name="product_id">
<option value="">Select part</option>
@foreach($products as $part)
<option value="{{$part->id}}" @selected(old('product_id',$details['product_id']??null)==$part->id)>{{$part->title}} &middot; {{$part->ref}}</option>
@endforeach
</select>
@if($products->isEmpty()) Add a product first. @endif
</label>
@else
<label>Part name<input required name="title" value="{{old('title',$record->title??'')}}" @readonly(isset($details['product_id']))></label>
@endif
<output class="wide estimate" aria-live="polite" hidden></output>
<script>
{
 const form=document.currentScript.closest('form');
 const parts={{ Illuminate\Support\Js::from($products) }};
 const stock={{ Illuminate\Support\Js::from($balances) }};
 const current={{ Illuminate\Support\Js::from($record?->status??'Open') }};
 document.addEventListener('DOMContentLoaded',()=>{
    const {product_id:select,qty,unit_price:price}=form.elements;
    const output=form.querySelector('.estimate');
    const selected=()=>parts.find(part=>String(part.id)===select?.value);
    function render(){
        const part=selected(), amount=Number(qty.value);
        output.replaceChildren();
        function line(label,value){
            const block=document.createElement('span'), number=document.createElement('b');
            block.textContent=label;
            number.textContent=value??'-';
            block.append(number);
            output.append(block);
        }
        if(part){
            const data=part.details||{};
            line('SKU',part.ref);
            line('Unit',data.unit);
            line('Drawing',data.drawing_number);
            line('Revision',data.revision);
            line('Material grade',data.material_grade);
            if(stock){
                const hand=Number(Object.hasOwn(stock.physical,part.ref)?stock.physical[part.ref]:0);
                const demand=Number(stock.demand[part.id]??0);
                const free=Math.max(0,hand-demand);
                line('On hand',hand);
                line('Other open orders',demand);
                line('Available',free);
                if(current==='Open'){
                    line('From stock',Math.min(amount,free));
                    line('Shortfall',Math.max(0,amount-free));
                    line('Remaining',Math.max(0,free-amount));
                }
            }
        }
        if(price.value)line('Order total',(amount*Number(price.value)).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2}));
        output.hidden=!output.children.length;
    }
    select?.addEventListener('change',()=>{price.value=selected()?.details?.unit_price??'';render()});
    qty.addEventListener('input',render);
    price.addEventListener('input',render);
    render();
 });
}
</script>