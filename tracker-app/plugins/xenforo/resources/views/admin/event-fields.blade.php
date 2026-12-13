@php
    $xenforo_thread = $event->exists
        ? \TroopTracker\Plugins\Xenforo\Models\EventThread::forEvent($event->id)
        : null;
@endphp
@if(TroopTracker\Plugins\Xenforo\Services\XenforoService::isConfigured())
    <x-input-container>
        <x-label>{{ __('xenforo::admin.Create XenForo Thread for this Event:') }}</x-label>
        <x-input-yesno :property="'xenforo_create_thread'"
                       :value="$xenforo_thread?->should_create_thread ?? true" />
        <x-input-help>
            {{ __('xenforo::admin.Set to "No" to skip creating a forum thread when this event is posted.') }}
        </x-input-help>
    </x-input-container>

    {{-- filled in when the thread is posted, so a new event has none, and they stay folded away --}}
    @if($event->exists)
        <details class="mt-3">
            <summary>
                {{ $xenforo_thread?->thread_id
                    ? __('xenforo::admin.Forum thread: #:id', ['id' => $xenforo_thread->thread_id])
                    : __('xenforo::admin.Forum thread: not posted yet') }}
            </summary>
            <x-input-help>
                {{ __('xenforo::admin.The tracker fills these in when it posts the event to the forum. Change them only to link this event to a different forum thread.') }}
            </x-input-help>

            <x-input-container>
                <x-label>{{ __('xenforo::admin.Forum Thread ID:') }}</x-label>
                <x-input-text :property="'xenforo_thread_id'"
                              :value="$xenforo_thread?->thread_id" />
            </x-input-container>

            <x-input-container>
                <x-label>{{ __('xenforo::admin.Forum Post ID:') }}</x-label>
                <x-input-text :property="'xenforo_post_id'"
                              :value="$xenforo_thread?->post_id" />
            </x-input-container>
        </details>
    @endif
@endif
