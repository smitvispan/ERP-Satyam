@php
    $ops = in_array('Orders', $menu, true);
    $total = $counts->sum();
    $completed = $ops ? ($counts['Closed'] ?? 0) : (($counts['Approved'] ?? 0) + ($counts['Rejected'] ?? 0));
    $eligible = $ops ? $completed + ($counts['Open'] ?? 0) : $total;
    $percent = $eligible ? round(100*$completed/$eligible,1) : null;
    $summary = $ops ? $orders : $counts;
    $parts = $ops ? ['Open','Closed'] : ['Pending','Approved','Rejected'];
    $palette = ['#ff8b13','#36baff','#ae8bff'];
    $arcs = [];
    $offset = 0;
    foreach($parts as $index=>$key){
        $share=100*($summary[$key]??0)/max(1,$summary->sum());
        $arcs[]=$palette[$index].' '.$offset.'% '.($offset+$share).'%';
        $offset+=$share;
    }
    $metrics = [
        ['Foundry',$total,'Total records'],
        ['Team',array_sum($series),'New in 7 days'],
        ['Closed',$completed,$ops?'Closed records':'Reviewed leave'],
        ['Pending',$counts['Pending']??0,'Pending leave']
    ];
    $states=$ops?['Open'=>'Open records','Closed'=>'Closed records','Pending'=>'Pending leave','Approved'=>'Approved leave']:['Pending'=>'Pending','Approved'=>'Approved','Rejected'=>'Rejected'];
    $running=0;
    $points=[];
    foreach(array_values($series) as $i=>$value){
        $running+=$value;
        $points[]=[$i*44+8,102-84*$running/max(1,array_sum($series)),$running];
    }
    $path=implode(' ',array_map(fn($p)=>$p[0].','.$p[1],$points));
@endphp
<section class="press">
    <img src="/forge-floor.png" alt="Forging press shaping hot steel" fetchpriority="high">
    <div class="titleblock">
        <small>Satyam Metals</small>
        <h1 aria-label="Plant overview">Plant <em>Overview</em></h1>
        <p>{{$ops?'Production, inventory and order activity':'Leave requests and decisions'}}</p>
    </div>
    <div class="metrics">
        @foreach($metrics as [$icon,$value,$label])
            <div>@include('plant-icon',compact('icon'))<div><strong>{{number_format($value)}}</strong><span>{{$label}}</span></div></div>
        @endforeach
    </div>
    <div class="zoom">
        <button type="button" aria-label="Zoom in" data-zoom="1">+</button>
        <button type="button" aria-label="Zoom out" data-zoom="-1" disabled>&minus;</button>
    </div>
