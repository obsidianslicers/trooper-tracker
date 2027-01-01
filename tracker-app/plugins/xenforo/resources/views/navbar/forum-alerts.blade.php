<div class="border-bottom forum-alerts">
    <div class="px-3 pt-2 small fw-semibold">
        {{ __('xenforo::layout.Forum alerts') }}
        <span class="badge rounded-pill bg-danger ms-1">{{ $forum_alerts['count'] > 99 ? '99+' : $forum_alerts['count'] }}</span>
    </div>
    @foreach($forum_alerts['alerts'] as $alert)
        <a class="dropdown-item py-2 text-wrap small"
           href="{{ $alert['url'] ?? $forum_alerts['url'] }}">
            {{ $alert['text'] }}
        </a>
    @endforeach
    <a class="dropdown-item small pb-2"
       href="{{ $forum_alerts['url'] }}">
        {{ __('xenforo::layout.See all forum alerts') }}
    </a>
</div>
