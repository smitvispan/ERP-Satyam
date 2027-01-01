@extends('layouts.erp')
@section('title','Source reports')
@section('breadcrumb','Source reports')
@section('content')
<style>
.library{background:#fff;color:#15273b;padding:clamp(12px,2vw,28px);border-radius:16px;min-width:0;max-width:100%;overflow:hidden}
.library h1{font-size:24px;color:inherit;margin:0 0 14px}.library a{color:#13598c;text-decoration:underline;overflow-wrap:anywhere}
.library .tools,.library summary{display:flex;flex-wrap:wrap;align-items:center;gap:12px;padding:12px 0}
.library summary{cursor:pointer;font-weight:700;border-top:1px solid #d6dfe8}
.library .tools>*{max-width:100%;min-width:0}.library input,.library select{background:white;color:#15273b;border:1px solid #798799;width:auto;padding:10px}
.library .tools a{padding:9px;border-radius:6px;background:#eef4fa}.library .docline{padding:10px 0;border-bottom:1px solid #ccd6df;overflow-wrap:anywhere}
.library .gridwrap{overflow:auto;max-height:68vh}.library table{border-collapse:collapse;table-layout:fixed;background:white;color:#111}
.library td{border:1px solid #94a4b4;white-space:pre-wrap;overflow-wrap:anywhere;padding:4px;height:25px;color:#111;font:12px Arial;text-align:center}
.library td[contenteditable]:focus{outline:2px solid #ee7808;background:#fff5e6}.library td.changed{background:#fff3dc}
@media print{ @page{size:A4 {{isset($book)&&$book->landscape?'landscape':'portrait'}};margin:8mm}
body *:not(:has(.gridwrap)):not(.gridwrap):not(.gridwrap *){display:none!important}body *:has(.gridwrap){height:auto!important;min-height:0!important;max-height:none!important;display:block!important;width:100%!important;max-width:none!important;margin:0!important;padding:0!important;overflow:visible!important;position:static!important}body *{visibility:hidden}.library .gridwrap,.library .gridwrap *{visibility:visible}.library .gridwrap{position:static;width:100%;overflow:visible;max-height:none}.library table{width:100%!important;min-width:0!important}.library td{font-size:8pt;background:white!important;height:5mm;padding:1px}.library tr{break-inside:avoid}aside,nav,header,.library .tools,.library h1,.library p{display:none!important}main,.module,.library{overflow:visible!important;margin:0!important;padding:0!important}}
</style>
<section class="library">
@if(isset($forms))
<h1>Source reports</h1>
<details open><summary>Plant reports / Fill from ERP</summary>
<div class="tools">
@foreach(\App\Services\SheetMapping::REPORTS as $key=>$report)
<a href="{{route('sources.sheet',explode('/',$key))}}">{{$report[0]}}</a>
@endforeach
</div></details>
<p>Open an Excel sheet to fill a new copy. Originals may contain historical records. Review the revision before use.</p>
@foreach($forms as $id=>$tabs)
<details @if(in_array($id,explode(",",request()->string("books")->toString()))) open @endif><summary>{{$files[$id]['name']}} · {{count($tabs)}} sheets</summary>
<div class="tools">@foreach($tabs as $tab=>$name)<a href="{{route('sources.sheet',[$id,$tab+1])}}">{{$name}}</a>@endforeach</div></details>
@endforeach
<h2>Source inventory</h2>
<div class="tools"><input id="lookup" type="search" aria-label="Find source" placeholder="File, folder or F-number"><select id="kind" aria-label="Department"><option value="">All departments</option>@foreach(collect($files)->pluck('kind')->unique()->sort() as $kind)<option>{{$kind}}</option>@endforeach</select><select id="extension" aria-label="File type"><option value="">All file types</option>@foreach(collect($files)->pluck('ext')->map(fn($ext)=>strtolower($ext))->unique()->sort() as $ext)<option>{{$ext}}</option>@endforeach</select><output id="matches"></output></div>
@foreach($files as $id=>$file)
<div class="docline" data-kind="{{$file['kind']}}" data-ext="{{strtolower($file['ext'])}}">
F{{$id}} · {{$file['kind']}} ·
@if(in_array(strtolower($file['ext']),['pdf','xlsx','xls','doc','docx','jpg','jpeg','png','ppt','pptx','ppsx','txt'],true))
<a href="{{route('sources.original',$id)}}">{{$file['path']}}</a>
@else
{{$file['path']}} · Inventory only
@endif
</div>
@endforeach
<script>
const docs=[...document.querySelectorAll('.docline')],filters=['lookup','kind','extension'].map(id=>document.getElementById(id));
function filterDocs(){let n=0;const [q,k,e]=filters.map(el=>el.value.toLowerCase());for(const d of docs){d.hidden=!d.textContent.toLowerCase().includes(q)||(k&&d.dataset.kind.toLowerCase()!==k)||(e&&d.dataset.ext!==e);if(!d.hidden)n++}document.getElementById('matches').value=n+' files'}
filters.forEach(el=>el.addEventListener('input',filterDocs));filterDocs()
</script>
@else
<a href="{{route('sources.index')}}">All reports</a>
<h1>{{$book->name}}</h1>
@include('partials.sheet-mapping')
@if(isset($params['entry']))
<p>ERP record #{{$params['entry']}}. Review highlighted cells. Save a copy before editing the underlying record.</p>
@endif
<form id="save-sheet" method="post" action="{{route('sources.save',$params+compact('version'))}}" class="tools">
@csrf
@if(isset($params['plant']))<input type="hidden" name="snapshot" value="{{hash('sha256',serialize($changes))}}">@endif
<input type="hidden" name="changes" id="changes">
<input name="title" aria-label="Report name" placeholder="Report name" value="{{$title}}" required maxlength="90">
<button>Save new copy</button>
<a href="{{route('sources.sheet',$params+compact('version')+['excel'=>1])}}">Excel · {{$version?'saved copy':((isset($params['entry'])||isset($params['plant']))?'ERP data':'original workbook')}}</a>
<button type="button" onclick="window.print()">Print visible rows / PDF</button>
</form>
<p>Rows {{$start}}–{{min($start+$rows-1,$book->rows)}} of {{$book->rows}}. Save before changing pages or downloading. Excel includes every original tab. Check dates and recalculate formulas in Excel.</p>
<div class="tools">
<select aria-label="Saved copies" onchange="location.href=this.value"><option value="{{route('sources.sheet',array_intersect_key($params,['id'=>1,'tab'=>1]))}}">Original sheet</option>
@foreach($versions as $key=>$label)<option value="{{route('sources.sheet',$params+['version'=>$key])}}" @selected($key===$version)>{{$label}}</option>@endforeach
</select>
@if($start>1)<a href="{{route('sources.sheet',$params+compact('version')+['start'=>max(1,$start-$rows)])}}">Previous rows</a>@endif
@if($start+$rows<=$book->rows)<a href="{{route('sources.sheet',$params+compact('version')+['start'=>$start+$rows])}}">Next rows</a>@endif
</div>
@php
$totalWidth=0;
for($i=1;$i<=$book->cols;$i++){
    $totalWidth+=$book->widths[$i]??10;
}
@endphp
<div class="gridwrap"><table style="width:{{max(780,$book->cols*85)}}px"><colgroup>
@for($c=1;$c<=$book->cols;$c++)<col style="width:{{100*($book->widths[$c]??10)/$totalWidth}}%">@endfor
</colgroup><tbody>
@php
$skip=[];
@endphp
@for($r=$start;$r<min($book->rows+1,$start+$rows);$r++)
<tr>
@for($c=1;$c<=$book->cols;$c++)
@continue(isset($skip[$r][$c]))
@php
[$height,$width]=$book->spans[$r][$c]??[1,1];
for($y=$r;$y<$r+$height;$y++){
    for($x=$c;$x<$c+$width;$x++){
        $skip[$y][$x]=true;
    }
}
[$ref,$value,$locked]=$book->cells[$r][$c]??['','',true];
@endphp
<td rowspan="{{$height}}" colspan="{{$width}}" title="{{$ref}}" @if(!$locked) contenteditable="plaintext-only" data-cell="{{$ref}}" aria-label="{{$ref}}" @endif @class(['changed'=>isset($changes[$ref])])>{{$changes[$ref]??$value}}</td>
@endfor
</tr>
@endfor
</tbody></table></div>
<script>
let dirty=false;const edits={};
document.querySelector('.gridwrap').addEventListener('input',e=>{const cell=e.target.closest('[data-cell]');if(cell){edits[cell.dataset.cell]=cell.innerText.trim();cell.classList.add('changed');dirty=true}});
document.getElementById('save-sheet').addEventListener('submit',()=>{document.getElementById('changes').value=JSON.stringify(edits);dirty=false});
window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=true}});
</script>
@endif
</section>
@endsection