</section>
@include('partials.shift-intel')
<div class="instruments">
    <section class="monitor trend">
        <h2>@include('plant-icon',['icon'=>'Stock In'])New entries <small>Last 7 days</small></h2>
        <div class="bars">
            @foreach($series as $day=>$value)
            <div title="{{$day}} &middot; {{$value}} entries"><b>{{$value}}</b><i style="height:{{max(2,round(82*$value/max(1,max($series))))}}px"></i><small>{{date('D',strtotime($day))}}</small></div>
            @endforeach
        </div>
    </section>
    <section class="monitor">
        <h2>@include('plant-icon',['icon'=>'Products']){{$ops?'Orders summary':'Leave summary'}}</h2>
        <div class="summary">
            <div class="donut" style="background:{{$summary->sum()?'conic-gradient('.implode(',',$arcs).')':'#34445b'}}">
                <div><strong>{{$summary->sum()}}</strong><small>{{$ops?'Orders':'Requests'}}</small></div>
            </div>
            <div class="legend">
                @foreach($parts as $key)
                <div><i style="background:{{$palette[$loop->index]}}"></i>{{$key}} <b>{{$summary[$key]??0}}</b></div>
                @endforeach
            </div>
        </div>
    </section>
    <section class="monitor cumulative">
        <h2>@include('plant-icon',['icon'=>'arrow'])Cumulative entries <small>7 days</small></h2>
        <svg viewBox="0 0 280 120" role="img" aria-label="Cumulative entries over seven days, total {{array_sum($series)}}">
            <defs><linearGradient id="amber" x2="0" y2="1"><stop stop-color="#ff8110" stop-opacity=".6"/><stop offset="1" stop-color="#ff8110" stop-opacity="0"/></linearGradient></defs>
            @foreach([18,46,74,102] as $y)<path d="M8 {{$y}}h264" stroke="#304159"/>@endforeach
            <polygon points="8,104 {{$path}} 272,104" fill="url(#amber)"/>
            <polyline points="{{$path}}" fill="none" stroke="#ff9122" stroke-width="3"/>
            @foreach($points as [$x,$y,$n])
            <circle cx="{{$x}}" cy="{{$y}}" r="3" fill="white" stroke="#ff8610" stroke-width="2"/>
            <text x="{{max(14,min(265,$x))}}" y="{{$y-8}}" fill="#fff" text-anchor="middle" font-size="10">{{$n}}</text>
            @endforeach
        </svg>
        <div class="days">@foreach($series as $day=>$value)<small>{{date('D',strtotime($day))}}</small>@endforeach</div>
    </section>
    <section class="monitor quick">
        <h2>@include('plant-icon',['icon'=>'Stock Out'])Quick actions</h2>
        <div class="shortcuts">
            @foreach(array_intersect(['Stock In','Stock Out','Foundry','Dispatch','Quality','Leave'],$menu) as $item)
                <a href="/?area={{urlencode($item)}}">@include('plant-icon',['icon'=>$item]){{$item}}</a>
            @endforeach
            <a href="/export?area=Overview&format=excel">@include('plant-icon',['icon'=>'Receipts'])Export Excel</a>
            <a href="/export?area=Overview&format=pdf">@include('plant-icon',['icon'=>'Invoices'])Export PDF</a>
            <a href="/export?area=Overview&format=zip">@include('plant-icon',['icon'=>'Orders'])Export All (ZIP)</a>
            @unless($ops)<a href="/?area=Leave&mode=new">Request leave</a>@endunless
        </div>
    </section>
    <section class="monitor gauge">
        <h2>@include('plant-icon',['icon'=>'Closed']){{$ops?'Record closure':'Leave decisions'}}</h2>
        <svg viewBox="0 0 200 106" role="img" aria-label="Completion">
            <path d="M15 94a85 85 0 0 1 170 0" stroke="#435167" stroke-width="16" stroke-linecap="round" fill="none"/>
            @if($percent)<path d="M15 94a85 85 0 0 1 170 0" stroke="#54ed79" stroke-width="16" stroke-linecap="round" fill="none" pathLength="100" stroke-dasharray="{{$percent}} 100"/>@endif
            <text x="100" y="74" fill="white" font-size="25" text-anchor="middle" font-weight="700">{{$eligible?$percent.'%':'-'}}</text>
            <text x="100" y="94" fill="#cee0ef" font-size="12" text-anchor="middle">{{$completed}} of {{$eligible}} {{$ops?'closed':'reviewed'}}</text>
        </svg>
    </section>
    <section class="monitor status-panel">
        <h2>@include('plant-icon',['icon'=>'Overview'])Record status</h2>
        @foreach($states as $key=>$caption)
            <a href="{{$status===$key?$base:$base.'&status='.$key}}#register" class="meter {{$key}}" @if($status===$key) aria-current="true" @endif>
                <span>{{$caption}}</span><i style="--portion:{{100*($counts[$key]??0)/max(1,$total)}}%"></i><b>{{$counts[$key]??0}}</b>
            </a>
        @endforeach
    </section>
    <section class="monitor plant-work">
        <h2>@include('plant-icon',['icon'=>'Foundry']){{$ops?'Open plant records':'Leave actions'}}</h2>
        <div>
        @if($ops)
            @foreach(['Foundry','Machining','Quality'] as $unit)
                <a href="/?module={{$unit}}&status=Open#register">@include('plant-icon',['icon'=>$unit]){{$unit}}<b>{{$work[$unit]??0}}</b></a>
            @endforeach
        @else
            <a href="/?area=Leave">My requests</a><a href="/?area=Leave&mode=new">Request leave</a>
        @endif
        </div>
    </section>
    <section class="monitor today">
        <h2>@include('plant-icon',['icon'=>'Leave'])Added today</h2>
        <strong>{{array_values($series)[6]}}</strong>
        <a href="/?area={{$ops?'Orders':'Leave'}}&mode=new">+ {{$ops?'New order':'Request leave'}}</a>
    </section>
</div>
<script>
{
    const press = document.querySelector('.press');
    let level = 0;
    const controls = press.querySelectorAll('[data-zoom]');
    controls.forEach(button => button.addEventListener('click', () => {
        level = Math.max(0, Math.min(3, level + Number(button.dataset.zoom)));
        press.style.setProperty('--zoom', 1 + level * 0.2);
        controls[0].disabled = level === 3;
        controls[1].disabled = level === 0;
    }));
}
</script>
