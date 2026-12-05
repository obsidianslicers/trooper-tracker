@extends('layouts.base')

@section('page-title', __('assistant::assistant.Ask'))

@section('content')
    <x-slim-container class="mt-4">
        <x-card :label="__('assistant::assistant.This month')">
            <p class="mb-1">
                {{ __('assistant::assistant.Estimated cost: :spend of the :cap monthly cap.', [
                    'spend' => '$'.format_number($month_spend, 2),
                    'cap' => '$'.format_number($monthly_cap, 2),
                ]) }}
            </p>
            <p class="small text-muted mb-0">
                {{ __('assistant::assistant.Model: :model. Ask stops answering when the cap is reached and starts again on the 1st. Change the cap, limits and model under Plugins.', ['model' => $model]) }}
            </p>
        </x-card>

        <x-card :label="__('assistant::assistant.Last 30 days')"
                class="mt-3">
            @if($days->isEmpty())
                <p class="text-muted mb-0">{{ __('assistant::assistant.No questions yet.') }}</p>
            @else
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('assistant::assistant.Day') }}</th>
                            <th class="text-end">{{ __('assistant::assistant.Questions') }}</th>
                            <th class="text-end">{{ __('assistant::assistant.Members asking') }}</th>
                            <th class="text-end">{{ __('assistant::assistant.Cost') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($days as $day)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($day->usage_date)->localFormat('M j, Y') }}</td>
                                <td class="text-end">{{ format_number((int) $day->questions) }}</td>
                                <td class="text-end">{{ format_number((int) $day->askers) }}</td>
                                <td class="text-end">${{ format_number((float) $day->cost, 4) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-card>

        <x-card :label="__('assistant::assistant.Member feedback')"
                class="mt-3">
            <p class="small text-muted">
                {{ __('assistant::assistant.The latest answers members rated. A thumbs down usually means the FAQ is missing something.') }}
            </p>
            @forelse($feedback as $item)
                <div class="border-top py-2">
                    <div class="small text-muted">
                        <i class="fa fa-fw {{ $item->is_helpful ? 'fa-thumbs-up text-success' : 'fa-thumbs-down text-danger' }}"></i>
                        {{ $item->created_at?->localFormat('M j, Y') }} &middot; {{ $item->model }}
                    </div>
                    <div class="fw-bold">{{ $item->question }}</div>
                    <div class="assistant-answer">{{ $item->answer }}</div>
                </div>
            @empty
                <p class="text-muted mb-0">{{ __('assistant::assistant.No feedback yet.') }}</p>
            @endforelse
        </x-card>
    </x-slim-container>
@endsection
