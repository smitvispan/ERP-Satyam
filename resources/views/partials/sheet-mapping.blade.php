@if($mapping && $version==='' && !isset($params['entry']))
<form class="tools" method="get" action="{{route('sources.sheet',[$params['id'],$params['tab']])}}">
<strong>{{$mapping[0]}}</strong>
<label>Plant <select name="plant" required id="report-plant">
<option value="">Select plant</option>
@foreach($plants as $id=>$label)<option value="{{$id}}" @selected(request('plant')==(string)$id)>{{$label}}</option>@endforeach
@if(!in_array($mapping[1],['employees','erp_machines','erp_instruments'],true))<option value="0" @selected(request('plant')==='0')>Unassigned</option>@endif
</select></label>
@if($mapping[1]==='employees')
<label>Department <select name="department" id="report-dept"><option value="0">Unassigned</option>
@foreach($departments as $dept)<option data-plant="{{$dept->plant_id}}" value="{{$dept->id}}" @selected(request('department')==$dept->id)>{{$dept->name}}</option>@endforeach
</select></label>
<script>
const plantChoice=document.getElementById('report-plant'),deptChoice=document.getElementById('report-dept');
function showDepartments(){for(const opt of deptChoice.querySelectorAll('[data-plant]')){opt.hidden=opt.disabled=opt.dataset.plant!==plantChoice.value;if(opt.disabled&&opt.selected)deptChoice.value='0'}}
plantChoice.addEventListener('change',showDepartments);showDepartments()
</script>
@endif
@if(in_array($mapping[1],\App\Services\SheetMapping::MONTHLY,true))
<label>Month <input type="month" required name="month" value="{{request('month',now()->format('Y-m'))}}"></label>
@else
<input type="hidden" name="month" value="{{now()->format('Y-m')}}">
@endif
<button>Fill from ERP</button>
@if(in_array($mapping[1],['Orders','Production Plans'],true))<small>{{$mapping[1]==='Orders'?'Orders placed, scheduled or dispatched this month. Weekly figures cover this month.':'Plans dated in the selected month.'}} Totals include linked entries through month end.</small>@endif
</form>
@if(isset($params['plant']))
<div class="tools"><strong>{{$title}}</strong>
@if($batch>1)<a href="{{route('sources.sheet',array_replace($params,['batch'=>$batch-1]))}}">Previous batch</a>@endif
@if($more)<a href="{{route('sources.sheet',array_replace($params,['batch'=>$batch+1]))}}">Next batch</a>@endif
</div>
<p>Save each batch separately. Review the highlighted cells before printing. Only the current sheet is filled. Other workbook tabs retain their original contents.</p>
@else
<p>Original sheet with historical data. Select a plant to generate a fresh report.</p>
@endif
@endif