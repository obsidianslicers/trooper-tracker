@extends('layouts.base')

@section('page-title', __('events.Event Shift Complete'))

@section('content')

<x-slim-container>
    @php($bg = $event_trooper->attended ? 'alert-success' : 'alert-danger')

    <div class="alert {{ $bg }} my-4">
        <h4 class="alert-heading">
            {!! __('events.Shift Completed for :event', ['event' => '<b>'.e($event_trooper->event_shift->event->name).'</b>']) !!}
            <br />
            <span class="text-muted">
                {{ $event_trooper->event_shift->time_display }}
            </span>
        </h4>
        @if($event_trooper->event_shift->event->can_update_trooper_status)
            <p>
                {{ $message }}
            </p>
        @else
            <p>
                {{ __('events.The event has been closed for some time now, please contact your Imperial Records Officer.') }}
            </p>
        @endif
        @php($credited = $event_trooper->getCreditedRootOrgNames())
        @if($event_trooper->attended && !empty($credited))
            <div class="mt-2">
                <small class="d-block">{{ __('events.Credit recorded for:') }}</small>
                @foreach($credited as $name)
                    <span class="badge bg-light text-dark me-1">{{ $name }}</span>
                @endforeach
            </div>
        @endif
    </div>

</x-slim-container>

@if($event_trooper->event_shift->event->can_update_trooper_status)
    @push('scripts')
        <script>
            window.dispatchEvent(new CustomEvent('tracker:action', {
                detail: {
                    name: 'attendance_confirmed',
                    properties: { status: @js($event_trooper->status->value), source: 'email' },
                },
            }));
        </script>
    @endpush
@endif

@endsection
