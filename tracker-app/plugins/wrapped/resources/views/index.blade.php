@extends('layouts.base')

@section('page-title', __('wrapped::wrapped.Wrapped'))

@section('content')
    <x-slim-container class="mt-4">
        <p class="text-center">
            {{ __('wrapped::wrapped.Your year of trooping, one slide at a time: your troops, hours, costumes, squad and milestones.') }}
        </p>

        @forelse($years as $year => $troops)
            <div class="card mb-3">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fs-4 fw-bold">
                            {{ __('wrapped::wrapped.:year Wrapped', ['year' => $year]) }}
                            @if($year === $preview_year)
                                <span class="badge bg-info text-dark ms-1">{{ __('wrapped::wrapped.Preview') }}</span>
                            @elseif($year === $featured_year)
                                <span class="badge bg-warning text-dark ms-1">{{ __('wrapped::wrapped.New') }}</span>
                            @endif
                        </div>
                        <div class="text-muted">
                            {{ trans_choice('wrapped::wrapped.:count troop|:count troops', $troops, ['count' => format_number($troops)]) }}
                        </div>
                    </div>
                    <a href="{{ route('plugins.wrapped.show', ['year' => $year]) }}"
                       class="btn btn-primary">
                        <i class="fa fa-fw fa-play"></i>
                        {{ $year === $featured_year ? __('wrapped::wrapped.Watch') : __('wrapped::wrapped.Watch again') }}
                    </a>
                </div>
            </div>
        @empty
            <div class="alert alert-info">
                {{ __('wrapped::wrapped.No Wrapped yet. Attend a troop, and your year will be waiting for you from :date.', ['date' => $next_opens_on->localFormat('M j, Y')]) }}
            </div>
        @endforelse

        @if($featured_year === null && count($years) > 0)
            <p class="small text-muted text-center">
                {{ __('wrapped::wrapped.This year\'s Wrapped opens on :date.', ['date' => $next_opens_on->localFormat('M j, Y')]) }}
            </p>
        @endif
    </x-slim-container>
@endsection
