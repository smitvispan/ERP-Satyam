<section class="shift-intel" aria-label="Daily forecast and priorities">
    <div>
        <small>Local forecast &middot; Today</small>
        @if($forecast !== null)
            <strong>&asymp; {{number_format($forecast)}} new entries</strong>
            <span>{{end($series)}} recorded so far &middot; Based on 5 similar periods</span>
        @else
            <strong>{{end($series)}} entries today</strong>
            <span>Forecast needs 28 days of history with 14 active days in the last 56.</span>
        @endif
    </div>
    @forelse($priorities as $task)
        <a href="{{route('login', ['area'=>$task->area,'status'=>$task->status], false)}}">
            <small>Priority {{ $loop->iteration }} &middot; {{ $task->status }}</small>
            <strong>{{number_format($task->volume)}} &middot; {{$task->area}} &nearr;</strong>
            <span>Oldest entry &middot; {{date('d M Y', strtotime($task->oldest))}}</span>
        </a>
    @empty
        <div><strong>Queue clear</strong><span>No open tasks in the tracked modules you can access.</span></div>
    @endforelse
</section>
